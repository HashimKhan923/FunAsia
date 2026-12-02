<?php

namespace App\Modules\Billing\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A code read out on FunAsia radio (or printed on a flyer) that gives free credits.
 *
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 */
class PromoCode extends Model
{
    protected $fillable = ['code', 'product', 'quantity', 'credit_days', 'max_uses', 'starts_at', 'ends_at', 'is_active', 'note'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(fn (PromoCode $code) => $code->code = strtoupper(trim($code->code)));
    }

    /** @return HasMany<PromoRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }

    public function isRunning(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->isPast())
            && ($this->ends_at === null || $this->ends_at->isFuture())
            && ($this->max_uses === null || $this->uses < $this->max_uses);
    }
}
