<?php

namespace Tests\Feature;

use App\Filament\Widgets\RevenueBySource;
use App\Filament\Widgets\WaitingForYou;
use App\Models\User;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Geo\Models\City;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Radio\Filament\Resources\RadioCampaignResource\Pages\ListRadioCampaigns;
use App\Modules\Radio\Filament\Resources\RadioShowResource\Pages\ManageRadioShows;
use App\Modules\Radio\Filament\Resources\RadioStationResource\Pages\ManageRadioStations;
use App\Modules\Radio\Models\RadioCampaign;
use App\Modules\Radio\Models\RadioShow;
use App\Modules\Radio\Models\RadioStation;
use App\Modules\Radio\Notifications\RadioAdUpdate;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The member portal, the admin panel's new shape, and voice ads from upload to proof of airing. */
class PortalsAndRadioTest extends TestCase
{
    use RefreshDatabase;

    private function listing(User $owner, ListingStatus $status, string $title = 'Oak dining table'): Listing
    {
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: $owner->id,
            categoryId: app(CategorySchema::class)->categoryByPath('for-sale/furniture')->id,
            cityId: City::query()->where('slug', 'plano')->firstOrFail()->id,
            title: $title,
            description: 'In great condition, pickup in Plano. Message me for details.',
            details: ['condition' => 'good'],
            priceCents: 10000,
        ));
        $listing->forceFill(['status' => $status, 'published_at' => now()->subDays(10), 'expires_at' => now()->addDays(20)])->save();

        return $listing;
    }

    /** @return array<string, mixed> */
    private function adForm(): array
    {
        return [
            'business_name' => 'Plano Pizza', 'phone' => '972 555 0100', 'website' => 'https://pizza.example',
            'package' => 'starter', 'weeks' => 2, 'starts_on' => now()->addDay()->toDateString(),
            'voice' => 'upload', 'audio' => UploadedFile::fake()->create('ad.mp3', 500, 'audio/mpeg'), 'rights' => '1',
        ];
    }

    #[Test]
    public function every_portal_page_opens_for_a_member(): void
    {
        $user = User::factory()->create();
        $this->listing($user, ListingStatus::Live);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Oak dining table')->assertSee('What do you want to post?')->assertSee('Book a radio ad')->assertDontSee('Admin panel');
        foreach (['/my/posts', '/my/posts?status=live', '/my/business', '/my/radio-ads', '/my/radio-ads/new', '/saved', '/alerts', '/billing', '/leads', '/tickets', '/tickets/organiser', '/businesses/new', '/inbox'] as $url) {
            $this->get($url)->assertOk()->assertSee('My activity');
        }
        $this->get('/advertise')->assertOk()->assertSee('$149');
        Livewire::withQueryParams(['type' => 'jobs'])->test(PostListing::class)->assertSet('rootCategoryId', app(CategorySchema::class)->categoryByPath('jobs')->id);
    }

    #[Test]
    public function owners_edit_posts_and_edits_are_reviewed_without_a_free_bump(): void
    {
        $user = User::factory()->create();
        $listing = $this->listing($user, ListingStatus::Live);
        $published = $listing->published_at->toDateTimeString();

        $this->actingAs(User::factory()->create())->get("/my/posts/{$listing->id}/edit")->assertForbidden();

        Livewire::actingAs($user)->test(PostListing::class, ['listing' => $listing])
            ->assertSet('title', 'Oak dining table')->assertSet('price', '100')
            ->set('title', 'Oak dining table, four chairs')->call('submit')->assertHasNoErrors();

        $listing->refresh();
        $this->assertSame('Oak dining table, four chairs', $listing->title);
        $this->assertSame(ListingStatus::Pending, $listing->status);

        app(ChangeListingStatus::class)->handle($listing, ListingStatus::Live);
        $this->assertSame($published, $listing->fresh()->published_at->toDateTimeString());

        // The category is fixed: posting fees depend on it.
        Livewire::actingAs($user)->test(PostListing::class, ['listing' => $listing])
            ->set('rootCategoryId', app(CategorySchema::class)->categoryByPath('for-sale')->id)
            ->set('categoryId', app(CategorySchema::class)->categoryByPath('for-sale/electronics')->id)
            ->set('details', ['condition' => 'good'])
            ->call('submit')->assertHasErrors('categoryId');
    }

    #[Test]
    public function only_expired_posts_can_be_renewed(): void
    {
        $user = User::factory()->create();
        $expired = $this->listing($user, ListingStatus::Expired);
        $pending = $this->listing($user, ListingStatus::Pending);

        $this->actingAs($user)->patch(route('listings.status', $expired), ['status' => 'live'])->assertRedirect(route('listings.mine'));
        $this->assertSame(ListingStatus::Live, $expired->fresh()->status);

        $this->patch(route('listings.status', $pending), ['status' => 'live']);
        $this->assertSame(ListingStatus::Pending, $pending->fresh()->status); // never skips review
    }

    #[Test]
    public function a_voice_ad_goes_from_upload_to_air(): void
    {
        Storage::fake(RadioCampaign::DISK);
        Notification::fake();
        $customer = User::factory()->create();

        $this->actingAs($customer)->post('/my/radio-ads', $this->adForm())->assertSessionHasNoErrors()->assertRedirect('/my/radio-ads');
        $ad = RadioCampaign::query()->firstOrFail();
        $this->assertSame(29800, $ad->amount_cents); // 2 weeks × $149
        $this->assertSame(RadioCampaign::REVIEW, $ad->status);
        Storage::disk(RadioCampaign::DISK)->assertExists($ad->audio_path);

        // Private until on air, and not payable before approval.
        $this->post('/billing/checkout', ['product' => 'radio', 'campaign_id' => $ad->id])->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/radio-ads/{$ad->id}/audio")->assertNotFound();
        $this->get("/my/radio-ads/{$ad->id}/edit")->assertNotFound();

        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        Livewire::actingAs($admin)->test(ListRadioCampaigns::class)->callTableAction('approve', $ad);
        $this->assertSame(RadioCampaign::APPROVED, $ad->fresh()->status);
        Notification::assertSentTo($customer, RadioAdUpdate::class);

        $this->actingAs($customer)->get('/my/radio-ads')->assertSee('Pay $298.00 and book');
        $this->post('/billing/checkout', ['product' => 'radio', 'campaign_id' => $ad->id]);
        $purchase = Purchase::query()->where('kind', 'radio')->firstOrFail();
        $this->post(route('billing.test.pay', $purchase));
        $this->assertSame('scheduled', $ad->fresh()->stage());
        $this->assertSame(298.0, (float) collect(RevenueBySource::series('USD')['datasets'])->firstWhere('label', 'Radio ads')['data'][5]);

        // On its first day it plays before the stream and counts web plays.
        RadioStation::query()->create(['name' => 'FunAsia Hits', 'stream' => 'https://stream.funasia.test/hits']);
        $this->get('/radio')->assertOk()->assertSee('FunAsia Hits')->assertDontSee('Plano Pizza');
        $this->travel(1)->days();
        auth()->logout();
        $this->get('/radio')->assertOk()->assertSee('Plano Pizza');
        $this->get("/radio-ads/{$ad->id}/audio")->assertOk();
        $this->post("/radio-ads/{$ad->id}/played")->assertNoContent();

        Livewire::actingAs($admin)->test(ListRadioCampaigns::class)->set('activeTab', 'booked')
            ->callTableAction('logSpots', $ad, ['aired_on' => now()->toDateString(), 'spots' => 3]);
        $this->actingAs($customer)->get('/my/radio-ads')->assertSee('3 / 20')->assertSee('On air');
        $this->assertSame(1, $ad->fresh()->web_plays);

        $this->travel(20)->days();
        $this->assertSame('finished', $ad->fresh()->stage());
        auth()->logout();
        $this->get("/radio-ads/{$ad->id}/audio")->assertNotFound();
    }

    #[Test]
    public function an_offline_payment_books_the_ad_and_counts_as_revenue(): void
    {
        Storage::fake(RadioCampaign::DISK);
        Notification::fake();
        $this->actingAs(User::factory()->create())->post('/my/radio-ads', [...$this->adForm(), 'voice' => 'studio', 'audio' => null, 'script' => 'Best pizza in Plano.']);
        $ad = RadioCampaign::query()->firstOrFail();
        $this->assertSame(39700, $ad->amount_cents); // plus the $99 recording
        $ad->forceFill(['status' => RadioCampaign::APPROVED])->save();

        Filament::setCurrentPanel('admin');
        Livewire::actingAs(User::factory()->create()->assignRole(User::ROLE_ADMIN))->test(ListRadioCampaigns::class)->set('activeTab', 'all')->callTableAction('markPaid', $ad);
        $this->assertSame(RadioCampaign::BOOKED, $ad->fresh()->status);
        $this->assertTrue(Purchase::query()->where(['kind' => 'radio', 'provider' => 'offline', 'status' => 'paid'])->exists());
    }

    #[Test]
    public function voice_ads_must_be_audio_with_confirmed_rights(): void
    {
        Storage::fake(RadioCampaign::DISK);
        $this->actingAs(User::factory()->create())
            ->post('/my/radio-ads', [...$this->adForm(), 'audio' => UploadedFile::fake()->create('x.php', 5, 'text/x-php'), 'rights' => null])
            ->assertSessionHasErrors(['audio', 'rights']);
        $this->assertSame(0, RadioCampaign::query()->count());
    }

    #[Test]
    public function shows_past_midnight_are_on_air_on_both_sides(): void
    {
        $show = new RadioShow(['days' => ['5'], 'starts_at' => '22:00', 'ends_at' => '02:00', 'timezone' => 'America/Chicago']);
        foreach (['2026-12-04 23:00' => true, '2026-12-05 01:00' => true, '2026-12-05 03:00' => false, '2026-12-05 23:00' => false] as $time => $onAir) {
            $this->travelTo(Date::parse($time, 'America/Chicago'));
            $this->assertSame($onAir, $show->isOnAir(), $time);
        }
    }

    #[Test]
    public function the_admin_panel_is_grouped_and_every_screen_opens(): void
    {
        Filament::setCurrentPanel('admin');
        $super = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($super)->get('/admin')->assertOk()->assertSee('Voice ads')->assertSee('Show schedule')->assertSee('Legal and safety')->assertSee('Website ads');
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $this->get($resource::getUrl())->assertOk();
        }
        Livewire::test(WaitingForYou::class)->assertSee('Voice ads to review')->assertSee('Posts to review');
        Livewire::test(RevenueBySource::class)->assertOk();

        $moderator = User::factory()->create()->assignRole(User::ROLE_MODERATOR);
        $this->actingAs($moderator)->get('/admin/radio-campaigns')->assertForbidden();
        $this->actingAs($moderator)->get('/admin')->assertOk();
    }

    #[Test]
    public function radio_is_empty_until_an_admin_adds_it_and_gone_when_deleted(): void
    {
        Storage::fake('public');
        $radioLink = 'href="'.route('hub.radio').'"';
        $this->get('/')->assertOk()->assertDontSee($radioLink, false)->assertDontSee('Listen live')->assertDontSee('The voices of FunAsia');
        $this->get('/radio')->assertOk()->assertSee('coming soon');

        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        $station = ['name' => 'Community Talk', 'genre' => '100.1 FM', 'stream' => 'https://stream.example.test/talk', 'sort' => 1, 'is_active' => true];
        Livewire::actingAs($admin)->test(ManageRadioStations::class)->callAction('create', [...$station, 'stream' => 'http://plain.example.test'])->assertHasActionErrors(['stream']);
        Livewire::test(ManageRadioStations::class)->callAction('create', $station)->assertHasNoActionErrors();
        $record = RadioStation::query()->firstOrFail();
        Livewire::test(ManageRadioShows::class)->callAction('create', [
            'radio_station_id' => $record->id, 'title' => 'Morning Talk', 'host' => 'Sam Lee', 'photo_path' => UploadedFile::fake()->image('sam.jpg'),
            'days' => [1, 2, 3, 4, 5], 'starts_at' => '07:00', 'ends_at' => '10:00', 'timezone' => 'America/Chicago', 'is_active' => true,
        ])->assertHasNoActionErrors();

        $this->get('/')->assertSee($radioLink, false)->assertSee('Listen live to Community Talk')->assertSee('The voices of FunAsia')->assertSee('Sam Lee');

        Livewire::test(ManageRadioStations::class)->callTableAction('delete', $record);
        $this->assertSame(0, RadioShow::query()->count());
        $this->get('/')->assertDontSee($radioLink, false)->assertDontSee('Listen live')->assertDontSee('Sam Lee');
    }
}
