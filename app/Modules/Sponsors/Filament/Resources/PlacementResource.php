<?php

namespace App\Modules\Sponsors\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages\CreatePlacement;
use App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages\EditPlacement;
use App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages\ListPlacements;
use App\Modules\Sponsors\Models\Placement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** The sponsorship slot builder: who shows where, when, to which country or hub. */
class PlacementResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = Placement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Earnings';

    protected static ?string $navigationLabel = 'Website ads';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        $slots = array_map(fn (array $s) => $s['label'], config('funasia.sponsors.slots'));
        $metros = [];
        foreach (app(GeoDirectory::class)->metros() as $metro) {
            $metros[$metro->id] = $metro->name;
        }

        return $schema->components([
            Section::make(__('Where'))->columns(2)->schema([
                Select::make('slot')->options($slots)->required(),
                Select::make('kind')->options(Placement::KINDS)->required()->default('sponsor')
                    ->helperText(__('Partner links are labelled “FunAsia may earn a fee”; everything else “Sponsored”.')),
                CheckboxList::make('countries')->options(['US' => 'United States', 'CA' => 'Canada'])->columns(2)
                    ->helperText(__('Leave empty for both.')),
                Select::make('metro_ids')->label(__('Only in these hubs'))->options($metros)->multiple()
                    ->helperText(__('Leave empty to show everywhere.')),
            ]),
            Section::make(__('What'))->columns(2)->schema([
                TextInput::make('advertiser')->required()->maxLength(120),
                TextInput::make('headline')->required()->maxLength(120),
                Textarea::make('body')->maxLength(300)->columnSpanFull(),
                TextInput::make('url')->label(__('Link'))->url()->required()->maxLength(1000),
                TextInput::make('cta_label')->label(__('Button text'))->maxLength(40)->placeholder(__('Learn more')),
                FileUpload::make('image_path')->label(__('Logo or image'))->image()->disk('public')->directory('placements')->maxSize(1024)->columnSpanFull(),
            ]),
            Section::make(__('When'))->columns(3)->schema([
                DatePicker::make('starts_on')->required()->default(now()),
                DatePicker::make('ends_on')->afterOrEqual('starts_on'),
                TextInput::make('weight')->numeric()->minValue(1)->maxValue(100)->default(1)
                    ->helperText(__('Share of views when several run in one slot.')),
                Toggle::make('is_active')->default(true),
            ]),
            Section::make(__('Rules'))->schema([
                Placeholder::make('rules')->hiddenLabel()->content(__(
                    'Not allowed: alcohol, tobacco, gambling, dating, adult content, payday loans, crypto schemes, and religious or political promotion. '
                    .'Remittance and money partners must be licensed money transmitters. No ads may look like members’ ads.'
                )),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('advertiser')->searchable()->description(fn (Placement $record) => $record->headline),
                TextColumn::make('slot')->formatStateUsing(fn (string $state) => config("funasia.sponsors.slots.{$state}.label", $state))->wrap(),
                TextColumn::make('starts_on')->date('j M Y')->description(fn (Placement $record) => $record->ends_on ? __('to :date', ['date' => $record->ends_on->format('j M Y')]) : __('no end')),
                TextColumn::make('impressions')->label(__('Views'))->numeric()->sortable(),
                TextColumn::make('clicks')->numeric()->sortable()->description(fn (Placement $record) => $record->ctr()),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([SelectFilter::make('slot')->options(array_map(fn (array $s) => $s['label'], config('funasia.sponsors.slots')))])
            ->recordActions([
                Action::make('qr')->label(__('QR code'))->icon(Heroicon::OutlinedQrCode)
                    ->action(fn (Placement $record) => response()->streamDownload(
                        function () use ($record) {
                            echo $record->qrSvg();
                        },
                        'funasia-qr-'.$record->id.'.svg',
                        ['Content-Type' => 'image/svg+xml'],
                    )),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlacements::route('/'),
            'create' => CreatePlacement::route('/create'),
            'edit' => EditPlacement::route('/{record}/edit'),
        ];
    }
}
