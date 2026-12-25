<?php

namespace App\Http\Controllers;

/**
 * Foods hub at /filipino-food-dishes-what-to-eat.
 *
 * Mirrors the ActivitiesController structure: 7 hardcoded
 * categories (popular staples, street food + offal, daredevil
 * exotics, Luzon / Visayas / Mindanao regional specialties,
 * sweets) with a flat dish list per category. Each dish has a
 * stable slug so disk-based images line up by name; researched
 * descriptions and images merge in from
 * database/data/foods_research.json + on-disk image scan.
 *
 * Image disk convention matches the activities pattern:
 * public/storage/rg-media/foods/{slug}-{1|2|3}.jpg
 */
class FoodsController extends Controller
{
    use \App\Http\Controllers\Concerns\RendersBlockableHub;

    public function index()
    {
        $cats = $this->categories();
        $svc = app(\App\Services\HubLocationSearch::class);
        $blockView = $this->renderHubBlocks('foods', ['categories' => $cats, 'searchIndex' => $svc->build('foods', $cats), 'featured' => $svc->featured('foods', $cats), 'hubTags' => $svc->tags('foods', $cats)]);
        if ($blockView) return $blockView;
        return view('foods.index', ['categories' => $cats]);
    }

    public function categories(): array
    {
        $researchPath = database_path('data/foods_research.json');
        $research = is_file($researchPath)
            ? json_decode(file_get_contents($researchPath), true) ?: []
            : [];

        $cats = [
            [
                'key' => 'staples',
                'label' => 'Popular & Mainstream Staples',
                'icon' => '🍲',
                'theme' => 'staples',
                'intro' => 'The everyday Filipino kitchen. Adobo and sinigang are on the table at lunch, lechon shows up at every birthday, and pancit makes the rounds every fiesta. Start here if it is your first Filipino food trip.',
                'items' => [
                    ['slug' => 'adobo', 'name' => 'Adobo', 'note' => 'Meat simmered in vinegar, garlic and soy or salt. Often called the unofficial national dish.'],
                    ['slug' => 'sinigang', 'name' => 'Sinigang', 'note' => 'Sour tamarind soup. The taste of a Filipino kitchen at lunch.'],
                    ['slug' => 'lechon', 'name' => 'Lechon', 'note' => 'Whole pig roasted over charcoal. Cebu lechon is the famous one, the skin is the prize.'],
                    ['slug' => 'kare-kare', 'name' => 'Kare-Kare', 'note' => 'Oxtail in peanut sauce, eaten with bagoong on the side.'],
                    ['slug' => 'sisig', 'name' => 'Sisig', 'note' => "Pampanga's chopped, grilled pig face and ears, served sizzling with calamansi and chili."],
                    ['slug' => 'crispy-pata', 'name' => 'Crispy Pata', 'note' => 'Deep-fried pork knuckle. Skin first, every time.'],
                    ['slug' => 'bulalo', 'name' => 'Bulalo', 'note' => 'Slow-simmered beef shank and bone marrow. Tagaytay air helps.'],
                    ['slug' => 'tinola', 'name' => 'Tinola', 'note' => 'Ginger-clear chicken soup with green papaya and chili leaves.'],
                    ['slug' => 'nilaga', 'name' => 'Nilaga', 'note' => 'Boiled beef or pork with potato, cabbage, and saba banana.'],
                    ['slug' => 'kaldereta', 'name' => 'Kaldereta', 'note' => 'Tomato-based goat or beef stew, sometimes with liver and cheese.'],
                    ['slug' => 'mechado', 'name' => 'Mechado', 'note' => 'Beef braise with potato and bell pepper, lighter than kaldereta.'],
                    ['slug' => 'afritada', 'name' => 'Afritada', 'note' => 'Chicken or pork in tomato sauce, the every-Sunday option.'],
                    ['slug' => 'menudo', 'name' => 'Menudo', 'note' => 'Diced pork and liver in tomato sauce. Fiesta staple.'],
                    ['slug' => 'pinakbet', 'name' => 'Pinakbet', 'note' => 'Ilocano vegetable stew with bagoong. Bitter melon, eggplant, okra.'],
                    ['slug' => 'pancit-canton', 'name' => 'Pancit Canton', 'note' => 'Egg noodles stir-fried with mixed meat and vegetables.'],
                    ['slug' => 'pancit-bihon', 'name' => 'Pancit Bihon', 'note' => 'Rice noodle version of pancit. The lighter cousin.'],
                    ['slug' => 'pancit-palabok', 'name' => 'Pancit Palabok', 'note' => 'Rice noodles in orange shrimp sauce, topped with chicharon and egg.'],
                    ['slug' => 'pancit-malabon', 'name' => 'Pancit Malabon', 'note' => 'Thicker version of palabok, the Malabon pride.'],
                    ['slug' => 'pancit-lomi', 'name' => 'Pancit Lomi', 'note' => 'Thick yellow egg noodles in a starchy broth. Batangas favorite.'],
                    ['slug' => 'lumpia-shanghai', 'name' => 'Lumpia Shanghai', 'note' => 'Crispy thin pork rolls, dipped in sweet and sour sauce.'],
                    ['slug' => 'lumpiang-sariwa', 'name' => 'Lumpiang Sariwa', 'note' => 'Fresh, unfried lumpia with peanut-garlic sauce.'],
                    ['slug' => 'chicken-inasal', 'name' => 'Chicken Inasal', 'note' => "Bacolod's lemongrass-and-annatto grilled chicken. Dip in chicken oil."],
                    ['slug' => 'tocino', 'name' => 'Tocino', 'note' => 'Sweet-cured pork strips. Breakfast standard with garlic rice.'],
                    ['slug' => 'beef-tapa', 'name' => 'Beef Tapa', 'note' => 'Cured dried beef. Tapsilog is its breakfast plate.'],
                    ['slug' => 'daing-na-bangus', 'name' => 'Daing na Bangus', 'note' => 'Butterflied milkfish, marinated and fried. Vinegar dip.'],
                    ['slug' => 'tortang-talong', 'name' => 'Tortang Talong', 'note' => 'Eggplant omelette. Cheap, fast, perfect with rice.'],
                    ['slug' => 'bicol-express', 'name' => 'Bicol Express', 'note' => 'Pork in coconut milk and chilis. Bicolano heat.'],
                    ['slug' => 'beef-pares', 'name' => 'Beef Pares', 'note' => 'Sweet soy braised beef served as a set with garlic rice and beef broth, born in Quezon City\'s Retiro area.'],
                    ['slug' => 'arroz-caldo', 'name' => 'Arroz Caldo', 'note' => 'Chicken and ginger rice porridge tinted with kasubha, eaten hot on rainy days and when someone is sick.'],
                    ['slug' => 'ginisang-munggo', 'name' => 'Ginisang Munggo', 'note' => 'Sauteed mung bean stew with garlic, tomato and pork or fish, the classic Friday dish in Filipino homes.'],
                    ['slug' => 'tinapa', 'name' => 'Tinapa', 'note' => 'Brined and smoked fish, often galunggong or bangus, from smokehouse towns like Rosario, Balanga and Lucena.'],
                    ['slug' => 'pork-barbecue', 'name' => 'Pork Barbecue', 'note' => 'Sweet, red-glazed pork skewers grilled over charcoal at roadside stands, eaten with rice or puso.'],
                    ['slug' => 'lechon-manok', 'name' => 'Lechon Manok', 'note' => 'Whole chicken marinated with lemongrass and calamansi and roasted over charcoal, sold at kiosks nationwide.'],
                    ['slug' => 'lechon-kawali', 'name' => 'Lechon Kawali', 'note' => 'Pork belly boiled, then deep-fried in a kawali until the skin crackles, eaten with liver sauce or vinegar.'],
                    ['slug' => 'bistek', 'name' => 'Bistek Tagalog', 'note' => 'Thin beef braised in soy sauce and calamansi under fried onion rings, a Tagalog and Western Visayan staple.'],
                ],
            ],
            [
                'key' => 'street',
                'label' => 'Street Food & Offal Cuts',
                'icon' => '🍢',
                'theme' => 'street',
                'intro' => 'Pull up to any tricycle stop after sunset and the air smells like grilled isaw. Street food is where Filipinos talk politics, basketball, and the latest chismis. Eat standing, dip in vinegar.',
                'items' => [
                    ['slug' => 'isaw', 'name' => 'Isaw', 'note' => 'Grilled chicken or pig intestines on a stick. Dip in spiced vinegar.'],
                    ['slug' => 'betamax', 'name' => 'Betamax', 'note' => 'Squares of coagulated pig blood, grilled. Named for the cassette.'],
                    ['slug' => 'adidas', 'name' => 'Adidas', 'note' => 'Grilled chicken feet. The skin and tendon are the prize.'],
                    ['slug' => 'helmet', 'name' => 'Helmet', 'note' => 'Whole chicken head, grilled. Brains included.'],
                    ['slug' => 'walkman', 'name' => 'Walkman', 'note' => 'Grilled pig ears. Crunchy edges, chewy middle.'],
                    ['slug' => 'chicharon-bulaklak', 'name' => 'Chicharon Bulaklak', 'note' => 'Deep-fried pig mesentery. Looks like a flower, crunches like a chip.'],
                    ['slug' => 'chicharon-bituka', 'name' => 'Chicharon Bituka', 'note' => 'Fried pig intestines. Bar food with vinegar dip.'],
                    ['slug' => 'dinuguan', 'name' => 'Dinuguan', 'note' => 'Pork blood stew. Served with puto for the sweet-savory pairing.'],
                    ['slug' => 'bopis', 'name' => 'Bopis', 'note' => 'Minced pork lungs and heart, sauteed spicy. Beer pulutan.'],
                    ['slug' => 'papaitan', 'name' => 'Papaitan', 'note' => 'Ilocano bitter offal soup with bile. Hangover cure.'],
                    ['slug' => 'soup-no-5', 'name' => 'Soup No. 5', 'note' => 'Bull testes and penis soup. Pampanga aphrodisiac legend.'],
                    ['slug' => 'tokwa-baboy', 'name' => "Tokwa't Baboy", 'note' => 'Fried tofu and crispy pork ear in soy-vinegar dip. Goto sidekick.'],
                    ['slug' => 'kwek-kwek', 'name' => 'Kwek-Kwek / Tokneneng', 'note' => 'Orange-battered deep-fried quail or chicken eggs. Vinegar dip.'],
                    ['slug' => 'fishball', 'name' => 'Fishball, Squidball, Kikiam', 'note' => 'Skewered fried street snacks. The kuya doles out sauces in a tiny cup.'],
                    ['slug' => 'day-old-chick', 'name' => 'Day-Old Chick', 'note' => 'Deep-fried whole day-old chickens. Crunchy, controversial.'],
                    ['slug' => 'proben', 'name' => 'Proben', 'note' => 'Chicken proventriculus coated in flour or cornstarch, deep-fried, dipped in vinegar. Tied to Cagayan de Oro.'],
                    ['slug' => 'atay', 'name' => 'Atay', 'note' => 'Grilled chicken or pork liver skewers. Rich, irony.'],
                    ['slug' => 'balunbalunan', 'name' => 'Balunbalunan', 'note' => 'Grilled chicken gizzards. Chewy in the best way.'],
                    ['slug' => 'tenga', 'name' => 'Tenga', 'note' => 'Pig ear skewers grilled crisp.'],
                    ['slug' => 'goto', 'name' => 'Goto', 'note' => 'Tripe rice porridge with calamansi, fried garlic, and chili.'],
                    ['slug' => 'pigar-pigar', 'name' => 'Pigar-Pigar', 'note' => 'Dagupan\'s night street dish of thin beef or carabao slices fried with onions and cabbage, on Galvan Street.'],
                ],
            ],
            [
                'key' => 'exotic',
                'label' => 'The Daredevil Exotics',
                'icon' => '🐛',
                'theme' => 'exotic',
                'intro' => 'The dishes that pull travel vloggers off their itinerary. Insects, amphibians, reptiles, things from the deep. Not for every table, but they are real local food, eaten regularly in their home provinces.',
                'items' => [
                    ['slug' => 'balut', 'name' => 'Balut', 'note' => 'Fertilized duck embryo. Eaten warm with salt or vinegar.'],
                    ['slug' => 'penoy', 'name' => 'Penoy', 'note' => 'Duck egg boiled before any chick develops. Balut without the chick.'],
                    ['slug' => 'tamilok', 'name' => 'Tamilok', 'note' => 'Mangrove woodworm eaten as kinilaw. A Palawan specialty.'],
                    ['slug' => 'salagubang', 'name' => 'Abal-abal / Salagubang', 'note' => 'June beetles, sauteed in vinegar and soy.'],
                    ['slug' => 'abalin', 'name' => 'Abalin', 'note' => 'June beetle grubs sauteed with garlic until crisp or cooked as dry adobo. A Cagayan Valley delicacy.'],
                    ['slug' => 'uok', 'name' => 'Uok', 'note' => 'Beetle grubs from dead coconut logs, cooked as adobo or steamed with tamarind leaves. Eaten in Rizal.'],
                    ['slug' => 'kamaru', 'name' => 'Kamaru', 'note' => 'Field crickets, sauteed Kapampangan style. Crunchy bar food.'],
                    ['slug' => 'abuos', 'name' => 'Abuos', 'note' => 'Weaver ant larvae and pupae. An Ilocos delicacy with sour notes.'],
                    ['slug' => 'betute-tugak', 'name' => 'Betute Tugak', 'note' => 'Pampanga stuffed frogs. Minced pork inside.'],
                    ['slug' => 'crispy-frog-legs', 'name' => 'Crispy Frog Legs', 'note' => 'Rice field frogs fried until crisp, a Pampanga frog dish beside betute and frog tinola. Tastes like chicken.'],
                    ['slug' => 'bulca-chong', 'name' => 'Bulca Chong', 'note' => 'Davao City soup of carabao meat and bones boiled for hours. The name means bulalong kalabaw ni Chong.'],
                    ['slug' => 'palos', 'name' => 'Palos', 'note' => 'Freshwater eel, also called igat, caught in rivers and lakes. Ilocanos cook it as adobo or grilled.'],
                    ['slug' => 'adobong-pugita', 'name' => 'Adobong Pugita', 'note' => 'Adobo octopus. Tender if cooked right.'],
                    ['slug' => 'adobong-sahang', 'name' => 'Saang (Spider Conch)', 'note' => 'Spiny spider conch, boiled or grilled and eaten with a spiced vinegar dip in Cebu and the Camotes.'],
                    ['slug' => 'salawaki', 'name' => 'Swaki', 'note' => 'Fresh sea urchin roe, eaten raw from the shell or bottled, from seagrass flats in Bohol and Negros.'],
                    ['slug' => 'ginataang-kuhol', 'name' => 'Ginataang Kuhol', 'note' => 'Golden apple snails in coconut milk and chili.'],
                    ['slug' => 'pinikpikan', 'name' => 'Pinikpikan', 'note' => 'Cordillera chicken beaten with a stick before cooking. Etag goes in.'],
                    ['slug' => 'tuslob-buwa', 'name' => 'Tuslob-Buwa', 'note' => "Cebu pork brain and liver dip. Eat with puso rice."],
                    ['slug' => 'kinunot-na-pagi', 'name' => 'Kinunot na Pagi', 'note' => 'Bicol stingray in coconut milk and chili.'],
                ],
            ],
            [
                'key' => 'luzon',
                'label' => 'Regional Specialties: Luzon',
                'icon' => '🗾',
                'theme' => 'luzon',
                'intro' => 'Ilocos, Cordillera, Pampanga, Bicol, Quezon. Each Luzon province has dishes you do not find anywhere else, often built around what the land or the colonial history left behind.',
                'items' => [
                    ['slug' => 'etag-kiniing', 'name' => 'Etag / Kiniing', 'note' => 'Cured and smoked pork. Cordillera secret weapon for soup.'],
                    ['slug' => 'bagnet', 'name' => 'Bagnet', 'note' => 'Ilocano deep-fried crispy pork belly. Dip in sukang Iloko or bagoong.'],
                    ['slug' => 'vigan-empanada', 'name' => 'Vigan / Batac Empanada', 'note' => 'Crisp rice-flour turnover with green papaya, egg and longganisa. Batac makes the orange one.'],
                    ['slug' => 'dinakdakan', 'name' => 'Dinakdakan', 'note' => 'Ilocano grilled pig face and ears, dressed with mayo and chili.'],
                    ['slug' => 'poqui-poqui', 'name' => 'Poqui-Poqui', 'note' => 'Ilocano eggplant scramble with tomato and egg.'],
                    ['slug' => 'dinengdeng', 'name' => 'Dinengdeng', 'note' => 'Ilocano vegetable broth with bagoong isda.'],
                    ['slug' => 'igado', 'name' => 'Igado', 'note' => 'Ilocano pork liver and tenderloin in soy-vinegar.'],
                    ['slug' => 'pancit-batil-patung', 'name' => 'Pancit Batil Patung', 'note' => "Tuguegarao's signature pancit. Topped with poached egg, side bowl of soup."],
                    ['slug' => 'pancit-cabagan', 'name' => 'Pancit Cabagan', 'note' => 'Isabela pancit with miki noodles and crispy lechon carajay.'],
                    ['slug' => 'pancit-habhab', 'name' => 'Pancit Habhab', 'note' => 'Lucban pancit eaten off banana leaf, no spoon, no fork.'],
                    ['slug' => 'longganisa-regional', 'name' => 'Longganisa (Vigan, Lucban, Calumpit, Alaminos, Guagua)', 'note' => 'Every region has its own. Garlicky, sweet, smoky, or sour.'],
                    ['slug' => 'laing', 'name' => 'Laing', 'note' => 'Bicolano taro leaves in coconut milk and chili.'],
                    ['slug' => 'sinantol', 'name' => 'Ginataang Santol / Sinantol', 'note' => 'Grated santol fruit in coconut milk. Quezon specialty.'],
                    ['slug' => 'kinalas', 'name' => 'Kinalas', 'note' => "Naga's noodle soup with shredded beef and a thick brown sauce."],
                    ['slug' => 'sinunong', 'name' => 'Sinugno', 'note' => 'Charcoal-grilled tilapia simmered in coconut milk, a fishpond-restaurant dish of Tayabas, Quezon.'],
                    ['slug' => 'puto-bumbong', 'name' => 'Puto Bumbong', 'note' => 'Purple sticky rice steamed in bamboo. Simbang Gabi tradition.'],
                    ['slug' => 'tamales', 'name' => 'Tamales (Pampanga / Cavite)', 'note' => 'Rice-and-peanut sauce wrapped in banana leaf.'],
                    ['slug' => 'kaleskes', 'name' => 'Kaleskes', 'note' => 'Dagupan\'s hot broth of beef or carabao meat and innards, orange with annatto, from the Herrero-Perez stalls.'],
                    ['slug' => 'sinanglao', 'name' => 'Sinanglao (Sinanglaw)', 'note' => 'Ilocano soup of beef and beef innards in a sour broth, a Vigan morning bowl with bile and vinegar on the side.'],
                    ['slug' => 'buro', 'name' => 'Buro (Burong Isda and Balo-Balo)', 'note' => 'Kapampangan rice fermented with fish or shrimp, sauteed and eaten with blanched vegetables and fried fish.'],
                    ['slug' => 'bringhe', 'name' => 'Bringhe', 'note' => 'Kapampangan sticky rice cooked in coconut milk and turmeric with chicken, a fiesta dish set on banana leaves.'],
                    ['slug' => 'sinanta', 'name' => 'Sinanta', 'note' => 'Ibanag noodle soup from Cagayan: miki and bihon with chicken and river clams in an annatto-orange broth.'],
                    ['slug' => 'sinaing-na-tulingan', 'name' => 'Sinaing na Tulingan', 'note' => 'Batangas tulingan fish wrapped in banana leaves and slow-cooked with kamias and pork fat in a clay pot.'],
                    ['slug' => 'gotong-batangas', 'name' => 'Gotong Batangas', 'note' => 'Batangas beef tripe and innards soup, reddish with atsuete and served with no rice in the bowl.'],
                    ['slug' => 'pancit-pusit', 'name' => 'Pancit Pusit', 'note' => 'Cavite\'s black noodles: bihon or sotanghon cooked in squid ink with squid, kamias and chicharon.'],
                    ['slug' => 'kesong-puti', 'name' => 'Kesong Puti', 'note' => 'Soft white carabao\'s milk cheese sold in banana leaf, a specialty of Santa Cruz, Laguna.'],
                    ['slug' => 'hardinera', 'name' => 'Hardinera', 'note' => 'Quezon\'s fiesta pork loaf: diced pork in tomato sauce, egg and peppers, steamed in an oval llanera.'],
                    ['slug' => 'pancit-chami', 'name' => 'Pancit Chami', 'note' => 'Lucena City\'s sweet and spicy pancit of thick miki noodles, pork and vegetables in a sticky sauce.'],
                    ['slug' => 'tinutungang-manok', 'name' => 'Tinutungang Manok', 'note' => 'Albay chicken stewed in coconut milk pressed from toasted, near-burnt grated coconut. Smoky and nutty.'],
                    ['slug' => 'chao-long', 'name' => 'Chao Long', 'note' => 'Puerto Princesa\'s sweet beef noodle soup, a local take on Vietnamese pho from the refugee years.'],
                    ['slug' => 'pancit-bato', 'name' => 'Pancit Bato', 'note' => 'Sun-dried noodles made in Bato, Camarines Sur, cooked guisado or in soup across the Rinconada area.'],
                    ['slug' => 'kulawo', 'name' => 'Kulawo', 'note' => 'Laguna and Quezon banana heart or grilled eggplant in smoky milk from coconut toasted on coals.'],
                    ['slug' => 'palileng', 'name' => 'Palileng', 'note' => 'Small river goby from Abra, simmered in vinegar and salt or dried, and eaten with rice at home.'],
                ],
            ],
            [
                'key' => 'visayas',
                'label' => 'Regional Specialties: Visayas',
                'icon' => '🏝️',
                'theme' => 'visayas',
                'intro' => 'Bacolod, Iloilo, Cebu, Bohol. The Visayas is where the broths get richer, the pancit gets its own dialect, and the lechon stops needing sauce.',
                'items' => [
                    ['slug' => 'kansi', 'name' => 'Kansi', 'note' => 'Ilonggo bulalo-bulalo crossover with batuan sourness.'],
                    ['slug' => 'kbl', 'name' => 'KBL (Kadyos, Baboy, Langka)', 'note' => 'Ilonggo pigeon pea, pork, and jackfruit stew.'],
                    ['slug' => 'kadyos-manok-ubad', 'name' => 'Kadyos, Manok, Ubad', 'note' => 'KBL with native chicken and banana pith instead of pork.'],
                    ['slug' => 'la-paz-batchoy', 'name' => 'La Paz Batchoy', 'note' => "Iloilo's iconic noodle soup with pork organs and chicharon."],
                    ['slug' => 'pancit-molo', 'name' => 'Pancit Molo', 'note' => 'Iloilo pork dumpling soup. Filipino wonton.'],
                    ['slug' => 'chicken-binakol', 'name' => 'Chicken Binakol', 'note' => 'Coconut-water chicken soup, bamboo-tube cooked traditionally.'],
                    ['slug' => 'humba', 'name' => 'Humba', 'note' => 'Visayan sweet braised pork belly. Mas matamis kaysa adobo.'],
                    ['slug' => 'kinilaw', 'name' => 'Kinilaw', 'note' => 'Raw fish in vinegar, ginger, and chili. Filipino ceviche.'],
                    ['slug' => 'sinuglaw', 'name' => 'Sinuglaw', 'note' => 'Grilled pork belly mixed with tuna kinilaw. Davao crossover.'],
                    ['slug' => 'inun-unan', 'name' => 'Inun-unan', 'note' => 'Visayan paksiw. Fish poached in vinegar and ginger.'],
                    ['slug' => 'chorizo-de-cebu', 'name' => 'Chorizo de Cebu', 'note' => 'Sweet-savory Cebu pork sausages.'],
                    ['slug' => 'ngohiong', 'name' => 'Ngohiong', 'note' => "Cebu's five-spice spring roll, Chinese-influenced."],
                    ['slug' => 'puso-hanging-rice', 'name' => 'Puso (Hanging Rice)', 'note' => 'Rice woven into coconut leaves, hung over the lechon stall.'],
                    ['slug' => 'bam-i', 'name' => 'Bam-I (Pancit Bisaya)', 'note' => 'Visayan pancit with bihon and canton mixed.'],
                    ['slug' => 'sutukil', 'name' => 'SuTuKil (Sugba, Tuwa, Kilaw)', 'note' => 'Mactan tradition. Pick a fish, get it grilled, stewed, and raw.'],
                    ['slug' => 'danggit', 'name' => 'Danggit', 'note' => 'Split, salted and sun-dried rabbitfish from Cebu, fried crisp for breakfast with garlic rice and vinegar.'],
                    ['slug' => 'linarang', 'name' => 'Linarang (Larang)', 'note' => 'Cebu\'s sour fish soup with tomato, green mango and tausi, eaten before dawn beside Pasil Fish Market.'],
                    ['slug' => 'tinuom', 'name' => 'Tinuom (Tinu-om)', 'note' => 'Cabatuan\'s native chicken soup cooked in a banana leaf pouch with ginger, lemongrass and tomato.'],
                    ['slug' => 'laswa', 'name' => 'Laswa', 'note' => 'Ilonggo vegetable soup of squash, okra, eggplant and malunggay, lightly seasoned and eaten hot with rice.'],
                    ['slug' => 'balbacua', 'name' => 'Balbacua', 'note' => 'Cebuano oxtail and ox skin stew cooked for hours with peanuts, black beans and turmeric until sticky.'],
                    ['slug' => 'inubarang-manok', 'name' => 'Inubarang Manok (Inubaran)', 'note' => 'Aklan\'s native chicken stewed in coconut milk with ubad, the tender core of the banana trunk.'],
                ],
            ],
            [
                'key' => 'mindanao',
                'label' => 'Regional Specialties: Mindanao',
                'icon' => '🕌',
                'theme' => 'mindanao',
                'intro' => 'The big food story of Mindanao is the Maranao and Tausug kitchens. Turmeric, coconut, palapa, and ingredients you do not see north of the Visayan Sea. Halal-leaning, deeply spiced.',
                'items' => [
                    ['slug' => 'piyanggang-manok', 'name' => 'Piyanggang Manok', 'note' => 'Tausug burnt-coconut grilled chicken.'],
                    ['slug' => 'tiyula-itum', 'name' => 'Tiyula Itum', 'note' => 'Sulu black soup. Burnt coconut, ginger, chili, beef.'],
                    ['slug' => 'satti', 'name' => 'Satti', 'note' => 'Zamboanga skewers in spicy peanut-coconut sauce. Breakfast street food.'],
                    ['slug' => 'pastil', 'name' => 'Pastil', 'note' => 'Maguindanao rice with shredded chicken in banana leaf. Cheap, perfect.'],
                    ['slug' => 'beef-rendang', 'name' => 'Beef Rendang (Maranao)', 'note' => 'Slow-braised beef in coconut milk and spices.'],
                    ['slug' => 'curacha', 'name' => 'Curacha', 'note' => "Zamboanga spanner crab in Alavar's house sauce."],
                    ['slug' => 'dodol', 'name' => 'Dodol', 'note' => 'Sticky chewy coconut-sugar candy. Maranao dessert.'],
                    ['slug' => 'tinagtag', 'name' => 'Tinagtag', 'note' => 'Maguindanao rice-flour fritter, thin and crispy.'],
                    ['slug' => 'binignit', 'name' => 'Binignit', 'note' => 'Coconut milk-based ginataan, with taro, banana, jackfruit.'],
                    ['slug' => 'palapa', 'name' => 'Palapa', 'note' => 'Maranao condiment. Sakurab onion, ginger, chili. Goes on everything.'],
                    ['slug' => 'daral', 'name' => 'Daral', 'note' => 'Maranao coconut crepe rolled with sweet filling.'],
                    ['slug' => 'piarun', 'name' => 'Piarun', 'note' => 'Fish or meat cooked down with grated coconut and turmeric. Maranao style.'],
                    ['slug' => 'tuna-panga', 'name' => 'Grilled Tuna Panga', 'note' => 'General Santos\'s grilled tuna jaw and collar, shared at seafood grills and at the September Tuna Festival.'],
                    ['slug' => 'junay', 'name' => 'Junay', 'note' => 'Tausug rice parcel flavored with burnt coconut and spices, wrapped in banana leaf and steamed.'],
                    ['slug' => 'kulma', 'name' => 'Kulma (Tausug Beef Curry)', 'note' => 'Tausug beef curry in coconut milk; Jolo\'s version adds turmeric, cinnamon, lemongrass and lemon juice.'],
                ],
            ],
            [
                'key' => 'sweets',
                'label' => 'Traditional Sweets & Snacks',
                'icon' => '🍧',
                'theme' => 'sweets',
                'intro' => 'The merienda lineup. Filipino sweets are built on rice, coconut, sugar, and condensed milk in some combination. Halo-Halo is the headliner; the rest live in every corner panaderia, palengke, and roadside vendor.',
                'items' => [
                    ['slug' => 'halo-halo', 'name' => 'Halo-Halo', 'note' => 'Layered shaved ice with beans, ube, leche flan, and a scoop on top.'],
                    ['slug' => 'taho', 'name' => 'Taho', 'note' => 'Soft tofu with arnibal syrup and sago pearls. Mornings only.'],
                    ['slug' => 'champorado', 'name' => 'Champorado', 'note' => 'Chocolate rice porridge. Paired with dried fish in some homes.'],
                    ['slug' => 'suman', 'name' => 'Suman (Latik, Sa Ibus, Moron)', 'note' => 'Sticky rice cakes wrapped in banana or coconut leaf.'],
                    ['slug' => 'puto', 'name' => 'Puto', 'note' => 'Small steamed rice cakes. Comes with dinuguan or as merienda.'],
                    ['slug' => 'kutsinta', 'name' => 'Kutsinta', 'note' => 'Sticky brown jelly cake topped with grated coconut.'],
                    ['slug' => 'bibingka', 'name' => 'Bibingka', 'note' => 'Rice cake topped with salted egg, cheese, and coconut. Simbang Gabi staple.'],
                    ['slug' => 'sapin-sapin', 'name' => 'Sapin-Sapin', 'note' => 'Layered rice cake. Ube, jackfruit, coconut, in three colors.'],
                    ['slug' => 'buko-pie', 'name' => 'Buko Pie', 'note' => 'Young coconut pie. The Laguna pasalubong.'],
                    ['slug' => 'leche-flan', 'name' => 'Leche Flan', 'note' => 'Egg yolk and condensed milk caramel custard.'],
                    ['slug' => 'turon', 'name' => 'Turon', 'note' => 'Caramelized banana and jackfruit wrapped in lumpia wrapper, fried.'],
                    ['slug' => 'banana-cue', 'name' => 'Banana Cue', 'note' => 'Saba banana caramelized on a skewer.'],
                    ['slug' => 'kamote-cue', 'name' => 'Kamote Cue', 'note' => 'Sweet potato cue, caramelized on a skewer. The denser cousin of banana cue.'],
                    ['slug' => 'carioca', 'name' => 'Carioca', 'note' => 'Sticky rice balls skewered, fried, and coated in syrup.'],
                    ['slug' => 'ginataang-bilo-bilo', 'name' => 'Ginataang Bilo-Bilo', 'note' => 'Glutinous rice balls in coconut milk with sweet fruits.'],
                    ['slug' => 'piaya', 'name' => 'Piaya', 'note' => "Bacolod's flat muscovado-filled flatbread."],
                    ['slug' => 'binagol', 'name' => 'Binagol', 'note' => 'Leyte coconut-and-taro sweet served in half a coconut shell.'],
                    ['slug' => 'ensaymada', 'name' => 'Ensaymada', 'note' => 'Brioche topped with butter, sugar, and cheese.'],
                    ['slug' => 'maja-blanca', 'name' => 'Maja Blanca', 'note' => 'Coconut milk pudding with corn kernels.'],
                    ['slug' => 'buko-pandan', 'name' => 'Buko Pandan', 'note' => 'Coconut strips and green pandan jelly in cream.'],
                    ['slug' => 'cassava-cake', 'name' => 'Cassava Cake', 'note' => 'Baked grated cassava with custard topping.'],
                    ['slug' => 'yema', 'name' => 'Yema', 'note' => 'Condensed milk and egg yolk candies. Pyramid wrapped in cellophane.'],
                    ['slug' => 'polvoron', 'name' => 'Polvoron', 'note' => 'Crumbly toasted flour and sugar shortbread.'],
                    ['slug' => 'kalamay', 'name' => 'Kalamay', 'note' => 'Sticky coconut-sugar paste, often packed in coconut shells.'],
                    ['slug' => 'tibok-tibok', 'name' => 'Tibok-Tibok', 'note' => 'Pampanga carabao milk pudding. Dense and creamy.'],
                    ['slug' => 'pandesal', 'name' => 'Pandesal', 'note' => 'Soft, breadcrumb-coated breakfast roll baked at dawn by neighborhood panaderias and dipped in coffee.'],
                    ['slug' => 'hopia', 'name' => 'Hopia', 'note' => 'Flaky or cake-crust pastry filled with mung bean, ube or pork, a Binondo Chinese-Filipino bakery classic.'],
                    ['slug' => 'pastillas-de-leche', 'name' => 'Pastillas de Leche', 'note' => 'Soft carabao milk candies from San Miguel, Bulacan, wrapped in hand-cut paper called pabalat.'],
                    ['slug' => 'biko', 'name' => 'Biko', 'note' => 'Sticky rice cooked in coconut milk and brown sugar, topped with latik, a fiesta and Christmas kakanin.'],
                    ['slug' => 'ube-halaya', 'name' => 'Ube Halaya', 'note' => 'Purple yam mashed and slow-cooked with milk, butter and sugar into a thick jam, the base of ube sweets.'],
                    ['slug' => 'tupig', 'name' => 'Tupig', 'note' => 'Glutinous rice, coconut and muscovado grilled in banana leaves over charcoal, from Pangasinan and Ilocos.'],
                    ['slug' => 'puto-calasiao', 'name' => 'Puto Calasiao', 'note' => 'Bite-size steamed rice cakes from Calasiao, Pangasinan, made from rice fermented in earthen jars.'],
                    ['slug' => 'binungey', 'name' => 'Binungey', 'note' => 'Sticky rice and coconut milk cooked in bamboo tubes over coals, the rice cake of Bolinao and Anda, Pangasinan.'],
                    ['slug' => 'patupat', 'name' => 'Patupat', 'note' => 'Sticky rice cooked in woven coconut-leaf pouches, often in sugarcane syrup, from Pozorrubio and the north.'],
                    ['slug' => 'inipit', 'name' => 'Inipit', 'note' => 'Two thin layers of soft chiffon cake pressed around custard, the pastry of Malolos and Guiguinto, Bulacan.'],
                    ['slug' => 'tinubong', 'name' => 'Tinubong', 'note' => 'Ilocos Sur rice cake of sticky rice, coconut and sugar cooked in bamboo tubes, sold by the bundle in Vigan.'],
                    ['slug' => 'sanikulas', 'name' => 'Sanikulas (Pan de San Nicolas)', 'note' => 'Pampanga cookie of arrowroot or flour pressed in carved wooden molds of San Nicolas de Tolentino.'],
                    ['slug' => 'espasol', 'name' => 'Espasol', 'note' => 'Laguna rice cake of glutinous rice flour cooked in coconut milk, rolled in toasted flour into cylinders.'],
                    ['slug' => 'kiping', 'name' => 'Kiping', 'note' => 'Lucban\'s leaf-shaped rice wafers that dress houses at Pahiyas, eaten fried or grilled with sugar.'],
                    ['slug' => 'sili-ice-cream', 'name' => 'Sili Ice Cream', 'note' => 'Legazpi\'s chili ice cream of siling labuyo and coconut milk, first served by 1st Colonial Grill in 2004.'],
                    ['slug' => 'inutak', 'name' => 'Inutak', 'note' => 'Pateros and Taguig sticky rice dessert with ube and a charred coconut cream top that looks like a brain.'],
                    ['slug' => 'cebu-torta', 'name' => 'Cebu Torta (Torta de Argao)', 'note' => 'Argao\'s tuba-raised cake of egg yolks, sugar and pork lard, eaten with sikwate in Cebu.'],
                    ['slug' => 'napoleones', 'name' => 'Napoleones', 'note' => 'Bacolod\'s puff pastry filled with vanilla custard under a hard sugar glaze, a classic pasalubong.'],
                    ['slug' => 'knickerbocker', 'name' => 'Knickerbocker (Zamboanga)', 'note' => 'Zamboanga\'s fruit dessert of mango, watermelon, gelatin and milk under strawberry ice cream, without ice.'],
                    ['slug' => 'panyalam', 'name' => 'Panyalam (Panyam)', 'note' => 'Fried rice pancake of ground glutinous rice, coconut milk and muscovado, made for Hari Raya and weddings.'],
                    ['slug' => 'putli-mandi', 'name' => 'Putli Mandi', 'note' => 'Tausug steamed purple rice balls with a sweet filling, rolled in grated coconut and served as bang bang.'],
                    ['slug' => 'binaki', 'name' => 'Binaki', 'note' => 'Northern Mindanao\'s steamed sweet corn cake in a frog-shaped husk, sold in Bukidnon and Cagayan de Oro.'],
                ],
            ],
            [
                'key' => 'drinks',
                'label' => 'Native Drinks & Brews',
                'icon' => '🍵',
                'theme' => 'drinks',
                'intro' => 'What goes in the cup. Thick tablea chocolate at breakfast, ginger tea for a sore throat, and the native wines made from coconut sap, sugarcane and rice that turn up at harvests and fiestas. Drink the strong ones slowly, and buy registered bottles.',
                'items' => [
                    ['slug' => 'lambanog', 'name' => 'Lambanog', 'note' => 'Clear coconut spirit distilled from tuba in Quezon and nearby provinces, at 40 to 45 percent alcohol.'],
                    ['slug' => 'tuba', 'name' => 'Tuba (Coconut Toddy)', 'note' => 'Lightly alcoholic coconut sap toddy of the Visayas, red with mangrove bark in Leyte, aged into bahalina.'],
                    ['slug' => 'basi', 'name' => 'Basi', 'note' => 'Ilocano sugarcane wine fermented with samak bark in burnay jars, the drink behind the 1807 Basi Revolt.'],
                    ['slug' => 'tapuy', 'name' => 'Tapuy (Rice Wine)', 'note' => 'Cordillera rice wine fermented from glutinous rice with bubod starter, served at rituals and harvests.'],
                    ['slug' => 'tsokolate', 'name' => 'Tsokolate (Sikwate)', 'note' => 'Thick hot chocolate of tablea melted and frothed with a batirol, drunk at dawn with puto maya or budbud.'],
                    ['slug' => 'salabat', 'name' => 'Salabat (Ginger Tea)', 'note' => 'Hot ginger tea sweetened with honey or sugar, sold at Simbang Gabi dawn masses and brewed for sore throats.'],
                ],
            ],
        ];

        // Merge in researched descriptions, on-disk images, and a
        // displayed rating per dish. Ratings are decorative — the
        // dish isn't really "rated" by users (this is a directory,
        // not a review platform). They're hand-picked to feel
        // believable: famous comfort dishes lean high (4.7-4.9),
        // polarising exotics dip into the low-4s.
        $ratings = $this->ratings();
        $imageDir = public_path('storage/rg-media/foods');
        foreach ($cats as &$cat) {
            foreach ($cat['items'] as &$item) {
                $slug = $item['slug'];
                if (isset($research[$slug]['description'])) {
                    $item['description'] = $research[$slug]['description'];
                }
                $item['rating'] = $ratings[$slug] ?? 4.5;
                $images = [];
                if (is_dir($imageDir)) {
                    foreach ([1, 2, 3] as $n) {
                        $candidate = $imageDir . DIRECTORY_SEPARATOR . $slug . '-' . $n . '.jpg';
                        if (is_file($candidate)) {
                            $images[] = asset('storage/rg-media/foods/' . $slug . '-' . $n . '.jpg');
                        }
                    }
                }
                // no photo of its own yet: the dish's checked subject photo (database/data/subject_photos.json)
                if (!array_filter($images, fn ($u) => \App\Support\GuideHtml::usable((string) preg_replace('~^https?://[^/]+~i', '', $u))) && ($own = \App\Services\HubItems::subjectPhoto('foods', $item['name'])) !== '') $images[] = $own;
                $item['images'] = $images;
            }
            unset($item);
        }
        unset($cat);

        return \App\Services\HubItems::withOwnPhotos('foods', $cats);
    }

    /**
     * Slug -> rating map for the decorative card badge. Tuned by feel:
     * comfort staples and well-loved regional dishes sit at 4.6-4.9;
     * polarising exotics and offal cuts dip to 3.8-4.4. Numbers stay
     * inside 3.8-4.9 — pure 5.0 reads as fake and sub-4 reads as bad.
     */
    private function ratings(): array
    {
        return [
            // Staples
            'adobo' => 4.9, 'sinigang' => 4.8, 'lechon' => 4.9, 'kare-kare' => 4.7,
            'sisig' => 4.8, 'crispy-pata' => 4.7, 'bulalo' => 4.8, 'tinola' => 4.5,
            'nilaga' => 4.4, 'kaldereta' => 4.7, 'mechado' => 4.4, 'afritada' => 4.5,
            'menudo' => 4.4, 'pinakbet' => 4.3, 'pancit-canton' => 4.6, 'pancit-bihon' => 4.5,
            'pancit-palabok' => 4.7, 'pancit-malabon' => 4.5, 'pancit-lomi' => 4.4,
            'lumpia-shanghai' => 4.8, 'lumpiang-sariwa' => 4.4, 'chicken-inasal' => 4.7,
            'tocino' => 4.5, 'beef-tapa' => 4.6, 'daing-na-bangus' => 4.5,
            'tortang-talong' => 4.3, 'bicol-express' => 4.6,
            // Street
            'isaw' => 4.6, 'betamax' => 4.4, 'adidas' => 4.5, 'helmet' => 4.2,
            'walkman' => 4.4, 'chicharon-bulaklak' => 4.5, 'chicharon-bituka' => 4.4,
            'dinuguan' => 4.6, 'bopis' => 4.5, 'papaitan' => 4.3, 'soup-no-5' => 4.2,
            'tokwa-baboy' => 4.5, 'kwek-kwek' => 4.6, 'fishball' => 4.7,
            'day-old-chick' => 4.3, 'proben' => 4.3, 'atay' => 4.4, 'balunbalunan' => 4.4,
            'tenga' => 4.3, 'goto' => 4.7,
            // Exotic
            'balut' => 4.3, 'penoy' => 4.2, 'tamilok' => 4.0, 'salagubang' => 3.9,
            'abalin' => 3.8, 'uok' => 3.9, 'kamaru' => 4.2, 'abuos' => 4.0,
            'betute-tugak' => 4.1, 'crispy-frog-legs' => 4.4, 'adobong-sawa' => 4.0,
            'bayawak' => 3.9, 'tapang-usa' => 4.5, 'tapang-baboy-damo' => 4.3,
            'bulca-chong' => 4.2, 'palos' => 4.4, 'adobong-pugita' => 4.5,
            'adobong-sahang' => 4.3, 'salawaki' => 4.4, 'ginataang-kuhol' => 4.4,
            'pinikpikan' => 4.3, 'tuslob-buwa' => 4.5, 'kinunot-na-pagi' => 4.4,
            'kinunot-na-pating' => 4.1, 'palileng' => 4.3,
            // Luzon
            'etag-kiniing' => 4.5, 'bagnet' => 4.8, 'vigan-empanada' => 4.7,
            'dinakdakan' => 4.5, 'poqui-poqui' => 4.3, 'dinengdeng' => 4.3,
            'igado' => 4.4, 'pancit-batil-patung' => 4.6, 'pancit-cabagan' => 4.5,
            'pancit-habhab' => 4.6, 'longganisa-regional' => 4.7, 'laing' => 4.7,
            'sinantol' => 4.3, 'kinalas' => 4.5, 'sinunong' => 4.3,
            'puto-bumbong' => 4.6, 'tamales' => 4.4,
            // Visayas
            'kansi' => 4.6, 'kbl' => 4.5, 'kadyos-manok-ubad' => 4.4,
            'la-paz-batchoy' => 4.8, 'pancit-molo' => 4.5, 'chicken-binakol' => 4.5,
            'humba' => 4.6, 'kinilaw' => 4.7, 'sinuglaw' => 4.7, 'inun-unan' => 4.4, 'chorizo-de-cebu' => 4.6, 'ngohiong' => 4.4,
            'puso-hanging-rice' => 4.6, 'bam-i' => 4.5, 'sutukil' => 4.7,
            // Mindanao
            'piyanggang-manok' => 4.6, 'tiyula-itum' => 4.5, 'satti' => 4.7,
            'pastil' => 4.6, 'beef-rendang' => 4.6, 'curacha' => 4.7, 'dodol' => 4.4,
            'tinagtag' => 4.3, 'binignit' => 4.6, 'palapa' => 4.7, 'daral' => 4.3,
            'piarun' => 4.4,
            // Sweets
            'halo-halo' => 4.8, 'taho' => 4.7, 'champorado' => 4.6, 'suman' => 4.5,
            'puto' => 4.4, 'kutsinta' => 4.5, 'bibingka' => 4.7, 'sapin-sapin' => 4.6,
            'buko-pie' => 4.7, 'leche-flan' => 4.8, 'turon' => 4.7, 'banana-cue' => 4.6,
            'kamote-cue' => 4.5, 'carioca' => 4.4, 'ginataang-bilo-bilo' => 4.6,
            'piaya' => 4.6, 'binagol' => 4.4, 'ensaymada' => 4.7, 'maja-blanca' => 4.6,
            'buko-pandan' => 4.7, 'cassava-cake' => 4.6, 'yema' => 4.6, 'polvoron' => 4.6,
            'kalamay' => 4.5, 'tibok-tibok' => 4.5,
        ];
    }
}
