<?php

namespace App\Modules\Billing\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Billing\Filament\Resources\SeasonalOfferResource\Pages\ManageSeasonalOffers;
use App\Modules\Billing\Models\SeasonalOffer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Seasonal offers: a Boost Pack gives double (or triple) credits for a few days. */
class SeasonalOfferResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = SeasonalOffer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Earnings';

    protected static ?string $navigationLabel = 'Seasonal offers';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $packs = array_map(fn (array $p) => $p['label'], config('funasia.billing.packs'));

        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(80)->placeholder(__('Long weekend: double bumps')),
            Select::make('pack')->options($packs)->required()->default('bump_pack'),
            Select::make('multiplier')->options([2 => '2× credits', 3 => '3× credits'])->default(2)->required(),
            Toggle::make('is_active')->default(true),
            DateTimePicker::make('starts_at')->required(),
            DateTimePicker::make('ends_at')->required()->after('starts_at'),
            Placeholder::make('rules')->hiddenLabel()->columnSpanFull()->content(__(
                'Good moments: long weekends, back to campus, moving season, tax season. No religious occasions (the site has no religious content).'
            )),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('pack')->formatStateUsing(fn (SeasonalOffer $record) => config("funasia.billing.packs.{$record->pack}.label", $record->pack).' · '.$record->multiplier.'×'),
                TextColumn::make('starts_at')->dateTime('j M Y H:i')->description(fn (SeasonalOffer $record) => __('to :date', ['date' => $record->ends_at->format('j M Y H:i')])),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSeasonalOffers::route('/')];
    }
}
