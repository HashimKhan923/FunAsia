<?php

namespace App\Modules\Listings\Database\Factories;

use App\Models\User;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Test data only. Expects the Geo and Taxonomy seeders to have run.
 *
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    protected $model = Listing::class;

    public function definition(): array
    {
        $category = app(CategorySchema::class)->categoryByPath('for-sale/furniture');
        $metro = app(GeoDirectory::class)->metroBySlug('dallas');
        $title = rtrim(fake()->sentence(4), '.');

        return [
            'user_id' => User::factory(),
            'category_id' => $category?->id,
            'type' => $category?->listingType,
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(3),
            'price_cents' => fake()->numberBetween(10, 2000) * 100,
            'currency' => 'USD',
            'details' => ['condition' => 'good'],
            'metro_id' => $metro?->id,
            'city_id' => (app(GeoDirectory::class)->searchCities('Dallas, TX', 1)[0] ?? null)?->id,
            'country_code' => 'US',
            'latitude' => $metro?->latitude,
            'longitude' => $metro?->longitude,
            'show_exact_location' => false,
            'status' => ListingStatus::Draft,
        ];
    }

    public function live(): static
    {
        return $this->state(fn () => [
            'status' => ListingStatus::Live,
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function at(float $latitude, float $longitude): static
    {
        return $this->state(fn () => ['latitude' => $latitude, 'longitude' => $longitude]);
    }
}
