<?php
/**
 * The seeded keyword pages (restaurants, resorts, hotels: every published page not made by the
 * town / province research tools) carry template text that reads badly: "Where to find a good where
 * to eat alabang in Alabang" as the H1, "Restaurant In Imus, Tourist Guide Ph" as the title, "Find
 * resort in sorsogon the way locals do" or descriptions cut off with "..." as the meta description.
 * Rebuilds the H1 (food pages), the page title casing, the meta title and the meta description
 * from the keyword phrase and the place named in the old description. Only text that matches the
 * old templates is replaced.
 *
 *   php tools/content-audit/old_page_meta.php            dry run (prints a sample)
 *   php tools/content-audit/old_page_meta.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\RgSetting;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$brand = trim((string) RgSetting::get('site_name', 'Tourist Guide Ph'));

const SMALL = ['of', 'the', 'in', 'at', 'on', 'and', 'a', 'an', 'to', 'for', 'by', 'from', 'with', 'near'];
const ACR = ['bgc' => 'BGC', 'moa' => 'MOA', 'qc' => 'QC', 'cdo' => 'CDO', 'sm' => 'SM', 'atc' => 'ATC', 'ust' => 'UST', 'edsa' => 'EDSA',
    'naia' => 'NAIA', 'ncr' => 'NCR', 'pitx' => 'PITX', 'nlex' => 'NLEX', 'slex' => 'SLEX', 'airbnb' => 'Airbnb', 'airbnbs' => 'Airbnbs'];
// words of the "what" part that stay lower case in a sentence ("Looking for a beach resort in ...")
const GENERIC = ['restaurant', 'restaurants', 'resort', 'resorts', 'hotel', 'hotels', 'beach', 'beachfront', 'best', 'affordable', 'cheap',
    'cheapest', 'cozy', 'top', 'fine', 'dining', 'buffet', 'seafood', 'steak', 'fast', 'food', 'famous', 'new', 'floating', 'overlooking',
    'good', 'taste', 'tourist', 'spot', 'spots', 'white', 'sand', 'and', 'star', 'hours', 'hour', 'breakfast', 'place', 'places', 'stay'];

// landmarks from the old descriptions that read badly after "near" ("near Donsol whale shark interaction")
const NEAR_FIX = ['Pansol private hot-spring pool rentals' => 'the Pansol hot springs', 'Donsol whale shark interaction' => 'Donsol',
    'Mt. Pinatubo 4x4 trek (Capas side)' => 'Mt. Pinatubo', 'Mt. Apo trail (Magpet entry)' => 'the Mt. Apo trail',
    'White Beach Stations 1, 2, 3' => 'White Beach', 'local town plaza' => '', 'Pandi Town Plaza and old church' => 'Pandi Town Plaza',
    'Laguna de Bay shoreline' => 'Laguna de Bay', 'Sarangani Bay coastline' => 'Sarangani Bay', 'Amadeo coffee farms' => 'the Amadeo coffee farms',
    'Anilao dive sites' => 'the Anilao dive sites', 'Apo Island marine sanctuary' => 'Apo Island', 'Marikina Riverbanks' => 'the Marikina Riverbanks',
    'Bauang public beach' => 'Bauang beach'];

/** Title case with small words lower case and known acronyms: "where to eat qc" -> "Where to Eat QC". */
function smart(string $s): string
{
    $s = trim(preg_replace('~\s+~', ' ', $s));
    $out = [];
    foreach (explode(' ', $s) as $i => $w) {
        $lw = mb_strtolower($w);
        if (isset(ACR[$lw])) { $out[] = ACR[$lw]; continue; }
        $out[] = ($i > 0 && in_array($lw, SMALL, true)) ? $lw : mb_convert_case($lw, MB_CASE_TITLE, 'UTF-8');
    }
    $t = implode(' ', $out);
    $t = preg_replace(['~\bIt Park\b~', '~\bUp (Town Center|Diliman)\b~', "~'S\b~"], ['IT Park', 'UP $1', "'s"], $t);
    return $t;
}

/** Fix the casing of words a template title-cased in the middle of a text ("Restaurant In Imus"), acronyms too. */
function recase(string $s): string
{
    $s = preg_replace_callback('~(?<=[\p{L}\p{N}\')]) (In|Of|At|On|And|The|To|For|By|From|With|Near) (?=\S)~u', fn ($m) => ' ' . strtolower($m[1]) . ' ', $s);
    $s = preg_replace_callback('~\b(Bgc|Moa|Qc|Cdo|Sm|Atc|Ust|Edsa|Naia|Ncr|Pitx|Nlex|Slex)\b~', fn ($m) => strtoupper($m[1]), $s);
    return preg_replace(['~\bIt Park\b~', '~\bUp (Town Center|Diliman)\b~'], ['IT Park', 'UP $1'], $s);
}

/** The phrase as it reads inside a sentence, with its article: "a restaurant in Imus", "an Airbnb in Manila", "the best restaurant in Alabang". */
function inSentence(string $phrase): string
{
    $t = smart($phrase);
    [$what, $rest] = preg_match('~^(.+?)( (?:in|at|near|of) .+)$~', $t, $m) ? [$m[1], $m[2]] : [$t, ''];
    $words = explode(' ', $what);
    foreach ($words as $i => $w) if (in_array(mb_strtolower($w), GENERIC, true)) $words[$i] = mb_strtolower($w);
    $what = implode(' ', $words);
    $first = mb_strtolower($words[0]);
    $plural = (bool) array_intersect(array_map('mb_strtolower', $words), ['restaurants', 'resorts', 'hotels', 'spots', 'places', 'airbnbs']);
    $art = in_array($first, ['best', 'top', 'cheapest'], true) ? 'the ' : ($plural ? '' : (preg_match('~^[aeiouAEIOU]~', $what) ? 'an ' : 'a '));
    return $art . $what . $rest;
}

/** The first candidate that fits the length, else the shortest. */
function fit(array $cands, int $max): string
{
    $cands = array_values(array_filter(array_map('trim', $cands)));
    foreach ($cands as $c) if (mb_strlen($c) <= $max) return $c;
    usort($cands, fn ($a, $b) => mb_strlen($a) <=> mb_strlen($b));
    return $cands[0] ?? '';
}

/** Pick from a list by variant number, staying on the last entry once the list runs out. */
function pick(array $list, int $v)
{
    return $list[min($v, count($list) - 1)];
}

/**
 * The new texts for one page. $v > 0 asks for another wording, used when a near-identical keyword
 * ("where to eat alabang" and "where to eat in alabang") would get the same title or description.
 */
function plan(object $r, int $v, string $brand): array
{
    $phrase = trim(preg_replace('~\s+~', ' ', (string) $r->phrase));
    $lp = mb_strtolower($phrase);
    $base = smart($phrase);
    $desc = (string) $r->meta_description;
    $new = [];

    // the place, as the old description names it ("Honest picks for SM Megamall"), else from the phrase
    $loc = ''; $near = '';
    if (preg_match('~Honest picks for (.+?) covering~', $desc, $m)) $loc = $m[1];
    elseif (preg_match('~Local picks across (.+?), near (.+?), with ~', $desc, $m)) { $loc = $m[1]; $near = $m[2]; }
    elseif (preg_match('~Local picks across (.+?), with ~', $desc, $m)) $loc = $m[1];
    elseif (preg_match('~Curated .+? near (.+?) in (.+?), and the food~', $desc, $m)) { $near = $m[1]; $loc = $m[2]; }
    elseif (preg_match('~Honest picks for .+?, near (.+?), plus ~', $desc, $m)) $near = $m[1];
    // this script's own wording, so a second run keeps the fuller name it found the first time
    elseif (preg_match('~^(?:Wondering (?:where|what) to eat|Hungry|Planning a meal|Eating out|Looking for a good meal) (?:in|at|near) (.+?)\? Honest picks ~', $desc, $m)) $loc = $m[1];
    $phrasePlace = preg_match('~ (?:in|at|near) (.+)$~i', $phrase, $m) ? smart($m[1]) : '';
    $loc = $loc !== '' ? recase(preg_replace('~^(near|in|at) ~i', '', trim($loc))) : $phrasePlace;
    // an old description can name the wrong place ("Festival Mall Alabang" for "festive mall iloilo"): keep it only when
    // it shares a distinctive word with the phrase, or the phrase names the place by an acronym (QC, ATC, MOA)
    if ($loc !== $phrasePlace && $phrasePlace !== '' && !preg_match('~^[A-Z]{2,5}$~', $phrasePlace)) {
        $dw = fn (string $x) => array_diff(preg_split('~[^a-z0-9]+~', mb_strtolower($x), -1, PREG_SPLIT_NO_EMPTY), ['mall', 'city', 'center', 'centre', 'the', 'of', 'and', 'town', 'sm', 'ayala', 'philippines']);
        if (!array_intersect($dw($loc), $dw($phrasePlace))) $loc = $phrasePlace;
    }
    if (mb_strtolower($loc) === mb_strtolower($phrasePlace)) $loc = $phrasePlace;

    $templDesc = (bool) preg_match('~^(Looking for |Searching for |Hunting for |Need |Planning a trip and need |Craving |In the mood for |Find .+ the way locals do\.|.+\'s best .+, curated by people who actually go\.)~', $desc) || str_ends_with($desc, '...');
    $templTitle = str_starts_with(mb_strtolower((string) $r->meta_title), $lp) || str_contains((string) $r->meta_title, 'Local Picks')
        || str_ends_with((string) $r->meta_title, $brand) || preg_match('~^Best (Hotels|Stays) in ~', (string) $r->meta_title);

    if ($r->category === 'food') {
        if (preg_match('~^(where|what) to eat (?:(in|at|near) )?(.+)$~i', $phrase, $m)) {
            $verb = strtolower($m[1]); $prep = strtolower($m[2] ?: 'in');
            $place = smart($m[3]);
            // the old description often has the fuller name ("SM Megamall" for "megamall")
            if ($loc !== '' && mb_stripos($loc, $place) !== false) $place = $loc;
            $head = pick($verb === 'where'
                ? ["Where to Eat $prep $place", "Best Places to Eat $prep $place", "Where Locals Eat $prep $place", "Good Places to Eat $prep $place", "Restaurants Worth a Visit $prep $place"]
                : ["What to Eat $prep $place", "Food to Try $prep $place", "What Locals Eat $prep $place", "Dishes to Try $prep $place"], $v);
            $h1 = $head;
            $suffix = pick([': Local Food Picks', ': Honest Picks', ': Local Favorites', ': Our Picks', ': A Local Guide'], $v);
            $mt = fit(["$head$suffix | $brand", "$head: Local Picks | $brand", "$head | $brand", "$head$suffix", $head], 60);
            $tail = $verb === 'where' ? 'covering the cuisine, the best times to go and what to order' : 'covering the dishes worth ordering, the best times to go and where locals line up';
            $lead = pick(["Wondering $verb to eat $prep $place?", "Hungry $prep $place?", "Planning a meal $prep $place?", "Eating out $prep $place?", "Looking for a good meal $prep $place?"], $v);
            $md = fit(["$lead Honest picks $tail, from people who eat there.", "$lead Honest picks $tail."], 156);
            $title = $head;
        } else {
            $title = $base;
            $h1 = preg_match('~^(best|top) ~i', $phrase) ? "$base: Where Locals Eat" : 'Where to Find a Good ' . preg_replace('~^(Good) ~', '', $base);
            if (str_contains($base, "'s ")) $h1 = $base; // a restaurant's own name ("Antonio's Restaurant in Tagaytay")
            if (preg_match('~ (Restaurants|Places) ~', $base)) $h1 = 'Where to Find Good ' . $base;
            if ($v > 0) $h1 = pick([$h1, "$base: Where Locals Eat", "$base: Honest Picks", "$base: Our Picks", "$base: A Local Guide"], $v);
            $suffix = pick([': Where Locals Eat', ': Local Picks', ': Honest Picks', ': Our Picks', ': A Local Guide'], $v);
            $mt = fit(["$base$suffix | $brand", "$base: Local Picks | $brand", "$base | $brand", "$base$suffix", $base], 60);
            $lead = pick(['Looking for ', 'Searching for ', 'Hunting for ', 'Craving ', 'In the mood for '], $v) . inSentence($phrase) . '?';
            $where = $loc !== '' ? "Honest picks for $loc" : 'Honest picks';
            $md = fit(["$lead $where covering the cuisine, the best times to go and what to order. Updated for 2026.",
                "$lead $where covering the cuisine, the best times to go and what to order.",
                "$lead Honest picks covering the cuisine, the best times to go and what to order."], 156);
        }
        if (str_starts_with((string) $r->h1, 'Where to find a good ') && $h1 !== $r->h1) $new['h1'] = $h1;
        if (mb_strtolower(trim((string) $r->title)) === $lp && $title !== $r->title) $new['title'] = $title;
    } else {
        $spots = (bool) preg_match('~^(tourist spots?|where to go)\b~i', $phrase);
        $suffix = pick($spots ? [': Where to Go', ': What to See', ': Local Picks', ': Honest Picks', ': A Local Guide']
            : [': Local Picks', ': Honest Picks', ': Where to Stay', ': Our Picks', ': A Local Guide'], $v);
        $mt = fit(["$base$suffix | $brand", "$base | $brand", "$base$suffix", $base], 60);
        $lead = pick(['Looking for ', 'Searching for ', 'Planning a trip and need ', 'Hunting for ', 'Need '], $v) . inSentence($phrase) . '?';
        $who = $spots ? 'with honest notes from people who have been.' : 'with honest takes from people who have stayed.';
        $near = NEAR_FIX[$near] ?? $near;
        $nearShort = trim(preg_replace('~\s*\(.*?\)~', '', $near));
        $mdFor = fn (string $who) => fit([
            $near !== '' && $loc !== '' ? "$lead Local picks across $loc, near $near, $who" : '',
            $nearShort !== '' && $loc !== '' ? "$lead Local picks across $loc, near $nearShort, $who" : '',
            $loc !== '' ? "$lead Local picks across $loc, $who" : "$lead Local picks $who",
        ], 156);
        $md = $mdFor($who);
        // a short place name ("resort in Siquijor") leaves the description under 120 characters
        if (mb_strlen($md) < 120) {
            $longer = $mdFor(substr($who, 0, -1) . ($spots ? ' and tips before you go.' : ' and tips before you book.'));
            if (mb_strlen($longer) <= 156) $md = $longer;
        }
        $t = recase(str_replace(': Disambiguating From Naga Cebu', ': Stays in the Heart of Bicol', (string) $r->title));
        if ($t !== $r->title) $new['title'] = $t;
        $h = recase((string) $r->h1);
        if ($r->h1 && $h !== $r->h1) $new['h1'] = $h;
    }
    if ($templTitle && $mt !== '' && $mt !== $r->meta_title) $new['meta_title'] = $mt;
    if ($templDesc && $md !== '' && $md !== $desc) $new['meta_description'] = $md;
    return $new;
}

$rows = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)->whereIn('k.category', ['food', 'resort'])
    ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', 'not like', '%research%'))
    ->get(['p.id', 'k.phrase', 'k.category', 'p.title', 'p.h1', 'p.meta_title', 'p.meta_description']);

// Grammatical phrases ("where to eat in alabang") keep the first wording; their near twins ("where to eat alabang") vary.
$rows = $rows->sortBy(fn ($r) => [preg_match('~ (in|at|near) ~i', $r->phrase) ? 0 : 1, $r->id])->values();

// Texts already taken: every other published page, and the texts of these pages that stay as they are.
$fields = ['title', 'h1', 'meta_title', 'meta_description'];
$used = array_fill_keys($fields, []);
$norm = fn ($s) => mb_strtolower(trim(preg_replace('~\s+~', ' ', (string) $s)));
$ids = $rows->pluck('id')->all();
foreach (DB::table('rg_seo_pages')->where('is_published', 1)->whereNotIn('id', $ids)->get(array_merge(['id'], $fields)) as $o) {
    foreach ($fields as $f) if (trim((string) $o->$f) !== '') $used[$f][$norm($o->$f)] = $o->id;
}
// a page that already has one of its wordings (an earlier run) is settled and keeps it
$settled = [];
foreach ($rows as $r) {
    for ($v = 0; $v <= 4; $v++) if (!plan($r, $v, $brand)) { $settled[$r->id] = true; break; }
    $first = isset($settled[$r->id]) ? [] : plan($r, 0, $brand);
    foreach ($fields as $f) if (!isset($first[$f]) && trim((string) $r->$f) !== '') $used[$f][$norm($r->$f)] ??= $r->id;
}

$backup = []; $changes = []; $count = array_fill_keys($fields, 0); $varied = 0; $clash = [];
foreach ($rows as $r) {
    if (isset($settled[$r->id])) continue;
    $best = null; $bestHits = PHP_INT_MAX;
    for ($v = 0; $v <= 4; $v++) {
        $new = plan($r, $v, $brand);
        $hits = [];
        foreach ($fields as $f) {
            if (!isset($new[$f])) continue; // unchanged texts were registered above
            $owner = $used[$f][$norm($new[$f])] ?? null;
            if ($owner !== null && $owner !== $r->id) $hits[] = $f;
        }
        if (count($hits) < $bestHits) { $best = [$v, $new, $hits]; $bestHits = count($hits); }
        if (!$hits) break;
    }
    [$v, $new, $hits] = $best;
    if ($v > 0) $varied++;
    foreach ($hits as $f) $clash[] = "$f: {$r->phrase} -> {$new[$f]}";
    foreach ($new as $f => $val) $used[$f][$norm($val)] = $r->id;
    if (!$new) continue;
    foreach ($new as $k => $val) $count[$k]++;
    $backup[] = (array) $r;
    $changes[] = [$r, $new, $v];
    if ($apply) DB::table('rg_seo_pages')->where('id', $r->id)->update($new + ['updated_at' => now()]);
}

echo count($rows) . " old pages, " . count($changes) . " to change: " . json_encode($count) . ", $varied reworded to stay unique\n";
foreach ($clash as $c) echo "  still shared $c\n";
if (!$apply) {
    mt_srand(7);
    $sample = $changes; shuffle($sample);
    if (getenv('VARIED')) $sample = array_values(array_filter($changes, fn ($c) => $c[2] > 0));
    foreach (array_slice($sample, 0, (int) (getenv('SAMPLE') ?: 14)) as [$r, $new, $v]) {
        echo "\n# {$r->phrase} ({$r->category})" . ($v ? " [variant $v]" : '') . "\n";
        foreach ($new as $k => $val) echo "  $k: " . $r->$k . "\n  " . str_repeat(' ', strlen($k)) . "> $val  [" . mb_strlen($val) . "]\n";
    }
}
if ($apply && $backup) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/old-page-meta-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "backup: $f\n";
}
