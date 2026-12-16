# Hub item "where" lists: say where exactly

The item pages of the four Things to Do hubs (`database/data/hub_items/{activities,buys,cultures,foods}.json`) each have a `where` list of `{place, note}` entries. Each entry gets a numbered pin on the page's "Where to find it" map and a card below it. Some entries name only a province or a town ("Cavite: province south of Manila where the Philippine Open was played"), so a reader cannot tell where to go. This brief is for making every entry say where exactly.

## What a good entry looks like

- **place**: `Site, Town, Province`, for example `Wack Wack Golf and Country Club, Mandaluyong, Metro Manila`, `Apo Reef Natural Park, Sablayan, Occidental Mindoro`, `Baclayon Church, Baclayon, Bohol`. One site per entry. The town and province must be the real ones (the site's own municipality, not the nearest city). A town on its own is right only when the whole town is the answer (see the hub rules below).
- **note**: one or two sentences, about 12 to 35 words, saying what is there and why a reader would go. Facts only from sources you read.

## Hub rules

- **activities** ("Where to do it"): name the venue or site: the course, dive site, trail, park, river, falls, beach, school or operator base. If a town is known for the activity at several sites, make the entry about the best documented site and name one or two others in the note.
- **buys** ("Where to buy it"): name where to buy: the public market, the makers' street or barangay, a cooperative or weaving centre, a long-running maker's shop or factory outlet that a source names, or the pasalubong centre.
- **cultures** ("Where to meet them"): a town or barangay is often the right answer (people live there). Add where a visitor can learn respectfully when a source names it: a museum, a School of Living Traditions, a cultural centre, a festival. Never frame a community as an attraction to look at.
- **foods** ("Where to try it"): a province alone is too broad: name the town or city known for the dish. When a reliable source names a long-running eatery, market or food street for that dish, name it in the place or the note. Entries for dishes sold everywhere ("Street food carts nationwide", "Chinese restaurants") stay as they are.

## Rules

- Keep entries that already say where (the place or the note names the site). Change only what is vague.
- Every new site name, town and fact must come from a page you read: LGU, provincial or tourism department sites, the Department of Tourism, PIA, PNA, newspapers, universities, museums, the club's or park's own site, Protected Planet or similar. Blogs and personal travel sites do not count. Wikipedia may be a listed source but not the only one for a new site, and the prose never names it.
- A place that has closed is left out. Private clubs: say guest play goes through members or the club when sources say so; do not promise access.
- No prices, peso amounts, opening hours or phone numbers. No em or en dashes, no double hyphens, no exclamation points. Banned words: delve, tapestry, vibrant, bustling, nestled, embark (also "disembark"), unveil, unlock, elevate, realm, breathtaking, plethora, myriad, robust ("Robusta" the coffee is fine), seamless, leverage, dive into, hidden gem, must-visit, must-try, testament to, rich history, steeped in, in conclusion, whether you.
- If you cannot confirm a specific site, keep the entry at town level with a note that says what a visitor finds in that town, or drop the entry when it adds nothing. A list keeps at least three entries.
- If the item's intro, sections, tips or FAQ hint at a place without naming it ("one course in Mandaluyong that people called by that club's name"), name it when a source does, with an edit (below). Do not otherwise rewrite the prose.

## Output

A JSON array, one object per item of your batch, in batch order:

```json
{
  "hub": "activities",
  "slug": "golfing",
  "unchanged": false,
  "where": [{"place": "...", "note": "..."}],
  "edits": [{"field": "sections.0.body", "find": "exact text now in the field", "replace": "new text"}],
  "sources_add": ["https://..."],
  "notes": "one line for the reviewer, or empty"
}
```

- `where` is the full new list in order, unchanged entries included. For an item that needs no change, give `"unchanged": true` and leave out `where`.
- `edits` fields: `intro`, `sections.N.body`, `sections.N.heading`, `tips.N`, `faq.N.q`, `faq.N.a` (0-based). `find` must occur exactly once in that field.
- `sources_add`: the pages you used for the new facts (not ones already in `sources`).

`php tools/hub-items/apply_where.php out.json [--apply]` checks and writes the changes. Then `php artisan rg:map-places` (pins for the new sites), `php artisan rg:map-data` and `php artisan rg:content-dates`.
