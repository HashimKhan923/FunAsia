<?php

namespace App\Modules\Businesses\Filament\Resources\BusinessClaimResource\Pages;

use App\Modules\Businesses\Filament\Resources\BusinessClaimResource;
use App\Modules\Businesses\Models\BusinessClaim;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBusinessClaims extends ListRecords
{
    protected static string $resource = BusinessClaimResource::class;

    public function getTitle(): string
    {
        return __('Business claims');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'pending' => Tab::make(__('Pending'))->modifyQueryUsing(fn (Builder $query) => $query->where('status', BusinessClaim::PENDING)->oldest('created_at')),
            'decided' => Tab::make(__('Decided'))->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', BusinessClaim::PENDING)->latest('reviewed_at')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
