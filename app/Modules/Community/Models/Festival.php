<?php

namespace App\Modules\Community\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A public holiday in the US, Canada or both (the table was the festival calendar; the
 * "communities" column now holds the country codes "us" and "ca").
 *
 * @property CarbonInterface $starts_on
 * @property CarbonInterface|null $ends_on
 * @property list<string> $communities
 */
class Festival extends Model
{
    public const COUNTRIES = ['us' => 'United States', 'ca' => 'Canada'];

    protected $fillable = ['name', 'greeting', 'starts_on', 'ends_on', 'communities', 'description', 'date_confirmed'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'communities' => 'array',
            'date_confirmed' => 'boolean',
        ];
    }

    /**
     * Not over yet, soonest first.
     *
     * @param  Builder<Festival>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where(fn (Builder $q) => $q->where('starts_on', '>=', $today)->orWhere('ends_on', '>=', $today))->orderBy('starts_on');
    }

    /**
     * Holidays in one country ("us" or "ca").
     *
     * @param  Builder<Festival>  $query
     */
    public function scopeInCountry(Builder $query, string $country): void
    {
        $query->whereJsonContains('communities', strtolower($country));
    }

    public function isOn(?CarbonInterface $day = null): bool
    {
        $day ??= now();

        return $day->startOfDay()->betweenIncluded($this->starts_on, $this->ends_on ?? $this->starts_on);
    }

    /** "United States · Canada" */
    public function countryLabels(): string
    {
        return implode(' · ', array_map(fn (string $code) => __(self::COUNTRIES[$code] ?? strtoupper($code)), $this->communities));
    }
}
