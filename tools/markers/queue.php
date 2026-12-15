<?php
/**
 * The research queue of the historical marker pages (brief: MARKERS.md).
 *
 *   php tools/markers/queue.php --build            add markers that are not in the queue yet (keeps statuses)
 *   php tools/markers/queue.php --next=N --out=F   hand out the next N pending markers as a batch file
 *                                                  (marks them "out"; --per-province=K spreads a batch)
 *   php tools/markers/queue.php --release=F        put the markers of a batch file back to pending
 *   php tools/markers/queue.php                    counts
 *
 * Order: markers whose subject has an English Wikipedia article and a photo first, then by how many
 * markers their province has (the places most visitors look for), then by name.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = database_path('data/markers');
$qf = __DIR__ . '/queue.json';
$queue = is_file($qf) ? (json_decode((string) file_get_contents($qf), true) ?: []) : [];
$opt = [];
foreach (array_slice($argv, 1) as $a) if (preg_match('~^--([a-z-]+)(?:=(.*))?$~', $a, $m)) $opt[$m[1]] = $m[2] ?? true;

$all = [];
foreach (glob("$dir/provinces/*.json") as $f) foreach (json_decode((string) file_get_contents($f), true) as $qid => $m) $all[$qid] = $m;
$index = json_decode((string) file_get_contents("$dir/index.json"), true);
$provCount = array_map(fn ($p) => $p['count'], $index['provinces']);
$save = function () use (&$queue, $qf) {
    uasort($queue, fn ($a, $b) => $a['rank'] <=> $b['rank']);
    file_put_contents($qf, json_encode($queue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
};

if (isset($opt['build'])) {
    $score = [];
    foreach ($all as $qid => $m) {
        $wiki = (bool) array_filter($m['commemorates'], fn ($c) => !empty($c['wiki']));
        $score[$qid] = [($wiki ? 0 : 2) + ($m['photo'] ? 0 : 1) + ($m['inscriptions'] ? 0 : 4), -($provCount[$m['province']] ?? 0), $m['name']];
    }
    uasort($score, fn ($a, $b) => $a <=> $b);
    $rank = 0; $added = 0;
    foreach ($score as $qid => $s) {
        $rank++;
        if (isset($queue[$qid])) { $queue[$qid]['rank'] = $rank; continue; }
        $queue[$qid] = ['rank' => $rank, 'status' => 'pending', 'name' => $all[$qid]['name'], 'province' => $all[$qid]['province']];
        $added++;
    }
    $save();
    echo "$added added\n";
}

if (isset($opt['release'])) {
    $b = json_decode((string) file_get_contents($opt['release']), true) ?: [];
    $n = 0;
    foreach ($b as $e) if (($queue[$e['qid']]['status'] ?? '') === 'out') { $queue[$e['qid']]['status'] = 'pending'; unset($queue[$e['qid']]['batch']); $n++; }
    $save();
    echo "$n released\n";
}

if (isset($opt['next'], $opt['out'])) {
    $n = (int) $opt['next'];
    $per = (int) ($opt['per-province'] ?? 0);
    $batch = []; $perProv = [];
    foreach ($queue as $qid => $q) {
        if ($q['status'] !== 'pending' || !isset($all[$qid])) continue;
        if ($per && ($perProv[$q['province']] ?? 0) >= $per) continue;
        $m = $all[$qid];
        $batch[] = [
            'qid' => $qid,
            'name' => $m['name'],
            'titles' => $m['titles'],
            'town' => $m['town'],
            'province' => $m['province_name'],
            'place' => $m['place'],
            'street' => $m['street'],
            'date' => $m['date'],
            'inscriptions' => $m['inscriptions'],
            'commemorates' => $m['commemorates'],
            'wikidata' => 'https://www.wikidata.org/wiki/' . $qid,
        ];
        $perProv[$q['province']] = ($perProv[$q['province']] ?? 0) + 1;
        $queue[$qid]['status'] = 'out';
        $queue[$qid]['batch'] = basename($opt['out']);
        if (count($batch) >= $n) break;
    }
    file_put_contents($opt['out'], json_encode($batch, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    $save();
    echo count($batch) . " markers in {$opt['out']}\n";
}

$c = array_count_values(array_column($queue, 'status'));
ksort($c);
echo json_encode($c) . "\n";
