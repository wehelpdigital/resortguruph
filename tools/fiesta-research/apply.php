<?php
/**
 * Applies researched fiesta entries (the format of database/data/researched_fiestas.json, plus
 * verdict / fix / sources) to the fiestas that had no written body yet.
 *
 *   verdict "ok"    the listing checks out: build the page blocks
 *   verdict "fix"   correct the listed fields first (name, city_or_town, province, month,
 *                   date_label, summary), then build the blocks
 *   verdict "drop"  the festival could not be confirmed as listed: unpublish it
 *
 * Every text field is linted first (em dashes, double hyphens, exclamation points, prices,
 * banned words); an entry with problems is reported and skipped unless --force. Applied entries
 * are merged into database/data/researched_fiestas.json (by slug). Run
 * tools/content-audit/fiesta_meta.php --apply afterwards so fixed rows get matching meta.
 *
 *   php tools/fiesta-research/apply.php batch-1.json [batch-2.json ...]            dry run
 *   php tools/fiesta-research/apply.php batch-1.json ... --apply                   write
 *     (old rows and blocks saved to storage/app/content-backups first)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$force = in_array('--force', $argv, true);
$files = array_values(array_filter(array_slice($argv, 1), fn ($a) => !str_starts_with($a, '--')));
if (!$files) { fwrite(STDERR, "usage: apply.php batch.json [...] [--apply] [--force]\n"); exit(1); }

$banned = ['delve', 'tapestry', 'vibrant', 'bustling', 'nestled', 'embark', 'unveil', 'unlock', 'elevate', 'realm', 'breathtaking',
    'plethora', 'myriad', 'robust', 'seamless', 'leverage', 'dive into', 'hidden gem', 'must-visit', 'must-try', 'picture this',
    'in conclusion', 'whether you\'re', 'whether you are'];
$lint = function (array $e) use ($banned): array {
    $issues = [];
    $texts = [];
    array_walk_recursive($e, function ($v, $k) use (&$texts) {
        if (is_string($v) && !in_array($k, ['url', 'citation_url', 'slug', 'icon', 'color', 'verdict'], true)) $texts[] = $v;
    });
    $all = implode("\n", $texts);
    if (str_contains($all, '—') || str_contains($all, '–')) $issues[] = 'em/en dash';
    if (preg_match('~\s--\s|\w--\w~', $all)) $issues[] = 'double hyphen';
    if (str_contains($all, '!')) $issues[] = 'exclamation point';
    if (preg_match('~₱|\bPHP\s?\d|\d[\d,]*\s*(pesos?|php)\b|\bP\d{2,}~i', $all, $m)) $issues[] = 'price: ' . $m[0];
    foreach ($banned as $b) if (preg_match('~\b' . preg_quote($b, '~') . '~i', $all)) $issues[] = "banned: $b";
    return $issues;
};
$words = function (array $e): int {
    $t = '';
    foreach (['place_intro', 'why_go', 'what_unique', 'tip'] as $k) $t .= ' ' . ($e[$k] ?? '');
    $t .= ' ' . ($e['history']['body'] ?? '');
    foreach ($e['key_events'] ?? [] as $k) $t .= ' ' . ($k['name'] ?? '') . ' ' . ($k['blurb'] ?? '');
    foreach ($e['facts'] ?? [] as $f) $t .= ' ' . ($f['big'] ?? '') . ' ' . ($f['detail'] ?? '');
    return str_word_count(strip_tags($t));
};

$entries = [];
foreach ($files as $f) {
    $data = json_decode((string) file_get_contents($f), true);
    if (!is_array($data)) { echo "BAD JSON: $f (" . json_last_error_msg() . ")\n"; exit(1); }
    foreach ($data as $e) $entries[] = $e;
}

$seeder = new Database\Seeders\ApplyResearchedFiestaContentSeeder();
$backup = ['fiestas' => [], 'blocks' => []];
$plan = [];
$fixCols = ['name', 'h1', 'city_or_town', 'province', 'month', 'date_label', 'summary'];
foreach ($entries as $e) {
    $slug = (string) ($e['slug'] ?? '');
    $row = DB::table('rg_fiestas')->where('slug', $slug)->first();
    if (!$row) { echo "?? $slug: no rg_fiestas row\n"; continue; }
    $verdict = $e['verdict'] ?? 'ok';
    if ($verdict === 'drop') {
        echo "DROP $slug: " . ($e['fix_reason'] ?? '') . "\n";
        $plan[] = ['drop', $row, $e];
        continue;
    }
    $issues = $lint($e);
    $srcs = count(array_filter((array) ($e['sources'] ?? []), fn ($s) => !empty($s['url'])));
    if ($srcs < 2) $issues[] = "only $srcs source(s)";
    $fix = array_intersect_key((array) ($e['fix'] ?? []), array_flip($fixCols));
    echo ($issues && !$force ? 'SKIP ' : strtoupper($verdict) . '   ') . "$slug: " . $words($e) . " words, $srcs sources"
        . ($fix ? ', fix ' . json_encode($fix, JSON_UNESCAPED_UNICODE) : '') . ($issues ? '  [' . implode('; ', $issues) . ']' : '') . "\n";
    if ($issues && !$force) continue;
    $plan[] = ['build', $row, $e, $fix];
}

if (!$apply) { echo "\nDry run: " . count($plan) . " to apply. Add --apply.\n"; exit; }

// backups first: the fiesta rows and their current blocks
foreach ($plan as $p) {
    $backup['fiestas'][] = (array) $p[1];
    foreach (DB::table('rg_content_blocks')->where('owner_type', 'fiesta')->where('owner_id', $p[1]->id)->get() as $b) $backup['blocks'][] = (array) $b;
}
$dir = storage_path('app/content-backups');
if (!is_dir($dir)) mkdir($dir, 0775, true);
$bf = $dir . '/fiesta-research-' . date('Ymd-His') . '.json';
file_put_contents($bf, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

$jsonFile = database_path('data/researched_fiestas.json');
$store = json_decode((string) file_get_contents($jsonFile), true) ?: [];
$bySlug = [];
foreach ($store as $i => $s) $bySlug[$s['slug'] ?? ''] = $i;

$n = ['build' => 0, 'drop' => 0];
foreach ($plan as $p) {
    [$kind, $row, $e] = $p;
    if ($kind === 'drop') {
        DB::table('rg_fiestas')->where('id', $row->id)->update(['is_published' => 0, 'updated_at' => now()]);
        $n['drop']++;
        continue;
    }
    $fix = $p[3];
    if ($fix) {
        if (array_key_exists('month', $fix)) $fix['month'] = $fix['month'] === null || $fix['month'] === '' ? null : (int) $fix['month'];
        // a renamed fiesta whose H1 was just its old name gets the new name as its H1 too
        if (isset($fix['name']) && !isset($fix['h1']) && (trim((string) $row->h1) === '' || trim((string) $row->h1) === trim((string) $row->name))) $fix['h1'] = $fix['name'];
        DB::table('rg_fiestas')->where('id', $row->id)->update($fix + ['updated_at' => now()]);
    }
    $seeder->applyEntry($e);
    DB::table('rg_fiestas')->where('id', $row->id)->update(['updated_at' => now()]);
    // keep the researched entry with the others (without the review-only fields)
    $keep = array_diff_key($e, array_flip(['verdict', 'fix', 'fix_reason', 'notes']));
    if (isset($bySlug[$keep['slug']])) $store[$bySlug[$keep['slug']]] = $keep; else { $store[] = $keep; $bySlug[$keep['slug']] = count($store) - 1; }
    $n['build']++;
}
// the file's own format (pretty, unescaped unicode, no final newline), so the diff shows only the new entries
file_put_contents($jsonFile, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
Cache::forget('fiesta-list-by-region');
Cache::flush();
echo "\nBuilt {$n['build']}, unpublished {$n['drop']}. Backup: $bf\n";
