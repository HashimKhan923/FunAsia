<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    /**
     * "My listings": the signed-in user's ads, newest first, with views, messages and
     * saves. Ads the owner removed are hidden; ads a moderator rejected stay visible.
     */
    public function __invoke(Request $request, ListingStats $stats): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $listings = Listing::query()
            ->where('user_id', $user->id)
            ->where(fn (Builder $query) => $query
                ->where('status', '!=', ListingStatus::Removed)
                ->orWhereHas('statusChanges', fn (Builder $changes) => $changes
                    ->where('to_status', ListingStatus::Removed)
                    ->whereNotNull('reason_code')))
            ->with(['coverPhoto', 'latestStatusChange'])
            ->latest('id')
            ->paginate(20);

        return view('listings::dashboard', [
            'listings' => $listings,
            'stats' => $stats->forListings(array_values(array_map(fn (Listing $l) => $l->id, $listings->items()))),
            'open' => Listing::query()->where('user_id', $user->id)->whereIn('status', [ListingStatus::Pending, ListingStatus::Live])->count(),
            'limit' => $user->liveAdLimit(),
            'isPlus' => $user->isPlus(),
        ]);
    }
}
