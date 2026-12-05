<?php

namespace App\Support;

/**
 * Launch phase switches. Phase 1 is the SEO launch: no sign in, no sign up, no trip planner and no
 * self-serve listings on the public site; business owners leave their details on the inquiry form.
 * Flip RG_ACCOUNTS_OPEN=true (config rg.accounts_open) to show the account features again.
 */
final class Phase
{
    public static function accountsOpen(): bool
    {
        return (bool) config('rg.accounts_open', false);
    }

    /** Where "List your business / property / restaurant" buttons go. */
    public static function listUrl(): string
    {
        return self::accountsOpen() ? route('register') : route('business.inquiry');
    }

    /** Paths that must not be crawled or indexed (sign in, sign up, member and admin areas, private trip links). */
    public const PRIVATE_PATHS = ['login', 'register', 'password/*', 'logout', 'dashboard', 'dashboard/*', 'admin', 'admin/*', 'trip/*', '_preview/*'];

    /** Pages that only exist for the account features: also kept out of search while those are hidden. */
    public const ACCOUNT_PAGES = ['create-your-adventure', 'become-a-partner'];
}
