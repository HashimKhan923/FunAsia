<?php

namespace Tests\Feature\Earning;

use App\Models\User;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ProProfile;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Listings\Support\PostingFees;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProfessionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    /** Post a job through the real form. */
    private function postJob(User $user, string $title): Listing
    {
        $schema = app(CategorySchema::class);
        Livewire::actingAs($user)->test(PostListing::class)
            ->set('photos', [UploadedFile::fake()->image('logo.jpg', 800, 600)])
            ->call('next')
            ->set('rootCategoryId', $schema->categoryByPath('jobs')->id)
            ->set('categoryId', $schema->categoryByPath('jobs/full-part-time')->id)
            ->set('title', $title)
            ->set('description', 'Friendly team, training provided, flexible hours near Plano.')
            ->set('cityId', City::query()->where('slug', 'plano')->value('id'))
            ->set('details.employment_type', 'part_time')
            ->call('next')
            ->call('submit')
            ->assertHasNoErrors();

        return Listing::query()->where('title', $title)->firstOrFail();
    }

    #[Test]
    public function the_first_job_post_each_month_is_free_then_it_waits_for_payment(): void
    {
        $employer = User::factory()->create();

        $first = $this->postJob($employer, 'Cashier wanted at our store');
        $this->assertSame(ListingStatus::Pending, $first->status);

        $second = $this->postJob($employer, 'Cook wanted for weekends');
        $this->assertSame(ListingStatus::Draft, $second->status);

        // The owner sees the "Publish this ad" box with the price.
        $this->actingAs($employer)->get(app(ListingPresenter::class)->url($second))->assertOk()->assertSee('Publish this ad')->assertSee('$9.99');

        $this->post('/billing/checkout', ['product' => 'job_post', 'listing_id' => $second->id])->assertRedirect();
        $purchase = Purchase::query()->where('kind', 'posting')->firstOrFail();
        $this->assertSame(999, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $this->assertSame(ListingStatus::Pending, $second->fresh()?->status); // paid, now in the normal review
    }

    #[Test]
    public function a_posting_fee_cannot_be_paid_for_an_ad_that_does_not_need_it(): void
    {
        $employer = User::factory()->create();
        $free = $this->postJob($employer, 'Cashier wanted at our store');

        $this->actingAs($employer)->post('/billing/checkout', ['product' => 'job_post', 'listing_id' => $free->id])->assertStatus(422);
        $this->post('/billing/checkout', ['product' => 'rental_post', 'listing_id' => $free->id])->assertStatus(422);
    }

    #[Test]
    public function a_recruiter_pack_gives_monthly_job_posts_and_a_company_page(): void
    {
        $employer = User::factory()->create();
        $this->postJob($employer, 'Cashier wanted at our store'); // uses the free post

        $this->actingAs($employer)->post('/billing/checkout', ['product' => 'recruiter']);
        $purchase = Purchase::query()->where('kind', 'pro')->firstOrFail();
        $this->assertSame(4900, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $employer->refresh();
        $this->assertSame('recruiter', $employer->activeProPlan());
        $this->assertSame(['feature' => 2, 'job_post' => 10], app(Wallet::class)->balances($employer->id));

        // The pack's credit is spent automatically: the post goes straight to review.
        $second = $this->postJob($employer, 'Cook wanted for weekends');
        $this->assertSame(ListingStatus::Pending, $second->status);
        $this->assertSame(9, app(Wallet::class)->balance($employer->id, 'job_post'));

        // Company page, shown on their ads.
        $this->put('/pro-profile', ['name' => 'Spice Mart Plano', 'about' => 'Family grocery since 2009.', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200)])->assertRedirect();
        $profile = ProProfile::query()->firstOrFail();
        $this->get($profile->url())->assertOk()->assertSee('Spice Mart Plano')->assertSee('Company page');

        $second->forceFill(['status' => ListingStatus::Live, 'published_at' => now()])->save();
        $this->actingAs(User::factory()->create())->get(app(ListingPresenter::class)->url($second))->assertSee('Spice Mart Plano');

        // No pack, no page.
        $employer->forceFill(['pro_until' => now()->subDay()])->save();
        $this->get($profile->url())->assertNotFound();
        $this->actingAs($employer)->get('/pro-profile')->assertForbidden();
    }

    #[Test]
    public function individuals_renting_one_or_two_units_post_free(): void
    {
        $user = User::factory()->create();
        $category = app(CategorySchema::class)->categoryByPath('housing/apartments');
        $fees = app(PostingFees::class);

        $this->assertNull($fees->required($user, $category));
        foreach (range(1, 2) as $n) {
            Listing::factory()->create(['user_id' => $user->id, 'category_id' => $category->id, 'status' => ListingStatus::Live]);
        }
        $this->assertSame('rental_post', $fees->required($user, $category));

        // Rooms and roommates are always free.
        $this->assertNull($fees->required($user, app(CategorySchema::class)->categoryByPath('housing/rooms-roommates')));
    }

    #[Test]
    public function featured_costs_more_on_job_ads(): void
    {
        $employer = User::factory()->create();
        $job = $this->postJob($employer, 'Cashier wanted at our store');
        $job->forceFill(['status' => ListingStatus::Live, 'published_at' => now()])->save();

        $this->actingAs($employer)->post('/billing/checkout', ['product' => 'feature', 'listing_id' => $job->id]);
        $this->assertSame(1999, Purchase::query()->firstOrFail()->amount_cents);
        $this->get('/packs')->assertOk()->assertSee('Recruiter pack')->assertSee('Dealer pack');
    }
}
