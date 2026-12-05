<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A "List your business" inquiry; forwarded to the btc-check admin (see App\Services\InquiryForwarder). */
class RgBusinessInquiry extends Model
{
    protected $table = 'rg_business_inquiries';

    protected $guarded = ['id'];

    protected $casts = [
        'consent' => 'boolean',
        'forwarded_at' => 'datetime',
        'received_at' => 'datetime',
        'handled_at' => 'datetime',
    ];

    public const TYPES = [
        'resort' => 'Resort',
        'hotel' => 'Hotel or inn',
        'vacation_rental' => 'Vacation rental or homestay',
        'restaurant' => 'Restaurant or cafe',
        'tour' => 'Tour or activity operator',
        'transport' => 'Transport or travel service',
        'shop' => 'Pasalubong or souvenir shop',
        'other' => 'Something else',
    ];
}
