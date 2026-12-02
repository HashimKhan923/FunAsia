<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One listings table for every division (master plan, section 8): goods, rooms, jobs, services, events.
 * Category-specific fields live in the validated `details` JSON column.
 *
 * Location: MariaDB POINT (longitude, latitude) with a spatial index, used with
 * ST_Distance_Sphere for radius search. This replaces PostGIS from the original plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Cross-module keys keep the data consistent; code reads them through contracts.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // App\Modules\Taxonomy\Enums\ListingType, copied from the category
            $table->string('title', 120);
            $table->string('slug', 140);
            $table->text('description');
            $table->unsignedBigInteger('price_cents')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->json('details')->nullable(); // category fields, validated against the Taxonomy schema

            $table->foreignId('metro_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->geometry('location', subtype: 'point'); // set from latitude/longitude by the model
            $table->boolean('show_exact_location')->default(false);

            $table->string('status', 20)->default('draft'); // App\Modules\Listings\Enums\ListingStatus
            $table->unsignedTinyInteger('quality_score')->default(0); // ranks results; never bought
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->spatialIndex('location');
            $table->index(['metro_id', 'status', 'published_at']);
            $table->index(['category_id', 'status', 'published_at']);
            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('listing_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who made the change; null = system
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['listing_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_status_changes');
        Schema::dropIfExists('listings');
    }
};
