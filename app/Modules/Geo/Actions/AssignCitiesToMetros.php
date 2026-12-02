<?php

namespace App\Modules\Geo\Actions;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Metro;
use App\Modules\Geo\Support\Distance;

/**
 * Puts each city in the nearest active metro hub within that hub's radius,
 * or in no hub at all. Safe to re-run after importing cities or adding a hub.
 */
class AssignCitiesToMetros
{
    /** @return int number of cities whose hub changed */
    public function handle(): int
    {
        $metros = Metro::query()->where('is_active', true)->get(['id', 'latitude', 'longitude', 'radius_miles']);
        $changed = 0;

        City::query()->select(['id', 'metro_id', 'latitude', 'longitude'])->chunkById(2000, function ($cities) use ($metros, &$changed) {
            foreach ($cities as $city) {
                $best = null;
                $bestMiles = INF;

                foreach ($metros as $metro) {
                    $miles = Distance::miles($city->latitude, $city->longitude, $metro->latitude, $metro->longitude);
                    if ($miles <= $metro->radius_miles && $miles < $bestMiles) {
                        [$best, $bestMiles] = [$metro->id, $miles];
                    }
                }

                if ($city->metro_id !== $best) {
                    City::query()->whereKey($city->id)->update(['metro_id' => $best]);
                    $changed++;
                }
            }
        });

        return $changed;
    }
}
