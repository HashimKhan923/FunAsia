<?php

namespace App\Modules\Listings\Console;

use App\Modules\Listings\Models\HighVolumeSeller;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Daily: flags members who marked 200+ new-condition goods as sold in the last 12
 * months (INFORM Consumers Act threshold). FunAsia takes no payments, so "sold" is the
 * best signal available.
 */
class CheckSellerVolume extends Command
{
    protected $signature = 'sellers:check-volume';

    protected $description = 'Flag high-volume sellers for INFORM Act verification';

    public function handle(): int
    {
        $threshold = (int) config('funasia.listings.high_volume_threshold', 200);

        $counts = DB::table('listing_status_changes')
            ->join('listings', 'listings.id', '=', 'listing_status_changes.listing_id')
            ->where('listing_status_changes.to_status', 'sold')
            ->where('listing_status_changes.created_at', '>=', now()->subYear())
            ->where('listings.type', ListingType::Goods->value)
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(listings.details, '$.condition')) = 'new'")
            ->groupBy('listings.user_id')
            ->havingRaw('COUNT(DISTINCT listings.id) >= ?', [$threshold])
            ->selectRaw('listings.user_id, COUNT(DISTINCT listings.id) AS sold')
            ->pluck('sold', 'user_id');

        foreach ($counts as $userId => $sold) {
            $seller = HighVolumeSeller::query()->firstOrNew(['user_id' => $userId]);
            $seller->fill(['new_items_sold' => (int) $sold, 'flagged_at' => $seller->flagged_at ?? now()])->save();
        }

        $this->info($counts->count().' high-volume sellers.');

        return self::SUCCESS;
    }
}
