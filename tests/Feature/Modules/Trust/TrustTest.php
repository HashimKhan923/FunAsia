<?php

namespace Tests\Feature\Modules\Trust;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Trust\Actions\VerifyPhone;
use App\Modules\Trust\Contracts\SmsSender;
use App\Modules\Trust\Enums\ReportStatus;
use App\Modules\Trust\Filament\Resources\ReportResource\Pages\ListReports;
use App\Modules\Trust\Livewire\PhoneSettings;
use App\Modules\Trust\Models\Report;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrustTest extends TestCase
{
    use RefreshDatabase;

    /** Captures SMS instead of sending them. */
    private function fakeSms(): object
    {
        $fake = new class implements SmsSender
        {
            /** @var list<array{string, string}> */
            public array $sent = [];

            public function send(string $to, string $message): void
            {
                $this->sent[] = [$to, $message];
            }

            public function lastCode(): string
            {
                preg_match('/\b(\d{6})\b/', end($this->sent)[1] ?? '', $m);

                return $m[1] ?? '';
            }
        };
        $this->app->instance(SmsSender::class, $fake);

        return $fake;
    }

    #[Test]
    public function phone_numbers_are_normalised_to_north_american_format(): void
    {
        $this->assertSame('+12145550147', VerifyPhone::normalise('(214) 555-0147'));
        $this->assertSame('+14165550147', VerifyPhone::normalise('+1 416.555.0147'));
        $this->assertNull(VerifyPhone::normalise('+44 20 7946 0958'));
        $this->assertNull(VerifyPhone::normalise('123'));
    }

    #[Test]
    public function a_user_verifies_their_phone_with_an_sms_code(): void
    {
        $sms = $this->fakeSms();
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(PhoneSettings::class)
            ->set('phone', '(214) 555-0147')
            ->call('sendCode')
            ->assertHasNoErrors()
            ->assertSet('pendingPhone', '+12145550147')
            ->set('code', '000000')
            ->call('confirm')
            ->assertHasErrors('code')
            ->set('code', $sms->lastCode())
            ->call('confirm')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('+12145550147', $user->phone);
        $this->assertNotNull($user->phone_verified_at);
    }

    #[Test]
    public function codes_expire_and_requests_are_rate_limited(): void
    {
        $sms = $this->fakeSms();
        $user = User::factory()->create();
        $verify = app(VerifyPhone::class);

        $verify->sendCode($user, '2145550147');
        $code = $sms->lastCode();
        $this->travel(11)->minutes();

        $this->assertThrows(fn () => $verify->confirm($user, $code), ValidationException::class);

        // At most 3 codes per 10 minutes; the 4th is refused.
        $verify->sendCode($user, '2145550147');
        $verify->sendCode($user, '2145550147');
        $verify->sendCode($user, '2145550147');
        $this->assertThrows(fn () => $verify->sendCode($user, '2145550147'), ValidationException::class);
    }

    #[Test]
    public function users_report_an_ad_and_it_reaches_the_queue(): void
    {
        $listing = Listing::factory()->live()->create();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)
            ->post(route('reports.listing', $listing->id), ['reason' => 'scam', 'details' => 'Asked for a Zelle deposit.'])
            ->assertSessionHas('status');

        $report = Report::query()->sole();
        $this->assertSame(ReportStatus::Open, $report->status);
        $this->assertSame($listing->user_id, $report->subject_user_id);

        // Owners cannot report themselves.
        $this->actingAs($listing->user)->post(route('reports.listing', $listing->id), ['reason' => 'spam'])->assertStatus(422);
    }

    #[Test]
    public function a_moderator_takes_down_a_reported_ad(): void
    {
        Notification::fake();
        Filament::setCurrentPanel('admin');
        $listing = Listing::factory()->live()->create();
        foreach (User::factory()->count(2)->create() as $reporter) {
            $this->actingAs($reporter)->post(route('reports.listing', $listing->id), ['reason' => 'scam']);
        }
        $moderator = User::factory()->create()->assignRole(User::ROLE_MODERATOR);

        Livewire::actingAs($moderator)
            ->test(ListReports::class)
            ->assertCanSeeTableRecords(Report::all())
            ->callTableAction('takeDown', Report::query()->first(), data: ['note' => 'Confirmed scam.'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(ListingStatus::Removed, $listing->refresh()->status);
        $this->assertSame(0, Report::query()->where('status', ReportStatus::Open)->count());
    }

    #[Test]
    public function regular_users_cannot_see_reports(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/reports')->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole(User::ROLE_MODERATOR))->get('/admin/reports')->assertOk();
    }
}
