<?php

namespace Tests\Feature\Launch;

use App\Models\User;
use App\Modules\Geo\Models\City;
use App\Modules\Legal\Livewire\PrivacySettings;
use App\Modules\Legal\Models\CopyrightNotice;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\HighVolumeSeller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Support\Privacy\PersonalData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegalTest extends TestCase
{
    use RefreshDatabase;

    private function goods(User $owner, string $condition = 'new'): Listing
    {
        return app(CreateListing::class)->handle(new NewListingData(
            userId: $owner->id,
            categoryId: app(CategorySchema::class)->categoryByPath('for-sale/furniture')->id,
            cityId: City::query()->where('slug', 'plano')->value('id'),
            title: 'Brand new sofa set',
            description: 'Still in the box, never used. Pickup in Plano.',
            details: ['condition' => $condition],
            priceCents: 50000,
        ));
    }

    #[Test]
    public function the_legal_pages_are_public_and_linked_from_every_page(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms of use')->assertSee('18 or older');
        $this->get('/privacy')->assertOk()->assertSee('We do not sell your personal information')->assertSee('fa_locale');
        $this->get('/community-guidelines')->assertOk()->assertSee('No discrimination');
        $this->get('/copyright')->assertOk()->assertSee('Send a copyright notice')->assertSee('512(c)(3)');

        $this->get('/')->assertSee(route('legal.terms'))->assertSee(route('legal.privacy'));
        $this->get('/register')->assertSee('By creating an account you agree', false);
    }

    #[Test]
    public function a_copyright_notice_needs_every_dmca_element(): void
    {
        $notice = [
            'name' => 'Ayesha Khan', 'email' => 'ayesha@example.test', 'address' => '1 Main St, Plano, TX',
            'work' => 'My photograph of a carved wooden table.', 'urls' => 'http://localhost/dallas/for-sale/furniture/table-12',
            'signature' => 'Ayesha Khan',
        ];

        $this->from('/copyright')->post('/copyright', $notice)->assertSessionHasErrors(['good_faith', 'accurate']);
        $this->assertSame(0, CopyrightNotice::query()->count());

        $this->from('/copyright')->post('/copyright', [...$notice, 'good_faith' => '1', 'accurate' => '1'])->assertRedirect('/copyright');
        $this->assertSame(['http://localhost/dallas/for-sale/furniture/table-12'], CopyrightNotice::query()->firstOrFail()->urlList());
    }

    #[Test]
    public function members_can_download_their_data_without_other_peoples_messages(): void
    {
        $me = User::factory()->create(['name' => 'Bilal']);
        $other = User::factory()->create();
        $listing = $this->goods($other, 'good');
        $listing->forceFill(['status' => ListingStatus::Live])->save();
        $this->goods($me, 'good');

        $conversation = DB::table('conversations')->insertGetId(['listing_id' => $listing->id, 'buyer_id' => $me->id, 'seller_id' => $other->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('messages')->insert([
            ['conversation_id' => $conversation, 'sender_id' => $me->id, 'type' => 'text', 'body' => 'Is it still available?', 'created_at' => now()],
            ['conversation_id' => $conversation, 'sender_id' => $other->id, 'type' => 'text', 'body' => 'Private reply from seller', 'created_at' => now()],
        ]);

        $export = PersonalData::export($me);
        $this->assertSame('Bilal', $export['account']['name']);
        $this->assertCount(1, $export['ads']);
        $this->assertSame(['Is it still available?'], array_column($export['messages_sent'], 'body'));
        $this->assertArrayHasKey('community', $export);
        $this->assertArrayHasKey('purchases', $export);
        $this->assertStringNotContainsString('Private reply from seller', (string) json_encode($export));

        Livewire::actingAs($me)->test(PrivacySettings::class)->call('download')->assertFileDownloaded();
        $this->actingAs($me)->get('/settings/privacy')->assertOk()->assertSee('Download my data');
    }

    #[Test]
    public function marketing_email_needs_express_opt_in(): void
    {
        $user = User::factory()->create();
        $this->assertNull($user->marketing_opt_in_at);

        Livewire::actingAs($user)->test(PrivacySettings::class)->set('marketing', true);
        $this->assertNotNull($user->fresh()?->marketing_opt_in_at);

        Livewire::actingAs($user)->test(PrivacySettings::class)->set('marketing', false);
        $this->assertNull($user->fresh()?->marketing_opt_in_at);
    }

    #[Test]
    public function high_volume_sellers_are_flagged_and_must_be_verified_to_sell_more_new_goods(): void
    {
        config(['funasia.listings.high_volume_threshold' => 3]);
        $seller = User::factory()->create();
        foreach (range(1, 3) as $_) {
            $listing = $this->goods($seller);
            DB::table('listing_status_changes')->insert(['listing_id' => $listing->id, 'from_status' => 'live', 'to_status' => 'sold', 'created_at' => now()->subMonth()]);
        }

        $this->artisan('sellers:check-volume')->assertSuccessful();
        $this->assertTrue(HighVolumeSeller::mustVerify($seller->id));

        $this->expectException(ValidationException::class);
        try {
            $this->goods($seller);
        } finally {
            // Used goods are not covered, and verification lifts the block.
            $this->goods($seller, 'good');
            HighVolumeSeller::query()->where('user_id', $seller->id)->update(['verified_at' => now()]);
            $this->goods($seller);
        }
    }
}
