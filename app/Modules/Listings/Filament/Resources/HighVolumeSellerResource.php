<?php

namespace App\Modules\Listings\Filament\Resources;

use App\Models\User;
use App\Modules\Listings\Filament\Resources\HighVolumeSellerResource\Pages\ListHighVolumeSellers;
use App\Modules\Listings\Models\HighVolumeSeller;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * INFORM Consumers Act. Before verifying, staff collect by email: legal name, address,
 * phone, email, bank account confirmation and tax ID, and keep them outside the site.
 */
class HighVolumeSellerResource extends Resource
{
    protected static ?string $model = HighVolumeSeller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Legal and safety';

    protected static ?string $navigationLabel = 'Large sellers to verify';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = HighVolumeSeller::query()->whereNull('verified_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('flagged_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Member'))->description(fn (HighVolumeSeller $record) => $record->user->email ?? ''),
                TextColumn::make('new_items_sold')->label(__('New items sold, 12 months'))->sortable(),
                TextColumn::make('flagged_at')->since()->sortable(),
                TextColumn::make('verified_at')->dateTime()->placeholder(__('Not verified')),
                TextColumn::make('note')->wrap()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label(__('Mark verified'))
                    ->color('success')
                    ->visible(fn (HighVolumeSeller $record) => $record->verified_at === null)
                    ->schema([Textarea::make('note')->label(__('How was this checked?'))->required()->maxLength(255)])
                    ->action(function (HighVolumeSeller $record, array $data) {
                        $user = auth()->user();
                        $record->update(['verified_at' => now(), 'verified_by' => $user instanceof User ? $user->id : null, 'note' => $data['note']]);
                        Notification::make()->title(__('Seller verified'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListHighVolumeSellers::route('/')];
    }
}
