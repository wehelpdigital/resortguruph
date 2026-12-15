# Historical marker pages: research brief

Each historical marker of the National Historical Commission of the Philippines (NHCP, earlier the
National Historical Institute) has a page on the site: `/philippine-historical-markers/{province}/{slug}`.
The page always shows the marker's own text (the inscription, as transcribed on Wikidata by the Wiki
Society of the Philippines), its date, address, photo and a map. A researched write-up turns it into a
full page that search engines may index. This brief is for the researcher who writes those write-ups.

## What you get

A batch file (`tools/markers/queue.php --next=N --out=FILE`) with one entry per marker:
`qid`, `name` (English label on Wikidata), `titles` (the title on the plaque, per language),
`town`, `province`, `place` (the site the marker stands at), `street`, `date` (unveiling: YYYY,
YYYY-MM or YYYY-MM-DD), `inscriptions` (language + text), `commemorates` (what Wikidata says the
marker commemorates, with the English Wikipedia article when there is one) and `wikidata` (URL).

## What you write

One JSON object per marker, all in one array in your output file:

```json
{
  "qid": "Q12345",
  "verdict": "ok",
  "title_en": "Barasoain Church",
  "summary": "The church in Malolos where the Malolos Congress met in 1898 and the First Philippine Republic was inaugurated in 1899.",
  "translation": "English translation of the inscription, only when it is not in English",
  "sections": [
    { "heading": "What happened here", "body": "Two to four paragraphs, separated by a blank line." },
    { "heading": "Why it matters", "body": "..." }
  ],
  "visit": "One short paragraph on where the marker stands and what is around it, only what a source says.",
  "sources": ["https://...", "https://..."]
}
```

- `verdict`: `ok`, or `skip` with a `reason` when the marker's subject cannot be confirmed from two
  sources you read (no guessing). A skipped marker keeps its page with the inscription only.
- `title_en`: the English name a traveller would search for ("Fort San Pedro", "Birthplace of
  Apolinario Mabini", "Battle of Tirad Pass"). No "historical marker" in it.
- `summary`: one or two sentences, 110 to 155 characters, plain English. It becomes the page's
  description, so it says what the place or event is, where, and when.
- `translation`: a faithful English translation of the inscription (all of it, paragraph breaks
  kept, names and titles unchanged, dates written out the same way). Do not add or explain anything
  inside the translation. Leave it out when the inscription is in English.
- `sections`: two or three, 220 to 450 words together. Headings are short and specific ("The 1896
  Cry of Pugad Lawin", "From convent to museum", "Who was Leona Florentino"). Tell the history the
  marker refers to and its context, with dates, names and places from your sources. Write for a
  visitor standing in front of the marker. Do not retell the inscription line by line: the page shows
  it already.
- `visit`: optional. Where exactly the marker stands (the church facade, the town plaza), and only
  facts from the data or a source. No opening hours, fees, phone numbers or travel times.
- `sources`: two or more pages you actually read, each a full URL. The marker's Wikidata item does
  not count as one of the two. Good sources: the English (or Filipino) Wikipedia article on the
  subject, NHCP pages (nhcp.gov.ph), the town, city or province government site, the Official
  Gazette (officialgazette.gov.ph), university or museum pages, newspapers (Inquirer, Philstar,
  Manila Bulletin, Rappler, GMA, PNA). Avoid blogs and content farms.

## House style (the apply step rejects text that breaks it)

- No em dashes or en dashes (use commas, periods or "to" for ranges), no double hyphens.
- No exclamation points. No prices, fees or peso amounts.
- None of these words: delve, tapestry, vibrant, bustling, nestled, embark, unveil, unlock, elevate,
  realm, breathtaking, plethora, myriad, robust, seamless, leverage, "dive into", "hidden gem",
  "must-visit", "must-try", "testament to", "rich history", "steeped in". "Unveiled" counts too:
  a marker is "dedicated", "installed" or "put up", and "pinasinayaan" is "inaugurated".
- Plain, calm English. Short to medium sentences. No "In conclusion", no "Whether you are...".
- Claims only as strong as the source words them ("is believed to", "according to the NHCP").
  When sources disagree on a date or name, say so or use the inscription's version.
- Names: use the forms the sources use (Jose Rizal, Andres Bonifacio, Emilio Aguinaldo); Filipino
  terms in italics are not needed, just explain them once ("the *cabildo*" becomes "the town hall,
  or cabildo").
- Never invent anything: no quotes, numbers or anecdotes that are not in a source you read.

## Search budget

About 3 to 5 page reads per marker. Read the English Wikipedia article in `commemorates` first when
there is one, then one more independent source. If a site shows a bot check or will not load, move
on to another source; never try to get around it.
