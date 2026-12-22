<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A product or service of a business profile (rg_business_products, live-only). */
class RgBusinessProduct extends Model
{
    protected $table = 'rg_business_products';

    protected $guarded = ['id'];

    protected $casts = ['price' => 'float', 'sort_order' => 'integer'];

    public function business()
    {
        return $this->belongsTo(RgBusiness::class, 'business_id');
    }

    public function photoUrl(): ?string
    {
        return RgBusiness::mediaUrl($this->photo_path);
    }
}
