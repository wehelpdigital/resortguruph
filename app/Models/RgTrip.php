<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RgTrip extends Model
{
    protected $table = 'rg_trips';

    protected $fillable = ['owner_id', 'title', 'destination', 'base_place', 'start_date', 'days', 'travelers', 'pace', 'transport', 'interests', 'notes', 'share_token', 'is_public', 'community_at', 'community_blocked', 'copied_from', 'plan_json', 'plan_source', 'planned_at'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'interests' => 'array', 'plan_json' => 'array', 'is_public' => 'boolean', 'community_at' => 'datetime', 'community_blocked' => 'boolean', 'copied_from' => 'integer', 'planned_at' => 'datetime', 'days' => 'integer'];
    }

    /** Plan extras that describe the traveler rather than the trip (home town, the rides from and to it): never copied. */
    public const PERSONAL_PLAN_KEYS = ['origin', 'arrive', 'home', 'commute'];

    /** Items that do not count as a stop when deciding whether a day is planned (notes, "food to try"). */
    public const NOT_STOPS = ['note', 'food'];

    /**
     * A finished trip, what the Community page shows: 3 or more stops on the days, and a stop on every day
     * (one free day is fine on a trip of 3 days or more, the planner offers free days).
     */
    public function isComplete(): bool
    {
        $days = max(1, (int) $this->days);
        $stops = $this->items->filter(fn ($i) => !in_array($i->kind, self::NOT_STOPS, true) && $i->day >= 1 && $i->day <= $days);
        return $stops->count() >= 3 && $stops->pluck('day')->unique()->count() >= $days - ($days >= 3 ? 1 : 0);
    }

    public function scopeComplete($q)
    {
        $stops = "from rg_trip_items i where i.trip_id = rg_trips.id and i.kind not in ('note', 'food') and i.day between 1 and greatest(rg_trips.days, 1)";
        return $q->whereRaw("(select count(*) $stops) >= 3")
            ->whereRaw("(select count(distinct i.day) $stops) >= greatest(rg_trips.days, 1) - (case when rg_trips.days >= 3 then 1 else 0 end)");
    }

    /** On the Community page: put there by its owner, share link on, not taken off by an admin, finished. */
    public function scopeInCommunity($q)
    {
        return $q->whereNotNull('community_at')->where('is_public', true)->where('community_blocked', false)->complete();
    }

    /** The stops day by day ("1:Baclayon Church|1:Alona Beach|2:..."), to tell a copied trip that is still unchanged. */
    public function stopSignature(): string
    {
        return $this->items->filter(fn ($i) => !in_array($i->kind, self::NOT_STOPS, true) && $i->day >= 1)
            ->sortBy([['day', 'asc'], ['position', 'asc'], ['id', 'asc']])
            ->map(fn ($i) => $i->day . ':' . mb_strtolower(trim((string) $i->title)))->implode('|');
    }

    public function isInCommunity(): bool
    {
        return $this->community_at !== null && $this->is_public && !$this->community_blocked;
    }

    public const PACES = ['relaxed' => 'Relaxed (2 to 3 stops a day)', 'balanced' => 'Balanced (3 to 4 stops a day)', 'packed' => 'Packed (5 or more stops a day)'];
    public const INTERESTS = ['beaches' => 'Beaches and islands', 'nature' => 'Falls, hikes and nature', 'heritage' => 'Churches and heritage', 'food' => 'Food trips', 'culture' => 'Festivals and culture', 'diving' => 'Diving and snorkeling', 'family' => 'Family friendly', 'budget' => 'Budget travel'];

    protected static function booted(): void
    {
        static::creating(function (RgTrip $t) {
            if (!$t->share_token) $t->share_token = Str::random(32);
        });
    }

    public function owner()
    {
        return $this->belongsTo(RgOwner::class, 'owner_id');
    }

    public function items()
    {
        return $this->hasMany(RgTripItem::class, 'trip_id')->orderBy('day')->orderBy('position')->orderBy('id');
    }

    /** Items grouped by day number (0 = ideas not on a day yet). */
    public function itemsByDay(): array
    {
        $out = array_fill_keys(range(0, max(1, (int) $this->days)), []);
        foreach ($this->items as $it) $out[min((int) $it->day, max(1, (int) $this->days))][] = $it;
        return $out;
    }

    public function dayDate(int $day): ?\Carbon\Carbon
    {
        return $this->start_date ? $this->start_date->copy()->addDays($day - 1) : null;
    }

    /** Places covered, in order of first appearance. */
    public function placeList(): array
    {
        return $this->items->pluck('place')->filter()->unique()->values()->all();
    }
}
