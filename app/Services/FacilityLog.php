<?php

namespace App\Services;

use App\Models\ReportEvent;
use App\Models\User;

/**
 * Who changed the facilities (buildings, floors, rooms) or the concern types and items, and when.
 * Stored in the same table as the report audit trail (report_events) under the code FACILITY,
 * so no database change is needed. kind = 'facility' | 'concern'.
 */
class FacilityLog
{
    public const CODE = 'FACILITY';

    public static function record(string $kind, string $text): void
    {
        $actor = auth()->user();
        ReportEvent::create([
            'report_code' => self::CODE,
            'actor_id'    => $actor ? (int) $actor->id : null,
            'actor_name'  => $actor ? (string) $actor->fullName() : '',
            'action'      => $kind === 'concern' ? 'concern_change' : 'facility_change',
            'detail'      => $text,
        ]);
    }

    /** Latest changes, newest first. $contains narrows it to lines that mention that text (e.g. one building). */
    public static function recent(string $kind, int $limit = 15, ?string $contains = null): array
    {
        $q = ReportEvent::where('report_code', self::CODE)
            ->where('action', $kind === 'concern' ? 'concern_change' : 'facility_change');
        if ($contains !== null && $contains !== '') {
            $q = $q->where('detail', 'like', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $contains) . '%');
        }
        $rows = $q->orderByDesc('id')->limit($limit)->get();
        $offices = [];
        $out = [];
        foreach ($rows as $e) {
            $id = (int) $e->actor_id;
            if ($id && !array_key_exists($id, $offices)) {
                $u = User::find($id);
                $offices[$id] = $u ? $u->adminOffice() : null;
            }
            $out[] = ['when' => $e->created_at, 'who' => $e->actor_name ?: 'Unknown', 'office' => $offices[$id] ?? null, 'what' => (string) $e->detail];
        }
        return $out;
    }
}
