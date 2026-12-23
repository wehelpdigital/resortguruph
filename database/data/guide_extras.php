<?php
// Extra sections for keyword guides whose text lives in the database, read by App\Support\GuideExtras and shown
// near the top of the page by partials/guide-extras. Key: the page slug.
// 'changed': the day the entry was written, for the sitemap's lastmod and the page's "Updated" date. Set it by hand
// when you edit an entry. 'checked': the month the facts were checked, shown on the page.
// 'sections': heading, intro, items (name, where, text, optional map search), outro. 'facts': label => value.
// 'faq': question => answer, added to the page's own FAQ (and its FAQPage data).
// 'replaces_getting': the entry holds the directions, so the lower "How to get to" text is left out (the map stays).
// 'link_label' + 'link_from': the guides that link to this page in their "More of ..." band.
// No prices, no ratings, no ranking. Name only places a source lists.
return [
    'airbnb-in-manila' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Best areas',
        'link_label' => 'Best areas to book an Airbnb in Manila',
        'link_from' => ['resort-in-manila', 'restaurant-in-manila', 'best-restaurant-in-manila', 'where-to-eat-in-manila', 'restaurant-in-malate-manila',
            'tourist-spots-in-metro-manila', 'tourist-spots-in-manila-metro-manila', 'tourist-spots-in-makati-metro-manila',
            'tourist-spots-in-taguig-metro-manila', 'tourist-spots-in-pasay-metro-manila', 'tourist-spots-in-quezon-city-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'Where to book',
                'heading' => 'Best Areas to Book an Airbnb in Manila',
                'intro' => 'For a first trip, book an Airbnb in Makati or BGC, where restaurants and malls are close by. Pick Ermita or Malate for the old city and Manila Bay, Pasay for the airport and Mall of Asia, and Quezon City for food and visits in the north.',
                'items' => [
                    ['name' => 'Makati', 'where' => 'Business district', 'text' => 'The usual choice for a first visit, with malls, restaurants and many condo towers around Ayala Avenue. It costs more than the older parts of Manila.'],
                    ['name' => 'Poblacion', 'where' => 'Makati', 'text' => 'The bar and café quarter of Makati, good for nightlife and smaller budgets. Streets can be loud at night, so ask which side the unit faces.'],
                    ['name' => 'BGC', 'where' => 'Taguig', 'text' => 'A modern district with wide sidewalks where you can walk to dinner. It suits families and work trips, but the old city is a longer ride away.'],
                    ['name' => 'Ermita and Malate', 'where' => 'City of Manila', 'text' => 'Closest to Rizal Park, the National Museum, Intramuros and Manila Bay. Blocks differ a lot here, so read recent reviews and take a ride home late at night.'],
                    ['name' => 'Pasay and the Bay Area', 'where' => 'Pasay', 'text' => 'Handy for an early flight, a concert or a day at Mall of Asia. Check which airport terminal you use, because they are not side by side.'],
                    ['name' => 'Quezon City', 'where' => 'North Metro Manila', 'text' => 'Good for food streets, universities and family visits in the north. Allow about an hour or more to reach Malate, longer in traffic.'],
                ],
                'outro' => 'Before you pay, ask the host if the building allows short stays, what the guest needs to show at the lobby, and whether parking is included.',
            ],
        ],
    ],

    'tourist-spots-in-rosario-batangas' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'How to get there',
        'replaces_getting' => true,
        'link_label' => 'Rosario, Batangas: what to see and how to get there',
        'link_from' => ['tourist-spots-in-batangas', 'tourist-spots-in-padre-garcia-batangas', 'tourist-spots-in-san-juan-batangas', 'tourist-spots-in-lipa-city-batangas',
            'tourist-spots-in-ibaan-batangas', 'tourist-spots-in-taysan-batangas', 'tourist-spots-in-lobo-batangas', 'tourist-spots-in-batangas-city-batangas'],
        'facts_heading' => 'Quick Facts About Rosario',
        'facts' => [
            'Province' => 'Batangas, in the east of the province',
            'Known as' => 'Rice Granary of Batangas',
            'Population' => '131,365 (2024 census)',
            'Barangays' => '48',
            'Town festival' => 'Sinukmani Festival, June 9',
            'Patronal feast' => 'October 7, Our Lady of the Most Holy Rosary',
        ],
        'sections' => [
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How to Get to Rosario, Batangas',
                'intro' => 'Rosario, Batangas is about 128 km from Manila and 23 km from Batangas City, on the road from Lipa to San Juan. The bus from Manila takes about 3 hours. By car, take SLEX and the STAR Tollway, then exit at Ibaan or Lipa.',
                'items' => [
                    ['name' => 'By bus from Manila', 'where' => 'About 3 hours', 'text' => 'Take an ALPS bus between Manila and San Juan, Batangas. It passes along Gualberto Avenue in Rosario, so tell the conductor you are getting off there.'],
                    ['name' => 'By car from Manila', 'where' => 'SLEX and STAR Tollway', 'text' => 'Leave the STAR Tollway at the Ibaan exit and follow the road through Ibaan to Rosario. You can also use the Lipa exit and drive through Padre Garcia.'],
                    ['name' => 'By jeepney from Lipa or Batangas City', 'where' => 'Under an hour', 'text' => 'Jeepneys run regularly between Rosario and both cities. In town, tricycles are the usual way around and to Tombol Hill.'],
                ],
            ],
        ],
    ],

    'beach-resort-in-pangasinan-white-sand' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'White sand beaches',
        'sections' => [
            [
                'eyebrow' => 'Where the white sand is',
                'heading' => 'Which Pangasinan beach resorts have white sand?',
                'intro' => 'For white sand in Pangasinan, look in the west of the province: Patar Beach in Bolinao, Tondol Beach in Anda and Tambobong Beach in Dasol. Lingayen Beach, in front of the capitol, has fine gray sand. These three resorts are in the white sand towns and are not in the list below.',
                'items' => [
                    ['name' => 'Birdland Beach Club', 'where' => 'Bolinao', 'text' => 'On its own stretch of beach, with gardens and two outdoor pools.', 'map' => 'Birdland Beach Club, Bolinao, Pangasinan'],
                    ['name' => 'Kaihana Resort', 'where' => 'Tondol, Anda', 'text' => 'One of several resorts at Tondol, where the water stays shallow far out at low tide.', 'map' => 'Kaihana Resort, Tondol, Anda, Pangasinan'],
                    ['name' => 'Tambobong White Beach Resort', 'where' => 'Tambobong, Dasol', 'text' => 'A small resort named after the beach it stands on.', 'map' => 'Tambobong White Beach Resort, Dasol, Pangasinan'],
                ],
                'outro' => 'Message the resort before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'Where can I find white sand beaches in Pangasinan?' => 'In the western towns: Patar Beach in Bolinao, Tondol Beach in Anda and Tambobong Beach in Dasol.',
            'Is Lingayen Beach white sand?' => 'No. Lingayen Beach has fine gray sand. For white sand, go west to Bolinao, Anda or Dasol.',
            'Which white sand beach in Pangasinan is good for children?' => 'Tondol Beach in Anda is known for shallow water, ankle deep at low tide. Watch the tide and stay with children in the water.',
        ],
    ],

    'beach-resort-in-lingayen-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Lingayen Beach',
        'sections' => [
            [
                'eyebrow' => 'Staying by the beach',
                'heading' => 'Where can you stay near Lingayen Beach?',
                'intro' => 'Beach resorts in Lingayen, Pangasinan are on or near the long gray sand beach in front of the provincial capitol. El Puerto Marina Resort and Capitol Resort Hotel are both in the list below. These two are also listed in Lingayen, and a third is a short drive inland in Bugallon.',
                'items' => [
                    ['name' => 'The Blessed Purple Bamboo Beach Resort', 'where' => 'Lingayen', 'text' => 'A beach resort listed in Lingayen on booking sites. Ask how far the room is from the sand.', 'map' => 'The Blessed Purple Bamboo Beach Resort, Lingayen, Pangasinan'],
                    ['name' => 'Sun of a Beach', 'where' => 'Lingayen, near Binmaley Beach', 'text' => 'A beach stay on the Binmaley side of town, a short walk from Binmaley Beach.', 'map' => 'Sun of a Beach, Lingayen, Pangasinan'],
                    ['name' => 'River Palm Hotel and Resort', 'where' => 'Bañaga, Bugallon', 'text' => 'Often shown in Lingayen searches, but its address is in the next town. Choose it if you have a car.', 'map' => 'River Palm Hotel and Resort, Bugallon, Pangasinan'],
                ],
                'outro' => 'Message the place before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'What color is the sand at Lingayen Beach?' => 'Gray and fine. The white sand beaches of Pangasinan are farther west, in Bolinao, Anda and Dasol.',
            'What is there to see near Lingayen Beach?' => 'The Pangasinan Provincial Capitol faces the beach, and the Veterans Memorial Park, a World War II memorial, is beside it.',
        ],
    ],

    'best-resort-in-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'How to choose',
        'sections' => [
            [
                'eyebrow' => 'How to choose',
                'heading' => 'Which resort in Pangasinan is best for your trip?',
                'intro' => 'The best resort in Pangasinan depends on what you want to do. Stay in Bolinao, Anda or Dasol for white sand, in Alaminos City for the Hundred Islands, and in San Fabian or Lingayen for the gulf side. These three resorts are not in the list below.',
                'items' => [
                    ['name' => 'Birdland Beach Club', 'where' => 'Bolinao', 'text' => 'For a beach and pool stay: its own stretch of beach, gardens and two outdoor pools.', 'map' => 'Birdland Beach Club, Bolinao, Pangasinan'],
                    ['name' => 'Kaihana Resort', 'where' => 'Tondol, Anda', 'text' => 'For shallow water: it is at Tondol Beach, where the sea is ankle deep at low tide.', 'map' => 'Kaihana Resort, Tondol, Anda, Pangasinan'],
                    ['name' => 'Kabaleyan Cove Resort', 'where' => 'San Carlos City', 'text' => 'For a resort stay away from the beach towns, in the middle of the province.', 'map' => 'Kabaleyan Cove Resort, San Carlos City, Pangasinan'],
                ],
                'outro' => 'Message the resort before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'Where should I stay in Pangasinan for the Hundred Islands?' => 'Alaminos City. Several hotels are in Barangay Bued, on the side of the city near the island boats.',
            'Which part of Pangasinan has the best beaches for a resort stay?' => 'For white sand, the west: Bolinao, Anda and Dasol. The beach at Lingayen is long and gray.',
        ],
    ],

    'restaurant-in-vermosa' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Inside the mall',
        'sections' => [
            [
                'eyebrow' => 'Finding your way',
                'heading' => 'Where are the restaurants in Ayala Malls Vermosa?',
                'intro' => 'Most restaurants in Vermosa are inside Ayala Malls Vermosa on Daang Hari Road in Imus, Cavite. The mall is a group of buildings, so it helps to know the letter before you park. These are the buildings the restaurants give as their address.',
                'items' => [
                    ['name' => 'Texas Roadhouse, Denny\'s and Modern Shang', 'where' => 'Building E, ground floor', 'text' => 'Steaks and ribs, an American diner and Chinese dishes, all run by the Bistro Group.', 'map' => 'Texas Roadhouse, Ayala Malls Vermosa, Imus'],
                    ['name' => 'Mesa', 'where' => 'Building B', 'text' => 'Filipino food, with seats indoors and outside.', 'map' => 'Mesa, Ayala Malls Vermosa, Imus'],
                    ['name' => 'Siklab+', 'where' => 'Building D, ground floor', 'text' => 'A sit-down restaurant, also listed on OpenTable.', 'map' => 'Siklab, Ayala Malls Vermosa, Imus'],
                    ['name' => 'The Morning After', 'where' => 'Central Park', 'text' => 'A café on the park side of the mall.', 'map' => 'The Morning After, Ayala Malls Vermosa, Imus'],
                ],
                'outro' => 'Tenants move, so check the restaurant\'s own page before a long drive.',
            ],
        ],
        'faq' => [
            'How do I get to Ayala Malls Vermosa?' => 'By car, take the Muntinlupa-Cavite Expressway (MCX) to Daang Hari Road. Buses also run between Vermosa and One Ayala in Makati. Check the current schedule before you go.',
            'Is Vermosa in Cavite?' => 'Yes. Ayala Malls Vermosa is on Daang Hari Road in Imus, Cavite.',
        ],
    ],

    '24-hours-restaurant-in-bgc' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Open 24 hours',
        'sections' => [
            [
                'eyebrow' => 'Open all night',
                'heading' => 'Which restaurants in BGC are open 24 hours?',
                'intro' => 'The restaurants in BGC listed as open 24 hours are Denny\'s, at Uptown Parade and at One Maridien, and Tang Korean Restaurant at W City Center. Recovery Food, long the late-night choice here, announced in November 2026 that its last branch was closing.',
                'items' => [
                    ['name' => 'Denny\'s Uptown Parade', 'where' => '9th Avenue corner 38th Street', 'text' => 'An American diner on the ground floor, with breakfast plates at any hour.', 'map' => 'Denny\'s Uptown Parade, BGC, Taguig'],
                    ['name' => 'Denny\'s One Maridien', 'where' => 'High Street South, 9th Avenue', 'text' => 'The second Denny\'s in BGC, on the ground floor of the One Maridien tower.', 'map' => 'Denny\'s One Maridien, BGC, Taguig'],
                    ['name' => 'Tang Korean Restaurant', 'where' => 'W City Center, 7th Avenue corner 30th Street', 'text' => 'Korean food on the ground floor, for a hot meal after midnight.', 'map' => 'Tang Korean Restaurant, W City Center, BGC, Taguig'],
                ],
                'outro' => 'Hours change, most of all on holidays. Call the branch before you go late at night. The longer list below covers all of BGC, not only places open 24 hours.',
            ],
        ],
        'faq' => [
            'Is Denny\'s in BGC open 24 hours?' => 'Yes, both BGC branches, at Uptown Parade and at One Maridien, are listed as open 24 hours. Holiday hours can differ, so call first.',
            'Is Recovery Food in BGC still open?' => 'It announced the closing of its last branch, at BGC Crossroads, in November 2026.',
            'Is there a 24-hour Korean restaurant in BGC?' => 'Tang Korean Restaurant at W City Center, 7th Avenue corner 30th Street, is listed as open 24 hours.',
        ],
    ],
];
