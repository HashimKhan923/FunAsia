<?php

namespace App\Modules\Billing\Filament\Resources\SeasonalOfferResource\Pages;

use App\Modules\Billing\Filament\Resources\SeasonalOfferResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSeasonalOffers extends ManageRecords
{
    protected static string $resource = SeasonalOfferResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
