<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RgTripItem extends Model
{
    protected $table = 'rg_trip_items';

    protected $fillable = ['trip_id', 'day', 'position', 'kind', 'title', 'place', 'province', 'url', 'image', 'source_type', 'source_id', 'time_label', 'visit_minutes', 'note'];

    public const KINDS = ['place' => 'Place', 'food' => 'Food to try', 'eat' => 'Food stop', 'stay' => 'Stay', 'guide' => 'Destination', 'festival' => 'Festival', 'note' => 'Note'];

    public function trip()
    {
        return $this->belongsTo(RgTrip::class, 'trip_id');
    }

    /** Search text for Google Maps. */
    public function mapQuery(): string
    {
        return trim(implode(', ', array_filter([$this->title, $this->place, $this->province, 'Philippines'])));
    }
}
