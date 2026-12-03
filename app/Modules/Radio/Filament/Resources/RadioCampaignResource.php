<?php

namespace App\Modules\Radio\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Billing\Contracts\OfflinePayments;
use App\Modules\Radio\Filament\Resources\RadioCampaignResource\Pages\ListRadioCampaigns;
use App\Modules\Radio\Models\RadioCampaign;
use App\Modules\Radio\Notifications\RadioAdUpdate;
use App\Modules\Radio\Services\RadioDesk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Voice ads: listen, approve, take payment, download for the playout system, log what aired.
 */
class RadioCampaignResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = RadioCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSpeakerWave;

    protected static string|UnitEnum|null $navigationGroup = 'Radio';

    protected static ?string $navigationLabel = 'Voice ads';

    protected static ?string $modelLabel = 'voice ad';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $n = RadioCampaign::query()->where('status', RadioCampaign::REVIEW)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'station'])->withSum('airings', 'spots'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('business_name')->label(__('Advertiser'))->searchable()->weight('bold')
                    ->description(fn (RadioCampaign $record) => $record->phone)->tooltip(fn (RadioCampaign $record) => $record->user?->email),
                TextColumn::make('package')->formatStateUsing(fn (RadioCampaign $record) => $record->packageLabel().', '.trans_choice(':count week|:count weeks', $record->weeks).', '.$record->amount())
                    ->description(fn (RadioCampaign $record) => ($record->station->name ?? __('Any station')).' · '.($record->audio_path ? __('recording ready') : ($record->voice === 'studio' ? __('we record it') : __('no recording')))),
                TextColumn::make('starts_on')->label(__('Dates'))->date('j M')->description(fn (RadioCampaign $record) => __('to :date', ['date' => $record->ends_on->format('j M Y')]))->sortable(),
                TextColumn::make('aired')->state(fn (RadioCampaign $record) => ((int) $record->airings_sum_spots).' / '.$record->spotsBooked())
                    ->description(fn (RadioCampaign $record) => __(':count web plays', ['count' => $record->web_plays])),
                TextColumn::make('status')->badge()->formatStateUsing(fn (RadioCampaign $record) => $record->status === RadioCampaign::APPROVED ? __('Waiting for payment') : $record->stageLabel())->color(fn (RadioCampaign $record) => $record->stageColor()),
            ])
            ->recordActions([
                Action::make('listen')->label(__('Listen'))->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (RadioCampaign $record) => $record->audio_path !== null)
                    ->url(fn (RadioCampaign $record) => route('radio-ads.audio', $record), shouldOpenInNewTab: true),
                Action::make('approve')->label(__('Approve'))->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (RadioCampaign $record) => $record->canBeEdited())
                    ->requiresConfirmation()->modalDescription(__('The customer is asked to pay. The ad is booked as soon as they do.'))
                    ->action(function (RadioCampaign $record) {
                        $record->forceFill(['approved_at' => now()]);
                        self::move($record, RadioCampaign::APPROVED, null);
                    }),
                Action::make('logSpots')->label(__('Log aired spots'))->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->visible(fn (RadioCampaign $record) => $record->status === RadioCampaign::BOOKED)
                    ->schema([
                        DatePicker::make('aired_on')->label(__('Day'))->required()->default(now())->maxDate(now()),
                        TextInput::make('spots')->label(__('Times played'))->required()->integer()->minValue(1)->maxValue(200),
                        TextInput::make('note')->maxLength(200)->placeholder(__('Morning show and drive time')),
                    ])
                    ->action(function (RadioCampaign $record, array $data) {
                        $record->airings()->create([...$data, 'logged_by' => auth()->id()]);
                        Notification::make()->success()->title(__('Logged. The customer sees it in their account.'))->send();
                    }),
                ActionGroup::make([
                    Action::make('script')->label(__('Script and notes'))->icon(Heroicon::OutlinedDocumentText)
                        ->modalDescription(fn (RadioCampaign $record) => $record->script ?: __('No script was given.'))
                        ->modalSubmitAction(false),
                    Action::make('download')->label(__('Download recording'))->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (RadioCampaign $record) => $record->audio_path !== null)
                        ->action(fn (RadioCampaign $record) => Storage::disk(RadioCampaign::DISK)->download(
                            (string) $record->audio_path,
                            str($record->business_name)->slug().'-'.$record->id.'.'.pathinfo((string) $record->audio_path, PATHINFO_EXTENSION),
                        )),
                    Action::make('upload')->label(__('Upload final recording'))->icon(Heroicon::OutlinedArrowUpTray)
                        ->visible(fn (RadioCampaign $record) => ! in_array($record->status, [RadioCampaign::REJECTED, RadioCampaign::STOPPED], true))
                        ->schema([FileUpload::make('audio')->required()->disk(RadioCampaign::DISK)->directory('radio-ads')->visibility('private')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a'])->maxSize((int) config('funasia.billing.radio.max_upload_kb'))])
                        ->action(function (RadioCampaign $record, array $data) {
                            if ($record->audio_path) {
                                Storage::disk(RadioCampaign::DISK)->delete($record->audio_path);
                            }
                            $record->update(['audio_path' => $data['audio']]);
                            Notification::make()->success()->title(__('Recording saved'))->send();
                        }),
                    Action::make('markPaid')->label(__('Paid outside the site'))->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (RadioCampaign $record) => $record->status === RadioCampaign::APPROVED)
                        ->requiresConfirmation()->modalDescription(__('Use this for cash, cheque or bank transfer. It books the ad and counts in Payments.'))
                        ->action(function (RadioCampaign $record) {
                            DB::transaction(function () use ($record) {
                                app(OfflinePayments::class)->record($record->user_id, 'radio', $record->package, 'radio_ad', $record->id, $record->business_name, $record->amount_cents, $record->currency);
                                app(RadioDesk::class)->markPaid($record->id);
                            });
                            Notification::make()->success()->title(__('Booked'))->send();
                        }),
                    Action::make('changes')->label(__('Ask for changes'))->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(fn (RadioCampaign $record) => $record->canBeEdited())
                        ->schema([Textarea::make('note')->label(__('What should change?'))->required()->maxLength(500)])
                        ->action(fn (RadioCampaign $record, array $data) => self::move($record, RadioCampaign::CHANGES, $data['note'])),
                    Action::make('reject')->label(__('Reject'))->icon(Heroicon::OutlinedXMark)->color('danger')
                        ->visible(fn (RadioCampaign $record) => in_array($record->status, [RadioCampaign::REVIEW, RadioCampaign::CHANGES, RadioCampaign::APPROVED], true))
                        ->schema([Textarea::make('note')->label(__('Reason shown to the customer'))->required()->maxLength(500)])
                        ->action(fn (RadioCampaign $record, array $data) => self::move($record, RadioCampaign::REJECTED, $data['note'])),
                    Action::make('stop')->label(__('Take off air'))->icon(Heroicon::OutlinedStop)->color('danger')
                        ->visible(fn (RadioCampaign $record) => in_array($record->stage(), ['scheduled', 'on_air'], true))
                        ->schema([Textarea::make('note')->label(__('Reason shown to the customer'))->required()->maxLength(500)])
                        ->modalDescription(__('This does not refund the customer. Refunds are in Payments.'))
                        ->action(fn (RadioCampaign $record, array $data) => self::move($record, RadioCampaign::STOPPED, $data['note'])),
                ]),
            ])
            ->emptyStateHeading(__('No voice ads here'))
            ->emptyStateDescription(__('Customers book them at /advertise.'));
    }

    private static function move(RadioCampaign $record, string $status, ?string $note): void
    {
        $record->forceFill(['status' => $status, 'staff_note' => $note])->save();
        $record->user?->notify(new RadioAdUpdate($record));
        Notification::make()->success()->title(__('Saved. The customer has been told.'))->send();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListRadioCampaigns::route('/')];
    }
}
