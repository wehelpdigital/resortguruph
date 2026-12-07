<?php
/**
 * Fiesta pages carry a meta title made of the name and the raw date label ("Panagbenga (Flower
 * Festival) Whole month of February (Grand Float Parade last Sunday) | Tourist Guide Ph", up to
 * 104 characters) and a meta description that is only the one-line summary (59 to 126 characters).
 * Rebuilds the meta title as "{Name} in {Town}, {Province}: Dates and Highlights" (the first wording
 * that fits 50 to 60 characters, never repeating a place the name already holds) and the meta
 * description as the summary plus the date and the place, from the fiesta's own fields (nothing
 * new is claimed). Only titles still in the old "{name} {date_label} | brand" form and descriptions
 * equal to the summary (or this script's own output) are rewritten, so hand edits stay.
 *
 *   php tools/content-audit/fiesta_meta.php            dry run (prints every change)
 *   php tools/content-audit/fiesta_meta.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$brand = 'Tourist Guide Ph';

/** The first candidate of 50 to 60 characters, else the longest up to 60, else the shortest. */
function pickLen(array $cands, int $lo, int $hi): string
{
    $cands = array_values(array_unique(array_filter(array_map('trim', $cands))));
    foreach ($cands as $c) if (mb_strlen($c) >= $lo && mb_strlen($c) <= $hi) return $c;
    $fit = array_filter($cands, fn ($c) => mb_strlen($c) <= $hi);
    if ($fit) { usort($fit, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a)); return $fit[0]; }
    usort($cands, fn ($a, $b) => mb_strlen($a) <=> mb_strlen($b));
    return $cands[0] ?? '';
}
function nrm(string $s): string { return trim(preg_replace('~[^a-z0-9]+~', ' ', mb_strtolower($s))); }

$rows = DB::table('rg_fiestas')->where('is_published', 1)->orderBy('id')->get(['id', 'slug', 'name', 'city_or_town', 'province', 'date_label', 'summary', 'meta_title', 'meta_description']);
$changes = [];
foreach ($rows as $r) {
    $name = trim((string) $r->name);
    $short = trim(preg_replace('~\s*\(.*?\)\s*~', ' ', $name));
    $town = trim(preg_replace(['~\s*\(.*?\)~', '~^City of ~i'], '', (string) $r->city_or_town));
    $prov = trim((string) $r->province);
    // "Glan + Alabel", "Boac + 6 municipalities", "Various": a list, not one town to put in the title
    $townList = str_contains($town, '+') || preg_match('~^(various|province-?wide|all towns)$|municipalities|towns~i', $town);
    $townDesc = preg_match('~^various$~i', $town) ? '' : str_replace(' + ', ' and ', $town);
    if ($townList) $town = '';
    $date = trim((string) $r->date_label);
    // a place the name already says is not repeated ("Vigan Longganisa Festival in Vigan City")
    $townWord = nrm(preg_replace('~ City$~i', '', $town));
    $hasTown = $townWord !== '' && str_contains(' ' . nrm($name) . ' ', ' ' . $townWord . ' ');
    $hasProv = $prov !== '' && str_contains(' ' . nrm($name) . ' ', ' ' . nrm($prov) . ' ');
    $provForTitle = ($hasProv || nrm($prov) === nrm($town) || $prov === 'Metro Manila') ? '' : $prov;
    // name variants: as stored, with a "(Flower Festival)" part read inline, without the brackets
    $names = [$name];
    if (preg_match('~^(.+?)\s*\(([^)]*Festival)\)$~', $name, $nm)) $names[] = $nm[1] . ' ' . $nm[2];
    $names[] = $short;
    $towns = $town === '' || $hasTown ? [] : array_values(array_unique([$town, trim(preg_replace('~ City$~', '', $town))]));
    $cands = [];
    foreach (array_unique($names) as $n) {
        // "Subayan Festival (Palawan)" names its province only in the brackets: the short form needs it back
        $provForTitle = (str_contains(' ' . nrm($n) . ' ', ' ' . nrm($prov) . ' ') || nrm($prov) === nrm($town) || $prov === 'Metro Manila') ? '' : $prov;
        foreach ($towns as $t) {
            if ($provForTitle !== '') $cands[] = "$n in $t, $provForTitle: Dates and Highlights";
            $cands[] = "$n in $t: Dates, Highlights and Travel Tips";
            $cands[] = "$n in $t: Dates and Highlights";
        }
        if ($provForTitle !== '') {
            $cands[] = "$n, $provForTitle: Dates, Highlights and Travel Tips";
            $cands[] = "$n, $provForTitle: Dates and Highlights";
        }
        $cands[] = "$n: Dates, Highlights and Travel Tips";
        $cands[] = "$n: Dates and Highlights";
        foreach ($towns as $t) {
            if ($provForTitle !== '') $cands[] = "$n in $t, $provForTitle";
            $cands[] = "$n in $t";
        }
    }
    $cands[] = $short;
    $title = pickLen($cands, 50, 60);

    // description: summary, then when and where (from the record), trimmed to 156 at a clause
    $sum = rtrim(trim(preg_replace(['~\s+~', '~ \+ ~'], [' ', ' and '], (string) $r->summary)));
    if ($sum !== '' && !preg_match('~[.!?]$~', $sum)) $sum .= '.';
    $dTown = $townList ? $townDesc : $town;
    $place = trim($dTown . ($prov !== '' && nrm($prov) !== nrm($dTown) ? ', ' . $prov : ''), ', ');
    $dateTxt = $date !== '' ? preg_replace('~\s*\((?:annual|typically)?[^)]*\)~i', '', $date) : '';
    $parts = [
        $sum . ($dateTxt !== '' ? " When: $dateTxt." : '') . ($place !== '' ? " Where: $place." : ''),
        $sum . ($dateTxt !== '' ? " When: $dateTxt." : '') . ($place !== '' ? " Where: $place." : '') . ' Highlights and how to plan the trip.',
        $sum . ($dateTxt !== '' ? " When: $dateTxt." : ''),
        $sum . ($place !== '' ? " Where: $place." : ''),
        $sum,
    ];
    // a summary that does not say the festival's name ("Baguio's month-long flower festival...") is led by it,
    // so the search ("panagbenga flower festival") shows in the snippet: "Panagbenga Flower Festival: Baguio's ..."
    $nameWords = fn (string $s) => array_diff(preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY), ['in', 'the', 'a', 'an', 'of', 'at', 'to', 'and', 'ng', 'sa']);
    $leadName = $names[1] ?? $name; // "Panagbenga Flower Festival" for "Panagbenga (Flower Festival)"
    if (str_contains($leadName, '(')) $leadName = $short;
    $led = array_diff($nameWords($leadName), $nameWords($sum)) ? array_map(fn ($p) => $leadName . ': ' . $p, array_slice($parts, 0, 4)) : [];
    $desc = '';
    foreach (array_merge($led, [$parts[0], $parts[1]]) as $p) if (mb_strlen($p) >= 120 && mb_strlen($p) <= 156) { $desc = $p; break; }
    if ($desc === '') {
        $fits = array_filter($parts, fn ($p) => mb_strlen($p) <= 156);
        usort($fits, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $desc = $fits[0] ?? $sum;
    }

    $oldT = (string) $r->meta_title;
    $oldD = (string) $r->meta_description;
    $new = [];
    $oldForm = $oldT === '' || str_ends_with($oldT, '| ' . $brand) && str_starts_with($oldT, $name) || preg_match('~: Dates(,| and) Highlights~', $oldT);
    if ($oldForm && $title !== $oldT) $new['meta_title'] = $title;
    $ownD = $oldD === '' || trim($oldD) === trim((string) $r->summary) || preg_match('~ When: .+\.( Where: .+\.)?~', $oldD);
    if ($ownD && $desc !== $oldD) $new['meta_description'] = $desc;
    if ($new) $changes[] = [$r, $new];
}

$lens = fn ($k) => array_count_values(array_map(fn ($c) => isset($c[1][$k]) ? (mb_strlen($c[1][$k]) < ($k === 'meta_title' ? 50 : 120) ? 'short' : (mb_strlen($c[1][$k]) > ($k === 'meta_title' ? 60 : 156) ? 'long' : 'ok')) : 'kept', $changes));
foreach ($changes as [$r, $new]) {
    echo "\n# {$r->slug}\n";
    foreach ($new as $k => $v) echo "  $k: " . mb_strlen((string) $r->$k) . " -> " . mb_strlen($v) . "\n    old: {$r->$k}\n    new: $v\n";
}
echo "\n" . count($changes) . " fiestas to update. Titles: " . json_encode($lens('meta_title')) . " Descriptions: " . json_encode($lens('meta_description')) . "\n";
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$changes) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/fiesta-meta-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode(array_map(fn ($c) => ['id' => $c[0]->id, 'slug' => $c[0]->slug, 'meta_title' => $c[0]->meta_title, 'meta_description' => $c[0]->meta_description], $changes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($changes as [$r, $new]) DB::table('rg_fiestas')->where('id', $r->id)->update($new + ['updated_at' => now()]);
echo "written; old values in $file\n";
