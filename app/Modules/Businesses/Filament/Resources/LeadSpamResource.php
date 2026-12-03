<?php

namespace App\Modules\Businesses\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Businesses\Filament\Resources\LeadSpamResource\Pages\ListLeadSpam;
use App\Modules\Businesses\Models\LeadUnlock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** "No charge for spam": leads a business reported as fake; confirming refunds a lead credit. */
class LeadSpamResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = LeadUnlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string|UnitEnum|null $navigationGroup = 'Legal and safety';

    protected static ?string $navigationLabel = 'Refund requests on leads';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = LeadUnlock::query()->whereNotNull('spam_reported_at')->whereNull('spam_resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('spam_reported_at')->with(['quoteRequest', 'business']))
            ->defaultSort('spam_reported_at', 'desc')
            ->columns([
                TextColumn::make('business.name')->label(__('Business')),
                TextColumn::make('spam_note')->label(__('Why'))->wrap(),
                TextColumn::make('quoteRequest.details')->label(__('Request'))->limit(120)->wrap(),
                TextColumn::make('quoteRequest.contact_email')->label(__('Requester')),
                TextColumn::make('spam_reported_at')->since(),
                TextColumn::make('refunded')->formatStateUsing(fn (LeadUnlock $record) => $record->spam_resolved_at === null ? __('Open') : ($record->refunded ? __('Refunded') : __('Rejected'))),
            ])
            ->recordActions([
                Action::make('refund')->label(__('Spam: refund'))->color('success')
                    ->visible(fn (LeadUnlock $record) => $record->spam_resolved_at === null)
                    ->requiresConfirmation()
                    ->action(function (LeadUnlock $record) {
                        app(Credits::class)->give($record->user_id, 'lead', 1, 'refund');
                        $record->update(['spam_resolved_at' => now(), 'refunded' => true]);
                        $record->quoteRequest->update(['status' => 'closed']);
                        Notification::make()->title(__('Lead credit given'))->success()->send();
                    }),
                Action::make('reject')->label(__('Not spam'))->color('gray')
                    ->visible(fn (LeadUnlock $record) => $record->spam_resolved_at === null)
                    ->action(fn (LeadUnlock $record) => $record->update(['spam_resolved_at' => now()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLeadSpam::route('/')];
    }
}
