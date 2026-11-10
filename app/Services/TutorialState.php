<?php

namespace App\Services;

use App\Models\ReportEvent;
use App\Models\User;

/**
 * Remembers, per account, that the welcome tour has been shown (finished or skipped), so it only starts by itself once.
 * Stored in the existing report_events table (code TOUR), so no database change is needed.
 */
class TutorialState
{
    public const CODE = 'TOUR';

    public static function seen(User $u): bool
    {
        return ReportEvent::where('report_code', self::CODE)->where('actor_id', (int) $u->id)->exists();
    }

    public static function markSeen(User $u): void
    {
        if (self::seen($u)) {
            return;
        }
        ReportEvent::create([
            'report_code' => self::CODE,
            'actor_id'    => (int) $u->id,
            'actor_name'  => (string) $u->fullName(),
            'action'      => 'tour_done',
            'detail'      => 'Welcome tour shown.',
        ]);
    }
}
