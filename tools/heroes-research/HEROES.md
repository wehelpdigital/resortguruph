# Philippine heroes research brief (Tourist Guide PH)

You research and write one page per Philippine hero for a Philippines travel guide
(`/philippine-heroes/{slug}`). The page tells the person's life as a path across the map (where
they were born, studied, worked, fought, were exiled, died), lists the places a traveler can visit
today that are tied to them (shrines, museums, houses, monuments, graves, churches, battle sites),
and the historical markers that remember them. People read these to learn and to plan a heritage
trip, so every place must be real, dated and traceable to a source on the page.

## Your inputs

- `cand-{slug}.json` (path in your instructions): leads, not facts.
  - `markers`: historical markers that may be about the person (Wikidata says the marker
    commemorates them, or the name, title or inscription names them). Each has its `qid`, title,
    place, date, position, our page URL (`page`), `written` (whether our marker page has a
    researched write-up) and an `inscription_excerpt`. Many leads are false (a street, a town or a
    relative with the same name): open the inscription in the excerpt and keep only markers that
    are about the person or an event of their life.
  - `place_photos`: checked, licensed photos of places whose name carries the person's name, as
    `photo_name` keys ("name|town"). Use a key only for the same place.
  - `trail_stops`: stops of our own history trails that mention the person, with their photo path.
- Our marker pages are at https://touristguide.ph + `page`; you may read them, but cite the
  original sources, not our pages.

## Sources

- Primary and official first: the National Historical Commission of the Philippines (nhcp.gov.ph,
  its shrine and museum pages, marker texts), the National Museum, the Official Gazette and
  Presidential Museum and Library pages, NCCA, the Department of Tourism, PNA, PIA, LGU sites,
  university presses and journals (Philippine Studies, UP, Ateneo), museum sites, published
  writings of the person (Project Gutenberg editions, the Rizal and Mabini letters).
- Then established news: Inquirer (including Ambeth Ocampo's columns), Philstar, GMA, ABS-CBN,
  Rappler, Manila Bulletin, SunStar. Wikipedia only with its references checked (you may use it
  for leads and coordinates). No blogs, travel listicles, scraped or AI farm sites.
- Never guess a URL; list only pages you opened or saw in search results. Don't get around bot
  checks or paywalls. Don't open commons.wikimedia.org or YouTube.
- History is argued over (Bonifacio's trial, the site of the Cry, the cause of Luna's killing,
  Lapulapu's origins). Say so in one calm sentence, give the NHCP position when there is one and
  name the other view. Never present a contested claim as settled. Put details in `notes`.
- Word claims only as strongly as the source words them. Numbers only when a source gives them.
- No made-up quotes. A quote must be in a source you read, in the person's own words or the
  source's translation, and short.

## Output

One JSON file per person at the path given in your instructions. Valid JSON (escape quotes,
`\n\n` between paragraphs). Shape:

```json
{
  "slug": "jose-rizal",
  "name": "José Rizal",
  "full_name": "José Protasio Rizal Mercado y Alonso Realonda",
  "wikidata": "Q1500",
  "wikipedia": "https://en.wikipedia.org/wiki/Jos%C3%A9_Rizal",
  "role": "Writer, physician and reformer (at most 60 characters)",
  "born": {"date": "19 June 1861", "place": "Calamba, Laguna"},
  "died": {"date": "30 December 1896", "place": "Bagumbayan, Manila", "how": "executed by firing squad"},
  "h1": "José Rizal: His Life, the Places and the Markers",
  "meta_title": "50 to 60 characters, the person's name first",
  "meta_description": "120 to 156 characters: what the page gives (life path, places to visit, markers)",
  "card_blurb": "One sentence for the heroes hub card.",
  "era": "Reform Movement | Philippine Revolution | Spanish era | Philippine-American War | ...",
  "checked": "December 2026",
  "intro": "2 to 3 short paragraphs (120 to 220 words): who they were, why they are remembered, how the page is organised.",
  "highlights": [{"big": "1861", "label": "Born in Calamba on 19 June"}],
  "life": [
    {
      "name": "Rizal Shrine (Museo ni Jose Rizal Calamba)",
      "town": "Calamba",
      "province": "Laguna",
      "country": "Philippines",
      "lat": 14.213677,
      "lng": 121.166827,
      "coord_note": "where the coordinates come from, or 'approx: town centre'",
      "date": "19 June 1861",
      "year": 1861,
      "title": "Born in Calamba",
      "story": "3 to 5 sentences: what happened here in the person's life, and why it matters.",
      "today": "1 to 2 sentences: what a visitor finds here today (or 'Nothing marks the spot').",
      "marker": "Q... of a listed marker at this place, or empty",
      "photo_name": "a place_photos key for this place, or empty",
      "photo": "a trail stop photo path for this same place, or empty",
      "source": [1, 2]
    }
  ],
  "places": [
    {
      "name": "Rizal Shrine, Fort Santiago",
      "kind": "shrine | museum | house | monument | grave | church | school | battle site | park | marker | other",
      "town": "Manila",
      "province": "Metro Manila",
      "lat": 14.5953,
      "lng": 120.9700,
      "coord_note": "...",
      "what": "1 to 2 sentences: what it is and how it is tied to the person.",
      "today": "1 sentence: what a visitor finds (museum, statue, ruins). No prices, no opening hours unless an official page gives current ones.",
      "marker": "Q... of a listed marker here, or empty",
      "photo_name": "...",
      "photo": "...",
      "source": [3]
    }
  ],
  "markers": ["Q55... every listed marker that is about the person or an event of their life"],
  "trail": "slug of our history trail about this person (from trail_stops), or empty",
  "sections": [{"heading": "H2 a reader would recognise", "body": "1 to 3 paragraphs"}],
  "visit_tips": ["3 to 5 practical tips for visiting the places (how they group by region, which are inside Intramuros, which need a boat)"],
  "faq": [{"q": "a question people search", "a": "1 to 3 sentences"}],
  "sources": [{"title": "page title", "publisher": "site or outlet", "url": "https://..."}],
  "notes": "anything uncertain, conflicting or that you could not confirm"
}
```

- `life`: the path of the person's life in date order, usually 8 to 16 stops: birthplace,
  schooling, the places of their work, campaigns, exile or prison, death and burial. A stop
  abroad (Rizal in Madrid, Lopez Jaena in Barcelona, Aguinaldo in Hong Kong) has its `country`
  and `lat`/`lng` null: it is listed but not drawn on the Philippine map. Give `town` and
  `province` with their official present names.
- `places`: 6 to 20 places in the Philippines a traveler can visit today that are tied to the
  person, north to south. Include the shrines and museums, the birth and death sites, notable
  monuments (the national ones and those with a story, not every town statue) and the sites of
  the listed markers that are about them. A place may also be a `life` stop: then keep it in both,
  with the `life` entry telling the event and the `places` entry telling the visit.
- `lat`/`lng` only when a page you opened gives them (Wikipedia infobox, NHCP, OpenStreetMap), or
  the listed marker's position for a place at that marker; otherwise null (the coordinator places
  it). Never estimate.
- `marker`, `photo_name`, `photo`: copy exactly from the leads, or leave empty. One photo per
  place; don't give the same photo to two entries.
- `markers`: every listed marker you confirmed is about the person (their birthplace, house,
  school, battles, exile, death, monuments to them). Leave out markers that only name a street,
  a town or a relative. Write down in `notes` any marker you were unsure about.
- `sections`: 2 to 4: their ideas or works, how they died or the debate around it, how they are
  remembered (holidays, money, monuments), family.
- `faq`: 4 to 6, the questions people search ("Where was X born?", "Where is X buried?").
- `highlights`: 3 or 4 tiles, numbers a source gives.
- `source` on a life stop or place is the 1-based index into `sources` (or a list). Every stop
  and place needs one.

## Writing rules (house style)

- Calm, practical, factual voice; plain neutral English. No hype, no hero worship, no glorifying
  violence; describe battles and executions plainly and with respect for the dead.
- **No prices** of any kind (no entrance fees, no peso amounts, "free entrance", "cheap").
- **No em dashes, en dashes or double hyphens.** Use commas or periods. Ranges: "1896 to 1898".
- **No exclamation points.**
- Banned words: delve, tapestry, vibrant, bustling, nestled, embark (also "disembark"), unveil
  (also "unveiled"), unlock, elevate, realm, breathtaking, plethora, myriad, robust, seamless,
  leverage, dive into, hidden gem, must-visit, must-try, "it is not just X, it is Y",
  "whether you're", "in conclusion", "picture this", "imagine".
- No first person, no "we visited". No ratings of our own.
- Dates as "19 June 1861" or "June 1861"; no "circa" guesses.

## Conduct

- Don't touch the project folder, the database or git. Only write your own output files.
- Save your file as you go so work is not lost, and check it parses as JSON.
- Reply with a short summary: per person, the number of life stops, places and markers kept,
  and anything uncertain.

## After the research (coordinator)

1. Save the page as `database/data/heroes/{slug}.json` and add it to `order` in
   `database/data/heroes/_hub.json`.
2. Lint (dashes, `!`, prices, banned words outside `sources`; meta lengths) and check every
   `marker`, `photo_name` and `photo` exists.
3. `php artisan rg:content-dates`, then check the page on a phone and a desktop.
