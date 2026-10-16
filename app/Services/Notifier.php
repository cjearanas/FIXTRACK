<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use App\Support\Campus;
use App\Support\Fx;

/** The notification bell: who gets told what. */
class Notifier
{
    /** Send the same notification to one or more accounts */
    public static function send(array $userIds, string $text, string $code = '', string $icon = 'bell'): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        foreach ($userIds as $uid) {
            AppNotification::create([
                'user_id' => $uid,
                'text'    => mb_substr($text, 0, 500),
                'code'    => $code,
                'icon'    => $icon,
                'is_read' => false,
            ]);

            // keep only the latest 100 per person so the table stays small
            $keep = AppNotification::where('user_id', $uid)->orderByDesc('id')->limit(100)->pluck('id');
            if ($keep->count() >= 100) {
                AppNotification::where('user_id', $uid)->where('id', '<', (int)$keep->last())->delete();
            }
        }
    }

    /** Active administrators; with a concern type only the admin office that handles it (ICTC or GSO) */
    public static function adminIds(?string $concernType = null): array
    {
        $ids = [];
        foreach (User::where('role', 'Administrator')->where('active', true)->get() as $admin) {
            if ($concernType === null || $admin->adminHandles($concernType)) {
                $ids[] = (int)$admin->id;
            }
        }
        return $ids;
    }

    /** Active maintenance staff who may work on this concern type (same department as the concern) */
    public static function staffIdsFor(string $concernType): array
    {
        return User::where('role', 'Staff')->where('active', true)
            ->where('department', Campus::department($concernType))
            ->pluck('id')->map(fn($i) => (int)$i)->all();
    }

    /** Newest first */
    public static function listFor(int $uid, int $limit = 15): array
    {
        return AppNotification::where('user_id', $uid)->orderByDesc('id')->limit($limit)->get()
            ->map(fn($n) => [
                'id'   => (int)$n->id,
                'text' => $n->text,
                'icon' => $n->icon ?: 'bell',
                'time' => Fx::timeAgo($n->created_at),
                'read' => (bool)$n->is_read,
            ])->all();
    }

    public static function unread(int $uid): int
    {
        return AppNotification::where('user_id', $uid)->where('is_read', false)->count();
    }

    /** Mark one notification (or all, when $id is null) as read. Returns the report code it was about. */
    public static function mark(int $uid, ?int $id = null): string
    {
        $q = AppNotification::where('user_id', $uid);
        if ($id !== null) {
            $q->where('id', $id);
        }
        $code = $id !== null ? (string)optional((clone $q)->first())->code : '';
        $q->update(['is_read' => true]);
        return $code;
    }
}