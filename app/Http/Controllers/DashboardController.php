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
}