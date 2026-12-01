<?php
/**
 * Merges researched additions ([{psgc, town, province, spots: [...], sources: [...]}], e.g. spots
 * confirmed from the OpenStreetMap leads) into the town entries in data/*.json, matched by PSGC
 * code. Spots whose name is already there are skipped; sources are appended.
 *
 *   php tools/destination-research/add_spots.php <additions.json> [--apply]
 */
$file = $argv[1] ?? exit("usage: add_spots.php <additions.json> [--apply]\n");
$apply = in_array('--apply', $argv, true);
$adds = [];
foreach (json_decode(file_get_contents($file), true) as $a) $adds[$a['psgc']] = $a;
$key = fn (string $s) => trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower($s)));
$added = 0;
foreach (glob(__DIR__ . '/data/*.json') as $df) {
    if (str_starts_with(basename($df), 'additions-')) continue;
    $data = json_decode(file_get_contents($df), true);
    $changed = false;
    foreach ($data as &$t) {
        if (empty($t['town']) || !isset($adds[$t['psgc'] ?? ''])) continue;
        $have = array_map(fn ($s) => $key($s['name']), $t['spots'] ?? []);
        foreach ($adds[$t['psgc']]['spots'] as $s) {
            if (in_array($key($s['name']), $have, true)) continue;
            $t['spots'][] = $s;
            $have[] = $key($s['name']);
            echo "  + {$t['town']}: {$s['name']}\n";
            $added++;
            $changed = true;
        }
        $t['sources'] = array_values(array_unique(array_merge($t['sources'] ?? [], $adds[$t['psgc']]['sources'] ?? [])));
        $t['thin'] = ($t['thin'] ?? false) && count($t['spots']) < 3;
    }
    unset($t);
    // 2-space indent, like the files the researchers write
    $json = preg_replace_callback('~^( +)~m', fn ($m) => str_repeat(' ', intdiv(strlen($m[1]), 2)), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if ($changed && $apply) file_put_contents($df, $json . "\n");
}
echo "$added spots " . ($apply ? 'added' : 'to add (dry run, --apply writes)') . "\n";
