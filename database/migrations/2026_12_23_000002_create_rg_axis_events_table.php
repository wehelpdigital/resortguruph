<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account and business events for the btc-check admin (App\Services\AxisEvents): account.created,
 * account.business_enabled, business.created, business.published, business.hidden. Each is stored here,
 * sent at once, and retried by rg:forward-events until btc-check answers {"ok":true} (or 20 tries).
 * Written in production, so rg:cloud-sync-db never copies it (CloudSyncDb::NEVER).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_axis_events')) {
            Schema::create('rg_axis_events', function (Blueprint $t) {
                $t->id();
                $t->uuid('uuid')->unique();
                $t->string('type', 40)->index();
                $t->unsignedBigInteger('owner_id')->nullable()->index();
                $t->unsignedBigInteger('business_id')->nullable()->index();
                $t->json('payload');
                $t->timestamp('occurred_at')->nullable();
                $t->timestamp('sent_at')->nullable()->index();
                $t->unsignedSmallInteger('attempts')->default(0);
                $t->string('last_error', 255)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_axis_events');
    }
};
