@php
    $dist = fn (?float $miles) => $miles === null ? '' : ($km ? round($miles * 1.609, 1).' km' : round($miles, 1).' mi');
    $guide = $campus['country'] === 'CA' ? 'ca' : 'us';
@endphp

<x-layouts::public :title="$campus['name']">
    <x-page-hero photo="page-students" icon="academic-cap" tone="blue" :title="$campus['name']" :crumb="__('Students')">
        {{ $campus['city'] }}
        <x-slot:below>
            <div class="flex flex-wrap gap-2"
                 x-data="{ saving: false, async here() { this.saving = true;
                    await fetch(@js(route('location.store')), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ latitude: {{ $campus['lat'] }}, longitude: {{ $campus['lng'] }}, radius: 10 }) });
                    window.location.href = @js(route('listings.browse', 'near-me')); } }">
                <button type="button" x-on:click="here()" x-bind:disabled="saving" class="fa-press inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold shadow-lg shadow-brand-red/30 transition hover:bg-brand-red-dark disabled:opacity-60"><flux:icon.map-pin variant="mini" /> {{ __('Browse everything near campus') }}</button>
                <a href="{{ route('guides.students', ['country' => $guide]).'#keep-your-status-safe' }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-blue-700"><flux:icon.book-open variant="mini" /> {{ __('Student guide') }}</a>
                <a href="{{ route('guides.students', ['country' => $guide]) }}" class="fa-press inline-flex items-center gap-1 px-2 py-2.5 text-sm font-semibold text-white/85 hover:text-white"><flux:icon.arrow-left variant="micro" class="fa-flip-rtl" /> {{ __('All campuses') }}</a>
            </div>
        </x-slot:below>
    </x-page-hero>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-2">
        {{-- Rooms --}}
        <section data-reveal>
            <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.home-modern class="text-brand-red" /> {{ __('Rooms near campus') }}</h2>
            @include('guides::partials.listing-list', ['items' => $rooms, 'empty' => __('No rooms posted within 5 miles yet.'), 'cta' => route('listings.create')])
        </section>

        {{-- Jobs --}}
        <section data-reveal>
            <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.briefcase class="text-brand-red" /> {{ __('Part-time jobs') }}</h2>
            @include('guides::partials.listing-list', ['items' => $jobs, 'empty' => __('No jobs posted nearby yet.'), 'cta' => null])
        </section>

        {{-- Food --}}
        <section data-reveal>
            <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.shopping-cart class="text-brand-red" /> {{ __('Food nearby') }}</h2>
            @include('guides::partials.business-list', ['items' => $food, 'empty' => __('No groceries or restaurants listed nearby yet.')])
        </section>

        {{-- Events --}}
        <section data-reveal>
            @if ($events !== [])
                <h2 class="flex items-center gap-2 font-display text-2xl"><flux:icon.calendar-days class="text-brand-red" /> {{ __('Events nearby') }}</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($events as $event)
                        <li><a href="{{ $event->listing->url }}" class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm transition hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                            <span class="min-w-0 truncate font-medium">{{ $event->listing->title }}</span>
                            <span class="shrink-0 text-zinc-500">{{ $event->startsOn->isoFormat('ddd D MMM') }}</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts::public>
