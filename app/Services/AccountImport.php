<?php

namespace App\Services;

use App\Models\User;
use App\Support\Fx;

/**
 * Mass registration: reads a CSV file of accounts and creates the good rows.
 * Rows that cannot be created are skipped and listed with the reason, so nothing is half-saved by mistake.
 */
class AccountImport
{
    public const MAX_ROWS = 150;          // bcrypt is slow, and free hosting stops long requests
    public const MAX_BYTES = 1048576;     // 1 MB

    public const HEADERS = ['last_name', 'first_name', 'mi', 'email', 'id', 'department', 'contact', 'role', 'password'];

    /** header words people may type -> our field name */
    private const ALIASES = [
        'lastname' => 'last_name', 'surname' => 'last_name', 'familyname' => 'last_name',
        'firstname' => 'first_name', 'givenname' => 'first_name',
        'mi' => 'mi', 'middleinitial' => 'mi', 'middlename' => 'mi',
        'email' => 'email', 'emailaddress' => 'email',
        'id' => 'school_id', 'userid' => 'school_id', 'staffid' => 'school_id', 'schoolid' => 'school_id', 'idnumber' => 'school_id', 'studentid' => 'school_id',
        'department' => 'department', 'dept' => 'department', 'college' => 'department',
        'contact' => 'contact', 'contactnumber' => 'contact', 'phone' => 'contact', 'mobile' => 'contact',
        'role' => 'role', 'type' => 'role',
        'password' => 'password',
    ];

    /** The sample file the admin downloads and fills in */
    public static function template(string $type): string
    {
        $rows = [self::HEADERS];
        $rows[] = $type === 'staff'
            ? ['Dela Cruz', 'Juan', 'R', 'juan.delacruz@example.com', 'S-0001', 'GSO', '09171234567', 'Staff', '']
            : ['Santos', 'Maria', 'L', 'maria.santos@example.com', '2024-00001', 'CET', '09171234567', 'Student', ''];
        $out = "\xEF\xBB\xBF";                                            // BOM so Excel shows ñ and accents correctly
        foreach ($rows as $r) { $out .= self::line($r); }
        return $out;
    }

    public static function line(array $cells): string
    {
        $h = fopen('php://temp', 'r+');
        fputcsv($h, $cells);
        rewind($h);
        $s = stream_get_contents($h);
        fclose($h);
        return $s;
    }

    /** @return array{created:int, total:int, skipped:array, creds:array, fatal:?string} */
    public static function run(string $type, string $path): array
    {
        $res = ['created' => 0, 'total' => 0, 'skipped' => [], 'creds' => [], 'fatal' => null];
        $cfg = $type === 'staff'
            ? ['roles' => Fx::ROLES_STAFF, 'departments' => Fx::DEPARTMENTS_STAFF, 'idLabel' => 'Staff ID']
            : ['roles' => Fx::ROLES_USER, 'departments' => Fx::DEPARTMENTS, 'idLabel' => 'User ID'];

        $text = (string)@file_get_contents($path);
        if (str_starts_with($text, "\xEF\xBB\xBF")) { $text = substr($text, 3); }
        if (!mb_check_encoding($text, 'UTF-8')) { $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); }   // Excel "CSV" saved with ANSI
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_values(array_filter(explode("\n", $text), fn($l) => trim($l, " \t,;") !== ''));
        if (count($lines) < 2) { $res['fatal'] = 'The file is empty. It needs a header row and at least one account.'; return $res; }

        $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $head = str_getcsv($lines[0], $delim, '"', '');
        $map = [];
        foreach ($head as $idx => $h) {
            $key = preg_replace('/[^a-z]/', '', mb_strtolower((string)$h));
            if (isset(self::ALIASES[$key]) && !in_array(self::ALIASES[$key], $map, true)) { $map[$idx] = self::ALIASES[$key]; }
        }
        foreach (['last_name', 'first_name', 'email', 'school_id', 'department'] as $need) {
            if (!in_array($need, $map, true)) {
                $res['fatal'] = 'The header row is missing the "' . ($need === 'school_id' ? 'id' : $need) . '" column. Download the template and use its header row.';
                return $res;
            }
        }
        if (count($lines) - 1 > self::MAX_ROWS) {
            $res['fatal'] = 'The file has ' . (count($lines) - 1) . ' accounts. Please split it into files of ' . self::MAX_ROWS . ' accounts or fewer.';
            return $res;
        }
        @set_time_limit(180);

        $deptByLower = [];
        foreach ($cfg['departments'] as $d) { $deptByLower[mb_strtolower($d)] = $d; }
        $seenEmail = []; $seenId = [];

        for ($n = 1; $n < count($lines); $n++) {
            $cells = str_getcsv($lines[$n], $delim, '"', '');
            $f = ['last_name' => '', 'first_name' => '', 'mi' => '', 'email' => '', 'school_id' => '', 'department' => '', 'contact' => '', 'role' => '', 'password' => ''];
            foreach ($map as $idx => $field) { $f[$field] = trim((string)($cells[$idx] ?? '')); }
            $res['total']++;
            $rowNo = $n + 1;                                              // the number the admin sees in Excel
            $who = trim($f['last_name'] . ', ' . $f['first_name'], ' ,');
            $errors = [];

            if ($f['last_name'] === '' || mb_strlen($f['last_name']) > 50) { $errors[] = 'last name is missing or too long'; }
            if ($f['first_name'] === '' || mb_strlen($f['first_name']) > 50) { $errors[] = 'first name is missing or too long'; }
            $f['mi'] = mb_strtoupper(mb_substr(trim($f['mi'], ". \t"), 0, 1));
            if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($f['email']) > 120) { $errors[] = 'email is not valid'; }
            if ($f['school_id'] === '' || mb_strlen($f['school_id']) > 30) { $errors[] = $cfg['idLabel'] . ' is missing or too long'; }
            $dept = $deptByLower[mb_strtolower($f['department'])] ?? null;
            if ($dept === null) { $errors[] = 'department "' . $f['department'] . '" is not in the list'; }
            $f['department'] = $dept ?? $f['department'];
            if (!preg_match('/^[0-9xX+\-\s()]{0,20}$/', $f['contact'])) { $errors[] = 'contact number has invalid characters'; }
            if ($f['role'] === '') {
                $f['role'] = $cfg['roles'][0];
            } else {
                $role = null;
                foreach ($cfg['roles'] as $r) { if (strcasecmp($r, $f['role']) === 0) { $role = $r; } }
                if ($role === null) { $errors[] = 'role must be ' . implode(' or ', $cfg['roles']); } else { $f['role'] = $role; }
            }
            $pw = $f['password']; $generated = false;
            if ($pw === '') { $pw = self::makePassword(); $generated = true; }
            elseif (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { $errors[] = 'password needs 8+ characters with a letter and a number'; }

            $le = mb_strtolower($f['email']); $li = mb_strtolower($f['school_id']);
            if (!$errors) {
                if (isset($seenEmail[$le])) { $errors[] = 'same email as row ' . $seenEmail[$le] . ' in this file'; }
                if (isset($seenId[$li])) { $errors[] = 'same ID as row ' . $seenId[$li] . ' in this file'; }
                if (!$errors && User::whereRaw('lower(email) = ?', [$le])->exists()) { $errors[] = 'that email already has an account'; }
                if (!$errors && User::whereRaw('lower(school_id) = ?', [$li])->exists()) { $errors[] = 'that ID already has an account'; }
            }

            if ($errors) { $res['skipped'][] = ['row' => $rowNo, 'who' => $who !== '' ? $who : '(blank)', 'why' => implode('; ', $errors)]; continue; }

            $seenEmail[$le] = $rowNo; $seenId[$li] = $rowNo;
            unset($f['password']);
            User::create($f + ['active' => true, 'password' => $pw]);
            $res['created']++;
            if ($generated) { $res['creds'][] = [$f['school_id'], $f['last_name'] . ', ' . $f['first_name'], $f['email'], $pw]; }
        }
        return $res;
    }

    /** 10 characters, no look-alikes (0/O, 1/l/I), always with a letter and a number */
    public static function makePassword(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $digits = '23456789';
        $all = $letters . $digits;
        $p = $letters[random_int(0, strlen($letters) - 1)] . $digits[random_int(0, strlen($digits) - 1)];
        while (strlen($p) < 10) { $p .= $all[random_int(0, strlen($all) - 1)]; }
        return str_shuffle($p);
    }
}
