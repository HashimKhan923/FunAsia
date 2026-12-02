<?php

namespace App\Modules\Geo\Services;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Data\CityData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Keeps the visitor's city in the session and a year-long cookie, so it survives
 * logging out and coming back next month.
 */
class SessionVisitorLocation implements VisitorLocation
{
    public const COOKIE = 'fa_place';

    public const DEFAULT_RADIUS_MILES = 25;

    /** Radius choices offered to visitors, in miles. */
    public const RADII = [10, 25, 50, 100];

    private ?CityData $city = null;

    private bool $resolved = false;

    public function __construct(
        private readonly Request $request,
        private readonly GeoDirectory $geo,
    ) {}

    public function city(): ?CityData
    {
        if (! $this->resolved) {
            $this->resolved = true;
            [$cityId] = $this->stored();
            $this->city = $cityId !== null ? $this->geo->city($cityId) : null;
        }

        return $this->city;
    }

    public function radiusMiles(): int
    {
        [, $radius] = $this->stored();

        return in_array($radius, self::RADII, true) ? $radius : self::DEFAULT_RADIUS_MILES;
    }

    public function set(CityData $city, ?int $radiusMiles = null): void
    {
        $radius = in_array($radiusMiles, self::RADII, true) ? $radiusMiles : $this->radiusMiles();
        $value = $city->id.':'.$radius;

        if ($this->request->hasSession()) {
            $this->request->session()->put(self::COOKIE, $value);
        }
        Cookie::queue(self::COOKIE, $value, 60 * 24 * 365);

        [$this->city, $this->resolved] = [$city, true];
    }

    public function forget(): void
    {
        if ($this->request->hasSession()) {
            $this->request->session()->forget(self::COOKIE);
        }
        Cookie::queue(Cookie::forget(self::COOKIE));
        [$this->city, $this->resolved] = [null, true];
    }

    /** @return array{int|null, int|null} */
    private function stored(): array
    {
        $value = ($this->request->hasSession() ? $this->request->session()->get(self::COOKIE) : null)
            ?? $this->request->cookie(self::COOKIE);

        if (! is_string($value) || preg_match('/^(\d+):(\d+)$/', $value, $m) !== 1) {
            return [null, null];
        }

        return [(int) $m[1], (int) $m[2]];
    }
}
