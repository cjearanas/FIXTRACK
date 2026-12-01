<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountImport;
use App\Services\ReportService;
use App\Services\Uploads;
use App\Support\Fx;
use Illuminate\Http\Request;

/** Admin: add, edit and disable User (Student / Faculty) and Maintenance Staff accounts. */
class AdminAccountController extends Controller
{
    private function config(string $type): array
    {
        return $type === 'staff'
            ? ['title' => 'Maintenance Staff', 'roles' => Fx::ROLES_STAFF, 'departments' => Fx::DEPARTMENTS_STAFF]   // staff: ICTC or GSO only
            : ['title' => 'User', 'roles' => Fx::ROLES_USER, 'departments' => Fx::DEPARTMENTS];
    }

    public function index(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $accounts = User::whereIn('role', $cfg['roles'])->get()
            ->sort(fn($a, $b) => strcasecmp($a->last_name . $a->first_name, $b->last_name . $b->first_name))->values();

        $jsAccounts = [];
        foreach ($accounts as $a) {
            $jsAccounts[$a->id] = $a->only(['id', 'role', 'last_name', 'first_name', 'mi', 'email', 'school_id', 'department', 'contact', 'active']);
            $jsAccounts[$a->id]['avatar_url'] = $a->avatarUrl();
        }

        $jobs = [];
        if ($type === 'staff') {
            foreach ($accounts as $a) {
                $jobs[$a->id] = ReportService::activeJobs((int)$a->id);
            }
        }

        return view('admin.accounts', [
            'type'        => $type,
            'cfg'         => $cfg,
            'accounts'    => $accounts,
            'jsAccounts'  => $jsAccounts,
            'jobs'        => $jobs,
            'old'         => session('old_account'),
            'errorsList'  => array_unique((array)session('account_errors', [])),
            'importResult' => session('import_result'),
        ]);
    }

    public function save(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $id  = (int)$request->input('id', 0);
        $f   = [];
        foreach (['last_name', 'first_name', 'mi', 'email', 'school_id', 'department', 'contact', 'role'] as $k) {
            $f[$k] = trim((string)$request->input($k, ''));
        }
        $f['mi'] = mb_strtoupper(mb_substr($f['mi'], 0, 1));
        $target0 = $id ? User::find($id) : null;
        // users get Student, Faculty or Staff from the ICTC admin (blank keeps the old one; new ones are Students)
        if ($type === 'staff') { $f['role'] = $f['role'] !== '' ? $f['role'] : 'Staff'; }
        else { $f['role'] = $f['role'] !== '' ? $f['role'] : ($target0->role ?? 'Student'); }
        // no Department field for users: only maintenance staff pick ICTC or GSO (it decides which concerns they get)
        if ($type !== 'staff') { $f['department'] = (string)($target0->department ?? ''); }
        $password = (string)$request->input('password', '');
        $errors = [];

        $target = $id ? User::find($id) : null;
        if ($id && (!$target || !in_array($target->role, $cfg['roles'], true))) {
            $errors[] = 'That account was not found.';
        }
        if ($f['last_name'] === '' || mb_strlen($f['last_name']) > 50) {
            $errors[] = 'Please enter a last name (max 50 characters).';
        }
        if ($f['first_name'] === '' || mb_strlen($f['first_name']) > 50) {
            $errors[] = 'Please enter a first name (max 50 characters).';
        }
        if (!Fx::isSchoolEmail($f['email']) || mb_strlen($f['email']) > 120) {
            $errors[] = 'The email must be a valid school address ending in ' . Fx::EMAIL_DOMAIN . '.';
        }
        if ($f['school_id'] === '' || mb_strlen($f['school_id']) > 30) {
            $errors[] = 'Please enter a ' . ($type === 'staff' ? 'Staff ID' : 'User ID') . ' (max 30 characters).';
        }
        $keepsOld = $target && $target->department === $f['department'];     // an older department can stay as it is
        if ($type === 'staff' && !in_array($f['department'], $cfg['departments'], true) && !$keepsOld) {
            $errors[] = 'Please select a department.';
        }
        if (!preg_match('/^[0-9xX+\-\s()]{0,20}$/', $f['contact'])) {
            $errors[] = 'The contact number can only contain digits, spaces and + - ( ).';
        }
        if (!in_array($f['role'], $cfg['roles'], true)) {
            $errors[] = 'Please select a valid role.';
        }
        if (User::where('id', '!=', $id)->whereRaw('lower(email) = ?', [mb_strtolower($f['email'])])->exists()) {
            $errors[] = 'Another account already uses that email.';
        }
        if (User::where('id', '!=', $id)->whereRaw('lower(school_id) = ?', [mb_strtolower($f['school_id'])])->exists()) {
            $errors[] = 'Another account already uses that ID.';
        }
        if (!$id && $password === '') {
            $errors[] = 'Please set a password for the new account.';
        }
        if ($password !== '' && (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))) {
            $errors[] = 'The password must be at least 8 characters and include a letter and a number.';
        }

        // profile picture: only the ICTC administrator (this page) sets it for users and maintenance staff
        $newAvatar = null;
        if (!$errors && $request->hasFile('avatar')) {
            $newAvatar = Uploads::saveAvatar($request->file('avatar'), $errors);
        }

        if ($errors) {
            return redirect()->route('admin.accounts', ['type' => $type])
                ->with('account_errors', $errors)
                ->with('old_account', $f + ['id' => $id, 'active' => $target->active ?? true]);
        }

        if ($id) {
            $target->fill($f);
            if ($password !== '') {
                $target->password = $password;       // hashed automatically
            }
            if ($newAvatar) {
                Uploads::deleteFile($target->avatar);
                $target->avatar = $newAvatar;
            } elseif ($request->boolean('remove_avatar') && $target->avatar) {
                Uploads::deleteFile($target->avatar);
                $target->avatar = null;
            }
            $target->save();
            $msg = 'Account updated.';
        } else {
            User::create($f + ['active' => true, 'password' => $password] + ($newAvatar ? ['avatar' => $newAvatar] : []));
            $msg = 'Account created.';
        }
        return redirect()->route('admin.accounts', ['type' => $type])->with('flash', ['type' => 'success', 'msg' => $msg]);
    }

    /** The empty Excel template to fill in */
    public function template(string $type)
    {
        [$ext, $data, $isFile] = AccountImport::template($type);
        $name = 'fixtrack-' . $type . '-accounts-template.' . $ext;
        if ($isFile) {
            return response()->download($data, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
        }
        return response($data, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $name . '"']);
    }

    /** Mass registration from a CSV file */
    public function import(Request $request, string $type)
    {
        $back = redirect()->route('admin.accounts', ['type' => $type]);
        $file = $request->file('csv');
        if (!$file || !$file->isValid()) {
            return $back->with('flash', ['type' => 'danger', 'msg' => 'Please choose the filled-in file (Excel or CSV).']);
        }
        if (!preg_match('/\.(csv|txt|xlsx)$/i', $file->getClientOriginalName()) || $file->getSize() > AccountImport::MAX_BYTES) {
            return $back->with('flash', ['type' => 'danger', 'msg' => 'Please choose an Excel (.xlsx) or .csv file smaller than 1 MB.']);
        }

        $res = AccountImport::run($type, $file->getRealPath(), strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION)));
        if ($res['fatal']) {
            return $back->with('flash', ['type' => 'danger', 'msg' => $res['fatal']]);
        }

        // generated passwords: kept in a one-time file, so the admin can hand them out (never shown again)
        $token = null;
        if ($res['creds']) {
            $dir = storage_path('app/imports');
            if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
            foreach (glob($dir . '/*.csv') ?: [] as $old) { if (filemtime($old) < time() - 86400) { @unlink($old); } }
            $token = bin2hex(random_bytes(16));
            $csv = "\xEF\xBB\xBF" . AccountImport::line(['ID', 'Name', 'Email', 'Temporary password']);
            foreach ($res['creds'] as $r) { $csv .= AccountImport::line($r); }
            file_put_contents($dir . '/' . $token . '.csv', $csv);
        }

        return $back->with('import_result', [
            'created' => $res['created'], 'total' => $res['total'], 'skipped' => $res['skipped'], 'token' => $token,
        ]);
    }

    /** One-time download of the generated passwords */
    public function credentials(Request $request, string $type, string $token)
    {
        $path = storage_path('app/imports/' . $token . '.csv');
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($path)) {
            return redirect()->route('admin.accounts', ['type' => $type])
                ->with('flash', ['type' => 'danger', 'msg' => 'That password file is no longer available.']);
        }
        return response()->download($path, 'fixtrack-new-account-passwords.csv', ['Content-Type' => 'text/csv'])->deleteFileAfterSend(true);
    }

    public function toggle(Request $request, string $type, int $id)
    {
        $cfg = $this->config($type);
        $u = User::find($id);
        if ($u && in_array($u->role, $cfg['roles'], true) && (int)$u->id !== (int)$request->user()->id) {
            $wasActive = (bool)$u->active;
            $u->active = !$wasActive;
            $u->save();
            return redirect()->route('admin.accounts', ['type' => $type])
                ->with('flash', ['type' => 'success', 'msg' => $wasActive ? 'Account disabled.' : 'Account enabled.']);
        }
        return redirect()->route('admin.accounts', ['type' => $type]);
    }
}