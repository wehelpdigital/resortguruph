<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A photo of a business profile (rg_business_photos, live-only); the first is the cover. */
class RgBusinessPhoto extends Model
{
    protected $table = 'rg_business_photos';

    protected $guarded = ['id'];

    protected $casts = ['sort_order' => 'integer'];

    public function url(): ?string
    {
        return RgBusiness::mediaUrl($this->path);
    }
}
