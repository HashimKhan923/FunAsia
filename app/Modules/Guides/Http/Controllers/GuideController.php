<?php

namespace App\Modules\Guides\Http\Controllers;

use App\Modules\Businesses\Contracts\BusinessDirectory;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Support\Languages;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Guides\Services\TravelAdvisories;
use App\Modules\Guides\Support\Campuses;
use App\Modules\Guides\Support\Guide;
use App\Modules\Listings\Contracts\ListingDirectory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Settle-in, students and travel hubs (research doc, phase 6). */
class GuideController
{
    /** /settle-in?country=us|ca: the new-arrival checklist, defaulting to the visitor's country. */
    public function settleIn(Request $request): View
    {
        $country = $this->country($request);

        return view('guides::settle-in', [
            'country' => $country,
            'sections' => Guide::sections('settle-in-'.$country),
            'languages' => Languages::ALL,
        ]);
    }

    /** /students: campus picker plus the student guide. */
    public function students(Request $request): View
    {
        $country = $this->country($request);

        return view('guides::students', [
            'country' => $country,
            'sections' => Guide::sections('students-'.$country),
            'campuses' => collect(Campuses::ALL)->groupBy('country', preserveKeys: true),
        ]);
    }

    /** /students/{campus}: rooms, jobs, food and events around one campus. */
    public function campus(string $campus, ListingDirectory $listings, BusinessDirectory $businesses): View
    {
        $info = Campuses::ALL[$campus] ?? abort(404);
        [$lat, $lng] = [$info['lat'], $info['lng']];

        return view('guides::campus', [
            'slug' => $campus,
            'campus' => $info,
            'rooms' => $listings->latestNear($lat, $lng, 5, 'housing', 6),
            'jobs' => $listings->latestNear($lat, $lng, 15, 'jobs', 6),
            'food' => $businesses->near($lat, $lng, 5, [BusinessCategory::Restaurant, BusinessCategory::Grocery, BusinessCategory::SweetsBakery], 6),
            'events' => array_slice($listings->upcomingEvents($lat, $lng, 25, 4), 0, 4),
            'km' => $info['country'] === 'CA',
        ]);
    }

    /** /travel: travel advice for any country, nearest airports, world clock, companions, agents, passports. */
    public function travel(ListingDirectory $listings, BusinessDirectory $businesses): View
    {
        $city = app(VisitorLocation::class)->city();

        return view('guides::travel', [
            'sections' => Guide::sections('travel'),
            'city' => $city,
            'companions' => $city ? $listings->latestNear($city->latitude, $city->longitude, 100, 'services/travel-companions', 6) : [],
            'agents' => $city ? $businesses->near($city->latitude, $city->longitude, 25, [BusinessCategory::Travel], 4) : [],
            'airports' => $city ? app(GeoDirectory::class)->nearestAirports($city->latitude, $city->longitude) : [],
            'advisories' => app(TravelAdvisories::class)->all(),
        ]);
    }

    private function country(Request $request): string
    {
        $chosen = $request->validate(['country' => ['nullable', Rule::in(['us', 'ca'])]])['country'] ?? null;

        return $chosen ?? (app(VisitorLocation::class)->city()?->countryCode === 'CA' ? 'ca' : 'us');
    }
}
