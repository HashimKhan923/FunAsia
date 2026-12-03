<?php

namespace App\Modules\Trust\Filament\Resources;

use App\Models\User;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Contracts\ListingModerator;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportStatus;
use App\Modules\Trust\Enums\ReportSubject;
use App\Modules\Trust\Filament\Resources\ReportResource\Pages\ListReports;
use App\Modules\Trust\Models\Report;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Reports queue (master plan, section 9: reports reviewed within 4 hours).
 */
class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Posts';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $open = Report::query()->where('status', ReportStatus::Open)->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdue = Report::query()
            ->where('status', ReportStatus::Open)
            ->where('created_at', '<', now()->subHours((int) config('funasia.listings.review_sla_hours')))
            ->exists();

        return $overdue ? 'danger' : 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['reporter', 'subjectUser']))
            ->columns([
                TextColumn::make('reason')
                    ->badge()
                    ->formatStateUsing(fn (ReportReason $state) => $state->label())
                    ->color(fn (ReportReason $state) => $state->isUrgent() ? 'danger' : 'warning'),
                TextColumn::make('subject')
                    ->label(__('Reported'))
                    ->state(fn (Report $record) => self::subjectLabel($record))
                    ->description(fn (Report $record) => $record->subject_type->label().' · '.($record->subjectUser->name ?? __('unknown user')))
                    ->url(fn (Report $record) => self::subjectUrl($record), shouldOpenInNewTab: true)
                    ->wrap(),
                TextColumn::make('details')->limit(80)->wrap()->placeholder('—')->color('gray'),
                TextColumn::make('reporter.name')->label(__('By'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('Reported'))
                    ->since()
                    ->sortable()
                    ->color(fn (Report $record) => $record->isOverdue() ? 'danger' : null)
                    ->icon(fn (Report $record) => $record->isOverdue() ? Heroicon::OutlinedClock : null),
                TextColumn::make('resolution')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('subject_type')->label(__('Type'))->options(array_column(array_map(fn (ReportSubject $s) => ['v' => $s->value, 'l' => $s->label()], ReportSubject::cases()), 'l', 'v')),
                SelectFilter::make('reason')->options(ReportReason::options()),
            ])
            ->recordActions([
                self::takeDownAction(),
                self::closeAction('resolve', __('Resolve'), ReportStatus::Resolved, 'success'),
                self::closeAction('dismiss', __('Dismiss'), ReportStatus::Dismissed, 'gray'),
            ])
            ->emptyStateHeading(__('No open reports'))
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge)
            ->poll('30s');
    }

    private static function takeDownAction(): Action
    {
        return Action::make('takeDown')
            ->label(__('Take down ad'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Report $record) => $record->subject_type === ReportSubject::Listing && $record->status === ReportStatus::Open)
            ->requiresConfirmation()
            ->modalDescription(__('The ad is removed, the owner is emailed the reason, and every open report on it is resolved.'))
            ->schema([Textarea::make('note')->label(__('Note to the owner (optional)'))->maxLength(500)])
            ->action(function (Report $record, array $data, ListingModerator $moderator) {
                $reason = match ($record->reason) {
                    ReportReason::Scam => 'scam',
                    ReportReason::Prohibited => 'prohibited',
                    ReportReason::Discriminatory => 'discriminatory',
                    ReportReason::Spam => 'duplicate',
                    default => 'other',
                };
                $moderator->takeDown($record->subject_id, self::moderator(), $reason, $data['note'] ?? null);

                Report::query()
                    ->where('subject_type', ReportSubject::Listing)
                    ->where('subject_id', $record->subject_id)
                    ->where('status', ReportStatus::Open)
                    ->update(['status' => ReportStatus::Resolved, 'resolution' => __('Ad taken down'), 'resolved_by' => self::moderator()->id, 'resolved_at' => now()]);

                Notification::make()->title(__('Ad taken down'))->success()->send();
            });
    }

    private static function closeAction(string $name, string $label, ReportStatus $status, string $color): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->visible(fn (Report $record) => $record->status === ReportStatus::Open)
            ->schema([Textarea::make('resolution')->label(__('What was done?'))->maxLength(255)->required($status === ReportStatus::Resolved)])
            ->action(function (Report $record, array $data) use ($status) {
                $record->update([
                    'status' => $status,
                    'resolution' => $data['resolution'] ?? null,
                    'resolved_by' => self::moderator()->id,
                    'resolved_at' => now(),
                ]);
                Notification::make()->title(__('Report closed'))->success()->send();
            });
    }

    private static function subjectLabel(Report $record): string
    {
        return match ($record->subject_type) {
            ReportSubject::Listing => app(ListingDirectory::class)->summary($record->subject_id)->title ?? __('Deleted ad'),
            ReportSubject::User => $record->subjectUser->name ?? __('Deleted user'),
            ReportSubject::Message => __('Message from :name', ['name' => $record->subjectUser->name ?? __('unknown')]),
            ReportSubject::Question => __('Question #:id', ['id' => $record->subject_id]),
            ReportSubject::Answer => __('Answer #:id', ['id' => $record->subject_id]),
        };
    }

    private static function subjectUrl(Report $record): ?string
    {
        return match ($record->subject_type) {
            ReportSubject::Listing => app(ListingDirectory::class)->summary($record->subject_id)?->url,
            ReportSubject::Question => route('ask.go', $record->subject_id),
            ReportSubject::Answer => route('ask.answer', $record->subject_id),
            default => null,
        };
    }

    private static function moderator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public static function getPages(): array
    {
        return ['index' => ListReports::route('/')];
    }
}
