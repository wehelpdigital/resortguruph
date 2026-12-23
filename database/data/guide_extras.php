<?php
// Extra sections for keyword guides whose text lives in the database, read by App\Support\GuideExtras and shown
// near the top of the page by partials/guide-extras. Key: the page slug.
// 'changed': the day the entry was written, for the sitemap's lastmod and the page's "Updated" date. Set it by hand
// when you edit an entry. 'checked': the month the facts were checked, shown on the page.
// 'sections': heading, intro, items (name, where, text, optional map search), outro. 'facts': label => value.
// 'faq': question => answer, added to the page's own FAQ (and its FAQPage data).
// 'replaces_getting': the entry holds the directions, so the lower "How to get to" text is left out (the map stays).
// 'link_label' + 'link_from': the guides that link to this page in their "More of ..." band.
// A section may also have 'table' (head, rows; the first cell names the row) and 'links' (guide slug => link text,
// only published guides are shown). 'source': a line under the sections, with or instead of 'checked'.
// No prices, no ratings, no ranking. Name only places a source lists.
$mapped = 'Restaurant names are from OpenStreetMap, as mapped in and around the area. Check that a place is open before you go.';

return [
    // ---- main food guides ----
    'restaurant-in-bgc' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Tenants and hours change, so call before you go.',
        'nav' => 'Ten to try',
        'link_label' => 'Best restaurants in BGC, by area and cuisine',
        'link_from' => ['24-hours-restaurant-in-bgc', 'japanese-restaurant-in-bgc', 'chinese-restaurant-in-bgc', 'italian-restaurant-in-bgc',
            'restaurant-in-bgc-high-street', 'restaurant-in-uptown-mall', 'restaurant-in-sm-aura', 'tourist-spots-in-taguig-metro-manila',
            'filipino-restaurant-in-mall-of-asia'],
        'sections' => [
            [
                'eyebrow' => 'Ten to start with',
                'heading' => 'What is the best restaurant in BGC?',
                'intro' => 'The best restaurant in BGC depends on what you want to eat. For Filipino food, try Manam, Locavore or Lore. For Chinese, Canton Road. For steak, Smith & Wollensky. For a hotel buffet, High Street Cafe. These ten are a starting list in no order, each with its address.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Address in BGC, Taguig'],
                    'rows' => [
                        ['Manam', 'Filipino', 'Net Park, 4th Avenue'],
                        ['Locavore', 'Filipino', 'Forbes Town Center, Burgos Circle'],
                        ['Lore by Chef Tatung', 'Filipino', '3rd floor, One Bonifacio High Street Mall'],
                        ['TARA! Filipino Diner', 'Filipino', 'Avida Towers Turf, 9th Avenue corner Lane S'],
                        ['Canton Road', 'Chinese', 'Shangri-La The Fort, 30th Street corner 5th Avenue'],
                        ['High Street Cafe', 'Hotel buffet', 'Lobby level, Shangri-La The Fort, 30th Street corner 5th Avenue'],
                        ['Smith & Wollensky', 'Steak', 'The Finance Centre, 26th Street'],
                        ['Bistrot Le Coucou', 'French', '2nd floor, One Bonifacio High Street Mall'],
                        ['El Born', 'Spanish (Catalan)', 'Mitsukoshi BGC'],
                        ['Denny\'s', 'American diner, open 24 hours', 'Uptown Parade, 9th Avenue corner 38th Street'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Filipino food',
                'heading' => 'Which Filipino restaurant in BGC, Taguig should you try?',
                'intro' => 'For a Filipino restaurant in BGC, Taguig, start with Manam for comfort food, Abé for Kapampangan dishes, Locavore for a modern take, or Lore by Chef Tatung for a longer dinner. The list is in no order, with where to find each one.',
                'table' => [
                    'head' => ['Filipino restaurant', 'Style', 'Where in BGC, Taguig'],
                    'rows' => [
                        ['Manam', 'Comfort food, classic and with a twist', 'Net Park, 4th Avenue'],
                        ['Abé', 'Kapampangan and Filipino classics', 'Serendra'],
                        ['Locavore', 'Modern Filipino', 'Forbes Town Center, Burgos Circle'],
                        ['Lore by Chef Tatung', 'Contemporary Filipino', '3rd floor, One Bonifacio High Street Mall'],
                        ['TARA! Filipino Diner', 'Filipino diner', 'Avida Towers Turf, 9th Avenue corner Lane S'],
                        ['Siklab+', 'Sit-down Filipino', 'Ground floor, Park Triangle North'],
                        ['Hooroo!', 'Filipino-Australian', '2nd floor, Park Triangle Mall'],
                    ],
                ],
                'outro' => 'Going with a group? Order a few dishes to share with rice, and book ahead for Friday and weekend dinners.',
                'links' => ['filipino-restaurant-in-mall-of-asia' => 'Filipino restaurants in Mall of Asia'],
            ],
            [
                'eyebrow' => 'By area',
                'heading' => 'Where can you eat in BGC High Street?',
                'intro' => 'Bonifacio High Street is the easiest place to walk and choose. One Bonifacio High Street Mall, at the 5th Avenue end, has restaurants on its upper floors. Uptown is the other big group, at the north end of BGC.',
                'items' => [
                    ['name' => 'One Bonifacio High Street', 'where' => '5th Avenue', 'text' => 'Lore by Chef Tatung on the 3rd floor and Bistrot Le Coucou on the 2nd. Nanbantei of Tokyo, Mango Tree and Ooma are mapped here too.', 'map' => 'One Bonifacio High Street Mall, BGC, Taguig'],
                    ['name' => 'Serendra', 'where' => 'Across from Market! Market!', 'text' => 'Abé for Filipino food and Teppanya for Japanese grill, in a garden setting with cafés around it.', 'map' => 'Serendra, BGC, Taguig'],
                    ['name' => 'Uptown', 'where' => '9th Avenue and 38th Street', 'text' => 'Manam, Fely J\'s Kitchen, Ippudo, Din Tai Fung and Tim Ho Wan are all mapped in and around the mall.', 'map' => 'Uptown Mall, BGC, Taguig'],
                ],
                'links' => [
                    'restaurant-in-bgc-high-street' => 'Restaurants in BGC High Street',
                    'restaurant-in-uptown-mall' => 'Restaurants in Uptown Mall',
                    'restaurant-in-sm-aura' => 'Restaurants in SM Aura',
                ],
            ],
            [
                'eyebrow' => 'By cuisine',
                'heading' => 'Which BGC restaurants serve Filipino, Japanese or Chinese food?',
                'intro' => 'Filipino restaurants are in every part of BGC. Japanese choices run from ramen to teppanyaki, and Chinese ones from dim sum to a hotel dining room.',
                'items' => [
                    ['name' => 'Filipino', 'where' => 'Net Park, Burgos Circle, High Street, Serendra, Uptown', 'text' => 'Manam, Locavore, Lore by Chef Tatung, TARA! Filipino Diner, Abé and Fely J\'s Kitchen.'],
                    ['name' => 'Japanese', 'where' => 'High Street, Serendra, Uptown', 'text' => 'Ippudo, Ramen Nagi and Mendokoro Ramenba for ramen, Nanbantei of Tokyo for skewers, Teppanya for teppanyaki.'],
                    ['name' => 'Chinese', 'where' => 'Shangri-La The Fort, High Street, Uptown', 'text' => 'Canton Road for a formal Cantonese meal, Din Tai Fung and Tim Ho Wan for dumplings and dim sum, Hap Chan and North Park for everyday dishes.'],
                ],
                'links' => [
                    'japanese-restaurant-in-bgc' => 'Japanese restaurants in BGC',
                    'chinese-restaurant-in-bgc' => 'Chinese restaurants in BGC',
                    'italian-restaurant-in-bgc' => 'Italian restaurants in BGC',
                ],
            ],
            [
                'eyebrow' => 'Groups',
                'heading' => 'Which BGC restaurants have a buffet or private rooms?',
                'intro' => 'High Street Cafe at Shangri-La The Fort and Niu by Vikings at SM Aura serve buffets. For a private or function room, ask Canton Road, Smith & Wollensky, Chung Dam, El Born or High Street Cafe. Some rooms have a minimum spend, so ask when you book.',
                'items' => [
                    ['name' => 'High Street Cafe', 'where' => 'Shangri-La The Fort', 'text' => 'Breakfast daily 6 to 10:30 am. Lunch 11:30 am to 2:30 pm on weekdays, 12 to 3 pm on weekends. Dinner on select dates only. Two private rooms, for 10 and for 25 to 35.', 'map' => 'High Street Cafe, Shangri-La The Fort, BGC, Taguig'],
                    ['name' => 'Niu by Vikings', 'where' => 'SM Aura', 'text' => 'An eat-all-you-can buffet inside the mall.', 'map' => 'Niu by Vikings, SM Aura, Taguig'],
                    ['name' => 'Canton Road', 'where' => 'Shangri-La The Fort', 'text' => 'Nine private rooms. The largest takes up to 50 guests.', 'map' => 'Canton Road, Shangri-La The Fort, BGC, Taguig'],
                    ['name' => 'Smith & Wollensky', 'where' => 'The Finance Centre, 26th Street', 'text' => 'Six private rooms, for up to 40 guests.', 'map' => 'Smith & Wollensky Manila, BGC, Taguig'],
                    ['name' => 'Chung Dam', 'where' => 'BGC', 'text' => 'Korean food, with one private room for 10 guests and one for 20.', 'map' => 'Chung Dam, BGC, Taguig'],
                ],
            ],
            [
                'eyebrow' => 'Late at night',
                'heading' => 'Where can you eat in BGC after midnight?',
                'intro' => 'Denny\'s, at Uptown Parade and at One Maridien, and Tang Korean Restaurant at W City Center are listed as open 24 hours.',
                'links' => ['24-hours-restaurant-in-bgc' => '24-hour restaurants in BGC'],
            ],
        ],
        'faq' => [
            'What is a good Filipino restaurant in BGC, Taguig?' => 'Manam at Net Park, Locavore at Burgos Circle, Lore by Chef Tatung at One Bonifacio High Street and Abé at Serendra all serve Filipino food.',
            'Which restaurants in BGC have private function rooms?' => 'Canton Road, Smith & Wollensky, Chung Dam, El Born and High Street Cafe have private rooms. Ask about the minimum spend when you book.',
        ],
    ],

    'restaurant-in-bgc-high-street' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Locations are from restaurant and food guides of different dates. Tenants move, so call before you go.',
        'nav' => 'By building',
        'link_label' => 'Restaurants in BGC High Street, by building',
        'link_from' => ['restaurant-in-bgc', 'japanese-restaurant-in-bgc', 'chinese-restaurant-in-bgc', 'italian-restaurant-in-bgc',
            'restaurant-in-uptown-mall', 'restaurant-in-mitsukoshi-mall', 'tourist-spots-in-taguig-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Which restaurant in BGC High Street should you choose?',
                'intro' => 'For a restaurant in BGC High Street, go to One Bonifacio High Street Mall for a sit-down dinner: Lore for Filipino food, Bistrot Le Coucou for French, Wolfgang\'s for steak. Go to High Street Central for Din Tai Fung, Ooma or a buffet. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where on High Street'],
                    'rows' => [
                        ['Lore by Chef Tatung', 'Filipino', 'One Bonifacio High Street Mall, 3rd floor'],
                        ['Bistrot Le Coucou', 'French', 'One Bonifacio High Street Mall, 2nd floor'],
                        ['Nikkei Nama Bar', 'Japanese-Peruvian', 'One Bonifacio High Street Mall, 2nd floor'],
                        ['Wolfgang\'s Steakhouse', 'Steak', 'One Bonifacio High Street Mall, lower ground floor'],
                        ['Din Tai Fung', 'Dumplings and Chinese dishes', 'High Street Central, Building C1, lower ground floor'],
                        ['Burnt Bean', 'Wood-fired bistro', 'High Street Central, Building C2, Unit 204'],
                        ['The Alley by Vikings', 'Buffet', 'High Street Central, upper ground floor'],
                        ['Ooma', 'Modern Japanese', 'High Street Central, 7th Avenue'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Finding your way',
                'heading' => 'Where on High Street should you start?',
                'intro' => 'Bonifacio High Street is about 1 kilometer long and made for walking. Start at the end nearest to the restaurant you want, because the numbered avenues cross it.',
                'items' => [
                    ['name' => 'One Bonifacio High Street Mall', 'where' => '5th Avenue corner 28th Street', 'text' => 'The 5th Avenue end, with restaurants on the upper floors and Wolfgang\'s on the lower ground floor.', 'map' => 'One Bonifacio High Street Mall, BGC, Taguig'],
                    ['name' => 'Bonifacio High Street Central', 'where' => 'Around 7th Avenue', 'text' => 'The middle of the strip, in Buildings C1 and C2. Restaurants are on several floors, so look up as well as along the walk.', 'map' => 'Bonifacio High Street Central, BGC, Taguig'],
                    ['name' => 'Serendra', 'where' => 'Across from Market! Market!', 'text' => 'The east side, with Abé for Filipino food and cafés in a garden setting.', 'map' => 'Serendra, BGC, Taguig'],
                ],
                'links' => [
                    'restaurant-in-bgc' => 'Best restaurants in all of BGC',
                    'japanese-restaurant-in-bgc' => 'Japanese restaurants in BGC',
                    'restaurant-in-uptown-mall' => 'Restaurants in Uptown Mall',
                ],
            ],
        ],
        'faq' => [
            'Is there a Filipino restaurant in BGC High Street?' => 'Yes. Lore by Chef Tatung is on the 3rd floor of One Bonifacio High Street Mall. Abé, for Kapampangan dishes, is nearby at Serendra.',
            'Is there a buffet in BGC High Street?' => 'The Alley by Vikings is listed on the upper ground floor of Bonifacio High Street Central. Call to check the day\'s hours and to reserve.',
        ],
    ],

    'japanese-restaurant-in-megamall' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Floors are from the mall\'s own directory, news reports and a store directory. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'List by floor',
        'link_label' => 'Japanese restaurants in SM Megamall, by floor',
        'link_from' => ['restaurant-in-megamall', 'chinese-restaurant-in-sm-megamall', 'restaurant-in-podium', 'restaurant-in-greenhills',
            'japanese-restaurant-in-mall-of-asia', 'japanese-restaurant-in-bgc'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Which Japanese restaurant in Megamall should you choose?',
                'intro' => 'For a Japanese restaurant in Megamall, go to the 3rd floor first: eight of these ten are there. Choose Ippudo or Ramen Nagi for ramen, Mo-Mo-Paradise for hotpot, Hikiniku to Come for hamburg steak and Marugame for udon. Yabu, for katsu, is one floor down.',
                'table' => [
                    'head' => ['Restaurant', 'Where in SM Megamall', 'Known for'],
                    'rows' => [
                        ['Ippudo', 'Mega Fashion Hall, 3rd floor', 'Hakata-style ramen'],
                        ['Mo-Mo-Paradise', 'Mega Fashion Hall, 3rd floor', 'All-you-can-eat shabu-shabu and sukiyaki'],
                        ['Hikiniku to Come', 'Mega Fashion Hall, 3rd floor', 'Hamburg steak with rice'],
                        ['Dohtonbori', 'Mega Fashion Hall, 3rd floor', 'Okonomiyaki'],
                        ['Botejyu', 'The Atrium, 3rd floor', 'Okonomiyaki and okosoba'],
                        ['Yabu', 'The Atrium, 2nd floor', 'Katsu'],
                        ['Ramen Nagi', 'Building A, 3rd floor', 'Ramen'],
                        ['Marugame Udon', 'Building A, 3rd floor', 'Udon and tempura'],
                        ['Yayoi', 'Building B, 3rd floor', 'Teishoku set meals'],
                        ['Tokyo Tokyo', 'Building A, lower ground floor', 'Quick Japanese meals'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Groups',
                'heading' => 'Which is best for a group or a quick meal?',
                'intro' => 'For a group, choose Mo-Mo-Paradise, where everyone cooks from the same hotpot. For a quick meal on your own, Marugame Udon and Tokyo Tokyo are the simple choices.',
                'links' => [
                    'restaurant-in-megamall' => 'All restaurants in SM Megamall',
                    'chinese-restaurant-in-sm-megamall' => 'Chinese restaurants in SM Megamall',
                    'restaurant-in-podium' => 'Restaurants in The Podium',
                    'japanese-restaurant-in-mall-of-asia' => 'Japanese restaurants in Mall of Asia',
                ],
            ],
        ],
        'faq' => [
            'Where can I eat ramen in SM Megamall?' => 'Ippudo is on the 3rd floor of the Mega Fashion Hall and Ramen Nagi is on the 3rd floor of Building A.',
            'Is there a Japanese eat-all-you-can in Megamall?' => 'Yes. Mo-Mo-Paradise, on the 3rd floor of the Mega Fashion Hall, serves all-you-can-eat shabu-shabu and sukiyaki.',
            'Where is Yabu in SM Megamall?' => 'The mall lists it on the 2nd floor of The Atrium.',
        ],
    ],

    'buffet-restaurant-in-mall-of-asia' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Hours are from restaurant guides and can change, most of all on holidays. Call before you go.',
        'nav' => 'The buffets',
        'link_label' => 'Buffet restaurants in Mall of Asia, with hours',
        'link_from' => ['mall-of-asia-where-to-eat', 'restaurant-in-mall-of-asia', 'japanese-restaurant-in-mall-of-asia', 'chinese-restaurant-in-mall-of-asia',
            'filipino-restaurant-in-mall-of-asia', 'seafood-restaurant-in-moa'],
        'sections' => [
            [
                'eyebrow' => 'Eat all you can',
                'heading' => 'Which buffet restaurant in Mall of Asia should you choose?',
                'intro' => 'Each buffet restaurant in Mall of Asia listed here is at SM By the Bay, on the seaside behind the mall. Choose Vikings or Buffet 101 for many cuisines, and Four Seasons for a buffet with hotpot. All three serve lunch and dinner, with a break in the afternoon.',
                'table' => [
                    'head' => ['Buffet', 'Style', 'Where', 'Usual hours'],
                    'rows' => [
                        ['Vikings', 'Many cuisines', 'Building B, SM By the Bay', 'Lunch 11 am to 2:30 pm, dinner 5:30 to 10 pm'],
                        ['Four Seasons', 'Buffet with hotpot', 'Building E, SM By the Bay', 'Lunch 11 am to 2:30 pm, dinner 5:30 to 10 pm'],
                        ['Buffet 101', 'Many cuisines', 'Building K, SM By the Bay', 'Lunch 11 am to 3 pm, dinner 5:30 to 10 pm'],
                    ],
                ],
                'outro' => 'Vikings charges more on weekends and holidays than on weekdays. Ask each buffet for the rate of the day when you reserve.',
                'links' => [
                    'mall-of-asia-where-to-eat' => 'Where to eat in Mall of Asia: the main guide',
                    'japanese-restaurant-in-mall-of-asia' => 'Japanese restaurants in Mall of Asia',
                    'seafood-restaurant-in-moa' => 'Seafood restaurants in MOA',
                ],
            ],
        ],
        'faq' => [
            'Where is Vikings in Mall of Asia?' => 'It is in Building B at SM By the Bay, on Seaside Boulevard, outside the main mall.',
            'Do you need a reservation for a buffet in Mall of Asia?' => 'It is a good idea for dinner, weekends and holidays, when the buffets fill up. Call the restaurant before you leave.',
        ],
    ],

    'japanese-restaurant-in-mall-of-asia' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Locations are from mall and food guides of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'List by floor',
        'link_label' => 'Japanese restaurants in Mall of Asia, by floor',
        'link_from' => ['mall-of-asia-where-to-eat', 'restaurant-in-mall-of-asia', 'chinese-restaurant-in-mall-of-asia', 'buffet-restaurant-in-mall-of-asia', 'japanese-restaurant-in-bgc'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Which Japanese restaurants are in Mall of Asia?',
                'intro' => 'A Japanese restaurant in Mall of Asia is easy to find: at least 15 are in the mall. Most are in the North Wing and the Entertainment Mall. Go to Ramen Nagi or Ippudo for ramen, Genki Sushi for sushi, Tenya for tempura and Yabu for katsu.',
                'table' => [
                    'head' => ['Restaurant', 'Where in the mall', 'Known for'],
                    'rows' => [
                        ['Genki Sushi', 'South Wing, Level 1', 'Sushi'],
                        ['Tokyo Tokyo', 'Main Mall, Level 1', 'Quick Japanese meals'],
                        ['Yabu', 'Main Mall, Level 2 (one guide says North Wing)', 'Katsu with rice, cabbage and miso soup'],
                        ['Tenya', 'North Wing, ground floor', 'Tempura'],
                        ['Botejyu', 'North Wing, Level 1', 'Okonomiyaki and ramen'],
                        ['Ippudo', 'North Wing, Level 2', 'Hakata-style ramen'],
                        ['Tsurumaru Udon x Tempura', 'North Wing, Level 2', 'Udon and tempura'],
                        ['Gyukatsu Kyoto Katsugyu', 'North Wing, Level 2', 'Beef katsu'],
                        ['Kiwami', 'Entertainment Mall, ground floor', 'Several Japanese kitchens in one place'],
                        ['Watami', 'Entertainment Mall, ground floor', 'Izakaya-style dishes'],
                        ['Yakiniku Like', 'Entertainment Mall, Level 2', 'Grilled meat'],
                        ['Tajimaya', 'Entertainment Mall, Level 2', 'Charcoal grill'],
                        ['Ramen Nagi', 'Main Mall, Level 1 (one guide says South Wing)', 'Butao King and Black King ramen'],
                        ['Hokkaido Ramen Santouka', 'Main Mall, Level 2', 'Hokkaido-style ramen'],
                        ['Marugame Udon', 'Main Mall, Level 1', 'Udon and tempura'],
                    ],
                ],
                'outro' => 'Guides give the mall\'s usual hours as 10 am to 10 pm. A restaurant can close its kitchen earlier.',
            ],
            [
                'eyebrow' => 'Groups',
                'heading' => 'Which is best for groups or a buffet?',
                'intro' => 'For a group, choose Kiwami, where each person can order from a different kitchen, or Tajimaya, where you grill together. For a buffet, walk to Vikings at SM By the Bay, which serves many cuisines and not only Japanese food.',
                'links' => [
                    'mall-of-asia-where-to-eat' => 'Where to eat in Mall of Asia: the main guide',
                    'buffet-restaurant-in-mall-of-asia' => 'Buffets in Mall of Asia',
                    'japanese-restaurant-in-bgc' => 'Japanese restaurants in BGC',
                ],
            ],
        ],
        'faq' => [
            'Where can I eat ramen in Mall of Asia?' => 'Ramen Nagi, Ippudo, Hokkaido Ramen Santouka and Botejyu serve ramen in the mall. Ippudo and Botejyu are listed in the North Wing, Ramen Nagi and Santouka in the Main Mall.',
            'Where is Genki Sushi in Mall of Asia?' => 'It is listed in the South Wing, on Level 1.',
            'Is there a Japanese buffet in Mall of Asia?' => 'The best-known buffet is Vikings at SM By the Bay. It serves many cuisines. Ask the restaurant which Japanese dishes are out that day.',
        ],
    ],

    'mall-of-asia-where-to-eat' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Locations are from mall and food guides of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'Best picks',
        'link_label' => 'Where to eat in Mall of Asia: seaside, buffets and more',
        'link_from' => ['restaurant-in-mall-of-asia', 'japanese-restaurant-in-mall-of-asia', 'chinese-restaurant-in-mall-of-asia', 'buffet-restaurant-in-mall-of-asia',
            'filipino-restaurant-in-mall-of-asia', 'seafood-restaurant-in-moa', 'steak-restaurant-in-moa', 'tourist-spots-in-pasay-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'Start here',
                'heading' => 'What is the best restaurant in Mall of Asia?',
                'intro' => 'The best restaurant in Mall of Asia depends on your group. Pick Din Tai Fung or Tim Ho Wan for dumplings and dim sum, Kiwami for Japanese food, Bulgogi Brothers for Korean barbecue, and Vikings at SM By the Bay for a buffet near the water. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Din Tai Fung', 'Chinese', 'Entertainment Mall, Level 1'],
                        ['Tim Ho Wan', 'Dim sum', 'Main Mall, Level 1'],
                        ['Kiwami', 'Japanese', 'Entertainment Mall, ground floor'],
                        ['Bulgogi Brothers', 'Korean barbecue', 'Entertainment Mall, Level 2'],
                        ['Vikings', 'Buffet', 'Building B, SM By the Bay'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'By the bay',
                'heading' => 'Which restaurant in Mall of Asia seaside should you choose?',
                'intro' => 'For a restaurant in Mall of Asia seaside, go to SM By the Bay, the row of buildings along Seaside Boulevard behind the mall. Choose Blackbeard\'s for seafood, Gilligan\'s for Filipino food and Vikings for a buffet. Come before sunset, when the tables facing Manila Bay fill up.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Vikings', 'Buffet', 'Building B, SM By the Bay'],
                        ['Ocean Seafood Restaurant', 'Seafood', 'Building D, SM By the Bay'],
                        ['Four Seasons', 'Buffet and hotpot', 'Building E, SM By the Bay'],
                        ['Blackbeard\'s Seafood Island', 'Seafood, boodle feasts and Filipino grills', 'Building G, SM By the Bay'],
                        ['Royal Indian Curry House', 'Indian', 'Building G, SM By the Bay'],
                        ['Gilligan\'s', 'Filipino', 'Building H, SM By the Bay'],
                        ['Buffet 101', 'Buffet', 'Building K, SM By the Bay'],
                        ['GEN Korean BBQ House', 'Korean barbecue', 'SM By the Bay'],
                    ],
                ],
                'outro' => 'Note the building letter before you go: the restaurants are spread along the boulevard, not under one roof.',
                'links' => ['restaurant-in-moa-seaside' => 'Restaurants at MOA Seaside', 'seafood-restaurant-in-moa' => 'Seafood restaurants in MOA'],
            ],
            [
                'eyebrow' => 'Eat all you can',
                'heading' => 'Where are the buffets in Mall of Asia?',
                'intro' => 'The three buffets to look for are Vikings, Four Seasons and Buffet 101, all at SM By the Bay. Vikings and Buffet 101 serve many cuisines. Four Seasons is a buffet with hotpot. Reserve for weekends and birthdays.',
                'table' => [
                    'head' => ['Buffet', 'Style', 'Where'],
                    'rows' => [
                        ['Vikings', 'Many cuisines', 'Building B, SM By the Bay'],
                        ['Four Seasons', 'Buffet with hotpot', 'Building E, SM By the Bay'],
                        ['Buffet 101', 'Many cuisines', 'Building K, SM By the Bay'],
                    ],
                ],
                'links' => ['buffet-restaurant-in-mall-of-asia' => 'Buffet restaurants in Mall of Asia'],
            ],
            [
                'eyebrow' => 'On a budget',
                'heading' => 'Where can you eat in Mall of Asia for less?',
                'intro' => 'For a cheaper meal, stay in the Main Mall and choose a counter or a rice-meal chain instead of the seaside.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Tokyo Tokyo', 'Japanese rice meals', 'Main Mall, Level 1'],
                        ['Eggdrop', 'Egg sandwiches', 'Main Mall, Level 1'],
                        ['Bacolod Chicken Inasal', 'Grilled chicken and rice', 'Ask at the directory'],
                    ],
                ],
                'links' => ['affordable-restaurant-in-moa' => 'Affordable restaurants in MOA'],
            ],
            [
                'eyebrow' => 'By cuisine',
                'heading' => 'Where can you find steak, Chinese and Korean food?',
                'intro' => 'Steak and Korean barbecue are mostly in the Entertainment Mall. Chinese restaurants are spread over the whole mall.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Highlands Steakhouse', 'Steak', 'Entertainment Mall, Level 2'],
                        ['Yappari Steak', 'Steak', 'Ask at the directory'],
                        ['Din Tai Fung', 'Chinese', 'Entertainment Mall, Level 1'],
                        ['Tim Ho Wan', 'Chinese, dim sum', 'Main Mall, Level 1'],
                        ['Hap Chan', 'Chinese', 'Ask at the directory'],
                        ['Bulgogi Brothers', 'Korean', 'Entertainment Mall, Level 2'],
                        ['Jin Joo Korean Grill', 'Korean', 'Main Mall, Level 2 (one guide says North Wing)'],
                        ['GEN Korean BBQ House', 'Korean', 'SM By the Bay'],
                    ],
                ],
                'links' => [
                    'japanese-restaurant-in-mall-of-asia' => 'Japanese restaurants in Mall of Asia',
                    'chinese-restaurant-in-mall-of-asia' => 'Chinese restaurants in Mall of Asia',
                    'steak-restaurant-in-moa' => 'Steak restaurants in MOA',
                    'filipino-restaurant-in-mall-of-asia' => 'Filipino restaurants in Mall of Asia',
                ],
            ],
        ],
        'faq' => [
            'Where is the seaside dining area in Mall of Asia?' => 'At SM By the Bay, on Seaside Boulevard, between the mall and Manila Bay.',
            'Which Mall of Asia restaurants are good for a big group?' => 'Vikings and Four Seasons at SM By the Bay are buffets, so everyone can choose their own food. Reserve ahead on weekends.',
        ],
    ],

    'beach-resorts-in-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Resorts by town',
        'link_label' => 'Beach resorts in Pangasinan, by town',
        'link_from' => ['best-resort-in-pangasinan', 'beach-resort-in-lingayen-pangasinan', 'beach-resort-in-dasol-pangasinan', 'beach-resort-in-pangasinan-white-sand',
            'beach-resort-in-pangasinan-bolinao', 'resort-in-pangasinan', 'tourist-spots-in-pangasinan', 'tourist-spots-in-bolinao-pangasinan',
            'tourist-spots-in-dasol-pangasinan', 'tourist-spots-in-lingayen-pangasinan'],
        'sections' => [
            [
                'eyebrow' => 'Choose a town',
                'heading' => 'Where are the best beach resorts in Pangasinan?',
                'intro' => 'The best beach resorts in Pangasinan for white sand are in the west, in Bolinao and Dasol. Lingayen has a long gray beach and the shorter trip from Manila. Alaminos City is the base for the Hundred Islands. Choose the town first, then the resort.',
                'table' => [
                    'head' => ['Town', 'Beach', 'From Manila', 'Good for'],
                    'rows' => [
                        ['Lingayen', 'Fine gray sand', 'About 218 km, 5 to 6 hours by bus', 'A long public beach, the Capitol and museums'],
                        ['Alaminos City', 'Bolo Beach and the islands', 'About 247 km, 5 to 6 hours by bus', 'Hundred Islands boat trips'],
                        ['Dasol', 'Cream to white sand at Tambobong', 'About 278 km, night bus or change in Alaminos', 'Quiet beaches and island boats'],
                        ['Bolinao', 'White sand at Patar', 'About 287 km, 6 to 7 hours by bus', 'Beach, caves and the lighthouse'],
                    ],
                ],
                'links' => [
                    'beach-resort-in-lingayen-pangasinan' => 'Beach resorts in Lingayen',
                    'beach-resort-in-dasol-pangasinan' => 'Beach resorts in Dasol',
                    'beach-resort-in-pangasinan-bolinao' => 'Beach resorts in Bolinao',
                    'beach-resort-in-pangasinan-white-sand' => 'White sand beach resorts in Pangasinan',
                    'beach-resort-in-alaminos-pangasinan' => 'Beach resorts in Alaminos',
                ],
            ],
            [
                'eyebrow' => 'By town',
                'heading' => 'Which resorts can you look at in each town?',
                'intro' => 'Start with these names, then compare photos, reviews and rates with the resort itself. Rates change with the season, and Holy Week and summer weekends fill first.',
                'items' => [
                    ['name' => 'Bolinao', 'where' => 'White sand', 'text' => 'Birdland Beach Club has its own stretch of beach and two outdoor pools. Patar Beach Resort, Nelly\'s White Beach Resort and Treasures of Bolinao are on the Patar side. Puerto del Sol is nearer town.', 'map' => 'beach resort, Bolinao, Pangasinan'],
                    ['name' => 'Dasol', 'where' => 'Tambobong Beach', 'text' => 'Tambobong White Beach Resort and Sirom Beach House are small places in the fishing village where the island boats leave.', 'map' => 'beach resort, Tambobong, Dasol, Pangasinan'],
                    ['name' => 'Lingayen', 'where' => 'Gray sand', 'text' => 'El Puerto Marina Resort and Capitol Resort Hotel are close to the beach and the Capitol.', 'map' => 'beach resort, Lingayen, Pangasinan'],
                    ['name' => 'Alaminos City', 'where' => 'Hundred Islands', 'text' => 'Doña Josefa Beachfront Resort is in Telbang, the Bolo Beach side. Island Tropic Hotel and Islands Nest Hotel are in Bued, facing the islands.', 'map' => 'resort, Alaminos City, Pangasinan'],
                ],
                'outro' => 'Message the resort before you travel to confirm that it is open and has a room.',
            ],
            [
                'eyebrow' => 'Day trip',
                'heading' => 'Can you visit the Hundred Islands on a day trip?',
                'intro' => 'Yes. Boats leave from Lucap Wharf in Alaminos City, 10 to 15 minutes by tricycle from the bus terminals. Register at the tourism center there, hire a boat and go early. One full day covers a standard island-hopping tour.',
                'items' => [
                    ['name' => 'Governor\'s Island', 'where' => 'The view', 'text' => 'About 180 steps lead to the View Deck, the highest point in the park.'],
                    ['name' => 'Quezon Island', 'where' => 'Snorkeling', 'text' => 'The most developed island, with picnic tables, kayaks and a giant clam garden.'],
                    ['name' => 'Children\'s Island', 'where' => 'Young kids', 'text' => 'Calm, shallow water and picnic sheds, good for a lunch stop.'],
                ],
                'outro' => 'November to May is dry and best for calm seas. Boats can be called off in the monsoon months, June to October.',
                'links' => ['tourist-spots-in-alaminos-city-pangasinan' => 'Alaminos City and Hundred Islands guide', 'tourist-spots-in-pangasinan' => 'Tourist spots in Pangasinan'],
            ],
        ],
        'faq' => [
            'Which town in Pangasinan has white sand beach resorts?' => 'Bolinao, at Patar Beach, and Dasol, at Tambobong Beach. Tondol Beach in Anda is another white sand choice.',
            'How long is the trip from Manila to a beach in Pangasinan?' => 'By bus, about 5 to 6 hours to Lingayen or Alaminos and 6 to 7 hours to Bolinao.',
            'Which Pangasinan beach resort has a pool?' => 'Birdland Beach Club in Bolinao has two outdoor pools. Ask other resorts before you book if a pool matters to you.',
        ],
    ],

    // ---- restaurants at a mall, district or city, by cuisine (names from database/data/keyword_places) ----
    'restaurant-in-mall-of-asia' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'source' => 'Tenants move, so check the mall directory when you arrive.',
        'nav' => 'By part of the mall',
        'sections' => [[
            'eyebrow' => 'Finding your way',
            'heading' => 'Where are the restaurants in Mall of Asia?',
            'intro' => 'Restaurants in Mall of Asia are in four parts: the Main Mall, the Entertainment Mall, the North Wing and SM By the Bay on the seaside. Decide on the part first, because it is a long walk from one end to the other.',
            'items' => [
                ['name' => 'Main Mall', 'where' => 'Levels 1 and 2', 'text' => 'Tim Ho Wan, Tokyo Tokyo and Eggdrop are listed on Level 1, and Jin Joo Korean Grill on Level 2.'],
                ['name' => 'Entertainment Mall', 'where' => 'Bay side of the mall', 'text' => 'Din Tai Fung, Kiwami and Watami on the lower level. Bulgogi Brothers, Tajimaya and Yakiniku Like upstairs.'],
                ['name' => 'North Wing', 'where' => 'Ground floor to Level 2', 'text' => 'Mostly Japanese: Tenya, Ippudo, Tsurumaru Udon x Tempura and Gyukatsu Kyoto Katsugyu.'],
                ['name' => 'SM By the Bay', 'where' => 'Seaside Boulevard', 'text' => 'Vikings, Four Seasons, GEN Korean BBQ House and Gilligan\'s, near the water.'],
            ],
            'links' => [
                'mall-of-asia-where-to-eat' => 'Where to eat in Mall of Asia: picks by budget and cuisine',
                'japanese-restaurant-in-mall-of-asia' => 'Japanese restaurants in Mall of Asia',
                'chinese-restaurant-in-mall-of-asia' => 'Chinese restaurants in Mall of Asia',
                'restaurant-in-bgc' => 'Best restaurants in BGC',
            ],
        ]],
    ],

    'restaurant-in-podium' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in The Podium?',
            'intro' => 'Restaurants in The Podium, in Ortigas Center, include Manam for Filipino food, Putien for Chinese, Wolfgang Steakhouse for steak and Wildflour for bread, pasta and brunch. SM Megamall is a short walk away if the mall is full.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'The Podium and nearby', 'text' => 'Manam in the mall. Gerry\'s Grill and Mesa are toward SM Megamall.'],
                ['name' => 'Chinese', 'where' => 'The Podium and nearby', 'text' => 'Putien, and Gloria Maris close by.'],
                ['name' => 'Steak and Western', 'where' => 'The Podium', 'text' => 'Wolfgang Steakhouse, Wildflour and Deli by Chele.'],
                ['name' => 'Coffee and dessert', 'where' => 'The Podium', 'text' => 'Café Breton, Elephant Grounds and Starbucks Reserve.'],
            ],
            'links' => ['restaurant-in-megamall' => 'Restaurants in SM Megamall', 'restaurant-in-estancia' => 'Restaurants in Estancia', 'restaurant-in-greenhills' => 'Restaurants in Greenhills'],
        ]],
    ],

    'restaurant-in-greenbelt' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Greenbelt?',
            'intro' => 'Restaurants in Greenbelt, Makati include Mesa in Greenbelt 5 and Sentro 1771 for Filipino food, Watami and Ginza Bairin for Japanese, and Casa Armas and Cirkulo for Spanish. The five Greenbelt buildings stand around a park, and Glorietta is next door.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'In and around Greenbelt', 'text' => 'Mesa, Sentro 1771, Lorenzo\'s Way and Bistro Pamana.'],
                ['name' => 'Japanese', 'where' => 'In and around Greenbelt', 'text' => 'Watami, Ginza Bairin, Sugi and Tsukiji.'],
                ['name' => 'Spanish and Italian', 'where' => 'In and around Greenbelt', 'text' => 'Casa Armas, Cirkulo and Italianni\'s.'],
                ['name' => 'Chinese and other Asian', 'where' => 'In and around Greenbelt', 'text' => 'Hap Chan, Mann Hann, Hawker Chan, Azuthai and New Bombay.'],
            ],
            'links' => ['restaurant-in-greenbelt-3' => 'Restaurants in Greenbelt 3', 'restaurant-in-greenbelt-5' => 'Restaurants in Greenbelt 5', 'restaurant-in-glorietta' => 'Restaurants in Glorietta', 'restaurant-in-makati' => 'Restaurants in Makati'],
        ]],
    ],

    'restaurant-in-glorietta' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Glorietta?',
            'intro' => 'Restaurants in Glorietta, Makati include Manam and Kuya J for Filipino food, Hokkaido Ramen Santouka and Genki Sushi for Japanese, Tim Ho Wan for dim sum and Outback for steak. Buffet 101 is mapped here for eat-all-you-can.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'In and around Glorietta', 'text' => 'Manam and Kuya J\'s.'],
                ['name' => 'Japanese', 'where' => 'In and around Glorietta', 'text' => 'Hokkaido Ramen Santouka, Genki Sushi, Ramen Kuroda and CoCo Ichibanya.'],
                ['name' => 'Chinese', 'where' => 'In and around Glorietta', 'text' => 'Tim Ho Wan, Modern China, Lugang Café, Jade Garden and Luk Yuen.'],
                ['name' => 'Steak and American', 'where' => 'In and around Glorietta', 'text' => 'Outback Steakhouse, La Cabrera, Tony Roma\'s and TGI Fridays.'],
            ],
            'links' => ['restaurant-in-greenbelt' => 'Restaurants in Greenbelt', 'japanese-restaurant-in-glorietta' => 'Japanese restaurants in Glorietta', 'restaurant-in-makati' => 'Restaurants in Makati'],
        ]],
    ],

    'restaurant-in-festival-mall' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Festival Mall?',
            'intro' => 'Restaurants in Festival Mall, Alabang include Max\'s and Kuya J for Filipino food, Botejyu and Yayoi for Japanese, and Italianni\'s and TGI Fridays for Western dishes. Toucan is the Brazilian barbecue buffet mapped here.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'In and around the mall', 'text' => 'Max\'s, Kuya J, Classic Savory, Giligan\'s and Fariñas Ilocos Empanada.'],
                ['name' => 'Japanese', 'where' => 'In and around the mall', 'text' => 'Botejyu, Yayoi, Tenya and Asahikawa Ramen Bangaichi.'],
                ['name' => 'Pizza, pasta and grills', 'where' => 'In and around the mall', 'text' => 'Italianni\'s, The Old Spaghetti House, Don Henrico\'s, TGI Fridays and The Racks.'],
                ['name' => 'Other Asian', 'where' => 'In and around the mall', 'text' => 'Phở Hòa, My Thai and Super Bowl of China.'],
            ],
            'links' => ['restaurant-in-atc' => 'Restaurants in Alabang Town Center', 'restaurant-in-alabang' => 'Restaurants in Alabang', 'restaurant-in-molito-alabang' => 'Restaurants in Molito'],
        ]],
    ],

    'restaurant-in-sm-aura' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'What to eat',
        'sections' => [[
            'eyebrow' => 'By craving',
            'heading' => 'What restaurants are in SM Aura?',
            'intro' => 'Restaurants in SM Aura, Taguig include Niu by Vikings for a buffet, Ramen Nagi for ramen, Teppanyaki Brothers for Japanese grill and Nanyang for Singapore-style food. The food court is the quick choice.',
            'items' => [
                ['name' => 'Buffet', 'where' => 'SM Aura', 'text' => 'Niu by Vikings, an eat-all-you-can buffet. Reserve for weekends.'],
                ['name' => 'Japanese', 'where' => 'In and around SM Aura', 'text' => 'Ramen Nagi and Teppanyaki Brothers.'],
                ['name' => 'Asian cafés', 'where' => 'SM Aura', 'text' => 'Nanyang, and Honolulu Café for Hong Kong-style dishes.'],
                ['name' => 'Quick meals', 'where' => 'SM Aura', 'text' => 'The mall\'s food court, good for a group that cannot agree.'],
            ],
            'links' => ['restaurant-in-bgc' => 'Best restaurants in BGC', 'restaurant-in-market-market' => 'Restaurants in Market! Market!', 'restaurant-in-uptown-mall' => 'Restaurants in Uptown Mall'],
        ]],
    ],

    'restaurant-in-trinoma' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'What to eat',
        'sections' => [[
            'eyebrow' => 'By craving',
            'heading' => 'What restaurants are in TriNoma?',
            'intro' => 'Restaurants in TriNoma, Quezon City include Abé for Filipino food, Phở Hòa for Vietnamese noodles, Astons for steaks, and TGI Fridays, Shakey\'s and Pizza Hut for a family meal. SM North EDSA is across the road with many more.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'TriNoma', 'text' => 'Abé, a sit-down restaurant for shared dishes.'],
                ['name' => 'Other Asian', 'where' => 'TriNoma', 'text' => 'Phở Hòa and Thai BBQ.'],
                ['name' => 'Steak, pizza and American', 'where' => 'TriNoma', 'text' => 'Astons, TGI Fridays, Shakey\'s and Pizza Hut.'],
                ['name' => 'Coffee and crepes', 'where' => 'TriNoma', 'text' => 'Café Breton on Level 4, La Creperie, Starbucks and The Coffee Bean.'],
            ],
            'links' => ['restaurant-in-sm-north' => 'Restaurants in SM North EDSA', 'restaurant-in-tomas-morato' => 'Restaurants in Tomas Morato', 'restaurant-in-qc' => 'Restaurants in Quezon City'],
        ]],
    ],

    'restaurant-in-uptown-mall' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Uptown Mall?',
            'intro' => 'Restaurants in Uptown Mall, BGC include Manam and Fely J\'s Kitchen for Filipino food, Ippudo for ramen, Din Tai Fung and Tim Ho Wan for Chinese, and Texas Roadhouse for steak. Denny\'s, at Uptown Parade, is listed as open 24 hours.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'In and around Uptown', 'text' => 'Manam, Fely J\'s Kitchen, Max\'s and Goto Believe!'],
                ['name' => 'Japanese', 'where' => 'In and around Uptown', 'text' => 'Ippudo, Kawa Ramen and Nikkei Robata.'],
                ['name' => 'Chinese', 'where' => 'In and around Uptown', 'text' => 'Din Tai Fung and Tim Ho Wan.'],
                ['name' => 'Western', 'where' => 'In and around Uptown', 'text' => 'Texas Roadhouse, Buffalo Wild Wings, Italianni\'s, Las Flores and Wildflour.'],
            ],
            'links' => ['restaurant-in-bgc' => 'Best restaurants in BGC', '24-hours-restaurant-in-bgc' => '24-hour restaurants in BGC', 'restaurant-in-mitsukoshi-mall' => 'Restaurants in Mitsukoshi BGC'],
        ]],
    ],

    'restaurant-in-tomas-morato' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Tomas Morato?',
            'intro' => 'Restaurants in Tomas Morato, Quezon City include Romulo Cafe and Bagoong Club for Filipino food, Yakimix for a buffet, Ramen Butcher and Kimono Ken for Japanese, and Chili\'s for American. Many are on the Scout side streets, not on the avenue itself.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'Tomas Morato and the Scout streets', 'text' => 'Romulo Cafe, Bagoong Club, Mesa and Myrna\'s Bulalo Haus.'],
                ['name' => 'Buffet', 'where' => 'Tomas Morato area', 'text' => 'Yakimix and Yakikai Buffet Restaurant.'],
                ['name' => 'Japanese', 'where' => 'Tomas Morato area', 'text' => 'Ramen Butcher, Ryu Ramen & Curry, Kimono Ken and Fuji Hana.'],
                ['name' => 'Seafood and Chinese', 'where' => 'Tomas Morato area', 'text' => 'The Red Crab, North Park and Oriental Palace.'],
            ],
            'links' => ['restaurant-in-qc' => 'Restaurants in Quezon City', 'buffet-restaurant-in-quezon-city' => 'Buffets in Quezon City', 'restaurant-in-trinoma' => 'Restaurants in TriNoma', 'restaurant-in-eastwood' => 'Restaurants in Eastwood'],
        ]],
    ],

    'restaurant-in-tagaytay' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'What to eat',
        'sections' => [[
            'eyebrow' => 'By craving',
            'heading' => 'What restaurants are in Tagaytay?',
            'intro' => 'Restaurants in Tagaytay are known first for bulalo, the beef shank soup: Diner\'s, Green ATS, Tagaytay Bulaluhan and Bulalo Capital all serve it. For a longer meal there is The Grill by Antonio\'s, and for Filipino dishes Dencio\'s or Taaleña.',
            'items' => [
                ['name' => 'Bulalo', 'where' => 'Along and near the ridge road', 'text' => 'Diner\'s Original Bulalo, Green ATS Bulalohan, Tagaytay Bulaluhan and Bulalo Capital.'],
                ['name' => 'Filipino', 'where' => 'Tagaytay City', 'text' => 'Dencio\'s, Gerry\'s Grill, Taaleña and Charito.'],
                ['name' => 'Grills and Western', 'where' => 'Tagaytay City', 'text' => 'The Grill by Antonio\'s, Carlos Pizza, Memory Lane Country Diner and Napa at Crosswinds.'],
            ],
            'outro' => 'Weekends and holidays are busy. Come early for lunch, and ask for a table on the Taal side if you want the view.',
            'links' => ['where-to-eat-bulalo-in-tagaytay' => 'Where to eat bulalo in Tagaytay', 'restaurant-in-tagaytay-with-view' => 'Tagaytay restaurants with a view', 'buffet-restaurant-in-tagaytay' => 'Buffets in Tagaytay', 'where-to-eat-breakfast-in-tagaytay' => 'Breakfast in Tagaytay'],
        ]],
    ],

    'restaurant-in-makati' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By area',
        'sections' => [[
            'eyebrow' => 'By area',
            'heading' => 'Where should you eat in Makati?',
            'intro' => 'Restaurants in Makati are in four main areas. Greenbelt and Glorietta, in Ayala Center, have the most choice under one roof. Rockwell is calmer. Makati Avenue and Poblacion are the places for Korean food, bars and late dinners.',
            'items' => [
                ['name' => 'Greenbelt', 'where' => 'Ayala Center', 'text' => 'Mesa and Sentro 1771 for Filipino, Watami for Japanese, Casa Armas for Spanish.'],
                ['name' => 'Glorietta', 'where' => 'Ayala Center', 'text' => 'Manam, Hokkaido Ramen Santouka, Tim Ho Wan and Outback Steakhouse.'],
                ['name' => 'Rockwell', 'where' => 'Power Plant Mall and around', 'text' => 'Sarsá and Grace Park for Filipino food, Din Tai Fung for Chinese, Wildflour for brunch.'],
                ['name' => 'Makati Avenue and Poblacion', 'where' => 'North of the business district', 'text' => 'Korea Garden and Dong Won for Korean food, with North Park and Hap Chan for Chinese.'],
            ],
            'links' => [
                'restaurant-in-greenbelt' => 'Restaurants in Greenbelt', 'restaurant-in-glorietta' => 'Restaurants in Glorietta', 'restaurant-in-rockwell' => 'Restaurants in Rockwell',
                'fine-dining-restaurant-in-makati' => 'Fine dining in Makati', 'italian-restaurant-in-makati' => 'Italian restaurants in Makati', 'restaurant-in-bgc' => 'Best restaurants in BGC',
            ],
        ]],
    ],

    'restaurant-in-greenhills' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Greenhills?',
            'intro' => 'Restaurants in Greenhills, San Juan include Manam, Mesa and Locavore for Filipino food, Kimpura and Hokkaido Ramen Santouka for Japanese, Lugang Café for Chinese, and Gringo and Cibo for Western dishes. Most are in or beside Greenhills Mall.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'In and around Greenhills Mall', 'text' => 'Manam, Mesa, Locavore, Classic Savory and Razon\'s of Guagua.'],
                ['name' => 'Japanese', 'where' => 'In and around Greenhills Mall', 'text' => 'Kimpura, Hokkaido Ramen Santouka, Yayoi, Sen-ryo and Kimono Ken.'],
                ['name' => 'Chinese and Vietnamese', 'where' => 'In and around Greenhills Mall', 'text' => 'Lugang Café, Chow Dynasty and Phở Hòa.'],
                ['name' => 'Seafood and Western', 'where' => 'In and around Greenhills Mall', 'text' => 'Blue Posts Boiling Crabs and Shrimps, Gringo, Cibo and House of Lasagna.'],
            ],
            'links' => ['restaurant-in-greenhills-shopping-center' => 'Restaurants in Greenhills Shopping Center', 'restaurant-in-megamall' => 'Restaurants in SM Megamall', 'restaurant-in-podium' => 'Restaurants in The Podium'],
        ]],
    ],

    'restaurant-in-rockwell' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Rockwell?',
            'intro' => 'Restaurants in Rockwell, Makati include Sarsá, Hapag and Grace Park for Filipino food, Din Tai Fung for Chinese, Ramen Ron and Mitsuyado for Japanese, and Wildflour for brunch. They are inside Power Plant Mall and in the towers around it.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'Rockwell Center', 'text' => 'Sarsá, Hapag, Grace Park and Dencio\'s.'],
                ['name' => 'Japanese', 'where' => 'Rockwell Center', 'text' => 'Ramen Ron, Mitsuyado Izakaya, Sushi Nori and CoCo Ichibanya.'],
                ['name' => 'Chinese', 'where' => 'Rockwell Center', 'text' => 'Din Tai Fung and Mongkok.'],
                ['name' => 'Western', 'where' => 'Rockwell Center', 'text' => 'Wildflour, Apartment 1B, Rambla for Spanish and Feta for Mediterranean.'],
            ],
            'outro' => 'The Grid, a food hall in the mall, is the easy answer when a group wants different things.',
            'links' => ['restaurant-in-makati' => 'Restaurants in Makati', 'restaurant-in-powerplant-mall' => 'Restaurants in Power Plant Mall', 'restaurant-in-greenbelt' => 'Restaurants in Greenbelt'],
        ]],
    ],

    'restaurant-in-eastwood' => [
        'changed' => '2026-12-23',
        'source' => $mapped,
        'nav' => 'By cuisine',
        'sections' => [[
            'eyebrow' => 'By cuisine',
            'heading' => 'What restaurants are in Eastwood?',
            'intro' => 'Restaurants in Eastwood City, Quezon City include Gerry\'s and Sisig Society for Filipino food, The Red Crab and Blackbeard\'s for seafood, Ramen Nagi for Japanese, Seoul Barbecue for Korean, and Denny\'s for an American breakfast.',
            'items' => [
                ['name' => 'Filipino', 'where' => 'Eastwood City', 'text' => 'Gerry\'s, Sisig Society and Max\'s.'],
                ['name' => 'Seafood', 'where' => 'Eastwood City', 'text' => 'The Red Crab and Blackbeard\'s Seafood Island.'],
                ['name' => 'Japanese and Korean', 'where' => 'Eastwood City', 'text' => 'Ramen Nagi, Sandaime, Seoul Barbecue and BBQ Chicken & Beer.'],
                ['name' => 'American', 'where' => 'Eastwood City', 'text' => 'Denny\'s, 8 Cuts, Chuck\'s Deli and Early Bird Breakfast Club.'],
            ],
            'links' => ['restaurant-in-eastwood-mall' => 'Restaurants in Eastwood Mall', 'restaurant-in-tomas-morato' => 'Restaurants in Tomas Morato', 'restaurant-in-qc' => 'Restaurants in Quezon City'],
        ]],
    ],

    'airbnb-in-manila' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Best areas',
        'link_label' => 'Best areas to book an Airbnb in Manila',
        'link_from' => ['resort-in-manila', 'restaurant-in-manila', 'best-restaurant-in-manila', 'where-to-eat-in-manila', 'restaurant-in-malate-manila',
            'tourist-spots-in-metro-manila', 'tourist-spots-in-manila-metro-manila', 'tourist-spots-in-makati-metro-manila',
            'tourist-spots-in-taguig-metro-manila', 'tourist-spots-in-pasay-metro-manila', 'tourist-spots-in-quezon-city-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'Where to book',
                'heading' => 'Best Areas to Book an Airbnb in Manila',
                'intro' => 'For a first trip, book an Airbnb in Makati or BGC, where restaurants and malls are close by. Pick Ermita or Malate for the old city and Manila Bay, Pasay for the airport and Mall of Asia, and Quezon City for food and visits in the north.',
                'items' => [
                    ['name' => 'Makati', 'where' => 'Business district', 'text' => 'The usual choice for a first visit, with malls, restaurants and many condo towers around Ayala Avenue. It costs more than the older parts of Manila.'],
                    ['name' => 'Poblacion', 'where' => 'Makati', 'text' => 'The bar and café quarter of Makati, good for nightlife and smaller budgets. Streets can be loud at night, so ask which side the unit faces.'],
                    ['name' => 'BGC', 'where' => 'Taguig', 'text' => 'A modern district with wide sidewalks where you can walk to dinner. It suits families and work trips, but the old city is a longer ride away.'],
                    ['name' => 'Ermita and Malate', 'where' => 'City of Manila', 'text' => 'Closest to Rizal Park, the National Museum, Intramuros and Manila Bay. Blocks differ a lot here, so read recent reviews and take a ride home late at night.'],
                    ['name' => 'Pasay and the Bay Area', 'where' => 'Pasay', 'text' => 'Handy for an early flight, a concert or a day at Mall of Asia. Check which airport terminal you use, because they are not side by side.'],
                    ['name' => 'Quezon City', 'where' => 'North Metro Manila', 'text' => 'Good for food streets, universities and family visits in the north. Allow about an hour or more to reach Malate, longer in traffic.'],
                ],
                'outro' => 'Before you pay, ask the host if the building allows short stays, what the guest needs to show at the lobby, and whether parking is included.',
            ],
        ],
    ],

    'tourist-spots-in-rosario-batangas' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'How to get there',
        'replaces_getting' => true,
        'link_label' => 'Rosario, Batangas: what to see and how to get there',
        'link_from' => ['tourist-spots-in-batangas', 'tourist-spots-in-padre-garcia-batangas', 'tourist-spots-in-san-juan-batangas', 'tourist-spots-in-lipa-city-batangas',
            'tourist-spots-in-ibaan-batangas', 'tourist-spots-in-taysan-batangas', 'tourist-spots-in-lobo-batangas', 'tourist-spots-in-batangas-city-batangas'],
        'facts_heading' => 'Quick Facts About Rosario',
        'facts' => [
            'Province' => 'Batangas, in the east of the province',
            'Known as' => 'Rice Granary of Batangas',
            'Population' => '131,365 (2024 census)',
            'Barangays' => '48',
            'Town festival' => 'Sinukmani Festival, June 9',
            'Patronal feast' => 'October 7, Our Lady of the Most Holy Rosary',
        ],
        'sections' => [
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How to Get to Rosario, Batangas',
                'intro' => 'Rosario, Batangas is about 128 km from Manila and 23 km from Batangas City, on the road from Lipa to San Juan. The bus from Manila takes about 3 hours. By car, take SLEX and the STAR Tollway, then exit at Ibaan or Lipa.',
                'items' => [
                    ['name' => 'By bus from Manila', 'where' => 'About 3 hours', 'text' => 'Take an ALPS bus between Manila and San Juan, Batangas. It passes along Gualberto Avenue in Rosario, so tell the conductor you are getting off there.'],
                    ['name' => 'By car from Manila', 'where' => 'SLEX and STAR Tollway', 'text' => 'Leave the STAR Tollway at the Ibaan exit and follow the road through Ibaan to Rosario. You can also use the Lipa exit and drive through Padre Garcia.'],
                    ['name' => 'By jeepney from Lipa or Batangas City', 'where' => 'Under an hour', 'text' => 'Jeepneys run regularly between Rosario and both cities. In town, tricycles are the usual way around and to Tombol Hill.'],
                ],
            ],
        ],
    ],

    'tourist-spots-in-lian-batangas' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'About Lian',
        'link_label' => 'Lian, Batangas: Matabungkay Beach and the town',
        'link_from' => ['tourist-spots-in-batangas', 'tourist-spots-in-nasugbu-batangas', 'tourist-spots-in-tuy-batangas', 'tourist-spots-in-balayan-batangas',
            'resort-in-nasugbu', 'resort-in-nasugbu-batangas', 'resort-in-calatagan', 'resort-in-calatagan-batangas'],
        'facts_heading' => 'Quick Facts About Lian, Batangas',
        'facts' => [
            'Province' => 'Batangas, on the west coast',
            'Known for' => 'Matabungkay Beach and its bamboo rafts',
            'Population' => '56,788 (2024 census)',
            'Barangays' => '19',
            'Festival' => 'Balsa Festival, May',
            'Town fiesta' => 'June 24, Saint John the Baptist',
        ],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Lian, Batangas and what is it known for?',
                'intro' => 'Lian, Batangas is a coastal town between Nasugbu and Calatagan, about 100 km from Manila or 2 to 3 hours by road. It is known for Matabungkay Beach, where you can rent a balsa, a floating bamboo raft with a shaded table and a grill.',
                'table' => [
                    'head' => ['Beach in Lian', 'Where', 'Good for'],
                    'rows' => [
                        ['Matabungkay Beach', 'Barangay Matabungkay', 'Families, raft rides and shallow water'],
                        ['Matuod Beach', 'Sitio Matuod, Barangay Binubusan', 'A quieter stay or camping'],
                        ['San Diego Beach', 'Barangay San Diego, near the town center', 'Long walks, close to the church and market'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-nasugbu-batangas' => 'Tourist spots in Nasugbu, the next town north',
                    'resort-in-nasugbu' => 'Resorts in Nasugbu',
                    'resort-in-calatagan' => 'Resorts in Calatagan',
                    'tourist-spots-in-batangas' => 'Tourist spots in Batangas',
                ],
            ],
        ],
        'faq' => [
            'What is Lian, Batangas known for?' => 'Matabungkay Beach and its balsa, the floating bamboo rafts you can rent for a day of swimming and grilling. The Balsa Festival in May celebrates them.',
            'How far is Lian, Batangas from Manila?' => 'About 100 km, or 2 to 3 hours by bus or car depending on traffic.',
        ],
    ],

    'beach-resort-in-pangasinan-white-sand' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'White sand beaches',
        'sections' => [
            [
                'eyebrow' => 'Where the white sand is',
                'heading' => 'Which Pangasinan beach resorts have white sand?',
                'intro' => 'For white sand in Pangasinan, look in the west of the province: Patar Beach in Bolinao, Tondol Beach in Anda and Tambobong Beach in Dasol. Lingayen Beach, in front of the capitol, has fine gray sand. These three resorts are in the white sand towns and are not in the list below.',
                'items' => [
                    ['name' => 'Birdland Beach Club', 'where' => 'Bolinao', 'text' => 'On its own stretch of beach, with gardens and two outdoor pools.', 'map' => 'Birdland Beach Club, Bolinao, Pangasinan'],
                    ['name' => 'Kaihana Resort', 'where' => 'Tondol, Anda', 'text' => 'One of several resorts at Tondol, where the water stays shallow far out at low tide.', 'map' => 'Kaihana Resort, Tondol, Anda, Pangasinan'],
                    ['name' => 'Tambobong White Beach Resort', 'where' => 'Tambobong, Dasol', 'text' => 'A small resort named after the beach it stands on.', 'map' => 'Tambobong White Beach Resort, Dasol, Pangasinan'],
                ],
                'outro' => 'Message the resort before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'Where can I find white sand beaches in Pangasinan?' => 'In the western towns: Patar Beach in Bolinao, Tondol Beach in Anda and Tambobong Beach in Dasol.',
            'Is Lingayen Beach white sand?' => 'No. Lingayen Beach has fine gray sand. For white sand, go west to Bolinao, Anda or Dasol.',
            'Which white sand beach in Pangasinan is good for children?' => 'Tondol Beach in Anda is known for shallow water, ankle deep at low tide. Watch the tide and stay with children in the water.',
        ],
    ],

    'beach-resort-in-lingayen-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Lingayen Beach',
        'sections' => [
            [
                'eyebrow' => 'Staying by the beach',
                'heading' => 'Where can you stay near Lingayen Beach?',
                'intro' => 'Beach resorts in Lingayen, Pangasinan are on or near the long gray sand beach in front of the provincial capitol. El Puerto Marina Resort and Capitol Resort Hotel are both in the list below. These two are also listed in Lingayen, and a third is a short drive inland in Bugallon.',
                'items' => [
                    ['name' => 'The Blessed Purple Bamboo Beach Resort', 'where' => 'Lingayen', 'text' => 'A beach resort listed in Lingayen on booking sites. Ask how far the room is from the sand.', 'map' => 'The Blessed Purple Bamboo Beach Resort, Lingayen, Pangasinan'],
                    ['name' => 'Sun of a Beach', 'where' => 'Lingayen, near Binmaley Beach', 'text' => 'A beach stay on the Binmaley side of town, a short walk from Binmaley Beach.', 'map' => 'Sun of a Beach, Lingayen, Pangasinan'],
                    ['name' => 'River Palm Hotel and Resort', 'where' => 'Bañaga, Bugallon', 'text' => 'Often shown in Lingayen searches, but its address is in the next town. Choose it if you have a car.', 'map' => 'River Palm Hotel and Resort, Bugallon, Pangasinan'],
                ],
                'outro' => 'Message the place before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'What color is the sand at Lingayen Beach?' => 'Gray and fine. The white sand beaches of Pangasinan are farther west, in Bolinao, Anda and Dasol.',
            'What is there to see near Lingayen Beach?' => 'The Pangasinan Provincial Capitol faces the beach, and the Veterans Memorial Park, a World War II memorial, is beside it.',
        ],
    ],

    'best-resort-in-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'How to choose',
        'sections' => [
            [
                'eyebrow' => 'How to choose',
                'heading' => 'Which resort in Pangasinan is best for your trip?',
                'intro' => 'The best resort in Pangasinan depends on what you want to do. Stay in Bolinao, Anda or Dasol for white sand, in Alaminos City for the Hundred Islands, and in San Fabian or Lingayen for the gulf side. These three resorts are not in the list below.',
                'items' => [
                    ['name' => 'Birdland Beach Club', 'where' => 'Bolinao', 'text' => 'For a beach and pool stay: its own stretch of beach, gardens and two outdoor pools.', 'map' => 'Birdland Beach Club, Bolinao, Pangasinan'],
                    ['name' => 'Kaihana Resort', 'where' => 'Tondol, Anda', 'text' => 'For shallow water: it is at Tondol Beach, where the sea is ankle deep at low tide.', 'map' => 'Kaihana Resort, Tondol, Anda, Pangasinan'],
                    ['name' => 'Kabaleyan Cove Resort', 'where' => 'San Carlos City', 'text' => 'For a resort stay away from the beach towns, in the middle of the province.', 'map' => 'Kabaleyan Cove Resort, San Carlos City, Pangasinan'],
                ],
                'outro' => 'Message the resort before you travel to confirm that it is open and has a room.',
            ],
        ],
        'faq' => [
            'Where should I stay in Pangasinan for the Hundred Islands?' => 'Alaminos City. Several hotels are in Barangay Bued, on the side of the city near the island boats.',
            'Which part of Pangasinan has the best beaches for a resort stay?' => 'For white sand, the west: Bolinao, Anda and Dasol. The beach at Lingayen is long and gray.',
        ],
    ],

    'restaurant-in-vermosa' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Inside the mall',
        'sections' => [
            [
                'eyebrow' => 'Finding your way',
                'heading' => 'Where are the restaurants in Ayala Malls Vermosa?',
                'intro' => 'Most restaurants in Vermosa are inside Ayala Malls Vermosa on Daang Hari Road in Imus, Cavite. The mall is a group of buildings, so it helps to know the letter before you park. These are the buildings the restaurants give as their address.',
                'items' => [
                    ['name' => 'Texas Roadhouse, Denny\'s and Modern Shang', 'where' => 'Building E, ground floor', 'text' => 'Steaks and ribs, an American diner and Chinese dishes, all run by the Bistro Group.', 'map' => 'Texas Roadhouse, Ayala Malls Vermosa, Imus'],
                    ['name' => 'Mesa', 'where' => 'Building B', 'text' => 'Filipino food, with seats indoors and outside.', 'map' => 'Mesa, Ayala Malls Vermosa, Imus'],
                    ['name' => 'Siklab+', 'where' => 'Building D, ground floor', 'text' => 'A sit-down restaurant, also listed on OpenTable.', 'map' => 'Siklab, Ayala Malls Vermosa, Imus'],
                    ['name' => 'The Morning After', 'where' => 'Central Park', 'text' => 'A café on the park side of the mall.', 'map' => 'The Morning After, Ayala Malls Vermosa, Imus'],
                ],
                'outro' => 'Tenants move, so check the restaurant\'s own page before a long drive.',
            ],
        ],
        'faq' => [
            'How do I get to Ayala Malls Vermosa?' => 'By car, take the Muntinlupa-Cavite Expressway (MCX) to Daang Hari Road. Buses also run between Vermosa and One Ayala in Makati. Check the current schedule before you go.',
            'Is Vermosa in Cavite?' => 'Yes. Ayala Malls Vermosa is on Daang Hari Road in Imus, Cavite.',
        ],
    ],

    '24-hours-restaurant-in-bgc' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Open 24 hours',
        'sections' => [
            [
                'eyebrow' => 'Open all night',
                'heading' => 'Which restaurants in BGC are open 24 hours?',
                'intro' => 'The restaurants in BGC listed as open 24 hours are Denny\'s, at Uptown Parade and at One Maridien, and Tang Korean Restaurant at W City Center. Recovery Food, long the late-night choice here, announced in November 2026 that its last branch was closing.',
                'items' => [
                    ['name' => 'Denny\'s Uptown Parade', 'where' => '9th Avenue corner 38th Street', 'text' => 'An American diner on the ground floor, with breakfast plates at any hour.', 'map' => 'Denny\'s Uptown Parade, BGC, Taguig'],
                    ['name' => 'Denny\'s One Maridien', 'where' => 'High Street South, 9th Avenue', 'text' => 'The second Denny\'s in BGC, on the ground floor of the One Maridien tower.', 'map' => 'Denny\'s One Maridien, BGC, Taguig'],
                    ['name' => 'Tang Korean Restaurant', 'where' => 'W City Center, 7th Avenue corner 30th Street', 'text' => 'Korean food on the ground floor, for a hot meal after midnight.', 'map' => 'Tang Korean Restaurant, W City Center, BGC, Taguig'],
                ],
                'outro' => 'Hours change, most of all on holidays. Call the branch before you go late at night. The longer list below covers all of BGC, not only places open 24 hours.',
            ],
        ],
        'faq' => [
            'Is Denny\'s in BGC open 24 hours?' => 'Yes, both BGC branches, at Uptown Parade and at One Maridien, are listed as open 24 hours. Holiday hours can differ, so call first.',
            'Is Recovery Food in BGC still open?' => 'It announced the closing of its last branch, at BGC Crossroads, in November 2026.',
            'Is there a 24-hour Korean restaurant in BGC?' => 'Tang Korean Restaurant at W City Center, 7th Avenue corner 30th Street, is listed as open 24 hours.',
        ],
    ],
];
