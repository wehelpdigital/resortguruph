<?php

namespace App\Http\Controllers;

/**
 * What to Buy hub at /philippine-souvenirs-pasalubong-what-to-buy.
 *
 * Mirrors the FoodsController / ActivitiesController structure:
 * four hand-curated categories of Philippine pasalubong + heritage
 * goods, with a flat item list per category. Each item carries a
 * stable slug for on-disk image lookup, the name, the source
 * province (badge), and a hand-written one-liner that lasts until
 * the research seeder lands richer copy.
 *
 * Image disk convention:
 * public/storage/rg-media/buys/{slug}-{1|2|3}.jpg
 */
class BuysController extends Controller
{
    use \App\Http\Controllers\Concerns\RendersBlockableHub;

    public function index()
    {
        $cats = $this->categories();
        $svc = app(\App\Services\HubLocationSearch::class);
        $blockView = $this->renderHubBlocks('buys', ['categories' => $cats, 'searchIndex' => $svc->build('buys', $cats), 'featured' => $svc->featured('buys', $cats), 'hubTags' => $svc->tags('buys', $cats)]);
        if ($blockView) return $blockView;
        return view('buys.index', ['categories' => $cats]);
    }

    public function categories(): array
    {
        $researchPath = database_path('data/buys_research.json');
        $research = is_file($researchPath)
            ? json_decode(file_get_contents($researchPath), true) ?: []
            : [];

        $cats = [
            [
                'key' => 'agriculture',
                'label' => 'Heritage Salts & Specialty Agriculture',
                'icon' => '🧂',
                'theme' => 'agriculture',
                'intro' => 'What the land actually puts out. Salt boiled down and fired in clay pots, coffee from the Cordillera and the Batangas hills, mangoes with a registered geographical indication, and award-winning Davao chocolate. Edible pasalubong.',
                'items' => [
                    ['slug' => 'asin-tibuok', 'name' => 'Asin Tibuok', 'where' => 'Alburquerque, Bohol', 'note' => "Dinosaur-egg-shaped artisanal sea salt, aged in clay pots over a wood fire for months. One block lasts a household."],
                    ['slug' => 'tultul-dokdok', 'name' => 'Tultul / Dokdok', 'where' => 'Guimaras', 'note' => 'Brick-shaped block sea salt boiled down from seawater the old Guimarasnon way. Shaved over rice.'],
                    ['slug' => 'guimaras-mangoes', 'name' => 'Guimaras Mangoes', 'where' => 'Guimaras Island', 'note' => 'Sweet carabao mangoes from a registered geographical indication. The Manggahan Festival is every May.'],
                    ['slug' => 'camiguin-lanzones', 'name' => 'Camiguin Lanzones', 'where' => 'Camiguin Island', 'note' => 'Lanzones from the volcanic slopes of Camiguin, known for their sweetness. Festival happens every third week of October.'],
                    ['slug' => 'kapeng-barako', 'name' => 'Kapeng Barako', 'where' => 'Batangas & Cavite', 'note' => "Liberica coffee beans, bold and earthy. The kind your lolo brewed in the morning."],
                    ['slug' => 'sagada-arabica', 'name' => 'Sagada Arabica Coffee', 'where' => 'Mountain Province', 'note' => 'Highland Typica Arabica from backyard farms in Sagada and Besao. Scarce, so buy whole beans when you see them.'],
                    ['slug' => 'sulu-civet-coffee', 'name' => 'Sulu Civet Coffee / Kahawa Sug', 'where' => 'Sulu Archipelago', 'note' => 'Kahawa kubing, the civet coffee of Sulu, sold beside Kahawa Sug robusta. Ask how the beans were sourced.'],
                    ['slug' => 'bicol-pili-nuts', 'name' => 'Bicol Pili Nuts', 'where' => 'Albay & Sorsogon', 'note' => 'Volcanic-soil pili nuts, buttery and crunchy. Sold honey-glazed, salted, or pressed into pili-nut pulp.'],
                    ['slug' => 'cordillera-heritage-rice', 'name' => 'Cordillera Heritage Rice', 'where' => 'Ifugao & Kalinga', 'note' => 'Ominio, Tinawon, and Unoy heirloom strains grown on the Banaue terraces. Sold by Cordillera coop bags.'],
                    ['slug' => 'malagos-chocolate', 'name' => 'Malagos Chocolate', 'where' => 'Davao City', 'note' => 'Award-winning single-origin Davao cacao. Bean-to-bar made at the Puentespina farm in Calinan.'],
                    ['slug' => 'sukang-paombong', 'name' => 'Sukang Paombong', 'where' => 'Paombong, Bulacan', 'note' => 'Naturally fermented nipa palm sap vinegar. The acid is sharper and rounder than supermarket cane vinegar.'],
                    ['slug' => 'sukang-iloko', 'name' => 'Sukang Iloko', 'where' => 'Ilocos Region', 'note' => 'Sugarcane vinegar fermented in earthen jars, the sour side of fatty Ilocano dishes.'],
                    ['slug' => 'davao-puyat-durian', 'name' => 'Davao Puyat Durian', 'where' => 'Davao City', 'note' => 'Puyat, a Davao durian bred from the Thai Chanee, with less of the metallic bitterness.'],
                ],
            ],
            [
                'key' => 'textiles',
                'label' => 'Traditional Textiles & Weaves',
                'icon' => '🧵',
                'theme' => 'textiles',
                'intro' => 'Every region has its loom, and the cloth tells you where the weaver came from. T\'boli dreamweavers in South Cotabato, Yakan looms in Basilan, the piña fiber pulled by hand in Aklan, the Inabel jacquards of Ilocos. Pricier than the malls, but every meter is sourced from a single household.',
                'items' => [
                    ['slug' => 'tnalak-cloth', 'name' => "T'nalak Cloth", 'where' => 'Lake Sebu, South Cotabato', 'note' => 'Abaca cloth woven by T\'boli women of Lake Sebu, its patterns said to come in dreams. Buy from the weavers themselves.'],
                    ['slug' => 'inabel-iloko', 'name' => 'Inabel / Abel Iloko', 'where' => 'Ilocos Sur & Norte', 'note' => 'Cotton textile woven on a wooden loom with geometric jacquards. Blankets, towels, table runners.'],
                    ['slug' => 'yakan-tennun', 'name' => 'Yakan Tennun Weave', 'where' => 'Basilan & Lamitan', 'note' => 'Colorful geometric weave from the Yakan tribe. The Yakan Weaving Village in Zamboanga sells direct.'],
                    ['slug' => 'pina-cloth', 'name' => 'Piña Cloth', 'where' => 'Kalibo, Aklan', 'note' => "Ultra-fine luxury fabric handwoven from pineapple leaf fibers. The base cloth for traditional barong Tagalog."],
                    ['slug' => 'hablon', 'name' => 'Hablon', 'where' => 'Miag-ao, Iloilo', 'note' => 'Handwoven cloth from the Miag-ao weavers of Iloilo, sold as fabric and finished pieces.'],
                    ['slug' => 'dagmay', 'name' => 'Dagmay', 'where' => 'Davao Oriental', 'note' => 'Mandaya abaca cloth, tan patterns on dark brown or black, sold as bolts and finished bags.'],
                    ['slug' => 'mabal-tabih', 'name' => 'Mabal Tabih', 'where' => 'South Cotabato and Sarangani', 'note' => 'Blaan ikat-dyed abaca weave, made for skirts and sold as panels and bolts to visitors.'],
                    ['slug' => 'pis-syabit', 'name' => 'Pis Syabit', 'where' => 'Sulu', 'note' => 'Tausug handwoven head cloth with intricate geometric patterns. Originally a turban, now framed as wall art.'],
                    ['slug' => 'basey-tikog-mats', 'name' => 'Basey Tikog Mats', 'where' => 'Basey, Samar', 'note' => 'Banig woven from tikog grass by women weavers of Basey, Samar, dyed and patterned by hand. Sold rolled.'],
                ],
            ],
            [
                'key' => 'crafts',
                'label' => 'Heritage Crafts & Artisanal Goods',
                'icon' => '🏺',
                'theme' => 'crafts',
                'intro' => 'Things the country builds with its hands. Burnay potters in Vigan still spin clay over a wood fire. Paete woodcarvers carve santo figures the same way their lolos did. Marikina shoemakers stitch leather one pair at a time. Palawan farms the world\'s only golden South Sea pearls.',
                'items' => [
                    ['slug' => 'burnay-jars', 'name' => 'Burnay Jars', 'where' => 'Vigan, Ilocos Sur', 'note' => 'Heavy earthen jars thrown and wood-fired in Pagburnayan, Vigan. Used to ferment bagoong, sukang Iloko, and basi wine.'],
                    ['slug' => 'paete-woodcarvings', 'name' => 'Paete Woodcarvings', 'where' => 'Paete, Laguna', 'note' => 'Hand-carved santo figures, masks and religious icons from a town known for woodcarving since the 1800s.'],
                    ['slug' => 'pampanga-parol', 'name' => 'Pampanga Parol', 'where' => 'San Fernando, Pampanga', 'note' => 'Giant kapampangan Christmas lanterns, wired and lit. The Giant Lantern Festival happens every December.'],
                    ['slug' => 'marikina-leather-shoes', 'name' => 'Marikina Leather Shoes', 'where' => 'Marikina City', 'note' => 'Handcrafted leather footwear from the Marikina shoe district.'],
                    ['slug' => 'palawan-south-sea-pearls', 'name' => 'Palawan South Sea Pearls', 'where' => 'Palawan Island', 'note' => "Golden South Sea pearls, the country's gemstone. The Jewelmer farms grow them in the Sulu Sea."],
                    ['slug' => 'capiz-shell-products', 'name' => 'Capiz Shell Products', 'where' => 'Roxas City, Capiz', 'note' => 'Translucent windowpane oyster shell lamps, chandeliers, and ornaments. Capiz wholesales to the world.'],
                    ['slug' => 'lumban-embroidery', 'name' => 'Lumban Embroidery', 'where' => 'Lumban, Laguna', 'note' => 'Hand-embroidered piña and jusi cloth for the barong Tagalog, the craft Lumban is known for.'],
                    ['slug' => 'tabaco-scissors', 'name' => 'Tabaco Scissors & Blades', 'where' => 'Tabaco, Albay', 'note' => 'Hand-forged scissors, shears, and bolos from the Tabaco blade smiths. Pasalubong with a serious edge.'],
                    ['slug' => 'siquijor-lana', 'name' => 'Siquijor Herbal Oils / Lana', 'where' => 'San Antonio, Siquijor', 'note' => 'Herbal lana oils blended by traditional healers. Pasalubong for the curious; locals use for muscle aches.'],
                ],
            ],
            [
                'key' => 'packaged',
                'label' => 'Iconic Regional Sweet & Savory Packaged Goods',
                'icon' => '📦',
                'theme' => 'packaged',
                'intro' => 'The tin-and-box pasalubong row. Bohol calamay sealed in coconut shells, Bacolod barquillos in tall wax-paper tubes, Carcar chicharon by the kilo, Good Shepherd ube jam in the iconic green jar. Buy at the source if you can, the airport rack version is fine if you can not.',
                'items' => [
                    ['slug' => 'bohol-calamay', 'name' => 'Bohol Calamay', 'where' => 'Jagna, Bohol', 'note' => 'Sticky sweet coconut-and-sticky-rice paste sealed inside two halved coconut shells. Pry open with a spoon.'],
                    ['slug' => 'silay-piaya', 'name' => 'Silay Piaya', 'where' => 'Silay, Negros Occidental', 'note' => 'Flaky flatbread filled with muscovado sugar, sold by bakeries and street vendors in Silay.'],
                    ['slug' => 'binagol-leyte', 'name' => 'Binagol', 'where' => 'Dagami, Leyte', 'note' => 'Sweet taro pudding cooked and served inside a halved coconut shell. Eaten with a spoon over coffee.'],
                    ['slug' => 'moron-leyte', 'name' => 'Moron', 'where' => 'Tacloban, Leyte', 'note' => 'Chocolate and milk-flavored sticky-rice cake, twisted and wrapped in banana leaf. Tacloban pasalubong.'],
                    ['slug' => 'camiguin-pastel', 'name' => 'Camiguin Pastel', 'where' => 'Mambajao, Camiguin', 'note' => 'Soft buns filled with sweet custard or yema. Vjandep at the Mambajao branch is the original.'],
                    ['slug' => 'tuguegarao-chicharabao', 'name' => 'Tuguegarao Chicharabao', 'where' => 'Tuguegarao, Cagayan', 'note' => 'Carabao hide chicharon from Tuguegarao, Cagayan, slow-boiled, fried and sold in sealed flavored packs.'],
                    ['slug' => 'carcar-chicharon', 'name' => 'Carcar Chicharon', 'where' => 'Carcar, Cebu', 'note' => 'Pork crackling, plain or the kubal kind with meat still on. Sold fresh around the Carcar rotunda and public market.'],
                    ['slug' => 'bacolod-barquillos', 'name' => 'Bacolod Barquillos', 'where' => 'Bacolod, Negros Occidental', 'note' => 'Thin, crunchy rolled wafer tubes for coffee or ice cream, a Visayan pasalubong with Spanish roots.'],
                    // added with the item pages (their content is in database/data/hub_items/buys.json)
                    ['slug' => 'cebu-dried-mangoes', 'name' => 'Cebu Dried Mangoes', 'where' => 'Cebu', 'note' => 'Sweet, chewy slices of dried carabao mango. The pasalubong everyone expects from Cebu.', 'image' => '/storage/rg-media/foods/dried-mango.jpg'],
                    ['slug' => 'cebu-otap', 'name' => 'Otap', 'where' => 'Cebu', 'note' => 'Oval, sugar-dusted puff pastry biscuit that shatters at the first bite. A Cebu bakery staple.'],
                    ['slug' => 'palapa-maranao', 'name' => 'Palapa (jarred)', 'where' => 'Lanao del Sur', 'note' => 'Maranao spicy condiment of sakurab scallion, ginger, and chili, sold in glass jars. Goes on everything.'],
                    ['slug' => 'budbud-kabog', 'name' => 'Budbud Kabog', 'where' => 'Catmon, Cebu', 'note' => 'Rare proso millet sticky cake wrapped in banana leaf. Eaten with tablea hot chocolate.'],
                    ['slug' => 'good-shepherd-ube-jam', 'name' => 'Good Shepherd Ube Jam', 'where' => 'Baguio City', 'note' => 'The benchmark ube jam, made by the Good Shepherd nuns. The green-capped glass jar.'],
                ],
            ],
        ];

        $imageDir = public_path('storage/rg-media/buys');
        foreach ($cats as &$cat) {
            foreach ($cat['items'] as &$item) {
                $slug = $item['slug'];
                if (isset($research[$slug]['description'])) {
                    $item['description'] = $research[$slug]['description'];
                }
                $images = [];
                if (is_dir($imageDir)) {
                    foreach ([1, 2, 3] as $n) {
                        $candidate = $imageDir . DIRECTORY_SEPARATOR . $slug . '-' . $n . '.jpg';
                        if (is_file($candidate)) {
                            $images[] = asset('storage/rg-media/buys/' . $slug . '-' . $n . '.jpg');
                        }
                    }
                }
                // no photo of its own yet: the item's checked subject photo (database/data/subject_photos.json)
                if (!array_filter($images, fn ($u) => \App\Support\GuideHtml::usable((string) preg_replace('~^https?://[^/]+~i', '', $u)))) {
                    $own = !empty($item['image']) && \App\Support\GuideHtml::usable($item['image']) ? $item['image'] : \App\Services\HubItems::subjectPhoto('buys', $item['name']);
                    if ($own !== '') $images[] = $own;
                }
                $item['images'] = $images;
            }
            unset($item);
        }
        unset($cat);

        return \App\Services\HubItems::withOwnPhotos('buys', $cats);
    }
}
