<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Where a business is recommended (App\Services\BusinessPlacer): a keyword page (target_type page,
 * target_key page:{id}) or a trip-builder town (target_type trip, target_key trip:{Province|townkey}),
 * with a 0-100 score and a one-line reason. An admin can remove one; a removed placement is not brought
 * back by the next run.
 */
class RgBusinessPlacement extends Model
{
    protected $table = 'rg_business_placements';

    protected $guarded = ['id'];

    protected $casts = [
        'score' => 'integer',
        'distance_km' => 'float',
        'removed_at' => 'datetime',
    ];

    public function business()
    {
        return $this->belongsTo(RgBusiness::class, 'business_id');
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }
}
