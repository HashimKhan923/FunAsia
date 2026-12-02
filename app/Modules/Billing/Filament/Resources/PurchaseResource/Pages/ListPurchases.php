<?php

namespace App\Modules\Billing\Filament\Resources\PurchaseResource\Pages;

use App\Modules\Billing\Filament\Resources\PurchaseResource;
use Filament\Resources\Pages\ListRecords;

class ListPurchases extends ListRecords
{
    protected static string $resource = PurchaseResource::class;
}
