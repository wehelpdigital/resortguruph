<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// How long the traveler plans to stay at a stop (minutes). Empty means the usual time for that kind of place.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rg_trip_items') && !Schema::hasColumn('rg_trip_items', 'visit_minutes')) {
            Schema::table('rg_trip_items', function (Blueprint $t) {
                $t->unsignedSmallInteger('visit_minutes')->nullable()->after('time_label');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rg_trip_items', 'visit_minutes')) {
            Schema::table('rg_trip_items', fn (Blueprint $t) => $t->dropColumn('visit_minutes'));
        }
    }
};
