<?php
// Extra links from pages that already get visitors to related stay and eat guides, read by
// App\Support\GuideExtras::pageLinks(). Key: the page path without the first slash (a keyword guide, a fiesta or a blog post).
// 'links': guide slug (or the path of a historical marker page or a hub item page) => link text. A guide that is not published is left out; one that names another page as
// canonical links to that page. 'changed': the day the entry was written, for the sitemap's lastmod.
$apayao = [
    'changed' => '2026-12-23',
    'links' => [
        'hotel-in-ilocos-norte' => 'Hotels in Ilocos Norte, next to Apayao',
        'restaurant-in-tuguegarao' => 'Where to eat in Tuguegarao, a gateway to Apayao',
    ],
];
// 'post:...' is a blog post found by its title (App\Support\GuideExtras::live)
$hundred = [
    'changed' => '2026-12-24',
    'links' => [
        'hundred-islands-alaminos-pangasinan' => 'Hundred Islands: how to get there, fees and itinerary',
        'post:Hundred Islands@2026-12-23' => '',
    ],
];
$festivals = [
    'changed' => '2026-12-24',
    'links' => ['post:Top 20 Festivals' => 'Top 20 Festivals in the Philippines'],
];
$alaminos = [
    'changed' => '2026-12-24',
    'links' => [
        'hundred-islands-alaminos-pangasinan' => 'Hundred Islands: how to get there, fees and itinerary',
        'post:Hundred Islands@2026-12-23' => '',
        'beach-resorts-in-pangasinan' => 'Beach resorts in Pangasinan, by town',
        'resort-in-alaminos-pangasinan' => 'Resorts in Alaminos, near the Hundred Islands',
    ],
];
$baguio = [
    'changed' => '2026-12-23',
    'links' => ['tourist-spots-in-baguio' => 'Tourist spots in Baguio City: hours, fees and a 2-day itinerary'],
];
$picnic = [
    'changed' => '2026-12-27',
    'links' => ['tagaytay-picnic-grove' => 'Tagaytay Picnic Grove entrance fee, hours and photos'],
];
$panabo = [
    'changed' => '2026-12-29',
    'links' => ['tourist-spots-in-panabo' => 'Tourist spots in Panabo: mangrove boardwalk, eco-park and how to get there'],
];
$sindangan = [
    'changed' => '2026-12-29',
    'links' => ['tourist-spots-in-sindangan' => 'Tourist spots in Sindangan: the Siari shrine, the bay and how to get there'],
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
$bayombong = [
    'changed' => '2026-12-27',
    'links' => ['tourist-spots-in-bayombong-nueva-vizcaya' => 'Bayombong, Nueva Vizcaya: tourist spots and how to get there'],
];
$balangiga = [
    'changed' => '2026-12-27',
    'links' => ['philippine-historical-markers/eastern-samar/balangiga-massacre' => 'Balangiga Massacre: the history and the marker'],
];
// an item page of a hub: {hub path}/{item}
$aeta = [
    'changed' => '2026-12-27',
    'links' => ['philippine-tribes-ethnic-groups-cultures-to-meet/aeta' => 'Aeta people: who they are and how to visit with respect'],
];

return [
    'tourist-spots-in-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-solano-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-bambang-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-bagabag-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-aritao-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-santa-fe-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-villaverde-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-ambaguio-nueva-vizcaya' => $bayombong,
    'tourist-spots-in-quirino' => $bayombong,
    'fiestas/grand-ammungan-festival' => $bayombong,

    'tourist-spots-in-eastern-samar' => $balangiga,
    'tourist-spots-in-balangiga-eastern-samar' => $balangiga,
    'tourist-spots-in-guiuan-eastern-samar' => $balangiga,
    'tourist-spots-in-lawaan-eastern-samar' => $balangiga,
    'tourist-spots-in-giporlos-eastern-samar' => $balangiga,
    'tourist-spots-in-borongan-eastern-samar' => $balangiga,

    'tourist-spots-in-zambales' => $aeta,
    'tourist-spots-in-botolan-zambales' => $aeta,
    'tourist-spots-in-cabangan-zambales' => $aeta,
    'tourist-spots-in-tarlac' => $aeta,
    'tourist-spots-in-capas-tarlac' => $aeta,
    'tourist-spots-in-bamban-tarlac' => $aeta,
    'tourist-spots-in-pampanga' => $aeta,
    'tourist-spots-in-floridablanca-pampanga' => $aeta,
    'tourist-spots-in-porac-pampanga' => $aeta,
    'tourist-spots-in-bataan' => $aeta,
    'fiestas/binulu-festival' => $aeta,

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
    'resort-in-pangasinan' => $hundred,
    'best-resort-in-pangasinan' => $hundred,
    'resort-and-hotel-in-pangasinan' => $hundred,
    'resort-in-pangasinan-with-pool' => $hundred,
    'beach-resort-in-pangasinan' => $hundred,
    'beach-resorts-in-pangasinan' => $hundred,
    'best-beach-resort-in-pangasinan' => $hundred,
    'beach-resort-in-pangasinan-white-sand' => $hundred,
    'beach-resort-in-pangasinan-bolinao' => $hundred,
    'beach-resort-in-lingayen-pangasinan' => $hundred,
    'beach-resort-in-dasol-pangasinan' => $hundred,
    'beach-resort-in-dagupan-pangasinan' => $hundred,
    'beach-resort-in-san-fabian-pangasinan' => $hundred,
    'beach-resort-in-sual-pangasinan' => $hundred,
    'beach-resort-in-tambobong-pangasinan' => $hundred,
    'resort-hotel-in-pangasinan' => $hundred,
    'resort-in-dagupan-city-pangasinan' => $hundred,
    'resort-in-dagupan-pangasinan' => $hundred,
    'resort-in-dasol-pangasinan' => $hundred,
    'resort-in-lingayen-pangasinan' => $hundred,
    'resort-in-pangasinan-bolinao' => $hundred,
    'resort-in-pangasinan-philippines' => $hundred,
    'resort-in-pangasinan-san-fabian' => $hundred,
    'resort-in-san-carlos-pangasinan' => $hundred,
    'resort-in-urdaneta-city-pangasinan' => $hundred,
    'resort-urdaneta-pangasinan-philippines' => $hundred,
    'cozy-resort-in-rosales-pangasinan' => $hundred,

    'fiestas/giant-lantern-festival' => $festivals,
    'fiestas/sumbingtik-festival' => $festivals,

    'tourist-spots-in-baguio-city-benguet' => $baguio,
    'tourist-spots-in-benguet' => $baguio,
    'tourist-spots-in-la-trinidad-benguet' => $baguio,
    'restaurant-in-baguio' => $baguio,
    'filipino-restaurant-in-baguio' => $baguio,
    'blog/baguio-to-sagada-bus-gl-trans-honest-guide' => ['changed' => '2026-12-29'] + $baguio,
    'tourist-spots-in-tuba-benguet' => ['changed' => '2026-12-29'] + $baguio,
    'tourist-spots-in-itogon-benguet' => ['changed' => '2026-12-29'] + $baguio,
    'fiestas/panagbenga' => ['changed' => '2026-12-29'] + $baguio,

    'tourist-spots-in-tagaytay-city-cavite' => $picnic,
    'tourist-spots-in-cavite' => $picnic,
    'restaurant-in-tagaytay' => $picnic,
    'restaurant-in-tagaytay-with-view' => $picnic,
    'resort-in-tagaytay' => $picnic,

    'tourist-spots-in-davao-del-norte' => $panabo,
    'tourist-spots-in-island-garden-city-of-samal-davao-del-norte' => $panabo,
    'tourist-spots-in-davao-city-davao-del-sur' => $panabo,
    'fiestas/binulig-festival' => $panabo,

    'tourist-spots-in-zamboanga-del-norte' => $sindangan,
    'tourist-spots-in-dipolog-zamboanga-del-norte' => $sindangan,
    'tourist-spots-in-dapitan-zamboanga-del-norte' => $sindangan,
    'tourist-spots-in-sibutad-zamboanga-del-norte' => $sindangan,

    'tourist-spots-in-apayao' => $apayao,
    'fiestas/lapat-festival' => $apayao,
    'fiestas/panagbunga-festival' => $apayao,
    'fiestas/kabinnulig-festival' => $apayao,
    'fiestas/say-am-festival' => ['changed' => '2026-12-24', 'links' => $festivals['links'] + $apayao['links']],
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
