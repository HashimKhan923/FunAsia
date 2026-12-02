<?php

namespace App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages;

use App\Modules\Sponsors\Filament\Resources\PlacementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlacement extends EditRecord
{
    protected static string $resource = PlacementResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
