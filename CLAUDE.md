# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this project is

Public-facing Laravel 12 frontend for **Resort Guru PH**, an SEO directory of Philippines resorts, hotels, and Airbnb stays. The companion super-admin lives in the **btc-check** "mother system" at `C:\xampp\htdocs\btc-check` under the "Resort Guru" sidebar entry (added under Ani-Senso, in `btc-check/resources/views/layouts/sidebar.blade.php`). Both apps share the same MySQL database (`onmartph_axis`), but only this frontend app owns the `rg_*` migrations.

## Architecture

- **Two Laravel apps, one DB**:
  - Mother super-admin (`btc-check`, Laravel 12 + Bootstrap 5 + Skote theme): manages keywords, SEO pages, owners, resorts, gold-points ledger, GCash approvals, blog, static pages, settings.
  - This frontend (`resortguruph`, Laravel 12 + precompiled Tailwind): public site + resort-owner dashboard.
- **All new tables prefixed `rg_`**. The mother app's existing `users` and other tables are not touched.
- **Auth isolation**: distinct `APP_KEY`, distinct `SESSION_COOKIE=rg_session`. Mother app uses `users` for super-admins; this app uses `rg_owners` via a custom Eloquent provider (`config/auth.php`).
- **DB connection**: see `.env` (shared `onmartph_axis` MySQL). All app `.env`s should point at the same DB; only this app runs migrations.
- **Routing**: catch-all keyword route is the LAST line of `routes/web.php` — any new public route must be added before it.
- **Bidding engine (Phase 2, not yet wired)**: schema is in `rg_listings` with `bid_gp` as the sole sort key. Append-only `rg_gp_ledger` + `rg_gp_holds` is the GP accounting model (never mutate balances directly).

## Common commands

```bash
# Frontend dev server
php artisan serve --port=8001

# Run migrations
php artisan migrate

# Seed sample keywords, SEO pages, static pages, and blog posts
php artisan db:seed

# Storage symlink (uploads)
php artisan storage:link

# Clear compiled views after Blade edits
php artisan view:clear

# List routes
php artisan route:list

# Publish to production (Laravel Cloud) from a local machine
php artisan rg:cloud-sync-db        # mirror every rg_* table from the shared DB into the Cloud DB
php artisan rg:cloud-sync-media     # upload storage/app/public (rg-media, rg-blocks) to the Cloud bucket
```

## Production (Laravel Cloud)

- Live at https://resortguruph-production-vsv3ln.laravel.cloud, auto-deploys from `main`. Cloud runs migrations on deploy.
- Cloud has its **own** MySQL database, separate from the shared `onmartph_axis` DB the btc-check admin edits. Admin edits only reach production after `php artisan rg:cloud-sync-db` (needs `CLOUD_DB_*` in local `.env`, public endpoint enabled, TLS on by default).
- The media library is committed under `storage/app/public` and ships with each deploy; composer's `post-install-cmd` creates the `public/storage` symlink. `/storage/{path}` falls back to `StorageFileController` (streams the local file, else redirects to the bucket).
- Runtime uploads (owner dashboard) go to `config('filesystems.media_disk')`: the Cloud bucket in production (auto-detected from `LARAVEL_CLOUD_DISK_CONFIG`), the `public` disk locally.
- Framework tables (sessions, cache, jobs) come from the guarded `2026_11_18_000000_create_framework_tables_if_missing` migration.
- `php artisan rg:content-snapshot` exports public content (personal data stripped) to `database/snapshots/content` for seeding a fresh DB. It is NOT committed by default because the GitHub repo is public; for an existing production DB use `rg:cloud-sync-db`.
- Never store absolute dev URLs (`http://resortguruph.test/...`) in content. The snapshot/sync rewrite them and the `RewriteLocalUrls` middleware is a safety net, but write root-relative `/storage/...` paths.
- Everything the pages load is self-hosted under `public/vendor` (Tailwind 3.4.17 + forms/typography, Splide 4.1.4, Sortable 1.15.2, Inter + Plus Jakarta Sans woff2). Only Google Maps stays external: embeds everywhere, plus the Maps JavaScript API in the trip builder when `GOOGLE_MAPS_KEY` is set.
- Trip builder preview (step 5, `dashboard/trips/builder-script`): "Animated route" by default. Without a key the SVG animation is drawn over Google's keyless map, shown at a centre and whole zoom (`ll` + `z`) and projected with the same Web Mercator maths so pins sit on the towns; a shield stops the map being dragged out of line. The lines follow the roads: `App\Services\RoadRoutes` asks the OpenStreetMap OSRM server (routing.openstreetmap.de, coordinates only, generic user agent) for each day's run of stops, caches it 30 days, and the sketch falls back to curves when it fails. With `GOOGLE_MAPS_KEY` (browser key with Maps JavaScript API + Routes API) it animates along real roads with our own pins; a bad key falls back to the sketch, a leg with no road route to a straight line. "Road directions" is Google's keyless directions embed per day, routed town to town (that embed fails a whole day if it cannot find one spot name).
- Food trips: dishes with a `w` (where to buy or eat) in the town research become `eat` candidates ("Food stop", a timed stop with travel), shown in step 4 only when the Food interest is picked, with a Food tab. Dishes without that stay `food` ("Food to try", eaten along the way). Every card has a type badge with an icon (food, sea, nature, heritage, festival colours).
- Trip builder step 4 groups the cards by type (`GROUP_OF` in the builder script: churches, museums and heritage, beaches and islands, food stops and markets...), six per group with "Show N more". `TripRecommender::buildCandidates` keeps one card per place: same-town names that share a signature (`sig()`/`sameAs()`, words in `SIG_SKIP` ignored) are merged, a photo is used on one card only, a dish once per province. Bump the `trip_cands_vN_` cache key after changing it.
- Trip builder step 5 ("Your days") is a card plan: every stop is a card (photo, times, type, - / + for the time there, x to take it out) that drags (Sortable, group `plan`) to another place in its day or to another day, including a free day; "Auto-arrange" (the `fit` endpoint) and "Shortest order" per day, Undo, and every change re-times the days and replays the map. Hovering a card grows its pin. `storePlan` ksorts the validated `route` before reading days by position (validation can put an empty day first).
- Places to stay in the planner are real businesses from OpenStreetMap: `database/data/trip_stays.json` (built by `tools/destination-research/osm_stays.php` from the HOT Philippines points-of-interest export, up to 12 per town, resorts first), read by `TravelGeo::stays()`. Night options name a few, the preview lists four per night with a "tap to add" button and an OpenStreetMap credit; a picked one is saved as a `stay` item (checked against the file). No ratings or prices.
- Homepage hero video is self-hosted at `public/videos/hero-philippines.mp4` (built from our own photos with ffmpeg); the old YouTube URL is kept in the block's `background_video_youtube`.

## Launch phase 1 (SEO only): account features hidden

- `App\Support\Phase` (config `rg.accounts_open`, env `RG_ACCOUNTS_OPEN`, default **false**). While false: no Sign in, Plan your trip or For Business in the header and drawer (their place is a single "List your business" button to the inquiry form, the `@else` of `@accounts` in `public-header`), no trip-planner cards or "Save to trip" buttons, no review or comment sign-in prompts. Wrap such UI in `@accounts ... @endaccounts` (Blade directive from `AppServiceProvider`). Login, register and the dashboard still work by direct URL.
- "List your business / property / restaurant" buttons use `Phase::listUrl()`, which is the inquiry form (`/list-your-business`, `BusinessInquiryController`) while closed. Content blocks that still link to `/register` or `/become-a-partner` are rewritten to the form by the `PhaseLinks` middleware. `/become-a-partner` redirects to the form (except the builder's `?_lt=` live edit) and `/create-your-adventure` redirects to the destinations.
- Inquiries are stored in `rg_business_inquiries` and forwarded by `App\Services\InquiryForwarder` to the btc-check admin's intake endpoint (`RG_MOTHER_INQUIRY_URL` = `https://<admin>/api/resort-guru/inquiries`, shared key `RG_MOTHER_INQUIRY_KEY` = btc-check's `RG_INQUIRY_KEY`, sent as `X-RG-Inquiry-Key`). Unconfirmed ones are retried by `php artisan rg:forward-inquiries` (scheduled every 10 minutes). `rg:cloud-sync-db` never copies this table (it is live-only).
- In btc-check: Resort Guru > Business Inquiries (`RgBusinessInquiriesController`, views `resortGuruAdmin/inquiries*.blade.php`, sidebar badge for new ones). Its intake matches by uuid, so on a shared DB it only marks the row received.
- robots.txt is dynamic (`SitemapController::robots`, there is no `public/robots.txt`): it disallows sign in, sign up, member, admin, private trip and preview paths (`Phase::PRIVATE_PATHS`), plus the trip-planner and partner pages while closed. `NoIndexPrivatePages` adds `X-Robots-Tag: noindex` on the same paths.

## Design system (public site)

- Tokens, header, drawer, footer live in `resources/views/layouts/partials/public-{theme,header,footer}.blade.php`.
- Logo: `layouts/partials/brand-logo.blade.php` (mark = `public/images/brand/logo-mark.svg`, the warty pig explorer). Set `rg_settings.logo_style = classic` to restore the original purple pig + Tahu wordmark.
- Photo heroes on hub/destination pages use the dark `rg-hero-dark` treatment; payload `hero_style: "light"` restores the white-washed look.
- Colors: `brand`/`blue` = ocean blue, `coral` = primary CTA, `sun` = highlight, `ink` = dark surfaces. Headings use Plus Jakarta Sans, body Inter, the Tahu script stays for brand accents.
- `--rg-header-h` (set by JS) drives sticky sub-navs and anchor offsets; don't hardcode header heights.
- Header (`public-header.blade.php`): one row with mega menus (Destinations / Food / Things to Do / Blog / For Business), a search overlay (`/` key or the search button) and the mobile drawer. Menu data comes from `App\Services\HomeShowcase` (cached). A page can make the header transparent over its hero with `@section('header_overlay', '1')` and pull the hero up by `var(--rg-header-h)` (see `home/showcase.blade.php`).
- Homepage is the hand-built `home/showcase.blade.php` (data: `HomeShowcase`); `rg_settings.home_layout = blocks` switches back to the block-builder homepage.
- Sub pages share the **page kit** (`layouts/partials/page-kit.blade.php`, CSS + small JS): `partials/page-hero.blade.php` (photo hero under the transparent header, crossfade when given several slides, breadcrumbs, kicker, chips, actions; sets `header_overlay` itself), `partials/page-aside.blade.php` (sticky "On this page" TOC built from the main column's h2s, plan card, share, business card; desktop >= 1280px) and the `pk-jump` chip bar for smaller screens. Mark the content column with `data-pk-main`.
- Guide content (`.pk-guide`: keyword pages, blog posts, fiestas) is restyled by the page kit with `!important` rules because seeded `custom_html` blocks inject per-page CSS (`.page-{slug} h2/p`). Keep the `page-{slug}` class on the article, not on wrappers that hold the aside.
- Admin HTML inside the two-column layouts goes through `App\Support\PageKit::balance()` so stray closing tags cannot push the sidebar out of the grid.
- Block-rendered heroes (`hub_hero`, `dest_hero_search`, `home_hero_centered` with a photo) slide under the header via `PageKit::leadsWithDarkHero()` + the `pk-pull` wrapper class.
- Destinations index and region pages are hand-built too: `destinations/showcase.blade.php` and `destinations/region.blade.php`, data from `App\Services\DestinationShowcase` (cached 10 min; curated per-region travel facts live in its `FACTS` const). `rg_settings.destinations_layout = blocks` (or a live-editor `_lt` request) switches back to the block-builder pages.
- Keyword guide pages (`/{slug}`) use the designed `keyword-guide.blade.php`: the controller renders each block separately (`BlockRenderer::renderEach`) and the view places them in sections (overview, where to stay, things to do, the full guide, food, getting there, FAQ, reviews, keep exploring). Blocks it draws from payload are listed in `KeywordPageController::GUIDE_DATA_ONLY`; every other block stays in "The full guide" in its original order. The live editor and `rg_settings.guide_layout = classic` use the old single stream (`keyword-page.blade.php`).
- The "we recommend" band (`partials/listings-rows` + `partials/listings-style`) shows listing #1 as a large "Top pick" card and the rest as compact cards; the seal is `public/images/verified-seal.svg`.
- Homepage hero (`home_unified_search`) is "immersive" when it has a background video/image; set payload `hero_style: "light"` for the old faded look. Phones get the poster image instead of the YouTube iframe.
- Seeded `custom_html` in guides (tourist spot lists, festivals, field notes, related reads, map, food cards, history) is re-rendered at view time by `App\Support\GuideHtml::transform()` into `.gh-*` components (CSS in the page kit). Unrecognised markup passes through unchanged; the stored HTML is never rewritten.
- On the designed guide view `GuideHtml::startPage()` turns on per-page photo de-duplication: a photo (same file content) shows once; repeats and placeholders become a gradient panel (`.gh-ph`) in cards, and repeated `image` blocks are dropped. Image captions come from `rg_media` (place + credit), not the seeded Commons file names. Two image blocks in a row become a pair (`PageKit::figures`). Text chapters are numbered by CSS counters.
- The seeded "Tourist spots in X" list is pulled out of the full guide into the Things to do section (`keyword-guide.blade.php`, `$spotsHtml`); the short attractions grid is dropped when the list covers its places, and on tourist-spot / where-to-go guides Things to do comes before the stays. Spot cards use the page's attraction photo for the same name, then the tourist-spot library; generic town photos (`rg-media/destinations/*`) are not used, those spots become text cards after the photo cards.
- Blog bodies (`content_html`) are re-laid out by `App\Support\BlogHtml::transform()`: "Day N:" sections become a timeline, tinted callouts become cards, the appended where-to-stay grid becomes cards (styles in `blog/show.blade.php`, `.bx-*`).
- Checked photos: `database/data/subject_photos.json` maps each place / dish / festival (normalised name + place) to a reviewed photo and lists `_blocked` photos that show something else. `GuideHtml::subjectPhoto()` reads it for spot, attraction, food and festival cards; `GuideHtml::isPlaceholder()`/`usable()` treat blocked or missing files as no photo (guides, blog figures, hero slides). Tools in `tools/image-audit/` (subjects, fetch_subjects, subject_sheets, apply_subjects, apply_blogfigs, block_photos, usage_sheets, localize_hotlinks). Photos without a known free licence are not spread to new pages. Town food cards without a checked photo borrow the foods-hub photo only for the same dish, a dish the name lists ("Bulalo and goto") or a neutral word ("Native bibingka", `GuideHtml::DISH_NEUTRAL_WORDS`); a place or variant name ("Alaminos longganisa", "Adobo sa dilaw") gets no photo (`GuideHtml::dishPhoto`).
- Town guides (`/tourist-spots-in-{town}-{province}`) come from the research JSON in `tools/destination-research/data/` (brief: `RESEARCH.md`): `photo_subjects.php` -> `fetch_candidates.php` -> `image-audit/subject_sheets.php` + `sheet_titles.php` -> photo review (`PHOTO_REVIEW.md`) -> `apply_subjects.php` -> `build_pages.php --apply` (a town needs 2 spots with checked photos) -> `build_province.php`, `link_pages.php`, `trip_geo.php`. For towns still waiting, `commons_leads.php` lists the town's Commons subcategories with free photos (matches for spots that have none, and leads for new spots), `leads_review.php` turns them into an additions file for `add_spots.php` (which stores the spot's `commons_category`) and into review sheets without more API calls. Commons lets a client without a contact address make about ten API requests a minute: keep one Commons job running at a time and leave `COMMONS_GAP` at 6.
- Content audits in `tools/content-audit/` (dry run by default, `--apply` writes and saves the old rows to `storage/app/content-backups/`): `foreign_blocks.php` finds guides seeded from another destination's template (Pangasinan pages carrying "What's in La Union?", La Union hero photos and key facts) and retitles / replaces / removes those blocks; `template_text.php` fills leftover `$area` placeholders and rewrites known template lines (and stray closing quotes); `blog_teasers.php` rebuilds blog/guide link lists that the importer split across text sections; `prices.php` strips peso amounts (house rule: no prices); `em_dashes.php`; `blog_covers.php` gives posts that shared one cover their own photo; `blog_tiles.php` drops blog "at a glance" tiles about another place; `dup_blocks.php` removes blocks repeated on one page; `old_page_meta.php` rebuilds the H1, title casing, meta title and meta description of the seeded restaurant / resort keyword pages from their phrase (only text that still matches the old templates; near-twin keywords such as "where to eat alabang" and "where to eat in alabang" get different wordings, and a rerun keeps what is there); `faq_template.php` cleans the seeded FAQ templates (drops the "How much does ... cost on average" item and the "fly into the nearest hub" airport non-answer, hotel questions on tourist-spot pages and repeated questions, and rewrites questions and answers that paste the raw keyword, "Is parking available at most beach resort in Palawan properties?"); `listing_text.php` rewrites the template lines that send readers to "the listings above" or tell owners to "claim a spot" (there are no listings while accounts are closed); `redirect_links.php` points stored links at final URLs instead of 301s (including the merged pages below); `generated_reviews.php` keeps the 4,166 seeded reviews as drafts (`--undo=FILE` republishes); `merged_pages.php` unpublishes the pages and posts listed in `database/data/redirects.php`. All edit the shared DB, so production needs `rg:cloud-sync-db` afterwards.
- Fiesta pages (`/fiestas/{slug}`, `FiestaController`) render their `rg_content_blocks` (owner_type `fiesta`). The written body comes from `database/data/researched_fiestas.json` through `ApplyResearchedFiestaContentSeeder::applyEntry()` (short version card, facts, what to expect, why go, what makes it different, history, highlights, tip, tags, map, sources, byline; optional `headings` overrides). Re-running the whole seeder drops later hand edits, so new research goes through `tools/fiesta-research/apply.php batch.json ... [--apply]`: each entry carries a `verdict` (`ok`, `fix` with corrected fields, `drop` = could not be confirmed as listed, unpublished), the text is linted for dashes, `!`, prices and banned words, and needs 2+ sources (shown as "Sources and further reading"). Run `tools/content-audit/fiesta_meta.php --apply` afterwards. All 74 published fiestas have a researched body; 8 invented or lapsed listings were unpublished (Dec 2026).
- Merged content: `database/data/redirects.php` (old path => new path, read by `App\Support\Redirects`) is answered with a 301 by the global `ContentRedirects` middleware before routing, and the sitemap leaves those paths out. Used for the old CSV "tourist spot in X" pages (now the researched province and city guides) and blog posts that covered the same trip twice. To merge another page: add it to the map, run `merged_pages.php --apply`, then `redirect_links.php --apply`. Blog "where to stay" cards (`BlogHtml::stays`) follow the map and show one card per target.
- One card per thing per page: `App\Support\CardDedupe::run()` (keyword guide view) drops later spot / food / festival / story cards with a name or link already shown, in display order; library places that fill in for photo-less spots (`GuideHtml::areaSpots`) also skip a near-same name (`spotSig`/`sameSpot`: same kind word and one name's distinctive words inside the other's, "Tambobong White Sand Beach" after "Tambobong Beach"); the related-reads band skips stories and covers already on the page (`GuideHtml::markLink/linkShown`). Grids of three trim to whole rows (reviews, "More destinations", blog list page 1 = featured + 12).
- The public layout head trims the `title`, `meta_description` and `canonical` sections (`$__env->yieldContent`) and falls back to `public/images/og-default.jpg` when a page sets no `og_image`. Keyword page breadcrumbs use the title up to its first colon, with its stored casing.
- On-page SEO: `rg_seo_pages.canonical_url` is stored root-relative (`/slug`) and wrapped in `url()` by the views; a page whose canonical points elsewhere (near-twin keywords, `tools/content-audit/duplicate_canonicals.php`, `--undo=FILE` reverts) is left out of the sitemap, the related band, homepage trending and the footer keyword clouds. Titles: the first candidate of 50 to 60 characters, else the longest up to 60 (builders, fiesta_meta, region view, hub item pages add the brand only when it fits). Blog posts and fiestas link to the town / province guides they mention through `App\Support\GuideLinks::forText()` / `forPlace()` + `partials/guide-links` (cache `rg.guide_links.v1`). Read-only audit: `tools/content-audit/seo_audit.php`.
- CSS: Tailwind is precompiled into `public/css/rg-tailwind.css` by `php artisan rg:build-css` (or `npm run build:css`; Tailwind CLI 3.4.17 via `tools/css/build.cjs`, scanning views, app, config, database/data and a dump of the markup stored in the `rg_*` tables). After adding classes in views or admin content, rebuild and commit the CSS and `resources/tailwind/*`. `TailwindFallback` middleware adds the deferred play runtime and logs "Tailwind classes missing" when a page uses a class the build has not seen (`?_lt=` keeps the runtime; `?_tw=play` renders with it for comparison outside production). Design tokens live only in `public/vendor/tailwind/rg-tailwind-config.js`. Write class names out in full (or add them to the safelist in `build.cjs`). The LCP preload comes from the first `<img fetchpriority="high">` (`App\Support\PageAssets`); Splide loads only on pages whose content mentions it. Pageview counters must not touch `updated_at` (sitemap lastmod). The head always prints an absolute canonical without a query string (except `?page=N`); `@section('robots')` and `@section('og_type')` override the defaults. `/?q=term` opens the search overlay (WebSite SearchAction). `tools/content-audit/redirect_links.php` rewrites stored links that point at 301 URLs.
- Ads (`App\Support\Ads`, `partials/ad-slot`): views place a unit with `@include('partials.ad-slot', ['format' => 'leaderboard'|'rectangle'|'halfpage'|'inarticle'|'responsive', 'slot' => 'name'])`; long HTML (full guide, blog body, block pages) gets in-content units from `Ads::weave()` / `Ads::before()`, called from views only; sidebars get theirs through `partials/page-aside`. `rg_settings.ads_mode` (group "ads"): `placeholder` (default, a reserved "Advertisement" box, no external request), `adsense` (needs `ads_client` ca-pub id and `ads_slot_{leaderboard,rectangle,halfpage,responsive,inarticle,default}`; the AdSense script loads once, async) or `off`. Never on private pages, the inquiry form or the live editor.
- Images: every public `<img>` goes through `App\Support\Img` (`Img::tag()` / `Img::attrs()` in views with a sizes preset such as hero, content, card, thumb; `Img::html()` for stored HTML, already called by BlockRenderer and BlogHtml). It prints width/height, lazy + async decoding, and a WebP srcset from `storage/app/public/rg-variants/{640|1280}/` (manifest `database/data/image_variants.php`). Only the page's LCP hero gets `priority => true`. Alts come from `Img::altFor()` or `GuideHtml::placeAlt()` ("Name, Town"); decorative images get alt="", never a file name. Run `php artisan rg:image-variants` after adding photos (incremental) and commit `rg-variants/` with the manifest. JSON-LD image credits come from `Img::object()` (rg_media credit + source_url). The sitemap has image entries; bump `rg.sitemap.vN` after changing it.
- Blade treats `'@context'` as its `@context` directive: write JSON-LD keys as `"\x40context"` in views.
- Demo businesses are hidden, not deleted (`App\Support\DemoBusinesses`): resorts, restaurants and adventures with a reserved `.test` e-mail (`@dummy.test`, `@example.test`) and partners with no `owner_id`. Public queries use `real()` (`RgResort`, `RgRestaurant`, `RgAdventure`, `RgPartner`); listings show only when their business is real, and a demo resort page is 404 unless its owner is signed in. Never show invented ratings, review counts or reviewer quotes: the seeded spot cards' random ratings and quotes are dropped at render (`GuideHtml::SHOW_SEEDED_SPOT_RATINGS`), the generated `rg_destination_reviews` rows are drafts (only `published` reviews are shown, counted or put in AggregateRating), and the legacy region pages no longer make up testimonials. The homepage hero, stats strip and meta description show a count only when it is above zero and mention reviews only when real ones are published. An empty partner directory says so and is `noindex`.
- Location videos: `database/data/location_videos/part-*.json` (page slugs + key, YouTube id, title, channel), read by `App\Support\LocationVideos` and shown by `partials/location-video` (local thumbnail, youtube-nocookie iframe only after a click, VideoObject JSON-LD when the publish date is known) on keyword guides (`#video`, after Things to do), region pages and hub item pages (`compact` variant after the sections, listed under the page path such as `filipino-food-dishes-what-to-eat/adobo`, keys `{hub}/{slug}`; part-11 to part-18). Mall, terminal and business-district pages use walking-tour videos. Picks never show animals killed or fed, gambling, prices in titles, or (on the peoples pages) sensational, poverty or "visit the tribe" framing; an entry with no `video_id` records that nothing suitable was found. Titles are NFKC-normalised for display ("𝘿𝙖𝙧𝙖" style letters become plain text). After changing the data run `php artisan rg:video-thumbs` and commit `storage/app/public/rg-media/video-thumbs/`.
- Keyword guide section titles use the `--gx-h2` / `--gx-eyebrow` CSS variables (`keyword-guide.blade.php`); keep the `#guide` head tight (no empty space under "Everything to know before you go").
- Overview layout (keyword guides): summary beside the score card, then the why/when/where/who tiles and local tips in a masonry grid (`.gx-glance`); the getting-there map stretches to the directions column; Keep exploring is tags, cross-check cards (4 across) and a wide byline band. Avoid two columns where one is much taller than the other.
- Hub items (foods, pasalubong/buys, activities, cultures) have their own pages at `/{hub path}/{item slug}` (routes `foods.item`, `buys.item`, `activities.item`, `cultures.item`; `HubItemController` + `App\Services\HubItems`; view `hubs/item.blade.php`). Items come from the hub controllers' public `categories()`, so a new item gets a page by itself. Written content is `database/data/hub_items/{hub}.json` keyed by slug (title, meta_title, meta_description, intro, sections [{heading, body}], where [{place, note}], tips, faq [{q, a}], photo_queries, sources, optional match). An item with an intro and 2+ sections is indexable and in sitemap.xml; the others render `noindex, follow`. Hub cards link to the pages (the quick-look dialog only shows when a block has no `item_url_prefix`) and old `#item-{slug}` links redirect. Item pages show only photos with a known free licence (`HubItems::SHOW_UNCREDITED = false`): the checked subject photo first, then credited `rg-media/{hub}/{slug}-N` files. "Where to find it in our town guides" scans `tools/destination-research/data` against published `tourist-spots-in-*` pages.

## Where things live

| What | Where |
|---|---|
| Public routes + dashboard | [routes/web.php](routes/web.php) |
| Public layout (precompiled Tailwind) | [resources/views/layouts/public.blade.php](resources/views/layouts/public.blade.php) |
| Dashboard layout | [resources/views/layouts/dashboard.blade.php](resources/views/layouts/dashboard.blade.php) |
| Auth controllers | [app/Http/Controllers/Auth](app/Http/Controllers/Auth/) (custom owner guard, NOT laravel/ui) |
| Eloquent models | [app/Models](app/Models/) (all prefixed `Rg*`) |
| Rg_* migrations | [database/migrations](database/migrations/) |
| Content seeders | [database/seeders](database/seeders/) |
| Keyword page renderer | [app/Http/Controllers/KeywordPageController.php](app/Http/Controllers/KeywordPageController.php) — increments pageview counter with bot-UA filter |
| Sitemap + robots | [app/Http/Controllers/SitemapController.php](app/Http/Controllers/SitemapController.php) — output cached 1 hour |
| Settings access | `\App\Models\RgSetting::get('key', $default)` (cached 5 min in `Cache::remember`) |

## Mother-app touchpoints

- Sidebar entry: `C:\xampp\htdocs\btc-check\resources\views\layouts\sidebar.blade.php` — Resort Guru block inserted after Ani-Senso closes.
- Controllers: `C:\xampp\htdocs\btc-check\app\Http\Controllers\resortGuruAdmin\` — 10 controllers (Dashboard, Keywords, SeoPages, Owners, Resorts, GoldPoints, GcashApprovals, Blog, StaticPages, Settings).
- Views: `C:\xampp\htdocs\btc-check\resources\views\resortGuruAdmin\` — uses Skote layout via `@extends('layouts.master')`, the `@component('components.breadcrumb')` pattern, Yajra DataTables AJAX, SweetAlert2 confirmations, Toastr notifications, TinyMCE editor.
- Routes: appended to bottom of `C:\xampp\htdocs\btc-check\routes\web.php` (BEFORE the catch-all `{any}` route).
- Mother app does NOT run migrations for `rg_*` tables; controllers use `DB::table()` with `Schema::hasTable()` guards.

## What shipped in Phase 0 + Phase 1

- Frontend Laravel 12 scaffolded + shared-DB config + owner auth guard
- 13 rg_* migrations created and run against shared MySQL
- Mother-app Resort Guru module: sidebar + 10 controllers + 18 admin views
- Public site: home, 10 keyword pages with JSON-LD, resort detail with branding colors, blog, static pages, contact, sitemap.xml, robots.txt
- Auth: register / login / forgot-password using `rg_owners`
- Owner dashboard: overview, profile, multi-step resort CRUD with media uploads + color picker, Gold Points ledger, GCash top-up flow with screenshot upload, activity log, stubs for deferred features
- Content seeders: 10 Philippines keywords with naturally-written 800+ word pages (no em-dashes), 4 static pages, 3 blog posts

## Deferred to future phases

- **Phase 2**: Bidding engine, listing claim/extension flow, outbid notifications, near-expiry scheduled job.
- **Phase 3**: Drag-drop block-based page builder (SortableJS), shared media library.
- **Phase 4**: AI content generation (admin-free, owner-paid in GP per token, OpenAI-compatible).
- **Phase 5**: Redis-backed traffic counter with bot filter, traffic reports, notifications module, tutorials, SMTP settings UI, redirect manager.

## Conventions

- Naming: tables `rg_*`, models `Rg*`, mother-app controllers under `resortGuruAdmin\` (camelCase namespace mirroring `aniSensoAdmin`).
- All GP mutations should wrap in DB transactions with `SELECT ... FOR UPDATE` (will be enforced in Phase 2 bidding logic).
- "GP to top" hint must be quantized to nearest `bid_top_hint_quantum_gp` (setting, default 50) to prevent probe-and-bid attacks.
- Confirmations: SweetAlert2 modal in admin, native confirm/modal in dashboard. No alert() boxes.
- Content style for SEO pages: no em-dashes (use commas or periods), keywords appear 4-6 times distributed naturally, FAQ JSON in `rg_seo_pages.faq_json`.

## Repository

- Remote: https://github.com/wehelpdigital/resortguruph.git
- Default branch: `main`
