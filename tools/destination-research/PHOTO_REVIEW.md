# Photo review rules (Tourist Guide PH)

You check photo candidates for places, festivals and dishes of Philippine towns. Each sheet image has
up to 6 rows. A row header reads `#<id> [<kind>] <name> -- <town>` with a grey description line under
it, then candidate photos labelled `C1..C4` (and sometimes `cur` or `L1..L3`, photos already on the site).
`titles.txt` in the same folder lists each candidate's file title, source (Flickr or Commons), licence
and description: read it together with the sheet.

For every row pick the ONE label whose photo clearly shows THAT subject, or `none`.

- kind `place`: that specific named place (that beach, falls, church, island, lighthouse, park,
  market, viewpoint...). A different place is wrong even if it looks similar (another church, another
  beach). Use the title and description: a photo titled with another town or country is wrong.
  A generic town or street view is wrong unless the subject is that town or street.
- kind `festival`: that festival in that town (its dancers, costumes, parade, floats, rites).
  The same-named festival elsewhere is wrong.
- kind `food`: that dish or product, clearly visible.
  - A dish or product the row ties to a town or province (its specialty, pasalubong, a regional dish
    such as KBL, pancit molo, linagpang, piaya or La Paz batchoy) is a local product: the photo's title
    or description must place it in that province. A photo from another province (KBL shot in Bacolod
    for an Iloilo or Antique row) or with no location is `none`.
  - Only an everyday dish found all over the country (puto, suman, chicken inasal, fern salad) may use
    a photo without a location, and never one placed in another country.
- Wrong in every case: maps, signs as the main subject, logos, documents, screenshots, mostly-text
  images, portraits of people posing, blurry or very dark photos, photos with a watermark or another
  site's logo, photos where the subject is tiny.
- If a photo is plausible but you cannot tell it is the subject, answer `none`. It is better to leave a
  subject without a photo than to show the wrong place.
- Among correct photos prefer: sharp, well lit, landscape, subject large in frame.

Do not use the internet. Judge from the sheet and titles.txt only.

Output: a JSON array, one entry per row of every sheet you were given, ids exactly as in the headers:
`[{"id": 20012, "pick": "C2"}, {"id": 20013, "pick": "none"}]`
Write it to the file path you were given, then reply with the counts of picks and nones.
