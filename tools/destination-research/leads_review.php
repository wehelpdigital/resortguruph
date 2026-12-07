<?php
/**
 * From commons_leads.php output to photo review, without more Commons API requests.
 *
 *   php tools/destination-research/leads_review.php additions <leads.json> <out-additions.json>
 *       Researched spots that a Commons subcategory matched (`spot_photos`) as an additions file for
 *       add_spots.php, which gives each spot that `commons_category` (the best name match, then the
 *       most photos).
 *
 *   php tools/destination-research/leads_review.php review <leads.json> <outDir> <first-id>
 *       Every spot in data/*.json with a `commons_category` and no checked photo, whose category the
 *       leads file has candidates for, becomes a photo subject (<outDir>/subjects.json, the
 *       photo_subjects.php format) with its candidates in <outDir>/cand/cand-leads.jsonl (thumbnails
 *       downloaded), ready for image-audit/subject_sheets.php, sheet_titles.php and apply_subjects.php.
 */
[$_, $mode, $leadsFile, $out] = $argv + [null, null, null, null];
if (!in_array($mode, ['additions', 'review'], true) || !$leadsFile || !$out) exit("usage: leads_review.php additions|review <leads.json> <out> [first-id]\n");
$leads = json_decode(file_get_contents($leadsFile), true);
$words = fn (string $s) => array_values(array_diff(preg_split('~[^a-z0-9]+~', strtolower(strtr($s, ['ñ' => 'n', 'Ñ' => 'n'])), -1, PREG_SPLIT_NO_EMPTY),
    ['the', 'of', 'and', 'in', 'de', 'la', 'del', 'st', 'sts', 'saint', 'saints', 'parish', 'church', 'san', 'santa', 'sto', 'santo']));

if ($mode === 'additions') {
    $adds = []; $n = 0;
    foreach ($leads as $t) {
        $best = [];
        foreach ($t['spot_photos'] ?? [] as $sp) {
            $score = count(array_intersect($words($sp['spot']), $words($sp['category']))) * 100 + min(99, (int) $sp['photos']);
            if (!isset($best[$sp['spot']]) || $score > $best[$sp['spot']][0]) $best[$sp['spot']] = [$score, $sp['category']];
        }
        if (!$best) continue;
        $spots = [];
        foreach ($best as $name => [, $cat]) { $spots[] = ['name' => $name, 'commons_category' => $cat]; $n++; }
        $adds[] = ['psgc' => $t['psgc'], 'town' => $t['town'], 'province' => $t['province'], 'spots' => $spots, 'sources' => []];
    }
    file_put_contents($out, json_encode($adds, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    exit(count($adds) . " towns, $n spots with a category -> $out\n");
}

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;
use Illuminate\Support\Str;

$id = (int) ($argv[4] ?? 900000);
@mkdir("$out/cand/thumbs", 0777, true);
// candidates by town and category (a lead or a spot photo)
$byCat = [];
foreach ($leads as $t) foreach (array_merge($t['leads'] ?? [], $t['spot_photos'] ?? []) as $l) {
    if (!empty($l['candidates'])) $byCat[$t['province'] . '|' . $t['town']][$l['category']] = $l['candidates'];
}
$ctx = stream_context_create(['http' => ['header' => "User-Agent: image-audit-script/1.0 (generic client)\r\n", 'timeout' => 40, 'ignore_errors' => true]]);
$subjects = []; $lines = []; $seen = [];
foreach (glob(__DIR__ . '/data/*.json') as $f) {
    if (str_starts_with(basename($f), 'additions-')) continue;
    foreach ((array) json_decode(file_get_contents($f), true) as $t) {
        if (empty($t['town'])) continue;
        $town = $t['town']; $prov = $t['province'];
        $cats = $byCat[$prov . '|' . $town] ?? null;
        if (!$cats) continue;
        $page = '/tourist-spots-in-' . Str::slug((strcasecmp($town, $prov) === 0 ? "$town Town" : $town) . ' ' . $prov);
        foreach ($t['spots'] ?? [] as $s) {
            $cat = (string) ($s['commons_category'] ?? '');
            if ($cat === '' || empty($cats[$cat]) || GuideHtml::subjectPhoto('place', $s['name'], $town) !== '') continue;
            $key = GuideHtml::nameKey($s['name']) . '|' . GuideHtml::nameKey($town);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $list = [];
            foreach (array_slice($cats[$cat], 0, 4) as $x) {
                $tf = "$out/cand/thumbs/" . md5($x['thumb']) . '.jpg';
                if (!is_file($tf)) {
                    $d = @file_get_contents($x['thumb'], false, $ctx);
                    $ok = $d !== false && str_contains(implode(' ', $http_response_header ?? []), ' 200');
                    if ($ok) file_put_contents($tf, $d);
                    usleep(300000);
                }
                $x['thumb_file'] = is_file($tf) ? $tf : '';
                $list[] = $x;
            }
            $subjects[] = ['id' => $id, 'kind' => 'place', 'name' => $s['name'], 'place' => $town, 'province' => $prov, 'cluster' => '', 'uses' => 1, 'pages' => [$page],
                'current' => '', 'desc' => $s['desc'] ?? '', 'query' => $s['photo_query'] ?? ($s['name'] . ' ' . $town), 'alt_query' => $s['name'] . ' ' . $prov, 'local' => [],
                'commons_category' => $cat];
            $lines[] = json_encode(['id' => $id, 'candidates' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            fwrite(STDERR, "#$id {$s['name']} ($town): " . count(array_filter(array_column($list, 'thumb_file'))) . " thumbs\n");
            $id++;
        }
    }
}
file_put_contents("$out/subjects.json", json_encode($subjects, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
file_put_contents("$out/cand/cand-leads.jsonl", $lines ? implode("\n", $lines) . "\n" : '');
echo count($subjects) . " subjects -> $out/subjects.json, ids up to " . ($id - 1) . "\n";
