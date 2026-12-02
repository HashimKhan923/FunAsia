<?php

namespace App\Modules\Billing\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * "Double bumps the weekend before Labor Day": a pack gives more credits for a few days.
 *
 * @property CarbonInterface $starts_at
 * @property CarbonInterface $ends_at
 */
class SeasonalOffer extends Model
{
    protected $fillable = ['name', 'pack', 'multiplier', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    /** The running offer for a pack at a moment (the best one if several overlap). */
    public static function for(string $pack, ?CarbonInterface $at = null): ?self
    {
        $at ??= now();

        return self::query()->where('pack', $pack)->where('is_active', true)
            ->where('starts_at', '<=', $at)->where('ends_at', '>', $at)
            ->orderByDesc('multiplier')->first();
    }

    /**
     * Offers running now, keyed by pack.
     *
     * @return array<string, SeasonalOffer>
     */
    public static function running(): array
    {
        $offers = [];
        foreach (self::query()->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->orderBy('multiplier')->get() as $offer) {
            $offers[$offer->pack] = $offer;
        }

        return $offers;
    }
}
