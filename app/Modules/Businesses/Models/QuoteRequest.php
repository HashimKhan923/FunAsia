<?php

namespace App\Modules\Businesses\Models;

use App\Models\User;
use App\Modules\Businesses\Enums\BusinessCategory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property BusinessCategory $category
 * @property float $latitude
 * @property float $longitude
 * @property CarbonInterface $expires_at
 */
class QuoteRequest extends Model
{
    protected $fillable = [
        'user_id', 'category', 'city_id', 'metro_id', 'country_code', 'latitude', 'longitude',
        'details', 'timing', 'contact_name', 'contact_email', 'contact_phone', 'status', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['category' => BusinessCategory::class, 'latitude' => 'float', 'longitude' => 'float', 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<LeadUnlock, $this> */
    public function unlocks(): HasMany
    {
        return $this->hasMany(LeadUnlock::class);
    }

    /**
     * Open, not expired, and still taking businesses.
     *
     * @param  Builder<QuoteRequest>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', 'open')->where('expires_at', '>', now())
            ->whereHas('unlocks', fn (Builder $u) => $u->whereNotNull('unlocked_at'), '<', (int) config('funasia.billing.leads.max_businesses', 3));
    }

    /** @return array{USD: int, CAD: int} */
    public function price(): array
    {
        return config('funasia.billing.leads.price.'.$this->category->value, config('funasia.billing.leads.price.other'));
    }

    public function currency(): string
    {
        return $this->country_code === 'CA' ? 'CAD' : 'USD';
    }
}
