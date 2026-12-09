<?php

namespace App\Http\Controllers;

use App\Models\RgFiesta;
use Illuminate\Support\Facades\Cache;

/**
 * Activities hub at /philippine-tourist-activities-adventures-what-to-do.
 *
 * Categories + activity items live as a static array — the surface is a
 * directory listing, not a CMS, so a DB-backed CRUD is overkill for
 * Phase 1. When we want owner-submitted activity providers, we'll move
 * each item into rg_activity_items and seed from this array.
 *
 * The Festival Tourism card pulls 3 fiesta covers off RgFiesta so it
 * always shows current festival photography and stays in sync as new
 * fiestas get covers added.
 */
class ActivitiesController extends Controller
{
    use \App\Http\Controllers\Concerns\RendersBlockableHub;

    public function index()
    {
        // Three fiesta covers used as the rotating background for the
        // Festival Tourism card. Prefer iconic / well-known fiestas
        // first; fall back to the first three published rows with a
        // cover image if any of the named ones aren't seeded yet.
        $fiestaCovers = Cache::remember('activities-fiesta-covers', 600, function () {
            $preferred = ['sinulog', 'masskara', 'panagbenga', 'ati-atihan', 'dinagyang', 'kadayawan'];
            $rows = RgFiesta::query()
                ->where('is_published', true)
                ->whereNotNull('cover_image_path')
                ->get(['slug', 'cover_image_path'])
                ->keyBy('slug');

            $picks = [];
            foreach ($preferred as $slug) {
                if ($rows->has($slug) && count($picks) < 3) {
                    $picks[] = $rows[$slug]->coverUrl();
                }
            }
            if (count($picks) < 3) {
                foreach ($rows as $row) {
                    if (count($picks) >= 3) break;
                    if (in_array($row->coverUrl(), $picks, true)) continue;
                    $picks[] = $row->coverUrl();
                }
            }
            return $picks;
        });

        $cats = $this->categories();
        $svc = app(\App\Services\HubLocationSearch::class);
        $blockView = $this->renderHubBlocks('activities', ['categories' => $cats, 'searchIndex' => $svc->build('activities', $cats), 'featured' => $svc->featured('activities', $cats), 'hubTags' => $svc->tags('activities', $cats)]);
        if ($blockView) return $blockView;
        return view('activities.index', [
            'categories' => $cats,
            'fiestaCovers' => $fiestaCovers,
            'fiestasUrl' => route('fiestas.index'),
        ]);
    }

    /**
     * The six tourist-activity categories shown on the hub. `theme`
     * controls the per-card accent. Each item carries a stable `slug`
     * so disk-based image files line up by name; `description` is a
     * one-line Filipino-blogger blurb shown under the activity name on
     * the card. Description text is filled in by the
     * activities_research.json data file and applied via
     * ApplyActivityResearchSeeder so we can iterate copy without
     * touching this controller.
     *
     * Intros and descriptions follow the Resort Guru content rules:
     * no em-dashes, no banned AI vocab, no peso prices, RJ Dexplorer
     * DIY-traveler voice.
     */
    public function categories(): array
    {
        // Optional override data from the research seeder. If
        // descriptions have been researched and applied to the JSON
        // file, they win over the static defaults in $items below.
        $researchPath = database_path('data/activities_research.json');
        $research = is_file($researchPath)
            ? json_decode(file_get_contents($researchPath), true) ?: []
            : [];

        $cats = [
            [
                'key' => 'water',
                'label' => 'Water Adventures',
                'icon' => '🌊',
                'theme' => 'water',
                'intro' => 'Reefs, wrecks, rivers, hot springs, waterfalls. The Philippines has more shoreline than most countries have land, and just about every kind of water activity is on the menu somewhere along it.',
                'items' => [
                    ['slug' => 'scuba-diving', 'name' => 'Scuba Diving', 'note' => 'Reef, wreck, muck, and blackwater diving'],
                    ['slug' => 'freediving', 'name' => 'Freediving'],
                    ['slug' => 'snorkeling-island-hopping', 'name' => 'Snorkeling & Island Hopping'],
                    ['slug' => 'canyoneering', 'name' => 'Canyoneering / Canyoning'],
                    ['slug' => 'surfing', 'name' => 'Surfing'],
                    ['slug' => 'whitewater-rafting', 'name' => 'Whitewater Rafting'],
                    ['slug' => 'wakeboarding', 'name' => 'Wakeboarding & Kneeboarding'],
                    ['slug' => 'kiteboarding', 'name' => 'Kiteboarding / Kitesurfing'],
                    ['slug' => 'sea-kayaking', 'name' => 'Sea Kayaking'],
                    ['slug' => 'sup-paddleboarding', 'name' => 'Stand-Up Paddleboarding (SUP)'],
                    ['slug' => 'jet-skiing', 'name' => 'Jet Skiing & Banana Boating'],
                    ['slug' => 'flyboarding', 'name' => 'Flyboarding'],
                    ['slug' => 'parasailing', 'name' => 'Parasailing'],
                    ['slug' => 'river-trekking', 'name' => 'River Trekking / Wading'],
                    ['slug' => 'skimboarding', 'name' => 'Skimboarding'],
                    ['slug' => 'paraw-sailing', 'name' => 'Sailing / Paraw Sailing'],
                    ['slug' => 'whale-shark-watching', 'name' => 'Whale Shark Snorkeling / Watching'],
                    ['slug' => 'sardine-run', 'name' => 'Sardine Run Diving / Snorkeling'],
                    ['slug' => 'dolphin-whale-watching', 'name' => 'Dolphin & Whale Watching'],
                    ['slug' => 'hot-spring-bathing', 'name' => 'Hot Spring & Mud Pool Bathing'],
                    ['slug' => 'waterfall-jumping', 'name' => 'Waterfall Jumping'],
                    ['slug' => 'bioluminescent-plankton', 'name' => 'Bioluminescent Plankton Tours'],
                    // subwing removed 2026-12-08: no source ties it to an operator in the Philippines
                    ['slug' => 'bamboo-rafting', 'name' => 'Bamboo Rafting'],
                    ['slug' => 'river-tubing', 'name' => 'River Tubing / Water Tubing'],
                    ['slug' => 'deep-sea-fishing', 'name' => 'Deep Sea Fishing / Game Fishing'],
                    ['slug' => 'helmet-diving', 'name' => 'Helmet Diving / Sea Walking'],
                    ['slug' => 'e-foiling', 'name' => 'E-foiling / Hydrofoiling'],
                    ['slug' => 'underwater-scooter', 'name' => 'Underwater Scooter'],
                    ['slug' => 'mermaid-swimming', 'name' => 'Mermaid Swimming Lessons'],
                ],
            ],
            [
                'key' => 'land',
                'label' => 'Land Adventures',
                'icon' => '⛰️',
                'theme' => 'land',
                'intro' => 'Volcanoes you can climb in a weekend, caves you can crawl through, sand dunes you can ride down, and trails that go for days. Land adventures are how the Philippines builds memory.',
                'items' => [
                    ['slug' => 'hiking-mountaineering', 'name' => 'Hiking & Mountaineering'],
                    ['slug' => 'volcano-trekking', 'name' => 'Volcano Trekking'],
                    ['slug' => 'atv-offroading', 'name' => 'ATV & 4x4 Off-Roading'],
                    ['slug' => 'spelunking', 'name' => 'Spelunking (Cave Exploration)'],
                    ['slug' => 'sandboarding', 'name' => 'Sandboarding'],
                    ['slug' => 'rock-climbing', 'name' => 'Rock Climbing & Bouldering'],
                    ['slug' => 'mountain-biking', 'name' => 'Mountain Biking'],
                    ['slug' => 'ziplining', 'name' => 'Ziplining'],
                    ['slug' => 'camping-glamping', 'name' => 'Camping & Glamping'],
                    ['slug' => 'survival-bushcraft', 'name' => 'Survival Training / Bushcraft Camps'],
                    ['slug' => 'dirt-biking', 'name' => 'Dirt Biking / Motocross'],
                    ['slug' => 'horseback-riding', 'name' => 'Horseback Riding'],
                    ['slug' => 'canopy-walk', 'name' => 'Canopy Walk / Tree Top Adventures'],
                    ['slug' => 'bungee-jumping', 'name' => 'Bungee Jumping / Canyon Swing'],
                    ['slug' => 'rappelling', 'name' => 'Rappelling / Abseiling'],
                    ['slug' => 'longboarding', 'name' => 'Downhill Longboarding / Ligiron Racing'],
                    ['slug' => 'trail-running', 'name' => 'Trail Running / Eco-Trail Racing'],
                ],
            ],
            [
                'key' => 'nature',
                'label' => 'Nature, Wildlife & Flora',
                'icon' => '🦅',
                'theme' => 'nature',
                'intro' => "The Philippines is one of the world's megadiverse countries, and much of its wildlife and plant life is found nowhere else. Watch birds, tarsiers and fireflies in the wild, walk through old forests and botanical gardens, and go with licensed local guides who keep a respectful distance.",
                'items' => [
                    ['slug' => 'bird-watching', 'name' => 'Bird Watching'],
                    ['slug' => 'wildlife-safari', 'name' => 'Wildlife Safari Tours'],
                    ['slug' => 'firefly-cruising', 'name' => 'Firefly River Cruising'],
                    ['slug' => 'tarsier-watching', 'name' => 'Tarsier Watching (Sanctuaries)', 'note' => 'See the Philippine tarsier in forest sanctuaries in Corella, Bohol and on Mt. Matutum, not in roadside cages.'],
                    ['slug' => 'philippine-eagle-center', 'name' => 'Philippine Eagle Center Visit', 'note' => 'See the national bird up close at the Philippine Eagle Foundation\'s center in Malagos, Davao City.'],
                    ['slug' => 'sea-turtle-conservation', 'name' => 'Sea Turtle Conservation & Hatchling Releases', 'note' => 'Visit pawikan hatcheries in Morong and Bagac, Bataan, and see guided hatchling releases in season.'],
                    ['slug' => 'mangrove-eco-tours', 'name' => 'Mangrove Eco Tours & Boardwalks', 'note' => 'Walk or boat through restored mangrove forests in Kalibo, Aklan and Del Carmen, Siargao.'],
                    ['slug' => 'thresher-shark-diving', 'name' => 'Thresher Shark Diving', 'note' => 'Dawn dives at Monad Shoal off Malapascua, Cebu, where pelagic thresher sharks visit cleaning stations.'],
                    ['slug' => 'manta-ray-encounters', 'name' => 'Manta Ray Encounters', 'note' => 'Dive the Manta Bowl in Ticao Pass, Masbate, home of the country\'s largest known reef manta gathering.'],
                    ['slug' => 'dugong-watching', 'name' => 'Dugong Watching', 'note' => 'Snorkel near dugongs in the Tagbanua waters of Calawit, northern Busuanga, Palawan, with community rangers.'],
                    ['slug' => 'marine-sanctuary-snorkeling', 'name' => 'Marine Sanctuary Snorkeling', 'note' => 'Snorkel community-run marine sanctuaries such as Apo Island, Negros Oriental, and Balicasag, Bohol.'],
                    ['slug' => 'georeserve-geopark-trails', 'name' => 'Georeserve & Geopark Trails', 'note' => 'Ranger-led karst trails at Masungi Georeserve, Rizal, and geosites of the Bohol Island UNESCO Global Geopark.'],
                    ['slug' => 'rare-flora-treks', 'name' => 'Rare Flora Treks (Rafflesia & Pitcher Plants)', 'note' => 'Guided treks to Rafflesia blooms and pitcher plants in Antique, Quezon, Apayao and Davao Oriental.'],
                    ['slug' => 'bat-watching', 'name' => 'Bat Watching (Sanctuaries & Roosts)', 'note' => 'Watch fruit bats leave their roosts at dusk at the Monfort Bat Sanctuary on Samal Island, Davao del Norte.'],
                    ['slug' => 'tree-planting-voluntourism', 'name' => 'Tree & Mangrove Planting (Voluntourism)', 'note' => 'Join tree and mangrove planting at Masungi in Rizal, Bakhawan in Aklan, Del Carmen in Siargao and Mt. Matutum.'],
                ],
            ],
            [
                'key' => 'air',
                'label' => 'Air Adventures',
                'icon' => '🪂',
                'theme' => 'air',
                'intro' => 'A birds-eye view of the Philippines, from the slow drift of a paramotor to a tandem skydive over a coral reef. The angles from above re-frame how big this country really is.',
                'items' => [
                    ['slug' => 'paragliding', 'name' => 'Paragliding'],
                    ['slug' => 'skydiving', 'name' => 'Skydiving'],
                    ['slug' => 'ultralight-flying', 'name' => 'Ultralight Flying'],
                    ['slug' => 'hot-air-ballooning', 'name' => 'Hot Air Ballooning'],
                    ['slug' => 'helicopter-tours', 'name' => 'Helicopter Aerial Tours'],
                    ['slug' => 'paramotoring', 'name' => 'Paramotoring'],
                    // gyrocopter-flying removed 2026-12-07: its only tourist operator (Ronda, Cebu) has closed and no other could be found
                    ['slug' => 'sky-walk', 'name' => 'Sky Walk'],
                ],
            ],
            [
                'key' => 'entertainment',
                'label' => 'Entertainment, Casinos & Theme Parks',
                'icon' => '🎪',
                'theme' => 'entertainment',
                'intro' => 'When you want the day to be loud, lit, and fully planned. Theme parks, integrated resorts, KTV rooms, and after-dark spots that keep the city humming until sunrise.',
                'items' => [
                    ['slug' => 'casino-gaming', 'name' => 'Casino Gaming & Integrated Resorts'],
                    ['slug' => 'theme-parks', 'name' => 'Theme Parks & Amusement Rides'],
                    ['slug' => 'water-parks', 'name' => 'Water Parks'],
                    ['slug' => 'escape-rooms', 'name' => 'Escape Rooms'],
                    ['slug' => 'interactive-museums', 'name' => 'Interactive Museums & Optical Illusion Art'],
                    ['slug' => 'go-karting', 'name' => 'Go-Karting'],
                    ['slug' => 'paintball-airsoft', 'name' => 'Paintball & Airsoft'],
                    ['slug' => 'target-shooting', 'name' => 'Target Shooting / Firing Ranges'],
                    ['slug' => 'bowling-billiards', 'name' => 'Bowling & Billiards / Pool Halls'],
                    ['slug' => 'karaoke-ktv', 'name' => 'Karaoke / KTV Rooms'],
                    ['slug' => 'nightclubbing', 'name' => 'Nightclubbing & Bar Hopping'],
                    ['slug' => 'live-music', 'name' => 'Live Music Gigs & Concerts'],
                ],
            ],
            [
                'key' => 'cultural',
                'label' => 'Cultural, Arts & Heritage',
                'icon' => '🎭',
                'theme' => 'cultural',
                'intro' => 'The Philippines is a country of layered histories, indigenous craft, and lived religion. Heritage walks, weaving workshops, tattoo pilgrimages, and 7,000 fiestas a year keep all of it visible.',
                'items' => [
                    ['slug' => 'heritage-walking-tours', 'name' => 'Historical & Heritage Walking Tours'],
                    ['slug' => 'bambike-tours', 'name' => 'Bamboo Bike Tours (Bambike)'],
                    ['slug' => 'cultural-shows', 'name' => 'Cultural Shows & Traditional Dance Presentations'],
                    ['slug' => 'theater-musicals', 'name' => 'Theater, Musicals & Stage Plays'],
                    ['slug' => 'museum-art-tours', 'name' => 'Museum & Art Gallery Tours'],
                    ['slug' => 'weaving-pottery', 'name' => 'Traditional Weaving & Pottery Workshops'],
                    ['slug' => 'mambabatok-tattoos', 'name' => 'Traditional Tattoo Tourism (Mambabatok)'],
                    ['slug' => 'indigenous-games', 'name' => 'Indigenous Games (Wooden Scooters, Bamboo Stilts)'],
                    ['slug' => 'visita-iglesia', 'name' => 'Religious Pilgrimages / Visita Iglesia'],
                    ['slug' => 'sabong', 'name' => 'Cockfight Watching (Sabong)'],
                    ['slug' => 'festival-tourism', 'name' => 'Festival Tourism', 'note' => 'Year-round fiestas, by region', 'is_festival_card' => true],
                ],
            ],
            [
                'key' => 'leisure',
                'label' => 'Leisure, Wellness & Lifestyle',
                'icon' => '💆',
                'theme' => 'leisure',
                'intro' => 'For the slower days. Long lunches, hot baths, sunset cruises, mall runs, and the kind of staycation that you book with no plan beyond room service.',
                'items' => [
                    ['slug' => 'spa-wellness', 'name' => 'Spa & Wellness Retreats'],
                    ['slug' => 'mega-mall-shopping', 'name' => 'Mega-Mall Shopping & Retail Therapy'],
                    ['slug' => 'food-tours', 'name' => 'Food Tours / Culinary Crawls / Street Food Tasting'],
                    ['slug' => 'brewery-tours', 'name' => 'Craft Beer Brewery & Distillery Tours'],
                    ['slug' => 'agritourism', 'name' => 'Agritourism, Farm Tours & Pick-and-Pay'],
                    ['slug' => 'staycations', 'name' => 'Staycations & Luxury Resort Lounging'],
                    ['slug' => 'sunset-cruises', 'name' => 'Sunset Dinner Cruises'],
                    ['slug' => 'golfing', 'name' => 'Golfing'],
                    ['slug' => 'oceanariums', 'name' => 'Oceanariums & Marine Parks'],
                ],
            ],
        ];

        // Merge in researched descriptions + on-disk image counts. The
        // view uses `images` to decide whether to render real photos
        // or fall back to the gradient backdrop.
        $imageDir = public_path('storage/rg-media/activities');
        foreach ($cats as &$cat) {
            foreach ($cat['items'] as &$item) {
                $slug = $item['slug'];
                if (isset($research[$slug]['description'])) {
                    $item['description'] = $research[$slug]['description'];
                }
                $images = [];
                if (is_dir($imageDir)) {
                    foreach ([1, 2, 3] as $n) {
                        $candidate = $imageDir . DIRECTORY_SEPARATOR . $slug . '-' . $n . '.jpg';
                        if (is_file($candidate)) {
                            $images[] = asset('storage/rg-media/activities/' . $slug . '-' . $n . '.jpg');
                        }
                    }
                }
                $item['images'] = $images;
            }
            unset($item);
        }
        unset($cat);

        return $cats;
    }
}
