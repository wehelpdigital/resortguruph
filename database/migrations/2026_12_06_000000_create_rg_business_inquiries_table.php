<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "List your business" inquiries from the public form (launch phase 1). The frontend stores each one
 * and forwards it to the btc-check admin, which keeps its copy in this same table on the shared DB
 * (matched by uuid) and works it there: status, notes, who handled it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rg_business_inquiries')) return;
        Schema::create('rg_business_inquiries', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('business_name', 160);
            $t->string('business_type', 40);
            $t->string('town', 120)->nullable();
            $t->string('province', 80)->nullable();
            $t->string('contact_name', 120);
            $t->string('email', 160);
            $t->string('phone', 40)->nullable();
            $t->string('website', 255)->nullable();
            $t->text('message')->nullable();
            $t->string('source_url', 255)->nullable();
            $t->boolean('consent')->default(false);
            $t->string('origin', 120)->nullable();
            $t->string('ip_hash', 64)->nullable();
            $t->string('user_agent', 255)->nullable();
            // worked in the btc-check admin
            $t->string('status', 20)->default('new');
            $t->text('admin_notes')->nullable();
            $t->unsignedBigInteger('handled_by')->nullable();
            $t->timestamp('handled_at')->nullable();
            $t->timestamp('received_at')->nullable();
            // frontend side: the admin confirmed it has the inquiry
            $t->timestamp('forwarded_at')->nullable();
            $t->unsignedSmallInteger('forward_attempts')->default(0);
            $t->string('forward_error', 255)->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
            $t->index('forwarded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_business_inquiries');
    }
};
