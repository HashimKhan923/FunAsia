<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A buyer and a seller talking about one ad.
 *
 * @property CarbonInterface|null $last_message_at
 * @property CarbonInterface|null $buyer_read_at
 * @property CarbonInterface|null $seller_read_at
 * @property CarbonInterface|null $buyer_notified_at
 * @property CarbonInterface|null $seller_notified_at
 */
class Conversation extends Model
{
    protected $fillable = [
        'listing_id', 'buyer_id', 'seller_id', 'last_message_at',
        'buyer_read_at', 'seller_read_at', 'buyer_notified_at', 'seller_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'buyer_read_at' => 'datetime',
            'seller_read_at' => 'datetime',
            'buyer_notified_at' => 'datetime',
            'seller_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    /** @return HasOne<Message, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** @param Builder<Conversation> $query */
    public function scopeFor(Builder $query, int $userId): void
    {
        $query->where(fn (Builder $q) => $q->where('buyer_id', $userId)->orWhere('seller_id', $userId));
    }

    public function hasParticipant(int $userId): bool
    {
        return $userId === $this->buyer_id || $userId === $this->seller_id;
    }

    public function isSeller(int $userId): bool
    {
        return $userId === $this->seller_id;
    }

    public function otherPartyId(int $userId): int
    {
        return $userId === $this->buyer_id ? $this->seller_id : $this->buyer_id;
    }

    public function readAtFor(int $userId): ?CarbonInterface
    {
        return $this->isSeller($userId) ? $this->seller_read_at : $this->buyer_read_at;
    }

    /** Messages from the other person since this user last opened the conversation. */
    public function hasUnreadFor(int $userId): bool
    {
        $readAt = $this->readAtFor($userId);

        return $this->last_message_at !== null
            && ($readAt === null || $this->last_message_at->gt($readAt))
            && $this->messages()->where('sender_id', '!=', $userId)
                ->when($readAt, fn ($q) => $q->where('created_at', '>', $readAt))
                ->exists();
    }
}
