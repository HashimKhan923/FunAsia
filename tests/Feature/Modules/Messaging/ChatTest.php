<?php

namespace Tests\Feature\Modules\Messaging;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Messaging\Actions\Chat;
use App\Modules\Messaging\Contracts\Inbox;
use App\Modules\Messaging\Enums\MessageType;
use App\Modules\Messaging\Enums\OfferStatus;
use App\Modules\Messaging\Livewire\InboxPage;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Notifications\NewMessage;
use App\Modules\Trust\Contracts\BlockList;
use App\Modules\Trust\Enums\ScamSignal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private Listing $listing;

    private User $seller;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->listing = Listing::factory()->live()->create(['price_cents' => 30000]);
        $this->seller = $this->listing->user;
        $this->buyer = User::factory()->create();
    }

    private function chat(): Chat
    {
        return app(Chat::class);
    }

    #[Test]
    public function a_buyer_messages_a_seller_from_the_ad_page(): void
    {
        $this->actingAs($this->buyer)
            ->post(route('messaging.contact', $this->listing->id), ['message' => 'Hi! Is this still available?'])
            ->assertRedirect();

        $conversation = Conversation::query()->sole();
        $this->assertSame([$this->buyer->id, $this->seller->id], [$conversation->buyer_id, $conversation->seller_id]);
        $this->assertSame('Hi! Is this still available?', $conversation->messages()->sole()->body);
        Notification::assertSentTo($this->seller, NewMessage::class);

        // Asking again reuses the same conversation.
        $this->actingAs($this->buyer)->post(route('messaging.contact', $this->listing->id), ['message' => 'Hello?']);
        $this->assertSame(1, Conversation::query()->count());
    }

    #[Test]
    public function you_cannot_message_your_own_ad_or_a_closed_one(): void
    {
        $this->expectException(ValidationException::class);
        $this->chat()->start($this->listing->id, $this->seller, 'Hi');
    }

    #[Test]
    public function closed_ads_take_no_new_chats(): void
    {
        $this->listing->forceFill(['status' => 'sold'])->save();

        $this->expectException(ValidationException::class);
        $this->chat()->start($this->listing->id, $this->buyer, 'Still there?');
    }

    #[Test]
    public function the_scam_shield_flags_risky_messages(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer);
        $message = $this->chat()->send($conversation, $this->seller, 'I am out of the country. Send a Zelle deposit first and I will mail the keys.');

        $this->assertContains(ScamSignal::PayBeforeViewing, $message->scamSignals());
        $this->assertContains(ScamSignal::Abroad, $message->scamSignals());
        $this->assertSame([], $this->chat()->send($conversation, $this->buyer, 'Sounds good, see you Saturday.')->scamSignals());
    }

    #[Test]
    public function emails_are_throttled_per_conversation(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer, 'First');
        $this->chat()->send($conversation->refresh(), $this->buyer, 'Second');
        $this->chat()->send($conversation->refresh(), $this->buyer, 'Third');

        Notification::assertSentToTimes($this->seller, NewMessage::class, 1);
    }

    #[Test]
    public function offers_can_be_accepted_by_the_seller_only(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer);
        $first = $this->chat()->offer($conversation, $this->buyer, 25000);
        $second = $this->chat()->offer($conversation->refresh(), $this->buyer, 27000);

        $this->assertSame(OfferStatus::Withdrawn, $first->refresh()->offer_status);

        try {
            $this->chat()->respond($second, $this->buyer, true);
            $this->fail('A buyer must not accept their own offer.');
        } catch (ValidationException) {
        }

        $this->chat()->respond($second, $this->seller, true);
        $this->assertSame(OfferStatus::Accepted, $second->refresh()->offer_status);
        $note = $conversation->messages()->where('type', MessageType::System)->sole();
        $this->assertStringContainsString('$270 accepted', (string) $note->body);
    }

    #[Test]
    public function sellers_cannot_make_offers(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer);

        $this->expectException(ValidationException::class);
        $this->chat()->offer($conversation, $this->seller, 10000);
    }

    #[Test]
    public function blocking_stops_the_conversation(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer, 'Hi');
        app(BlockList::class)->block($this->seller->id, $this->buyer->id);

        try {
            $this->chat()->send($conversation, $this->buyer, 'Hello?');
            $this->fail('Blocked people must not be able to message.');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $this->chat()->start(Listing::factory()->live()->create(['user_id' => $this->seller->id])->id, $this->buyer, 'Hi again');
    }

    #[Test]
    public function unread_counts_follow_reading(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer, 'Hi');
        $inbox = app(Inbox::class);

        $this->assertSame(1, $inbox->unreadCount($this->seller->id));
        $this->assertSame(0, $inbox->unreadCount($this->buyer->id));

        $this->travel(1)->seconds();
        $this->chat()->markRead($conversation, $this->seller);
        $this->assertSame(0, $inbox->unreadCount($this->seller->id));
    }

    #[Test]
    public function the_inbox_page_shows_the_thread_and_sends(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer, 'Is it available?');

        $this->actingAs($this->seller)->get(route('inbox', $conversation->id))->assertOk()->assertSee('Is it available?');

        Livewire::actingAs($this->seller)
            ->test(InboxPage::class, ['conversation' => $conversation])
            ->set('body', 'Yes, come by Saturday.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Yes, come by Saturday.');
    }

    #[Test]
    public function strangers_cannot_open_a_conversation(): void
    {
        $conversation = $this->chat()->start($this->listing->id, $this->buyer, 'Hi');

        $this->get(route('inbox'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get(route('inbox', $conversation->id))->assertNotFound();
    }
}
