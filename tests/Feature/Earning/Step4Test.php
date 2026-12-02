<?php

namespace Tests\Feature\Earning;

use App\Models\User;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Billing\Models\ConnectAccount;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Models\LeadUnlock;
use App\Modules\Businesses\Models\QuoteRequest;
use App\Modules\Businesses\Notifications\BusinessInterested;
use App\Modules\Community\Models\Ticket;
use App\Modules\Community\Models\TicketOrder;
use App\Modules\Community\Models\TicketType;
use App\Modules\Community\Notifications\TicketsIssued;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Sponsors\Models\Placement;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Earning strategy, step 4: sponsor slots, partner links, customer leads and event tickets. */
class Step4Test extends TestCase
{
    use RefreshDatabase;

    private function plano(): City
    {
        return City::query()->where('slug', 'plano')->whereHas('region', fn ($r) => $r->where('code', 'TX'))->firstOrFail();
    }

    // ---------------------------------------------------------------- Sponsors

    /** @param array<string, mixed> $overrides */
    private function placement(array $overrides = []): Placement
    {
        return Placement::query()->create([
            'slot' => 'home_banner',
            'kind' => 'sponsor',
            'advertiser' => 'Desi Bank',
            'headline' => 'Send money home for less',
            'url' => 'https://example.com/offer',
            'starts_on' => now()->subDay()->toDateString(),
            ...$overrides,
        ]);
    }

    #[Test]
    public function a_running_sponsor_shows_with_its_label_and_counts_impressions_and_clicks(): void
    {
        $placement = $this->placement();
        $this->placement(['advertiser' => 'Old Sponsor', 'ends_on' => now()->subDay()->toDateString(), 'starts_on' => now()->subMonth()->toDateString()]);
        $this->placement(['advertiser' => 'Paused Sponsor', 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Send money home for less')
            ->assertSee('Sponsored')
            ->assertSee('rel="sponsored noopener"', false)
            ->assertDontSee('Old Sponsor')
            ->assertDontSee('Paused Sponsor');
        $this->assertSame(1, (int) $placement->fresh()?->impressions);

        $this->get(route('sponsors.go', $placement))->assertRedirect('https://example.com/offer');
        $this->assertSame(1, (int) $placement->fresh()?->clicks);
    }

    #[Test]
    public function partner_links_are_labelled_as_earning_a_fee(): void
    {
        $partner = $this->placement(['kind' => 'partner', 'slot' => 'money_partners']);

        $this->assertStringContainsString('may earn a fee', $partner->disclosure());
        $this->assertSame('Sponsored', $this->placement(['advertiser' => 'Other'])->disclosure());
    }

    #[Test]
    public function an_empty_slot_renders_nothing(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Sponsored');
    }

    // ---------------------------------------------------------------- Leads

    private function business(User $owner, bool $verified = true): Business
    {
        $city = $this->plano();

        return Business::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Khan Law Office',
            'slug' => 'khan-law-'.$owner->id,
            'category' => BusinessCategory::Legal,
            'city_id' => $city->id,
            'metro_id' => $city->metro_id,
            'country_code' => 'US',
            'latitude' => (float) $city->latitude,
            'longitude' => (float) $city->longitude,
            'verified_at' => $verified ? now() : null,
        ]);
    }

    private function requestQuote(User $user): QuoteRequest
    {
        $this->actingAs($user)->withSession([SessionVisitorLocation::COOKIE => $this->plano()->id.':25'])
            ->post(route('quotes.store'), [
                'category' => 'legal',
                'details' => 'I need help with an immigration sponsorship application this month.',
                'consent' => '1',
            ])->assertRedirect();

        return QuoteRequest::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    #[Test]
    public function a_verified_business_pays_to_unlock_a_lead_and_the_requester_is_told(): void
    {
        Notification::fake();
        $quote = $this->requestQuote($customer = User::factory()->create());
        $owner = User::factory()->create();
        $business = $this->business($owner);

        // Contact details stay hidden until unlocked.
        $this->actingAs($owner)->get(route('leads.index'))->assertOk()
            ->assertSee('immigration sponsorship')
            ->assertSee('$15.00')
            ->assertDontSee($customer->email);

        $this->post(route('billing.checkout'), ['product' => 'lead', 'quote_request_id' => $quote->id, 'business_id' => $business->id])->assertRedirect();
        $purchase = Purchase::query()->where('kind', 'lead')->firstOrFail();
        $this->assertSame(1500, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $this->get(route('leads.index'))->assertSee($customer->email);
        Notification::assertSentTo($customer, BusinessInterested::class);
    }

    #[Test]
    public function only_verified_businesses_get_leads_and_at_most_three(): void
    {
        $quote = $this->requestQuote(User::factory()->create());

        $unverified = User::factory()->create();
        $business = $this->business($unverified, verified: false);
        $this->actingAs($unverified)->get(route('leads.index'))->assertSee('Leads are for verified businesses');
        $this->post(route('billing.checkout'), ['product' => 'lead', 'quote_request_id' => $quote->id, 'business_id' => $business->id])->assertStatus(422);

        foreach (range(1, 3) as $i) {
            $owner = User::factory()->create();
            $b = $this->business($owner);
            $this->actingAs($owner)->post(route('billing.checkout'), ['product' => 'lead', 'quote_request_id' => $quote->id, 'business_id' => $b->id]);
            $this->post(route('billing.test.pay', Purchase::query()->where('user_id', $owner->id)->firstOrFail()));
        }

        $fourth = User::factory()->create();
        $b = $this->business($fourth);
        $this->actingAs($fourth)->get(route('leads.index'))->assertDontSee('immigration sponsorship');
        $this->post(route('billing.checkout'), ['product' => 'lead', 'quote_request_id' => $quote->id, 'business_id' => $b->id])->assertStatus(422);
    }

    #[Test]
    public function a_refunded_spam_lead_gives_a_credit_that_unlocks_the_next_one(): void
    {
        $first = $this->requestQuote(User::factory()->create());
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $this->actingAs($owner)->post(route('billing.checkout'), ['product' => 'lead', 'quote_request_id' => $first->id, 'business_id' => $business->id]);
        $this->post(route('billing.test.pay', Purchase::query()->firstOrFail()));

        $unlock = LeadUnlock::query()->firstOrFail();
        $this->post(route('leads.spam', $unlock), ['note' => 'Fake phone number'])->assertRedirect();
        $this->assertNotNull($unlock->fresh()?->spam_reported_at);

        // Staff confirm it in the admin (LeadSpamResource does exactly this).
        app(Credits::class)->give($owner->id, 'lead', 1, 'refund');

        $second = $this->requestQuote(User::factory()->create());
        $this->actingAs($owner)->post(route('leads.unlock', $second), ['business_id' => $business->id])->assertRedirect();
        $this->assertNotNull(LeadUnlock::query()->where('quote_request_id', $second->id)->value('unlocked_at'));
        $this->assertSame(0, app(Credits::class)->balance($owner->id, 'lead'));
    }

    // ---------------------------------------------------------------- Tickets

    private function event(User $organiser): Listing
    {
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: $organiser->id,
            categoryId: app(CategorySchema::class)->categoryByPath('events/festivals')->id,
            cityId: $this->plano()->id,
            title: 'Eid Bazaar Plano',
            description: 'Food, henna and shopping for the whole family. Everyone welcome.',
            details: ['starts_at' => now()->addDays(10)->toDateString()],
        ));
        $listing->forceFill(['status' => ListingStatus::Live, 'published_at' => now()])->save();

        return $listing;
    }

    #[Test]
    public function paid_tickets_need_payouts_first(): void
    {
        $organiser = User::factory()->create();
        $event = $this->event($organiser);

        $this->actingAs($organiser)->post(route('tickets.types.store'), ['listing_id' => $event->id, 'name' => 'General', 'price' => '25', 'quantity' => 100])
            ->assertSessionHas('status');
        $this->assertSame(0, TicketType::query()->count());

        // Test mode: onboarding comes straight back with payments on.
        $this->get(route('billing.connect'))->assertRedirect(route('billing.connect.return'));
        $this->get(route('billing.connect.return'))->assertRedirect(route('tickets.organiser'));
        $this->assertTrue((bool) ConnectAccount::query()->where('user_id', $organiser->id)->value('charges_enabled'));

        $this->post(route('tickets.types.store'), ['listing_id' => $event->id, 'name' => 'General', 'price' => '25', 'quantity' => 100])
            ->assertRedirect(route('tickets.organiser'));
        $this->assertSame(2500, TicketType::query()->value('price_cents'));
    }

    #[Test]
    public function tickets_can_only_be_sold_for_my_own_live_event_ads(): void
    {
        $organiser = User::factory()->create();
        $event = $this->event($organiser);
        $sale = Listing::factory()->live()->create(['user_id' => $organiser->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('tickets.types.store'), ['listing_id' => $event->id, 'name' => 'General', 'price' => '0', 'quantity' => 10])
            ->assertForbidden();
        $this->actingAs($organiser)
            ->post(route('tickets.types.store'), ['listing_id' => $sale->id, 'name' => 'General', 'price' => '0', 'quantity' => 10])
            ->assertStatus(422);
    }

    #[Test]
    public function a_buyer_pays_the_ticket_price_plus_a_fee_and_gets_qr_tickets_the_organiser_checks_in(): void
    {
        Notification::fake();
        $organiser = User::factory()->create();
        $event = $this->event($organiser);
        ConnectAccount::query()->create(['user_id' => $organiser->id, 'stripe_account_id' => 'acct_test_1', 'country' => 'US', 'charges_enabled' => true]);
        $type = TicketType::query()->create(['listing_id' => $event->id, 'organiser_id' => $organiser->id, 'name' => 'General', 'price_cents' => 2500, 'currency' => 'USD', 'quantity' => 100]);

        // The event page shows the ticket box.
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get(app(ListingPresenter::class)->url($event))->assertOk()->assertSee('General')->assertSee('$25.00');

        $this->post(route('tickets.order'), ['ticket_type_id' => $type->id, 'quantity' => 2])->assertRedirect();
        $order = TicketOrder::query()->firstOrFail();
        // 2 × $25 = $50; fee 4% ($2.00) + 2 × $0.79 = $3.58.
        $this->assertSame(358, $order->fee_cents);
        $this->get(route('tickets.confirm', $order))->assertOk()->assertSee('$53.58');

        $this->post(route('billing.checkout'), ['product' => 'ticket', 'order_id' => $order->id])->assertRedirect();
        $purchase = Purchase::query()->where('kind', 'ticket')->firstOrFail();
        $this->assertSame(5358, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $this->assertSame('paid', $order->fresh()?->status);
        $this->assertSame(2, $type->fresh()?->sold);
        $tickets = Ticket::query()->get();
        $this->assertCount(2, $tickets);
        Notification::assertSentTo($buyer, TicketsIssued::class);

        $this->get(route('tickets.mine'))->assertOk()->assertSee($tickets[0]->code)->assertSee('<svg', false);

        // Only the organiser can check a ticket in, and only once.
        $code = $tickets[0]->code;
        $this->get(route('tickets.check', $code))->assertNotFound();
        $this->actingAs($organiser)->get(route('tickets.check', $code))->assertOk()->assertSee($buyer->name);
        $this->post(route('tickets.checkin', $code))->assertSessionHas('status', 'Checked in. Enjoy the event!');
        $this->post(route('tickets.checkin', $code))->assertSessionHas('status');
        $this->assertNotNull($tickets[0]->fresh()?->checked_in_at);
        $this->get(route('tickets.attendees', $type))->assertOk()->assertSee($code.' ✓');
    }

    #[Test]
    public function free_tickets_are_issued_at_once_and_sold_out_types_cannot_be_ordered(): void
    {
        $organiser = User::factory()->create();
        $event = $this->event($organiser);
        $type = TicketType::query()->create(['listing_id' => $event->id, 'organiser_id' => $organiser->id, 'name' => 'Free entry', 'price_cents' => 0, 'currency' => 'USD', 'quantity' => 3]);

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('tickets.order'), ['ticket_type_id' => $type->id, 'quantity' => 3])->assertRedirect(route('tickets.mine'));
        $this->assertSame(3, Ticket::query()->count());
        $this->assertSame(0, Purchase::query()->count());

        $this->post(route('tickets.order'), ['ticket_type_id' => $type->id, 'quantity' => 1])->assertSessionHas('status', 'Sorry, there are not enough tickets left.');
        $this->get(app(ListingPresenter::class)->url($event))->assertSee('Sold out');
    }

    #[Test]
    public function someone_else_cannot_pay_for_my_ticket_order(): void
    {
        $organiser = User::factory()->create();
        $event = $this->event($organiser);
        ConnectAccount::query()->create(['user_id' => $organiser->id, 'stripe_account_id' => 'acct_test_1', 'country' => 'US', 'charges_enabled' => true]);
        $type = TicketType::query()->create(['listing_id' => $event->id, 'organiser_id' => $organiser->id, 'name' => 'General', 'price_cents' => 1000, 'currency' => 'USD', 'quantity' => 10]);
        $this->actingAs(User::factory()->create())->post(route('tickets.order'), ['ticket_type_id' => $type->id, 'quantity' => 1]);
        $order = TicketOrder::query()->firstOrFail();

        $this->actingAs(User::factory()->create())->post(route('billing.checkout'), ['product' => 'ticket', 'order_id' => $order->id])->assertNotFound();
        $this->get(route('tickets.confirm', $order))->assertNotFound();
    }
}
