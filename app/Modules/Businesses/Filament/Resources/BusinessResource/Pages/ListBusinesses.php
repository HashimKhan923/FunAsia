<?php

namespace App\Modules\Businesses\Filament\Resources\BusinessResource\Pages;

use App\Modules\Businesses\Filament\Resources\BusinessResource;
use Filament\Resources\Pages\ListRecords;

class ListBusinesses extends ListRecords
{
    protected static string $resource = BusinessResource::class;

    public function getTitle(): string
    {
        return __('Directory');
    }
}
