<?php
/**
 * Keyword pages that answer the same search for the same place: "resort in el nido" and "resort in el nido
 * palawan", "beach resort in la union" and "affordable beach resort in la union with swimming pool". They
 * render nearly the same guide (the same town research, spots, food and now the same list of places), so
 * they compete with each other and neither ranks. duplicate_canonicals.php only groups phrases with the same
 * words; this groups pages by what tools/keyword-places/build.php made of them: the same kind (stay / eat),
 * class (resort, beach, hotel, japanese ...) and place (database/data/keyword_places/_index.json).
 *
 * In each group one page stays the primary (a plain phrase before a narrower one, "overlooking", "affordable",
 * "with pool", or one with "philippines", then the highest search volume, then the fewest words) and the
 * others name it as canonical, when at least 40 percent of the
 * copy's rendered guide text (the place list left out, which is the same on both) is found in the primary's.
 * A canonical that already points at a page outside the group (set by hand or another audit) is left alone;
 * one that points inside it moves to the primary, and pages that named a copy follow it (no chains).
 * Nothing is unpublished or deleted: the copies still open, the sitemap, the related band and the keyword
 * clouds leave them out.
 *
 *   php tools/content-audit/same_place_canonicals.php [--base=http://resortguruph.test] [--fresh]   dry run
 *     (renders every page once; the text is kept in storage/app/keyword-places/guide-text.json, --fresh renders again)
 *   php tools/content-audit/same_place_canonicals.php --apply      write (old values in storage/app/content-backups)
 *   php tools/content-audit/same_place_canonicals.php --undo=FILE  restore canonical_url from a backup
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

const MIN_SHARED = 0.40;
$apply = in_array('--apply', $argv, true);
$base = rtrim((string) config('app.url'), '/');
foreach ($argv as $a) {
    if (str_starts_with($a, '--base=')) $base = rtrim(substr($a, 7), '/');
    if (str_starts_with($a, '--undo=')) {
        $rows = json_decode((string) file_get_contents(substr($a, 7)), true) ?: [];
        foreach ($rows as $r) DB::table('rg_seo_pages')->where('id', $r['id'])->update(['canonical_url' => $r['canonical_url']]);
        echo count($rows) . " canonical_url values restored\n";
        exit;
    }
}

/** The guide text of a rendered page: the main column, without the place list, scripts and styles. */
function guideText(string $html): string
{
    $html = preg_replace('~<div class="kp" data-kp>.*?<p class="kp-src">.*?</p>~s', ' ', $html);
    $html = preg_replace('~<(script|style|svg|noscript|nav|footer|header|aside)\b.*?</\1>~is', ' ', $html);
    if (preg_match('~<main\b.*?</main>~is', $html, $m)) $html = $m[0];
    return mb_strtolower(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
function shingles(string $text): array
{
    $w = preg_split('~[^\p{L}\p{N}]+~u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $s = [];
    for ($i = 0; $i + 5 <= count($w); $i++) $s[implode(' ', array_slice($w, $i, 5))] = true;
    return $s;
}

$index = json_decode((string) file_get_contents(base_path('database/data/keyword_places/_index.json')), true);
$groups = [];
foreach ($index['pages'] ?? [] as $slug => $key) $groups[$key][] = $slug;
$groups = array_filter($groups, fn ($g) => count($g) > 1);

$rows = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)->whereIn('p.slug', array_merge(...array_values($groups)))
    ->get(['p.id', 'p.slug', 'p.canonical_url', 'k.phrase', 'k.search_volume_monthly as vol'])->keyBy('slug');
$path = fn ($u) => trim((string) $u) === '' ? '' : '/' . trim((string) parse_url(trim((string) $u), PHP_URL_PATH), '/');

// the rendered guide text, cached between the dry run and --apply (--fresh fetches again)
$cacheFile = storage_path('app/keyword-places/guide-text.json');
$text = !in_array('--fresh', $argv, true) && is_file($cacheFile) ? (json_decode((string) file_get_contents($cacheFile), true) ?: []) : [];
$fetch = function (string $slug) use (&$text, $base): array {
    if (!isset($text[$slug])) {
        $res = Http::timeout(120)->withHeaders(['User-Agent' => 'Mozilla/5.0 (same-place audit)'])->get($base . '/' . $slug . '?_hm=1');
        $text[$slug] = $res->ok() ? guideText($res->body()) : '';
    }
    return shingles($text[$slug]);
};

$changes = []; $kept = 0; $report = ''; $moved = [];
foreach ($groups as $key => $slugs) {
    $inGroup = array_flip(array_map(fn ($s) => '/' . $s, $slugs));
    $g = [];
    foreach ($slugs as $s) {
        $r = $rows[$s] ?? null;
        if (!$r) continue;
        $own = $path($r->canonical_url);
        // a canonical set to a page about something else (by hand or another audit) is left alone
        if ($own !== '' && $own !== '/' . $s && !isset($inGroup[$own])) continue;
        $g[] = $r;
    }
    if (count($g) < 2) continue;
    // the primary: a plain phrase before a narrower one ("overlooking restaurant in antipolo") or one with
    // "philippines", then the highest search volume, then the fewest words
    $odd = fn ($p) => preg_match('~\b(philippines|overlooking|with view|24 hours?|new|cheap|cheapest|affordable|private|with (swimming )?pool)\b~i', $p->phrase) ? 1 : 0;
    usort($g, fn ($a, $b) => [$odd($a), (int) $b->vol, str_word_count($a->phrase), $a->id]
        <=> [$odd($b), (int) $a->vol, str_word_count($b->phrase), $b->id]);
    $primary = $g[0];
    $target = '/' . $primary->slug;
    $report .= "\n# $key\n  primary: $target ({$primary->phrase}, volume {$primary->vol})\n";
    if ($path($primary->canonical_url) !== '' && $path($primary->canonical_url) !== $target) {
        $report .= "  primary  $target loses its canonical to " . $path($primary->canonical_url) . "\n";
        $changes[] = ['id' => $primary->id, 'slug' => $primary->slug, 'canonical_url' => $primary->canonical_url, 'new' => null];
    }
    $ps = $fetch($primary->slug);
    foreach (array_slice($g, 1) as $p) {
        if ($path($p->canonical_url) === $target) { $report .= "  done     /{$p->slug}\n"; continue; }
        $cs = $fetch($p->slug);
        $shared = $cs ? count(array_intersect_key($cs, $ps)) / count($cs) : 0.0;
        if ($shared < MIN_SHARED) { $report .= sprintf("  keep     /%s (%.2f, own text)\n", $p->slug, $shared); $kept++; continue; }
        $report .= sprintf("  canonical /%s -> %s (%.2f)%s\n", $p->slug, $target, $shared, $p->canonical_url ? ' (was ' . $path($p->canonical_url) . ')' : '');
        $changes[] = ['id' => $p->id, 'slug' => $p->slug, 'canonical_url' => $p->canonical_url, 'new' => $target];
        $moved['/' . $p->slug] = $target;
    }
}
// no chains: pages elsewhere that name a page that now has a canonical of its own follow it to the primary
$changed = array_flip(array_column($changes, 'id'));
foreach (DB::table('rg_seo_pages')->whereNotNull('canonical_url')->where('canonical_url', '!=', '')->get(['id', 'slug', 'canonical_url']) as $r) {
    $to = $moved[$path($r->canonical_url)] ?? null;
    if (!$to || isset($changed[$r->id]) || $to === '/' . $r->slug) continue;
    $report .= "  follow   /{$r->slug}: " . $path($r->canonical_url) . " -> $to\n";
    $changes[] = ['id' => $r->id, 'slug' => $r->slug, 'canonical_url' => $r->canonical_url, 'new' => $to];
}
@mkdir(dirname($cacheFile), 0775, true);
file_put_contents($cacheFile, json_encode($text, JSON_UNESCAPED_UNICODE));
echo $report;
echo "\n" . count($groups) . " places with 2+ pages; " . count($changes) . " pages to point at their primary; $kept kept\n";
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$changes) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/same-place-canonicals-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode(array_map(fn ($c) => ['id' => $c['id'], 'slug' => $c['slug'], 'canonical_url' => $c['canonical_url']], $changes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($changes as $c) DB::table('rg_seo_pages')->where('id', $c['id'])->update(['canonical_url' => $c['new']]);
echo "written; old values in $file (undo: --undo=$file)\n";
