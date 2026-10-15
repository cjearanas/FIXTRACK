<?php

namespace App\Http\Controllers;

use App\Services\Notifier;
use Illuminate\Http\Request;

/** The bell in the top bar. */
class NotificationController extends Controller
{
    /** List + unread count (the bell refreshes from this) */
    public function index(Request $request)
    {
        $uid = (int)$request->user()->id;

        return response()->json([
            'unread' => Notifier::unread($uid),
            'items'  => Notifier::listFor($uid, 15),
        ])->header('Cache-Control', 'no-store');
    }

    /** Mark one as read, then open the report it is about */
    public function go(Request $request, int $id)
    {
        $code = Notifier::mark((int)$request->user()->id, $id);

        return $code !== ''
            ? redirect()->route('log', ['q' => $code])
            : redirect()->route('dashboard');
    }

    public function readAll(Request $request)
    {
        Notifier::mark((int)$request->user()->id);

        return response()->json(['ok' => true, 'unread' => 0]);
    }
}
