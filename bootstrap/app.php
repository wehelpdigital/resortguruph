<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

// Local XAMPP runs this app and btc-check in one threaded Apache process, where putenv() is
// shared between requests: one app's .env (DB host, APP_KEY) can leak into the other's request.
// Keep .env values in this request's own superglobals there. Production (Linux) is unaffected.
if (PHP_OS_FAMILY === 'Windows' && PHP_SAPI === 'apache2handler') {
    \Illuminate\Support\Env::disablePutenv();
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Media fallback lives outside the "web" group: serving an image
            // must not start a session or touch the DB.
            Route::get('/storage/{path}', \App\Http\Controllers\StorageFileController::class)
                ->where('path', '.*')
                ->name('storage.file');
            // Share cards (App\Support\SocialImage): the 1200 x 630 og:image of a page photo, no session either.
            Route::get('/og/{path}', \App\Http\Controllers\SocialImageController::class)
                ->where('path', '.*')
                ->name('social.image');
            // Visitor behavior (App\Support\Behavior): the page beacon and the btc-check admin's reports.
            // Outside the "web" group too: no session, no CSRF, no cookies.
            Route::post('/bh/c', \App\Http\Controllers\BehaviorCollectController::class)
                ->middleware('throttle:240,1')
                ->name('behavior.collect');
            // Free business profiles: impressions and clicks of business cards (public/js/rg-bz.js), the same way
            Route::post('/bz/b', \App\Http\Controllers\BusinessBeaconController::class)
                ->middleware('throttle:120,1')
                ->name('business.beacon');
            Route::get('/bh/api/{report}', \App\Http\Controllers\BehaviorApiController::class)
                ->where('report', '[a-z]+')
                ->middleware('throttle:120,1')
                ->name('behavior.api');
            // The member accounts for the btc-check admin (TouristGuidePh > Clients): list, details, the account
            // type (regular client, store owner, admin), status and password. Same key as /bh/api.
            Route::middleware('throttle:120,1')->prefix('axis/api/accounts')->name('axis.accounts.')
                ->controller(\App\Http\Controllers\AxisAccountsApiController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                    Route::post('/{id}', 'update')->whereNumber('id')->name('update');
                    Route::post('/{id}/role', 'role')->whereNumber('id')->name('role');
                    Route::post('/{id}/password', 'password')->whereNumber('id')->name('password');
                });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel Cloud terminates TLS at its edge and forwards plain HTTP,
        // so trust the proxy headers or every url()/asset()/redirect is
        // generated as http:// (mixed-content images, insecure form posts).
        $middleware->trustProxies(at: '*');
        // one URL per page: the canonical host (RG_CANONICAL_HOST), no trailing slash, no /index.php
        $middleware->append(\App\Http\Middleware\CanonicalUrl::class);
        // merged pages and posts 301 to their replacement before routing (database/data/redirects.php)
        $middleware->append(\App\Http\Middleware\ContentRedirects::class);
        // Rewrite absolute dev-host links (http://resortguruph.test/...)
        // left in content to root-relative ones.
        $middleware->web(append: [\App\Http\Middleware\RewriteLocalUrls::class, \App\Http\Middleware\NoIndexPrivatePages::class, \App\Http\Middleware\PhaseLinks::class, \App\Http\Middleware\TailwindFallback::class, \App\Http\Middleware\HeatmapFrame::class]);
        // signed-out visitors of /admin go to the admin sign-in, everyone else to the member sign-in
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login'));
        $middleware->alias(['rg.admin' => \App\Http\Middleware\EnsureActiveAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
