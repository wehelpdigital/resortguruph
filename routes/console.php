<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// business inquiries the btc-check admin has not confirmed yet are sent again
\Illuminate\Support\Facades\Schedule::command('rg:forward-inquiries')->everyTenMinutes()->withoutOverlapping();

// visitor behavior: clicks kept 120 days, visits and page views 400 days (App\Support\Behavior)
\Illuminate\Support\Facades\Schedule::command('rg:behavior-prune')->dailyAt('19:30')->withoutOverlapping();

// account and business events (sign-ups, business profiles published or hidden) btc-check has not confirmed yet
\Illuminate\Support\Facades\Schedule::command('rg:forward-events')->everyTenMinutes()->withoutOverlapping();

// sitemap.xml: the stored copy is made again before it is an hour old, so a crawler never waits for it
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Http\Controllers\SitemapController::warm())->name('rg-sitemap-warm')->everyTenMinutes()->withoutOverlapping();

// free business profiles: the AI (or the fallback rules) places each published business again every night,
// so new keyword pages and trip-builder towns pick them up (App\Services\BusinessPlacer)
\Illuminate\Support\Facades\Schedule::command('rg:place-businesses')->dailyAt('18:40')->withoutOverlapping();
