<?php

namespace App\Modules\Radio\Filament\Resources\RadioCampaignResource\Pages;

use App\Modules\Radio\Filament\Resources\RadioCampaignResource;
use App\Modules\Radio\Models\RadioCampaign;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRadioCampaigns extends ListRecords
{
    protected static string $resource = RadioCampaignResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'review' => Tab::make(__('To review'))->badge(RadioCampaign::query()->where('status', RadioCampaign::REVIEW)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', RadioCampaign::REVIEW)),
            'waiting' => Tab::make(__('Waiting for customer'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [RadioCampaign::CHANGES, RadioCampaign::APPROVED])),
            'booked' => Tab::make(__('Booked and on air'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', RadioCampaign::BOOKED)->where('ends_on', '>=', now()->toDateString())),
            'all' => Tab::make(__('All')),
        ];
    }
}
