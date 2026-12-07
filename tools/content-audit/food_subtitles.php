<?php
/**
 * The seeded restaurant pages share one subtitle (the line under the H1, the first words a reader and
 * a search engine see): "What to order, who to trust, and which corners actually serve good food in BGC."
 * It never names what the page is about. Rewrites that exact template so it opens with the page's
 * search in plain words: "Choosing a Japanese restaurant in BGC? Here is what to order, who to trust,
 * and which corners actually serve good food." Any other subtitle is left alone, and so are named
 * restaurants ("Antonio's", "Good Taste") where the phrase cannot be read as a sentence.
 *
 *   php tools/content-audit/food_subtitles.php            dry run (prints a sample)
 *   php tools/content-audit/food_subtitles.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);

const TEMPLATE = '~^What to order, who to trust, and which corners actually serve good food (in|at|near) (.+)\.$~u';
const TAIL = 'Here is what to order, who to trust, and which corners actually serve good food.';
const SMALL = ['of', 'the', 'in', 'at', 'on', 'and', 'a', 'an', 'to', 'for', 'by', 'from', 'with', 'near'];
const ACR = ['bgc' => 'BGC', 'moa' => 'MOA', 'qc' => 'QC', 'cdo' => 'CDO', 'sm' => 'SM', 'atc' => 'ATC', 'ust' => 'UST', 'edsa' => 'EDSA',
    'naia' => 'NAIA', 'ncr' => 'NCR', 'pitx' => 'PITX', 'nlex' => 'NLEX', 'slex' => 'SLEX'];
// words of the "what" part that stay lower case in a sentence (same list as old_page_meta.php)
const GENERIC = ['restaurant', 'restaurants', 'resort', 'resorts', 'hotel', 'hotels', 'beach', 'beachfront', 'best', 'affordable', 'cheap',
    'cheapest', 'cozy', 'top', 'fine', 'dining', 'buffet', 'seafood', 'steak', 'fast', 'food', 'famous', 'new', 'floating', 'overlooking',
    'good', 'taste', 'tourist', 'spot', 'spots', 'white', 'sand', 'and', 'star', 'hours', 'hour', 'breakfast', 'place', 'places', 'stay',
    'sushi', '24-hour'];

/** Title case with small words lower case and known acronyms (as in old_page_meta.php). */
function smart(string $s): string
{
    $out = [];
    foreach (explode(' ', trim(preg_replace('~\s+~', ' ', $s))) as $i => $w) {
        $lw = mb_strtolower($w);
        if (isset(ACR[$lw])) { $out[] = ACR[$lw]; continue; }
        $out[] = ($i > 0 && in_array($lw, SMALL, true)) ? $lw : mb_convert_case($lw, MB_CASE_TITLE, 'UTF-8');
    }
    return preg_replace(['~\bIt Park\b~', '~\bUp (Town Center|Diliman)\b~', "~'S\b~"], ['IT Park', 'UP $1', "'s"], implode(' ', $out));
}

function words(string $s): array
{
    return preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
}

/** The place to name: the subtitle's fuller name ("SM Megamall") when it holds every word of the phrase's place, else the phrase's. */
function place(string $phrasePlace, string $subPlace): string
{
    $subPlace = preg_replace('~^(in|at|near) ~i', '', trim($subPlace)); // "in At Megamall", "near Near MOA"
    if (mb_strtolower(trim($phrasePlace)) === 'philippines') return 'the Philippines';
    $need = array_diff(words($phrasePlace), SMALL);
    $have = words($subPlace);
    $place = $need && !array_diff($need, $have) ? $subPlace : smart($phrasePlace);
    // "Sm Clark" -> "SM Clark"; "Tagaytay Philippines" -> "Tagaytay, Philippines"
    $place = preg_replace_callback('~\b(Bgc|Moa|Qc|Cdo|Sm|Atc|Ust|Edsa|Naia|Ncr|Pitx|Nlex|Slex)\b~', fn ($m) => strtoupper($m[1]), $place);
    return preg_replace('~(?<=\p{L}) Philippines$~u', ', Philippines', $place);
}

/** The new subtitle, or '' when the phrase does not read as a sentence. */
function subtitle(string $phrase, string $prep, string $subPlace): string
{
    $p = trim(preg_replace('~\s+~', ' ', mb_strtolower($phrase)));
    // "where to eat in alabang", "where to eat alabang", "what to eat eastwood", "mall of asia where to eat"
    if (preg_match('~^(where|what) to eat(?: (breakfast))?(?: (in|at|near))? (.+)$~', $p, $m)
        || (preg_match('~^(.+) (where|what) to eat$~', $p, $mm) && ($m = [0, $mm[2], '', '', $mm[1]]))) {
        $pp = $m[3] !== '' ? $m[3] : $prep;
        return 'Not sure ' . $m[1] . ' to eat' . ($m[2] !== '' ? ' ' . $m[2] : '') . " $pp " . place($m[4], $subPlace) . '? ' . TAIL;
    }
    if (!preg_match('~^(.+?) (in|at|near) (.+)$~', $p, $m)) return '';
    [$what, $pp, $where] = [$m[1], $m[2], $m[3]];
    if (str_contains($what, "'") || $what === 'good taste restaurant') return ''; // a restaurant's own name
    if ($what === 'philippines restaurant') $what = 'restaurant';
    if ($what === 'overlooking restaurant') return "Choosing a restaurant with an overlooking view $pp " . place($where, $subPlace) . '? ' . TAIL;
    $what = preg_replace(['~^top (\d+) restaurant$~', '~^24 hours? ~'], ['top $1 restaurants', '24-hour '], $what);
    $ws = explode(' ', smart($what));
    foreach ($ws as $i => $w) if (in_array(mb_strtolower($w), GENERIC, true)) $ws[$i] = mb_strtolower($w);
    $what = implode(' ', $ws);
    $first = mb_strtolower($ws[0]);
    $plural = (bool) preg_match('~(restaurants|places)$~', $what);
    $art = in_array($first, ['best', 'top', 'cheapest'], true) ? 'the ' : ($plural ? '' : (preg_match('~^[aeiou]~i', $what) ? 'an ' : 'a '));
    return "Choosing $art$what $pp " . place($where, $subPlace) . '? ' . TAIL;
}

$rows = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('k.category', 'food')
    ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', 'not like', '%research%'))
    ->where('p.subtitle', 'like', 'What to order, who to trust, and which corners actually serve good food %')
    ->get(['p.id', 'p.slug', 'p.subtitle', 'k.phrase']);

$backup = []; $changes = []; $skipped = [];
foreach ($rows as $r) {
    if (!preg_match(TEMPLATE, (string) $r->subtitle, $m)) { $skipped[] = "{$r->phrase} (other wording)"; continue; }
    $new = subtitle((string) $r->phrase, $m[1], trim($m[2]));
    if ($new === '' || $new === $r->subtitle) { $skipped[] = $r->phrase; continue; }
    if (preg_match('~[\x{2014}\x{2013}!]|--~u', $new)) { $skipped[] = "{$r->phrase} (style)"; continue; }
    $backup[] = (array) $r;
    $changes[] = [$r, $new];
    if ($apply) DB::table('rg_seo_pages')->where('id', $r->id)->update(['subtitle' => $new, 'updated_at' => now()]);
}

echo count($rows) . " pages with the template subtitle, " . count($changes) . " to rewrite, " . count($skipped) . " left: " . implode('; ', $skipped) . "\n";

// The line under the H1 is drawn from the page's "subtitle_intro" block, which holds its own copy of the text.
$blocks = DB::table('rg_content_blocks as b')->join('rg_seo_pages as p', 'p.id', '=', 'b.owner_id')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('b.owner_type', 'seo_page')->where('b.block_type', 'subtitle_intro')->where('k.category', 'food')
    ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', 'not like', '%research%'))
    ->where('b.payload_json', 'like', '%What to order, who to trust, and which corners actually serve good food %')
    ->get(['b.id', 'b.owner_id', 'b.payload_json', 'k.phrase']);
$blockBackup = []; $blockChanges = 0;
foreach ($blocks as $b) {
    $pl = json_decode((string) $b->payload_json, true);
    if (!is_array($pl) || !preg_match(TEMPLATE, (string) ($pl['text'] ?? ''), $m)) continue;
    $new = subtitle((string) $b->phrase, $m[1], trim($m[2]));
    if ($new === '' || preg_match('~[\x{2014}\x{2013}!]|--~u', $new)) continue;
    $blockBackup[] = (array) $b;
    $blockChanges++;
    $pl['text'] = $new;
    if ($apply) DB::table('rg_content_blocks')->where('id', $b->id)->update(['payload_json' => json_encode($pl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
}
echo count($blocks) . " subtitle_intro blocks with the template, $blockChanges to rewrite\n";
if ($apply && $blockBackup) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/food-subtitle-blocks-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($blockBackup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "block backup: $f\n";
}
if (!$apply) {
    mt_srand(11);
    $sample = $changes; shuffle($sample);
    foreach (array_slice($sample, 0, (int) (getenv('SAMPLE') ?: 16)) as [$r, $new]) echo "\n# {$r->phrase}\n  {$r->subtitle}\n> $new\n";
}
if ($apply && $backup) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/food-subtitles-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "backup: $f\n";
}
