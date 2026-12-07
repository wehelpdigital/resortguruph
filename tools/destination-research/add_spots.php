<?php
/**
 * Merges researched additions ([{psgc, town, province, spots: [...], sources: [...]}], e.g. spots
 * confirmed from the OpenStreetMap leads) into the town entries in data/*.json, matched by PSGC
 * code. Spots whose name is already there are not added again, but take the addition's
 * `commons_category` (the Commons category commons_leads.php found for their photo) when they have
 * none; sources are appended.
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
        $addedHere = 0;
        foreach ($adds[$t['psgc']]['spots'] as $s) {
            if (($at = array_search($key($s['name']), $have, true)) !== false) {
                if (!empty($s['commons_category']) && empty($t['spots'][$at]['commons_category'])) {
                    $t['spots'][$at]['commons_category'] = $s['commons_category'];
                    echo "  ~ {$t['town']}: {$t['spots'][$at]['name']} <- Category:{$s['commons_category']}\n";
                    $categorized = ($categorized ?? 0) + 1;
                    $changed = true;
                }
                continue;
            }
            if (trim((string) ($s['desc'] ?? '')) === '') { echo "  ! {$t['town']}: {$s['name']} has no description and names no spot of the town, skipped\n"; continue; }
            $t['spots'][] = $s;
            $have[] = $key($s['name']);
            $addedHere++;
            echo "  + {$t['town']}: {$s['name']}\n";
            $added++;
            $changed = true;
        }
        $t['sources'] = array_values(array_unique(array_merge($t['sources'] ?? [], $adds[$t['psgc']]['sources'] ?? [])));
        if ($addedHere) $t['thin'] = ($t['thin'] ?? false) && count($t['spots']) < 3; // only new spots change it
    }
    unset($t);
    // 2-space indent and short lists of short strings (tags) on one line, like the files the researchers write
    $json = preg_replace_callback('~^( +)~m', fn ($m) => str_repeat(' ', intdiv(strlen($m[1]), 2)), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $json = preg_replace_callback('~\[\n\s+("(?:[^"\\\\\n]|\\\\.)*"(?:,\n\s+"(?:[^"\\\\\n]|\\\\.)*")*)\n\s+\]~', function ($m) {
        $items = preg_split('~,\n\s+~', $m[1]);
        $line = '[' . implode(', ', $items) . ']';
        return max(array_map('mb_strlen', $items)) <= 40 && mb_strlen($line) <= 100 ? $line : $m[0];
    }, $json);
    if ($changed && $apply) file_put_contents($df, $json . "\n");
}
echo "$added spots" . (!empty($categorized) ? ", $categorized photo categories" : '') . ($apply ? ' added' : ' to add (dry run, --apply writes)') . "\n";
