<?php

namespace App\Modules\Geo\Support;

final class Distance
{
    public const EARTH_RADIUS_MILES = 3958.8;

    public const KM_PER_MILE = 1.609344;

    /** Great-circle distance in miles (haversine). */
    public static function miles(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_MILES * asin(min(1.0, sqrt($a)));
    }

    /** "3 mi" in the US, "5 km" in Canada. */
    public static function format(float $miles, bool $kilometres): string
    {
        $value = $kilometres ? $miles * self::KM_PER_MILE : $miles;
        $rounded = $value < 10 ? round($value, 1) : round($value);

        return rtrim(rtrim(number_format($rounded, 1), '0'), '.').($kilometres ? ' km' : ' mi');
    }
}
