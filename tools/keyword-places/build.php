<?php
/**
 * Real places for the resort / hotel / restaurant keyword guides ("resort in el nido", "restaurant in megamall"):
 * named places to stay (tourism=resort|hotel|guest_house|motel|hostel|chalet|apartment) and to eat
 * (amenity=restaurant|cafe|fast_food|food_court) from OpenStreetMap, through the HOT "Points of Interest of
 * Philippines" export (ODbL). The guide shows them as "Resorts and places to stay in El Nido" with a map link
 * each (App\Support\KeywordPlaces, partials/keyword-places): the list the search is for, which the pages did not
 * have while listings are closed. No ratings, prices or rankings: OpenStreetMap has none.
 *
 *   php tools/keyword-places/build.php --poi=points_of_interest.geojson   read the export (once; kept compact in
 *                                                                          storage/app/keyword-places/poi.json)
 *   php tools/keyword-places/build.php [--report]                         dry run: where each page was placed
 *   php tools/keyword-places/build.php --apply                            write database/data/keyword_places/
 *
 * Download: https://production-raw-data-api.s3.amazonaws.com/ISO3/PHL/points_of_interest/hotosm_phl_points_of_interest_osm_geojson.zip
 *
 * A page's place: tools/keyword-places/places.php (hand-set), else App\Services\PlaceLocator (town or province),
 * else an OpenStreetMap mall / market of that name (radius 250 m), else nothing. Streets and districts are
 * looked up on Nominatim (cached in storage/app/keyword-places/geo.json, one request a second).
 * Each page also gets a class from its phrase (resort, beach, hotel, airbnb; all, japanese, chinese ...): the
 * list puts the matching places first (stays) or keeps only them (cuisines, when 4+ match).
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\PlaceLocator;
use App\Services\TravelGeo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

$opt = getopt('', ['poi:', 'apply', 'report', 'only:']);
$dir = storage_path('app/keyword-places');
@mkdir($dir, 0775, true);
$poiFile = $dir . '/poi.json';

// ---------------------------------------------------------------- 1. the export, compacted
if (!empty($opt['poi'])) {
    $fh = fopen($opt['poi'], 'r') ?: exit("cannot read {$opt['poi']}\n");
    $rows = [];
    $centre = function (array $g): ?array {
        if (($g['type'] ?? '') === 'Point') return [$g['coordinates'][1], $g['coordinates'][0]];
        $ring = $g['type'] === 'Polygon' ? ($g['coordinates'][0] ?? []) : ($g['type'] === 'MultiPolygon' ? ($g['coordinates'][0][0] ?? []) : []);
        if (!$ring) return null;
        return [array_sum(array_column($ring, 1)) / count($ring), array_sum(array_column($ring, 0)) / count($ring)];
    };
    while (($line = fgets($fh)) !== false) {
        if (!str_starts_with($line, '{ "type": "Feature"')) continue;
        if (!preg_match('~"(tourism": "(resort|hotel|guest_house|motel|hostel|chalet|apartment)|amenity": "(restaurant|cafe|fast_food|food_court|marketplace)|shop": "(mall|department_store))"~', $line)) continue;
        $f = json_decode(rtrim(trim($line), ','), true);
        $p = $f['properties'] ?? [];
        $name = trim((string) (($p['name_en'] ?? '') ?: ($p['name'] ?? '')));
        if ($name === '') continue;
        if (in_array($p['tourism'] ?? '', ['resort', 'hotel', 'guest_house', 'motel', 'hostel', 'chalet', 'apartment'], true)) { $g = 'stay'; $k = $p['tourism']; }
        elseif (in_array($p['amenity'] ?? '', ['restaurant', 'cafe', 'fast_food', 'food_court'], true)) { $g = 'eat'; $k = $p['amenity']; }
        else { $g = 'site'; $k = ($p['shop'] ?? '') ?: ($p['amenity'] ?? ''); }
        $ll = $centre($f['geometry'] ?? []);
        if (!$ll) continue;
        $rows[] = [$g, $k, $name, round($ll[0], 6), round($ll[1], 6), (string) ($p['adm2_name'] ?? ''), (string) ($p['adm3_name'] ?? ''),
            (string) ($p['adm4_name'] ?? ''), (int) ($p['rooms'] ?? 0) ?: (int) ($p['beds'] ?? 0), (string) ($p['id'] ?? '')];
    }
    file_put_contents($poiFile, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    echo count($rows) . " named places kept in $poiFile\n";
}
if (!is_file($poiFile)) exit("run with --poi=points_of_interest.geojson first\n");
$poi = json_decode(file_get_contents($poiFile), true);

// ---------------------------------------------------------------- 2. helpers
function provNorm(string $p): string
{
    if (preg_match('~^(Metropolitan Manila|NCR|National Capital)~i', $p)) return 'metro manila';
    $p = preg_replace('~\s*\(.*?\)~', '', $p);
    return mb_strtolower(trim(str_replace(['Cotabato', 'Samar (Western Samar)'], ['Cotabato', 'Samar'], $p)));
}
function townNorm(string $t): string
{
    $t = preg_replace('~^Island Garden City of ~i', 'island garden city of ', $t);
    return TravelGeo::townKey($t);
}
function km(float $a, float $b, float $c, float $d): float
{
    $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
    return 2 * 6371 * asin(min(1, sqrt($x)));
}
function nkey(string $s): string { return preg_replace('~[^a-z0-9]+~', '', mb_strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s)); }
/** "AMARAV PENSION" -> "Amarav Pension"; short capitals (SM, KFC) stay. */
function tidy(string $n): string
{
    $n = trim(preg_replace('~\s+~u', ' ', $n));
    // "TASHA'S HILLSIDE" -> "Tasha's Hillside" (the apostrophe part stays lower case)
    return preg_replace_callback('~\b(\p{Lu}{4,}(?:[\'’]\p{Lu}{1,2})?)\b~u', function ($m) {
        $w = mb_strtolower($m[1]);
        return mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1);
    }, $n);
}
/** "Corong-corong Pob. (Barangay 4)" -> "Corong-Corong"; numbered barangays -> "" (the town itself). */
function area(string $a): string
{
    $a = trim(preg_replace('~\(.*?\)~', '', $a));
    $a = trim(preg_replace(['~\s+Pob\.?$~i', '~\s+Poblacion$~i'], '', $a));
    if ($a === '' || preg_match('~^(Barangay|Zone|Brgy\.?)\s*[\w-]*$|^\d+[A-Z]?$|^Poblacion~i', $a)) return '';
    return preg_replace_callback('~(?<=-)\p{Ll}~u', fn ($m) => mb_strtoupper($m[0]), $a);
}

const STAY_NOT = '~school|elementary|academy|college|university|hospital|clinic|church|chapel|parish|office|municipal|barangay hall|police|store\b|\bmart\b|pharmacy|\bbank\b|restaurant|restobar|\bresto\b|\bgrill\b|\bbar\b|caf[eé]|kitchen|eatery|canteen|carinderia|bakery|dormitor|\bdorm\b|boarding|bed ?space|staff house|barracks|quarters|transient house|construction|warehouse|terminal|parking|for rent|for sale~i';
const EAT_NOT = '~school|elementary|academy|college|university|hospital|clinic|church|chapel|office|municipal|barangay|police|pharmacy|\bbank\b|\bmart\b|grocery|supermarket|sari-sari|store\b|gas station|water refilling~i';
const CUISINE = [
    'japanese' => '~japan|nihon|tokyo|osaka|kyoto|sapporo|sushi|ramen|izakaya|yakiniku|yakitori|katsu|tempura|teppan|udon|soba|donburi|bento|teriyaki|yoshinoya|ippudo|ramen nagi|ukkokei|mendokoro|kazunori|watami|tonkatsu|gyu-?kaku|sukiya|marugame|coco ?ichi|ichiban|ichiran|omakase|sakura|samurai|wasabi|maki|shabu|tamago|hokkaido|nanbantei|yabu|kenny\'?s? ?ramen|ramen~i',
    'chinese' => '~chinese|china|dim ?sum|siomai|siopao|lauriat|hap chan|mann hann|chowking|wai ying|kowloon|canton|hong ?kong|shanghai|peking|beijing|szechuan|sichuan|hunan|taipei|tea ?house|noodle|mami\b|lomi\b|dumpling|hot ?pot|mongolian|\bwok\b|dragon|jade|tim ho wan|din tai fung|lugang|north park|gloria maris|king chef|eng bee|wah sing|sincerely|xiao|panda~i',
    'korean' => '~korea|seoul|busan|samgyup|samgyeop|bulgogi|bibimbap|kimchi|gogi|jjig|soju|bonchon|kyochon|sariwon|nolboo|kimbap|kimbob|tteok|hanu|k-?bbq~i',
    'italian' => '~italia|pizz|pasta|trattoria|ristorante|osteria|\bcibo\b|sbarro|amici|toscan|napoli|nonna|mamma|paparazzi|risotto|lasagn|\bvino\b|gelat~i',
    'filipino' => '~filipino|pinoy|kusina|lutong|bahay|kainan|carinderia|turo-?turo|lechon|inasal|sisig|kamayan|cabalen|max\'?s|manam|aristocrat|barrio fiesta|gerry\'?s|kuya j|bigoy|goto|lugaw|bulalo|adobo|kare-?kare|tapa|silog|sinigang|ihaw|dampa|paluto|ulam|lola|lolo|nanay|tatay|kapampangan|ilocano|bicol|ilonggo|batangue|kakanin|bibingka|puto\b|halo-?halo|tita~i',
    'seafood' => '~seafood|sea food|\bfish|crab|shrimp|prawn|lobster|oyster|dampa|paluto|isdaan|talaba|bangus|tuna|seashell|wharf|pier\b|\bsugba~i',
    'steak' => '~steak|beef|wagyu|angus|chop ?house|carnivor|cabrera|outback|tender bob|mamou|sizzl|\bribs?\b|meat~i',
    'buffet' => '~buffet|vikings|yakimix|eat all you can|unlimited|spiral|feast|saisaki|sambo ?kojin|todo|cafe ilang|dad\'?s|four seasons|kamayan~i',
    'lechon' => '~lechon|litson|zubuchon|rico\'?s|cnt\b~i',
    'floating' => '~floating|river ?cruise|loboc~i',
    'breakfast' => '~breakfast|brunch|pancake|silog|coffee|caf[eé]|bakery|bake|kape|toast|waffle~i',
];
const STAY_FIRST = [
    'resort' => '~resort|beach|villa|lodge|spring~i',
    'beach' => '~beach|beachfront|seaside|sea view|\bbay\b|cove|shore|ocean|island|lagoon|surf|reef|coral|sand~i',
    'hotel' => '~hotel|inn\b|suites|pension|tourist inn|hostel~i',
    'airbnb' => '~apartment|condo|suites|residence|staycation|place|homes?\b|homestay|bnb|loft|villa~i',
];
const KIND_LABEL = ['resort' => 'Resort', 'hotel' => 'Hotel', 'guest_house' => 'Guesthouse', 'motel' => 'Inn', 'hostel' => 'Hostel', 'chalet' => 'Cottage', 'apartment' => 'Apartment',
    'restaurant' => 'Restaurant', 'cafe' => 'Café', 'fast_food' => 'Fast food', 'food_court' => 'Food court'];

function classOf(string $cat, string $phrase): string
{
    $p = mb_strtolower($phrase);
    // not a stay or eat search: no list
    if (preg_match('~where to go|things to do|tourist spots?|what to do~', $p)) return '';
    // one restaurant by name ("antonio's restaurant in tagaytay"): a list of others is not what the search is for
    if (preg_match('~\b(antonio\'?s|good taste)\b~', $p)) return '';
    if ($cat === 'resort') {
        if (preg_match('~airbnb|condo|apartment~', $p)) return 'airbnb';
        if (preg_match('~\bhotels?\b~', $p)) return 'hotel';
        if (preg_match('~beach|beachfront|white sand~', $p)) return 'beach';
        return 'resort';
    }
    foreach (['japanese' => 'japanese|sushi|ramen', 'chinese' => 'chinese', 'korean' => 'korean|samgyup', 'italian' => 'italian', 'filipino' => 'filipino',
        'seafood' => 'seafood', 'steak' => 'steak', 'buffet' => 'buffet', 'lechon' => 'lechon', 'floating' => 'floating', 'breakfast' => 'breakfast',
        'fastfood' => 'fast food', 'fine' => 'fine dining|fine restaurant|michelin'] as $c => $re) {
        if (preg_match('~\b(' . $re . ')\b~', $p)) return $c;
    }
    return 'all';
}
/** [head, place text] of a phrase: "beach resort in la union with pool" -> ["beach resort", "la union"]. */
function split(string $phrase): array
{
    $p = mb_strtolower(trim($phrase));
    if (!preg_match('/\s(in|at)\s/', $p) && preg_match('/^(where to eat|what to eat)\s+(?:near )?(.+)$/', $p, $m)) [$head, $place] = [$m[1], $m[2]];
    elseif (preg_match('/^(.*?)\s+(?:in|at|near|around)\s+(.+)$/', $p, $m)) [$head, $place] = [$m[1], $m[2]];
    elseif (preg_match('/^(beach resorts?|resorts?|hotels?)\s+(.+)$/', $p, $m)) [$head, $place] = [$m[1], $m[2]];
    elseif (preg_match('/^(.+?)\s+(where to eat|what to eat|restaurants?|hotels?|resorts?|beachfront resort|beach resort)$/', $p, $m)) [$head, $place] = [$m[2], $m[1]];
    else [$head, $place] = [$p, ''];
    $place = preg_replace('~\b(philippines|private|with (swimming )?pool( and beach)?|with view|with (function )?room|white sand|for (family|couples|barkada))\b~', ' ', $place);
    return [$head, trim(preg_replace('~\s+~', ' ', $place))];
}

// ---------------------------------------------------------------- 3. the pages and their places
$overrides = require __DIR__ . '/places.php';
$loc = app(PlaceLocator::class);
$geo = app(TravelGeo::class);
$geoCacheFile = $dir . '/geo.json';
$geoCache = is_file($geoCacheFile) ? (json_decode(file_get_contents($geoCacheFile), true) ?: []) : [];
$lastCall = 0.0;
$nominatim = function (string $q) use (&$geoCache, $geoCacheFile, &$lastCall): ?array {
    if (array_key_exists($q, $geoCache)) return $geoCache[$q];
    $wait = 1.1 - (microtime(true) - $lastCall);
    if ($wait > 0) usleep((int) ($wait * 1e6));
    $lastCall = microtime(true);
    $res = Http::withHeaders(['User-Agent' => 'route-preview/1.0 (generic client)', 'Accept-Language' => 'en'])->timeout(30)
        ->get('https://nominatim.openstreetmap.org/search', ['format' => 'jsonv2', 'countrycodes' => 'ph', 'limit' => 1, 'q' => $q]);
    $r = $res->ok() ? ($res->json()[0] ?? null) : null;
    $geoCache[$q] = $r ? ['ll' => [round((float) $r['lat'], 6), round((float) $r['lon'], 6)], 'name' => $r['display_name']] : null;
    file_put_contents($geoCacheFile, json_encode($geoCache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $geoCache[$q];
};
// malls, markets and department stores by name
$sites = array_values(array_filter($poi, fn ($r) => $r[0] === 'site'));
$findSite = function (string $text, ?string $near = null) use ($sites): ?array {
    $want = nkey($text);
    if ($want === '') return null;
    $best = null;
    foreach ($sites as $s) {
        $k = nkey($s[2]);
        if ($k !== $want && !str_contains($k, $want)) continue;
        if ($near && stripos($s[5] . ' ' . $s[6], $near) === false) continue;
        $score = ($k === $want ? 0 : 1) * 1000 + strlen($k) + ($s[1] === 'mall' ? 0 : 50);
        if (!$best || $score < $best[0]) $best = [$score, $s];
    }
    return $best ? $best[1] : null;
};

$pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)->whereIn('k.category', ['food', 'resort'])
    ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', 'not like', '%research%'))
    ->when(!empty($opt['only']), fn ($q) => $q->whereIn('p.slug', explode(',', $opt['only'])))
    ->orderByDesc('k.search_volume_monthly')
    ->get(['p.slug', 'p.canonical_url', 'k.phrase', 'k.category', 'k.cluster_tag', 'k.search_volume_monthly as vol']);

$specOf = function (string $place, $page) use ($overrides, $loc, $findSite, $nominatim): ?array {
    if (array_key_exists($place, $overrides)) {
        $o = $overrides[$place];
        if ($o === null) return null;
        if ($o[0] === 'site') {
            $s = $findSite($o[1], $o['near'] ?? null);
            if ($s) return ['site', 'll' => [$s[3], $s[4]], 'r' => $o[2] ?? 0.25, 'label' => $o['label'] ?? tidy($s[2]), 'prov' => provNorm($s[5]), 'town' => $s[6]];
            // not mapped as a mall in the export: its position from Nominatim
            $g = $nominatim($o[1]);
            return $g ? ['site', 'll' => $g['ll'], 'r' => $o[2] ?? 0.25, 'label' => $o['label'] ?? $o[1], 'prov' => '', 'town' => ''] : null;
        }
        if ($o[0] === 'geo') {
            $g = $nominatim($o[1]);
            return $g ? ['site', 'll' => $g['ll'], 'r' => $o[2] ?? 0.6, 'label' => $o['label'] ?? $o[1], 'prov' => '', 'town' => ''] : null;
        }
        if ($o[0] === 'town') return ['town', 'prov' => $o[1], 'town' => $o[2], 'area' => $o['area'] ?? null, 'label' => $o['label'] ?? null];
        if ($o[0] === 'prov') return ['prov', 'prov' => $o[1], 'label' => $o['label'] ?? null];
    }
    if ($place === '') return null;
    $l = $loc->locate($place);
    if ($l && in_array($l['level'], ['town', 'near'], true) && str_starts_with((string) ($l['key'] ?? ''), 'town:')) {
        [$p, $t] = explode('|', substr($l['key'], 5), 2);
        return ['town', 'prov' => $p, 'town' => $t, 'area' => null, 'label' => null];
    }
    if ($l && $l['level'] === 'province') return ['prov', 'prov' => $l['prov'], 'label' => null];
    // a mall, market or department store of that name (Metro Manila pages look there first)
    $near = $page->cluster_tag === 'metro-manila' ? 'Metropolitan Manila' : null;
    foreach (array_unique([$place, preg_replace('~^sm ~', 'sm city ', $place), preg_replace('~ mall$~', '', $place)]) as $try) {
        $s = $findSite($try, $near) ?: $findSite($try);
        if ($s) return ['site', 'll' => [$s[3], $s[4]], 'r' => 0.25, 'label' => tidy($s[2]), 'prov' => provNorm($s[5]), 'town' => $s[6], 'auto' => true];
    }
    return null;
};

// the places, by key
$select = function (array $spec, string $kind, string $class) use ($poi, $geo): array {
    $items = [];
    $provWant = isset($spec['prov']) ? mb_strtolower($spec['prov']) : null;
    $townWant = isset($spec['town']) && $spec[0] === 'town' ? TravelGeo::townKey($spec['town']) : null;
    foreach ($poi as $r) {
        if ($r[0] !== $kind) continue;
        if ($spec[0] === 'site') {
            if (km($spec['ll'][0], $spec['ll'][1], $r[3], $r[4]) > $spec['r']) continue;
        } else {
            if (provNorm($r[5]) !== $provWant) continue;
            if ($townWant !== null) {
                $t = townNorm($r[6]);
                if ($t !== $townWant && str_replace(' ', '', $t) !== str_replace(' ', '', $townWant)) continue;
                if (!empty($spec['area']) && !preg_match($spec['area'], $r[7])) continue;
            }
        }
        $name = tidy($r[2]);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 70) continue;
        if ($kind === 'stay' && $class !== 'airbnb' && $r[1] === 'apartment') continue;
        if ($kind === 'stay' && preg_match(STAY_NOT, $name)) continue;
        if ($kind === 'eat' && preg_match(EAT_NOT, $name)) continue;
        if (preg_match('~^(hotel|resort|inn|lodge|lodging|guest ?house|pension|pension house|transient|apartelle|hostel|motel|cottages?|rooms?|beach resort|homestay|restaurant|cafe|carinderia|eatery|canteen|food ?court|kainan|fast ?food)$~i', $name)) continue;
        $items[] = ['n' => $name, 'k' => $r[1], 'll' => [$r[3], $r[4]], 'a' => area($r[7]), 't' => $r[6], 'p' => $r[5], 'rooms' => $r[8], 'id' => $r[9]];
    }
    // one entry per name (chains with several branches in a mall, a resort mapped as a point and an outline)
    $seen = [];
    $items = array_values(array_filter($items, function ($i) use (&$seen) { $k = nkey($i['n']); if (isset($seen[$k])) return false; return $seen[$k] = true; }));
    // the class: cuisines keep only their places when there are enough, stays put theirs first
    $filtered = false;
    if ($kind === 'eat' && isset(CUISINE[$class])) {
        $m = array_values(array_filter($items, fn ($i) => preg_match(CUISINE[$class], $i['n']) || ($class === 'breakfast' && $i['k'] === 'cafe')));
        if (count($m) >= 4) { $items = $m; $filtered = true; }
    }
    if ($kind === 'eat' && $class === 'fastfood') {
        $m = array_values(array_filter($items, fn ($i) => $i['k'] === 'fast_food'));
        if (count($m) >= 4) { $items = $m; $filtered = true; }
    }
    $rank = function ($i) use ($kind, $class) {
        if ($kind === 'stay') {
            $first = preg_match(STAY_FIRST[$class] ?? STAY_FIRST['resort'], $i['n']) || ($class === 'resort' && $i['k'] === 'resort') || ($class === 'hotel' && $i['k'] === 'hotel');
            $kindOrder = ['resort' => 0, 'hotel' => 1, 'guest_house' => 2, 'chalet' => 2, 'motel' => 3, 'hostel' => 4, 'apartment' => 5][$i['k']] ?? 6;
            if ($class === 'hotel') $kindOrder = ['hotel' => 0, 'motel' => 1, 'guest_house' => 2, 'resort' => 3, 'hostel' => 4, 'chalet' => 4, 'apartment' => 5][$i['k']] ?? 6;
            if ($class === 'airbnb') $kindOrder = ['apartment' => 0, 'guest_house' => 1, 'chalet' => 1, 'hostel' => 2, 'hotel' => 3, 'motel' => 4, 'resort' => 4][$i['k']] ?? 6;
        } else {
            $first = $class === 'all' || $class === 'fine' ? true : (isset(CUISINE[$class]) && preg_match(CUISINE[$class], $i['n']));
            $kindOrder = ['restaurant' => 0, 'cafe' => 1, 'food_court' => 2, 'fast_food' => 3][$i['k']] ?? 4;
            if ($class === 'breakfast') $kindOrder = ['cafe' => 0, 'restaurant' => 1, 'fast_food' => 2, 'food_court' => 3][$i['k']] ?? 4;
            if ($class === 'fine' && $i['k'] !== 'restaurant') $kindOrder += 5;
        }
        // mapped in more detail (rooms, a building outline) and mapped earlier: the better known places
        $detail = ($i['rooms'] > 0 ? 0 : 1) + (str_starts_with($i['id'], 'way/') ? 0 : 1);
        return [$first ? 0 : 1, $kindOrder, $detail, (int) preg_replace('~\D~', '', $i['id'])];
    };
    usort($items, fn ($a, $b) => $rank($a) <=> $rank($b));
    // fast food fills a restaurant list only when there is little else
    if ($kind === 'eat' && $class !== 'fastfood') {
        $other = array_values(array_filter($items, fn ($i) => $i['k'] !== 'fast_food'));
        if (count($other) >= 12) $items = $other;
    }
    $total = count($items);
    if ($spec[0] === 'prov') {
        // by town: the towns with the most places of the class, up to 6 each
        $byTown = [];
        $firstN = [];
        foreach ($items as $i) {
            $byTown[$i['t']][] = $i;
            $firstN[$i['t']] = ($firstN[$i['t']] ?? 0) + ($rank($i)[0] === 0 ? 1 : 0);
        }
        uksort($byTown, fn ($a, $b) => [$firstN[$b], count($byTown[$b])] <=> [$firstN[$a], count($byTown[$a])]);
        $groups = [];
        foreach (array_slice($byTown, 0, 7, true) as $t => $list) $groups[] = ['label' => trim(preg_replace(['~\s*\(.*?\)~', '~^City of (.+)$~'], ['', '$1 City'], $t)), 'town' => townNorm($t), 'items' => array_slice($list, 0, 6)];
    } else {
        $groups = [['label' => '', 'town' => null, 'items' => array_slice($items, 0, 36)]];
    }
    return ['total' => $total, 'filtered' => $filtered, 'groups' => $groups];
};

$out = ['pages' => [], 'places' => []];
$report = [];
foreach ($pages as $p) {
    [$head, $place] = split($p->phrase);
    $kind = $p->category === 'resort' ? 'stay' : 'eat';
    $class = classOf($p->category, $p->phrase);
    if ($class === '') { $report[] = sprintf("%-6d %-50s SKIP (not a stay or eat search)", $p->vol, $p->phrase); continue; }
    $spec = $specOf($place, $p);
    if (!$spec) { $report[] = sprintf("%-6d %-50s NONE (%s)", $p->vol, $p->phrase, $place); continue; }
    $where = $spec[0] === 'site' ? 'site:' . nkey($spec['label']) . ':' . $spec['r'] : ($spec[0] === 'town' ? 'town:' . $spec['prov'] . '|' . TravelGeo::townKey($spec['town']) . (!empty($spec['area']) ? '|' . nkey($spec['area']) : '') : 'prov:' . $spec['prov']);
    $key = $kind . '|' . $class . '|' . $where;
    if (!isset($out['places'][$key])) {
        $sel = $select($spec, $kind, $class);
        if ($spec[0] === 'town' && !empty($spec['area']) && $sel['total'] < 4) {
            $spec['area'] = null;
            $sel = $select($spec, $kind, $class);
        }
        if ($spec[0] === 'town' && $sel['total'] < 4 && ($t = $geo->town($spec['prov'], $spec['town'])) && !empty($t['ll'])) {
            $near = ['site', 'll' => $t['ll'], 'r' => 10.0, 'label' => 'near ' . ($spec['label'] ?? $t['n'])];
            $wide = $select($near, $kind, $class);
            if ($wide['total'] > $sel['total']) { $sel = $wide; $sel['near'] = true; }
        }
        // the place's name as the guide says it
        if ($spec[0] === 'town') {
            $t = $geo->town($spec['prov'], $spec['town']);
            $label = $spec['label'] ?? ($t['n'] ?? ucwords($spec['town']));
            $full = $label . ', ' . ($spec['prov'] === 'Metro Manila' ? 'Metro Manila' : $spec['prov']);
        } elseif ($spec[0] === 'prov') {
            $label = $spec['label'] ?? $spec['prov'];
            $full = $label;
        } else {
            $label = $spec['label'];
            $full = $label;
        }
        $out['places'][$key] = ['kind' => $kind, 'class' => $class, 'scope' => empty($sel['near']) ? $spec[0] : 'near', 'label' => $label, 'full' => $full] + $sel;
        unset($out['places'][$key]['near']);
    }
    $pl = $out['places'][$key];
    $shown = array_sum(array_map(fn ($g) => count($g['items']), $pl['groups']));
    if ($shown < 3) { $report[] = sprintf("%-6d %-50s %-40s only %d", $p->vol, $p->phrase, $key, $shown); continue; }
    $out['pages'][$p->slug] = $key;
    $report[] = sprintf("%-6d %-50s %-46s %3d of %4d%s%s", $p->vol, $p->phrase, mb_substr($key, 0, 46), $shown, $pl['total'], $pl['filtered'] ? ' (' . $class . ')' : '', isset($spec['auto']) ? '  AUTO ' . $spec['label'] : '');
}
// keep only the places a page uses
$used = array_flip(array_values($out['pages']));
$out['places'] = array_intersect_key($out['places'], $used);

if (isset($opt['report']) || !isset($opt['apply'])) echo implode("\n", $report), "\n";
echo "\n" . count($out['pages']) . ' of ' . count($pages) . ' pages have a list; ' . count($out['places']) . " places\n";
if (!isset($opt['apply'])) { echo "dry run (add --apply to write database/data/keyword_places/)\n"; exit; }

// ---------------------------------------------------------------- 4. write: an index and one small file per place
$base = base_path('database/data/keyword_places');
@mkdir($base, 0775, true);
foreach (glob($base . '/*.json') as $f) unlink($f);
$index = ['_source' => 'Places from OpenStreetMap (c) OpenStreetMap contributors, ODbL; HOT Philippines points of interest export. Built by tools/keyword-places/build.php.',
    'built' => date('Y-m-d'), 'pages' => [], 'files' => []];
foreach ($out['places'] as $key => $pl) {
    $file = substr(md5($key), 0, 12);
    $pl['groups'] = array_map(fn ($g) => ['label' => $g['label'], 'town' => $g['town'],
        'items' => array_map(fn ($i) => [$i['n'], $i['k'], $i['ll'][0], $i['ll'][1], $i['a'], $i['t']], $g['items'])], $pl['groups']);
    file_put_contents("$base/$file.json", json_encode(['key' => $key] + $pl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $index['files'][$key] = $file;
}
$index['pages'] = $out['pages'];
ksort($index['pages']);
file_put_contents("$base/_index.json", json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'written: ' . count($out['places']) . " place files + _index.json in database/data/keyword_places/\n";
