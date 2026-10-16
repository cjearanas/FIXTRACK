<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Services\Uploads;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /** Only go back to a known page */
    private function back(Request $request): string
    {
        return $request->input('back') === 'dashboard' ? route('dashboard') : route('log');
    }

    /**
     * Task buttons in the Report details popup.
     *   staff: take (ask for) an open task, cancel_request, request_resolve
     *   admin: approve_request / reject_request / confirm_resolved / reject_resolved
     */
    public function action(Request $request)
    {
        $me      = $request->user();
        $error   = null;
        $proof   = [];
        $action  = (string)$request->input('action', '');
        $remarks = trim((string)$request->input('remarks', ''));
        $remarks = mb_substr($remarks, 0, 1000);

        // Marking a job resolved needs remarks and a photo or video of the finished work
        if ($action === 'request_resolve') {
            $upErrors = [];
            $proof    = Uploads::saveMany($request->file('proof'), $upErrors);
            if ($upErrors) {
                $error = implode(' ', $upErrors);
            } elseif ($remarks === '') {
                $error = 'Add your remarks about the work done before marking the job as resolved.';
            }
        }

        $msg = $error ? null : ReportService::workflow((string)$request->input('code', ''), $action, $me, $error, $proof, $remarks);
        if ($msg === null && $proof) {                       // action refused: don't keep the uploaded files
            Uploads::delete($proof);
        }

        return redirect($this->back($request))->with('flash', [
            'type' => $msg ? 'success' : 'warning',
            'msg'  => $msg ?? $error ?? 'That action is no longer available for this task.',
        ]);
    }

    /** Admin: assign the work to a maintenance staff member / change the status */
    public function updateStatus(Request $request)
    {
        $raw      = (string)$request->input('assigned_to', '');
        $assignee = $raw === '' ? null : (int)$raw;

        [$type, $msg] = ReportService::adminUpdate(
            (string)$request->input('code', ''),
            (string)$request->input('status', ''),
            $assignee,
            $request->user()
        );

        return redirect($this->back($request))->with('flash', ['type' => $type, 'msg' => $msg]);
    }
}