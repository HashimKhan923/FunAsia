<?php

namespace App\Modules\Listings\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;

class ListingPolicy
{
    /** The moderation queue in the admin panel. */
    public function viewAny(User $user): bool
    {
        return $this->isModerator($user);
    }

    public function view(User $user, Listing $listing): bool
    {
        return $this->isModerator($user) || $user->id === $listing->user_id;
    }

    /** Owners manage their own ads (mark sold, remove, preview while pending). */
    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    /** Approve, reject or take down any ad. */
    public function moderate(User $user, Listing $listing): bool
    {
        return $this->isModerator($user);
    }

    private function isModerator(User $user): bool
    {
        return $user->hasPermissionTo('moderate listings');
    }
}
