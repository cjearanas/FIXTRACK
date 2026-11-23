<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Database backup and restore (an encrypted file, no command-line tools needed, works on shared hosting).
 * Sessions, cache and queue tables are left out: they are temporary.
 * Uploaded photos and videos are files, not database rows, so they are not part of this backup.
 */
class Backup
{
    private const HEADER = '-- FixTrack backup';
    private const MAGIC  = "FXBK1\n";       // first bytes of an encrypted backup file
    private const CHUNK  = 65536;
    public const EXT     = 'fxbackup';
    private const SKIP = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public static function dir(): string
    {
        $d = storage_path('app/backups');
        if (!is_dir($d)) {
            @mkdir($d, 0755, true);
        }
        return $d;
    }

    private static function tables(): array
    {
        $out = [];
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            $name = (string) array_values((array) $row)[0];
            if (!in_array($name, self::SKIP, true)) {
                $out[] = $name;
            }
        }
        return $out;
    }

    /**
     * The backup is encrypted with a key made from this site's secret APP_KEY, which administrators never see.
     * So the file can only be opened (restored) by this FixTrack: nobody can read it, and nobody can edit it
     * (a changed file fails the check). If the APP_KEY is ever changed, older backups can no longer be opened.
     */
    private static function key(): string
    {
        if (!function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')) {
            throw new \RuntimeException('Encryption (sodium) is not available on this server.');
        }
        return sodium_crypto_generichash('FixTrack backup key v1|' . config('app.key'), '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES);
    }

    /** The encrypted backup, written through $write(string) */
    public static function dumpEncrypted(callable $write): void
    {
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push(self::key());
        $write(self::MAGIC . $header);
        $push = function (string $data, int $tag) use (&$state, $write) {
            $c = sodium_crypto_secretstream_xchacha20poly1305_push($state, $data, '', $tag);
            $write(pack('N', strlen($c)) . $c);
        };
        $buf = '';
        self::dump(function ($s) use (&$buf, $push) {
            $buf .= $s;
            while (strlen($buf) >= self::CHUNK) {
                $push(substr($buf, 0, self::CHUNK), SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                $buf = substr($buf, self::CHUNK);
            }
        });
        $push($buf, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
    }

    /** Opens an encrypted backup. Returns the SQL text, or null if it is not a genuine backup of this site */
    public static function decrypt(string $blob): ?string
    {
        $hb = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
        if (strlen($blob) < strlen(self::MAGIC) + $hb || !str_starts_with($blob, self::MAGIC)) {
            return null;
        }
        $pos = strlen(self::MAGIC);
        try {
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull(substr($blob, $pos, $hb), self::key());
        } catch (\Throwable $e) {
            return null;
        }
        $pos += $hb;
        $out = '';
        $len = strlen($blob);
        while ($pos + 4 <= $len) {
            $n = unpack('N', substr($blob, $pos, 4))[1];
            $pos += 4;
            if ($n < 1 || $pos + $n > $len) {
                return null;
            }
            $r = sodium_crypto_secretstream_xchacha20poly1305_pull($state, substr($blob, $pos, $n));
            if ($r === false) {
                return null;
            }
            $out .= $r[0];
            $pos += $n;
            if ($r[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                return $pos === $len ? $out : null;
            }
        }
        return null;                        // cut short: the final part is missing
    }

    /** Writes the whole backup (plain SQL text) through $write(string) */
    public static function dump(callable $write): void
    {
        $pdo = DB::getPdo();
        $write(self::HEADER . "\n-- Created: " . now()->format('Y-m-d H:i:s') . "\n-- Format: 1\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach (self::tables() as $t) {
            $create = (array) DB::select('SHOW CREATE TABLE `' . str_replace('`', '', $t) . '`')[0];
            $write('DROP TABLE IF EXISTS `' . $t . "`;\n" . $create['Create Table'] . ";\n\n");

            $batch = [];
            $flush = function () use (&$batch, $t, $write) {
                if ($batch) {
                    $write('INSERT INTO `' . $t . '` VALUES ' . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            };
            foreach (DB::table($t)->cursor() as $row) {
                $vals = [];
                foreach ((array) $row as $v) {
                    $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                }
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 100) {
                    $flush();
                }
            }
            $flush();
            $write("\n");
        }
        $write("SET FOREIGN_KEY_CHECKS=1;\n");
    }

    /** Saves a backup file in storage and returns its name */
    public static function saveFile(string $prefix): string
    {
        $name = $prefix . '-' . now()->format('Ymd-His') . '.' . self::EXT;
        $fh = fopen(self::dir() . '/' . $name, 'wb');
        self::dumpEncrypted(function ($s) use ($fh) { fwrite($fh, $s); });
        fclose($fh);

        // keep only the 5 newest safety copies
        $old = glob(self::dir() . '/' . $prefix . '-*.' . self::EXT) ?: [];
        rsort($old);
        foreach (array_slice($old, 5) as $f) {
            @unlink($f);
        }
        return $name;
    }

    /** Saved safety copies, newest first: [name, size, date] */
    public static function files(): array
    {
        $list = [];
        foreach (glob(self::dir() . '/*.' . self::EXT) ?: [] as $f) {
            $list[] = ['name' => basename($f), 'size' => filesize($f), 'at' => date('M j, Y g:i A', filemtime($f)), 'time' => filemtime($f)];
        }
        usort($list, fn($a, $b) => $b['time'] <=> $a['time']);
        return $list;
    }

    /** Splits the SQL text into statements, respecting quoted text */
    private static function statements(string $sql): array
    {
        $out = [];
        $cur = '';
        $inStr = false;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($inStr) {
                $cur .= $c;
                if ($c === '\\' && $i + 1 < $len) {
                    $cur .= $sql[++$i];
                } elseif ($c === "'") {
                    $inStr = false;
                }
                continue;
            }
            if ($c === "'") {
                $inStr = true;
                $cur .= $c;
            } elseif ($c === '-' && ($sql[$i + 1] ?? '') === '-' && trim($cur) === '') {   // comment line between statements
                $nl = strpos($sql, "\n", $i);
                $i = $nl === false ? $len : $nl;
            } elseif ($c === ';') {
                if (trim($cur) !== '') {
                    $out[] = trim($cur);
                }
                $cur = '';
            } else {
                $cur .= $c;
            }
        }
        if (trim($cur) !== '') {
            $out[] = trim($cur);
        }
        return $out;
    }

    /** Checks the file is a FixTrack backup. Returns [statements, error] */
    public static function parse(string $sql): array
    {
        if (!str_starts_with(ltrim($sql, "\xEF\xBB\xBF"), self::HEADER)) {
            return [[], 'This is not a FixTrack backup file. Use a file downloaded from this page.'];
        }
        $stmts = self::statements($sql);
        if (!$stmts) {
            return [[], 'The file is empty.'];
        }
        foreach ($stmts as $s) {
            // only what this page writes is accepted: nothing else is ever run
            if (!preg_match('/^(SET\s+(NAMES\s+utf8mb4|FOREIGN_KEY_CHECKS\s*=\s*[01])$|DROP TABLE IF EXISTS `[A-Za-z0-9_]+`$|CREATE TABLE `[A-Za-z0-9_]+`|INSERT INTO `[A-Za-z0-9_]+` VALUES )/s', $s)) {
                return [[], 'The file contains something that is not part of a FixTrack backup, so nothing was changed.'];
            }
        }
        return [$stmts, null];
    }

    /** Runs the statements. Returns an error message or null */
    public static function restore(array $stmts): ?string
    {
        try {
            foreach ($stmts as $s) {
                DB::unprepared($s);
            }
            DB::unprepared('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Throwable $e) {
            try { DB::unprepared('SET FOREIGN_KEY_CHECKS=1'); } catch (\Throwable $x) {}
            return $e->getMessage();
        }
        return null;
    }
}