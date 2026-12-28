<?php
// Extra answers for the site search (App\Services\UnifiedSearchIndex, App\Http\Controllers\SearchController).
// 'links' are guide slug => link text; a guide that is not published is left out (App\Support\GuideExtras::live).
return [
    // places people type that have no page of their own: 'names' is what they type, the links are where we cover it
    'places' => [
        [
            'names' => 'dolarog beach',
            'sub' => 'Dolarog is a beach about 5 km from El Nido town',
            'links' => [
                'resort-in-el-nido' => 'Dolarog, El Nido: places to stay in El Nido',
                'tourist-spots-in-el-nido-palawan' => 'Dolarog, El Nido: tourist spots in El Nido',
            ],
        ],
        // town guides that are a view, so not in the database the search reads
        [
            'names' => 'tourist spots in panabo city davao del norte panavo panabu',
            'sub' => 'Panabo City, Davao del Norte',
            'links' => ['tourist-spots-in-panabo' => 'Tourist Spots in Panabo'],
        ],
        [
            'names' => 'tourist spots in sindangan zamboanga del norte sindagan siari',
            'sub' => 'Sindangan, Zamboanga del Norte',
            'links' => ['tourist-spots-in-sindangan' => 'Tourist Spots in Sindangan'],
        ],
    ],

    // shown when nothing matches: the first entry whose pattern fits the search, else the last one
    'no_match' => [
        [
            // Araullo High School is in Manila
            'match' => '~\baraullo\b~',
            'text' => 'We write about places to visit, not schools. These Manila guides may help:',
            'links' => [
                'tourist-spots-in-manila-metro-manila' => 'Tourist spots in Manila',
                'tourist-spots-in-metro-manila' => 'Tourist spots in Metro Manila',
                'restaurant-in-manila' => 'Where to eat in Manila',
                'resort-in-manila' => 'Places to stay in Manila',
            ],
        ],
        [
            'match' => '~\b(school|university|college|academy|colegio|elementary)\b~',
            'text' => 'We write about places to visit, not schools. Type the city it is in, or start here:',
            'links' => [
                'tourist-spots-in-metro-manila' => 'Tourist spots in Metro Manila',
                'tourist-spots-in-baguio' => 'Tourist spots in Baguio',
                'tourist-spots-in-palawan' => 'Tourist spots in Palawan',
                'tourist-spots-in-cebu' => 'Tourist spots in Cebu',
            ],
        ],
        [
            'match' => '~~',
            'text' => 'Check the spelling, or type the nearest city or province. You can also start here:',
            'links' => [
                'tourist-spots-in-metro-manila' => 'Tourist spots in Metro Manila',
                'tourist-spots-in-baguio' => 'Tourist spots in Baguio',
                'tourist-spots-in-palawan' => 'Tourist spots in Palawan',
                'tourist-spots-in-cebu' => 'Tourist spots in Cebu',
            ],
        ],
    ],
];
