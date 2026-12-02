<?php

namespace App\Modules\Listings\Enums;

/**
 * Listing lifecycle (master plan, section 8): draft, pending, live, expired, sold, removed.
 */
enum ListingStatus: string
{
    case Draft = 'draft';       // being written by the owner
    case Pending = 'pending';   // waiting for moderation
    case Live = 'live';         // public
    case Expired = 'expired';   // auto-expired; the owner can renew
    case Sold = 'sold';         // closed by the owner
    case Removed = 'removed';   // taken down by the owner or a moderator

    /**
     * Statuses this one may move to.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Pending, self::Removed],
            self::Pending => [self::Live, self::Draft, self::Removed],
            self::Live => [self::Pending, self::Expired, self::Sold, self::Removed],
            self::Expired => [self::Live, self::Removed],
            self::Sold => [self::Live, self::Removed],
            self::Removed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isPublic(): bool
    {
        return $this === self::Live;
    }
}
