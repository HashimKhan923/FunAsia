<?php

namespace App\Modules\Messaging\Actions;

use App\Models\User;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Messaging\Enums\MessageType;
use App\Modules\Messaging\Enums\OfferStatus;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Notifications\NewMessage;
use App\Modules\Trust\Contracts\BlockList;
use App\Modules\Trust\Enums\ScamSignal;
use App\Modules\Trust\Support\ScamPatterns;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * Everything that changes a chat (master plan, section 5: live chat with offer cards,
 * block and report, scam shield).
 */
class Chat
{
    public const MAX_LENGTH = 2000;

    /** One email per conversation per this many minutes, however many messages arrive. */
    public const NOTIFY_EVERY_MINUTES = 30;

    public function __construct(
        private readonly ListingDirectory $listings,
        private readonly BlockList $blocks,
    ) {}

    /**
     * Opens (or reopens) the buyer's conversation about an ad, optionally with a first message.
     *
     * @throws ValidationException
     */
    public function start(int $listingId, User $buyer, ?string $firstMessage = null): Conversation
    {
        $listing = $this->listings->summary($listingId);

        if ($listing === null || ! $listing->isLive) {
            throw ValidationException::withMessages(['message' => __('This ad is no longer available.')]);
        }
        if ($listing->ownerId === $buyer->id) {
            throw ValidationException::withMessages(['message' => __('This is your own ad.')]);
        }
        if ($this->blocks->between($buyer->id, $listing->ownerId)) {
            throw ValidationException::withMessages(['message' => __('You cannot message this person.')]);
        }

        $conversation = Conversation::query()->firstWhere(['listing_id' => $listingId, 'buyer_id' => $buyer->id]);

        if ($conversation === null) {
            $this->throttle("chat-start:{$buyer->id}", 20, 86400, __('You have started a lot of chats today. Please try again tomorrow.'));
            $conversation = Conversation::query()->create([
                'listing_id' => $listingId,
                'buyer_id' => $buyer->id,
                'seller_id' => $listing->ownerId,
            ]);
        }

        if ($firstMessage !== null && trim($firstMessage) !== '') {
            $this->send($conversation, $buyer, $firstMessage);
        }

        return $conversation;
    }

    /**
     * @throws ValidationException
     */
    public function send(Conversation $conversation, User $sender, string $body): Message
    {
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('Write a message first.')]);
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw ValidationException::withMessages(['body' => __('Messages can be up to :max characters.', ['max' => self::MAX_LENGTH])]);
        }

        $this->guard($conversation, $sender);
        $this->throttle("chat-send:{$sender->id}", 30, 60, __('You are sending messages too fast. Wait a moment.'));

        return $this->post($conversation, $sender, [
            'type' => MessageType::Text,
            'body' => $body,
            // Scam shield: warnings are shown to the person receiving the message.
            'warnings' => array_map(fn (ScamSignal $s) => $s->value, ScamPatterns::detect($body)) ?: null,
        ]);
    }

    /**
     * The buyer offers a price. A new offer replaces their earlier pending one.
     *
     * @throws ValidationException
     */
    public function offer(Conversation $conversation, User $buyer, int $amountCents): Message
    {
        $this->guard($conversation, $buyer);

        if ($conversation->isSeller($buyer->id)) {
            throw ValidationException::withMessages(['offer' => __('Only the buyer can make an offer.')]);
        }
        if ($amountCents < 100 || $amountCents > 10_000_000_00) {
            throw ValidationException::withMessages(['offer' => __('Enter an offer between $1 and $10,000,000.')]);
        }

        $listing = $this->listings->summary($conversation->listing_id);
        if ($listing === null || ! $listing->isLive) {
            throw ValidationException::withMessages(['offer' => __('This ad is no longer available.')]);
        }

        $this->throttle("chat-send:{$buyer->id}", 30, 60, __('You are sending messages too fast. Wait a moment.'));

        return DB::transaction(function () use ($conversation, $buyer, $amountCents) {
            $conversation->messages()
                ->where('type', MessageType::Offer)
                ->where('offer_status', OfferStatus::Pending)
                ->update(['offer_status' => OfferStatus::Withdrawn]);

            return $this->post($conversation, $buyer, [
                'type' => MessageType::Offer,
                'offer_cents' => $amountCents,
                'offer_status' => OfferStatus::Pending,
            ]);
        });
    }

    /**
     * The seller accepts or declines a pending offer.
     *
     * @throws ValidationException
     */
    public function respond(Message $offer, User $seller, bool $accept): Message
    {
        $conversation = $offer->conversation;
        $this->guard($conversation, $seller);

        if (! $conversation->isSeller($seller->id) || $offer->type !== MessageType::Offer || $offer->offer_status !== OfferStatus::Pending) {
            throw ValidationException::withMessages(['offer' => __('This offer can no longer be answered.')]);
        }

        $offer->update(['offer_status' => $accept ? OfferStatus::Accepted : OfferStatus::Declined]);

        $dollars = ($offer->offer_cents ?? 0) / 100;
        $amount = Number::currency($dollars, in: $this->listings->summary($conversation->listing_id)->currency ?? 'USD', precision: fmod($dollars, 1.0) === 0.0 ? 0 : 2);

        $this->post($conversation, null, [
            'type' => MessageType::System,
            'body' => $accept
                ? __('Offer of :amount accepted. Agree on a safe, public place to meet.', ['amount' => $amount])
                : __('Offer of :amount declined.', ['amount' => $amount]),
        ], notifyUserId: $conversation->buyer_id);

        return $offer->refresh();
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        if (! $conversation->hasParticipant($user->id)) {
            return;
        }

        $conversation->forceFill([$conversation->isSeller($user->id) ? 'seller_read_at' : 'buyer_read_at' => now()])->save();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function post(Conversation $conversation, ?User $sender, array $attributes, ?int $notifyUserId = null): Message
    {
        $message = $conversation->messages()->create([...$attributes, 'sender_id' => $sender?->id]);

        $updates = ['last_message_at' => $message->created_at];
        if ($sender !== null) {
            // Sending counts as reading everything before it.
            $updates[$conversation->isSeller($sender->id) ? 'seller_read_at' : 'buyer_read_at'] = $message->created_at;
        }
        $conversation->forceFill($updates)->save();

        $recipientId = $notifyUserId ?? ($sender !== null ? $conversation->otherPartyId($sender->id) : null);
        if ($recipientId !== null) {
            $this->notify($conversation, $recipientId, $message);
        }

        return $message;
    }

    private function notify(Conversation $conversation, int $recipientId, Message $message): void
    {
        $column = $conversation->isSeller($recipientId) ? 'seller_notified_at' : 'buyer_notified_at';
        $lastNotified = $conversation->{$column};

        if ($lastNotified !== null && $lastNotified->gt(now()->subMinutes(self::NOTIFY_EVERY_MINUTES))) {
            return;
        }

        $recipient = User::query()->find($recipientId);
        if ($recipient === null) {
            return;
        }

        $listing = $this->listings->summary($conversation->listing_id);
        $recipient->notify(new NewMessage($conversation->id, $listing->title ?? __('your ad'), $message->type === MessageType::Offer));
        $conversation->forceFill([$column => now()])->save();
    }

    /**
     * @throws ValidationException
     */
    private function guard(Conversation $conversation, User $user): void
    {
        if (! $conversation->hasParticipant($user->id)) {
            throw ValidationException::withMessages(['body' => __('You are not part of this conversation.')]);
        }
        if ($this->blocks->between($conversation->buyer_id, $conversation->seller_id)) {
            throw ValidationException::withMessages(['body' => __('You cannot message this person.')]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function throttle(string $key, int $max, int $decaySeconds, string $message): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages(['body' => $message]);
        }
        RateLimiter::hit($key, $decaySeconds);
    }
}
