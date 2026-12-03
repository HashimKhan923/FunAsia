<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SuperAdminOnly;
use App\Filament\Resources\StaffActivityResource\Pages\ListStaffActivities;
use App\Models\StaffActivity;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Who did what in the admin panel (read-only, super admins only). */
class StaffActivityResource extends Resource
{
    use SuperAdminOnly;

    protected static ?string $model = StaffActivity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $modelLabel = 'activity';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->dateTime('j M Y, H:i')->description(fn (StaffActivity $record) => $record->created_at->diffForHumans()),
                TextColumn::make('user.name')->label(__('Staff'))->description(fn (StaffActivity $record) => $record->user?->email)->placeholder(__('System')),
                TextColumn::make('action')->badge()->color(fn (string $state) => match ($state) {
                    'deleted', 'banned' => 'danger',
                    'suspended', 'refunded' => 'warning',
                    'created' => 'success',
                    'role', 'settings' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('summary')->wrap()->searchable()
                    ->description(fn (StaffActivity $record) => $record->fields ? __('Fields: :list', ['list' => implode(', ', array_slice($record->fields, 0, 8))]) : null),
                TextColumn::make('ip')->label(__('IP'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_id')->label(__('Staff'))
                    ->options(fn () => User::query()->whereHas('roles')->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('action')->options([
                    'created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted', 'suspended' => 'Suspended', 'unsuspended' => 'Suspension lifted',
                    'banned' => 'Banned', 'unbanned' => 'Unbanned', 'verified' => 'Email verified', 'role' => 'Staff role', 'refunded' => 'Refunded', 'settings' => 'Settings',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStaffActivities::route('/')];
    }
}
