<?php

namespace Tests\Feature\Earning;

use App\Models\User;
use App\Modules\Billing\Http\Controllers\CheckoutController;
use App\Modules\Billing\Models\Credit;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Notifications\GuaranteeCredit;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EarningTest extends TestCase
{
    use RefreshDatabase;

    private function ad(User $owner, string $title = 'Dining table for six', bool $live = true): Listing
    {
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: $owner->id,
            categoryId: app(CategorySchema::class)->categoryByPath('for-sale/furniture')->id,
            cityId: City::query()->where('slug', 'plano')->value('id'),
            title: $title,
            description: 'Solid wood, good condition, pickup in Plano this week.',
            details: ['condition' => 'good'],
            priceCents: 20000,
        ));
        if ($live) {
            app(ChangeListingStatus::class)->handle($listing, ListingStatus::Pending, $owner->id);
            app(ChangeListingStatus::class)->handle($listing->fresh() ?? $listing, ListingStatus::Live);
        }

        return $listing->fresh() ?? $listing;
    }

    // ---- Step 1 ------------------------------------------------------------

    #[Test]
    public function free_members_keep_five_live_ads_and_are_offered_plus(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $user = User::factory()->create();
        foreach (range(1, 5) as $n) {
            $this->ad($user, "Table number {$n}");
        }

        $schema = app(CategorySchema::class);
        Livewire::actingAs($user)->test(PostListing::class)
            ->set('photos', [UploadedFile::fake()->image('t.jpg', 800, 600)])
            ->call('next')
            ->set('rootCategoryId', $schema->categoryByPath('for-sale')->id)
            ->set('categoryId', $schema->categoryByPath('for-sale/furniture')->id)
            ->set('title', 'One more table for sale')
            ->set('description', 'Another solid table in good condition, pickup in Plano.')
            ->set('price', '100')
            ->set('cityId', City::query()->where('slug', 'plano')->value('id'))
            ->set('details.condition', 'good')
            ->call('next')
            ->call('submit')
            ->assertHasErrors('title');

        $this->assertSame(5, Listing::query()->where('user_id', $user->id)->count());
        $this->assertSame(25, $user->forceFill(['plus_until' => now()->addMonth()])->liveAdLimit());
        $this->assertSame(20, $user->photoLimit());
    }

    #[Test]
    public function owners_see_views_messages_and_saves(): void
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $ad = $this->ad($owner);
        $url = app(ListingPresenter::class)->url($ad);

        $this->actingAs($buyer)->get($url)->assertOk();
        $this->actingAs($buyer)->postJson(route('listings.save', $ad->id))->assertJson(['saved' => true]);
        DB::table('conversations')->insert(['listing_id' => $ad->id, 'buyer_id' => $buyer->id, 'seller_id' => $owner->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($owner)->get($url)->assertOk(); // the owner's own visits don't count

        $this->actingAs($buyer)->get('/saved')->assertOk()->assertSee('Dining table for six');
        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee('1 view')->assertSee('1 message')->assertSee('1 save')->assertSee('1 of 5 live ads');
    }

    #[Test]
    public function new_members_get_a_welcome_featured_week_once(): void
    {
        $user = User::factory()->create();
        event(new Verified($user));
        event(new Verified($user));

        $this->assertSame(['feature' => 1], app(Wallet::class)->balances($user->id));

        $ad = $this->ad($user);
        $this->actingAs($user)->post(route('billing.credits.use'), ['product' => 'feature', 'listing_id' => $ad->id])->assertRedirect();
        $this->assertTrue($ad->fresh()?->isFeatured());
        $this->assertSame([], app(Wallet::class)->balances($user->id));
        $this->assertSame(0, Purchase::query()->count()); // no payment involved
    }

    #[Test]
    public function at_most_three_featured_ads_are_pinned_on_a_results_page(): void
    {
        $seller = User::factory()->create();
        foreach (range(1, 5) as $n) {
            $this->ad(User::factory()->create(), "Featured sofa {$n}")->forceFill(['featured_until' => now()->addDays(7), 'published_at' => now()->subDays(10)])->save();
        }
        $this->ad($seller, 'Brand new free ad')->forceFill(['published_at' => now()])->save();

        $titles = $this->get('/us/for-sale')->assertOk()->getContent();
        $positions = [];
        preg_match_all('/(Featured sofa \d|Brand new free ad)/', (string) $titles, $positions);
        $order = array_values(array_unique($positions[0]));

        $this->assertStringStartsWith('Featured sofa', $order[0]);
        $this->assertStringStartsWith('Featured sofa', $order[2]);
        $this->assertSame('Brand new free ad', $order[3]); // the 4th and 5th featured ads wait their turn
    }

    // ---- Step 2 ------------------------------------------------------------

    #[Test]
    public function plus_gives_more_ads_highlights_longer_life_and_monthly_bumps(): void
    {
        $user = User::factory()->create();
        $ad = $this->ad($user);

        $this->actingAs($user)->post('/billing/checkout', ['product' => 'plus_monthly'])->assertRedirect();
        $purchase = Purchase::query()->where('kind', 'membership')->firstOrFail();
        $this->assertSame(499, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $user->refresh();
        $this->assertTrue($user->isPlus());
        $this->assertTrue($ad->fresh()?->isHighlighted());
        $this->assertSame(['bump' => 3], app(Wallet::class)->balances($user->id));

        // A new ad by a Plus member lasts twice as long and is highlighted.
        $second = $this->ad($user, 'Bookshelf');
        $this->assertGreaterThanOrEqual(59, (int) now()->diffInDays($second->expires_at));
        $this->assertTrue($second->isHighlighted());

        // Bumps are granted once a month, not twice.
        $this->artisan('billing:plus-bumps')->assertSuccessful();
        $this->assertSame(['bump' => 3], app(Wallet::class)->balances($user->id));

        $this->actingAs(User::factory()->create())->get($second->fresh() ? app(ListingPresenter::class)->url($second) : '/')->assertSee('Plus member');
        $this->get('/plus')->assertOk()->assertSee('FunAsia Plus');
    }

    #[Test]
    public function plus_ads_renew_themselves_and_free_ads_expire(): void
    {
        $free = $this->ad(User::factory()->create(), 'Free ad');
        $plusUser = User::factory()->create(['plus_until' => now()->addMonth()]);
        $plus = $this->ad($plusUser, 'Plus ad');
        Listing::query()->update(['expires_at' => now()->subHour()]);

        $this->artisan('listings:expire')->assertSuccessful();

        $this->assertSame(ListingStatus::Expired, $free->fresh()?->status);
        $this->assertSame(ListingStatus::Live, $plus->fresh()?->status);
        $this->assertTrue($plus->fresh()?->expires_at?->isFuture());
    }

    #[Test]
    public function students_pay_half_for_plus(): void
    {
        $this->assertTrue(CheckoutController::isStudent('aisha@utdallas.edu'));
        $this->assertTrue(CheckoutController::isStudent('ravi@mail.utoronto.ca'));
        $this->assertFalse(CheckoutController::isStudent('someone@gmail.com'));

        $student = User::factory()->create(['email' => 'aisha@utdallas.edu']);
        $this->actingAs($student)->post('/billing/checkout', ['product' => 'plus_yearly']);
        $this->assertSame(2450, Purchase::query()->firstOrFail()->amount_cents);
    }

    #[Test]
    public function boost_packs_become_credits_for_any_ad(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/billing/checkout', ['product' => 'bump_pack']);
        $purchase = Purchase::query()->firstOrFail();
        $this->assertSame(699, $purchase->amount_cents);
        $this->post(route('billing.test.pay', $purchase));

        $this->assertSame(['bump' => 5], app(Wallet::class)->balances($user->id));
        $credit = Credit::query()->firstOrFail();
        $this->assertTrue($credit->expires_at->greaterThan(now()->addMonths(11)));

        $ad = $this->ad($user);
        $this->actingAs($user)->post(route('billing.credits.use'), ['product' => 'bump', 'listing_id' => $ad->id]);
        $this->assertNotNull($ad->fresh()?->bumped_at);
        $this->assertSame(['bump' => 4], app(Wallet::class)->balances($user->id));

        // Someone else's ad: refused, credit kept.
        $other = $this->ad(User::factory()->create(), 'Not mine');
        $this->actingAs($user)->post(route('billing.credits.use'), ['product' => 'bump', 'listing_id' => $other->id])->assertForbidden();
        $this->assertSame(['bump' => 4], app(Wallet::class)->balances($user->id));
    }

    #[Test]
    public function a_featured_week_with_too_few_messages_earns_a_free_one(): void
    {
        Notification::fake();
        $quiet = User::factory()->create();
        $busy = User::factory()->create();

        foreach ([[$quiet, 1], [$busy, 4]] as [$owner, $chats]) {
            $ad = $this->ad($owner);
            $this->actingAs($owner)->post('/billing/checkout', ['product' => 'feature', 'listing_id' => $ad->id]);
            $purchase = Purchase::query()->latest('id')->firstOrFail();
            $this->post(route('billing.test.pay', $purchase));
            foreach (range(1, $chats) as $_) {
                DB::table('conversations')->insert(['listing_id' => $ad->id, 'buyer_id' => User::factory()->create()->id, 'seller_id' => $owner->id, 'created_at' => now()->addDay(), 'updated_at' => now()]);
            }
        }

        $this->travel(8)->days();
        $this->artisan('billing:featured-guarantee')->assertSuccessful();

        $this->assertSame(['feature' => 1], app(Wallet::class)->balances($quiet->id));
        $this->assertSame([], app(Wallet::class)->balances($busy->id));
        Notification::assertSentTo($quiet, GuaranteeCredit::class);

        // Checked once only.
        $this->artisan('billing:featured-guarantee')->assertSuccessful();
        $this->assertSame(['feature' => 1], app(Wallet::class)->balances($quiet->id));
    }

    #[Test]
    public function invite_links_reward_both_people_when_the_friends_first_ad_goes_live(): void
    {
        $inviter = User::factory()->create();
        $code = $inviter->referralCode();

        $this->get('/r/'.$code)->assertRedirect(route('register'));
        $this->post('/register', ['name' => 'Sana', 'email' => 'sana@example.test', 'password' => 'a-Strong-pass-123!', 'password_confirmation' => 'a-Strong-pass-123!']);
        $friend = User::query()->where('email', 'sana@example.test')->firstOrFail();
        $this->assertSame($inviter->id, $friend->referred_by_id);

        $this->ad($friend);
        $this->ad($friend, 'Second ad'); // rewarded once only

        $this->assertSame(['feature' => 1], app(Wallet::class)->balances($inviter->id));
        $this->assertSame(['feature' => 1], app(Wallet::class)->balances($friend->id));

        $this->actingAs($inviter)->get('/billing')->assertOk()->assertSee('/r/'.$code);
    }
}
