<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trip builder: the province a trip is about and the town the traveler stays in. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_trips')) return;
        Schema::table('rg_trips', function (Blueprint $t) {
            if (!Schema::hasColumn('rg_trips', 'destination')) $t->string('destination', 80)->nullable()->after('title');
            if (!Schema::hasColumn('rg_trips', 'base_place')) $t->string('base_place', 120)->nullable()->after('destination');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('rg_trips')) return;
        Schema::table('rg_trips', function (Blueprint $t) {
            if (Schema::hasColumn('rg_trips', 'base_place')) $t->dropColumn('base_place');
            if (Schema::hasColumn('rg_trips', 'destination')) $t->dropColumn('destination');
        });
    }
};
