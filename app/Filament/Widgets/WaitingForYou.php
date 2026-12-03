<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Modules\Businesses\Filament\Resources\BusinessClaimResource;
use App\Modules\Businesses\Models\BusinessClaim;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Filament\Resources\ListingResource;
use App\Modules\Listings\Models\Listing;
use App\Modules\Radio\Filament\Resources\RadioCampaignResource;
use App\Modules\Radio\Models\RadioCampaign;
use App\Modules\Trust\Filament\Resources\ReportResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** The first thing staff see: what needs a decision today. Each box opens its queue. */
class WaitingForYou extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Waiting for you';

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $box = fn (string $label, int $count, string $url, BackedEnum $icon) => Stat::make($label, $count)
            ->description($count > 0 ? __('Open the queue') : __('All done'))
            ->descriptionIcon($icon)
            ->color($count > 0 ? 'warning' : 'success')
            ->url($url);

        $stats = [
            $box(__('Posts to review'), Listing::query()->where('status', ListingStatus::Pending)->count(), ListingResource::getUrl(), Heroicon::OutlinedRectangleStack),
            $box(__('Reports'), (int) ReportResource::getNavigationBadge(), ReportResource::getUrl(), Heroicon::OutlinedFlag),
            $box(__('Business claims'), BusinessClaim::query()->where('status', BusinessClaim::PENDING)->count(), BusinessClaimResource::getUrl(), Heroicon::OutlinedKey),
        ];
        $user = auth()->user();
        if ($user instanceof User && $user->isAdminOrAbove()) {
            array_unshift($stats, $box(__('Voice ads to review'), RadioCampaign::query()->where('status', RadioCampaign::REVIEW)->count(), RadioCampaignResource::getUrl(), Heroicon::OutlinedSpeakerWave));
        }

        return $stats;
    }
}
