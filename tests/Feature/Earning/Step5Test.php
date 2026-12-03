<?php

namespace Tests\Feature\Earning;

use App\Filament\Widgets\EarningStats;
use App\Models\User;
use App\Modules\Billing\Models\PromoCode;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Models\SeasonalOffer;
use App\Modules\Billing\Notifications\LaunchGift;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Contracts\ListingPromoter;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingStats;
use App\Modules\Sponsors\Actions\CreateRadioBundle;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Earning strategy, step 5: radio codes, seasonal offers, launch offer, boost lift, radio bundles, earnings dashboard. */
class Step5Test extends TestCase
{
    use RefreshDatabase;

    private function plano(): City
    {
        return City::query()->where('slug', 'plano')->whereHas('region', fn ($r) => $r->where('code', 'TX'))->firstOrFail();
    }

    private function ad(User $owner, string $title = 'Dining table for six'): Listing
    {
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: $owner->id,
            categoryId: app(CategorySchema::class)->categoryByPath('for-sale/furniture')->id,
            cityId: $this->plano()->id,
            title: $title,
            description: 'Solid wood, good condition, pickup in Plano this week.',
            details: ['condition' => 'good'],
            priceCents: 20000,
        ));
        app(ChangeListingStatus::class)->handle($listing, ListingStatus::Pending, $owner->id);
        app(ChangeListingStatus::class)->handle($listing->fresh() ?? $listing, ListingStatus::Live);

        return $listing->fresh() ?? $listing;
    }

    // ------------------------------------------------------------ Radio codes

    #[Test]
    public function a_radio_code_gives_credits_once_per_member(): void
    {
        PromoCode::query()->create(['code' => 'eidradio', 'product' => 'bump', 'quantity' => 2]);
        $user = User::factory()->create();

        $this->get('/redeem?code=eidradio')->assertOk()->assertSee('Listen and earn')->assertSee('Log in');
        $this->actingAs($user)->get('/redeem')->assertOk();

        $this->post(route('billing.redeem.store'), ['code' => ' EidRadio '])->assertRedirect(route('billing.index'));
        $this->assertSame(2, app(Wallet::class)->balance($user->id, 'bump'));
        $this->assertSame(1, PromoCode::query()->value('uses'));

        $this->from('/redeem')->post(route('billing.redeem.store'), ['code' => 'EIDRADIO'])->assertSessionHasErrors(['code' => 'You have already used this code.']);
        $this->assertSame(2, app(Wallet::class)->balance($user->id, 'bump'));
    }

    #[Test]
    public function ended_or_used_up_codes_do_not_work(): void
    {
        PromoCode::query()->create(['code' => 'OLD', 'product' => 'bump', 'ends_at' => now()->subHour()]);
        PromoCode::query()->create(['code' => 'FULL', 'product' => 'bump', 'max_uses' => 1]);
        PromoCode::query()->create(['code' => 'OFF', 'product' => 'bump', 'is_active' => false]);
        $this->actingAs(User::factory()->create())->post(route('billing.redeem.store'), ['code' => 'FULL']);

        $user = User::factory()->create();
        foreach (['OLD', 'FULL', 'OFF', 'NOPE'] as $code) {
            $this->actingAs($user)->from('/redeem')->post(route('billing.redeem.store'), ['code' => $code])
                ->assertSessionHasErrors(['code' => 'That code is not valid, or it has ended.']);
        }
        $this->assertSame(0, app(Wallet::class)->balance($user->id, 'bump'));
    }

    // ------------------------------------------------------------ Seasonal offers

    #[Test]
    public function a_seasonal_offer_doubles_the_credits_in_a_pack(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/billing/checkout', ['product' => 'bump_pack']);
        $this->post(route('billing.test.pay', Purchase::query()->latest('id')->firstOrFail()));
        $this->assertSame(5, app(Wallet::class)->balance($user->id, 'bump'));

        SeasonalOffer::query()->create(['name' => 'Eid weekend: double bumps', 'pack' => 'bump_pack', 'multiplier' => 2, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(2)]);
        $this->post('/billing/checkout', ['product' => 'bump_pack']);
        $this->post(route('billing.test.pay', Purchase::query()->latest('id')->firstOrFail()));
        $this->assertSame(15, app(Wallet::class)->balance($user->id, 'bump'));
    }

    // ------------------------------------------------------------ Launch offer

    #[Test]
    public function the_first_posters_in_a_hub_get_free_bumps_and_a_month_of_plus_once(): void
    {
        config(['funasia.billing.launch_offer.enabled' => true, 'funasia.billing.launch_offer.per_metro' => 1]);
        Notification::fake();

        $first = User::factory()->create();
        $this->ad($first);
        $this->ad($first, 'Second ad, no second gift');
        $this->assertSame(3, app(Wallet::class)->balance($first->id, 'bump'));
        $this->assertTrue($first->fresh()?->isPlus());
        $this->assertTrue($first->fresh()->plus_until->between(now()->addDays(29), now()->addDays(31)));
        Notification::assertSentToTimes($first, LaunchGift::class, 1);

        // The hub's places are taken.
        $second = User::factory()->create();
        $this->ad($second);
        $this->assertSame(0, app(Wallet::class)->balance($second->id, 'bump'));
        $this->assertFalse($second->fresh()?->isPlus());
    }

    #[Test]
    public function the_launch_offer_can_be_switched_off(): void
    {
        config(['funasia.billing.launch_offer.enabled' => false]);
        $user = User::factory()->create();
        $this->ad($user);

        $this->assertSame(0, app(Wallet::class)->balance($user->id, 'bump'));
        $this->assertFalse($user->fresh()?->isPlus());
    }

    // ------------------------------------------------------------ Boost lift

    #[Test]
    public function the_dashboard_shows_how_much_featured_lifted_views(): void
    {
        $user = User::factory()->create();
        $listing = $this->ad($user);
        $listing->forceFill(['published_at' => now()->subDays(10)])->save();
        app(ListingPromoter::class)->promote($listing->id, ListingPromoter::FEATURE, 7);
        $listing->refresh();
        $this->assertNotNull($listing->featured_from);
        $listing->forceFill(['featured_from' => now()->subDays(3)])->save();

        // 2 views a day for the week before, 8 a day while Featured.
        for ($d = 10; $d >= 0; $d--) {
            DB::table('listing_views')->insert(['listing_id' => $listing->id, 'day' => now()->subDays($d)->toDateString(), 'views' => $d > 3 ? 2 : 8]);
        }

        $this->assertSame(4.0, ListingStats::lift($listing->fresh(), DB::table('listing_views')->pluck('views', 'day')->map(fn ($v) => (int) $v)->all()));
        $this->actingAs($user)->get(route('listings.mine'))->assertOk()->assertSee('Featured: 4× more views than the week before');
    }

    #[Test]
    public function no_lift_is_claimed_without_a_fair_comparison(): void
    {
        $user = User::factory()->create();
        $listing = $this->ad($user);
        // Featured on day one (the welcome week): nothing to compare with.
        app(ListingPromoter::class)->promote($listing->id, ListingPromoter::FEATURE, 7);
        DB::table('listing_views')->insert(['listing_id' => $listing->id, 'day' => now()->toDateString(), 'views' => 50]);

        $this->assertNull(ListingStats::lift($listing->fresh(), [now()->toDateString() => 50]));
        $this->actingAs($user)->get(route('listings.mine'))->assertOk()->assertDontSee('more views than the week before');
    }

    // ------------------------------------------------------------ Radio bundle

    #[Test]
    public function a_radio_bundle_gives_premium_a_local_banner_and_a_qr_code(): void
    {
        $city = $this->plano();
        $business = Business::query()->create([
            'name' => 'Karachi Kitchen', 'slug' => 'karachi-kitchen', 'category' => BusinessCategory::Restaurant,
            'city_id' => $city->id, 'metro_id' => $city->metro_id, 'country_code' => 'US',
            'latitude' => (float) $city->latitude, 'longitude' => (float) $city->longitude,
        ]);

        $placement = app(CreateRadioBundle::class)->handle($business->id, 3, 'As heard on FunAsia radio');

        $business->refresh();
        $this->assertSame('premium', $business->plan);
        $this->assertTrue($business->plan_until->between(now()->addMonths(3)->subDay(), now()->addMonths(3)->addDay()));
        $this->assertSame('home_banner', $placement->slot);
        $this->assertSame([$city->metro_id], $placement->metro_ids);
        $this->assertSame($business->url(), $placement->url);
        $this->assertStringContainsString('<svg', $placement->qrSvg());

        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        $this->actingAs($admin)->get('/admin/placements')->assertOk()->assertSee('Radio + digital bundle')->assertSee('QR code');
    }

    // ------------------------------------------------------------ Admin

    #[Test]
    public function the_admin_shows_earnings_and_the_new_screens(): void
    {
        $payer = User::factory()->create();
        $this->ad($payer);
        $this->ad(User::factory()->create(), 'Free poster ad');
        Purchase::query()->create(['user_id' => $payer->id, 'kind' => 'pack', 'product' => 'bump_pack', 'subject_type' => 'user', 'subject_id' => $payer->id,
            'subject_label' => 'x', 'amount_cents' => 699, 'currency' => 'USD', 'provider' => 'test', 'status' => 'paid', 'paid_at' => now()]);

        $n = EarningStats::numbers();
        $this->assertSame(['USD' => 699], $n['revenue']);
        $this->assertSame(1, $n['payers']);
        $this->assertSame(2, $n['posters']);

        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        $this->actingAs($admin)->get('/admin')->assertOk();
        // Dashboard widgets load lazily, so render this one directly.
        Livewire::test(EarningStats::class)->assertSee('Earnings, last 30 days')->assertSee('Posters who pay')->assertSee('50%');
        $this->get('/admin/promo-codes')->assertOk()->assertSee('Radio codes');
        $this->get('/admin/seasonal-offers')->assertOk();
    }
}
