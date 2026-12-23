<?php
// Hand-written sections for keyword guides (/{slug}), read by App\Support\GuideExtras and shown by
// partials/guide-extra right after the page's list of places. Checked in December 2026.
//   updated  the day this text (or the page's title or heading in page_titles.php) last changed: the page's
//            "Updated" chip, dateModified and sitemap lastmod use it when it is newer than the stored date.
//            Change it only when the text changes.
//   id, nav, eyebrow, heading, intro, items [[name, text]], note, link [text, url], faq [[question, answer]]
//            (the questions join the page's own FAQ section)
// No prices, ratings or ranking: say what a place is and where it is.
return [
    'pages' => [
        // title or heading changed only (page_titles.php)
        'where-to-eat-ayala-malls-manila-bay' => ['updated' => '2026-12-23'],
        'tourist-spots-in-tingloy-batangas' => ['updated' => '2026-12-23'],
        'tourist-spots-in-bayombong-nueva-vizcaya' => ['updated' => '2026-12-23'],

        'airbnb-in-manila' => [
            'updated' => '2026-12-23',
            'id' => 'areas',
            'nav' => 'Best areas',
            'eyebrow' => 'Where to book',
            'heading' => 'Best Areas to Book an Airbnb in Manila',
            'intro' => 'For a first visit, book an Airbnb in Makati or BGC for restaurants, malls and a calmer base. Choose Ermita or Malate to be near Intramuros and Rizal Park, and the Bay Area in Pasay for Mall of Asia and the airport. Makati, BGC and Pasay are separate cities or districts in Metro Manila, outside the City of Manila.',
            'items' => [
                ['Makati', 'The business district, with restaurants, Greenbelt and Glorietta close together. Ayala station on the MRT-3 is here. A good first base if you will move around the metro.'],
                ['BGC, Taguig', 'A modern, walkable district of condo towers, restaurants and street murals. Good for families and longer stays. There is no train station inside BGC, so plan on buses or a car.'],
                ['Ermita', 'The closest of these areas to Rizal Park, the National Museum and Intramuros. The LRT-1 stops at United Nations station.'],
                ['Malate', 'Older streets near Manila Bay, with small hotels, cafés and nightlife around Remedios Circle. It can be loud at night, so read the reviews for the exact street. The LRT-1 stops at Pedro Gil and Quirino.'],
                ['Bay Area, Pasay', 'Condos near SM Mall of Asia and the bay. Handy for a concert, a convention or an early flight from NAIA.'],
                ['Binondo', 'Chinatown, for people who came to eat. There are fewer places to stay here than in Ermita or Malate, so look early or visit for the day.'],
            ],
            'note' => 'Before you pay, ask the host if the building allows short stays, what ID the guard needs, and whether guests can use the pool and parking.',
        ],

        'beach-resort-in-pangasinan-white-sand' => [
            'updated' => '2026-12-23',
            'id' => 'white-sand',
            'nav' => 'White sand',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Where are the white sand beach resorts in Pangasinan?',
            'intro' => 'The white sand in Pangasinan is on its western side: Patar in Bolinao, Tambobong in Dasol, Tondol in Anda and Masamirey in Sual. Book in one of those towns if the sand matters to you. Lingayen Beach, near the Capitol, is long and easy to reach, but its sand is gray.',
            'items' => [
                ['Tambobong White Beach Resort, Dasol', 'Simple cottages and rooms right on the beach in Barangay Tambobong.'],
                ['JCT Beach Resort, Anda', 'One of the resorts at Tondol, a beach known for shallow water and a sandbar that shows at low tide.'],
                ['Masamirey Cove Resort, Sual', 'A beachfront resort in Barangay Baybay Norte, with an infinity pool that looks out on Masamirey beach and its own restaurant.'],
            ],
            'note' => 'Message the resort before you go to confirm that it is open and has a room for your dates.',
            'link' => ['See more beach resorts in Pangasinan, by town', '/beach-resorts-in-pangasinan'],
            'faq' => [
                ['Which towns in Pangasinan have white sand beaches?', 'Bolinao (Patar), Dasol (Tambobong), Anda (Tondol) and Sual (Masamirey). They are all on the western side of the province.'],
                ['When is the sandbar at Tondol Beach visible?', 'At low tide. The hour changes from week to week, so check a tide table for Anda or ask your resort before you plan the day.'],
                ['Does Lingayen have a white sand beach?', 'No. Lingayen Beach has fine gray sand. For white sand, go west to Bolinao, Dasol, Anda or Sual.'],
            ],
        ],

        'beach-resort-in-lingayen-pangasinan' => [
            'updated' => '2026-12-23',
            'id' => 'baywalk',
            'nav' => 'By the beach',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which Lingayen resorts are close to the beach?',
            'intro' => 'The places to stay closest to Lingayen Beach are along the Baywalk and in the Capitol Complex. Nielcam Baywalk Beach Resort and Capitol Resort Hotel are both there, and El Puerto Marina is a short way west with its own beach access. The beach is long and open, with fine gray sand.',
            'items' => [
                ['Nielcam Baywalk Beach Resort', 'On the Baywalk itself, in the Casulming II area.'],
                ['Capitol Resort Hotel', 'In the Capitol Complex, facing the Baywalk. The provincial government runs it, it has a swimming pool, and you can walk to the beach.'],
                ['El Puerto Marina Beach Resort and Vacation Club', 'A resort with an outdoor pool, a spa and beach access, a few hundred meters from the Baywalk.'],
            ],
            'note' => 'Call ahead on long weekends and in summer, and ask which rooms are nearest the water.',
            'link' => ['Looking for white sand instead? See the white sand beach resorts in Pangasinan', '/beach-resort-in-pangasinan-white-sand'],
            'faq' => [
                ['What color is the sand at Lingayen Beach?', 'Fine and gray. The white sand beaches of Pangasinan are farther west, in Bolinao, Dasol, Anda and Sual.'],
                ['Can you walk to the beach from Capitol Resort Hotel?', 'Yes. The hotel is in the Capitol Complex and faces the Lingayen Baywalk, with the beach just beyond it.'],
                ['Is there a Lingayen resort with a swimming pool?', 'Yes. Capitol Resort Hotel and El Puerto Marina both have one. Ask if it is open on your dates.'],
            ],
        ],

        'best-resort-in-pangasinan' => [
            'updated' => '2026-12-23',
            'id' => 'which-resort',
            'nav' => 'Which resort',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which resort in Pangasinan is best for your trip?',
            'intro' => 'The best resort in Pangasinan depends on what you came for. For a pool with a sea view, look at Sual. For Patar Beach and the Cape Bolinao lighthouse, stay in Bolinao. For a small place right on white sand, go to Tambobong in Dasol. For Hundred Islands, sleep in Alaminos City.',
            'items' => [
                ['Masamirey Cove Resort, Sual', 'A beachfront resort in Barangay Baybay Norte with an infinity pool, a restaurant that serves Pangasinan and Ilocano food, and both air-conditioned cabanas and traditional huts.'],
                ['Treasures of Bolinao, Bolinao', 'By the sea at Cape Bolinao, with an outdoor pool and a viewing deck. Reviews are mixed, so read the latest ones first.'],
                ['Sirom Beach House, Dasol', 'A small boutique stay on the beach in Barangay Tambobong.'],
            ],
            'note' => 'These are starting points, not a ranking, and nobody paid to be here.',
            'link' => ['Only want white sand? See the white sand beach resorts in Pangasinan', '/beach-resort-in-pangasinan-white-sand'],
            'faq' => [
                ['Which Pangasinan resort has an infinity pool?', 'Masamirey Cove Resort in Sual has one that looks out on Masamirey beach.'],
                ['Where should I stay for Hundred Islands?', 'In Alaminos City. The boats leave from Lucap Wharf, so a place near Lucap saves you the early drive.'],
                ['Which part of Pangasinan is best for a beach resort?', 'The western towns: Bolinao, Anda, Dasol and Sual for white sand. Lingayen and Dagupan are easier to reach.'],
            ],
        ],

        'restaurant-in-vermosa' => [
            'updated' => '2026-12-23',
            'id' => 'new-in-vermosa',
            'nav' => 'New in Vermosa',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'What is new to eat in Vermosa?',
            'intro' => 'Most restaurants in Vermosa are inside Ayala Malls Vermosa on Daang Hari Road in Imus, Cavite. For a sit-down meal, start on the ground floor of Building E, where Texas Roadhouse, Denny\'s and Modern Shanghai are a few steps apart. KFC is a newer arrival in the estate, and Kickstand Café has signed up to follow.',
            'items' => [
                ['KFC', 'Now open in the Vermosa estate, as reported in December 2026.'],
                ['Kickstand Café', 'A specialty coffee shop that has signed a contract to come to Vermosa. It had not opened when we checked in December 2026.'],
                ['Building E, ground floor', 'Texas Roadhouse for steak, Denny\'s for all-day breakfast and burgers, and Modern Shanghai for Chinese food to share.'],
            ],
            'note' => 'Shops in a mall change often. Check the restaurant\'s own page before a long drive.',
            'faq' => [
                ['Where in Ayala Malls Vermosa are Texas Roadhouse and Denny\'s?', 'Both are on the ground floor of Building E, together with Modern Shanghai.'],
                ['Where can I eat ramen in Vermosa?', 'Ramen Nagi has a branch at Ayala Malls Vermosa.'],
                ['Where is Vermosa?', 'Vermosa is an Ayala Land estate along Daang Hari Road in Imus, Cavite. Ayala Malls Vermosa is its mall.'],
            ],
        ],

        '24-hours-restaurant-in-bgc' => [
            'updated' => '2026-12-23',
            'id' => 'open-24-hours',
            'nav' => 'Open 24 hours',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurants in BGC are open 24 hours?',
            'intro' => 'Denny\'s at One Maridien, Recovery Food at BGC Stopover and Tang Korean Restaurant at W City Center have all been listed as open 24 hours in BGC. Between them you can get pancakes, Filipino rice meals or Korean food at any hour. Hours change without notice, so call or check the page before you go.',
            'items' => [
                ['Denny\'s, One Maridien', 'An American diner on the ground floor of One Maridien Tower, at the corner of 9th Avenue. It was listed as open 24 hours in 2026.'],
                ['Recovery Food, BGC Stopover', 'Filipino comfort food and rice meals. This is the place many people go after a night out.'],
                ['Tang Korean Restaurant, W City Center', 'Korean food. It was listed as open 24/7 in July 2025.'],
            ],
            'note' => 'The map list on this page covers all of BGC, not only the places that stay open overnight.',
            'link' => ['See more restaurants in BGC', '/restaurant-in-bgc'],
            'faq' => [
                ['Is there a 24-hour Denny\'s in BGC?', 'Yes, the One Maridien branch was listed as open 24 hours in 2026. Call the branch first, as hours can change on holidays.'],
                ['Where can I eat in BGC after midnight?', 'Try Denny\'s at One Maridien, Recovery Food at BGC Stopover or Tang Korean Restaurant at W City Center. All three have been listed as open 24 hours.'],
                ['Is there 24-hour Korean food in BGC?', 'Tang Korean Restaurant at W City Center was listed as open 24/7 in July 2025. Check its hours before you go.'],
            ],
        ],
    ],

    // the other Manila guides that link to the Airbnb areas
    'airbnb_links' => [
        'resort-in-manila', 'restaurant-in-manila', 'best-restaurant-in-manila', 'where-to-eat-manila', 'where-to-eat-in-manila',
        'restaurant-in-malate', 'restaurant-in-intramuros', 'where-to-eat-in-intramuros', 'restaurant-in-binondo', 'where-to-eat-binondo',
        'where-to-eat-in-binondo', 'restaurant-in-makati', 'where-to-eat-in-makati', 'restaurant-in-bgc', 'restaurant-in-pasay',
        'restaurant-in-mall-of-asia', 'mall-of-asia-where-to-eat',
    ],
];
