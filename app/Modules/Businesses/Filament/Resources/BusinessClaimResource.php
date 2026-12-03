<?php

namespace App\Modules\Businesses\Filament\Resources;

use App\Models\User;
use App\Modules\Businesses\Filament\Resources\BusinessClaimResource\Pages\ListBusinessClaims;
use App\Modules\Businesses\Models\BusinessClaim;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** "This is my business" claims, approved by staff after checking the evidence. */
class BusinessClaimResource extends Resource
{
    protected static ?string $model = BusinessClaim::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?string $navigationLabel = 'Business claims';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $pending = BusinessClaim::query()->where('status', BusinessClaim::PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['business', 'user']))
            ->columns([
                TextColumn::make('business.name')->label(__('Business'))
                    ->description(fn (BusinessClaim $record) => $record->business->address ?? '')
                    ->url(fn (BusinessClaim $record) => $record->business->url(), shouldOpenInNewTab: true)
                    ->wrap(),
                TextColumn::make('user.name')->label(__('Claimed by'))->description(fn (BusinessClaim $record) => $record->user->email ?? ''),
                TextColumn::make('role'),
                TextColumn::make('evidence')->wrap()->limit(160),
                TextColumn::make('created_at')->label(__('Sent'))->since()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    BusinessClaim::APPROVED => 'success',
                    BusinessClaim::REJECTED => 'danger',
                    default => 'warning',
                }),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('Approve'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (BusinessClaim $record) => $record->status === BusinessClaim::PENDING)
                    ->requiresConfirmation()
                    ->modalDescription(__('The claimant becomes the owner and can edit the listing. Other pending claims are closed.'))
                    ->action(function (BusinessClaim $record) {
                        $record->approve(self::moderator());
                        Notification::make()->title(__('Claim approved'))->success()->send();
                    }),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (BusinessClaim $record) => $record->status === BusinessClaim::PENDING)
                    ->schema([Textarea::make('note')->label(__('Reason shown to the claimant'))->maxLength(255)])
                    ->action(function (BusinessClaim $record, array $data) {
                        $record->reject(self::moderator(), $data['note'] ?? null);
                        Notification::make()->title(__('Claim rejected'))->success()->send();
                    }),
            ])
            ->emptyStateHeading(__('No claims waiting'))
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge);
    }

    private static function moderator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public static function getPages(): array
    {
        return ['index' => ListBusinessClaims::route('/')];
    }
}
