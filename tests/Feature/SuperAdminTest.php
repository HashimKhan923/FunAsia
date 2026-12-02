<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettingsPage;
use App\Filament\Resources\MemberResource\Pages\ListMembers;
use App\Models\StaffActivity;
use App\Models\User;
use App\Modules\Billing\Filament\Resources\PurchaseResource\Pages\ListPurchases;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Filament\Resources\ListingResource\Pages\ListListings;
use App\Modules\Listings\Models\Listing;
use App\Support\Settings\SiteSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Super admin: role levels, members (suspend, ban, roles), payments and refunds, site settings, activity log. */
class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    private function staff(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    #[Test]
    public function each_role_sees_only_its_own_screens(): void
    {
        $moderation = ['/admin/listings', '/admin/reports'];
        $money = ['/admin/purchases', '/admin/members', '/admin/placements', '/admin/promo-codes'];
        $super = ['/admin/site-settings', '/admin/staff-activities'];

        $moderator = $this->staff(User::ROLE_MODERATOR);
        foreach ($moderation as $url) {
            $this->actingAs($moderator)->get($url)->assertOk();
        }
        foreach ([...$money, ...$super] as $url) {
            $this->actingAs($moderator)->get($url)->assertForbidden();
        }

        $admin = $this->staff(User::ROLE_ADMIN);
        foreach ([...$moderation, ...$money] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach ($super as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }

        $superAdmin = $this->staff(User::ROLE_SUPER_ADMIN);
        foreach ([...$moderation, ...$money, ...$super] as $url) {
            $this->actingAs($superAdmin)->get($url)->assertOk();
        }

        // Members never get in.
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    #[Test]
    public function a_suspended_member_is_signed_out_with_the_reason(): void
    {
        $member = User::factory()->create();
        $this->actingAs($this->staff(User::ROLE_ADMIN));
        Livewire::test(ListMembers::class)->callTableAction('suspend', $member, data: ['days' => 7, 'reason' => 'Spamming the Q&A'])->assertHasNoTableActionErrors();

        $member->refresh();
        $this->assertTrue($member->isSuspended());
        $this->assertSame('Spamming the Q&A', $member->moderation_note);
        $this->assertTrue(StaffActivity::query()->where(['action' => 'suspended', 'subject_id' => $member->id])->exists());

        $this->actingAs($member)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertSee('This account is suspended until');
    }

    #[Test]
    public function a_ban_closes_the_account_and_takes_the_ads_down(): void
    {
        $member = User::factory()->create();
        $live = Listing::factory()->live()->create(['user_id' => $member->id]);
        $this->actingAs($this->staff(User::ROLE_ADMIN));

        Livewire::test(ListMembers::class)->callTableAction('ban', $member, data: ['reason' => 'Repeated scams', 'take_down' => true])->assertHasNoTableActionErrors();

        $this->assertTrue($member->fresh()?->isBanned());
        $this->assertSame(ListingStatus::Removed, $live->fresh()?->status);
        $this->actingAs($member->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('This account has been closed');
    }

    #[Test]
    public function admins_cannot_act_on_staff_and_only_super_admins_change_roles(): void
    {
        $otherAdmin = $this->staff(User::ROLE_ADMIN);
        $member = User::factory()->create();

        $this->actingAs($this->staff(User::ROLE_ADMIN));
        Livewire::test(ListMembers::class)
            ->assertTableActionHidden('suspend', $otherAdmin)
            ->assertTableActionHidden('role', $member);

        $this->actingAs($super = $this->staff(User::ROLE_SUPER_ADMIN));
        Livewire::test(ListMembers::class)
            ->assertTableActionHidden('role', $super) // not on yourself
            ->callTableAction('role', $member, data: ['role' => User::ROLE_MODERATOR])->assertHasNoTableActionErrors();
        $this->assertTrue($member->fresh()?->hasRole(User::ROLE_MODERATOR));
        $this->assertTrue(StaffActivity::query()->where('action', 'role')->exists());
    }

    #[Test]
    public function super_admins_refund_payments_and_it_is_logged(): void
    {
        $member = User::factory()->create();
        $purchase = Purchase::query()->create([
            'user_id' => $member->id, 'kind' => 'pack', 'product' => 'bump_pack', 'subject_type' => 'user', 'subject_id' => $member->id,
            'subject_label' => $member->name, 'amount_cents' => 699, 'currency' => 'USD', 'provider' => 'test', 'status' => Purchase::PAID, 'paid_at' => now(),
        ]);

        // Admins see payments but cannot refund.
        $this->actingAs($this->staff(User::ROLE_ADMIN));
        Livewire::test(ListPurchases::class)->assertCanSeeTableRecords([$purchase])->assertTableActionHidden('refund', $purchase);

        $this->actingAs($this->staff(User::ROLE_SUPER_ADMIN));
        Livewire::test(ListPurchases::class)->callTableAction('refund', $purchase, data: ['reason' => 'Bought twice by mistake'])->assertHasNoTableActionErrors();

        $purchase->refresh();
        $this->assertSame(Purchase::REFUNDED, $purchase->status);
        $this->assertSame('Bought twice by mistake', $purchase->refund_reason);
        $this->assertTrue(StaffActivity::query()->where(['action' => 'refunded', 'subject_id' => $purchase->id])->exists());
    }

    #[Test]
    public function site_settings_change_limits_and_prices_and_reset_to_defaults(): void
    {
        $this->actingAs($this->staff(User::ROLE_SUPER_ADMIN));

        Livewire::test(SiteSettingsPage::class)
            ->fillForm([
                SiteSettingsPage::field('funasia.listings.free_live_ads') => 8,
                SiteSettingsPage::field('funasia.billing.boosts.bump.price.USD') => 2.49,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(8, config('funasia.listings.free_live_ads'));
        $this->assertSame(249, config('funasia.billing.boosts.bump.price.USD'));
        $this->assertSame(2, DB::table('site_settings')->count());
        $this->assertTrue(StaffActivity::query()->where('action', 'settings')->exists());

        // Applied on the next request too (fresh boot from the saved rows).
        config(['funasia.listings.free_live_ads' => 5]);
        SiteSettings::apply();
        $this->assertSame(8, config('funasia.listings.free_live_ads'));

        // Setting a value back to the default removes the override.
        Livewire::test(SiteSettingsPage::class)
            ->fillForm([SiteSettingsPage::field('funasia.listings.free_live_ads') => 5])
            ->call('save');
        $this->assertFalse(DB::table('site_settings')->where('key', 'funasia.listings.free_live_ads')->exists());
    }

    #[Test]
    public function staff_edits_in_the_panel_land_in_the_activity_log(): void
    {
        $listing = Listing::factory()->create(['status' => ListingStatus::Pending]);
        $moderator = $this->staff(User::ROLE_MODERATOR);
        $this->actingAs($moderator);

        Livewire::test(ListListings::class)
            ->callTableAction('approve', $listing);

        $entry = StaffActivity::query()->where(['subject_type' => 'Listing', 'subject_id' => $listing->id])->first();
        $this->assertNotNull($entry);
        $this->assertSame($moderator->id, $entry->user_id);
        $this->assertContains('status', $entry->fields ?? []);

        // The log is for super admins only.
        $this->get('/admin/staff-activities')->assertForbidden();
        $this->actingAs($this->staff(User::ROLE_SUPER_ADMIN))->get('/admin/staff-activities')->assertOk()->assertSee('Listing #'.$listing->id);
    }
}
