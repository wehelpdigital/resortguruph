<?php
/**
 * The seeded keyword pages share FAQ templates that paste the raw keyword into the sentence:
 * "Is parking available at most beach resort in Palawan properties?", "Our resort in bulacan list
 * stands out", and "How much does a restaurant in bgc cost on average in BGC?" (answered with a
 * peso range or an unrelated tip; house rule: no prices). Tourist-spot pages also got the hotel
 * booking questions ("Is it cheaper to book tourist spot in laoag directly or through an aggregator?").
 *
 * Drops the cost question and the generic airport non-answer ("fly into the nearest hub (Manila,
 * Cebu, or Davao depending on region)") everywhere and the booking questions on tourist-spot pages,
 * and rewrites the other templated questions and answer sentences into plain English. Works on the
 * FAQ blocks of keyword pages and on rg_seo_pages.faq_json. Only the known template wordings are
 * touched, so a second run changes nothing.
 *
 *   php tools/content-audit/faq_template.php            dry run (prints a sample)
 *   php tools/content-audit/faq_template.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);

const SMALL = ['of', 'the', 'in', 'at', 'on', 'and', 'a', 'an', 'to', 'for', 'by', 'from', 'with', 'near', 'de', 'del'];
const ACR = ['bgc' => 'BGC', 'moa' => 'MOA', 'qc' => 'QC', 'cdo' => 'CDO', 'sm' => 'SM', 'atc' => 'ATC', 'ust' => 'UST', 'edsa' => 'EDSA',
    'naia' => 'NAIA', 'ncr' => 'NCR', 'gh' => 'GH', 'airbnb' => 'Airbnb', 'airbnbs' => 'Airbnbs'];
const GENERIC = ['restaurant', 'restaurants', 'resort', 'resorts', 'hotel', 'hotels', 'beach', 'beachfront', 'best', 'affordable', 'cheap',
    'cheapest', 'cozy', 'top', 'fine', 'dining', 'buffet', 'seafood', 'fast', 'food', 'famous', 'new', 'floating', 'overlooking', 'good',
    'white', 'sand', 'and', 'star', 'place', 'places', 'stay', 'private', 'pool', 'family', 'mountain', 'hot', 'spring', 'villa', 'villas',
    'inn', 'lodge', 'hostel', 'apartment', 'condo', 'staycation', 'with'];

function smart(string $s): string
{
    $out = [];
    foreach (explode(' ', trim(preg_replace('~\s+~', ' ', $s))) as $i => $w) {
        $lw = mb_strtolower($w);
        if (isset(ACR[$lw])) { $out[] = ACR[$lw]; continue; }
        $out[] = ($i > 0 && in_array($lw, SMALL, true)) ? $lw : mb_convert_case($lw, MB_CASE_TITLE, 'UTF-8');
    }
    return preg_replace(['~\bIt Park\b~', '~\bUp (Town Center|Diliman)\b~', "~'S\b~", '~\bMckinley\b~', '~^Philippines$~'],
        ['IT Park', 'UP $1', "'s", 'McKinley', 'the Philippines'], implode(' ', $out));
}

/** The "what" of a phrase as it reads mid-sentence: generic words lower case, names capitalised ("Samal beach resort"). */
function whatWords(string $what): string
{
    $words = explode(' ', smart($what));
    foreach ($words as $i => $w) if (in_array(mb_strtolower($w), GENERIC, true)) $words[$i] = mb_strtolower($w);
    // "Good Taste" is a Baguio restaurant
    return preg_replace(['~\bgood Taste\b~', '~^24 Hours? ~'], ['Good Taste', '24-hour '], implode(' ', $words));
}

function plural(string $what): string
{
    if (preg_match('~(s|Airbnbs)$~', $what)) return $what;
    if (preg_match('~[^aeiou]y$~', $what)) return substr($what, 0, -1) . 'ies';
    return $what . 's';
}

/** "hotels" -> "hotel" for the kinds of place the keywords name. */
function singular(string $what): string
{
    return preg_replace('~\b(hotel|resort|restaurant|Airbnb|inn|villa|spot|place|apartment|condo|hostel)s$~', '$1', $what);
}

function article(string $what): string
{
    return preg_match('~^[aeiouAEIOU]~', $what) ? 'an' : 'a';
}

/** Parts of a keyword phrase: what ("beach resort"), the same without "best"/"top", and the place with its preposition ("in Palawan"). */
function parts(string $phrase): ?array
{
    // "where to eat (in) alabang" pages are about restaurants, "where to eat breakfast in baguio" about breakfast spots
    if (preg_match('~^(?:where|what) to eat (?:(breakfast|brunch|lunch|dinner|merienda) )?(?:(in|at|near) )?(.+)$~i', trim($phrase), $m)) {
        $core = $m[1] !== '' ? strtolower($m[1]) . ' spot' : 'restaurant';
        return ['what' => $core, 'core' => $core, 'place' => strtolower($m[2] ?: 'in') . ' ' . smart($m[3]), 'where' => smart($m[3])];
    }
    if (preg_match('~^(.+) where to eat$~i', trim($phrase), $m)) { // "mall of asia where to eat"
        return ['what' => 'restaurant', 'core' => 'restaurant', 'place' => 'in ' . smart($m[1]), 'where' => smart($m[1])];
    }
    if (!preg_match('~^(.+?) (in|at|near) (.+)$~i', trim($phrase), $m)) {
        // no "in / at / near": "resort urdaneta pangasinan" splits after the last generic word, while
        // "san juan la union beachfront resort" keeps the place inside the what
        $w = explode(' ', trim($phrase));
        $last = -1;
        foreach ($w as $i => $x) if (in_array(mb_strtolower($x), GENERIC, true)) $last = $i;
        $m = ($last >= 0 && $last < count($w) - 1)
            ? [null, implode(' ', array_slice($w, 0, $last + 1)), 'in', implode(' ', array_slice($w, $last + 1))]
            : [null, trim($phrase), '', ''];
    }
    $what = whatWords($m[1]);
    $core = singular(trim(preg_replace('~^(the )?(best|top|cheapest)( \d+)?\s+~i', '', $what)) ?: $what);
    // tourist-spot pages ("where to go in la union", "tourist spots in pangasinan")
    if (preg_match('~^(tourist spots?|where to go)$~i', $core)) $core = 'tourist spot';
    // "in Manila Philippines" reads as "in Manila"; "in Batangas with Pool and Beach" as "in Batangas with pool and beach"
    $where = preg_replace('~(?<=\S) Philippines$~', '', smart($m[3]));
    $where = preg_replace_callback('~ with .+$~', fn ($x) => mb_strtolower($x[0]), $where);
    return ['what' => $what, 'core' => $core, 'place' => trim(strtolower($m[2]) . ' ' . $where), 'where' => $where];
}

$isSpot = fn (string $phrase) => (bool) preg_match('~^(tourist spots?|where to go)\b~i', $phrase);
$COST = '~^How much does .+ cost on average\b~i';
// hotel questions that make no sense on a tourist-spot page
$BOOKING = '~(\{P\} properties|book \{P\}|booking \{P\}|\{P\} booking|\{P\} picks here)~';

/** Rewrite one question (with the phrase replaced by {P}); null when it is not a known template. */
function rewriteQuestion(string $t, array $p): ?string
{
    $many = plural($p['core']) . ' ' . $p['place'];
    $one = article($p['core']) . ' ' . $p['core'] . ' ' . $p['place'];
    $named = str_contains($p['core'], "'s"); // one restaurant ("Antonio's restaurant in Tagaytay")
    $good = preg_match('~^Good\b~', $p['core']) ? '' : 'good ';
    $map = [
        '~^What is the best \{P\} to try first\?$~' => $named ? "What should I try first at {$p['core']} {$p['place']}?" : 'Which ' . plural($p['core']) . " {$p['place']} should I try first?",
        '~^Any local tips for finding a \{P\} worth the trip\?$~' => $named ? "Any local tips for visiting {$p['core']} {$p['place']}?" : "Any local tips for finding a $good{$p['core']} {$p['place']}?",
        '~^Is parking available at most \{P\} properties\?$~' => "Is parking available at most $many?",
        '~^Do \{P\} properties accommodate large groups\?$~' => "Do $many take large groups?",
        '~^What is the typical Wi-Fi situation at \{P\} properties\?$~' => "What is the Wi-Fi like at $many?",
        '~^Are the \{P\} picks here family-friendly\?$~' => "Are these {$p['core']} picks {$p['place']} family-friendly?",
        '~^Is it cheaper to book \{P\} directly or through an aggregator\?$~' => "Is it cheaper to book $one directly or through an aggregator?",
        '~^Can I cancel my \{P\} booking if plans change\?$~' => 'Can I cancel ' . article($p['core']) . " {$p['core']} booking {$p['place']} if plans change?",
        '~^Are pets allowed at \{P\} properties in [^?]+\?$~' => "Are pets allowed at $many?",
        '~^What should a first-timer booking \{P\} know\?$~' => "What should a first-timer booking $one know?",
        '~^Is GCash accepted at most \{P\} properties\?$~' => "Is GCash accepted at most $many?",
        '~^What is the best month to book \{P\}\?$~' => "What is the best month to book $one?",
    ];
    foreach ($map as $re => $to) if (preg_match($re, $t)) return preg_replace(['~\s+~', '~ \?$~'], [' ', '?'], $to);
    return null;
}

/** Rewrite the answer sentences that carry the phrase ({P}); unknown ones are left as they are. */
function rewriteAnswer(string $a, string $phrase, array $p): string
{
    $re = '\b' . preg_quote($phrase, '~') . '\b';
    if (!preg_match("~$re~i", $a)) return $a;
    $a = preg_replace("~^local town plaza is the standout near [^.]+\.\s*~", '', $a);
    $a = preg_replace("~ for $re when you reach~i", ' when you reach', $a);
    $a = preg_replace("~\bFor most $re bookings, ~i", $p['where'] !== '' ? "For most trips to {$p['where']}, " : 'For most trips, ', $a);
    $a = preg_replace("~\bmost $re staff are\b~i", $p['core'] === 'tourist spot' ? 'most hosts and guides are' : "most {$p['core']} staff are", $a);
    $a = preg_replace("~\bon our $re list\b~i", 'on our list', $a);
    $a = preg_replace("~\bOur (?i:$re) list\b~", trim('Our list of ' . plural($p['core']) . " {$p['place']}"), $a);
    return preg_replace('~(^|[.!?] )the Philippines\b~', '$1The Philippines', $a);
}

$pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)->get(['p.id', 'p.slug', 'k.phrase', 'p.faq_json'])->keyBy('id');

/** Clean one list of FAQ items; returns [items, notes]. */
$clean = function (array $items, object $pg) use ($isSpot, $COST, $BOOKING): array {
    $phrase = trim(preg_replace('~\s+~', ' ', (string) $pg->phrase));
    $p = parts($phrase);
    $out = []; $notes = []; $seenQ = [];
    foreach ($items as $it) {
        $qk = array_key_exists('q', $it) ? 'q' : 'question';
        $ak = array_key_exists('a', $it) ? 'a' : 'answer';
        $q = (string) ($it[$qk] ?? ''); $a = (string) ($it[$ak] ?? '');
        // one copy of each question per page
        $key = mb_strtolower(preg_replace('~\W+~u', ' ', $q));
        if (isset($seenQ[$key])) { $notes[] = "drop (repeat): $q"; continue; }
        $seenQ[$key] = true;
        if (preg_match($COST, $q)) { $notes[] = "drop: $q"; continue; }
        // stay questions on a tourist-spot page ("Can I bring outside food and drinks to Laoag properties?")
        if ($isSpot($phrase) && preg_match('~( properties\?$|worth booking\?$)~', $q)) { $notes[] = "drop (spot page): $q"; continue; }
        // the airport non-answer ("you fly into the nearest hub (Manila, Cebu, or Davao depending on region)")
        if (str_contains($a, 'Cebu, or Davao depending on region')) { $notes[] = "drop (no real answer): $q"; continue; }
        $t = preg_replace('~\b' . preg_quote($phrase, '~') . '\b~i', '{P}', $q);
        if ($isSpot($phrase) && preg_match($BOOKING, $t)) { $notes[] = "drop (spot page): $q"; continue; }
        if ($p) {
            if ($t !== $q && ($nq = rewriteQuestion($t, $p)) !== null) { $notes[] = "q: $q\n     > $nq"; $it[$qk] = $nq; }
            $na = rewriteAnswer($a, $phrase, $p);
            if ($na !== $a) { $notes[] = "a: $a\n     > $na"; $it[$ak] = $na; }
        }
        // still one of the templates (the keyword pasted in raw)?
        $t2 = preg_replace('~\b' . preg_quote($phrase, '~') . '\b~i', '{P}', (string) $it[$qk]);
        if (str_contains($t2, '{P}') && rewriteQuestion($t2, $p) !== null) $notes[] = "left: {$it[$qk]}";
        $out[] = $it;
    }
    return [$out, $notes];
};

$backup = ['blocks' => [], 'pages' => []]; $sample = [];
$n = ['blocks' => 0, 'pages' => 0, 'dropped' => 0, 'questions' => 0, 'answers' => 0, 'headings' => 0, 'emptied' => 0];
$left = [];
$tally = function (array $notes) use (&$n, &$left) {
    foreach ($notes as $x) {
        if (str_starts_with($x, 'left: ')) { $t = substr($x, 6); $left[$t] = ($left[$t] ?? 0) + 1; continue; }
        if (str_starts_with($x, 'drop')) $n['dropped']++;
        elseif (str_starts_with($x, 'q:')) $n['questions']++;
        elseif (str_starts_with($x, 'heading:')) $n['headings']++;
        else $n['answers']++;
    }
};

foreach (DB::table('rg_content_blocks')->where('block_type', 'faq')->where('owner_type', 'seo_page')->get(['id', 'owner_id', 'payload_json']) as $b) {
    $pg = $pages[$b->owner_id] ?? null;
    if (!$pg) continue;
    $payload = json_decode($b->payload_json, true) ?: [];
    [$items, $notes] = $clean($payload['items'] ?? [], $pg);
    // a tourist-spot page's FAQ is not about stays
    if ($isSpot((string) $pg->phrase) && preg_match('~^Frequently Asked Questions About Stays in (.+)$~', (string) ($payload['heading'] ?? ''), $hm)) {
        $notes[] = "heading: {$payload['heading']}\n     > Frequently Asked Questions About {$hm[1]}";
        $payload['heading'] = 'Frequently Asked Questions About ' . $hm[1];
    }
    $tally($notes);
    if (!array_filter($notes, fn ($x) => !str_starts_with($x, "left: "))) continue;
    $n['blocks']++;
    $backup['blocks'][] = (array) $b;
    $sample[] = ["block {$b->id} /{$pg->slug}", $notes];
    if (!$items) $n['emptied']++;
    $payload['items'] = $items;
    if ($apply) DB::table('rg_content_blocks')->where('id', $b->id)->update(['payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
}
foreach ($pages as $pg) {
    $faq = $pg->faq_json ? json_decode($pg->faq_json, true) : null;
    if (!is_array($faq) || !$faq) continue;
    [$items, $notes] = $clean($faq, $pg);
    $tally($notes);
    if (!array_filter($notes, fn ($x) => !str_starts_with($x, "left: "))) continue;
    $n['pages']++;
    $backup['pages'][] = ['id' => $pg->id, 'faq_json' => $pg->faq_json];
    $sample[] = ["faq_json /{$pg->slug}", $notes];
    if ($apply) DB::table('rg_seo_pages')->where('id', $pg->id)->update(['faq_json' => json_encode(array_values($items), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
}

echo json_encode($n) . "
";
arsort($left);
echo count($left) . " questions still carry the raw keyword (" . array_sum($left) . " items):
";
foreach (array_slice($left, 0, (int) (getenv("LEFT") ?: 15), true) as $t => $c) echo "  $c  $t
";
if (!$apply) {
    mt_srand(11); shuffle($sample);
    foreach (array_slice($sample, 0, (int) (getenv('SAMPLE') ?: 8)) as [$where, $notes]) {
        echo "\n# $where\n";
        foreach ($notes as $x) echo "  $x\n";
    }
}
if ($apply && ($backup['blocks'] || $backup['pages'])) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/faq-template-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "backup: $f\n";
}
