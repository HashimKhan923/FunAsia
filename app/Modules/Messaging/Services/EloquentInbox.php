<?php

namespace App\Modules\Messaging\Services;

use App\Modules\Messaging\Contracts\Inbox;
use App\Modules\Messaging\Models\Conversation;
use Illuminate\Database\Eloquent\Builder;

class EloquentInbox implements Inbox
{
    public function unreadCount(int $userId): int
    {
        // Sending moves your own read marker forward, so "newer than my read marker"
        // means the other person (or FunAsia) wrote since you last looked.
        return Conversation::query()
            ->whereNotNull('last_message_at')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $b) => $b->where('buyer_id', $userId)
                    ->where(fn (Builder $r) => $r->whereNull('buyer_read_at')->orWhereColumn('last_message_at', '>', 'buyer_read_at')))
                ->orWhere(fn (Builder $s) => $s->where('seller_id', $userId)
                    ->where(fn (Builder $r) => $r->whereNull('seller_read_at')->orWhereColumn('last_message_at', '>', 'seller_read_at'))))
            ->count();
    }

    public function conversationCounts(array $listingIds, ?\DateTimeInterface $from = null, ?\DateTimeInterface $until = null): array
    {
        if ($listingIds === []) {
            return [];
        }

        return Conversation::query()
            ->whereIn('listing_id', $listingIds)
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('created_at', '<', $until))
            ->selectRaw('listing_id, COUNT(*) AS n')
            ->groupBy('listing_id')
            ->pluck('n', 'listing_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
