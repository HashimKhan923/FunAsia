<?php

namespace App\Modules\Radio\Filament\Resources\RadioStationResource\Pages;

use App\Modules\Radio\Filament\Resources\RadioStationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRadioStations extends ManageRecords
{
    protected static string $resource = RadioStationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('Add station'))];
    }
}
