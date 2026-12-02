<?php

namespace App\Modules\Geo\Http\Controllers;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Data\CityData;
use App\Modules\Geo\Services\SessionVisitorLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController
{
    public function __construct(
        private readonly GeoDirectory $geo,
        private readonly VisitorLocation $location,
    ) {}

    /** Type-ahead for the location picker: GET /location/search?q=plano */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        return response()->json(array_map(
            fn (CityData $city) => ['id' => $city->id, 'label' => $city->label(), 'region' => $city->regionName, 'country' => $city->countryCode],
            $this->geo->searchCities(mb_substr($query, 0, 60)),
        ));
    }

    /**
     * Set the visitor's place from GPS (latitude + longitude) or a picked city.
     * POST /location
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'city_id' => ['required_without:latitude', 'nullable', 'integer'],
            'latitude' => ['required_without:city_id', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'integer', Rule::in(SessionVisitorLocation::RADII)],
        ]);

        $city = isset($data['city_id'])
            ? $this->geo->city((int) $data['city_id'])
            : $this->geo->nearestCity((float) $data['latitude'], (float) $data['longitude']);

        if ($city === null) {
            return $request->expectsJson()
                ? response()->json(['message' => __('We could not find that place in the US or Canada.')], 422)
                : back()->withErrors(['location' => __('We could not find that place in the US or Canada.')]);
        }

        $this->location->set($city, isset($data['radius']) ? (int) $data['radius'] : null);

        return $request->expectsJson()
            ? response()->json(['city' => $city->label(), 'country' => $city->countryCode])
            : back();
    }

    public function destroy(Request $request): JsonResponse|RedirectResponse
    {
        $this->location->forget();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
