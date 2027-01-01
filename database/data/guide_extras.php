<?php
// Extra sections for keyword guides whose text lives in the database, read by App\Support\GuideExtras and shown
// near the top of the page by partials/guide-extras. Key: the page slug.
// 'changed': the day the entry was written, for the sitemap's lastmod and the page's "Updated" date. Set it by hand
// when you edit an entry. 'checked': the month the facts were checked, shown on the page.
// 'sections': heading, intro, items (name, where, text, optional map search), outro. 'facts': label => value.
// 'faq': question => answer, added to the page's own FAQ (and its FAQPage data).
// 'facts_first': the facts box stands above the sections.
// 'replaces_getting': the entry holds the directions, so the lower "How to get to" text is left out (the map stays).
// 'link_label' + 'link_from': the guides that link to this page in their "More of ..." band.
// A section may also have 'table' (head, rows; the first cell names the row) and 'links' (guide slug => link text,
// only published guides are shown). 'source': a line under the sections, with or instead of 'checked'.
// 'photos' of a section (src, alt, credit, credit_url): the first one the page's hero does not show stands under the intro.
// A table with 'numbered' => true counts its rows (1, 2, 3): a count, not a ranking.
// 'spots' (spot name => [entrance fee, how to get there]), with 'spots_heading' and 'spots_intro': a table above the
// sections, and the two lines in the card of each spot. Name each spot as its card does.
// 'lede': the page's answer in a line or two, shown under its heading instead of the stored intro line.
// 'instead' (text, slug, label): one line above the sections for readers who want a place of the same name.
// No prices, no ratings, no ranking. Name only places a source lists.
$mapped = 'Restaurant names are from OpenStreetMap, as mapped in and around the area. Check that a place is open before you go.';

return [
    // ---- main food guides ----
    'restaurant-in-bgc' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => 'Tenants and hours change, so call before you go.',
        'nav' => 'Ten to try',
        'link_label' => 'Best restaurants in BGC, by area and cuisine',
        'link_from' => ['24-hours-restaurant-in-bgc', 'japanese-restaurant-in-bgc', 'chinese-restaurant-in-bgc', 'italian-restaurant-in-bgc',
            'restaurant-in-bgc-high-street', 'restaurant-in-uptown-mall', 'restaurant-in-sm-aura', 'tourist-spots-in-taguig-metro-manila',
            'filipino-restaurant-in-mall-of-asia'],
        'sections' => [
            [
                'eyebrow' => 'Top 10 to start with',
                'heading' => 'What is the best restaurant in BGC?',
                'intro' => 'The best restaurant in BGC depends on what you want to eat. For Filipino food, try Manam, Locavore or Lore. For Chinese, Canton Road. For steak, Smith & Wollensky. For a hotel buffet, High Street Cafe. These ten are a starting list in no order, each with its address, and the usual hours where we found them.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Address in BGC, Taguig', 'Usual hours'],
                    'numbered' => true,
                    'rows' => [
                        ['Manam', 'Filipino', 'Net Park (now Seven/NEO), 4th Avenue', 'Ask the restaurant'],
                        ['Locavore', 'Filipino', 'Forbes Town Center, Burgos Circle', 'From 10 am on weekdays. Guides differ on closing time.'],
                        ['Lore by Chef Tatung', 'Filipino', '3rd floor, One Bonifacio High Street Mall', 'Daily, 11 am to 10 pm'],
                        ['TARA! Filipino Diner', 'Filipino', 'Avida Towers Turf, 9th Avenue corner Lane S', 'Ask the restaurant'],
                        ['Canton Road', 'Chinese', 'Shangri-La The Fort, 30th Street corner 5th Avenue', 'Daily, 11:30 am to 2:30 pm and 5 to 10:30 pm'],
                        ['High Street Cafe', 'Hotel buffet', 'Lobby level, Shangri-La The Fort, 30th Street corner 5th Avenue', 'Lunch 11:30 am to 2:30 pm on weekdays, 12 to 3 pm on weekends'],
                        ['Smith & Wollensky', 'Steak', '2nd floor, The Finance Centre, 26th Street corner 9th Avenue', 'Ask the restaurant'],
                        ['Bistrot Le Coucou', 'French', '2nd floor, One Bonifacio High Street Mall', 'Monday to Thursday 12 to 10 pm, Friday and Saturday 11:30 am to 11 pm, Sunday 11:30 am to 10 pm'],
                        ['El Born', 'Spanish (Catalan)', '2nd floor, Mitsukoshi BGC, 8th Avenue corner 36th Street', 'Daily, 11 am to 10 pm'],
                        ['Denny\'s', 'American diner', 'Uptown Parade, 9th Avenue corner 38th Street', 'Open 24 hours'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Filipino food',
                'heading' => 'Filipino Restaurants in BGC, Taguig',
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
                'eyebrow' => 'Japanese food',
                'heading' => 'Japanese Restaurants in BGC, Taguig',
                'intro' => 'For a Japanese restaurant in BGC, go to Ramen Nagi or Ippudo for ramen, Marugame Udon or Yayoi for a cheaper meal, and Iai or Inagiku for a special dinner. The list is in no order. We found hours for Iai only, so ask the others before you go.',
                'table' => [
                    'head' => ['Japanese restaurant', 'Known for', 'Where in BGC, Taguig', 'Type'],
                    'rows' => [
                        ['Ramen Nagi', 'Ramen', 'One Bonifacio High Street Mall, 2nd floor', 'Casual'],
                        ['Ippudo', 'Hakata-style ramen', 'Uptown Mall, upper ground floor, 9th Avenue', 'Casual'],
                        ['Marugame Udon', 'Udon and tempura', 'Bonifacio High Street, Building B7', 'Budget'],
                        ['Yayoi', 'Teishoku set meals', 'One Bonifacio High Street Mall, 2nd floor', 'Budget'],
                        ['Inagiku', 'Formal dining, wagyu teppanyaki', 'Shangri-La The Fort, 30th Street corner 5th Avenue', 'Fine dining'],
                        ['Iai', 'Sushi and omakase', 'The Montane, 8th Avenue corner 35th Street. Dinner, Wednesday to Sunday.', 'Fine dining'],
                    ],
                ],
                'links' => ['japanese-restaurant-in-bgc' => 'All 13 Japanese restaurants in BGC, by area'],
            ],
            [
                'eyebrow' => 'Chinese food',
                'heading' => 'Chinese Restaurants in BGC, Taguig',
                'intro' => 'For Chinese food in BGC, choose Canton Road or No. 8 China House for a hotel dining room, and Din Tai Fung or Tim Ho Wan for dumplings and dim sum. The list is in no order.',
                'table' => [
                    'head' => ['Chinese restaurant', 'Known for', 'Where in BGC, Taguig', 'Usual hours'],
                    'rows' => [
                        ['Canton Road', 'Formal Cantonese meals', 'Shangri-La The Fort, 30th Street corner 5th Avenue', 'Daily, 11:30 am to 2:30 pm and 5 to 10:30 pm'],
                        ['No. 8 China House', 'Chinese dining in a hotel', 'Grand Hyatt Manila, 8th Avenue corner 35th Street', 'Listed as 11:30 am to 2:30 pm and 5:30 to 10 pm'],
                        ['Din Tai Fung', 'Soup dumplings', 'High Street Central, lower ground floor', 'Ask the restaurant'],
                        ['Tim Ho Wan', 'Dim sum', 'In and around Uptown Mall', 'Ask the restaurant'],
                    ],
                ],
                'links' => ['chinese-restaurant-in-bgc' => 'Chinese restaurants in BGC'],
            ],
            [
                'eyebrow' => 'Italian food',
                'heading' => 'Italian Restaurants in BGC, Taguig',
                'intro' => 'Three Italian restaurants in BGC are close together at Uptown: Italianni\'s and Parmigiano in Uptown Mall, and Al Dente in Uptown Parade. The list is in no order.',
                'table' => [
                    'head' => ['Italian restaurant', 'Where in BGC, Taguig', 'Listed hours'],
                    'rows' => [
                        ['Italianni\'s', 'Uptown Mall, 3rd floor', 'Monday to Saturday 10 am to 11 pm, Sunday until 10 pm'],
                        ['Parmigiano', 'Uptown Mall, ground floor', 'Sunday to Thursday 11 am to 10 pm, Friday and Saturday until 11 pm'],
                        ['Al Dente', 'Uptown Parade, 9th Avenue', 'Tuesday to Sunday from 11:30 am, closed on Monday'],
                    ],
                ],
                'links' => ['italian-restaurant-in-bgc' => 'Italian restaurants in BGC'],
            ],
            [
                'eyebrow' => 'By area',
                'heading' => 'Restaurants in BGC High Street and Nearby',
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
        'changed' => '2026-12-31',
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
                'outro' => 'Bonifacio High Street is listed as open from 11 am to 9 pm Sunday to Thursday, and until 11 pm on Friday and Saturday. Lore opens daily from 11 am to 10 pm. Bistrot Le Coucou opens at 12 pm Monday to Thursday and at 11:30 am Friday to Sunday. Some restaurants stay open later than the shops, so ask when you book.',
            ],
            [
                'eyebrow' => 'Filipino food',
                'heading' => 'Where can you eat Filipino food in BGC High Street?',
                'intro' => 'For Filipino food in BGC High Street, choose Manam for comfort food to share or Lore by Chef Tatung for a longer dinner. Abé, for Kapampangan dishes, is nearby at Serendra.',
                'table' => [
                    'head' => ['Filipino restaurant', 'Style', 'Where'],
                    'rows' => [
                        ['Manam', 'Comfort food, classic and with a twist', 'Bonifacio High Street, Building B7 (one listing says B8)'],
                        ['Lore by Chef Tatung', 'Contemporary Filipino', 'One Bonifacio High Street Mall, 3rd floor'],
                        ['Abé', 'Kapampangan and Filipino classics', 'Serendra'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Finding your way',
                'heading' => 'Which restaurants are on each block of High Street?',
                'intro' => 'Bonifacio High Street is about 1 kilometer long and made for walking. Start at the end nearest to the restaurant you want, because the numbered avenues cross it.',
                'table' => [
                    'head' => ['Part of High Street', 'Restaurants to look for'],
                    'rows' => [
                        ['One Bonifacio High Street Mall, 5th Avenue end', 'Lore, Bistrot Le Coucou, Nikkei Nama Bar and Wolfgang\'s'],
                        ['High Street Central, around 7th Avenue', 'Din Tai Fung (C1), Burnt Bean (C2), Single Origin (C3), Ooma and The Alley by Vikings'],
                        ['The open-air blocks, B buildings', 'Manam and Marugame Udon'],
                        ['High Street South, 9th Avenue', 'Denny\'s at One Maridien'],
                    ],
                ],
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
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How do you get to BGC High Street?',
                'intro' => 'Take the MRT-3 to Ayala station, then walk to the BGC Bus terminal at EDSA corner Ayala Avenue and ride a bus into BGC. Routes and hours change, so ask at the terminal which bus stops nearest to High Street. By car or taxi, use One Bonifacio High Street Mall, 5th Avenue corner 28th Street, as your drop-off.',
            ],
        ],
        'faq' => [
            'Is there a Filipino restaurant in BGC High Street?' => 'Yes. Manam is in the open-air part of High Street and Lore by Chef Tatung is on the 3rd floor of One Bonifacio High Street Mall. Abé, for Kapampangan dishes, is nearby at Serendra.',
            'Is there a buffet in BGC High Street?' => 'The Alley by Vikings is listed on the upper ground floor of Bonifacio High Street Central. Call to check the day\'s hours and to reserve.',
            'What time does BGC High Street open?' => 'Bonifacio High Street is listed as open from 11 am to 9 pm Sunday to Thursday, and from 11 am to 11 pm on Friday and Saturday. Each restaurant sets its own hours.',
        ],
    ],

    'japanese-restaurant-in-megamall' => [
        'changed' => '2026-12-31',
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
                'intro' => 'For a Japanese restaurant in Megamall, go to the 3rd floor first: nine of these thirteen are there. Choose Ippudo or Ramen Nagi for ramen, Mo-Mo-Paradise for hotpot, Hikiniku to Come for hamburg steak and Marugame for udon. Yabu, for katsu, and Genki Sushi are one floor down.',
                'table' => [
                    'head' => ['Restaurant', 'Where in SM Megamall', 'Known for', 'Listed hours'],
                    'rows' => [
                        ['Ippudo', 'Mega Fashion Hall, 3rd floor', 'Hakata-style ramen', 'Ask the restaurant'],
                        ['Mo-Mo-Paradise', 'Mega Fashion Hall, 3rd floor', 'All-you-can-eat shabu-shabu and sukiyaki', 'Ask the restaurant'],
                        ['Hikiniku to Come', 'Mega Fashion Hall, 3rd floor', 'Hamburg steak with rice', 'Ask the restaurant'],
                        ['Dohtonbori', 'Mega Fashion Hall, 3rd floor', 'Okonomiyaki', 'Ask the restaurant'],
                        ['Botejyu', 'The Atrium, 3rd floor', 'Okonomiyaki and okosoba', '10 am to 10 pm'],
                        ['Yabu', 'The Atrium, 2nd floor', 'Katsu', '10 am to 10 pm'],
                        ['Genki Sushi', 'The Atrium, 2nd floor', 'Sushi', '10 am to 10 pm'],
                        ['Ramen Nagi', 'Building A, 3rd floor', 'Ramen', '10 am to 10 pm'],
                        ['Marugame Udon', 'Building A, 3rd floor', 'Udon and tempura', '10 am to 10 pm'],
                        ['Komoro Soba', 'Building A, ground floor area', 'Soba, from a Tokyo chain', '10 am to 10 pm'],
                        ['Tokyo Tokyo', 'Building A, lower ground floor', 'Quick Japanese meals', 'Ask the restaurant'],
                        ['Yayoi', 'Building B, 3rd floor', 'Teishoku set meals', '10 am to 10 pm'],
                        ['Gyukatsu Motomura', 'Building B, 3rd floor', 'Beef katsu', '10 am to 10 pm'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'New openings',
                'heading' => 'What are the new Japanese restaurants in Megamall?',
                'intro' => 'The newest Japanese restaurant in Megamall is Gyukatsu Motomura, a beef katsu restaurant from Japan that opened in December 2026. Hikiniku to Come opened on September 18, 2026. Both are on the 3rd floor, and Gyukatsu Motomura had long lines when it opened.',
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
            'Where is Gyukatsu Motomura in SM Megamall?' => 'It is on the 3rd floor of Building B. It opened in December 2026 as the first branch in the Philippines.',
            'Which Japanese restaurants are in Megamall Building A?' => 'Ramen Nagi and Marugame Udon are on the 3rd floor of Building A, Komoro Soba is in the ground floor area and Tokyo Tokyo is on the lower ground floor.',
            'Which Japanese restaurants are in Megamall Building B?' => 'Yayoi, for teishoku set meals, and Gyukatsu Motomura, for beef katsu, are on the 3rd floor of Building B.',
            'Where can I eat sushi in SM Megamall?' => 'Genki Sushi is on the 2nd floor of The Atrium. The mall lists its hours as 10 am to 10 pm.',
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
        'changed' => '2026-12-27',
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
                'eyebrow' => 'On a budget',
                'heading' => 'Where can you eat Japanese food in Mall of Asia for less?',
                'intro' => 'For a cheaper Japanese meal in Mall of Asia, go to Tokyo Tokyo for rice meals or Marugame Udon for a bowl of udon. Both are in the Main Mall on Level 1. Check the menu board at the door for the prices of the day.',
                'links' => ['affordable-restaurant-in-moa' => 'Affordable restaurants in MOA'],
            ],
            [
                'eyebrow' => 'Groups',
                'heading' => 'Best for groups and buffets',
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
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => 'Locations are from mall and food guides of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'Best picks',
        'link_label' => 'Where to eat in Mall of Asia: seaside, buffets and more',
        'link_from' => ['restaurant-in-mall-of-asia', 'japanese-restaurant-in-mall-of-asia', 'chinese-restaurant-in-mall-of-asia', 'buffet-restaurant-in-mall-of-asia',
            'filipino-restaurant-in-mall-of-asia', 'seafood-restaurant-in-moa', 'steak-restaurant-in-moa', 'tourist-spots-in-pasay-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'Start here',
                'heading' => 'Best Restaurants in Mall of Asia',
                'intro' => 'The best restaurant in Mall of Asia depends on your group. Pick Din Tai Fung or Tim Ho Wan for dumplings and dim sum, Kiwami for Japanese food, Bulgogi Brothers for Korean barbecue, and Vikings at SM By the Bay for a buffet near the water. These ten are a starting list, in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Din Tai Fung', 'Chinese', 'Entertainment Mall, Level 1'],
                        ['Tim Ho Wan', 'Dim sum', 'Main Mall, Level 1'],
                        ['Kiwami', 'Japanese', 'Entertainment Mall, ground floor'],
                        ['Genki Sushi', 'Sushi', 'South Wing, Level 1'],
                        ['Ippudo', 'Ramen', 'North Wing, Level 2'],
                        ['Bulgogi Brothers', 'Korean barbecue', 'Entertainment Mall, Level 2'],
                        ['Highlands Steakhouse', 'Steak', 'Entertainment Mall, Level 2'],
                        ['Blackbeard\'s Seafood Island', 'Seafood', 'Building G, SM By the Bay'],
                        ['Gilligan\'s', 'Filipino', 'Building H, SM By the Bay'],
                        ['Vikings', 'Buffet', 'Building B, SM By the Bay'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'By the bay',
                'heading' => 'Restaurants at the MOA Seaside',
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
                'heading' => 'Buffet Restaurants in Mall of Asia',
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
                'heading' => 'Affordable restaurants in Mall of Asia',
                'intro' => 'For a cheaper meal in Mall of Asia, stay inside the mall and choose a counter, a rice-meal chain or the food hall instead of the seaside. These five are simple picks. Check the menu board at the door for the prices of the day.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Tokyo Tokyo', 'Japanese rice meals', 'Main Mall, Level 1'],
                        ['Marugame Udon', 'Udon and tempura', 'Main Mall, Level 1'],
                        ['Eggdrop', 'Egg sandwiches', 'Main Mall, Level 1'],
                        ['Bacolod Chicken Inasal', 'Grilled chicken and rice', 'Ask at the directory'],
                        ['MOA Food Hall', 'Food court with many stalls', 'Level 3, across from the skating rink'],
                    ],
                ],
                'links' => ['affordable-restaurant-in-moa' => 'See the full list of affordable restaurants in Mall of Asia'],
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
                ],
            ],
            [
                'eyebrow' => 'Filipino food and seafood',
                'heading' => 'Where can you eat Filipino food and seafood in Mall of Asia?',
                'intro' => 'For Filipino food and seafood in Mall of Asia, start at SM By the Bay. Blackbeard\'s Seafood Island has seafood and boodle feasts, Ocean Seafood Restaurant is in Building D and Gilligan\'s serves Filipino dishes. For a quick chicken and rice meal, look for Bacolod Chicken Inasal.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where'],
                    'rows' => [
                        ['Gilligan\'s', 'Filipino', 'Building H, SM By the Bay'],
                        ['Bacolod Chicken Inasal', 'Filipino, grilled chicken', 'Ask at the directory'],
                        ['Blackbeard\'s Seafood Island', 'Seafood and Filipino grills', 'Building G, SM By the Bay'],
                        ['Ocean Seafood Restaurant', 'Seafood', 'Building D, SM By the Bay'],
                    ],
                ],
                'links' => [
                    'filipino-restaurant-in-mall-of-asia' => 'Filipino restaurants in Mall of Asia',
                    'seafood-restaurant-in-moa' => 'Seafood restaurants in MOA',
                ],
            ],
        ],
        'faq' => [
            'Where is the seaside dining area in Mall of Asia?' => 'At SM By the Bay, on Seaside Boulevard, between the mall and Manila Bay.',
            'Which Mall of Asia restaurants are good for a big group?' => 'Vikings and Four Seasons at SM By the Bay are buffets, so everyone can choose their own food. Reserve ahead on weekends.',
        ],
    ],

    'beach-resorts-in-pangasinan' => [
        'changed' => '2026-12-24',
        'checked' => 'December 2026',
        'source' => 'Pools are from booking sites and local guides. Ask the resort if the pool is open on your dates.',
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
                'eyebrow' => 'With a pool',
                'heading' => 'Which beach resorts in Pangasinan have a pool?',
                'intro' => 'These six beach resorts in Pangasinan are listed with a pool. Two are in Lingayen, one is in Dasol and three are in Bolinao. For a pool and white sand together, look at Dasol and Bolinao.',
                'table' => [
                    'head' => ['Resort', 'Town', 'Pool', 'Beach', 'From Manila by bus'],
                    'rows' => [
                        ['El Puerto Marina', 'Lingayen', 'Outdoor pool and children\'s pool', 'Gray sand', '5 to 6 hours'],
                        ['Capitol Resort Hotel', 'Lingayen', 'Pools for adults and children', 'Gray sand', '5 to 6 hours'],
                        ['Sirom Beach House', 'Dasol', 'Outdoor pool and children\'s pool', 'Cream to white sand at Tambobong', 'Night bus, or change in Alaminos'],
                        ['Birdland Beach Club', 'Bolinao', 'Two outdoor pools', 'Its own stretch of beach', '6 to 7 hours'],
                        ['Treasures of Bolinao', 'Bolinao', 'Pools facing the sea', 'White sand on the Patar side', '6 to 7 hours'],
                        ['Puerto del Sol', 'Bolinao', 'Outdoor pool and children\'s pool', 'Private beach, nearer town', '6 to 7 hours'],
                    ],
                ],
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
                'links' => ['hundred-islands-alaminos-pangasinan' => 'Hundred Islands: how to get there, fees and itinerary', 'tourist-spots-in-alaminos-city-pangasinan' => 'Alaminos City and Hundred Islands guide', 'tourist-spots-in-pangasinan' => 'Tourist spots in Pangasinan'],
            ],
        ],
        'faq' => [
            'Which town in Pangasinan has white sand beach resorts?' => 'Bolinao, at Patar Beach, and Dasol, at Tambobong Beach. Tondol Beach in Anda is another white sand choice.',
            'How long is the trip from Manila to a beach in Pangasinan?' => 'By bus, about 5 to 6 hours to Lingayen or Alaminos and 6 to 7 hours to Bolinao.',
            'Which Pangasinan beach resort has a pool?' => 'Birdland Beach Club, Treasures of Bolinao and Puerto del Sol in Bolinao, Sirom Beach House in Dasol, and El Puerto Marina and Capitol Resort Hotel in Lingayen are listed with a pool. Ask before you book if the pool is open.',
        ],
    ],

    'japanese-restaurant-in-bgc' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => 'Locations are from restaurant pages, food guides and OpenStreetMap. Tenants and hours change, so call before you go.',
        'nav' => 'List by area',
        'link_label' => 'Japanese restaurants in BGC, by area and budget',
        'link_from' => ['restaurant-in-bgc', 'restaurant-in-bgc-high-street', 'chinese-restaurant-in-bgc', 'italian-restaurant-in-bgc', 'restaurant-in-uptown-mall',
            'restaurant-in-mitsukoshi-mall', 'restaurant-in-sm-aura', 'japanese-restaurant-in-megamall', 'japanese-restaurant-in-mall-of-asia'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Which Japanese restaurant in BGC should you choose?',
                'intro' => 'For a Japanese restaurant in BGC, choose by dish. Go to Ramen Nagi, Ippudo or Mendokoro Ramenba for ramen, Marugame for udon, Nanbantei for grilled skewers and Teppanya for teppanyaki. For a special dinner, book Iai for omakase or Inagiku at Shangri-La The Fort. The list is grouped by area.',
                'table' => [
                    'head' => ['Restaurant', 'Area', 'Known for', 'Where in BGC, Taguig', 'Type'],
                    'rows' => [
                        ['Ramen Nagi', 'High Street', 'Ramen', 'One Bonifacio High Street Mall, 2nd floor', 'Casual'],
                        ['Yayoi', 'High Street', 'Teishoku set meals', 'One Bonifacio High Street Mall, 2nd floor', 'Budget'],
                        ['Nanbantei of Tokyo', 'High Street', 'Grilled skewers', 'One Bonifacio High Street', 'Sit-down'],
                        ['Marugame Udon', 'High Street', 'Udon and tempura', 'Bonifacio High Street, Building B7', 'Budget'],
                        ['Ooma', 'High Street', 'Modern Japanese', 'High Street Central, 7th Avenue', 'Sit-down'],
                        ['Makanai', 'Near High Street', 'Modern Japanese dishes to share', 'West Gallery Place, 9th Avenue corner 28th Street', 'Sit-down'],
                        ['Inagiku', 'Near High Street', 'Formal Japanese dining, wagyu teppanyaki', 'Shangri-La The Fort, 30th Street corner 5th Avenue', 'Fine dining'],
                        ['Kei', 'Near High Street', 'Hand rolls', 'Verve Residences', 'Sit-down'],
                        ['Teppanya', 'Market! Market! side', 'Teppanyaki', 'Serendra', 'Sit-down'],
                        ['Ippudo', 'Uptown', 'Hakata-style ramen', 'Uptown Mall, upper ground floor, 9th Avenue', 'Casual'],
                        ['Mendokoro Ramenba', 'Uptown', 'Ramen', 'Mitsukoshi BGC, ground floor, 8th Avenue corner 36th Street', 'Casual'],
                        ['Ootoya', 'Uptown', 'Japanese home-style set meals', 'Grand Hyatt Manila Residences South Tower, ground floor, 35th Street', 'Casual'],
                        ['Iai', 'Uptown', 'Sushi and omakase', 'The Montane, ground floor, 8th Avenue corner 35th Street', 'Fine dining'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'By budget',
                'heading' => 'Where can you eat Japanese food in BGC on a budget?',
                'intro' => 'For a cheaper meal, start with Marugame Udon or Yayoi, both on the High Street side. A bowl of ramen at Ramen Nagi, Ippudo or Mendokoro Ramenba is the next step up. Check the menu of the branch for the prices of the day.',
                'links' => [
                    'restaurant-in-bgc' => 'Best restaurants in all of BGC',
                    'restaurant-in-bgc-high-street' => 'Restaurants in BGC High Street',
                    'restaurant-in-uptown-mall' => 'Restaurants in Uptown Mall',
                ],
            ],
            [
                'eyebrow' => 'Special dinners',
                'heading' => 'Which Japanese restaurants in BGC are for fine dining?',
                'intro' => 'Iai and Inagiku are the two to look at for a formal Japanese dinner. Makanai is a good choice for sharing plates with friends. Book all three before you go, because seats are limited at dinner.',
                'items' => [
                    ['name' => 'Iai', 'where' => 'The Montane, 8th Avenue corner 35th Street', 'text' => 'A small sushi counter by chef Bruce Ricketts, open for dinner from Wednesday to Sunday. Bookings are online, with a deposit.', 'map' => 'Iai, The Montane, BGC, Taguig'],
                    ['name' => 'Inagiku', 'where' => 'Shangri-La The Fort', 'text' => 'A formal hotel dining room. Ask for a private room when you book for a family or business dinner.', 'map' => 'Inagiku, Shangri-La The Fort, BGC, Taguig'],
                    ['name' => 'Makanai', 'where' => 'West Gallery Place, 9th Avenue corner 28th Street', 'text' => 'Chef Jorge Mendez\'s own take on Japanese comfort food, made for sharing.', 'map' => 'Makanai, West Gallery Place, BGC, Taguig'],
                ],
            ],
        ],
        'faq' => [
            'Where can I eat ramen in BGC?' => 'Ramen Nagi is on the 2nd floor of One Bonifacio High Street Mall, Ippudo is on the upper ground floor of Uptown Mall and Mendokoro Ramenba is on the ground floor of Mitsukoshi BGC.',
            'Where can I have omakase in BGC?' => 'Iai, on the ground floor of The Montane at 8th Avenue corner 35th Street, serves omakase at a small counter. Book online before you go.',
            'Is there an affordable Japanese restaurant in BGC?' => 'Yes. Marugame Udon in Building B7 on Bonifacio High Street and Yayoi at One Bonifacio High Street Mall are the simple choices for a cheaper meal.',
        ],
    ],

    'restaurant-in-megamall' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Floors are from the mall\'s own pages, news reports and store directories of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'Best picks',
        'link_label' => 'Best restaurants in SM Megamall, by cuisine and floor',
        'link_from' => ['japanese-restaurant-in-megamall', 'chinese-restaurant-in-sm-megamall', 'restaurant-in-podium', 'restaurant-in-greenhills', 'restaurant-in-estancia',
            'restaurant-in-ortigas', 'restaurant-in-capitol-commons', 'restaurant-in-arcovia'],
        'sections' => [
            [
                'eyebrow' => 'Start here',
                'heading' => 'What is the best restaurant in Megamall?',
                'intro' => 'The best restaurant in Megamall depends on what you want to eat. Choose Manam for Filipino food, Din Tai Fung for dumplings, Soban K-Town Grill for Korean barbecue, Ippudo for ramen and Vikings for a buffet. Most are in the Mega Fashion Hall. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where in SM Megamall'],
                    'rows' => [
                        ['Manam', 'Filipino', 'Mega Fashion Hall, 3rd floor'],
                        ['Din Tai Fung', 'Dumplings and Chinese dishes', 'Mega Fashion Hall, ground floor'],
                        ['Tim Ho Wan', 'Dim sum', 'Mega Fashion Hall, ground floor'],
                        ['Soban K-Town Grill', 'Korean barbecue', 'Building B, 3rd floor'],
                        ['Kingkong Budaejigae', 'Korean stew', 'The Atrium, 3rd floor'],
                        ['Ippudo', 'Ramen', 'Mega Fashion Hall, 3rd floor'],
                        ['Yabu', 'Katsu', 'The Atrium, 2nd floor'],
                        ['Mango Tree', 'Thai', 'The Atrium, 2nd floor'],
                        ['Vikings', 'Buffet', 'Mega Fashion Hall, 4th floor'],
                    ],
                ],
            ],
            [
                'eyebrow' => 'Japanese food',
                'heading' => 'Japanese Restaurants in Megamall',
                'intro' => 'Most Japanese restaurants in Megamall are on the 3rd floor. Go to Ippudo or Ramen Nagi for ramen, Mo-Mo-Paradise for hotpot and Marugame Udon for a quick bowl. Yabu, for katsu, is on the 2nd floor of The Atrium.',
                'table' => [
                    'head' => ['Restaurant', 'Known for', 'Where in SM Megamall'],
                    'rows' => [
                        ['Ippudo', 'Hakata-style ramen', 'Mega Fashion Hall, 3rd floor'],
                        ['Ramen Nagi', 'Ramen', 'Building A, 3rd floor'],
                        ['Mo-Mo-Paradise', 'All-you-can-eat shabu-shabu and sukiyaki', 'Mega Fashion Hall, 3rd floor'],
                        ['Marugame Udon', 'Udon and tempura', 'Building A, 3rd floor'],
                        ['Yabu', 'Katsu', 'The Atrium, 2nd floor'],
                    ],
                ],
                'links' => ['japanese-restaurant-in-megamall' => 'Thirteen Japanese restaurants in Megamall, by floor'],
            ],
            [
                'eyebrow' => 'New openings',
                'heading' => 'New Restaurants in Megamall',
                'intro' => 'The newest restaurant in Megamall is Gyukatsu Motomura, a beef katsu restaurant from Japan that opened in December 2026. Hikiniku to Come opened on September 18, 2026. This list was updated on December 27, 2026.',
                'items' => [
                    ['name' => 'Gyukatsu Motomura', 'where' => 'Building B, 3rd floor', 'text' => 'Beef katsu from Japan, in its first Philippine branch. Expect a line in the first weeks.'],
                    ['name' => 'Hikiniku to Come', 'where' => 'Mega Fashion Hall, 3rd floor', 'text' => 'Hamburg steak with rice. This is its second branch in the Philippines.'],
                    ['name' => 'Mo-Mo-Paradise', 'where' => 'Mega Fashion Hall, 3rd floor', 'text' => 'All-you-can-eat shabu-shabu and sukiyaki, in its first Philippine branch.'],
                    ['name' => 'Mak\'s Noodle', 'where' => 'Mega Fashion Hall, ground floor', 'text' => 'A noodle shop from Hong Kong.'],
                ],
                'outro' => 'Mensho Tokyo, a ramen shop, was announced for the mall in 2026. We found no report that it is open yet.',
            ],
            [
                'eyebrow' => 'By cuisine',
                'heading' => 'Where are the Japanese, Korean, Filipino and buffet restaurants?',
                'intro' => 'Japanese restaurants are mostly on the 3rd floor. Korean food is on the 3rd floor of Building B and The Atrium, and Vikings is one floor up in the Mega Fashion Hall. Filipino restaurants are spread over the mall.',
                'items' => [
                    ['name' => 'Japanese', 'where' => 'Mostly the 3rd floor', 'text' => 'Ippudo and Ramen Nagi for ramen, Mo-Mo-Paradise for hotpot, Marugame for udon, and Yabu on the 2nd floor for katsu.'],
                    ['name' => 'Korean', 'where' => 'Building B and The Atrium, 3rd floor', 'text' => 'Soban K-Town Grill for barbecue and Kingkong Budaejigae for stew. Bonchon and bb.q Chicken are mapped here for fried chicken.'],
                    ['name' => 'Filipino', 'where' => 'In and around the mall', 'text' => 'Manam in the Mega Fashion Hall. Mesa, Gerry\'s Grill, Classic Savory and Bacolod Chicken Inasal are mapped here too.'],
                    ['name' => 'Buffet', 'where' => 'Mega Fashion Hall, 4th floor', 'text' => 'Vikings, with many cuisines. Reserve for weekends and birthdays.'],
                ],
                'links' => [
                    'japanese-restaurant-in-megamall' => 'Japanese restaurants in Megamall, by floor',
                    'chinese-restaurant-in-sm-megamall' => 'Chinese restaurants in SM Megamall',
                    'restaurant-in-podium' => 'Restaurants in The Podium',
                ],
            ],
            [
                'eyebrow' => 'Finding your way',
                'heading' => 'Which floor of Megamall should you go to?',
                'intro' => 'Go to the 3rd floor if you have not decided, because it has the most choice. SM Megamall is long, with Buildings A and B joined by The Atrium and the Mega Fashion Hall beside them, so check the building as well as the floor.',
                'table' => [
                    'head' => ['Floor', 'Restaurants to look for'],
                    'rows' => [
                        ['Ground floor', 'Din Tai Fung, Tim Ho Wan and Mak\'s Noodle in the Mega Fashion Hall'],
                        ['2nd floor', 'Yabu and Mango Tree in The Atrium'],
                        ['3rd floor', 'Manam, Ippudo, Mo-Mo-Paradise and Hikiniku to Come in the Mega Fashion Hall, Ramen Nagi and Marugame Udon in Building A, Soban K-Town Grill in Building B'],
                        ['4th floor', 'Vikings in the Mega Fashion Hall'],
                    ],
                ],
            ],
        ],
        'faq' => [
            'Is there a buffet in SM Megamall?' => 'Yes. Vikings is listed on the 4th floor of the Mega Fashion Hall. Reserve ahead for weekends and holidays.',
            'Where can I eat Korean food in SM Megamall?' => 'Soban K-Town Grill is on the 3rd floor of Building B and Kingkong Budaejigae is on the 3rd floor of The Atrium.',
            'Where is Din Tai Fung in SM Megamall?' => 'It is on the ground floor of the Mega Fashion Hall.',
        ],
    ],

    'restaurant-in-arcovia' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => 'Locations are from restaurant listings and OpenStreetMap. Tenants move, so call before you go.',
        'nav' => 'The restaurants',
        'link_label' => 'Arcovia restaurants: where to eat in Arcovia City',
        'link_from' => ['restaurant-in-eastwood', 'restaurant-in-tiendesitas', 'restaurant-in-pasig', 'restaurant-in-kapitolyo-pasig', 'restaurant-in-capitol-commons',
            'restaurant-in-estancia', 'restaurant-in-ortigas', 'restaurant-in-megamall', 'tourist-spots-in-pasig-metro-manila'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Top 10 Picks: Which Arcovia restaurants should you try?',
                'intro' => 'Arcovia restaurants are in Arcovia City, a Megaworld township along C5 in Barangay Ugong, Pasig. Choose Texas Roadhouse for steak, Italianni\'s for pasta and pizza, Buglas Isla Cafe for Filipino dishes, Marugame for udon and Cafe Mary Grace for coffee and cake. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where in Arcovia City', 'Best for'],
                    'numbered' => true,
                    'rows' => [
                        ['Texas Roadhouse', 'Steak and ribs', 'One Paseo, ground floor', 'A big dinner'],
                        ['Italianni\'s', 'Italian-American', 'Along E. Rodriguez Jr. Avenue (C5)', 'Sharing pasta and pizza'],
                        ['Buglas Isla Cafe', 'Filipino and American', 'The View Deck, ground floor', 'A Filipino meal'],
                        ['The Vibe', 'Brunch by day, bar at night', 'The View Deck', 'Brunch or drinks'],
                        ['Cafe Mary Grace', 'Coffee, cakes and light meals', 'Arco Parade', 'Coffee and dessert'],
                        ['Marugame Udon', 'Udon and tempura', 'Mapped near Italianni\'s', 'A quick noodle meal'],
                        ['Samgyupsalamat', 'Korean barbecue', 'Mapped in Arcovia City', 'Grilling with friends'],
                        ['Dampa', 'Seafood', 'Mapped in Arcovia City', 'A seafood meal for a group'],
                        ['Popeyes', 'Fried chicken', 'Mapped in Arcovia City', 'A fast meal with kids'],
                        ['UCC Clockwork', 'Coffee and café meals', 'Mapped in Arcovia City', 'Coffee and a talk'],
                    ],
                ],
                'outro' => 'Also listed in Arcovia City: Mala King Premium Hotpot, Zhubajie Original for Korean food and EDOYA Japanese Restaurant. Call before you go to check that they are open.',
            ],
            [
                'eyebrow' => 'Before you go',
                'heading' => 'How do you get to Arcovia City to eat?',
                'intro' => 'Arcovia City is on the C5 side of Pasig, about 3 km from Eastwood City. Look for the Arco de Emperador, the large arch at the entrance. The township is small, so park once and walk between the restaurants.',
                'outro' => 'C5 is slow on Friday nights, and parking fills up on weekends. Come early for dinner, or on a weekday afternoon.',
                'links' => [
                    'restaurant-in-eastwood' => 'Restaurants in Eastwood City',
                    'restaurant-in-tiendesitas' => 'Restaurants in Tiendesitas',
                    'restaurant-in-pasig' => 'Restaurants in Pasig',
                ],
            ],
        ],
        'faq' => [
            'Where is Arcovia City?' => 'Arcovia City is along C5 (E. Rodriguez Jr. Avenue) in Barangay Ugong, Pasig, beside the Marikina River.',
            'Is there a steakhouse in Arcovia?' => 'Yes. Texas Roadhouse is on the ground floor of One Paseo in Arcovia City.',
        ],
    ],

    'restaurant-in-sm-dasma' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => $mapped,
        'nav' => 'Top 10',
        'sections' => [[
            'eyebrow' => 'Ten to start with',
            'heading' => 'Top 10 Picks: Where to Eat in SM Dasma',
            'intro' => 'For a meal in SM Dasma (SM City Dasmariñas, Cavite), try Max\'s, Giligan\'s or Classic Savory for Filipino food, Mr. Kimbob for Korean, Yaki Mix for a buffet and Conti\'s for cake. These ten are in no order. The food court is on the lower ground floor of the main building. For the others, ask at the mall directory, because we found no confirmed floor.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Best for'],
                'numbered' => true,
                'rows' => [
                    ['Max\'s', 'Fried chicken and Filipino dishes', 'A family meal'],
                    ['Giligan\'s', 'Filipino grills and rice meals', 'Sharing with a group'],
                    ['Classic Savory', 'Chicken, noodles and Filipino-Chinese dishes', 'Lunch with parents and kids'],
                    ['Yaki Mix', 'Buffet with table grills', 'A big appetite'],
                    ['Mr. Kimbob', 'Korean rice bowls', 'A quick Korean meal'],
                    ['Conti\'s', 'Cakes and sit-down meals', 'Birthdays and dessert'],
                    ['Shakey\'s', 'Pizza and chicken', 'Kids'],
                    ['Kenny Rogers Roasters', 'Roast chicken with side dishes', 'An easy solo or family meal'],
                    ['Aytaks Pares', 'Pares, beef with rice', 'A simple rice meal'],
                    ['SM Foodcourt', 'Many counters, lower ground floor', 'A group that cannot agree'],
                ],
            ],
            'outro' => 'Restaurants are in the main building, the annex and the carpark building, so check which one you need before you walk.',
            'links' => ['restaurant-in-dasma' => 'Restaurants in Dasmariñas'],
        ]],
    ],

    'restaurant-in-sm-sta-rosa' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => $mapped,
        'nav' => 'Top 10',
        'sections' => [[
            'eyebrow' => 'Ten to start with',
            'heading' => 'Top 10 Picks: Where to Eat in SM Sta. Rosa',
            'intro' => 'For a meal in SM Sta. Rosa (SM City Santa Rosa, Laguna), try Barrio Fiesta or Max\'s for Filipino food, Cabalen for a buffet, Botejyu for Japanese and Zark\'s for burgers. These ten are in no order. Ask at the mall directory for the floor, because we found no confirmed floor for them.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Best for'],
                'numbered' => true,
                'rows' => [
                    ['Barrio Fiesta', 'Filipino classics', 'A family meal'],
                    ['Max\'s', 'Fried chicken and Filipino dishes', 'Lunch with parents and kids'],
                    ['Cabalen', 'Filipino buffet', 'A big appetite'],
                    ['Giligan\'s', 'Filipino grills and rice meals', 'Sharing with a group'],
                    ['Razon\'s', 'Halo-halo and Kapampangan dishes', 'Dessert on a hot day'],
                    ['Botejyu', 'Japanese, known for okonomiyaki', 'A Japanese meal'],
                    ['Banapple', 'Pies, cakes and comfort food', 'Cake and coffee'],
                    ['Pancake House', 'Pancakes, tacos and chicken', 'All-day breakfast'],
                    ['Zark\'s', 'Burgers', 'Teens and friends'],
                    ['SM Foodcourt', 'Many counters', 'A group that cannot agree'],
                ],
            ],
            'outro' => 'The Expansion Wing, open since June 2022, has Everything But Cheese, Tiger Sugar and Bebang Halo-Halo on its second level. SM City Nuvali is another mall, which opened in November 2026.',
            'links' => ['restaurant-in-nuvali' => 'Restaurants in Nuvali', 'restaurant-in-vista-mall-sta-rosa' => 'Restaurants in Vista Mall Sta. Rosa'],
        ]],
    ],

    'where-to-eat-ayala-malls-manila-bay' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => $mapped,
        'nav' => 'Top 10',
        'sections' => [[
            'eyebrow' => 'Ten to start with',
            'heading' => 'Top 10 Picks: Where to Eat in Ayala Malls Manila Bay',
            'intro' => 'In Ayala Malls Manila Bay, Parañaque, try Manam, Mesa or Casa Reyes for Filipino food, The Alley by Vikings for a buffet, Genki Sushi for sushi and Santouka for ramen. These ten are in no order. The mall has more than one building, so ask at the directory where we give no floor.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Where in the mall', 'Best for'],
                'numbered' => true,
                'rows' => [
                    ['Casa Reyes', 'Filipino bistro', 'Level 2, Central Garden, Building B', 'A newer place, open since August 2025'],
                    ['Manam', 'Filipino comfort food', 'Ask at the directory', 'Sharing with a group'],
                    ['Mesa', 'Modern Filipino', 'Ask at the directory', 'Dinner with visitors'],
                    ['The Alley by Vikings', 'Buffet', 'Ask at the directory', 'Celebrations'],
                    ['Genki Sushi', 'Sushi', 'Ask at the directory', 'Kids and sushi fans'],
                    ['Santouka', 'Ramen', 'Ask at the directory', 'A bowl on your own'],
                    ['Shaburi and Kintan Buffet', 'Hotpot and grill buffet', 'Ask at the directory', 'Friends who like to cook at the table'],
                    ['Hap Chan', 'Chinese', 'Ask at the directory', 'A family lunch'],
                    ['Shrimp Bucket', 'Seafood', 'Ask at the directory', 'Eating with your hands'],
                    ['Cafe Mary Grace', 'Coffee, cakes and light meals', 'Ask at the directory', 'Coffee and dessert'],
                ],
            ],
            'links' => ['restaurant-in-mall-of-asia' => 'Restaurants in Mall of Asia', 'buffet-restaurant-in-mall-of-asia' => 'Buffets in Mall of Asia'],
        ]],
    ],

    // ---- restaurants at a mall, district or city, by cuisine (names from database/data/keyword_places) ----
    'restaurant-in-mall-of-asia' => [
        'changed' => '2026-12-24',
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
                'affordable-restaurant-in-moa' => 'Affordable restaurants in MOA',
                'japanese-restaurant-in-mall-of-asia' => 'Japanese restaurants in Mall of Asia',
                'chinese-restaurant-in-mall-of-asia' => 'Chinese restaurants in Mall of Asia',
                'restaurant-in-bgc' => 'Best restaurants in BGC',
            ],
        ]],
    ],

    'affordable-restaurant-in-moa' => [
        'changed' => '2026-12-29',
        'source' => 'Locations are from mall and food guides and OpenStreetMap. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'For less',
        'link_label' => 'Affordable restaurants in Mall of Asia',
        'link_from' => ['mall-of-asia-where-to-eat', 'restaurant-in-mall-of-asia', 'buffet-restaurant-in-mall-of-asia', 'filipino-restaurant-in-mall-of-asia',
            'chinese-restaurant-in-mall-of-asia'],
        'sections' => [[
            'eyebrow' => 'On a budget',
            'heading' => 'Which affordable restaurant in Mall of Asia should you choose?',
            'intro' => 'For an affordable restaurant in Mall of Asia (MOA), stay inside the Main Mall and pick a counter or a rice-meal chain. Tokyo Tokyo, Marugame Udon and Bacolod Chicken Inasal are simple choices for a full meal, and Eggdrop is good for a quick sandwich. For a group that wants different food, go up to the MOA Food Hall on Level 3. The seaside restaurants and buffets usually cost more.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Where in the mall'],
                'rows' => [
                    ['Tokyo Tokyo', 'Japanese rice meals', 'Main Mall, Level 1'],
                    ['Marugame Udon', 'Udon and tempura', 'Main Mall, Level 1'],
                    ['Eggdrop', 'Egg sandwiches', 'Main Mall, Level 1'],
                    ['Bacolod Chicken Inasal', 'Grilled chicken and rice', 'Ask at the directory'],
                    ['MOA Food Hall', 'Food court with many stalls', 'Level 3, across from the skating rink'],
                ],
            ],
            'outro' => 'Check the menu board at the door for the prices of the day.',
            'links' => [
                'restaurant-in-mall-of-asia' => 'All restaurants in Mall of Asia',
                'mall-of-asia-where-to-eat' => 'Where to eat in Mall of Asia: the main guide',
            ],
        ]],
    ],

    'restaurant-in-outlets-lipa' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Names are from 2025 news reports, visitor guides and restaurant listings, some without a date. Tenants and hours change, so check the mall\'s own page before you go.',
        'nav' => 'Restaurants list',
        'link_label' => 'Outlets Lipa restaurants list',
        'link_from' => ['restaurant-in-lipa', 'restaurant-in-lipa-city', 'resort-in-lipa', 'resort-in-lipa-batangas', 'tourist-spots-in-lipa-city-batangas', 'tourist-spots-in-malvar-batangas'],
        'sections' => [[
            'eyebrow' => 'The list',
            'heading' => 'What restaurants are in The Outlets at Lipa?',
            'intro' => 'We found 11 restaurants and cafés listed at The Outlets at Lipa, among them Nono\'s, Mama Lou\'s, Giligan\'s, Marugame Udon, Royal Park and Café Mary Grace. The outdoor mall is in LIMA Estate, on the Lipa and Malvar side of Batangas, and was renamed The Outlets @LIMA Estate in March 2025. The list is in no order.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Good for', 'Where in the mall'],
                'numbered' => true,
                'rows' => [
                    ['Nono\'s', 'Comfort food', 'A sit-down family meal', 'Block H'],
                    ['Mama Lou\'s', 'Italian, pasta and pizza', 'Sharing with a group', 'Ask at the mall'],
                    ['Café Mary Grace', 'Cakes, ensaymada and light meals', 'Coffee and dessert', 'Ask at the mall'],
                    ['Café de Lipa', 'Coffee from a Lipa brand', 'A cup of local barako', 'Ask at the mall'],
                    ['Giligan\'s', 'Filipino grills and rice meals', 'A Filipino lunch or dinner', 'Ask at the mall'],
                    ['Marugame Udon', 'Udon and tempura', 'A quick noodle meal', 'Block G'],
                    ['Ipponyari', 'Japanese soba and udon', 'A Japanese meal', 'Ask at the mall'],
                    ['Ramen Who', 'Ramen', 'A hot bowl after shopping', 'Promenade'],
                    ['Royal Park', 'Taiwanese', 'Dishes to share', 'Block E'],
                    ['Koibito\'s World of Gelato', 'Gelato', 'A cold dessert', 'Ask at the mall'],
                    ['Starbucks', 'Coffee', 'A coffee break', 'Ask at the mall'],
                ],
            ],
        ], [
            'eyebrow' => 'Kids and groups',
            'heading' => 'Where to eat in Outlets Lipa with kids or groups',
            'intro' => 'With kids, go to Nono\'s for comfort food or Marugame Udon for simple noodles, then get gelato at Koibito\'s. With a group, order dishes to share at Giligan\'s, Mama Lou\'s or Royal Park.',
            'outro' => 'For a big table on a weekend, call the restaurant first and ask if it takes bookings.',
            'links' => [
                'restaurant-in-lipa' => 'Restaurants in Lipa City',
                'tourist-spots-in-lipa-city-batangas' => 'Tourist spots in Lipa City',
            ],
        ]],
        'faq' => [
            'What is the new name of The Outlets at Lipa?' => 'The Outlets @LIMA Estate. The mall took the new name in March 2025, and many people still call it Outlets Lipa.',
        ],
    ],

    'restaurant-in-marquee-mall' => [
        'changed' => '2026-12-31',
        'source' => 'Names are from OpenStreetMap and restaurant listings of different dates. Tenants and hours change, so check that a place is open before you go.',
        'nav' => 'Ten to try',
        'link_label' => 'Restaurant in Marquee Mall: the list by food type',
        'link_from' => ['restaurant-in-angeles-pampanga', 'best-restaurant-in-angeles', 'best-restaurant-in-angeles-pampanga', 'restaurant-in-pampanga-angeles',
            'where-to-eat-angeles-city', 'restaurant-in-pampanga', 'where-to-eat-in-pampanga', 'where-to-eat-pampanga',
            'tourist-spots-in-angeles-pampanga', 'tourist-spots-in-pampanga'],
        'sections' => [[
            'eyebrow' => 'Top 10 picks',
            'heading' => 'Which restaurant in Marquee Mall should you choose?',
            'intro' => 'For a restaurant in Marquee Mall, choose Ikabud for Kapampangan and Filipino food, Makimura Ramen Bar for ramen, Italianni\'s for pasta and TGI Fridays for American dishes. These ten in and around the mall are a starting list, in no order.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Good for', 'Where'],
                'numbered' => true,
                'rows' => [
                    ['Ikabud', 'Filipino and Kapampangan', 'Local dishes to share', 'Ask at the directory'],
                    ['Giligan\'s Island', 'Filipino', 'A group meal', 'Ask at the directory'],
                    ['Gerry\'s Grill', 'Filipino grills', 'A group meal', 'Ask at the directory'],
                    ['Makimura Ramen Bar', 'Ramen', 'A bowl on your own', 'Ask at the directory'],
                    ['Red Kimono', 'Modern Japanese', 'A sit-down Japanese meal', 'Ask at the directory'],
                    ['North Park', 'Chinese', 'Noodles and rice dishes', 'Ask at the directory'],
                    ['Wangfu Chinese Café', 'Chinese', 'A simple Chinese meal', 'Ground floor, Space 1140. Listed for delivery from 10 am to 8:30 pm.'],
                    ['Italianni\'s', 'Italian-American', 'Pasta and pizza to share', 'Ask at the directory'],
                    ['TGI Fridays', 'American', 'Burgers and grills', 'Level 1, MarQuee Park'],
                    ['Crabs & Crack', 'Seafood', 'Seafood with a group', 'Near the mall'],
                ],
            ],
            'outro' => 'Most listings give the mall\'s hours as 10 am to 9 pm. Hours can be longer on weekends and holidays, and a restaurant may keep its own.',
        ], [
            'eyebrow' => 'The list',
            'heading' => 'Marquee Mall Restaurants List',
            'intro' => 'Here is the list of restaurants mapped in and around Marquee Mall, Angeles City, by food type. For Filipino food there are Ikabud and Giligan\'s Island, for Japanese Makimura Ramen Bar and Red Kimono, for Chinese North Park and for American dishes TGI Fridays.',
            'table' => [
                'head' => ['Restaurant', 'Food'],
                'rows' => [
                    ['Ikabud', 'Filipino and Kapampangan'],
                    ['Giligan\'s Island Restaurant and Bar', 'Filipino'],
                    ['Makimura Ramen Bar', 'Japanese, ramen'],
                    ['Red Kimono Modern Japanese Cuisine', 'Japanese'],
                    ['North Park', 'Chinese'],
                    ['24 Chicken', 'Fried chicken'],
                    ['Crabs & Crack', 'Seafood'],
                    ['TGI Fridays', 'American'],
                    ['Wildspices', 'Café-style restaurant'],
                    ['The Coffee Bean & Tea Leaf', 'Coffee and tea'],
                    ['Starbucks', 'Coffee'],
                ],
            ],
            'outro' => 'Some of these are a short way from the mall, and the mall may have others that are not on the map yet. The mall directory has the current tenants and their floors.',
            'links' => [
                'restaurant-in-angeles-pampanga' => 'Restaurants in Angeles, Pampanga',
                'restaurant-in-pampanga' => 'Restaurants in Pampanga, by town',
            ],
        ]],
        'faq' => [
            'Is there a Filipino restaurant in Marquee Mall?' => 'Yes. Ikabud serves Kapampangan and Filipino food, and Giligan\'s Island and Gerry\'s Grill are listed at the mall too.',
            'What time does Marquee Mall open?' => 'Most listings say 10 am to 9 pm. Check with the mall before a holiday.',
            'Where is TGI Fridays in Marquee Mall?' => 'It is listed on Level 1 of MarQuee Park, the outdoor side of the mall.',
        ],
    ],

    'restaurant-in-sm-marikina' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Floors and hours are from the mall\'s own directory and food guides, and the other names from OpenStreetMap. Tenants and hours change, so check that a place is open before you go.',
        'nav' => 'Ten to try',
        'link_label' => 'Restaurant in SM Marikina: where to eat at the mall',
        'link_from' => ['best-restaurant-in-marikina', 'best-restaurant-in-marikina-city', 'where-to-eat-in-marikina', 'where-to-eat-marikina', 'restaurant-in-lilac-marikina',
            'resort-in-marikina', 'restaurant-in-katipunan', 'restaurant-in-robinsons-metro-east', 'restaurant-in-eastwood', 'where-to-eat-cubao',
            'tourist-spots-in-marikina-metro-manila', 'tourist-spots-in-metro-manila'],
        'sections' => [[
            'eyebrow' => 'Top 10 picks',
            'heading' => 'Which restaurant in SM Marikina should you choose?',
            'intro' => 'For a restaurant in SM Marikina, go to Vikings on the 2nd floor for a buffet, Max\'s or Kuya J on the ground floor for Filipino food, and Pepper Lunch or Tokyo Tokyo for a quick Japanese meal. These ten are a starting list, in no order.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Floor', 'Listed hours'],
                'numbered' => true,
                'rows' => [
                    ['Vikings', 'Buffet', '2nd floor', 'Ask the restaurant'],
                    ['Max\'s Restaurant', 'Filipino, fried chicken', 'Ground floor', '10 am to 9 pm'],
                    ['Kuya J', 'Filipino', 'Ground floor', '10 am to 9 or 10 pm, by day'],
                    ['Classic Savory', 'Fried chicken and Filipino-Chinese dishes', 'Ground floor', '10 am to 10 pm'],
                    ['Tokyo Tokyo', 'Japanese rice meals', 'Ground floor', '11 am to 9 or 10 pm, by day'],
                    ['Pepper Lunch', 'Japanese sizzling plates', 'Ground floor', 'Ask the restaurant'],
                    ['Teriyaki Boy', 'Japanese', 'Ground floor', 'Ask the restaurant'],
                    ['Jiang Nan Hotpot', 'Hotpot', 'Ground floor, New Hallway', 'Ask the restaurant'],
                    ['Sbarro', 'Pizza and pasta', '2nd floor', '10 am to 9 or 10 pm, by day'],
                    ['SM Foodcourt', 'Many quick stalls', '3rd floor', 'Mall hours'],
                ],
            ],
            'outro' => 'The mall lists its hours as 10 am to 9 pm Monday to Thursday and 10 am to 10 pm Friday to Sunday.',
        ], [
            'eyebrow' => 'By craving',
            'heading' => 'What restaurants are in SM Marikina?',
            'intro' => 'Restaurants in SM City Marikina include Vikings for a buffet, Gerry\'s Grill and Max\'s for Filipino food, Teriyaki Boy and Pepper Lunch for Japanese dishes, and Old Spaghetti House for pasta. The food court and the fast food counters are the quick choices.',
            'items' => [
                ['name' => 'Buffet', 'where' => 'In and around the mall', 'text' => 'Vikings. Reserve for weekends and birthdays.'],
                ['name' => 'Filipino', 'where' => 'In and around the mall', 'text' => 'Gerry\'s Grill, Max\'s Restaurant, Chef Resty\'s, and Andy\'s Lomi & Bulalo.'],
                ['name' => 'Japanese and Korean', 'where' => 'In and around the mall', 'text' => 'Teriyaki Boy, Pepper Lunch and Bonchon Chicken.'],
                ['name' => 'Pizza and pasta', 'where' => 'In and around the mall', 'text' => 'Old Spaghetti House, Pizza Hut and Sbarro.'],
                ['name' => 'Coffee and quick meals', 'where' => 'In and around the mall', 'text' => 'Starbucks, Czaczacza Cafe, Chatime, Jollibee, McDonald\'s, KFC, Wendy\'s and the SM Foodcourt.'],
            ],
            'links' => ['where-to-eat-marikina' => 'Where to eat in Marikina', 'restaurant-in-lilac-marikina' => 'Restaurants on Lilac Street, Marikina', 'restaurant-in-robinsons-metro-east' => 'Restaurants in Robinsons Metro East'],
        ]],
        'faq' => [
            'Is there a buffet in SM Marikina?' => 'Yes. Vikings is on the 2nd floor of SM City Marikina. Reserve for weekends and birthdays.',
            'Is there a Filipino restaurant in SM Marikina?' => 'Yes. Max\'s and Kuya J are on the ground floor, and Gerry\'s Grill is also listed at the mall.',
            'Where is the food court in SM Marikina?' => 'The SM Foodcourt is on the 3rd floor.',
            'What time does SM Marikina open?' => 'The mall lists 10 am to 9 pm Monday to Thursday and 10 am to 10 pm Friday to Sunday. Holiday hours can differ.',
        ],
    ],

    // the floors are from the mall's own directory
    'restaurant-in-sm-calamba' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Floors are from the mall\'s own directory. Tenants and hours change, so check that a place is open before you go.',
        'nav' => 'By floor',
        'lede' => 'Start with Max\'s or Botejyu on the 2nd floor, or Mesa, Giligan\'s or Hap Chan on the 3rd. The SM Foodcourt is on the 2nd floor.',
        'sections' => [[
            'eyebrow' => 'By floor',
            'heading' => 'Which restaurant in SM Calamba should you choose?',
            'intro' => 'For a restaurant in SM Calamba, choose Mesa, Giligan\'s or Max\'s for Filipino food, Hap Chan for Chinese and Botejyu for Japanese. They are on the 2nd and 3rd floors of the Main Building. For a quick meal, go to the SM Foodcourt on the 2nd floor. The list is in no order.',
            'table' => [
                'head' => ['Restaurant', 'Food', 'Floor'],
                'rows' => [
                    ['Max\'s Restaurant', 'Filipino, fried chicken', '2nd floor'],
                    ['Botejyu', 'Japanese', '2nd floor'],
                    ['SM Foodcourt', 'Many quick stalls', '2nd floor'],
                    ['Siomai House', 'Siomai and quick meals', '2nd floor'],
                    ['Mesa', 'Modern Filipino', '3rd floor'],
                    ['Giligan\'s', 'Filipino', '3rd floor'],
                    ['Hap Chan', 'Chinese', '3rd floor'],
                    ['Chooks', 'Roast chicken', '3rd floor'],
                    ['Kenny Rogers', 'Roast chicken', 'Ask at the directory'],
                ],
            ],
            'outro' => 'The mall lists Giligan\'s, Kenny Rogers and Jollibee as open from 10 am to 10 pm.',
        ]],
    ],

    'restaurant-in-gateway-cubao' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Floors are from restaurant directories and food guides of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'Ten to try',
        'link_label' => 'Gateway Cubao restaurants, by mall and floor',
        'link_from' => ['where-to-eat-cubao', 'restaurant-in-gateway-2', 'restaurant-in-cubao-expo', 'restaurant-in-eastwood',
            'restaurant-in-tomas-morato'],
        'sections' => [
            [
                'eyebrow' => 'Ten to start with',
                'heading' => 'Which Gateway Cubao restaurants should you choose?',
                'intro' => 'Gateway Cubao restaurants are in two malls side by side in Araneta City. Go to the ground floor of Gateway Mall 2 for a sit-down meal: Manam for Filipino food, Din Tai Fung for dumplings or Tim Ho Wan for dim sum. Gateway Mall 1 is better for quick meals. These ten are a starting list in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Go for', 'Where in Gateway'],
                    'rows' => [
                        ['Manam', 'Filipino food to share', 'Gateway Mall 2, ground floor'],
                        ['Din Tai Fung', 'Dumplings and Chinese dishes', 'Gateway Mall 2, ground floor'],
                        ['Tim Ho Wan', 'Dim sum', 'Gateway Mall 2, ground floor'],
                        ['Mamou at Home', 'Steak and pasta', 'Gateway Mall 2, ground floor'],
                        ['Seafood 8 by Olio\'s', 'Seafood, new in August 2026', 'Gateway Mall 2, ground floor'],
                        ['Ramen Nagi', 'Ramen', 'Gateway Mall 2, Upper Ground B'],
                        ['Conti\'s', 'Filipino dishes and cakes', 'Gateway Mall 2, Level 2'],
                        ['Lan Hot Pot', 'Hotpot with a group', 'Gateway Mall 2, Level 2'],
                        ['World Kitchens', 'A group that wants different cuisines', 'Gateway Mall 2, Level 4'],
                        ['Gloria Maris', 'Chinese food', 'Gateway Mall 1, Level 4'],
                    ],
                ],
                'outro' => 'Both malls are open from 10 am to 9 pm Sunday to Thursday and 10 am to 10 pm Friday and Saturday, the hours Araneta City announced in June 2026. Some restaurants close later: Hokkaido Ramen Santouka lists 10 am to 10 pm Monday to Thursday and until 11 pm Friday to Sunday.',
            ],
            [
                'eyebrow' => 'Gateway Mall 2',
                'heading' => 'What restaurants are on each floor of Gateway Mall 2?',
                'intro' => 'Most sit-down restaurants in Gateway Mall 2 are on the ground floor. Cafés and ramen are on the two upper ground floors, A and B. Hotpot is on Level 2 and the World Kitchens food hall is on Level 4.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Floor in Gateway Mall 2'],
                    'rows' => [
                        ['Manam', 'Filipino', 'Ground floor'],
                        ['Abé', 'Kapampangan and Filipino', 'Ground floor'],
                        ['Grace Park', 'Farm-to-table dishes', 'Ground floor'],
                        ['a mano', 'Italian', 'Ground floor'],
                        ['Mamou at Home', 'Steak and pasta', 'Ground floor'],
                        ['Nono\'s', 'Comfort food', 'Ground floor'],
                        ['Din Tai Fung', 'Dumplings and Chinese dishes', 'Ground floor'],
                        ['Tim Ho Wan', 'Dim sum', 'Ground floor'],
                        ['Botejyu', 'Okonomiyaki and other Japanese dishes', 'Ground floor'],
                        ['Shake Shack', 'Burgers', 'Ground floor'],
                        ['Seafood 8 by Olio\'s (new)', 'Seafood', 'Ground floor'],
                        ['Cafe Mary Grace', 'Café meals and pastries', 'Upper Ground A'],
                        ['Via Mare', 'Filipino', 'Upper Ground A'],
                        ['Tong Yang', 'Hotpot and grill buffet', 'Upper Ground A'],
                        ['Ramen Nagi', 'Ramen', 'Upper Ground B'],
                        ['Akimitsu Tendon', 'Tempura rice bowls', 'Upper Ground B'],
                        ['Classic Savory', 'Fried chicken and Filipino-Chinese dishes', 'Upper Ground B'],
                        ['Conti\'s', 'Filipino dishes and cakes', 'Level 2'],
                        ['Hokkaido Ramen Santouka', 'Ramen', 'Level 2'],
                        ['Lan Hot Pot', 'Hotpot', 'Level 2'],
                        ['Palm Grill', 'Southern Mindanao dishes', 'Level 2'],
                        ['Cong Caphe', 'Vietnamese coffee', 'Level 2'],
                        ['World Kitchens, with 18 Jade (new)', 'Food hall with several cuisines', 'Level 4'],
                    ],
                ],
                'links' => ['restaurant-in-gateway-2' => 'More places to eat around Gateway Mall 2'],
            ],
            [
                'eyebrow' => 'Gateway Mall 1',
                'heading' => 'What restaurants are on each floor of Gateway Mall 1?',
                'intro' => 'Gateway Mall 1 is the older mall, joined to the LRT-2 station. Quick counters are on the ground floor, the Food Express food court is on Level 3 and Gloria Maris, for a Chinese meal with a group, is on Level 4.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Floor in Gateway Mall 1'],
                    'rows' => [
                        ['Max\'s', 'Filipino, fried chicken', 'Ground floor'],
                        ['Nanyang', 'Singapore-style food', 'Ground floor'],
                        ['Taco Bell', 'Tacos and burritos', 'Ground floor (one guide says Gateway Mall 2, Upper Ground A)'],
                        ['Siomai House', 'Siomai and quick meals', 'Ground floor'],
                        ['BreadTalk', 'Bread and pastries', 'Ground floor'],
                        ['My Thai', 'Thai', 'Level 2'],
                        ['Mama Lou\'s', 'Italian', 'Level 2'],
                        ['Food Express', 'Food court, with Inasal Chicken Bacolod and Aboy\'s Fresh Lumpia', 'Level 3'],
                        ['Gloria Maris', 'Chinese', 'Level 4'],
                    ],
                ],
                'links' => [
                    'where-to-eat-cubao' => 'Where to eat in Cubao, by budget',
                    'restaurant-in-cubao-expo' => 'Restaurants in Cubao Expo',
                ],
            ],
            [
                'eyebrow' => 'New openings',
                'heading' => 'What are the new restaurants in Gateway Mall Cubao?',
                'intro' => 'The newest restaurant we found is Seafood 8 by Olio\'s, which opened on August 8, 2026 on the ground floor of Gateway Mall 2. It serves dampa-style Filipino seafood and seats about 130. In February 2026, World Kitchens on Level 4 added 18 Jade, a Chinese kitchen.',
            ],
            [
                'eyebrow' => 'By budget',
                'heading' => 'Where can you eat in Gateway Cubao for less?',
                'intro' => 'For a cheaper meal, go to Food Express, the food court on Level 3 of Gateway Mall 1, or a counter such as Siomai House on its ground floor. The sit-down restaurants on the ground floor of Gateway Mall 2 usually cost more. Check the menu at the door for the prices of the day.',
            ],
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How do you get to Gateway Mall in Cubao?',
                'intro' => 'Take the LRT-2 or the MRT-3 to Araneta Center-Cubao station. The LRT-2 station connects directly to Gateway Mall. From the MRT-3, follow the walkway through Farmers Plaza toward the LRT-2 station. Gateway Mall 2 is beside the Smart Araneta Coliseum.',
            ],
        ],
        'faq' => [
            'Is there a Filipino restaurant in Gateway Cubao?' => 'Yes. Manam is on the ground floor of Gateway Mall 2 and Max\'s is on the ground floor of Gateway Mall 1.',
            'Where is the food court in Gateway Cubao?' => 'Food Express is on Level 3 of Gateway Mall 1. World Kitchens, a food hall, is on Level 4 of Gateway Mall 2.',
            'What time does Gateway Mall in Cubao open?' => 'Gateway Mall 1 and 2 open at 10 am. They close at 9 pm Sunday to Thursday and at 10 pm on Friday and Saturday. Holiday hours can differ.',
        ],
    ],

    'restaurant-in-glorietta-4' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'source' => 'Floors are from restaurant directories, news reports and food guides of different dates. Tenants move, so check the mall directory when you arrive.',
        'nav' => 'List by floor',
        'link_label' => 'Restaurants in Glorietta 4, by floor',
        'link_from' => ['restaurant-in-glorietta', 'restaurant-in-glorietta-2', 'japanese-restaurant-in-glorietta', 'restaurant-in-greenbelt', 'restaurant-in-makati'],
        'sections' => [
            [
                'eyebrow' => 'The list',
                'heading' => 'Which restaurants in Glorietta 4 should you choose?',
                'intro' => 'Most sit-down restaurants in Glorietta 4 are on Level 2: Manam for Filipino food, Texas Roadhouse for steak, and Italianni\'s or Cibo for Italian. Fogo de Chão, the Brazilian steakhouse, is on the ground floor. For a quick meal, go up to Level 3. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where in Glorietta 4'],
                    'rows' => [
                        ['Fogo de Chão', 'Brazilian steakhouse, unlimited grilled meats', 'Ground floor'],
                        ['Jin Joo Korean Grill', 'Korean barbecue', 'Level 1'],
                        ['Manam', 'Filipino', 'Level 2'],
                        ['Cafe Dulcinea', 'Spanish and Filipino, churros', 'Level 2'],
                        ['Texas Roadhouse', 'Steak and ribs', 'Level 2'],
                        ['Italianni\'s', 'Italian-American', 'Level 2'],
                        ['Cibo', 'Italian', 'Level 2'],
                        ['Jollibee', 'Fast food', 'Level 2'],
                        ['Reyes Barbecue', 'Filipino barbecue', 'Level 3'],
                        ['Eataewon', 'Korean', 'Level 3'],
                        ['Zark\'s Burgers', 'Burgers', 'Level 3'],
                        ['Sbarro', 'Pizza and pasta', 'Level 3'],
                    ],
                ],
                'outro' => 'Cibo is listed as open from 10 am to 9 pm Sunday to Thursday and until 10 pm on Friday and Saturday. Food Choices, the food court, is listed from 10 am to 9 pm on weekdays. Ask the other restaurants for their hours.',
            ],
            [
                'eyebrow' => 'By budget',
                'heading' => 'Where can you eat in Glorietta 4 for less?',
                'intro' => 'For a cheaper meal in Glorietta 4, go to Level 3, where Food Choices, the food court, and counters such as Reyes Barbecue and Sbarro are listed. Fogo de Chão and Texas Roadhouse are for a bigger dinner, so reserve ahead on weekends. Check the menu at the door for the prices of the day.',
                'links' => [
                    'restaurant-in-glorietta' => 'All restaurants in Glorietta',
                    'japanese-restaurant-in-glorietta' => 'Japanese restaurants in Glorietta',
                    'restaurant-in-greenbelt' => 'Restaurants in Greenbelt',
                    'restaurant-in-makati' => 'Restaurants in Makati, by area',
                ],
            ],
        ],
        'faq' => [
            'What is new in Glorietta 4?' => 'Bread Ahead, a bakery from London, announced a Glorietta 4 branch for November 2026, open daily from 7 am.',
            'Where is the food court in Glorietta 4?' => 'Food Choices is on the third floor of Glorietta 4.',
            'Is there an eat-all-you-can restaurant in Glorietta 4?' => 'Yes. Fogo de Chão serves unlimited grilled meats carved at the table, with a salad and sides table. It opened on the ground floor in August 2025.',
        ],
    ],

    'where-to-eat-cubao' => [
        'changed' => '2026-12-27',
        'source' => $mapped,
        'nav' => 'By budget',
        'sections' => [[
            'eyebrow' => 'By budget',
            'heading' => 'Where can you eat in Cubao on your budget?',
            'intro' => 'For a low budget in Cubao, go to Tropical Hut, Chooks! or Tokyo Tokyo for a quick rice meal or burger. For a sit-down meal with a group, choose Gerry\'s Grill or Banapple. For eat-all-you-can, Four Seasons is mapped in Araneta City.',
            'items' => [
                ['name' => 'Quick and low cost', 'where' => 'Counters and chains', 'text' => 'Tropical Hut, Chooks!, Tokyo Tokyo, Rai Rai Ken and Buddy\'s Pancit Lucban.'],
                ['name' => 'Sit-down meals', 'where' => 'In and around the malls', 'text' => 'Gerry\'s Grill and Seafood Island to share, Banapple and The Old Spaghetti House for pasta and dessert.'],
                ['name' => 'A longer dinner', 'where' => 'Cubao Expo and Gateway side', 'text' => 'Bellini\'s for Italian food and Cafe Adriatico for Filipino and Spanish dishes.'],
                ['name' => 'Buffet', 'where' => 'Araneta City', 'text' => 'Four Seasons Buffet and Hot Pot. Reserve for weekends and birthdays.'],
            ],
            'outro' => 'Check the menu at the door for the prices of the day.',
            'links' => [
                'restaurant-in-gateway-cubao' => 'Gateway Cubao restaurants, by mall and floor',
                'restaurant-in-gateway-2' => 'Restaurants in Gateway 2',
                'restaurant-in-cubao-expo' => 'Restaurants in Cubao Expo',
            ],
        ]],
    ],

    'restaurant-in-evia-mall' => [
        'changed' => '2026-12-24',
        'source' => $mapped,
        'nav' => 'For less',
        'sections' => [[
            'eyebrow' => 'On a budget',
            'heading' => 'Which affordable restaurants are in Evia Mall?',
            'intro' => 'For affordable restaurants in Evia Mall, start with Popeyes for fried chicken, Hap Chan for Chinese rice meals and noodles, or Commune Hall, the food court, when everyone wants something different. TGI Friday\'s, Racks and Butcher and Sons are the sit-down choices and usually cost more.',
            'items' => [
                ['name' => 'Simple meals', 'where' => 'In and around Evia', 'text' => 'Popeyes, Hap Chan, Peri-Peri Charcoal Chicken and the Commune Hall food court.'],
                ['name' => 'Asian food', 'where' => 'In and around Evia', 'text' => 'Yebisu Ramen for Japanese noodles and Golden Rice for Hyderabadi biryani.'],
                ['name' => 'Grills and ribs', 'where' => 'In and around Evia', 'text' => 'Racks, TGI Friday\'s and Butcher and Sons.'],
                ['name' => 'Coffee', 'where' => 'In and around Evia', 'text' => 'Coffee Project, Starbucks, The Coffee Bean & Tea Leaf and St. Marc Café.'],
            ],
            'outro' => 'Check the menu at the door for the prices of the day.',
            'links' => ['restaurant-in-alabang' => 'Restaurants in Alabang', 'restaurant-in-vermosa' => 'Restaurants in Vermosa', 'restaurant-in-molito-alabang' => 'Restaurants in Molito'],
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

    'tourist-spots-in-baguio-city-benguet' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'source' => 'Hours are from guides and the places\' own pages, which do not always agree. Go before 5 pm to be safe.',
        'nav' => 'Fees and hours',
        'sections' => [
            [
                'eyebrow' => 'Ten to see',
                'heading' => 'Top 10 tourist spots in Baguio City: fees and hours',
                'intro' => 'The tourist spots in Baguio City to see first are Burnham Park, Session Road, Baguio Cathedral, Mines View Park and The Mansion. Four of the five are free. Fees change, so the table says what is free and what is paid, not the amounts. The list is in no order.',
                'table' => [
                    'head' => ['Tourist spot', 'Entrance fee', 'Usual hours'],
                    'numbered' => true,
                    'rows' => [
                        ['Burnham Park', 'Free. Boats and bikes are paid.', 'Open all day'],
                        ['Session Road', 'Free', 'Any time'],
                        ['Baguio Cathedral', 'Free', 'Daily, quiet during Mass'],
                        ['Baguio City Public Market', 'Free', 'Best in the morning'],
                        ['Mines View Park', 'Small fee in most guides', 'About 6 am to 8 pm'],
                        ['The Mansion', 'Free', 'Tuesday to Sunday, 8 or 9 am to 5 pm'],
                        ['Wright Park', 'Free. Horse rides are paid.', 'Daytime'],
                        ['Botanical Garden', 'Paid', 'About 6 am to 6 pm'],
                        ['Mirador Park', 'Paid', '6 am to 6 pm'],
                        ['Tam-awan Village', 'Paid', 'Daytime, check its page'],
                    ],
                ],
                'links' => ['tourist-spots-in-baguio' => 'More on each Baguio spot and how to get there'],
            ],
            [
                'eyebrow' => 'Two days',
                'heading' => 'What is a good 2-day plan for Baguio?',
                'intro' => 'Spend day 1 downtown and on the western hills, and day 2 on the Mines View side. Walk between the downtown spots and take a taxi or jeepney to the rest. The Mansion is closed on Mondays.',
                'items' => [
                    ['name' => 'Day 1, morning', 'where' => 'Downtown', 'text' => 'Start at Burnham Park, then see the public market, Baguio Cathedral and Session Road. Have lunch there.'],
                    ['name' => 'Day 1, afternoon', 'where' => 'Western hills', 'text' => 'Take a taxi to Mirador Park for the view. Go back to Session Road for dinner.'],
                    ['name' => 'Day 2, morning', 'where' => 'Mines View side', 'text' => 'Go to Mines View Park early, then The Mansion, Wright Park and the Botanical Garden.'],
                    ['name' => 'Day 2, afternoon', 'where' => 'Tam-awan or downtown', 'text' => 'See the art and rebuilt houses at Tam-awan Village, or buy pasalubong at the market before the bus.'],
                ],
                'links' => [
                    'restaurant-in-baguio' => 'Restaurants in Baguio',
                    'filipino-restaurant-in-baguio' => 'Filipino restaurants in Baguio',
                    'post:Baguio to Sagada' => 'Baguio to Sagada by bus',
                ],
            ],
        ],
    ],

    'tourist-spots-in-lian-batangas' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'nav' => 'About Lian',
        'link_label' => 'Lian, Batangas: Matabungkay Beach and the town',
        'link_from' => ['tourist-spots-in-batangas', 'tourist-spots-in-nasugbu-batangas', 'tourist-spots-in-tuy-batangas', 'tourist-spots-in-balayan-batangas',
            'resort-in-nasugbu', 'resort-in-nasugbu-batangas', 'resort-in-calatagan', 'resort-in-calatagan-batangas'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Lian, Batangas',
        'facts' => [
            'From Manila' => 'About 2 to 3 hours: a bus or van to Calatagan or Lian, then a tricycle to the beach',
            'Best time to go' => 'November to April',
            'Entrance fees' => 'The beaches are public. Resorts charge their own entrance or day-use fee.',
            'One-day budget' => 'Plan for the bus, tricycles, a resort or cottage, food, and a balsa raft if you want one',
            'Province' => 'Batangas, on the west coast',
            'Known for' => 'Matabungkay Beach and its bamboo rafts',
            'Population' => '56,788 (2024 census)',
            'Barangays' => '19',
            'Festival' => 'Balsa Festival, May',
            'Town fiesta' => 'June 24, Saint John the Baptist',
        ],
        'spots_heading' => 'Entrance fees and how to get to each spot in Lian',
        'spots_intro' => 'In Lian, you mostly pay for a resort or a raft, not for the beach itself. Amounts change, so ask before you go in.',
        'spots' => [
            'Matabungkay Beach' => ['Public beach. Resorts charge their own fee, and guides also name a small environmental fee and parking.', 'Get off the Calatagan or Lian bus or van at the Matabungkay junction, then take a tricycle to the beach.'],
            'Matabungkay balsa rafts' => ['No entrance fee. You pay to rent the raft, so agree on the hours first.', 'Rent one from the operators on Matabungkay Beach.'],
            'Matuod Beach' => ['Resorts and campsites charge their own fee.', 'It is in Sitio Matuod, Barangay Binubusan, north of Matabungkay. Hire a tricycle from Lian town.'],
            'San Diego Beach' => ['Resorts charge their own fee.', 'A short tricycle ride from the town center.'],
            'Archdiocesan Shrine of Saint John the Baptist' => ['Free', 'In the town center (poblacion). Tricycles go there.'],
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

    'tourist-spots-in-alaminos-laguna' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'How to get there',
        'replaces_getting' => true,
        'instead' => [
            'text' => 'Looking for Alaminos, Pangasinan and the Hundred Islands?',
            'slug' => 'tourist-spots-in-alaminos-city-pangasinan',
            'label' => 'See our Alaminos Pangasinan guide',
        ],
        'link_label' => 'Alaminos, Laguna: Hidden Valley Springs and how to get there',
        'link_from' => ['tourist-spots-in-laguna', 'tourist-spots-in-san-pablo-city-laguna', 'tourist-spots-in-calauan-laguna', 'tourist-spots-in-tiaong-quezon'],
        'sections' => [
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How to Get to Alaminos, Laguna',
                'intro' => 'Alaminos, Laguna is a town on the Maharlika Highway, about 73 km southeast of Manila and right beside San Pablo City. From Manila, take a bus bound for Lucena, about 2 to 3 hours, or drive in 1.5 to 2 hours. From San Pablo, a jeepney takes less than 30 minutes.',
                'items' => [
                    ['name' => 'By bus from Manila', 'where' => 'About 2 to 3 hours', 'text' => 'Take a bus on the Manila to Lucena route. It passes through town on the highway, so tell the conductor to drop you at Alaminos, Laguna.'],
                    ['name' => 'By car from Manila', 'where' => 'About 1.5 to 2 hours', 'text' => 'Take SLEX and the STAR Tollway, exit at Santo Tomas, Batangas, and follow the Maharlika Highway east into Alaminos.'],
                    ['name' => 'By jeepney from San Pablo', 'where' => 'Under 30 minutes', 'text' => 'Ride a jeepney on the San Pablo to Santo Tomas route. It runs through downtown Alaminos, past the church and the municipal hall. The same route brings you in from Santo Tomas.'],
                ],
                'outro' => 'Tricycles cover the town center. For Hidden Valley Springs, about 5 km north, hire a tricycle or a car.',
                'links' => [
                    'tourist-spots-in-san-pablo-city-laguna' => 'Tourist spots in San Pablo City, next door',
                    'tourist-spots-in-laguna' => 'Tourist spots in Laguna',
                ],
            ],
        ],
    ],

    'tourist-spots-in-tingloy-batangas' => [
        'changed' => '2026-12-31',
        'source' => 'Boat times change with the season and the weather. Ask at the port before you travel.',
        'nav' => 'How to get there',
        'replaces_getting' => true,
        'link_label' => 'Tingloy, Batangas: Masasa Beach and the boat from Anilao',
        'link_from' => ['tourist-spots-in-batangas', 'tourist-spots-in-mabini-batangas', 'tourist-spots-in-bauan-batangas', 'tourist-spots-in-batangas-city-batangas',
            'tourist-spots-in-lobo-batangas', 'tourist-spots-in-lemery-batangas', 'tourist-spots-in-taal-batangas', 'tourist-spots-in-balayan-batangas',
            'tourist-spots-in-nasugbu-batangas', 'tourist-spots-in-lian-batangas', 'tourist-spots-in-san-juan-batangas'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Tingloy, Batangas',
        'facts' => [
            'From Manila' => 'About 3.5 to 4.5 hours: bus to Batangas City, jeepney to Anilao Port, then a boat',
            'Boats from Anilao' => '7, 9 and 11 AM, 1, 3 and 5 PM, as listed in April 2026',
            'Last boat back' => '4 PM as of April 2026',
            'Top 3 spots' => 'Masasa Beach, Sombrero Island and Mag-asawang Bato',
            'Best time to go' => 'December to April, on a weekday',
            'Fees' => 'Environmental and terminal fees at the ports, and a trash bond you get back',
            'One-day budget' => 'Plan for the bus, jeepney, boat both ways, tricycle, port fees and food. Island hopping is extra.',
        ],
        'spots_heading' => 'Entrance fees and how to get there, spot by spot',
        'spots_intro' => 'In Tingloy, you pay the environmental and terminal fees at the ports, then for the boats and guides you hire. Sombrero Island also collects a small entrance fee. Amounts change, so bring cash and ask at the port.',
        'spots' => [
            'Masasa Beach' => ['No separate beach fee in the guide we checked. You pay the port fees.', 'From Tingloy Port, ride a tricycle or habal-habal to the jump-off, then walk down the footpath.'],
            'Sombrero Island' => ['A small entrance fee is collected.', 'Join or hire an island-hopping boat at Masasa Beach.'],
            'Maricaban dive sites' => ['You pay the dive shop for the trip. Ask what it includes.', 'Go with a dive shop in Anilao. The boats take about 15 to 30 minutes.'],
            'Mag-asawang Bato' => ['Ask your homestay. A local guide is paid.', 'Hike up with a guide, early in the morning.'],
            'Caban Island' => ['Ask the boatman. You pay for the boat.', 'Hire a boat from Masasa or Tingloy Port. There is no regular trip.'],
            'Batalang Bato Fish Sanctuary' => ['Ask the tourism office. You need permission to dive or snorkel.', 'Arrange it with the municipal tourism office or your homestay.'],
        ],
        'sections' => [
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How to get to Tingloy from Anilao',
                'intro' => 'To get to Tingloy, Batangas from Anilao, take a Montenegro Lines boat from Anilao Port in Mabini to Tingloy Port. The crossing takes about 45 minutes to 1 hour, and there are several trips a day. In the habagat months the boats leave from Talaga Port instead.',
                'items' => [
                    ['name' => 'From Manila to Anilao Port', 'where' => 'About 3 to 4 hours', 'text' => 'Take a bus to the Batangas City Grand Terminal, about 2 to 3 hours, then a jeepney to Anilao Port in Mabini, about 40 minutes to an hour.'],
                    ['name' => 'By boat to Tingloy Port', 'where' => 'About 45 minutes to 1 hour', 'text' => 'Boats often leave only when full, so come early. The last trip back to the mainland left Tingloy at 4 PM as of April 2026.'],
                    ['name' => 'From Tingloy Port to Masasa Beach', 'where' => 'Tricycle or habal-habal', 'text' => 'Sign the logbook at the tricycle terminal for a ride to your homestay or to the Masasa jump-off, then walk down to the beach. Habal-habal also run toward the beach.'],
                ],
                'outro' => 'From Manila, allow about 3.5 to 4.5 hours in total.',
            ],
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Tingloy, Batangas',
                'intro' => 'The main things to do in Tingloy, Batangas are swimming at Masasa Beach, snorkeling at Sombrero Island, diving around Maricaban Island and hiking to the Mag-asawang Bato viewpoint. Tingloy is the only island town in the province. A day is enough for the beach, and one night leaves time for island hopping.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['Swim', 'Masasa Beach, Barangay San Juan', 'The shore is rocky, so wear aqua shoes'],
                        ['Snorkel', 'Sombrero Island', 'Boatmen at Masasa run the trips'],
                        ['Dive', 'Sepok Wall, Kirby\'s Rock and Caban Cove', 'Book with a dive shop in Anilao'],
                        ['Hike', 'Mag-asawang Bato', 'Ask your homestay for a guide and start early'],
                        ['Find a quiet beach', 'Caban Island', 'No regular boat, so hire one'],
                    ],
                ],
                'outro' => 'Overnight camping is not allowed at Masasa Beach. Tents can stay until 6 PM, and visitors sleep in homestays.',
                'links' => [
                    'tourist-spots-in-mabini-batangas' => 'Tourist spots in Mabini, where the boats leave',
                    'tourist-spots-in-batangas' => 'Tourist spots in Batangas',
                ],
            ],
            [
                'eyebrow' => 'Day trip',
                'heading' => 'Can you visit Tingloy, Batangas in one day?',
                'intro' => 'Yes, if you take the 7 AM boat from Anilao Port and the 4 PM boat back. That leaves most of the day for Masasa Beach. Leave Manila before 3 AM. The times are from travel guides updated in 2026, so ask at the port before you cross.',
                'table' => [
                    'head' => ['Time', 'What to do'],
                    'rows' => [
                        ['Before 3 AM', 'Leave Manila for Batangas City, then ride to Anilao Port in Mabini'],
                        ['7 AM', 'Take the boat to Tingloy Port, about 45 minutes to 1 hour'],
                        ['8 AM', 'Ride a tricycle to the Masasa jump-off and walk down to the beach'],
                        ['9 AM to 2 PM', 'Swim at Masasa Beach, or hire a boat to snorkel at Sombrero Island, then have lunch'],
                        ['3 PM', 'Ride back to Tingloy Port and wait for the boat'],
                        ['4 PM', 'Take the last listed boat to Anilao'],
                    ],
                ],
                'outro' => 'Boats back to Anilao were listed at 6, 8 and 10 AM, 12 noon, 1:30 PM and 4 PM. Older guides give an earlier last trip, so confirm it with the crew when you arrive.',
            ],
        ],
        'faq' => [
            'What time is the boat from Anilao to Tingloy?' => 'Travel guides updated in 2026 list boats from Anilao Port at 7, 9 and 11 AM and at 1, 3 and 5 PM. Times change with the weather and the season, so ask at the port.',
            'How long is the boat ride from Anilao to Tingloy?' => 'About 45 minutes to 1 hour from Anilao Port to Tingloy Port.',
        ],
    ],

    'tourist-spots-in-cainta-rizal' => [
        'changed' => '2026-12-24',
        'source' => 'Travel times change with the traffic on Ortigas Avenue Extension.',
        'nav' => 'Quick facts',
        'link_label' => 'Cainta, Rizal: bibingka, the old church and SumBingTik',
        'link_from' => ['tourist-spots-in-rizal', 'tourist-spots-in-taytay-rizal', 'tourist-spots-in-antipolo-city-rizal', 'tourist-spots-in-angono-rizal',
            'tourist-spots-in-binangonan-rizal', 'tourist-spots-in-teresa-rizal', 'tourist-spots-in-morong-rizal', 'tourist-spots-in-baras-rizal',
            'tourist-spots-in-tanay-rizal', 'tourist-spots-in-rodriguez-rizal', 'tourist-spots-in-pililla-rizal'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Cainta, Rizal',
        'facts' => [
            'From Manila' => 'About 17 km: LRT-2 to Marikina-Pasig station, then a jeepney or tricycle',
            'Best time to go' => 'Late November to December 1, for the SumBingTik Festival',
            'Top 3 spots' => 'Cainta Church, Aling Kika\'s bibingka and the Sepoy and Maglalatik monument',
            'Time needed' => 'Half a day',
        ],
        'sections' => [
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Cainta, Rizal',
                'intro' => 'The main things to do in Cainta, Rizal are seeing the Our Lady of Light church, buying bibingka from a brick oven and stopping at the monument at Cainta Junction. The town calls itself the bibingka capital of the Philippines, and half a day is enough for all three.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['See the old church', 'A. Bonifacio Avenue, Barangay San Andres', 'The original facade survived the fire of 1899'],
                        ['Buy Cainta bibingka', 'Aling Kika\'s, Bonifacio Avenue, Barangay Santo Domingo', 'It is sticky like biko and topped with latik'],
                        ['See the Sepoy and Maglalatik monument', 'Cainta Junction', 'View it from the sidewalk, the junction is busy'],
                        ['Join the SumBingTik Festival', 'Around town', 'It ends on December 1, Cainta Day'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-antipolo-city-rizal' => 'Tourist spots in Antipolo',
                    'tourist-spots-in-taytay-rizal' => 'Tourist spots in Taytay',
                    'tourist-spots-in-rizal' => 'Tourist spots in Rizal',
                ],
            ],
        ],
    ],

    'tourist-spots-in-tubao-la-union' => [
        'changed' => '2026-12-24',
        'source' => 'Travel times are estimates. Ask the tourism office in the GAD Building about the road to the falls.',
        'nav' => 'Quick facts',
        'link_label' => 'Tubao, La Union: waterfalls, the church and chichacorn',
        'link_from' => ['tourist-spots-in-la-union', 'tourist-spots-in-agoo-la-union', 'tourist-spots-in-aringay-la-union', 'tourist-spots-in-pugo-la-union',
            'tourist-spots-in-rosario-la-union', 'tourist-spots-in-santo-tomas-la-union', 'tourist-spots-in-caba-la-union', 'tourist-spots-in-bauang-la-union',
            'tourist-spots-in-burgos-la-union'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Tubao, La Union',
        'facts' => [
            'From Manila' => 'Bus to Rosario, about 5 hours, then a tricycle or jeepney, about 30 minutes',
            'Best time to go' => 'November to April, or May 14 and 15 for the Mais Festival',
            'Top 3 spots' => 'Sangbay and Lang-ay Falls, St. Isidore Church and the town plaza',
            'What to buy' => 'Chichacorn and banana chips',
        ],
        'sections' => [
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Tubao, La Union',
                'intro' => 'The main things to do in Tubao, La Union are visiting Sangbay and Lang-ay Falls, seeing the church that looks like the Baguio Cathedral and buying chichacorn in the poblacion. Tubao is a small farm town inland from Agoo, so a few hours is enough, or half a day with the falls.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['See the waterfalls', 'Barangay Rizal, about 8 to 9 km from the town hall', 'Ask for a guide at the barangay hall'],
                        ['Visit St. Isidore the Farmer Church', 'Poblacion', 'About 100 meters from the municipal hall'],
                        ['Rest under the acacias', 'Town plaza', 'Best in the late afternoon'],
                        ['Stop for the river view', 'Anduyan Bridge', 'It is on the way to the falls'],
                        ['Buy chichacorn', 'Pasalubong center, GAD Building', 'Open about 8 am to 4 pm'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-agoo-la-union' => 'Tourist spots in Agoo',
                    'tourist-spots-in-pugo-la-union' => 'Tourist spots in Pugo',
                    'tourist-spots-in-la-union' => 'Tourist spots in La Union',
                ],
            ],
        ],
    ],

    'tourist-spots-in-santa-cruz-laguna' => [
        'changed' => '2026-12-31',
        'source' => 'Travel times are estimates and change with traffic. Festival dates move from year to year.',
        'nav' => 'Quick facts',
        'link_label' => 'Santa Cruz, Laguna: the capitol, the church and kesong puti',
        'link_from' => ['tourist-spots-in-laguna', 'tourist-spots-in-pagsanjan-laguna', 'tourist-spots-in-pila-laguna', 'tourist-spots-in-lumban-laguna',
            'tourist-spots-in-magdalena-laguna', 'tourist-spots-in-victoria-laguna', 'tourist-spots-in-liliw-laguna', 'tourist-spots-in-nagcarlan-laguna',
            'tourist-spots-in-paete-laguna', 'tourist-spots-in-pakil-laguna', 'tourist-spots-in-calauan-laguna', 'tourist-spots-in-los-banos-laguna'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Santa Cruz, Laguna',
        'facts' => [
            'From Manila' => 'About 87 km, 2.5 to 3.5 hours by bus from Cubao, Buendia or Alabang',
            'Best time to go' => 'January to April, with the Anilag Festival in mid-March',
            'Top 3 spots' => 'Santa Cruz Church, the Provincial Capitol and the Bagumbayan kesong puti stalls',
            'Known for' => 'Kesong puti, white cheese of carabao\'s milk',
        ],
        'sections' => [
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Santa Cruz, Laguna',
                'intro' => 'The main things to do in Santa Cruz, Laguna are seeing the Immaculate Conception church, walking to the Provincial Capitol and buying kesong puti in Barangay Bagumbayan. Santa Cruz is the capital of the province, and it works best as a base for Pila, Pagsanjan and Lumban.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['See Santa Cruz Church', 'Pedro Guevarra Street, near the plaza', 'On this site since 1608, rebuilt from 1948'],
                        ['Visit the Provincial Capitol', 'P. Guevarra Street', 'The same street as the church'],
                        ['Buy kesong puti', 'Bagumbayan Road, about 2 km from the center', 'Bring a cooler and make it the last stop'],
                        ['Go to the Anilag Festival', 'Capitol grounds', 'About a week in mid-March'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-pagsanjan-laguna' => 'Tourist spots in Pagsanjan',
                    'tourist-spots-in-pila-laguna' => 'Tourist spots in Pila',
                    'tourist-spots-in-lumban-laguna' => 'Tourist spots in Lumban',
                    'tourist-spots-in-laguna' => 'Tourist spots in Laguna',
                ],
            ],
        ],
    ],

    'tourist-spots-in-plaridel-bulacan' => [
        'changed' => '2026-12-24',
        'source' => 'Travel times are estimates and change with traffic.',
        'nav' => 'Quick facts',
        'link_label' => 'Plaridel, Bulacan: the 1602 church and the horse festival',
        'link_from' => ['tourist-spots-in-bulacan', 'tourist-spots-in-pulilan-bulacan', 'tourist-spots-in-malolos-bulacan', 'tourist-spots-in-baliuag-bulacan',
            'tourist-spots-in-guiguinto-bulacan', 'tourist-spots-in-calumpit-bulacan', 'tourist-spots-in-bustos-bulacan', 'tourist-spots-in-balagtas-bulacan',
            'tourist-spots-in-bocaue-bulacan', 'tourist-spots-in-san-rafael-bulacan', 'tourist-spots-in-hagonoy-bulacan'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Plaridel, Bulacan',
        'facts' => [
            'From Manila' => 'About 41 km: 1 to 1.5 hours by car, or 1.5 to 2 hours by bus and jeepney',
            'Best time to go' => 'December 29, for the horse festival',
            'Top 3 spots' => 'Santiago Apostol Church, Simborio Chapel and the Battle of Quingua Monument',
            'Old name' => 'Quingua, until 1936',
        ],
        'sections' => [
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Plaridel, Bulacan',
                'intro' => 'The main things to do in Plaridel, Bulacan are seeing the Santiago Apostol Church, begun in 1602, the small Simborio Chapel near it and the monument to the 1899 Battle of Quingua. Come on December 29 to see horses and calesas bring the image of Saint James to town.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['See Santiago Apostol Church', 'Poblacion', 'Look for the Moorish trefoil arch and the 1961 marker'],
                        ['See Simborio Chapel', 'Near the church', 'A low octagonal chapel, believed to be from the 1800s'],
                        ['Visit the Battle of Quingua Monument', 'Barangay Agnaya', 'A short tricycle ride from the center'],
                        ['Watch the horse festival', 'From Barangay Sipat to the poblacion', 'December 29, with a race in the afternoon'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-pulilan-bulacan' => 'Tourist spots in Pulilan, 2 km away',
                    'tourist-spots-in-malolos-bulacan' => 'Tourist spots in Malolos',
                    'tourist-spots-in-bulacan' => 'Tourist spots in Bulacan',
                ],
            ],
        ],
    ],

    'tourist-spots-in-magalang-pampanga' => [
        'changed' => '2026-12-24',
        'source' => 'Travel times are estimates and change with traffic. Register and hire a guide before you hike.',
        'nav' => 'Quick facts',
        'link_label' => 'Magalang, Pampanga: Mount Arayat\'s North Peak and tamarind sweets',
        'link_from' => ['tourist-spots-in-pampanga', 'tourist-spots-in-arayat-pampanga', 'tourist-spots-in-angeles-pampanga', 'tourist-spots-in-mabalacat-pampanga',
            'tourist-spots-in-mexico-pampanga', 'tourist-spots-in-san-fernando-pampanga', 'tourist-spots-in-porac-pampanga', 'tourist-spots-in-candaba-pampanga',
            'tourist-spots-in-bacolor-pampanga', 'tourist-spots-in-guagua-pampanga'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Magalang, Pampanga',
        'facts' => [
            'From Manila' => 'About 107 km: 2 to 2.5 hours by car, or a bus to Angeles or Dau and a jeepney',
            'Best time to go' => 'November to May for hiking, August for Pyestang Camaru',
            'Top 3 spots' => 'Mount Arayat North Peak, Banal a Bunduk and San Bartolome Church',
            'What to buy' => 'Tamarind candy and pastillas de leche',
        ],
        'sections' => [
            [
                'eyebrow' => 'What to do',
                'heading' => 'Things to do in Magalang, Pampanga',
                'intro' => 'The main things to do in Magalang, Pampanga are hiking to the North Peak, the highest point of Mount Arayat, walking the Stations of the Cross at Banal a Bunduk and seeing San Bartolome Church. The hike takes about eight to nine hours up and down, and the rest fits in half a day.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['Hike the North Peak', 'Barangay Ayala, through the state university', 'Bring all your water, there is none on the mountain'],
                        ['Walk Banal a Bunduk', 'Sitio Orchard, Barangay Ayala', 'Busiest in Holy Week'],
                        ['See San Bartolome Church', 'Facing the town plaza', 'Built in 1866, with its feast on August 24'],
                        ['Find a heliograph tower', 'Barangay Santa Cruz', 'A Spanish-era tower for signals made with sunlight'],
                        ['Buy tamarind sweets', 'Town center', 'The town calls itself the Sweet Tamarind Capital'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-arayat-pampanga' => 'Tourist spots in Arayat, on the other side of the mountain',
                    'tourist-spots-in-angeles-pampanga' => 'Tourist spots in Angeles',
                    'tourist-spots-in-pampanga' => 'Tourist spots in Pampanga',
                ],
            ],
        ],
        'faq' => [
            'Where is Magalang, Pampanga?' => 'Magalang is on the northern slopes of Mount Arayat, about 107 km from Manila by road. You reach it through Angeles or Mabalacat.',
        ],
    ],

    'tourist-spots-in-aringay-la-union' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'Aringay Beach',
        'link_label' => 'Aringay, La Union: the beach, lagoons and old tunnel',
        'link_from' => ['tourist-spots-in-la-union', 'tourist-spots-in-agoo-la-union', 'tourist-spots-in-caba-la-union', 'tourist-spots-in-bauang-la-union', 'tourist-spots-in-santo-tomas-la-union'],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Aringay, La Union?',
                'intro' => 'Aringay is a town in La Union, not in Pangasinan. It is on the MacArthur Highway between Agoo and Caba, about 26 km south of San Fernando City. It was organized under Pangasinan in 1741, which is why old records name that province, and became part of La Union in 1850.',
            ],
            [
                'eyebrow' => 'The beach',
                'heading' => 'Aringay Beach',
                'intro' => 'The main beach in Aringay is Samara Beach, about 6 km of black to gray sand in Barangay Samara, facing Lingayen Gulf. People come to swim, camp, go boating and play beach games. It is a quiet village shore, not a surf town or a white sand beach.',
                'items' => [
                    ['name' => 'What to expect', 'where' => 'Barangay Samara', 'text' => 'Dark sand, an open view of the gulf and farm fields behind the shore, planted with tobacco in the dry season and rice in the rainy season. Bring your own food and water.', 'map' => 'Samara, Aringay, La Union'],
                    ['name' => 'How to get there', 'where' => 'From the public market', 'text' => 'Get off the bus or jeepney at the Aringay public market on the highway, then hire a tricycle to Samara. Agree on the ride back before the driver leaves.'],
                    ['name' => 'When to go', 'where' => 'November to May', 'text' => 'These are the dry months. From June to October, check the weather and the waves before you swim.'],
                ],
                'links' => [
                    'tourist-spots-in-bauang-la-union' => 'Tourist spots in Bauang, for more beach resorts',
                    'tourist-spots-in-la-union' => 'Tourist spots in La Union',
                ],
            ],
        ],
        'faq' => [
            'Is Aringay in La Union or Pangasinan?' => 'Aringay is in La Union, between Agoo and Caba. It was once under Pangasinan and became part of La Union in 1850.',
            'Does Aringay have a beach?' => 'Yes. Samara Beach is about 6 km of black to gray sand on Lingayen Gulf. A tricycle from the public market takes you there.',
        ],
    ],

    'tourist-spots-in-valencia-bohol' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'About Valencia',
        'instead' => [
            'text' => 'Looking for Valencia near Dumaguete, with Casaroro Falls?',
            'slug' => 'tourist-spots-in-valencia-negros-oriental',
            'label' => 'See our Valencia, Negros Oriental guide',
        ],
        'link_label' => 'Valencia, Bohol: Badiang Spring, the church and the Sunday market',
        'link_from' => ['tourist-spots-in-bohol', 'tourist-spots-in-jagna-bohol', 'tourist-spots-in-loay-bohol'],
        'facts_heading' => 'Quick Facts About Valencia, Bohol',
        'facts' => [
            'Where' => 'South coast of Bohol',
            'Distance' => 'About 42 to 46 km from Tagbilaran',
            'Population' => '28,535 (2024 census)',
            'Barangays' => '35',
            'Fiesta' => 'Third weekend of January, Santo Niño',
            'Market day' => 'Sunday',
        ],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Valencia, Bohol and what is it known for?',
                'intro' => 'Valencia, Bohol is a town on the south coast of the island, about 42 to 46 km east of Tagbilaran on the road to Jagna. It is known for the spring-fed pools of Badiang Spring, a Santo Niño church with an unpainted interior, and its Sunday market. The bus from Tagbilaran takes about 1 to 1.5 hours.',
                'outro' => 'The town was first called Panangatan and was part of Dimiao until 1867.',
                'links' => [
                    'tourist-spots-in-jagna-bohol' => 'Tourist spots in Jagna, farther east on the same road',
                    'tourist-spots-in-loay-bohol' => 'Tourist spots in Loay, on the way from Tagbilaran',
                    'tourist-spots-in-bohol' => 'Tourist spots in Bohol',
                ],
            ],
        ],
        'faq' => [
            'Where is Valencia, Bohol?' => 'Valencia is on the south coast of Bohol, about 42 to 46 km east of Tagbilaran on the road to Jagna.',
        ],
    ],

    'tourist-spots-in-angono-rizal' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'About Angono',
        'link_label' => 'Angono, Rizal: art museums, murals and the Higantes',
        'link_from' => ['tourist-spots-in-rizal', 'tourist-spots-in-binangonan-rizal', 'tourist-spots-in-taytay-rizal', 'tourist-spots-in-cainta-rizal',
            'tourist-spots-in-antipolo-city-rizal', 'tourist-spots-in-morong-rizal'],
        'facts_heading' => 'Quick Facts About Angono, Rizal',
        'facts' => [
            'Where' => 'Rizal, on Laguna de Bay',
            'Known as' => 'Art capital of the Philippines',
            'Population' => '134,975 (2024 census)',
            'Barangays' => '10',
            'Festival' => 'Higantes, November',
            'Next to' => 'Taytay and Binangonan',
        ],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Angono, Rizal and what is it known for?',
                'intro' => 'Angono, Rizal is a lakeshore town about 29 km east of Manila, between Taytay and Binangonan. It calls itself the art capital of the Philippines: National Artists Botong Francisco and Lucio San Pedro came from here. People visit for the family art museums, the street murals and the Higantes Festival in November.',
                'outro' => 'The Angono-Binangonan Petroglyphs, the oldest known rock art in the country, are just over the town line in Barangay Bilibiran, Binangonan.',
                'links' => [
                    'tourist-spots-in-binangonan-rizal' => 'Tourist spots in Binangonan, with the petroglyphs',
                    'tourist-spots-in-antipolo-city-rizal' => 'Tourist spots in Antipolo',
                    'tourist-spots-in-rizal' => 'Tourist spots in Rizal',
                ],
            ],
        ],
        'faq' => [
            'Where is Angono, Rizal?' => 'Angono is on the shore of Laguna de Bay in Rizal, between Taytay and Binangonan, about 29 km east of Manila.',
            'Why is Angono called the art capital of the Philippines?' => 'It is the hometown of National Artists Carlos "Botong" Francisco and Lucio San Pedro, and many artist families still work here. Several run their own galleries.',
        ],
    ],

    'tourist-spots-in-orani-bataan' => [
        'changed' => '2027-01-01',
        'nav' => 'About Orani',
        'source' => 'Travel times are estimates and change with traffic. Sign in and hire a guide in Tala before you hike.',
        'link_label' => 'Orani, Bataan: the basilica, Tala and Mount Natib',
        'link_from' => ['tourist-spots-in-bataan', 'tourist-spots-in-balanga-bataan', 'tourist-spots-in-abucay-bataan', 'tourist-spots-in-samal-bataan',
            'tourist-spots-in-hermosa-bataan', 'tourist-spots-in-dinalupihan-bataan', 'tourist-spots-in-pilar-bataan', 'tourist-spots-in-morong-bataan',
            'tourist-spots-in-limay-bataan', 'tourist-spots-in-mariveles-bataan'],
        'facts_heading' => 'Quick Facts About Orani, Bataan',
        'facts' => [
            'From Manila' => 'About 110 km, 2.5 to 3 hours by bus',
            'From Balanga' => '14 km north, by jeepney',
            'Population' => '72,941 (2024 census)',
            'Barangays' => '29',
            'Fiesta' => 'Second Sunday of October, Our Lady of the Rosary',
            'Best time to go' => 'December to May for Mount Natib',
        ],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Orani, Bataan and what is it known for?',
                'intro' => 'Orani, Bataan is a fishing town on Manila Bay, 14 km north of Balanga and about 110 km from Manila. It is known for the only minor basilica in Bataan, for the crabs and prawns of its fishponds and for Barangay Tala, where the usual trail up Mount Natib starts.',
                'table' => [
                    'head' => ['What to do', 'Where', 'Good to know'],
                    'rows' => [
                        ['Visit Orani Church', 'Poblacion', 'A minor basilica since 2019. Ask at the parish office about the museum.'],
                        ['See the view from Tala', 'Barangay Tala', 'About 20 to 30 minutes by tricycle from the Orani crossing'],
                        ['Hike Mount Natib', 'Trail from Barangay Tala', 'A major climb, about four to five hours to the summit'],
                        ['Buy crabs and prawns', 'Orani Public Market', 'Come early and bring a cooler'],
                    ],
                ],
                'links' => [
                    'tourist-spots-in-balanga-bataan' => 'Tourist spots in Balanga',
                    'tourist-spots-in-abucay-bataan' => 'Tourist spots in Abucay',
                    'tourist-spots-in-samal-bataan' => 'Tourist spots in Samal',
                    'tourist-spots-in-bataan' => 'Tourist spots in Bataan',
                ],
            ],
        ],
        'faq' => [
            'Where is Orani, Bataan?' => 'Orani is on the Manila Bay side of Bataan, 14 km north of Balanga and about 110 km from Manila.',
            'How do I get to Orani from Manila?' => 'Take a bus bound for Balanga or Mariveles from Cubao, Pasay or Avenida and get off at the Orani crossing, about 2.5 to 3 hours away. Tricycles go from there into town or up to Tala.',
        ],
    ],

    'tourist-spots-in-gapan-nueva-ecija' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'nav' => 'Fees and directions',
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Gapan, Nueva Ecija',
        'facts' => [
            'From Manila' => 'About 2.5 to 3 hours on a Cabanatuan-bound bus from Cubao or Avenida, about 93 km',
            'By car' => 'About 2 to 2.5 hours, by NLEX and the Santa Rita exit',
            'Entrance fees' => 'None to see the basilica, the old streets or the plaza',
            'Best time to go' => 'A weekday, late enough to see Lumang Gapan lit after dark. Holy Week and May 1 are busy.',
            'Time needed' => 'Half a day',
            'One-day budget' => 'Plan for the bus both ways, short tricycle rides, meals and any plaza rides',
        ],
        'spots_heading' => 'Entrance fees and how to get to each spot in Gapan',
        'spots_intro' => 'All three spots are free to see. The basilica and Lumang Gapan are across the street from each other, so you can walk between them.',
        'spots' => [
            'Minor Basilica and National Shrine of La Virgen Divina Pastora (Gapan Church)' => ['Free','Get off the bus in Gapan and take a tricycle to the church.'],
            'Lumang Gapan (Old Gapan)' => ['Free to walk. Most houses are private homes, so view them from the street.', 'Cross the street from the basilica.'],
            'Gapan City Plaza' => ['Free. Rides and food are paid.', 'Take a tricycle, and go after sunset when the lights are on.'],
        ],
        'sections' => [
            [
                'eyebrow' => 'One day',
                'heading' => 'What is a good one-day plan for Gapan?',
                'intro' => 'Leave Manila after breakfast, see the basilica, have a late lunch, then walk Lumang Gapan in the afternoon. Stay until dark for the lit houses and the plaza. Ask about the last bus back before you start.',
                'links' => ['tourist-spots-in-nueva-ecija' => 'Tourist spots in Nueva Ecija', 'tourist-spots-in-cabanatuan-nueva-ecija' =>'Tourist spots in Cabanatuan City'],
            ],
        ],
    ],

    'tourist-spots-in-amadeo-cavite' => [
        'changed' => '2026-12-29',
        'checked' => 'December 2026',
        'nav' => 'About Amadeo',
        'link_label' => 'Amadeo, Cavite: the coffee town beside Tagaytay',
        'link_from' => ['restaurant-in-tagaytay', 'tourist-spots-in-naic-cavite', 'tourist-spots-in-maragondon-cavite', 'tourist-spots-in-tagaytay-city-cavite',
            'tourist-spots-in-silang-cavite', 'tourist-spots-in-indang-cavite', 'tourist-spots-in-cavite'],
        'facts_first' => true,
        'facts_heading' => 'Quick Facts About Amadeo, Cavite',
        'facts' => [
            'From Manila' => 'About 2 to 3 hours: a Tagaytay-bound bus from PITX, then a jeepney to Amadeo',
            'Best time to go' => 'December to May, the dry months. Pahimis is usually in February.',
            'Entrance fees' => 'Free at the mural and the church. Balite Falls is paid. Ask about the farm tour when you book.',
            'One-day budget' => 'Plan for the bus, jeepneys, a tricycle, lunch and coffee, and Balite Falls if you swim',
            'Province' => 'Cavite, in the uplands',
            'Known as' => 'Coffee capital of the Philippines',
            'Population' => '44,190 (2024 census)',
            'Barangays' => '26',
            'Festival' => 'Pahimis Festival, usually February',
            'Next to' => 'Tagaytay and Silang',
        ],
        'spots_heading' => 'Entrance fees and how to get to each spot in Amadeo',
        'spots_intro' => 'The town spots in Amadeo are free to see. Balite Falls is privately run and charges an entrance fee, and the farm tour has to be booked. Amounts change, so ask before you go.',
        'spots' => [
            'Cafe Amadeo' => ['Free to go in. You pay for coffee and beans.', 'Take a jeepney from Tagaytay to Amadeo, then ask for Cafe Amadeo.'],
            'Amadeo Coffee Culture and Heritage Mural' => ['Free', 'On Crisanto M. de los Reyes Avenue. Stop on the way to Cafe Amadeo.'],
            'St. Mary Magdalene Parish Church' => ['Free', 'In the town center (poblacion), which you can cover on foot.'],
            'Balite Falls' => ['Paid. Guides differ on the amount and the hours, so confirm that it is open.', 'In Barangay Banay-Banay, 20 to 25 minutes from Tagaytay by car. Jeepneys can drop you at the entrance road.'],
            'Nurture Farmacy' => ['By booked tour. Ask Nurture Wellness Village what it costs.','In Talon, on the Amadeo side of the Tagaytay boundary. Ask for directions when you book.'],
        ],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Amadeo, Cavite: the coffee town beside Tagaytay',
                'intro' => 'Amadeo, Cavite is a small upland town between Tagaytay and Silang, about 1.5 to 2 hours from Manila by car. It is known for coffee, which farmers have grown here since the late 1800s. Most visitors come from Tagaytay, 20 to 30 minutes away, for half a day.',
                'links' => [
                    'restaurant-in-tagaytay' => 'Where to eat in Tagaytay',
                    'tourist-spots-in-tagaytay-city-cavite' => 'Tourist spots in Tagaytay',
                    'tourist-spots-in-silang-cavite' => 'Tourist spots in Silang',
                    'tourist-spots-in-cavite' => 'Tourist spots in Cavite',
                ],
            ],
        ],
        'faq' => [
            'Where is Amadeo, Cavite?' => 'Amadeo is in the uplands of Cavite, between Tagaytay and Silang. By car it is about 1.5 to 2 hours from Manila.',
            'What is Amadeo known for?' => 'Coffee. The town calls itself the coffee capital of the Philippines and holds the Pahimis Festival to give thanks for the harvest. The Pahimis blend from Cafe Amadeo is the coffee to take home.',
            'Is Amadeo near Tagaytay?' => 'Yes. Amadeo is right next to Tagaytay, about 20 to 30 minutes by road. Jeepneys connect the two.',
        ],
    ],

    'tourist-spots-in-urbiztondo-pangasinan' => [
        'changed' => '2026-12-23',
        'checked' => 'December 2026',
        'nav' => 'About Urbiztondo',
        'replaces_getting' => true,
        'instead' => [
            'text' => 'Looking for Urbiztondo Beach, the surf beach in San Juan, La Union?',
            'slug' => 'tourist-spots-in-san-juan-la-union',
            'label' => 'See our San Juan, La Union guide',
        ],
        'link_label' => 'Urbiztondo, Pangasinan: where it is and what to see',
        'link_from' => ['tourist-spots-in-pangasinan', 'tourist-spots-in-san-carlos-city-pangasinan', 'tourist-spots-in-bayambang-pangasinan', 'tourist-spots-in-mangatarem-pangasinan',
            'tourist-spots-in-basista-pangasinan', 'tourist-spots-in-aguilar-pangasinan'],
        'sections' => [
            [
                'eyebrow' => 'About the town',
                'heading' => 'Where is Urbiztondo and how do you get there?',
                'intro' => 'Urbiztondo is a rice-farming town in Pangasinan, just south of San Carlos City. It is about 193 km from Manila and 35 km from Lingayen. To get there, take a bus to San Carlos City, about 4 to 5 hours from Manila, then a jeepney or tricycle south to Urbiztondo.',
                'items' => [
                    ['name' => 'By bus from Manila', 'where' => 'About 4 to 5 hours to San Carlos City', 'text' => 'Get off in San Carlos City, then take a jeepney or tricycle south to Urbiztondo.'],
                    ['name' => 'By car from San Carlos City', 'where' => 'About 20 to 30 minutes', 'text' => 'Drive south from San Carlos City. Roads also link the town with Bayambang and Mangatarem.'],
                    ['name' => 'Around town', 'where' => 'Tricycle', 'text' => 'Tricycles are the main way around the town center and the barangays.'],
                ],
                'outro' => 'Urbiztondo borders San Carlos City, Aguilar, Bayambang, Basista and Mangatarem. It is named after Antonio de Urbiztondo, the Spanish governor general from 1850 to 1853.',
            ],
        ],
        'faq' => [
            'Where is Urbiztondo?' => 'Urbiztondo is a town in Pangasinan, just south of San Carlos City and about 193 km from Manila. Urbiztondo Beach, the surf beach, is a different place: it is in San Juan, La Union.',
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

    // the main page for "restaurant in vermosa" is /restaurant-in-vermosa: this one points to it
    'restaurant-in-vermosa-cavite' => [
        'changed' => '2026-12-23',
        'instead' => ['text' => 'Want to know which building each restaurant is in, and how to get to the mall? See our main guide:', 'slug' => 'restaurant-in-vermosa', 'label' => 'Restaurant in Vermosa'],
        'sections' => [],
    ],

    'restaurant-in-vermosa' => [
        'changed' => '2026-12-31',
        'checked' => 'December 2026',
        'nav' => 'Ten to try',
        'link_label' => 'Restaurant in Vermosa: where to eat, by building',
        'link_from' => ['restaurant-in-vermosa-cavite', 'restaurant-in-imus', 'restaurant-in-cavite', 'restaurant-in-dasmarinas-cavite', 'restaurant-in-evia',
            'restaurant-in-evia-mall', 'restaurant-in-dasma', 'restaurant-in-sm-dasma', 'restaurant-in-alabang', 'restaurant-in-tagaytay', 'tourist-spots-in-cavite'],
        'sections' => [
            [
                'eyebrow' => 'Top 10 picks',
                'heading' => 'Which restaurant in Vermosa should you choose?',
                'intro' => 'For a restaurant in Vermosa, choose Mesa or Siklab+ for Filipino food, Texas Roadhouse for steak, Ramen Nagi for ramen and The Morning After for coffee and breakfast. All ten here are listed at Ayala Malls Vermosa in Imus, Cavite. The list is in no order.',
                'table' => [
                    'head' => ['Restaurant', 'Food', 'Where in the mall', 'Listed hours'],
                    'numbered' => true,
                    'rows' => [
                        ['Texas Roadhouse', 'Steak and ribs', 'Building E, ground floor', 'Monday to Thursday 11 am to 9 pm, Friday to Sunday from 10 am'],
                        ['Mesa', 'Filipino', 'Building B', 'Ask the restaurant'],
                        ['Siklab+', 'Filipino', 'Building D, ground floor', 'Daily, 10 am to 9 pm'],
                        ['Gerry\'s Grill', 'Filipino grills', 'Ask at the directory', 'Ask the restaurant'],
                        ['Ramen Nagi', 'Ramen', 'Ground floor, units F-12 and F-17', 'Daily, about 10 am to 10 pm'],
                        ['Denny\'s', 'American diner', 'Building E, ground floor', 'Ask the restaurant'],
                        ['Modern Shang', 'Chinese', 'Building E, ground floor', 'Ask the restaurant'],
                        ['Italianni\'s', 'Italian-American', 'Ask at the directory', 'Ask the restaurant'],
                        ['Romantic Baboy', 'Korean grill', 'Ask at the directory', 'Ask the restaurant'],
                        ['The Morning After', 'Café', 'Central Park', 'Weekdays 8 am to 10 pm, weekends from 7 am'],
                    ],
                ],
            ],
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
            'Is there a Filipino restaurant in Vermosa?' => 'Yes. Mesa is in Building B and Siklab+ is on the ground floor of Building D. Gerry\'s Grill is also listed at the mall.',
            'Is Vermosa in Cavite?' => 'Yes. Ayala Malls Vermosa is on Daang Hari Road in Imus, Cavite.',
        ],
    ],

    'tourist-spots-in-san-juan-metro-manila' => [
        'changed' => '2026-12-31',
        'nav' => 'Quick answer',
        'source' => 'Museum hours can change, so check before you go.',
        'lede' => 'Start at the Pinaglabanan Shrine and its two museums, then see the Santuario del Santo Cristo and shop in Greenhills. Half a day is enough for the history stops.',
        'sections' => [
            [
                'eyebrow' => 'Quick answer',
                'heading' => 'What are the best tourist spots in San Juan, Metro Manila?',
                'intro' => 'The tourist spots to see first in San Juan, Metro Manila are the Pinaglabanan Shrine, the Museo El Deposito beside it and the Santuario del Santo Cristo. Half a day covers all three. Take the LRT-2 to J. Ruiz station, then a jeepney or tricycle to the shrine.',
                'items' => [
                    ['name' => 'Pinaglabanan Shrine', 'where' => 'N. Domingo Street', 'text' => 'The memorial park of the Battle of San Juan del Monte on August 30, 1896, with the Museo ng Katipunan inside.', 'map' => 'Pinaglabanan Shrine, San Juan, Metro Manila'],
                    ['name' => 'Museo El Deposito', 'where' => 'Pinaglabanan Shrine', 'text' => 'A museum on top of the old underground reservoir that supplied Manila with water.', 'map' => 'Museo El Deposito, San Juan, Metro Manila'],
                    ['name' => 'Santuario del Santo Cristo', 'where' => 'F. Blumentritt Street', 'text' => 'A Dominican church founded in the early 1600s and rebuilt more than once. The present building was begun in 1963.', 'map' => 'Santuario del Santo Cristo, San Juan, Metro Manila'],
                ],
            ],
        ],
    ],

    'tourist-spots-in-quirino' => [
        'changed' => '2026-12-31',
        'nav' => 'Quick answer',
        'lede' => 'This guide covers Quirino province in Cagayan Valley. Start with the Aglipay Caves, Governor\'s Rapids and the Siitan River.',
        'source' => 'Travel times are estimates. The caves and river trips need a guide.',
        'sections' => [
            [
                'eyebrow' => 'Quick answer',
                'heading' => 'What are the best tourist spots in Quirino?',
                'intro' => 'The three tourist spots to see first in Quirino province are the Aglipay Caves, Governor\'s Rapids in Maddela and the Siitan River in Nagtipunan. The bus from Manila takes about 8 to 10 hours. Plan two full days, and go from February to May, when the rivers are clear.',
                'photos' => [
                    ['src' => '/storage/rg-media/places/quirino-provincial-museum-cabarroguis.jpg', 'alt' => 'The Quirino Provincial Museum in Cabarroguis, the capital of Quirino',
                        'credit' => 'Photo: Ralff Nestor Nacor, Wikimedia Commons (CC BY-SA 4.0)', 'credit_url' => 'https://commons.wikimedia.org/wiki/File:Quirino_Province_Museum_%26_Library,_Jun_2026_(1).jpg'],
                ],
                'items' => [
                    ['name' => 'Aglipay Caves', 'where' => 'Barangay Villa Ventura, Aglipay', 'text' => 'Limestone caves with eight chambers open for guided tours, some of them easy enough for beginners.', 'map' => 'Aglipay Caves, Quirino'],
                    ['name' => 'Governor\'s Rapids', 'where' => 'Barangay Divisoria Sur, Maddela', 'text' => 'A river trip by boat and tube between limestone walls, with a natural pool to swim in.', 'map' => 'Governor\'s Rapids, Maddela, Quirino'],
                    ['name' => 'Siitan River', 'where' => 'Ponggo, Nagtipunan', 'text' => 'A wooden canoe ride through a gorge with walls more than 100 feet high.', 'map' => 'Siitan River, Nagtipunan, Quirino'],
                ],
            ],
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How do you get to Quirino from Manila?',
                'intro' => 'Take an overnight bus to Maddela, from Cubao or Sampaloc. The trip takes about 8 to 10 hours and passes Diffun, Cabarroguis and Aglipay. You can also ride any Cagayan Valley bus to Santiago City in Isabela and change to a van, which reaches the Aglipay Caves in about 1 hour and Maddela in about 2 hours.',
            ],
        ],
    ],

    'tourist-spots-in-camiguin' => [
        'changed' => '2026-12-29',
        'nav' => 'Quick answer',
        'source' => 'Travel times are estimates. Check flights and ferry trips before you go: they change with the season and the weather.',
        'sections' => [
            [
                'eyebrow' => 'Quick answer',
                'heading' => 'What are the best tourist spots in Camiguin?',
                'intro' => 'The three tourist spots to see first in Camiguin are White Island, the Sunken Cemetery and Katibawasan Falls. Fly in from Cebu, or take the ferry from Balingoan in Misamis Oriental to Benoni port. Two full days are enough for the main sights, and March to May is the driest time.',
                'photos' => [
                    ['src' => '/storage/rg-media/places/white-island-mambajao.jpg', 'alt' => 'Visitors on the White Island sandbar in Camiguin, with the island\'s volcanoes behind',
                        'credit' => 'Photo: Wilborne Ian Lustre, Wikimedia Commons (CC BY-SA 4.0)', 'credit_url' => 'https://commons.wikimedia.org/wiki/File:The_White_Island_of_Camiguin.jpg'],
                    ['src' => '/storage/rg-media/places/sunken-cemetery-catarman.jpg', 'alt' => 'The cross of the Sunken Cemetery in Catarman, Camiguin',
                        'credit' => 'Photo: Wolfgang Hägele, Wikimedia Commons (CC BY-SA 3.0)', 'credit_url' => 'https://commons.wikimedia.org/wiki/File:Sunken_cemetery_Camiguin.jpg'],
                ],
                'items' => [
                    ['name' => 'White Island', 'where' => 'Off Yumbing, Mambajao', 'text' => 'A bare sandbar of white sand, a short boat ride from the shore, with Mount Hibok-Hibok behind it.', 'map' => 'White Island, Mambajao, Camiguin'],
                    ['name' => 'Sunken Cemetery', 'where' => 'Bonbon, Catarman', 'text' => 'A large cross in the sea marks the old cemetery that sank when Mount Vulcan erupted in 1871.', 'map' => 'Sunken Cemetery, Catarman, Camiguin'],
                    ['name' => 'Katibawasan Falls', 'where' => 'Mambajao', 'text' => 'A waterfall of about 70 meters that drops into a cold pool where you can swim.', 'map' => 'Katibawasan Falls, Mambajao, Camiguin'],
                ],
            ],
            [
                'eyebrow' => 'Getting there',
                'heading' => 'How do you get to Camiguin?',
                'intro' => 'By air, fly from Cebu to Camiguin Airport in Mambajao, in under an hour. By sea, fly to Laguindingan Airport near Cagayan de Oro, take a bus from the city to Balingoan port (about 2 to 3 hours), then the ferry to Benoni port (about 1 to 2 hours). The boats stop in the late afternoon, so land early in the day.',
            ],
        ],
    ],

    'tourist-spots-in-teresa-rizal' => [
        'changed' => '2026-12-24',
        'nav' => 'Quick answer',
        'source' => 'Check the road and the traffic before you go.',
        'sections' => [
            [
                'eyebrow' => 'Quick answer',
                'heading' => 'What can you see in Teresa, Rizal?',
                'intro' => 'Teresa is a small valley town between Antipolo and Morong, best seen as a stop of about an hour. Visit the barn-style St. Rose of Lima Church and eat at the public market, then go on to Morong, Baras or Tanay. From Manila, take the LRT-2 to Antipolo Station, then a Pililla-bound minibus from SM Masinag.',
            ],
        ],
    ],

    'resort-in-davao' => [
        'changed' => '2026-12-24',
        'nav' => 'Quick answer',
        'source' => 'Boat times are estimates. Message the resort before you travel.',
        'sections' => [
            [
                'eyebrow' => 'Quick answer',
                'heading' => 'Where should you stay for a resort in Davao?',
                'intro' => 'For a beach resort, stay on Samal Island, about 15 minutes by boat from the Sasa area of Davao City. For food, museums and the night market, stay downtown near San Pedro Street. For flights and the boats to Samal, stay in Lanang. For cool air and gardens, go up to Eden Nature Park in Toril.',
            ],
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
