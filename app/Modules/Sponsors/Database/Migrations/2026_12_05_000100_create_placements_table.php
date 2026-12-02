<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sponsorships, labelled ad slots and affiliate partner links (earning strategy, step 4),
 * created by staff in the admin. Counts views and clicks only; nothing about the viewer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 30)->index();          // see config('funasia.sponsors.slots')
            $table->string('kind', 10);                   // sponsor | ad | partner
            $table->string('advertiser', 120);
            $table->string('headline', 120);
            $table->string('body', 300)->nullable();
            $table->string('image_path', 300)->nullable();
            $table->string('cta_label', 40)->nullable();
            $table->string('url', 1000);
            $table->json('countries')->nullable();        // ['US'], ['CA'] or null = both
            $table->json('metro_ids')->nullable();        // null = everywhere
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placements');
    }
};
