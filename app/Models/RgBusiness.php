<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A free business profile (Dashboard > My businesses). Draft until the required fields are filled in and
 * the quality check (App\Services\BusinessCheck) passes, then published by itself; an admin can hide it.
 * Published businesses get a page (/business/{slug}) and are placed on keyword pages and in the trip
 * builder by App\Services\BusinessPlacer. Live-only table (CloudSyncDb::NEVER).
 */
class RgBusiness extends Model
{
    protected $table = 'rg_businesses';

    protected $guarded = ['id'];

    protected $casts = [
        'hours' => 'array',
        'amenities' => 'array',
        'lat' => 'float',
        'lng' => 'float',
        'trip_fit' => 'boolean',
        'checked_at' => 'datetime',
        'published_at' => 'datetime',
        'hidden_at' => 'datetime',
        'placed_at' => 'datetime',
    ];

    /** Business types (fixed list), with the schema.org type each maps to. */
    public const TYPES = [
        'resort' => ['Resort', 'Resort'],
        'hotel' => ['Hotel', 'Hotel'],
        'inn' => ['Inn or homestay', 'BedAndBreakfast'],
        'restaurant' => ['Restaurant', 'Restaurant'],
        'cafe' => ['Cafe', 'CafeOrCoffeeShop'],
        'food_stall' => ['Food stall or carinderia', 'FastFoodRestaurant'],
        'pasalubong' => ['Pasalubong or souvenir shop', 'Store'],
        'store' => ['Store', 'Store'],
        'tour' => ['Tour operator', 'TravelAgency'],
        'activity' => ['Activity or adventure', 'SportsActivityLocation'],
        'transport' => ['Transport or van rental', 'LocalBusiness'],
        'spa' => ['Spa or wellness', 'DaySpa'],
        'other' => ['Other business', 'LocalBusiness'],
    ];

    public const PRICE_RANGES = [
        'budget' => ['Budget', '₱'],
        'mid' => ['Mid-range', '₱₱'],
        'upscale' => ['Upscale', '₱₱₱'],
        'luxury' => ['Luxury', '₱₱₱₱'],
    ];

    public const AMENITIES = [
        'parking' => 'Parking',
        'wifi' => 'Wi-Fi',
        'aircon' => 'Air-conditioned',
        'pool' => 'Swimming pool',
        'beachfront' => 'Beachfront',
        'family' => 'Family friendly',
        'pets' => 'Pet friendly',
        'wheelchair' => 'Wheelchair access',
        'cards' => 'Cards accepted',
        'gcash' => 'GCash accepted',
        'delivery' => 'Delivery',
        'takeout' => 'Take-out',
        'dine_in' => 'Dine-in',
        'reservations' => 'Takes reservations',
        'groups' => 'Good for groups',
        'events' => 'Events and functions',
        'pickup' => 'Pick-up service',
        'guide' => 'Tour guide included',
    ];

    public const DAYS = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

    public function owner()
    {
        return $this->belongsTo(RgOwner::class, 'owner_id');
    }

    public function products()
    {
        return $this->hasMany(RgBusinessProduct::class, 'business_id')->orderBy('sort_order')->orderBy('id');
    }

    public function photos()
    {
        return $this->hasMany(RgBusinessPhoto::class, 'business_id')->orderBy('sort_order')->orderBy('id');
    }

    public function videos()
    {
        return $this->hasMany(RgBusinessVideo::class, 'business_id')->orderBy('sort_order')->orderBy('id');
    }

    public function placements()
    {
        return $this->hasMany(RgBusinessPlacement::class, 'business_id');
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? 'Business';
    }

    public function schemaType(): string
    {
        return self::TYPES[$this->type][1] ?? 'LocalBusiness';
    }

    public function priceLabel(): ?string
    {
        return isset(self::PRICE_RANGES[$this->price_range]) ? self::PRICE_RANGES[$this->price_range][1] . ' ' . self::PRICE_RANGES[$this->price_range][0] : null;
    }

    public function url(): string
    {
        return route('business.show', $this->slug);
    }

    /** "Town, Province" (or whichever is set). */
    public function placeLabel(): string
    {
        return implode(', ', array_filter([$this->town, $this->province]));
    }

    public static function mediaUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        return preg_match('~^https?://~i', $path) ? $path : '/storage/' . ltrim($path, '/');
    }

    public function logoUrl(): ?string
    {
        return self::mediaUrl($this->logo_path);
    }

    public function coverUrl(): ?string
    {
        return self::mediaUrl($this->cover_path ?: $this->logo_path);
    }

    /** Lodging types are shown as "stay" stops in the trip builder; food types as "eat". */
    public function tripKind(): string
    {
        return match ($this->type) {
            'resort', 'hotel', 'inn' => 'stay',
            'restaurant', 'cafe', 'food_stall' => 'eat',
            default => 'place',
        };
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($name, 80, '')) ?: 'business';
        $slug = $base;
        $n = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
