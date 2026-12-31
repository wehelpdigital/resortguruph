<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\GoldPointsController;
use App\Http\Controllers\Dashboard\HistoryController;
use App\Http\Controllers\Dashboard\ListingsController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\ResortsController;
use App\Http\Controllers\Dashboard\StubController;
use App\Http\Controllers\DestinationsController;
use App\Http\Controllers\FoodTripController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KeywordPageController;
use App\Http\Controllers\ResortPageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StaticPageController;
use Illuminate\Support\Facades\Route;

// ============ PUBLIC ============
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tourist-spots-destinations-philippines', [DestinationsController::class, 'index'])->name('destinations.index');
Route::get('/tourist-spots-destinations-philippines/{cluster}', [DestinationsController::class, 'cluster'])->name('destinations.cluster')->where('cluster', '[a-z0-9-]+');
// Old /destinations URLs 301-redirect to the keyword-rich path so inbound links keep working.
Route::get('/destinations', fn() => redirect()->route('destinations.index', [], 301));
Route::get('/destinations/{cluster}', fn($cluster) => redirect()->route('destinations.cluster', ['cluster' => $cluster], 301))->where('cluster', '[a-z0-9-]+');
Route::get('/food-trip', [FoodTripController::class, 'index'])->name('food-trip.index');

// ============ MARKETING / LANDING PAGES ============
// Two sales pages linked from the header CTAs: a traveler-facing
// "plan your trip for free" page and a business-facing partner page
// (the Partner Directory entry point). Must sit BEFORE the catch-all.
// While the account features are hidden (launch phase 1, App\Support\Phase) the trip-planner page
// sends visitors to the destinations and the partner page to the business inquiry form.
Route::get('/create-your-adventure', fn () => \App\Support\Phase::accountsOpen() ? view('landing.create-adventure') : redirect()->route('destinations.index'))->name('create-your-adventure');
Route::redirect('/planner', '/create-your-adventure', 301);
Route::get('/become-a-partner', [\App\Http\Controllers\PartnerPageController::class, 'index'])->name('become-a-partner');
// "List your business": business owners leave their details; stored here and forwarded to the btc-check admin
Route::get('/list-your-business', [\App\Http\Controllers\BusinessInquiryController::class, 'create'])->name('business.inquiry');
Route::post('/list-your-business', [\App\Http\Controllers\BusinessInquiryController::class, 'store'])->middleware('throttle:6,10')->name('business.inquiry.store');
Route::get('/partner-directory', [\App\Http\Controllers\PartnerDirectoryController::class, 'index'])->name('partner-directory');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/page/{page}', [BlogController::class, 'index'])->whereNumber('page')->name('blog.page');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::post('/blog/{post:slug}/comment', [BlogController::class, 'storeComment'])
    ->middleware('auth:owner')
    ->name('blog.comments.store');
Route::get('/listing/{resort:slug}', [ResortPageController::class, 'show'])->name('resort.show');
// Free business profiles (Dashboard > My businesses): the public page of a published business
Route::get('/business/{slug}', [\App\Http\Controllers\BusinessPageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('business.show');

// Contact form
Route::get('/contact', [StaticPageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

// Static pages (about/terms/privacy) — handled via single route
Route::get('/about-tourist-guide-ph', fn() => app(StaticPageController::class)->show('about'))->name('about');
Route::redirect('/about', '/about-tourist-guide-ph', 301);
Route::get('/terms', fn() => app(StaticPageController::class)->show('terms'))->name('terms');
Route::get('/privacy', fn() => app(StaticPageController::class)->show('privacy'))->name('privacy');

// Global nav typeahead search suggestions (JSON).
Route::get('/search-suggest', [\App\Http\Controllers\SearchController::class, 'suggest'])->name('search.suggest');

// Sitemap / robots
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap', [SitemapController::class, 'page'])->name('sitemap.page');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
// ads.txt and search-engine verification files (google123.html, BingSiteAuth.xml, an IndexNow key),
// set in the btc-check admin (Resort Guru > Settings); 404 while not configured. Single-segment
// file names only, so the keyword catch-all at the end never sees them.
Route::get('/ads.txt', [\App\Http\Controllers\SiteFilesController::class, 'adsTxt'])->name('ads.txt');
Route::get('/{file}', [\App\Http\Controllers\SiteFilesController::class, 'verificationFile'])
    ->where('file', '[A-Za-z0-9][A-Za-z0-9_.-]{0,120}\.(?:html|txt|xml)')->name('site.file');

// About the logo (static, custom layout)
Route::get('/about-the-logo', fn () => view(
    \App\Models\RgSetting::get('logo_style', 'modern') === 'classic' ? 'about-logo' : 'about-logo-modern'
))->name('about.logo');

// ============ AUTH (owner guard) ============
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');
    Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/password/reset/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// "Continue with Google" for members (/login, /register) and the admin (/admin/login): one callback for both
Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleController::class, 'redirect'])->middleware('throttle:30,1')->name('auth.google');
Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleController::class, 'callback'])->middleware('throttle:30,1')->name('auth.google.callback');

// ============ TRIP BUILDER (open to everyone) ============
// Anyone can plan a trip; an account is asked for only when the trip is created (TripsController::storePlan
// keeps the plan of a signed-out visitor, trips.plan.finish saves it after they sign up or sign in).
// Must sit before the dashboard group: /trips/new would match its /trips/{trip}.
Route::prefix('dashboard')->name('dashboard.')->controller(\App\Http\Controllers\Dashboard\TripsController::class)->group(function () {
    Route::get('/trips/new', 'create')->name('trips.create');
    Route::get('/trips-plan/recommend', 'recommend')->middleware('throttle:120,1')->name('trips.plan.recommend');
    Route::post('/trips-plan/fit', 'fit')->middleware('throttle:240,1')->name('trips.plan.fit');
    Route::post('/trips-plan', 'storePlan')->middleware('throttle:20,1')->name('trips.plan.store');
    Route::post('/trips-plan/roads', 'roads')->middleware('throttle:40,1')->name('trips.plan.roads');
    Route::get('/trips-plan/places', 'places')->middleware('throttle:60,1')->name('trips.plan.places');
    Route::get('/trips-plan/hubs', 'hubs')->middleware('throttle:120,1')->name('trips.plan.hubs');
    // the local businesses the trip builder offers for a province
    Route::get('/trips-plan/businesses', 'businesses')->middleware('throttle:120,1')->name('trips.plan.businesses');
});

// ============ DASHBOARD (auth) ============
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Resorts CRUD
    Route::get('/resorts', [ResortsController::class, 'index'])->name('resorts.index');
    Route::get('/resorts/create', [ResortsController::class, 'create'])->name('resorts.create');
    Route::post('/resorts', [ResortsController::class, 'store'])->name('resorts.store');
    Route::get('/resorts/{resort}/edit', [ResortsController::class, 'edit'])->name('resorts.edit');
    Route::put('/resorts/{resort}', [ResortsController::class, 'update'])->name('resorts.update');
    Route::post('/resorts/{resort}/submit', [ResortsController::class, 'submitForReview'])->name('resorts.submit');
    Route::delete('/resorts/{resort}', [ResortsController::class, 'destroy'])->name('resorts.destroy');
    Route::post('/resorts/{resort}/media', [ResortsController::class, 'uploadMedia'])->name('resorts.media.upload');
    Route::delete('/resorts/{resort}/media/{media}', [ResortsController::class, 'deleteMedia'])->name('resorts.media.delete');

    // Gold Points + topup
    Route::get('/gold-points', [GoldPointsController::class, 'index'])->name('gp.index');
    Route::get('/gold-points/topup', [GoldPointsController::class, 'topupForm'])->name('gp.topup');
    Route::post('/gold-points/topup', [GoldPointsController::class, 'topupSubmit'])->name('gp.topup.submit');

    // History
    Route::get('/history', [HistoryController::class, 'index'])->name('history');

    // Trip planner ("Plan your trip"): every signed-in account, travelers and business owners
    Route::get('/trips', [\App\Http\Controllers\Dashboard\TripsController::class, 'index'])->name('trips.index');
    Route::post('/trips', [\App\Http\Controllers\Dashboard\TripsController::class, 'store'])->name('trips.store');
    // the trip builder itself is open to everyone (above); this saves the plan made before signing up or in
    Route::get('/trips-plan/finish', [\App\Http\Controllers\Dashboard\TripsController::class, 'finishPlan'])->middleware('throttle:20,1')->name('trips.plan.finish');
    Route::get('/trips-search', [\App\Http\Controllers\Dashboard\TripsController::class, 'search'])->name('trips.search');
    Route::get('/trips-mine', [\App\Http\Controllers\Dashboard\TripsController::class, 'mineJson'])->name('trips.mine');
    Route::get('/trips-return', [\App\Http\Controllers\Dashboard\TripsController::class, 'returnTo'])->name('trips.return');
    Route::post('/trips/quick-add', [\App\Http\Controllers\Dashboard\TripsController::class, 'quickAdd'])->name('trips.quick-add');
    Route::get('/trips/{trip}', [\App\Http\Controllers\Dashboard\TripsController::class, 'show'])->name('trips.show');
    Route::put('/trips/{trip}', [\App\Http\Controllers\Dashboard\TripsController::class, 'update'])->name('trips.update');
    Route::delete('/trips/{trip}', [\App\Http\Controllers\Dashboard\TripsController::class, 'destroy'])->name('trips.destroy');
    Route::post('/trips/{trip}/share', [\App\Http\Controllers\Dashboard\TripsController::class, 'share'])->name('trips.share');
    Route::post('/trips/{trip}/community', [\App\Http\Controllers\Dashboard\CommunityController::class, 'toggle'])->name('trips.community');
    // Community trips: finished trips other travelers chose to show (opt-in per trip)
    Route::get('/community', [\App\Http\Controllers\Dashboard\CommunityController::class, 'index'])->name('community');
    Route::post('/community/{trip}/copy', [\App\Http\Controllers\Dashboard\CommunityController::class, 'copy'])->middleware('throttle:20,1')->name('community.copy');
    Route::post('/trips/{trip}/items', [\App\Http\Controllers\Dashboard\TripsController::class, 'addItem'])->name('trips.items.store');
    Route::patch('/trips/{trip}/items/{item}', [\App\Http\Controllers\Dashboard\TripsController::class, 'updateItem'])->name('trips.items.update');
    Route::delete('/trips/{trip}/items/{item}', [\App\Http\Controllers\Dashboard\TripsController::class, 'deleteItem'])->name('trips.items.destroy');
    Route::post('/trips/{trip}/reorder', [\App\Http\Controllers\Dashboard\TripsController::class, 'reorder'])->name('trips.reorder');
    Route::post('/trips/{trip}/arrange', [\App\Http\Controllers\Dashboard\TripsController::class, 'arrange'])->name('trips.arrange');
    Route::post('/trips/{trip}/ai', [\App\Http\Controllers\Dashboard\TripsController::class, 'ai'])->middleware('throttle:6,1')->name('trips.ai');

    // A traveler account can switch on the business tools
    Route::post('/profile/business', [ProfileController::class, 'enableBusiness'])->name('profile.business');

    // Free business profiles (App\Support\Phase::businessesOpen): the store, products, photos, where the AI placed it, Insights
    Route::get('/businesses', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'index'])->name('businesses.index');
    Route::get('/businesses/create', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'store'])->middleware('throttle:20,1')->name('businesses.store');
    Route::get('/businesses/{business}/edit', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'edit'])->name('businesses.edit');
    Route::put('/businesses/{business}', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'update'])->middleware('throttle:60,1')->name('businesses.update');
    Route::post('/businesses/{business}/check', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'check'])->middleware('throttle:10,1')->name('businesses.check');
    Route::delete('/businesses/{business}', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'destroy'])->name('businesses.destroy');
    Route::get('/businesses/{business}/placements', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'placements'])->name('businesses.placements');
    // photos, logo and YouTube videos save on their own from the editor (JSON)
    Route::middleware('throttle:120,1')->controller(\App\Http\Controllers\Dashboard\BusinessesController::class)->group(function () {
        Route::post('/businesses/{business}/photos', 'photoStore')->name('businesses.photos.store');
        Route::post('/businesses/{business}/photos/order', 'photoOrder')->name('businesses.photos.order');
        Route::patch('/businesses/{business}/photos/{photo}', 'photoUpdate')->whereNumber('photo')->name('businesses.photos.update');
        Route::delete('/businesses/{business}/photos/{photo}', 'photoDestroy')->whereNumber('photo')->name('businesses.photos.destroy');
        Route::post('/businesses/{business}/logo', 'logoStore')->name('businesses.logo.store');
        Route::delete('/businesses/{business}/logo', 'logoDestroy')->name('businesses.logo.destroy');
        Route::post('/businesses/{business}/videos', 'videoStore')->middleware('throttle:30,1')->name('businesses.videos.store');
        Route::post('/businesses/{business}/videos/order', 'videoOrder')->name('businesses.videos.order');
        Route::patch('/businesses/{business}/videos/{video}', 'videoUpdate')->whereNumber('video')->name('businesses.videos.update');
        Route::delete('/businesses/{business}/videos/{video}', 'videoDestroy')->whereNumber('video')->name('businesses.videos.destroy');
    });
    Route::get('/business-insights', [\App\Http\Controllers\Dashboard\BusinessesController::class, 'insights'])->name('businesses.insights');

    // Listings + bidding (Phase 2a)
    Route::get('/listings', [ListingsController::class, 'index'])->name('listings');
    Route::get('/listings/browse', [ListingsController::class, 'browse'])->name('listings.browse');
    Route::get('/listings/claim/{keyword:slug}', [ListingsController::class, 'claimForm'])->name('listings.claim.form');
    Route::post('/listings/claim/{keyword:slug}', [ListingsController::class, 'claim'])->name('listings.claim');
    Route::post('/listings/{listing}/bid', [ListingsController::class, 'bid'])->name('listings.bid');

    // Stubs for deferred features
    Route::get('/restaurants', [StubController::class, 'restaurants'])->name('restaurants');
    Route::get('/adventures', [StubController::class, 'adventures'])->name('adventures');
    Route::get('/ai', [StubController::class, 'ai'])->name('ai');
    Route::get('/notifications', [StubController::class, 'notifications'])->name('notifications');
    Route::get('/tutorials', [StubController::class, 'tutorials'])->name('tutorials');
});

// Member-only review submission for destination/keyword pages
Route::post('/destination-review', [KeywordPageController::class, 'storeReview'])
    ->middleware('auth:owner')
    ->name('keyword.review.store');

// Builder preview — renders a single rg_content_blocks row in a standalone
// page with Tailwind + Splide so the mother admin can iframe it as a true
// miniature. Must sit BEFORE the keyword-page catch-all so the slug
// matcher doesn't claim "_preview" as a keyword.
Route::get('/_preview/block/{block}', [\App\Http\Controllers\BuilderPreviewController::class, 'show'])
    ->where('block', '[0-9]+')
    ->name('builder.preview.block');

// ============ ACTIVITIES HUB ============
// Top-level hub linking out to fiestas + every other tourist-activity
// category. Slug is intentionally long-tail / keyword-rich for SEO.
// Must sit BEFORE the keyword-page catch-all.
Route::get('/philippine-tourist-activities-adventures-what-to-do',
    [\App\Http\Controllers\ActivitiesController::class, 'index'])
    ->name('activities.index');

// ============ FOODS HUB ============
// Companion to the activities hub — lists every Filipino dish by
// category (popular staples, street food, exotics, regional
// specialties, sweets). The /food-trip route is the restaurant
// directory; this one is the dish directory.
Route::get('/filipino-food-dishes-what-to-eat',
    [\App\Http\Controllers\FoodsController::class, 'index'])
    ->name('foods.index');

// ============ BUYS / PASALUBONG HUB ============
// Companion to foods + activities — the unique-finds-to-bring-home
// guide. Heritage salts, regional textiles, artisanal crafts, and
// packaged sweets sourced to the province of origin.
Route::get('/philippine-souvenirs-pasalubong-what-to-buy',
    [\App\Http\Controllers\BuysController::class, 'index'])
    ->name('buys.index');

// ============ CULTURES TO MEET ============
// The ethnographic guide. ~75 ethnolinguistic and indigenous groups
// across seven categories (lowland, Cordillera, Caraballo / Sierra
// Madre, MIMAROPA, Visayan IPs, Mindanao Lumad, Mindanao Moro).
Route::get('/philippine-tribes-ethnic-groups-cultures-to-meet',
    [\App\Http\Controllers\CulturesController::class, 'index'])
    ->name('cultures.index');

// ============ HUB ITEM PAGES ============
// One page per hub item: /{hub path}/{item slug} (foods.item, buys.item,
// activities.item, cultures.item). Items come from the hub controllers, the
// written content from database/data/hub_items/{hub}.json (App\Services\HubItems).
foreach (\App\Services\HubItems::HUBS as $hubKey => $hubCfg) {
    Route::get('/' . $hubCfg['path'] . '/{item}', [\App\Http\Controllers\HubItemController::class, 'show'])
        ->where('item', '[a-z0-9-]+')
        ->defaults('hub', $hubKey)
        ->name($hubKey . '.item');
}

// ============ FIESTAS (activities vertical) ============
// List slug renamed from /fiestas to a keyword-rich slug for SEO.
// Detail pages keep the short /fiestas/{slug} form so individual
// festival URLs stay clean and shareable. Old /fiestas list URL is
// 301-redirected so any inbound links keep working.
// ============ IN-SITE ADMIN (/admin) ============
// Own accounts (rg_admins, guard "admin"); create one with: php artisan rg:admin you@example.com
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
    Route::middleware(['auth:admin', 'rg.admin'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/accounts', [\App\Http\Controllers\Admin\AdminController::class, 'accounts'])->name('accounts');
        Route::get('/accounts/{owner}', [\App\Http\Controllers\Admin\AdminController::class, 'account'])->name('accounts.show');
        Route::put('/accounts/{owner}', [\App\Http\Controllers\Admin\AdminController::class, 'updateAccount'])->name('accounts.update');
        Route::get('/trips', [\App\Http\Controllers\Admin\AdminController::class, 'trips'])->name('trips');
        Route::get('/trips/{trip}', [\App\Http\Controllers\Admin\AdminController::class, 'trip'])->name('trips.show');
        Route::put('/trips/{trip}/community', [\App\Http\Controllers\Admin\AdminController::class, 'tripCommunity'])->name('trips.community');
        Route::get('/resorts', [\App\Http\Controllers\Admin\AdminController::class, 'resorts'])->name('resorts');
        Route::put('/resorts/{resort}/status', [\App\Http\Controllers\Admin\AdminController::class, 'resortStatus'])->name('resorts.status');
        // free business profiles: list, view, hide or show, remove a placement, numbers
        Route::get('/businesses', [\App\Http\Controllers\Admin\BusinessesController::class, 'index'])->name('businesses');
        Route::get('/businesses/{business}', [\App\Http\Controllers\Admin\BusinessesController::class, 'show'])->name('businesses.show');
        Route::put('/businesses/{business}/visibility', [\App\Http\Controllers\Admin\BusinessesController::class, 'visibility'])->name('businesses.visibility');
        Route::post('/businesses/{business}/place', [\App\Http\Controllers\Admin\BusinessesController::class, 'place'])->name('businesses.place');
        Route::delete('/businesses/{business}/placements/{placement}', [\App\Http\Controllers\Admin\BusinessesController::class, 'removePlacement'])->name('businesses.placements.remove');
        Route::get('/ai', [\App\Http\Controllers\Admin\AdminController::class, 'ai'])->name('ai');
        Route::get('/content', [\App\Http\Controllers\Admin\AdminController::class, 'content'])->name('content');
        Route::get('/settings', [\App\Http\Controllers\Admin\AdminController::class, 'settings'])->middleware('rg.admin:admin')->name('settings');
        Route::put('/settings', [\App\Http\Controllers\Admin\AdminController::class, 'saveSettings'])->middleware('rg.admin:admin')->name('settings.save');
    });
});

// Shared trip (read-only; the owner switches the link on)
Route::get('/trip/{token}', [\App\Http\Controllers\TripShareController::class, 'show'])->where('token', '[A-Za-z0-9]{20,40}')->name('trips.share.show');

// Travel essentials: entry and visa rules, visa types, working, phrases (database/data/travel_essentials.php)
Route::get('/travel-essentials', [\App\Http\Controllers\TravelEssentialsController::class, 'index'])->name('travel.index');
Route::get('/travel-essentials/{guide}', [\App\Http\Controllers\TravelEssentialsController::class, 'show'])->name('travel.show')->where('guide', '[a-z0-9-]+');

// Trace Philippine History: historical trails on a map (database/data/history/*.json)
Route::get('/trace-philippine-history', [\App\Http\Controllers\HistoryTrailsController::class, 'index'])->name('history.index');
Route::get('/trace-philippine-history/{slug}', [\App\Http\Controllers\HistoryTrailsController::class, 'show'])->name('history.show')->where('slug', '[a-z0-9-]+');

// Philippine heroes: a page per person with the path of their life, the places to visit and their markers
// (App\Services\Heroes, data in database/data/heroes/, research brief in tools/heroes-research/)
Route::get('/philippine-heroes', [\App\Http\Controllers\HeroesController::class, 'index'])->name('heroes.index');
Route::get('/philippine-heroes/{slug}', [\App\Http\Controllers\HeroesController::class, 'show'])->name('heroes.show')->where('slug', '[a-z0-9-]+');

// Historical markers of the Philippines: every NHCP marker on a map, a page per province and per marker
// (App\Services\HistoricalMarkers, data in database/data/markers/, tools in tools/markers/)
Route::get('/philippine-historical-markers', [\App\Http\Controllers\HistoricalMarkersController::class, 'index'])->name('markers.index');
Route::get('/philippine-historical-markers/pins.json', [\App\Http\Controllers\HistoricalMarkersController::class, 'pins'])->name('markers.pins');
Route::get('/philippine-historical-markers/{province}', [\App\Http\Controllers\HistoricalMarkersController::class, 'province'])->name('markers.province')->where('province', '[a-z0-9-]+');
Route::get('/philippine-historical-markers/{province}/{slug}', [\App\Http\Controllers\HistoricalMarkersController::class, 'show'])->name('markers.show')->where(['province' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+']);

// Philippines trivia: Michelin Guide, world rankings, records, wonders (database/data/trivia/*.json)
Route::get('/philippines-trivia', [\App\Http\Controllers\TriviaController::class, 'index'])->name('trivia.index');
Route::get('/philippines-trivia/{slug}', [\App\Http\Controllers\TriviaController::class, 'show'])->name('trivia.show')->where('slug', '[a-z0-9-]+');

// Interactive Philippines map: click a province for what to see and do there (App\Services\MapExplorer)
Route::get('/philippines-map', [\App\Http\Controllers\MapController::class, 'index'])->name('map.index');
Route::get('/philippines-map/data/{slug}.json', [\App\Http\Controllers\MapController::class, 'province'])->name('map.province')->where('slug', '[a-z0-9-]+');

// Things to Do maps (partials/things-map): province outlines and each page's places, fetched on scroll
Route::get('/things-to-do-map/land.json', [\App\Http\Controllers\ThingsMapController::class, 'land'])->name('things-map.land');
Route::get('/things-to-do-map/{kind}.json', [\App\Http\Controllers\ThingsMapController::class, 'data'])->name('things-map.data')->where('kind', '[a-z]+');

Route::get('/philippine-fiestas-festivals-guide',
    [\App\Http\Controllers\FiestaController::class, 'index'])
    ->name('fiestas.index');
Route::get('/fiestas', fn() => redirect()->route('fiestas.index', [], 301));
Route::get('/fiestas/{fiesta:slug}',
    [\App\Http\Controllers\FiestaController::class, 'show'])
    ->name('fiestas.show');

// Hundred Islands guide: a hand-written page (resources/views/guides/hundred-islands.blade.php)
Route::view('/hundred-islands-alaminos-pangasinan', 'guides.hundred-islands')->name('guide.hundred-islands');
// Baguio and Tagaytay Picnic Grove: hand-written pages too (resources/views/guides)
Route::view('/tourist-spots-in-baguio', 'guides.tourist-spots-in-baguio')->name('guide.baguio');
Route::view('/tagaytay-picnic-grove', 'guides.tagaytay-picnic-grove')->name('guide.picnic-grove');
// Panabo and Sindangan town guides: hand-written pages too
Route::view('/tourist-spots-in-panabo', 'guides.tourist-spots-in-panabo')->name('guide.panabo');
Route::view('/tourist-spots-in-sindangan', 'guides.tourist-spots-in-sindangan')->name('guide.sindangan');

// ============ KEYWORD PAGE CATCH-ALL (must be LAST) ============
Route::get('/{page:slug}', [KeywordPageController::class, 'show'])->name('keyword.show')
    ->middleware(\App\Http\Middleware\GuidePageCache::class)
    ->where('keyword', '[a-z0-9-]+');
