<?php

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Messaging\Contracts\Inbox;
use Illuminate\Support\Facades\DB;

/** Views, messages and saves for an owner's ads: proof that boosts work. */
final class ListingStats
{
    public function __construct(private readonly Inbox $inbox) {}

    public static function recordView(Listing $listing): void
    {
        DB::table('listing_views')->upsert(
            [['listing_id' => $listing->id, 'day' => now()->toDateString(), 'views' => 1]],
            ['listing_id', 'day'],
            ['views' => DB::raw('views + 1')],
        );
    }

    /**
     * Totals and a 14-day series per listing.
     *
     * @param  list<int>  $listingIds
     * @return array<int, array{views: int, messages: int, saves: int, days: list<int>, lift: float|null}>
     */
    public function forListings(array $listingIds): array
    {
        if ($listingIds === []) {
            return [];
        }

        $since = now()->subDays(13)->toDateString();
        $views = DB::table('listing_views')->whereIn('listing_id', $listingIds)->get(['listing_id', 'day', 'views'])->groupBy('listing_id');
        $saves = DB::table('listing_saves')->whereIn('listing_id', $listingIds)->selectRaw('listing_id, COUNT(*) AS n')->groupBy('listing_id')->pluck('n', 'listing_id');
        $messages = $this->inbox->conversationCounts($listingIds);
        $featured = Listing::query()->whereIn('id', $listingIds)->whereNotNull('featured_from')->get(['id', 'published_at', 'featured_from', 'featured_until'])->keyBy('id');

        $stats = [];
        foreach ($listingIds as $id) {
            $rows = $views->get($id, collect());
            $byDay = $rows->filter(fn ($r) => (string) $r->day >= $since)->pluck('views', 'day');
            $days = [];
            for ($d = 13; $d >= 0; $d--) {
                $days[] = (int) ($byDay[now()->subDays($d)->toDateString()] ?? 0);
            }
            $stats[$id] = [
                'views' => (int) $rows->sum('views'),
                'messages' => (int) ($messages[$id] ?? 0),
                'saves' => (int) ($saves[$id] ?? 0),
                'days' => $days,
                'lift' => ($listing = $featured->get($id)) ? self::lift($listing, $rows->pluck('views', 'day')->map(fn ($v) => (int) $v)->all()) : null,
            ];
        }

        return $stats;
    }

    /**
     * How many times more views a day the ad got while Featured than in the week before it
     * (at most 7 days, at least 3, and only after 2 Featured days). Null when there is no
     * fair comparison or no real lift.
     *
     * @param  array<string, int>  $viewsByDay  'Y-m-d' => views
     */
    public static function lift(Listing $listing, array $viewsByDay): ?float
    {
        if ($listing->featured_from === null || $listing->published_at === null) {
            return null;
        }
        $start = $listing->featured_from->copy()->startOfDay();
        $end = ($listing->featured_until !== null && $listing->featured_until->isPast() ? $listing->featured_until : now())->copy()->startOfDay();
        $baselineStart = $start->copy()->subDays(7)->max($listing->published_at->copy()->startOfDay());

        $featuredDays = (int) $start->diffInDays($end) + 1;
        $baselineDays = (int) $baselineStart->diffInDays($start);
        if ($featuredDays < 2 || $baselineDays < 3) {
            return null;
        }

        $sum = function ($from, int $days) use ($viewsByDay): int {
            $total = 0;
            for ($d = 0; $d < $days; $d++) {
                $total += $viewsByDay[$from->copy()->addDays($d)->toDateString()] ?? 0;
            }

            return $total;
        };
        $before = $sum($baselineStart, $baselineDays) / $baselineDays;
        $during = $sum($start, $featuredDays) / $featuredDays;
        if ($before <= 0) {
            return null;
        }
        $lift = round($during / $before, 1);

        return $lift >= 1.5 ? $lift : null;
    }
}
