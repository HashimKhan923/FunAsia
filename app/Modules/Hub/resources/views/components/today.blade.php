{{-- "Today" strip for the homepage: weather, the next public holiday, top headlines. Used as <x-hub::today />. --}}
@inject('location', 'App\Modules\Geo\Contracts\VisitorLocation')
@inject('weatherService', 'App\Modules\Hub\Services\Weather')
@php
    $city = $location->city();
    $weather = $city ? $weatherService->forecast($city->latitude, $city->longitude, $city->countryCode) : null;
    $now = $weather[0] ?? null;
    $later = array_slice($weather ?? [], 1, 3);
    $headlines = \App\Modules\Hub\Models\NewsItem::query()->latest('published_at')->limit(4)->get();
@endphp

<section aria-labelledby="today-heading" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6">
    <div data-reveal class="flex items-end justify-between gap-4">
        <h2 id="today-heading" class="font-display text-3xl">{{ $city ? __('Today in :place', ['place' => $city->name]) : __('Today') }}</h2>
        <a href="{{ route('hub.news') }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-brand-red">{{ __('All news') }} <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" /></a>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        {{-- Weather --}}
        <div data-reveal class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-400 to-indigo-500 p-5 text-white shadow-lg shadow-sky-500/20">
            <p class="text-sm font-medium text-white/80">{{ __('Weather') }}</p>
            @if ($now)
                <p class="font-display mt-1 text-5xl">{{ $now['temperature'] }}°<span class="text-2xl">{{ $now['unit'] }}</span></p>
                <p class="mt-1 text-sm">{{ $now['name'] }} · {{ $now['summary'] }}</p>
                @if ($now['icon']) <img src="{{ $now['icon'] }}" alt="" class="absolute -end-2 -top-2 size-24 rounded-full opacity-80 mix-blend-luminosity"> @endif
                @if ($later !== [])
                    <ul class="mt-3 flex gap-3 text-xs text-white/85">
                        @foreach ($later as $period)
                            <li>{{ \Illuminate\Support\Str::limit($period['name'], 10, '') }} <span class="font-semibold">{{ $period['temperature'] }}°</span></li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-3 text-[11px] text-white/70">{{ $city?->countryCode === 'CA' ? __('Source: Environment and Climate Change Canada') : __('Source: US National Weather Service') }}</p>
            @elseif ($city)
                <p class="mt-2 text-sm text-white/90">{{ __('Forecast unavailable right now.') }}</p>
            @else
                <button type="button" x-on:click="$dispatch('open-location')" class="mt-2 text-sm font-semibold underline">{{ __('Set your location') }}</button>
            @endif
        </div>

        {{-- Next public holiday --}}
        <x-community::next-holiday data-reveal :country="$city?->countryCode" />

        {{-- Headlines --}}
        <div data-reveal class="rounded-2xl border border-zinc-200 bg-white p-5 md:col-span-2 dark:border-zinc-800 dark:bg-zinc-950">
            <p class="text-sm font-medium text-zinc-500">{{ __('Top headlines') }}</p>
            <ul class="mt-2 space-y-2">
                @forelse ($headlines as $story)
                    <li><a href="{{ $story->url }}" target="_blank" rel="noopener nofollow" class="line-clamp-1 text-sm font-medium hover:text-brand-red">{{ $story->title }}</a> <span class="text-xs text-zinc-500">{{ $story->source }}</span></li>
                @empty
                    <li class="text-sm text-zinc-500">{{ __('Headlines are on their way.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>
