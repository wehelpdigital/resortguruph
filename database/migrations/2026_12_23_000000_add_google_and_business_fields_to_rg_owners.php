<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Google sign-in and free business profiles on member accounts (rg_owners, live-only):
 * google_id (the Google account's "sub", set on the first Google sign-in), signup_method (password | google),
 * signup_kind (traveler | business: what the person picked when they signed up) and business_enabled_at
 * (when the business tools were switched on). Read by App\Services\AxisEvents for the events sent to btc-check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rg_owners', function (Blueprint $t) {
            if (!Schema::hasColumn('rg_owners', 'google_id')) {
                $t->string('google_id', 64)->nullable()->unique();
            }
            if (!Schema::hasColumn('rg_owners', 'signup_method')) {
                $t->string('signup_method', 12)->default('password');
            }
            if (!Schema::hasColumn('rg_owners', 'signup_kind')) {
                $t->string('signup_kind', 12)->nullable();
            }
            if (!Schema::hasColumn('rg_owners', 'business_enabled_at')) {
                $t->timestamp('business_enabled_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach (['google_id', 'signup_method', 'signup_kind', 'business_enabled_at'] as $col) {
            if (Schema::hasColumn('rg_owners', $col)) {
                Schema::table('rg_owners', function (Blueprint $t) use ($col) {
                    if ($col === 'google_id') {
                        $t->dropUnique(['google_id']);
                    }
                    $t->dropColumn($col);
                });
            }
        }
    }
};
