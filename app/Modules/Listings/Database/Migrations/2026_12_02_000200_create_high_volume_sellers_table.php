<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INFORM Consumers Act (US): sellers of 200+ new items in 12 months must be verified.
 * Members are flagged here by `sellers:check-volume`; staff collect and check the
 * seller's details outside the site and mark them verified.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('high_volume_sellers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('new_items_sold');
            $table->timestamp('flagged_at');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('high_volume_sellers');
    }
};
