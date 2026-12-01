<?php
// php tools/destination-research/sheet_titles.php <subjects.json> <candDir> <sheetsDir>
// Writes <sheetsDir>/titles.txt: per sheet row, the subject and each candidate's title, source,
// licence and description, so a reviewer can check what a photo claims to show.
[$_, $sfile, $cdir, $sdir] = $argv;
$subjects = [];
foreach (json_decode(file_get_contents($sfile), true) as $s) $subjects[$s['id']] = $s;
$cands = [];
foreach (glob("$cdir/cand-*.jsonl") as $f) foreach (file($f) as $l) { $r = json_decode($l, true); if ($r) $cands[$r['id']] = $r['candidates']; }
$out = '';
foreach (json_decode(file_get_contents("$sdir/sheets.json"), true) as $sheet => $rows) {
    $out .= "== $sheet\n";
    foreach ($rows as $row) {
        $s = $subjects[$row['id']] ?? ['name' => '?', 'place' => '', 'kind' => ''];
        $out .= "#{$row['id']} [{$s['kind']}] {$s['name']} -- {$s['place']}\n";
        foreach ($row['cells'] as $label => $c) {
            if (isset($c['commons'])) {
                $x = $cands[$row['id']][$c['commons']] ?? [];
                $out .= "   $label: " . ($x['title'] ?? '?') . ' | ' . ($x['license'] ?? '') . ' | ' . str_replace("\n", ' ', mb_substr((string) ($x['desc'] ?? ''), 0, 140)) . "\n";
            } else {
                $out .= "   $label: " . basename((string) $c['local']) . " (on the site)\n";
            }
        }
    }
}
file_put_contents("$sdir/titles.txt", $out);
echo strlen($out) . " bytes\n";
