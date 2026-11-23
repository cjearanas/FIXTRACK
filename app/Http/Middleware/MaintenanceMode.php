<?php

namespace App\Http\Middleware;

use App\Services\Maintenance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** While maintenance is on, accounts whose role is not allowed see the maintenance page (they can still log out). */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && Maintenance::blocks($user) && !$request->routeIs('logout')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'FixTrack is under maintenance.'], 503);
            }
            return response()->view('maintenance', ['preview' => false], 503);
        }
        return $next($request);
    }
}
