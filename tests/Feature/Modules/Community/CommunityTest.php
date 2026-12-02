<?php

namespace Tests\Feature\Modules\Community;

use App\Models\User;
use App\Modules\Community\Database\Seeders\FestivalSeeder;
use App\Modules\Community\Livewire\EventRsvp;
use App\Modules\Community\Models\Answer;
use App\Modules\Community\Models\EventRsvp as Rsvp;
use App\Modules\Community\Models\Festival;
use App\Modules\Community\Models\Question;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Trust\Enums\ReportSubject;
use App\Modules\Trust\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $slug, string $region = 'TX'): City
    {
        return City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->firstOrFail();
    }

    private function event(string $title, string $startsAt, ?string $endsAt = null, string $citySlug = 'plano', string $region = 'TX'): Listing
    {
        $listing = app(CreateListing::class)->handle(new NewListingData(
            userId: User::factory()->create()->id,
            categoryId: app(CategorySchema::class)->categoryByPath('events/festivals')->id,
            cityId: $this->city($citySlug, $region)->id,
            title: $title,
            description: 'A community celebration for everyone, all are welcome.',
            details: array_filter(['starts_at' => $startsAt, 'ends_at' => $endsAt]),
        ));
        $listing->forceFill(['status' => ListingStatus::Live, 'published_at' => now()])->save();

        return $listing;
    }

    #[Test]
    public function the_events_page_shows_upcoming_events_near_the_visitor(): void
    {
        $this->event('Summer Mela', now()->addDays(5)->toDateString());
        $this->event('Eid Bazaar', now()->addDays(2)->toDateString());
        $this->event('Ongoing Fair', now()->subDay()->toDateString(), now()->addDay()->toDateString());
        $this->event('Last Year Mela', now()->subMonth()->toDateString());
        $this->event('Toronto Cricket Final', now()->addDays(3)->toDateString(), null, 'toronto', 'ON');

        $response = $this->withSession([SessionVisitorLocation::COOKIE => $this->city('plano')->id.':25'])->get('/events')->assertOk();

        $response->assertSeeInOrder(['Ongoing Fair', 'Eid Bazaar', 'Summer Mela'])
            ->assertDontSee('Last Year Mela')
            ->assertDontSee('Toronto Cricket Final');
    }

    #[Test]
    public function members_can_rsvp_to_an_event(): void
    {
        $listing = $this->event('Iftar Dinner', now()->addWeek()->toDateString());
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(EventRsvp::class, ['listingId' => $listing->id])
            ->call('respond', 'going')
            ->set('guests', 2)
            ->assertSee('3 going');

        $this->assertSame(2, Rsvp::query()->where('user_id', $user->id)->value('guests'));

        // Tapping again undoes it.
        Livewire::actingAs($user)->test(EventRsvp::class, ['listingId' => $listing->id])->call('respond', 'going');
        $this->assertFalse(Rsvp::query()->where('user_id', $user->id)->exists());

        // The ad page shows the RSVP box.
        $this->get(app(ListingDirectory::class)->summary($listing->id)->url ?? '')->assertOk()->assertSee('Are you going?');
    }

    #[Test]
    public function guests_are_sent_to_log_in_to_rsvp(): void
    {
        $listing = $this->event('Mehndi Night', now()->addWeek()->toDateString());

        Livewire::test(EventRsvp::class, ['listingId' => $listing->id])->call('respond', 'going')->assertRedirect(route('login'));
    }

    #[Test]
    public function the_holiday_calendar_covers_both_countries_without_religious_days(): void
    {
        $this->seed(FestivalSeeder::class);
        Festival::query()->create(['name' => 'Test Day', 'starts_on' => now()->addDay()->toDateString(), 'communities' => ['ca']]);

        foreach (array_keys(Festival::COUNTRIES) as $country) {
            $this->assertTrue(Festival::query()->upcoming()->inCountry($country)->exists(), "No upcoming holiday for {$country}");
        }

        // No religious content at all.
        foreach (['Eid', 'Ramadan', 'Diwali', 'Christmas', 'Easter', 'Good Friday', 'Vesak', 'Holi'] as $religious) {
            $this->assertFalse(Festival::query()->where('name', 'like', "%{$religious}%")->exists(), "{$religious} is listed");
        }

        $this->get('/holidays?country=ca')->assertOk()->assertSee('Test Day');
        $this->get('/holidays?country=us')->assertOk()->assertDontSee('Test Day');

        // The home page mentions a holiday that is near.
        $this->get('/')->assertOk()->assertSee('Test Day is coming');
    }

    #[Test]
    public function members_can_ask_answer_vote_and_accept(): void
    {
        $asker = User::factory()->create();
        $helper = User::factory()->create();
        $voter = User::factory()->create();

        $this->actingAs($asker)->post('/ask', [
            'topic' => 'immigration',
            'title' => 'How long does a PR card renewal take?',
            'body' => 'Applied in Brampton last month.',
        ])->assertRedirect();
        $question = Question::query()->firstOrFail();

        $this->actingAs($helper)->post(route('ask.answer.store', $question), ['body' => 'About 45 days for me.'])->assertRedirect();
        $answer = Answer::query()->firstOrFail();
        $this->assertSame(1, $question->fresh()?->answers_count);

        $this->actingAs($voter)->post(route('ask.helpful', $answer))->assertRedirect();
        $this->assertSame(1, $answer->fresh()?->helpful_count);
        $this->actingAs($voter)->post(route('ask.helpful', $answer)); // toggle off
        $this->assertSame(0, $answer->fresh()?->helpful_count);

        $this->actingAs($helper)->post(route('ask.helpful', $answer))->assertStatus(422); // own answer

        $this->actingAs($voter)->post(route('ask.accept', $answer))->assertForbidden();
        $this->actingAs($asker)->post(route('ask.accept', $answer))->assertRedirect();
        $this->assertSame($answer->id, $question->fresh()?->accepted_answer_id);

        $this->get($question->url())->assertOk()->assertSee('About 45 days for me.')->assertSee('Solved it');
        $this->get('/ask?topic=immigration')->assertOk()->assertSee('PR card renewal');
        $this->get('/ask?topic=housing')->assertOk()->assertDontSee('PR card renewal');
    }

    #[Test]
    public function q_and_a_posts_can_be_reported(): void
    {
        $question = Question::query()->create([
            'user_id' => User::factory()->create()->id, 'topic' => 'general', 'title' => 'Spammy question here', 'slug' => 'spammy',
        ]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post(route('ask.report', $question), ['reason' => 'spam'])->assertRedirect();

        $report = Report::query()->firstOrFail();
        $this->assertSame(ReportSubject::Question, $report->subject_type);

        $this->actingAs(User::factory()->create()->assignRole(User::ROLE_MODERATOR))->get('/admin/reports')->assertOk()->assertSee('Question #'.$question->id);
    }

    #[Test]
    public function hidden_questions_are_not_shown(): void
    {
        $question = Question::query()->create([
            'user_id' => User::factory()->create()->id, 'topic' => 'general', 'title' => 'Hidden question title', 'slug' => 'hidden', 'is_hidden' => true,
        ]);

        $this->get($question->url())->assertNotFound();
        $this->get('/ask')->assertDontSee('Hidden question title');
    }
}
