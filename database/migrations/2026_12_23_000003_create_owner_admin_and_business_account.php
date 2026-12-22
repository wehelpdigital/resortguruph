<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The site owner's accounts, both for wehelp.digital@gmail.com: an active /admin account (rg_admins, role
 * admin) and a member account with the business tools on (rg_owners). Each is created only when missing,
 * with a long random password nobody knows: sign in with Google (both /login and /admin/login), or set one
 * with "Forgot password" on /login (member account) and `php artisan rg:admin wehelp.digital@gmail.com
 * --generate` (admin account). An existing row keeps its password. Written straight to the tables, so no
 * events are sent to btc-check for these two accounts.
 */
return new class extends Migration
{
    private const EMAIL = 'wehelp.digital@gmail.com';

    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('rg_admins') && !DB::table('rg_admins')->where('email', self::EMAIL)->exists()) {
            DB::table('rg_admins')->insert([
                'name' => 'WeHelp Digital',
                'email' => self::EMAIL,
                'password' => Hash::make(Str::random(64)),
                'role' => 'admin',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (!Schema::hasTable('rg_owners')) {
            return;
        }
        $owner = DB::table('rg_owners')->where('email', self::EMAIL)->first();
        if (!$owner) {
            $row = [
                'name' => 'WeHelp Digital',
                'email' => self::EMAIL,
                'email_verified_at' => $now,
                'password' => Hash::make(Str::random(64)),
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('rg_owners', 'account_type')) {
                $row['account_type'] = 'business';
            }
            if (Schema::hasColumn('rg_owners', 'signup_kind')) {
                $row['signup_kind'] = 'business';
                $row['signup_method'] = 'password';
                $row['business_enabled_at'] = $now;
            }
            DB::table('rg_owners')->insert($row);
        } elseif (Schema::hasColumn('rg_owners', 'account_type') && ($owner->account_type ?? '') === 'traveler') {
            $update = ['account_type' => 'business', 'updated_at' => $now];
            if (Schema::hasColumn('rg_owners', 'business_enabled_at')) {
                $update['business_enabled_at'] = $now;
            }
            DB::table('rg_owners')->where('id', $owner->id)->update($update);
        }
    }

    public function down(): void
    {
        // Accounts are kept: they may have been used by then.
    }
};
