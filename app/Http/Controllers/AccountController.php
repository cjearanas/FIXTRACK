<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Services\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** My account: profile, role (users), profile picture and password. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        $me = $request->user();

        return view('account.show', [
            'me'     => $me,
            'tab'    => $request->query('tab') === 'password' ? 'password' : 'profile',
            'errorsList' => (array)session('account_errors', []),
            'stats'  => [
                'total'    => ReportService::count($me),
                'progress' => ReportService::count($me, 'In Progress'),
                'resolved' => ReportService::count($me, 'Resolved'),
            ],
        ]);
    }

    public function avatar(Request $request)
    {
        $me = $request->user();
        if (!$me->canChangeOwnPicture()) {
            return redirect()->route('account')->with('account_errors', ['You cannot change the profile picture.']);
        }
        $errors = [];
        $file = Uploads::saveAvatar($request->file('avatar'), $errors);
        if ($file) {
            Uploads::deleteFile($me->avatar);
            $me->avatar = $file;
            $me->save();
            return redirect()->route('account')->with('flash', ['type' => 'success', 'msg' => 'Profile picture updated.']);
        }
        return redirect()->route('account')->with('account_errors', $errors);
    }

    public function avatarRemove(Request $request)
    {
        $me = $request->user();
        if (!$me->canChangeOwnPicture()) {
            return redirect()->route('account')->with('account_errors', ['Your profile picture is set by the ICTC administrator.']);
        }
        Uploads::deleteFile($me->avatar);
        $me->avatar = null;
        $me->save();
        return redirect()->route('account')->with('flash', ['type' => 'success', 'msg' => 'Profile picture removed.']);
    }

    /** A user picks Student, Faculty or Staff */
    public function role(Request $request)
    {
        $me   = $request->user();
        $role = (string)$request->input('role', '');
        if (!$me->canChooseRole() || !in_array($role, \App\Support\Fx::ROLES_USER, true)) {
            return redirect()->route('account')->with('account_errors', ['Please choose Student, Faculty or Staff.']);
        }
        $me->role = $role;
        $me->save();
        return redirect()->route('account')->with('flash', ['type' => 'success', 'msg' => 'Your role was updated.']);
    }

    public function password(Request $request)
    {
        $me  = $request->user();
        $cur = (string)$request->input('current_password', '');
        $new = (string)$request->input('new_password', '');
        $con = (string)$request->input('confirm_password', '');
        $errors = [];

        if (!Hash::check($cur, $me->password)) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors[] = 'The new password must be at least 8 characters and include a letter and a number.';
        }
        if ($new !== $con) {
            $errors[] = 'The new password and its confirmation do not match.';
        }
        if (!$errors && $cur === $new) {
            $errors[] = 'The new password must be different from the current one.';
        }

        if ($errors) {
            return redirect()->route('account', ['tab' => 'password'])->with('account_errors', $errors);
        }

        $me->password = $new;              // hashed automatically
        $me->save();
        return redirect()->route('account', ['tab' => 'password'])->with('flash', ['type' => 'success', 'msg' => 'Your password was changed.']);
    }
}