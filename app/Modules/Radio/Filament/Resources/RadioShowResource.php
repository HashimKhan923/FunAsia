<?php

namespace App\Modules\Radio\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Radio\Filament\Resources\RadioShowResource\Pages\ManageRadioShows;
use App\Modules\Radio\Models\RadioShow;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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

/** The weekly programme, shown on /radio with an "On air" mark. */
class RadioShowResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = RadioShow::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static string|UnitEnum|null $navigationGroup = 'Radio';

    protected static ?string $navigationLabel = 'Show schedule';

    protected static ?string $modelLabel = 'show';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $time = fn (string $name, string $label) => TextInput::make($name)->label($label)->required()->placeholder('18:00')
            ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->helperText(__('24-hour time, e.g. 18:00'));

        return $schema->columns(2)->components([
            Select::make('radio_station_id')->label(__('Station'))->relationship('station', 'name')->required(),
            TextInput::make('title')->required()->maxLength(120),
            TextInput::make('host')->label(__('Presenter'))->maxLength(120),
            Select::make('timezone')->required()->default('America/Chicago')->options([
                'America/New_York' => 'Eastern', 'America/Chicago' => 'Central', 'America/Denver' => 'Mountain', 'America/Los_Angeles' => 'Pacific',
            ]),
            CheckboxList::make('days')->options(RadioShow::DAYS)->columns(4)->required()->columnSpanFull(),
            $time('starts_at', __('Starts')),
            $time('ends_at', __('Ends')),
            TextInput::make('description')->maxLength(300)->columnSpanFull(),
            FileUpload::make('photo_path')->label(__('Presenter photo'))->image()->imageEditor()->disk('public')->directory('radio/hosts')->maxSize(2048)->columnSpanFull()
                ->helperText(__('Shows with a photo appear on the home page.')),
            Toggle::make('is_active')->label(__('On the site'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular(),
                TextColumn::make('title')->searchable()->weight('bold')->description(fn (RadioShow $record) => $record->host),
                TextColumn::make('station.name'),
                TextColumn::make('days')->state(fn (RadioShow $record) => implode(', ', array_map(fn ($d) => substr(RadioShow::DAYS[(int) $d] ?? '', 0, 3), $record->days))),
                TextColumn::make('starts_at')->label(__('Time'))->formatStateUsing(fn (RadioShow $record) => $record->starts_at.' – '.$record->ends_at),
                IconColumn::make('is_active')->label(__('On the site'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRadioShows::route('/')];
    }
}
