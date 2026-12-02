<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Company, landlord and dealer pages that come with the pro packs (earning strategy, step 3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pro_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('about')->nullable();
            $table->string('website', 300)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('logo_path', 300)->nullable();
            $table->timestamp('verified_at')->nullable(); // set by staff after a check, never by payment
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_profiles');
    }
};
