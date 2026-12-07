<?php
/**
 * Photo-led spot leads: for towns still waiting for photos, list the subcategories of the town's
 * Wikimedia Commons category that look like places visitors go (churches, plazas, beaches, falls,
 * heritage houses, museums...) and hold at least two landscape photos with a free licence, leaving out
 * places the research already has. Research then confirms a lead from real sources before it becomes
 * a spot (add_spots.php), and the spot keeps the category in `commons_category` for its photo.
 * Subcategories that match a researched spot without a checked photo are listed in `spot_photos`.
 * Each lead and spot photo carries its best `candidates` (image-audit format, without thumbnails), so
 * the review sheets need no more Commons requests.
 *
 *   php tools/destination-research/commons_leads.php <build_pages dry-run output> <out.json> [max-photos-now]
 *
 * max-photos-now (default 1): towns with at most that many checked spot photos.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;

[$_, $dry, $outFile] = $argv;
$maxNow = (int) ($argv[3] ?? 1);
$UA = 'image-audit-script/1.0 (generic client)';
$ctx = stream_context_create(['http' => ['header' => "User-Agent: $UA\r\n", 'timeout' => 40, 'ignore_errors' => true]]);
// seconds between requests: Commons allows a client without a contact address about ten a minute
$gap = (int) (getenv('COMMONS_GAP') ?: 6);

function api(array $p, $ctx, int $gap): array
{
    foreach ([0, 60, 180, 420] as $wait) {
        if ($wait) { fwrite(STDERR, "  commons throttled, waiting {$wait}s\n"); sleep($wait); }
        $raw = @file_get_contents('https://commons.wikimedia.org/w/api.php?' . http_build_query($p + ['format' => 'json']), false, $ctx);
        sleep($gap);
        $d = $raw === false ? null : json_decode($raw, true);
        if (is_array($d) && !isset($d['error'])) return $d;
        $why = is_array($d) ? json_encode($d['error'] ?? []) : substr(trim(strip_tags((string) $raw)), 0, 160);
        fwrite(STDERR, "  commons refused: $why
");
    }
    return [];
}

// subcategory names that are not visitor places
$SKIP = '~\b(school|elementary|high school|academy|college|universit|institute|learning|barangays? of|road|highway|street|avenue|'
    . 'farm[- ]to[- ]market|welcome|arch|boundary|border|sign|hall|capitol|building|office|police|fire station|hospital|clinic|'
    . 'health|bank|store|mart|mall|supermarket|company|corporation|inc\b|terminal|gas station|church interior|interiors|'
    . 'people|politician|mayor|governor|events? in|in \d{4}|\d{4} in|election|vehicles|jeepney|tricycle|bus(es)?\b|'
    . 'products of|foods? of|cuisine|flora|fauna|birds|insects|plants|animals|maps|logos|seals|flags|videos|audio|'
    . 'covered court|gym|gymnasium|stadium|court|cemetery|funeral|memorial park|subdivision|village|homes|residential|'
    . 'resort and|hotel|inn\b|restaurant|cafe|eatery|pantry|bakery|gasoline|pawnshop|parking|bridge|creek|canal|'
    . 'barangay|sitio|poblacion|zone|purok|landscapes? of|views? of|aerial|night|sunset|sunrise|clouds|skies)\b~i';
// churches and farms that are not visitor places: barangay chapels, other congregations' meeting
// houses, breeding stations (mosques stay: some are sights)
$NOT_VISITOR = '~\b(chapel of|chapels? in|gospel|pentecostal|baptist|methodist|adventist|iglesia ni cristo|jehovah|kingdom hall|'
    . 'united church of christ|evangelical|born again|christian church|church of christ|church of god|foursquare|alliance|'
    . 'apostolic|assembly|assemblies|latter[- ]day|ministr|fellowship|tabernacle|breeding|station|poultry|piggery|feed)\b~i';
// words that mark a visitor place (one is needed)
$KEEP = '~\b(church|cathedral|parish|chapel|basilica|shrine|convent|bell tower|belfry|plaza|park|beach|island|islet|falls|'
    . 'waterfall|lake|lagoon|spring|springs|cave|caves|hill|hills|mount|mountain|peak|volcano|lighthouse|fort|fortress|ruins|'
    . 'watchtower|baluarte|museum|heritage|ancestral|house|mansion|monument|memorial|shrine|marker|landmark|dam|reservoir|'
    . 'river|bay|cove|sandbar|reef|marine|sanctuary|mangrove|eco|nature|garden|gardens|forest|view ?deck|viewpoint|'
    . 'boardwalk|baywalk|promenade|market|rice terraces|terraces|farm|plantation|hot spring|pool|dunes|rock formation)\b~i';

// waiting towns
$towns = [];
$on = false;
foreach (file($dry, FILE_IGNORE_NEW_LINES) as $l) {
    if (str_contains($l, 'towns waiting for photos')) { $on = true; continue; }
    if ($on && preg_match('~^  (.+), (.+) \((\d+)/(\d+) spot photos\)~', $l, $m) && (int) $m[3] <= $maxNow) $towns[] = ['town' => $m[1], 'province' => $m[2], 'photos' => (int) $m[3], 'spots' => (int) $m[4]];
}
// towns one photo short first
usort($towns, fn ($a, $b) => $b['photos'] <=> $a['photos']);
// research entries (psgc, spot names)
$research = [];
foreach (glob(__DIR__ . '/data/*.json') as $f) {
    if (str_starts_with(basename($f), 'additions-')) continue;
    foreach ((array) json_decode(file_get_contents($f), true) as $t) if (!empty($t['town'])) $research[$t['province'] . '|' . mb_strtolower($t['town'])] = $t;
}
// "Mt." is "Mount", "Sto." "Santo": the research and Commons spell them either way
$ABBR = ['mt' => 'mount', 'mts' => 'mount', 'sto' => 'santo', 'sta' => 'santa', 'st' => 'saint', 'sts' => 'saints', 'nstra' => 'nuestra', 'sra' => 'senora'];
$words = fn (string $t) => array_values(array_filter(array_map(fn ($w) => $ABBR[$w] ?? $w, preg_split('~[^a-z0-9]+~', strtolower(strtr($t, ['ñ' => 'n', 'Ñ' => 'n'])))), fn ($w) => strlen($w) > 2));
$generic = ['the', 'and', 'parish', 'church', 'saint', 'san', 'santa', 'santo', 'our', 'lady', 'national', 'old', 'park', 'beach', 'falls', 'island', 'spring', 'cave', 'hill', 'view', 'town', 'municipal', 'plaza', 'museum', 'river', 'philippines'];

$out = is_file($outFile) ? json_decode(file_get_contents($outFile), true) : [];
$doneKeys = array_flip(array_map(fn ($r) => $r['province'] . '|' . $r['town'], $out));
$todo = array_filter($towns, fn ($t) => !isset($doneKeys[$t['province'] . '|' . $t['town']]));
$provOf = fn (array $t) => preg_replace_callback('~ (Del|De|Y) ~', fn ($m) => strtolower($m[0]), $t['province']);
$variantsOf = function (array $t) use ($provOf) {
    $base = preg_replace('~ City$~', '', $t['town']);
    return array_values(array_unique(["$t[town], {$provOf($t)}", "$base, {$provOf($t)}", "$base City", $t['town'], $base]));
};
// the town's category: "Town, Province", else a bare "Town" whose parents name the province. Every name
// variant of ten towns in one request (Commons allows anonymous clients about ten requests a minute).
$catOf = [];
foreach (array_chunk($todo, 10, true) as $group) {
    $titles = [];
    foreach ($group as $t) foreach ($variantsOf($t) as $c) $titles["Category:$c"] = true;
    $byTitle = [];
    foreach (array_chunk(array_keys($titles), 50) as $chunk) {
        $d = api(['action' => 'query', 'titles' => implode('|', $chunk), 'prop' => 'categoryinfo|categories', 'cllimit' => 500], $ctx, $gap);
        foreach ($d['query']['pages'] ?? [] as $pg) $byTitle[$pg['title']] = $pg;
        foreach ($d['query']['normalized'] ?? [] as $nz) if (isset($byTitle[$nz['to']])) $byTitle[$nz['from']] = $byTitle[$nz['to']];
    }
    foreach ($group as $i => $t) {
        $catOf[$i] = null;
        foreach ($variantsOf($t) as $c) {
            $pg = $byTitle["Category:$c"] ?? null;
            if (!$pg || isset($pg['missing']) || ($pg['categoryinfo']['size'] ?? 0) === 0) continue;
            $parents = implode(' ', array_column($pg['categories'] ?? [], 'title'));
            if (str_contains($c, ', ') || stripos($parents, $t['province']) !== false || stripos($parents, $provOf($t)) !== false) { $catOf[$i] = $c; break; }
        }
    }
}
fwrite(STDERR, count(array_filter($catOf)) . ' of ' . count($todo) . " towns have a Commons category\n");
foreach ($todo as $i => $t) {
    $key = $t['province'] . '|' . $t['town'];
    $r = $research[$t['province'] . '|' . mb_strtolower($t['town'])] ?? null;
    if (!$r) { fwrite(STDERR, "no research entry: $key\n"); continue; }
    $base = preg_replace('~ City$~', '', $t['town']);
    $cat = $catOf[$i] ?? null;
    $row = ['town' => $t['town'], 'province' => $t['province'], 'psgc' => $r['psgc'] ?? '', 'photos_now' => $t['photos'],
        'spots' => array_column($r['spots'] ?? [], 'name'), 'category' => $cat, 'leads' => []];
    if ($cat) {
        // the subcategories with their file counts, in one request
        $d = api(['action' => 'query', 'generator' => 'categorymembers', 'gcmtitle' => "Category:$cat", 'gcmtype' => 'subcat', 'gcmlimit' => 500, 'prop' => 'categoryinfo'], $ctx, $gap);
        $subs = []; $sizes = [];
        foreach ($d['query']['pages'] ?? [] as $pg) { $subs[] = $sc = substr($pg['title'], 9); $sizes[$sc] = (int) ($pg['categoryinfo']['files'] ?? 0); }
        sort($subs);
        $have = array_map(fn ($s) => array_diff($words($s), $generic, $words($t['town']), $words($t['province'])), $row['spots']);
        $churchSpots = array_values(preg_grep('~church|cathedral|parish|basilica~i', $row['spots']));
        $hasChurch = (bool) $churchSpots;
        // the research's town church: the only church, else the one named after the town
        $townChurch = count($churchSpots) === 1 ? $churchSpots[0] : (array_values(array_filter($churchSpots, fn ($c) => array_intersect($words($base), $words($c))))[0] ?? null);
        $keep = []; $match = [];
        foreach ($subs as $s) {
            // already a researched spot (its distinctive words inside the subcategory name): a photo source
            // for that spot when it has no checked photo yet
            $sw = $words($s);
            foreach ($have as $hi => $hw) if ($hw ? count(array_intersect($hw, $sw)) >= min(2, count($hw))
                : (count($all = $words($row['spots'][$hi])) >= 2 && !array_diff($all, $sw))) { // "Balete Municipal Park": every word
                $spotName = $row['spots'][$hi];
                if (GuideHtml::subjectPhoto('place', $spotName, $t['town']) === '' && !preg_match('~\b(signs?|signage|road|welcome|arch|directional|marker|map)\b~i', $s)) $match[] = ['spot' => $spotName, 'category' => $s];
                continue 2;
            }
            if (!preg_match($KEEP, $s) || preg_match($SKIP, $s) || preg_match($NOT_VISITOR, $s)) continue;
            // the town church ("Canaman Church", "Saint Joseph Parish Church of Bauang") when the research has a church
            if ($hasChurch && preg_match('~church|cathedral|parish~i', $s) && array_intersect($words($base), $sw) && !preg_match('~ of (?!' . preg_quote($base, '~') . ')~i', $s)) {
                // a photo source for the research's town church when that has no checked photo yet
                if ($townChurch !== null && GuideHtml::subjectPhoto('place', $townChurch, $t['town']) === '' && !preg_match('~interior|bell|earthquake|damage|ruins|marker~i', $s)) $match[] = ['spot' => $townChurch, 'category' => $s];
                continue;
            }
            $keep[] = $s;
        }
        // usable photos in a subcategory (first 50 files): landscape, big enough, free licence, as review
        // candidates in the image-audit format (best titles first: a front view up, interiors and plaques down)
        $usable = function (string $s) use ($ctx, $gap, $sizes) {
            if (($sizes[$s] ?? 2) < 2) return [];
            $d = api(['action' => 'query', 'generator' => 'categorymembers', 'gcmtitle' => "Category:$s", 'gcmtype' => 'file', 'gcmlimit' => 50,
                'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiextmetadatafilter' => 'LicenseShortName|Artist|LicenseUrl|ImageDescription'], $ctx, $gap);
            $ok = [];
            foreach ($d['query']['pages'] ?? [] as $p) {
                $ii = $p['imageinfo'][0] ?? null;
                if (!$ii || empty($ii['url']) || !in_array($ii['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
                $w = (int) $ii['width']; $h = (int) $ii['height'];
                $lic = strip_tags($ii['extmetadata']['LicenseShortName']['value'] ?? '');
                if ($w < 700 || $h < 450 || $w / max($h, 1) < 1.05 || $w / max($h, 1) > 2.4 || !preg_match('~^(CC BY|CC-BY|CC0|Public domain|PD)~i', $lic)) continue;
                $thumb = preg_replace('~^https://upload\.wikimedia\.org/wikipedia/commons/([0-9a-f])/([0-9a-f]{2})/([^/?]+).*$~', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/$1/$2/$3/330px-$3', (string) $ii['url']);
                if (!str_contains($thumb, '/thumb/')) continue;
                $ok[] = ['title' => substr($p['title'], 5), 'thumb' => $thumb, 'orig' => $ii['url'], 'w' => $w, 'h' => $h, 'license' => $lic,
                    'license_url' => $ii['extmetadata']['LicenseUrl']['value'] ?? '', 'artist' => trim(html_entity_decode(strip_tags($ii['extmetadata']['Artist']['value'] ?? ''))),
                    'desc' => mb_substr(trim(html_entity_decode(strip_tags($ii['extmetadata']['ImageDescription']['value'] ?? ''))), 0, 200), 'page' => $ii['descriptionurl'], 'source' => 'commons'];
            }
            $rank = function (string $f) {
                $sc = 0;
                if (preg_match('~fa[cç]ade|exterior|front|frontage|aerial|view of|panorama~i', $f)) $sc += 2;
                if (preg_match('~interior|inside|ceiling|altar|retablo|relief|pulpit|nave|marker|plaque|bell|choir|stations? of|statue|tomb|crypt|door|window|detail|sign~i', $f)) $sc -= 2;
                if (preg_match('~jf\d|fvf|\bimg[ _-]?\d|\bdsc[ _-]?\d|^\d{3,}~i', $f)) $sc -= 1;
                return $sc;
            };
            $order = array_flip(array_column($ok, 'title'));
            usort($ok, fn ($a, $b) => [$rank($b['title']), $order[$a['title']]] <=> [$rank($a['title']), $order[$b['title']]]);
            // camera-numbered runs ("jf756", "jf757"...) are often one angle: spread the picks over the
            // best-ranked group instead of taking its first six, then fill from the rest
            $top = array_values(array_filter($ok, fn ($c) => $rank($c['title']) === $rank($ok[0]['title'] ?? '')));
            if (count($top) > 6) {
                $spread = [];
                for ($i = 0; $i < 6; $i++) $spread[] = $top[(int) round($i * (count($top) - 1) / 5)];
                $picked = array_column($spread, 'title');
                $ok = array_merge($spread, array_values(array_filter($ok, fn ($c) => !in_array($c['title'], $picked, true))));
            }
            return $ok;
        };
        $row['spot_photos'] = [];
        foreach ($match as $m) if ($ok = $usable($m['category'])) $row['spot_photos'][] = $m + ['photos' => count($ok), 'examples' => array_column(array_slice($ok, 0, 3), 'title'), 'candidates' => array_slice($ok, 0, 6)];
        // the six subcategories with the most files (each costs a request)
        $keep = array_values(array_filter($keep, fn ($s) => ($sizes[$s] ?? 2) >= 2));
        usort($keep, fn ($a, $b) => ($sizes[$b] ?? 0) <=> ($sizes[$a] ?? 0));
        foreach (array_slice($keep, 0, 6) as $s) {
            $ok = $usable($s);
            if (count($ok) >= 2) $row['leads'][] = ['category' => $s, 'photos' => count($ok), 'examples' => array_column(array_slice($ok, 0, 3), 'title'), 'candidates' => array_slice($ok, 0, 6)];
        }
    }
    $out[] = $row;
    fwrite(STDERR, sprintf("[%d/%d] %s, %s: %s, %d leads\n", $i + 1, count($towns), $t['town'], $t['province'], $cat ?? 'no category', count($row['leads'])));
    if (count($out) % 10 === 0) file_put_contents($outFile, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}
file_put_contents($outFile, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$withLeads = count(array_filter($out, fn ($r) => $r['leads']));
echo count($out) . " towns, $withLeads with leads, " . array_sum(array_map(fn ($r) => count($r['leads']), $out)) . " leads\n";
