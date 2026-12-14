<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @accounts ... @endaccounts: sign in, sign up, trip planner, Save to trip (App\Support\Phase)
        \Illuminate\Support\Facades\Blade::if('accounts', fn () => \App\Support\Phase::accountsOpen());
        // @listings ... @endlistings: self-serve business listings (Become a Partner, bids, partner directory)
        \Illuminate\Support\Facades\Blade::if('listings', fn () => \App\Support\Phase::listingsOpen());
    }
}
