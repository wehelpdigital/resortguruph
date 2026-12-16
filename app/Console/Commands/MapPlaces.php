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
 * The result must also be the place named: it shares a distinctive word with the site ("Umayam River"
 * is not "Kasapa River"), is not another kind of place that happens to carry the name (a school, a
 * chapel of another church), and a building, shop or street lies in the town given (the Jewelmer store
 * in Makati, not the one in Paranaque). If the full name finds nothing, the site with its province and
 * then the site alone are tried under the same checks.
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
            // The full "Site, Town, Province" first, then the site with its province, then the site alone;
            // the province and distance checks below keep namesakes elsewhere out.
            $parts = array_map('trim', explode(',', preg_replace('~,\s*Philippines$~', '', $query)));
            $town = count($parts) >= 3 ? $parts[count($parts) - 2] : (count($parts) === 2 && $parts[1] !== $prov ? $parts[1] : null);
            $queries = array_values(array_unique(array_filter([
                $query,
                count($parts) >= 3 ? $parts[0] . ', ' . end($parts) . ', Philippines' : null,
                count($parts) >= 2 ? $parts[0] . ', Philippines' : null,
            ])));
            $pick = null;
            $why = 'no result';
            foreach ($queries as $qi => $q) {
                usleep(1200000);
                try {
                    $res = Http::withHeaders(['User-Agent' => 'route-preview/1.0 (generic client)', 'Accept-Language' => 'en'])
                        ->timeout(20)
                        ->get('https://nominatim.openstreetmap.org/search', ['format' => 'jsonv2', 'countrycodes' => 'ph', 'limit' => 3, 'addressdetails' => 1, 'q' => $q]);
                } catch (\Throwable $e) {
                    $this->warn("  $name: " . $e->getMessage());
                    continue 2;
                }
                if (!$res->ok()) { $this->warn("  $name: HTTP " . $res->status()); continue 2; }
                foreach ((array) $res->json() as $r) {
                    $ll = [round((float) ($r['lat'] ?? 0), 5), round((float) ($r['lon'] ?? 0), 5)];
                    $addr = mb_strtolower(implode(' | ', array_map('strval', (array) ($r['address'] ?? []))));
                    $inProv = !$prov || str_contains($addr, mb_strtolower($prov)) || ($prov === 'Metro Manila' && str_contains($addr, 'metro manila'));
                    // independent cities (Davao City, Zamboanga City) are not filed under their province
                    if (!$inProv && !($near && TravelGeo::km($near, $ll) <= 15)) { $why = 'outside ' . $prov; continue; }
                    if ($near && TravelGeo::km($near, $ll) > 40) { $why = round(TravelGeo::km($near, $ll)) . ' km from the town'; continue; }
                    // the site alone, with no town to measure from, must still be in the province
                    if ($qi > 0 && !$near && !$prov) continue;
                    if ($bad = $this->otherPlace($parts[0], $town, $r)) { $why = $bad; continue; }
                    $pick = $ll;
                    $notes[$k] = mb_substr((string) ($r['display_name'] ?? ''), 0, 160);
                    break 2;
                }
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

    private const GENERIC = ['the', 'of', 'de', 'del', 'la', 'las', 'los', 'ng', 'sa', 'and', 'san', 'santa', 'santo', 'city', 'island', 'islands',
        'river', 'lake', 'mount', 'mt', 'falls', 'beach', 'bay', 'cave', 'church', 'park', 'road', 'street', 'avenue', 'market', 'public', 'national',
        'museum', 'cove', 'point', 'hill', 'hills', 'barangay', 'brgy', 'poblacion', 'resort', 'farm', 'center', 'centre', 'shrine', 'parish'];
    // a result of this kind is another place that shares a word with the name, unless the name says so too
    private const OTHER_KIND = '~\b(school|elementary|academy|college|university|health|station|baptist|pentecostal|pentacostal|iglesia|lokal|adventist|kingdom|chapel|condominium|subdivision|hotel|inn|lodge|tours?|adventours|travel|agency|terminal|bank|pharmacy|mart|store|warehouse)\b~';

    /** Why a Nominatim result is not the place the name means, or null when it is. */
    private function otherPlace(string $site, ?string $town, array $r): ?string
    {
        $fold = fn (string $t) => mb_strtolower(trim((string) preg_replace('~[^a-z0-9]+~i', ' ', \Illuminate\Support\Str::ascii($t))));
        $words = fn (string $t) => array_values(array_unique(array_filter(explode(' ', $fold($t)), fn ($w) => strlen($w) > 1)));
        $name = (string) ($r['name'] ?? '') ?: explode(',', (string) ($r['display_name'] ?? ''))[0];
        $siteW = $words($site);
        $nameW = $words($name);
        $key = array_diff($siteW, self::GENERIC);
        // "Miag-ao" is "Miagao": compare without the spaces too
        if ($key && !array_intersect($key, $nameW) && !str_contains(str_replace(' ', '', $fold($name)), str_replace(' ', '', implode('', $key)))) return 'other place: ' . $name;
        if (preg_match(self::OTHER_KIND, $fold($name), $m) && !in_array($m[1], $siteW, true)) return 'other kind: ' . $name;
        // buildings, shops and streets sit in the named town (natural features and villages may be filed under a neighbour)
        if ($town && !in_array((string) ($r['category'] ?? ''), ['natural', 'waterway', 'place', 'boundary', 'landuse', 'geological'], true)) {
            $t = trim((string) preg_replace('~\b(city of|city|municipality of|island garden)\b~', '', $fold($town)));
            if ($t !== '' && !str_contains(' ' . $fold((string) ($r['display_name'] ?? '')) . ' ', ' ' . $t . ' ')) return 'not in ' . $town;
        }
        return null;
    }

    private function save(string $file, array $places, array $notes): void
    {
        ksort($places);
        ksort($notes);
        $out = ['v' => 1, 'source' => 'OpenStreetMap contributors, through Nominatim', 'built' => now()->toDateString(), 'places' => $places, 'notes' => $notes];
        file_put_contents($file, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    }
}
