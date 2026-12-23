<?php
// Extra links from pages that already get visitors to related stay and eat guides, read by
// App\Support\GuideExtras::pageLinks(). Key: the page path without the first slash (a keyword guide or a fiesta).
// 'links': guide slug => link text. A guide that is not published is left out; one that names another page as
// canonical links to that page. 'changed': the day the entry was written, for the sitemap's lastmod.
$apayao = [
    'changed' => '2026-12-23',
    'links' => [
        'hotel-in-ilocos-norte' => 'Hotels in Ilocos Norte, next to Apayao',
        'restaurant-in-tuguegarao' => 'Where to eat in Tuguegarao, a gateway to Apayao',
    ],
];
$hundred = [
    'changed' => '2026-12-23',
    'links' => ['hundred-islands-alaminos-pangasinan' => 'Hundred Islands: how to get there, fees and itinerary'],
];
$alaminos = [
    'changed' => '2026-12-23',
    'links' => [
        'hundred-islands-alaminos-pangasinan' => 'Hundred Islands: how to get there, fees and itinerary',
        'beach-resorts-in-pangasinan' => 'Beach resorts in Pangasinan, by town',
        'resort-in-alaminos-pangasinan' => 'Resorts in Alaminos, near the Hundred Islands',
    ],
];
$pili = [
    'changed' => '2026-12-23',
    'links' => [
        'resort-in-naga' => 'Resorts and places to stay in Naga City, near Pili',
        'restaurant-in-naga' => 'Where to eat in Naga City, near Pili',
    ],
];

return [
    'fiestas/cimarrones-festival' => $pili,
    'tourist-spots-in-pili-camarines-sur' => $pili,

    'fiestas/hundred-islands-festival' => $alaminos,
    'tourist-spots-in-alaminos-city-pangasinan' => $alaminos,
    'tourist-spots-in-pangasinan' => $hundred,
    'resort-in-hundred-islands' => $hundred,
    'resort-in-alaminos-pangasinan' => $hundred,
    'beach-resort-in-alaminos-pangasinan' => $hundred,
    'restaurant-in-alaminos-pangasinan' => $hundred,

    'tourist-spots-in-apayao' => $apayao,
    'fiestas/lapat-festival' => $apayao,
    'fiestas/panagbunga-festival' => $apayao,
    'fiestas/kabinnulig-festival' => $apayao,
    'fiestas/say-am-festival' => $apayao,
    'fiestas/pinya-festival-pudtol' => $apayao,
    'fiestas/rambak-ni-mannalon' => $apayao,

    'tourist-spots-in-tingloy-batangas' => [
        'changed' => '2026-12-23',
        'links' => [
            'resort-in-nasugbu-batangas' => 'Resorts in Nasugbu, Batangas',
            'resort-in-batangas' => 'Resorts in Batangas, by town',
        ],
    ],
];
