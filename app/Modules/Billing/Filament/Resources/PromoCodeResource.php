<?php

namespace App\Modules\Billing\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Billing\Filament\Resources\PromoCodeResource\Pages\ManagePromoCodes;
use App\Modules\Billing\Models\PromoCode;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

/** "Listen and earn": codes read out on FunAsia radio. Members enter them at /redeem. */
class PromoCodeResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRadio;

    protected static string|UnitEnum|null $navigationGroup = 'Radio';

    protected static ?string $navigationLabel = 'Radio codes';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        $boosts = array_map(fn (array $b) => $b['label'], config('funasia.billing.boosts'));

        return $schema->columns(2)->components([
            TextInput::make('code')->required()->maxLength(30)->alphaNum()->unique(ignoreRecord: true)
                ->helperText(__('Short and easy to say on air, e.g. SUMMERRADIO.')),
            Select::make('product')->label(__('Gives'))->options($boosts)->required()->default('bump'),
            TextInput::make('quantity')->numeric()->minValue(1)->maxValue(10)->default(1)->required(),
            TextInput::make('credit_days')->label(__('Credits last (days)'))->numeric()->minValue(7)->maxValue(365)->default(90)->required(),
            TextInput::make('max_uses')->numeric()->minValue(1)->helperText(__('Leave empty for no limit.')),
            DateTimePicker::make('starts_at'),
            DateTimePicker::make('ends_at')->after('starts_at'),
            Toggle::make('is_active')->default(true),
            TextInput::make('note')->maxLength(200)->placeholder(__('Read on the breakfast show, 12 Feb'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->copyable()->weight('bold')->description(fn (PromoCode $record) => $record->note),
                TextColumn::make('product')->formatStateUsing(fn (PromoCode $record) => $record->quantity.' × '.config("funasia.billing.boosts.{$record->product}.label", $record->product)),
                TextColumn::make('uses')->numeric()->sortable()->description(fn (PromoCode $record) => $record->max_uses ? __('of :max', ['max' => $record->max_uses]) : null),
                TextColumn::make('ends_at')->dateTime('j M Y H:i')->placeholder(__('no end')),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromoCodes::route('/')];
    }
}
