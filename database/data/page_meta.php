<?php
// Search titles and descriptions for pages whose text lives in the database, read by App\Support\PageMeta.
// Key: the page path without the first slash. 'from': the titles this one replaces (exact), or 'from_like':
// a pattern for them. Any other title in the database (one written in the admin) is kept, with its description.
// 'changed': the day the entry was written, for the sitemap's lastmod. Set it by hand when you edit an entry.
// 'own_canonical': the page is its own canonical, whatever the database names (App\Models\RgSeoPage).
// 'h1' + 'h1_from': the page's main heading and the stored headings it replaces (an entry may have only these).
// Titles: 60 characters at most.Descriptions: 155 at most. Only say what the page has.
// '{year}' in a title or h1 is the current year (App\Support\PageMeta::year). An entry without a description keeps the page's own.
$fiesta = '~^$|: Dates(,| and) Highlights|\| Tourist Guide Ph$~i';
// the seeded titles of a town guide ("Tourist Spots in Baras, Rizal: Things to Do and Eat")
$town = fn (string $place) => '~^$|^Tourist Spots in ' . preg_quote($place, '~') . '(: Things to Do( and (Local Food|Eat))?)?( \| Tourist Guide Ph)?$~i';
// the same, and the plain titles with the town first ("Silang, Cavite Tourist Spots: Places to Visit & Local Food")
$townFirst = fn (string $place) => '~^$|^(Tourist Spots in ' . preg_quote($place, '~') . '|' . preg_quote($place, '~') . ' Tourist Spots)'
    . '(: (Things to Do|Places to Visit)( (and|&|&amp;) (Local Food|Eat))?)?( \| Tourist Guide Ph)?$~i';

return [
    // ---- pages with their text in a view: only the day it changed, for the sitemap ----
    'contact' => ['changed' => '2026-12-23'],
    'terms' => ['changed' => '2026-12-23'],
    'list-your-business' => ['changed' => '2026-12-23'],
    'hundred-islands-alaminos-pangasinan' => ['changed' => '2026-12-23'],
    'tourist-spots-in-baguio' => ['changed' => '2026-12-29'],
    'tagaytay-picnic-grove' => ['changed' => '2026-12-27'],
    'tourist-spots-in-panabo' => ['changed' => '2026-12-29'],
    'tourist-spots-in-sindangan' => ['changed' => '2026-12-29'],

    // ---- festivals ----
    'fiestas/giant-lantern-festival' => [
        'from_like' => $fiesta,
        'title' => 'Giant Lantern Festival, San Fernando Pampanga: When, Where',
        'description' => 'Ten giant parols, about 20 feet wide, compete in San Fernando, Pampanga on a Saturday before Christmas. When to go, the venue and tips for a good spot.',
        'changed' => '2026-12-24',
    ],
    'fiestas/kadayawan' => [
        'from_like' => $fiesta,
        'title' => 'Kadayawan Festival in Davao City: August Dates and Events',
        'description' => 'Kadayawan fills Davao City every August with street dancing, the Pamulak floral parade and tribal villages. When to go, where to watch and what to eat.',
        'changed' => '2026-12-23',
    ],
    'fiestas/pakwan-festival-bani' => [
        'from_like' => $fiesta,
        'title' => 'Pakwan Festival in Bani, Pangasinan: When It Is, What to See',
        'description' => "Bani's watermelon festival runs from late January to early February: pakwan carving, cookfests, a street parade and mass eating on the closing day.",
        'changed' => '2026-12-25',
    ],
    'fiestas/pantat-festival' => [
        'from_like' => $fiesta,
        'title' => 'Pantat Festival in Zarraga, Iloilo: December Catfish Fiesta',
        'description' => "Zarraga's Pantat Festival honors the town's catfish farmers for about a week every December. The dates, the tribal dance contest and how to get there.",
        'changed' => '2026-12-23',
    ],

    'fiestas/maytinis' => [
        'from_like' => $fiesta,
        'title' => 'Maytinis in Kawit, Cavite: Christmas Eve Floats and Route',
        'description' => 'Every December 24, biblical floats parade through Kawit, Cavite to St. Mary Magdalene church for midnight Mass. The route, where to stand and parking.',
        'changed' => '2026-12-31',
    ],
    // 2027 is written out: the answer on the page (resources/views/fiestas/show.blade.php) is about that edition
    'fiestas/panagbenga' => [
        'from_like' => $fiesta,
        'title' => 'Panagbenga Festival 2027 in Baguio: Dates, Parades and Tips',
        'description' => "When Baguio's flower festival is in 2027, what to see at the street dance, the float parade and Session Road in Bloom, and when to book a room.",
        'h1_like' => '~^$|^Panagbenga\b~i',
        'h1' => 'Panagbenga Festival in Baguio',
        'changed' => '2026-12-31',
    ],

    // 2027 is written out here too: the answer on the page is about that edition
    'fiestas/ati-atihan' => [
        'from_like' => '~^$|\bAti-Atihan\b~i',
        'title' => 'Ati-Atihan Festival 2027 in Kalibo: Dates and How to Go',
        'description' => 'When the Ati-Atihan Festival is in January 2027, where it happens in Kalibo, Aklan, how to get there by plane or from Boracay, and what to see.',
        'changed' => '2026-12-31',
    ],
    'fiestas/dinengdeng-festival' => ['changed' => '2026-12-31'],
    'fiestas/salubong-festival-plaridel' => [
        'from_like' => '~^$|\bSalubong\b~i',
        'title' => 'Salubong Festival in Plaridel, Bulacan: Dec 29 Horse Parade',
        'description' => 'Every December 29, horses and calesas parade in Plaridel, Bulacan as the image of Saint James arrives from Sipat. The order of the day and tips.',
        'changed' => '2027-01-01',
    ],

    // ---- blog posts ----
    // the link to the main Ati-Atihan page (resources/views/blog/show.blade.php): only the day it changed
    'blog/ati-atihan-kalibo-january-festival' => ['changed' => '2026-12-31'],
    'blog/boracay-ati-atihan-kalibo-january-combo' => ['changed' => '2026-12-31'],
    'blog/tourist-spots-in-pangasinan-philippines' => [
        'from_like' => '~^$|^Tourist Spots in Pangasinan\b~i',
        'title' => 'Tourist Spots in Pangasinan, Philippines: Where to Go',
        'changed' => '2026-12-31',
    ],
    // no year: the fees in the post were written in 2026
    'blog/new-tourist-spots-in-baguio' => [
        'from_like' => '~^$|^New Tourist Spots in Baguio\b~i',
        'title' => 'New Tourist Spots in Baguio: Hidden Spots, Fees and Map',
        'changed' => '2027-01-01',
    ],
    'blog/hundred-islands' => [
        'from_like' => '~^$|^Hundred Islands\b~i',
        'title' => 'Hundred Islands Travel Guide: Lucap, Alaminos and Trip Tips',
        'changed' => '2026-12-31',
    ],
    'blog/lgbt-friendly-philippines-couple-destinations' => [
        'from_like' => '~^$|^LGBT-Friendly Philippines\b~i',
        'title' => 'LGBT-Friendly Philippines: Best Destinations for Couples',
        'description' => 'Where same-sex couples are most at ease in the Philippines: Manila, Cebu, Boracay, Panglao and El Nido, plus Pride events, hotel booking and PDA tips.',
        'changed' => '2026-12-31',
    ],

    // ---- places to stay ----
    'resort-in-gensan' => [
        'from_like' => '~^$|^Resorts? in Gensan\b~i',
        'title' => 'Resort in Gensan: 65 Hotels, Inns and Places to Stay',
        'description' => 'Where to stay in General Santos City: hotels, inns and pension houses by area, from Bula to City Heights and Lagao, with map links and how to get there.',
        'changed' => '2026-12-31',
    ],

    // ---- restaurants at a mall ('from' is the title App\Support\KeywordPlaces writes, so the count here is the list's) ----
    'restaurant-in-bf-homes' => [
        'from_like' => '~^$|^(Restaurants? in BF Homes|BF Homes Restaurants?)\b~i',
        'title' => 'Restaurant in BF Homes Parañaque {year}: 61 Places to Eat',
        'description' => "Where to eat in BF Homes, Parañaque: Hana Japanese Cutlet, Thai Fusion, Balai Ilocos, Mensakaba Ramen, Lydia's Lechon and more, with map links.",
        'changed' => '2026-12-31',
    ],
    'restaurant-in-don-antonio' => [
        'from_like' => '~^$|^(Restaurants? in Don Antonio|Don Antonio Restaurants?)\b~i',
        'title' => 'Restaurant in Don Antonio, Quezon City {year}: Where to Eat',
        'description' => "39 places to eat around Don Antonio Heights, Quezon City: Mesa, Gerry's Grill, Hap Chan, JiangNan HotPot, Kanzen Sushi House and more, with map links.",
        'changed' => '2026-12-31',
    ],
    'restaurant-in-sm-bacolod' => [
        'from_like' => '~^$|\bSM (City )?Bacolod\b~i',
        'title' => 'SM Bacolod Restaurants List {year}: 16 Places to Eat',
        'description' => "16 places to eat in and around SM City Bacolod: Vikings, Bob's, Chicken Deli, L'Kaisei, Choobi-Choobi, Aida's and fast food, each with a map link.",
        'changed' => '2026-12-31',
    ],
    'restaurant-in-waltermart-makati' => [
        'from_like' => '~^$|\bWaltermart Makati\b~i',
        'title' => 'Waltermart Makati Restaurants List {year}: 14 Places to Eat',
        'description' => '14 places to eat in and around Waltermart Makati: Unakichi, Yokohama Meat Kitchen, Old Beijing, Sinangag Express, coffee shops and more, with map links.',
        'changed' => '2026-12-31',
    ],
    // the list holds every kind of restaurant around the mall, so the title gives no count of Chinese ones
    'chinese-restaurant-in-greenhills' => [
        'from_like' => '~^$|^Chinese Restaurants? in Greenhills\b~i',
        'title' => 'Chinese Restaurant in Greenhills {year}: Where to Eat',
        'description' => 'Where to find Chinese food in and around Greenhills Mall: Lugang Café, Chow Dynasty, Classic Savory and other places to eat nearby, with map links.',
        'changed' => '2026-12-31',
    ],
    'restaurant-in-eton-centris' => [
        'from_like' => '~^Restaurant in Eton Centris( \d{4})?: (26 Places to Eat|Local Picks \| Tourist Guide Ph)$~i',
        'title' => 'Eton Centris Restaurants List {year}: 26 Places to Eat',
        'description' => '26 restaurants and cafés in and around Eton Centris, Quezon City: Tong Yang, Romantic Baboy, Ramen Kuroda, Zubuchon and more, each with a map link.',
        'changed' => '2026-12-27',
    ],
    'restaurant-in-robinsons-galleria-south' => [
        'from_like' => '~^Restaurant in Robinsons Galleria South( \d{4})?(: 8 Places( to Eat)?| \| Tourist Guide Ph)$~i',
        'title' => 'Robinsons Galleria South Restaurants List {year}: 8 Places',
        'description' => "8 places to eat in and around Robinsons Galleria South in San Pedro, Laguna: Izakaya Yu Chan, The Cabin, Dexel's Ribs and Steaks and more, with map links.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-robinsons-metro-east' => [
        'from_like' => '~^Restaurant in Robinsons Metro East( \d{4})?(: 28 Places( to Eat)?| \| Tourist Guide Ph)$~i',
        'title' => 'Robinsons Metro East Restaurants List {year}: 28 Places',
        'description' => "28 places to eat in and around Robinsons Metro East: Mann Hann, Kim's Ramyun, Ersao, Army Navy, coffee shops and fast food, each with a map link.",
        'changed' => '2026-12-27',
    ],

    'restaurant-in-cubao-expo' => [
        'from_like' => '~^$|^Restaurants? in Cubao Expo( \d{4})?(: (\d+ Places to Eat|Local Picks|Local Food Picks|Where Locals Eat|Honest Picks))?( \| Tourist Guide Ph)?$~i',
        'title' => 'Cubao Expo Restaurants {year}: Where to Eat In and Around It',
        'description' => "Where to eat in and around Cubao Expo, Quezon City: Bellini's, Habanero Kitchen Bar, Miyagi Sushi, Chef's Garage, coffee shops and more, with map links.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-gateway-2' => [
        'from_like' => '~^$|^Restaurants? in Gateway (Mall )?2( \d{4})?(: (\d+ Places to Eat|Local Picks|Local Food Picks|Where Locals Eat|Honest Picks))?( \| Tourist Guide Ph)?$~i',
        'title' => 'Gateway 2 Restaurants List {year}: Where to Eat in Cubao',
        'description' => 'Where to eat in and around Gateway Mall 2 in Cubao: Din Tai Fung, Tim Ho Wan, Manam, Mamou at Home, Cibo, cafés and fast food, each with a map link.',
        'changed' => '2026-12-27',
    ],

    // the counts are the totals of the pages' lists (database/data/keyword_places)
    'restaurant-in-evia' => [
        'from_like' => '~^$|\bEvia\b~i',
        'title' => 'Evia Lifestyle Center Restaurants List {year}: 16 Places',
        'description' => "Evia restaurants in one list: 16 places to eat in and around Evia Lifestyle Center, from Racks and TGI Friday's to ramen and coffee, with map links.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-sm-dasma' => [
        'from_like' => '~^$|\bSM Dasma~i',
        'title' => 'SM Dasma Restaurants List {year}: 19 Places and 10 Top Picks',
        'description' => "SM Dasma restaurant list: ten picks and what each is best for, then all 19 places in and around SM City Dasmariñas, from Max's to Yaki Mix, with map links.",
        'changed' => '2026-12-29',
    ],
    'restaurant-in-vermosa' => [
        'from_like' => '~^$|\bVermosa\b~i',
        'title' => 'Vermosa Restaurants List {year}: 39 Places to Eat in Imus',
        'description' => "Restaurants in Ayala Malls Vermosa, Imus: Texas Roadhouse, Mesa, Ramen Nagi, Denny's, Gerry's Grill and more, with map links and the building of some.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-sm-marikina' => [
        'from_like' => '~^$|\bSM (City )?Marikina\b~i',
        'title' => 'SM Marikina Restaurants List {year}: 20 Places to Eat',
        'description' => "Ten places to start with in SM City Marikina and the floor of each: Vikings, Max's, Kuya J, Pepper Lunch and more, then the full list with map links.",
        'changed' => '2026-12-31',
    ],
    'restaurant-in-sm-north' => [
        'from_like' => '~^$|\bSM North\b~i',
        'title' => 'SM North EDSA Restaurants List {year}: 25 Places to Eat',
        'description' => '25 places to eat in and around SM North EDSA: Din Tai Fung, Mango Tree, Kuya J, Mann Hann, Lan Hot Pot Buffet, cafés and more, each with a map link.',
        'changed' => '2026-12-27',
    ],

    'restaurant-in-marquee-mall' => [
        'from_like' => '~^$|^Restaurants? in Marquee Mall\b~i',
        'title' => 'Marquee Mall Restaurants List {year}: Where to Eat',
        'description' => "Where to eat in and around Marquee Mall, Angeles City: Ikabud, Giligan's Island, TGI Fridays, Makimura Ramen Bar and more, each with a map link.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-glorietta-2' => [
        'from_like' => '~^$|^(Restaurants? in Glorietta 2|Glorietta 2 Restaurants)\b~i',
        'title' => 'Glorietta 2 Restaurants List {year}: Where to Eat in Makati',
        'description' => 'Where to eat in and around Glorietta, Makati: Manam, Tim Ho Wan, Genki Sushi, Hokkaido Ramen Santouka, Outback and more, each with a map link.',
        'changed' => '2026-12-27',
    ],
    'restaurant-in-sm-city-iloilo' => [
        'from_like' => '~^$|^SM City Iloilo Restaurants: Where to Eat and What to Order$|^Restaurant in SM City Iloilo( \d{4})?: (33 Places to Eat|Local Picks \| Tourist Guide Ph)$~i',
        'title' => 'SM City Iloilo Restaurants List {year}: 33 Places to Eat',
        'description' => 'Where to eat in and around SM City Iloilo: Mesa, Vikings Luxury Buffet, Akamon Ramen Bar, Ribshack, Texas Roadhouse and more, each with a map link.',
        'changed' => '2026-12-27',
    ],

    // ---- main guides ('h1_like': a pattern for the seeded headings the new one replaces) ----
    'restaurant-in-bgc' => [
        'from_like' => '~^$|^Restaurants? in BGC\b~i',
        'title' => 'Best Restaurants in BGC ({year}): Filipino, Japanese, Italian',
        'description' => 'Ten restaurants to start with in BGC, Taguig, then Filipino, Japanese, Chinese and Italian places, buffets and 24-hour spots, with locations and hours.',
        'h1_like' => '~^(Where to Find a Good )?Restaurants? in BGC\b~i',
        // no comma in this heading: the guide reads "..., Name:" as the page's province
        'h1' => 'Best Restaurants in BGC',
        'changed' => '2026-12-29',
    ],
    'restaurant-in-bgc-high-street' => [
        'from_like' => '~^$|^Restaurants? in BGC High Street\b~i',
        'title' => 'Restaurant in BGC High Street {year}: Where to Eat by Building',
        'description' => 'Restaurants in BGC High Street with the building and floor of each: Filipino, French, steak, dumplings, Japanese and a buffet, plus where to start.',
        'h1_like' => '~^(Where to Find a Good )?Restaurants? in BGC High Street\b~i',
        'h1' => 'Restaurant in BGC High Street: Where to Eat',
        'changed' => '2026-12-27',
    ],
    'japanese-restaurant-in-megamall' => [
        'from_like' => '~^$|^Japanese Restaurants? in (SM )?Megamall\b~i',
        'title' => 'Japanese Restaurants in SM Megamall (Updated {year})',
        'description' => 'Thirteen Japanese restaurants in SM Megamall with the building and floor of each: ramen, katsu, udon, okonomiyaki and hotpot, plus the newest openings.',
        'h1_like' => '~^(Where to Find a Good )?Japanese Restaurants? in (SM )?Megamall\b~i',
        'h1' => 'Japanese Restaurant in Megamall: Where to Eat by Floor',
        'changed' => '2026-12-27',
    ],
    'buffet-restaurant-in-mall-of-asia' => [
        'from_like' => '~^$|^Buffet Restaurants? in (SM )?Mall of Asia\b~i',
        'title' => 'Buffet Restaurant in Mall of Asia {year}: Eat All You Can',
        'description' => 'Buffets in SM Mall of Asia: Vikings, Four Seasons and Buffet 101 at SM By the Bay, with the building, style and usual lunch and dinner hours of each.',
        'h1_like' => '~^(Where to Find a Good )?Buffet Restaurants? in (SM )?Mall of Asia\b~i',
        'h1' => 'Buffet Restaurant in Mall of Asia: Where to Go',
        'changed' => '2026-12-27',
    ],
    'japanese-restaurant-in-mall-of-asia' => [
        'from_like' => '~^$|^Japanese Restaurants? in (SM )?Mall of Asia\b~i',
        'title' => 'Japanese Restaurant in Mall of Asia {year}: 15 Places by Floor',
        'description' => 'Japanese restaurants in SM Mall of Asia with the wing or floor and what each is known for: ramen, sushi, tempura, katsu and grills, plus tips for groups.',
        'h1_like' => '~^(Where to Find a Good )?Japanese Restaurants? in (SM )?Mall of Asia\b~i',
        'h1' => 'Japanese Restaurant in Mall of Asia: Where to Eat by Floor',
        'changed' => '2026-12-27',
    ],
    'mall-of-asia-where-to-eat' => [
        'from_like' => '~^$|^(SM )?Mall of Asia Where to Eat\b~i',
        'title' => 'Best Restaurants in Mall of Asia {year}: 10 Places to Start',
        'description' => 'Ten restaurants to start with in SM Mall of Asia, then affordable meals, buffets, steak, seafood and the seaside, with where each one is in the mall.',
        'h1_like' => '~^(Where to Find a Good )?(SM )?Mall of Asia Where to Eat\b~i',
        'h1' => 'Best Restaurants in Mall of Asia: Where to Eat',
        'changed' => '2026-12-27',
    ],
    'japanese-restaurant-in-bgc' => [
        'from_like' => '~^$|^Japanese Restaurants? in BGC\b~i',
        'title' => 'Japanese Restaurant in BGC {year}: 13 Places by Area',
        'description' => 'Thirteen Japanese restaurants in BGC, Taguig with the building of each: ramen, udon, sushi, skewers and teppanyaki, plus budget and fine dining picks.',
        'h1_like' => '~^(Where to Find a Good )?Japanese Restaurants? in BGC\b~i',
        'h1' => 'Japanese Restaurant in BGC: Where to Eat by Area',
        'changed' => '2026-12-27',
    ],
    'restaurant-in-megamall' => [
        'from_like' => '~^$|^Restaurants? in (SM )?Megamall\b~i',
        'title' => 'Best Restaurants in Megamall {year}: Japanese, Korean, Buffets',
        'description' => 'Where to eat in SM Megamall: Filipino, Korean, Japanese and Chinese restaurants, a buffet, the new openings of 2026 and what is on each floor.',
        'h1_like' => '~^(Where to Find a Good )?Restaurants? in (SM )?Megamall\b~i',
        'h1' => 'Best Restaurants in Megamall: Where to Eat by Floor',
        'changed' => '2026-12-27',
    ],
    'restaurant-in-arcovia' => [
        'from_like' => '~^$|^Restaurants? in Arcovia\b~i',
        'title' => 'Arcovia Restaurants {year}: Top 10 Places to Eat in Pasig',
        'description' => 'Ten Arcovia restaurants and what each is best for: steak, Italian, Filipino, Korean, seafood, udon and coffee, plus parking and C5 traffic tips.',
        'h1_like' => '~^(Where to Find a Good )?Restaurants? in Arcovia\b~i',
        'h1' => 'Arcovia Restaurants: Where to Eat in Arcovia City',
        'changed' => '2026-12-29',
    ],
    'beach-resorts-in-pangasinan' => [
        'from_like' => '~^$|^Beach Resorts? in Pangasinan\b~i',
        'title' => 'Beach Resorts in Pangasinan: White Sand, Pools and Towns',
        'description' => 'Beach resorts in Pangasinan by town: Bolinao, Dasol, Lingayen and Alaminos, with the sand, travel time from Manila and a Hundred Islands day trip.',
        'h1_like' => '~^Beach Resorts? in Pangasinan\b|^Here Are the Honest Picks|\bWe Would Book$|^Honestly Reviewed by|^Start With These Picks|^Vetted Against Real|^Without Falling Into|Worth a Weekend$|Locals Would Actually Recommend$~i',
        'h1' => 'Beach Resorts in Pangasinan',
        'changed' => '2026-12-23',
    ],

    'where-to-eat-ayala-malls-manila-bay' => [
        'from_like' => '~^$|\bAyala Malls Manila Bay\b~i',
        'title' => 'Ayala Malls Manila Bay Restaurants List {year}: 54 Places',
        'description' => '54 places to eat in and around Ayala Malls Manila Bay: Manam for Filipino food, Genki Sushi for sushi, The Alley by Vikings for a buffet, with map links.',
        'h1_from' => ['Best Places to Eat in Ayala Malls Manila Bay'],
        'h1' => 'Where to Eat in Ayala Malls Manila Bay',
        'changed' => '2026-12-27',
    ],
    'where-to-eat-cubao' => [
        'from_like' => '~^$|\bCubao\b~i',
        'title' => 'Where to Eat in Cubao {year}: Best Restaurants by Budget',
        'description' => "Where to eat in Cubao by budget: Tropical Hut for a quick meal, Gerry's Grill to share with a group and Four Seasons for a buffet, with map links.",
        'changed' => '2026-12-27',
    ],
    'restaurant-in-evia-mall' => [
        'from_like' => '~^$|\bEvia\b~i',
        'title' => 'Affordable Restaurants in Evia Mall {year}: Where to Eat',
        'description' => 'Affordable restaurants in Evia Mall: Popeyes, Hap Chan and the Commune Hall food court for a simple meal, plus ramen, ribs and coffee, with map links.',
        'changed' => '2026-12-27',
    ],

    // its own canonical: the database names /restaurant-in-mall-of-asia, but this page answers another search
    'affordable-restaurant-in-moa' => [
        'own_canonical' => true,
        'from_like' => '~^$|^Affordable Restaurants? in (SM )?(MOA|Mall of Asia)\b~i',
        'title' => 'Affordable Restaurant in Mall of Asia {year}: Where to Eat',
        'description' => 'Affordable restaurants in SM Mall of Asia (MOA): Tokyo Tokyo, Marugame Udon, Bacolod Chicken Inasal and Eggdrop, with where to find each one.',
        'h1_like' => '~^(Where to Find (a )?Good )?Affordable Restaurants? in (SM )?(MOA|Mall of Asia)\b~i',
        'h1' => 'Affordable Restaurant in Mall of Asia: Where to Eat for Less',
        'changed' => '2026-12-27',
    ],

    // its own canonical: the other Gateway Mall pages redirect here (database/data/redirects.php)
    'restaurant-in-gateway-cubao' => [
        'own_canonical' => true,
        'from_like' => '~^$|^(Restaurants? in Gateway Cubao|Gateway Cubao Restaurants?)\b~i',
        'title' => 'Gateway Cubao Restaurants {year}: Where to Eat in Both Malls',
        'description' => 'Gateway Cubao restaurants by floor in Gateway Mall 1 and 2: ten to start with, the new openings of 2026, food courts and how to get there by train.',
        'h1_like' => '~^((Where to Find (a )?Good )?Restaurants? in Gateway Cubao|Gateway Cubao Restaurants?)\b~i',
        'h1' => 'Gateway Cubao Restaurants: Where to Eat in Both Malls',
        'changed' => '2026-12-27',
    ],
    'restaurant-in-glorietta-4' => [
        'from_like' => '~^$|^(Restaurants? in Glorietta 4|Glorietta 4 Restaurants?)\b~i',
        'title' => 'Restaurants in Glorietta 4 ({year}): Full List by Floor',
        'description' => "Restaurants in Glorietta 4, Makati by floor: Fogo de Chão, Texas Roadhouse, Italianni's, Manam and Cibo, plus quick meals on Level 3 and map links.",
        'h1_like' => '~^((Where to Find (a )?Good )?Restaurants? in Glorietta 4|Glorietta 4 Restaurants?)\b~i',
        'h1' => 'Restaurants in Glorietta 4: Where to Eat by Floor',
        'changed' => '2026-12-27',
    ],

    // the list is the table in database/data/guide_extras.php (no OpenStreetMap place list for this mall)
    'restaurant-in-outlets-lipa' => [
        'from_like' => '~^$|^Outlets Lipa Restaurants List 2026: Where to Eat Guide$|^Restaurant in Outlets Lipa(: (Local Picks|Local Food Picks|Where Locals Eat|Honest Picks))?( \| Tourist Guide Ph)?$~i',
        'title' => 'Outlets Lipa Restaurants List {year}: 11 Places to Eat',
        'description' => 'Outlets Lipa restaurants list: 11 places for Filipino, Italian, Japanese and Taiwanese food, coffee and gelato, plus where to eat with kids or groups.',
        'h1_like' => '~\bOutlets (at )?Lipa\b~i',
        'h1' => 'Outlets Lipa Restaurants List {year}: Where to Eat',
        'changed' => '2026-12-31',
    ],

    // ---- town guides ----
    // /tourist-spots-in-baguio also answers "tourist spots in baguio city", so this title names the fees, hours and plan
    'tourist-spots-in-baguio-city-benguet' => [
        'from_like' => $townFirst('Baguio City, Benguet'),
        'title' => 'Baguio City, Benguet Tourist Spots: Fees, Hours, 2-Day Plan',
        'description' => 'Ten tourist spots in Baguio City with the usual hours and which are free or paid, a 2-day plan, where to eat, and the history and festivals of the city.',
        'changed' => '2026-12-29',
    ],
    // '{n}' is the number of tourist spots on the page (App\Support\PageMeta::townTitle)
    'tourist-spots-in-gapan-nueva-ecija' => [
        'from_like' => $townFirst('Gapan, Nueva Ecija'),
        'title' => 'Tourist Spots in Gapan, Nueva Ecija {year}: {n} Places to Visit',
        'description' => 'The Divina Pastora basilica, Lumang Gapan and the plaza are the places to visit in Gapan, Nueva Ecija. Entrance fees, best hours and how to get there.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-lian-batangas' => [
        'from_like' => $townFirst('Lian, Batangas'),
        'title' => 'Tourist Spots in Lian, Batangas {year}: {n} Places to Visit',
        'description' => 'Matabungkay Beach and its rafts, Matuod and San Diego: where to go in Lian, Batangas. What you pay for, how to get there from Manila and a one-day plan.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-tingloy-batangas' => [
        'from_like' => $townFirst('Tingloy, Batangas'),
        'title' => 'Tingloy, Batangas {year}: Beaches, Boat from Anilao and Fees',
        'description' => 'Masasa Beach, Sombrero Island and Mag-asawang Bato: where to go in Tingloy, Batangas. Fees, the boat from Anilao, the last trip back and how to get there.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-amadeo-cavite' => [
        'from_like' => $townFirst('Amadeo, Cavite'),
        'title' => 'Tourist Spots in Amadeo, Cavite {year}: {n} Places to Visit',
        'description' => 'Cafe Amadeo, the coffee mural and Balite Falls: where to go in Amadeo, Cavite. What is free, how to get there from Manila and local food to try.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-orani-bataan' => [
        'from_like' => $townFirst('Orani, Bataan'),
        'title' => 'Tourist Spots in Orani, Bataan {year}: {n} Places to Visit',
        'description' => 'The minor basilica, Tala View Deck and Mount Natib: where to go in Orani, Bataan. The market known for crabs and prawns, and how to get there by bus.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-tubao-la-union' => [
        'from_like' => $townFirst('Tubao, La Union'),
        'title' => 'Tubao, La Union Tourist Spots: Falls, Church and Chichacorn',
        'description' => 'Sangbay and Lang-ay Falls, a church like Baguio Cathedral and the plaza: where to go in Tubao, La Union. Where to buy chichacorn and how to get there.',
        'changed' => '2027-01-01',
    ],
    'tourist-spots-in-balaoan-la-union' => [
        'from_like' => $townFirst('Balaoan, La Union'),
        'title' => 'Balaoan, La Union Tourist Spots: Immuki Island and Lagoons',
        'description' => 'Swim in the lagoons of Immuki Island, see the Almeida Watchtower and try fresh sea urchin in Balaoan, La Union. When to cross and how to get there.',
        'changed' => '2027-01-01',
    ],
    'tourist-spots-in-baao-camarines-sur' => [
        'from_like' => $townFirst('Baao, Camarines Sur'),
        'title' => 'Tourist Spots in Baao, Camarines Sur {year}: {n} Places to Visit',
        'description' => 'Baao Church, the Bishop Barlin monument and Lake Baao: where to go in Baao, Camarines Sur, with local food, festivals and how to get there.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-bula-camarines-sur' => [
        'from_like' => $townFirst('Bula, Camarines Sur'),
        'title' => 'Tourist Spots in Bula, Camarines Sur {year}: {n} Places to Visit',
        'description' => 'Nalalata Falls, Tan-awan Park and the 1706 church: where to go in Bula, Camarines Sur. Swimming and rappelling tips and the jeepney from Naga.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-pasacao-camarines-sur' => [
        'from_like' => $townFirst('Pasacao, Camarines Sur'),
        'title' => 'Tourist Spots in Pasacao {year}: {n} Places to Visit',
        'description' => 'Balogo Beach, Daruanak Island and Stampa Beach: where to go in Pasacao, Camarines Sur. Boat times, the calm months and the ride from Naga.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-carranglan-nueva-ecija' => [
        'from_like' => $townFirst('Carranglan, Nueva Ecija'),
        'title' => 'Tourist Spots in Carranglan {year}: {n} Places to Visit',
        'description' => 'Mount 387, Aloha Falls and breezy Puncan: where to go in Carranglan, Nueva Ecija. Hiking tips, the best months and the bus from Manila.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-santa-rosa-city-laguna' => [
        'from_like' => $townFirst('Santa Rosa City, Laguna'),
        'title' => 'Tourist Spots in Santa Rosa, Laguna {year}: {n} Places to Visit',
        'description' => 'Enchanted Kingdom, Nuvali and Museo de Santa Rosa: where to go in Santa Rosa, Laguna. Visiting tips, local food and how to get there from Manila.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-bayambang-pangasinan' => [
        'from_like' => $townFirst('Bayambang, Pangasinan'),
        'title' => 'Tourist Spots in Bayambang {year}: {n} Places to Visit',
        'description' => 'The 50-meter bamboo statue of St. Vincent Ferrer, the old church and the town museum: where to go in Bayambang, Pangasinan, and how to get there.',
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-carigara-leyte' => [
        'from_like' => $townFirst('Carigara, Leyte'),
        'title' => 'Tourist Spots in Carigara, Leyte {year}: {n} Places to Visit',
        'description' => "Holy Cross Church, Plaza Triunfo and Lauron's Boulevard: where to go in Carigara, Leyte. Street food, roscas, the July fiesta and how to get there.",
        'changed' => '2026-12-31',
    ],
    'tourist-spots-in-bocaue-bulacan' => [
        'from_like' => $townFirst('Bocaue, Bulacan'),
        'title' => 'Bocaue, Bulacan Tourist Spots: River, Shrine and Fireworks',
        'description' => 'What to see in Bocaue, Bulacan: St. Martin of Tours church, the river of the July Pagoda Festival, the Philippine Arena and the fireworks stores of Turo.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-lipa-city-batangas' => [
        'from' => ['', 'Lipa City, Batangas Tourist Spots: Where to Go and Eat', 'Tourist Spots in Lipa City, Batangas: Things to Do and Eat', 'Tourist Spots in Lipa City, Batangas: Things to Do'],
        'title' => 'Lipa City, Batangas Tourist Spots: Cathedral, Museums, Lomi',
        'description' => 'What to see in Lipa City, Batangas: San Sebastian Cathedral, Casa de Segunda, Museo de Lipa and Mt. Malarayat, plus lomi, barako coffee and bus tips.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-dasol-pangasinan' => [
        'from_like' => $townFirst('Dasol, Pangasinan'),
        'title' => 'Dasol, Pangasinan Tourist Spots: Tambobong Beach, Islands',
        'description' => 'What to see in Dasol, Pangasinan: Tambobong Beach, Colibra and Crocodile islands by boat and the salt farms, plus when to go and how to get there.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-la-trinidad-benguet' => [
        'from_like' => $townFirst('La Trinidad, Benguet'),
        'title' => 'La Trinidad, Benguet Tourist Spots: Strawberry Farm, Hikes',
        'description' => 'Pick strawberries, see the StoBoSa hillside murals and hike Mt. Yangbew or Mt. Kalugong in La Trinidad, Benguet, a short jeepney ride from Baguio.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-mangaldan-pangasinan' => [
        'from_like' => $townFirst('Mangaldan, Pangasinan'),
        'title' => 'Mangaldan, Pangasinan Tourist Spots: Church, Museum, Tapa',
        'description' => 'What to see in Mangaldan, Pangasinan: St. Thomas Aquinas church, Museo Mangaldan and the river, plus pindang tapa, peanut brittle and how to get there.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-obando-bulacan' => [
        'from_like' => $townFirst('Obando, Bulacan'),
        'title' => 'Obando, Bulacan Tourist Spots: Church and Fertility Dance',
        'description' => 'What to see in Obando, Bulacan: the church of the May 17 to 19 fertility dance, the island village of Binuangan and the mangroves, and how to get there.',
        'changed' => '2026-12-29',
    ],
    'tourist-spots-in-baliuag-bulacan' => [
        'from' => ['Tourist Spots in Baliuag, Bulacan: Things to Do and Eat'],
        'title' => 'Baliuag, Bulacan Tourist Spots: Church, Museums and Food',
        'description' => 'What to see in Baliuag (Baliwag) City: the 1774 church, two museums, Plaza Naning and clay-pot bibingka, plus the Holy Week processions and bus routes.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-bayombong-nueva-vizcaya' => [
        'from' => ['Tourist Spots in Bayombong, Nueva Vizcaya: Things to Do'],
        'title' => 'Bayombong, Nueva Vizcaya: Tourist Spots and How to Get There',
        'description' => 'Places to see in Bayombong, Nueva Vizcaya: Bangan Hill view deck, St. Dominic Cathedral, Capitol Park and a flower farm, with festivals and bus directions.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-binangonan-rizal' => [
        'from' => ['Tourist Spots in Binangonan, Rizal: Things to Do and Eat'],
        'title' => 'Binangonan, Rizal Tourist Spots: Petroglyphs and Talim',
        'description' => 'See the Angono-Binangonan Petroglyphs, hike Mount Tagapo on Talim Island and climb Kalbaryo, with boat times, opening days and how to get there.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-bangar-la-union' => [
        'from' => ['Tourist Spots in Bangar, La Union: Things to Do and Eat'],
        'title' => 'Bangar, La Union Tourist Spots: Inabel Weaving and Church',
        'description' => 'Watch inabel weavers at their looms, see the three-belfry church and visit the bolo makers. What to see in Bangar, La Union, and how to get there by bus.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-bulusan-sorsogon' => [
        'from' => ['Tourist Spots in Bulusan, Sorsogon: Things to Do and Eat'],
        'title' => 'Bulusan, Sorsogon Tourist Spots: Lake, Falls and Watchtowers',
        'description' => 'Kayak on Bulusan Lake, swim at Palogtoc Falls and see the church inside old stone watchtowers, with volcano alert notes and how to get to Bulusan.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-lagonoy-camarines-sur' => [
        'from' => ['Tourist Spots in Lagonoy, Camarines Sur: Things to Do'],
        'title' => 'Lagonoy Tourist Spots: Waterfalls, Blue Lagoon, Old Church',
        'description' => 'Where to go in Lagonoy, Camarines Sur: Lubas, Gabao and Bulan-ogan Falls, the Blue Lagoon and the 1874 church, with trail tips and the ride from Naga.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-magdalena-laguna' => [
        'from' => ['Tourist Spots in Magdalena, Laguna: Things to Do and Eat'],
        'title' => 'Magdalena, Laguna Tourist Spots: Jacinto Shrine and Plaza',
        'description' => 'The Little Hollywood of Laguna: the church where Emilio Jacinto took refuge, a plaza seen in films, the Walk of Fame, Bahay Laguna and how to get there.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-manaoag-pangasinan' => [
        'from' => ['Tourist Spots in Manaoag, Pangasinan: Things to Do and Eat'],
        'title' => 'Manaoag Tourist Spots: Church Guide, Blessings and Food',
        'description' => 'What to do at Manaoag Church in Pangasinan: touch the mantle, light candles, have rosaries or a car blessed, see the museum and buy tupig outside.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-rosario-batangas' => [
        'from' => ['Tourist Spots in Rosario, Batangas: Things to Do and Eat'],
        'title' => 'Rosario, Batangas Tourist Spots: Tombol Hill and Sinukmani',
        'description' => 'What to see in Rosario, Batangas: Tombol Hill and its grotto, the parish church and the racing circuit, plus the June 9 Sinukmani Festival and bus tips.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-urbiztondo-pangasinan' => [
        'from' => ['Tourist Spots in Urbiztondo, Pangasinan: Things to Do'],
        'title' => 'Urbiztondo, Pangasinan Tourist Spots for a Short Stop',
        'description' => "Urbiztondo is rice country south of San Carlos City. See the Recollect-run church in Pasibi East and People's Park, plus how to get there.",
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-valencia-bohol' => [
        'from_like' => $town('Valencia, Bohol'),
        'title' => 'Valencia, Bohol Tourist Spots: Badiang Spring and Church',
        'description' => 'What to see in Valencia, Bohol: the pools of Badiang Spring, the Santo Niño church with its two-tone floor and the Sunday market, plus how to get there.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-agoo-la-union' => [
        'from_like' => $town('Agoo, La Union'),
        'title' => 'Agoo, La Union Tourist Spots: Basilica, Museum and Eco Park',
        'description' => "See Agoo in half a day: the Basilica of Our Lady of Charity, Museo Iloko, Eco-Fun World's beach park and the Eagle of the North, plus how to get there.",
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-angono-rizal' => [
        'from_like' => $town('Angono, Rizal'),
        'title' => 'Angono, Rizal Tourist Spots: Art Museums and Petroglyphs',
        'description' => "What to see in Angono, the art capital: Blanco Family Museum, Botong Francisco's house, murals, the petroglyphs and Higantes, plus how to get there.",
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-baras-rizal' => [
        'from_like' => $town('Baras, Rizal'),
        'title' => 'Baras, Rizal Tourist Spots: Masungi, 1686 Church and Falls',
        'description' => 'Plan a Baras trip: how to book Masungi Georeserve, the 1686 church with bats in its roof, Palo Alto Falls and the lakeside park, plus routes from Manila.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-cainta-rizal' => [
        'from_like' => $town('Cainta, Rizal'),
        'title' => 'Cainta, Rizal Tourist Spots: Old Church, Bibingka, Monument',
        'description' => "See Cainta in half a day: the church whose facade survived the 1899 fire, Aling Kika's brick-oven bibingka and the Sepoy monument, plus how to get there.",
        'changed' => '2026-12-25',
    ],
    'tourist-spots-in-calumpit-bulacan' => [
        'from_like' => $townFirst('Calumpit, Bulacan'),
        'title' => 'Calumpit, Bulacan Tourist Spots: Things to Do & Eat',
        'description' => 'What to see in Calumpit, Bulacan: the old San Juan Bautista Church, Meyto Shrine, the June 23 Libad river procession and garlicky longganisa.',
        'changed' => '2026-12-25',
    ],
    'tourist-spots-in-silang-cavite' => [
        'from_like' => $townFirst('Silang, Cavite'),
        'title' => 'Silang, Cavite Tourist Spots: Places to Visit & Local Food',
        'description' => 'What to see in Silang, Cavite: the 1630s stone church, Gourmet Farms, Ilog Maria Honeybee Farm and a natural bridge, plus how to get there.',
        'changed' => '2026-12-25',
    ],
    'tourist-spots-in-sison-pangasinan' => [
        'from_like' => $townFirst('Sison, Pangasinan'),
        'title' => 'Sison, Pangasinan Tourist Spots: Things to Do & Eat',
        'description' => 'Swim in the turquoise pools of nine-tier Antong Falls and see the Mount Carmel shrine in Sison, Pangasinan, with trail tips and how to get there.',
        'changed' => '2026-12-25',
    ],
    'tourist-spots-in-arayat-pampanga' => [
        'from_like' => $townFirst('Arayat, Pampanga'),
        'title' => 'Arayat, Pampanga Tourist Spots: Places to Visit & Eat',
        'description' => "Hike Mount Arayat's South Peak or Pinnacle trail, cool off in the national park pools and see the 1753 church. When to go and how to get to Arayat.",
        'changed' => '2026-12-25',
    ],
    'tourist-spots-in-anini-y-antique' => [
        'from_like' => $town('Anini-y, Antique'),
        'title' => 'Anini-y, Antique Tourist Spots: Nogas Island and Hot Spring',
        'description' => 'Soak at Siraan Hot Spring, cross to Nogas Island in 10 to 15 minutes and see the coral-stone church in Anini-y, Antique, with vans from Iloilo and tips.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-aringay-la-union' => [
        'from_like' => $town('Aringay, La Union'),
        'title' => 'Aringay, La Union Tourist Spots: Beach, Lagoons, Old Tunnel',
        'description' => 'Where to go in Aringay, La Union: Samara Beach, Dulao and Berlin lagoons, the 1913 railway tunnel and Bubon Posi trail, with bangus, oysters and bus tips.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-bacacay-albay' => [
        'from_like' => $town('Bacacay, Albay'),
        'title' => 'Bacacay, Albay Tourist Spots: Cagraray Island and Beaches',
        'description' => 'See Bacacay, Albay: Misibis Bay, the Cagraray Eco-Energy Park, Pinamuntugan Island and the 1660 church, with boats, tides and the road from Legazpi.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-bambang-nueva-vizcaya' => [
        'from_like' => $town('Bambang, Nueva Vizcaya'),
        'title' => 'Bambang, Nueva Vizcaya Tourist Spots: Church, Salt Springs',
        'description' => 'What to see in Bambang, Nueva Vizcaya: the 1791 brick church, the Salinas salt mounds, the big produce market and side trips to Dupax, plus bus routes.',
        'changed' => '2026-12-23',
    ],
    'tourist-spots-in-buhi-camarines-sur' => [
        'from_like' => $townFirst('Buhi, Camarines Sur'),
        'title' => 'Buhi, Camarines Sur Tourist Spots: Lake Buhi and Itbog Falls',
        'description' => 'Ride a banca on Lake Buhi, walk to Itbog Twin Falls and see the stone church with its tall belfry, plus the rare sinarapan fish and the way from Naga.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-miagao-iloilo' => [
        'from_like' => $townFirst('Miagao, Iloilo'),
        'title' => 'Miagao, Iloilo Tourist Spots: UNESCO Church, Hablon, Falls',
        'description' => 'See the UNESCO-listed Miagao Church, visit hablon weavers and cross Taytay Boni, then hike to Bugsukan Falls. With jeepney and bus tips from Iloilo City.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-ocampo-camarines-sur' => [
        'from_like' => $townFirst('Ocampo, Camarines Sur'),
        'title' => 'Ocampo, Camarines Sur Tourist Spots: Deer Farm, Strawberries',
        'description' => 'Meet the deer at Ocampo Deer Farm, see the strawberry and bamboo farms on the slopes of Mt. Isarog, and find out how to get there by bus from Naga.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-currimao-ilocos-norte' => [
        'from_like' => $townFirst('Currimao, Ilocos Norte'),
        'title' => 'Currimao, Ilocos Norte Tourist Spots: Beach and Watchtowers',
        'description' => 'What to see in Currimao, Ilocos Norte: the Pangil coral rocks, two Spanish-era watchtowers, the tabacalera ruins and calm beaches, 26 km from Laoag.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-bangui-ilocos-norte' => [
        'from_like' => $townFirst('Bangui, Ilocos Norte'),
        'title' => 'Bangui, Ilocos Norte Tourist Spots: Windmills, Bay and Falls',
        'description' => 'See the 20 Bangui windmills up close on the beach, the best views of the bay, Sentinella Hill and Abang Falls, plus when to go and the bus from Laoag.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-rizal-occidental-mindoro' => [
        'from_like' => $townFirst('Rizal, Occidental Mindoro'),
        'title' => 'Rizal, Occidental Mindoro Tourist Spots: Sunrise Hill Views',
        'description' => 'Where to go in Rizal, Occidental Mindoro: sunrise at Good Morning Hills, camping on Mount Zion and Mounts Iglit-Baco park, plus the way from San Jose.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-santa-lucia-ilocos-sur' => [
        'from_like' => $townFirst('Santa Lucia, Ilocos Sur'),
        'title' => 'Santa Lucia, Ilocos Sur Tourist Spots: Domed Church, Peanuts',
        'description' => 'See the only domed church in Ilocos Sur and its image of Saint Lucy, walk up Bantay Calvaryo and buy local peanuts, an easy stop south of Candon.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-bustos-bulacan' => [
        'from' => ['', 'Bustos, Bulacan: Best Tourist Spots, Food and Travel Tips', 'Tourist Spots in Bustos, Bulacan: Things to Do and Eat'],
        'title' => 'Bustos, Bulacan Tourist Spots: Bustos Dam, Church and Minasa',
        'description' => 'What to see in Bustos, Bulacan: the dam on the Angat River, the Santo Niño church and the minasa bakers, plus the January festival and how to get there.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-laoag-city-ilocos-norte' => [
        'from' => ['', 'Laoag City, Ilocos Norte Tourist Spots: Where to Go and Eat', 'Tourist Spots in Laoag City, Ilocos Norte: Things to Do'],
        'title' => 'Laoag City, Ilocos Norte Tourist Spots: Dunes and Bell Tower',
        'description' => 'See the Sinking Bell Tower, ride a 4x4 on the La Paz Sand Dunes and eat empanada at Dap-ayan, plus museums, when to go and how to get to Laoag City.',
        'changed' => '2026-12-27',
    ],
    'tourist-spots-in-mabalacat-pampanga' => [
        'from' => ['', 'Mabalacat, Pampanga: Top Tourist Spots and Day Trip Guide', 'Tourist Spots in Mabalacat, Pampanga: Things to Do and Eat'],
        'title' => 'Mabalacat, Pampanga Tourist Spots: Clark Museum and Zoocobia',
        'description' => 'What to see in Mabalacat, Pampanga: Clark Parade Grounds, Clark Museum, the kamikaze memorial and Zoocobia Fun Zoo, plus the bus to Dau and when to go.',
        'changed' => '2026-12-27',
    ],
];
