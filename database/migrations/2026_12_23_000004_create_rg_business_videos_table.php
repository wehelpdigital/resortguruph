<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * rg_business_videos: YouTube videos a business owner adds to their profile (Dashboard > My businesses >
 * Photos and videos), in the owner's order. The title comes from YouTube (oEmbed) unless the owner writes
 * one; the thumbnail is copied to the media disk when the video is added, so the public page loads nothing
 * from YouTube until a visitor presses play. Written by owners in production: rg:cloud-sync-db never copies it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rg_business_videos')) return;
        Schema::create('rg_business_videos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id')->index();
            $t->string('provider', 12)->default('youtube');
            $t->string('video_id', 20);
            $t->string('title', 200)->nullable();
            $t->string('channel', 120)->nullable();
            $t->boolean('vertical')->default(false);       // a YouTube Short (9:16)
            $t->string('thumb_path', 500)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['business_id', 'video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rg_business_videos');
    }
};
