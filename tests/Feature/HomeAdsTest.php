<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages\ListPlacements;
use App\Modules\Sponsors\Models\Placement;
use Database\Seeders\DemoAdsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Home page banner ads (dynamic, managed in /admin → Placements) and the slimmer header. */
class HomeAdsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_demo_ads_fill_every_home_slot(): void
    {
        Storage::fake('public');
        $this->seed(DemoAdsSeeder::class);
        $this->seed(DemoAdsSeeder::class); // running again does not duplicate

        $this->assertSame(8, Placement::query()->count());
        foreach (['home_banner', 'home_middle', 'home_bottom'] as $slot) {
            $this->assertTrue(Placement::query()->where('slot', $slot)->exists(), "{$slot} is empty");
        }
        Storage::disk('public')->assertExists('placements/house/banner-advertise.jpg');

        $this->get('/')->assertOk()
            ->assertSee('Advertise on FunAsia')          // top banner
            ->assertSee('Sell tickets for your event')    // middle tiles
            ->assertSee('List your business free');       // bottom banner
    }

    #[Test]
    public function ads_staff_add_pause_and_delete_show_up_on_the_home_page(): void
    {
        $ad = Placement::query()->create([
            'slot' => 'home_banner', 'kind' => 'ad', 'advertiser' => 'Maple Dental', 'headline' => 'Free checkup for new patients',
            'url' => 'https://maple.example', 'starts_on' => now()->toDateString(), 'weight' => 1, 'is_active' => true,
        ]);
        $this->get('/')->assertSee('Free checkup for new patients');

        $ad->update(['is_active' => false]);
        $this->get('/')->assertDontSee('Free checkup for new patients');

        $ad->update(['is_active' => true, 'ends_on' => now()->subDay()->toDateString(), 'starts_on' => now()->subDays(5)->toDateString()]);
        $this->get('/')->assertDontSee('Free checkup for new patients'); // ended

        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        Livewire::actingAs($admin)->test(ListPlacements::class)->callTableAction('delete', $ad);
        $this->assertModelMissing($ad);
    }

    #[Test]
    public function search_lives_only_in_the_home_hero(): void
    {
        $this->get('/')->assertOk()->assertSee('role="search"', false);
        $this->get('/news')->assertOk()->assertDontSee('role="search"', false);
        $this->get('/businesses')->assertOk()->assertDontSee('placeholder="Search jobs', false);
    }

    #[Test]
    public function the_hero_shows_five_banners_with_one_search_box(): void
    {
        $html = (string) $this->get('/')->assertOk()->assertSee('heroSlider(5)', false)
            ->assertSee('See jobs')->assertSee('See homes')->assertSee('Sell something')->assertSee('Open the directory')->getContent();

        $this->assertSame(5, substr_count($html, 'aria-roledescription="slide"'));
        $this->assertSame(1, substr_count($html, 'role="search"'));
        $this->assertSame(1, substr_count($html, '<h1'));
    }
}
