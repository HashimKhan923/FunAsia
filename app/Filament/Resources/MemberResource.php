<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\Resources\MemberResource\Pages\ListMembers;
use App\Models\StaffActivity;
use App\Models\User;
use App\Modules\Listings\Contracts\ListingModerator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Members: find anyone, suspend or ban them, verify an email by hand. Staff roles can only
 * be changed by a super admin. Nobody can act on themselves, and admins cannot act on staff.
 */
class MemberResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?string $navigationLabel = 'Members';

    protected static ?string $modelLabel = 'member';

    protected static ?int $navigationSort = 1;

    /** May the signed-in staff member act on this account? */
    public static function canActOn(User $member): bool
    {
        $staff = auth()->user();
        if (! $staff instanceof User || $staff->is($member)) {
            return false;
        }

        return $staff->isSuperAdmin() || ! $member->isStaff();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (User $record) => $record->email),
                TextColumn::make('email')->searchable()->hidden(),
                TextColumn::make('roles.name')->label(__('Staff role'))->badge()->color(fn (string $state) => match ($state) {
                    User::ROLE_SUPER_ADMIN => 'danger',
                    User::ROLE_ADMIN => 'warning',
                    default => 'info',
                })->placeholder('—'),
                TextColumn::make('status')->label(__('Account'))->badge()
                    ->state(fn (User $record) => $record->isBanned() ? 'Banned' : ($record->isSuspended() ? 'Suspended' : 'Active'))
                    ->color(fn (string $state) => match ($state) {
                        'Banned' => 'danger',
                        'Suspended' => 'warning',
                        default => 'success',
                    })
                    ->description(fn (User $record) => $record->isSuspended() ? __('until :date', ['date' => $record->suspended_until?->format('j M Y')]) : null),
                TextColumn::make('email_verified_at')->label(__('Email'))->state(fn (User $record) => $record->hasVerifiedEmail() ? 'Verified' : 'Not verified')
                    ->badge()->color(fn (string $state) => $state === 'Verified' ? 'success' : 'gray'),
                TextColumn::make('plus_until')->label(__('Plus'))->state(fn (User $record) => $record->isPlus() ? 'Plus' : null)->badge()->color('warning')->placeholder('—'),
                TextColumn::make('created_at')->label(__('Joined'))->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Account'))
                    ->options(['active' => 'Active', 'suspended' => 'Suspended', 'banned' => 'Banned', 'staff' => 'Staff only'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'banned' => $query->whereNotNull('banned_at'),
                        'suspended' => $query->whereNull('banned_at')->where('suspended_until', '>', now()),
                        'active' => $query->whereNull('banned_at')->where(fn (Builder $q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())),
                        'staff' => $query->whereHas('roles'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('suspend')->label(__('Suspend'))->icon(Heroicon::OutlinedPauseCircle)->color('warning')
                        ->visible(fn (User $record) => self::canActOn($record) && ! $record->isBanned())
                        ->schema([
                            Select::make('days')->label(__('For'))->options([1 => '1 day', 3 => '3 days', 7 => '7 days', 30 => '30 days', 90 => '90 days'])->default(7)->required(),
                            Textarea::make('reason')->label(__('Reason (staff only)'))->required()->maxLength(500),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->forceFill(['suspended_until' => now()->addDays((int) $data['days']), 'moderation_note' => $data['reason']])->saveQuietly();
                            StaffActivity::record('suspended', "Suspended {$record->email} for {$data['days']} days: {$data['reason']}", $record);
                            Notification::make()->title(__('Member suspended'))->success()->send();
                        }),
                    Action::make('unsuspend')->label(__('Lift suspension'))->icon(Heroicon::OutlinedPlayCircle)
                        ->visible(fn (User $record) => self::canActOn($record) && $record->isSuspended())
                        ->requiresConfirmation()
                        ->action(function (User $record) {
                            $record->forceFill(['suspended_until' => null])->saveQuietly();
                            StaffActivity::record('unsuspended', "Lifted the suspension of {$record->email}", $record);
                        }),
                    Action::make('ban')->label(__('Ban'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                        ->visible(fn (User $record) => self::canActOn($record) && ! $record->isBanned())
                        ->modalDescription(__('Closes the account: they are signed out and cannot sign in again.'))
                        ->schema([
                            Textarea::make('reason')->label(__('Reason (staff only)'))->required()->maxLength(500),
                            Toggle::make('take_down')->label(__('Also take down all their live ads'))->default(true),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->forceFill(['banned_at' => now(), 'moderation_note' => $data['reason']])->saveQuietly();
                            $removed = 0;
                            $staff = auth()->user();
                            if (($data['take_down'] ?? false) && $staff instanceof User) {
                                $removed = app(ListingModerator::class)->takeDownAllBy($record->id, $staff, 'other', __('The account was closed.'));
                            }
                            StaffActivity::record('banned', "Banned {$record->email} ({$removed} ads taken down): {$data['reason']}", $record);
                            Notification::make()->title(__('Member banned'))->body(trans_choice(':count ad taken down|:count ads taken down', $removed))->success()->send();
                        }),
                    Action::make('unban')->label(__('Unban'))->icon(Heroicon::OutlinedArrowPath)
                        ->visible(fn (User $record) => self::canActOn($record) && $record->isBanned())
                        ->requiresConfirmation()
                        ->modalDescription(__('They can sign in again. Ads taken down stay down.'))
                        ->action(function (User $record) {
                            $record->forceFill(['banned_at' => null])->saveQuietly();
                            StaffActivity::record('unbanned', "Unbanned {$record->email}", $record);
                        }),
                    Action::make('verify')->label(__('Mark email verified'))->icon(Heroicon::OutlinedCheckBadge)
                        ->visible(fn (User $record) => self::canActOn($record) && ! $record->hasVerifiedEmail())
                        ->requiresConfirmation()
                        ->action(function (User $record) {
                            $record->forceFill(['email_verified_at' => now()])->saveQuietly();
                            StaffActivity::record('verified', "Marked the email of {$record->email} as verified", $record);
                        }),
                    Action::make('role')->label(__('Staff role'))->icon(Heroicon::OutlinedKey)->color('gray')
                        ->visible(fn (User $record) => self::canActOn($record) && auth()->user() instanceof User && auth()->user()->isSuperAdmin())
                        ->fillForm(fn (User $record) => ['role' => $record->roles->first()->name ?? 'none'])
                        ->schema([
                            Select::make('role')->options([
                                'none' => 'Member (no staff role)',
                                User::ROLE_MODERATOR => 'Moderator: moderation screens',
                                User::ROLE_ADMIN => 'Admin: also money, directory, members',
                                User::ROLE_SUPER_ADMIN => 'Super admin: everything',
                            ])->required(),
                        ])
                        ->action(function (User $record, array $data) {
                            abort_unless(auth()->user() instanceof User && auth()->user()->isSuperAdmin(), 403);
                            $record->syncRoles($data['role'] === 'none' ? [] : [$data['role']]);
                            StaffActivity::record('role', "Set the staff role of {$record->email} to {$data['role']}", $record);
                            Notification::make()->title(__('Role saved'))->success()->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMembers::route('/')];
    }
}
