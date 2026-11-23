<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

/**
 * Maintenance mode with role-based access.
 * The ICTC administrator turns it on and chooses which roles can still use the system; everyone else sees the
 * maintenance page. The ICTC administrator is never blocked. Saved in a small file (no database change needed).
 */
class Maintenance
{
    public const ROLES = [
        'ictc'  => 'ICTC Administrator',
        'gso'   => 'GSO Administrator',
        'staff' => 'Maintenance Staff',
        'user'  => 'Users (students and faculty)',
    ];

    private static ?array $cache = null;

    private static function path(): string
    {
        return storage_path('app/maintenance.json');
    }

    public static function settings(): array
    {
        if (self::$cache === null) {
            $d = [];
            if (is_file(self::path())) {
                $d = json_decode((string) @file_get_contents(self::path()), true) ?: [];
            }
            self::$cache = array_merge(['on' => false, 'message' => '', 'back_at' => '', 'allow' => ['ictc'], 'by' => '', 'since' => ''], $d);
            self::$cache['allow'] = array_values(array_unique(array_merge(['ictc'], array_intersect((array) self::$cache['allow'], array_keys(self::ROLES)))));
        }
        return self::$cache;
    }

    public static function save(array $s): void
    {
        $dir = dirname(self::path());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(self::path(), json_encode($s, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        self::$cache = null;
    }

    /** Is maintenance on right now? (it ends by itself at the "back at" time, if one was set) */
    public static function active(): bool
    {
        $s = self::settings();
        if (!$s['on']) {
            return false;
        }
        $end = self::endsAt();
        return !$end || now()->lt($end);
    }

    public static function endsAt(): ?Carbon
    {
        $b = (string) self::settings()['back_at'];
        try {
            return $b !== '' ? Carbon::parse($b) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function roleOf(User $u): string
    {
        if ($u->isAdmin()) {
            return $u->adminOffice() === 'GSO' ? 'gso' : 'ictc';
        }
        return $u->isStaff() ? 'staff' : 'user';
    }

    /** Is this account kept out while maintenance is on? */
    public static function blocks(User $u): bool
    {
        if (!self::active()) {
            return false;
        }
        $r = self::roleOf($u);
        return $r !== 'ictc' && !in_array($r, self::settings()['allow'], true);
    }

    /** Names of the roles that are kept out */
    public static function blockedNames(): array
    {
        $allow = self::settings()['allow'];
        return array_values(array_map(fn($k) => self::ROLES[$k], array_filter(array_keys(self::ROLES), fn($k) => !in_array($k, $allow, true))));
    }
}
