<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\ConcernItemRoom;
use App\Models\ConcernTypeRoom;
use App\Models\Floor;
use App\Models\Report;
use App\Models\Room;
use App\Services\FacilityLog;
use App\Services\Uploads;
use App\Support\Campus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin: manage the campus facilities (buildings → floors → rooms) that people can pick on Report an Issue.
 * Disabling hides something from Report an Issue but keeps every old report. Removing is only allowed
 * when no report was ever filed there.
 */
class FacilityController extends Controller
{
    private const MAX = ['building' => 60, 'floor' => 40, 'room' => 120];   // same as the reports table columns
    private const LABEL = ['building' => 'building', 'floor' => 'floor', 'room' => 'room'];

    /** Buildings list */
    public function index()
    {
        $buildings = Building::orderBy('sort')->orderBy('id')->get();
        $floors = Floor::all();
        $rooms  = Room::all();

        $floorsOf = [];
        foreach ($floors as $f) {
            $floorsOf[$f->building_id][] = $f;
        }
        $roomCount = [];
        $floorBuilding = [];
        foreach ($floors as $f) {
            $floorBuilding[$f->id] = $f->building_id;
        }
        foreach ($rooms as $r) {
            $b = $floorBuilding[$r->floor_id] ?? null;
            if ($b) {
                $roomCount[$b] = ($roomCount[$b] ?? 0) + 1;
            }
        }

        $rows = [];
        foreach ($buildings as $b) {
            $rows[] = [
                'b'       => $b,
                'floors'  => count($floorsOf[$b->id] ?? []),
                'rooms'   => $roomCount[$b->id] ?? 0,
                'reports' => Report::where('building', $b->name)->count(),
                'image'   => Campus::buildingImage($b->name, $b->photo),
                'fac'     => (int) $b->sort >= \App\Support\Campus::FACILITY_SORT,
                'act'     => $b->active ? [
                    'fac' => (int) $b->sort >= \App\Support\Campus::FACILITY_SORT, 'name' => $b->name, 'floors' => count($floorsOf[$b->id] ?? []), 'rooms' => $roomCount[$b->id] ?? 0,
                    'reports' => Report::where('building', $b->name)->count(),
                    'url' => route('admin.facilities.building', ['id' => $b->id]),
                    'changes' => array_map(fn($h) => ['when' => $h['when']->format('M j, Y g:i A'),
                        'who' => $h['who'] . ($h['office'] ? ' (' . $h['office'] . ')' : ''), 'what' => $h['what']],
                        FacilityLog::recent('facility', 3, $b->name)),
                ] : null,
                'info'    => $this->disabledInfo('building', $b, Report::where('building', $b->name)->count()),
            ];
        }

        return view('admin.facilities', [
            'rows'       => $rows,
            'history'    => FacilityLog::recent('facility'),
            'errorsList' => array_unique((array)session('facility_errors', [])),
            'old'        => session('old_facility'),
        ]);
    }

    /** One building: its floors and rooms */
    public function show(int $id)
    {
        $b = Building::find($id);
        if (!$b) {
            return redirect()->route('admin.facilities')->with('flash', ['type' => 'warning', 'msg' => 'That building was not found.']);
        }
        if (!$b->active) {
            return redirect()->route('admin.facilities')->with('flash', ['type' => 'warning', 'msg' => 'This building is disabled. Enable it first to manage its floors and rooms.']);
        }
        $floors = Floor::where('building_id', $b->id)->orderBy('sort')->orderBy('id')->get();
        $roomsOf = [];
        $roomReports = [];
        foreach ($floors as $f) {
            $roomsOf[$f->id] = Room::where('floor_id', $f->id)->orderBy('sort')->orderBy('id')->get();
        }
        // how many reports each room / floor has had (decides whether it can be removed)
        foreach (Report::where('building', $b->name)->get() as $r) {
            $roomReports['f:' . $r->floor] = ($roomReports['f:' . $r->floor] ?? 0) + 1;
            $roomReports['r:' . $r->floor . '|' . $r->room] = ($roomReports['r:' . $r->floor . '|' . $r->room] ?? 0) + 1;
        }

        $notes = [];
        foreach ($floors as $f) {
            $notes['f:' . $f->id] = $this->disabledInfo('floor', $f, $roomReports['f:' . $f->name] ?? 0);
            foreach ($roomsOf[$f->id] as $r) {
                $notes['r:' . $r->id] = $this->disabledInfo('room', $r, $roomReports['r:' . $f->name . '|' . $r->name] ?? 0);
            }
        }

        return view('admin.facility-building', [
            'notes'       => $notes,
            'isFac'       => (int) $b->sort >= \App\Support\Campus::FACILITY_SORT,
            'b'           => $b,
            'floors'      => $floors,
            'roomsOf'     => $roomsOf,
            'roomReports' => $roomReports,
            'image'       => Campus::buildingImage($b->name, $b->photo),
            'errorsList'  => array_unique((array)session('facility_errors', [])),
        ]);
    }

    /** Add or edit a building, floor or room. kind = building | floor | room */
    public function save(Request $request)
    {
        $kind   = (string)$request->input('kind');
        $isFac  = $kind === 'facility';                          // a court, canteen, ...: kept as a building with one "Whole area" floor
        if ($isFac) {
            $kind = 'building';
        }
        $id     = (int)$request->input('id', 0);
        $parent = (int)$request->input('parent_id', 0);
        if (!isset(self::MAX[$kind])) {
            return redirect()->route('admin.facilities');
        }
        $errors = [];
        $max = self::MAX[$kind];

        // room names can be typed one per line when adding several at once
        $raw = (string)$request->input('name', '');
        $names = $kind === 'room' && !$id ? preg_split('/\R/u', $raw) : [$raw];
        $names = array_values(array_filter(array_map(fn($n) => trim(preg_replace('/\s+/u', ' ', (string)$n)), $names), fn($n) => $n !== ''));
        $names = array_values(array_intersect_key($names, array_unique(array_map('mb_strtolower', $names))));   // drop repeats, ignoring capital letters
        if (!$names) {
            $errors[] = 'Please type a name.';
        }
        foreach ($names as $n) {
            if (mb_strlen($n) > $max) {
                $errors[] = '"' . mb_substr($n, 0, 30) . '…" is too long (max ' . $max . ' characters).';
            }
        }

        $back = route('admin.facilities');
        $existing = null;
        $buildingId = 0;

        if ($kind === 'building') {
            $existing = $id ? Building::find($id) : null;
            if ($id && !$existing) {
                $errors[] = 'That building was not found.';
            }
            foreach ($names as $n) {
                foreach (Building::all() as $o) {
                    if ((int)$o->id !== $id && mb_strtolower($o->name) === mb_strtolower($n)) {
                        $errors[] = 'There is already a building called "' . $o->name . '".';
                    }
                }
            }
        } elseif ($kind === 'floor') {
            $existing = $id ? Floor::find($id) : null;
            $buildingId = $existing ? (int)$existing->building_id : $parent;
            if (!Building::find($buildingId)) {
                $errors[] = 'That building was not found.';
            }
            foreach ($names as $n) {
                foreach (Floor::where('building_id', $buildingId)->get() as $o) {
                    if ((int)$o->id !== $id && mb_strtolower($o->name) === mb_strtolower($n)) {
                        $errors[] = 'This building already has a floor called "' . $o->name . '".';
                    }
                }
            }
            $back = route('admin.facilities.building', ['id' => $buildingId]);
        } else {
            $existing = $id ? Room::find($id) : null;
            $floorId = $existing ? (int)$existing->floor_id : $parent;
            $floor = Floor::find($floorId);
            if (!$floor) {
                $errors[] = 'That floor was not found.';
            } else {
                $buildingId = (int)$floor->building_id;
                $back = route('admin.facilities.building', ['id' => $buildingId]);
                foreach ($names as $n) {
                    foreach (Room::where('floor_id', $floorId)->get() as $o) {
                        if ((int)$o->id !== $id && mb_strtolower($o->name) === mb_strtolower($n)) {
                            $errors[] = 'This floor already has a room called "' . $o->name . '".';
                        }
                    }
                }
            }
        }
        if ($id && !$existing && !$errors) {
            $errors[] = 'That ' . self::LABEL[$kind] . ' was not found.';
        }

        $oldName = $existing ? (string) $existing->name : null;

        // building photo (optional)
        $photo = null;
        if (!$errors && $kind === 'building' && $request->hasFile('photo')) {
            $photo = Uploads::saveAvatar($request->file('photo'), $errors);
        }

        if ($errors) {
            return redirect($back)->with('facility_errors', $errors);
        }

        $name = $names[0];
        if ($kind === 'building') {
            if ($existing) {
                $this->renameInReports('building', $existing, $name);
                $existing->name = $name;
                if ($photo) {
                    Uploads::deleteFile($existing->photo);
                    $existing->photo = $photo;
                } elseif ($request->boolean('remove_photo') && $existing->photo) {
                    Uploads::deleteFile($existing->photo);
                    $existing->photo = null;
                }
                $existing->save();
                $msg = 'Building updated.';
                $log = 'Edited building "' . $oldName . '"' . ($oldName !== $name ? ' (renamed to "' . $name . '")' : '') . ($photo ? ' (new photo)' : ($request->boolean('remove_photo') ? ' (photo removed)' : '')) . '.';
            } else {
                $sorts = array_map(fn($x) => (int)$x->sort, Building::all()->all());
                if ($isFac) {
                    $sort = max(\App\Support\Campus::FACILITY_SORT, $sorts ? max($sorts) : 0) + 1;
                } else {
                    $plain = array_filter($sorts, fn($v) => $v < \App\Support\Campus::FACILITY_SORT);
                    $sort = ($plain ? max($plain) : 0) + 1;
                }
                $nb = Building::create(['name' => $name, 'photo' => $photo, 'active' => true, 'sort' => $sort]);
                if ($isFac) {
                    $fl = Floor::create(['building_id' => $nb->id, 'name' => 'Whole area', 'active' => true, 'sort' => 1]);
                    $areas = array_values(array_filter(array_map(fn($n) => trim(preg_replace('/\s+/u', ' ', (string) $n)), preg_split('/\R/u', (string) $request->input('areas', ''))), fn($n) => $n !== ''));
                    $areas = array_values(array_intersect_key($areas, array_unique(array_map('mb_strtolower', $areas))));
                    foreach ($areas ?: [$name] as $k => $an) {
                        Room::create(['floor_id' => $fl->id, 'name' => mb_substr($an, 0, 120), 'active' => true, 'sort' => $k + 1]);
                    }
                }
                $msg = $isFac ? 'Facility added. People can now report problems there. Open it to add more areas.' : 'Building added. Now open it to add its floors and rooms.';
                $log = ($isFac ? 'Added facility "' : 'Added building "') . $name . '".';
            }
        } elseif ($kind === 'floor') {
            if ($existing) {
                $this->renameInReports('floor', $existing, $name);
                $existing->name = $name;
                $existing->save();
                $msg = 'Floor updated.';
                $log = 'Edited floor "' . $oldName . '"' . ($oldName !== $name ? ' (renamed to "' . $name . '")' : '') . ' in ' . (Building::find($buildingId)->name ?? '') . '.';
            } else {
                $sort = (int)(Floor::where('building_id', $buildingId)->count() ? max(array_map(fn($x) => (int)$x->sort, Floor::where('building_id', $buildingId)->get()->all())) : 0) + 1;
                Floor::create(['building_id' => $buildingId, 'name' => $name, 'active' => true, 'sort' => $sort]);
                $msg = 'Floor added. Now add its rooms.';
                $log = 'Added floor "' . $name . '" in ' . (Building::find($buildingId)->name ?? '') . '.';
            }
        } else {
            if ($existing) {
                $this->renameInReports('room', $existing, $name);
                $existing->name = $name;
                $existing->save();
                $msg = 'Room updated.';
                $log = 'Edited room "' . $oldName . '"' . ($oldName !== $name ? ' (renamed to "' . $name . '")' : '') . ' in ' . ($floor->name ?? '') . ', ' . (Building::find($buildingId)->name ?? '') . '.';
            } else {
                $sort = (int)(Room::where('floor_id', $floorId)->count() ? max(array_map(fn($x) => (int)$x->sort, Room::where('floor_id', $floorId)->get()->all())) : 0);
                foreach ($names as $n) {
                    Room::create(['floor_id' => $floorId, 'name' => $n, 'active' => true, 'sort' => ++$sort]);
                }
                $msg = count($names) > 1 ? count($names) . ' rooms added.' : 'Room added.';
                $log = 'Added ' . (count($names) > 1 ? count($names) . ' rooms' : 'room') . ' ("' . implode('", "', $names) . '") in ' . ($floor->name ?? '') . ', ' . (Building::find($buildingId)->name ?? '') . '.';
            }
        }
        Campus::forget();
        FacilityLog::record('facility', $log ?? $msg);
        return redirect($back)->with('flash', ['type' => 'success', 'msg' => $msg]);
    }

    /** Disable (hide from Report an Issue) or enable again */
    public function toggle(Request $request, string $kind, int $id)
    {
        $m = $this->find($kind, $id);
        if (!$m) {
            return redirect()->route('admin.facilities')->with('flash', ['type' => 'warning', 'msg' => 'Not found.']);
        }
        $note = '';
        if ($m->active) {                                        // disabling needs a reason
            $note = trim(preg_replace('/\s+/', ' ', (string) $request->input('note', '')));
            if ($note === '') {
                return redirect($this->backFor($kind, $m))->with('flash', ['type' => 'warning', 'msg' => 'Please write a note about why you are disabling it.']);
            }
            $note = mb_substr($note, 0, 200);
        }
        $m->active = !$m->active;
        $m->save();
        Campus::forget();
        $word = $m->active ? 'enabled' : 'disabled';
        FacilityLog::record('facility', ucfirst($word) . ' ' . $this->label($kind, $m) . '.' . ($note !== '' ? ' Note: ' . $note : ''));
        return redirect($this->backFor($kind, $m))->with('flash', ['type' => 'success',
            'msg' => ucfirst(self::LABEL[$kind]) . ' ' . $word . '.' . ($m->active ? '' : ' People can no longer report problems there, but its old reports are kept.')]);
    }

    /** Remove for good: only when nothing was ever reported there */
    public function delete(Request $request, string $kind, int $id)
    {
        $m = $this->find($kind, $id);
        if (!$m) {
            return redirect()->route('admin.facilities')->with('flash', ['type' => 'warning', 'msg' => 'Not found.']);
        }
        $back = $this->backFor($kind, $m);
        $hadReports = $this->reportCount($kind, $m) > 0;
        $logLabel = $this->label($kind, $m);   // the admin was asked to confirm; reports keep their own text copy of the place, so they stay
        DB::transaction(function () use ($kind, $m) {
            if ($kind === 'building') {
                foreach (Floor::where('building_id', $m->id)->get() as $f) {
                    $this->dropRooms((int)$f->id);
                }
                Floor::where('building_id', $m->id)->delete();
                Uploads::deleteFile($m->photo);
            } elseif ($kind === 'floor') {
                $this->dropRooms((int)$m->id);
            } else {
                ConcernTypeRoom::where('room_id', $m->id)->delete();
                ConcernItemRoom::where('room_id', $m->id)->delete();
            }
            $m->delete();
        });
        Campus::forget();
        FacilityLog::record('facility', 'Removed ' . $logLabel . ($hadReports ? ' (it had reports; the old reports were kept)' : '') . '.');
        return redirect($kind === 'building' ? route('admin.facilities') : $back)
            ->with('flash', ['type' => 'success', 'msg' => ucfirst(self::LABEL[$kind]) . ' removed.' . ($hadReports ? ' Its old reports are kept.' : '')]);
    }

    // ---------------------------------------------------------------- helpers

    /** Remove all rooms of a floor, and the room choices of concern types that pointed at them */
    private function dropRooms(int $floorId): void
    {
        foreach (Room::where('floor_id', $floorId)->get() as $r) {
            ConcernTypeRoom::where('room_id', $r->id)->delete();
            ConcernItemRoom::where('room_id', $r->id)->delete();
        }
        Room::where('floor_id', $floorId)->delete();
    }

    private function find(string $kind, int $id)
    {
        return match ($kind) {
            'building' => Building::find($id),
            'floor'    => Floor::find($id),
            'room'     => Room::find($id),
            default    => null,
        };
    }

    private function backFor(string $kind, $m): string
    {
        if ($kind === 'building') {
            return route('admin.facilities');
        }
        $bid = $kind === 'floor' ? (int)$m->building_id : (int)(Floor::find($m->floor_id)->building_id ?? 0);
        return route('admin.facilities.building', ['id' => $bid]);
    }

    /** Names of the building / floor / room a facility sits in */
    /** Details of the last time this was disabled (from the change log): what, when, who, why */
    private function disabledInfo(string $kind, $m, int $reports = 0): ?array
    {
        if ($m->active) {
            return null;
        }
        $head = 'Disabled ' . $this->label($kind, $m) . '.';
        $e = \App\Models\ReportEvent::where('report_code', FacilityLog::CODE)->where('action', 'facility_change')
            ->where('detail', 'like', str_replace(['%', '_'], ['\\%', '\\_'], $head) . '%')
            ->orderByDesc('id')->first();
        $note = '';
        if ($e && str_contains((string) $e->detail, ' Note: ')) {
            $note = trim(substr((string) $e->detail, strpos((string) $e->detail, ' Note: ') + 7));
        }
        $by = $e ? (string) $e->actor_name : '';
        if ($e && $e->actor_id && ($u = \App\Models\User::find($e->actor_id)) && method_exists($u, 'adminOffice') && $u->adminOffice()) {
            $by .= ' (' . $u->adminOffice() . ')';
        }
        return [
            'kind'    => $kind,
            'name'    => $m->name,
            'where'   => $kind === 'building' ? '' : implode(', ', array_filter(array_slice(array_reverse($this->path($kind, $m)), 1))),
            'note'    => $note,
            'by'      => $by,
            'at'      => $e && $e->created_at ? $e->created_at->format('F j, Y \\a\\t g:i A') : '',
            'reports' => $reports,
        ];
    }

    /** Words for the change log: building "A" / floor "F" in A / room "R" (F, A) */
    private function label(string $kind, $m): string
    {
        [$b, $f, $r] = $this->path($kind, $m);
        return match ($kind) {
            'building' => 'building "' . $b . '"',
            'floor'    => 'floor "' . $f . '" in ' . $b,
            default    => 'room "' . $r . '" (' . $f . ', ' . $b . ')',
        };
    }

    private function path(string $kind, $m): array
    {
        if ($kind === 'building') {
            return [$m->name, null, null];
        }
        if ($kind === 'floor') {
            return [Building::find($m->building_id)->name ?? '', $m->name, null];
        }
        $f = Floor::find($m->floor_id);
        return [Building::find($f->building_id ?? 0)->name ?? '', $f->name ?? '', $m->name];
    }

    private function reportCount(string $kind, $m): int
    {
        [$b, $f, $r] = $this->path($kind, $m);
        $q = Report::where('building', $b);
        if ($f !== null) {
            $q = $q->where('floor', $f);
        }
        if ($r !== null) {
            $q = $q->where('room', $r);
        }
        return $q->count();
    }

    /** Keep old reports pointing at the renamed place (their text copy of the name and location) */
    private function renameInReports(string $kind, $m, string $newName): void
    {
        if ($m->name === $newName) {
            return;
        }
        [$b, $f, $r] = $this->path($kind, $m);
        $q = Report::where('building', $b);
        if ($f !== null) {
            $q = $q->where('floor', $f);
        }
        if ($r !== null) {
            $q = $q->where('room', $r);
        }
        foreach ($q->get() as $rep) {
            if ($kind === 'building') {
                $rep->building = $newName;
            } elseif ($kind === 'floor') {
                $rep->floor = $newName;
            } else {
                $rep->room = $newName;
            }
            $rep->location = $rep->room . ', ' . $rep->floor . ', ' . $rep->building;
            $rep->save();
        }
    }
}