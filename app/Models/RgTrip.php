<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RgTrip extends Model
{
    protected $table = 'rg_trips';

    protected $fillable = ['owner_id', 'title', 'destination', 'base_place', 'start_date', 'days', 'travelers', 'pace', 'transport', 'interests', 'notes', 'share_token', 'is_public', 'plan_json', 'plan_source', 'planned_at'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'interests' => 'array', 'plan_json' => 'array', 'is_public' => 'boolean', 'planned_at' => 'datetime', 'days' => 'integer'];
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
