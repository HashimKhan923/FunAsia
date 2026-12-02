@php
    // World clock: major cities people from the US and Canada travel to and call.
    $zones = [
        ['London', 'Europe/London'],
        ['Paris', 'Europe/Paris'],
        ['Mexico City', 'America/Mexico_City'],
        ['São Paulo', 'America/Sao_Paulo'],
        ['Tokyo', 'Asia/Tokyo'],
        ['Sydney', 'Australia/Sydney'],
    ];
    $usTone = [1 => 'bg-emerald-100 text-emerald-800', 2 => 'bg-amber-100 text-amber-800', 3 => 'bg-orange-100 text-orange-800', 4 => 'bg-red-100 text-red-800'];
    $caTone = [0 => 'bg-emerald-100 text-emerald-800', 1 => 'bg-amber-100 text-amber-800', 2 => 'bg-orange-100 text-orange-800', 3 => 'bg-red-100 text-red-800'];
    $popular = array_map([\App\Modules\Guides\Services\TravelAdvisories::class, 'key'], \App\Modules\Guides\Services\TravelAdvisories::POPULAR);
@endphp

<x-layouts::public :title="__('Travel')">
    @include('guides::partials.hero', [
        'title' => __('Travel'),
        'lead' => __('Official travel advice for any country, your nearest airports, a world clock and passport help.'),
    ])

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        {{-- Official travel advice, any country --}}
        <section aria-labelledby="advice-heading" class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
            <div data-reveal class="overflow-hidden rounded-3xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950"
                 x-data="{ q: '' }">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5">
                    <h2 id="advice-heading" class="flex items-center gap-2 font-semibold"><flux:icon.shield-exclamation variant="mini" class="text-brand-red" /> {{ __('Official travel advice') }}</h2>
                    <input x-model="q" type="search" placeholder="{{ __('Search a country') }}" aria-label="{{ __('Search a country') }}"
                           class="w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm sm:w-64 dark:border-zinc-700 dark:bg-zinc-900">
                </div>
                @if ($advisories !== [])
                    <div class="mt-3 max-h-[28rem] overflow-y-auto">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-white text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-950">
                                <tr><th class="px-5 py-2 text-start font-semibold">{{ __('Country') }}</th><th class="px-2 py-2 text-start font-semibold">{{ __('US State Department') }}</th><th class="px-5 py-2 text-start font-semibold">{{ __('Government of Canada') }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                @foreach ($advisories as $country)
                                    <tr x-show="q ? @js(mb_strtolower($country['name'])).includes(q.toLowerCase()) : @js(in_array($country['key'], $popular, true))">
                                        <td class="px-5 py-3 font-semibold">{{ $country['name'] }}</td>
                                        <td class="px-2 py-3">
                                            @if ($country['us'])
                                                <a href="{{ $country['us']['url'] }}" target="_blank" rel="noopener" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold hover:underline {{ $usTone[$country['us']['level']] ?? $usTone[2] }}">{{ __('Level :n', ['n' => $country['us']['level']]) }} · {{ __($country['us']['label']) }}</a>
                                            @else
                                                <span class="text-zinc-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            @if ($country['ca'])
                                                <a href="{{ $country['ca']['url'] }}" target="_blank" rel="noopener" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold hover:underline {{ $caTone[$country['ca']['level']] ?? $caTone[1] }}">{{ __($country['ca']['label']) }}</a>
                                            @else
                                                <span class="text-zinc-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="px-5 pb-4 pt-2 text-[11px] text-zinc-500">{{ __('Popular destinations shown; search for any country. Many advisories cover only some regions: tap a level to read the full advice.') }}</p>
                @else
                    <p class="px-5 pb-5 pt-2 text-sm text-zinc-500">
                        {{ __('Read the latest advice before you book:') }}
                        <a href="https://travel.state.gov/content/travel/en/traveladvisories/traveladvisories.html" target="_blank" rel="noopener" class="font-medium text-brand-red hover:underline">travel.state.gov</a> ·
                        <a href="https://travel.gc.ca/travelling/advisories" target="_blank" rel="noopener" class="font-medium text-brand-red hover:underline">travel.gc.ca</a>
                    </p>
                @endif
            </div>

            {{-- Nearest airports --}}
            <div data-reveal class="self-start rounded-3xl bg-gradient-to-br from-cyan-600 to-sky-500 p-5 text-white shadow-lg shadow-sky-500/20">
                <p class="flex items-center gap-2 font-semibold"><flux:icon.paper-airplane variant="mini" /> {{ __('Your nearest airports') }}</p>
                @if ($airports !== [])
                    <ul class="mt-4 space-y-3">
                        @foreach ($airports as $airport)
                            <li class="flex items-center gap-3 rounded-2xl bg-white/15 p-3 ring-1 ring-white/20 backdrop-blur">
                                <span class="font-display text-3xl tracking-wider">{{ $airport->iata }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $airport->name }}</span>
                                    <span class="block text-xs text-white/80">
                                        {{ $city?->usesKilometres() ? round($airport->distanceMiles * 1.609).' km' : round($airport->distanceMiles).' mi' }}
                                        @if ($airport->isLarge) · {{ __('Major airport') }} @endif
                                    </span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-[11px] text-white/70">{{ __('Airport data: OurAirports (public domain).') }}</p>
                @elseif ($city)
                    <p class="mt-3 text-sm text-white/90">{{ __('No airport with scheduled flights within 150 miles.') }}</p>
                @else
                    <button type="button" x-on:click="$dispatch('open-location')" class="mt-3 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-sky-700">{{ __('Set your location') }}</button>
                @endif
            </div>
        </section>

        {{-- World clock --}}
        <section aria-labelledby="clock-heading" data-reveal class="mt-12"
                 x-data="{ now: new Date(), fmt(tz) { return new Intl.DateTimeFormat(document.documentElement.lang, { timeZone: tz, hour: 'numeric', minute: '2-digit' }).format(this.now) },
                           day(tz) { return new Intl.DateTimeFormat(document.documentElement.lang, { timeZone: tz, weekday: 'short' }).format(this.now) } }"
                 x-init="setInterval(() => now = new Date(), 15000)">
            <h2 id="clock-heading" class="font-display text-3xl">{{ __('World clock') }}</h2>
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-7">
                <li class="rounded-2xl bg-zinc-900 p-4 text-white dark:bg-zinc-800">
                    <p class="text-xs uppercase tracking-wide text-white/60">{{ $city ? $city->name : __('Here') }}</p>
                    <p class="font-display text-3xl tabular-nums" x-text="fmt(Intl.DateTimeFormat().resolvedOptions().timeZone)"></p>
                    <p class="text-xs text-white/60" x-text="day(Intl.DateTimeFormat().resolvedOptions().timeZone)"></p>
                </li>
                @foreach ($zones as [$name, $tz])
                    <li class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">{{ $name }}</p>
                        <p class="font-display text-3xl tabular-nums" x-text="fmt(@js($tz))"></p>
                        <p class="text-xs text-zinc-500" x-text="day(@js($tz))"></p>
                    </li>
                @endforeach
            </ul>
        </section>

        <x-sponsors::slot name="travel_partners" style="partners" class="mt-10" />

        <div class="mt-12 grid gap-8 lg:grid-cols-2">
            <section data-reveal>
                <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.user-group class="text-brand-red" /> {{ __('Travel companions') }}</h2>
                <p class="text-sm text-zinc-500">{{ __('Someone on the same flight to help a relative travelling alone.') }}</p>
                @if ($city)
                    @include('guides::partials.listing-list', ['items' => $companions, 'empty' => __('No travel companion posts near you yet.'), 'cta' => route('listings.create')])
                @else
                    <flux:button class="mt-3" x-on:click="$dispatch('open-location')" icon="map-pin">{{ __('Set your location') }}</flux:button>
                @endif
            </section>
            <section data-reveal>
                <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.paper-airplane class="text-brand-red" /> {{ __('Travel agents near you') }}</h2>
                <p class="text-sm text-zinc-500">{{ __('Flights, packages, cruises and visas from local agents.') }}</p>
                @if ($city)
                    @include('guides::partials.business-list', ['items' => $agents, 'empty' => __('No travel agents listed near you yet.')])
                @else
                    <flux:button class="mt-3" x-on:click="$dispatch('open-location')" icon="map-pin">{{ __('Set your location') }}</flux:button>
                @endif
            </section>
        </div>

        <div class="mt-12">@include('guides::partials.steps')</div>
    </div>
</x-layouts::public>
