<?php

namespace App\Http\Controllers;

use App\Services\Maintenance;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Maintenance mode settings: ICTC administrator only (route middleware role:accounts). */
class MaintenanceController extends Controller
{
    public function index()
    {
        return view('admin.maintenance', ['s' => Maintenance::settings(), 'active' => Maintenance::active()]);
    }

    public function save(Request $request)
    {
        $on = (bool) $request->boolean('on');
        $message = mb_substr(trim((string) $request->input('message', '')), 0, 300);
        $back = trim((string) $request->input('back_at', ''));
        $allow = array_values(array_intersect((array) $request->input('allow', []), array_keys(Maintenance::ROLES)));
        $allow = array_values(array_unique(array_merge(['ictc'], $allow)));   // the ICTC administrator is never locked out

        if ($back !== '') {
            try {
                $when = Carbon::parse($back);
            } catch (\Throwable $e) {
                return back()->with('flash', ['type' => 'warning', 'msg' => 'That "back at" time is not valid.']);
            }
            if ($on && $when->lte(now())) {
                return back()->withInput()->with('flash', ['type' => 'warning', 'msg' => 'The "back at" time must be in the future. Leave it empty to end maintenance by hand.']);
            }
            $back = $when->format('Y-m-d\TH:i');
        }

        $old = Maintenance::settings();
        Maintenance::save([
            'on'      => $on,
            'message' => $message,
            'back_at' => $back,
            'allow'   => $allow,
            'by'      => $request->user()->fullName(),
            'since'   => $on ? (($old['on'] && $old['since']) ? $old['since'] : now()->format('Y-m-d H:i:s')) : '',
        ]);

        return redirect()->route('admin.maintenance')->with('flash', ['type' => $on ? 'warning' : 'success',
            'msg' => $on ? 'Maintenance mode is ON.' : 'Maintenance mode is OFF. Everyone can use FixTrack again.']);
    }

    /** What blocked people see (the ICTC administrator can look at it without being blocked) */
    public function preview()
    {
        return view('maintenance', ['preview' => true]);
    }
}
