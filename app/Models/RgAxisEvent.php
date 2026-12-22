<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An account or business event waiting for (or already sent to) btc-check. See App\Services\AxisEvents. */
class RgAxisEvent extends Model
{
    protected $table = 'rg_axis_events';

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
        'sent_at' => 'datetime',
        'attempts' => 'integer',
    ];
}
