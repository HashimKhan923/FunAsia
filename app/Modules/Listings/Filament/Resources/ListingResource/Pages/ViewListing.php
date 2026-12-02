<?php

namespace App\Modules\Listings\Filament\Resources\ListingResource\Pages;

use App\Modules\Listings\Filament\Resources\ListingResource;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewListing extends ViewRecord
{
    protected static string $resource = ListingResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecordTitle();
    }

    protected function getHeaderActions(): array
    {
        return [
            ListingResource::approveAction()->after(fn () => $this->redirect(ListingResource::getUrl('index'))),
            ListingResource::rejectAction()->after(fn () => $this->redirect(ListingResource::getUrl('index'))),
            ListingResource::openPublicPageAction(),
        ];
    }
}
