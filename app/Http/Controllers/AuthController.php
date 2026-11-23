<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $email = trim((string)$request->input('email', ''));
        $pw    = (string)$request->input('password', '');

        // Find the account by email only. Its role (user, maintenance staff or administrator)
        // decides which dashboard the person gets after logging in.
        $user = $email !== '' ? User::whereRaw('lower(email) = ?', [mb_strtolower($email)])->first() : null;

        $error = null;
        if (!$user || !Hash::check($pw, $user->password)) {
            $error = 'Incorrect email or password.';
        } elseif (!$user->active) {
            $error = 'This account is disabled. Please contact the administrator.';
        } elseif (\App\Services\Maintenance::blocks($user)) {
            $back  = \App\Services\Maintenance::endsAt();
            $error = 'FixTrack is under maintenance.'
                . ($back ? ' Expected back: ' . $back->format('M j, Y g:i A') . '.' : ' Please try again later.');
        }

        if ($error) {
            return redirect()->route('login')->withInput(['email' => $email])->with('login_error', $error);
        }

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('logged_out', true);
    }
}