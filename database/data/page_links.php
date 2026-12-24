<?php
// Extra links from pages that already get visitors to related stay and eat guides, read by
// App\Support\GuideExtras::pageLinks(). Key: the page path without the first slash (a keyword guide, a fiesta or a blog post).
// 'links': guide slug (or the path of a historical marker page) => link text. A guide that is not published is left out; one that names another page as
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
$baguio = [
    'changed' => '2026-12-23',
    'links' => ['tourist-spots-in-baguio' => 'Tourist spots in Baguio City: hours, fees and a 2-day itinerary'],
];
$picnic = [
    'changed' => '2026-12-23',
    'links' => ['tagaytay-picnic-grove' => 'Tagaytay Picnic Grove: fees, hours and how to get there'],
];
$pili = [
    'changed' => '2026-12-23',
    'links' => [
        'resort-in-naga' => 'Resorts and places to stay in Naga City, near Pili',
        'restaurant-in-naga' => 'Where to eat in Naga City, near Pili',
    ],
];
// historical marker pages: philippine-historical-markers/{province}/{marker}
$barasoain = [
    'changed' => '2026-12-23',
    'links' => ['philippine-historical-markers/bulacan/church-of-barasoain' => 'Barasoain Church in Malolos: its history and how to visit'],
];
$antipolo = [
    'changed' => '2026-12-23',
    'links' => ['philippine-historical-markers/rizal/church-of-antipolo' => 'Antipolo Cathedral: its history and how to get there'],
];
$leyteCapitol = [
    'changed' => '2026-12-23',
    'links' => ['philippine-historical-markers/leyte/capitol-building-of-the-philippines' => 'Leyte Provincial Capitol in Tacloban: its history and where it stands'],
];

return [
    'tourist-spots-in-tacloban-leyte' => $leyteCapitol,
    'tourist-spots-in-leyte' => $leyteCapitol,
    'tourist-spots-in-palo-leyte' => $leyteCapitol,
    'tourist-spots-in-dulag-leyte' => $leyteCapitol,

    'tourist-spots-in-malolos-bulacan' => $barasoain,
    'tourist-spots-in-bulacan' => $barasoain,
    'tourist-spots-in-plaridel-bulacan' => $barasoain,
    'tourist-spots-in-calumpit-bulacan' => $barasoain,

    'tourist-spots-in-antipolo-city-rizal' => $antipolo,
    'tourist-spots-in-rizal' => $antipolo,
    'tourist-spots-in-taytay-rizal' => $antipolo,
    'tourist-spots-in-cainta-rizal' => $antipolo,
    'tourist-spots-in-angono-rizal' => $antipolo,

    'fiestas/cimarrones-festival' => $pili,
    'tourist-spots-in-pili-camarines-sur' => $pili,

    'fiestas/hundred-islands-festival' => $alaminos,
    'tourist-spots-in-alaminos-city-pangasinan' => $alaminos,
    'tourist-spots-in-pangasinan' => $hundred,
    'resort-in-hundred-islands' => $hundred,
    'resort-in-alaminos-pangasinan' => $hundred,
    'beach-resort-in-alaminos-pangasinan' => $hundred,
    'restaurant-in-alaminos-pangasinan' => $hundred,

    'tourist-spots-in-baguio-city-benguet' => $baguio,
    'tourist-spots-in-benguet' => $baguio,
    'tourist-spots-in-la-trinidad-benguet' => $baguio,
    'restaurant-in-baguio' => $baguio,
    'filipino-restaurant-in-baguio' => $baguio,
    'blog/baguio-to-sagada-bus-gl-trans-honest-guide' => ['changed' => '2026-12-24'] + $baguio,

    'tourist-spots-in-tagaytay-city-cavite' => $picnic,
    'tourist-spots-in-cavite' => $picnic,
    'restaurant-in-tagaytay' => $picnic,
    'restaurant-in-tagaytay-with-view' => $picnic,
    'resort-in-tagaytay' => $picnic,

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
