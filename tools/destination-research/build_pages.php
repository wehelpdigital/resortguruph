<?php
/**
 * Builds "Tourist spots in {Town}, {Province}" guide pages from researched town JSON
 * (see RESEARCH.md): keyword + SEO page + content blocks in the order the designed guide
 * view expects, and adds spots that have a checked photo to the tourist-spot library.
 *
 * Photos come from the checked-photo registry (database/data/subject_photos.json, kind
 * "place" keyed by spot name + town), so run the photo round for a batch before building.
 * A town is built when at least MIN_PHOTOS of its spots have a photo; the rest are listed
 * as waiting. Re-running updates the pages this tool made (keyword notes "town-research").
 *
 *   php tools/destination-research/build_pages.php <data.json> [more.json ...]            dry run
 *   php tools/destination-research/build_pages.php <data.json> [more.json ...] --apply
 */
require __DIR__ . '/../../vendor/autoload.php';
// rg_seo_pages.subtitle is varchar(400): a longer lede is cut at its last full sentence (the page still shows it all)
$fitSubtitle = function (string $s): string {
    $s = trim($s);
    if (mb_strlen($s) <= 400) return $s;
    $cut = mb_substr($s, 0, 400);
    $end = max(mb_strrpos($cut, '. ') ?: 0, mb_strrpos($cut, '? ') ?: 0);
    return $end > 120 ? mb_substr($cut, 0, $end + 1) : rtrim(mb_substr($s, 0, 397)) . '...';
};
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

const MIN_PHOTOS = 2;
$apply = in_array('--apply', $argv, true);
$files = array_values(array_filter(array_slice($argv, 1), fn ($a) => !str_starts_with($a, '--')));

$cluster = require __DIR__ . '/clusters.php';
$provName = require __DIR__ . '/province_name.php';
$AUTHOR = ['north-luzon' => 'Jasper Cruz', 'bicol' => 'Jasper Cruz', 'visayas' => 'Joaquin Reyes', 'palawan' => 'Joaquin Reyes', 'mindanao' => 'Miguel "Migs" Santos', 'batangas' => 'Bea Villanueva', 'laguna' => 'Bea Villanueva'];
$authorBlock = function (string $cl) use ($AUTHOR) {
    static $cache = [];
    $name = $AUTHOR[$cl] ?? 'Maria Clara Mendoza';
    if (!isset($cache[$name])) {
        foreach (DB::table('rg_content_blocks')->where('block_type', 'author')->pluck('payload_json') as $pj) {
            $p = json_decode($pj, true);
            if (($p['name'] ?? '') === $name) { $cache[$name] = $p; break; }
        }
    }
    return $cache[$name] ?? null;
};
$authorId = fn (string $cl) => DB::table('rg_authors')->where('name', $AUTHOR[$cl] ?? 'Maria Clara Mendoza')->value('id');

$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$clip = function (string $s, int $max) {
    $s = trim(preg_replace('~\s+~', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    $cut = mb_substr($s, 0, $max);
    $p = max(mb_strrpos($cut, '. '), mb_strrpos($cut, ', '));
    return rtrim($p > $max * 0.6 ? mb_substr($cut, 0, $p) : mb_substr($cut, 0, mb_strrpos($cut, ' ')), ' ,.') . '.';
};
$enc = fn ($a) => json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$maps = fn (string $q) => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q . ', Philippines');
$photo = function (string $name, string $town, string $prov) {
    foreach ([[$name, $town], [$name, $prov]] as [$n, $pl]) { // not by name alone: many towns share a spot name
        $src = GuideHtml::subjectPhoto('place', $n, $pl);
        if ($src !== '' && GuideHtml::usable($src)) return $src;
    }
    return '';
};

$built = []; $waiting = [];
foreach ($files as $file) {
    foreach (json_decode(file_get_contents($file), true) as $t) {
        if (empty($t['town'])) continue; // the province overview object
        $town = trim($t['town']); $prov = $provName($t['province']);
        $display = strcasecmp($town, $prov) === 0 ? $town . ' Town' : $town;
        $cl = $cluster($prov);
        $phrase = 'tourist spots in ' . strtolower($display) . ' ' . strtolower($prov);
        $slug = Str::slug('tourist spots in ' . $display . ' ' . $prov);
        $place = $display . ', ' . $prov;

        $spots = [];
        foreach ($t['spots'] ?? [] as $s) {
            $s['photo'] = $photo($s['name'], $town, $prov);
            $spots[] = $s;
        }
        $withPhoto = count(array_filter($spots, fn ($s) => $s['photo'] !== ''));
        if ($withPhoto < MIN_PHOTOS) { $waiting[] = "$place ($withPhoto/" . count($spots) . ' spot photos)'; continue; }
        // spots with a photo first (the page drops the others)
        usort($spots, fn ($a, $b) => ($b['photo'] !== '') <=> ($a['photo'] !== ''));

        // ---- blocks ----
        $blocks = [];
        $add = function (string $type, array $p) use (&$blocks) { $blocks[] = [$type, $p]; };
        $add('subtitle_intro', ['text' => $t['lede']]);
        $add('social_share', ['align' => 'between']);
        $add('we_recommend_band', []);
        $add('tldr_card', ['body' => implode("\n", array_map(fn ($b) => '* ' . rtrim(trim($b), '.') . '.', $t['summary'] ?? []))]);
        $add('wwww_card', ['why' => $t['why'] ?? '', 'when' => $t['when'] ?? '', 'where' => $t['where_to_base'] ?? '', 'whom' => $t['who'] ?? '']);
        $slides = [];
        foreach ($spots as $s) {
            if ($s['photo'] === '' || count($slides) >= 4) continue;
            $meta = GuideHtml::mediaMeta($s['photo']);
            $slides[] = ['src' => $s['photo'], 'alt' => $s['name'], 'caption_title' => $s['name'], 'caption' => (string) ($meta['credit'] ?? ''), 'credit_url' => (string) ($meta['source_url'] ?? '')];
        }
        $add('hero_slider', ['style' => 'fullbleed', 'eyebrow_title' => '', 'eyebrow_subtitle' => '', 'height' => 'md', 'autoplay' => true, 'interval' => 6500, 'images' => $slides]);

        $intro = 'The places worth your time in ' . $display . ', with what to expect at each one and a practical note on timing.';
        $html = '<section><div><h2>Tourist spots in ' . $e($display) . '</h2><p>' . $e($intro) . '</p></div><div>';
        foreach ($spots as $s) {
            $html .= '<article>' . ($s['photo'] !== '' ? '<img src="' . $e($s['photo']) . '" alt="' . $e($s['name']) . '">' : '')
                . '<div><h3>' . $e($s['name']) . '</h3><p>' . $e($s['desc']) . '</p>'
                . (!empty($s['tip']) ? '<p>' . $e($s['tip']) . '</p>' : '')
                . '<a href="' . $e($maps($s['name'] . ', ' . $town . ', ' . $prov)) . '">Open in Google Maps</a></div></article>';
        }
        $add('custom_html', ['html' => $html . '</div></section>']);

        if (!empty($t['history']['body'])) {
            $add('place_history', ['eyebrow' => 'Local history', 'heading' => $t['history']['heading'] ?? ('A short history of ' . $display), 'body' => $t['history']['body'],
                'citation_label' => !empty($t['history']['source']) ? (parse_url($t['history']['source'], PHP_URL_HOST) ?: 'Source') : '', 'citation_url' => $t['history']['source'] ?? '']);
        }
        if (!empty($t['festivals'])) {
            $f = '<section><div><h2>Notable festivals in ' . $e($display) . '</h2><p>' . $e('Time a visit around one of these and you see the town at its liveliest.') . '</p></div><div>';
            foreach ($t['festivals'] as $fe) {
                $f .= '<article><div>' . (!empty($fe['when']) ? '<div><svg></svg>' . $e($fe['when']) . '</div>' : '') . '<h3>' . $e($fe['name']) . '</h3><p>' . $e($fe['desc']) . '</p></div></article>';
            }
            $add('custom_html', ['html' => $f . '</div></section>']);
        }
        if (!empty($t['foods'])) {
            $add('foods_to_try', ['heading' => 'Foods to try in ' . $place, 'intro' => '', 'items' => array_map(fn ($fo) => ['name' => $fo['name'], 'where' => $fo['where'] ?? '', 'blurb' => $fo['desc'], 'image' => ''], $t['foods'])]);
        }
        $faq = array_values(array_filter($t['faq'] ?? [], fn ($q) => !empty($q['question']) && !empty($q['answer'])));
        if ($faq) $add('faq', ['heading' => 'Frequently asked questions about ' . $display, 'items' => $faq]);
        if (!empty($t['tags'])) {
            $colors = ['amber', 'rose', 'emerald', 'indigo', 'cyan', 'violet'];
            $add('tag_pills', ['label' => 'What you will find', 'items' => array_map(fn ($tag, $i) => ['text' => $tag, 'color' => $colors[$i % 6]], array_values($t['tags']), array_keys(array_values($t['tags'])))]);
        }
        if (!empty($t['local_tip'])) $add('local_tip', ['eyebrow' => 'Local tip for ' . $display, 'body' => $t['local_tip'], 'color' => 'amber']);
        $add('map_embed', ['heading' => 'Where is ' . $display . '?', 'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($town . ', ' . $prov . ', Philippines') . '&output=embed', 'height' => 420]);
        if (!empty($t['getting_there']['methods'])) {
            $add('how_to_get_to', ['heading' => 'How to get to ' . $display, 'intro' => $t['getting_there']['intro'] ?? '', 'methods' => array_map(fn ($m) => [
                'icon' => in_array($m['icon'] ?? '', ['plane', 'ferry', 'boat', 'bus', 'car', 'train'], true) ? $m['icon'] : 'car',
                'color' => ['plane' => 'blue', 'ferry' => 'cyan', 'boat' => 'cyan', 'bus' => 'amber', 'car' => 'emerald', 'train' => 'violet'][$m['icon'] ?? 'car'] ?? 'blue',
                'title' => $m['title'], 'subtitle' => $m['subtitle'] ?? '', 'detail' => $m['detail'] ?? ''], $t['getting_there']['methods']), 'footer' => $t['getting_there']['footer'] ?? '']);
        }
        $add('nearby_destinations', ['heading' => 'More places nearby', 'intro' => '', 'auto_from_cluster' => $cl, 'exclude_slug' => $slug, 'max' => 6, 'items' => []]);
        $add('related_blogs', ['heading' => 'More reads on the area', 'intro' => '', 'auto_from_keywords' => array_values(array_unique([$town, $prov])), 'max' => 3, 'items' => []]);
        if ($ab = $authorBlock($cl)) $add('author', $ab);
        $add('reviews_band', ['heading' => 'What travelers are saying']);

        // ---- page fields ----
        $h1 = 'Tourist Spots in ' . $place;
        // the first title of 50 to 60 characters, else the longest that fits 60 (same rule as tools/content-audit/fiesta_meta.php)
        $tCands = [$h1 . ': Things to Do and Local Food', $h1 . ': Things to Do and Eat', $h1 . ': Things to Do', $h1, 'Tourist Spots in ' . $display];
        $metaTitle = collect($tCands)->first(fn ($c) => mb_strlen($c) >= 50 && mb_strlen($c) <= 60)
            ?? collect($tCands)->filter(fn ($c) => mb_strlen($c) <= 60)->sortByDesc(fn ($c) => mb_strlen($c))->first() ?? $h1;
        // spots with a photo first, then the rest: names are fine in text even without a photo
        $byPhoto = $spots;
        usort($byPhoto, fn ($a, $b) => ($a['photo'] === '') <=> ($b['photo'] === '')); // stable in PHP 8
        $names = array_map(fn ($s) => $s['name'], $byPhoto);
        $dish = preg_replace_callback('~^(Dried|Fresh|Grilled|Fried|Smoked|Sweet|Native|Rice|Coconut|Local) ~', fn ($x) => mb_strtolower($x[0]), (string) ($t['foods'][0]['name'] ?? ''));
        $food = $dish !== '' ? 'Local food like ' . $dish . ', festivals and how to get there.' : 'Local food, festivals and how to get there.';
        // three spot names when they fit, else two; thin towns add a fourth name or a dish to reach 120 characters
        $metaDesc = '';
        foreach ([[3, false], [2, false], [4, false], [3, true], [4, true], [2, true]] as [$k, $withFood]) {
            $d = 'Tourist spots in ' . $display . ', ' . $prov . ': ' . implode(', ', array_slice($names, 0, $k)) . '. '
                . ($withFood ? $food : 'Local food, festivals and how to get there.');
            if (mb_strlen($d) > 156) continue;
            if (mb_strlen($d) >= 120) { $metaDesc = $d; break; }
            if (mb_strlen($d) > mb_strlen($metaDesc)) $metaDesc = $d;
        }
        if ($metaDesc === '') $metaDesc = $clip('Tourist spots in ' . $display . ', ' . $prov . ': ' . implode(', ', array_slice($names, 0, 2)) . '. Local food, festivals and how to get there.', 156);
        if (mb_strlen($metaDesc) < 120) $metaDesc = $clip($metaDesc . ' ' . $t['lede'], 156);

        $built[] = "$place -> /$slug ($withPhoto/" . count($spots) . ' spot photos, ' . count($blocks) . ' blocks)';
        if (!$apply) continue;

        DB::transaction(function () use ($phrase, $slug, $cl, $h1, $metaTitle, $metaDesc, $t, $faq, $blocks, $enc, $authorId, $spots, $town, $prov, $display, $fitSubtitle) {
            $kw = DB::table('rg_keywords')->where('slug', $slug)->first();
            if ($kw && ($kw->notes ?? '') !== 'town-research') throw new RuntimeException("$slug exists and was not made by this tool");
            $kwId = $kw ? $kw->id : DB::table('rg_keywords')->insertGetId([
                'phrase' => $phrase, 'slug' => $slug, 'search_volume_monthly' => 0, 'keyword_difficulty' => 0, 'cluster_tag' => $cl,
                'category' => 'resort', 'intent' => 'informational', 'notes' => 'town-research', 'status' => 'active', 'listing_capacity_top' => 10,
                'base_price_gp' => 100, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $pageRow = [
                'keyword_id' => $kwId, 'author_id' => $authorId($cl), 'slug' => $slug, 'title' => $h1, 'meta_title' => $metaTitle, 'meta_description' => $metaDesc,
                'h1' => $h1, 'subtitle' => $fitSubtitle($t['lede']), 'tldr' => implode("\n", array_map(fn ($b) => '* ' . rtrim(trim($b), '.') . '.', $t['summary'] ?? [])),
                'wwww_json' => $enc(['why' => $t['why'] ?? '', 'when' => $t['when'] ?? '', 'where' => $t['where_to_base'] ?? '', 'whom' => $t['who'] ?? '']),
                'faq_json' => $enc($faq), 'is_published' => 1, 'is_primary' => 1, 'updated_at' => now(),
            ];
            $page = DB::table('rg_seo_pages')->where('slug', $slug)->first();
            if ($page) DB::table('rg_seo_pages')->where('id', $page->id)->update($pageRow);
            else $page = (object) ['id' => DB::table('rg_seo_pages')->insertGetId($pageRow + ['published_at' => now(), 'created_at' => now(), 'pageviews_30d' => 0, 'pageviews_total' => 0])];
            DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $page->id)->delete();
            foreach ($blocks as $i => [$type, $p]) {
                DB::table('rg_content_blocks')->insert(['owner_type' => 'seo_page', 'owner_id' => $page->id, 'sort_order' => $i + 1, 'block_type' => $type, 'payload_json' => $enc($p), 'created_at' => now(), 'updated_at' => now()]);
            }
            // tourist-spot library: spots with a photo, for region pages and other guides of the area
            foreach ($spots as $s) {
                if ($s['photo'] === '') continue;
                $mediaId = DB::table('rg_media')->where('path', ltrim(substr($s['photo'], strlen('/storage/')), '/'))->value('id');
                if (!$mediaId) continue;
                $spotSlug = Str::slug($s['name'] . ' ' . $town . ' ' . $prov);
                $row = ['name' => $s['name'], 'location' => $display, 'region_label' => $prov, 'cluster_tag' => DB::table('rg_keywords')->where('id', $kwId)->value('cluster_tag'),
                    'keyword_id' => $kwId, 'media_id' => $mediaId, 'description' => $s['desc'], 'status' => 'published', 'updated_at' => now()];
                if (DB::table('rg_tourist_spots')->where('slug', $spotSlug)->exists()) DB::table('rg_tourist_spots')->where('slug', $spotSlug)->update($row);
                else DB::table('rg_tourist_spots')->insert($row + ['slug' => $spotSlug, 'created_at' => now()]);
            }
        });
    }
}
if ($apply) Cache::flush();
echo count($built) . " pages " . ($apply ? 'built' : 'ready') . ":\n  " . implode("\n  ", $built) . "\n";
echo count($waiting) . " towns waiting for photos:\n  " . implode("\n  ", $waiting) . "\n";
