<?php

namespace App\Modules\Listings\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;

/**
 * A POINT value written straight into SQL by Eloquent.
 *
 * Only two floats go in, formatted with %F, so the generated SQL can never contain
 * anything user-supplied. MariaDB stores POINT as (x = longitude, y = latitude).
 */
final readonly class SpatialPoint implements Expression
{
    public function __construct(
        public float $longitude,
        public float $latitude,
    ) {}

    public function getValue(Grammar $grammar): string
    {
        return sprintf('ST_PointFromText(\'POINT(%F %F)\')', $this->longitude, $this->latitude);
    }
}
