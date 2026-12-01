<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trip planner (rg_trips, rg_trip_items, rg_ai_runs), account types on rg_owners
 * (business owners and travelers share one login), and the in-site admin accounts (rg_admins).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rg_owners', 'account_type')) {
            Schema::table('rg_owners', function (Blueprint $t) {
                $t->string('account_type', 20)->default('business')->after('phone');
            });
        }

        if (!Schema::hasTable('rg_trips')) {
            Schema::create('rg_trips', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('owner_id')->index();
                $t->string('title', 160);
                $t->date('start_date')->nullable();
                $t->unsignedTinyInteger('days')->default(3);
                $t->string('travelers', 60)->nullable();
                $t->string('pace', 20)->default('balanced');      // relaxed | balanced | packed
                $t->json('interests')->nullable();
                $t->text('notes')->nullable();
                $t->string('share_token', 40)->unique();
                $t->boolean('is_public')->default(false);
                $t->json('plan_json')->nullable();                 // day titles, summaries and tips (rule-based or AI)
                $t->string('plan_source', 20)->nullable();         // arranged | ai
                $t->timestamp('planned_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('rg_trip_items')) {
            Schema::create('rg_trip_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('trip_id')->index();
                $t->unsignedSmallInteger('day')->default(0);       // 0 = ideas, not on a day yet
                $t->unsignedInteger('position')->default(0);
                $t->string('kind', 20)->default('place');          // place | food | stay | guide | festival | note
                $t->string('title', 200);
                $t->string('place', 120)->nullable();              // town or city
                $t->string('province', 120)->nullable();
                $t->string('url', 500)->nullable();
                $t->string('image', 500)->nullable();
                $t->string('source_type', 30)->nullable();         // keyword | spot | resort | fiesta | custom
                $t->unsignedBigInteger('source_id')->nullable();
                $t->string('time_label', 40)->nullable();
                $t->text('note')->nullable();
                $t->timestamps();
                $t->index(['trip_id', 'day', 'position']);
            });
        }

        if (!Schema::hasTable('rg_ai_runs')) {
            Schema::create('rg_ai_runs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('owner_id')->index();
                $t->unsignedBigInteger('trip_id')->nullable()->index();
                $t->string('feature', 40)->default('trip_plan');
                $t->string('model', 60);
                $t->string('status', 20);                          // ok | refused | error
                $t->unsignedInteger('input_tokens')->default(0);
                $t->unsignedInteger('output_tokens')->default(0);
                $t->string('error', 500)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('rg_admins')) {
            Schema::create('rg_admins', function (Blueprint $t) {
                $t->id();
                $t->string('name', 120);
                $t->string('email', 191)->unique();
                $t->string('password');
                $t->string('role', 20)->default('admin');          // admin | editor
                $t->boolean('is_active')->default(true);
                $t->timestamp('last_login_at')->nullable();
                $t->rememberToken();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_admins');
        Schema::dropIfExists('rg_ai_runs');
        Schema::dropIfExists('rg_trip_items');
        Schema::dropIfExists('rg_trips');
        if (Schema::hasColumn('rg_owners', 'account_type')) {
            Schema::table('rg_owners', fn (Blueprint $t) => $t->dropColumn('account_type'));
        }
    }
};
