<?php
/**
 * Builds the "Tourist Spots in {Province}" page from the province overview object(s) in the
 * research files ("type": "province") plus the province's town research: the best spots across
 * its towns (with checked photos), a directory of the town guides, foods and festivals from the
 * towns, history, getting there and FAQ. Skips provinces whose slug already belongs to a page
 * this tool did not make. Run after build_pages.php (it links the town pages that exist).
 *
 *   php tools/destination-research/build_province.php <data.json> [more.json ...] [--apply]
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

$apply = in_array('--apply', $argv, true);
$files = array_values(array_filter(array_slice($argv, 1), fn ($a) => !str_starts_with($a, '--')));
// every research file is read so a province gets all its towns whichever files are named
$all = glob(__DIR__ . '/data/*.json');
$towns = []; $overview = [];
$provName = require __DIR__ . '/province_name.php';
foreach (array_unique(array_merge($files, $all)) as $f) {
    foreach (json_decode(file_get_contents($f), true) ?: [] as $o) {
        if (!empty($o['province'])) $o['province'] = $provName($o['province']);
        if (($o['type'] ?? '') === 'province') { if (in_array($f, $files, true) || !isset($overview[$o['province']])) $overview[$o['province']] = $o; }
        elseif (!empty($o['town'])) $towns[$o['province']][$o['town']] = $o;
    }
}
$wanted = [];
foreach ($files as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $o) if (!empty($o['province'])) $wanted[$provName($o['province'])] = true;

$CLUSTER = require __DIR__ . '/clusters.php';
$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$enc = fn ($a) => json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$maps = fn (string $q) => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q . ', Philippines');
$photo = function (string $name, string $town, string $prov) {
    foreach ([[$name, $town], [$name, $prov]] as [$n, $pl]) { // not by name alone: many towns share a spot name
        $src = GuideHtml::subjectPhoto('place', $n, $pl);
        if ($src !== '' && GuideHtml::usable($src)) return $src;
    }
    return '';
};
$clip = function (string $s, int $max) {
    $s = trim(preg_replace('~\s+~', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    $cut = mb_substr($s, 0, $max);
    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.') . '.';
};

$report = [];
foreach (array_keys($wanted) as $prov) {
    $ov = $overview[$prov] ?? null;
    if (!$ov) { $report[] = "$prov: no province overview yet"; continue; }
    $cl = $CLUSTER($prov);
    $slug = Str::slug('tourist spots in ' . $prov);
    $existing = DB::table('rg_keywords')->where('slug', $slug)->first();
    if ($existing && ($existing->notes ?? '') !== 'town-research') {
        // an older, hand-made page keeps its content; it only gets the directory of the new town guides
        $old = DB::table('rg_seo_pages')->where('slug', $slug)->first(['id']);
        $items = [];
        foreach ($towns[$prov] ?? [] as $tn => $t) {
            $ts = Str::slug('tourist spots in ' . (strcasecmp($tn, $prov) === 0 ? "$tn Town" : $tn) . ' ' . $prov);
            $pg = DB::table('rg_seo_pages')->where('slug', $ts)->where('is_published', 1)->first(['id', 'subtitle']);
            if (!$pg) continue;
            $hero = json_decode((string) DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $pg->id)->where('block_type', 'hero_slider')->value('payload_json'), true);
            if (!empty($hero['images'][0]['src'])) $items[] = ['title' => 'Tourist spots in ' . $tn, 'url' => '/' . $ts, 'image' => $hero['images'][0]['src'], 'eyebrow' => $prov, 'blurb' => mb_strimwidth((string) $pg->subtitle, 0, 120, '…', 'UTF-8')];
        }
        if (!$old || !$items) { $report[] = "$prov: /$slug is an older page, no town guides to add yet"; continue; }
        $payload = ['heading' => 'Towns and cities in ' . $prov, 'intro' => 'A guide for every town we have covered so far, with its spots, food and how to get there.', 'auto_from_cluster' => '', 'exclude_slug' => $slug, 'max' => 60, 'items' => $items];
        $block = DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $old->id)->where('block_type', 'nearby_destinations')->orderBy('sort_order')->first();
        if ($apply) {
            $dir = storage_path('app/content-backups'); @mkdir($dir, 0775, true);
            file_put_contents($dir . '/province-directory-' . $slug . '-' . date('Ymd-His') . '.json', json_encode($block, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if ($block) DB::table('rg_content_blocks')->where('id', $block->id)->update(['payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]);
            else DB::table('rg_content_blocks')->insert(['owner_type' => 'seo_page', 'owner_id' => $old->id, 'sort_order' => (int) DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $old->id)->max('sort_order') + 1, 'block_type' => 'nearby_destinations', 'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'created_at' => now(), 'updated_at' => now()]);
        }
        $report[] = "$prov: /$slug is an older page; " . ($apply ? 'gave it' : 'would give it') . ' a directory of ' . count($items) . ' town guides';
        continue;
    }

    // the town guides that exist, with their lead photo
    $townPages = [];
    foreach ($towns[$prov] ?? [] as $tn => $t) {
        $ts = Str::slug('tourist spots in ' . (strcasecmp($tn, $prov) === 0 ? "$tn Town" : $tn) . ' ' . $prov);
        $pg = DB::table('rg_seo_pages')->where('slug', $ts)->where('is_published', 1)->first(['id', 'subtitle']);
        if (!$pg) continue;
        $hero = json_decode((string) DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $pg->id)->where('block_type', 'hero_slider')->value('payload_json'), true);
        $townPages[$tn] = ['url' => '/' . $ts, 'img' => $hero['images'][0]['src'] ?? '', 'lede' => (string) $pg->subtitle];
    }
    // best spots: the first two photographed spots of every town, up to twelve
    $spots = [];
    foreach ($towns[$prov] ?? [] as $tn => $t) {
        $k = 0;
        foreach ($t['spots'] ?? [] as $s) {
            if ($k >= 2) break;
            $src = $photo($s['name'], $tn, $prov);
            if ($src === '') continue;
            $spots[] = $s + ['photo' => $src, 'town' => $tn];
            $k++;
        }
    }
    $spots = array_slice($spots, 0, 12);
    if (count($spots) < 3) { $report[] = "$prov: only " . count($spots) . " photographed spots, waiting"; continue; }

    $blocks = [];
    $add = function (string $type, array $p) use (&$blocks) { $blocks[] = [$type, $p]; };
    $add('subtitle_intro', ['text' => $ov['lede']]);
    $add('social_share', ['align' => 'between']);
    $add('we_recommend_band', []);
    $add('tldr_card', ['body' => implode("\n", array_map(fn ($b) => '* ' . rtrim(trim($b), '.') . '.', $ov['summary'] ?? []))]);
    $add('wwww_card', ['why' => $ov['why'] ?? '', 'when' => $ov['when'] ?? '', 'where' => $ov['where_to_base'] ?? '', 'whom' => $ov['who'] ?? '']);
    $slides = [];
    foreach (array_slice(array_reverse($spots), 0, 4) as $s) {
        $meta = GuideHtml::mediaMeta($s['photo']);
        $slides[] = ['src' => $s['photo'], 'alt' => $s['name'], 'caption_title' => $s['name'] . ', ' . $s['town'], 'caption' => (string) ($meta['credit'] ?? ''), 'credit_url' => (string) ($meta['source_url'] ?? '')];
    }
    $add('hero_slider', ['style' => 'fullbleed', 'eyebrow_title' => '', 'eyebrow_subtitle' => '', 'height' => 'md', 'autoplay' => true, 'interval' => 6500, 'images' => $slides]);
    $html = '<section><div><h2>Tourist spots in ' . $e($prov) . '</h2><p>' . $e('The places most visitors plan their trip around, town by town. Each town has its own guide below with the full list.') . '</p></div><div>';
    foreach ($spots as $s) {
        $more = isset($townPages[$s['town']]) ? '<a href="' . $e($townPages[$s['town']]['url']) . '">More in ' . $e($s['town']) . '</a>' : '';
        $html .= '<article><img src="' . $e($s['photo']) . '" alt="' . $e($s['name']) . '"><div><h3>' . $e($s['name']) . '</h3>'
            . '<p>' . $e($s['desc']) . ' (' . $e($s['town']) . ')</p>' . (!empty($s['tip']) ? '<p>' . $e($s['tip']) . '</p>' : '')
            . '<a href="' . $e($maps($s['name'] . ', ' . $s['town'] . ', ' . $prov)) . '">Open in Google Maps</a>' . $more . '</div></article>';
    }
    $add('custom_html', ['html' => $html . '</div></section>']);
    if ($townPages) {
        $items = [];
        foreach ($townPages as $tn => $tp) if ($tp['img'] !== '') $items[] = ['title' => 'Tourist spots in ' . $tn, 'url' => $tp['url'], 'image' => $tp['img'], 'eyebrow' => $prov, 'blurb' => mb_strimwidth($tp['lede'], 0, 120, '…', 'UTF-8')];
        $add('nearby_destinations', ['heading' => 'Towns and cities in ' . $prov, 'intro' => 'A guide for every town we have covered so far, with its spots, food and how to get there.', 'auto_from_cluster' => '', 'exclude_slug' => $slug, 'max' => 60, 'items' => $items]);
    }
    if (!empty($ov['history']['body'])) {
        $add('place_history', ['eyebrow' => 'Local history', 'heading' => $ov['history']['heading'] ?? ('A short history of ' . $prov), 'body' => $ov['history']['body'],
            'citation_label' => !empty($ov['history']['source']) ? (parse_url($ov['history']['source'], PHP_URL_HOST) ?: 'Source') : '', 'citation_url' => $ov['history']['source'] ?? '']);
    }
    $fest = []; $foods = []; $seenFood = [];
    foreach ($towns[$prov] ?? [] as $tn => $t) {
        foreach ($t['festivals'] ?? [] as $f) $fest[] = $f + ['town' => $tn];
        foreach ($t['foods'] ?? [] as $f) { $k = GuideHtml::nameKey($f['name']); if (!isset($seenFood[$k])) { $seenFood[$k] = true; $foods[] = $f + ['town' => $tn]; } }
    }
    if ($fest) {
        $f = '<section><div><h2>Notable festivals in ' . $e($prov) . '</h2><p>' . $e('The town fiestas and festivals worth planning a visit around.') . '</p></div><div>';
        foreach (array_slice($fest, 0, 8) as $fe) $f .= '<article><div>' . (!empty($fe['when']) ? '<div><svg></svg>' . $e($fe['when']) . '</div>' : '') . '<h3>' . $e($fe['name']) . '</h3><p>' . $e($fe['desc']) . ' (' . $e($fe['town']) . ')</p></div></article>';
        $add('custom_html', ['html' => $f . '</div></section>']);
    }
    if ($foods) $add('foods_to_try', ['heading' => 'Foods to try in ' . $prov, 'intro' => '', 'items' => array_map(fn ($fo) => ['name' => $fo['name'], 'where' => $fo['where'] ?? $fo['town'], 'blurb' => $fo['desc'], 'image' => ''], array_slice($foods, 0, 10))]);
    $faq = array_values(array_filter($ov['faq'] ?? [], fn ($q) => !empty($q['question']) && !empty($q['answer'])));
    if ($faq) $add('faq', ['heading' => 'Frequently asked questions about ' . $prov, 'items' => $faq]);
    if (!empty($ov['tags'])) {
        $colors = ['amber', 'rose', 'emerald', 'indigo', 'cyan', 'violet'];
        $add('tag_pills', ['label' => 'What you will find', 'items' => array_map(fn ($tag, $i) => ['text' => $tag, 'color' => $colors[$i % 6]], array_values($ov['tags']), array_keys(array_values($ov['tags'])))]);
    }
    if (!empty($ov['local_tip'])) $add('local_tip', ['eyebrow' => 'Local tip for ' . $prov, 'body' => $ov['local_tip'], 'color' => 'amber']);
    $add('map_embed', ['heading' => 'Where is ' . $prov . '?', 'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($prov . ', Philippines') . '&output=embed', 'height' => 420]);
    if (!empty($ov['getting_there']['methods'])) {
        $add('how_to_get_to', ['heading' => 'How to get to ' . $prov, 'intro' => $ov['getting_there']['intro'] ?? '', 'methods' => array_map(fn ($m) => [
            'icon' => in_array($m['icon'] ?? '', ['plane', 'ferry', 'boat', 'bus', 'car', 'train'], true) ? $m['icon'] : 'car',
            'color' => ['plane' => 'blue', 'ferry' => 'cyan', 'boat' => 'cyan', 'bus' => 'amber', 'car' => 'emerald', 'train' => 'violet'][$m['icon'] ?? 'car'] ?? 'blue',
            'title' => $m['title'], 'subtitle' => $m['subtitle'] ?? '', 'detail' => $m['detail'] ?? ''], $ov['getting_there']['methods']), 'footer' => $ov['getting_there']['footer'] ?? '']);
    }
    $add('related_blogs', ['heading' => 'More reads on ' . $prov, 'intro' => '', 'auto_from_keywords' => array_values(array_unique(array_merge([$prov], array_slice(array_keys($townPages), 0, 6)))), 'max' => 3, 'items' => []]);
    $AUTHOR = ['north-luzon' => 'Jasper Cruz', 'bicol' => 'Jasper Cruz', 'visayas' => 'Joaquin Reyes', 'palawan' => 'Joaquin Reyes', 'mindanao' => 'Miguel "Migs" Santos', 'batangas' => 'Bea Villanueva', 'laguna' => 'Bea Villanueva'];
    $aname = $AUTHOR[$cl] ?? 'Maria Clara Mendoza';
    foreach (DB::table('rg_content_blocks')->where('block_type', 'author')->pluck('payload_json') as $pj) { $ap = json_decode($pj, true); if (($ap['name'] ?? '') === $aname) { $add('author', $ap); break; } }
    $add('reviews_band', ['heading' => 'What travelers are saying']);

    $h1 = 'Tourist Spots in ' . $prov;
    // the first title of 50 to 60 characters, else the longest that fits 60 (same rule as tools/content-audit/fiesta_meta.php)
    $tCands = [$h1 . ': Where to Go and What to Eat', $h1 . ': Things to Do and Local Food', $h1 . ': Things to Do and Eat', $h1 . ': Things to Do', $h1];
    $metaTitle = collect($tCands)->first(fn ($c) => mb_strlen($c) >= 50 && mb_strlen($c) <= 60)
        ?? collect($tCands)->filter(fn ($c) => mb_strlen($c) <= 60)->sortByDesc(fn ($c) => mb_strlen($c))->first() ?? $h1;
    // name fewer spots rather than cut the sentence short
    $metaDesc = null;
    for ($n = 3; $n >= 1 && $metaDesc === null; $n--) {
        $d = 'Tourist spots in ' . $prov . ': ' . implode(', ', array_slice(array_column($spots, 'name'), 0, $n)) . ', plus a guide to every town, local food and festivals.';
        if (mb_strlen($d) <= 156) $metaDesc = $d;
    }
    $metaDesc ??= $clip('Tourist spots in ' . $prov . ', with a guide to every town, local food and festivals.', 156);
    $report[] = "$prov -> /$slug (" . count($spots) . ' spots, ' . count($townPages) . ' town guides, ' . count($blocks) . ' blocks)';
    if (!$apply) continue;
    DB::transaction(function () use ($existing, $slug, $prov, $cl, $h1, $metaTitle, $metaDesc, $ov, $faq, $blocks, $enc, $aname, $fitSubtitle) {
        $kwId = $existing ? $existing->id : DB::table('rg_keywords')->insertGetId([
            'phrase' => 'tourist spots in ' . strtolower($prov), 'slug' => $slug, 'search_volume_monthly' => 0, 'keyword_difficulty' => 0, 'cluster_tag' => $cl,
            'category' => 'resort', 'intent' => 'informational', 'notes' => 'town-research', 'status' => 'active', 'listing_capacity_top' => 10, 'base_price_gp' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $row = ['keyword_id' => $kwId, 'author_id' => DB::table('rg_authors')->where('name', $aname)->value('id'), 'slug' => $slug, 'title' => $h1, 'meta_title' => $metaTitle,
            'meta_description' => $metaDesc, 'h1' => $h1, 'subtitle' => $fitSubtitle($ov['lede']), 'tldr' => implode("\n", array_map(fn ($b) => '* ' . rtrim(trim($b), '.') . '.', $ov['summary'] ?? [])),
            'wwww_json' => $enc(['why' => $ov['why'] ?? '', 'when' => $ov['when'] ?? '', 'where' => $ov['where_to_base'] ?? '', 'whom' => $ov['who'] ?? '']),
            'faq_json' => $enc($faq), 'is_published' => 1, 'is_primary' => 1, 'updated_at' => now()];
        $page = DB::table('rg_seo_pages')->where('slug', $slug)->first();
        if ($page) DB::table('rg_seo_pages')->where('id', $page->id)->update($row);
        else $page = (object) ['id' => DB::table('rg_seo_pages')->insertGetId($row + ['published_at' => now(), 'created_at' => now(), 'pageviews_30d' => 0, 'pageviews_total' => 0])];
        DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $page->id)->delete();
        foreach ($blocks as $i => [$type, $p]) DB::table('rg_content_blocks')->insert(['owner_type' => 'seo_page', 'owner_id' => $page->id, 'sort_order' => $i + 1, 'block_type' => $type, 'payload_json' => $enc($p), 'created_at' => now(), 'updated_at' => now()]);
    });
}
if ($apply) Cache::flush();
echo implode("\n", $report) . "\n";
