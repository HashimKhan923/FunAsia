<?php

namespace App\Modules\Community\Filament\Resources\FestivalResource\Pages;

use App\Modules\Community\Filament\Resources\FestivalResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFestival extends EditRecord
{
    protected static string $resource = FestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
