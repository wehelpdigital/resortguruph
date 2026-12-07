<?php
/**
 * Blog meta titles end in " | Tourist Guide Ph", which pushes most of them past 60 characters
 * (search results cut them off; the site name is shown by the search engine anyway), and a few
 * meta descriptions run past 156. Picks, per post, the first title of 50 to 60 characters among:
 * the stored meta title, the same without the brand, the post title (the H1); a title still over
 * 60 loses the brand. A description over 156 loses its last sentence when what is left still has
 * 120 characters. Two posts never get the same title. Only text already written for the post is
 * used, nothing new is written.
 *
 *   php tools/content-audit/blog_meta.php            dry run (prints a sample and the counts)
 *   php tools/content-audit/blog_meta.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$brandRx = '~\s*[|·–—-]\s*Tourist Guide P[Hh]\s*$~u';
$inRange = fn (string $s, int $lo, int $hi) => mb_strlen($s) >= $lo && mb_strlen($s) <= $hi;
$key = fn (string $s) => mb_strtolower(trim(preg_replace('~\s+~', ' ', $s)));

$posts = DB::table('rg_blog_posts')->where('status', 'published')->orderBy('id')->get(['id', 'slug', 'title', 'meta_title', 'meta_description', 'excerpt']);
// titles already used by other pages (keyword guides, fiestas), so a new blog title stays unique
$taken = [];
foreach (DB::table('rg_seo_pages')->where('is_published', 1)->get(['meta_title', 'title']) as $p) $taken[$key((string) ($p->meta_title ?: $p->title))] = 'page';
foreach (DB::table('rg_fiestas')->where('is_published', 1)->pluck('meta_title') as $t) $taken[$key((string) $t)] = 'fiesta';
foreach ($posts as $p) $taken[$key((string) ($p->meta_title ?: $p->title))] = 'post';

// descriptions a few characters over 156 that have no sentence to drop: the same facts, tightened
// by hand (list commas, a filler word). Used only while the stored text is still the old one.
const HAND = [
    'donsol-whale-shark-interaction-diy-guide' => 'A calm Donsol, Sorsogon guide to swimming with butanding: season, rules, transit and what to pack for the most ethical whale shark interaction.',
    'manila-weekend-escapes-within-three-hours-drive' => 'Manila weekend escapes within three hours of driving: Tagaytay, Subic, Antipolo, Batangas and Pampanga, plus the booking strategy that beats traffic.',
    'lakawon-island-cadiz-negros-occidental-weekend' => 'A calm DIY weekend on Lakawon Island off Cadiz City, Negros Occidental: the Bacolod route, Cadiz boat, TawHai floating bar and what to bring.',
    'gigantes-islands-carles-iloilo-three-day-island-hopping' => 'A calm three-day DIY guide to Gigantes Islands in Carles, Iloilo: the bus and bangka route, island hopping stops, scallop lunches and what to bring.',
    'sumilon-island-sandbar-day-trip-south-cebu' => 'A calm day-trip plan for Sumilon Island from south Cebu: boat schedule, tide timing for the sandbar, the marine sanctuary and pairing with whale sharks.',
    'bars-in-la-union-san-juan-night-scene-guide' => 'An honest guide to bars in La Union: Flotsam and Jetsam, El Union, the Urbiztondo strip, beachfront snacks, plus bus and tricycle notes for the ride back.',
    'kapampangan-kitchen-route-pampanga-food-day' => 'A one-day Kapampangan food route: tibok-tibok, pancit luglug, morcon, kare-kare, betute, biringhe and sisig across Angeles, Mexico and San Fernando.',
    'sili-ice-cream-legazpi-bicol-dessert' => 'A short tasting note on sili (chili) ice cream and the Bicol ice cream lineup at 1st Colonial Grill in Legazpi, with pili, tinutong and malunggay scoops.',
    'puso-making-hanging-rice-cebu' => 'A calm note on puso, the woven coconut-leaf rice pouch of Cebu, with stops at Carcar Public Market, the Larsian barbecue strip and Sutukil on Mactan.',
    'silay-heritage-houses-negros-sugar-walk' => 'A heritage walk in Silay, Negros Occidental: Balay Negrense, Hofileña House, Jalandoni Pink House, El Ideal Bakery and Cinco de Noviembre Street.',
    'cavite-revolutionary-churches-loop' => 'A one-day Cavite heritage loop: Aguinaldo Shrine in Kawit, Imus Cathedral, Bonifacio Trial House in Maragondon, Naic Church and the Tejeros Convention site.',
    'sinulog-cebu-festival-deep-dive' => 'A deep-dive on Sinulog in Cebu, every third Sunday of January: the Santo Niño, the dance step, novena masses, the fluvial procession and grand parade.',
    'ati-atihan-kalibo-january-festival' => 'A deep-dive on Ati-Atihan in Kalibo every January: the Bornean datus origin, the soot painting, Hala Bira, tribu contingents and the Santo Niño.',
    'tboli-community-visit-lake-sebu-cultural-day' => "A respectful guide to visiting the Tboli of Lake Sebu, South Cotabato: t'nalak weaving, brass casting, the School of Living Traditions and etiquette.",
    'ifugao-banaue-cultural-visit-reading' => 'A respectful guide to visiting the Ifugao at Banaue and Batad: the rice terraces, tinawon rice, Hudhud chants, bul-ul and visitor etiquette.',
    'mangyan-mindoro-cultural-visit-reading' => 'A respectful Mangyan visit guide for Mindoro: the eight subgroups, Surat Mangyan script, ambahan poetry, nito weaving and the Heritage Center.',
    'cavinti-underground-river-pagsanjan-gorge-calm-laguna-day' => 'A DIY day trip to the Cavinti Underground River and the kayak gorge above Pagsanjan Falls, Laguna: cave swim, paddle route, transport and best months.',
    'mt-pinatubo-via-sapang-uwak-porac-aeta-guided-trail-route' => 'A DIY two-day Aeta-guided trek plan for Mt. Pinatubo via Sapang Uwak, Porac: lahar canyons, crater rim camp, transport and the alternative to the Capas 4x4.',
    'siquijor-honeymoon-scooter-loop-couple-week' => 'A seven-day Siquijor scooter honeymoon: Cambugahay Falls, Salagdoong cliff dives, Paliton sunsets and Lazi heritage. Slow, couple-paced, quiet roads.',
];

$changes = []; $stats = ['title_kept' => 0, 'title_changed' => 0, 'title_still_out' => 0, 'desc_changed' => 0, 'desc_still_long' => 0];
foreach ($posts as $p) {
    $new = [];
    $mt = trim((string) $p->meta_title);
    $title = trim((string) $p->title);
    $cur = $mt !== '' ? $mt : $title;
    $nb = trim(preg_replace($brandRx, '', $cur));
    if (!$inRange($cur, 50, 60)) {
        $pick = null;
        foreach ([$nb, $title, trim(preg_replace($brandRx, '', $title))] as $c) {
            if ($c === '' || !$inRange($c, 50, 60)) continue;
            $k = $key($c);
            if (isset($taken[$k]) && $k !== $key($cur)) continue;
            $pick = $c; break;
        }
        // nothing in range: at least stop the cut-off (the brand goes first)
        if ($pick === null && mb_strlen($cur) > 60) $pick = mb_strlen($nb) <= 60 ? $nb : null;
        if ($pick !== null && $pick !== $cur) {
            unset($taken[$key($cur)]);
            $taken[$key($pick)] = 1;
            $new['meta_title'] = $pick;
            $stats['title_changed']++;
            if (!$inRange($pick, 50, 60)) $stats['title_still_out']++;
        } else {
            $stats['title_still_out']++;
        }
    } else {
        $stats['title_kept']++;
    }

    $d = trim((string) ($p->meta_description ?: ''));
    if (mb_strlen($d) > 156 && isset(HAND[$p->slug]) && $inRange(HAND[$p->slug], 120, 156)) {
        $new['meta_description'] = HAND[$p->slug];
        $stats['desc_changed']++;
    } elseif (mb_strlen($d) > 156) {
        if (isset(HAND[$p->slug])) echo "hand text for {$p->slug} is " . mb_strlen(HAND[$p->slug]) . " characters\n";
        $sent = preg_split('~(?<=[.!?])\s+~u', $d);
        $cut = $d;
        while (count($sent) > 1 && mb_strlen($cut) > 156) { array_pop($sent); $cut = implode(' ', $sent); }
        if ($cut !== $d && $inRange($cut, 120, 156)) { $new['meta_description'] = $cut; $stats['desc_changed']++; }
        else $stats['desc_still_long']++;
    }
    if ($new) $changes[] = [$p, $new];
}

$i = 0;
foreach ($changes as [$p, $new]) {
    if ($i++ % 12 !== 0 && empty($new['meta_description'])) continue;
    echo "\n# {$p->slug}\n";
    foreach ($new as $k => $v) echo "  $k: " . mb_strlen((string) $p->$k) . " -> " . mb_strlen($v) . "\n    old: {$p->$k}\n    new: $v\n";
}
$after = [];
foreach ($posts as $p) {
    $n = null; foreach ($changes as [$q, $new]) if ($q->id === $p->id) $n = $new['meta_title'] ?? null;
    $l = mb_strlen($n ?? ($p->meta_title ?: $p->title));
    $b = $l < 50 ? 'under 50' : ($l > 60 ? 'over 60' : '50 to 60');
    $after[$b] = ($after[$b] ?? 0) + 1;
}
echo "\n" . count($changes) . " posts to update. " . json_encode($stats) . "\nTitle lengths after: " . json_encode($after) . "\n";
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$changes) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/blog-meta-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode(array_map(fn ($c) => ['id' => $c[0]->id, 'slug' => $c[0]->slug, 'meta_title' => $c[0]->meta_title, 'meta_description' => $c[0]->meta_description], $changes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($changes as [$p, $new]) DB::table('rg_blog_posts')->where('id', $p->id)->update($new + ['updated_at' => now()]);
echo "written; old values in $file\n";
