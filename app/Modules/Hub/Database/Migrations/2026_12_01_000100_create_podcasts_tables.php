<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('podcasts', function (Blueprint $table) {
            $table->id();
            $table->string('feed_url', 500);
            $table->string('feed_hash', 64)->unique(); // sha256 of feed_url (urls are too long to index)
            $table->string('slug', 120)->unique();
            $table->string('group', 20)->index();
            $table->string('title', 200);
            $table->string('author', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->string('link', 1000)->nullable();
            $table->string('language', 12)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('last_fetched_at')->nullable();
            $table->timestamp('latest_episode_at')->nullable();
            $table->timestamps();
        });

        Schema::create('podcast_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('podcast_id')->constrained()->cascadeOnDelete();
            $table->string('guid_hash', 64);
            $table->string('title', 300);
            $table->text('summary')->nullable();
            $table->string('audio_url', 1500);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->timestamp('published_at')->index();
            $table->timestamps();
            $table->unique(['podcast_id', 'guid_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('podcast_episodes');
        Schema::dropIfExists('podcasts');
    }
};
