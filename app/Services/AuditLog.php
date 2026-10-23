<?php

namespace App\Services;

use App\Models\ReportEvent;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The audit trail: who did what to a report, and when. Written by ReportService, read by the printable report and the exports.
 */
class AuditLog
{
    /** action => label shown on the printout */
    public const ACTIONS = [
        'filed'            => 'Report filed',
        'reported_again'   => 'Reported again',
        'details_added'    => 'Details added',
        'task_requested'   => 'Task requested',
        'request_cancelled' => 'Request cancelled',
        'request_rejected' => 'Request rejected',
        'assigned'         => 'Assigned',
        'unassigned'       => 'Assignment removed',
        'status_changed'   => 'Status changed',
        'resolve_submitted' => 'Work submitted',
        'sent_back'        => 'Sent back',
        'resolved'         => 'Resolved',
    ];

    public static function record(string $code, string $action, ?User $actor, string $detail = ''): void
    {
        ReportEvent::create([
            'report_code' => $code,
            'actor_id'    => $actor ? (int) $actor->id : null,
            'actor_name'  => $actor ? (string) $actor->fullName() : '',
            'action'      => $action,
            'detail'      => $detail,
        ]);
    }

    /** Events of the given report codes: [code => [event, event, ...]] oldest first */
    public static function forCodes(array $codes): array
    {
        if (!$codes) {
            return [];
        }
        $out = [];
        $rows = ReportEvent::whereIn('report_code', array_values($codes))->get()
            ->sort(fn($a, $b) => $a->id <=> $b->id);                 // oldest first (ids grow with time)
        foreach ($rows as $e) {
            $out[$e->report_code][] = $e;
        }
        return $out;
    }

    public static function label(string $action): string
    {
        return self::ACTIONS[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }
}
