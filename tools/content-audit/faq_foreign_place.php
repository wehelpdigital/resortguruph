<?php
/**
 * Some Pangasinan and Ilocos keyword pages were seeded with FAQ answers from the La Union template:
 * "Do resorts in Alaminos Pangasinan take large groups?" answered "Many resorts in La Union
 * accommodate groups...", plus whole La Union questions ("How do I get to La Union from Manila?",
 * "What local food should I try in La Union?", "Is La Union safe for solo travelers?").
 *
 * On pages that are not about La Union, only the known template wordings are touched:
 *  - questions about La Union itself (getting there, local food, safety, the nearby tourist spot,
 *    "What makes a stay in La Union worth booking?") are dropped;
 *  - the generic stay answers (groups, Wi-Fi, outside food, parking, families, GCash, pets) are
 *    rewritten without a place name, and dropped when the block already answers the same thing;
 *  - "What language is most commonly spoken in La Union?" is answered for the page's province
 *    (Pangasinan, Ilocos Sur, Ilocos Norte) or dropped.
 * Real comparisons ("How does Bolinao compare to La Union?", "Sison is just south of Rosario,
 * La Union") are left alone. Works on the FAQ blocks of keyword pages and on rg_seo_pages.faq_json.
 * A second run changes nothing.
 *
 *   php tools/content-audit/faq_foreign_place.php            dry run (prints every change)
 *   php tools/content-audit/faq_foreign_place.php --apply    write (old rows saved to storage/app/content-backups)
 *   --only=slug,slug                                          limit the run to these pages
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$only = [];
foreach ($argv as $a) if (str_starts_with($a, '--only=')) $only = array_filter(explode(',', substr($a, 7)));
const LU = 'La Union';

/** Answer templates: kind => regex on the answer (place in group 1). */
const KINDS = [
    'groups' => '~^Many [\w\s-]+? in (La Union) accommodate groups~',
    'wifi' => '~^Mid-range and premium [\w\s-]+? in (La Union) have working Wi-Fi~',
    'food' => '~^Most [\w\s-]+? in (La Union) allow outside food~',
    'parking' => '~^Yes\. Free on-site parking is the default at almost all [\w\s-]+? in (La Union), since~',
    'lang' => '~^Filipino and English are widely understood across (La Union), and~',
    'family' => '~^Yes\. Most properties in (La Union) cater to families~',
    'gcash' => '~^Yes\. Most established [\w\s-]+? in (La Union) now accept GCash~',
    'pets' => '~^Pet policies vary widely across [\w\s-]+? in (La Union)\.~',
    'local' => '~^The standouts in (La Union) are ~',
    'safe' => '~^(La Union) is generally safe for solo travelers~',
    'spot' => '~is the standout near (La Union), usually within~',
    'worth' => '~^Our list of .+? stands out for location, recent guest feedback, and consistency\. (La Union) rewards~',
    'getto' => '~^Most travelers reach (La Union) from Manila by bus or private car~',
];
/** The same kinds told apart for any place, to see whether a block already answers the question. */
const ANY_KIND = [
    'groups' => '~accommodate groups~', 'wifi' => '~have working Wi-Fi~', 'food' => '~allow outside food|outside food~i',
    'parking' => '~parking~i', 'lang' => '~widely understood across~', 'family' => '~cater to families|family-friendly~i',
    'gcash' => '~GCash~', 'pets' => '~Pet policies~',
];
const DROP = ['local', 'safe', 'spot', 'worth', 'getto'];

/** Place-neutral answers (no claim about the town that the template did not make for every town). */
const ANSWER = [
    'groups' => 'Many resorts take groups through function-hall or whole-property bookings. For barkada or family-reunion trips, ask about booking the entire property, and about catering if you prefer not to bring your own food.',
    'wifi' => 'It depends on the property. Mid-range and premium stays usually have Wi-Fi good enough for streaming and light work calls, while smaller family-run places can have a weaker signal, especially in the upland or coastal barangays. Confirm with the property if you need to work remotely.',
    'food' => 'Many places allow outside food without corkage, especially day-use pool resorts and family-owned properties. Bigger resorts and hotels sometimes charge corkage, so ask before you arrive with a cooler of lechon.',
    'parking' => 'Most stays have on-site parking, since most guests arrive by private car. Smaller places in the older town centers may have limited space, so confirm with the host before booking if you are driving in.',
    'family' => 'Many are, especially on weekends, with shared pools, function halls and outside-food policies that work for group meals. For a quieter stay with small children, go on a weekday and ask for a property with a children\'s pool.',
    'gcash' => 'Many established places now accept GCash, especially for deposits and balance payments. Smaller barangay-level properties and tricycles still run cash-first, so carry small bills along with the e-wallet.',
    'pets' => 'Pet policies vary from property to property. Smaller villas and farm stays are more often pet-friendly, while the bigger pool resorts often keep pets to designated areas or do not allow them. Confirm in writing before bringing your dog.',
];
/** The local language by province (page slug), for the language question. */
const LANGUAGE = [
    'pangasinan' => ['Pangasinan', 'Pangasinan and Ilocano are the main local languages, and Filipino and English are widely understood, so you do not need the local language to get around. A few words of greeting are always appreciated by hosts.'],
    'ilocos-sur' => ['Ilocos Sur', 'Ilocano is the everyday language across Ilocos Sur, and Filipino and English are widely understood, so you do not need Ilocano to get around. A few words of greeting are always appreciated by hosts.'],
    'ilocos-norte' => ['Ilocos Norte', 'Ilocano is the everyday language across Ilocos Norte, and Filipino and English are widely understood, so you do not need Ilocano to get around. A few words of greeting are always appreciated by hosts.'],
];

/** "Dagupan City Pangasinan" -> "Dagupan City, Pangasinan"; "Pangasinan San Fabian" -> "San Fabian, Pangasinan". */
function placeCommas(string $q): string
{
    $q = preg_replace('~\bPangasinan (San Fabian|San Carlos|Alaminos|Dagupan|Lingayen|Bolinao)\b~', '$1, Pangasinan', $q);
    $q = preg_replace('~\b(Pangasinan|Ilocos Sur|Ilocos Norte) Philippines\b~', '$1', $q);
    return preg_replace('~(?<!\bin|\bat|\bof|,)(?<=[a-z]) (Pangasinan|Ilocos Sur|Ilocos Norte)\b~', ', $1', $q);
}

function kindOf(string $answer, array $kinds): ?string
{
    foreach ($kinds as $k => $re) if (preg_match($re, $answer)) return $k;
    return null;
}

/** @return array{0: array, 1: string[]} the cleaned items and notes */
function clean(array $items, object $pg): array
{
    $notes = [];
    $leaked = [];
    foreach ($items as $i => $it) {
        $k = kindOf((string) ($it['answer'] ?? ''), KINDS);
        if ($k === null && preg_match('~\bLa Union\b~', (string) ($it['question'] ?? '')) && preg_match('~^(Can I bring outside food and drinks to|What language is most commonly spoken in|How do I get to|What local food should I try in|Is La Union safe|What tourist spot near|What makes a stay in) ~', (string) $it['question'])) {
            $k = 'q-only';
        }
        if ($k !== null) $leaked[$i] = $k;
    }
    if (!$leaked) return [$items, []];
    // what the block already answers outside the leaked items
    $have = [];
    foreach ($items as $i => $it) if (!isset($leaked[$i]) && ($k = kindOf((string) ($it['answer'] ?? ''), ANY_KIND))) $have[$k] = true;

    $out = [];
    foreach ($items as $i => $it) {
        if (!isset($leaked[$i])) { $out[] = $it; continue; }
        $k = $leaked[$i];
        $q = (string) $it['question'];
        if ($k === 'q-only' || in_array($k, DROP, true) || (isset(ANSWER[$k]) && isset($have[$k]))) {
            $notes[] = "drop: $q";
            continue;
        }
        if ($k === 'lang') {
            $lang = null;
            foreach (LANGUAGE as $slugPart => $l) if (str_contains($pg->slug, $slugPart)) { $lang = $l; break; }
            if (!$lang || isset($have['lang'])) { $notes[] = "drop: $q"; continue; }
            $newQ = 'What language is most commonly spoken in ' . $lang[0] . '?';
            $newA = $lang[1];
        } else {
            $newA = ANSWER[$k];
            $newQ = $q;
            if ($k === 'food') $newQ = preg_replace('~^Can I bring outside food and drinks to La Union properties\?$~', 'Can I bring my own food and drinks?', $newQ);
            if ($k === 'family') $newQ = preg_replace_callback('~^Are these (.+?) picks in (.+?) family-friendly\?$~', fn ($m) => 'Are the ' . $m[1] . ' stays in ' . $m[2] . ' family-friendly?', $newQ);
            $newQ = placeCommas($newQ);
        }
        if (preg_match('~\bLa Union\b~', $newQ)) { $notes[] = "drop: $q"; continue; }
        $have[$k] = true;
        $notes[] = ($newQ !== $q ? "q: $q\n     > $newQ\n  " : '') . "a: " . mb_substr((string) $it['answer'], 0, 70) . "...\n     > $newA";
        $out[] = ['question' => $newQ, 'answer' => $newA] + $it;
    }
    return [array_values($out), $notes];
}

$pages = DB::table('rg_seo_pages')->where('is_published', 1)->get(['id', 'slug', 'faq_json'])
    ->reject(fn ($p) => str_contains($p->slug, 'la-union') || ($only && !in_array($p->slug, $only, true)))->keyBy('id');

$backup = ['blocks' => [], 'pages' => []];
$n = ['blocks' => 0, 'pages' => 0, 'dropped' => 0, 'rewritten' => 0];
foreach (DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('block_type', 'faq')->where('payload_json', 'like', '%La Union%')->get(['id', 'owner_id', 'payload_json']) as $b) {
    $pg = $pages[$b->owner_id] ?? null;
    if (!$pg) continue;
    $payload = json_decode($b->payload_json, true) ?: [];
    [$items, $notes] = clean($payload['items'] ?? [], $pg);
    if (!$notes) continue;
    $n['blocks']++;
    foreach ($notes as $x) str_starts_with($x, 'drop') ? $n['dropped']++ : $n['rewritten']++;
    $backup['blocks'][] = (array) $b;
    echo "\n# block {$b->id} /{$pg->slug} (" . count($payload['items'] ?? []) . ' -> ' . count($items) . " items)\n";
    foreach ($notes as $x) echo "  $x\n";
    $payload['items'] = $items;
    if ($apply) DB::table('rg_content_blocks')->where('id', $b->id)->update(['payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
}
foreach ($pages as $pg) {
    if (!$pg->faq_json || !str_contains($pg->faq_json, 'La Union')) continue;
    $faq = json_decode($pg->faq_json, true);
    if (!is_array($faq)) continue;
    [$items, $notes] = clean($faq, $pg);
    if (!$notes) continue;
    $n['pages']++;
    foreach ($notes as $x) str_starts_with($x, 'drop') ? $n['dropped']++ : $n['rewritten']++;
    $backup['pages'][] = ['id' => $pg->id, 'faq_json' => $pg->faq_json];
    echo "\n# faq_json /{$pg->slug}\n";
    foreach ($notes as $x) echo "  $x\n";
    if ($apply) DB::table('rg_seo_pages')->where('id', $pg->id)->update(['faq_json' => json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
}
echo "\n" . json_encode($n) . "\n";
if ($apply && ($backup['blocks'] || $backup['pages'])) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/faq-foreign-place-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "backup: $f\n";
}
