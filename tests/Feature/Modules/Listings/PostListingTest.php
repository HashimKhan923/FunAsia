<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PostListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local'); // Livewire's temporary uploads
    }

    private function roomForm(User $user): Testable
    {
        $schema = app(CategorySchema::class);

        return Livewire::actingAs($user)
            ->test(PostListing::class)
            ->set('photos', [UploadedFile::fake()->image('room.jpg', 2400, 1800)])
            ->call('next')
            ->assertSet('step', 2)
            ->set('rootCategoryId', $schema->categoryByPath('housing')->id)
            ->set('categoryId', $schema->categoryByPath('housing/rooms-roommates')->id)
            ->set('title', 'Private room near UT Dallas')
            ->set('description', 'Furnished private room, shared kitchen, 5 minutes to campus.')
            ->set('price', '650')
            ->set('cityId', City::query()->where('slug', 'richardson')->value('id'))
            ->set('details.move_in_date', '2027-01-15')
            ->set('details.bathroom', 'shared')
            ->set('details.vegetarian_kitchen', true);
    }

    #[Test]
    public function guests_are_sent_to_log_in(): void
    {
        $this->get('/post')->assertRedirect('/login');
    }

    #[Test]
    public function the_page_renders(): void
    {
        $this->actingAs(User::factory()->create())->get('/post')->assertOk()->assertSee('Add photos');
    }

    #[Test]
    public function an_ad_is_posted_end_to_end(): void
    {
        config(['funasia.listings.auto_publish' => true]);
        $user = User::factory()->create();

        $this->roomForm($user)
            ->call('next')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $listing = Listing::query()->with('photos')->sole();
        $this->assertSame($user->id, $listing->user_id);
        $this->assertSame(ListingStatus::Live, $listing->status);
        $this->assertSame(65000, $listing->price_cents);
        $this->assertSame(['move_in_date' => '2027-01-15', 'bathroom' => 'shared', 'furnished' => false, 'vegetarian_kitchen' => true], $listing->details);

        $photo = $listing->photos->sole();
        $this->assertSame(1600, $photo->width); // long edge capped
        Storage::disk('public')->assertExists([$photo->path, $photo->thumb_path]);

        // draft -> pending -> live, all logged
        $this->assertSame(['draft', 'pending', 'live'], $listing->statusChanges()->reorder('id')->pluck('to_status')->map->value->all());
    }

    #[Test]
    public function without_auto_publish_ads_wait_for_review(): void
    {
        config(['funasia.listings.auto_publish' => false]);

        $this->roomForm(User::factory()->create())->call('next')->call('submit')->assertHasNoErrors();

        $this->assertSame(ListingStatus::Pending, Listing::query()->sole()->status);
    }

    #[Test]
    public function required_category_fields_block_the_details_step(): void
    {
        $this->roomForm(User::factory()->create())
            ->set('details.move_in_date', '')
            ->call('next')
            ->assertHasErrors(['details.move_in_date' => 'required'])
            ->assertSet('step', 2);
    }

    #[Test]
    public function changing_category_clears_its_fields(): void
    {
        $schema = app(CategorySchema::class);

        $this->roomForm(User::factory()->create())
            ->set('categoryId', $schema->categoryByPath('housing/apartments')->id)
            ->assertSet('details', []);
    }

    #[Test]
    public function a_subcategory_from_another_category_is_rejected(): void
    {
        $schema = app(CategorySchema::class);

        $this->roomForm(User::factory()->create())
            ->set('categoryId', $schema->categoryByPath('for-sale/furniture')->id)
            ->call('next')
            ->assertHasErrors('categoryId');
    }

    #[Test]
    public function non_images_are_rejected(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(PostListing::class)
            ->set('photos', [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])
            ->assertHasErrors('photos.0');
    }

    #[Test]
    public function the_daily_posting_limit_applies(): void
    {
        config(['funasia.listings.daily_limit' => 1]);
        $user = User::factory()->create();
        RateLimiter::hit('post-listing:'.$user->id, 86400);

        $this->roomForm($user)->call('next')->call('submit')->assertHasErrors('title');

        $this->assertSame(0, Listing::query()->count());
    }
}
