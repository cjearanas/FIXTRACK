<?php

namespace App\Support;

use App\Models\Building;
use App\Models\ConcernItem;
use App\Models\ConcernItemRoom;
use App\Models\ConcernType;
use App\Models\ConcernTypeRoom;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Support\Facades\Schema;

/**
 * Campus buildings, floors, rooms and the concern types / items offered for each room.
 * The buildings, floors and rooms are managed on the Facilities page (stored in the database);
 * defaultLayout() is only the starting list that the database is filled with the first time.
 */
class Campus
{
    /** Cached for the request, so the page does not ask the database again and again */
    private static ?array $cache = null;
    private static ?array $catalog = null;

    /** Facilities such as a court or canteen are kept as a building with this sort number or higher (no database change needed) */
    public const FACILITY_SORT = 1000;
    private static ?array $facs = null;

    public static function forget(): void
    {
        self::$cache = null;
        self::$catalog = null;
        self::$facs = null;
    }

    /** Is this "building" really a facility (court, canteen, ...)? */
    public static function isFacility(string $building): bool
    {
        if (self::$facs === null) {
            try {
                self::$facs = Schema::hasTable('buildings')
                    ? Building::where('sort', '>=', self::FACILITY_SORT)->pluck('name')->all() : [];
            } catch (\Throwable $e) {
                self::$facs = [];
            }
        }
        return $building !== '' && in_array($building, self::$facs, true);
    }

    /**
     * Building => Floor => Rooms that can be reported (only active ones, in the order set on the Facilities page).
     * Falls back to the built-in list if the facilities tables are not there yet.
     */
    public static function layout(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            if (!Schema::hasTable('buildings')) {
                return self::$cache = self::defaultLayout();
            }
            $out = [];
            $floors = [];
            foreach (Floor::where('active', true)->orderBy('sort')->orderBy('id')->get() as $f) {
                $floors[$f->building_id][] = $f;
            }
            $rooms = [];
            foreach (Room::where('active', true)->orderBy('sort')->orderBy('id')->get() as $r) {
                $rooms[$r->floor_id][] = $r->name;
            }
            foreach (Building::where('active', true)->orderBy('sort')->orderBy('id')->get() as $b) {
                foreach ($floors[$b->id] ?? [] as $f) {
                    if (!empty($rooms[$f->id])) {                 // a floor or building with no rooms left cannot be picked
                        $out[$b->name][$f->name] = $rooms[$f->id];
                    }
                }
            }
            return self::$cache = $out;
        } catch (\Throwable $e) {
            return self::defaultLayout();
        }
    }

    /** The photo shown for a building on Report an Issue */
    public static function buildingImage(string $name, ?string $uploaded = null): string
    {
        if ($uploaded && is_file(public_path('uploads/' . basename($uploaded)))) {
            return asset('uploads/' . rawurlencode($uploaded));
        }
        // public/images/<slug>.jpg|jpeg|png|webp or public/assets/buildings/<slug>.(same) wins over the drawn placeholder <slug>.svg
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        foreach (['images', 'assets/buildings'] as $dir) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if (is_file(public_path($dir . '/' . $slug . '.' . $ext))) {
                    return asset($dir . '/' . $slug . '.' . $ext);
                }
            }
        }
        $svg = 'assets/buildings/' . $slug . '.svg';
        return asset(is_file(public_path($svg)) ? $svg : 'assets/buildings/default.svg');
    }

    /** Building => Floor => Rooms, as first built into the system (used once to fill the database). */
    public static function defaultLayout(): array
    {
        // 'Room 101 (Graduate School Library)': number plus the name shown on the floor plan
        $r  = fn(string $no, string $name = ''): string => 'Room ' . $no . ($name === '' ? '' : ' (' . $name . ')');
        // several rooms with the same label: $same(['201', '202'], 'SHS')
        $same = fn(array $nos, string $name = ''): array => array_map(fn($n) => $r($n, $name), $nos);
        $cr = ['Female Comfort Room', 'Male Comfort Room'];

        $layout = [];

        // ---------------- New Academic Building ----------------
        $layout['New Academic Building'] = [
            'Basement' => [
                $r('001', 'Crim Forensic Lab'), $r('002', 'Investigation Crim Lab'), $r('003', 'Darkroom Crimlab'),
                $r('004', 'Criminology'), $r('005', 'Criminology'), $r('006', 'SHS'), $r('007', 'SHS'), $r('008', 'NSTP'),
                $r('009', 'Stockroom Accounting'), $r('010', 'Civil Engineering Laboratory'),
                $r('011', 'Industrial Engineering Tech. Lab'), $r('012', 'SHS'), $r('013', 'Moot Court'),
                $r('014', 'Crime Scene Lab'), $r('015', 'Dactyloscopy / Ballistics'), $r('016', 'Social Works'),
                'RCVJ Storage', 'Electrical Room',
            ],
            'Ground Floor' => array_merge([
                $r('101', 'Records Room, Basic Education'), $r('102', 'Records Room, Grad School'),
                $r('103', 'Registrar, College / Grad School'), $r('104', 'Registrar, Basic Ed'), $r('105', 'Treasury'),
                $r('106', 'Accounting'), $r('107', 'Internal Audit'), $r('108', 'Electrical Lab'),
                $r('109', 'Criminology Department Office'), $r('110', 'Development Office'),
                $r('111', 'VPAG / Dean of Colleges'), $r('112', 'Admission / Registrar Office'), $r('113', 'Archives'),
                $r('114', 'SHS Library'), 'Storage Room', 'Electrical Room',
            ], $cr),
            '2nd Floor' => array_merge([
                $r('201', 'College of Engineering'), $r('202', 'College of Engineering'), $r('203', 'College of Engineering'),
                $r('204', 'GSBM / OEPA / GSE'), $r('205', 'HRD Office'), $r('206', 'Research & Publications'),
                $r('207', 'Chem Lab'), $r('208', 'Physics Lab'), $r('209', 'College of Law Library'),
                $r('210', 'College of Law'), $r('211', 'College of Engineering'), $r('212', 'College of Engineering'),
                $r('213', 'College of Engineering'), 'GSBM Storage', 'Electrical Room',
            ], $cr),
            '3rd Floor' => array_merge([
                $r('301', 'SHS'), $r('302', 'ICTC - Technical & Cybersec'), $r('303', 'Computer Laboratory 8'),
                $r('304', 'Multimedia'), $r('305', 'Computer Laboratory 9'), $r('306', 'Computer Laboratory 10'),
                $r('307', 'Computer Laboratory 11'), $r('308', 'SHS'), $r('309', 'SHS'), $r('310', 'SHS'), $r('311', 'SHS'),
                $r('312', 'College'), $r('313', 'College'), 'GSBM Storage', 'Electrical Room',
            ], $cr),
            '4th Floor' => array_merge([
                $r('401', "Dean's Office, CNHS"), $r('402', 'Faculty Room, CNHS'), $r('403', 'Conference Room, CNHS'),
                $r('404', 'Nursing Skills Laboratory'), $r('405', 'Skills Lab, CNHS'), $r('406', 'Skills Lab, CNHS'),
                $r('407', 'CNHS'), $r('408', 'CNHS'), $r('409', 'CNHS'), $r('410', 'CNHS'), $r('411', 'CNHS'),
                $r('412', 'Skills Lab, CNHS'), $r('413', 'CNHS'), 'OEPA Storage', 'Electrical Room',
            ], $cr),
            '5th Floor' => array_merge(
                $same(['501', '502', '503'], 'SHS'), [$r('504', 'Audio Visual Room')],
                $same(['505', '506', '507', '508', '509', '510', '511', '512', '513'], 'SHS'),
                ['Storage Room', 'Electrical Room'], $cr),
            '6th Floor' => array_merge(
                $same(['601', '602', '603'], 'SHS'), [$r('604', "President's Office")],
                $same(['605', '606', '607', '608', '609', '610', '611', '612', '613'], 'SHS'),
                ['Storage Room', 'Electrical Room'], $cr),
            '7th Floor' => [
                'Function Hall', 'Mezzanine', 'Mezzanine Control Room (Left)', 'Mezzanine Control Room (Right)',
                'Mezzanine Dressing Room (Left)', 'Mezzanine Dressing Room (Right)',
            ],
        ];

        // ---------------- College Building (plus the college grounds) ----------------
        $layout['College Building'] = [
            'Ground Floor' => array_merge(['Male Comfort Room'], [
                $r('101', 'Graduate School Library'), $r('102'), $r('103', 'College Library'), $r('104'),
                $r('105', 'College Room 105'), $r('106', 'College of Education'), $r('107', 'Guidance Office Testing Room'),
                $r('108', 'Guidance Office College'), $r('109', 'CBAA'), $r('110', 'OSA'), $r('111', 'College Clinic'),
                'Female Comfort Room', 'Storage Room',
            ]),
            '2nd Floor' => [
                'Male Comfort Room', $r('210'), $r('209', 'BA Simulation'), $r('208', 'Psych Lab'), $r('207', 'IMC'),
                $r('206', 'Audio Visual Room'), $r('205-B', 'ITD College'), $r('205-A', 'NSTP'),
                $r('204', 'College of Informatics'), $r('203', 'CAS'), $r('202', 'Science Lab'),
                $r('201', 'Chemistry Lab'), 'Female Comfort Room', 'Storage Room',
            ],
            '3rd Floor' => [
                $r('311', 'Female Faculty Room'), $r('310'), $r('309'), $r('308'), $r('307'), $r('306'), $r('305'),
                $r('304'), $r('303'), $r('302'), $r('301'), $r('300', 'Male Faculty Room'), 'Storage Room',
            ],
            'College Grounds' => ['Mock Hotel', 'CHTM', 'Chaplaincy'],
        ];

        // ---------------- Junior High School (Retrofitted Building) ----------------
        $layout['Junior High School'] = [
            'Ground Floor' => [
                'Male Comfort Room', $r('108', 'Computer Laboratory 7'), $r('107', 'Computer Laboratory 6'),
                $r('106', 'Computer Laboratory 5'), $r('105', 'Computer Laboratory 4'), $r('104', 'Computer Laboratory 3'),
                $r('103', 'External Affairs Office'), $r('102', "JHS Principal's Office"), $r('101', 'Faculty Room'),
                'Female Comfort Room',
            ],
            '2nd Floor' => [
                'Male Comfort Room', $r('210'), $r('209'), $r('208'), $r('207'), $r('206'), $r('205'), $r('204'),
                $r('203', "Discipline's Office"), $r('202', 'Guidance Office'), $r('201', 'JHS Library'),
                'Female Comfort Room',
            ],
            '3rd Floor' => [
                $r('311', 'Faculty Room 2'), $r('310'), $r('309'), $r('308'), $r('307'), $r('306'), $r('305'),
                $r('304'), $r('303'), $r('302'), $r('301', 'Faculty Room 1'),
            ],
        ];

        // ---------------- Senior High School (Old High School Building) ----------------
        $layout['Senior High School'] = [
            'Ground Floor' => [
                $r('001', "SHS Principal's Office"), $r('002', 'SHS Faculty Room'), $r('003', 'University Clinic'),
                $r('004', 'Chemistry Laboratory'), $r('005', 'SHS Library'), $r('006', 'Purchasing & Property'),
                $r('007', 'Union Office'), $r('008', 'General Services Office'), $r('009', 'Tailoring'),
                'Administrative Office', 'Gymnasium / Athletics Department',
                $r('101', 'Biology Lab'), $r('102', 'OSA'), $r('103', 'Faculty Room, HUMMS'), $r('104', 'Guidance SHS'),
                $r('105', 'Guidance SHS'), $r('106', 'Faculty Room, ABM'), $r('107', 'Faculty Room, ICT'),
                $r('108', 'Disciplines Office'), $r('109', 'Faculty Room, STEM'), $r('110', 'H.E. Lab'), $r('111', 'H.E. Lab'),
                'Female Comfort Room', 'Male Comfort Room',
            ],
            '2nd Floor' => [
                $r('201', 'Speech Lab'), $r('202'), $r('203'), $r('204'), $r('205'), $r('206'), $r('207', 'Faculty Room, H.E.'),
            ],
            '3rd Floor' => [
                $r('301'), $r('302', 'Faculty Room, H.E.'), $r('303'), $r('304'), $r('305'), $r('306'),
                $r('307', 'Practice House'), $r('308', 'T.L.E. Lab'), $r('309'), $r('310'), $r('311'), $r('312'),
                $r('313'), $r('314'), $r('315'), $r('316', 'Engineering Lab'),
            ],
        ];

        // ---------------- Elementary Building ----------------
        $layout['Elementary Building'] = [
            'Ground Floor' => array_merge([
                $r('101', 'Guidance'), $r('102'), $r('103'), $r('104', 'Clinic'), $r('105-A', 'Stock Room'),
                $r('105-B', 'Faculty Room'), $r('106-A', "Principal's Office"), $r('106-B', 'Library'),
                $r('107-A', 'Computer Laboratory 2'), $r('107-B', 'Computer Laboratory 1'), $r('108', 'Science Room'),
                $r('109', 'HELE Room'), $r('110', 'Nursery'), $r('111', 'Kindergarten'), $r('112', 'Music Room'),
                $r('113', 'Kinder'), $r('114', 'Kinder'), 'School Canteen', 'Multi-Purpose Hall',
            ], $cr),
            '2nd Floor' => array_merge([
                $r('201', 'Stockroom, SHS'), $r('202', 'SHS'), $r('203'), $r('204'), $r('205', 'SHS'), $r('206', 'SHS'),
                $r('207', 'SHS'), $r('208', 'LRC'), $r('209'), $r('210'), $r('211'), $r('212'), $r('213'), $r('214'),
                $r('215'), $r('216'), $r('217'),
            ], $cr),
        ];

        // building order shown on the Report an Issue page
        $order = ['New Academic Building', 'College Building', 'Junior High School', 'Senior High School', 'Elementary Building'];
        return array_merge(array_flip($order), $layout);
    }

    /** Types that the system's own rules depend on: they can be switched off and their items edited, but not renamed or removed */
    public const BUILTIN_TYPES = ['Air Conditioning', 'Electrical', 'Furniture', 'Fire Safety', 'Cleaning', 'Device / Network',
                                  'Leaking Pipe', 'Broken Window', 'Structure', 'Elevator', 'Other'];

    /** The starting concern types: name => [department, items]. The database is filled with this once (see the facilities migration). */
    public static function seedTypes(): array
    {
        return [
            'Air Conditioning' => ['GSO', ['Air Conditioner Unit']],
            'Electrical'       => ['GSO', ['Electric Fan', 'Light / Bulb']],
            'Furniture'        => ['GSO', ['Whiteboard', 'Table', 'Chair']],
            'Fire Safety'      => ['GSO', ['Fire Hose Cabinet']],
            'Cleaning'         => ['GSO', ['Spilled Liquid', 'Trash / Garbage', 'Dirty Floor / Wall', 'Other']],
            // technology (handled by ICTC): individual equipment, not a whole computer
            'Device / Network' => ['ICTC', ['System Unit (CPU)', 'Monitor', 'Keyboard', 'Mouse', 'TV', 'Printer', 'Internet / Network', 'Other', 'CCTV']],
            'Leaking Pipe'     => ['GSO', ['Faucet', 'Toilet', 'Sink', 'Water Pipe', 'Drainage', 'Other']],
            'Broken Window'    => ['GSO', ['Window Glass', 'Window Frame', 'Window Lock', 'Curtain / Blinds', 'Other']],
            // stairs, elevators and hallways
            'Structure'        => ['GSO', ['Handrail', 'Steps / Flooring', 'Floor / Tile', 'Ceiling (leak / damage)', 'Wall / Paint', 'Door']],
            'Elevator'         => ['GSO', ['Not Working / Stuck', 'Elevator Door', 'Button Panel', 'Elevator Light / Fan', 'Emergency Alarm / Phone']],
            'Other'            => ['GSO', ['Other']],
        ];
    }

    /** Items every ordinary room offers for a type (the rest are only for the rooms that need them) */
    private const EVERYWHERE = [
        'Air Conditioning' => ['Air Conditioner Unit'],
        'Electrical'       => ['Electric Fan'],
        'Furniture'        => ['Whiteboard', 'Table', 'Chair'],
        'Fire Safety'      => ['Fire Hose Cabinet'],
        'Cleaning'         => ['Spilled Liquid', 'Trash / Garbage', 'Dirty Floor / Wall', 'Other'],
        'Device / Network' => ['System Unit (CPU)', 'Monitor', 'Keyboard', 'Mouse', 'TV', 'Printer', 'Internet / Network', 'Other'],
        'Leaking Pipe'     => ['Faucet', 'Toilet', 'Sink', 'Water Pipe', 'Drainage', 'Other'],
        'Broken Window'    => ['Window Glass', 'Window Frame', 'Window Lock', 'Curtain / Blinds', 'Other'],
        'Other'            => ['Other'],
    ];

    /** Concern types and items as set on the Facilities page. Falls back to the starting list if the tables are not there yet. */
    private static function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }
        $cat = ['types' => [], 'items' => [], 'db' => false];
        try {
            if (Schema::hasTable('concern_types')) {
                $cat['db'] = true;
                $names = [];
                foreach (ConcernType::orderBy('sort')->orderBy('id')->get() as $t) {
                    $cat['types'][$t->name] = ['department' => (string)$t->department, 'active' => (bool)$t->active, 'id' => (int)$t->id,
                                               'scope' => $t->scope === 'selected' ? 'selected' : 'all', 'places' => []];
                    $names[$t->id] = $t->name;
                }
                $items = ConcernItem::orderBy('sort')->orderBy('id')->get();
                $itemNames = [];
                foreach ($items as $it) {
                    $itemNames[$it->id] = $it;
                }
                // things limited to chosen rooms: remember those rooms as "building|floor|room" keys
                $needPlaces = array_filter($cat['types'], fn($t) => $t['scope'] === 'selected');
                foreach ($items as $it) {
                    if ($it->scope === 'selected') {
                        $needPlaces = [1];
                    }
                }
                $place = [];
                if ($needPlaces) {
                    $bn = [];
                    foreach (Building::all() as $b) {
                        $bn[$b->id] = $b->name;
                    }
                    $fl = [];
                    foreach (Floor::all() as $f) {
                        $fl[$f->id] = [$bn[$f->building_id] ?? '', $f->name];
                    }
                    foreach (Room::all() as $r) {
                        $place[$r->id] = ($fl[$r->floor_id][0] ?? '') . '|' . ($fl[$r->floor_id][1] ?? '') . '|' . $r->name;
                    }
                    foreach (ConcernTypeRoom::all() as $row) {
                        if (isset($names[$row->type_id], $place[$row->room_id])) {
                            $cat['types'][$names[$row->type_id]]['places'][$place[$row->room_id]] = true;
                        }
                    }
                }
                $itemPlaces = [];
                if ($needPlaces) {
                    try {
                        foreach (ConcernItemRoom::all() as $row) {
                            if (isset($place[$row->room_id])) {
                                $itemPlaces[$row->item_id][$place[$row->room_id]] = true;
                            }
                        }
                    } catch (\Throwable $e) {      // table not created yet
                    }
                }
                foreach ($items as $it) {
                    if (isset($names[$it->type_id]) && $it->active) {
                        $cat['items'][$names[$it->type_id]][] = ['name' => $it->name, 'base' => $it->base,
                                                                 'scope' => $it->scope === 'selected' ? 'selected' : 'all', 'places' => $itemPlaces[$it->id] ?? []];
                    }
                }
            }
        } catch (\Throwable $e) {
            $cat = ['types' => [], 'items' => [], 'db' => false];
        }
        if (!$cat['db'] || !$cat['types']) {
            $cat['types'] = [];
            $cat['items'] = [];
            foreach (self::seedTypes() as $name => [$dept, $items]) {
                $cat['types'][$name] = ['department' => $dept, 'active' => true, 'id' => 0, 'scope' => 'all', 'places' => []];
                foreach ($items as $i) {
                    $cat['items'][$name][] = ['name' => $i, 'base' => $i, 'scope' => 'all', 'places' => []];
                }
            }
        }
        return self::$catalog = $cat;
    }

    /**
     * The items to offer for a type: the listed standard items (by their original name, so renaming one
     * is fine) that are still switched on, plus any items you added yourself.
     */
    private static function resolve(string $type, array $baseKeys, ?string $key = null): array
    {
        $have = array_values(array_filter(self::catalog()['items'][$type] ?? [],
            fn($it) => $it['scope'] !== 'selected' || ($key !== null && isset($it['places'][$key]))));   // items limited to chosen rooms
        $out = [];
        foreach ($baseKeys as $k) {
            foreach ($have as $it) {
                if ($it['base'] === $k) {
                    $out[] = $it['name'];
                }
            }
        }
        foreach ($have as $it) {
            if ($it['base'] === null) {
                $out[] = $it['name'];
            }
        }
        return array_values(array_unique($out));
    }

    private static function placeKey(string $room, string $building, string $floor): ?string
    {
        return $building === '' ? null : $building . '|' . $floor . '|' . $room;
    }

    private static function typeIsOn(string $type): bool
    {
        return !empty(self::catalog()['types'][$type]['active']);
    }

    /** Concern type => Items (the usual list for an ordinary room); only types that are switched on */
    public static function concernItems(): array
    {
        $out = [];
        foreach (self::catalog()['types'] as $name => $t) {
            if ($t['active']) {
                $out[$name] = self::resolve($name, self::EVERYWHERE[$name] ?? [], null);
            }
        }
        return $out;
    }

    /** Offices, faculty rooms, libraries and clinics (as opposed to classrooms and labs) */
    public static function isOfficeRoom(string $room): bool
    {
        return (bool)preg_match('/office|registrar|treasury|accounting|internal audit|records room|admission|archives|dean|faculty room|guidance|discipline|clinic|library|HRD|research|\\bOSA\\b|president|union|purchasing|general services|external affairs|CBAA|\\bCAS\\b|\\bLRC\\b|conference|ictc/i', $room);
    }

    /** Stairs, elevators and hallways */
    public static function isCommonArea(string $room): bool
    {
        return (bool)preg_match('/\\b(stairs?|stairway|elevator|lift|hallway|corridor)\\b/i', $room);
    }

    /**
     * Items that differ from the usual list for a particular room (computer laboratories only have
     * a computer, TV, air conditioner, whiteboard, table, chair and fire hose cabinet).
     * Returns [concern type => items], or [] when the room uses the usual lists.
     */
    public static function itemOverrides(string $room, string $building = '', string $floor = ''): array
    {
        $raw = self::rawOverrides($room, $building);
        $key = self::placeKey($room, $building, $floor);
        $out = [];
        foreach ($raw as $type => $keys) {
            $out[$type] = self::resolve($type, $keys, $key);
        }
        return $out;
    }

    private static function rawOverrides(string $room, string $building = ''): array
    {
        if (stripos($room, 'Comfort Room') !== false) {
            return [];
        }
        // stairs, elevators and hallways (a court, canteen and other facilities are treated like open areas)
        if (self::isCommonArea($room) || self::isFacility($building)) {
            if (preg_match('/elevator|lift/i', $room)) {
                return ['Elevator' => ['Not Working / Stuck', 'Elevator Door', 'Button Panel', 'Elevator Light / Fan', 'Emergency Alarm / Phone'],
                        'Electrical' => ['Light / Bulb'], 'Device / Network' => ['CCTV', 'Other']];
            }
            if (preg_match('/stair/i', $room)) {
                return ['Structure' => ['Handrail', 'Steps / Flooring', 'Ceiling (leak / damage)', 'Wall / Paint'],
                        'Electrical' => ['Light / Bulb'], 'Fire Safety' => ['Fire Hose Cabinet'], 'Device / Network' => ['CCTV', 'Other']];
            }
            return ['Structure' => ['Floor / Tile', 'Ceiling (leak / damage)', 'Wall / Paint', 'Door'],       // hallway
                    'Electrical' => ['Light / Bulb', 'Electric Fan'], 'Fire Safety' => ['Fire Hose Cabinet'], 'Device / Network' => ['CCTV', 'Other']];
        }
        if (stripos($room, 'Computer Laboratory') !== false) {
            return ['Device / Network' => ['System Unit (CPU)', 'Monitor', 'Keyboard', 'Mouse', 'TV', 'Internet / Network', 'Other']];
        }
        // offices: no whiteboard and no TV, but they have computer equipment
        if (self::isOfficeRoom($room)) {
            $o = ['Furniture' => ['Table', 'Chair'], 'Electrical' => ['Electric Fan']];
            if (stripos($room, 'ictc') === false) {              // the ICTC office keeps the full technology list
                $o['Device / Network'] = ['System Unit (CPU)', 'Monitor', 'Keyboard', 'Mouse', 'Printer', 'Internet / Network', 'Other'];
            }
            return $o;
        }
        // ordinary rooms (classrooms etc.): only the TV is technology
        if (!self::isTechRoom($room)) {
            return ['Device / Network' => ['TV']];
        }
        // other technology rooms (multimedia, audio visual, IMC, ITD): equipment, but no printer (only offices have one)
        return ['Device / Network' => ['System Unit (CPU)', 'Monitor', 'Keyboard', 'Mouse', 'TV', 'Internet / Network', 'Other']];
    }

    /** Rooms that have computer / AV equipment besides a TV */
    public static function isTechRoom(string $room): bool
    {
        return (bool)preg_match('/computer laboratory|ictc|multimedia|audio visual|\\bIMC\\b|\\bITD\\b/i', $room);
    }

    /** The items to choose from for a concern type in a given room */
    public static function roomItems(string $room, string $type, string $building = '', string $floor = ''): array
    {
        $over = self::itemOverrides($room, $building, $floor);
        if (isset($over[$type])) {
            return $over[$type];
        }
        return self::typeIsOn($type) ? self::resolve($type, self::EVERYWHERE[$type] ?? [], self::placeKey($room, $building, $floor)) : [];
    }

    /** Is this concern type allowed at this place? (types limited to chosen rooms on the Facilities page) */
    private static function typeAllowedAt(string $type, string $building, string $floor, string $room): bool
    {
        $t = self::catalog()['types'][$type] ?? null;
        if (!$t || $t['scope'] !== 'selected') {
            return true;
        }
        return isset($t['places'][$building . '|' . $floor . '|' . $room]);
    }

    /** Which maintenance department handles a concern type (set on the Facilities page; technology goes to ICTC) */
    public static function department(string $type): string
    {
        $d = self::catalog()['types'][$type]['department'] ?? '';
        if ($d === 'ICTC' || $d === 'GSO') {
            return $d;
        }
        return $type === 'Device / Network' ? 'ICTC' : 'GSO';
    }

    /**
     * The concern types offered in a room. Pass the building and floor too, so types an admin limited to
     * chosen rooms can be matched to the exact room (room names repeat, for example "Stairs").
     */
    public static function roomConcerns(string $room, string $building = '', string $floor = ''): array
    {
        $cat = self::catalog()['types'];
        $custom = array_values(array_filter(array_keys($cat), fn($n) => !in_array($n, self::BUILTIN_TYPES, true)));
        $comfort = stripos($room, 'Comfort Room') !== false;

        if ($comfort) {
            // comfort rooms: pipes, windows, anything else
            $types = ['Leaking Pipe', 'Cleaning', 'Broken Window'];
        } elseif (self::isCommonArea($room) || self::isFacility($building)) {
            $types = preg_match('/elevator|lift/i', $room)
                ? ['Elevator', 'Electrical', 'Device / Network', 'Cleaning']
                : ['Structure', 'Electrical', 'Device / Network', 'Fire Safety', 'Cleaning'];
        } else {
            // a normal room: air conditioner, electric fan / TV, whiteboard / table / chair, fire hose cabinet
            $types = ['Device / Network', 'Air Conditioning'];     // every room has at least the TV, which ICTC handles
            // rooms with sinks and water lines
            if (preg_match('/chem|science|physics|biology|h\\.e\\. lab|skills lab|nursing skills|canteen|clinic|mock hotel|chtm|practice house|crime scene|tailoring/i', $room)) {
                $types[] = 'Leaking Pipe';
            }
            $types = array_merge($types, ['Electrical', 'Furniture', 'Fire Safety', 'Cleaning']);
        }
        // types the admin added: everywhere except comfort rooms, or only the rooms chosen for them
        foreach ($custom as $n) {
            if (($cat[$n]['scope'] ?? 'all') === 'selected' ? self::typeAllowedAt($n, $building, $floor, $room) : !$comfort) {
                $types[] = $n;
            }
        }
        $types[] = 'Other';

        // only types that are switched on, allowed here and with something to pick
        return array_values(array_filter($types, fn($t) => self::typeIsOn($t) && self::typeAllowedAt($t, $building, $floor, $room) && self::roomItems($room, $t, $building, $floor)));
    }

    /** Can this maintenance staff account work on a concern of this type? (department must match) */
    public static function staffCanHandle($user, string $concernType): bool
    {
        return $user && (string)$user->department === self::department($concernType);
    }
}