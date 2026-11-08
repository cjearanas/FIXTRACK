<?php

namespace App\Http\Controllers;

use App\Models\ConcernItem;
use App\Models\Building;
use App\Models\ConcernItemRoom;
use App\Models\ConcernType;
use App\Models\ConcernTypeRoom;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Report;
use App\Services\FacilityLog;
use App\Support\Campus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ICTC admin: edit the concern types and the items people can pick (Report an Issue).
 * Standard types keep their name (the system's rules depend on it) but can be switched off and their items edited.
 */
class ConcernAdminController extends Controller
{
    private const PROTECTED_ITEM = 'Other';        // the "type it yourself" item: must stay

    public function index()
    {
        $types = ConcernType::orderBy('sort')->orderBy('id')->get();
        $items = [];
        foreach (ConcernItem::orderBy('sort')->orderBy('id')->get() as $i) {
            $items[$i->type_id][] = $i;
        }
        $reportsByType = [];
        $reportsByItem = [];
        foreach (Report::all() as $r) {
            $reportsByType[$r->type] = ($reportsByType[$r->type] ?? 0) + 1;
            $reportsByItem[$r->type . '|' . $r->item] = ($reportsByItem[$r->type . '|' . $r->item] ?? 0) + 1;
        }
        // the whole campus as a tree, and the rooms already chosen for each type (for the "Rooms" popup)
        $tree = [];
        $floorsBy = [];
        foreach (Floor::orderBy('sort')->orderBy('id')->get() as $f) {
            $floorsBy[$f->building_id][] = $f;
        }
        $roomsBy = [];
        foreach (Room::orderBy('sort')->orderBy('id')->get() as $r) {
            $roomsBy[$r->floor_id][] = ['id' => (int)$r->id, 'name' => $r->name, 'on' => (bool)$r->active];
        }
        foreach (Building::orderBy('sort')->orderBy('id')->get() as $b) {
            $fl = [];
            foreach ($floorsBy[$b->id] ?? [] as $f) {
                $fl[] = ['name' => $f->name, 'rooms' => $roomsBy[$f->id] ?? []];
            }
            $tree[] = ['name' => $b->name, 'floors' => $fl];
        }
        $chosen = [];
        foreach (ConcernTypeRoom::all() as $row) {
            $chosen[$row->type_id][] = (int)$row->room_id;
        }
        $itemChosen = [];
        foreach (ConcernItemRoom::all() as $row) {
            $itemChosen[$row->item_id][] = (int)$row->room_id;
        }
        $itemScopes = [];
        foreach ($items as $list) {
            foreach ($list as $i) {
                $itemScopes[$i->id] = ['scope' => $i->scope === 'selected' ? 'selected' : 'all', 'rooms' => $itemChosen[$i->id] ?? []];
            }
        }
        $scopes = [];
        foreach ($types as $t) {
            $scopes[$t->id] = ['name' => $t->name, 'scope' => $t->scope === 'selected' ? 'selected' : 'all', 'rooms' => $chosen[$t->id] ?? []];
        }

        return view('admin.concerns', [
            'tree'          => $tree,
            'history'       => FacilityLog::recent('concern'),
            'scopes'        => $scopes,
            'itemScopes'    => $itemScopes,
            'types'         => $types,
            'items'         => $items,
            'reportsByType' => $reportsByType,
            'reportsByItem' => $reportsByItem,
            'builtin'       => Campus::BUILTIN_TYPES,
            'errorsList'    => array_unique((array)session('facility_errors', [])),
        ]);
    }

    /** Add or edit a concern type or an item. kind = type | item */
    public function save(Request $request)
    {
        $kind = (string)$request->input('kind');
        $id   = (int)$request->input('id', 0);
        $back = route('admin.concerns');
        if (!in_array($kind, ['type', 'item'], true)) {
            return redirect($back);
        }
        $errors = [];
        $max = $kind === 'type' ? 40 : 50;

        $raw = (string)$request->input('name', '');
        $names = $kind === 'item' && !$id ? preg_split('/\R/u', $raw) : [$raw];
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

        if ($kind === 'type') {
            $existing = $id ? ConcernType::find($id) : null;
            if ($id && !$existing) {
                $errors[] = 'That concern type was not found.';
            }
            $dept = (string)$request->input('department', 'GSO');
            if (!in_array($dept, ['ICTC', 'GSO'], true)) {
                $errors[] = 'Please choose who handles this concern type.';
            }
            if ($existing && in_array($existing->name, Campus::BUILTIN_TYPES, true)) {
                $errors[] = 'Standard concern types cannot be renamed. You can switch them off or edit their items.';
            }
            foreach ($names as $n) {
                foreach (ConcernType::all() as $o) {
                    if ((int)$o->id !== $id && mb_strtolower($o->name) === mb_strtolower($n)) {
                        $errors[] = 'There is already a concern type called "' . $o->name . '".';
                    }
                }
            }
            if ($errors) {
                return redirect($back)->with('facility_errors', $errors);
            }
            $name = $names[0];
            $oldName = $existing ? (string) $existing->name : '';
            if ($existing) {
                if ($name !== $existing->name) {
                    Report::where('type', $existing->name)->update(['type' => $name]);
                }
                // who handles it can only change while no report of this type exists
                if ($dept !== $existing->department && Report::where('type', $name)->count() === 0) {
                    $existing->department = $dept;
                }
                $existing->name = $name;
                $existing->save();
                $msg = 'Concern type updated.';
                $log = 'Edited concern type "' . $oldName . '"' . ($oldName !== $name ? ' (renamed to "' . $name . '")' : '') . ' (handled by ' . $existing->department . ').';
            } else {
                $sort = ConcernType::all()->count() ? max(array_map(fn($x) => (int)$x->sort, ConcernType::all()->all())) : 0;
                ConcernType::create(['name' => $name, 'department' => $dept, 'active' => true, 'sort' => $sort + 1]);
                $msg = 'Concern type added. Now add the items people can choose for it.';
                $log = 'Added concern type "' . $name . '" (handled by ' . $dept . ').';
            }
        } else {
            $existing = $id ? ConcernItem::find($id) : null;
            $typeId = $existing ? (int)$existing->type_id : (int)$request->input('parent_id', 0);
            $type = ConcernType::find($typeId);
            if (!$type) {
                $errors[] = 'That concern type was not found.';
            }
            if ($id && !$existing) {
                $errors[] = 'That item was not found.';
            }
            if ($existing && $existing->name === self::PROTECTED_ITEM && $names && $names[0] !== self::PROTECTED_ITEM) {
                $errors[] = '"Other" is where people type their own item, so it cannot be renamed.';
            }
            if ($type) {
                foreach ($names as $n) {
                    foreach (ConcernItem::where('type_id', $type->id)->get() as $o) {
                        if ((int)$o->id !== $id && mb_strtolower($o->name) === mb_strtolower($n)) {
                            $errors[] = '"' . $type->name . '" already has an item called "' . $o->name . '".';
                        }
                    }
                }
            }
            if ($errors) {
                return redirect($back)->with('facility_errors', $errors);
            }
            // rooms: all rooms where the type is offered, or only the rooms ticked ("Other" always stays everywhere)
            $scope = $request->input('scope') === 'selected' ? 'selected' : 'all';
            if (($existing && $existing->name === self::PROTECTED_ITEM) || (!$existing && in_array(self::PROTECTED_ITEM, $names, true))) {
                $scope = 'all';
            }
            $roomIds = $scope === 'selected' ? $this->validRoomIds((array)$request->input('rooms', [])) : [];
            $oldName = $existing ? (string) $existing->name : '';
            if ($existing) {
                if ($names[0] !== $existing->name) {
                    Report::where('type', $type->name)->where('item', $existing->name)->update(['item' => $names[0]]);
                }
                $existing->name = $names[0];
                $existing->scope = $scope;
                $existing->save();
                $this->setItemRooms((int)$existing->id, $roomIds);
                $msg = 'Item updated.';
                $log = 'Edited item "' . $oldName . '"' . ($oldName !== $names[0] ? ' (renamed to "' . $names[0] . '")' : '') . ' of "' . $type->name . '".';
            } else {
                $sort = ConcernItem::where('type_id', $type->id)->count() ? max(array_map(fn($x) => (int)$x->sort, ConcernItem::where('type_id', $type->id)->get()->all())) : 0;
                foreach ($names as $n) {
                    $row = ConcernItem::create(['type_id' => $type->id, 'name' => $n, 'base' => null, 'active' => true, 'sort' => ++$sort,
                                                'scope' => $n === self::PROTECTED_ITEM ? 'all' : $scope]);
                    $this->setItemRooms((int)$row->id, $n === self::PROTECTED_ITEM ? [] : $roomIds);
                }
                $msg = count($names) > 1 ? count($names) . ' items added.' : 'Item added.';
                $log = 'Added ' . (count($names) > 1 ? count($names) . ' items' : 'item') . ' ("' . implode('", "', $names) . '") to "' . $type->name . '".';
            }
        }
        Campus::forget();
        FacilityLog::record('concern', $log ?? $msg);
        return redirect($back)->with('flash', ['type' => 'success', 'msg' => $msg]);
    }

    /** Only ids of rooms that exist */
    private function validRoomIds(array $ids): array
    {
        $valid = [];
        foreach (Room::all() as $r) {
            $valid[(int)$r->id] = true;
        }
        $out = [];
        foreach ($ids as $id) {
            if (isset($valid[(int)$id])) {
                $out[(int)$id] = true;
            }
        }
        return array_keys($out);
    }

    private function setItemRooms(int $itemId, array $roomIds): void
    {
        ConcernItemRoom::where('item_id', $itemId)->delete();
        foreach ($roomIds as $rid) {
            ConcernItemRoom::create(['item_id' => $itemId, 'room_id' => $rid]);
        }
    }

    /** Choose the rooms a concern type is offered in (or all rooms) */
    public function rooms(Request $request)
    {
        $type = ConcernType::find((int)$request->input('type_id', 0));
        $back = route('admin.concerns');
        if (!$type) {
            return redirect($back)->with('flash', ['type' => 'warning', 'msg' => 'That concern type was not found.']);
        }
        if ($type->name === 'Other') {
            return redirect($back)->with('flash', ['type' => 'warning', 'msg' => '"Other" is offered in every room.']);
        }
        $scope = $request->input('scope') === 'selected' ? 'selected' : 'all';
        $ids = [];
        if ($scope === 'selected') {
            $valid = [];
            foreach (Room::all() as $r) {
                $valid[(int)$r->id] = true;
            }
            foreach ((array)$request->input('rooms', []) as $id) {
                if (isset($valid[(int)$id])) {
                    $ids[(int)$id] = true;
                }
            }
        }
        DB::transaction(function () use ($type, $scope, $ids) {
            ConcernTypeRoom::where('type_id', $type->id)->delete();
            foreach (array_keys($ids) as $rid) {
                ConcernTypeRoom::create(['type_id' => $type->id, 'room_id' => $rid]);
            }
            $type->scope = $scope;
            $type->save();
        });
        Campus::forget();
        $msg = $scope === 'all' ? '"' . $type->name . '" is offered in all rooms that fit.'
            : '"' . $type->name . '" is now only offered in the ' . count($ids) . ' room' . (count($ids) === 1 ? '' : 's') . ' you chose.';
        FacilityLog::record('concern', 'Changed where concern type "' . $type->name . '" is offered. ' . $msg);
        return redirect($back)->with('flash', ['type' => 'success', 'msg' => $msg]);
    }

    /** Switch off (hidden from Report an Issue) or on again */
    public function toggle(Request $request, string $kind, int $id)
    {
        $m = $kind === 'type' ? ConcernType::find($id) : ConcernItem::find($id);
        if (!$m) {
            return redirect()->route('admin.concerns')->with('flash', ['type' => 'warning', 'msg' => 'Not found.']);
        }
        if (($kind === 'type' && $m->name === 'Other') || ($kind === 'item' && $m->name === self::PROTECTED_ITEM)) {
            return redirect()->route('admin.concerns')->with('flash', ['type' => 'warning', 'msg' => '"Other" must stay switched on, so people can report things that are not on the list.']);
        }
        $m->active = !$m->active;
        $m->save();
        Campus::forget();
        FacilityLog::record('concern', ($m->active ? 'Switched on ' : 'Switched off ') . ($kind === 'type' ? 'concern type "' . $m->name . '"' : 'item "' . $m->name . '" of "' . (ConcernType::find($m->type_id)->name ?? '') . '"') . '.');
        return redirect()->route('admin.concerns')->with('flash', ['type' => 'success',
            'msg' => ($kind === 'type' ? 'Concern type ' : 'Item ') . ($m->active ? 'switched on.' : 'switched off. Old reports are kept.')]);
    }

    /** Remove for good: only when no report uses it */
    public function delete(Request $request, string $kind, int $id)
    {
        $m = $kind === 'type' ? ConcernType::find($id) : ConcernItem::find($id);
        $back = route('admin.concerns');
        if (!$m) {
            return redirect($back)->with('flash', ['type' => 'warning', 'msg' => 'Not found.']);
        }
        $logLabel = $kind === 'type' ? 'concern type "' . $m->name . '"' : 'item "' . $m->name . '" of "' . (ConcernType::find($m->type_id)->name ?? '') . '"';
        if ($kind === 'type') {
            if (in_array($m->name, Campus::BUILTIN_TYPES, true)) {
                return redirect($back)->with('flash', ['type' => 'warning', 'msg' => 'Standard concern types cannot be removed. Switch it off instead.']);
            }
            if (Report::where('type', $m->name)->count() > 0) {
                return redirect($back)->with('flash', ['type' => 'warning', 'msg' => 'This concern type has reports, so it cannot be removed. Switch it off instead.']);
            }
            DB::transaction(function () use ($m) {
                foreach (ConcernItem::where('type_id', $m->id)->get() as $it) {
                    ConcernItemRoom::where('item_id', $it->id)->delete();
                }
                ConcernItem::where('type_id', $m->id)->delete();
                ConcernTypeRoom::where('type_id', $m->id)->delete();
                $m->delete();
            });
        } else {
            $type = ConcernType::find($m->type_id);
            if ($m->name === self::PROTECTED_ITEM) {
                return redirect($back)->with('flash', ['type' => 'warning', 'msg' => '"Other" cannot be removed.']);
            }
            if ($type && Report::where('type', $type->name)->where('item', $m->name)->count() > 0) {
                return redirect($back)->with('flash', ['type' => 'warning', 'msg' => 'This item has reports, so it cannot be removed. Switch it off instead.']);
            }
            ConcernItemRoom::where('item_id', $m->id)->delete();
            $m->delete();
        }
        Campus::forget();
        FacilityLog::record('concern', 'Removed ' . $logLabel . '.');
        return redirect($back)->with('flash', ['type' => 'success', 'msg' => ($kind === 'type' ? 'Concern type' : 'Item') . ' removed.']);
    }
}