<?php

namespace App\Modules\Radio\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Radio\Filament\Resources\RadioStationResource\Pages\ManageRadioStations;
use App\Modules\Radio\Models\RadioStation;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** FunAsia's own stations: a saved https stream goes live on /radio and the home page at once. */
class RadioStationResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = RadioStation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRadio;

    protected static string|UnitEnum|null $navigationGroup = 'Radio';

    protected static ?string $navigationLabel = 'Stations';

    protected static ?string $modelLabel = 'station';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('genre')->label(__('Frequency or style'))->maxLength(80)->placeholder('104.9 FM'),
            TextInput::make('stream')->label(__('Stream link'))->required()->url()->startsWith(['https://'])->maxLength(500)->columnSpanFull()
                ->helperText(__('The direct audio link from your streaming provider. It must start with https://.')),
            TextInput::make('description')->maxLength(300)->columnSpanFull(),
            FileUpload::make('logo_path')->label(__('Logo'))->image()->disk('public')->directory('radio')->maxSize(1024),
            TextInput::make('sort')->label(__('Order'))->numeric()->minValue(0)->maxValue(999)->default(0)->required(),
            Toggle::make('is_active')->label(__('On the site'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('logo_path')->label('')->disk('public')->square(),
                TextColumn::make('name')->searchable()->weight('bold')->description(fn (RadioStation $record) => $record->genre),
                TextColumn::make('stream')->limit(50)->copyable(),
                TextColumn::make('shows_count')->counts('shows')->label(__('Shows')),
                IconColumn::make('is_active')->label(__('On the site'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading(__('No stations yet'))
            ->emptyStateDescription(__('Add your stream link and the radio goes live on the website.'));
    }

    public static function getPages(): array
    {
        return ['index' => ManageRadioStations::route('/')];
    }
}
