<?php
// Hand-written sections for keyword guides (/{slug}), read by App\Support\GuideExtras and shown by
// partials/guide-extra right after the page's list of places. Checked in December 2026.
//   updated  the day this text (or the page's title or heading in page_titles.php) last changed: the page's
//            "Updated" chip, dateModified and sitemap lastmod use it when it is newer than the stored date.
//            Change it only when the text changes.
//   id, nav, eyebrow, heading, intro, items [[name, text]], note, link [text, url], faq [[question, answer]]
//            (the questions join the page's own FAQ section)
//   tables   [[heading, intro, cols [..], rows [[..]], link [text, url]]], shown under the items (intro and link optional)
// 'links' at the end: links from a guide or a festival page to related pages (slug => [[text, url]]).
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

        'tourist-spots-in-rosario-batangas' => [
            'updated' => '2026-12-23',
            'id' => 'how-to-get-to-rosario',
            'nav' => 'Bus or car',
            'eyebrow' => 'From Manila',
            'heading' => 'How to Get to Rosario, Batangas',
            'intro' => 'To get to Rosario, Batangas from Manila, ride an ALPS bus bound for San Juan and get off along Gualberto Avenue, about 3 hours away. By car, take SLEX and the STAR Tollway, then leave at the Lipa or Ibaan exit. Rosario is on the road from Lipa to San Juan.',
            'items' => [
                ['By bus from Manila', 'ALPS buses between Manila and San Juan pass through Rosario. Tell the conductor you are getting off in Rosario. If no San Juan bus is leaving soon, take a bus to Lipa and change to a jeepney.'],
                ['By car from Manila', 'Drive down SLEX to the STAR Tollway. From the Lipa exit, go through Padre Garcia to Rosario. The Ibaan exit is the other way in, and it keeps you out of the traffic in Lipa.'],
                ['By jeepney from Lipa or Batangas City', 'Jeepneys run between Rosario and both cities. The ride takes under an hour.'],
            ],
            'tables' => [
                [
                    'heading' => 'Quick Facts About Rosario',
                    'cols' => ['Fact', 'Rosario, Batangas'],
                    'rows' => [
                        ['Province', 'Batangas, in the CALABARZON region'],
                        ['Population', '128,352 (2020 census)'],
                        ['Barangays', '48'],
                        ['Known as', 'The Rice Granary of Batangas'],
                        ['Town festival', 'Sinukmani Festival, June 9'],
                        ['Town fiesta', 'October 7, Our Lady of the Most Holy Rosary'],
                        ['Nearest cities', 'Lipa City and Batangas City'],
                    ],
                ],
            ],
            'note' => 'Bus schedules change, so ask the bus company for the day\'s trips before you leave.',
            'link' => ['Eating in town? See the restaurants in Rosario, Batangas', '/restaurant-in-rosario-batangas'],
            'faq' => [
                ['Which STAR Tollway exit is for Rosario, Batangas?', 'Lipa or Ibaan. From Lipa you pass Padre Garcia on the way to Rosario. The Ibaan exit avoids the traffic in Lipa.'],
            ],
        ],

        'restaurant-in-bgc' => [
            'updated' => '2026-12-23',
            'id' => 'best-restaurants',
            'nav' => 'Top 10',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'What are the best restaurants in BGC?',
            'intro' => 'For a first meal in BGC, try Locavore or Lore for Filipino food, Canton Road for Chinese, Em Hà Nội for Vietnamese, or Bolero for a long dinner. All five are in the 2026 edition of the Michelin Guide. For a buffet, go to Vikings at The Alley.',
            'items' => [
                ['Bonifacio High Street', 'The easiest place to walk and choose. Lore is on the third floor of One Bonifacio High Street Mall, and Nanbantei of Tokyo is close by.'],
                ['Burgos Circle and Forbes Town', 'Locavore and Mamacita are here, a short walk from each other.'],
                ['High Street South and One Maridien', 'Bolero is in Verve Tower 2. Tartufo and Denny\'s are at One Maridien.'],
                ['Uptown', 'The north end of BGC, with Uptown Mall and Uptown Parade side by side.'],
            ],
            'tables' => [
                [
                    'heading' => 'Ten restaurants in BGC to start with',
                    'intro' => 'In no order. We chose them from the Michelin Guide and other published guides, and nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where it is', 'Good to know'],
                    'rows' => [
                        ['Locavore', 'Forbes Town Center, Burgos Circle', 'Filipino food. In the Michelin Guide 2026.'],
                        ['Lore', '3rd floor, One Bonifacio High Street Mall, 3rd Avenue', 'Filipino food. In the Michelin Guide 2026.'],
                        ['Canton Road', '3rd floor, Shangri-La The Fort, 30th Street corner 5th Avenue', 'Chinese food in a hotel. In the Michelin Guide 2026.'],
                        ['Em Hà Nội', 'Ground floor, F1 Hotel, 32nd Street corner Lane A', 'Vietnamese food. A Michelin Bib Gourmand for 2026.'],
                        ['Bolero', 'Ground floor, Verve Tower 2, High Street South', 'European food with a Spanish side. A Michelin Bib Gourmand for 2026.'],
                        ['Mamacita', 'Forbestown Road', 'In the Michelin Guide 2026.'],
                        ['Tartufo Ristorante', 'One Maridien, 9th Avenue corner 27th Street', 'Italian food, with a private room.'],
                        ['Vikings', 'Upper ground floor, The Alley, Bonifacio High Street', 'A large buffet, for lunch and dinner.'],
                        ['Nanbantei of Tokyo', 'Bonifacio High Street area', 'Japanese grilled skewers.'],
                        ['Ramen Ibuki', 'Uptown Parade', 'Ramen. New in BGC in 2026.'],
                    ],
                    'link' => ['See more restaurants on Bonifacio High Street', '/restaurant-in-bgc-high-street'],
                ],
                [
                    'heading' => 'Where is there a Filipino restaurant in BGC, Taguig?',
                    'cols' => ['Restaurant', 'Where it is'],
                    'rows' => [
                        ['Locavore', 'Forbes Town Center, Burgos Circle'],
                        ['Lore', '3rd floor, One Bonifacio High Street Mall'],
                        ['Abé', 'Serendra'],
                        ['Recovery Food', 'BGC Stopover, for rice meals late at night'],
                    ],
                ],
                [
                    'heading' => 'Where can I eat Japanese food in BGC?',
                    'cols' => ['Restaurant', 'What it serves'],
                    'rows' => [
                        ['Nanbantei of Tokyo', 'Grilled skewers'],
                        ['Ippudo', 'Ramen'],
                        ['Ramen Nagi', 'Ramen'],
                        ['CoCo Ichibanya', 'Japanese curry'],
                        ['Teppanya Serendra', 'Food cooked on a hot plate'],
                    ],
                    'link' => ['See all the Japanese restaurants in BGC', '/japanese-restaurant-in-bgc'],
                ],
                [
                    'heading' => 'Where can I eat Chinese food in BGC?',
                    'cols' => ['Restaurant', 'What it serves'],
                    'rows' => [
                        ['Canton Road', 'Chinese food at Shangri-La The Fort'],
                        ['Din Tai Fung', 'Soup dumplings'],
                        ['Tim Ho Wan', 'Dim sum'],
                        ['Lan Hot Pot', 'Hot pot'],
                    ],
                    'link' => ['See all the Chinese restaurants in BGC', '/chinese-restaurant-in-bgc'],
                ],
                [
                    'heading' => 'Which BGC restaurants have a buffet or a private room?',
                    'cols' => ['Restaurant', 'For what', 'Where it is'],
                    'rows' => [
                        ['Vikings', 'Buffet', 'The Alley, Bonifacio High Street'],
                        ['Bolero', 'Private dining room for 10 to 12 people', 'Verve Tower 2, High Street South'],
                        ['Tartufo Ristorante', 'Private room', 'One Maridien, 9th Avenue corner 27th Street'],
                    ],
                    'link' => ['Eating late? See the 24-hour restaurants in BGC', '/24-hours-restaurant-in-bgc'],
                ],
            ],
            'note' => 'Opening hours and menus change, so check the restaurant\'s own page and book ahead for a weekend dinner.',
            'faq' => [
                ['Which BGC restaurants are in the Michelin Guide?', 'The 2026 edition includes Locavore, Lore, Canton Road and Mamacita as selected restaurants, and Bolero and Em Hà Nội with a Bib Gourmand. There are others in BGC too.'],
                ['Which BGC restaurant has a private room?', 'Bolero in Verve Tower 2 has a private dining room for 10 to 12 people, and Tartufo at One Maridien has a private room. Ask about the minimum spend when you book.'],
                ['Is there a buffet in BGC?', 'Yes. Vikings is on the upper ground floor of The Alley at Bonifacio High Street and serves lunch and dinner.'],
            ],
        ],

        'japanese-restaurant-in-mall-of-asia' => [
            'updated' => '2026-12-23',
            'id' => 'which-japanese-restaurant',
            'nav' => 'What to order',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which Japanese restaurant in Mall of Asia should you try?',
            'intro' => 'For ramen in Mall of Asia, go to Ramen Nagi or Santouka. For breaded pork cutlet, go to Yabu, which is inside Kiwami. Watami suits a group that wants to share many small dishes, and Tajimaya has a grill buffet. Genki Sushi is the one for sushi.',
            'items' => [
                ['Kiwami', 'Several Japanese kitchens in one dining room, Yabu among them. Easy when everyone wants something different.'],
                ['Watami', 'Japanese dishes for sharing, on the bay side of the Entertainment Mall.'],
                ['Tajimaya', 'You grill the meat at your own table. It is known for its buffet.'],
            ],
            'tables' => [
                [
                    'heading' => 'Japanese restaurants in Mall of Asia and where to find them',
                    'intro' => 'Locations are as given in published guides. Restaurants move, so check the mall directory when you arrive.',
                    'cols' => ['Restaurant', 'Where in the mall', 'What to order'],
                    'rows' => [
                        ['Kiwami', 'Level 1, North Entertainment Mall', 'Katsu, ramen and more from its kitchens'],
                        ['Yabu', 'Inside Kiwami', 'Katsu, a breaded pork cutlet'],
                        ['Ramen Nagi', 'Ground floor, South Wing', 'Pork-broth ramen'],
                        ['Santouka', 'Ground floor, South Wing', 'Salt-broth ramen'],
                        ['Watami', 'Level 2, bay side of the Entertainment Mall', 'Small dishes to share'],
                        ['Tajimaya', 'Entertainment Mall', 'Charcoal-grilled meat'],
                        ['Yayoi', 'Level 2, Main Mall', 'Set meals with rice and soup'],
                        ['Tenya', 'Ground floor, North Wing', 'Tempura on rice'],
                        ['Yakiniku Like', 'Ask at the directory', 'Grilled meat, with a grill for one person'],
                        ['Genki Sushi', 'Ask at the directory', 'Sushi'],
                        ['Tsurumaru Udon x Tempura', 'Ask at the directory', 'Udon noodles and tempura'],
                    ],
                ],
                [
                    'heading' => 'Which one is best for a group or a buffet?',
                    'cols' => ['You want', 'Go to'],
                    'rows' => [
                        ['A Japanese grill buffet', 'Tajimaya'],
                        ['A large buffet with Japanese dishes and other food', 'Vikings, at SM By the Bay'],
                        ['Many dishes to share', 'Watami'],
                        ['Different food for each person', 'Kiwami'],
                    ],
                ],
            ],
            'note' => 'Ask the restaurant about its hours and today\'s buffet before you go, most of all on weekends.',
            'link' => ['See the full guide on where to eat in Mall of Asia', '/mall-of-asia-where-to-eat'],
            'faq' => [
                ['Where is Yabu in Mall of Asia?', 'Inside Kiwami, on Level 1 of the North Entertainment Mall.'],
                ['Is there a Japanese buffet in Mall of Asia?', 'Tajimaya in the Entertainment Mall is known for its grill buffet. Vikings at SM By the Bay also has Japanese dishes in its buffet.'],
                ['Where can I eat ramen in Mall of Asia?', 'Ramen Nagi and Santouka are both listed on the ground floor of the South Wing.'],
            ],
        ],

        'mall-of-asia-where-to-eat' => [
            'updated' => '2026-12-23',
            'id' => 'best-restaurants',
            'nav' => 'Best picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'What is the best restaurant in Mall of Asia?',
            'intro' => 'The best restaurant in Mall of Asia depends on your group. For a buffet by the bay, choose Vikings. For Japanese food, choose Kiwami. For hot pot, choose Haidilao, and for lechon, Rico\'s Lechon. For a quick and simple meal, go to the MOA Food Hall.',
            'items' => [
                ['Entertainment Mall', 'The side facing the bay. Kiwami, Haidilao, Rico\'s Lechon and Watami are here.'],
                ['Main Mall and the two wings', 'Family restaurants and quick meals, close to the shops.'],
                ['SM By the Bay', 'The strip along the water on Seaside Boulevard, across from the mall. Come before sunset.'],
            ],
            'tables' => [
                [
                    'heading' => 'Where should you eat first in Mall of Asia?',
                    'intro' => 'Starting points, not a ranking. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Kiwami', 'Level 1, North Entertainment Mall', 'Japanese'],
                        ['Haidilao', 'Level 1, South Entertainment Mall', 'Chinese hot pot'],
                        ['Rico\'s Lechon', 'Level 1, South Entertainment Mall', 'Cebu-style lechon'],
                        ['Conti\'s', 'Level 1, North Wing', 'Filipino meals and cakes'],
                        ['The Aristocrat', 'Level 1, Main Mall', 'Filipino'],
                    ],
                ],
                [
                    'heading' => 'Where can you eat by the seaside?',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Vikings', 'SM By the Bay, Seaside Boulevard', 'Buffet'],
                        ['Watami', 'Level 2, bay side of the Entertainment Mall', 'Japanese'],
                    ],
                    'link' => ['See more restaurants at the Mall of Asia seaside', '/restaurant-in-mall-of-asia-seaside'],
                ],
                [
                    'heading' => 'Which restaurants have a buffet?',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Vikings', 'SM By the Bay, Seaside Boulevard', 'Food from many countries'],
                        ['Tajimaya', 'Entertainment Mall', 'Japanese grill'],
                    ],
                ],
                [
                    'heading' => 'Where can you get a quick, simple meal?',
                    'cols' => ['Place', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['MOA Food Hall', 'Ask at the directory', 'Many food stalls, so each person can choose'],
                        ['Shakey\'s', 'Level 1, Main Mall', 'Pizza and chicken'],
                        ['Bacolod Chicken Inasal', 'Ask at the directory', 'Grilled chicken and rice'],
                    ],
                ],
                [
                    'heading' => 'Where can you eat steak?',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Yappari Steak', 'Level 2', 'Steak on a hot stone plate'],
                        ['Highlands Steakhouse', 'Bay side, ask at the directory', 'Steakhouse'],
                        ['Longhorn Steakhouse', 'Bay side, ask at the directory', 'Steakhouse'],
                    ],
                ],
                [
                    'heading' => 'Where can you eat Chinese food?',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Haidilao', 'Level 1, South Entertainment Mall', 'Hot pot'],
                        ['Din Tai Fung', 'Ask at the directory', 'Soup dumplings'],
                        ['Tim Ho Wan', 'Ask at the directory', 'Dim sum'],
                    ],
                    'link' => ['See all the Chinese restaurants in Mall of Asia', '/chinese-restaurant-in-mall-of-asia'],
                ],
                [
                    'heading' => 'Where can you eat Korean food?',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Bulgogi Brothers', 'Bay side, ask at the directory', 'Korean grilled meat'],
                        ['Bonchon', 'Ask at the directory', 'Korean fried chicken'],
                    ],
                ],
            ],
            'note' => 'Restaurants open, close and move often in a mall this size. Check the mall directory for the exact spot and the day\'s hours.',
            'link' => ['Want Japanese food? See the Japanese restaurants in Mall of Asia', '/japanese-restaurant-in-mall-of-asia'],
            'faq' => [
                ['Is there a buffet in Mall of Asia?', 'Yes. Vikings is at SM By the Bay on Seaside Boulevard, and Tajimaya in the Entertainment Mall has a Japanese grill buffet.'],
                ['Where can I eat with a view of the bay in Mall of Asia?', 'Go to SM By the Bay on Seaside Boulevard, or to the bay side of the Entertainment Mall. Come before sunset for a table outside.'],
            ],
        ],

        'beach-resorts-in-pangasinan' => [
            'updated' => '2026-12-23',
            'id' => 'by-town',
            'nav' => 'Which town',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which town in Pangasinan has the best beach resorts?',
            'intro' => 'For white sand, choose a beach resort in Bolinao or Dasol. For the shorter trip from Manila, choose Lingayen, where the beach is long and the sand is gray. For Hundred Islands, stay in Alaminos City. Lingayen is about 4 to 5 hours from Manila by car, and Bolinao about 5 to 7.',
            'items' => [
                ['Lingayen', 'A long, open beach beside the Baywalk and the Capitol. Good for families and a shorter drive.'],
                ['Bolinao', 'White sand at Patar, plus the Cape Bolinao lighthouse. The trip is long, so stay at least two nights.'],
                ['Dasol', 'White sand at Tambobong, with small and simple places to stay.'],
                ['Alaminos City', 'The base for Hundred Islands. Stay in Lucap to be near the boats.'],
            ],
            'tables' => [
                [
                    'heading' => 'Beach resorts in Pangasinan by town',
                    'intro' => 'Starting points, not a ranking. Ask the resort for its rate on your dates.',
                    'cols' => ['Resort', 'Town', 'Sand nearby', 'Good to know'],
                    'rows' => [
                        ['Nielcam Baywalk Beach Resort', 'Lingayen', 'Gray', 'On the Baywalk'],
                        ['Capitol Resort Hotel', 'Lingayen', 'Gray', 'Swimming pool, across from the Baywalk'],
                        ['El Puerto Marina Beach Resort', 'Lingayen', 'Gray', 'Outdoor pool and beach access'],
                        ['Treasures of Bolinao', 'Bolinao', 'White, at Patar', 'Outdoor pool, by the sea at Cape Bolinao'],
                        ['Patar Beach Resort', 'Bolinao', 'White', 'Near Patar Beach'],
                        ['Tambobong White Beach Resort', 'Dasol', 'White', 'Simple cottages on the beach'],
                        ['Sirom Beach House', 'Dasol', 'White', 'A small place to stay in Tambobong'],
                        ['Masamirey Cove Resort', 'Sual', 'White', 'Infinity pool and restaurant'],
                    ],
                    'link' => ['See the beach resorts in Lingayen', '/beach-resort-in-lingayen-pangasinan'],
                ],
                [
                    'heading' => 'How long is the trip from Manila?',
                    'cols' => ['Town', 'By bus', 'By car'],
                    'rows' => [
                        ['Lingayen', '5 to 6 hours', '4 to 5 hours'],
                        ['Alaminos City', '5 to 6 hours', 'About 5 hours'],
                        ['Bolinao', '6 to 7 hours', '5 to 7 hours'],
                        ['Dasol', 'Night bus, or a bus to Alaminos and under an hour more', 'Past Alaminos, on the coast road'],
                    ],
                    'link' => ['See the beach resorts in Dasol', '/beach-resort-in-dasol-pangasinan'],
                ],
                [
                    'heading' => 'Can you visit Hundred Islands on a day trip?',
                    'intro' => 'Yes, if you sleep in Pangasinan the night before. Go to Lucap Wharf in Alaminos City early, register at the tourism center and hire a boat there. From the city proper, the tricycle to the wharf takes 10 to 15 minutes.',
                    'cols' => ['Staying in', 'Getting to Lucap Wharf'],
                    'rows' => [
                        ['Alaminos City', 'The easiest base, 10 to 15 minutes by tricycle'],
                        ['Dasol', 'Under an hour by bus to Alaminos, then a tricycle'],
                    ],
                    'link' => ['See the beach resorts in Alaminos, near Hundred Islands', '/beach-resort-in-alaminos-pangasinan'],
                ],
            ],
            'note' => 'Resorts fill up in summer and on long weekends. Message the resort first to confirm that it is open and has a room.',
            'link' => ['See only the white sand beach resorts in Pangasinan', '/beach-resort-in-pangasinan-white-sand'],
            'faq' => [
                ['Which Pangasinan beach resort is closest to Manila?', 'Of the main beach towns, Lingayen is the shorter trip: about 4 to 5 hours by car or 5 to 6 hours by bus.'],
                ['Which beach resorts in Pangasinan have a pool?', 'Capitol Resort Hotel and El Puerto Marina in Lingayen, Treasures of Bolinao, and Masamirey Cove Resort in Sual.'],
            ],
        ],

        // links to related pages added ('links' below)
        'tourist-spots-in-lipa-city-batangas' => ['updated' => '2026-12-23'],
        'tourist-spots-in-san-juan-batangas' => ['updated' => '2026-12-23'],
        'tourist-spots-in-batangas-city-batangas' => ['updated' => '2026-12-23'],
        'tourist-spots-in-lobo-batangas' => ['updated' => '2026-12-23'],
        'tourist-spots-in-capas-tarlac' => ['updated' => '2026-12-23'],
        'tourist-spots-in-porac-pampanga' => ['updated' => '2026-12-23'],
        'tourist-spots-in-floridablanca-pampanga' => ['updated' => '2026-12-23'],
        'tourist-spots-in-mabalacat-pampanga' => ['updated' => '2026-12-23'],
        'tourist-spots-in-apayao' => ['updated' => '2026-12-23'],
    ],

    // links from pages people already visit to the pages that go with them
    'links' => [
        'guides' => [
            'tourist-spots-in-tingloy-batangas' => [
                ['Resorts in Mabini, where the boats to Tingloy leave', '/resort-in-mabini-batangas'],
                ['Resorts in Nasugbu, Batangas', '/resort-in-nasugbu-batangas'],
            ],
            'tourist-spots-in-apayao' => [['Resorts in Ilocos Norte, the province next door', '/resort-in-ilocos-norte']],
            'tourist-spots-in-lipa-city-batangas' => [['Rosario, Batangas: tourist spots and how to get there', '/tourist-spots-in-rosario-batangas']],
            'tourist-spots-in-san-juan-batangas' => [['Rosario, Batangas: tourist spots and how to get there', '/tourist-spots-in-rosario-batangas']],
            'tourist-spots-in-batangas-city-batangas' => [['Rosario, Batangas: tourist spots and how to get there', '/tourist-spots-in-rosario-batangas']],
            'tourist-spots-in-lobo-batangas' => [['Rosario, Batangas: tourist spots and how to get there', '/tourist-spots-in-rosario-batangas']],
            'tourist-spots-in-capas-tarlac' => [['The Aeta people: who they are and where they live', '/philippine-tribes-ethnic-groups-cultures-to-meet/aeta']],
            'tourist-spots-in-porac-pampanga' => [['The Aeta people: who they are and where they live', '/philippine-tribes-ethnic-groups-cultures-to-meet/aeta']],
            'tourist-spots-in-floridablanca-pampanga' => [['The Aeta people: who they are and where they live', '/philippine-tribes-ethnic-groups-cultures-to-meet/aeta']],
            'tourist-spots-in-mabalacat-pampanga' => [['The Aeta people: who they are and where they live', '/philippine-tribes-ethnic-groups-cultures-to-meet/aeta']],
        ],
        'fiestas' => [
            'cimarrones-festival' => [['Resorts in Naga City, near Pili', '/resort-in-naga']],
            'hundred-islands-festival' => [
                ['Beach resorts in Pangasinan, by town', '/beach-resorts-in-pangasinan'],
                ['Resorts in Alaminos, Pangasinan', '/resort-in-alaminos-pangasinan'],
            ],
            'say-am-festival' => [['Resorts in Ilocos Norte, the province next door', '/resort-in-ilocos-norte']],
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
