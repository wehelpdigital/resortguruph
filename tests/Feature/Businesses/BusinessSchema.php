<?php

namespace Tests\Feature\Businesses;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Just the tables the free business profile features need, on the in-memory SQLite database (the repo's
 * full migrations are MySQL-only). The new tables come from their own migration files, so the tests also
 * check that those run. Refuses to run on anything but in-memory SQLite (the local .env points at a shared
 * remote database).
 */
trait BusinessSchema
{
    protected function createBusinessSchema(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            $this->fail('These tests only run on in-memory SQLite (phpunit.xml).');
        }
        // nothing leaves the machine: every outside call in these tests is faked
        Http::preventStrayRequests();
        config([
            'rg.accounts_open' => true,
            'rg.businesses_open' => true,
            'rg.listings_open' => false,
            'rg.mother_inquiry_url' => null,
            'rg.mother_inquiry_key' => null,
            'rg.mother_events_url' => null,
            'services.anthropic.key' => null,
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        Schema::create('rg_owners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->string('phone', 32)->nullable();
            $t->string('account_type', 20)->default('business');
            $t->string('avatar_path', 500)->nullable();
            $t->string('status', 20)->default('pending');
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('rg_admins', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 191)->unique();
            $t->string('password');
            $t->string('role', 20)->default('admin');
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('rg_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('actor_type', 20)->default('system');
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action', 100);
            $t->string('target_type', 100)->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->longText('meta_json')->nullable();
            $t->string('ip', 64)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('rg_ai_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('owner_id')->index();
            $t->unsignedBigInteger('trip_id')->nullable();
            $t->string('feature', 40)->default('trip_plan');
            $t->string('model', 60);
            $t->string('status', 20);
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->string('error', 500)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('rg_keywords', function (Blueprint $t) {
            $t->id();
            $t->string('phrase');
            $t->string('slug')->nullable();
            $t->string('cluster_tag')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('rg_seo_pages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('keyword_id');
            $t->string('slug');
            $t->string('title')->nullable();
            $t->string('h1')->nullable();
            $t->string('canonical_url')->nullable();
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('pageviews_30d')->default(0);
            $t->timestamps();
        });
        // Read by the layouts (site name, footer), so error pages and views render.
        Schema::create('rg_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->string('type')->default('string');
            $t->string('label')->nullable();
            $t->string('group')->nullable();
            $t->string('help_text')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        \Illuminate\Support\Facades\Cache::forget('rg_settings_all');

        foreach ([
            '2026_12_23_000000_add_google_and_business_fields_to_rg_owners.php',
            '2026_12_23_000001_create_rg_business_tables.php',
            '2026_12_23_000002_create_rg_axis_events_table.php',
            '2026_12_23_000004_create_rg_business_videos_table.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
    }

    protected function makeOwner(array $over = []): \App\Models\RgOwner
    {
        return \App\Models\RgOwner::create($over + [
            'name' => 'Maria Santos', 'email' => 'maria' . uniqid() . '@example.com', 'password' => 'secret-pass-123',
            'status' => 'active', 'account_type' => 'business', 'signup_method' => 'password', 'signup_kind' => 'business',
        ]);
    }

    /** A complete restaurant in Alaminos City, Pangasinan. */
    protected function makeBusiness(array $over = [], ?\App\Models\RgOwner $owner = null): \App\Models\RgBusiness
    {
        $owner ??= $this->makeOwner();
        $b = new \App\Models\RgBusiness();
        $b->forceFill($over + [
            'owner_id' => $owner->id,
            'slug' => 'kusina-ni-aling-nena-' . uniqid(),
            'name' => 'Kusina ni Aling Nena',
            'type' => 'restaurant',
            'short_description' => 'Family-run carinderia near the plaza, known for its pigar-pigar and bangus.',
            'description' => "We cook Pangasinan dishes every day: pigar-pigar, grilled bangus from Dagupan, and kakanin for merienda.\n\nWe are a short tricycle ride from the Hundred Islands wharf.",
            'province' => 'Pangasinan',
            'town' => 'Alaminos City',
            'town_key' => 'Pangasinan|alaminos',
            'phone' => '0917 123 4567',
            'logo_path' => 'business-media/1/logo.jpg',
            'status' => 'published',
            'published_at' => now(),
        ])->save();
        return $b;
    }
}
