@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
@php
    // Radio appears only when an admin has added a station (admin → Radio → Stations).
    $stations = app(\App\Modules\Hub\Services\Radio::class)->stations();
    $here = $city?->name;
    // The headline types a few community cities, then lands on the visitor's own place.
    $near = $scope->type === 'nearby';
    $where = $near ? 'near-me' : 'us';
    $km = $city?->usesKilometres() ?? false;
    // Hero banners after the first (the tagline): [photo, title, gold last line, text, button, link, second button, link]
    $banners = [
        ['page-jobs', __('Find work'), __('near you'), __('Full-time, part-time and weekend jobs from local employers. Hiring? Post a job in a minute.'), __('See jobs'), route('listings.category', [$where, 'jobs']), __('Post a job'), route('listings.create', ['type' => 'jobs'])],
        ['page-housing', __('A place to'), __('call home'), __('Rooms, apartments and roommates, with your address kept private until you share it.'), __('See homes'), route('listings.category', [$where, 'housing']), __('List a room'), route('listings.create', ['type' => 'housing'])],
        ['page-for-sale', __('Buy and sell'), __('close by'), __('Furniture, phones, cars and more. Chat safely here before you meet.'), __('See what is for sale'), route('listings.category', [$where, 'for-sale']), __('Sell something'), route('listings.create', ['type' => 'for-sale'])],
        ['page-directory', __('Local businesses,'), __('services and events'), __('Find a shop, hire a pro or plan your weekend. Own a business? List it free.'), __('Open the directory'), route('businesses.index'), __('See events'), route('community.events')],
    ];
    $popular = [
        ['label' => __('Rooms'), 'path' => 'housing/rooms-roommates'],
        ['label' => __('Jobs'), 'path' => 'jobs'],
        ['label' => __('Cars'), 'path' => 'for-sale/vehicles'],
        ['label' => __('Services'), 'path' => 'services'],
        ['label' => __('Events'), 'path' => 'events'],
    ];
    // The icon strip under the banner: [url, icon, label, colours]
    $strip = [
        [route('listings.category', [$where, 'jobs']), 'briefcase', __('Jobs')],
        [route('listings.category', [$where, 'housing']), 'home-modern', __('Housing')],
        [route('listings.category', [$where, 'for-sale']), 'shopping-bag', __('For sale')],
        [route('listings.category', [$where, 'for-sale', 'vehicles']), 'truck', __('Cars')],
        [route('listings.category', [$where, 'services']), 'wrench-screwdriver', __('Services')],
        [route('community.events'), 'ticket', __('Events & tickets')],
        [route('businesses.index'), 'building-storefront', __('Directory')],
        ...($stations !== [] ? [[route('hub.radio'), 'radio', __('Radio')]] : []),
        [route('hub.news'), 'newspaper', __('News')],
        [route('community.festivals'), 'calendar-days', __('Holidays')],
        [route('guides.travel'), 'paper-airplane', __('Travel')],
        [route('listings.browse', $where), 'squares-2x2', __('Everything')],
    ];
    $jobType = ['full_time' => [__('Full-time'), 'bg-blue-50 text-blue-700'], 'part_time' => [__('Part-time'), 'bg-emerald-50 text-emerald-700'], 'contract' => [__('Contract'), 'bg-violet-50 text-violet-700'], 'internship' => [__('Internship'), 'bg-amber-50 text-amber-700']];
    $avatar = ['bg-brand-red', 'bg-brand-orange', 'bg-zinc-800'];
    $communityTiles = [
        ['businesses.index', 'building-storefront', __('Local directory'), __('Restaurants, shops and services near you')],
        ['community.events', 'calendar-days', __('Events'), __('Concerts, meetups, festivals and more near you')],
        ['community.festivals', 'calendar-days', __('Holidays'), __('US and Canadian public holidays')],
        ['ask.index', 'chat-bubble-left-right', __('Ask the community'), __('Visas, housing, schools, tax: ask people who know')],
        ['guides.settle-in', 'map', __('Settle in'), __('Just arrived? Your first weeks, step by step')],
        ['guides.students', 'academic-cap', __('Students'), __('Rooms, jobs and food from home near your campus')],
        ['guides.travel', 'paper-airplane', __('Travel'), __('Travel advice for any country, airports, world clock')],
        ['hub.podcasts', 'microphone', __('Podcasts'), __('News, money, science and culture shows')],
    ];
    $presenters = app(\App\Modules\Radio\Contracts\Stations::class)->presenters();
    $flagship = $stations[0] ?? null;
    $onAir = ($presenters[0]['on_air'] ?? false) ? $presenters[0] : null;
@endphp

<x-layouts::public :title="__('Bringing The Community Together')">
    {{-- ============================ Hero: a photo of the visitor's city ============================ --}}
    <section class="relative isolate overflow-hidden bg-zinc-900" x-data="heroSlider({{ count($banners) + 1 }})" aria-roledescription="carousel" aria-label="{{ __('What you can do on FunAsia') }}"
             x-on:mouseenter="hold = true" x-on:mouseleave="hold = false"
             x-on:touchstart.passive="touch($event)" x-on:touchend.passive="swipe($event)">
        <img src="{{ asset('images/photos/'.$heroPhoto.'.webp') }}" alt="" fetchpriority="high"
             class="fa-ken-burns absolute inset-0 -z-20 size-full object-cover">
        @foreach ($banners as [$photo])
            {{-- Loaded after the page is ready, so the first banner stays fast --}}
            <img x-bind:src="ready ? @js(asset('images/photos/'.$photo.'.webp')) : null" alt="" x-bind:class="i === {{ $loop->iteration }} ? 'opacity-100' : 'opacity-0'"
                 class="absolute inset-0 -z-20 size-full object-cover opacity-0 transition-opacity duration-1000">
        @endforeach
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-zinc-950/90 via-zinc-950/60 to-zinc-950/10"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-zinc-950/70 to-transparent"></div>

        <div class="mx-auto grid max-w-7xl gap-10 px-4 pb-32 pt-14 text-white sm:px-6 sm:pt-20 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end lg:pb-36">
          <div class="min-w-0">
            {{-- All banners share one grid cell, so the search box below never moves --}}
            <div class="grid items-end">
                <div class="transition duration-500 [grid-area:1/1]" x-bind:class="i === 0 || 'pointer-events-none opacity-0'" x-bind:inert="i !== 0" role="group" aria-roledescription="slide">
                    <p data-hero-fade class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-sm font-medium ring-1 ring-white/25 backdrop-blur">
                        <span class="fa-live-dot size-2 rounded-full bg-brand-saffron"></span>
                        {{ __('Your local community across the US and Canada') }}
                    </p>

                    <h1 class="font-display mt-5 max-w-4xl text-[2.6rem] leading-[1.05] drop-shadow-lg sm:text-6xl lg:text-7xl">
                        <span data-hero-title class="block">{{ __('Bringing The Community') }}</span>
                        <span data-hero-fade class="block bg-gradient-to-r from-brand-saffron via-amber-300 to-brand-orange fa-sheen bg-clip-text pb-2 text-transparent">{{ __('Together') }}</span>
                    </h1>

                    <p data-hero-fade class="mt-5 max-w-2xl text-lg text-white/85 sm:text-xl">
                        {{ __('Jobs, rooms, things for sale, events and local businesses, from people near you.') }}
                    </p>
                </div>
                @foreach ($banners as [, $title, $gold, $text, $cta, $url, $cta2, $url2])
                    <div class="pointer-events-none opacity-0 transition duration-500 [grid-area:1/1]" x-bind:class="{ 'pointer-events-none opacity-0': i !== {{ $loop->iteration }} }" inert x-bind:inert="i !== {{ $loop->iteration }}" role="group" aria-roledescription="slide">
                        <h2 class="font-display max-w-4xl text-[2.6rem] leading-[1.05] drop-shadow-lg sm:text-6xl lg:text-7xl">
                            <span class="block">{{ $title }}</span>
                            <span class="block text-brand-saffron">{{ $gold }}</span>
                        </h2>
                        <p class="mt-5 max-w-2xl text-lg text-white/85 sm:text-xl">{{ $text }}</p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="{{ $url }}" class="fa-press rounded-xl bg-brand-saffron px-5 py-2.5 font-semibold text-zinc-900 transition hover:bg-white">{{ $cta }}</a>
                            <a href="{{ $url2 }}" class="fa-press rounded-xl border border-white/50 px-5 py-2.5 font-semibold transition hover:border-white hover:bg-white/15">{{ $cta2 }}</a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Search card --}}
            <form data-hero-fade action="{{ route('listings.browse', 'near-me') }}" method="GET" role="search"
                  class="mt-8 flex max-w-3xl flex-col gap-2 rounded-2xl bg-white p-2 text-zinc-900 shadow-2xl shadow-black/30 sm:flex-row sm:items-center dark:bg-zinc-900 dark:text-zinc-100">
                <label for="hero-q" class="sr-only">{{ __('Search') }}</label>
                <div class="flex flex-1 items-center gap-2 px-3">
                    <flux:icon.magnifying-glass class="size-5 shrink-0 text-zinc-400" />
                    <input id="hero-q" name="q" type="search" placeholder="{{ __('Search jobs, rooms, cars, services…') }}"
                           class="w-full bg-transparent py-3 text-base outline-none placeholder:text-zinc-400">
                </div>
                <button type="button" x-on:click="$dispatch('open-location')"
                        class="fa-press inline-flex items-center gap-1.5 rounded-xl border-zinc-200 px-3 py-2.5 text-sm text-zinc-600 hover:bg-zinc-100 sm:border-s dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <flux:icon.map-pin variant="micro" class="text-brand-red" />
                    {{ $city?->label() ?? __('Anywhere') }}
                    <flux:icon.chevron-down variant="micro" class="opacity-60" />
                </button>
                <button type="submit" class="fa-press rounded-xl bg-brand-red px-7 py-3 font-semibold text-white shadow-md shadow-brand-red/30 transition hover:bg-brand-red-dark">
                    {{ __('Search') }}
                </button>
            </form>

            <div data-hero-fade class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="font-medium text-white/80">{{ __('Popular:') }}</span>
                @foreach ($popular as $chip)
                    <a href="{{ route('listings.category', array_values([$where, ...explode('/', $chip['path'])])) }}"
                       class="fa-press rounded-full bg-white/15 px-3 py-1 font-medium ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-brand-red">{{ $chip['label'] }}</a>
                @endforeach
            </div>

            <div class="mt-6 flex items-center gap-1" x-cloak>
                <button type="button" x-on:click="go(i - 1)" class="rounded-full p-2 text-white/80 transition hover:bg-white/15 hover:text-white" aria-label="{{ __('Previous banner') }}"><flux:icon.chevron-left variant="mini" /></button>
                @for ($n = 0; $n <= count($banners); $n++)
                    <button type="button" x-on:click="go({{ $n }})" class="group flex h-9 items-center px-1" aria-label="{{ __('Banner :n', ['n' => $n + 1]) }}" x-bind:aria-current="i === {{ $n }}">
                        <span class="h-1.5 rounded-full transition-all duration-500" x-bind:class="i === {{ $n }} ? 'w-9 bg-brand-saffron' : 'w-4 bg-white/50 group-hover:bg-white'"></span>
                    </button>
                @endfor
                <button type="button" x-on:click="go(i + 1)" class="rounded-full p-2 text-white/80 transition hover:bg-white/15 hover:text-white" aria-label="{{ __('Next banner') }}"><flux:icon.chevron-right variant="mini" /></button>
                <button type="button" x-on:click="playing = ! playing" class="rounded-full p-2 text-white/80 transition hover:bg-white/15 hover:text-white" x-bind:aria-label="playing ? @js(__('Pause banners')) : @js(__('Play banners'))">
                    <flux:icon.pause variant="micro" x-show="playing" /><flux:icon.play variant="micro" x-show="! playing" />
                </button>
            </div>
          </div>

            {{-- FunAsia Radio: what is on air, one tap to play --}}
            @if ($flagship)
                <x-hub::listen :station="$flagship" data-hero-fade class="fa-press group w-full overflow-hidden rounded-3xl bg-white text-start text-zinc-900 shadow-2xl shadow-black/40 sm:w-80 dark:bg-zinc-900 dark:text-zinc-100">
                    <span class="relative block aspect-[4/3] overflow-hidden bg-zinc-800">
                        <img src="{{ $onAir['photo'] ?? asset('images/photos/card-radio.webp') }}" alt="" class="size-full object-cover object-top transition duration-700 group-hover:scale-105">
                        <span class="absolute start-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-brand-red px-3 py-1 text-xs font-semibold text-white"><span class="fa-live-dot size-1.5 rounded-full bg-white"></span>{{ __('On air') }}</span>
                        <span class="absolute inset-x-0 bottom-0 flex h-16 items-end gap-1 bg-gradient-to-t from-zinc-950/80 to-transparent px-4 pb-2" aria-hidden="true">
                            @foreach ([40, 70, 55, 90, 35, 65, 80, 45, 60, 30, 75, 50, 85, 40, 65, 55, 70, 35] as $h)
                                <span class="fa-eq flex-1 rounded-full bg-brand-saffron" style="animation-delay: -{{ $loop->index / 7 }}s; animation-duration: {{ 0.7 + ($loop->index % 4) / 8 }}s"></span>
                            @endforeach
                        </span>
                    </span>
                    <span class="flex items-center gap-4 p-4">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-lg font-semibold">{{ $onAir['title'] ?? $flagship['name'] }}</span>
                            <span class="block truncate text-sm text-zinc-500 dark:text-zinc-400">{{ $onAir ? __('with :name', ['name' => $onAir['host']]).' · '.$flagship['genre'] : $flagship['genre'] }}</span>
                        </span>
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-brand-red text-white shadow-lg shadow-brand-red/40 transition group-hover:scale-110"><flux:icon.play variant="solid" class="size-6" /></span>
                    </span>
                </x-hub::listen>
            @else
                <dl data-hero-fade class="flex gap-6 text-sm lg:justify-end lg:pb-2 lg:text-end">
                    <div><dd class="font-display text-2xl" data-count-to="{{ $stats['towns'] }}">{{ number_format($stats['towns']) }}</dd><dt class="text-white/70">{{ __('Towns covered') }}</dt></div>
                    <div><dd class="font-display text-2xl" data-count-to="{{ $stats['hubs'] }}">{{ number_format($stats['hubs']) }}</dd><dt class="text-white/70">{{ __('City hubs') }}</dt></div>
                    <div><dd class="font-display text-2xl" data-count-to="{{ $stats['live'] }}">{{ number_format($stats['live']) }}</dd><dt class="text-white/70">{{ __('Live ads') }}</dt></div>
                </dl>
            @endif
        </div>
    </section>

    {{-- ============================ Icon strip, overlapping the banner ============================ --}}
    <nav aria-label="{{ __('What are you looking for?') }}" class="relative z-10 mx-auto -mt-20 max-w-7xl px-4 sm:px-6">
        <ul data-reveal class="grid grid-cols-4 gap-1 rounded-2xl bg-white p-2 shadow-xl shadow-zinc-900/10 ring-1 ring-zinc-200/70 sm:grid-cols-6 {{ count($strip) === 12 ? 'lg:grid-cols-12' : 'lg:grid-cols-11' }} dark:bg-zinc-950 dark:ring-zinc-800">
            @foreach ($strip as [$url, $icon, $label])
                <li>
                    <a href="{{ $url }}" class="group flex h-full flex-col items-center gap-2 rounded-xl px-1 py-3 text-center transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-red/8 text-brand-red transition group-hover:bg-brand-red group-hover:text-white dark:bg-brand-red/15 dark:text-brand-coral"><flux:icon :icon="$icon" class="fa-hop size-6" /></span>
                        <span class="text-xs font-semibold leading-tight text-zinc-700 group-hover:text-brand-red sm:text-[13px] dark:text-zinc-200">{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- ============================ Stations ============================ --}}
    @if ($stations !== [])
        <section aria-labelledby="stations-heading" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6">
            <div data-reveal class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="stations-heading" class="font-display text-3xl sm:text-4xl">{{ __('Many voices. One community.') }}</h2>
                <a href="{{ route('hub.radio') }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-brand-red dark:text-brand-coral">{{ __('All of FunAsia Radio') }} <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" /></a>
            </div>
            <x-hub::stations :stations="$stations" class="mt-6" />
        </section>
    @endif

    {{-- ============================ Banner ads (admin: Placements → "Home page: top banner") ============================ --}}
    <x-sponsors::slot name="home_banner" style="banner" class="mx-auto mt-8 max-w-7xl px-4 sm:px-6" />

    {{-- ============================ Presenters ============================ --}}
    @if ($presenters !== [])
        <section aria-labelledby="presenters-heading" class="mt-14 bg-brand-saffron/15 py-14 dark:bg-zinc-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <h2 id="presenters-heading" data-reveal class="font-display text-3xl sm:text-4xl">{{ __('The voices of FunAsia') }}</h2>
                <p data-reveal class="mt-2 text-zinc-600 dark:text-zinc-300">{{ __('Call the studio and say hello:') }} <a href="tel:{{ config('funasia.contact.studio_phone') }}" class="font-semibold text-brand-red dark:text-brand-coral">{{ config('funasia.contact.studio_phone') }}</a></p>
                <x-hub::presenters :shows="$presenters" class="mt-6" />
            </div>
        </section>
    @endif

    {{-- ============================ At a glance: jobs, for sale, events, news, radio, travel, businesses ============================ --}}
    <section aria-label="{{ __('At a glance') }}" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6">
        <h2 data-reveal class="mb-6 font-display text-3xl sm:text-4xl">{{ __('What people are posting') }}</h2>
        <div class="grid gap-5 lg:grid-cols-4">
            <div class="grid gap-5 md:grid-cols-2 lg:col-span-3 lg:grid-cols-3">
                {{-- Jobs --}}
                <div data-reveal class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800">
                    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3.5 dark:border-zinc-800">
                        <h3 class="flex items-center gap-2 font-semibold"><flux:icon.briefcase variant="mini" class="text-brand-red" /> {{ __('Latest jobs') }}</h3>
                        <a href="{{ route('listings.category', [$where, 'jobs']) }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-red hover:underline dark:text-brand-coral">{{ __('View all') }} <flux:icon.chevron-right variant="micro" /></a>
                    </div>
                    <ul class="flex-1 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($jobs as $job)
                            @php
                                $type = $jobType[$job->details['employment_type'] ?? ''] ?? null;
                            @endphp
                            <li>
                                <a href="{{ $presenter->url($job) }}" class="group flex items-center gap-3 px-4 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $avatar[$job->id % count($avatar)] }} text-sm font-bold text-white shadow-sm">{{ mb_strtoupper(mb_substr($job->title, 0, 1)) }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold group-hover:text-brand-red">{{ $job->title }}</span>
                                        <span class="block truncate text-xs text-zinc-500">{{ $presenter->placeName($job) }}</span>
                                    </span>
                                    @if ($type)
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $type[1] }}">{{ $type[0] }}</span>
                                    @endif
                                </a>
                            </li>
                        @empty
                            <li class="flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-zinc-500">
                                <img src="{{ asset('images/photos/card-jobs.webp') }}" alt="" loading="lazy" class="h-20 w-full rounded-xl object-cover">
                                {{ __('Hiring? The first job post each month is free.') }}
                                <a href="{{ route('listings.create') }}" class="font-semibold text-brand-red">{{ __('Post a job') }}</a>
                            </li>
                        @endforelse
                    </ul>
                </div>

                {{-- For sale --}}
                <div data-reveal class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800">
                    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3.5 dark:border-zinc-800">
                        <h3 class="flex items-center gap-2 font-semibold"><flux:icon.shopping-bag variant="mini" class="text-brand-red" /> {{ __('For sale') }}</h3>
                        <a href="{{ route('listings.category', [$where, 'for-sale']) }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-red hover:underline dark:text-brand-coral">{{ __('View all') }} <flux:icon.chevron-right variant="micro" /></a>
                    </div>
                    <ul class="flex-1 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($forSale as $item)
                            <li>
                                <a href="{{ $presenter->url($item) }}" class="group flex items-center gap-3 px-4 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                                    <span class="h-14 w-20 shrink-0 overflow-hidden rounded-lg bg-zinc-100">
                                        @if ($item->coverPhoto)
                                            <img src="{{ $item->coverPhoto->thumbUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-110">
                                        @else
                                            @include('listings::partials.placeholder', ['listing' => $item, 'iconSize' => 'size-6'])
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold group-hover:text-brand-red">{{ $item->title }}</span>
                                        @if ($item->formattedPrice())
                                            <span class="block text-sm font-bold text-brand-red">{{ $item->formattedPrice() }}</span>
                                        @endif
                                        <span class="block truncate text-xs text-zinc-500">{{ $presenter->placeName($item) }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="px-4 py-8 text-center text-sm text-zinc-500">
                                {{ __('Sell what you no longer need. Posting is free.') }}
                                <a href="{{ route('listings.create') }}" class="mt-1 block font-semibold text-brand-red">{{ __('Post an ad') }}</a>
                            </li>
                        @endforelse
                    </ul>
                </div>

                {{-- Events --}}
                <div data-reveal class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800">
                    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3.5 dark:border-zinc-800">
                        <h3 class="flex items-center gap-2 font-semibold"><flux:icon.calendar-days variant="mini" class="text-brand-red" /> {{ __('Upcoming events') }}</h3>
                        <a href="{{ route('community.events') }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-red hover:underline dark:text-brand-coral">{{ __('View all') }} <flux:icon.chevron-right variant="micro" /></a>
                    </div>
                    <ul class="flex-1 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($events as $event)
                            <li>
                                <a href="{{ $event->listing->url }}" class="group flex items-center gap-3 px-4 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                                    <span class="flex w-12 shrink-0 flex-col items-center rounded-xl bg-rose-50 py-1 leading-none text-rose-600 ring-1 ring-rose-100 dark:bg-rose-500/10 dark:ring-rose-500/20">
                                        <span class="text-[10px] font-bold uppercase tracking-wider">{{ $event->startsOn->isoFormat('MMM') }}</span>
                                        <span class="font-display text-2xl">{{ $event->startsOn->format('j') }}</span>
                                    </span>
                                    <span class="h-12 w-16 shrink-0 overflow-hidden rounded-lg">
                                        @if ($event->listing->thumbUrl)
                                            <img src="{{ $event->listing->thumbUrl }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-110">
                                        @else
                                            <img src="{{ asset('images/photos/card-events.webp') }}" alt="" loading="lazy" class="size-full object-cover opacity-90 transition duration-500 group-hover:scale-110">
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold group-hover:text-brand-red">{{ $event->listing->title }}</span>
                                        <span class="block truncate text-xs text-zinc-500">{{ $event->listing->place }}</span>
                                        <span class="block text-xs text-zinc-500">{{ $event->startsOn->isoFormat('ddd, D MMM') }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="px-4 py-8 text-center text-sm text-zinc-500">
                                {{ __('Organising something? Post it free and sell tickets here.') }}
                                <a href="{{ route('listings.create') }}" class="mt-1 block font-semibold text-brand-red">{{ __('Post an event') }}</a>
                            </li>
                        @endforelse
                    </ul>
                </div>

                <x-hub::news-card data-reveal class="lg:col-span-2" />

                {{-- Travel --}}
                <a data-reveal href="{{ route('guides.travel') }}" class="fa-card group flex flex-col md:max-lg:col-span-2 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800">
                    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3.5 dark:border-zinc-800">
                        <h3 class="flex items-center gap-2 font-semibold"><flux:icon.paper-airplane variant="mini" class="text-brand-red" /> {{ __('Travel') }}</h3>
                        <flux:icon.chevron-right variant="micro" />
                    </div>
                    <div class="relative h-36 overflow-hidden">
                        <img src="{{ asset('images/photos/card-travel.webp') }}" alt="" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-105">
                        <img src="{{ asset('images/photos/card-flight.webp') }}" alt="" loading="lazy" class="absolute bottom-3 end-3 h-14 w-20 rounded-lg object-cover shadow-lg ring-2 ring-white">
                    </div>
                    <div class="p-4">
                        <p class="font-semibold group-hover:text-brand-red">{{ __('Plan your next trip') }}</p>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Official travel advice for any country, your nearest airports and a world clock.') }}</p>
                    </div>
                </a>
            </div>

            {{-- Right column: join, businesses, grow --}}
            <div class="grid content-start gap-5 md:grid-cols-2 lg:grid-cols-1">
                @guest
                    <div data-reveal class="relative isolate overflow-hidden rounded-2xl bg-zinc-900 p-5 text-white shadow-lg">
                        <img src="{{ asset('images/photos/hub-community-sm.webp') }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover">
                        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-zinc-950/95 via-zinc-900/80 to-brand-red/50"></div>
                        <p class="font-display text-2xl">{{ __('Join your community') }}</p>
                        <p class="mt-1 text-sm text-white/85">{{ __('Free alerts for new ads, saved searches, messages and a free Featured week for your first ad.') }}</p>
                        <a href="{{ route('register') }}" class="fa-press mt-4 inline-flex rounded-xl bg-white px-4 py-2 text-sm font-bold text-brand-red shadow hover:shadow-lg">{{ __('Sign up free') }}</a>
                    </div>
                @else
                    <div data-reveal class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-amber-400 via-orange-500 to-brand-red p-5 text-white shadow-lg shadow-orange-500/20">
                        <flux:icon.star class="absolute -end-4 -top-4 -z-10 size-28 text-white/15" />
                        <p class="font-display text-2xl">FunAsia Plus</p>
                        <p class="mt-1 text-sm text-white/90">{{ __('25 live ads, 3 free bumps a month, every ad highlighted.') }}</p>
                        <a href="{{ route('billing.plus') }}" class="fa-press mt-4 inline-flex rounded-xl bg-white px-4 py-2 text-sm font-bold text-brand-red shadow hover:shadow-lg">{{ __('See Plus') }}</a>
                    </div>
                @endguest

                {{-- Businesses: paid Premium first, always labelled --}}
                <div data-reveal class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800">
                    <div class="flex items-center justify-between px-4 pt-4">
                        <h2 class="font-semibold">{{ __('Local businesses') }}</h2>
                        <a href="{{ route('businesses.index') }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-red hover:underline">{{ __('View all') }} <flux:icon.chevron-right variant="micro" /></a>
                    </div>
                    <ul class="mt-2 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($businesses as $business)
                            <li>
                                <a href="{{ $business->url }}" class="group flex items-center gap-3 px-4 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-red/8 text-brand-red dark:bg-brand-red/15">
                                        <flux:icon :icon="$business->icon" class="size-6" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-1 truncate text-sm font-semibold group-hover:text-brand-red">
                                            {{ $business->name }}
                                            @if ($business->isVerified)<flux:icon.check-badge variant="micro" class="shrink-0 text-sky-500" aria-label="{{ __('Verified') }}" />@endif
                                        </span>
                                        <span class="block truncate text-xs text-zinc-500">
                                            {{ $business->typeLabel }}@if ($business->distanceMiles !== null) · {{ $km ? round($business->distanceMiles * 1.609, 1).' km' : round($business->distanceMiles, 1).' mi' }}@endif
                                        </span>
                                    </span>
                                    @if ($business->isFeatured)
                                        <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-800">{{ __('Featured') }}</span>
                                    @endif
                                </a>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-sm text-zinc-500">{{ __('Restaurants, shops and services near you.') }}</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Grow your business --}}
                <a data-reveal href="{{ route('businesses.create') }}" class="fa-card group relative isolate flex items-center justify-between gap-3 overflow-hidden rounded-2xl bg-gradient-to-br from-brand-orange to-brand-red p-5 text-white shadow-lg shadow-brand-red/20 md:col-span-2 lg:col-span-1">
                    <svg viewBox="0 0 120 60" class="absolute -bottom-1 end-0 -z-10 w-40 text-white/20" aria-hidden="true"><path d="M0 55 L25 40 L45 46 L70 24 L90 30 L118 6" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <div>
                        <p class="font-display text-xl leading-tight">{{ __('Grow your business') }}</p>
                        <p class="mt-1 text-sm text-white/90">{{ __('List it free; customers near you find you here.') }}</p>
                        <span class="mt-3 inline-flex items-center gap-1 rounded-lg bg-white px-3 py-1.5 text-sm font-bold text-brand-red transition group-hover:bg-brand-saffron">{{ __('List your business') }} <flux:icon.arrow-right variant="micro" /></span>
                    </div>
                    <flux:icon.building-storefront class="size-16 shrink-0 text-white/90 transition group-hover:scale-110" />
                </a>
            </div>
        </div>
    </section>

    {{-- ============================ Festival greeting (when one is near) ============================ --}}
    <x-community::festive-banner />

    {{-- ============================ Today: weather, prayer, rates, news ============================ --}}
    <x-hub::today />

    {{-- Sponsored banner (labelled; empty when nothing is booked) --}}
    <x-sponsors::slot name="home_middle" style="tiles" class="mx-auto mt-12 max-w-7xl px-4 sm:px-6" />

    {{-- ============================ Community ============================ --}}
    <section aria-labelledby="community-heading" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6">
        <h2 id="community-heading" data-reveal class="font-display text-3xl">{{ __('Everything else you need') }}</h2>
        <ul class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($communityTiles as [$route, $icon, $label, $hint])
                <li data-reveal>
                    <a href="{{ route($route) }}" class="fa-card group flex h-full flex-col gap-2 rounded-2xl border border-zinc-200 bg-white p-5 hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                        <flux:icon :icon="$icon" class="fa-hop size-8 text-brand-red dark:text-brand-coral" />
                        <span class="mt-2 text-lg font-semibold leading-tight group-hover:text-brand-red">{{ $label }}</span>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $hint }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ============================ Fresh near you ============================ --}}
    <section aria-labelledby="fresh-heading" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6">
        <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="fresh-heading" class="font-display text-3xl">
                    {{ $near ? __('Fresh near :place', ['place' => $city->name]) : __('Fresh across North America') }}
                </h2>
                @if ($near && ! $freshIsNearby)
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Nothing new within :radius yet, so here are the closest ads.', ['radius' => $scope->radiusLabel()]) }}</p>
                @elseif (! $near)
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        <button type="button" x-on:click="$dispatch('open-location')" class="font-medium text-brand-red hover:underline dark:text-brand-coral">{{ __('Set your location') }}</button>
                        {{ __('to see what is near you.') }}
                    </p>
                @endif
            </div>
            @if ($fresh->isNotEmpty())
                <a href="{{ route('listings.browse', $where) }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-brand-red dark:text-brand-coral">
                    {{ __('See all') }} <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                </a>
            @endif
        </div>

        @if ($fresh->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($fresh as $listing)
                    <div data-reveal>@include('listings::partials.card', ['km' => $km])</div>
                @endforeach
            </div>
        @else
            <div data-reveal class="mt-6 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <div aria-hidden="true" class="flex gap-1.5">
                    <span class="size-3 rounded-full bg-brand-red"></span><span class="size-2.5 rounded-full bg-brand-orange"></span><span class="size-2 rounded-full bg-brand-saffron"></span>
                </div>
                <p class="text-lg font-semibold">{{ __('Be the first to post') }}</p>
                <p class="max-w-md text-sm text-zinc-500 dark:text-zinc-400">{{ __('It is free for individuals and takes about a minute.') }}</p>
                <flux:button variant="primary" icon="plus" :href="route('listings.create')" class="mt-2">{{ __('Post an ad') }}</flux:button>
            </div>
        @endif
    </section>

    {{-- ============================ Explore North America ============================ --}}
    <section aria-labelledby="hubs-heading" class="mx-auto max-w-7xl px-4 pt-20 sm:px-6" x-data="{ country: @js(($city?->countryCode ?? 'US') === 'CA' ? 'CA' : 'US') }">
        <div data-reveal class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="hubs-heading" class="font-display text-3xl">{{ __('Explore North America') }}</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Big community hubs, plus every town in between.') }}</p>
            </div>
            <div class="inline-flex rounded-full border border-zinc-200 bg-white p-1 text-sm dark:border-zinc-700 dark:bg-zinc-900" role="tablist">
                @foreach (['US' => __('United States'), 'CA' => __('Canada')] as $code => $label)
                    <button type="button" role="tab" x-on:click="country = '{{ $code }}'" x-bind:aria-selected="country === '{{ $code }}'"
                            x-bind:class="country === '{{ $code }}' ? 'bg-brand-red text-white shadow' : 'text-zinc-600 dark:text-zinc-300'"
                            class="rounded-full px-4 py-1.5 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        @foreach ($hubsByCountry as $code => $hubs)
            <ul x-show="country === '{{ $code }}'" x-transition.opacity.duration.300ms class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" @if ($code !== (($city?->countryCode ?? 'US') === 'CA' ? 'CA' : 'US')) x-cloak @endif>
                {{-- Hubs with a photo first, as picture tiles; the rest as compact cards --}}
                @foreach (collect($hubs)->sortBy(fn ($hub) => in_array($hub->slug, $photoHubs, true) ? 0 : 1)->values() as $hub)
                    @if (in_array($hub->slug, $photoHubs, true))
                        <li data-reveal class="row-span-2">
                            <a href="{{ route('listings.browse', $hub->slug) }}" class="fa-card group relative isolate flex h-full min-h-36 flex-col justify-end overflow-hidden rounded-2xl p-4 text-white shadow-md">
                                <img src="{{ asset('images/photos/hub-'.$hub->slug.'-sm.webp') }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover transition duration-700 group-hover:scale-110">
                                <span class="absolute inset-0 -z-10 bg-gradient-to-t from-zinc-950/85 via-zinc-950/30 to-transparent"></span>
                                <span class="font-semibold drop-shadow">{{ $hub->name }}</span>
                                <span class="text-xs text-white/80">{{ $hub->regionCode }}</span>
                            </a>
                        </li>
                    @else
                        <li data-reveal>
                            <a href="{{ route('listings.browse', $hub->slug) }}"
                               class="fa-card group flex h-full items-center justify-between gap-2 rounded-2xl border border-zinc-200 bg-white px-4 py-3.5 hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                                <span>
                                    <span class="block font-semibold">{{ $hub->name }}</span>
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $hub->regionCode }}</span>
                                </span>
                                <flux:icon.arrow-up-right variant="micro" class="text-zinc-300 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-brand-red" />
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endforeach
    </section>

    {{-- Bottom banner ads --}}
    <x-sponsors::slot name="home_bottom" style="banner" class="mx-auto mt-16 max-w-7xl px-4 sm:px-6" />

    {{-- ============================ Post CTA ============================ --}}
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6">
        <div data-reveal class="relative isolate overflow-hidden rounded-3xl bg-brand-gradient px-6 py-12 text-white shadow-xl shadow-brand-red/20 sm:px-12">
            <img src="{{ asset('images/photos/card-housing.webp') }}" alt="" loading="lazy" class="absolute inset-y-0 end-0 -z-20 hidden h-full w-1/2 object-cover opacity-40 mix-blend-luminosity md:block">
            <div class="absolute inset-0 -z-10 hidden bg-gradient-to-r from-brand-red via-brand-red/80 to-transparent md:block"></div>
            <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                <div>
                    <h2 class="font-display text-3xl sm:text-4xl">{{ __('Post in under a minute') }}</h2>
                    <p class="mt-2 max-w-xl text-white/85">{{ __('Photos first, then a few details. Free for individuals, seen across your community.') }}</p>
                </div>
                <a href="{{ route('listings.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 font-semibold text-brand-red shadow-lg transition hover:shadow-xl">
                    <flux:icon.plus variant="mini" /> {{ __('Post an ad') }}
                </a>
            </div>
        </div>
    </section>

    {{-- ============================ Trust ============================ --}}
    <section aria-labelledby="trust-heading" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6">
        <h2 id="trust-heading" class="sr-only">{{ __('Staying safe') }}</h2>
        <ul class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['check-badge', __('Reviewed ads'), __('Every new ad is checked by our team before it goes live.')],
                ['map-pin', __('Your address stays private'), __('Rooms and items show an area, never an exact address. Photo locations are removed.')],
                ['shield-check', __('Scam warnings'), __('We watch for common scams, like paying before a viewing.')],
            ] as [$icon, $heading, $text])
                <li data-reveal class="flex gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-trust-soft text-trust dark:bg-trust/15"><flux:icon :icon="$icon" class="size-6" /></span>
                    <div>
                        <p class="font-semibold">{{ $heading }}</p>
                        <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ============================ The app ============================ --}}
    <section aria-labelledby="app-heading" class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
        <div data-reveal class="flex flex-wrap items-center justify-between gap-6 rounded-3xl bg-brand-saffron px-6 py-10 text-zinc-900 sm:px-12">
            <div>
                <h2 id="app-heading" class="font-display text-3xl sm:text-4xl">{{ __('Take FunAsia everywhere') }}</h2>
                <p class="mt-2 max-w-lg">{{ __('Get the BigFan app. Free on iPhone and Android.') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ config('funasia.contact.app_store') }}" target="_blank" rel="noopener" class="fa-press rounded-xl bg-zinc-900 px-6 py-3 font-semibold text-white transition hover:bg-brand-red">App Store</a>
                <a href="{{ config('funasia.contact.google_play') }}" target="_blank" rel="noopener" class="fa-press rounded-xl bg-zinc-900 px-6 py-3 font-semibold text-white transition hover:bg-brand-red">Google Play</a>
            </div>
        </div>
    </section>

    <x-hub::advertise />
</x-layouts::public>
