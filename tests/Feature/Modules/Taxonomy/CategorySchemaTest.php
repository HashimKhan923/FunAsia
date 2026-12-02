<?php

namespace Tests\Feature\Modules\Taxonomy;

use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategorySchemaTest extends TestCase
{
    use RefreshDatabase;

    private function schema(): CategorySchema
    {
        return app(CategorySchema::class);
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array<string, list<string>>
     */
    private function errorsFor(string $path, array $details): array
    {
        $category = $this->schema()->categoryByPath($path);

        return Validator::make(['details' => $details], $this->schema()->rulesFor($category->id, 'details'))
            ->errors()
            ->toArray();
    }

    #[Test]
    public function only_leaf_categories_accept_listings(): void
    {
        $housing = $this->schema()->categoryByPath('housing');
        $rooms = $this->schema()->categoryByPath('housing/rooms-roommates');

        $this->assertFalse($housing->acceptsListings());
        $this->assertTrue($rooms->acceptsListings());
        $this->assertSame(ListingType::Housing, $rooms->listingType);
        $this->assertSame(30, $rooms->expiresAfterDays);
    }

    #[Test]
    public function a_valid_room_passes(): void
    {
        $this->assertSame([], $this->errorsFor('housing/rooms-roommates', [
            'move_in_date' => '2027-01-15',
            'bathroom' => 'private',
            'gender_preference' => 'female',
            'vegetarian_kitchen' => true,
        ]));
    }

    #[Test]
    public function required_fields_are_enforced(): void
    {
        $errors = $this->errorsFor('for-sale/vehicles', ['make' => 'Toyota']);

        $this->assertArrayHasKey('details.model', $errors);
        $this->assertArrayHasKey('details.year', $errors);
        $this->assertArrayNotHasKey('details.make', $errors);
    }

    #[Test]
    public function select_and_number_values_are_checked(): void
    {
        $errors = $this->errorsFor('for-sale/vehicles', [
            'make' => 'Toyota', 'model' => 'Camry', 'year' => 1900,
        ]);
        $this->assertArrayHasKey('details.year', $errors);

        $errors = $this->errorsFor('for-sale/furniture', ['condition' => 'broken']);
        $this->assertArrayHasKey('details.condition', $errors);
    }

    #[Test]
    public function gender_preference_is_rejected_on_whole_apartments(): void
    {
        // Fair housing (master plan, section 9): only shared rooms may state a roommate preference.
        $errors = $this->errorsFor('housing/apartments', [
            'bedrooms' => 2,
            'bathrooms' => 1,
            'move_in_date' => '2027-01-01',
            'gender_preference' => 'male',
        ]);

        $this->assertArrayHasKey('details', $errors);
    }
}
