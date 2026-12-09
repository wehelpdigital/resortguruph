<?php
/**
 * Proposes checked photos for trivia items (database/data/trivia/*.json) that have none: the
 * subject photo checked for the same dish or place (database/data/subject_photos.json), by the
 * item's name or by an extra name given in its `photo_name` field. Only photos with a free licence.
 *
 *   php tools/trivia-research/photos.php                 list proposals
 *   php tools/trivia-research/photos.php --apply         write them into the files as `photo`
 *
 * Review the list before --apply: a name can match a different place with the same name.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;

$apply = in_array('--apply', $argv, true);
$kinds = [
    'dish' => ['food', 'dish', 'hub-foods'], 'drink' => ['food', 'hub-foods', 'hub-buys'],
    'place' => ['place'], 'heritage' => ['place'], 'nature' => ['species', 'place'], 'species' => ['species'], 'restaurant' => [],
    'record' => ['place', 'food', 'dish', 'festival'], 'award' => ['place'],
];
$licensed = function (string $src): bool {
    $m = GuideHtml::mediaMeta($src) ?: [];
    return (bool) preg_match('~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i', ($m['credit'] ?? '') . ' ' . ($m['source_url'] ?? ''));
};
foreach (glob(database_path('data/trivia/*.json')) as $file) {
    if (str_starts_with(basename($file), '_')) continue;
    $p = json_decode((string) file_get_contents($file), true);
    $changed = false;
    $used = [];
    foreach ($p['sections'] as $si => $s) foreach ($s['items'] ?? [] as $ii => $it) if (!empty($it['photo'])) $used[GuideHtml::photoId($it['photo'])] = true;
    foreach ($p['sections'] as $si => $s) {
        if (($s['style'] ?? '') === 'list') continue; // list sections render without photos
        foreach ($s['items'] ?? [] as $ii => $it) {
            if (!empty($it['photo'])) continue;
            $ks = $kinds[$it['kind'] ?? ''] ?? [];
            if (!$ks) continue;
            $parts = array_map('trim', explode(',', (string) ($it['where'] ?? '')));
            $town = $parts[0] ?? '';
            // photo_name may name the photo's town too: "paoay church|paoay"
            $names = array_filter([(string) ($it['photo_name'] ?? ''), trim((string) preg_replace('~\(.*?\)~', '', (string) $it['name']))]);
            $hit = '';
            foreach ($names as $n) {
                [$n, $nt] = array_pad(explode('|', $n, 2), 2, null);
                foreach ($ks as $k) {
                    // species photos are checked for the animal or plant itself, not for a place
                    $src = GuideHtml::subjectPhoto($k, $n, $k === 'species' ? '' : ($nt ?? $town));
                    if ($src !== '' && GuideHtml::usable($src) && $licensed($src) && !isset($used[GuideHtml::photoId($src)])) { $hit = $src; break 2; }
                }
            }
            if ($hit === '') continue;
            $used[GuideHtml::photoId($hit)] = true;
            echo basename($file) . ': ' . $it['name'] . ' => ' . $hit . "\n";
            if ($apply) { $p['sections'][$si]['items'][$ii]['photo'] = $hit; $changed = true; }
        }
    }
    if ($changed) file_put_contents($file, json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}
