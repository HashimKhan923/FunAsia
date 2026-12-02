<?php

namespace App\Modules\Sponsors\Support;

use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Sponsors\Models\Placement;
use Illuminate\Support\Collection;

/** Picks what a slot shows for this visitor's country and hub, and counts the view. */
final class Placements
{
    /** @return Collection<int, Placement> */
    public static function for(string $slot): Collection
    {
        $city = app(VisitorLocation::class)->city();
        $max = (int) config("funasia.sponsors.slots.{$slot}.max", 1);

        $candidates = Placement::query()->showing($slot, $city?->countryCode, $city?->metroId)->get();
        if ($candidates->isEmpty()) {
            return $candidates;
        }

        // Weighted shuffle: heavier placements show more often; each shows at most once.
        $picked = $candidates->sortByDesc(fn (Placement $p) => mt_rand(1, 1000) * max(1, $p->weight))->take($max)->values();
        Placement::query()->whereKey($picked->modelKeys())->increment('impressions');

        return $picked;
    }
}
