<?php

namespace App\Modules\Listings\Filament\Resources\ListingResource\Pages;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Filament\Resources\ListingResource;
use App\Modules\Listings\Filament\Widgets\ModerationStats;
use App\Modules\Listings\Models\Listing;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    public function getTitle(): string
    {
        return __('Posts');
    }

    protected function getHeaderWidgets(): array
    {
        return [ModerationStats::class];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $pending = Listing::query()->where('status', ListingStatus::Pending)->count();

        return [
            // The queue: most serious flags first, then oldest first (the review clock).
            'pending' => Tab::make(__('Waiting for review'))
                ->badge($pending ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', ListingStatus::Pending)
                    ->orderByRaw("(JSON_CONTAINS(COALESCE(moderation_flags, '[]'), '\"discriminatory\"')"
                        ." OR JSON_CONTAINS(COALESCE(moderation_flags, '[]'), '\"scam\"')"
                        ." OR JSON_CONTAINS(COALESCE(moderation_flags, '[]'), '\"prohibited\"')) DESC")
                    ->orderBy('submitted_at')),
            'live' => Tab::make(__('Live'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ListingStatus::Live)->latest('published_at')),
            'removed' => Tab::make(__('Removed'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ListingStatus::Removed)->latest('updated_at')),
            'all' => Tab::make(__('All'))
                ->modifyQueryUsing(fn (Builder $query) => $query->latest('id')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
