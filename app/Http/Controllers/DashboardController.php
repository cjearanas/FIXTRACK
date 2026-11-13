<?php

namespace App\Http\Controllers;

use App\Services\Analytics;
use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $me = $request->user();

        return view('dashboard', [
            'me'        => $me,
            // the dashboard list shows only Under Review reports; the rest stay in the Maintenance Log
            'reports'   => ReportService::visible($me)->filter(fn($r) => $r->status === 'Under Review')->values(),
            'analytics' => $me->isAdmin() ? Analytics::build(Analytics::range($request->query('range')), $me) : null,
        ]);
    }

    /** Printable page with only the analytics (same charts as the dashboard). Admins only (route middleware). */
    public function printAnalytics(Request $request)
    {
        $me = $request->user();

        return view('analytics-print', [
            'a'         => Analytics::build(Analytics::range($request->query('range')), $me),
            'me'        => $me,
            'office'    => method_exists($me, 'adminOffice') ? $me->adminOffice() : '',
            'generated' => now()->format('F j, Y g:i A'),
        ]);
    }
}