<?php
/**
 * Leads for a hero page researcher (tools/heroes-research/HEROES.md): for each hero in heroes.json,
 * the historical markers that may be about the person (Wikidata "commemorates" the person, or the
 * name, title or inscription names them), the checked photos of places that carry the name
 * (database/data/subject_photos.json, "name|town" keys) and the stops of our history trails that
 * mention them. The researcher confirms each lead; nothing here is published as it is.
 *
 *   php tools/heroes-research/candidates.php OUTDIR [slug ...]
 *
 * Writes OUTDIR/cand-{slug}.json.
 */

$root = dirname(__DIR__, 2);
$out = $argv[1] ?? null;
if (!$out || !is_dir($out)) { fwrite(STDERR, "usage: php candidates.php OUTDIR [slug ...]\n"); exit(1); }
$only = array_slice($argv, 2);

$heroes = json_decode((string) file_get_contents(__DIR__ . '/heroes.json'), true);
$markers = [];
foreach (glob($root . '/database/data/markers/provinces/*.json') as $f) {
    foreach (json_decode((string) file_get_contents($f), true) ?: [] as $qid => $m) $markers[$qid] = $m;
}
$photos = json_decode((string) file_get_contents($root . '/database/data/subject_photos.json'), true);
$trails = [];
foreach (glob($root . '/database/data/history/*.json') as $f) {
    if (str_starts_with(basename($f), '_')) continue;
    $t = json_decode((string) file_get_contents($f), true);
    if (is_array($t) && !empty($t['stops'])) $trails[$t['slug']] = $t;
}

$fold = fn (string $s) => strtolower(strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ñ' => 'n']));

foreach ($heroes as $h) {
    if ($only && !in_array($h['slug'], $only, true)) continue;
    $re = '~' . $h['pattern'] . '~iu';
    $not = !empty($h['not']) ? '~' . $h['not'] . '~iu' : null;
    $hit = function (string $t) use ($re, $not, $fold) {
        $t = $fold($t);
        if (!preg_match($re, $t, $m, PREG_OFFSET_CAPTURE)) return null;
        if ($not && preg_match($not, $t)) {
            // the excluded phrase may sit beside a real mention: look for a match outside it
            $clean = preg_replace($not, ' ', $t);
            if (!preg_match($re, $clean, $m, PREG_OFFSET_CAPTURE)) return null;
            $t = $clean;
        }
        $at = $m[0][1];
        // byte offsets from preg: cut on characters, or a cut letter breaks json_encode
        $from = mb_strlen(substr($t, 0, max(0, $at - 120)), 'UTF-8');
        return trim(mb_substr(mb_convert_encoding($t, 'UTF-8', 'UTF-8'), $from, 260, 'UTF-8'));
    };

    $mk = [];
    foreach ($markers as $qid => $m) {
        $why = [];
        foreach ($m['commemorates'] ?? [] as $c) if (($c['qid'] ?? '') === $h['qid']) $why[] = 'Wikidata: commemorates ' . $c['label'];
        $title = implode(' / ', array_map(fn ($t) => $t['text'] . (!empty($t['subtitle']) ? ' (' . $t['subtitle'] . ')' : ''), $m['titles'] ?? []));
        if ($hit((string) $m['name'] . ' ' . $title) !== null) $why[] = 'name or title';
        $ex = null;
        foreach ($m['inscriptions'] ?? [] as $ins) if (($ex = $hit((string) $ins['text'])) !== null) { $why[] = 'inscription'; break; }
        if (!$why) continue;
        $written = is_file($root . '/database/data/markers/written/' . $qid . '.json');
        $mk[] = [
            'qid' => $qid,
            'name' => $m['name'],
            'title' => $title,
            'where' => implode(', ', array_filter([$m['place'] ?? null, $m['street'] ?? null, $m['town'] ?? null, $m['province_name'] ?? null])),
            'country' => $m['country'] ?? 'Philippines',
            'date' => $m['date'] ?? null,
            'lat' => $m['lat'] ?? null,
            'lng' => $m['lng'] ?? null,
            'page' => '/philippine-historical-markers/' . $m['province'] . '/' . $m['slug'],
            'written' => $written,
            'has_photo' => !empty($m['photo']),
            'why' => array_values(array_unique($why)),
            'inscription_excerpt' => $ex,
        ];
    }
    // strongest leads first: Wikidata says so, then the name, then a mention in the text
    usort($mk, fn ($a, $b) => [str_starts_with($b['why'][0], 'Wikidata') <=> str_starts_with($a['why'][0], 'Wikidata'), in_array('name or title', $b['why']) <=> in_array('name or title', $a['why']), $a['name']] <=> [0, 0, $b['name']]);

    $ph = [];
    foreach ($photos['place'] ?? [] as $key => $src) {
        [$name, $town] = explode('|', $key, 2) + [1 => ''];
        if ($town === '' || $hit($name) === null) continue;
        $ph[] = ['photo_name' => $key, 'photo' => $src];
    }

    $ts = [];
    foreach ($trails as $slug => $t) {
        foreach (array_values($t['stops']) as $i => $s) {
            $txt = implode(' ', [$s['name'] ?? '', $s['title'] ?? '', $s['story'] ?? '', implode(', ', (array) ($s['people'] ?? []))]);
            if ($hit($txt) === null) continue;
            $ts[] = ['trail' => $slug, 'trail_title' => $t['card_title'] ?? $t['h1'], 'stop' => $i + 1, 'name' => $s['name'], 'town' => $s['town'] ?? '', 'province' => $s['province'] ?? '', 'date' => $s['date'] ?? '', 'title' => $s['title'] ?? '', 'lat' => $s['lat'] ?? null, 'lng' => $s['lng'] ?? null, 'photo' => $s['photo'] ?? null];
        }
    }

    $file = rtrim($out, '/\\') . '/cand-' . $h['slug'] . '.json';
    file_put_contents($file, json_encode(['hero' => $h, 'markers' => $mk, 'place_photos' => $ph, 'trail_stops' => $ts], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    printf("%-26s %3d markers (%d via Wikidata), %3d place photos, %3d trail stops\n", $h['slug'], count($mk), count(array_filter($mk, fn ($m) => str_starts_with($m['why'][0], 'Wikidata'))), count($ph), count($ts));
}
