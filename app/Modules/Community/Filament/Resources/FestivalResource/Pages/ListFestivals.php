<?php

namespace App\Modules\Community\Filament\Resources\FestivalResource\Pages;

use App\Modules\Community\Filament\Resources\FestivalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFestivals extends ListRecords
{
    protected static string $resource = FestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
