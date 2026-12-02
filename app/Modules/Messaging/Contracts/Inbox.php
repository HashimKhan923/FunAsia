<?php

namespace App\Modules\Messaging\Contracts;

interface Inbox
{
    /** Conversations with something new from the other person (for navigation badges). */
    public function unreadCount(int $userId): int;

    /**
     * Conversations started about each ad (for owner stats and the Featured guarantee).
     *
     * @param  list<int>  $listingIds
     * @return array<int, int> listing id => conversations
     */
    public function conversationCounts(array $listingIds, ?\DateTimeInterface $from = null, ?\DateTimeInterface $until = null): array;
}
