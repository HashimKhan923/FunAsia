<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Geo hierarchy (master plan, section 8): country > region (state/province) > metro > city > neighbourhood.
 * The metro is the unit a launch is gated on ("DFW pilot") and appears in URLs: /{metro}/{category}/...
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique(); // ISO 3166-1 alpha-2
            $table->string('name');
            $table->char('currency', 3);
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->string('code', 10); // e.g. TX, ON
            $table->string('name');
            $table->timestamps();

            $table->unique(['country_id', 'code']);
        });

        Schema::create('metros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();
            $table->string('slug', 60)->unique(); // URL segment, e.g. "dallas"
            $table->string('name');
            $table->string('timezone', 64);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_active')->default(false); // public only after its launch gate
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metro_id')->constrained()->restrictOnDelete();
            $table->string('slug', 80);
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();

            $table->unique(['metro_id', 'slug']);
        });

        Schema::create('neighbourhoods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 80);
            $table->string('name');
            $table->timestamps();

            $table->unique(['city_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('neighbourhoods');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('metros');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('countries');
    }
};
