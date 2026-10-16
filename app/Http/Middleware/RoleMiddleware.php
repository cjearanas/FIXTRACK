<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage in routes: ->middleware('role:admin'), 'role:staff', 'role:user', 'role:admin,staff' or
 * 'role:accounts' (the admin who manages the User and Maintenance Staff accounts).
 * "user" means a Student or Faculty account.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $allowed = false;
        foreach ($roles as $role) {
            if ($role === 'admin' && $user->isAdmin()) {
                $allowed = true;
            } elseif ($role === 'accounts' && $user->canManageAccounts()) {      // admin who manages User / Staff accounts
                $allowed = true;
            } elseif ($role === 'staff' && $user->isStaff()) {
                $allowed = true;
            } elseif ($role === 'user' && !$user->isAdmin() && !$user->isStaff()) {
                $allowed = true;
            }
        }

        // Wrong role for this page: send the person back to their own dashboard
        return $allowed ? $next($request) : redirect()->route('dashboard');
    }
}