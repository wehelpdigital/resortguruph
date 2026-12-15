<?php
/**
 * Proposes checked photos for Trace History stops (database/data/history/*.json): the subject photo
 * checked for the same place (database/data/subject_photos.json, kind "place"), looked up by the
 * stop's name, by an extra name in its `photo_name` field ("name|town"), or by its photo_queries.
 * Only photos with a free licence, each once per page. The page's hero is the first stop photo
 * unless `hero_photo` is set.
 *
 *   php tools/history-research/photos.php            list proposals
 *   php tools/history-research/photos.php --apply    write them as `photo` (and `hero_photo`)
 *
 * Review the list before --apply: a name can match a different place with the same name (the
 * registry's "Corregidor Island" is the island off Siargao). A stop with `no_photo` (the reason) is
 * skipped.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;

$apply = in_array('--apply', $argv, true);
$licensed = function (string $src): bool {
    $m = GuideHtml::mediaMeta($src) ?: [];
    return (bool) preg_match('~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i', ($m['credit'] ?? '') . ' ' . ($m['source_url'] ?? ''));
};
$find = function (string $name, string $town) use ($licensed): string {
    foreach ([[$name, $town], [$name, '']] as [$n, $w]) {
        $src = GuideHtml::subjectPhoto('place', $n, $w);
        if ($src !== '' && GuideHtml::usable($src) && $licensed($src)) return $src;
    }
    return '';
};
foreach (glob(database_path('data/history/*.json')) as $file) {
    if (str_starts_with(basename($file), '_')) continue;
    $p = json_decode((string) file_get_contents($file), true);
    $used = [];
    foreach ($p['stops'] as $s) if (!empty($s['photo'])) $used[$s['photo']] = true;
    echo "== {$p['slug']}\n";
    foreach ($p['stops'] as $i => $s) {
        if (!empty($s['photo'])) { echo "   keep  #" . ($i + 1) . " {$s['name']}\n"; continue; }
        if (!empty($s['no_photo'])) { echo "   skip  #" . ($i + 1) . " {$s['name']} ({$s['no_photo']})\n"; continue; }
        $town = (string) ($s['town'] ?? '');
        $names = [];
        if (!empty($s['photo_name'])) { [$n, $w] = array_pad(explode('|', $s['photo_name'], 2), 2, $town); $names[] = [$n, $w]; }
        $names[] = [$s['name'], $town];
        foreach (preg_split('~\s*[,:;]\s*|\s+and\s+~', $s['name']) as $part) if (mb_strlen($part) > 6) $names[] = [$part, $town];
        $src = '';
        foreach ($names as [$n, $w]) { $src = $find($n, $w); if ($src !== '' && !isset($used[$src])) break; $src = ''; }
        if ($src === '') { echo "   ---   #" . ($i + 1) . " {$s['name']} ({$town})\n"; continue; }
        $used[$src] = true;
        $p['stops'][$i]['photo'] = $src;
        $m = GuideHtml::mediaMeta($src) ?: [];
        echo "   photo #" . ($i + 1) . " {$s['name']} -> {$src}  [" . mb_substr((string) ($m['alt'] ?? $m['title'] ?? ''), 0, 60) . "]\n";
    }
    if (empty($p['hero_photo'])) foreach ($p['stops'] as $s) if (!empty($s['photo'])) { $p['hero_photo'] = $s['photo']; break; }
    if ($apply) file_put_contents($file, json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}
