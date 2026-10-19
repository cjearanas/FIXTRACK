<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Support\Campus;
use Carbon\Carbon;

/**
 * Numbers for the admin analytics dashboard: concerns per day, most reported facilities and the heatmaps (rooms x items, months x weeks).
 * One report = one concern (several people reporting the same fault are counted in "people").
 */
class Analytics
{
    public const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];

    /** One-hue sequential ramp, light -> dark (blue 100..700) */
    private const RAMP = ['#cde2fb', '#9ec5f4', '#6da7ec', '#3987e5', '#256abf', '#1c5cab', '#104281', '#0d366b'];
    private const EMPTY = '#f0efec';

    public static function range(?string $value): int
    {
        $n = (int) $value;
        return isset(self::RANGES[$n]) ? $n : 30;
    }

    /** $for = the administrator looking at it: ICTC sees technology concerns, GSO the others */
    public static function build(int $days, ?User $for = null): array
    {
        $today = Carbon::today();
        $from  = $today->copy()->subDays($days - 1);
        $rows  = Report::where('filed_on', '>=', $from->toDateString())->get();
        if ($for) {
            $rows = $rows->filter(fn($r) => $for->adminHandles((string)$r->type))->values();
        }

        // ---- concerns per day ----
        $perDay = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $perDay[$d->toDateString()] = ['date' => $d->copy(), 'n' => 0];
        }
        foreach ($rows as $r) {
            $k = Carbon::parse($r->filed_on)->toDateString();
            if (isset($perDay[$k])) {
                $perDay[$k]['n']++;
            }
        }
        $daily = array_values($perDay);
        $maxDay = max(1, ...array_column($daily, 'n'));
        $peak = collect($daily)->sortByDesc('n')->first();

        // ---- most reported facilities ----
        $rooms = [];
        $items = [];
        foreach ($rows as $r) {
            $people = max(1, (int) $r->count);
            $rk = $r->building . '|' . $r->room;
            $rooms[$rk] ??= ['label' => $r->room, 'sub' => $r->building . ' · ' . $r->floor, 'n' => 0, 'people' => 0];
            $rooms[$rk]['n']++;
            $rooms[$rk]['people'] += $people;

            $name = trim((string) $r->item) !== '' && $r->item !== 'Other' ? $r->item : $r->type;
            $ik = $name . '|' . $r->type;
            $items[$ik] ??= ['label' => $name, 'sub' => $r->type, 'n' => 0, 'people' => 0];
            $items[$ik]['n']++;
            $items[$ik]['people'] += $people;
        }
        $rank = fn(array $list) => collect($list)->sortByDesc(fn($x) => [$x['n'], $x['people']])->take(8)->values()->all();

        // ---- heatmap 1: rooms x items (the 10 busiest rooms, the 8 most reported items) ----
        $itemName = fn($r) => (trim((string) $r->item) === '' || str_starts_with((string) $r->item, 'Other')) ? 'Other' : (string) $r->item;
        $roomN = [];
        $itemN = [];
        $cells = [];
        foreach ($rows as $r) {
            $rk = $r->building . '|' . $r->room;
            $in = $itemName($r);
            $roomN[$rk] = ($roomN[$rk] ?? 0) + 1;
            $itemN[$in] = ($itemN[$in] ?? 0) + 1;
            $cells[$rk][$in] = ($cells[$rk][$in] ?? 0) + 1;
        }
        arsort($roomN);
        arsort($itemN);
        $heatRooms = [];
        foreach (array_slice(array_keys($roomN), 0, 10) as $rk) {
            [$bld, $rm] = explode('|', $rk, 2);
            $heatRooms[] = ['key' => $rk, 'label' => $rm, 'sub' => $bld];
        }
        $heatItems = array_slice(array_keys($itemN), 0, 8);
        $place = [];
        $placeMax = 1;
        foreach ($heatRooms as $hr) {
            foreach ($heatItems as $in) {
                $v = $cells[$hr['key']][$in] ?? 0;
                $place[$hr['key']][$in] = $v;
                $placeMax = max($placeMax, $v);
            }
        }

        // ---- heatmap 2: months x weeks of the month (last 6 months, not tied to the day range) ----
        $monthStart = $today->copy()->startOfMonth()->subMonths(5);
        $mrows = Report::where('filed_on', '>=', $monthStart->toDateString())->get();
        if ($for) {
            $mrows = $mrows->filter(fn($r) => $for->adminHandles((string)$r->type))->values();
        }
        $months = [];
        for ($m = $monthStart->copy(); $m->lte($today); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->format('M Y'), 'days' => (int) $m->daysInMonth, 'start' => $m->copy()];
        }
        $time = [];
        $timeMax = 1;
        foreach ($months as $key => $m) {
            foreach (range(1, 5) as $w) { $time[$key][$w] = 0; }
        }
        foreach ($mrows as $r) {
            $d = Carbon::parse($r->filed_on);
            $key = $d->format('Y-m');
            if (!isset($time[$key])) { continue; }
            $w = (int) ceil($d->day / 7);                  // days 1-7 = week 1 ... 29-31 = week 5
            $time[$key][$w]++;
            $timeMax = max($timeMax, $time[$key][$w]);
        }
        $weekRanges = [];
        foreach ($months as $key => $m) {
            foreach (range(1, 5) as $w) {
                $from1 = ($w - 1) * 7 + 1;
                $to1   = min($w * 7, $m['days']);
                $weekRanges[$key][$w] = ($from1 > $m['days'] || $m['start']->copy()->addDays($from1 - 1)->gt($today)) ? null : ($from1 === $to1 ? $m['start']->format('M') . ' ' . $from1 : $m['start']->format('M') . ' ' . $from1 . '–' . $to1);
            }
        }

        return [
            'days'      => $days,
            'range'     => self::RANGES[$days],
            'total'     => $rows->count(),
            'average'   => round($rows->count() / $days, 1),
            'peak'      => $peak && $peak['n'] > 0 ? $peak : null,
            'topType'   => $rows->isEmpty() ? null : collect($rows->countBy('type'))->sortDesc()->keys()->first(),
            'daily'     => $daily,
            'maxDay'    => $maxDay,
            'rooms'     => $rank($rooms),
            'items'     => $rank($items),
            'heatRooms' => $heatRooms,
            'heatItems' => $heatItems,
            'place'     => $place,
            'placeMax'  => $placeMax,
            'months'    => $months,
            'time'      => $time,
            'weekRanges'=> $weekRanges,
            'timeMax'   => $timeMax,
        ];
    }

    /** Heatmap cell style for a value: [background, text colour] */
    public static function cell(int $value, int $max): array
    {
        if ($value <= 0) {
            return [self::EMPTY, '#8a8984'];
        }
        $i = (int) round(($value / $max) * (count(self::RAMP) - 1));
        return [self::RAMP[$i], $i >= 4 ? '#fff' : '#0b0b0b'];
    }

    public static function ramp(): array
    {
        return self::RAMP;
    }
}