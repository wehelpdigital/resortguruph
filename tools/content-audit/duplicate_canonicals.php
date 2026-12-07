<?php
/**
 * The seeded keyword list has near-twin keywords that got the same template page about the same
 * place: "restaurant in tagaytay", "best restaurant in tagaytay", "where to eat in tagaytay", "where to
 * eat tagaytay" ... share 96 to 99 percent of their text (5-word shingles of the page blocks). They
 * compete for one search. For each such group this sets the canonical of the copies to one primary
 * page (highest search volume, then the shortest phrase), so search engines index one page. Only
 * pages whose text is at least 85 percent the same as the primary's are pointed at it; pages with
 * their own text are left alone. Nothing is unpublished or deleted: the copies still open, they just
 * name the primary as canonical (the sitemap and the "More of" band leave them out).
 *
 *   php tools/content-audit/duplicate_canonicals.php            dry run (prints every group)
 *   php tools/content-audit/duplicate_canonicals.php --apply    write (old values saved to storage/app/content-backups)
 *   php tools/content-audit/duplicate_canonicals.php --undo=FILE   restore the canonical_url values from a backup
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
const THRESHOLD = 0.85;
const STOP = ['in', 'the', 'a', 'an', 'of', 'at', 'to', 'for', 'and', 'on', 'near', 'with', 'from', 'by'];
const MODS = ['best', 'top', 'affordable', 'cheap', 'cheapest', 'good', 'famous', 'nice', 'popular', 'new', 'philippines', 'me'];
const EAT = ['restaurant', 'restaurants', 'eat', 'where', 'what', 'food', 'dining'];

foreach ($argv as $a) if (str_starts_with($a, '--undo=')) {
    $rows = json_decode((string) file_get_contents(substr($a, 7)), true) ?: [];
    foreach ($rows as $r) DB::table('rg_seo_pages')->where('id', $r['id'])->update(['canonical_url' => $r['canonical_url']]);
    echo count($rows) . " canonical_url values restored\n";
    exit;
}

function stem(string $w): string
{
    if (mb_strlen($w) > 4 && str_ends_with($w, 'ies')) return mb_substr($w, 0, -3) . 'y';
    if (mb_strlen($w) > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss')) return mb_substr($w, 0, -1);
    return $w;
}
/** What the search is about: "where to eat in tagaytay" and "best restaurant in tagaytay" -> "EAT tagaytay". */
function intentKey(string $phrase): string
{
    $w = preg_split('~[^a-z0-9]+~', mb_strtolower($phrase), -1, PREG_SPLIT_NO_EMPTY);
    $w = array_map(fn ($x) => in_array($x, EAT, true) ? 'EAT' : stem($x), array_diff($w, STOP, MODS));
    $w = array_values(array_unique($w));
    sort($w);
    return implode(' ', $w);
}
function shingles(string $text): array
{
    $w = preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')), -1, PREG_SPLIT_NO_EMPTY);
    $s = [];
    for ($i = 0; $i + 5 <= count($w); $i++) $s[implode(' ', array_slice($w, $i, 5))] = true;
    return $s;
}
function jaccard(array $a, array $b): float
{
    if (!$a || !$b) return 0.0;
    $i = count(array_intersect_key($a, $b));
    return $i / (count($a) + count($b) - $i);
}

// the seeded keyword pages (not the researched town / province guides, which are one per place)
$pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)->whereIn('k.category', ['food', 'resort'])
    ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', 'not like', '%research%'))
    ->get(['p.id', 'p.slug', 'p.canonical_url', 'p.body_html', 'p.intro_html', 'k.phrase', 'k.category', 'k.cluster_tag', 'k.search_volume_monthly']);
$groups = [];
foreach ($pages as $p) $groups[$p->category . '|' . $p->cluster_tag . '|' . intentKey($p->phrase)][] = $p;
$groups = array_filter($groups, fn ($g) => count($g) > 1);

$changes = []; $kept = 0; $report = [];
foreach ($groups as $key => $g) {
    foreach ($g as $p) {
        $text = (string) $p->intro_html . ' ' . (string) $p->body_html;
        foreach (DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $p->id)->orderBy('sort_order')->pluck('payload_json') as $pl) $text .= ' ' . $pl;
        // the keyword itself differs from page to page: take it out before comparing
        $p->sh = shingles(str_ireplace($p->phrase, ' ', $text));
    }
    // the primary: a plain phrase first ("restaurant in manila", not "philippines restaurant in manila"),
    // then the highest search volume, then the fewest words
    $odd = fn ($p) => preg_match('~\bphilippines\b~i', $p->phrase) ? 1 : 0;
    usort($g, fn ($a, $b) => [$odd($a), (int) $b->search_volume_monthly, str_word_count($a->phrase), $a->id] <=> [$odd($b), (int) $a->search_volume_monthly, str_word_count($b->phrase), $b->id]);
    $primary = $g[0];
    $line = "\n# $key\n  primary: /{$primary->slug} ({$primary->phrase}, volume {$primary->search_volume_monthly})\n";
    foreach (array_slice($g, 1) as $p) {
        $sim = jaccard($primary->sh, $p->sh);
        $own = trim((string) $p->canonical_url);
        $target = '/' . $primary->slug;
        if ($sim < THRESHOLD) { $line .= sprintf("  keep     /%s (%.2f, own text)\n", $p->slug, $sim); $kept++; continue; }
        if ($own !== '' && $own !== $target) { $line .= "  skip     /{$p->slug} (canonical already set to $own)\n"; continue; }
        if ($own === $target) { $line .= "  done     /{$p->slug}\n"; continue; }
        $line .= sprintf("  canonical /%s -> %s (%.2f)\n", $p->slug, $target, $sim);
        $changes[] = ['id' => $p->id, 'slug' => $p->slug, 'canonical_url' => $p->canonical_url, 'new' => $target];
    }
    $report[] = $line;
}
echo implode('', $report);
echo "\n" . count($groups) . " groups of near-twin keywords; " . count($changes) . " pages to point at their primary; $kept kept (own text)\n";
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$changes) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/duplicate-canonicals-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode(array_map(fn ($c) => ['id' => $c['id'], 'slug' => $c['slug'], 'canonical_url' => $c['canonical_url']], $changes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($changes as $c) DB::table('rg_seo_pages')->where('id', $c['id'])->update(['canonical_url' => $c['new']]);
echo "written; old values in $file (undo: --undo=$file)\n";
