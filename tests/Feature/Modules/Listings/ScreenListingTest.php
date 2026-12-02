<?php

namespace Tests\Feature\Modules\Listings;

use App\Modules\Listings\Actions\ScreenListing;
use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScreenListingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<ScreeningFlag>
     */
    private function screen(string $categoryPath, string $title, string $description, bool $withPhoto = true): array
    {
        $category = app(CategorySchema::class)->categoryByPath($categoryPath);
        $listing = Listing::factory()->create([
            'category_id' => $category->id,
            'type' => $category->listingType,
            'title' => $title,
            'description' => $description,
        ]);

        if ($withPhoto) {
            $listing->photos()->create(['disk' => 'public', 'path' => 'x.webp', 'thumb_path' => 'x-thumb.webp', 'width' => 10, 'height' => 10]);
        }

        return app(ScreenListing::class)->handle($listing);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function discriminatoryHousingAndJobs(): array
    {
        return [
            'only group' => ['housing/rooms-roommates', 'Room available, only Indians please'],
            'group only' => ['housing/apartments', 'Desi only, no smoking'],
            'group preferred' => ['housing/rooms-roommates', 'Gujarati preferred, vegetarian home'],
            'no kids' => ['housing/apartments', 'Quiet 1BR, no kids'],
            'citizenship' => ['jobs/full-part-time', 'Accountant, green card holders only'],
            'religion' => ['jobs/shift-gig', 'Cook needed, Hindus only'],
        ];
    }

    #[Test]
    #[DataProvider('discriminatoryHousingAndJobs')]
    public function it_flags_discriminatory_housing_and_job_wording(string $category, string $text): void
    {
        $flags = $this->screen($category, $text, 'Please contact through the site for more details.');

        $this->assertContains(ScreeningFlag::Discriminatory, $flags);
    }

    #[Test]
    public function a_shared_room_may_state_a_gender_preference(): void
    {
        $flags = $this->screen('housing/rooms-roommates', 'Room in 2BR, female roommate preferred', 'Shared bathroom, quiet household.');

        $this->assertNotContains(ScreeningFlag::Discriminatory, $flags);
    }

    #[Test]
    public function the_same_words_in_a_for_sale_ad_are_not_a_fair_housing_issue(): void
    {
        $flags = $this->screen('for-sale/clothing', 'South Indian silk sarees only', 'Kanchipuram sarees, worn once.');

        $this->assertNotContains(ScreeningFlag::Discriminatory, $flags);
    }

    #[Test]
    public function it_flags_payment_before_viewing(): void
    {
        $flags = $this->screen('housing/apartments', '2BR near Irving', 'I am out of the country. Send the deposit by Zelle first and I will mail the keys.');

        $this->assertSame(ScreeningFlag::Scam, $flags[0]);
    }

    #[Test]
    public function it_flags_prohibited_items(): void
    {
        $this->assertContains(ScreeningFlag::Prohibited, $this->screen('for-sale/other', 'Hunting rifle for sale', 'Barely used.'));
    }

    #[Test]
    public function it_notes_contact_details_and_missing_photos(): void
    {
        $flags = $this->screen('for-sale/furniture', 'Sofa', 'Call me at (214) 555-0147 or sofa.seller@example.com', withPhoto: false);

        $this->assertSame([ScreeningFlag::ContactInText, ScreeningFlag::NoPhotos], $flags);
    }

    #[Test]
    public function a_normal_ad_has_no_flags(): void
    {
        $this->assertSame([], $this->screen('for-sale/furniture', 'Teak dining table', 'Six chairs, pickup in Plano. Message me through the site.'));
    }
}
