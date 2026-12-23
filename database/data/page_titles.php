<?php
// Search titles (and, where given, descriptions) for guides and festival pages whose stored one is still a
// generated template. Read by App\Support\PageTitles when the page is shown; nothing is saved, and a title or
// description written in the admin always wins. {n} is the number of places in the page's own list.
// At most 60 characters for a title, 155 for a description.
return [
    // keyword guides (/{slug})
    'guides' => [
        'restaurant-in-robinsons-galleria-south' => [
            'title' => 'Restaurants in Robinsons Galleria South: {n} Places to Eat',
            'description' => "Where to eat in and around Robinsons Galleria South: Izakaya Yu Chan, The Cabin, Dexel's Ribs and Steaks, Serenitea and the food court, with map links.",
        ],
        'restaurant-in-robinsons-metro-east' => [
            'title' => 'Restaurants in Robinsons Metro East: {n} Places, Map Links',
            'description' => "Where to eat in and around Robinsons Metro East: Mann Hann, Padi's, Ersao, Kim's Ramyun, Shakey's, Mang Inasal and more, with a map link for each.",
        ],
        'restaurant-in-eton-centris' => [
            'title' => 'Restaurants in Eton Centris: {n} Places to Eat, Map Links',
            'description' => 'Where to eat in and around Eton Centris, Quezon City: North Park, Tong Yang, Ramen Kuroda, Romantic Baboy and Zubuchon, with a map link for each.',
        ],
        'restaurant-in-bgc' => [
            'title' => 'Best Restaurants in BGC: Where to Eat, by Area and Cuisine',
            'description' => 'Ten restaurants in BGC to start with and where each one is, then High Street, Filipino, Japanese, Chinese, buffets and private rooms.',
        ],
        'japanese-restaurant-in-mall-of-asia' => [
            'title' => 'Japanese Restaurants in Mall of Asia: Ramen, Sushi, Katsu',
            'description' => 'Japanese restaurants in SM Mall of Asia: what each one serves, which part of the mall it is in, and where to go with a group or for a buffet.',
        ],
        'mall-of-asia-where-to-eat' => [
            'title' => 'Where to Eat in Mall of Asia: Buffet, Seaside, Steak, Korean',
            'description' => 'Where to eat in SM Mall of Asia: first picks, seaside tables, buffets, quick meals, steak, Chinese and Korean food, and where to find them.',
        ],
        'beach-resorts-in-pangasinan' => [
            'title' => 'Beach Resorts in Pangasinan: Where to Stay, Town by Town',
            'description' => 'Beach resorts in Lingayen, Bolinao, Dasol and Alaminos, Pangasinan: the sand, pools, travel time from Manila and Hundred Islands day trips.',
        ],
        // heading only: the stored one and the one to show
        'where-to-eat-ayala-malls-manila-bay' => ['h1' => ['Best Places to Eat in Ayala Malls Manila Bay', 'Where to Eat in Ayala Malls Manila Bay']],
        'tourist-spots-in-tingloy-batangas' => ['title' => 'Tingloy Batangas: Masasa Beach and Other Tourist Spots'],
        'tourist-spots-in-gapan-nueva-ecija' => ['title' => 'Gapan, Nueva Ecija Tourist Spots: Basilica and Lumang Gapan'],
        'tourist-spots-in-amadeo-cavite' => ['title' => 'Amadeo, Cavite Tourist Spots: Coffee and Balite Falls'],
        'tourist-spots-in-baliuag-bulacan' => ['title' => 'Baliuag, Bulacan Tourist Spots: Church, Museums and Bibingka'],
        'tourist-spots-in-bayombong-nueva-vizcaya' => ['title' => 'Bayombong Nueva Vizcaya: Bangan Hill and Tourist Spots'],
        'tourist-spots-in-binangonan-rizal' => ['title' => 'Binangonan, Rizal Tourist Spots: Petroglyphs, Talim Island'],
        'tourist-spots-in-bangar-la-union' => ['title' => 'Bangar, La Union Tourist Spots: Inabel Weaving and Church'],
        'tourist-spots-in-bulusan-sorsogon' => ['title' => 'Bulusan, Sorsogon Tourist Spots: Bulusan Lake and Waterfalls'],
        'tourist-spots-in-lagonoy-camarines-sur' => ['title' => 'Lagonoy, Camarines Sur Tourist Spots: Waterfalls and Church'],
        'tourist-spots-in-magdalena-laguna' => ['title' => 'Magdalena, Laguna Tourist Spots: Church and Film Town Plaza'],
        'tourist-spots-in-manaoag-pangasinan' => ['title' => 'Manaoag, Pangasinan Tourist Spots: Manaoag Church and Museum'],
        'tourist-spots-in-rosario-batangas' => ['title' => 'Rosario, Batangas Tourist Spots: Tombol Hill and Sinukmani'],
        'tourist-spots-in-urbiztondo-pangasinan' => ['title' => 'Urbiztondo, Pangasinan Tourist Spots: Church and Town Park'],
    ],

    // festival pages (/fiestas/{slug})
    'fiestas' => [
        'giant-lantern-festival' => ['title' => 'Giant Lantern Festival, Pampanga: Date, Venue and Tips'],
        'kadayawan' => ['title' => 'Kadayawan Festival in Davao City: Dates, Parades and History'],
        'pantat-festival' => ['title' => 'Pantat Festival in Zarraga, Iloilo: Dates and Catfish Dishes'],
    ],
];
