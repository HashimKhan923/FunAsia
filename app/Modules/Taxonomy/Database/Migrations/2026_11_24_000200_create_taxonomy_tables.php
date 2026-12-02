<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categories and their attribute schema (master plan, section 8).
 * A new category or field is configuration, not a new table or a release.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('slug', 80);
            // Full URL path, e.g. "housing/rooms-roommates". Unique even for top-level
            // categories, where the (parent_id, slug) index cannot help because parent_id is NULL.
            $table->string('path', 170)->unique();
            $table->string('name');
            $table->string('listing_type', 20); // App\Modules\Taxonomy\Enums\ListingType
            $table->string('icon', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('expires_after_days')->nullable(); // null = listing type default
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['parent_id', 'slug']);
            $table->index(['listing_type', 'is_active']);
        });

        Schema::create('attribute_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique(); // key inside listings.attributes JSON
            $table->string('label');
            $table->string('type', 20); // App\Modules\Taxonomy\Enums\AttributeType
            $table->json('options')->nullable(); // [{value, label}] for select types
            $table->string('unit', 20)->nullable();
            $table->decimal('min', 12, 2)->nullable();
            $table->decimal('max', 12, 2)->nullable();
            $table->unsignedSmallInteger('max_length')->nullable();
            $table->string('help')->nullable();
            $table->boolean('is_filterable')->default(false); // shown as a search filter
            $table->boolean('is_facet')->default(false);      // counted in search facets
            $table->timestamps();
        });

        Schema::create('category_attribute', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_definition_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->primary(['category_id', 'attribute_definition_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_attribute');
        Schema::dropIfExists('attribute_definitions');
        Schema::dropIfExists('categories');
    }
};
