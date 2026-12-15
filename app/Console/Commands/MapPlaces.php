<?php

namespace App\Console\Commands;

use App\Models\RgFiesta;
use App\Services\HubItems;
use App\Services\PlaceLocator;
use App\Services\TravelGeo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Look up the named sites of the Things to Do maps on OpenStreetMap (Nominatim) and keep the answers in
 * database/data/map_places.json, which App\Services\PlaceLocator reads before falling back to the town
 * or province centre. Only names whose first part is a site ("Tubbataha Reefs Natural Park, Palawan",
 * "Mount Pinatubo") are looked up; towns and provinces are placed from trip_geo.json without a request.
 * A result counts only when it lies in the province the name gives, and within 40 km of the town when
 * one is named; otherwise the name is stored as null and stays at its town or province centre.
 *
 * One request every 1.2 seconds, a generic user agent, answers cached (rerun only looks up new names).
 *
 *   php artisan rg:map-places --dry     list what would be looked up
 *   php artisan rg:map-places           look up and write the file
 *   php artisan rg:map-places --retry   also retry names stored as null
 */
class MapPlaces extends Command
{
    protected $signature = 'rg:map-places {--dry : Only list the lookups} {--retry : Retry names stored as null} {--limit=0 : At most this many lookups}';

    protected $description = 'Look up named sites of the Things to Do maps on OpenStreetMap';

    public function handle(PlaceLocator $loc, TravelGeo $geo): int
    {
        $file = database_path('data/map_places.json');
        $data = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $places = $data['places'] ?? [];
        $notes = $data['notes'] ?? [];

        $names = [];
        foreach (array_keys(HubItems::hubs()) as $hub) {
            foreach (HubItems::contentFile($hub) as $c) {
                foreach ((array) ($c['where'] ?? []) as $w) if (!empty($w['place'])) $names[] = (string) $w['place'];
            }
        }
        try {
            foreach (RgFiesta::where('is_published', 1)->get(['city_or_town', 'province']) as $f) {
                $names[] = trim($f->city_or_town . ', ' . $f->province, ', ');
            }
        } catch (\Throwable $e) {
            $this->warn('Fiestas skipped: ' . $e->getMessage());
        }

        $todo = [];
        foreach (array_unique($names) as $name) {
            $k = PlaceLocator::norm($name);
            if (array_key_exists($k, $places) && ($places[$k] !== null || !$this->option('retry'))) continue;
            $q = $loc->lookupFor($name);
            if ($q) $todo[$k] = $q + [3 => $name];
        }
        $this->info(count($todo) . ' names to look up');
        if ($this->option('dry')) {
            foreach ($todo as $q) $this->line('  ' . $q[3] . '  =>  ' . $q[0] . ($q[1] ? '  [' . $q[1] . ']' : ''));
            return self::SUCCESS;
        }

        $limit = (int) $this->option('limit');
        $n = 0;
        foreach ($todo as $k => [$query, $prov, $near, $name]) {
            if ($limit && $n >= $limit) break;
            $n++;
            usleep(1200000);
            try {
                $res = Http::withHeaders(['User-Agent' => 'route-preview/1.0 (generic client)', 'Accept-Language' => 'en'])
                    ->timeout(20)
                    ->get('https://nominatim.openstreetmap.org/search', ['format' => 'jsonv2', 'countrycodes' => 'ph', 'limit' => 3, 'addressdetails' => 1, 'q' => $query]);
            } catch (\Throwable $e) {
                $this->warn("  $name: " . $e->getMessage());
                continue;
            }
            if (!$res->ok()) { $this->warn("  $name: HTTP " . $res->status()); continue; }
            $pick = null;
            $why = 'no result';
            foreach ((array) $res->json() as $r) {
                $ll = [round((float) ($r['lat'] ?? 0), 5), round((float) ($r['lon'] ?? 0), 5)];
                $addr = mb_strtolower(implode(' | ', array_map('strval', (array) ($r['address'] ?? []))));
                if ($prov && !str_contains($addr, mb_strtolower($prov)) && !($prov === 'Metro Manila' && str_contains($addr, 'metro manila'))) { $why = 'outside ' . $prov; continue; }
                if ($near && TravelGeo::km($near, $ll) > 40) { $why = round(TravelGeo::km($near, $ll)) . ' km from the town'; continue; }
                $pick = $ll;
                $notes[$k] = mb_substr((string) ($r['display_name'] ?? ''), 0, 160);
                break;
            }
            $places[$k] = $pick;
            if (!$pick) $notes[$k] = $why;
            $this->line(sprintf('  %-60s %s', mb_substr($name, 0, 60), $pick ? implode(', ', $pick) . '  ' . mb_substr($notes[$k], 0, 70) : '-  ' . $why));
            if ($n % 20 === 0) $this->save($file, $places, $notes);
        }
        $this->save($file, $places, $notes);
        $this->info('Saved ' . count(array_filter($places)) . ' positions (' . count($places) . ' names) to database/data/map_places.json');
        return self::SUCCESS;
    }

    private function save(string $file, array $places, array $notes): void
    {
        ksort($places);
        ksort($notes);
        $out = ['v' => 1, 'source' => 'OpenStreetMap contributors, through Nominatim', 'built' => now()->toDateString(), 'places' => $places, 'notes' => $notes];
        file_put_contents($file, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    }
}
