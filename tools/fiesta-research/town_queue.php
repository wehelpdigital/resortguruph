<?php
/**
 * Builds and reports the town-by-town festival queue: every named festival in the town research
 * data (tools/destination-research/data/*.json, "festivals") that has no fiesta page yet, with the
 * town's own sources (usually the municipal website) as the starting point for research.
 *
 *   php tools/fiesta-research/town_queue.php            report (counts per status and province)
 *   php tools/fiesta-research/town_queue.php --build    add new festivals to town_queue.json
 *                                                       (keeps the status of the ones already there)
 *   php tools/fiesta-research/town_queue.php --next=N [--out=file.json]
 *                                                       the next N pending festivals, town by town
 *                                                       (towns with a published guide first)
 *
 * Statuses: pending, written (a fiesta page was built, see "slug"), skipped (see "reason": could not
 * be confirmed, too little to write, or the same festival as an existing page).
 * Plain patron-saint feasts, foundation days and Holy Week rites are not queued: only festivals
 * with a name of their own ("Pinangat Festival", "Kaamulan").
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$queueFile = __DIR__ . '/town_queue.json';
$queue = is_file($queueFile) ? (json_decode((string) file_get_contents($queueFile), true) ?: []) : [];
$opt = [];
foreach (array_slice($argv, 1) as $a) if (preg_match('~^--([a-z]+)(?:=(.*))?$~', $a, $m)) $opt[$m[1]] = $m[2] ?? true;

$provName = require __DIR__ . '/../destination-research/province_name.php';
$norm = fn ($s) => trim(preg_replace('~\s+~', ' ', preg_replace('~[^a-z0-9 ]+~', ' ', strtolower(Str::ascii((string) $s)))));
$stop = ['river', 'festival', 'festivals', 'fiesta', 'feast', 'of', 'the', 'sa', 'ng', 'de', 'del', 'annual', 'town', 'city', 'and', 'grand', 'municipal', 'provincial', 'day', 'days'];
$words = function (string $s) use ($norm, $stop): array {
    return array_values(array_diff(explode(' ', $norm(preg_replace('~\(.*?\)~', '', $s))), $stop, ['']));
};

if (isset($opt['build'])) {
    $pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')->where('k.notes', 'town-research')->where('p.is_published', 1)->pluck('p.h1');
    $guide = [];
    foreach ($pages as $h1) if (preg_match('~^Tourist Spots in (.+), (.+)$~', $h1, $m)) $guide[$norm($m[1]) . '|' . $norm($m[2])] = true;
    $fiestas = DB::table('rg_fiestas')->get(['slug', 'name', 'city_or_town', 'province']);
    $have = [];
    foreach ($queue as $q) $have[$q['id']] = true;
    $added = 0;
    foreach (glob(__DIR__ . '/../destination-research/data/*.json') as $file) {
        foreach (json_decode((string) file_get_contents($file), true) ?: [] as $t) {
            if (empty($t['town']) || empty($t['festivals'])) continue;
            $prov = $provName($t['province']);
            $display = preg_replace('~^City of (.+)$~', '$1 City', $t['town']);
            $hasGuide = false;
            foreach ([$t['town'], $display, preg_replace('~ City$~', '', $display), preg_replace('~\s*\(.*?\)~', '', $t['town'])] as $c) if (isset($guide[$norm($c) . '|' . $norm($prov)])) $hasGuide = true;
            foreach ($t['festivals'] as $fe) {
                $name = trim((string) ($fe['name'] ?? ''));
                if ($name === '') continue;
                // a festival with a name of its own, not a feast day, foundation day or Holy Week rite
                if (!preg_match('~festival|fiesta~i', $name)) continue;
                // "San Vicente Ferrer Fiesta", "Hanopol Santo Niño Fiesta": a patron saint's feast
                if (!preg_match('~festival~i', $name) && preg_match('~\b(san|santo|santa|sto|sta|st|senor|señor|nuestra|our lady|virgen|holy|ni(n|ñ)o|saint)\b~iu', $name)) continue;
                if (preg_match('~^(town|city|feast|fiesta|municipal|patronal|annual)\b|feast of|town fiesta|city fiesta|patron|holy week|semana santa|christmas|araw ng|foundation day|charter day|founding|anniversary~i', $name)) continue;
                $id = Str::slug($prov . ' ' . $t['town'] . ' ' . $name);
                if (isset($have[$id])) continue;
                // the same festival as a page we already have: same province and a shared distinctive word
                $dup = null;
                $w = $words($name);
                foreach ($fiestas as $f) {
                    if ($norm($f->province) !== $norm($prov)) continue;
                    $fw = $words((string) $f->name);
                    $townW = $words((string) $t['town']);
                    $shared = array_diff(array_intersect($w, $fw), $townW, $words($prov));
                    if ($shared) { $dup = $f->slug; break; }
                }
                $queue[] = [
                    'id' => $id, 'status' => $dup ? 'skipped' : 'pending', 'reason' => $dup ? "same as /fiestas/$dup" : '',
                    'guide' => $hasGuide, 'psgc' => (string) ($t['psgc'] ?? ''), 'province' => $prov, 'town' => $t['town'],
                    'name' => $name, 'when' => (string) ($fe['when'] ?? ''), 'desc' => (string) ($fe['desc'] ?? ''),
                    'town_sources' => array_values(array_filter((array) ($t['sources'] ?? []), 'is_string')),
                ];
                $have[$id] = true;
                $added++;
            }
        }
    }
    file_put_contents($queueFile, json_encode($queue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    echo "Added $added.\n";
}

if (isset($opt['next'])) {
    $n = max(1, (int) $opt['next']);
    $pending = array_values(array_filter($queue, fn ($q) => $q['status'] === 'pending'));
    usort($pending, fn ($a, $b) => [$b['guide'], $a['province'], $a['town']] <=> [$a['guide'], $b['province'], $b['town']]);
    $pick = array_slice($pending, 0, $n);
    $json = json_encode($pick, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!empty($opt['out'])) { file_put_contents($opt['out'], $json); echo count($pick) . " written to {$opt['out']}\n"; } else echo $json, "\n";
    exit;
}

$by = [];
foreach ($queue as $q) $by[$q['status']] = ($by[$q['status']] ?? 0) + 1;
echo 'Queue: ' . count($queue) . ' festivals; ' . json_encode($by) . "\n";
$prov = [];
foreach ($queue as $q) if ($q['status'] === 'pending') $prov[$q['province']][$q['guide'] ? 'guide' : 'other'] = ($prov[$q['province']][$q['guide'] ? 'guide' : 'other'] ?? 0) + 1;
ksort($prov);
foreach ($prov as $p => $c) printf("%-22s pending: %3d in guide towns, %3d in other towns\n", $p, $c['guide'] ?? 0, $c['other'] ?? 0);
