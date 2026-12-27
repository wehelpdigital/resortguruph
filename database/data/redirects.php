<?php
/**
 * Permanent (301) redirects for content that was merged into another page, read by
 * App\Support\Redirects (the ContentRedirects middleware answers before routing, and the
 * sitemap leaves these paths out). Keys are paths without the leading slash, lower case;
 * values are root-relative targets. The old rows are unpublished in the database, so lists,
 * related bands and the sitemap skip them; tools/content-audit/redirect_links.php points
 * stored links at the targets.
 */
return [
    // Old CSV-import "tourist spot in X" pages, merged into the researched province and city guides
    'tourist-spot-in-ilocos-norte' => '/tourist-spots-in-ilocos-norte',
    'tourist-spot-in-ilocos-norte-philippines' => '/tourist-spots-in-ilocos-norte',
    'tourist-spot-of-ilocos-norte' => '/tourist-spots-in-ilocos-norte',
    'tourist-spot-in-laoag-ilocos-norte' => '/tourist-spots-in-laoag-city-ilocos-norte',
    'tourist-spot-in-ilocos-sur' => '/tourist-spots-in-ilocos-sur',
    'tourist-spot-in-vigan-ilocos-sur' => '/tourist-spots-in-vigan-city-ilocos-sur',
    'tourist-spot-in-la-union' => '/tourist-spots-in-la-union',
    'tourist-spot-in-la-union-philippines' => '/tourist-spots-in-la-union',
    'tourist-spot-in-pangasinan' => '/tourist-spots-in-pangasinan',

    // Fiesta pages moved to an address that names the festival (December 2026)
    'fiestas/hala-bira' => '/fiestas/boracay-ati-atihan',

    // Keyword guides about the same place, merged into one page per topic (December 2026)
    'where-to-eat-at-bgc' => '/restaurant-in-bgc',
    'where-to-eat-in-bgc' => '/restaurant-in-bgc',
    'where-to-eat-mall-of-asia' => '/mall-of-asia-where-to-eat',
    'restaurant-in-high-street' => '/restaurant-in-bgc-high-street',
    'japanese-restaurant-in-moa' => '/japanese-restaurant-in-mall-of-asia',
    'beach-resort-in-pangasinan' => '/beach-resorts-in-pangasinan',
    'restaurant-in-gateway' => '/restaurant-in-gateway-cubao',
    'restaurant-in-gateway-mall' => '/restaurant-in-gateway-cubao',
    'dasol-beach-resort-in-pangasinan' => '/beach-resort-in-dasol-pangasinan',

    // Blog posts that covered the same trip twice: the fuller post stays
    'blog/masungi-georeserve-discovery-trail-tanay-walk' => '/blog/masungi-georeserve-discovery-trail-half-day',
    'blog/anda-bohol-calm-side-three-hour-drive' => '/blog/anda-bohol-quinale-beach-slow-eastern-side',
    'blog/mt-batulao-nasugbu-day-hike-first-climbs' => '/blog/mt-batulao-day-hike-new-trail-first-timers',
    'blog/silay-heritage-houses-slow-walk-negros' => '/blog/silay-heritage-houses-negros-sugar-walk',

    // Hub items removed after research: not confirmed as named, or the same as another item
    'filipino-food-dishes-what-to-eat/paksiyo-baboy-bisaya' => '/filipino-food-dishes-what-to-eat/humba',
    'filipino-food-dishes-what-to-eat/kankannool' => '/filipino-food-dishes-what-to-eat',
    'filipino-food-dishes-what-to-eat/syagul' => '/filipino-food-dishes-what-to-eat',
    'philippine-tourist-activities-adventures-what-to-do/underwater-scooter' => '/philippine-tourist-activities-adventures-what-to-do/helmet-diving',
    // Cockfighting is an animal fight and gambling, not something we list as an activity
    'philippine-tourist-activities-adventures-what-to-do/sabong' => '/philippine-tourist-activities-adventures-what-to-do',
];
