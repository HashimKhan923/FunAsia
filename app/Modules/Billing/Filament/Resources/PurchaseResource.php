<?php

namespace App\Modules\Billing\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Models\User;
use App\Modules\Billing\Actions\RefundPurchase;
use App\Modules\Billing\Filament\Resources\PurchaseResource\Pages\ListPurchases;
use App\Modules\Billing\Models\Purchase;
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
use Throwable;
use UnitEnum;

/** Every purchase, subscription and ticket sale. Admins look things up; super admins refund. */
class PurchaseResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = Purchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Earnings';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        $kinds = ['boost' => 'Boost', 'pack' => 'Credit pack', 'posting' => 'Posting fee', 'plan' => 'Business plan', 'membership' => 'FunAsia Plus', 'pro' => 'Pro pack', 'lead' => 'Lead', 'ticket' => 'Tickets', 'radio' => 'Radio ad'];

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('user.email')->label(__('Member'))->searchable(),
                TextColumn::make('kind')->formatStateUsing(fn (Purchase $record) => $record->label())->description(fn (Purchase $record) => $record->subject_label),
                TextColumn::make('amount_cents')->label(__('Amount'))->formatStateUsing(fn (Purchase $record) => $record->amount())->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    Purchase::PAID => 'success',
                    Purchase::REFUNDED => 'warning',
                    Purchase::FAILED => 'danger',
                    default => 'gray',
                })->description(fn (Purchase $record) => $record->refunded_at ? __('Refunded :date', ['date' => $record->refunded_at->format('j M Y')]) : ($record->renews_at && $record->status === Purchase::PAID ? __('Renews :date', ['date' => $record->renews_at->format('j M Y')]) : null)),
                TextColumn::make('provider')->badge()->color(fn (string $state) => $state === 'stripe' ? 'info' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options([Purchase::PAID => 'Paid', Purchase::PENDING => 'Pending', Purchase::REFUNDED => 'Refunded', Purchase::CANCELED => 'Cancelled', Purchase::FAILED => 'Failed']),
                SelectFilter::make('kind')->options($kinds),
                SelectFilter::make('provider')->options(['stripe' => 'Stripe', 'test' => 'Test']),
            ])
            ->recordActions([
                Action::make('refund')
                    ->label(__('Refund'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->visible(fn (Purchase $record) => $record->status === Purchase::PAID && $record->refunded_at === null && (auth()->user() instanceof User && auth()->user()->isSuperAdmin()))
                    ->modalDescription(fn (Purchase $record) => __('Pays :amount back to :email. Subscriptions also stop renewing. What was bought is not taken back automatically.', ['amount' => $record->amount(), 'email' => $record->user?->email]))
                    ->schema([Textarea::make('reason')->label(__('Reason (kept in the activity log)'))->required()->maxLength(300)])
                    ->action(function (Purchase $record, array $data) {
                        try {
                            $staff = auth()->user();
                            abort_unless($staff instanceof User && $staff->isSuperAdmin(), 403);
                            app(RefundPurchase::class)->handle($record, $staff, $data['reason']);
                            Notification::make()->title(__('Refunded'))->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title(__('Refund failed'))->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPurchases::route('/')];
    }
}
