<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Headlines from publishers' RSS feeds (research doc, "News"). Only the headline,
 * a short excerpt, an image link and the URL are kept; readers go to the publisher.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);
            $table->string('source', 80);
            $table->string('title', 300);
            $table->string('url', 700);
            $table->char('url_hash', 40)->unique();
            $table->string('summary', 400)->nullable();
            $table->string('image_url', 700)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['category', 'published_at']);
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_items');
    }
};
