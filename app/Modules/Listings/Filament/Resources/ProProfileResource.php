<?php

namespace App\Modules\Listings\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Listings\Filament\Resources\ProProfileResource\Pages\ListProProfiles;
use App\Modules\Listings\Models\ProProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Company, landlord and dealer pages. "Verified" is given only after staff check the
 * business (licence, address, a call), never because a pack was paid for.
 */
class ProProfileResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = ProProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Earnings';

    protected static ?string $navigationLabel = 'Company pages';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = ProProfile::query()->whereNull('verified_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->url(fn (ProProfile $record) => $record->url(), shouldOpenInNewTab: true)
                    ->description(fn (ProProfile $record) => $record->kindLabel().' · '.($record->user->email ?? '')),
                TextColumn::make('website')->placeholder('—')->limit(40),
                TextColumn::make('phone')->placeholder('—'),
                IconColumn::make('verified_at')->label(__('Verified'))->boolean()->state(fn (ProProfile $record) => $record->verified_at !== null),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([TernaryFilter::make('verified_at')->label(__('Verified'))->nullable()])
            ->recordActions([
                Action::make('verify')
                    ->label(fn (ProProfile $record) => $record->verified_at ? __('Remove badge') : __('Verify'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color(fn (ProProfile $record) => $record->verified_at ? 'gray' : 'success')
                    ->requiresConfirmation()
                    ->modalDescription(__('Verify only after checking the business: licence or registration, address, and a call to the listed number.'))
                    ->action(function (ProProfile $record) {
                        $record->forceFill(['verified_at' => $record->verified_at ? null : now()])->save();
                        Notification::make()->title(__('Saved'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListProProfiles::route('/')];
    }
}
