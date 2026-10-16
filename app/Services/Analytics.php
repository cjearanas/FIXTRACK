<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Support\Campus;
use Carbon\Carbon;

/**
 * Numbers for the admin analytics dashboard: concerns per day, most reported facilities and the heatmaps.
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

        // ---- heatmap 1: building x concern type ----
        $types = array_keys(Campus::concernItems());
        if ($for && $for->adminOffice()) {                       // only the concern types of this office
            $types = array_values(array_filter($types, fn($t) => Campus::department($t) === $for->adminOffice()));
        }
        $buildings = array_keys(Campus::layout());
        foreach ($rows as $r) {
            if (!in_array($r->building, $buildings, true)) { $buildings[] = $r->building; }
            if (!in_array($r->type, $types, true)) { $types[] = $r->type; }
        }
        $place = [];
        foreach ($buildings as $b) { foreach ($types as $t) { $place[$b][$t] = 0; } }
        foreach ($rows as $r) { $place[$r->building][$r->type]++; }

        // ---- heatmap 2: weekday x hour the concern was filed ----
        $time = [];
        foreach (range(1, 7) as $dow) { foreach (range(0, 23) as $h) { $time[$dow][$h] = 0; } }
        foreach ($rows as $r) {
            $at = $r->created_at ? Carbon::parse($r->created_at) : null;
            if ($at) { $time[$at->dayOfWeekIso][$at->hour]++; }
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
            'types'     => $types,
            'buildings' => $buildings,
            'place'     => $place,
            'placeMax'  => max(1, ...array_values(array_map(fn($r) => max($r), $place))),
            'time'      => $time,
            'timeMax'   => max(1, ...array_values(array_map(fn($r) => max($r), $time))),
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