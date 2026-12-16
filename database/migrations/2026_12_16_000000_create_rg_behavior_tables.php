<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * First-party visitor behavior (App\Support\Behavior, public/js/rg-bh.js, BehaviorCollectController):
 * visits, page views with engaged time, scroll depth and the sections read, clicks for the heatmaps,
 * and key actions. No cookies, no IP addresses, no account ids: a visitor is a random id kept in the
 * browser's local storage. Read by the btc-check admin (TouristGuidePh > Visitor Behavior) through
 * /bh/api (BehaviorApiController). Live-only: rg:cloud-sync-db never copies these tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rg_bh_sessions')) {
            Schema::create('rg_bh_sessions', function (Blueprint $t) {
                $t->id();
                $t->string('sid', 24)->unique();
                $t->string('vid', 24)->index();
                $t->boolean('is_new')->default(false);
                $t->dateTime('started_at')->index();
                $t->dateTime('last_at')->index();
                $t->string('landing_path', 255);
                $t->string('referrer_host', 120)->nullable();
                $t->string('source', 16)->default('direct');
                $t->string('source_name', 60)->nullable();
                $t->string('utm_source', 80)->nullable();
                $t->string('utm_medium', 80)->nullable();
                $t->string('utm_campaign', 120)->nullable();
                $t->string('device', 8)->default('desktop');
                $t->string('os', 16)->nullable();
                $t->string('browser', 20)->nullable();
                $t->char('country', 2)->nullable();
                $t->string('lang', 8)->nullable();
                $t->unsignedSmallInteger('screen_w')->nullable();
                $t->boolean('member')->default(false);
                $t->unsignedSmallInteger('views')->default(0);
                $t->unsignedInteger('engaged_s')->default(0);
                $t->unsignedSmallInteger('events')->default(0);
            });
        }

        if (!Schema::hasTable('rg_bh_views')) {
            Schema::create('rg_bh_views', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('session_id')->index();
                $t->string('pid', 24)->unique();
                $t->unsignedSmallInteger('seq')->default(1);
                $t->string('path', 255);
                $t->string('page_type', 24)->nullable();
                $t->string('title', 200)->nullable();
                $t->string('prev_path', 255)->nullable();
                $t->dateTime('created_at')->index();
                $t->dateTime('updated_at')->nullable();
                $t->unsignedInteger('engaged_s')->default(0);
                $t->unsignedTinyInteger('scroll_pct')->default(0);
                $t->unsignedInteger('doc_h')->nullable();
                $t->unsignedSmallInteger('vw')->nullable();
                $t->unsignedSmallInteger('vh')->nullable();
                $t->string('device', 8)->default('desktop');
                $t->unsignedSmallInteger('clicks')->default(0);
                $t->unsignedInteger('load_ms')->nullable();
                // [[section heading, seconds read, reached 0|1], ...] in page order
                $t->json('sections')->nullable();
                $t->index(['path', 'created_at']);
                $t->index(['page_type', 'created_at']);
            });
        }

        if (!Schema::hasTable('rg_bh_clicks')) {
            Schema::create('rg_bh_clicks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('view_id')->index();
                $t->string('path', 255);
                $t->string('device', 8);
                $t->dateTime('created_at');
                $t->unsignedInteger('x');
                $t->unsignedInteger('y');
                $t->unsignedSmallInteger('vw');
                $t->unsignedInteger('doc_h');
                // element path (#id>tag.n>...) and the point inside it (0 to 1000), so a click lands on
                // the same element at any screen width
                $t->string('sel', 255)->nullable();
                $t->unsignedSmallInteger('rx')->nullable();
                $t->unsignedSmallInteger('ry')->nullable();
                $t->string('tag', 12)->nullable();
                $t->string('text', 80)->nullable();
                $t->string('href', 255)->nullable();
                $t->boolean('rage')->default(false);
                $t->index(['path', 'device', 'created_at']);
                $t->index('created_at');
            });
        }

        if (!Schema::hasTable('rg_bh_events')) {
            Schema::create('rg_bh_events', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('session_id')->index();
                $t->unsignedBigInteger('view_id')->nullable();
                $t->string('path', 255);
                $t->string('name', 40);
                $t->string('label', 160)->nullable();
                $t->integer('value')->nullable();
                $t->dateTime('created_at');
                $t->index(['name', 'created_at']);
                $t->index(['path', 'created_at']);
                $t->index('created_at');
            });
        }

        if (Schema::hasTable('rg_settings') && !DB::table('rg_settings')->where('key', 'behavior_enabled')->exists()) {
            DB::table('rg_settings')->insert([
                'key' => 'behavior_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'analytics',
                'label' => 'Record visitor behavior (first-party)',
                'help_text' => 'Yes = the site records page views, reading time, scroll depth, the sections people read, clicks (for the heatmaps) and key actions in its own database, without cookies or IP addresses, for TouristGuidePh > Visitor Behavior. Works without the tools above, on the live site only.',
                'sort_order' => (int) DB::table('rg_settings')->where('group', 'analytics')->max('sort_order') + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forget('rg_settings_all');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_bh_events');
        Schema::dropIfExists('rg_bh_clicks');
        Schema::dropIfExists('rg_bh_views');
        Schema::dropIfExists('rg_bh_sessions');
        if (Schema::hasTable('rg_settings')) {
            DB::table('rg_settings')->where('key', 'behavior_enabled')->delete();
            Cache::forget('rg_settings_all');
        }
    }
};
