<?php

namespace Tests\Feature\Phase6;

use App\Models\User;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function liveListing(User $owner, string $title): Listing
    {
        $plano = City::query()->where('slug', 'plano')->firstOrFail();
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: $owner->id,
            categoryId: app(CategorySchema::class)->categoryByPath('for-sale/furniture')->id,
            cityId: $plano->id,
            title: $title,
            description: 'In great condition, pickup in Plano. Message me for details.',
            details: ['condition' => 'good'],
            priceCents: 10000,
        ));
        $listing->forceFill(['status' => ListingStatus::Live, 'published_at' => now()->subDays(3)])->save();

        return $listing;
    }

    private function business(User $owner): Business
    {
        $plano = City::query()->where('slug', 'plano')->firstOrFail();

        return Business::query()->create([
            'owner_id' => $owner->id, 'name' => 'Karachi Grill', 'slug' => 'karachi-grill', 'category' => BusinessCategory::Restaurant,
            'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
            'latitude' => (float) $plano->latitude, 'longitude' => (float) $plano->longitude, 'source' => 'owner',
        ]);
    }

    #[Test]
    public function an_owner_can_feature_their_ad_and_it_goes_to_the_top_labelled(): void
    {
        $owner = User::factory()->create();
        $older = $this->liveListing($owner, 'Older sofa for sale');
        $this->liveListing(User::factory()->create(), 'Newer table for sale')->forceFill(['published_at' => now()])->save();

        $this->actingAs($owner)->post('/billing/checkout', ['product' => 'feature', 'listing_id' => $older->id])
            ->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();
        $this->assertSame(799, $purchase->amount_cents);
        $this->assertSame('test', $purchase->provider);

        $this->get(route('billing.test', $purchase))->assertOk()->assertSee('Test mode');
        $this->post(route('billing.test.pay', $purchase))->assertRedirect(route('billing.done', $purchase));

        $this->assertTrue($older->fresh()?->isFeatured());
        $this->assertSame(Purchase::PAID, $purchase->fresh()?->status);

        $this->get('/us')->assertOk()->assertSeeInOrder(['Older sofa for sale', 'Newer table for sale'])->assertSee('Featured');
        $this->get('/billing')->assertOk()->assertSee('Featured for 7 days');
    }

    #[Test]
    public function you_cannot_promote_someone_elses_ad_or_business(): void
    {
        $listing = $this->liveListing(User::factory()->create(), 'Not mine');
        $business = $this->business(User::factory()->create());

        $this->actingAs(User::factory()->create())->post('/billing/checkout', ['product' => 'bump', 'listing_id' => $listing->id])->assertForbidden();
        $this->post('/billing/checkout', ['product' => 'pro', 'business_id' => $business->id])->assertForbidden();
        $this->assertSame(0, Purchase::query()->count());
    }

    #[Test]
    public function a_business_plan_turns_on_offers_insights_and_premium_placement(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);

        $this->actingAs($owner)->post('/billing/checkout', ['product' => 'premium', 'business_id' => $business->id]);
        $purchase = Purchase::query()->firstOrFail();
        $this->post(route('billing.test.pay', $purchase));

        $business->refresh();
        $this->assertTrue($business->isPremium());

        $this->put(route('businesses.update', $business), [
            'name' => 'Karachi Grill', 'category' => 'restaurant', 'city_id' => $business->city_id, 'offer' => 'Free chai with every biryani',
        ])->assertRedirect();
        $this->get($business->url())->assertSee('Free chai with every biryani')->assertSee('Insights');

        $this->post(route('billing.cancel', $purchase))->assertRedirect();
        $this->assertNotNull($purchase->fresh()?->canceled_at);
        $this->assertTrue($business->fresh()?->isPremium()); // still active until the period ends
    }

    #[Test]
    public function stripe_checkout_and_webhooks_are_verified_and_idempotent(): void
    {
        config(['funasia.billing.stripe.secret' => 'sk_test_x', 'funasia.billing.stripe.webhook_secret' => 'whsec_test']);
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_123', 'url' => 'https://checkout.stripe.test/cs_123'])]);

        $owner = User::factory()->create();
        $listing = $this->liveListing($owner, 'Bump me');
        $this->actingAs($owner)->post('/billing/checkout', ['product' => 'bump', 'listing_id' => $listing->id])
            ->assertRedirect('https://checkout.stripe.test/cs_123');
        $purchase = Purchase::query()->firstOrFail();
        Http::assertSent(fn ($request) => $request['mode'] === 'payment' && $request['line_items'][0]['price_data']['unit_amount'] === 199);

        $payload = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_123', 'mode' => 'payment', 'payment_status' => 'paid', 'metadata' => ['purchase_id' => (string) $purchase->id],
        ]]]);
        $sign = fn (string $body, string $secret = 'whsec_test') => 't='.time().',v1='.hash_hmac('sha256', time().'.'.$body, $secret);

        // Forged signature: rejected, nothing applied.
        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sign($payload, 'wrong'), 'CONTENT_TYPE' => 'application/json'], $payload)->assertStatus(400);
        $this->assertNull($listing->fresh()?->bumped_at);

        // Genuine, delivered twice: applied once.
        foreach ([1, 2] as $_) {
            $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sign($payload), 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();
        }
        $this->assertNotNull($listing->fresh()?->bumped_at);
        $this->assertSame(Purchase::PAID, $purchase->fresh()?->status);
    }

    #[Test]
    public function plan_renewals_and_cancellations_arrive_by_webhook(): void
    {
        config(['funasia.billing.stripe.secret' => 'sk_test_x', 'funasia.billing.stripe.webhook_secret' => 'whsec_test']);
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_9', 'url' => 'https://checkout.stripe.test/cs_9'])]);
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $this->actingAs($owner)->post('/billing/checkout', ['product' => 'pro', 'business_id' => $business->id]);
        $purchase = Purchase::query()->firstOrFail();

        $send = function (array $event) {
            $body = (string) json_encode($event);
            $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.time().',v1='.hash_hmac('sha256', time().'.'.$body, 'whsec_test')], $body)->assertOk();
        };

        $send(['type' => 'checkout.session.completed', 'data' => ['object' => ['mode' => 'subscription', 'subscription' => 'sub_1', 'metadata' => ['purchase_id' => (string) $purchase->id]]]]);
        $this->assertSame('pro', $business->fresh()?->activePlan());

        $end = now()->addMonths(2)->timestamp;
        $send(['type' => 'invoice.paid', 'data' => ['object' => ['billing_reason' => 'subscription_cycle', 'subscription' => 'sub_1', 'lines' => ['data' => [['period' => ['end' => $end]]]]]]]);
        $this->assertTrue($business->fresh()?->plan_until?->greaterThan(now()->addMonths(2)));

        $send(['type' => 'customer.subscription.deleted', 'data' => ['object' => ['id' => 'sub_1']]]);
        $this->assertSame('free', $business->fresh()?->activePlan());
    }

    #[Test]
    public function the_pricing_page_shows_local_prices(): void
    {
        $this->get('/pricing')->assertOk()->assertSee('$7.99')->assertSee('Premium');
    }
}
