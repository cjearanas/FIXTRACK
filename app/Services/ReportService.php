<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Support\Campus;
use App\Support\Fx;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything about reports: who sees what, filing, the staff / admin workflow and the numbers on the dashboards.
 */
class ReportService
{
    private static ?Collection $all = null;
    private static ?Collection $users = null;
    private static array $load = [];

    /** Forget cached data (after anything was written) */
    public static function flush(): void
    {
        self::$all = null;
        self::$users = null;
        self::$load = [];
    }

    private static function all(): Collection
    {
        return self::$all ??= Report::all();
    }

    /** Cached lookup used while drawing a page */
    public static function user(?int $id): ?User
    {
        if (!$id) {
            return null;
        }
        self::$users ??= User::all()->keyBy('id');
        return self::$users->get($id);
    }

    // -----------------------------------------------------------------------
    // Who sees which reports
    // -----------------------------------------------------------------------
    /**
     * Admins see the reports of their office (ICTC: technology concerns, GSO: all the others). Staff see their own, the ones assigned to them and open unassigned tasks of their
     * department. Everyone else sees only the reports they filed.
     */
    public static function visible(User $me, ?string $status = null, ?string $view = null): Collection
    {
        $reports = self::all();
        $uid = (int)$me->id;

        if ($me->isAdmin()) {
            $reports = $reports->filter(fn(Report $r) => $me->adminHandles((string)$r->type));
        } else {
            $reports = $reports->filter(function (Report $r) use ($me, $uid) {
                return in_array($uid, array_map('intval', $r->reporters ?? []), true)
                    || (int)$r->assigned_to === $uid
                    || (int)$r->request_from === $uid
                    || ($me->isStaff() && empty($r->assigned_to) && $r->status !== 'Resolved'
                        && Campus::staffCanHandle($me, (string)$r->type));
            });
        }
        if ($view === 'assigned') {
            $reports = $reports->filter(fn(Report $r) => (int)$r->assigned_to === $uid);
        }
        if ($status !== null) {
            $reports = $reports->filter(fn(Report $r) => $r->status === $status);
        }
        // Order: Under Review on top, In Progress in the middle, Resolved at the bottom;
        // inside each group the most-reported first, then the most recent
        $rank = fn(Report $r) => $r->status === 'Under Review' ? 0 : ($r->status === 'Resolved' ? 2 : 1);
        return $reports->sort(function (Report $a, Report $b) use ($rank) {
            return ($rank($a) <=> $rank($b))
                ?: (((int)$b->count ?: 1) <=> ((int)$a->count ?: 1))
                ?: (($b->last_reported_on?->getTimestamp() ?? 0) <=> ($a->last_reported_on?->getTimestamp() ?? 0))
                ?: ($b->id <=> $a->id);
        })->values();
    }

    public static function count(User $me, ?string $status = null, ?string $view = null): int
    {
        return self::visible($me, $status, $view)->count();
    }

    /** Open tasks assigned to this user that are not resolved */
    public static function countActiveTasks(User $me): int
    {
        return self::visible($me)->filter(fn(Report $r) => (int)$r->assigned_to === (int)$me->id && $r->status !== 'Resolved')->count();
    }

    public static function countResolvedByMe(User $me): int
    {
        return self::visible($me)->filter(fn(Report $r) => (int)$r->assigned_to === (int)$me->id && $r->status === 'Resolved')->count();
    }

    /** Open reports nobody is assigned to yet */
    public static function countAvailable(User $me): int
    {
        return self::visible($me)->filter(fn(Report $r) => empty($r->assigned_to) && $r->status !== 'Resolved')->count();
    }

    /** Issues this user filed themselves */
    public static function countReportedBy(User $me): int
    {
        return self::all()->filter(fn(Report $r) => in_array((int)$me->id, array_map('intval', $r->reporters ?? []), true))->count();
    }

    /** What is waiting on the admin: staff requests and finished work */
    public static function adminAlerts(?User $admin = null): array
    {
        $all = self::all();
        if ($admin) {                                           // only the concerns of this admin's office
            $all = $all->filter(fn(Report $r) => $admin->adminHandles((string)$r->type));
        }
        return [
            'requests' => $all->filter(fn(Report $r) => !empty($r->request_from) && empty($r->assigned_to))->count(),
            'resolves' => $all->filter(fn(Report $r) => !empty($r->resolve_request))->count(),
        ];
    }

    // -----------------------------------------------------------------------
    // Job limit
    // -----------------------------------------------------------------------
    /**
     * Unresolved jobs a staff member holds: reports assigned to them that the admin has not marked Resolved yet
     * (a job marked "resolved" by staff still counts until the admin confirms it).
     * $exceptCode leaves one report out, e.g. the report that is being reassigned.
     */
    public static function activeJobs(int $uid, ?string $exceptCode = null): int
    {
        $q = Report::where('assigned_to', $uid)->where('status', '!=', 'Resolved');
        if ($exceptCode !== null) {
            $q->where('code', '!=', $exceptCode);
        }
        return $q->count();
    }

    /** Open tasks this staff member asked to take and the admin has not answered yet */
    public static function pendingRequests(int $uid): int
    {
        return Report::where('request_from', $uid)->whereNull('assigned_to')->count();
    }

    /** Jobs plus open requests the staff member already has */
    public static function jobLoad(User $me): int
    {
        return self::$load[$me->id] ??= self::activeJobs((int)$me->id) + self::pendingRequests((int)$me->id);
    }

    // -----------------------------------------------------------------------
    // Filing a report
    // -----------------------------------------------------------------------
    /** The open (unresolved) report of this same problem that this user already filed, or null */
    public static function ownOpenReport(User $user, string $type, string $item, string $building, string $floor, string $room): ?Report
    {
        $existing = Report::where('status', '!=', 'Resolved')
            ->where('building', $building)->where('floor', $floor)->where('room', $room)
            ->where('type', $type)->where('item', $item)->first();
        return $existing && in_array((int) $user->id, array_map('intval', $existing->reporters ?? []), true) ? $existing : null;
    }

    /** "Room, Floor, Building"; a facility (one "Whole area" floor) reads "Area, Facility" or just "Facility" */
    public static function place(string $room, string $floor, string $building): string
    {
        if ($floor === 'Whole area') {
            return $room === $building ? $building : $room . ', ' . $building;
        }
        return $room . ', ' . $floor . ', ' . $building;
    }

    /**
     * Add a report. If the same issue (building, floor, room, type, item) is already open it is merged into it.
     * Returns ['status' => 'new'|'merged'|'self', 'count' => n, 'code' => 'RPT-001']:
     *   new    = a brand-new report
     *   merged = someone else already reported it, so the report count went up
     *   self   = this user already reported it and it is not resolved yet, so nothing was added (one report per person until it is resolved)
     */
    public static function add(User $user, string $type, string $item, string $building, string $floor,
                               string $room, string $description, array $files): array
    {
        $result = ['status' => 'new', 'count' => 1, 'code' => ''];
        $uid = (int)$user->id;
        $today = now()->toDateString();

        // each photo/video remembers the description written with it, so the popup can show the matching text
        $files = array_map(fn($f) => is_array($f) ? $f + ['text' => $description, 'by' => $user->fullName()] : $f, $files);

        DB::transaction(function () use (&$result, $uid, $type, $item, $building, $floor, $room, $description, $files, $today) {
            $existing = Report::where('status', '!=', 'Resolved')
                ->where('building', $building)->where('floor', $floor)->where('room', $room)
                ->where('type', $type)->where('item', $item)
                ->lockForUpdate()->first();

            if ($existing) {
                $reporters = array_map('intval', $existing->reporters ?? []);
                $already = in_array($uid, $reporters, true);
                if (!$already) {
                    $reporters[] = $uid;
                    $existing->reporters = $reporters;
                    $existing->count = ((int)$existing->count ?: 1) + 1;
                    $existing->last_reported_on = $today;
                }
                if ($already) {                                  // the same person cannot report it twice until it is resolved
                    $result = ['status' => 'self', 'count' => (int)$existing->count, 'code' => $existing->code];
                    return;
                }
                $existing->files = array_merge($existing->files ?? [], $files);
                if ($description !== '') {
                    $notes = $existing->notes ?? [];
                    $notes[] = ['date' => $today, 'text' => $description];
                    $existing->notes = $notes;
                }
                $existing->save();
                $result = ['status' => 'merged', 'count' => (int)$existing->count, 'code' => $existing->code];
                return;
            }

            $max = 0;
            foreach (Report::pluck('code') as $c) {
                $max = max($max, (int)substr((string)$c, 4));
            }
            $code = sprintf('RPT-%03d', $max + 1);
            Report::create([
                'code'             => $code,
                'type'             => $type,
                'item'             => $item,
                'building'         => $building,
                'floor'            => $floor,
                'room'             => $room,
                'location'         => self::place($room, $floor, $building),
                'description'      => $description,
                'files'            => $files,
                'notes'            => [],
                'reporters'        => [$uid],
                'count'            => 1,
                'status'           => 'Under Review',
                'filed_on'         => $today,
                'last_reported_on' => $today,
            ]);
            $result = ['status' => 'new', 'count' => 1, 'code' => $code];
        });
        self::flush();

        // audit trail
        $where = $room . ', ' . $floor . ', ' . $building;
        if ($result['status'] === 'new') {
            AuditLog::record($result['code'], 'filed', $user, 'Report filed: ' . $type . ' (' . $item . ') at ' . $where . '. Under Review.');
        } elseif ($result['status'] === 'merged') {
            AuditLog::record($result['code'], 'reported_again', $user, 'Reported by another person. It now has ' . $result['count'] . ' reports.');
        }

        // Tell the admin about every report, and the matching maintenance staff about new open tasks
        if ($result['status'] === 'new') {
            Notifier::send(Notifier::adminIds($type), 'New report ' . $result['code'] . ': ' . $type . ' (' . $item . ') at ' . $where . '.', $result['code'], 'file-earmark-plus');
            Notifier::send(Notifier::staffIdsFor($type), 'New task you can take: ' . $result['code'] . ', ' . $type . ' at ' . $where . '.', $result['code'], 'tools');
        } elseif ($result['status'] === 'merged') {
            Notifier::send(Notifier::adminIds($type), 'Another report for ' . $result['code'] . ' (' . $type . ' at ' . $where . '). It now has ' . $result['count'] . ' reports.', $result['code'], 'files');
        }
        return $result;
    }

    // -----------------------------------------------------------------------
    // Task workflow (the buttons in the Report details popup)
    // -----------------------------------------------------------------------
    /**
     * Returns a success message, or null if the action isn't allowed (and maybe sets $error).
     *   staff : take (ask for an open task), cancel_request, request_resolve (say the work is finished)
     *   admin : approve_request, reject_request, confirm_resolved, reject_resolved
     */
    public static function workflow(string $code, string $action, User $actor, ?string &$error = null,
                                    array $proof = [], string $remarks = ''): ?string
    {
        $msg = null;
        $alerts = [];                    // [recipients, text, icon], sent after the data is saved
        $logs   = [];                    // [action, detail] for the audit trail, written after the data is saved
        $uid = (int)$actor->id;
        $admin = $actor->isAdmin();

        DB::transaction(function () use ($code, $action, $actor, $uid, $admin, $proof, $remarks, &$msg, &$error, &$alerts, &$logs) {
            $r = Report::where('code', $code)->lockForUpdate()->first();
            if (!$r) {
                return;
            }
            $type     = (string)$r->type;
            $where    = (string)$r->location;
            $assigned = $r->assigned_to ? (int)$r->assigned_to : null;
            $req      = $r->request_from ? (int)$r->request_from : null;
            $open     = $r->status !== 'Resolved';
            $dept     = Campus::department($type);

            if ($admin && !$actor->adminHandles($type)) {            // another office's concern
                $error = 'This concern is handled by the ' . $dept . ' administrator.';
                return;
            }

            if ($action === 'take' && !$admin && $assigned === null && $req === null && $open) {
                if (!Campus::staffCanHandle(User::find($uid), $type)) {
                    $error = 'This task belongs to ' . $dept . ', so only ' . $dept . ' staff can take it.';
                } elseif (self::activeJobs($uid) + self::pendingRequests($uid) >= Fx::MAX_ACTIVE_JOBS) {
                    $error = 'You can only have ' . Fx::MAX_ACTIVE_JOBS . ' jobs at a time (counting tasks you asked for). '
                           . 'Resolve one of your jobs before taking another.';
                } else {
                    $r->request_from = $uid;
                    $r->save();
                    $msg = 'Request sent for ' . $code . '. It becomes yours once the admin approves it.';
                    $logs[] = ['task_requested', 'Asked to take the task.'];
                    $alerts[] = [Notifier::adminIds($type), self::nameOf($uid) . ' asked to take ' . $code . ' (' . $type . ').', 'hand-index'];
                }

            } elseif ($action === 'cancel_request' && !$admin && $req === $uid) {
                $r->request_from = null;
                $r->save();
                $msg = 'Your request for ' . $code . ' was cancelled.';
                $logs[] = ['request_cancelled', 'Cancelled the request to take the task.'];

            } elseif ($action === 'approve_request' && $admin && $req !== null && $assigned === null) {
                $person = User::find($req);
                if ($person && !Campus::staffCanHandle($person, $type)) {
                    $error = $person->fullName() . ' is not in ' . $dept . ', so they cannot handle this task.';
                } elseif ($person && self::activeJobs($req) >= Fx::MAX_ACTIVE_JOBS) {
                    $error = $person->fullName() . ' already has ' . Fx::MAX_ACTIVE_JOBS . ' unresolved jobs and cannot take another one.';
                } elseif ($person && $person->active && $person->isStaff()) {
                    $r->assigned_to = $req;
                    $r->assigned_on = now()->toDateString();
                    $r->request_from = null;
                    if ($r->status === 'Under Review') {
                        $r->status = 'In Progress';
                        $alerts[] = [$r->reporters ?? [], 'Your report ' . $code . ' (' . $type . ' at ' . $where . ') is now In Progress.', 'tools'];
                    }
                    $r->save();
                    $msg = 'Request approved. ' . $code . ' is now assigned to ' . $person->personName() . '.';
                    $logs[] = ['assigned', 'Approved the request of ' . $person->fullName() . '. Assigned to ' . $person->fullName() . ', status ' . $r->status . '.'];
                    $alerts[] = [[(int)$person->id], 'Your request was approved. ' . $code . ' (' . $type . ' at ' . $where . ') is now assigned to you.', 'check-circle'];
                }

            } elseif ($action === 'reject_request' && $admin && $req !== null) {
                $person = User::find($req);
                $r->request_from = null;
                $r->save();
                $msg = 'Request from ' . ($person ? $person->fullName() : 'the staff member') . ' for ' . $code . ' was rejected.';
                $logs[] = ['request_rejected', 'Rejected the request of ' . ($person ? $person->fullName() : 'the staff member') . '.'];
                if ($person) {
                    $alerts[] = [[(int)$person->id], 'Your request to take ' . $code . ' was not approved.', 'x-circle'];
                }

            } elseif ($action === 'request_resolve' && !$admin && $assigned === $uid && $open && empty($r->resolve_request)) {
                if ($remarks === '') {
                    $error = 'Add your remarks about the work done before marking ' . $code . ' as resolved.';
                } elseif (!$proof) {
                    $error = 'Add a photo or video of the finished work before marking ' . $code . ' as resolved.';
                } else {
                    $r->resolve_request = ['by' => $uid, 'date' => now()->toDateString(), 'files' => $proof, 'remarks' => $remarks];
                    $r->sent_back_on = null;
                    $r->save();
                    $msg = $code . ' was marked as resolved. Waiting for the admin to confirm.';
                    $logs[] = ['resolve_submitted', 'Submitted the finished work (' . count($proof) . ' photo/video). Remarks: ' . $remarks];
                    $alerts[] = [Notifier::adminIds($type), self::nameOf($uid) . ' submitted the finished work for ' . $code . '. Please review and confirm.', 'clipboard-check'];
                }

            } elseif ($action === 'confirm_resolved' && $admin && !empty($r->resolve_request)) {
                $rr = $r->resolve_request;
                $r->status          = 'Resolved';
                $r->resolved_on     = now()->toDateString();
                $r->proof           = $rr['files'] ?? [];          // keep the proof of work
                $r->remarks         = $rr['remarks'] ?? '';
                $byStaff            = (int)($rr['by'] ?? 0);
                $r->resolve_request = null;
                $r->save();
                $msg = $code . ' was confirmed as resolved.';
                $logs[] = ['resolved', 'Confirmed as resolved.' . (($rr['remarks'] ?? '') !== '' ? ' Remarks: ' . $rr['remarks'] : '')];
                $alerts[] = [$r->reporters ?? [], 'Good news! Your report ' . $code . ' (' . $type . ' at ' . $where . ') has been resolved.', 'check2-circle'];
                if ($byStaff) {
                    $alerts[] = [[$byStaff], 'The admin confirmed ' . $code . ' as resolved. Thank you!', 'check2-circle'];
                }

            } elseif ($action === 'reject_resolved' && $admin && !empty($r->resolve_request)) {
                $by = User::find((int)($r->resolve_request['by'] ?? 0));
                $r->resolve_request = null;
                $r->sent_back_on = now()->toDateString();
                $r->save();
                if ($by) {
                    $alerts[] = [[(int)$by->id], $code . ' was sent back by the admin. Please check the work and submit it again.', 'arrow-counterclockwise'];
                }
                $msg = $code . ' was sent back to ' . ($by ? $by->fullName() : 'the staff member') . '. It stays In Progress.';
                $logs[] = ['sent_back', 'Sent the work back to ' . ($by ? $by->fullName() : 'the staff member') . '. Stays In Progress.'];
            }
        });

        foreach ($logs as [$what, $detail]) {
            AuditLog::record($code, $what, $actor, $detail);
        }
        foreach ($alerts as [$to, $text, $icon]) {
            Notifier::send($to, $text, $code, $icon);
        }
        self::flush();
        return $msg;
    }

    /**
     * Admin: change a report's status and assign the work to a maintenance staff member.
     * Returns [type, message] for the flash banner.
     */
    public static function adminUpdate(string $code, string $status, ?int $assignee, ?User $actor = null): array
    {
        $report = Report::where('code', $code)->first();

        if ($report && $actor && !$actor->adminHandles((string)$report->type)) {
            return ['warning', 'This concern is handled by the ' . Campus::department((string)$report->type) . ' administrator.'];
        }

        // A job becomes Resolved only when the maintenance staff submit the work and the admin confirms it
        if ($status === 'Resolved' && ($report->status ?? '') !== 'Resolved') {
            return ['warning', 'A task can only be resolved after the maintenance staff submit the finished work. Use "Confirm resolved" on the task.'];
        }
        if (!$report || !isset(Fx::STATUSES[$status])) {
            return ['warning', 'That change could not be saved.'];
        }

        $prev = $report->assigned_to ? (int)$report->assigned_to : null;
        $type = (string)$report->type;

        // Work can only be In Progress when someone is assigned to it
        if ($assignee === null && $status === 'In Progress') {
            if ($prev === null) {
                return ['warning', 'Assign a maintenance staff member first. ' . $code . ' moves to In Progress once it is assigned.'];
            }
            $status = 'Under Review';                                   // assignment removed
        }

        $person = null;
        if ($assignee !== null && $assignee !== $prev) {                // an unchanged assignment is always fine
            $person = User::find($assignee);
            if (!$person || !$person->active || !$person->isStaff()) {
                return ['warning', 'That change could not be saved.'];
            }
            // technology concerns go to ICTC staff, everything else to GSO staff
            if (!Campus::staffCanHandle($person, $type)) {
                return ['warning', $code . ' belongs to ' . Campus::department($type) . '. Please choose a staff member from ' . Campus::department($type) . '.'];
            }
            // a staff member can hold only MAX_ACTIVE_JOBS unresolved jobs at a time
            if ($status !== 'Resolved' && self::activeJobs($assignee, $code) >= Fx::MAX_ACTIVE_JOBS) {
                return ['warning', $person->fullName() . ' already has ' . Fx::MAX_ACTIVE_JOBS
                    . ' unresolved jobs. Choose another staff member, or wait until one of those jobs is resolved.'];
            }
        }

        $before = $report->status;
        DB::transaction(function () use ($code, $status, $assignee, $prev) {
            $r = Report::where('code', $code)->lockForUpdate()->first();
            if ($r->status !== $status) {
                $r->resolve_request = null;                             // the admin changed the status, so the request is settled
            }
            $r->status = $status;
            if ($assignee !== $prev) {
                $r->assigned_to = $assignee;
                $r->assigned_on = $assignee === null ? null : now()->toDateString();
                if ($assignee !== null && $r->status === 'Under Review') {
                    $r->status = 'In Progress';
                }
                $r->request_from = null;
                $r->resolve_request = null;
            }
            $r->save();
        });
        self::flush();

        // Tell the people who reported it when work on it starts
        $after = Report::where('code', $code)->first();
        if ($after && $before !== $after->status) {
            AuditLog::record($code, 'status_changed', $actor, 'Status changed from ' . $before . ' to ' . $after->status . '.');
        }
        if ($assignee !== $prev) {
            if ($assignee !== null) {
                AuditLog::record($code, 'assigned', $actor, 'Assigned to ' . ($person ? $person->fullName() : self::nameOf($assignee)) . '.');
            } else {
                AuditLog::record($code, 'unassigned', $actor, 'Assignment removed from ' . self::nameOf((int) $prev) . '.');
            }
        }
        if ($after && $before !== 'In Progress' && $after->status === 'In Progress') {
            Notifier::send($after->reporters ?? [], 'Your report ' . $code . ' (' . $type . ' at ' . $after->location . ') is now In Progress.', $code, 'tools');
        }
        if ($assignee !== $prev) {
            if ($assignee !== null) {
                Notifier::send([$assignee], $code . ' was assigned to you: ' . $type . ' at ' . $report->location . '.', $code, 'person-check');
            }
            if ($prev !== null) {
                Notifier::send([$prev], $code . ' was taken off your list by the admin.', $code, 'person-dash');
            }
            $msg = $assignee === null
                ? 'Assignment removed from ' . $code . '.'
                : $code . ' was assigned to ' . $person->fullName() . ' and it is now In Progress.';
        } else {
            $msg = $code . ' was updated.';
        }
        return ['success', $msg];
    }

    private static function nameOf(int $uid): string
    {
        $u = User::find($uid);
        return $u ? $u->personName() : 'Someone';
    }

    // -----------------------------------------------------------------------
    // Data for one report row + the Report details popup
    // -----------------------------------------------------------------------
    /** Returns ['detail' => popup data, 'line', 'icon', 'line2' => the small text lines under the row title] */
    public static function present(Report $r, User $me): array
    {
        $badge = Fx::STATUSES[$r->status]['badge'] ?? 'secondary';
        $admin = $me->isAdmin();
        $staff = $me->isStaff();
        $open  = $r->status !== 'Resolved';
        $type  = (string)$r->type;

        $reporters = [];
        if ($admin) {                                           // only admins see who reported
            foreach ($r->reporters ?? [] as $rid) {
                if ($usr = self::user((int)$rid)) {
                    $reporters[] = $usr->fullName() . ' (' . $usr->role . ')';
                }
            }
        }

        $assignedId = $r->assigned_to ? (int)$r->assigned_to : null;
        $assignee   = self::user($assignedId);
        $mine       = $assignedId !== null && $assignedId === (int)$me->id;
        $reqId      = $r->request_from ? (int)$r->request_from : null;
        $reqUser    = self::user($reqId);
        $reqByMe    = $reqId !== null && $reqId === (int)$me->id;

        $line = '';
        $icon = 'bi-person-gear';
        if ($assignedId !== null) {
            $line = ($admin || $staff) ? 'Assigned to ' . ($mine ? 'you' : ($assignee ? $assignee->fullName() : 'unknown')) : '';
        } elseif ($reqId !== null) {
            $icon = 'bi-hourglass-split';
            if ($admin) {
                $line = ($reqUser ? $reqUser->fullName() : 'A staff member') . ' requested to take this task';
            } elseif ($reqByMe) {
                $line = 'You requested to take this task — awaiting admin approval';
            } elseif ($staff) {
                $line = 'Another staff member requested this task';
            }
        } elseif ($open && ($admin || $staff)) {
            $icon = 'bi-person-plus';
            $line = 'Unassigned' . ($staff ? ' — available to take' : '');
        }

        // Staff said the work is finished and the admin still has to confirm it
        $rr     = $r->resolve_request ?: null;
        $rrUser = $rr ? self::user((int)($rr['by'] ?? 0)) : null;
        $rrByMe = $rr && (int)($rr['by'] ?? 0) === (int)$me->id;
        $line2  = '';
        if ($rr && $admin) {
            $line2 = 'Marked resolved by ' . ($rrUser ? $rrUser->fullName() : 'a staff member') . ' — awaiting your confirmation';
        } elseif ($rrByMe) {
            $line2 = 'You marked this as resolved — awaiting admin confirmation';
        }

        $texts = array_merge([(string)$r->description], array_column($r->notes ?? [], 'text'));
        $texts = array_values(array_filter($texts, fn($t) => $t !== ''));

        // Older reports have photos without their description: if there is one photo per description, pair them in order
        $files = $r->files ?? [];
        $untagged = !empty($files) && count(array_filter($files, fn($f) => is_array($f) && !empty($f['text']))) === 0;
        if ($untagged && count($files) === count($texts)) {
            foreach ($files as $i => $f) {
                if (is_array($f)) { $files[$i]['text'] = $texts[$i]; }
            }
        }
        if (!$admin) {                                          // only admins may see who filed each photo
            foreach ($files as $i => $f) {
                if (is_array($f)) { unset($files[$i]['by']); }
            }
        }
        $canAssignHere = $staff && $open && !$assignedId && !$reqId && Campus::staffCanHandle($me, $type);

        $detail = [
            'code'           => (string)$r->code,
            'type'           => $type,
            'item'           => (string)$r->item,
            'location'       => (string)$r->location,
            'filed'          => ($r->filed_on ?? $r->created_at)->format('M j, Y'),
            'status'         => (string)$r->status,
            'badge'          => $badge,
            'count'          => (int)($r->count ?: 1),
            'descriptions'   => $texts,
            'files'          => $files,
            'reporters'      => $reporters,
            'viewer'         => $admin ? 'admin' : ($staff ? 'staff' : 'user'),
            'assigned'       => ($admin || $staff) ? ($mine ? 'You' : ($assignee ? $assignee->fullName() : '')) : '',   // reporters never see who the task is assigned to
            'assignedId'     => (int)$assignedId,
            'assignState'    => $assignedId ? 'accepted' : '',
            'mine'           => $mine,
            'hasRequest'     => $reqId !== null,
            'requestName'    => $admin ? ($reqUser ? $reqUser->fullName() : 'A staff member') : ($reqByMe ? 'You' : ''),
            'requestedByMe'  => $reqByMe,
            'canTake'        => $canAssignHere && self::jobLoad($me) < Fx::MAX_ACTIVE_JOBS,
            'atLimit'        => $canAssignHere && self::jobLoad($me) >= Fx::MAX_ACTIVE_JOBS,
            'dept'           => Campus::department($type),
            'maxJobs'        => Fx::MAX_ACTIVE_JOBS,
            'resolvePending' => (bool)$rr,
            'proof'          => $rr['files'] ?? ($r->proof ?? []),
            'remarks'        => $rr['remarks'] ?? (string)$r->remarks,
            'resolveBy'      => $admin ? ($rrUser ? $rrUser->fullName() : 'A staff member') : ($rrByMe ? 'You' : ''),
            'sentBack'       => $mine && !empty($r->sent_back_on),
            'canUpdate'      => $admin,
        ];

        return ['detail' => $detail, 'line' => $line, 'icon' => $icon, 'line2' => $line2, 'badge' => $badge];
    }
}