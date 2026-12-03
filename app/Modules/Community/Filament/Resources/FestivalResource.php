<?php

namespace App\Modules\Community\Filament\Resources;

use App\Modules\Community\Filament\Resources\FestivalResource\Pages\CreateFestival;
use App\Modules\Community\Filament\Resources\FestivalResource\Pages\EditFestival;
use App\Modules\Community\Filament\Resources\FestivalResource\Pages\ListFestivals;
use App\Modules\Community\Models\Festival;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** The public holiday calendar (US and Canada). `holidays:import` adds national holidays; staff can add or fix any. */
class FestivalResource extends Resource
{
    protected static ?string $model = Festival::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Holidays';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        // Unconfirmed dates in the next 30 days need a look.
        $count = Festival::query()->where('date_confirmed', false)->whereBetween('starts_on', [now()->toDateString(), now()->addDays(30)->toDateString()])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('greeting')->maxLength(120)->placeholder('Happy Canada Day'),
            DatePicker::make('starts_on')->required(),
            DatePicker::make('ends_on')->afterOrEqual('starts_on'),
            CheckboxList::make('communities')->label(__('Countries'))->options(Festival::COUNTRIES)->required()->columns(2),
            Textarea::make('description')->maxLength(500)->columnSpanFull(),
            Toggle::make('date_confirmed')->label(__('Date confirmed')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on')
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (Festival $record) => $record->countryLabels()),
                TextColumn::make('starts_on')->date('D j M Y')->sortable(),
                TextColumn::make('ends_on')->date('D j M Y')->placeholder('—'),
                IconColumn::make('date_confirmed')->label(__('Confirmed'))->boolean(),
            ])
            ->filters([
                TernaryFilter::make('date_confirmed')->label(__('Confirmed')),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label(__('Confirm date'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Festival $record) => ! $record->date_confirmed)
                    ->action(fn (Festival $record) => $record->update(['date_confirmed' => true])),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFestivals::route('/'),
            'create' => CreateFestival::route('/create'),
            'edit' => EditFestival::route('/{record}/edit'),
        ];
    }
}
