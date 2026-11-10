<?php

namespace App\Services;

use App\Models\ReportEvent;
use App\Models\User;

/**
 * Remembers, per account and per page, that a welcome tour has been shown (finished or skipped), so it only starts by itself once.
 * Stored in the existing report_events table (code TOUR), so no database change is needed.
 */
class TutorialState
{
    public const CODE  = 'TOUR';
    public const PAGES = ['dashboard', 'report', 'log'];

    public static function seen(User $u, string $page = 'dashboard'): bool
    {
        // 'tour_done' is what the first version (dashboard only) wrote
        $actions = $page === 'dashboard' ? ['tour_dashboard', 'tour_done'] : ['tour_' . $page];
        return ReportEvent::where('report_code', self::CODE)->where('actor_id', (int) $u->id)->whereIn('action', $actions)->exists();
    }

    public static function markSeen(User $u, string $page = 'dashboard'): void
    {
        if (!in_array($page, self::PAGES, true) || self::seen($u, $page)) {
            return;
        }
        ReportEvent::create([
            'report_code' => self::CODE,
            'actor_id'    => (int) $u->id,
            'actor_name'  => (string) $u->fullName(),
            'action'      => 'tour_' . $page,
            'detail'      => 'Welcome tour shown on the ' . $page . ' page.',
        ]);
    }
}