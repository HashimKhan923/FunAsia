<?php

namespace App\Modules\Messaging\Livewire;

use App\Models\User;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Data\ListingSummary;
use App\Modules\Messaging\Actions\Chat;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Trust\Contracts\BlockList;
use App\Modules\Trust\Contracts\ReportInbox;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportSubject;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Unified inbox (master plan, section 5): conversation list beside the open thread.
 *
 * @property-read Collection<int, Conversation> $conversations
 * @property-read array<int, ListingSummary> $listings
 * @property-read array<int, User> $people
 * @property-read Conversation|null $active
 * @property-read Collection<int, Message> $thread
 * @property-read bool $blockedByMe
 * @property-read bool $blockedEitherWay
 */
#[Title('Inbox')]
class InboxPage extends Component
{
    public ?int $conversationId = null;

    public string $body = '';

    public string $offer = '';

    public string $reportReason = '';

    public function mount(?Conversation $conversation = null): void
    {
        if ($conversation !== null) {
            abort_unless($conversation->hasParticipant($this->userId()), 404);
            $this->conversationId = $conversation->id;
            app(Chat::class)->markRead($conversation, $this->user());
        }
    }

    // ---- Data ------------------------------------------------------------------

    /** @return Collection<int, Conversation> */
    #[Computed]
    public function conversations(): Collection
    {
        return Conversation::query()
            ->for($this->userId())
            ->whereNotNull('last_message_at')
            ->with('latestMessage')
            ->latest('last_message_at')
            ->limit(60)
            ->get();
    }

    /** @return array<int, ListingSummary> */
    #[Computed]
    public function listings(): array
    {
        $ids = $this->conversations->pluck('listing_id')->push($this->active?->listing_id)->filter()->unique()->values()->all();

        return app(ListingDirectory::class)->summaries(array_values(array_map('intval', $ids)));
    }

    /** @return array<int, User> */
    #[Computed]
    public function people(): array
    {
        $me = $this->userId();
        $ids = $this->conversations->map(fn (Conversation $c) => $c->otherPartyId($me));
        if ($this->active) {
            $ids->push($this->active->otherPartyId($me));
        }

        return User::query()->whereIn('id', $ids->unique()->all())->get()->keyBy('id')->all();
    }

    #[Computed]
    public function active(): ?Conversation
    {
        $conversation = $this->conversationId ? Conversation::query()->find($this->conversationId) : null;

        return $conversation?->hasParticipant($this->userId()) ? $conversation : null;
    }

    /** @return Collection<int, Message> */
    #[Computed]
    public function thread(): Collection
    {
        if ($this->active === null) {
            return new Collection;
        }

        return $this->active->messages()->reorder('id', 'desc')->limit(150)->get()->reverse()->values();
    }

    #[Computed]
    public function blockedByMe(): bool
    {
        return $this->active !== null && app(BlockList::class)->hasBlocked($this->userId(), $this->active->otherPartyId($this->userId()));
    }

    #[Computed]
    public function blockedEitherWay(): bool
    {
        return $this->active !== null && app(BlockList::class)->between($this->active->buyer_id, $this->active->seller_id);
    }

    // ---- Actions ---------------------------------------------------------------

    /** Polled while the thread is visible: picks up new messages and marks them read. */
    public function refreshThread(): void
    {
        if ($this->active !== null) {
            app(Chat::class)->markRead($this->active, $this->user());
        }
        unset($this->conversations, $this->thread);
    }

    public function send(Chat $chat): void
    {
        $this->validate(['body' => ['required', 'string', 'max:'.Chat::MAX_LENGTH]]);
        abort_if($this->active === null, 404);

        $chat->send($this->active, $this->user(), $this->body);
        $this->reset('body');
        unset($this->thread, $this->conversations);
        $this->dispatch('message-sent');
    }

    public function quickReply(string $text, Chat $chat): void
    {
        $this->body = mb_substr($text, 0, 200);
        $this->send($chat);
    }

    public function makeOffer(Chat $chat): void
    {
        $this->validate(['offer' => ['required', 'numeric', 'min:1', 'max:10000000']], [], ['offer' => __('offer')]);
        abort_if($this->active === null, 404);

        $chat->offer($this->active, $this->user(), (int) round((float) $this->offer * 100));
        $this->reset('offer');
        unset($this->thread, $this->conversations);
        $this->dispatch('message-sent');
    }

    public function respond(int $messageId, bool $accept, Chat $chat): void
    {
        abort_if($this->active === null, 404);
        $offer = $this->active->messages()->whereKey($messageId)->firstOrFail();

        $chat->respond($offer, $this->user(), $accept);
        unset($this->thread, $this->conversations);
        if ($accept) {
            $this->dispatch('offer-accepted');
        }
    }

    public function toggleBlock(BlockList $blocks): void
    {
        abort_if($this->active === null, 404);
        $other = $this->active->otherPartyId($this->userId());

        $this->blockedByMe ? $blocks->unblock($this->userId(), $other) : $blocks->block($this->userId(), $other);
        unset($this->blockedByMe, $this->blockedEitherWay);
    }

    /** Reports the other person, attaching their latest message as context. */
    public function report(ReportInbox $reports): void
    {
        $this->validate(['reportReason' => ['required', Rule::enum(ReportReason::class)]], [], ['reportReason' => __('reason')]);
        abort_if($this->active === null, 404);

        $other = $this->active->otherPartyId($this->userId());
        $theirLatest = $this->active->messages()->where('sender_id', $other)->reorder('id', 'desc')->first();

        $reports->file(
            $this->userId(),
            $theirLatest ? ReportSubject::Message : ReportSubject::User,
            $theirLatest->id ?? $other,
            $other,
            ReportReason::from($this->reportReason),
            $theirLatest ? mb_substr((string) $theirLatest->body, 0, 500) : null,
        );

        $this->reset('reportReason');
        $this->dispatch('reported');
    }

    public function render(): View
    {
        return view('messaging::inbox');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function userId(): int
    {
        return $this->user()->id;
    }
}
