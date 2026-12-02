<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Community\Models\EventRsvp;
use App\Modules\Community\Models\Festival;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Listings\Contracts\ListingDirectory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController
{
    /** /events: events near the visitor, with the next public holidays alongside. */
    public function events(ListingDirectory $listings): View
    {
        $city = app(VisitorLocation::class)->city();
        $radius = max(app(VisitorLocation::class)->radiusMiles(), 50);

        $events = $listings->upcomingEvents($city?->latitude, $city?->longitude, $radius, 60);
        $going = EventRsvp::query()
            ->whereIn('listing_id', array_map(fn ($e) => $e->listing->id, $events))
            ->where('status', EventRsvp::GOING)
            ->selectRaw('listing_id, COUNT(*) + SUM(guests) AS people')
            ->groupBy('listing_id')
            ->pluck('people', 'listing_id');

        return view('community::events', [
            'events' => $events,
            'going' => $going,
            'city' => $city,
            'radius' => $radius,
            'festivals' => Festival::query()->when(in_array(strtolower((string) $city?->countryCode), ['us', 'ca'], true), fn ($q) => $q->inCountry(strtolower((string) $city?->countryCode)))->upcoming()->limit(4)->get(),
        ]);
    }

    /** /holidays: US and Canadian public holidays, month by month. */
    public function festivals(Request $request): View
    {
        $filter = $request->validate(['country' => ['nullable', Rule::in(array_keys(Festival::COUNTRIES))]])['country'] ?? null;

        $festivals = Festival::query()->upcoming()
            ->when($filter, fn ($q, string $c) => $q->inCountry($c))
            ->get();

        return view('community::festivals', [
            'months' => $festivals->groupBy(fn (Festival $f) => $f->starts_on->format('Y-m')),
            'filter' => $filter,
        ]);
    }
}
