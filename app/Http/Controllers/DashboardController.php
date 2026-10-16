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
            'reports'   => ReportService::visible($me),
            'analytics' => $me->isAdmin() ? Analytics::build(Analytics::range($request->query('range')), $me) : null,
        ]);
    }
}