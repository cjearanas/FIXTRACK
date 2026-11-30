<?php

namespace App\Services;

use App\Models\User;
use App\Support\Fx;

/**
 * Mass registration: reads an Excel (.xlsx) or CSV file of accounts and creates the good rows.
 * Rows that cannot be created are skipped and listed with the reason, so nothing is half-saved by mistake.
 */
class AccountImport
{
    public const MAX_ROWS = 150;          // bcrypt is slow, and free hosting stops long requests
    public const MAX_BYTES = 1048576;     // 1 MB

    /** The columns of the template: maintenance staff also give their department (ICTC or GSO); users have no department or role */
    public static function headers(string $type): array
    {
        return $type === 'staff'
            ? ['last_name', 'first_name', 'mi', 'email', 'id', 'department', 'contact', 'password']
            : ['last_name', 'first_name', 'mi', 'email', 'id', 'contact', 'password'];
    }

    /** Column widths (in characters) for the Excel template, so every column fits what goes in it */
    private const WIDTHS = ['staff' => [18, 18, 6, 34, 16, 14, 16, 16], 'user' => [18, 18, 6, 34, 16, 16, 16]];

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

    /**
     * The empty template the admin downloads and fills in: an Excel file with fitted columns (CSV if the server cannot zip).
     * @return array{0:string,1:string,2:bool} extension, file path (or CSV text), is it a file path
     */
    public static function template(string $type): array
    {
        if (XlsxWriter::available()) {
            return ['xlsx', XlsxWriter::build([self::headers($type)], 'Accounts', self::MAX_ROWS, self::WIDTHS[$type === 'staff' ? 'staff' : 'user']), true];
        }
        return ['csv', "\xEF\xBB\xBF" . self::line(self::headers($type)), false];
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

    /** Reads the file into rows: [[row number, [cells]], ...] with empty rows left out. */
    public static function read(string $path, string $ext): array
    {
        return strtolower($ext) === 'xlsx' ? self::readXlsx($path) : self::readCsv($path);
    }

    private static function readCsv(string $path): array
    {
        $text = (string)@file_get_contents($path);
        if (str_starts_with($text, "\xEF\xBB\xBF")) { $text = substr($text, 3); }
        if (!mb_check_encoding($text, 'UTF-8')) { $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); }   // Excel "CSV" saved with ANSI
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $first = '';
        foreach ($lines as $l) { if (trim($l, " \t,;") !== '') { $first = $l; break; } }
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $rows = [];
        foreach ($lines as $n => $l) {
            if (trim($l, " \t,;") === '') { continue; }
            $rows[] = [$n + 1, array_map('trim', str_getcsv($l, $delim, '"', ''))];
        }
        return $rows;
    }

    private static function readXlsx(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) { return []; }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) { return []; }
        $shared = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false) {
            $x = @simplexml_load_string($ss);
            if ($x) {
                foreach ($x->si as $si) {
                    $t = '';
                    if (isset($si->t)) { $t = (string)$si->t; }
                    else { foreach ($si->r as $r) { $t .= (string)$r->t; } }
                    $shared[] = $t;
                }
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet === false) {                      // the first sheet may have another file name
            for ($k = 0; $k < $zip->numFiles; $k++) {
                $nm = $zip->getNameIndex($k);
                if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $nm)) { $sheet = $zip->getFromIndex($k); break; }
            }
        }
        $zip->close();
        $x = $sheet ? @simplexml_load_string($sheet) : false;
        if (!$x) { return []; }
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $col = 0;
                foreach (str_split(preg_replace('/[^A-Z]/', '', strtoupper((string)$c['r']))) as $ch) { $col = $col * 26 + (ord($ch) - 64); }
                $col = max(0, $col - 1);
                $t = (string)$c['t'];
                if ($t === 's') {
                    $v = $shared[(int)$c->v] ?? '';
                } elseif ($t === 'inlineStr') {
                    $v = isset($c->is->t) ? (string)$c->is->t : '';
                    if ($v === '' && isset($c->is->r)) { foreach ($c->is->r as $r) { $v .= (string)$r->t; } }
                } else {
                    $v = (string)$c->v;
                    if ($t === '' && is_numeric($v) && stripos($v, 'E') !== false) { $v = rtrim(rtrim(number_format((float)$v, 10, '.', ''), '0'), '.'); }
                }
                $cells[$col] = trim($v);
            }
            if (!$cells) { continue; }
            $out = [];
            for ($k = 0; $k <= max(array_keys($cells)); $k++) { $out[$k] = $cells[$k] ?? ''; }
            if (trim(implode('', $out)) === '') { continue; }
            $rows[] = [(int)$row['r'], $out];
        }
        return $rows;
    }

    /** @return array{created:int, total:int, skipped:array, creds:array, fatal:?string} */
    public static function run(string $type, string $path, string $ext = 'csv'): array
    {
        $res = ['created' => 0, 'total' => 0, 'skipped' => [], 'creds' => [], 'fatal' => null];
        $cfg = $type === 'staff'
            ? ['roles' => Fx::ROLES_STAFF, 'departments' => Fx::DEPARTMENTS_STAFF, 'idLabel' => 'Staff ID']
            : ['roles' => Fx::ROLES_USER, 'departments' => Fx::DEPARTMENTS, 'idLabel' => 'User ID'];

        $table = self::read($path, $ext);
        if (count($table) < 2) { $res['fatal'] = 'The file is empty. It needs a header row and at least one account.'; return $res; }

        $map = [];
        foreach ($table[0][1] as $idx => $h) {
            $key = preg_replace('/[^a-z]/', '', mb_strtolower((string)$h));
            if (isset(self::ALIASES[$key]) && !in_array(self::ALIASES[$key], $map, true)) { $map[$idx] = self::ALIASES[$key]; }
        }
        foreach (array_merge(['last_name', 'first_name', 'email', 'school_id'], $type === 'staff' ? ['department'] : []) as $need) {
            if (!in_array($need, $map, true)) {
                $res['fatal'] = 'The header row is missing the "' . ($need === 'school_id' ? 'id' : $need) . '" column. Download the template and use its header row.';
                return $res;
            }
        }
        if (count($table) - 1 > self::MAX_ROWS) {
            $res['fatal'] = 'The file has ' . (count($table) - 1) . ' accounts. Please split it into files of ' . self::MAX_ROWS . ' accounts or fewer.';
            return $res;
        }
        @set_time_limit(180);

        $deptByLower = [];
        foreach ($cfg['departments'] as $d) { $deptByLower[mb_strtolower($d)] = $d; }
        $seenEmail = []; $seenId = [];

        for ($n = 1; $n < count($table); $n++) {
            [$rowNo, $cells] = $table[$n];                                // the row number the admin sees in Excel
            $f = ['last_name' => '', 'first_name' => '', 'mi' => '', 'email' => '', 'school_id' => '', 'department' => '', 'contact' => '', 'role' => '', 'password' => ''];
            foreach ($map as $idx => $field) { $f[$field] = trim((string)($cells[$idx] ?? '')); }
            $res['total']++;
            $who = trim($f['last_name'] . ', ' . $f['first_name'], ' ,');
            $errors = [];

            if ($f['last_name'] === '' || mb_strlen($f['last_name']) > 50) { $errors[] = 'last name is missing or too long'; }
            if ($f['first_name'] === '' || mb_strlen($f['first_name']) > 50) { $errors[] = 'first name is missing or too long'; }
            $f['mi'] = mb_strtoupper(mb_substr(trim($f['mi'], ". \t"), 0, 1));
            if (!Fx::isSchoolEmail($f['email']) || mb_strlen($f['email']) > 120) { $errors[] = 'email must end in ' . Fx::EMAIL_DOMAIN; }
            if ($f['school_id'] === '' || mb_strlen($f['school_id']) > 30) { $errors[] = $cfg['idLabel'] . ' is missing or too long'; }
            if ($type === 'staff') {
                $dept = $deptByLower[mb_strtolower($f['department'])] ?? null;
                if ($dept === null) { $errors[] = 'department "' . $f['department'] . '" must be ICTC or GSO'; }
                $f['department'] = $dept ?? $f['department'];
            } else {
                $f['department'] = '';
            }
            if (!preg_match('/^[0-9xX+\-\s()]{0,20}$/', $f['contact'])) { $errors[] = 'contact number has invalid characters'; }
            $f['role'] = $cfg['roles'][0];                                // Staff for maintenance staff, Student for users
            $pw = $f['password']; $generated = false;
            if ($pw === '') { $pw = self::lastNamePassword($f['last_name']); $generated = false; }   // empty password cell: the last name, e.g. Santos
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

    /** "santos" / "SANTOS" / "dela Cruz" -> "Santos" / "Santos" / "Delacruz": spaces and punctuation dropped, first letter capital */
    public static function lastNamePassword(string $last): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}]/u', '', $last);
        return mb_strtoupper(mb_substr($clean, 0, 1)) . mb_strtolower(mb_substr($clean, 1));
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