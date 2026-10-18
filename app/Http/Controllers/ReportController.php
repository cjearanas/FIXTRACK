<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Services\Uploads;
use App\Support\Campus;
use App\Support\Fx;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Maintenance Log (every role; each one sees its own reports) */
    public function index(Request $request)
    {
        $me   = $request->user();
        // Staff shortcut: ?view=assigned shows only the tasks assigned to the logged-in account
        $view = ($me->isStaff() && $request->query('view') === 'assigned') ? 'assigned' : null;

        if ($view === 'assigned') {
            // Assigned Task: only the jobs the staff member is working on right now
            $tabs = ['progress' => ['label' => 'In Progress', 'status' => 'In Progress']];
        } else {
            $tabs = ['all' => ['label' => 'All', 'status' => null]];
            foreach (Fx::STATUSES as $label => $s) {
                $tabs[$s['tab']] = ['label' => $label, 'status' => $label];
            }
        }
        foreach ($tabs as $id => $tab) {
            $tabs[$id]['reports'] = ReportService::visible($me, $tab['status'], $view);
        }

        return view('log.index', [
            'me'        => $me,
            'view'      => $view,
            'pageTitle' => $view === 'assigned' ? 'Assigned Task' : 'Maintenance Log',
            'tabs'      => $tabs,
        ]);
    }

    /** Report an Issue: the 3-step wizard */
    public function create(Request $request)
    {
        $campus = Campus::layout();
        $items  = Campus::concernItems();

        $roomTypes = [];
        $itemOverrides = [];
        foreach ($campus as $floors) {
            foreach ($floors as $rooms) {
                foreach ($rooms as $rm) {
                    $roomTypes[$rm] = Campus::roomConcerns($rm);
                    if (Campus::itemOverrides($rm)) {
                        $itemOverrides[$rm] = Campus::itemOverrides($rm);
                    }
                }
            }
        }

        // Building photos: public/images/<slug>.jpg|jpeg|png|webp or public/assets/buildings/<slug>.(same)
        // wins over the drawn placeholder public/assets/buildings/<slug>.svg
        $buildingImages = [];
        foreach (array_keys($campus) as $b) {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($b)), '-');
            $img  = 'assets/buildings/' . $slug . '.svg';
            foreach (['images', 'assets/buildings'] as $dir) {
                foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                    if (is_file(public_path($dir . '/' . $slug . '.' . $ext))) {
                        $img = $dir . '/' . $slug . '.' . $ext;
                        break 2;
                    }
                }
            }
            $buildingImages[$b] = asset($img);
        }

        $old = array_merge(
            ['building' => '', 'floor' => '', 'room' => '', 'type' => '', 'item' => '', 'item_other' => '', 'description' => ''],
            (array)session('old_report', [])
        );

        return view('report.create', [
            'campus'         => $campus,
            'items'          => $items,
            'roomTypes'      => $roomTypes,
            'itemOverrides'  => $itemOverrides,
            'buildingImages' => $buildingImages,
            'old'            => $old,
            'errorsList'     => (array)session('report_errors', []),
        ]);
    }

    public function store(Request $request)
    {
        $campus = Campus::layout();
        $items  = Campus::concernItems();
        $errors = [];
        $old    = [];
        foreach (['building', 'floor', 'room', 'type', 'item', 'item_other', 'description'] as $key) {
            $old[$key] = trim((string)$request->input($key, ''));
        }
        $old['item_other'] = mb_substr(preg_replace('/\s+/', ' ', $old['item_other']), 0, 50);

        if (!isset($campus[$old['building']])) {
            $errors[] = 'Please select a building.';
        } elseif (!isset($campus[$old['building']][$old['floor']])) {
            $errors[] = 'Please select a floor.';
        } elseif (!in_array($old['room'], $campus[$old['building']][$old['floor']], true)) {
            $errors[] = 'Please select a room.';
        }
        if (!isset($items[$old['type']]) || !in_array($old['type'], Campus::roomConcerns($old['room']), true)) {
            $errors[] = 'Please select a concern type that fits the room.';
        } elseif (!in_array($old['item'], Campus::roomItems($old['room'], $old['type']), true)) {
            $errors[] = 'Please select an item.';
        } elseif ($old['item'] === 'Other' && $old['item_other'] === '') {
            $errors[] = 'Please type the specific item you are reporting.';
        }
        if (mb_strlen($old['description']) > 1000) {
            $errors[] = 'Description is too long (max 1000 characters).';
        }

        $saved = [];
        if (!$errors) {
            $saved = Uploads::saveMany($request->file('files'), $errors);
            if (!$errors && !$saved) {
                $errors[] = 'Please attach at least one photo or video of the problem.';
            }
        }

        if ($errors) {
            return redirect()->route('report.create')->with('report_errors', $errors)->with('old_report', $old);
        }

        // the typed item: "Other" concern type saves just the text, "Other" item of a type saves "Other: text"
        $item = $old['item'];
        if ($item === 'Other') {
            $item = $old['type'] === 'Other' ? $old['item_other'] : 'Other: ' . $old['item_other'];
        }

        $res = ReportService::add($request->user(), $old['type'], $item, $old['building'], $old['floor'],
            $old['room'], $old['description'], $saved);

        return redirect()->route('log', ['submitted' => $res['status'] === 'new' ? '1' : $res['status'], 'n' => $res['count']]);
    }
}