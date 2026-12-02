<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

/**
 * @property CarbonInterface|null $paid_at
 */
class TicketOrder extends Model
{
    protected $fillable = ['ticket_type_id', 'buyer_id', 'quantity', 'subtotal_cents', 'fee_cents', 'currency', 'status', 'purchase_id', 'paid_at'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    /** @return BelongsTo<TicketType, $this> */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function money(int $cents): string
    {
        return (string) Number::currency($cents / 100, in: $this->currency);
    }
}
