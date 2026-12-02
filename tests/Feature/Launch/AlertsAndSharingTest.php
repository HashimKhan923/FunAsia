<?php

namespace Tests\Feature\Launch;

use App\Models\User;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\SavedSearch;
use App\Modules\Listings\Notifications\NewListingsAlert;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AlertsAndSharingTest extends TestCase
{
    use RefreshDatabase;

    private function job(string $title, string $city = 'plano', string $region = 'TX'): Listing
    {
        $cityId = City::query()->where('slug', $city)->whereHas('region', fn ($r) => $r->where('code', $region))->value('id');
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: User::factory()->create()->id,
            categoryId: app(CategorySchema::class)->categoryByPath('jobs/full-part-time')->id,
            cityId: $cityId,
            title: $title,
            description: 'Join our friendly team. Training provided, flexible hours.',
            details: ['employment_type' => 'part_time'],
        ));
        $listing->forceFill(['status' => ListingStatus::Live, 'published_at' => now()])->save();

        return $listing;
    }

    #[Test]
    public function members_get_a_daily_email_with_new_jobs_matching_their_alert(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $plano = City::query()->where('slug', 'plano')->firstOrFail();

        $this->actingAs($user)->withSession([SessionVisitorLocation::COOKIE => "{$plano->id}:25"])
            ->from('/near-me/jobs')
            ->post('/alerts', ['scope' => 'near-me', 'category' => 'jobs', 'params' => ['q' => 'cashier', 'page' => '2']])
            ->assertRedirect('/near-me/jobs');

        $search = SavedSearch::query()->firstOrFail();
        $this->assertSame(['q' => 'cashier'], $search->params);
        $this->assertStringContainsString('Jobs', $search->label);

        // Older ads don't count; new matching ads nearby do; far away or non-matching don't.
        $this->travel(1)->minutes();
        $this->job('Cashier needed in Plano');
        $this->job('Cook needed in Plano');
        $this->job('Cashier needed in Toronto', 'toronto', 'ON');

        $this->artisan('alerts:send')->assertSuccessful();
        Notification::assertSentTo($user, NewListingsAlert::class, fn (NewListingsAlert $n) => $n->listings->pluck('title')->all() === ['Cashier needed in Plano']);

        // Nothing new: no second email.
        Notification::fake();
        $this->artisan('alerts:send')->assertSuccessful();
        Notification::assertNothingSent();

        $mail = (new NewListingsAlert($search, Listing::query()->where('title', 'Cashier needed in Plano')->get()))->toMail($user);
        $this->assertStringContainsString('unsubscribe', implode(' ', $mail->outroLines));
    }

    #[Test]
    public function the_unsubscribe_link_works_without_logging_in_and_only_when_signed(): void
    {
        $search = SavedSearch::query()->create(['user_id' => User::factory()->create()->id, 'label' => 'Jobs · United States', 'scope' => 'us', 'category_path' => 'jobs']);

        $this->get(route('alerts.unsubscribe', $search))->assertForbidden();
        $this->get($search->unsubscribeUrl())->assertOk()->assertSee('Alert stopped');
        $this->assertNotNull($search->fresh()?->paused_at);
    }

    #[Test]
    public function members_manage_only_their_own_alerts(): void
    {
        $mine = User::factory()->create();
        $search = SavedSearch::query()->create(['user_id' => $mine->id, 'label' => 'Rooms · Canada', 'scope' => 'ca', 'category_path' => 'housing']);

        $this->actingAs($mine)->get('/alerts')->assertOk()->assertSee('Rooms · Canada');
        $this->actingAs(User::factory()->create())->delete(route('alerts.destroy', $search))->assertNotFound();
        $this->actingAs($mine)->delete(route('alerts.destroy', $search))->assertRedirect();
        $this->assertSame(0, SavedSearch::query()->count());
    }

    #[Test]
    public function ad_pages_have_whatsapp_sharing_and_share_cards(): void
    {
        $listing = $this->job('Weekend helper wanted');
        $page = $this->get('/us/jobs/full-part-time/'.$listing->urlKey());
        $page = $page->isRedirect() ? $this->get((string) $page->headers->get('Location')) : $page;

        $page->assertOk()
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('<meta property="og:title" content="Weekend helper wanted">', false)
            ->assertSee('og:description', false);
    }
}
