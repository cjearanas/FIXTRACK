<?php

namespace App\Http\Controllers;

use App\Services\Backup;
use Illuminate\Http\Request;

/** Data backup and restore: ICTC administrator only (route middleware role:accounts). */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backup', ['files' => Backup::files()]);
    }

    /** Download a fresh backup of the database */
    public function download()
    {
        @set_time_limit(0);
        $name = 'fixtrack-backup-' . now()->format('Ymd-His') . '.' . Backup::EXT;
        return response()->streamDownload(function () {
            Backup::dumpEncrypted(function ($s) { echo $s; });
        }, $name, ['Content-Type' => 'application/octet-stream']);
    }

    /** Download one of the safety copies made before a restore */
    public function file(string $name)
    {
        if (!preg_match('/^[A-Za-z0-9_-]+\.' . Backup::EXT . '$/', $name) || !is_file(Backup::dir() . '/' . $name)) {
            abort(404);
        }
        return response()->download(Backup::dir() . '/' . $name);
    }

    /** Replace the data with an uploaded backup (a safety copy of the current data is saved first) */
    public function restore(Request $request)
    {
        @set_time_limit(0);
        $back = redirect()->route('admin.backup');

        if (strtoupper(trim((string) $request->input('confirm_word'))) !== 'RESTORE') {
            return $back->with('flash', ['type' => 'warning', 'msg' => 'Type the word RESTORE to confirm.']);
        }
        $file = $request->file('backup');
        if (!$file || !$file->isValid()) {
            return $back->with('flash', ['type' => 'warning', 'msg' => 'Please choose a backup file (.fxbackup). If it is large, it may be over the upload limit of the server.']);
        }
        if (strtolower($file->getClientOriginalExtension()) !== Backup::EXT) {
            return $back->with('flash', ['type' => 'warning', 'msg' => 'The backup must be a .fxbackup file downloaded from this page.']);
        }

        $sql = Backup::decrypt((string) file_get_contents($file->getRealPath()));
        if ($sql === null) {
            return $back->with('flash', ['type' => 'danger', 'msg' => 'This file cannot be opened. It is not a FixTrack backup, it was changed after it was made, or it was made by a different FixTrack installation. Nothing was changed.']);
        }
        [$stmts, $err] = Backup::parse($sql);
        if ($err) {
            return $back->with('flash', ['type' => 'danger', 'msg' => $err]);
        }

        $safety = Backup::saveFile('before-restore');
        $fail = Backup::restore($stmts);
        if ($fail) {
            return $back->with('flash', ['type' => 'danger', 'msg' => 'The restore stopped with an error, so some data may be mixed. Restore the safety copy "' . $safety . '" (listed below) to go back. Error: ' . mb_substr($fail, 0, 200)]);
        }
        return $back->with('flash', ['type' => 'success', 'msg' => 'Backup restored. A copy of the data from before the restore was saved as "' . $safety . '".']);
    }
}