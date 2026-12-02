<?php

namespace App\Modules\Sponsors\Filament\Resources\PlacementResource\Pages;

use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Sponsors\Actions\CreateRadioBundle;
use App\Modules\Sponsors\Filament\Resources\PlacementResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPlacements extends ListRecords
{
    protected static string $resource = PlacementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('radioBundle')
                ->label(__('Radio + digital bundle'))
                ->icon(Heroicon::OutlinedRadio)
                ->modalDescription(__('For radio advertisers (invoiced by the sales team): Premium plan for their business, a home page banner in their hub, and a QR code to read out or print.'))
                ->schema([
                    Select::make('business_id')->label(__('Business'))->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search) => app(BusinessPlans::class)->search($search))
                        ->getOptionLabelUsing(fn ($value) => app(BusinessPlans::class)->nameOf((int) $value)),
                    Select::make('months')->options([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '12 months'])->default(3)->required(),
                    TextInput::make('headline')->required()->maxLength(120)->placeholder(__('As heard on FunAsia radio')),
                    Textarea::make('body')->maxLength(300),
                    FileUpload::make('image_path')->label(__('Logo'))->image()->disk('public')->directory('placements')->maxSize(1024),
                ])
                ->action(function (array $data, CreateRadioBundle $bundle) {
                    $placement = $bundle->handle((int) $data['business_id'], (int) $data['months'], $data['headline'], $data['body'] ?? null, $data['image_path'] ?? null);
                    Notification::make()->success()
                        ->title(__('Bundle created'))
                        ->body(__('Premium and the banner run until :date. Download the QR code from the Placements list.', ['date' => $placement->ends_on?->format('j M Y')]))
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
