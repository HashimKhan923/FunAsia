<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Get alerts" on any browse page: job alerts, room alerts, car alerts… emailed daily. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 160);
            $table->string('scope', 40);                 // near-me | us | ca | metro slug
            $table->string('category_path', 120)->nullable();
            $table->json('params')->nullable();          // q, city, min_price, max_price, field filters
            $table->decimal('latitude', 10, 7)->nullable(); // near-me: the point saved with the alert
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('radius_miles')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('checked_until')->nullable(); // listings published after this are new
            $table->timestamp('paused_at')->nullable();
            $table->timestamps();
            $table->index(['paused_at', 'checked_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
