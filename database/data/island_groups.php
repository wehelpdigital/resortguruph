<?php

/*
 * Which island each place is on, for the trip planner: two stops on different islands need a boat
 * (or a flight) between them, not a drive. "province" gives the main island of a province; "towns"
 * lists towns that sit on another island than the rest of their province. Provinces not listed are
 * on Luzon, except those in "mindanao".
 */
return [
    'province' => [
        'Batanes' => 'batan', 'Bohol' => 'bohol', 'Camiguin' => 'camiguin', 'Siquijor' => 'siquijor', 'Guimaras' => 'guimaras',
        'Cebu' => 'cebu', 'Palawan' => 'palawan', 'Masbate' => 'masbate', 'Marinduque' => 'marinduque', 'Romblon' => 'tablas',
        'Catanduanes' => 'catanduanes', 'Biliran' => 'biliran', 'Dinagat Islands' => 'dinagat', 'Sulu' => 'sulu', 'Tawi-Tawi' => 'tawi-tawi',
        'Basilan' => 'basilan', 'Occidental Mindoro' => 'mindoro', 'Oriental Mindoro' => 'mindoro',
        'Negros Occidental' => 'negros', 'Negros Oriental' => 'negros',
        'Aklan' => 'panay', 'Antique' => 'panay', 'Capiz' => 'panay', 'Iloilo' => 'panay',
        'Samar' => 'samar', 'Eastern Samar' => 'samar', 'Northern Samar' => 'samar', 'Leyte' => 'leyte', 'Southern Leyte' => 'leyte',
    ],
    'mindanao' => [
        'Davao del Sur', 'Davao Oriental', 'Davao del Norte', 'Davao de Oro', 'Davao Occidental', 'Misamis Oriental', 'Misamis Occidental',
        'Bukidnon', 'Lanao del Norte', 'Lanao del Sur', 'South Cotabato', 'Sarangani', 'Cotabato', 'Sultan Kudarat', 'Maguindanao', 'Maguindanao del Norte', 'Maguindanao del Sur',
        'Zamboanga del Norte', 'Zamboanga del Sur', 'Zamboanga Sibugay', 'Surigao del Norte', 'Surigao del Sur', 'Agusan del Norte', 'Agusan del Sur',
    ],
    'towns' => [
        'Batanes' => ['Itbayat' => 'itbayat', 'Sabtang' => 'sabtang'],
        'Palawan' => [
            'Coron' => 'calamian', 'Busuanga' => 'calamian', 'Culion' => 'calamian', 'Linapacan' => 'calamian',
            'Agutaya' => 'cuyo', 'Magsaysay' => 'cuyo', 'Cuyo' => 'cuyo', 'Cagayancillo' => 'cagayancillo', 'Kalayaan' => 'kalayaan',
        ],
        'Surigao del Norte' => [
            'General Luna' => 'siargao', 'Dapa' => 'siargao', 'Del Carmen' => 'siargao', 'Pilar' => 'siargao', 'Burgos' => 'siargao',
            'San Isidro' => 'siargao', 'Santa Monica' => 'siargao', 'San Benito' => 'siargao', 'Socorro' => 'bucas-grande',
        ],
        'Cebu' => [
            'Bantayan' => 'bantayan', 'Madridejos' => 'bantayan', 'Santa Fe' => 'bantayan',
            'Poro' => 'camotes', 'Pilar' => 'camotes', 'San Francisco' => 'camotes', 'Tudela' => 'camotes',
        ],
        'Albay' => ['Rapu-Rapu' => 'rapu-rapu'],
        'Batangas' => ['Tingloy' => 'maricaban'],
        'Quezon' => ['Polillo' => 'polillo', 'Burdeos' => 'polillo', 'Panukulan' => 'polillo', 'Patnanungan' => 'polillo', 'Jomalig' => 'jomalig'],
        'Masbate' => [
            'Claveria' => 'burias', 'San Pascual' => 'burias',
            'Batuan' => 'ticao', 'Monreal' => 'ticao', 'San Fernando' => 'ticao', 'San Jacinto' => 'ticao',
        ],
        'Samar' => [
            'Daram' => 'daram', 'Zumarraga' => 'buad', 'Tagapul-an' => 'tagapul-an', 'Santo Niño' => 'santo-nino-samar', 'Almagro' => 'almagro',
        ],
        'Northern Samar' => [
            'Biri' => 'biri', 'Capul' => 'capul', 'San Antonio' => 'dalupiri', 'San Vicente' => 'san-vicente-nsamar', 'Laoang' => 'laoang',
        ],
        'Southern Leyte' => ['Limasawa' => 'limasawa'],
        'Biliran' => ['Maripipi' => 'maripipi'],
        'Sulu' => [
            'Siasi' => 'siasi', 'Pangutaran' => 'pangutaran', 'Pata' => 'pata', 'Tapul' => 'tapul', 'Lugus' => 'lugus',
            'Pandami' => 'pandami', 'Tongkil' => 'tongkil', 'Hadji Panglima Tahil' => 'marunggas',
        ],
        'Tawi-Tawi' => [
            'Bongao' => 'bongao', 'Simunul' => 'simunul', 'Sitangkai' => 'sitangkai', 'Sibutu' => 'sibutu', 'Mapun' => 'mapun',
            'Turtle Islands' => 'turtle-islands',
        ],
        'Romblon' => [
            'Romblon' => 'romblon', 'Banton' => 'banton', 'Concepcion' => 'maestre-de-campo', 'Corcuera' => 'simara',
            'Cajidiocan' => 'sibuyan', 'Magdiwang' => 'sibuyan', 'San Fernando' => 'sibuyan',
        ],
        'Occidental Mindoro' => ['Lubang' => 'lubang', 'Looc' => 'lubang'],
        'Davao del Norte' => ['Island Garden City of Samal' => 'samal'],
        'Cavite' => [],
    ],
];
