<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use App\Services\ReportService;
use App\Services\Uploads;
use App\Support\Campus;
use App\Support\Fx;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Maintenance Log (every role; each one sees its own reports) */
    public function index(Request $request)
    {
        $me   = $request->user();
        // Staff shortcut: ?view=assigned shows only the tasks assigned to the logged-in account
        $view = ($me->isStaff() && $request->query('view') === 'assigned') ? 'assigned' : null;

        if ($view === 'assigned') {
            // Assigned Task: only the jobs the staff member is working on right now
            $tabs = ['progress' => ['label' => 'In Progress', 'status' => 'In Progress']];
        } else {
            $tabs = ['all' => ['label' => 'All', 'status' => null]];
            foreach (Fx::STATUSES as $label => $s) {
                $tabs[$s['tab']] = ['label' => $label, 'status' => $label];
            }
        }
        foreach ($tabs as $id => $tab) {
            $tabs[$id]['reports'] = ReportService::visible($me, $tab['status'], $view);
        }

        return view('log.index', [
            'me'        => $me,
            'view'      => $view,
            'pageTitle' => $view === 'assigned' ? 'Assigned Task' : 'Maintenance Log',
            'tabs'      => $tabs,
        ]);
    }

    // -----------------------------------------------------------------------
    // Printable report and data export (admin accounts, Maintenance Log page)
    // -----------------------------------------------------------------------
    /** The reports an admin asked for: their own office only, optionally one status and a filing-date range */
    private function reportSelection(Request $request): array
    {
        $me     = $request->user();
        $status = (string) $request->query('status', '');
        $status = isset(Fx::STATUSES[$status]) ? $status : null;
        $date   = function (string $key) use ($request) {
            $v = (string) $request->query($key, '');
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : null;
        };
        $from = $date('from');
        $to   = $date('to');

        $reports = ReportService::visible($me, $status)
            ->filter(function ($r) use ($from, $to) {
                $d = $r->filed_on ? $r->filed_on->toDateString() : '';
                return ($from === null || $d >= $from) && ($to === null || $d <= $to);
            })
            ->sort(fn($a, $b) => strcmp((string) $a->code, (string) $b->code))
            ->values();

        return [$reports, ['status' => $status, 'from' => $from, 'to' => $to]];
    }

    private function assigneeName($report): string
    {
        $u = $report->assigned_to ? ReportService::user((int) $report->assigned_to) : null;
        return $u ? (string) $u->fullName() : '';
    }

    /** Printer-friendly report with the audit trail of every report */
    public function printReport(Request $request)
    {
        $me = $request->user();
        [$reports, $filters] = $this->reportSelection($request);
        $audit  = $request->query('audit', '1') !== '0';
        $events = $audit ? AuditLog::forCodes($reports->pluck('code')->all()) : [];

        $counts = ['Under Review' => 0, 'In Progress' => 0, 'Resolved' => 0];
        foreach ($reports as $r) {
            $counts[$r->status] = ($counts[$r->status] ?? 0) + 1;
        }

        $assignees = [];
        foreach ($reports as $r) {
            $assignees[$r->code] = $this->assigneeName($r);
        }

        // ---- analytics for the printed report (built from the reports that are on the page) ----
        $total  = $reports->count();
        $pct    = fn(int $a, int $b) => $b > 0 ? (int) round($a / $b * 100) : 0;
        $byMonth = $reports->count() && $reports->min('filed_on') && \Carbon\Carbon::parse($reports->min('filed_on'))->diffInDays(\Carbon\Carbon::parse($reports->max('filed_on'))) > 45;
        $daily = [];
        foreach ($reports as $r) {
            if (!$r->filed_on) { continue; }
            $d = \Carbon\Carbon::parse($r->filed_on);
            $k = $byMonth ? $d->format('Y-m') : $d->format('Y-m-d');
            $daily[$k] = ['label' => $byMonth ? $d->format('M Y') : $d->format('M j'), 'n' => ($daily[$k]['n'] ?? 0) + 1];
        }
        ksort($daily);
        $rank = function (callable $key, callable $label, callable $sub) use ($reports) {
            $l = [];
            foreach ($reports as $r) {
                $k = $key($r);
                $l[$k] ??= ['label' => $label($r), 'sub' => $sub($r), 'n' => 0];
                $l[$k]['n']++;
            }
            usort($l, fn($a, $b) => $b['n'] <=> $a['n']);
            return array_slice($l, 0, 5);
        };
        $topRooms = $rank(fn($r) => $r->building . '|' . $r->room, fn($r) => $r->room, fn($r) => $r->building);
        $topItems = $rank(fn($r) => $r->type . '|' . $r->item, fn($r) => trim((string) $r->item) !== '' ? $r->item : $r->type, fn($r) => $r->type);
        $topTypes = $rank(fn($r) => (string) $r->type, fn($r) => (string) $r->type, fn($r) => \App\Support\Campus::department((string) $r->type));

        // completion rate and tasks completed for every maintenance staff member who holds a report here
        $staffRows = [];
        foreach ($reports as $r) {
            if (!$r->assigned_to) { continue; }
            $id = (int) $r->assigned_to;
            $staffRows[$id] ??= ['name' => $this->assigneeName($r) ?: 'Unknown', 'assigned' => 0, 'done' => 0, 'open' => 0];
            $staffRows[$id]['assigned']++;
            $r->status === 'Resolved' ? $staffRows[$id]['done']++ : $staffRows[$id]['open']++;
        }
        foreach ($staffRows as &$sr) { $sr['rate'] = $pct($sr['done'], $sr['assigned']); }
        unset($sr);
        usort($staffRows, fn($a, $b) => [$b['done'], $b['rate']] <=> [$a['done'], $a['rate']]);
        $assignedTotal = array_sum(array_column($staffRows, 'assigned'));
        $doneTotal     = array_sum(array_column($staffRows, 'done'));

        return view('log.print', [
            'daily'     => array_values($daily),
            'byMonth'   => $byMonth,
            'topRooms'  => $topRooms,
            'topItems'  => $topItems,
            'topTypes'  => $topTypes,
            'staffRows' => $staffRows,
            'completion' => $pct((int) ($counts['Resolved'] ?? 0), $total),
            'staffCompletion' => $pct($doneTotal, $assignedTotal),
            'doneTotal' => $doneTotal,
            'me'        => $me,
            'office'    => $me->adminOffice() ?: 'All offices',
            'reports'   => $reports,
            'filters'   => $filters,
            'audit'     => $audit,
            'events'    => $events,
            'counts'    => $counts,
            'assignees' => $assignees,
            'generated' => now()->format('F j, Y g:i A'),
        ]);
    }

    /** Excel (.xlsx) download (CSV if the server cannot build it): kind=reports (one row per report) or kind=audit (one row per audit event) */
    public function exportCsv(Request $request)
    {
        [$reports, $filters] = $this->reportSelection($request);
        $kind = $request->query('kind') === 'audit' ? 'audit' : 'reports';
        $name = 'fixtrack-' . ($kind === 'audit' ? 'audit-trail' : 'reports') . '-' . now()->format('Y-m-d') . '.csv';

        // a cell that starts with = + - @ would run as a formula in Excel, so it gets a leading apostrophe
        $safe = fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;

        $rows = [];
        if ($kind === 'reports') {
            $rows[] = ['Report ID', 'Concern type', 'Item', 'Building', 'Floor', 'Room', 'Status', 'Reports', 'Description',
                       'Filed on', 'Last reported', 'Assigned to', 'Assigned on', 'Resolved on', 'Remarks'];
            foreach ($reports as $r) {
                $rows[] = [$r->code, $r->type, $r->item, $r->building, $r->floor, $r->room, $r->status, (int) $r->count, $r->description,
                           $r->filed_on ? $r->filed_on->toDateString() : '', $r->last_reported_on ? $r->last_reported_on->toDateString() : '',
                           $this->assigneeName($r), $r->assigned_on ? $r->assigned_on->toDateString() : '',
                           $r->resolved_on ? $r->resolved_on->toDateString() : '', $r->remarks];
            }
        } else {
            $rows[] = ['Report ID', 'Date and time', 'Action', 'Done by', 'Details'];
            foreach (AuditLog::forCodes($reports->pluck('code')->all()) as $code => $list) {
                foreach ($list as $e) {
                    $rows[] = [$code, (string) $e->created_at, AuditLog::label((string) $e->action), $e->actor_name, $e->detail];
                }
            }
        }

        // Excel file: the columns are sized to fit, so no cell shows "####". Falls back to CSV if the server cannot zip.
        if (\App\Services\XlsxWriter::available()) {
            $file = \App\Services\XlsxWriter::build($rows, $kind === 'audit' ? 'Audit trail' : 'Reports');
            $xlsx = preg_replace('/\.csv$/', '.xlsx', $name);
            return response()->download($file, $xlsx, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");                       // UTF-8 byte order mark so Excel reads accents correctly
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn($v) => $safe((string) $v), $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Report an Issue: the 3-step wizard */
    public function create(Request $request)
    {
        $campus = Campus::layout();
        $items  = Campus::concernItems();

        $roomTypes = [];
        $itemOverrides = [];
        foreach ($campus as $bName => $floors) {
            foreach ($floors as $fName => $rooms) {
                foreach ($rooms as $rm) {
                    $roomTypes[$bName . '|' . $fName . '|' . $rm] = Campus::roomConcerns($rm, $bName, $fName);   // keyed by place: room names repeat
                    // items that differ from the usual list of the type (by room kind, or items limited to chosen rooms)
                    foreach ($roomTypes[$bName . '|' . $fName . '|' . $rm] as $t) {
                        $list = Campus::roomItems($rm, $t, $bName, $fName);
                        if ($list !== ($items[$t] ?? [])) {
                            $itemOverrides[$bName . '|' . $fName . '|' . $rm][$t] = $list;
                        }
                    }
                }
            }
        }

        // Building photos: one uploaded on the Facilities page, else a file in public/images, else a drawn placeholder
        $uploaded = [];
        try {
            foreach (\App\Models\Building::all() as $bd) {
                $uploaded[$bd->name] = $bd->photo;
            }
        } catch (\Throwable $e) {
        }
        $buildingImages = [];
        foreach (array_keys($campus) as $b) {
            $buildingImages[$b] = Campus::buildingImage($b, $uploaded[$b] ?? null);
        }

        $old = array_merge(
            ['building' => '', 'floor' => '', 'room' => '', 'type' => '', 'item' => '', 'item_other' => '', 'description' => ''],
            (array)session('old_report', [])
        );

        return view('report.create', [
            'campus'         => $campus,
            'items'          => $items,
            'roomTypes'      => $roomTypes,
            'itemOverrides'  => $itemOverrides,
            'buildingImages' => $buildingImages,
            'old'            => $old,
            'errorsList'     => (array)session('report_errors', []),
        ]);
    }

    /** Checks one report's fields. Returns [errors, cleaned fields, the item text to save]. */
    private function checkReport($user, array $in): array
    {
        $campus = Campus::layout();
        $items  = Campus::concernItems();
        $errors = [];
        $old    = [];
        foreach (['building', 'floor', 'room', 'type', 'item', 'item_other', 'description'] as $key) {
            $old[$key] = trim((string)($in[$key] ?? ''));
        }
        $old['item_other'] = mb_substr(preg_replace('/\s+/', ' ', $old['item_other']), 0, 50);

        if (!isset($campus[$old['building']])) {
            $errors[] = 'Please select a building.';
        } elseif (!isset($campus[$old['building']][$old['floor']])) {
            $errors[] = 'Please select a floor.';
        } elseif (!in_array($old['room'], $campus[$old['building']][$old['floor']], true)) {
            $errors[] = 'Please select a room.';
        }
        if (!isset($items[$old['type']]) || !in_array($old['type'], Campus::roomConcerns($old['room'], $old['building'], $old['floor']), true)) {
            $errors[] = 'Please select a concern type that fits the room.';
        } elseif (!in_array($old['item'], Campus::roomItems($old['room'], $old['type'], $old['building'], $old['floor']), true)) {
            $errors[] = 'Please select an item.';
        } elseif ($old['item'] === 'Other' && $old['item_other'] === '') {
            $errors[] = 'Please type the specific item you are reporting.';
        }
        if ($old['description'] === '') {
            $errors[] = 'Please describe your concern.';
        } elseif (mb_strlen($old['description']) > 1000) {
            $errors[] = 'Description is too long (max 1000 characters).';
        }

        // the typed item: "Other" concern type saves just the text, "Other" item of a type saves "Other: text"
        $item = $old['item'];
        if ($item === 'Other') {
            $item = $old['type'] === 'Other' ? $old['item_other'] : 'Other: ' . $old['item_other'];
        }

        // one report per person for the same problem until it is resolved
        if (!$errors && ($mine = ReportService::ownOpenReport($user, $old['type'], $item, $old['building'], $old['floor'], $old['room']))) {
            $errors[] = 'You already reported this problem (' . $mine->code . ') and it is not resolved yet. If it breaks again after this one is resolved, you can report it again.';
        }
        return [$errors, $old, $item];
    }

    public function store(Request $request)
    {
        [$errors, $old, $item] = $this->checkReport($request->user(), $request->all());

        $saved = [];
        if (!$errors) {
            $saved = Uploads::saveMany($request->file('files'), $errors);
            if (!$errors && !$saved) {
                $errors[] = 'Please attach at least one photo or video of the problem.';
            }
        }

        if ($errors) {
            return redirect()->route('report.create')->with('report_errors', $errors)->with('old_report', $old);
        }

        $res = ReportService::add($request->user(), $old['type'], $item, $old['building'], $old['floor'],
            $old['room'], $old['description'], $saved);

        if ($res['status'] === 'self') {                         // someone filed the same thing a moment ago
            return redirect()->route('report.create')->with('report_errors', ['You already reported this problem (' . $res['code'] . ') and it is not resolved yet. If it breaks again after this one is resolved, you can report it again.'])->with('old_report', $old);
        }

        return redirect()->route('log', ['submitted' => $res['status'] === 'new' ? '1' : $res['status'], 'n' => $res['count']]);
    }

    /** Several reports sent at once from the "Report multiple problems" list. Answers with JSON. */
    public function storeMany(Request $request)
    {
        $user = $request->user();
        $list = $request->input('reports', []);
        if (!is_array($list) || !$list) {
            return response()->json(['ok' => false, 'general' => 'Your list is empty.'], 422);
        }
        if (count($list) > 10) {
            return response()->json(['ok' => false, 'general' => 'You can send up to 10 reports at once.'], 422);
        }

        $errs = [];
        $clean = [];
        $seen = [];
        foreach (array_values($list) as $i => $in) {
            [$e, $old, $item] = $this->checkReport($user, is_array($in) ? $in : []);
            $key = implode('|', [$old['building'], $old['floor'], $old['room'], $old['type'], $item]);
            if (!$e && isset($seen[$key])) {
                $e[] = 'This is the same problem as report #' . ($seen[$key] + 1) . ' in your list.';
            }
            $seen[$key] = $seen[$key] ?? $i;
            $files = $request->file("reports.$i.files");
            if (!$e && empty($files)) {
                $e[] = 'Please attach at least one photo or video of the problem.';
            }
            if ($e) { $errs[$i] = $e; }
            $clean[$i] = [$old, $item, $files];
        }
        if ($errs) {
            return response()->json(['ok' => false, 'errors' => $errs], 422);
        }

        $saved = [];
        foreach ($clean as $i => [$old, $item, $files]) {
            $e = [];
            $saved[$i] = Uploads::saveMany($files, $e);
            if ($e || !$saved[$i]) {
                return response()->json(['ok' => false, 'errors' => [$i => $e ?: ['Please attach at least one photo or video of the problem.']]], 422);
            }
        }

        $done = 0;
        foreach ($clean as $i => [$old, $item]) {
            $res = ReportService::add($user, $old['type'], $item, $old['building'], $old['floor'], $old['room'], $old['description'], $saved[$i]);
            if ($res['status'] !== 'self') { $done++; }
        }

        return response()->json(['ok' => true, 'redirect' => route('log', ['submitted' => 'many', 'n' => $done])]);
    }
}