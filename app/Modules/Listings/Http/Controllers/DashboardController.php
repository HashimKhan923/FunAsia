<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingStats;
use App\Modules\Messaging\Contracts\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController
{
    public const FILTERS = ['live', 'pending', 'draft', 'expired', 'sold'];

    /** The portal's front page: numbers, what needs attention, and ways to post and grow. */
    public function __invoke(Request $request, Inbox $inbox, Credits $credits, ListingStats $stats): View
    {
        $user = $this->user($request);
        $mine = fn () => Listing::query()->where('user_id', $user->id);
        $recent = $this->visible($user)->with(['coverPhoto', 'latestStatusChange'])->latest('id')->limit(5)->get();

        return view('listings::overview', [
            'user' => $user,
            'live' => $mine()->where('status', ListingStatus::Live)->count(),
            'open' => $mine()->whereIn('status', [ListingStatus::Pending, ListingStatus::Live])->count(),
            'views' => (int) DB::table('listing_views')->whereIn('listing_id', $mine()->select('id'))
                ->where('day', '>=', now()->subDays(13)->toDateString())->sum('views'),
            'unread' => $inbox->unreadCount($user->id),
            'credits' => array_sum(array_map(fn (int|string $boost) => $credits->balance($user->id, (string) $boost), array_keys(config('funasia.billing.boosts')))),
            'drafts' => $mine()->where('status', ListingStatus::Draft)->count(),
            'expired' => $mine()->where('status', ListingStatus::Expired)->count(),
            'expiring' => $mine()->where('status', ListingStatus::Live)->where('expires_at', '<', now()->addDays(5))->count(),
            'listings' => $recent,
            'stats' => $stats->forListings(array_values($recent->modelKeys())),
            'isPlus' => $user->isPlus(),
        ]);
    }

    /** /my/posts: every post with its numbers and actions, filtered by status. */
    public function posts(Request $request, ListingStats $stats): View
    {
        $user = $this->user($request);
        $filter = in_array($request->query('status'), self::FILTERS, true) ? (string) $request->query('status') : null;

        $listings = $this->visible($user)
            ->when($filter, fn (Builder $query, string $status) => $query->where('status', $status))
            ->with(['coverPhoto', 'latestStatusChange'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('listings::my-posts', [
            'listings' => $listings,
            'filter' => $filter,
            'counts' => Listing::query()->where('user_id', $user->id)->toBase()->selectRaw('status, COUNT(*) AS n')->whereNull('deleted_at')->groupBy('status')->pluck('n', 'status'),
            'stats' => $stats->forListings(array_values(array_map(fn (Listing $l) => $l->id, $listings->items()))),
            'open' => Listing::query()->where('user_id', $user->id)->whereIn('status', [ListingStatus::Pending, ListingStatus::Live])->count(),
            'limit' => $user->liveAdLimit(),
            'isPlus' => $user->isPlus(),
        ]);
    }

    /**
     * Posts the owner removed are hidden; posts a moderator rejected stay visible.
     *
     * @return Builder<Listing>
     */
    private function visible(User $user): Builder
    {
        return Listing::query()
            ->where('user_id', $user->id)
            ->where(fn (Builder $query) => $query
                ->where('status', '!=', ListingStatus::Removed)
                ->orWhereHas('statusChanges', fn (Builder $changes) => $changes
                    ->where('to_status', ListingStatus::Removed)
                    ->whereNotNull('reason_code')));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
