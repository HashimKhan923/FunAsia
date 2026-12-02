<?php

namespace App\Modules\Listings\Console;

use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use Illuminate\Console\Command;

/**
 * Hourly: live ads past their end date expire (the owner can renew from My listings).
 * FunAsia Plus members' ads renew themselves instead.
 */
class ExpireListings extends Command
{
    protected $signature = 'listings:expire';

    protected $description = 'Expire live ads past their end date, renewing FunAsia Plus members’ ads';

    public function handle(ChangeListingStatus $change): int
    {
        $expired = 0;
        $renewed = 0;

        Listing::query()->live()->where('expires_at', '<', now())->with('user')->chunkById(200, function ($listings) use ($change, &$expired, &$renewed) {
            foreach ($listings as $listing) {
                if ($listing->user?->isPlus()) {
                    $days = (int) $listing->published_at?->diffInDays($listing->expires_at, true);
                    $listing->forceFill(['expires_at' => now()->addDays(max($days, 60))])->save();
                    $renewed++;
                } else {
                    $change->handle($listing, ListingStatus::Expired, null, 'Reached its end date');
                    $expired++;
                }
            }
        });

        $this->info("{$expired} expired, {$renewed} renewed for Plus members.");

        return self::SUCCESS;
    }
}
