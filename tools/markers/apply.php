<?php
/**
 * Applies researched marker write-ups (brief: MARKERS.md) to database/data/markers/written/{qid}.json
 * and marks the research queue (queue.json): `ok` -> written, `skip` -> skipped, `defer` -> pending.
 *
 *   php tools/markers/apply.php out-1.json [out-2.json ...] [--apply]
 *
 * Dry run by default: lists what would be written and every entry the lint holds back. An entry is
 * held back (and left as it is in the queue) when it breaks the house style: em or en dashes, double
 * hyphens, exclamation points, prices, banned words, a summary outside 100 to 160 characters, fewer
 * than two sections or 180 words, no English translation of a non-English inscription, fewer than
 * two sources besides Wikidata. Run `php artisan rg:content-dates` after an --apply.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = in_array('--apply', $argv, true);
$files = array_values(array_filter(array_slice($argv, 1), fn ($a) => !str_starts_with($a, '--')));
if (!$files) { fwrite(STDERR, "usage: php tools/markers/apply.php FILE... [--apply]\n"); exit(1); }

$dir = database_path('data/markers');
$qf = __DIR__ . '/queue.json';
$queue = json_decode((string) file_get_contents($qf), true) ?: [];
$all = [];
foreach (glob("$dir/provinces/*.json") as $f) foreach (json_decode((string) file_get_contents($f), true) as $qid => $m) $all[$qid] = $m;

const BANNED = ['delve', 'tapestry', 'vibrant', 'bustling', 'nestled', 'embark', 'unveil', 'unlock', 'elevate', 'realm',
    'breathtaking', 'plethora', 'myriad', 'robust', 'seamless', 'leverage', 'dive into', 'hidden gem', 'must-visit',
    'must-try', 'testament to', 'rich history', 'steeped in', 'in conclusion', 'whether you'];

function words(string $t): int
{
    return count(preg_split('~\s+~u', trim($t), -1, PREG_SPLIT_NO_EMPTY));
}
function lint(string $field, string $t): array
{
    $bad = [];
    if (preg_match('~[\x{2013}\x{2014}]|--~u', $t)) $bad[] = "$field: long dash";
    if (str_contains($t, '!')) $bad[] = "$field: exclamation point";
    if (preg_match('~₱|\bPHP\s?\d|\bpesos?\b|\bP\d[\d,]*(\.\d\d)?\b~u', $t)) $bad[] = "$field: price";
    $low = mb_strtolower(preg_replace('~\brobusta\b~i', '', $t));
    foreach (BANNED as $w) if (preg_match('~\b' . preg_quote($w, '~') . '~u', $low)) $bad[] = "$field: \"$w\"";
    return $bad;
}

$out = ['written' => 0, 'skipped' => 0, 'deferred' => 0, 'held' => 0];
$seen = [];
foreach ($files as $file) {
    $entries = json_decode((string) file_get_contents($file), true);
    if (!is_array($entries)) { fwrite(STDERR, "$file: not a JSON array\n"); continue; }
    foreach ($entries as $e) {
        $qid = (string) ($e['qid'] ?? '');
        $m = $all[$qid] ?? null;
        if (!$m) { echo "  ?? $qid: not a marker\n"; $out['held']++; continue; }
        if (isset($seen[$qid])) { echo "  !! $qid: twice in this run, the first is kept\n"; continue; }
        $seen[$qid] = true;
        $verdict = (string) ($e['verdict'] ?? '');
        $label = "$qid {$m['name']} ({$m['province']})";

        if ($verdict === 'skip') {
            echo "  skip  $label: " . ($e['reason'] ?? 'no reason') . "\n";
            if ($apply && isset($queue[$qid])) { $queue[$qid]['status'] = 'skipped'; $queue[$qid]['reason'] = (string) ($e['reason'] ?? ''); unset($queue[$qid]['batch']); }
            $out['skipped']++;
            continue;
        }
        if ($verdict === 'defer') {
            echo "  defer $label\n";
            if ($apply && isset($queue[$qid])) { $queue[$qid]['status'] = 'pending'; unset($queue[$qid]['batch']); }
            $out['deferred']++;
            continue;
        }
        if ($verdict !== 'ok') { echo "  ?? $label: verdict \"$verdict\"\n"; $out['held']++; continue; }

        $s = fn ($k) => trim((string) ($e[$k] ?? ''));
        $sections = array_values(array_filter(array_map(fn ($x) => ['heading' => trim((string) ($x['heading'] ?? '')), 'body' => trim((string) ($x['body'] ?? ''))], (array) ($e['sections'] ?? [])), fn ($x) => $x['body'] !== ''));
        $sources = array_values(array_unique(array_filter(array_map('trim', (array) ($e['sources'] ?? [])), fn ($u) => preg_match('~^https?://~', $u))));
        $realSources = array_filter($sources, fn ($u) => !preg_match('~wikidata\.org~i', $u));
        $bad = [];
        foreach (['title_en', 'summary', 'translation', 'visit'] as $k) $bad = array_merge($bad, lint($k, $s($k)));
        foreach ($sections as $i => $x) $bad = array_merge($bad, lint('section ' . ($i + 1), $x['heading'] . "\n" . $x['body']));
        if ($s('title_en') === '' || mb_strlen($s('title_en')) > 90 || preg_match('~historical marker~i', $s('title_en'))) $bad[] = 'title_en: missing, too long or says "historical marker"';
        $sl = mb_strlen($s('summary'));
        if ($sl < 100 || $sl > 160) $bad[] = "summary: $sl characters";
        $wc = array_sum(array_map(fn ($x) => words($x['body']), $sections));
        if (count($sections) < 2 || count($sections) > 4) $bad[] = count($sections) . ' sections';
        if ($wc < 180) $bad[] = "sections: $wc words";
        $lang = $m['inscriptions'][0]['lang'] ?? 'en';
        if ($m['inscriptions'] && $lang !== 'en' && $s('translation') === '') $bad[] = 'no translation of the ' . ($m['inscriptions'][0]['language'] ?? $lang) . ' inscription';
        if (count($realSources) < 2) $bad[] = count($realSources) . ' sources besides Wikidata';
        if ($bad) { echo "  HELD  $label: " . implode('; ', array_unique($bad)) . "\n"; $out['held']++; continue; }

        $doc = [
            'qid' => $qid,
            'verdict' => 'ok',
            'title_en' => $s('title_en'),
            'summary' => $s('summary'),
            'translation' => $lang !== 'en' ? $s('translation') : '',
            'sections' => $sections,
            'visit' => $s('visit'),
            'sources' => array_values($realSources),
            'checked' => date('F Y'),
        ];
        if ($doc['translation'] === '') unset($doc['translation']);
        if ($doc['visit'] === '') unset($doc['visit']);
        echo "  ok    $label: \"{$doc['title_en']}\", $wc words, " . count($realSources) . " sources\n";
        if ($apply) {
            @mkdir("$dir/written", 0775, true);
            $f = "$dir/written/$qid.json";
            // keep the month it was first checked when a page is rewritten
            if (is_file($f)) { $old = json_decode((string) file_get_contents($f), true); if (!empty($old['checked'])) $doc['first_checked'] = $old['first_checked'] ?? $old['checked']; }
            file_put_contents($f, json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
            if (isset($queue[$qid])) { $queue[$qid]['status'] = 'written'; unset($queue[$qid]['batch'], $queue[$qid]['reason']); }
        }
        $out['written']++;
    }
}
if ($apply) {
    uasort($queue, fn ($a, $b) => $a['rank'] <=> $b['rank']);
    file_put_contents($qf, json_encode($queue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}
echo json_encode($out) . ($apply ? '' : ' (dry run, --apply to write)') . "\n";
