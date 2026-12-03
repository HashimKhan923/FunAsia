<?php

namespace App\Modules\Businesses\Filament\Resources;

use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Filament\Resources\BusinessResource\Pages\ListBusinesses;
use App\Modules\Businesses\Models\Business;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** The directory: verify owners' listings, hide bad ones. */
class BusinessResource extends Resource
{
    protected static ?string $model = Business::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?string $navigationLabel = 'Businesses';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->url(fn (Business $record) => $record->url(), shouldOpenInNewTab: true)
                    ->description(fn (Business $record) => $record->typeLabel().($record->address ? ' · '.$record->address : '')),
                TextColumn::make('source')->badge()->color(fn (string $state) => $state === 'osm' ? 'gray' : 'info'),
                IconColumn::make('owner_id')->label(__('Claimed'))->boolean()->state(fn (Business $record) => $record->isClaimed()),
                IconColumn::make('verified_at')->label(__('Verified'))->boolean()->state(fn (Business $record) => $record->isVerified()),
                IconColumn::make('is_hidden')->label(__('Hidden'))->boolean(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->options(BusinessCategory::options()),
                TernaryFilter::make('verified_at')->label(__('Verified'))->nullable(),
                TernaryFilter::make('is_hidden')->label(__('Hidden')),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label(fn (Business $record) => $record->isVerified() ? __('Unverify') : __('Verify'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color(fn (Business $record) => $record->isVerified() ? 'gray' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Business $record) {
                        $record->forceFill(['verified_at' => $record->isVerified() ? null : now()])->save();
                        Notification::make()->title(__('Saved'))->success()->send();
                    }),
                Action::make('hide')
                    ->label(fn (Business $record) => $record->is_hidden ? __('Show') : __('Hide'))
                    ->icon(fn (Business $record) => $record->is_hidden ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash)
                    ->color(fn (Business $record) => $record->is_hidden ? 'gray' : 'danger')
                    ->requiresConfirmation()
                    ->action(function (Business $record) {
                        $record->forceFill(['is_hidden' => ! $record->is_hidden])->save();
                        Notification::make()->title(__('Saved'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBusinesses::route('/')];
    }
}
