<?php

namespace App\Modules\Businesses\Contracts;

use App\Modules\Businesses\Data\BusinessSummary;
use App\Modules\Businesses\Enums\BusinessCategory;

interface BusinessDirectory
{
    /**
     * Visible places within $miles of a point, closest first.
     *
     * @param  list<BusinessCategory>  $categories  empty = any category
     * @return list<BusinessSummary>
     */
    public function near(float $latitude, float $longitude, int $miles, array $categories = [], int $limit = 6): array;

    /**
     * Businesses for the homepage: paid Premium first (labelled "Featured"), then Pro, then
     * verified; nearest first within $miles when a point is given, else the newest anywhere.
     *
     * @return list<BusinessSummary>
     */
    public function featured(?float $latitude, ?float $longitude, int $miles = 25, int $limit = 3): array;
}
