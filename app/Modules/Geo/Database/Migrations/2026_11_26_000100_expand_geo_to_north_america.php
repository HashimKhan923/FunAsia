<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * North America-wide geography (research doc, "North America, not one city").
 *
 * Cities now belong to a state or province and only optionally to a metro hub,
 * so every town in the US and Canada can exist, hub or not.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->foreignId('region_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('population')->default(0)->after('longitude');
            $table->unsignedInteger('geonames_id')->nullable()->unique()->after('population');
            $table->string('timezone', 64)->nullable()->after('geonames_id');

            $table->index('metro_id'); // keeps the foreign key indexed once the unique index goes
            $table->index(['latitude', 'longitude']);
            $table->index(['name', 'population']);
        });

        // Existing cities belong to their metro's region.
        DB::statement('UPDATE cities c JOIN metros m ON m.id = c.metro_id SET c.region_id = m.region_id WHERE c.region_id IS NULL');

        Schema::table('cities', function (Blueprint $table) {
            $table->dropUnique(['metro_id', 'slug']);
            $table->foreignId('metro_id')->nullable()->change();
            $table->unique(['region_id', 'slug']);
        });

        Schema::table('metros', function (Blueprint $table) {
            // Cities within this distance of the hub centre belong to the hub.
            $table->unsignedSmallInteger('radius_miles')->default(60)->after('longitude');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('metros', function (Blueprint $table) {
            $table->dropColumn(['radius_miles', 'sort_order']);
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->dropUnique(['region_id', 'slug']);
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropIndex(['name', 'population']);
            $table->dropConstrainedForeignId('region_id');
            $table->dropColumn(['population', 'geonames_id', 'timezone']);
        });
    }
};
