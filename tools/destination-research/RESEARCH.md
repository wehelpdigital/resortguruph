# Town research brief (Tourist Guide PH)

You research Philippine towns and cities for a travel guide site and write one JSON file per batch.
Every town gets its own guide page ("Tourist spots in {Town}, {Province}") built from your JSON, so
accuracy matters more than length. Use web search and read real sources: the LGU website or Facebook
page, the provincial tourism office, the Department of Tourism, Wikipedia, PhilAtlas, news sites and
established Filipino travel blogs. Do not invent places, dishes, festivals, dates or history. If you
cannot confirm something, leave it out.

## Leads from OpenStreetMap

Before searching, list what volunteer mappers have tagged in each town (attractions, viewpoints,
museums, lighthouses, forts, ruins, heritage sites), from the OpenStreetMap exports on
data.bettergov.ph:

    php tools/destination-research/osm_leads.php show <psgc> [<psgc> ...]

Treat them as leads only. Many are businesses, rentals, resorts, zip lines or misspelled names, and a
few sit on the wrong side of a town border. Add a lead as a spot only when another real source
confirms it is a place visitors can go to, and describe it from that source. Do not list
openstreetmap.org as a source.

## Output

Write the file path you were given: a JSON array, one object per town, in the order given.

```json
{
  "psgc": "174001000",
  "town": "Mambajao",
  "province": "Camiguin",
  "thin": false,
  "lede": "One or two sentences that say what the town is and why a traveler would go.",
  "summary": ["4 to 5 short bullets a traveler should know before going"],
  "why": "Why go (2 sentences)",
  "when": "Best time to go and what to avoid (weather, peak dates) (1 to 2 sentences)",
  "where_to_base": "Where to stay or base yourself (1 to 2 sentences)",
  "who": "Who the town suits (1 sentence)",
  "spots": [
    {
      "name": "Katibawasan Falls",
      "type": "waterfall | beach | island | church | heritage | museum | park | mountain | viewpoint | lake | river | cave | spring | market | farm | landmark | dive site | resort area | other",
      "desc": "2 to 3 factual sentences: what it is, what you see or do there, anything distinctive.",
      "tip": "1 practical sentence: best time, how to get there from the town center, what to bring.",
      "photo_query": "Katibawasan Falls Camiguin"
    }
  ],
  "foods": [
    { "name": "Pastel", "desc": "What it is and why it is tied to the town (1 to 2 sentences).", "where": "Where visitors usually buy or eat it (optional)" }
  ],
  "festivals": [
    { "name": "Lanzones Festival", "when": "Third week of October", "desc": "1 to 2 sentences." }
  ],
  "history": { "heading": "Short headline", "body": "Two short paragraphs separated by a blank line.", "source": "https://..." },
  "getting_there": {
    "intro": "1 to 2 sentences from the nearest airport, port or big city.",
    "methods": [
      { "icon": "plane | ferry | boat | bus | car | train", "title": "By ferry from Balingoan", "subtitle": "about 1 hour", "detail": "1 to 2 sentences." }
    ],
    "footer": "Optional: how to get around once there (habal-habal, tricycle, multicab)."
  },
  "local_tip": "One genuinely useful tip a local would give.",
  "faq": [ { "question": "...", "answer": "1 to 3 sentences." } ],
  "tags": ["3 to 6 short topics, e.g. Waterfalls, Hot springs, Lanzones"],
  "sources": ["https://...", "https://..."]
}
```

- `spots`: 3 to 10 per town, the things a visitor would actually go to (natural sites, churches and
  heritage, museums, markets, viewpoints, beaches, farms, food streets). Use the name people search for.
  Skip malls, chain restaurants, private homes and places that closed.
- `foods`: 1 to 5 local dishes, delicacies or pasalubong tied to the town or province.
- `festivals`: 0 to 3 town fiestas or festivals with their usual month or date.
- `getting_there`: 1 to 3 methods. Travel times as rough ranges are fine.
- `faq`: 3 to 5 questions a traveler would search for (best time, how many days, how to get around,
  is it good for families, what to buy). Answers must agree with the rest of the entry.
- `thin`: true when the town has very little for visitors (a church and a plaza). Still fill what exists;
  the page may be merged into the province page.
- `photo_query`: the words most likely to find a real photo of that exact spot on Wikimedia Commons or
  Flickr (spot name + town or province).

## Leads from Commons photo categories (only when your instructions give you a leads file)

Some towns already have a guide but too few spots with photos. For them you get leads: Wikimedia
Commons categories in the town ("Bauang River", "Forest Lake Bauang") that hold free photos, with
a few example file names. A lead only says that photos exist. It is not a source for facts.

For each lead, decide from real sources (as above) whether it is a place a visitor can actually go
to and is still there: a church, plaza, heritage house, museum, falls, beach, lake, viewpoint,
market, monument or park. Skip private homes, offices, schools, roads, chapels of other
congregations and things you cannot confirm. When the lead is the same place as a spot the town
already has (listed for you, "Our Lady of Mt. Carmel Church (Malilipot)" for "Our Lady of Mount
Carmel Parish Church"), add only `{"name": "<the existing name, exactly>", "commons_category": "<the
lead>"}`: the spot keeps its text and gets the photos. Write the confirmed ones as an additions file:

```json
[
  {
    "psgc": "013307000",
    "town": "Bauang",
    "province": "La Union",
    "spots": [
      {
        "name": "Bauang River",
        "type": "river",
        "desc": "2 to 3 factual sentences from your sources.",
        "tip": "1 practical sentence.",
        "photo_query": "Bauang River La Union",
        "commons_category": "Bauang River"
      }
    ],
    "sources": ["https://..."]
  }
]
```

`commons_category` is the lead's category name exactly as given (without "Category:"). Use the
name visitors search for as `name`, which can differ from the category name. A town with no confirmed
lead is left out of the file. The house style below applies.

## Province overview (only when your instructions ask for it)

Add one more object at the END of the array for the province page ("Tourist Spots in {Province}"):

```json
{
  "type": "province",
  "province": "Camiguin",
  "lede": "...", "summary": ["..."], "why": "...", "when": "...", "where_to_base": "...", "who": "...",
  "history": { "heading": "...", "body": "...", "source": "https://..." },
  "getting_there": { "intro": "...", "methods": [ ... ], "footer": "..." },
  "local_tip": "...",
  "faq": [ { "question": "...", "answer": "..." } ],
  "tags": ["..."],
  "sources": ["https://..."]
}
```

It describes the province as a whole (how many days, which towns to base in, how to move between
them). Spots, foods and festivals stay in the town objects.

## House style (follow strictly)

- Voice: a calm, practical Filipino DIY travel blogger in their 30s. Declarative, specific, no hype,
  no exclamation points. English; a Filipino word is fine where it is the normal word (habal-habal,
  palengke, pasalubong, carinderia, barangay).
- No prices, fees, peso amounts or rates of any kind. Say "a small entrance fee" at most.
- No em dashes or double hyphens. Use commas or periods.
- Never use: delve, tapestry, vibrant, bustling, nestled, embark, unveil, unlock, elevate, realm,
  breathtaking, plethora, myriad, robust, seamless, leverage, dive into, hidden gem, must-visit,
  must-try, "It is not just X, it is Y", "Whether you're", "In conclusion", "Picture this".
- No made-up ratings, review counts, visitor numbers or rankings.
- Write each town fresh. Do not reuse the same sentence pattern across towns.
