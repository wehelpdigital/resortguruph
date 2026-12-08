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
 * New festivals from the town queue (tools/fiesta-research/town_queue.json, brief TOWN_FESTIVALS.md)
 * carry their queue `id` and the page fields (slug, name, city_or_town, province, month, date_label,
 * summary):
 *   verdict "ok"    create the fiesta (or republish an unpublished row with that slug, correcting
 *                   its place) and build the page blocks; the queue item becomes "written"
 *   verdict "skip"  not written; the queue item becomes "skipped" with the reason
 *   verdict "defer" not researched yet (search limit, time): the queue item stays pending
 * Their `leads` (other named festivals on the town's website) are added to the queue as pending.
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
    // Prefix match catches inflections ("unveiled"); "Robusta" (the coffee) is not "robust".
    foreach ($banned as $b) if (preg_match('~\b' . preg_quote($b, '~') . ($b === 'robust' ? '(?!a\b)' : '') . '~i', $all)) $issues[] = "banned: $b";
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

// the fiesta list groups pages by these clusters (RgFiesta::REGION_LABELS); the rest is Mindanao
$regionOf = function (string $province): string {
    $map = [
        'north-luzon' => ['Abra', 'Apayao', 'Batanes', 'Benguet', 'Cagayan', 'Ifugao', 'Ilocos Norte', 'Ilocos Sur', 'Isabela', 'Kalinga', 'La Union', 'Mountain Province', 'Nueva Vizcaya', 'Pangasinan', 'Quirino'],
        'central-luzon' => ['Aurora', 'Bataan', 'Bulacan', 'Nueva Ecija', 'Pampanga', 'Tarlac', 'Zambales'],
        'metro-manila' => ['Metro Manila'],
        'south-luzon' => ['Batangas', 'Cavite', 'Laguna', 'Quezon', 'Rizal'],
        'bicol' => ['Albay', 'Camarines Norte', 'Camarines Sur', 'Catanduanes', 'Masbate', 'Sorsogon'],
        'palawan' => ['Palawan', 'Occidental Mindoro', 'Oriental Mindoro', 'Romblon'],
        'marinduque' => ['Marinduque'],
        'visayas' => ['Aklan', 'Antique', 'Biliran', 'Bohol', 'Capiz', 'Cebu', 'Eastern Samar', 'Guimaras', 'Iloilo', 'Leyte', 'Negros Occidental', 'Negros Oriental', 'Northern Samar', 'Samar', 'Siquijor', 'Southern Leyte'],
    ];
    foreach ($map as $cluster => $provinces) if (in_array(trim($province), $provinces, true)) return $cluster;
    return 'mindanao';
};
$queueFile = __DIR__ . '/town_queue.json';
$queue = is_file($queueFile) ? (json_decode((string) file_get_contents($queueFile), true) ?: []) : [];
$queueAt = [];
foreach ($queue as $i => $q) $queueAt[$q['id']] = $i;
$newCols = ['slug', 'name', 'city_or_town', 'province', 'date_label', 'summary'];
$slugSeen = [];

foreach ($entries as $e) {
    // a new festival from the town queue
    if (isset($e['id'])) {
        $id = (string) $e['id'];
        if (!isset($queueAt[$id])) { echo "?? $id: not in the town queue\n"; continue; }
        // not researched yet (the researcher ran out of searches or time): stays pending
        if (($e['verdict'] ?? '') === 'defer') { echo "DEFER $id\n"; continue; }
        if (isset($slugSeen[$e['slug'] ?? '']) && ($e['verdict'] ?? '') === 'ok') { echo "HOLD  {$e['slug']}: the same slug twice in this run ({$slugSeen[$e['slug']]})\n"; continue; }
        if (($e['verdict'] ?? '') === 'ok') $slugSeen[$e['slug'] ?? ''] = $id;
        if (($e['verdict'] ?? '') !== 'ok') {
            echo "SKIP  $id: " . ($e['reason'] ?? '') . "\n";
            $plan[] = ['skip', null, $e];
            continue;
        }
        $missing = array_filter($newCols, fn ($c) => trim((string) ($e[$c] ?? '')) === '');
        $slug = (string) ($e['slug'] ?? '');
        $issues = $lint($e);
        if ($missing) $issues[] = 'missing ' . implode(', ', $missing);
        if (!preg_match('~^[a-z0-9]+(-[a-z0-9]+)*$~', $slug)) $issues[] = "bad slug '$slug'";
        $len = mb_strlen(trim((string) ($e['summary'] ?? '')));
        if ($len < 90 || $len > 160) $issues[] = "summary is $len characters";
        // column sizes in rg_fiestas
        foreach (['date_label' => 120, 'city_or_town' => 100, 'province' => 100, 'name' => 200, 'slug' => 200] as $c => $max) {
            if (mb_strlen(trim((string) ($e[$c] ?? ''))) > $max) $issues[] = "$c is longer than $max characters";
        }
        if (array_key_exists('month', $e) && $e['month'] !== null && !(is_int($e['month']) && $e['month'] >= 1 && $e['month'] <= 12)) $issues[] = 'bad month';
        $srcs = count(array_filter((array) ($e['sources'] ?? []), fn ($s) => !empty($s['url'])));
        if ($srcs < 2) $issues[] = "only $srcs source(s)";
        $w = $words($e);
        if ($w < 380) $issues[] = "only $w words";
        $row = $slug !== '' ? DB::table('rg_fiestas')->where('slug', $slug)->first() : null;
        if ($row && $row->is_published) $issues[] = "slug $slug is a published page";
        $kind = $row ? 'republish' : 'create';
        echo ($issues && !$force ? 'HOLD ' : strtoupper($kind) . ' ') . "$slug ({$e['city_or_town']}, {$e['province']}): $w words, $srcs sources" . ($issues ? '  [' . implode('; ', $issues) . ']' : '') . "\n";
        if ($issues && !$force) continue;
        $plan[] = [$kind, $row, $e];
        continue;
    }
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
    if (!$p[1]) continue; // new festival or skipped queue item: nothing to back up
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

$n = ['build' => 0, 'drop' => 0, 'create' => 0, 'republish' => 0, 'skip' => 0, 'leads' => 0];
$queueKeys = ['id', 'verdict', 'reason', 'leads', 'notes', 'photo_query'];
DB::beginTransaction();
try {
foreach ($plan as $p) {
    [$kind, $row, $e] = $p;
    if (in_array($kind, ['skip', 'create', 'republish'], true)) {
        $qi = $queueAt[$e['id']];
        // other named festivals the town's website lists: queued for a later round
        foreach ((array) ($e['leads'] ?? []) as $lead) {
            $lname = trim((string) ($lead['name'] ?? ''));
            if ($lname === '') continue;
            $lid = Illuminate\Support\Str::slug($queue[$qi]['province'] . ' ' . $queue[$qi]['town'] . ' ' . $lname);
            if (isset($queueAt[$lid])) continue;
            // the same festival already queued under its own town in this province
            $lkey = Illuminate\Support\Str::slug(preg_replace('~\s*\(.*?\)~', '', $lname));
            foreach ($queue as $other) {
                if ($other['province'] === $queue[$qi]['province'] && Illuminate\Support\Str::slug(preg_replace('~\s*\(.*?\)~', '', $other['name'])) === $lkey) continue 2;
            }
            $queue[] = array_merge($queue[$qi], ['id' => $lid, 'status' => 'pending', 'reason' => '', 'name' => $lname, 'when' => (string) ($lead['when'] ?? ''),
                'desc' => '', 'lead_url' => (string) ($lead['url'] ?? ''), 'slug' => null]);
            $queueAt[$lid] = count($queue) - 1;
            $n['leads']++;
        }
        if ($kind === 'skip') {
            $queue[$qi]['status'] = 'skipped';
            $queue[$qi]['reason'] = (string) ($e['reason'] ?? '');
            $n['skip']++;
            continue;
        }
        $cols = [
            'name' => trim($e['name']), 'h1' => trim($e['name']), 'region_cluster' => $regionOf($e['province']),
            'province' => trim($e['province']), 'city_or_town' => trim($e['city_or_town']),
            'month' => isset($e['month']) && $e['month'] !== null ? (int) $e['month'] : null,
            'date_label' => trim($e['date_label']), 'summary' => trim($e['summary']), 'is_published' => 1, 'updated_at' => now(),
        ];
        if ($kind === 'create') {
            DB::table('rg_fiestas')->insert($cols + ['slug' => $e['slug'], 'published_at' => now(), 'created_at' => now()]);
        } else {
            // an unpublished listing that was wrong about its place: same slug, corrected festival
            DB::table('rg_fiestas')->where('id', $row->id)->update($cols + ['meta_title' => null, 'meta_description' => null, 'published_at' => now()]);
        }
        $seeder->applyEntry($e);
        $queue[$qi]['status'] = 'written';
        $queue[$qi]['slug'] = $e['slug'];
        $queue[$qi]['reason'] = '';
        $keep = array_diff_key($e, array_flip($queueKeys));
        if (isset($bySlug[$keep['slug']])) $store[$bySlug[$keep['slug']]] = $keep; else { $store[] = $keep; $bySlug[$keep['slug']] = count($store) - 1; }
        $n[$kind]++;
        continue;
    }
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
} catch (Throwable $t) {
    // all or nothing: the queue and the JSON store are only written after a clean run
    DB::rollBack();
    fwrite(STDERR, 'Failed, nothing written: ' . $t->getMessage() . "\n");
    exit(1);
}
DB::commit();
// the file's own format (pretty, unescaped unicode, no final newline), so the diff shows only the new entries
file_put_contents($jsonFile, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
if ($n['create'] + $n['republish'] + $n['skip'] + $n['leads'] > 0) file_put_contents($queueFile, json_encode($queue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
Cache::forget('fiesta-list-by-region');
Cache::flush();
echo "\nBuilt {$n['build']}, unpublished {$n['drop']}; new festivals: created {$n['create']}, republished {$n['republish']}, skipped {$n['skip']}, leads queued {$n['leads']}. Backup: $bf\n";
