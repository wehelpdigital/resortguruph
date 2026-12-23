<?php
// Travel essentials pages (/travel-essentials). Written for the site from the official sources
// listed on each guide; "checked" is the date the facts were last checked against them.
// House rules: no prices or peso amounts, no em dashes.
return [
    'updated' => '2026-12-01',

    'hub' => [
        'title' => 'Philippines travel essentials',
        'meta_title' => 'Philippines Travel Essentials: Visas, Entry Rules and Phrases',
        'meta_description' => 'What to sort out before a Philippine trip: who needs a visa, eTravel and entry rules, visa types, working legally, and the Filipino phrases worth knowing.',
        'kicker' => 'Before you go',
        'lede' => 'The practical side of a Philippine trip, checked against official sources: entry rules, visas, permits and the words that make the first day easier.',
        'hero' => '/storage/rg-media/spots/el-nido-big-lagoon-tour-a.jpg',
        // blog posts shown under "More practical reads"
        'reads' => ['how-to-get-around-philippines-diy-traveler', 'sim-card-philippines-traveler-esim-prepaid-guide', 'gcash-paymaya-tourist-cash-vs-card-philippines',
            'atm-fee-philippines-traveler-cash-strategy', 'solo-female-travel-philippines-safety-read', 'halal-philippines-muslim-traveler-by-region'],
    ],

    'guides' => [
        'philippines-visa-requirements' => [
            'nav' => 'Visa and entry rules',
            'title' => 'Do you need a visa for the Philippines?',
            'meta_title' => 'Philippines Visa Requirements and Entry Rules for Tourists',
            'meta_description' => 'Check if your nationality can visit the Philippines visa-free, what to bring, how eTravel works, the special rules for India, China and Taiwan, and how to extend.',
            'kicker' => 'Entry rules',
            'lede' => 'Most visitors land without a visa and get 30 days. Here is who qualifies, what the officer at the counter expects, and how to stay longer without trouble.',
            'card' => 'Check your nationality, sort out eTravel, and learn how extensions and overstays work.',
            'hero' => '/storage/rg-media/places/naia-terminal-3.jpg',
            'hero_alt' => 'Aerial view of Ninoy Aquino International Airport in Manila',
            'checked' => '2026-12-01',
            'summary' => [
                'Nationals of 157 countries can visit without a visa, usually for 30 days. Brazilians and Israelis get 59 days.',
                'Bring a passport valid at least six months past your stay and a ticket out of the Philippines.',
                'Register on eTravel, which is free, in the three days before your flight and keep the QR code on your phone.',
                'India, China and Taiwan have their own 14-day visa-free routes with extra conditions, and those stays cannot be extended.',
                'Visa-free visitors can extend at the Bureau of Immigration, up to 36 months in total.',
            ],
            'sections' => [
                ['id' => 'check', 'heading' => 'Check your nationality', 'component' => 'visa_checker', 'html' => <<<'HTML'
<p>The Philippines lets citizens of 157 countries arrive without a visa under Executive Order No. 408 and its amendments. Type your country to see your visa-free stay. If yours says <strong>visa required</strong>, apply at a Philippine embassy or consulate, or through the e-Visa portal if your area is covered, before you fly.</p>
HTML],
                ['id' => 'border', 'heading' => 'What every visitor needs at the border', 'html' => <<<'HTML'
<ul>
<li><strong>A passport with room to spare.</strong> It should stay valid for at least six months after the day you plan to leave. Visa applications are accepted only with machine-readable or electronic passports.</li>
<li><strong>A ticket out.</strong> Visa-free visitors need a return ticket home or an onward ticket to another country. Airlines often check this at check-in, before the Philippine officer ever sees you.</li>
<li><strong>Your eTravel QR code.</strong> One registration covers immigration, health and customs (more below).</li>
<li><strong>Booking details.</strong> General visa-free visitors are not formally asked for hotel bookings or bank statements, but officers can ask where you are staying and how long. Keep your first hotel booking and return flight easy to show. For the Indian and Chinese visa-free routes a confirmed hotel booking is a written requirement.</li>
</ul>
<p>Holding a visa or qualifying for visa-free entry does not guarantee admission. The immigration officer at the airport makes the final call, and travelers with a record at the Bureau of Immigration can be turned back.</p>
HTML],
                ['id' => 'etravel', 'heading' => 'eTravel, step by step', 'html' => <<<'HTML'
<p>eTravel is the government's single online travel declaration, made permanent by Administrative Order No. 24 in August 2024. It replaced the paper arrival and customs forms that used to be handed out on the plane.</p>
<ol>
<li>Open <a href="https://etravel.gov.ph/" target="_blank" rel="noopener nofollow">etravel.gov.ph</a> or the eGovPH app within the 72 hours before your flight. Register each traveler, children included.</li>
<li>Fill in your passport, flight and address details, the health questions for the Bureau of Quarantine, and the customs baggage declaration. If you carry cash above the allowed limit, the currency declaration is in the same form.</li>
<li>Save or screenshot the QR code. Airlines may ask for it at boarding.</li>
<li>On arrival, hand your passport to the immigration officer, who sees your registration, then show the QR code at customs. A green code sends you straight through; a red code means a short quarantine check first.</li>
</ol>
<div class="te-callout te-callout--warn"><strong>eTravel is free.</strong> Copycat sites charge a "processing fee" for the same form. The official system never asks for payment, so close any page that does.</div>
<p>If you are travelling on an e-Visa, register on eTravel only after the e-Visa has been issued. Departing Filipinos register too; the official FAQ does not say departing foreigners must, so check the eTravel site before your flight home.</p>
HTML],
                ['id' => 'special', 'heading' => 'Special rules for India, China, Taiwan, Hong Kong and Macau', 'html' => <<<'HTML'
<ul>
<li><strong>India (since June 8, 2025).</strong> 14 days visa-free for tourism or business, with a confirmed hotel booking, proof of funds and an onward ticket. Indians holding a valid visa or residence permit from the United States, Japan, Australia, Canada, a Schengen country, Singapore or the United Kingdom get 30 days for tourism instead. Neither stay can be extended or converted, so anyone planning a longer trip should get a visa first.</li>
<li><strong>China (since January 16, 2026).</strong> 14 days visa-free for tourism or business, but only when arriving at NAIA in Manila or Mactan-Cebu International Airport, with a confirmed hotel booking and an onward ticket. The stay cannot be extended. Chinese travelers going on to a third country need a transit visa. Residents of mainland China, Hong Kong and Macau can apply for the full e-Visa online. Reports describe the 14-day scheme as a trial to be reviewed in 2027.</li>
<li><strong>Taiwan.</strong> A 14-day visa-free arrangement, first granted in July 2025, was renewed to run until June 30, 2027. It cannot be extended or converted. This was announced through the Manila Economic and Cultural Office in Taipei; check its advisories before you go.</li>
<li><strong>Hong Kong and Macau.</strong> HKSAR and MSAR passport holders get 14 days, with a first extension of 7 days at the Bureau of Immigration. Holders of British National (Overseas) passports and Macau-Portuguese passports get 7 days, with a first extension of 14 days.</li>
</ul>
HTML],
                ['id' => 'visa', 'heading' => 'If you need a visa', 'html' => <<<'HTML'
<p>Philippine visas are issued abroad by embassies and consulates under the Department of Foreign Affairs. Once you land, everything else, from extensions to changes of status, is handled by the Bureau of Immigration.</p>
<p>For a tourist or business trip you apply for a <strong>9(a) temporary visitor visa</strong> at the post covering your country of citizenship or residence. Expect to provide the application form, your passport, a confirmed return or onward ticket and proof of what the trip is for. Tourists usually add bank statements or a sponsor's guarantee, proof of a job or other ties at home, an itinerary and where they will stay. Children travelling without a parent need written permission from one. The visa officer can ask for more.</p>
<h3>The e-Visa</h3>
<p>Many posts now take applications online at <a href="https://evisa.gov.ph/" target="_blank" rel="noopener nofollow">evisa.gov.ph</a>. The e-Visa is not stamped in your passport; you show it on your phone or on paper. The portal quotes roughly 7 to 12 working days for a single-entry visa and 15 to 21 for multiple entry, with an interview only if the officer asks for one.</p>
<p>It has been rolled out post by post, not by nationality: China, India, the Middle East and North Africa, a growing list of European posts, the United States and the Caribbean (from August 2026) and Oman (from October 2026). You apply through the post that covers where you live. Two limits matter: an e-Visa stay cannot be extended, and it cannot be converted to another visa. If you might change status after arriving, ask the embassy for a regular visa sticker instead. Students and workers also need a sticker visa, not the tourist e-Visa.</p>
HTML],
                ['id' => 'extend', 'heading' => 'Staying longer than 30 days', 'html' => <<<'HTML'
<p>Visa-free visitors can stretch their stay well beyond the first month by extending with the Bureau of Immigration before their authorized stay runs out. A fee applies to each step.</p>
<ol>
<li><strong>First extension (the "visa waiver").</strong> Adds 29 days to a 30-day entry, for 59 days in all. You can file it online through the <a href="https://e-services.immigration.gov.ph/" target="_blank" rel="noopener nofollow">BI e-Services portal</a> or at the BI Main Office in Intramuros and other immigration offices.</li>
<li><strong>Beyond 59 days.</strong> Extensions run one or two months at a time. Some months can be done online and some must be done in person; the e-Services portal shows which step you are on. You also need an <strong>ACR I-Card</strong>, the alien registration card, once you stay past 59 days.</li>
<li><strong>Long Stay Visitor Visa Extension.</strong> Up to six months at once, filed only at the BI Main Office and approved by the Commissioner.</li>
</ol>
<p>The total cap is <strong>36 months</strong> for visa-free nationals and <strong>24 months</strong> for visa-required nationals, counted across extensions. Bring your passport, a copy of the bio page and latest arrival stamp, the application form and receipts from earlier extensions. A travel agent or relative can file for you with an authorization.</p>
<div class="te-callout"><strong>These stays cannot be extended:</strong> the 14-day visa-free stays for Indian and Chinese nationals, the 30-day stay for Indians with a US, Japanese, Australian, Canadian, Schengen, Singapore or UK visa, and any stay on an e-Visa.</div>
HTML],
                ['id' => 'leaving', 'heading' => 'Overstays and leaving after a long stay', 'html' => <<<'HTML'
<p>Staying past your authorized date is an overstay. It is fixed at the Bureau of Immigration by applying to update and extend your stay and paying the monthly fines and charges BI sets. Longer overstays need approval from senior BI officials and a written explanation, and staying in breach of your conditions of admission can lead to arrest and deportation under the Philippine Immigration Act. If your plans change, extend early; it is far simpler than sorting out an overstay at the airport.</p>
<p>Tourists who have been in the country for <strong>six months or more</strong> need an <strong>Emigration Clearance Certificate (ECC)</strong> before flying out. It shows you have no pending cases or unpaid obligations. You register your fingerprints and photo with BI first, then apply at a BI office a few working days before departure and hand the certificate to the officer at the airport.</p>
HTML],
                ['id' => 'arrival', 'heading' => 'Cash, SIM cards and emergency numbers', 'html' => <<<'HTML'
<ul>
<li><strong>Cash.</strong> Foreign currency can be brought in freely, but amounts above the customs threshold must be declared, either in eTravel or at the customs counter. Philippine pesos are capped per person, and carrying more needs written permission from the Bangko Sentral ng Pilipinas obtained before travel. Undeclared amounts can be confiscated. Check the current limits on the Bureau of Customs site before a trip with a lot of cash.</li>
<li><strong>SIM cards.</strong> Every SIM must be registered before it works. Tourists register for free with a passport, an address in the Philippines (a hotel booking is enough) and a return or onward ticket. A tourist SIM works for 30 days and then shuts off; under the regulator's rules it can be kept longer if you extend your visa.</li>
<li><strong>Emergencies.</strong> Dial <strong>911</strong> anywhere in the country for police, fire or ambulance. Calls are free.</li>
<li><strong>Bureau of Immigration.</strong> Questions about extensions or eTravel go to BI's lines in Manila, (+632) 8524 3769 or (+632) 8465 2400.</li>
</ul>
HTML],
            ],
            'faq' => [
                ['q' => 'Do US, UK, Australian and EU citizens need a visa for the Philippines?', 'a' => 'No. They are among the 157 nationalities that can enter visa-free for 30 days with a passport valid six months beyond the stay and a return or onward ticket. The stay can be extended at the Bureau of Immigration.'],
                ['q' => 'Is eTravel free?', 'a' => 'Yes. Registration at etravel.gov.ph or on the eGovPH app costs nothing. Sites that ask for payment are not the official system.'],
                ['q' => 'When should I register on eTravel?', 'a' => 'Within the 72 hours before your flight to the Philippines. Register each traveler separately and keep the QR code on your phone or printed.'],
                ['q' => 'How long can I stay in the Philippines as a tourist?', 'a' => 'Most visa-free visitors start with 30 days, extendable to 59 days and then month by month, up to 36 months in total. Visa-required nationals can reach 24 months. The 14-day stays for Indian, Chinese and Taiwanese travelers cannot be extended.'],
                ['q' => 'Do I need a return ticket to enter the Philippines?', 'a' => 'Yes. Visa-free visitors must show a return ticket or an onward ticket to another country, and airlines often check it before boarding.'],
                ['q' => 'Can I extend my stay online?', 'a' => 'The first 29-day extension and several later monthly extensions can be filed on the Bureau of Immigration e-Services portal. Some steps, and the long-stay extension, must be done in person.'],
            ],
            'sources' => [
                ['DFA visa policy and visa-free country list (evisa.gov.ph)', 'https://evisa.gov.ph/page/policy'],
                ['eTravel frequently asked questions', 'https://etravel.gov.ph/frequently-asked-questions'],
                ['Bureau of Immigration: eTravel registration advisory', 'https://immigration.gov.ph/advisory-etravel-registration/'],
                ["Bureau of Immigration Citizen's Charter 2026", 'https://immigration.gov.ph/wp-content/uploads/2026/08/BI-CC2026-1stEdition.pdf'],
                ['Bureau of Immigration: visa waiver and extensions', 'https://immigration.gov.ph/visas/visa-waiver/'],
                ['Administrative Order No. 24, s. 2024 (eTravel)', 'https://www.officialgazette.gov.ph/2024/08/27/administrative-order-no-24-s-2024/'],
                ['e-Visa frequently asked questions', 'https://evisa.gov.ph/frequently-ask-questions'],
                ['Bureau of Customs: currency declaration rules', 'https://customs.gov.ph/boc-reiterates-existing-rules-on-currency-declaration-for-travelers/'],
                ['Republic Act No. 11934 (SIM Registration Act)', 'https://www.officialgazette.gov.ph/downloads/2022/10oct/20221010-RA-11934-FRM.pdf'],
            ],
        ],

        'philippine-visa-types' => [
            'nav' => 'Visa types',
            'title' => 'Philippine visa types explained',
            'meta_title' => 'Philippine Visa Types: 9(a) to 9(g), 13(a), SRRV and Permits',
            'meta_description' => 'A plain guide to every Philippine visa: visitor, transit, student and work visas, marriage and immigrant visas, retiree and investor visas, and special permits.',
            'kicker' => 'Visas and permits',
            'lede' => 'Philippine visas carry codes from a 1940 law. Here is what each one is for, who issues it and how long it lasts, in plain words.',
            'card' => 'What 9(a), 9(g), 13(a), SRRV and the special permits mean, and which one fits your plans.',
            'hero' => '/storage/rg-media/blog-photos/fort-santiago-at-intramuros-manila.jpg',
            'hero_alt' => 'The gate of Fort Santiago in Intramuros, Manila, near the Bureau of Immigration main office',
            'checked' => '2026-12-01',
            'summary' => [
                'Short visits: visa-free entry or a <strong>9(a)</strong> temporary visitor visa.',
                'Jobs: a DOLE work permit plus a <strong>9(g)</strong> visa; short paid gigs use a <strong>Special Work Permit</strong>.',
                'Study: a <strong>9(f)</strong> student visa for college level, or a <strong>Special Study Permit</strong> for younger students and short courses.',
                'Retiring or investing: the <strong>SRRV</strong> through the Philippine Retirement Authority or the <strong>SIRV</strong> through the Board of Investments.',
                'Married to a Filipino: a <strong>13(a)</strong> immigrant visa, or a <strong>TRV</strong> where there is no reciprocity.',
                'The <strong>Digital Nomad Visa</strong> exists on paper since April 2025 but was not open as of December 2026.',
            ],
            'sections' => [
                ['id' => 'how', 'heading' => 'How Philippine visas are organized', 'html' => <<<'HTML'
<p>Most visa codes come from the Philippine Immigration Act of 1940. <strong>Section 9</strong> lists the non-immigrant visas, for people who come for a limited time and purpose, labelled 9(a) to 9(g). <strong>Section 13</strong> lists the immigrant visas, for people who will live in the country permanently. Other laws added special visas for retirees, investors and employers, and the Bureau of Immigration issues short-term special permits on top of these.</p>
<p>Who handles what: embassies and consulates issue visas to people abroad. The Bureau of Immigration (BI) admits you at the airport and, once you are in the country, handles conversions from one visa to another, extensions, the ACR I-Card and exit clearances. The retiree and investor visas start with their own agencies before BI issues them.</p>
HTML],
                ['id' => 'nonimmigrant', 'heading' => 'Non-immigrant visas (Section 9)', 'component' => 'visa_types', 'group' => 'nonimmigrant', 'html' => '<p>For visits, transit, study and work, with a set end date.</p>'],
                ['id' => 'immigrant', 'heading' => 'Immigrant and resident visas', 'component' => 'visa_types', 'group' => 'immigrant', 'html' => '<p>For spouses, children and former Filipinos who will live in the Philippines.</p>'],
                ['id' => 'special', 'heading' => 'Special visas for retirees, investors and employers', 'component' => 'visa_types', 'group' => 'special', 'html' => '<p>Created by laws outside the 1940 act, mostly to attract retirees, investment and jobs.</p>'],
                ['id' => 'permits', 'heading' => 'Special permits', 'component' => 'visa_types', 'group' => 'permits', 'html' => '<p>Short-term permissions from the Bureau of Immigration for people already in the country on another status.</p>'],
                ['id' => 'nomad', 'heading' => 'What about a digital nomad visa?', 'html' => <<<'HTML'
<p>Executive Order No. 86, signed on April 24, 2025, created a Digital Nomad Visa for people aged 18 and over who work remotely for employers or clients outside the Philippines. On paper it allows a stay of up to one year, renewable, with multiple entries. Applicants would need proof of remote work and income earned abroad, health insurance for the whole stay and a clean record, and they could not take a job in the Philippines.</p>
<p>The order asked the Department of Foreign Affairs to issue guidelines and run a pilot within weeks. As of December 1, 2026 we could not find published guidelines, the visa did not appear on the DFA visa policy page, and it was not in the Bureau of Immigration's list of visas. Treat it as not yet open, and be wary of agents who say they can file one for you.</p>
HTML],
                ['id' => 'which', 'heading' => 'Which one fits your plans', 'html' => <<<'HTML'
<ul>
<li><strong>A holiday of a few weeks:</strong> visa-free entry if your nationality qualifies, otherwise a 9(a) visa or e-Visa. See <a href="/travel-essentials/philippines-visa-requirements">Do you need a visa for the Philippines?</a></li>
<li><strong>A long, slow trip:</strong> enter visa-free or on a 9(a) and extend with BI every month or two, up to the 36 or 24 month cap.</li>
<li><strong>A job offer from a Philippine company:</strong> AEP from DOLE, then a 9(g). See <a href="/travel-essentials/working-in-the-philippines">Working in the Philippines</a>.</li>
<li><strong>A one-off gig, show, training or tournament:</strong> a Special Work Permit.</li>
<li><strong>College or university:</strong> a 9(f). Language schools and younger students: a Special Study Permit.</li>
<li><strong>Retirement:</strong> the SRRV, from age 40.</li>
<li><strong>Moving here with a Filipino spouse:</strong> a 13(a), or a TRV if your country has no reciprocity agreement.</li>
</ul>
HTML],
            ],
            'types' => [
                'nonimmigrant' => [
                    ['9(a)', 'Temporary visitor', 'Tourists and short business, medical, training, conference, media, sports and similar trips, with no pay from a Philippine employer.', 'Passport valid six months past the stay, return or onward ticket, proof of purpose; tourists add funds, ties at home and lodging.', 'Embassy or consulate, or the e-Visa portal where offered', 'Set by the issuing post; extendable at BI except on an e-Visa'],
                    ['9(b)', 'Transit', 'People passing through the Philippines on the way to another country.', 'Passport and onward travel. Chinese and Indian nationals in transit must hold a transit visa.', 'Embassy or consulate', 'Only for the transit'],
                    ['9(c)', 'Seafarer', 'Crew of ships calling at Philippine ports who come ashore as part of their work.', "Seafarer documents, arranged through the ship's agent.", 'BI at the port', 'For the shore stay'],
                    ['9(d)', 'Treaty trader or investor', 'Nationals of the United States, Japan and Germany carrying on trade or directing an investment under a commerce treaty, with spouse and children under 21.', 'BI checklist and application.', 'BI Main Office or authorized offices', 'Extendable while the trade or investment continues'],
                    ['9(e)', 'Foreign government official', 'Accredited officials of foreign governments, with family and staff.', 'Accreditation documents.', 'BI Main Office', 'For the term of accreditation'],
                    ['9(f)', 'Student', 'Students aged 18 and over in courses above high school at a university, college or seminary.', 'School admission documents, BI checklist, ACR I-Card.', 'BI Main Office or authorized offices', 'Tied to the course, extended while studying'],
                    ['9(g)', 'Pre-arranged employment', 'Foreigners with a paid job in the Philippines, or doing missionary, social or rehabilitation work.', 'For paid work, a DOLE Alien Employment Permit first; a notarized count of foreign and Filipino staff; ACR I-Card.', 'BI Main Office or authorized offices', 'One, two or three years; extendable while the job lasts'],
                ],
                'immigrant' => [
                    ['13(a)', 'Spouse of a Filipino', 'Foreigners validly married to a Filipino citizen, where reciprocity applies, with unmarried children under 21.', 'Marriage documents, BI checklist, a hearing and biometrics.', 'Bureau of Immigration', 'Probationary for one year, then permanent'],
                    ['TRV', 'Temporary resident by marriage', 'Foreign spouses of Filipinos from countries without immigrant-visa reciprocity. A separate TRV covers Indian nationals married to Filipinos.', 'BI checklist, hearing and biometrics; the passport stays with BI while the case is pending.', 'BI Main Office', 'Renewable; the Indian-spouse TRV starts at one year, then five-year extensions'],
                    ['PRV', 'Chinese spouse of a Filipino', 'Chinese nationals married to Filipino citizens, under a reciprocity order.', 'BI checklist and application.', 'BI Main Office', 'Probationary for one year, then permanent'],
                    ['13(e)', 'Returning resident', 'Former permanent residents coming back after a temporary trip abroad.', 'Proof of earlier permanent residence.', 'BI Main Office', 'Permanent'],
                    ['13(g)', 'Former natural-born Filipino', 'Natural-born Filipinos who became citizens of another country and are returning to live.', 'Proof of former Philippine citizenship and of naturalization abroad.', 'BI Main Office', 'Permanent'],
                    ['13', 'Quota immigrant', 'Nationals of countries that give Filipinos the same privileges, up to 50 per nationality a year.', 'BI checklist and application.', 'BI Main Office', 'Permanent'],
                ],
                'special' => [
                    ['SRRV', "Special Resident Retiree's Visa", 'Foreigners and former Filipinos aged 40 and over who want to retire in the Philippines, with spouse and children under 21.', 'Medical certificate, police and BI clearances, and a time deposit in a PRA-accredited bank (the required deposit depends on age, pension and option).', 'Philippine Retirement Authority (issued by BI)', 'Indefinite stay with multiple entry while you stay in the program; no ACR I-Card or Annual Report needed'],
                    ['SIRV', "Special Investor's Resident Visa", 'Investors aged 21 and over placing at least the Board of Investments minimum in listed companies, priority industries, manufacturing, services or government securities. Retail, wholesale trading and condominium units do not count.', 'Proof of the inward remittance, police and medical clearances, personal history form.', 'Board of Investments, Makati (implemented by BI)', 'Six months to place the investment, then indefinite while it is kept'],
                    ['SVEG', 'Special Visa for Employment Generation', 'Foreigners who actually employ at least ten Filipinos in a lawful, lasting business.', 'Proof of the Filipino employees, BI checklist.', 'BI Main Office', 'Extendable while the business and jobs continue'],
                    ['EO 226', 'Regional headquarters visa', 'Executives and staff of regional headquarters and regional operating headquarters of multinational companies.', 'Company documents, BI checklist.', 'BI Main Office or authorized offices', 'Multiple entry, for the assignment'],
                    ['SEVUA', 'Visa upon arrival', 'Investors and business people endorsed by bodies such as the BOI, PRA or chambers of commerce, and delegates to international events.', 'Endorsement from the sponsoring body.', 'Bureau of Immigration', 'Single entry, 30 days'],
                ],
                'permits' => [
                    ['SWP', 'Special Work Permit', 'Visitors doing short paid work outside an employment arrangement, such as consultants and trainers, and performers, athletes and religious preachers at events.', "A certification from the company or organizer. You must be in the Philippines when filing; for events, file at least three working days ahead.", 'BI Main Office or authorized offices', 'Up to six months in total'],
                    ['PWP', 'Provisional Work Permit', 'New hires who need to start work while their Alien Employment Permit and 9(g) are still being processed.', 'BI checklist and application, filed while in the Philippines.', 'BI Main Office, or BI at PEZA for PEZA companies', 'Up to six months, while the 9(g) is pending'],
                    ['SSP', 'Special Study Permit', 'Students who do not qualify for a 9(f), such as those under 18, in courses below college level, or in short courses. A separate permit covers pilot training.', "The school's details, the academic year and the course length. An ACR I-Card if the course runs beyond 59 days.", 'BI Main Office, or online', 'For the length of the course'],
                ],
            ],
            'faq' => [
                ['q' => 'What visa do I need to visit the Philippines as a tourist?', 'a' => 'If your nationality is on the visa-free list, none: you get a stay on arrival, usually 30 days. Otherwise you need a 9(a) temporary visitor visa from a Philippine embassy, consulate or the e-Visa portal.'],
                ['q' => 'Can I change from a tourist visa to a work visa inside the Philippines?', 'a' => 'Yes, conversions to a 9(g) work visa are filed with the Bureau of Immigration once the Alien Employment Permit is in hand. This does not work from an e-Visa, which cannot be converted, so anyone planning to switch should enter visa-free or on a regular visa sticker.'],
                ['q' => 'What visa do I need to retire in the Philippines?', 'a' => "The Special Resident Retiree's Visa (SRRV), applied for through the Philippine Retirement Authority from age 40. It allows an indefinite stay while you remain in the program."],
                ['q' => 'Does the Philippines have a digital nomad visa?', 'a' => 'A Digital Nomad Visa was created by Executive Order No. 86 in April 2025, but as of December 2026 no implementing guidelines had been published and the visa was not listed by the DFA or the Bureau of Immigration.'],
                ['q' => 'Which visa does the foreign spouse of a Filipino get?', 'a' => 'Usually the 13(a) immigrant visa by marriage, probationary for one year and then permanent. Spouses from countries without immigrant-visa reciprocity get a Temporary Resident Visa (TRV) instead.'],
            ],
            'sources' => [
                ['DFA visa policy (evisa.gov.ph)', 'https://evisa.gov.ph/page/policy'],
                ['Commonwealth Act No. 613, Philippine Immigration Act of 1940', 'https://www.officialgazette.gov.ph/1940/08/26/commonwealth-act-no-613/'],
                ['Bureau of Immigration: visas and permits', 'https://immigration.gov.ph/'],
                ["Bureau of Immigration Citizen's Charter 2026", 'https://immigration.gov.ph/wp-content/uploads/2026/08/BI-CC2026-1stEdition.pdf'],
                ["Philippine Retirement Authority: Special Resident Retiree's Visa", 'https://pra.gov.ph/SRRVisa'],
                ["Board of Investments: Special Investor's Resident Visa FAQ", 'https://boi.gov.ph/wp-content/uploads/2023/08/SIRV-FAQ-ao-2023-v.pdf'],
                ['Executive Order No. 86, s. 2025 (Digital Nomad Visa)', 'https://www.officialgazette.gov.ph/downloads/2025/04apr/20250424-EO-86-FRM.pdf'],
            ],
        ],

        'working-in-the-philippines' => [
            'nav' => 'Working legally',
            'title' => 'Working in the Philippines as a foreigner',
            'meta_title' => 'Working in the Philippines: AEP, 9(g) Visa and Work Permits',
            'meta_description' => 'How foreigners work legally in the Philippines: the DOLE Alien Employment Permit, the 9(g) work visa, Special and Provisional Work Permits, and remote work rules.',
            'kicker' => 'Work permits',
            'lede' => 'A tourist stay does not cover paid work. Here is how the work permit, the work visa and the short-term permits fit together, including the 2025 and 2026 rule changes.',
            'card' => 'The AEP, the 9(g) work visa, Special Work Permits for short gigs, and where remote work stands.',
            'hero' => '/storage/rg-media/attractions/bonifacio-high-street.jpg',
            'hero_alt' => 'Bonifacio High Street in Bonifacio Global City, Taguig',
            'checked' => '2026-12-01',
            'summary' => [
                'Visa-free entry and the 9(a) visitor visa never cover paid work for a Philippine employer.',
                'A job needs an <strong>Alien Employment Permit</strong> from the Department of Labor and Employment, then a <strong>9(g)</strong> work visa from the Bureau of Immigration.',
                'Short paid engagements, like a training, a show or a tournament, use a <strong>Special Work Permit</strong> of up to six months.',
                'A <strong>Provisional Work Permit</strong> lets a new hire start while the 9(g) is processed.',
                'Remote work for a foreign employer is unsettled: the Digital Nomad Visa was not open as of December 2026.',
            ],
            'sections' => [
                ['id' => 'tourists', 'heading' => 'What a tourist stay does not cover', 'html' => <<<'HTML'
<p>Entering visa-free or on a 9(a) temporary visitor visa means you are a visitor: no employer in the Philippines and no pay from a Philippine company. Business visitors can attend meetings, negotiate and look at investments, but taking a job, even a short one, needs the right permit. Working without one breaks the conditions of your stay, which can lead to arrest and deportation, and it puts the company that hired you at risk too.</p>
HTML],
                ['id' => 'aep', 'heading' => 'The Alien Employment Permit (AEP)', 'html' => <<<'HTML'
<p>Every foreigner employed in the Philippines needs an Alien Employment Permit from the Department of Labor and Employment (DOLE). The current rules are Department Order No. 248 of 2025 and its supplements. In practice:</p>
<ul>
<li>The employer files, after a <strong>labor market test</strong>: the vacancy is published so that qualified Filipinos can apply first. DOLE can also weigh whether the job is needed in the local economy, and some employers must run an understudy program that trains Filipino staff to take over the role.</li>
<li>The permit is tied to the job and the employer. A new job means a new AEP.</li>
<li>Some foreigners need a <strong>certificate of exemption</strong> instead, among them dependent spouses of diplomats, staff of embassies and accredited international organizations, permanent resident visa holders, recognized refugees and stateless persons. Confirm your own case with DOLE.</li>
</ul>
<h3>What changed in 2026</h3>
<p>Since June 2026 every AEP application, renewal and cancellation is handled centrally by DOLE's Bureau of Local Employment in Manila instead of the regional offices. A further order issued in October 2026 is reported to move vacancy notices onto the DOLE online portal, trim the list of other-agency permits needed, let company HR staff file directly and set processing at 10 working days. Check the Bureau of Local Employment for the current checklist before filing.</p>
HTML],
                ['id' => '9g', 'heading' => 'The 9(g) work visa', 'html' => <<<'HTML'
<p>With the AEP approved, the employee applies to the Bureau of Immigration for a <strong>9(g) pre-arranged employment visa</strong>, either from abroad or by converting from a tourist stay after arrival. The application includes the AEP and a notarized statement of how many foreign and Filipino employees the company has. Once granted, the 9(g) runs for one, two or three years and can be extended while the job continues. Holders get an ACR I-Card and must report to BI in person within the first 60 days of each year (the Annual Report).</p>
<p>The 9(g) also has a non-commercial form for missionaries and people doing social or rehabilitation work without commercial pay.</p>
HTML],
                ['id' => 'swp', 'heading' => 'Short engagements: the Special Work Permit', 'html' => <<<'HTML'
<p>If you are in the country as a visitor and will do paid work for a short period without becoming an employee, the Bureau of Immigration issues a <strong>Special Work Permit</strong> (SWP). Typical cases are consultants, trainers and technicians on a short project, and performers, production crews, athletes, coaches and religious preachers at events.</p>
<ul>
<li>You must be in the Philippines when the application is filed, with a certification from the company or organizer.</li>
<li>The permit runs for up to six months in total. For artists and athletes it is granted for up to three months at first, with one final period if needed.</li>
<li>For concerts, shows and competitions, file at least three working days before the event to avoid late charges.</li>
</ul>
HTML],
                ['id' => 'pwp', 'heading' => 'Starting work early: the Provisional Work Permit', 'html' => <<<'HTML'
<p>The AEP and 9(g) take time. A <strong>Provisional Work Permit</strong> from the Bureau of Immigration lets a new hire start working while those are processed, for up to six months. It is filed in the Philippines, at the BI Main Office or, for companies registered with the Philippine Economic Zone Authority, at the BI office at PEZA.</p>
HTML],
                ['id' => 'remote', 'heading' => 'Remote work and digital nomads', 'html' => <<<'HTML'
<p>Many visitors work online for a company or clients abroad while travelling. No Bureau of Immigration or DOLE page says outright whether this is allowed during a tourist stay, so treat the question as unsettled rather than permitted. The Digital Nomad Visa created by Executive Order No. 86 in April 2025 is meant for exactly this group, with stays of up to a year and no local employment, but as of December 1, 2026 it had no published guidelines and was not open for applications. If you plan to base yourself in the Philippines for months, ask BI about your situation.</p>
HTML],
                ['id' => 'path', 'heading' => 'A typical path for a new hire', 'html' => <<<'HTML'
<ol>
<li>The employer publishes the vacancy for the labor market test and prepares the AEP application.</li>
<li>The AEP is filed with DOLE's Bureau of Local Employment.</li>
<li>The employee arrives, visa-free or on a visitor visa (not an e-Visa if they will convert).</li>
<li>If work must start right away, a Provisional Work Permit is filed with BI.</li>
<li>With the AEP approved, the employee applies for or converts to a 9(g) and gets an ACR I-Card.</li>
<li>Each year: the Annual Report at BI within the first 60 days of the year, and AEP and 9(g) renewals before they expire.</li>
<li>When the job ends: downgrade to tourist status at BI to stay on legally, or get an exit clearance before leaving.</li>
</ol>
HTML],
            ],
            'faq' => [
                ['q' => 'Can I work in the Philippines on a tourist visa?', 'a' => 'No. Visa-free entry and the 9(a) visitor visa do not allow paid work for a Philippine employer. Short paid engagements need a Special Work Permit, and jobs need an Alien Employment Permit and a 9(g) visa.'],
                ['q' => 'What is an AEP?', 'a' => 'The Alien Employment Permit, issued by the Department of Labor and Employment, allows a foreigner to take a specific job with a specific employer in the Philippines. It comes before the 9(g) work visa.'],
                ['q' => 'How long can I work on a Special Work Permit?', 'a' => 'Up to six months in total. It is meant for short engagements outside an employment arrangement, such as consulting, training, shows and sports events.'],
                ['q' => 'Can I work remotely for a foreign company while in the Philippines?', 'a' => 'The rules are not settled. No official page clearly allows or bans it during a tourist stay, and the Digital Nomad Visa created in 2025 was not yet open as of December 2026. Ask the Bureau of Immigration about your situation.'],
                ['q' => 'What happens to my visa when my Philippine job ends?', 'a' => 'You can apply at the Bureau of Immigration Main Office to downgrade to temporary visitor status, which lets you stay legally for a while, or arrange an exit clearance before you leave.'],
            ],
            'sources' => [
                ['DFA visa policy (evisa.gov.ph)', 'https://evisa.gov.ph/page/policy'],
                ["Bureau of Immigration Citizen's Charter 2026", 'https://immigration.gov.ph/wp-content/uploads/2026/08/BI-CC2026-1stEdition.pdf'],
                ['Bureau of Immigration: 9(g) pre-arranged employment visa', 'https://immigration.gov.ph/pre-4-arranged-employment-visa-9g/'],
                ['Bureau of Immigration: Special Work Permit (commercial)', 'https://immigration.gov.ph/special-work-permit-commercial/'],
                ['Bureau of Immigration: Special Work Permit (artists and athletes)', 'https://immigration.gov.ph/special-work-permit-artists-and-athletes/'],
                ['Bureau of Immigration: Provisional Work Permit', 'https://immigration.gov.ph/provisional-work-permit/'],
                ['Bureau of Immigration: downgrading of visa', 'https://immigration.gov.ph/downgrading-of-visa/'],
                ['KPMG flash alert on DOLE Department Order 248 (2025)', 'https://kpmg.com/xx/en/our-insights/gms-flash-alert/flash-alert-2025-186.html'],
                ['KPMG flash alert on the 2026 AEP changes', 'https://kpmg.com/xx/en/our-insights/gms-flash-alert/2026/flash-alert-2026-292.html'],
                ['Executive Order No. 86, s. 2025 (Digital Nomad Visa)', 'https://www.officialgazette.gov.ph/downloads/2025/04apr/20250424-EO-86-FRM.pdf'],
            ],
        ],

        'filipino-phrases-and-etiquette' => [
            'nav' => 'Phrases and etiquette',
            'title' => 'Filipino phrases and etiquette for travelers',
            'meta_title' => 'Filipino Phrases for Travelers: Tagalog, Bisaya and Etiquette',
            'meta_description' => 'Useful Tagalog and Bisaya phrases for getting around, eating out and shopping, how to say thank you across the islands, and the local manners that matter.',
            'kicker' => 'Talk like a local',
            'lede' => 'English gets you far in the Philippines, but a few words of Tagalog or Bisaya, and knowing when to say po, change how people meet you.',
            'card' => 'Tagalog and Bisaya for the road, thank you in eight languages, and the manners locals notice.',
            'icon' => 'chat',
            'hero' => '/storage/rg-media/places/manaoag-local-market-palengke-manaoag.jpg',
            'hero_alt' => 'Tricycles parked outside a public market in Manaoag, Pangasinan',
            'checked' => '2026-12-01',
            'sections' => [
                ['id' => 'languages', 'heading' => 'The languages you will hear', 'html' => <<<'HTML'
<p>The Philippines has two official languages, Filipino and English, written into the 1987 Constitution. English is the language of government forms, road signs, menus, schools and most business, so a traveler who speaks only English can get through airports, hotels, banks and tours without trouble. In the provinces, older vendors and tricycle drivers may be more comfortable in their own language, and that is where a few local words help.</p>
<p>Behind the two official languages sit more than 170 others. The ones you are most likely to meet on a trip:</p>
<ul>
<li><strong>Tagalog</strong>, the base of Filipino, spoken in Metro Manila and across much of Luzon, including Batangas, Laguna, Quezon, Bulacan and Mindoro.</li>
<li><strong>Cebuano</strong>, usually called Bisaya, the everyday language of Cebu, Bohol, Siquijor, Negros Oriental and most of Mindanao, including Davao, Cagayan de Oro and Siargao.</li>
<li><strong>Ilocano</strong> in the Ilocos provinces, La Union, the Cagayan Valley and parts of the Cordillera.</li>
<li><strong>Hiligaynon</strong> or Ilonggo in Iloilo, Guimaras, Capiz and Negros Occidental.</li>
<li><strong>Bikol</strong> in the Bicol Region, <strong>Waray</strong> in Samar and Leyte, <strong>Kapampangan</strong> in Pampanga and <strong>Pangasinan</strong> in Pangasinan.</li>
<li><strong>Tausug</strong>, <strong>Maranao</strong> and <strong>Maguindanaon</strong> in the Bangsamoro region, and <strong>Ivatan</strong> in Batanes.</li>
</ul>
<p>In cities you will also hear Taglish, a quick mix of Tagalog and English in the same sentence. Spanish left hundreds of loanwords: clock time is often told in Spanish numbers (<em>alas tres</em> for three o'clock), and many everyday words such as <em>mesa</em> (table), <em>kutsara</em> (spoon) and <em>sapatos</em> (shoes) come from it.</p>
HTML],
                ['id' => 'pronounce', 'heading' => 'How to pronounce Filipino words', 'html' => <<<'HTML'
<p>Filipino languages are written much as they sound, so you can read a word aloud once you know a few rules.</p>
<ul>
<li>Vowels are short and clear, as in Spanish: <strong>a</strong> as in father, <strong>e</strong> as in bed, <strong>i</strong> as in machine, <strong>o</strong> as in port, <strong>u</strong> as in rule.</li>
<li>Every letter is sounded. <em>Salamat</em> is sa-LA-mat, <em>Kumusta</em> is ku-MUS-ta.</li>
<li><strong>Ng</strong> is the sound in "singer", and it can start a word: <em>ngayon</em> (now) is nga-YON. The short word <em>mga</em>, which makes nouns plural, is said ma-NGA.</li>
<li>Stress can change the meaning. In Tagalog, <em>BU-kas</em> means tomorrow and <em>bu-KAS</em> means open. If someone looks puzzled, try moving the stress.</li>
</ul>
HTML],
                ['id' => 'phrases', 'heading' => 'Phrases for the road', 'component' => 'phrases', 'html' => <<<'HTML'
<p>Tagalog works in Manila and most of Luzon; Bisaya (Cebuano) works in Cebu, Bohol, much of the Visayas and most of Mindanao. Pick the column for where you are going. Adding <em>po</em> to a Tagalog sentence makes it polite, and it is never wrong with someone older or someone serving you.</p>
HTML],
                ['id' => 'po', 'heading' => 'Po, opo and how to address people', 'html' => <<<'HTML'
<p>In Tagalog, <em>po</em> and <em>opo</em> are respect words. <em>Po</em> goes into almost any sentence (<em>Salamat po</em>, <em>Magkano po?</em>) and <em>opo</em> is a polite yes. Filipinos use them with parents, elders, teachers and customers, and a visitor who uses them gets noticed in a good way. Bisaya has no direct equivalent; politeness comes through tone and words like <em>palihug</em> (please).</p>
<p>People are rarely called by their first name alone. Common terms:</p>
<ul>
<li><strong>Kuya</strong> (older brother) and <strong>Ate</strong> (older sister) for anyone a little older than you, including drivers, guards and vendors in Tagalog areas.</li>
<li><strong>Manong</strong> and <strong>Manang</strong>, or <strong>Nong</strong> and <strong>Nang</strong> in the Visayas, for older men and women.</li>
<li><strong>Sir</strong> and <strong>Ma'am</strong>, used everywhere, including by staff talking to guests.</li>
<li><strong>Lolo</strong> and <strong>Lola</strong> (grandfather, grandmother) for the elderly.</li>
</ul>
HTML],
                ['id' => 'thanks', 'heading' => 'Thank you across the islands', 'component' => 'thanks', 'html' => <<<'HTML'
<p>Salamat is understood almost everywhere, but saying thank you in the local language is a small gesture that people remember.</p>
HTML],
                ['id' => 'etiquette', 'heading' => 'Local manners worth knowing', 'html' => <<<'HTML'
<ul>
<li><strong>Mano.</strong> Children and younger relatives greet elders by taking their hand and touching it to the forehead. Visitors are not expected to do it, but it is a warm moment if an older host offers their hand this way.</li>
<li><strong>Pointing.</strong> Filipinos often point with pursed lips or a nod of the chin. Pointing a finger at a person can feel rude; use an open hand. A quick raise of the eyebrows means yes or hello.</li>
<li><strong>Getting attention.</strong> A soft "psst" or "Kuya" is a normal way to call a waiter or driver. In a restaurant, drawing a small rectangle in the air asks for the bill.</li>
<li><strong>Riding a jeepney.</strong> Pass your fare forward with "Bayad po" and other passengers will hand it to the driver. Say "Para po" (Lugar lang in Cebu) to get off.</li>
<li><strong>Saving face.</strong> Raised voices and public complaints embarrass everyone, the complainer included. A calm, smiling request gets problems fixed faster.</li>
<li><strong>Time.</strong> Social events often start later than the invite says, but tours, flights and ferries leave on time. Treat boat departures as exact.</li>
<li><strong>Homes and churches.</strong> Take your shoes off if your hosts do. Cover shoulders and knees inside churches, and keep quiet during Mass.</li>
<li><strong>Food.</strong> "Kain tayo" (let's eat) is said to anyone nearby as a courtesy. Accepting a little is gracious; declining with a smile is fine too. In some homes people eat with their hands, a style called <em>kamayan</em>.</li>
<li><strong>Bargaining.</strong> Friendly haggling is normal at a palengke, tiangge or souvenir stall, never in malls, supermarkets or restaurants. Keep it light; the vendor's margin is usually small.</li>
<li><strong>Tipping.</strong> Many restaurants add a service charge to the bill. Where they do not, leaving small change is appreciated but not expected. Porters, drivers on private tours and boat crews are commonly tipped.</li>
<li><strong>Pasalubong.</strong> Filipinos bring back food gifts from every trip. If you are visiting a family, a box of a regional delicacy is the perfect thing to bring.</li>
</ul>
HTML],
            ],
            'phrases' => [
                'Greetings' => [
                    ['Hello, how are you?', 'Kumusta po?', 'Kumusta?'],
                    ["I'm fine, thank you", 'Mabuti naman po, salamat', 'Maayo man, salamat'],
                    ['Good morning', 'Magandang umaga po', 'Maayong buntag'],
                    ['Good afternoon', 'Magandang hapon po', 'Maayong hapon'],
                    ['Good evening', 'Magandang gabi po', 'Maayong gabii'],
                    ['Thank you', 'Salamat po', 'Salamat'],
                    ['Thank you very much', 'Maraming salamat po', 'Daghang salamat'],
                    ["You're welcome", 'Walang anuman', 'Walay sapayan'],
                    ['Sorry', 'Pasensya na po', 'Pasayloa ko'],
                    ['Take care (goodbye)', 'Ingat po', 'Amping'],
                    ['Yes / No', 'Oo (polite: opo) / Hindi', 'Oo / Dili'],
                    ["I don't understand", 'Hindi ko po maintindihan', 'Wala ko kasabot'],
                    ['Do you speak English?', 'Marunong po ba kayong mag-Ingles?', 'Kahibalo ka mag-Iningles?'],
                    ['What is your name?', 'Ano po ang pangalan ninyo?', 'Unsa imong ngalan?'],
                    ['My name is ...', 'Ako po si ...', 'Ako si ...'],
                ],
                'Getting around' => [
                    ['Where is ...?', 'Saan po ang ...?', 'Asa ang ...?'],
                    ['Where is the restroom?', 'Saan po ang CR?', 'Asa ang CR?'],
                    ['Does this pass by ...?', 'Dadaan po ba ito sa ...?', 'Moagi ba ni sa ...?'],
                    ['Stop here, please', 'Para po', 'Lugar lang'],
                    ['Here is my fare', 'Bayad po', 'Bayad'],
                    ['How far is it?', 'Gaano po kalayo?', 'Unsa kalayo?'],
                    ['Left / Right', 'Kaliwa / Kanan', 'Wala / Tuo'],
                    ['Straight ahead', 'Diretso lang', 'Diretso lang'],
                    ['Near / Far', 'Malapit / Malayo', 'Duol / Layo'],
                    ['Wait a moment', 'Sandali lang po', 'Kadiyot lang'],
                    ["Let's go", 'Tara na', 'Tara na'],
                ],
                'Eating out' => [
                    ["Let's eat", 'Kain tayo', 'Kaon ta'],
                    ["What's good here?", 'Ano po ang masarap dito?', "Unsa'y lami diri?"],
                    ['Delicious', 'Masarap', 'Lami'],
                    ['Not spicy, please', 'Huwag pong maanghang', 'Ayaw ug halang'],
                    ['Water, please', 'Tubig po', 'Tubig palihug'],
                    ['Rice', 'Kanin', 'Kan-on'],
                    ['No ice, please', 'Walang yelo po', 'Walay yelo'],
                    ["I'm full", 'Busog na po ako', 'Busog na ko'],
                    ['How much for everything?', 'Magkano po lahat?', 'Pila tanan?'],
                ],
                'Shopping' => [
                    ['How much is this?', 'Magkano po ito?', 'Pila ni?'],
                    ["That's expensive", 'Ang mahal naman', 'Mahal kaayo'],
                    ['Can you lower it a little?', 'Puwede pa pong tumawad?', 'Pwede pa mahangyo?'],
                    ["I'll take it", 'Kukunin ko po', 'Kuhaon nako'],
                    ['Just looking', 'Tumitingin lang po', 'Tan-aw tan-aw lang'],
                    ['Do you have change?', 'May panukli po ba kayo?', 'Naa kay sukli?'],
                ],
                'Where you stay' => [
                    ['I have a reservation', 'May reservation po ako', 'Naa koy reservation'],
                    ['Is there hot water?', 'May mainit na tubig po ba?', 'Naa bay init nga tubig?'],
                    ['The aircon is broken', 'Sira po ang aircon', 'Guba ang aircon'],
                    ['What time is checkout?', 'Anong oras po ang checkout?', 'Unsang orasa ang checkout?'],
                    ["What's the Wi-Fi password?", 'Ano po ang password ng Wi-Fi?', 'Unsa ang password sa Wi-Fi?'],
                ],
                'Emergencies' => [
                    ['Help!', 'Tulong!', 'Tabang!'],
                    ['Call the police', 'Tumawag kayo ng pulis', 'Tawag ug pulis'],
                    ['I need a doctor', 'Kailangan ko ng doktor', 'Kinahanglan ko ug doktor'],
                    ['Where is the hospital?', 'Saan ang ospital?', 'Asa ang ospital?'],
                    ["I'm lost", 'Naliligaw po ako', 'Nasaag ko'],
                    ['I lost my wallet', 'Nawala ang pitaka ko', 'Nawala akong pitaka'],
                    ["I'm allergic to ...", 'May allergy ako sa ...', 'Naa koy allergy sa ...'],
                ],
                'Numbers' => [
                    ['One, two, three', 'Isa, dalawa, tatlo', 'Usa, duha, tulo'],
                    ['Four, five, six', 'Apat, lima, anim', 'Upat, lima, unom'],
                    ['Seven, eight, nine', 'Pito, walo, siyam', 'Pito, walo, siyam'],
                    ['Ten', 'Sampu', 'Napulo'],
                    ['One hundred', 'Isang daan', 'Usa ka gatos'],
                    ['One thousand', 'Isang libo', 'Usa ka libo'],
                ],
            ],
            'phrase_note' => 'Prices and clock time are often said in English or Spanish numbers, so you will hear "two hundred" or "alas dos" as often as the local words.',
            'thanks' => [
                ['Tagalog', 'Salamat (po)', 'Magandang umaga', 'Metro Manila and much of Luzon'],
                ['Cebuano (Bisaya)', 'Salamat', 'Maayong buntag', 'Cebu, Bohol, Siquijor, Negros Oriental, most of Mindanao'],
                ['Ilocano', 'Agyamanak', 'Naimbag a bigat', 'Ilocos, La Union, Cagayan Valley'],
                ['Hiligaynon (Ilonggo)', 'Salamat gid', 'Maayong aga', 'Iloilo, Guimaras, Capiz, Negros Occidental'],
                ['Bikol', 'Dios mabalos', 'Marhay na aga', 'Albay, Camarines Sur, Sorsogon'],
                ['Waray', 'Salamat', 'Maupay nga aga', 'Samar and Leyte'],
                ['Kapampangan', 'Salamat', 'Mayap a abak', 'Pampanga'],
                ['Ivatan', 'Dios mamajes', 'Kapian ka pa nu Dios (greeting)', 'Batanes'],
            ],
            'faq' => [
                ['q' => 'Is English widely spoken in the Philippines?', 'a' => 'Yes. English is an official language, used in schools, government, signs and menus. Most people in cities and tourist areas speak it well; in remote towns you may need simpler words or a few local phrases.'],
                ['q' => 'Should I learn Tagalog or Bisaya?', 'a' => 'Learn the one for where you will spend the most time. Tagalog suits Manila and most of Luzon. Bisaya (Cebuano) suits Cebu, Bohol, Siquijor, Siargao, Davao and most of Mindanao. A handful of words from either is enough to be appreciated.'],
                ['q' => 'What does "po" mean?', 'a' => 'Po is a Tagalog word of respect added to sentences when speaking to elders, strangers or customers. Opo is the polite form of yes. It has no direct translation; it simply makes what you say courteous.'],
                ['q' => 'How do you say thank you in Filipino?', 'a' => 'Salamat, or Salamat po to be polite. Maraming salamat means thank you very much in Tagalog, and Daghang salamat in Bisaya. In Ilocano areas say Agyamanak, and in Bicol, Dios mabalos.'],
                ['q' => 'Is it rude to point at people in the Philippines?', 'a' => 'Pointing a finger at someone can come across as rude. Filipinos often point with their lips or chin, or gesture with an open hand, and that is the safer choice.'],
            ],
            'sources' => [
                ['1987 Constitution, Article XIV (national language and official languages)', 'https://www.officialgazette.gov.ph/constitutions/1987-constitution/'],
                ['Komisyon sa Wikang Filipino', 'https://kwf.gov.ph/'],
                ['Ethnologue: Philippines', 'https://www.ethnologue.com/country/PH/'],
            ],
        ],
    ],
];
