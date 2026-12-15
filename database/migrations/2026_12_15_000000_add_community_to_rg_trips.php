<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Community trips: a traveler can show a finished trip on the dashboard's Community page (opt-in, per trip).
 * community_at = when it was put there (null = not shown); community_blocked = taken off by an admin, the owner
 * cannot put it back.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_trips')) return;
        if (!Schema::hasColumn('rg_trips', 'community_at')) {
            Schema::table('rg_trips', function (Blueprint $t) {
                $t->timestamp('community_at')->nullable()->after('is_public')->index();
            });
        }
        if (!Schema::hasColumn('rg_trips', 'community_blocked')) {
            Schema::table('rg_trips', function (Blueprint $t) {
                $t->boolean('community_blocked')->default(false)->after('community_at');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('rg_trips')) return;
        foreach (['community_blocked', 'community_at'] as $c) {
            if (Schema::hasColumn('rg_trips', $c)) Schema::table('rg_trips', fn (Blueprint $t) => $t->dropColumn($c));
        }
    }
};
