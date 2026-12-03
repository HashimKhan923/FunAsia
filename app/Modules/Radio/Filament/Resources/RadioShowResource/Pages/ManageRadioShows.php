<?php

namespace App\Modules\Radio\Filament\Resources\RadioShowResource\Pages;

use App\Modules\Radio\Filament\Resources\RadioShowResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRadioShows extends ManageRecords
{
    protected static string $resource = RadioShowResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('Add show'))];
    }
}
