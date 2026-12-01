<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RgAiRun extends Model
{
    protected $table = 'rg_ai_runs';
    public $timestamps = false;
    protected $fillable = ['owner_id', 'trip_id', 'feature', 'model', 'status', 'input_tokens', 'output_tokens', 'error', 'created_at'];
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
