<?php

namespace App\Support;

/**
 * Launch switches.
 *
 * Accounts (RG_ACCOUNTS_OPEN, config rg.accounts_open, on by default): sign in, sign up, the trip
 * planner, Save to trip, comments and reviews. Phase 1 (the SEO launch) had them off.
 *
 * Listings (RG_LISTINGS_OPEN, config rg.listings_open, off by default): self-serve business listings
 * (Become a Partner, business sign-up, bids and Gold Points, the partner directory in the menus).
 * While they are off, "List your business / property / restaurant" goes to the inquiry form and
 * new accounts are traveler accounts. Listings need accounts, so they are off whenever accounts are.
 *
 * Businesses (RG_BUSINESSES_OPEN, config rg.businesses_open, on by default): the free business profile
 * (sign up as a business, add the store, its products and photos; AI places it on keyword pages and in
 * the trip builder; Insights). Needs accounts. Paid listings and bids stay behind the listings switch.
 */
final class Phase
{
    public static function accountsOpen(): bool
    {
        return (bool) config('rg.accounts_open', true);
    }

    public static function listingsOpen(): bool
    {
        return self::accountsOpen() && (bool) config('rg.listings_open', false);
    }

    public static function businessesOpen(): bool
    {
        return self::accountsOpen() && (bool) config('rg.businesses_open', true);
    }

    /** Sign-up link for a free business account (the inquiry-form rewrite leaves it alone while businesses are open). */
    public static function businessSignUpUrl(): string
    {
        return route('register', ['for' => 'business']);
    }

    /** Where "List your business / property / restaurant" buttons go. */
    public static function listUrl(): string
    {
        return self::listingsOpen() ? route('register') : route('business.inquiry');
    }

    /** Sign-up link for travelers (the trip planner); the inquiry-form rewrite leaves it alone. */
    public static function signUpUrl(): string
    {
        return route('register', ['for' => 'trips']);
    }

    /** Paths that must not be crawled or indexed (sign in, sign up, member and admin areas, private trip links). */
    public const PRIVATE_PATHS = ['login', 'register', 'password/*', 'logout', 'dashboard', 'dashboard/*', 'admin', 'admin/*', 'trip/*', '_preview/*', 'auth/*'];

    /** Pages that only exist for the account features: kept out of search while those are hidden. */
    public const ACCOUNT_PAGES = ['create-your-adventure'];

    /** Pages that only exist for self-serve listings: kept out of search while those are hidden. */
    public const LISTING_PAGES = ['become-a-partner'];

    /** Private paths plus the feature pages that are switched off. */
    public static function hiddenPaths(): array
    {
        return array_merge(
            self::PRIVATE_PATHS,
            self::accountsOpen() ? [] : self::ACCOUNT_PAGES,
            self::listingsOpen() ? [] : self::LISTING_PAGES,
        );
    }

    /** Feature pages that are switched off (not private, just not offered right now). */
    public static function closedPages(): array
    {
        return array_merge(self::accountsOpen() ? [] : self::ACCOUNT_PAGES, self::listingsOpen() ? [] : self::LISTING_PAGES);
    }
}
