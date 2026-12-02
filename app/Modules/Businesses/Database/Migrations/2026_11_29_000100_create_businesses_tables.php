<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Business directory (master plan, section 4: profiles, claim flow, verified badge).
 * Places come from owners or are seeded from OpenStreetMap and claimed later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 170);
            $table->string('category', 30);          // App\Modules\Businesses\Enums\BusinessCategory
            $table->string('faith', 20)->nullable(); // places of worship only
            $table->text('description')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website', 300)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('hours', 300)->nullable();
            $table->json('languages')->nullable();  // languages spoken, e.g. ["urdu","punjabi"]
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('metro_id')->nullable()->constrained()->nullOnDelete();
            $table->char('country_code', 2)->default('US');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('source', 10)->default('owner'); // owner | osm
            $table->string('source_ref', 40)->nullable()->unique(); // e.g. "osm:node/123"
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->index(['category', 'is_hidden']);
            $table->index(['metro_id', 'category']);
            $table->index(['latitude', 'longitude']);
        });

        Schema::create('business_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 80);       // "Owner", "Manager", "Masjid committee"...
            $table->text('evidence');         // how staff can confirm: business phone, website email, document
            $table->string('status', 12)->default('pending'); // pending | approved | rejected
            $table->string('note', 300)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'user_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_claims');
        Schema::dropIfExists('businesses');
    }
};
