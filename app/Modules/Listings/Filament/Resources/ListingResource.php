<?php

namespace App\Modules\Listings\Filament\Resources;

use App\Models\User;
use App\Modules\Listings\Actions\ModerateListing;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Filament\Resources\ListingResource\Pages\ListListings;
use App\Modules\Listings\Filament\Resources\ListingResource\Pages\ViewListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingStatusChange;
use App\Modules\Listings\Support\ListingPresenter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * The moderation queue (master plan, sections 6 and 9).
 */
class ListingResource extends Resource
{
    protected static ?string $model = Listing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Posts';

    protected static ?string $navigationLabel = 'Posts';

    protected static ?string $modelLabel = 'ad';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    /** Pending count in the sidebar; red when anything is past the review target. */
    public static function getNavigationBadge(): ?string
    {
        $pending = Listing::query()->where('status', ListingStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdue = Listing::query()
            ->where('status', ListingStatus::Pending)
            ->where('submitted_at', '<', now()->subHours(config('funasia.listings.review_sla_hours')))
            ->exists();

        return $overdue ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Ads waiting for review');
    }

    // ---- Shared actions ------------------------------------------------------

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label(__('Approve'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->authorize('moderate')
            ->visible(fn (Listing $record) => $record->status === ListingStatus::Pending)
            ->action(function (Listing $record, ModerateListing $moderate) {
                $moderate->approve($record, self::moderator());
                Notification::make()->title(__('Approved: :title', ['title' => $record->title]))->success()->send();
            });
    }

    /** Reject a pending ad, or take down a live one. Always with a reason the owner will see. */
    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(fn (Listing $record) => $record->status === ListingStatus::Live ? __('Take down') : __('Reject'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->authorize('moderate')
            ->visible(fn (Listing $record) => in_array($record->status, [ListingStatus::Pending, ListingStatus::Live], true))
            ->modalDescription(__('The owner gets an email with the reason. This cannot be undone.'))
            ->schema([
                Select::make('reason')
                    ->label(__('Reason'))
                    ->options(RejectionReason::options())
                    ->default(fn (Listing $record) => self::suggestedReason($record)?->value)
                    ->required(),
                Textarea::make('note')
                    ->label(__('Note to the owner (optional)'))
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (Listing $record, array $data, ModerateListing $moderate) {
                $moderate->reject($record, self::moderator(), RejectionReason::from($data['reason']), $data['note'] ?? null);
                Notification::make()->title(__('Removed: :title', ['title' => $record->title]))->success()->send();
            });
    }

    public static function openPublicPageAction(): Action
    {
        return Action::make('openPublicPage')
            ->label(__('Open public page'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->url(fn (Listing $record) => app(ListingPresenter::class)->url($record), shouldOpenInNewTab: true);
    }

    // ---- Table ---------------------------------------------------------------

    public static function table(Table $table): Table
    {
        $presenter = app(ListingPresenter::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['coverPhoto', 'user']))
            ->columns([
                ImageColumn::make('coverPhoto.thumb_path')
                    ->label('')
                    ->disk(config('funasia.listings.photos.disk'))
                    ->imageSize(56),
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn (Listing $record) => mb_strlen($record->title) > 50 ? $record->title : null)
                    ->weight('medium')
                    ->description(fn (Listing $record) => collect([
                        $record->formattedPrice(),
                        $presenter->category($record->category_id)?->name,
                        $presenter->placeName($record),
                    ])->filter()->implode(' · ')),
                TextColumn::make('moderation_flags')
                    ->label(__('Flags'))
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ScreeningFlag::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => ScreeningFlag::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('user.name')
                    ->label(__('Owner'))
                    ->tooltip(fn (Listing $record) => $record->user->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('submitted_at')
                    ->label(__('Waiting'))
                    ->since()
                    ->sortable()
                    ->color(fn (Listing $record) => $record->isOverdueForReview() ? 'danger' : null)
                    ->icon(fn (Listing $record) => $record->isOverdueForReview() ? Heroicon::OutlinedClock : null)
                    ->tooltip(fn (Listing $record) => $record->isOverdueForReview()
                        ? __('Past the :hours-hour review target', ['hours' => config('funasia.listings.review_sla_hours')])
                        : null),
                TextColumn::make('status')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->badge()
                    ->formatStateUsing(fn (ListingStatus $state) => ucfirst($state->value))
                    ->color(fn (ListingStatus $state) => match ($state) {
                        ListingStatus::Pending => 'warning',
                        ListingStatus::Live => 'success',
                        ListingStatus::Removed => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                TernaryFilter::make('flagged')
                    ->label(__('Flagged by pre-screen'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereJsonLength('moderation_flags', '>', 0),
                        false: fn (Builder $query) => $query->where(fn (Builder $q) => $q
                            ->whereNull('moderation_flags')
                            ->orWhereJsonLength('moderation_flags', 0)),
                    ),
            ])
            // Clicking a row opens the full review page (recordUrl below).
            ->recordActions([
                self::approveAction(),
                self::rejectAction(),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label(__('Approve selected'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(__('Only ads still waiting for review are approved. Flagged ads deserve a closer look first.'))
                    ->action(function (Collection $records, ModerateListing $moderate) {
                        $approved = 0;
                        foreach ($records as $record) {
                            if ($record instanceof Listing && $record->status === ListingStatus::Pending && self::moderator()->can('moderate', $record)) {
                                $moderate->approve($record, self::moderator());
                                $approved++;
                            }
                        }
                        Notification::make()->title(trans_choice(':count ad approved|:count ads approved', $approved))->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->recordUrl(fn (Listing $record) => self::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('Nothing to review'))
            ->emptyStateDescription(__('New ads appear here as soon as they are submitted.'))
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge)
            ->poll('30s');
    }

    // ---- Review page ---------------------------------------------------------

    public static function infolist(Schema $schema): Schema
    {
        $presenter = app(ListingPresenter::class);

        return $schema->components([
            Section::make(__('Pre-screen'))
                ->description(__('Automatic checks. They are prompts, not decisions.'))
                ->visible(fn (Listing $record) => $record->flags() !== [])
                ->schema([
                    TextEntry::make('moderation_flags')
                        ->hiddenLabel()
                        ->badge()
                        ->formatStateUsing(fn (string $state) => ScreeningFlag::tryFrom($state)?->label() ?? $state)
                        ->color(fn (string $state) => ScreeningFlag::tryFrom($state)?->color() ?? 'gray'),
                    TextEntry::make('flag_guidance')
                        ->label(__('What to check'))
                        ->state(fn (Listing $record) => array_map(fn (ScreeningFlag $flag) => $flag->guidance(), $record->flags()))
                        ->listWithLineBreaks()
                        ->bulleted(),
                ])
                ->columnSpanFull(),

            Grid::make(3)->columnSpanFull()->schema([
                Section::make(__('The ad'))
                    ->columnSpan(2)
                    ->schema([
                        ImageEntry::make('photos.path')
                            ->hiddenLabel()
                            ->disk(config('funasia.listings.photos.disk'))
                            ->imageHeight(180)
                            ->stacked(false)
                            ->visible(fn (Listing $record) => $record->photos()->exists()),
                        TextEntry::make('title')->size('lg')->weight('bold'),
                        Grid::make(3)->schema([
                            TextEntry::make('price')
                                ->state(fn (Listing $record) => $record->formattedPrice() ?? __('No price')),
                            TextEntry::make('category')
                                ->state(fn (Listing $record) => $presenter->category($record->category_id)?->name),
                            TextEntry::make('place')
                                ->label(__('Area'))
                                ->state(fn (Listing $record) => $presenter->placeName($record)),
                        ]),
                        KeyValueEntry::make('facts')
                            ->label(__('Details'))
                            ->state(fn (Listing $record) => $presenter->facts($record))
                            ->keyLabel(__('Field'))
                            ->valueLabel(__('Value'))
                            ->visible(fn (Listing $record) => $presenter->facts($record) !== []),
                        TextEntry::make('description')->prose()->extraAttributes(['class' => 'whitespace-pre-line']),
                    ]),

                Section::make(__('Owner'))
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('user.name')->label(__('Name')),
                        TextEntry::make('user.email')->label(__('Email'))->copyable(),
                        TextEntry::make('user.email_verified_at')
                            ->label(__('Email verified'))
                            ->state(fn (Listing $record) => $record->user->hasVerifiedEmail() ? __('Yes') : __('No'))
                            ->badge()
                            ->color(fn (string $state) => $state === __('Yes') ? 'success' : 'danger'),
                        TextEntry::make('user.created_at')->label(__('Member since'))->since(),
                        TextEntry::make('owner_history')
                            ->label(__('Their ads'))
                            ->state(function (Listing $record) {
                                $ads = Listing::query()->withTrashed()->where('user_id', $record->user_id);
                                $rejected = ListingStatusChange::query()
                                    ->whereIn('listing_id', (clone $ads)->select('id'))
                                    ->whereNotNull('reason_code')
                                    ->count();

                                return __(':total total, :rejected rejected or taken down', ['total' => $ads->count(), 'rejected' => $rejected]);
                            }),
                        TextEntry::make('submitted_at')->label(__('Submitted'))->since()->placeholder('—'),
                    ]),
            ]),

            Section::make(__('History'))
                ->collapsed()
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('statusChanges')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('to_status')
                                ->label(__('Change'))
                                ->state(fn (ListingStatusChange $record) => ($record->from_status->value ?? '—').' → '.$record->to_status->value),
                            TextEntry::make('actor')
                                ->label(__('By'))
                                ->state(fn (ListingStatusChange $record) => $record->user_id
                                    ? (User::query()->find($record->user_id)->name ?? __('Deleted user'))
                                    : __('System')),
                            TextEntry::make('reason_code')
                                ->label(__('Reason'))
                                ->state(fn (ListingStatusChange $record) => $record->reason_code?->label() ?? $record->reason)
                                ->placeholder('—'),
                            TextEntry::make('created_at')->label(__('When'))->dateTime(),
                        ])
                        ->columns(4),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListListings::route('/'),
            'view' => ViewListing::route('/{record}'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /** Pre-fill the reject form from the most serious flag. */
    private static function suggestedReason(Listing $record): ?RejectionReason
    {
        return match ($record->flags()[0] ?? null) {
            ScreeningFlag::Discriminatory => RejectionReason::Discriminatory,
            ScreeningFlag::Scam => RejectionReason::Scam,
            ScreeningFlag::Prohibited => RejectionReason::Prohibited,
            default => null,
        };
    }

    private static function moderator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
