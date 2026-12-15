<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Community trips: the trip a copy was made from, so an unchanged copy cannot go back on the community page. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_trips') || Schema::hasColumn('rg_trips', 'copied_from')) return;
        Schema::table('rg_trips', function (Blueprint $t) {
            $t->unsignedBigInteger('copied_from')->nullable()->after('community_blocked');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('rg_trips') && Schema::hasColumn('rg_trips', 'copied_from')) {
            Schema::table('rg_trips', fn (Blueprint $t) => $t->dropColumn('copied_from'));
        }
    }
};
