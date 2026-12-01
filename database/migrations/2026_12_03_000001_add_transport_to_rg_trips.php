<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trip builder: how the traveler gets around (car, commute or motorbike), which sets travel times. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_trips') || Schema::hasColumn('rg_trips', 'transport')) return;
        Schema::table('rg_trips', function (Blueprint $t) {
            $t->string('transport', 20)->default('car')->after('pace');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('rg_trips') && Schema::hasColumn('rg_trips', 'transport')) {
            Schema::table('rg_trips', fn (Blueprint $t) => $t->dropColumn('transport'));
        }
    }
};
