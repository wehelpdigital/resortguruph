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

        // "Forgot password" email: our own wording and the site name from settings
        // (config('app.name') still holds the old brand).
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(function ($owner, string $token) {
            $site = \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph');
            $url = url(route('password.reset', ['token' => $token, 'email' => $owner->getEmailForPasswordReset()], false));
            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject("Reset your {$site} password")
                ->view(['emails.reset-password', 'emails.reset-password-text'], [
                    'site' => $site,
                    'name' => trim((string) $owner->name),
                    'url' => $url,
                    'minutes' => (int) config('auth.passwords.owners.expire', 60),
                ]);
        });
    }
}
