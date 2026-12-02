<?php

namespace App\Modules\Trust\Filament\Resources\ReportResource\Pages;

use App\Modules\Trust\Enums\ReportStatus;
use App\Modules\Trust\Filament\Resources\ReportResource;
use App\Modules\Trust\Models\Report;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    public function getTitle(): string
    {
        return __('Reports');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $open = Report::query()->where('status', ReportStatus::Open)->count();

        return [
            // Urgent reasons first, then oldest first.
            'open' => Tab::make(__('Open'))
                ->badge($open ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', ReportStatus::Open)
                    ->orderByRaw("reason IN ('scam', 'harassment', 'prohibited') DESC")
                    ->oldest()),
            'resolved' => Tab::make(__('Resolved'))->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReportStatus::Resolved)->latest('resolved_at')),
            'dismissed' => Tab::make(__('Dismissed'))->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReportStatus::Dismissed)->latest('resolved_at')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'open';
    }
}
