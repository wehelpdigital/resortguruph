# Philippines trivia research brief (Tourist Guide PH)

You research and write one or more "Philippines trivia" pages for a travel guide: the Michelin
Guide in the Philippines, Filipino food in world rankings, Guinness World Records, wonders of the
world in the Philippines and similar. People search for these ("michelin star restaurants
philippines", "tasteatlas philippines", "unesco heritage sites philippines"), so each page must
be complete, exact and current, and every fact must be traceable to a source on the page.

## Sources

- Go to the primary source whenever you can: guide.michelin.com, theworlds50best.com,
  tasteatlas.com, guinnessworldrecords.com, whc.unesco.org, ich.unesco.org, en.unesco.org,
  new7wonders.com, worldtravelawards.com, cntraveler.com, travelandleisure.com, the Department of
  Tourism (tourism.gov.ph, philippines.travel), PNA (pna.gov.ph), PIA (pia.gov.ph).
- When a primary page refuses you (bot check, login, script-only page), use established news that
  reports it: Inquirer, Philstar, GMA, ABS-CBN, Rappler, Manila Bulletin, SunStar, PNA, CNN
  Philippines archive, Reuters, AP. Wikipedia only with its references checked. No blogs, spam,
  scraped or AI farm sites. Don't get around bot checks or paywalls.
- Never guess a URL; list only pages you opened or saw in search results.
- Don't open commons.wikimedia.org or YouTube.
- Rankings change every year: always give the year (and the list's name) with a rank. If an entry
  was in a list in one year and you can't confirm a later year, say "in the 2024 list", never "is
  ranked". When sources disagree, give the primary source's version and note the conflict in
  `notes`.
- Write down the month you checked in `checked` ("December 2026").

## Output

One JSON file per page, at the paths given in your instructions. Valid JSON (escape quotes, `\n\n`
between paragraphs). Shape:

```json
{
  "slug": "michelin-guide-philippines",
  "h1": "Michelin Guide Philippines: Starred and Bib Gourmand Restaurants",
  "meta_title": "50 to 60 characters, the main search phrase first",
  "meta_description": "120 to 156 characters, says what the page lists",
  "card_title": "Michelin Guide Philippines",
  "card_blurb": "One sentence for the trivia hub card.",
  "checked": "December 2026",
  "intro": "2 to 3 short paragraphs: what this is, the headline facts, how the page is organised.",
  "highlights": [{"big": "1st", "label": "short label (only numbers a source gives)"}],
  "sections": [
    {
      "heading": "H2 that a searcher would recognise",
      "intro": "optional 1 to 2 paragraphs",
      "style": "ranked | cards | list",
      "items": [
        {
          "name": "Name of the restaurant, dish, place, record or award",
          "where": "Town or city, Province (when it has a place)",
          "kind": "restaurant | dish | drink | place | heritage | nature | record | award | person",
          "rank": "optional, e.g. '2nd' or '#14 of 100'",
          "year": "the year of the list or award",
          "detail": "2 to 4 sentences: what it is, why it is on the list, anything a visitor should know",
          "source": 1
        }
      ]
    }
  ],
  "did_you_know": ["3 to 6 short facts, each from a listed source"],
  "faq": [{"q": "a question people search", "a": "1 to 3 sentences"}],
  "sources": [{"title": "page title", "publisher": "site or outlet", "url": "https://..."}],
  "photo_queries": ["for the coordinator: name + place of 3 to 5 subjects worth a photo"],
  "notes": "anything uncertain, conflicting or that you could not confirm"
}
```

- `source` on an item is the 1-based index into `sources` (or a list of them). Every item needs one.
- `style`: `cards` (two across, photo and guide link), `ranked` (one per row with a rank badge) or
  `list` (long reference lists: compact rows, two across, no photos or guide links; past 20 items
  the first 12 show with a "Show all" button). One entry per thing per section: put a place's
  results for several years in one entry, not one entry per year.
- Added by the coordinator, not the research: `order` (position on the main page), `hero_photo`
  (the page hero and its card on the main page), item `photo` and `photo_name` (a checked subject
  photo to look up, optionally `name|town`, read by `photos.php`) and `photo_caption` (shown on the
  photo when it is not the item itself: the town of a record, a dish named in a ranking). Every page
  has a hero photo and every card outside a `list` section a photo, each once per page; photos
  checked only for trivia are subject kind `trivia` (files in `rg-media/trivia/`). Check with
  `check.php --photos`. `_hub.json` holds the main page's text (h1, meta, lede, intro, checked, faq).
- `sections`: as many as the topic needs, in the order a reader wants them (the biggest or newest
  first). A complete list beats a sample: if the Michelin Guide lists 25 Bib Gourmand places, list
  all 25.
- `faq`: 4 to 6, the questions people actually search, answered from the page.
- `highlights`: 3 or 4 tiles.

## Writing rules (house style)

- Calm, practical, factual voice; plain neutral English. No hype.
- **No prices** of any kind (no peso amounts, "affordable", "cheap", menu prices).
- **No em dashes (—), en dashes (–) or double hyphens (--).** Use commas or periods. Ranges: "2023
  to 2025".
- **No exclamation points.**
- Banned words: delve, tapestry, vibrant, bustling, nestled, embark, unveil, unlock, elevate, realm,
  breathtaking, plethora, myriad, robust, seamless, leverage, dive into, hidden gem, must-visit,
  must-try, "it is not just X, it is Y", "whether you're", "in conclusion", "picture this", "imagine".
- No ratings or review scores of our own; a list's own score only when the source gives it and it
  matters (TasteAtlas star scores can be left out).
- No first person.
- Don't describe animal fights or cruelty as attractions.

## Conduct

- Stay within the search budget in your instructions; prefer fetching primary pages over more searches.
- Don't touch the project folder, the database or git. Only write your own output files.
- Reply with a short summary: per page, the sections and item counts, and anything uncertain.
