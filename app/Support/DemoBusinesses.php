<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The seeded sample businesses stay off the public site: the public site lists real businesses
 * only, and owners who want to be listed use the inquiry form (Phase::listUrl()).
 *
 * How a sample row is recognised (nothing is deleted, the rows stay for the dashboards):
 *   - resorts, restaurants, adventures: a reserved ".test" e-mail address (the seeders used
 *     @dummy.test and @example.test; a real business never has one). Resorts also carry the
 *     "Sample property for demo purposes" text (RgResort::scopeReal()).
 *   - partners (rg_partners): no owner. RgPartnersSeeder writes its rows with a null owner_id;
 *     a real partner is linked to the owner account it belongs to.
 * Listings (rg_listings, rg_restaurant_listings, rg_adventure_listings) show only when their
 * business is real.
 *
 * To bring a real business in: give it a real e-mail address (or none) and status "published"
 * (partners: an owner_id), then add an active listing for the keyword page it should appear on.
 */
final class DemoBusinesses
{
    /** Keeps rows whose e-mail is empty or not a reserved .test address. $column may be "alias.email". */
    public static function whereRealEmail(EloquentBuilder|QueryBuilder $query, string $column = 'email'): EloquentBuilder|QueryBuilder
    {
        return $query->where(fn ($q) => $q->whereNull($column)->orWhere($column, '')->orWhere($column, 'not like', '%.test'));
    }

    /** True for a seeded sample e-mail address. */
    public static function isDemoEmail(?string $email): bool
    {
        return $email !== null && $email !== '' && str_ends_with(strtolower(trim($email)), '.test');
    }
}
