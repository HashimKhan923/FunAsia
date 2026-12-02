<?php

namespace App\Modules\Listings\Filament\Widgets;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingStatusChange;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Moderation health at a glance (master plan, section 13: reports resolved within SLA).
 */
class ModerationStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $sla = (int) config('funasia.listings.review_sla_hours');
        $pending = Listing::query()->where('status', ListingStatus::Pending);
        $overdue = (clone $pending)->where('submitted_at', '<', now()->subHours($sla))->count();

        $today = ListingStatusChange::query()->where('created_at', '>=', now()->startOfDay())->whereNotNull('user_id');
        $approvedToday = (clone $today)->where('from_status', ListingStatus::Pending)->where('to_status', ListingStatus::Live)->count();
        $rejectedToday = (clone $today)->whereNotNull('reason_code')->count();

        return [
            Stat::make(__('Waiting for review'), (clone $pending)->count())
                ->description($overdue > 0 ? __(':count past the :hours-hour target', ['count' => $overdue, 'hours' => $sla]) : __('All within :hours hours', ['hours' => $sla]))
                ->color($overdue > 0 ? 'danger' : 'success'),
            Stat::make(__('Approved today'), $approvedToday),
            Stat::make(__('Rejected or taken down today'), $rejectedToday),
            Stat::make(__('Live ads'), Listing::query()->where('status', ListingStatus::Live)->count()),
        ];
    }
}
