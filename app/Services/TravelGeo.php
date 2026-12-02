<?php

namespace App\Services;

use App\Support\GuideHtml;

/**
 * Rough travel geography for the trip planner: where towns and photographed spots are
 * (database/data/trip_geo.json, built by tools/destination-research/trip_geo.php), how long a visit
 * usually takes, and about how long it takes to get from one place to another.
 *
 * Times are estimates from straight-line distance: roads in the provinces wind and slow down through
 * towns, so the distance is stretched and driven at a modest average speed. Two places on different
 * islands need a boat (or, when far apart, a flight), which adds port time.
 */
class TravelGeo
{
    public const ROAD_FACTOR = 1.35;   // road distance compared with the straight line
    public const ROAD_KMH = 40;        // average door-to-door speed by car or van

    /**
     * How the traveler gets around: average road speed, minutes added to every trip (parking, waiting
     * for a jeepney or van, the tricycle to the gate) and the time for a short hop inside a town.
     */
    public const MODES = [
        'car' => ['label' => 'Car or hired van', 'kmh' => 40, 'extra' => 10, 'near' => 10],
        'commute' => ['label' => 'Commute', 'kmh' => 26, 'extra' => 25, 'near' => 15],
        'moto' => ['label' => 'Motorbike or scooter', 'kmh' => 35, 'extra' => 5, 'near' => 8],
    ];

    /** The mode travel times are worked out for (set per trip or per request). */
    private static string $mode = 'car';

    public static function setMode(?string $mode): void
    {
        self::$mode = isset(self::MODES[$mode ?? '']) ? $mode : 'car';
    }

    public static function mode(): string
    {
        return self::$mode;
    }

    /** Numbers for the same estimate in the browser. */
    public static function profile(): array
    {
        $m = self::MODES[self::$mode];
        return ['mode' => self::$mode, 'road' => self::ROAD_FACTOR, 'kmh' => $m['kmh'], 'extra' => $m['extra'], 'near' => $m['near'], 'boat' => self::BOAT_KMH, 'boatExtra' => self::BOAT_EXTRA, 'fly' => self::FLIGHT_FROM_KM];
    }
    public const BOAT_KMH = 28;        // fast craft and ferries
    public const BOAT_EXTRA = 60;      // getting to the port, waiting, boarding
    public const FLIGHT_FROM_KM = 350; // farther than this across water: fly

    /** Usual time spent at a place of each type, in minutes. */
    public const VISIT = [
        'waterfall' => 150, 'beach' => 180, 'island' => 240, 'resort area' => 180, 'dive site' => 240, 'mountain' => 240,
        'cave' => 120, 'lake' => 120, 'river' => 120, 'spring' => 120, 'farm' => 90, 'park' => 60, 'viewpoint' => 45,
        'church' => 45, 'heritage' => 60, 'landmark' => 45, 'museum' => 90, 'market' => 60, 'other' => 75,
        'food' => 60, 'festival' => 180, 'guide' => 60, 'stay' => 0,
    ];

    /** Which trip interests a place type serves. */
    public const INTERESTS = [
        'beaches' => ['beach', 'island', 'resort area', 'dive site'],
        'nature' => ['waterfall', 'mountain', 'cave', 'lake', 'river', 'spring', 'viewpoint', 'farm', 'park'],
        'heritage' => ['church', 'heritage', 'museum', 'landmark'],
        'food' => ['market', 'food', 'farm'],
        'culture' => ['festival', 'museum', 'heritage', 'church', 'market'],
        'diving' => ['dive site', 'island', 'beach'],
        'family' => ['beach', 'park', 'farm', 'museum', 'spring', 'lake', 'viewpoint'],
        'budget' => ['church', 'heritage', 'park', 'beach', 'market', 'viewpoint', 'waterfall', 'landmark'],
    ];

    /** Plain names for place types, for the cards. */
    public const TYPE_LABEL = [
        'waterfall' => 'Waterfall', 'beach' => 'Beach', 'island' => 'Island', 'resort area' => 'Beach area', 'dive site' => 'Dive site',
        'mountain' => 'Mountain', 'cave' => 'Cave', 'lake' => 'Lake', 'river' => 'River', 'spring' => 'Spring', 'farm' => 'Farm',
        'park' => 'Park', 'viewpoint' => 'Viewpoint', 'church' => 'Church', 'heritage' => 'Heritage', 'landmark' => 'Landmark',
        'museum' => 'Museum', 'market' => 'Market', 'other' => 'Place', 'food' => 'Food', 'festival' => 'Festival', 'guide' => 'Town', 'stay' => 'Stay',
    ];

    private static ?array $data = null;

    public function data(): array
    {
        if (self::$data === null) {
            $f = base_path('database/data/trip_geo.json');
            self::$data = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$data;
    }

    public static function townKey(string $s): string
    {
        $s = GuideHtml::nameKey($s);
        $s = preg_replace('~^city of ~', '', $s);
        return trim((string) preg_replace('~ city$~', '', (string) $s));
    }

    /** ['n' => name, 'll' => [lat, lng], 'i' => island, 'p' => province] or null. */
    public function town(?string $prov, ?string $town): ?array
    {
        if (!$town) return null;
        $towns = $this->data()['towns'] ?? [];
        $k = self::townKey($town);
        if ($prov && isset($towns[$prov . '|' . $k])) return self::named($towns[$prov . '|' . $k]) + ['p' => $prov, 'k' => $k];
        if ($prov) {
            // "Sapian" for "Sapi-An": the same name without the hyphen
            $loose = str_replace(' ', '', $k);
            foreach ($towns as $key => $t) {
                if (str_starts_with($key, $prov . '|') && str_replace(' ', '', substr($key, strlen($prov) + 1)) === $loose) {
                    return self::named($t) + ['p' => $prov, 'k' => substr($key, strlen($prov) + 1)];
                }
            }
            return null;
        }
        $hit = null;
        foreach ($towns as $key => $t) {
            if (substr($key, strpos($key, '|') + 1) !== $k) continue;
            if ($hit) return null; // the same name in two provinces: do not guess
            $hit = self::named($t) + ['p' => substr($key, 0, strpos($key, '|')), 'k' => $k];
        }
        return $hit;
    }

    /** Find a town by name, in this province first, then anywhere when the name is unique. */
    public function findTown(?string $name, ?string $prov = null): ?array
    {
        if (!$name) return null;
        $name = trim(explode(',', $name)[0]);
        return ($prov ? $this->town($prov, $name) : null) ?? $this->town(null, $name);
    }

    public function province(string $prov): ?array
    {
        $p = $this->data()['provinces'][$prov] ?? null;
        return $p ? $p + ['name' => $prov] : null;
    }

    /** A photographed spot by slug: type, town, province and a position (its own or its town's). */
    public function spot(?string $slug): ?array
    {
        $s = $slug ? ($this->data()['spots'][$slug] ?? null) : null;
        if (!$s) return null;
        $town = isset($s['k']) ? ($this->data()['towns'][$s['p'] . '|' . $s['k']] ?? null) : null;
        $ll = $s['ll'] ?? ($town['ll'] ?? null);
        return $s + ['ll' => $ll, 'i' => $town['i'] ?? ($this->data()['provinces'][$s['p']]['i'] ?? 'luzon'), 'town' => $town ? self::named($town)['n'] : null];
    }

    /**
     * Places to stay mapped on OpenStreetMap in a province, by town key (database/data/trip_stays.json,
     * built by tools/destination-research/osm_stays.php): [[name, kind, lat, lng, barangay], ...].
     */
    public function stays(string $prov): array
    {
        static $all = null;
        if ($all === null) {
            $f = base_path('database/data/trip_stays.json');
            $all = is_file($f) ? (json_decode((string) file_get_contents($f), true)['towns'] ?? []) : [];
        }
        $out = [];
        $pre = mb_strtolower($prov) . '|';
        foreach ($all as $k => $list) if (str_starts_with(mb_strtolower($k), $pre)) $out[substr($k, strlen($pre))] = $list;
        return $out;
    }

    /** @return array<int, array{n: string, town: string, d: string, w: string}> */
    public function foods(string $prov): array
    {
        return $this->data()['foods'][$prov] ?? [];
    }

    /** @return string[] provinces with a position */
    public function provinces(): array
    {
        return array_keys(array_filter($this->data()['provinces'] ?? [], fn ($p) => isset($p['ll'])));
    }

    /** @return array<string, array> towns of one province, keyed by town key */
    public function townsOf(string $prov): array
    {
        $out = [];
        foreach ($this->data()['towns'] ?? [] as $key => $t) {
            if (str_starts_with($key, $prov . '|')) $out[substr($key, strlen($prov) + 1)] = self::named($t) + ['p' => $prov, 'k' => substr($key, strlen($prov) + 1)];
        }
        return $out;
    }

    /** Cities by their usual name: "Laoag" -> "Laoag City". */
    private static function named(array $t): array
    {
        if (!empty($t['c']) && !str_contains((string) $t['n'], 'City')) $t['n'] .= ' City';
        return $t;
    }

    public static function km(array $a, array $b): float
    {
        $p = M_PI / 180;
        $h = sin(($b[0] - $a[0]) * $p / 2) ** 2 + cos($a[0] * $p) * cos($b[0] * $p) * sin(($b[1] - $a[1]) * $p / 2) ** 2;
        return 2 * 6371 * asin(min(1, sqrt($h)));
    }

    /**
     * About how long from a to b ({ll, i}), in minutes, and how: 'near' (same spot or a short hop),
     * 'drive', 'boat' or 'flight'.
     *
     * @return array{0: int, 1: string}
     */
    public static function leg(array $a, array $b): array
    {
        if (empty($a['ll']) || empty($b['ll'])) return [30, 'drive'];
        $km = self::km($a['ll'], $b['ll']);
        if (($a['i'] ?? 'luzon') !== ($b['i'] ?? 'luzon')) {
            if ($km >= self::FLIGHT_FROM_KM) return [self::round5(120 + $km / 500 * 60 + 60), 'flight'];
            return [self::round5($km / self::BOAT_KMH * 60 + self::BOAT_EXTRA), 'boat'];
        }
        $m = self::MODES[self::$mode];
        if ($km < 1.5) return [$m['near'], 'near'];
        return [self::round5($km * self::ROAD_FACTOR / $m['kmh'] * 60 + $m['extra']), 'drive'];
    }

    private static function round5(float $m): int
    {
        return (int) max(5, round($m / 5) * 5);
    }

    public static function label(int $min): string
    {
        if ($min < 60) return 'about ' . $min . ' min';
        $h = intdiv($min, 60); $m = $min % 60;
        $m = (int) (round($m / 15) * 15);
        if ($m === 60) { $h++; $m = 0; }
        return 'about ' . $h . ' h' . ($m ? ' ' . $m . ' min' : '');
    }

    public static function visit(string $type): int
    {
        return self::VISIT[$type] ?? 75;
    }

    /** @return string[] interests a place type serves */
    public static function interestsOf(string $type): array
    {
        return array_keys(array_filter(self::INTERESTS, fn ($types) => in_array($type, $types, true)));
    }
}
