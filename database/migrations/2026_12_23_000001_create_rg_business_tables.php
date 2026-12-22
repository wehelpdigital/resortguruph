<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free business profiles (Dashboard > My businesses, App\Models\RgBusiness):
 *  - rg_businesses: the store (type, descriptions, address, map pin, contacts, hours, amenities, logo),
 *    its status (draft | published | hidden), the quality check and the last AI placement run.
 *  - rg_business_products: products and services, in the owner's order.
 *  - rg_business_photos: photos, in the owner's order (the first is the cover).
 *  - rg_business_placements: where the AI (or the fallback rules) placed the business: keyword pages
 *    (target_type page) and trip-builder towns (target_type trip), each with a score and a reason.
 *  - rg_business_stats: daily counts per business, surface (keyword | trip | business | search) and page.
 * All written in production by owners and visitors, so rg:cloud-sync-db never copies them (CloudSyncDb::NEVER).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_businesses')) {
            Schema::create('rg_businesses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('owner_id')->index();
                $t->string('slug', 160)->unique();
                $t->string('name', 160);
                $t->string('type', 30)->index();
                $t->string('short_description', 200)->nullable();
                $t->text('description')->nullable();
                $t->string('address', 255)->nullable();
                $t->string('barangay', 120)->nullable();
                $t->string('town', 120)->nullable();
                $t->string('province', 120)->nullable()->index();
                $t->string('town_key', 160)->nullable()->index();     // TravelGeo "Province|townkey"
                $t->decimal('lat', 10, 7)->nullable();
                $t->decimal('lng', 10, 7)->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('email', 160)->nullable();
                $t->string('website', 255)->nullable();
                $t->string('facebook', 255)->nullable();
                $t->string('messenger', 255)->nullable();
                $t->json('hours')->nullable();                         // {"mon":{"open":"08:00","close":"17:00","closed":false},...}
                $t->string('price_range', 12)->nullable();             // budget | mid | upscale | luxury
                $t->json('amenities')->nullable();                     // ["parking","wifi",...]
                $t->string('logo_path', 500)->nullable();
                $t->string('cover_path', 500)->nullable();             // first photo, kept here for cards
                $t->string('status', 12)->default('draft')->index();   // draft | published | hidden
                $t->string('check_status', 12)->nullable();            // passed | failed
                $t->text('check_notes')->nullable();                   // JSON list of what to fix
                $t->string('check_hash', 40)->nullable();
                $t->timestamp('checked_at')->nullable();
                $t->timestamp('published_at')->nullable();
                $t->timestamp('hidden_at')->nullable();
                $t->string('hidden_reason', 255)->nullable();
                $t->boolean('trip_fit')->default(false);
                $t->string('trip_reason', 255)->nullable();
                $t->string('placement_source', 8)->nullable();         // ai | rules
                $t->string('placement_hash', 40)->nullable();
                $t->timestamp('placed_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('rg_business_products')) {
            Schema::create('rg_business_products', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_id')->index();
                $t->string('name', 160);
                $t->string('description', 500)->nullable();
                $t->decimal('price', 12, 2)->nullable();
                $t->string('price_note', 60)->nullable();              // "per night", "per person"
                $t->string('photo_path', 500)->nullable();
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('rg_business_photos')) {
            Schema::create('rg_business_photos', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_id')->index();
                $t->string('path', 500);
                $t->string('caption', 200)->nullable();
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('rg_business_placements')) {
            Schema::create('rg_business_placements', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_id');
                $t->string('target_type', 8);                          // page | trip
                $t->string('target_key', 190);                         // page:{id} | trip:{Province|townkey}
                $t->unsignedBigInteger('page_id')->nullable();
                $t->string('page_slug', 190)->nullable();
                $t->string('province', 120)->nullable();
                $t->string('town_key', 160)->nullable();
                $t->string('label', 200);
                $t->unsignedTinyInteger('score')->default(0);
                $t->string('reason', 255)->nullable();
                $t->string('source', 8)->default('rules');             // ai | rules
                $t->decimal('distance_km', 7, 1)->nullable();
                $t->string('status', 10)->default('active');           // active | removed
                $t->timestamp('removed_at')->nullable();
                $t->unsignedBigInteger('removed_by')->nullable();
                $t->timestamps();
                $t->unique(['business_id', 'target_key']);
                $t->index(['target_type', 'page_id', 'status']);
                $t->index(['target_type', 'town_key', 'status']);
            });
        }

        if (!Schema::hasTable('rg_business_stats')) {
            Schema::create('rg_business_stats', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_id');
                $t->date('day');
                $t->string('surface', 10);                             // keyword | trip | business | search
                $t->string('page_key', 190)->default('');              // page:{id}, a path, or ''
                $t->unsignedInteger('impressions')->default(0);
                $t->unsignedInteger('clicks')->default(0);
                $t->unsignedInteger('page_views')->default(0);
                $t->unsignedInteger('contact_call')->default(0);
                $t->unsignedInteger('contact_website')->default(0);
                $t->unsignedInteger('contact_facebook')->default(0);
                $t->unsignedInteger('contact_directions')->default(0);
                $t->unsignedInteger('contact_email')->default(0);
                $t->unsignedInteger('trip_adds')->default(0);
                $t->unique(['business_id', 'day', 'surface', 'page_key'], 'rg_business_stats_unique');
                $t->index(['day']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_business_stats');
        Schema::dropIfExists('rg_business_placements');
        Schema::dropIfExists('rg_business_photos');
        Schema::dropIfExists('rg_business_products');
        Schema::dropIfExists('rg_businesses');
    }
};
