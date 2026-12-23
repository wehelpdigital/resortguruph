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
            'heading' => 'What is the best restaurant in BGC?',
            'intro' => 'The best restaurant in BGC for a first meal depends on the food you want. Try Locavore or Lore for Filipino food, Canton Road for Chinese, Em Hà Nội for Vietnamese, or Bolero for a long dinner. All five are in the 2026 edition of the Michelin Guide. For a buffet, go to Vikings at The Alley.',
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
                    'intro' => 'For a Filipino restaurant in BGC, Taguig, go to Abé in Serendra for Kapampangan dishes, Locavore at Burgos Circle for sinigang and other favorites with a twist, or Lore on High Street for a longer dinner. Abé has a Michelin Bib Gourmand for 2027. For a late rice meal, go to Recovery Food.',
                    'cols' => ['Restaurant', 'Where it is', 'Good for'],
                    'rows' => [
                        ['Abé', 'Serendra', 'Kapampangan food with family'],
                        ['Locavore', 'Forbes Town Center, Burgos Circle', 'Sharing dishes with friends'],
                        ['Lore', '3rd floor, One Bonifacio High Street Mall', 'A longer dinner'],
                        ['Manam', 'Uptown', 'Filipino favorites in small, medium or large plates'],
                        ['Recovery Food', 'BGC Stopover', 'Rice meals late at night'],
                    ],
                ],
                [
                    'heading' => 'Which restaurant in BGC High Street should you try?',
                    'cols' => ['Restaurant', 'Where it is', 'Food'],
                    'rows' => [
                        ['Lore', '3rd floor, One Bonifacio High Street Mall', 'Filipino'],
                        ['A Mano', 'One Bonifacio High Street Mall', 'Italian'],
                        ['Vikings', 'Upper ground floor, The Alley', 'Buffet'],
                    ],
                    'link' => ['See the full guide to restaurants in BGC High Street', '/restaurant-in-bgc-high-street'],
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
                ['What is a good Filipino restaurant in BGC, Taguig?', 'Abé in Serendra, Locavore at Burgos Circle and Lore at One Bonifacio High Street Mall all serve Filipino food. Abé is on the 2027 Michelin Bib Gourmand list.'],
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
            'intro' => 'The right Japanese restaurant in Mall of Asia depends on the dish. For ramen, go to Ramen Nagi or Santouka. For breaded pork cutlet, go to Yabu, which is inside Kiwami. Watami suits a group that wants to share many small dishes, and Tajimaya has a grill buffet. Genki Sushi is the one for sushi.',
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
                    'heading' => 'Which restaurant in Mall of Asia is at the seaside?',
                    'intro' => 'For a restaurant in Mall of Asia at the seaside, choose Vikings at SM By the Bay, or one of the places that face the bay from the Entertainment Mall and S Maison. Come about an hour before sunset. On nights with a fireworks show, book ahead.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Vikings', 'SM By the Bay, Seaside Boulevard', 'Buffet'],
                        ['Watami', 'Level 2, bay side of the Entertainment Mall', 'Japanese'],
                        ['Texas Roadhouse', 'Facing the bay, ask at the directory', 'Steak and ribs'],
                        ['Las Flores', 'Facing the bay, ask at the directory', 'Spanish'],
                        ['Barcino', 'Facing the bay, ask at the directory', 'Spanish food and wine'],
                        ['Paradise Dynasty', 'Facing the bay, ask at the directory', 'Chinese'],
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

        // restaurants by mall or district
        'restaurant-in-mall-of-asia' => [
            'updated' => '2026-12-23',
            'id' => 'where-in-the-mall',
            'nav' => 'By mall area',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which part of Mall of Asia has the restaurant you want?',
            'intro' => 'To find a restaurant in Mall of Asia, pick the part of the mall first. The Entertainment Mall has most of the sit-down restaurants, and one side of it faces the bay. The Main Mall and its two wings are better for family meals between shops. SM By the Bay is the strip along the water.',
            'items' => [
                ['Entertainment Mall', 'Kiwami is in the north part. Haidilao and Rico\'s Lechon are in the south part. Watami is upstairs on the bay side.'],
                ['Main Mall and wings', 'The Aristocrat and Shakey\'s are in the Main Mall. Conti\'s is in the North Wing. Ramen Nagi and Santouka are in the South Wing.'],
                ['SM By the Bay', 'Across the road, on Seaside Boulevard. Vikings is here, and the view is best before sunset.'],
            ],
            'tables' => [
                [
                    'heading' => 'What do you want to eat in Mall of Asia?',
                    'intro' => 'Starting points, not a ranking. Nobody paid to be here.',
                    'cols' => ['Food', 'Restaurants to look for'],
                    'rows' => [
                        ['Filipino', 'The Aristocrat, Rico\'s Lechon, Conti\'s'],
                        ['Japanese', 'Kiwami, Watami, Ramen Nagi, Tajimaya'],
                        ['Chinese', 'Haidilao, Din Tai Fung, Tim Ho Wan, Lugang Café'],
                        ['Korean', 'Bulgogi Brothers, Bonchon'],
                        ['Buffet', 'Vikings at SM By the Bay, Tajimaya for a Japanese grill'],
                        ['Quick meal', 'MOA Food Hall'],
                    ],
                    'link' => ['Cannot decide? See our first picks in Mall of Asia', '/mall-of-asia-where-to-eat'],
                ],
            ],
            'note' => 'Restaurants move often in a mall this size. Check the mall directory when you arrive.',
            'link' => ['Want a table near the water? See the restaurants at the Mall of Asia seaside', '/restaurant-in-mall-of-asia-seaside'],
            'faq' => [
                ['Where are most of the restaurants in Mall of Asia?', 'In the Entertainment Mall, the part that faces the bay. There are also restaurants in the Main Mall, in both wings and at SM By the Bay across the road.'],
                ['Where can I eat Filipino food in Mall of Asia?', 'Try The Aristocrat in the Main Mall, Rico\'s Lechon in the South Entertainment Mall or Conti\'s in the North Wing.'],
            ],
        ],

        'restaurant-in-megamall' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'What is new',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Megamall should you try?',
            'intro' => 'For a new restaurant in Megamall, start in the Mega Fashion Hall. Mo-Mo Paradise serves shabu-shabu and sukiyaki on the 3rd level, and Salady serves salads on Level 5. For Filipino food, look for Manam or Mesa. For dumplings, look for Din Tai Fung, and for dim sum, Tim Ho Wan.',
            'items' => [
                ['Mega Fashion Hall', 'The newest part to eat in. Mo-Mo Paradise, Salady, Super Matcha, Kam\'s Roast and Cibo are listed here.'],
                ['Buildings A and B', 'The long main halls. Look here for family restaurants and quick meals.'],
                ['Mega Atrium', 'The part between the main halls, with more restaurants on its upper floors.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in SM Megamall by food',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Food', 'Good to know'],
                    'rows' => [
                        ['Mo-Mo Paradise', 'Shabu-shabu and sukiyaki', '3rd level, Mega Fashion Hall. Its first branch in the Philippines, new in 2026.'],
                        ['Mak\'s Noodle', 'Wonton noodles', 'Its first branch in the Philippines, new in 2026'],
                        ['Salady', 'Korean-style salads', 'Level 5, Mega Fashion Hall. New in 2026.'],
                        ['Kam\'s Roast', 'Roast goose and roast meats', 'Listed on the 3rd floor, Mega Fashion Hall'],
                        ['Din Tai Fung', 'Soup dumplings', 'Ask at the directory'],
                        ['Tim Ho Wan', 'Dim sum', 'Ask at the directory'],
                        ['Manam', 'Filipino', 'Ask at the directory'],
                        ['Mesa', 'Filipino', 'Ask at the directory'],
                        ['Cibo', 'Italian', 'Mega Fashion Hall'],
                    ],
                    'link' => ['Eating nearby instead? See the restaurants in The Podium', '/restaurant-in-podium'],
                ],
            ],
            'note' => 'The mall is long, so check the directory for the building and floor before you walk.',
            'faq' => [
                ['What restaurants are new in SM Megamall?', 'Mo-Mo Paradise, Mak\'s Noodle, Salady and Super Matcha all came to SM Megamall in 2026.'],
                ['Where can I eat Filipino food in Megamall?', 'Manam and Mesa both have a branch listed in SM Megamall. Gerry\'s Grill is another choice for grilled food.'],
            ],
        ],

        'restaurant-in-sm-north' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'By building',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in SM North should you try?',
            'intro' => 'For a sit-down restaurant in SM North EDSA, start at The Block. Azela by Balay Dako serves Filipino food on Level 2, Lugang Café serves Taiwanese food on the second floor, and Tonkotsu Kazan has ramen on the ground floor. For soup dumplings, look for Din Tai Fung.',
            'items' => [
                ['The Block', 'Azela, Lugang Café and Tonkotsu Kazan are listed here.'],
                ['City Center', 'The main building. Look here for quick meals and coffee, such as Candid Coffee.'],
                ['Sky Garden', 'The long roof garden beside the main building, with places to eat along the walk.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in SM North EDSA by food',
                    'intro' => 'In no order. Where we could not confirm the spot, ask at the directory.',
                    'cols' => ['Restaurant', 'Food', 'Where in the mall'],
                    'rows' => [
                        ['Azela by Balay Dako', 'Filipino', 'Level 2, The Block'],
                        ['Lugang Café', 'Taiwanese', 'Second floor, The Block'],
                        ['Tonkotsu Kazan', 'Ramen', 'Ground floor, The Block'],
                        ['Din Tai Fung', 'Soup dumplings', 'Ask at the directory'],
                        ['TuanTuan Chinese Brasserie', 'Chinese', 'Ask at the directory'],
                        ['Yakiniku Like', 'Japanese grill, with a grill for one person', 'Ask at the directory'],
                        ['Mango Tree', 'Thai', 'Ask at the directory'],
                        ['Conti\'s', 'Filipino meals and cakes', 'Ask at the directory'],
                        ['bhc Chicken', 'Korean fried chicken. New in 2026.', 'Ask at the directory'],
                    ],
                    'link' => ['Across the road? See the restaurants in TriNoma', '/restaurant-in-trinoma'],
                ],
            ],
            'note' => 'SM North EDSA is several buildings joined together, so ask which one your restaurant is in.',
            'faq' => [
                ['What restaurants are in The Block at SM North EDSA?', 'Azela by Balay Dako, Lugang Café and Tonkotsu Kazan are all listed at The Block.'],
                ['Is there a new restaurant in SM North EDSA?', 'Yes. Azela by Balay Dako and bhc Chicken are both 2026 arrivals.'],
            ],
        ],

        'restaurant-in-podium' => [
            'updated' => '2026-12-23',
            'id' => 'by-floor',
            'nav' => 'By floor',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Podium is right for your meal?',
            'intro' => 'For dinner with a view, go to Podium Social on Level 6, where Osteria Antica serves Italian food and Brotzeit serves German food. For Chinese food, go to Putien on Level 5. If you want a Filipino restaurant in Podium, look for Manam on the ground floor.',
            'items' => [
                ['Podium Social, Level 6', 'A group of restaurants that opened together in 2025, with views of Ortigas. Good for dinner and drinks.'],
                ['Putien, Level 5', 'Food from Fujian in China. A good table for a family.'],
                ['Ground floor', 'Manam is listed here, on the ADB Avenue side of Ortigas Center.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in The Podium and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Osteria Antica', 'Podium Social, Level 6', 'Italian, with a brick oven'],
                        ['Bistro Aurora', 'Podium Social, Level 6', 'Bistro food, from breakfast to dinner'],
                        ['Brotzeit', 'Podium Social, Level 6', 'German food and beer'],
                        ['H Proper', 'Podium Social, Level 6', 'Coffee and meals'],
                        ['Putien', 'Level 5', 'Chinese, from Fujian'],
                        ['Manam', 'Listed on the ground floor', 'Filipino'],
                        ['Café Breton', 'Ask at the directory', 'Crepes'],
                    ],
                    'link' => ['More choices next door: restaurants in SM Megamall', '/restaurant-in-megamall'],
                ],
            ],
            'note' => 'Book ahead for a weekend dinner at Podium Social.',
            'faq' => [
                ['What is Podium Social?', 'A dining floor on Level 6 of The Podium that opened in 2025. Osteria Antica, Bistro Aurora, H Proper and Brotzeit are there.'],
                ['Where is The Podium?', 'On ADB Avenue in Ortigas Center, a short walk from SM Megamall.'],
            ],
        ],

        'restaurant-in-greenbelt' => [
            'updated' => '2026-12-23',
            'id' => 'which-greenbelt',
            'nav' => 'Which Greenbelt',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which Greenbelt has the restaurant you want?',
            'intro' => 'Most people looking for a restaurant in Greenbelt should go to Greenbelt 3 or Greenbelt 5. Greenbelt 3 has Din Tai Fung, Ember and Casa Armas. Greenbelt 5 has Ippudo, Mesa and Texas Roadhouse. Greenbelt 2 now has T:28, a group of bars and restaurants that opened in December 2026.',
            'items' => [
                ['Greenbelt 3', 'Restaurants on several floors, near the chapel and the park.'],
                ['Greenbelt 5', 'A quieter building, with Filipino, Japanese and Western restaurants.'],
                ['Greenbelt 2', 'Reopened in 2026, mostly with shops. T:28 opened on December 11, 2026, and more of its restaurants are due in 2027.'],
                ['Greenbelt 1', 'Closed for good. It is making way for a new building.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Greenbelt and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Ember', 'Ground floor, Greenbelt 3', 'European. Listed in the Michelin Guide.'],
                        ['Din Tai Fung', '2nd floor, Greenbelt 3', 'Soup dumplings'],
                        ['Casa Armas', '3rd floor, Greenbelt 3', 'Spanish tapas and paella'],
                        ['Ippudo', '2nd floor, Greenbelt 5', 'Ramen'],
                        ['Texas Roadhouse', '2nd floor, Greenbelt 5', 'Steak and ribs'],
                        ['Mesa', 'Greenbelt 5', 'Filipino'],
                    ],
                    'link' => ['A short walk away: restaurants in Glorietta', '/restaurant-in-glorietta'],
                ],
            ],
            'note' => 'Greenbelt has changed a lot since 2024. Check the restaurant\'s own page before you go.',
            'faq' => [
                ['Is Greenbelt 1 still open?', 'No. Greenbelt 1 has closed permanently and will be replaced by a new building.'],
                ['What is T:28 in Greenbelt?', 'A group of bars and restaurants at Greenbelt 2 that opened on December 11, 2026. More of its places are due to open in the first half of 2027.'],
            ],
        ],

        'restaurant-in-glorietta' => [
            'updated' => '2026-12-23',
            'id' => 'which-glorietta',
            'nav' => 'Which Glorietta',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Glorietta should you try?',
            'intro' => 'For something new, try Purple Rice, a Thai restaurant in Glorietta 2. For steak or pasta, go to the second floor of Glorietta 4 for Texas Roadhouse and Italianni\'s. For Chinese food to share, Modern Shanghai is on the third floor of Glorietta 3.',
            'items' => [
                ['Glorietta 2', 'Purple Rice and Ramen Nagi are listed here, and Shaburi & Kintan is on the roof deck.'],
                ['Glorietta 3', 'Modern Shanghai is on the third floor.'],
                ['Glorietta 4', 'Texas Roadhouse and Italianni\'s are on the second floor. The Food Choices food court is listed on the third.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Glorietta and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Purple Rice', 'Glorietta 2', 'Thai. New in 2026.'],
                        ['Ramen Nagi', 'Glorietta 2', 'Ramen'],
                        ['Shaburi & Kintan', 'Roof deck, Glorietta 2', 'Shabu-shabu and Japanese grill'],
                        ['Modern Shanghai', '3rd floor, Glorietta 3', 'Chinese'],
                        ['Texas Roadhouse', '2nd floor, Glorietta 4', 'Steak and ribs'],
                        ['Italianni\'s', '2nd floor, Glorietta 4', 'Italian-American'],
                        ['Tim Ho Wan', 'Ask at the directory', 'Dim sum'],
                    ],
                    'link' => ['Next door: restaurants in Greenbelt', '/restaurant-in-greenbelt'],
                ],
            ],
            'note' => 'Glorietta has been renovated in parts, so a restaurant may have moved. Check before you go.',
            'faq' => [
                ['Is there a food court in Glorietta?', 'Yes. Food Choices is listed on the third floor of Glorietta 4.'],
                ['Where can I eat Thai food in Glorietta?', 'Purple Rice in Glorietta 2. It opened there in 2026.'],
            ],
        ],

        'restaurant-in-festival-mall' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'By mall area',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Festival Mall should you try?',
            'intro' => 'For a sit-down restaurant in Festival Mall, go to the Expansion Wing. Manam and Siklab serve Filipino food there, and Las Flores serves Spanish food in the Heritage Building. The Water Garden beside it has Gerry\'s Grill, Botejyu and Samgyupsalamat, with open space for children.',
            'items' => [
                ['Expansion Wing', 'The newer side of the mall. Manam is on the upper ground floor.'],
                ['Heritage Building', 'Part of the Expansion Wing. Las Flores and Siklab are here.'],
                ['Water Garden', 'The open-air area with places to eat around it.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Festival Mall, Alabang and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Manam', 'Upper ground floor, Expansion Wing', 'Filipino'],
                        ['Siklab', 'Heritage Building, Expansion Wing', 'Filipino'],
                        ['Las Flores', 'Upper ground floor, Heritage Building', 'Spanish'],
                        ['Gerry\'s Grill', 'Lower ground floor, Water Garden', 'Filipino grill'],
                        ['Botejyu', '2nd floor, Water Garden', 'Okonomiyaki and other Japanese food'],
                        ['Samgyupsalamat', 'Water Garden', 'Korean grilled pork'],
                    ],
                    'link' => ['Also in Alabang: restaurants in ATC', '/restaurant-in-atc'],
                ],
            ],
            'note' => 'The old and new sides of the mall are far apart. Ask the driver to drop you at the Water Garden if you are eating there.',
            'faq' => [
                ['Where can you eat outdoors in Festival Mall?', 'At the Water Garden, next to the Expansion Wing. Several restaurants are around it.'],
                ['Where is Festival Mall?', 'In Filinvest City, Alabang, in Muntinlupa. It is also called Festival Alabang.'],
            ],
        ],

        'restaurant-in-sm-aura' => [
            'updated' => '2026-12-23',
            'id' => 'by-floor',
            'nav' => 'By floor',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in SM Aura should you try?',
            'intro' => 'For Chinese food, go to Paradise Dynasty on Level 2 of SM Aura. For a restaurant in SM Aura with open air nearby, go up to the SkyPark on the fifth floor, where Ramen Nagi, Mesa and Yabu have been listed. For a quick meal, use the food court.',
            'items' => [
                ['Upper ground level', 'Coffee: Harlan Coffee and Beanhound are both here.'],
                ['Level 2', 'Paradise Dynasty, for soup dumplings and other Chinese dishes.'],
                ['SkyPark, fifth floor', 'A roof garden with restaurants around it. Go near sunset, when it is cooler.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in SM Aura and where to find them',
                    'intro' => 'In no order. The SkyPark list is older, so check that your choice is still there.',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Paradise Dynasty', 'Level 2', 'Chinese'],
                        ['Lugang Café', 'Ask at the directory', 'Taiwanese'],
                        ['TuanTuan Chinese Brasserie', 'Ask at the directory', 'Chinese'],
                        ['Ramen Nagi', 'SkyPark', 'Ramen'],
                        ['Mesa', 'SkyPark', 'Filipino'],
                        ['Yabu', 'SkyPark', 'Katsu, a breaded pork cutlet'],
                        ['Niu by Vikings', 'SkyPark', 'Buffet'],
                    ],
                    'link' => ['See more restaurants in BGC, by area', '/restaurant-in-bgc'],
                ],
            ],
            'note' => 'SM Aura is at 26th Street and McKinley Parkway in Taguig, near the Market! Market! mall.',
            'faq' => [
                ['Which floor is the SkyPark in SM Aura?', 'The fifth floor. It is a roof garden with restaurants around it.'],
                ['Is SM Aura in BGC?', 'It is at the edge of BGC in Taguig, at 26th Street and McKinley Parkway.'],
            ],
        ],

        'restaurant-in-trinoma' => [
            'updated' => '2026-12-23',
            'id' => 'what-is-new',
            'nav' => 'What is new',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in TriNoma should you try?',
            'intro' => 'The newest places to eat are in The Exchange, a new wing of TriNoma that opened on October 30, 2026. Kyu Kyu Ramen, Maylah Malatang and Max\'s are there. For an Italian restaurant in TriNoma, try Cibo, which opened in September 2026. For Japanese food, look for Kimpura in the Garden Restaurants.',
            'items' => [
                ['The Exchange', 'The new wing. More places, such as Starbucks and Slim Chickens, were still to open when we checked.'],
                ['Mindanao Lobby', 'H Proper Coffee Roasters, Little Flour, Pizza Sisters and Burnt Bean are reported here.'],
                ['Garden Restaurants', 'The area by the roof garden, on several floors.'],
                ['Food Choices', 'The food court, on the second floor.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in TriNoma and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where in the mall', 'Food'],
                    'rows' => [
                        ['Kyu Kyu Ramen', 'The Exchange', 'Ramen'],
                        ['Maylah Malatang', 'The Exchange', 'Malatang, a spicy soup you fill yourself'],
                        ['Max\'s Restaurant', 'The Exchange', 'Filipino, known for fried chicken'],
                        ['Cibo', 'Ask at the directory', 'Italian'],
                        ['Pizza Sisters', 'Mindanao Lobby', 'Pizza'],
                        ['Kimpura', '3rd floor, Garden Restaurants', 'Japanese'],
                        ['Café Breton', '4th floor', 'Crepes and breakfast'],
                    ],
                    'link' => ['Across the road: restaurants in SM North EDSA', '/restaurant-in-sm-north'],
                ],
            ],
            'note' => 'The mall is still being renovated, so some restaurants may have moved.',
            'faq' => [
                ['What is The Exchange at TriNoma?', 'A new wing of the mall with shops and places to eat. It opened on October 30, 2026.'],
                ['Is there a food court in TriNoma?', 'Yes. It is called Food Choices and is listed on the second floor.'],
            ],
        ],

        'restaurant-in-uptown-mall' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'What to try',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Uptown Mall should you try?',
            'intro' => 'For something you will not find in many malls, try Hikiniku To Come on the ground floor of Uptown Mall, for Japanese hamburg steak on rice. For Filipino food, look for Manam. If the restaurant you want in Uptown Mall is full, cross to Uptown Parade for Ramen Ibuki.',
            'items' => [
                ['Uptown Mall', 'The main building, on 9th Avenue in BGC.'],
                ['Uptown Parade', 'A two-level strip of restaurants and bars across from the mall.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Uptown Mall and Uptown Parade',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Hikiniku To Come', 'Ground floor, Uptown Mall', 'Hamburg steak on rice. Its first branch in the Philippines.'],
                        ['Ramen Ibuki', 'Ground floor, Uptown Parade', 'Ramen. New in 2026.'],
                        ['Manam', 'Uptown, ask at the directory', 'Filipino'],
                        ['Din Tai Fung', 'Uptown, ask at the directory', 'Soup dumplings'],
                        ['Samgyuniku', 'Uptown, ask at the directory', 'Korean grilled meat'],
                        ['Parmigiano', 'Uptown Mall', 'Italian'],
                        ['Ippudo', 'Uptown, ask at the directory', 'Ramen'],
                    ],
                    'link' => ['See more restaurants in BGC, by area', '/restaurant-in-bgc'],
                ],
            ],
            'note' => 'Lines get long on weekend nights. Come early or book if the restaurant takes bookings.',
            'faq' => [
                ['Where is Hikiniku To Come in BGC?', 'On the ground floor of Uptown Mall, 9th Avenue. It opened in October 2025.'],
                ['What is the difference between Uptown Mall and Uptown Parade?', 'Uptown Mall is the indoor mall. Uptown Parade is a two-level strip of restaurants and bars across from it.'],
            ],
        ],

        'restaurant-in-tomas-morato' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'First picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Tomas Morato should you try first?',
            'intro' => 'For a first meal, try Palm Grill, a restaurant in Tomas Morato that serves food from southern Mindanao, or Some Thai. Both have a Michelin Bib Gourmand for 2027. For Filipino dishes in an old-style house, go to Romulo Café on Scout Tuazon. For steak, go to Mario\'s, on the avenue since 1981.',
            'items' => [
                ['On the avenue', 'Palm Grill, Mario\'s and Sourdough Café are on Tomas Morato Avenue itself.'],
                ['On the Scout streets', 'Romulo Café and Azadore are on the side streets, a short walk or ride from the avenue.'],
                ['Late at night', 'Behrouz Persian Cuisine on Scout Tobias was listed as open from 11 a.m. to 5 a.m. in October 2026.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Tomas Morato and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Palm Grill', '179 Tomas Morato Avenue', 'Southern Mindanao. Bib Gourmand 2027.'],
                        ['Some Thai', 'Tomas Morato Avenue', 'Thai. Bib Gourmand 2027.'],
                        ['Mario\'s', '191 Tomas Morato Avenue, corner Scout Gandia', 'Steak and Spanish dishes'],
                        ['Romulo Café', '32 Scout Tuazon, corner Scout Lazcano', 'Filipino'],
                        ['Azadore', '111 Scout Fernandez', 'Grilled food'],
                        ['Sourdough Café', '104 Tomas Morato Avenue', 'Bread, sandwiches and coffee'],
                        ['Behrouz Persian Cuisine', 'Scout Tobias', 'Persian'],
                    ],
                    'link' => ['See more restaurants in Quezon City', '/restaurant-in-quezon-city'],
                ],
            ],
            'note' => 'Parking is hard on weekend nights. A ride-hailing car is easier.',
            'faq' => [
                ['Which Tomas Morato restaurants have a Michelin Bib Gourmand?', 'Palm Grill and Some Thai are both on the 2027 Bib Gourmand list.'],
                ['Where can I eat late in Tomas Morato?', 'Behrouz Persian Cuisine on Scout Tobias was listed as open until 5 a.m. in October 2026. Check its hours before you go.'],
            ],
        ],

        'restaurant-in-tagaytay' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'First picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Tagaytay should you choose?',
            'intro' => 'If you have time for only one restaurant in Tagaytay, make it Balay Dako. It serves bulalo and other Filipino food, looks out on Taal Volcano, and has a Michelin Bib Gourmand for 2027. For a special dinner, book Antonio\'s. For bulalo with a lake view, Leslie\'s is the other well-known choice.',
            'items' => [
                ['For bulalo', 'Bulalo is beef shank and marrow soup, the dish Tagaytay is known for. Try Balay Dako, Leslie\'s or Bulalo Point.'],
                ['For a view of Taal', 'Balay Dako, Leslie\'s and Taaleña all look out on the lake. Ask for a table by the edge, and come on a clear morning.'],
                ['For a special meal', 'Antonio\'s in Barangay Neogan is a fine dining restaurant in a garden. Book ahead.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Tagaytay at a glance',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Food', 'Good to know'],
                    'rows' => [
                        ['Balay Dako', 'Filipino, bulalo', 'View of Taal. Bib Gourmand 2027. It does not take bookings, so come early.'],
                        ['Antonio\'s', 'European fine dining', 'Barangay Neogan. In the Michelin Guide 2026.'],
                        ['Leslie\'s', 'Filipino, bulalo', 'View of Taal Lake, on the Tagaytay-Nasugbu Highway'],
                        ['Taaleña', 'Filipino, crispy tawilis', 'View of Taal Lake'],
                        ['Bulalo Point', 'Bulalo', 'Simple, and good for groups'],
                    ],
                    'link' => ['See more restaurants in Tagaytay with a view', '/restaurant-in-tagaytay-with-view'],
                ],
            ],
            'note' => 'Traffic is heavy on weekends and holidays. Eat before 11 a.m. or after 2 p.m. to skip the longest lines.',
            'faq' => [
                ['Does Balay Dako take reservations?', 'No. Expect a wait at lunch and on weekends, so come early.'],
                ['Which Tagaytay restaurants have a view of Taal?', 'Balay Dako, Leslie\'s and Taaleña all look out on Taal Lake and the volcano.'],
                ['What food is Tagaytay known for?', 'Bulalo, a soup of beef shank and bone marrow, and tawilis, a small fish from Taal Lake that is usually fried crisp.'],
            ],
        ],

        'restaurant-in-makati' => [
            'updated' => '2026-12-23',
            'id' => 'by-area',
            'nav' => 'By area',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which part of Makati should you eat in?',
            'intro' => 'The easiest way to choose a restaurant in Makati is by area. Go to Greenbelt or Glorietta to eat and shop, to Poblacion for small restaurants and bars, to Ayala Triangle for dinner after work, and to Rockwell for a quieter evening. Most of the Michelin-starred restaurants in the Philippines are in Makati.',
            'items' => [
                ['Greenbelt and Glorietta', 'Malls side by side in Ayala Center, near the MRT-3 Ayala station.'],
                ['Poblacion', 'Narrow streets with small restaurants and bars. Best at night.'],
                ['Ayala Triangle', 'Restaurants around a park in the business district.'],
                ['Rockwell', 'Power Plant Mall and the towers around it.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Makati to start with',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Area', 'Good to know'],
                    'rows' => [
                        ['Helm', 'Ayala Triangle', 'Two Michelin stars in the 2027 guide. Book well ahead.'],
                        ['Manam at the Triangle', 'Ayala Triangle', 'Filipino. Bib Gourmand 2027.'],
                        ['Blackbird', 'Ayala Triangle', 'In an old airport building. In the Michelin Guide 2027.'],
                        ['Lampara', '5883 Enriquez Street, Poblacion', 'Modern Filipino. Bib Gourmand 2027.'],
                        ['Hapag', '7th floor, The Balmori Suites, Rockwell', 'Filipino tasting menu. One Michelin star.'],
                        ['Toyo Eatery', 'Karrivin, Chino Roces Avenue', 'Filipino. One Michelin star.'],
                        ['Din Tai Fung', '2nd floor, Greenbelt 3', 'Soup dumplings, good for families'],
                    ],
                    'link' => ['See the restaurants in Rockwell', '/restaurant-in-rockwell'],
                ],
            ],
            'note' => 'Starred restaurants often book out weeks ahead. The Bib Gourmand places are easier to get into and cost less.',
            'link' => ['Eating in the mall? See the restaurants in Greenbelt', '/restaurant-in-greenbelt'],
            'faq' => [
                ['Which Makati restaurant has two Michelin stars?', 'Helm has two stars in the Michelin Guide Philippines 2027.'],
                ['Where should I eat in Makati for a good value meal?', 'Try Lampara in Poblacion or Manam at Ayala Triangle. Both are on the 2027 Bib Gourmand list, which is for good food at a fair price.'],
            ],
        ],

        'restaurant-in-greenhills' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'By floor',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Greenhills should you try?',
            'intro' => 'Start at Greenhills Mall if you want a restaurant in Greenhills. Happilee serves Korean food on the lower ground floor, Ebi 10 serves tempura on the ground floor, and Alba serves Spanish food on the third. For Filipino food, look for Locavore or Manam. For pizza, walk to Crosta in O-Square 2.',
            'items' => [
                ['Greenhills Mall', 'The newer mall, also called GH Mall, with restaurants on many floors.'],
                ['O-Square', 'Small buildings beside the mall. Crosta is on the ground floor of O-Square 2.'],
                ['The rest of the shopping center', 'Older restaurants stand around the market stalls and the car parks.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Greenhills and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Happilee Korean Kitchen', 'Lower ground floor, Greenhills Mall', 'Korean'],
                        ['Ebi 10', 'Ground floor, Greenhills Mall', 'Tempura'],
                        ['Alba', '3rd floor, Greenhills Mall', 'Spanish'],
                        ['Three Dots', '6th level, Greenhills Mall', 'Dinner and drinks'],
                        ['Don Don Tei', 'Greenhills Mall', 'Japanese'],
                        ['Locavore', 'Greenhills', 'Filipino'],
                        ['Manam', 'Greenhills', 'Filipino'],
                        ['Crosta', 'Ground floor, O-Square 2', 'Pizza'],
                    ],
                    'link' => ['Going to Ortigas? See the restaurants in SM Megamall', '/restaurant-in-megamall'],
                ],
            ],
            'note' => 'Greenhills is busy in December because of the bazaar. Eat before noon if you can.',
            'faq' => [
                ['Where is Greenhills?', 'Greenhills is in San Juan City, Metro Manila, along Ortigas Avenue.'],
                ['Where can I eat Filipino food in Greenhills?', 'Locavore and Manam both have a branch in Greenhills.'],
            ],
        ],

        'restaurant-in-rockwell' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'First picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Rockwell should you try?',
            'intro' => 'For a casual restaurant in Rockwell, try Sarsa for Filipino food or Pilya\'s Kitchen at The Grid for noodles. Both have a Michelin Bib Gourmand for 2027. For a special dinner, book Hapag at The Balmori Suites, which has one Michelin star. For dumplings, go to Din Tai Fung at One Rockwell.',
            'items' => [
                ['Power Plant Mall', 'The mall in the middle of Rockwell Center. The Grid, its food hall, is good when everyone wants something different.'],
                ['The Balmori Suites', 'Beside the mall, on Hidalgo Drive. Hapag, Ayà and Lusso are here.'],
                ['One Rockwell and Proscenium', 'Restaurants on the ground floors of the towers, a short walk from the mall.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Rockwell Center and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Hapag', '7th floor, The Balmori Suites', 'Filipino tasting menu. One Michelin star.'],
                        ['Ayà', 'The Balmori Suites', 'In the Michelin Guide'],
                        ['Lusso', 'The Balmori Suites', 'Italian and French'],
                        ['Sarsa', 'Rockwell Center', 'Filipino, from Negros. Bib Gourmand 2027.'],
                        ['Pilya\'s Kitchen', 'The Grid, Power Plant Mall', 'Chinese noodles. Bib Gourmand 2027.'],
                        ['Choi Garden', 'P1, Power Plant Mall', 'Chinese'],
                        ['Din Tai Fung', 'Ground floor, One Rockwell', 'Soup dumplings'],
                        ['Feta Mediterranean', 'Proscenium Retail Row', 'Greek and Mediterranean'],
                    ],
                    'link' => ['See more restaurants in Makati, by area', '/restaurant-in-makati'],
                ],
            ],
            'note' => 'Book ahead for Hapag and for any weekend dinner.',
            'faq' => [
                ['Which Rockwell restaurant has a Michelin star?', 'Hapag, on the 7th floor of The Balmori Suites, has one star.'],
                ['Is there a food hall in Rockwell?', 'Yes. The Grid is the food hall in Power Plant Mall.'],
            ],
        ],

        'restaurant-in-eastwood' => [
            'updated' => '2026-12-23',
            'id' => 'what-is-new',
            'nav' => 'What is new',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Eastwood should you try?',
            'intro' => 'For a new restaurant in Eastwood City, try Chili\'s on the second floor of Eastwood Mall or Scratch, a smash burger place at One Eastwood. Both came in 2026. For Japanese food, Ebi 10 has a teppanyaki room. For dessert, Apéritif sells gelato and pastries in the open park.',
            'items' => [
                ['Eastwood Mall', 'The indoor mall, four levels high, with restaurants facing the plaza.'],
                ['Citywalk', 'The open-air strips of restaurants and bars. Best in the evening.'],
                ['Open park', 'The green space in the middle, with Apéritif beside it. Easy with children.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Eastwood City and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Chili\'s', '2nd floor, Eastwood Mall', 'American and Tex-Mex. New in 2026.'],
                        ['Scratch', 'One Eastwood', 'Smash burgers. New in 2026.'],
                        ['Apéritif', 'Eastwood Open Park', 'Gelato and pastries. New in 2026.'],
                        ['Ebi 10', 'Eastwood City', 'Tempura and teppanyaki'],
                        ['Ramen Nagi', 'Eastwood City', 'Ramen'],
                        ['Gerry\'s Grill', 'Eastwood City', 'Filipino grill'],
                        ['The Red Crab', 'Eastwood City', 'Crab and seafood'],
                    ],
                    'link' => ['See more restaurants in Quezon City', '/restaurant-in-quezon-city'],
                ],
            ],
            'note' => 'Eastwood City is in Bagumbayan, Quezon City, along C-5. Traffic is heavy after office hours.',
            'faq' => [
                ['What restaurants are new in Eastwood City?', 'Chili\'s, Scratch and Apéritif all came to Eastwood City in 2026.'],
                ['Is Eastwood in Quezon City?', 'Yes. Eastwood City is in Bagumbayan, Quezon City, along C-5.'],
            ],
        ],

        'restaurant-in-atc' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'What to try',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in ATC should you try?',
            'intro' => 'For Filipino food in Alabang Town Center, try George and Onnie\'s. For steak, try Mamou, and for Japanese food to share, try Watami. Check that your restaurant in ATC is open before you go: part of the mall, The Street, has been under renovation since August 2026 and some restaurants there have closed.',
            'items' => [
                ['George and Onnie\'s', 'Filipino food, one of the newer places in the mall.'],
                ['Mamou', 'Known for steak and pasta.'],
                ['Watami', 'Japanese dishes for sharing.'],
            ],
            'tables' => [
                [
                    'heading' => 'What has changed in Alabang Town Center?',
                    'cols' => ['Restaurant', 'What we found in December 2026'],
                    'rows' => [
                        ['Chili\'s', 'Closed for now. It is expected back after the renovation.'],
                        ['Popeyes', 'Closed on July 31, 2026'],
                        ['Wee Nam Kee', 'Announced that it would close for good on August 17, 2026'],
                    ],
                    'link' => ['Also in Alabang: restaurants in Festival Mall', '/restaurant-in-festival-mall'],
                ],
            ],
            'note' => 'Call the restaurant or check its page first while the work goes on.',
            'link' => ['See more restaurants in Alabang', '/restaurant-in-alabang'],
            'faq' => [
                ['What does ATC mean in Alabang?', 'ATC is Alabang Town Center, a mall in Muntinlupa City.'],
                ['Is Alabang Town Center under renovation?', 'Yes. The part called The Street has been under renovation since August 2026, and some restaurants there have closed.'],
            ],
        ],

        'restaurant-in-estancia' => [
            'updated' => '2026-12-23',
            'id' => 'what-is-new',
            'nav' => 'What is new',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Estancia should you try?',
            'intro' => 'For Filipino food, try Locavore on the ground floor of the East Wing. For Japanese grilled skewers, look for Torikizoku, a new restaurant in Estancia that was due to open on December 2, 2026. For Chinese food to share, there is Modern Shanghai in the mall, or Wong Place at The Royalton nearby.',
            'items' => [
                ['East Wing', 'The newer side of the mall. Locavore is on the ground floor.'],
                ['Main Wing', 'The older side. A Taco Bell opened on the ground floor in December 2026.'],
                ['Capitol Commons', 'The estate around the mall, with more restaurants at street level and a park.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants in Estancia and Capitol Commons',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Locavore', 'Ground floor, East Wing', 'Filipino'],
                        ['Torikizoku', 'Estancia', 'Japanese grilled skewers. New in December 2026.'],
                        ['Taco Bell', 'Ground floor, Main Wing', 'Tacos. New in December 2026.'],
                        ['Modern Shanghai', 'Estancia', 'Chinese'],
                        ['Italianni\'s', 'Estancia', 'Italian-American'],
                        ['TGI Fridays', 'Estancia', 'American'],
                        ['Wong Place', 'The Royalton, Capitol Commons', 'Chinese food and cocktails. New in 2026.'],
                    ],
                    'link' => ['Also in Ortigas: restaurants in The Podium', '/restaurant-in-podium'],
                ],
            ],
            'note' => 'Check the restaurant\'s own page for its hours, most of all if it is new.',
            'faq' => [
                ['Where is Estancia Mall?', 'In Capitol Commons, along Meralco Avenue in Pasig City.'],
                ['What restaurants are new in Estancia?', 'Taco Bell opened in the Main Wing in December 2026, and Torikizoku was due to open on December 2, 2026.'],
            ],
        ],

        'restaurant-in-robinsons-ermita' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'First picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in Robinsons Ermita should you try?',
            'intro' => 'The restaurant in Robinsons Ermita to try first is Azela by Balay Dako, on Level 1 of the Center Atrium. It serves Filipino food with dishes from Negros, and it has a Michelin Bib Gourmand for 2027. For ribs, go to Racks, also on Level 1. The mall is now called Robinsons Manila.',
            'items' => [
                ['Azela by Balay Dako', 'From the group behind Antonio\'s in Tagaytay. Order the kansi, a sour beef shank soup.'],
                ['Racks', 'Ribs and other American food, on Level 1.'],
                ['Soban K-Town Grill', 'Korean grilled meat at your table.'],
            ],
            'tables' => [
                [
                    'heading' => 'What else can you eat at Robinsons Manila?',
                    'intro' => 'These are mapped in and around the mall. Ask at the directory for the floor.',
                    'cols' => ['Food', 'Restaurants to look for'],
                    'rows' => [
                        ['Ramen', 'Ramen Nagi, Ippudo'],
                        ['Chinese', 'Tim Ho Wan, Super Bowl of China'],
                        ['Filipino', 'Cabalen, Max\'s Restaurant, Razon\'s of Guagua'],
                        ['Hot pot and grill', 'Tong Yang'],
                        ['Korean, on the streets nearby', 'Mak Chang, Hwangso-Ga'],
                    ],
                    'link' => ['See more restaurants in Manila', '/restaurant-in-manila'],
                ],
            ],
            'note' => 'The mall is between Pedro Gil, Adriatico and Padre Faura streets. The LRT-1 Pedro Gil and United Nations stations are both nearby.',
            'faq' => [
                ['Is Robinsons Ermita the same as Robinsons Manila?', 'Yes. The mall in Ermita is now called Robinsons Manila. Many people still say Robinsons Ermita or Robinsons Place Manila.'],
                ['Where is Azela in Robinsons Manila?', 'On Level 1, at the Center Atrium, on the corner of Adriatico and Pedro Gil.'],
            ],
        ],

        'restaurant-in-bgc-high-street' => [
            'updated' => '2026-12-23',
            'id' => 'which-restaurant',
            'nav' => 'First picks',
            'eyebrow' => 'Updated December 2026',
            'heading' => 'Which restaurant in BGC High Street should you try?',
            'intro' => 'For Filipino food, the restaurant in BGC High Street to try first is Lore, on the third floor of One Bonifacio High Street Mall. For Italian food, A Mano is in the same mall. For a buffet, go to Vikings at The Alley, and for Japanese grilled skewers, go to Nanbantei of Tokyo.',
            'items' => [
                ['One Bonifacio High Street Mall', 'The indoor mall at 5th Avenue and 28th Street. Lore, A Mano and Café Mediterranean are here.'],
                ['The open-air blocks', 'Low buildings with shops and restaurants on both sides of a long lawn. Easy with children and dogs.'],
                ['High Street Central', 'The third block of the street. Burnt Bean is listed here.'],
            ],
            'tables' => [
                [
                    'heading' => 'Restaurants on Bonifacio High Street and where to find them',
                    'intro' => 'In no order. Nobody paid to be here.',
                    'cols' => ['Restaurant', 'Where', 'Food'],
                    'rows' => [
                        ['Lore', '3rd floor, One Bonifacio High Street Mall', 'Filipino. In the Michelin Guide 2026.'],
                        ['A Mano', 'One Bonifacio High Street Mall', 'Italian, with a wood-fired oven'],
                        ['Café Mediterranean', '3rd floor, One Bonifacio High Street Mall', 'Greek and Mediterranean'],
                        ['Vikings', 'Upper ground floor, The Alley', 'Buffet'],
                        ['Burnt Bean', 'High Street Central', 'Coffee and meals'],
                        ['Nanbantei of Tokyo', 'Bonifacio High Street area', 'Japanese grilled skewers'],
                    ],
                    'link' => ['See the best restaurants in all of BGC', '/restaurant-in-bgc'],
                ],
            ],
            'note' => 'Outdoor tables fill up after sunset. Come before 6 p.m. or book.',
            'faq' => [
                ['Where is BGC High Street?', 'Bonifacio High Street runs through the middle of BGC in Taguig, with One Bonifacio High Street Mall at 5th Avenue and 28th Street.'],
                ['Is there a buffet on BGC High Street?', 'Yes. Vikings is on the upper ground floor of The Alley.'],
            ],
        ],

        // links to related pages added ('links' below)
        'restaurant-in-manila' => ['updated' => '2026-12-23'],
        'restaurant-in-pasay' => ['updated' => '2026-12-23'],
        'restaurant-in-quezon-city' => ['updated' => '2026-12-23'],
        'restaurant-in-ortigas' => ['updated' => '2026-12-23'],
        'restaurant-in-alabang' => ['updated' => '2026-12-23'],
        'restaurant-in-cavite' => ['updated' => '2026-12-23'],
        'restaurant-in-mall-of-asia-seaside' => ['updated' => '2026-12-23'],
        'japanese-restaurant-in-bgc' => ['updated' => '2026-12-23'],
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
            'restaurant-in-manila' => [
                ['Restaurants in Robinsons Ermita', '/restaurant-in-robinsons-ermita'],
                ['Restaurants in Mall of Asia', '/restaurant-in-mall-of-asia'],
                ['Restaurants in Makati, by area', '/restaurant-in-makati'],
                ['Best restaurants in BGC, Taguig', '/restaurant-in-bgc'],
            ],
            'restaurant-in-pasay' => [
                ['Restaurants in Mall of Asia, by mall area', '/restaurant-in-mall-of-asia'],
                ['Best restaurant in Mall of Asia for your group', '/mall-of-asia-where-to-eat'],
                ['Japanese restaurants in Mall of Asia', '/japanese-restaurant-in-mall-of-asia'],
            ],
            'restaurant-in-mall-of-asia' => [
                ['Best restaurant in Mall of Asia for your group', '/mall-of-asia-where-to-eat'],
                ['Japanese restaurants in Mall of Asia', '/japanese-restaurant-in-mall-of-asia'],
            ],
            'restaurant-in-mall-of-asia-seaside' => [
                ['Best restaurant in Mall of Asia, with seaside choices', '/mall-of-asia-where-to-eat'],
                ['Japanese restaurants in Mall of Asia', '/japanese-restaurant-in-mall-of-asia'],
            ],
            'restaurant-in-bgc' => [
                ['Restaurants in BGC High Street', '/restaurant-in-bgc-high-street'],
                ['Restaurants in Uptown Mall', '/restaurant-in-uptown-mall'],
                ['Restaurants in SM Aura', '/restaurant-in-sm-aura'],
            ],
            'japanese-restaurant-in-bgc' => [
                ['Best restaurants in BGC, by area and food', '/restaurant-in-bgc'],
                ['Restaurants in BGC High Street', '/restaurant-in-bgc-high-street'],
                ['Japanese restaurants in Mall of Asia', '/japanese-restaurant-in-mall-of-asia'],
            ],
            'restaurant-in-uptown-mall' => [['Restaurants in BGC High Street', '/restaurant-in-bgc-high-street']],
            'restaurant-in-makati' => [
                ['Restaurants in Greenbelt', '/restaurant-in-greenbelt'],
                ['Restaurants in Glorietta', '/restaurant-in-glorietta'],
                ['Restaurants in Rockwell', '/restaurant-in-rockwell'],
            ],
            'restaurant-in-quezon-city' => [
                ['Restaurants in Tomas Morato', '/restaurant-in-tomas-morato'],
                ['Restaurants in SM North EDSA', '/restaurant-in-sm-north'],
                ['Restaurants in TriNoma', '/restaurant-in-trinoma'],
                ['Restaurants in Eastwood City', '/restaurant-in-eastwood'],
            ],
            'restaurant-in-ortigas' => [
                ['Restaurants in SM Megamall', '/restaurant-in-megamall'],
                ['Restaurants in The Podium', '/restaurant-in-podium'],
                ['Restaurants in Estancia, Capitol Commons', '/restaurant-in-estancia'],
                ['Restaurants in Greenhills', '/restaurant-in-greenhills'],
            ],
            'restaurant-in-alabang' => [
                ['Restaurants in ATC, Alabang Town Center', '/restaurant-in-atc'],
                ['Restaurants in Festival Mall', '/restaurant-in-festival-mall'],
            ],
            'restaurant-in-cavite' => [['Restaurants in Tagaytay: bulalo and Taal views', '/restaurant-in-tagaytay']],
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
