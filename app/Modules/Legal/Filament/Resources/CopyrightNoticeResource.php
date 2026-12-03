<?php

namespace App\Modules\Legal\Filament\Resources;

use App\Models\User;
use App\Modules\Legal\Filament\Resources\CopyrightNoticeResource\Pages\ListCopyrightNotices;
use App\Modules\Legal\Models\CopyrightNotice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * DMCA notices. Staff remove the material (from the Ads or Reports queue), then mark the
 * notice "Removed"; or "Rejected" when it is incomplete or not about FunAsia content.
 */
class CopyrightNoticeResource extends Resource
{
    protected static ?string $model = CopyrightNotice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Legal and safety';

    protected static ?string $navigationLabel = 'Copyright notices';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $open = CopyrightNotice::query()->where('status', 'open')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->description(fn (CopyrightNotice $record) => $record->email),
                TextColumn::make('work')->limit(100)->wrap(),
                TextColumn::make('urls')->label(__('Links'))->formatStateUsing(fn (CopyrightNotice $record) => implode("\n", $record->urlList()))->wrap()->limit(200),
                TextColumn::make('created_at')->label(__('Received'))->since()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'removed' => 'success',
                    'rejected' => 'gray',
                    default => 'warning',
                }),
            ])
            ->filters([SelectFilter::make('status')->options(['open' => 'Open', 'removed' => 'Removed', 'rejected' => 'Rejected'])])
            ->recordActions([
                self::close('removed', __('Material removed'), 'success'),
                self::close('rejected', __('Reject'), 'gray'),
            ]);
    }

    private static function close(string $status, string $label, string $color): Action
    {
        return Action::make($status)
            ->label($label)
            ->color($color)
            ->visible(fn (CopyrightNotice $record) => $record->status === 'open')
            ->schema([Textarea::make('resolution')->label(__('What was done?'))->required()->maxLength(255)])
            ->action(function (CopyrightNotice $record, array $data) use ($status) {
                $user = auth()->user();
                $record->update([
                    'status' => $status,
                    'resolution' => $data['resolution'],
                    'resolved_by' => $user instanceof User ? $user->id : null,
                    'resolved_at' => now(),
                ]);
                Notification::make()->title(__('Saved'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListCopyrightNotices::route('/')];
    }
}
