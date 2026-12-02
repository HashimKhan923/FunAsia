@php
    $km = $city?->usesKilometres() ?? false;
    $byMonth = collect($events)->groupBy(fn ($e) => $e->startsOn->format('Y-m'));
@endphp

<x-layouts::public :title="__('Events')">
    <x-page-hero photo="page-events" icon="calendar-days" tone="rose" :title="__('Events near you')" :crumb="__('Events')">
        @if ($city)
            {{ __('Concerts, festivals, meetups, sports and more within :radius of :place.', ['radius' => $km ? round($radius * 1.609).' km' : $radius.' mi', 'place' => $city->label()]) }}
            <button type="button" x-on:click="$dispatch('open-location')" class="font-semibold text-brand-saffron hover:underline">{{ __('Change') }}</button>
        @else
            {{ __('Community events across the US and Canada.') }}
            <button type="button" x-on:click="$dispatch('open-location')" class="font-semibold text-brand-saffron hover:underline">{{ __('Show what is near me') }}</button>
        @endif
        <x-slot:actions>
            <a href="{{ route('community.festivals') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-brand-red"><flux:icon.calendar-days variant="mini" /> {{ __('Holidays') }}</a>
            <a href="{{ route('listings.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold shadow-lg shadow-brand-red/30 transition hover:bg-brand-red-dark"><flux:icon.plus variant="mini" /> {{ __('Post an event') }}</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[1fr_18rem]">
        <div>
            @forelse ($byMonth as $month => $monthEvents)
                <h2 class="mb-3 mt-6 font-display text-2xl first:mt-0">{{ \Carbon\Carbon::parse($month.'-01')->isoFormat('MMMM YYYY') }}</h2>
                <ul class="space-y-3">
                    @foreach ($monthEvents as $event)
                        <li data-reveal>
                            <a href="{{ $event->listing->url }}" class="group flex items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-3 transition hover:-translate-y-0.5 hover:border-brand-red/30 hover:shadow-xl hover:shadow-brand-red/5 dark:border-zinc-800 dark:bg-zinc-950">
                                <div class="relative h-24 w-32 shrink-0 overflow-hidden rounded-xl sm:w-40">
                                    @php
                                        $tile = ['from-rose-400 to-fuchsia-600', 'from-amber-400 to-orange-600', 'from-violet-400 to-indigo-600', 'from-sky-400 to-blue-600', 'from-emerald-400 to-teal-600'][$event->listing->id % 5];
                                    @endphp
                                    <div class="flex size-full items-center justify-end bg-gradient-to-br {{ $tile }} pe-4 text-white/85">
                                        <flux:icon.sparkles class="size-10 transition duration-500 group-hover:rotate-12 group-hover:scale-110" />
                                    </div>
                                    @if ($event->listing->thumbUrl)
                                        <img src="{{ $event->listing->thumbUrl }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-110" onerror="this.remove()">
                                    @endif
                                    <div class="absolute start-2 top-2 grid w-12 place-items-center rounded-lg bg-white/95 py-1 text-center shadow-md">
                                        <span class="text-[10px] font-bold uppercase tracking-wide text-brand-red">{{ $event->startsOn->isoFormat('MMM') }}</span>
                                        <span class="font-display text-xl leading-none text-zinc-900">{{ $event->startsOn->format('j') }}</span>
                                        <span class="text-[10px] text-zinc-500">{{ $event->startsOn->isoFormat('ddd') }}</span>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1 py-1">
                                    <p class="font-semibold group-hover:text-brand-red">{{ $event->listing->title }}</p>
                                    <p class="text-sm text-zinc-500">
                                        {{ $event->categoryName }} · {{ $event->listing->place }}
                                        @if ($event->distanceMiles !== null) · {{ $km ? round($event->distanceMiles * 1.609).' km' : round($event->distanceMiles).' mi' }} @endif
                                    </p>
                                    <p class="mt-1 flex flex-wrap gap-x-3 text-xs text-zinc-500">
                                        @if ($event->endsOn && ! $event->endsOn->equalTo($event->startsOn))
                                            <span>{{ __('Until :date', ['date' => $event->endsOn->isoFormat('ddd D MMM')]) }}</span>
                                        @endif
                                        <span class="font-medium text-emerald-600">{{ $event->listing->priceLabel ?? __('Free / see details') }}</span>
                                        @if (($going[$event->listing->id] ?? 0) > 0)
                                            <span>{{ trans_choice(':count going|:count going', (int) $going[$event->listing->id]) }}</span>
                                        @endif
                                    </p>
                                </div>
                                <flux:icon.chevron-right class="hidden shrink-0 self-center text-zinc-300 transition group-hover:translate-x-1 group-hover:text-brand-red sm:block rtl:rotate-180" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @empty
                <div class="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-950">
                    <flux:icon.calendar-days class="size-8 text-brand-red" />
                    <p class="font-semibold">{{ __('No events posted nearby yet') }}</p>
                    <p class="max-w-md text-sm text-zinc-500">{{ __('Organising a concert, meetup, workshop or game? Post it free and let people RSVP.') }}</p>
                    <flux:button variant="primary" :href="route('listings.create')">{{ __('Post an event') }}</flux:button>
                </div>
            @endforelse
        </div>

        <aside>
            <div class="sticky top-32 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="font-display text-xl">{{ __('Holidays coming up') }}</p>
                <ul class="mt-3 space-y-3">
                    @foreach ($festivals as $festival)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ __($festival->name) }}</span>
                                <span class="block truncate text-xs text-zinc-500">{{ $festival->countryLabels() }}</span>
                            </span>
                            <span class="shrink-0 tabular-nums text-zinc-500">{{ $festival->starts_on->isoFormat('D MMM') }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('community.festivals') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-red">{{ __('All holidays') }} <flux:icon.arrow-right variant="micro" /></a>
            </div>
        </aside>
    </div>
</x-layouts::public>
