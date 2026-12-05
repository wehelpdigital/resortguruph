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
        // @accounts ... @endaccounts: sign in, sign up, trip planner and listing UI (hidden in the SEO launch phase)
        \Illuminate\Support\Facades\Blade::if('accounts', fn () => \App\Support\Phase::accountsOpen());
    }
}
