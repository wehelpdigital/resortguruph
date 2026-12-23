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
            'title' => 'Best Restaurant in BGC, Taguig: Where to Eat, by Area',
            'description' => 'Ten restaurants in BGC to start with and where each one is, then High Street, Filipino, Japanese, Chinese, buffets and private rooms.',
            'h1' => ['Where to Find a Good Restaurant in BGC', 'Where to Find the Best Restaurant in BGC'],
        ],
        'restaurant-in-bgc-high-street' => [
            'title' => 'Restaurants in BGC High Street: Where to Eat First',
            'description' => 'Where to eat on Bonifacio High Street, BGC: Lore, A Mano, Vikings, Nanbantei of Tokyo and more, with the building and floor for each.',
        ],
        'restaurant-in-mall-of-asia' => [
            'title' => 'Restaurants in Mall of Asia: Where to Eat, by Mall Area',
            'description' => 'Restaurants in SM Mall of Asia by part of the mall: the Entertainment Mall, Main Mall, the two wings and SM By the Bay, and by kind of food.',
        ],
        'restaurant-in-megamall' => [
            'title' => 'Restaurants in Megamall: Where to Eat and What Is New',
            'description' => 'Where to eat in SM Megamall: new places such as Mo-Mo Paradise and Mak\'s Noodle, plus Filipino, dumplings, dim sum and Italian food.',
        ],
        'restaurant-in-sm-north' => [
            'title' => 'Restaurants in SM North EDSA: Where to Eat, by Building',
            'description' => 'Where to eat in SM North EDSA: Azela, Lugang Café and ramen at The Block, plus Din Tai Fung, Thai, Japanese grill and Korean chicken.',
        ],
        'restaurant-in-podium' => [
            'title' => 'Restaurants in Podium, Ortigas: Where to Eat, by Floor',
            'description' => 'Where to eat in The Podium, Ortigas: Podium Social on Level 6, Putien on Level 5, Manam and more, with the floor and food for each.',
        ],
        'restaurant-in-greenbelt' => [
            'title' => 'Restaurants in Greenbelt, Makati: Where to Eat Now',
            'description' => 'Where to eat in Greenbelt 3 and Greenbelt 5, what opened at Greenbelt 2 in December 2026, and which floor each restaurant is on.',
        ],
        'restaurant-in-glorietta' => [
            'title' => 'Restaurants in Glorietta, Makati: Where to Eat',
            'description' => 'Where to eat in Glorietta 2, 3 and 4: Thai, ramen, steak, Italian and Chinese food, the food court, and the floor for each restaurant.',
        ],
        'restaurant-in-festival-mall' => [
            'title' => 'Restaurants in Festival Mall, Alabang: Where to Eat',
            'description' => 'Where to eat in Festival Mall, Alabang: Manam, Siklab and Las Flores in the Expansion Wing, and Gerry\'s Grill and more at the Water Garden.',
        ],
        'restaurant-in-sm-aura' => [
            'title' => 'Restaurants in SM Aura, BGC: Where to Eat, by Floor',
            'description' => 'Where to eat in SM Aura, Taguig: Paradise Dynasty on Level 2, the SkyPark restaurants on the fifth floor, coffee and the food court.',
        ],
        'restaurant-in-trinoma' => [
            'title' => 'Restaurants in TriNoma: Where to Eat and What Is New',
            'description' => 'Where to eat in TriNoma, Quezon City: the new wing The Exchange, Cibo, Kimpura, the Garden Restaurants and the food court.',
        ],
        'restaurant-in-uptown-mall' => [
            'title' => 'Restaurants in Uptown Mall, BGC: Where to Eat',
            'description' => 'Where to eat in Uptown Mall and Uptown Parade, BGC: Hikiniku To Come, Ramen Ibuki, Manam, Din Tai Fung, Korean grill and Italian food.',
        ],
        'restaurant-in-tomas-morato' => [
            'title' => 'Restaurants in Tomas Morato: Where to Eat in Quezon City',
            'description' => 'Where to eat in Tomas Morato: Palm Grill, Some Thai, Mario\'s, Romulo Café and more, with the street for each and where to eat late.',
        ],
        'restaurant-in-tagaytay' => [
            'title' => 'Restaurants in Tagaytay: Bulalo, Taal Views and Fine Dining',
            'description' => 'Where to eat in Tagaytay: Balay Dako and Leslie\'s for bulalo with a view of Taal, Antonio\'s for a special dinner, and tips to skip the lines.',
        ],
        'restaurant-in-makati' => [
            'title' => 'Restaurants in Makati: Where to Eat, by Area',
            'description' => 'Where to eat in Makati by area: Greenbelt, Glorietta, Poblacion, Ayala Triangle and Rockwell, with Michelin picks and places for families.',
        ],
        'restaurant-in-greenhills' => [
            'title' => 'Restaurants in Greenhills, San Juan: Where to Eat',
            'description' => 'Where to eat in Greenhills, San Juan: Korean, tempura, Spanish, Filipino and pizza, with the floor or building for each restaurant.',
        ],
        'restaurant-in-rockwell' => [
            'title' => 'Restaurants in Rockwell, Makati: Where to Eat',
            'description' => 'Where to eat in Rockwell, Makati: Hapag, Sarsa, The Grid food hall, Din Tai Fung and more, at Power Plant Mall and the towers beside it.',
        ],
        'restaurant-in-eastwood' => [
            'title' => 'Restaurants in Eastwood City: Where to Eat and What Is New',
            'description' => 'Where to eat in Eastwood City, Quezon City: Chili\'s, Scratch and Apéritif, new in 2026, plus Japanese food, seafood and Filipino grills.',
        ],
        'restaurant-in-atc' => [
            'title' => 'Restaurants in ATC (Alabang Town Center): Where to Eat',
            'description' => 'Where to eat in Alabang Town Center (ATC), and which restaurants closed during the 2026 renovation. Filipino, steak and Japanese food.',
        ],
        'restaurant-in-estancia' => [
            'title' => 'Restaurants in Estancia, Capitol Commons: Where to Eat',
            'description' => 'Where to eat in Estancia Mall, Pasig: Locavore, Torikizoku, Taco Bell, Modern Shanghai and more, plus Wong Place in Capitol Commons.',
        ],
        'restaurant-in-robinsons-ermita' => [
            'title' => 'Restaurants in Robinsons Ermita, Manila: Where to Eat',
            'description' => 'Where to eat in Robinsons Ermita, now Robinsons Manila: Azela by Balay Dako, Racks, ramen, dim sum, Filipino food and Korean grills nearby.',
        ],
        'japanese-restaurant-in-mall-of-asia' => [
            'title' => 'Japanese Restaurant in Mall of Asia: Ramen, Sushi, Katsu',
            'description' => 'Japanese restaurants in SM Mall of Asia: what each one serves, which part of the mall it is in, and where to go with a group or for a buffet.',
        ],
        'mall-of-asia-where-to-eat' => [
            'title' => 'Best Restaurant in Mall of Asia: Buffets, Seaside and Steak',
            'description' => 'Where to eat in SM Mall of Asia: first picks, seaside tables, buffets, quick meals, steak, Chinese and Korean food, and where to find them.',
            'h1' => ['Where to Find a Good Mall of Asia Where to Eat', 'Where to Find the Best Restaurant in Mall of Asia'],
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
