<?php

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

class TicketType extends Model
{
    protected $fillable = ['listing_id', 'organiser_id', 'name', 'price_cents', 'currency', 'quantity', 'sold', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<TicketOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(TicketOrder::class);
    }

    public function remaining(): int
    {
        return max(0, $this->quantity - $this->sold);
    }

    public function isFree(): bool
    {
        return $this->price_cents === 0;
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? __('Free') : (string) Number::currency($this->price_cents / 100, in: $this->currency);
    }

    /** The buyer's service fee for this many tickets: a percentage plus a fixed amount per ticket. */
    public function feeFor(int $quantity): int
    {
        if ($this->isFree()) {
            return 0;
        }
        $percent = (int) config('funasia.billing.tickets.fee_percent', 4);
        $fixed = (int) (config('funasia.billing.tickets.fee_fixed')[$this->currency] ?? 79);

        return (int) round($this->price_cents * $quantity * $percent / 100) + $fixed * $quantity;
    }
}
