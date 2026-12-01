<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** In-site admin accounts (guard "admin"). Created with `php artisan rg:admin`. */
class RgAdmin extends Authenticatable
{
    protected $table = 'rg_admins';
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }
}
