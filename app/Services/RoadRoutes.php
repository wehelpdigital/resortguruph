<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Road shapes for the trip preview's animated map: one OSRM request per run of stops (OpenStreetMap
 * data, routing.openstreetmap.de), cached for a month, so the line follows the roads instead of
 * cutting across country. Only place coordinates are sent.
 */
class RoadRoutes
{
    private const URL = 'https://routing.openstreetmap.de/routed-car/route/v1/driving/';

    /**
     * @param  array<int, array<int, array{0: float, 1: float}>>  $runs  each run: 2 to 25 [lat, lng] points in order
     * @return array<int, array<int, array<int, array{0: float, 1: float}>>|null>  per run, one point list per leg (null when no route)
     */
    public function lines(array $runs): array
    {
        $out = [];
        $misses = 0;
        foreach ($runs as $i => $pts) {
            $pts = array_values(array_filter($pts, fn ($p) => is_array($p) && count($p) === 2));
            if (count($pts) < 2) { $out[$i] = null; continue; }
            $key = 'roads_v1_' . md5(json_encode(array_map(fn ($p) => [round((float) $p[0], 4), round((float) $p[1], 4)], $pts)));
            $hit = Cache::get($key);
            if ($hit === null && $misses < 12) {
                if ($misses++) usleep(350000); // the public server asks for gentle use
                $hit = $this->fetch($pts);
                // a failed lookup is remembered briefly so a bad run does not hammer the server
                Cache::put($key, $hit ?: [], $hit ? now()->addDays(30) : now()->addMinutes(20));
            }
            $out[$i] = $hit ?: null;
        }
        return $out;
    }

    private function fetch(array $pts): ?array
    {
        $coords = implode(';', array_map(fn ($p) => round((float) $p[1], 6) . ',' . round((float) $p[0], 6), $pts));
        try {
            $res = Http::timeout(8)->withHeaders(['User-Agent' => 'route-preview/1.0 (generic client)'])
                ->get(self::URL . $coords, ['overview' => 'false', 'steps' => 'true', 'geometries' => 'polyline6']);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$res->ok() || $res->json('code') !== 'Ok') return null;
        $legs = [];
        foreach ((array) $res->json('routes.0.legs', []) as $leg) {
            $line = [];
            foreach ((array) ($leg['steps'] ?? []) as $step) {
                foreach (self::decode((string) ($step['geometry'] ?? '')) as $p) {
                    $last = end($line);
                    if (!$last || $last[0] !== $p[0] || $last[1] !== $p[1]) $line[] = $p;
                }
            }
            $legs[] = self::thin($line, 220);
        }
        return count($legs) === count($pts) - 1 ? $legs : null;
    }

    /** Google's encoded polyline format at 1e6 precision (what OSRM sends with geometries=polyline6). */
    public static function decode(string $s): array
    {
        $pts = []; $lat = 0; $lng = 0; $i = 0; $n = strlen($s);
        while ($i < $n) {
            foreach ([0, 1] as $k) {
                $shift = 0; $result = 0;
                do { $b = ord($s[$i++]) - 63; $result |= ($b & 0x1f) << $shift; $shift += 5; } while ($b >= 0x20 && $i < $n);
                $d = ($result & 1) ? ~($result >> 1) : ($result >> 1);
                if ($k === 0) $lat += $d; else $lng += $d;
            }
            $pts[] = [round($lat / 1e6, 5), round($lng / 1e6, 5)];
        }
        return $pts;
    }

    /** Keep at most $max points, always the first and last. */
    private static function thin(array $line, int $max): array
    {
        $n = count($line);
        if ($n <= $max) return $line;
        $out = [];
        for ($i = 0; $i < $max - 1; $i++) $out[] = $line[(int) floor($i * ($n - 1) / ($max - 1))];
        $out[] = $line[$n - 1];
        return $out;
    }
}
