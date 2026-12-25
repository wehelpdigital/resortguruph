<?php

namespace App\Services;

use App\Support\GuideHtml;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The item pages of the four hubs (What to Eat, What to Buy, What to Do,
 * Cultures to Meet) at /{hub path}/{item slug}.
 *
 * - The items and their short notes come from each hub controller's
 *   categories() (the same list the hub cards use).
 * - The written page content lives in database/data/hub_items/{hub}.json,
 *   keyed by item slug: title, meta_title, meta_description, intro,
 *   sections [{heading, body}], where [{place, note}], tips, faq [{q, a}],
 *   photo_queries, sources. Optional "match": terms used to find the item in
 *   the town research. Items with an intro and two or more sections are
 *   "written": indexable and in the sitemap. The others still get a page
 *   (description + photos) marked noindex.
 * - Photos: the checked subject photo first (database/data/subject_photos.json,
 *   with its credit in rg_media), then the hub's own rg-media/{hub}/{slug}-N files.
 */
class HubItems
{
    public const HUBS = [
        'foods' => [
            'path' => 'filipino-food-dishes-what-to-eat',
            'route' => 'foods.index',
            'controller' => \App\Http\Controllers\FoodsController::class,
            'label' => 'What to Eat',
            'noun' => 'dish',
            'kinds' => ['food', 'hub-foods'],
            'where_heading' => 'Where to try it',
            'towns_heading' => 'Where to find it in our town guides',
            'related_heading' => 'More dishes to try',
        ],
        'buys' => [
            'path' => 'philippine-souvenirs-pasalubong-what-to-buy',
            'route' => 'buys.index',
            'controller' => \App\Http\Controllers\BuysController::class,
            'label' => 'What to Buy',
            'noun' => 'pasalubong',
            'kinds' => ['hub-buys', 'food'],
            'where_heading' => 'Where to buy it',
            'towns_heading' => 'Where to find it in our town guides',
            'related_heading' => 'More to bring home',
        ],
        'activities' => [
            'path' => 'philippine-tourist-activities-adventures-what-to-do',
            'route' => 'activities.index',
            'controller' => \App\Http\Controllers\ActivitiesController::class,
            'label' => 'What to Do',
            'noun' => 'activity',
            'kinds' => ['hub-activities'],
            'where_heading' => 'Where to do it',
            'towns_heading' => 'Where to do it in our town guides',
            'related_heading' => 'More things to do',
        ],
        'cultures' => [
            'path' => 'philippine-tribes-ethnic-groups-cultures-to-meet',
            'route' => 'cultures.index',
            'controller' => \App\Http\Controllers\CulturesController::class,
            'label' => 'Cultures to Meet',
            'noun' => 'people',
            'kinds' => ['hub-cultures'],
            'where_heading' => 'Where to meet them',
            'towns_heading' => 'In our town guides',
            'related_heading' => 'More peoples and cultures',
        ],
    ];

    /**
     * Item pages show only photos with a known free licence (rg_media credit): photos
     * without one are not spread to new pages (house rule), even though the hub card
     * already shows them. true would also show the hub's own uncredited files; those
     * never go into og:image or the ImageObject JSON-LD either way.
     */
    public const SHOW_UNCREDITED = false;

    /** Group names that are also place names: not searched for in the town research. */
    private const NO_TOWN_SEARCH = [
        'cultures' => ['palawan', 'bukidnon', 'bago', 'sama', 'sangil', 'sangir', 'ata-negros', 'ata-davao', 'kalagan', 'tagalog', 'cebuano'],
        'activities' => ['festival-tourism', 'staycations', 'mega-mall-shopping', 'live-music', 'nightclubbing', 'karaoke-ktv', 'bowling-billiards', 'escape-rooms', 'casino-gaming'],
    ];

    /** Search terms for items whose names do not read like the way towns mention them. */
    private const TERMS = [
        'foods' => [
            'vigan-empanada' => ['vigan empanada', 'batac empanada', 'empanada'],
            'longganisa-regional' => ['longganisa', 'longaniza'],
            'kwek-kwek' => ['kwek-kwek', 'kwek kwek', 'tokneneng'],
            'fishball' => ['fishball', 'fish ball', 'squidball', 'kikiam'],
            'lumpia-shanghai' => ['lumpia shanghai', 'lumpiang shanghai'],
            'suman' => ['suman'],
            'tamales' => ['tamales'],
            'salagubang' => ['salagubang', 'abal-abal'],
            'etag-kiniing' => ['etag', 'kiniing'],
            'kbl' => ['kadyos baboy langka', 'kbl'],
            'sutukil' => ['sutukil', 'su-tu-kil'],
            'puso-hanging-rice' => ['hanging rice', 'puso rice'],
            'bam-i' => ['bam-i', 'bihon guisado bisaya'],
            'beef-rendang' => ['rendang'],
            'sinunong' => ['sinugno', 'sinunog'],
            'sinantol' => ['sinantol', 'ginataang santol'],
            'tokwa-baboy' => ["tokwa't baboy", 'tokwa at baboy'],
            'kalamay' => ['kalamay', 'calamay'],
            'pancit-canton' => ['pancit canton', 'pansit canton'],
            'chicken-inasal' => ['inasal'],
            'la-paz-batchoy' => ['batchoy'],
            'halo-halo' => ['halo-halo', 'halo halo'],
            'lechon' => ['lechon'],
        ],
        'buys' => [
            'cebu-dried-mangoes' => ['dried mango', 'dried mangoes'],
            'cebu-otap' => ['otap'],
            'bicol-pili-nuts' => ['pili nut', 'pili nuts', 'pili tart', 'pili candy', 'mazapan de pili'],
            'bacolod-barquillos' => ['barquillos', 'barquillo'],
            'guimaras-mangoes' => ['guimaras mango', 'guimaras mangoes'],
            'kapeng-barako' => ['kapeng barako', 'barako coffee', 'barako'],
            'asin-tibuok' => ['asin tibuok', 'tibuok'],
            'tultul-dokdok' => ['tultul', 'dokdok'],
            'asin-sa-bubu' => ['asin sa bubu'],
            'sagada-arabica' => ['sagada coffee', 'sagada arabica'],
            'sulu-civet-coffee' => ['kahawa sug', 'civet coffee'],
            'cordillera-heritage-rice' => ['heirloom rice', 'tinawon', 'unoy'],
            'malagos-chocolate' => ['malagos'],
            'sukang-paombong' => ['sukang paombong'],
            'sukang-iloko' => ['sukang iloko', 'sukang iloco'],
            'davao-puyat-durian' => ['puyat durian'],
            'camiguin-lanzones' => ['lanzones'],
            'tnalak-cloth' => ["t'nalak", 'tnalak'],
            'inabel-iloko' => ['inabel', 'abel iloko', 'abel weaving'],
            'yakan-tennun' => ['yakan weaving', 'yakan weave', 'yakan cloth', 'tennun'],
            'pina-cloth' => ['pina cloth', 'piña cloth', 'pina weaving', 'piña weaving', 'pina fabric', 'piña fabric'],
            'hablon' => ['hablon'],
            'dagmay' => ['dagmay'],
            'mabal-tabih' => ['mabal tabih'],
            'pis-syabit' => ['pis syabit'],
            'basey-tikog-mats' => ['tikog'],
            'merida-banaca' => ['banaca'],
            'burnay-jars' => ['burnay'],
            'paete-woodcarvings' => ['woodcarving', 'wood carving', 'woodcarvers', 'paete'],
            'pampanga-parol' => ['parol', 'giant lantern'],
            'marikina-leather-shoes' => ['marikina shoes', 'shoe museum', 'leather shoes'],
            'palawan-south-sea-pearls' => ['south sea pearl', 'south sea pearls'],
            'capiz-shell-products' => ['capiz shell', 'capiz shells'],
            'lumban-embroidery' => ['lumban embroidery', 'calado'],
            'tabaco-scissors' => ['tabaco scissors', 'blacksmith'],
            'balingasag-pottery' => ['balingasag pottery'],
            'siquijor-lana' => ['lana oil', 'love potion', 'healing oil'],
            'bohol-calamay' => ['calamay', 'kalamay'],
            'silay-piaya' => ['piaya'],
            'binagol-leyte' => ['binagol'],
            'moron-leyte' => ['moron'],
            'camiguin-pastel' => ['camiguin pastel', 'vjandep'],
            'tuguegarao-chicharabao' => ['chicharabao'],
            'carcar-chicharon' => ['chicharon', 'chicharron'],
            'palapa-maranao' => ['palapa'],
            'budbud-kabog' => ['budbud kabog'],
            'iligan-cheddar-halaya' => ['cheddar halaya', 'ube halaya'],
            'good-shepherd-ube-jam' => ['good shepherd', 'ube jam'],
        ],
        'activities' => [
            'scuba-diving' => ['scuba', 'dive site', 'dive sites', 'diving'],
            'snorkeling-island-hopping' => ['snorkeling', 'snorkelling', 'island hopping', 'island-hopping'],
            'canyoneering' => ['canyoneering', 'canyoning'],
            'spelunking' => ['spelunking', 'caving', 'cave tour', 'cave tours'],
            'hiking-mountaineering' => ['hiking', 'hike', 'trek', 'trekking', 'mountaineering', 'summit'],
            'volcano-trekking' => ['volcano', 'crater'],
            'whale-shark-watching' => ['whale shark', 'whale sharks', 'butanding'],
            'dolphin-whale-watching' => ['dolphin', 'dolphins', 'whale watching'],
            'sardine-run' => ['sardine run', 'sardines'],
            'firefly-cruising' => ['firefly', 'fireflies'],
            'mambabatok-tattoos' => ['mambabatok', 'batok', 'traditional tattoo', 'hand-tapped tattoo'],
            'heritage-walking-tours' => ['heritage walk', 'walking tour', 'heritage district', 'heritage houses', 'calle crisologo'],
            'hot-spring-bathing' => ['hot spring', 'hot springs', 'mud spring'],
            'waterfall-jumping' => ['cliff jumping', 'cliff jump', 'jump off'],
            'whitewater-rafting' => ['rafting', 'whitewater', 'white water'],
            'river-tubing' => ['tubing'],
            'bamboo-rafting' => ['bamboo raft', 'bamboo rafting'],
            'sea-kayaking' => ['kayak', 'kayaking'],
            'sup-paddleboarding' => ['paddleboard', 'paddle board', 'stand-up paddle', 'sup'],
            'ziplining' => ['zipline', 'zip line', 'zip-line'],
            'paragliding' => ['paragliding'],
            'bird-watching' => ['bird watching', 'birdwatching', 'birding'],
            'camping-glamping' => ['camping', 'campsite', 'glamping'],
            'visita-iglesia' => ['visita iglesia', 'pilgrimage', 'pilgrims'],
            'agritourism' => ['farm tour', 'pick-your-own', 'agritourism', 'strawberry farm'],
            'bioluminescent-plankton' => ['bioluminescent', 'plankton'],
            'paraw-sailing' => ['paraw'],
            'kiteboarding' => ['kiteboarding', 'kitesurfing'],
            'skimboarding' => ['skimboarding', 'skimboard'],
            'freediving' => ['freediving', 'free diving', 'freedive'],
            'river-trekking' => ['river trekking', 'river trek'],
            'sandboarding' => ['sandboarding', 'sand dunes'],
            'atv-offroading' => ['atv', '4x4'],
            'rock-climbing' => ['rock climbing', 'bouldering'],
            'horseback-riding' => ['horseback', 'horse ride', 'horse riding'],
            'canopy-walk' => ['canopy walk', 'hanging bridge'],
            'wildlife-safari' => ['safari', 'wildlife sanctuary'],
            'golfing' => ['golf'],
            'spa-wellness' => ['spa', 'massage', 'hilot'],
            'oceanariums' => ['oceanarium', 'aquarium', 'marine park'],
            'theme-parks' => ['theme park', 'amusement park'],
            'water-parks' => ['water park', 'waterpark'],
            'museum-art-tours' => ['museum', 'art gallery'],
            'cultural-shows' => ['cultural show', 'folk dance'],
            'weaving-pottery' => ['weaving', 'weavers', 'pottery', 'potters'],
            'bambike-tours' => ['bambike', 'bamboo bike'],
            'sunset-cruises' => ['sunset cruise', 'dinner cruise'],
            'food-tours' => ['food crawl', 'food tour'],
            'brewery-tours' => ['brewery', 'distillery'],
            'deep-sea-fishing' => ['game fishing', 'sport fishing', 'deep sea fishing'],
            'helmet-diving' => ['helmet diving', 'sea walking', 'seawalk'],
            'parasailing' => ['parasailing'],
            'jet-skiing' => ['jet ski', 'banana boat'],
            'wakeboarding' => ['wakeboarding', 'wakeboard'],
            'surfing' => ['surfing', 'surf', 'surfers', 'surf break'],
            'mountain-biking' => ['mountain biking', 'mountain bike', 'bike trail'],
            'trail-running' => ['trail run', 'trail running'],
            'longboarding' => ['longboarding', 'ligiron'],
            'bungee-jumping' => ['bungee', 'canyon swing'],
            'rappelling' => ['rappelling', 'rappel', 'abseiling'],
            'indigenous-games' => ['wooden scooter', 'bamboo stilts'],
        ],
        'cultures' => [
            'aeta' => ['aeta', 'ayta'],
            'agta' => ['agta'],
            'ati' => ['ati'],
            'badjao' => ['badjao', 'bajau', 'sama dilaut', 'sama-bajau', 'bajao'],
            'blaan' => ["b'laan", 'blaan'],
            'tboli' => ["t'boli", 'tboli'],
            'ifugao' => ['ifugao'],
            'igorot' => ['igorot'],
            'kankanaey' => ['kankanaey', 'kankana-ey', 'kankanay'],
            'ibaloi' => ['ibaloi', 'ibaloy'],
            'ilongot' => ['ilongot', 'bugkalot'],
            'tingguian' => ['tingguian', 'itneg', 'tinguian'],
            'manobo' => ['manobo'],
            'mangyan' => ['mangyan', 'hanunuo', 'iraya', 'buhid', 'tadyawan', 'alangan'],
            'subanen' => ['subanen', 'subanon'],
            'maranao' => ['maranao'],
            'maguindanaon' => ['maguindanaon'],
            'tausug' => ['tausug'],
            'yakan' => ['yakan'],
            'ivatan' => ['ivatan'],
            'tagbanwa' => ['tagbanwa'],
            'batak' => ['batak'],
            'suludnon' => ['suludnon', 'panay bukidnon', 'tumandok'],
            'eskaya' => ['eskaya'],
            'mamanwa' => ['mamanwa'],
            'higaonon' => ['higaonon'],
            'talaandig' => ['talaandig'],
            'mandaya' => ['mandaya'],
            'mansaka' => ['mansaka'],
            'bagobo' => ['bagobo', 'tagabawa'],
            'dumagat' => ['dumagat'],
            'ilocano' => ['ilocano', 'ilokano'],
            'kapampangan' => ['kapampangan'],
            'bicolano' => ['bicolano', 'bikolano'],
            'hiligaynon' => ['ilonggo', 'hiligaynon'],
            'waray' => ['waray'],
            'pangasinense' => ['pangasinense'],
            'kalinga' => ['kalinga'],
            'bontoc' => ['bontoc', 'bontok'],
        ],
    ];

    private static array $catCache = [];
    private static array $contentCache = [];

    public static function hubs(): array
    {
        return self::HUBS;
    }

    public static function cfg(string $hub): ?array
    {
        return self::HUBS[$hub] ?? null;
    }

    /** Root-relative URL of an item page. */
    public static function url(string $hub, string $slug): string
    {
        $cfg = self::HUBS[$hub] ?? null;
        return $cfg ? '/' . $cfg['path'] . '/' . $slug : '';
    }

    /** The hub key for a hub path ("/filipino-food-dishes-what-to-eat" => "foods"), or null. */
    public static function hubForPath(string $path): ?string
    {
        $path = trim((string) preg_replace('~^https?://[^/]+~i', '', $path), '/');
        foreach (self::HUBS as $hub => $cfg) {
            if ($cfg['path'] === $path) return $hub;
        }
        return null;
    }

    /** Root-relative URL of the hub page. */
    public static function hubUrl(string $hub): string
    {
        $cfg = self::HUBS[$hub] ?? null;
        return $cfg ? '/' . $cfg['path'] : '';
    }

    /** The hub's categories with items (from its controller, once per request). */
    public static function categories(string $hub): array
    {
        if (isset(self::$catCache[$hub])) return self::$catCache[$hub];
        $cfg = self::HUBS[$hub] ?? null;
        if (!$cfg) return [];
        try {
            $cats = app($cfg['controller'])->categories();
        } catch (\Throwable $e) {
            $cats = [];
        }
        return self::$catCache[$hub] = $cats;
    }

    /** ['item' => [...], 'category' => [...]] or null. */
    public static function find(string $hub, string $slug): ?array
    {
        foreach (self::categories($hub) as $cat) {
            foreach ($cat['items'] ?? [] as $it) {
                if (($it['slug'] ?? null) === $slug) return ['item' => $it, 'category' => $cat];
            }
        }
        return null;
    }

    /** database/data/hub_items/{hub}.json, decoded (an empty array while the file is missing or broken). */
    public static function contentFile(string $hub): array
    {
        if (array_key_exists($hub, self::$contentCache)) return self::$contentCache[$hub];
        $file = database_path('data/hub_items/' . $hub . '.json');
        $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
        return self::$contentCache[$hub] = is_array($data) ? $data : [];
    }

    /** The written content of an item, normalised, or null when there is none worth a page. */
    public static function content(string $hub, string $slug): ?array
    {
        $c = self::contentFile($hub)[$slug] ?? null;
        if (!is_array($c)) return null;
        $str = fn ($v) => is_string($v) ? trim($v) : '';
        $sections = [];
        foreach ((array) ($c['sections'] ?? []) as $s) {
            if (!is_array($s) || $str($s['body'] ?? '') === '') continue;
            $sections[] = ['heading' => $str($s['heading'] ?? ''), 'body' => $str($s['body'])];
        }
        $where = [];
        foreach ((array) ($c['where'] ?? []) as $w) {
            if (is_array($w) && $str($w['place'] ?? '') !== '') $where[] = ['place' => $str($w['place']), 'note' => $str($w['note'] ?? '')];
        }
        $faq = [];
        foreach ((array) ($c['faq'] ?? []) as $f) {
            if (is_array($f) && $str($f['q'] ?? '') !== '' && $str($f['a'] ?? '') !== '') $faq[] = ['q' => $str($f['q']), 'a' => $str($f['a'])];
        }
        $list = fn ($v) => array_values(array_filter(array_map(fn ($x) => is_string($x) ? trim($x) : '', (array) $v), fn ($x) => $x !== ''));
        $out = [
            'title' => $str($c['title'] ?? ''),
            'meta_title' => $str($c['meta_title'] ?? ''),
            'meta_description' => $str($c['meta_description'] ?? ''),
            'intro' => $str($c['intro'] ?? ''),
            'sections' => $sections,
            'where' => $where,
            'tips' => $list($c['tips'] ?? []),
            'faq' => $faq,
            'photo_queries' => $list($c['photo_queries'] ?? []),
            'sources' => array_values(array_filter($list($c['sources'] ?? []), fn ($u) => preg_match('~^https?://~i', $u))),
            'match' => $list($c['match'] ?? []),
        ];
        $out['written'] = $out['intro'] !== '' && count($sections) >= 2;
        return $out;
    }

    public static function written(string $hub, string $slug): bool
    {
        return (bool) (self::content($hub, $slug)['written'] ?? false);
    }

    /** Last change of the hub's content file. */
    public static function contentModified(string $hub): ?int
    {
        $file = database_path('data/hub_items/' . $hub . '.json');
        return is_file($file) ? \App\Support\ContentDates::modified($file) : null;
    }

    /** Last change of one item's page (dateModified / lastmod), from App\Support\ContentDates. */
    public static function itemModified(string $hub, string $slug): ?int
    {
        return \App\Support\ContentDates::modified(database_path('data/hub_items/' . $hub . '.json'), $slug);
    }

    /** When one item's page was first published (datePublished), or null. */
    public static function itemPublished(string $hub, string $slug): ?int
    {
        return \App\Support\ContentDates::published(database_path('data/hub_items/' . $hub . '.json'), $slug);
    }

    /** Every written item page: [['hub', 'slug', 'url', 'modified']] (for the sitemap). */
    public static function writtenPages(): array
    {
        $out = [];
        foreach (array_keys(self::HUBS) as $hub) {
            $known = [];
            foreach (self::categories($hub) as $cat) foreach ($cat['items'] ?? [] as $it) $known[(string) ($it['slug'] ?? '')] = true;
            foreach (array_keys(self::contentFile($hub)) as $slug) {
                if (!isset($known[$slug]) || !self::written($hub, (string) $slug)) continue;
                $out[] = ['hub' => $hub, 'slug' => (string) $slug, 'url' => self::url($hub, (string) $slug), 'modified' => self::itemModified($hub, (string) $slug)];
            }
        }
        return $out;
    }

    /** The checked subject photo for an item ('' when none). */
    public static function subjectPhoto(string $hub, string $name): string
    {
        $name = trim((string) preg_replace('~\(.*?\)~', '', $name));
        foreach (self::HUBS[$hub]['kinds'] ?? [] as $kind) {
            $src = GuideHtml::subjectPhoto($kind, $name);
            if ($src !== '' && GuideHtml::usable($src)) return $src;
        }
        return '';
    }

    /**
     * The item's photos, each once: [['src', 'credit', 'source_url', 'caption', 'licensed']], plus 'author' and
     * 'license_url' for a photo the content file credits itself.
     * The item's own `photo` in database/data/hub_items/{hub}.json leads (src, caption, author, license,
     * license_url, source: a free licence, credited there, so it needs no rg_media row); then the checked
     * subject photo (its credit is known); the hub's own files follow.
     */
    public static function photos(string $hub, array $item): array
    {
        // the credits come from rg_media (one query per photo): cached for an hour
        $own = self::ownPhoto($hub, (string) ($item['slug'] ?? ''));
        $key = 'hub_item_photos_v2_' . $hub . '_' . ($item['slug'] ?? '') . '_' . md5(json_encode([$item['images'] ?? [], self::SHOW_UNCREDITED, $own]));
        try {
            return Cache::remember($key, 3600, fn () => self::findPhotos($hub, $item));
        } catch (\Throwable $e) {
            return self::findPhotos($hub, $item);
        }
    }

    /**
     * The hub controllers' categories with each item's own credited `photo` (database/data/hub_items/{hub}.json)
     * first in its `images`, so the hub grid, related cards and search show it too.
     */
    public static function withOwnPhotos(string $hub, array $cats): array
    {
        foreach ($cats as &$cat) {
            foreach ($cat['items'] ?? [] as $i => $it) {
                $own = self::ownPhoto($hub, (string) ($it['slug'] ?? ''));
                if (!$own) continue;
                $rest = array_values(array_filter((array) ($it['images'] ?? []), fn ($u) => preg_replace('~^https?://[^/]+(?=/storage/)~i', '', (string) $u) !== $own['src']));
                $cat['items'][$i]['images'] = array_merge([$own['src']], $rest);
            }
        }
        unset($cat);
        return $cats;
    }

    /** The `photo` an item's content entry credits itself, when its file is there and its licence is free; else null. */
    public static function ownPhoto(string $hub, string $slug): ?array
    {
        $p = self::contentFile($hub)[$slug]['photo'] ?? null;
        if (!is_array($p)) return null;
        $p = array_map(fn ($v) => is_string($v) ? trim($v) : '', $p);
        if (($p['src'] ?? '') === '' || ($p['author'] ?? '') === '' || !preg_match('~^(cc[ -]by(-sa)?[ -]\d\.\d|cc0|public domain)~i', $p['license'] ?? '')) return null;
        return GuideHtml::usable($p['src']) ? $p : null;
    }

    private static function findPhotos(string $hub, array $item): array
    {
        $cands = [];
        $seen = [];
        $out = [];
        if ($own = self::ownPhoto($hub, (string) ($item['slug'] ?? ''))) {
            $seen[GuideHtml::photoId($own['src'])] = true;
            $out[] = [
                'src' => $own['src'],
                'credit' => 'Photo: ' . $own['author'] . ', ' . (str_contains($own['source'] ?? '', 'wikimedia.org') ? 'Wikimedia Commons' : 'via the source') . ' (' . $own['license'] . ')',
                'source_url' => $own['source'] ?? '',
                'caption' => $own['caption'] ?? '',
                'licensed' => true,
                'author' => $own['author'],
                'license_url' => ($own['license_url'] ?? '') ?: \App\Support\Img::licenseUrl($own['license']),
            ];
        }
        $subject = self::subjectPhoto($hub, (string) ($item['name'] ?? ''));
        if ($subject !== '') $cands[] = $subject;
        foreach ((array) ($item['images'] ?? []) as $u) $cands[] = (string) preg_replace('~^https?://[^/]+(?=/storage/)~i', '', (string) $u);
        foreach ($cands as $src) {
            if ($src === '' || !GuideHtml::usable($src)) continue;
            $id = GuideHtml::photoId($src);
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $meta = GuideHtml::mediaMeta($src) ?: [];
            $credit = trim((string) ($meta['credit'] ?? ''));
            $sourceUrl = trim((string) ($meta['source_url'] ?? ''));
            $licensed = (bool) preg_match('~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i', $credit . ' ' . $sourceUrl);
            if (!$licensed && !self::SHOW_UNCREDITED) continue;
            $out[] = [
                'src' => $src,
                'credit' => $licensed ? $credit : '',
                'source_url' => $licensed ? $sourceUrl : '',
                'caption' => trim((string) ($meta['caption'] ?? '')),
                'licensed' => $licensed,
            ];
        }
        return $out;
    }

    /** Up to $n other items of the same category, written and photographed ones first. */
    public static function related(string $hub, array $category, string $slug, int $n = 8): array
    {
        $rows = [];
        foreach ($category['items'] ?? [] as $i => $it) {
            $s = (string) ($it['slug'] ?? '');
            if ($s === '' || $s === $slug) continue;
            $photo = '';
            foreach ((array) ($it['images'] ?? []) as $u) {
                $u = (string) preg_replace('~^https?://[^/]+(?=/storage/)~i', '', (string) $u);
                if (GuideHtml::usable($u)) { $photo = $u; break; }
            }
            if ($photo === '') $photo = self::subjectPhoto($hub, (string) ($it['name'] ?? ''));
            $written = self::written($hub, $s);
            $rows[] = [
                'slug' => $s,
                'name' => (string) ($it['name'] ?? ''),
                'note' => (string) ($it['note'] ?? ''),
                'where' => (string) ($it['where'] ?? ''),
                'url' => self::url($hub, $s),
                'photo' => $photo,
                'written' => $written,
                'rank' => ($written ? 0 : 2) + ($photo !== '' ? 0 : 1) + $i / 1000,
            ];
        }
        usort($rows, fn ($a, $b) => $a['rank'] <=> $b['rank']);
        return array_slice($rows, 0, $n);
    }

    /** The words a town page would use for this item. */
    public static function terms(string $hub, array $item, ?array $content = null): array
    {
        $slug = (string) ($item['slug'] ?? '');
        if (in_array($slug, self::NO_TOWN_SEARCH[$hub] ?? [], true)) return [];
        if ($content && !empty($content['match'])) return $content['match'];
        if (isset(self::TERMS[$hub][$slug])) return self::TERMS[$hub][$slug];
        $name = trim((string) preg_replace('~\(.*?\)~', '', (string) ($item['name'] ?? '')));
        $parts = preg_split('~\s*(?:/|&|,| and )\s*~i', $name) ?: [];
        $terms = [];
        foreach ($parts as $p) {
            $p = mb_strtolower(trim($p));
            if (mb_strlen($p) >= 4) $terms[] = $p;
        }
        $fromSlug = str_replace('-', ' ', $slug);
        if (mb_strlen($fromSlug) >= 4 && !in_array($fromSlug, $terms, true)) $terms[] = $fromSlug;
        return array_values(array_unique($terms));
    }

    /**
     * Published town guides that mention the item (its foods, spots or festivals, from the
     * town research in tools/destination-research/data): [['town', 'province', 'url', 'what']].
     */
    public static function towns(string $hub, array $item, ?array $content = null, int $limit = 12): array
    {
        $slug = (string) ($item['slug'] ?? '');
        $index = self::townIndex($hub);
        $rows = $index[$slug] ?? [];
        if (!$rows) return [];
        $published = self::publishedTownSlugs();
        $out = [];
        foreach ($rows as $r) {
            if (!isset($published[$r['slug']])) continue;
            $out[] = ['town' => $r['town'], 'province' => $r['province'], 'url' => '/' . $r['slug'], 'what' => $r['what']];
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    /** slug => true for the published town guides (cached 1 hour). */
    private static function publishedTownSlugs(): array
    {
        try {
            return Cache::remember('hub_items_town_pages_v1', 3600, function () {
                return DB::table('rg_seo_pages')->where('is_published', 1)->where('slug', 'like', 'tourist-spots-in-%')
                    ->pluck('slug')->mapWithKeys(fn ($s) => [(string) $s => true])->all();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * item slug => towns that mention it, best matches first, for one hub. Built from the
     * town research files once a day (or when they or the content file change).
     */
    private static function townIndex(string $hub): array
    {
        $dir = base_path('tools/destination-research/data');
        $files = is_dir($dir) ? (glob($dir . '/*.json') ?: []) : [];
        if (!$files) return [];
        $stamp = 0;
        foreach ($files as $f) $stamp = max($stamp, (int) @filemtime($f));
        $stamp = max($stamp, (int) self::contentModified($hub));
        $key = 'hub_items_towns_v1_' . $hub . '_' . $stamp;
        try {
            return Cache::remember($key, 86400, fn () => self::buildTownIndex($hub, $files));
        } catch (\Throwable $e) {
            report($e);
            // do not rescan every request after a failure
            try { Cache::put($key, [], 600); } catch (\Throwable $e2) {}
            return [];
        }
    }

    private static function buildTownIndex(string $hub, array $files): array
    {
        // the fields searched per hub, with a weight: a dish named on the town's food
        // list counts more than a passing mention in a description
        $fields = [
            'foods' => [['foods', 'name', 3], ['foods', 'desc', 1], ['festivals', 'name', 2], ['spots', 'name', 1]],
            'buys' => [['foods', 'name', 3], ['foods', 'desc', 1], ['spots', 'name', 2], ['spots', 'desc', 1], ['festivals', 'name', 2], ['festivals', 'desc', 1]],
            'activities' => [['spots', 'name', 2], ['spots', 'type', 2], ['spots', 'desc', 1], ['spots', 'tip', 1]],
            'cultures' => [['spots', 'name', 2], ['spots', 'desc', 1], ['festivals', 'name', 2], ['festivals', 'desc', 1], ['_', 'history', 1], ['_', 'lede', 1]],
        ][$hub] ?? [];
        if (!$fields) return [];

        $patterns = [];
        foreach (self::categories($hub) as $cat) {
            foreach ($cat['items'] ?? [] as $it) {
                $slug = (string) ($it['slug'] ?? '');
                $terms = self::terms($hub, $it, self::content($hub, $slug));
                if ($slug === '' || !$terms) continue;
                $alts = array_map(fn ($t) => str_replace([' ', '\-', "'"], ['[\s-]+', '[\s-]*', "['\u{2019}]?"], preg_quote($t, '~')), $terms);
                usort($alts, fn ($a, $b) => strlen($b) <=> strlen($a));
                $patterns[$slug] = '~(?<![\p{L}\p{N}])(?:' . implode('|', $alts) . ')(?![\p{L}\p{N}])~iu';
            }
        }

        $hits = [];
        foreach ($files as $file) {
            $rows = json_decode((string) @file_get_contents($file), true);
            if (!is_array($rows)) continue;
            foreach ($rows as $t) {
                if (!is_array($t) || empty($t['town']) || empty($t['province'])) continue;
                $town = trim((string) $t['town']);
                $prov = trim((string) preg_replace_callback('~ (Del|De|Y) ~', fn ($m) => strtolower($m[0]), (string) $t['province']));
                $display = strcasecmp($town, $prov) === 0 ? $town . ' Town' : $town;
                $pageSlug = Str::slug('tourist spots in ' . $display . ' ' . $prov);
                foreach ($patterns as $slug => $re) {
                    $score = 0;
                    $what = [];
                    foreach ($fields as [$list, $field, $weight]) {
                        $entries = $list === '_' ? [$t] : (is_array($t[$list] ?? null) ? $t[$list] : []);
                        foreach ($entries as $e) {
                            $v = is_array($e) ? ($e[$field] ?? '') : '';
                            // some fields (history) are lists of paragraphs or objects
                            if (is_array($v)) { $flat = []; array_walk_recursive($v, function ($x) use (&$flat) { if (is_string($x)) $flat[] = $x; }); $v = implode(' ', $flat); }
                            $text = (string) $v;
                            if ($text === '' || !preg_match($re, $text)) continue;
                            $score += $weight;
                            if ($list !== '_' && isset($e['name']) && count($what) < 3 && !in_array($e['name'], $what, true)) $what[] = (string) $e['name'];
                        }
                    }
                    if ($score <= 0) continue;
                    $prev = $hits[$slug][$pageSlug] ?? null;
                    if ($prev && $prev['score'] >= $score) continue;
                    $hits[$slug][$pageSlug] = ['town' => $display === $town ? $town : $display, 'province' => $prov, 'slug' => $pageSlug, 'what' => $what, 'score' => $score];
                }
            }
        }
        $out = [];
        foreach ($hits as $slug => $towns) {
            $towns = array_values($towns);
            usort($towns, fn ($a, $b) => [$b['score'], $a['province'], $a['town']] <=> [$a['score'], $b['province'], $b['town']]);
            $out[$slug] = array_slice($towns, 0, 40);
        }
        return $out;
    }
}
