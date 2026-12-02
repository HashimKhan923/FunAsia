{{-- Public site layout. Used as <x-layouts::public>. --}}
@inject('visitorLocation', 'App\Modules\Geo\Contracts\VisitorLocation')
@inject('geoDirectory', 'App\Modules\Geo\Contracts\GeoDirectory')
@inject('inbox', 'App\Modules\Messaging\Contracts\Inbox')
@php
    $unread = auth()->check() ? $inbox->unreadCount((int) auth()->id()) : 0;
    $tab = fn (bool $on) => $on ? 'text-brand-red dark:text-brand-coral' : '';
    $here = $visitorLocation->city();
    $radius = $visitorLocation->radiusMiles();
    $radii = \App\Modules\Geo\Services\SessionVisitorLocation::RADII;
    $km = $here?->usesKilometres() ?? false;
    $hubs = $geoDirectory->metros();
    // Header menu: [url, icon, label, is current page]
    $browseIn = $here ? 'near-me' : 'us';
    $menu = [
        [route('home'), 'home', __('Home'), request()->routeIs('home')],
        [route('listings.category', [$browseIn, 'jobs']), 'briefcase', __('Jobs'), request()->is('*/jobs*')],
        [route('listings.category', [$browseIn, 'housing']), 'home-modern', __('Housing'), request()->is('*/housing*')],
        [route('listings.category', [$browseIn, 'for-sale']), 'shopping-bag', __('For sale'), request()->is('*/for-sale*')],
        [route('community.events'), 'calendar-days', __('Events'), request()->routeIs('community.events', 'tickets.*')],
        [route('businesses.index'), 'building-storefront', __('Directory'), request()->routeIs('businesses.*', 'quotes.*', 'leads.*')],
        [route('hub.radio'), 'radio', __('Radio'), request()->routeIs('hub.radio')],
        [route('hub.news'), 'newspaper', __('News'), request()->routeIs('hub.news')],
        [route('community.festivals'), 'calendar', __('Holidays'), request()->routeIs('community.festivals')],
    ];
    $moreMenu = [
        ['guides.travel', 'paper-airplane', __('Travel'), __('Advice for any country, airports, world clock'), 'bg-cyan-50 text-cyan-600'],
        ['ask.index', 'chat-bubble-left-right', __('Ask the community'), __('Questions answered by people who know'), 'bg-violet-50 text-violet-600'],
        ['guides.students', 'academic-cap', __('Students'), __('Rooms, jobs and food near campus'), 'bg-blue-50 text-blue-600'],
        ['guides.settle-in', 'map', __('Settle in'), __('Your first weeks, step by step'), 'bg-rose-50 text-rose-600'],
        ['hub.podcasts', 'microphone', __('Podcasts'), __('News, money, science and culture'), 'bg-zinc-100 text-zinc-700'],
        ['billing.plus', 'star', __('FunAsia Plus'), __('More ads, free bumps'), 'bg-orange-50 text-orange-600'],
        ['quotes.create', 'clipboard-document-list', __('Request quotes'), __('One request, up to 3 local pros'), 'bg-teal-50 text-teal-600'],
    ];
    // Tiny rates line at the very top: only what hub:warm already saved, so it never slows a page.
    $ratesBase = $here?->countryCode === 'CA' ? 'cad' : 'usd';
    $topRates = \Illuminate\Support\Facades\Cache::get('hub.rates.'.$ratesBase);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::isRtl() ? 'rtl' : 'ltr' }}">
    <head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.head')
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100"
          x-data="locationPicker({ searchUrl: @js(route('location.search')), saveUrl: @js(route('location.store')), radius: {{ $radius }} })"
          x-on:keydown.escape.window="open = false"
          x-on:open-location.window="open = true; $nextTick(() => $refs.placeQuery?.focus())">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:shadow">
            {{ __('Skip to content') }}
        </a>

        @if (is_array($topRates) && ($topRates['rates'] ?? []) !== [])
            <div class="border-b border-zinc-100 bg-zinc-50 text-[11px] text-zinc-500 dark:border-zinc-900 dark:bg-zinc-950 dark:text-zinc-400">
                <a href="{{ route('hub.money') }}" class="mx-auto flex max-w-7xl items-center gap-4 overflow-x-auto whitespace-nowrap px-4 py-1 hover:text-zinc-700 sm:px-6 dark:hover:text-zinc-200" aria-label="{{ __('Exchange rates') }}">
                    <span>1 {{ $topRates['base'] }} =</span>
                    @foreach (array_slice($topRates['rates'], 0, 6, true) as $code => $rate)
                        <span class="tabular-nums">{{ $code }} {{ number_format($rate, $rate >= 100 ? 1 : 3) }}</span>
                    @endforeach
                    @if ($topRates['gold_per_ounce'] ?? null)
                        <span class="tabular-nums">{{ __('Gold') }} {{ number_format($topRates['gold_per_ounce'], 0) }}/oz</span>
                    @endif
                </a>
            </div>
        @endif

        <header data-shrink-header class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl dark:bg-zinc-950/90">
            {{-- Row 1: logo, place, account --}}
            <div class="fa-header-row mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ config('app.name') }} – {{ __('Home') }}">
                    <img src="{{ asset('images/funasia-logo.png') }}" alt="{{ config('app.name') }}" width="120" height="53" class="h-9 w-auto">
                </a>

                <button type="button" x-on:click="$dispatch('open-location')"
                        class="fa-press group inline-flex min-w-0 max-w-[15rem] shrink items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-sm text-zinc-700 shadow-xs transition hover:border-brand-red/50 hover:text-brand-red md:shrink-0 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <flux:icon.map-pin variant="micro" class="shrink-0 text-brand-red" />
                    <span class="truncate">{{ $here?->label() ?? __('Set your location') }}</span>
                    <flux:icon.chevron-down variant="micro" class="shrink-0 opacity-60 transition group-hover:translate-y-0.5" />
                </button>

                <span class="flex-1"></span>

                <x-language-picker />

                @auth
                    <a href="{{ route('inbox') }}" class="fa-press relative shrink-0 rounded-full p-2 text-zinc-600 transition hover:bg-zinc-100 hover:text-brand-red max-md:hidden dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="{{ trans_choice('Inbox, :count unread|Inbox, :count unread', $unread) }}">
                        <flux:icon.chat-bubble-left-right />
                        @if ($unread > 0)
                            <span class="absolute -end-0.5 -top-0.5 flex min-w-5 items-center justify-center rounded-full bg-brand-red px-1 text-[11px] font-bold text-white ring-2 ring-white dark:ring-zinc-950">{{ $unread > 9 ? '9+' : $unread }}</span>
                        @endif
                    </a>
                    <a href="{{ route('dashboard') }}" class="fa-press inline-flex shrink-0 items-center gap-2 rounded-full py-1 pe-3 ps-1 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 max-md:hidden dark:text-zinc-200 dark:hover:bg-zinc-800">
                        <span class="flex size-8 items-center justify-center rounded-full bg-brand-gradient text-xs font-bold text-white">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="max-lg:sr-only">{{ __('My account') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="shrink-0 rounded-full px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:text-brand-red max-md:hidden dark:text-zinc-200">{{ __('Log in') }}</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="shrink-0 rounded-full border border-zinc-300 px-4 py-1.5 text-sm font-semibold text-zinc-800 transition hover:border-brand-red hover:text-brand-red max-lg:hidden dark:border-zinc-600 dark:text-zinc-100">{{ __('Sign up') }}</a>
                    @endif
                @endauth

                <flux:button variant="primary" icon="plus" :href="route('listings.create')" class="shrink-0 max-md:hidden">
                    {{ __('Post an ad') }}
                </flux:button>
            </div>

            {{-- Row 2: the menu (phones use the bottom tab bar) --}}
            <div class="border-y border-zinc-200/80 bg-white max-md:hidden dark:border-zinc-800 dark:bg-zinc-950">
                <nav aria-label="{{ __('Main menu') }}" class="mx-auto flex h-11 max-w-7xl items-stretch px-2 text-sm font-semibold sm:px-4">
                    @foreach ($menu as [$url, $icon, $label, $on])
                        <a href="{{ $url }}" @if ($on) aria-current="page" @endif
                           @class(['group relative inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 transition lg:px-3 hover:text-brand-red',
                               'text-brand-red after:absolute after:inset-x-2 after:bottom-0 after:h-[3px] after:rounded-t-full after:bg-brand-red' => $on,
                               'text-zinc-700 dark:text-zinc-200' => ! $on,
                               'max-lg:hidden' => $loop->index >= 7])>
                            <flux:icon :icon="$icon" variant="mini" @class(['size-4 transition group-hover:scale-110', 'text-brand-red' => $on, 'text-zinc-400 group-hover:text-brand-red' => ! $on]) />
                            {{ $label }}
                        </a>
                    @endforeach

                    <div class="relative flex items-stretch" x-data="{ more: false }" x-on:click.outside="more = false" x-on:keydown.escape="more = false">
                        <button type="button" x-on:click="more = ! more" x-bind:aria-expanded="more" class="inline-flex items-center gap-1 whitespace-nowrap px-2.5 text-zinc-700 transition hover:text-brand-red lg:px-3 dark:text-zinc-200">
                            <flux:icon.squares-2x2 variant="mini" class="size-4 text-zinc-400" /> {{ __('More') }}
                            <flux:icon.chevron-down variant="micro" class="transition" x-bind:class="more && 'rotate-180'" />
                        </button>
                        <div x-show="more" x-cloak x-transition.origin.top class="absolute start-0 top-full z-50 mt-1 grid w-[32rem] grid-cols-2 gap-1 rounded-2xl bg-white p-2 shadow-2xl ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700">
                            @foreach ($moreMenu as [$name, $icon, $label, $hint, $tone])
                                <a href="{{ route($name) }}" class="group flex items-start gap-3 rounded-xl p-2.5 transition hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $tone }}"><flux:icon :icon="$icon" variant="mini" /></span>
                                    <span>
                                        <span class="block font-semibold text-zinc-800 group-hover:text-brand-red dark:text-zinc-100">{{ $label }}</span>
                                        <span class="block text-xs font-normal text-zinc-500">{{ $hint }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <span class="flex-1"></span>
                    <a href="{{ route('billing.plus') }}" class="hidden items-center gap-1.5 whitespace-nowrap px-3 text-amber-600 transition hover:text-amber-700 xl:inline-flex">
                        <flux:icon.star variant="mini" class="size-4" /> FunAsia Plus
                    </a>
                </nav>
            </div>
        </header>

        <main id="main" class="fa-safe-bottom flex-1">
            {{ $slot }}
        </main>

        <footer class="mt-20 hidden bg-zinc-900 text-zinc-300 md:block dark:bg-zinc-950">
            <div class="h-1.5 bg-brand-gradient" aria-hidden="true"></div>
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:grid-cols-[1.2fr_2fr_1fr_1fr]">
                <div class="space-y-3">
                    <p class="font-display text-3xl text-white">{{ config('app.name') }}</p>
                    <p class="text-sm">{{ __('Bringing The Community Together') }}</p>
                    <p class="text-sm text-zinc-400">{{ __('Across the United States and Canada.') }}</p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-white">{{ __('Cities') }}</p>
                    <ul class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1.5 text-sm sm:grid-cols-3">
                        @foreach ($hubs as $hub)
                            <li><a href="{{ route('listings.browse', $hub->slug) }}" class="hover:text-white">{{ $hub->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="space-y-2 text-sm">
                    <p class="font-semibold text-white">{{ __('Browse') }}</p>
                    <ul class="space-y-1.5">
                        <li><a href="{{ route('listings.browse', 'us') }}" class="hover:text-white">{{ __('All of the United States') }}</a></li>
                        <li><a href="{{ route('listings.browse', 'ca') }}" class="hover:text-white">{{ __('All of Canada') }}</a></li>
                        <li><a href="{{ route('listings.browse', 'near-me') }}" class="hover:text-white">{{ __('Near me') }}</a></li>
                    </ul>
                </div>
                <div class="space-y-2 text-sm">
                    <p class="font-semibold text-white">{{ __('Community') }}</p>
                    <ul class="space-y-1.5">
                        <li><a href="{{ route('businesses.index') }}" class="hover:text-white">{{ __('Local directory') }}</a></li>
                        <li><a href="{{ route('community.events') }}" class="hover:text-white">{{ __('Events') }}</a></li>
                        <li><a href="{{ route('community.festivals') }}" class="hover:text-white">{{ __('Holidays') }}</a></li>
                        <li><a href="{{ route('ask.index') }}" class="hover:text-white">{{ __('Ask the community') }}</a></li>
                        <li><a href="{{ route('guides.settle-in') }}" class="hover:text-white">{{ __('Settle in') }}</a></li>
                        <li><a href="{{ route('guides.students') }}" class="hover:text-white">{{ __('Students') }}</a></li>
                        <li><a href="{{ route('guides.travel') }}" class="hover:text-white">{{ __('Travel') }}</a></li>
                        <li><a href="{{ route('hub.podcasts') }}" class="hover:text-white">{{ __('Podcasts') }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-zinc-800 px-6 py-4 text-center text-xs text-zinc-500">
                &copy; {{ now()->year }} {{ config('app.name') }} ·
<a href="{{ route('legal.terms') }}" class="hover:text-zinc-300">{{ __('Terms') }}</a> ·
                <a href="{{ route('legal.privacy') }}" class="hover:text-zinc-300">{{ __('Privacy') }}</a> ·
                <a href="{{ route('legal.community-guidelines') }}" class="hover:text-zinc-300">{{ __('Community guidelines') }}</a> ·
                <a href="{{ route('legal.copyright') }}" class="hover:text-zinc-300">{{ __('Copyright') }}</a> ·
                <a href="{{ route('billing.pricing') }}" class="hover:text-zinc-300">{{ __('Pricing') }}</a> ·
                                {{ __('Place data') }} <a href="https://www.geonames.org/" class="underline hover:text-zinc-300" rel="noopener">GeoNames</a> (CC BY 4.0)
            </div>
        </footer>

        {{-- Bottom tab bar on phones (research doc, ease-of-use rule 4) --}}
        <nav aria-label="{{ __('Main') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl md:hidden dark:border-zinc-800 dark:bg-zinc-950/95">
            <ul class="grid grid-cols-5 items-end text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                <li><a href="{{ route('home') }}" class="fa-press flex flex-col items-center gap-0.5 py-2 {{ $tab(request()->routeIs('home')) }}"><flux:icon.home class="size-6" />{{ __('Home') }}</a></li>
                <li><a href="{{ route('listings.browse', 'near-me') }}" class="fa-press flex flex-col items-center gap-0.5 py-2 {{ $tab(request()->routeIs('listings.*')) }}"><flux:icon.magnifying-glass class="size-6" />{{ __('Explore') }}</a></li>
                <li class="flex justify-center">
                    <a href="{{ route('listings.create') }}" class="fa-press -mt-5 flex size-14 items-center justify-center rounded-full bg-brand-gradient text-white shadow-lg shadow-brand-red/30 ring-4 ring-white dark:ring-zinc-950" aria-label="{{ __('Post an ad') }}">
                        <flux:icon.plus class="size-7" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('inbox') }}" class="fa-press relative flex flex-col items-center gap-0.5 py-2">
                        <span class="relative">
                            <flux:icon.chat-bubble-left-right class="size-6" />
                            @if ($unread > 0)
                                <span class="absolute -end-2 -top-1 flex min-w-4 items-center justify-center rounded-full bg-brand-red px-1 text-[10px] font-bold text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
                            @endif
                        </span>
                        {{ __('Inbox') }}
                    </a>
                </li>
                <li><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="fa-press flex flex-col items-center gap-0.5 py-2"><flux:icon.user-circle class="size-6" />{{ auth()->check() ? __('My ads') : __('Log in') }}</a></li>
            </ul>
        </nav>

        {{-- Location picker --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-start sm:pt-24" role="dialog" aria-modal="true" aria-labelledby="location-title">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-zinc-950/40 backdrop-blur-sm" x-on:click="open = false"></div>
            <div x-show="open"
                 x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                 x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-4 opacity-0"
                 class="relative w-full max-w-md rounded-t-3xl bg-white p-6 shadow-2xl sm:rounded-3xl dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="location-title" class="font-display text-2xl">{{ __('Where are you?') }}</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('We show ads, events and businesses near you, anywhere in the US and Canada.') }}</p>
                    </div>
                    <button type="button" x-on:click="open = false" class="rounded-full p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="{{ __('Close') }}"><flux:icon.x-mark /></button>
                </div>

                <button type="button" x-on:click="useMyLocation()" x-bind:disabled="busy"
                        class="fa-press mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-red px-4 py-3 font-semibold text-white shadow-md shadow-brand-red/25 transition hover:bg-brand-red-dark disabled:opacity-60">
                    <flux:icon.map-pin />
                    <span x-text="busy ? @js(__('Finding you…')) : @js(__('Use my location'))"></span>
                </button>

                <div class="my-4 flex items-center gap-3 text-xs uppercase tracking-wide text-zinc-400"><span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></span>{{ __('or') }}<span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></span></div>

                <label for="place-query" class="text-sm font-medium">{{ __('Type your city') }}</label>
                <div class="relative mt-2">
                    <input id="place-query" x-ref="placeQuery" type="search" autocomplete="off" x-model="query" x-on:input.debounce.200ms="search()"
                           x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.enter.prevent="chooseHighlighted()"
                           placeholder="{{ __('e.g. Brampton, Edison or Plano, TX') }}"
                           class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 outline-none transition focus:border-brand-red focus:ring-4 focus:ring-brand-red/15 dark:border-zinc-700 dark:bg-zinc-950">
                    <ul x-show="results.length" x-transition class="absolute z-10 mt-2 max-h-64 w-full overflow-auto rounded-xl border border-zinc-200 bg-white py-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900" role="listbox">
                        <template x-for="(city, i) in results" :key="city.id">
                            <li>
                                <button type="button" x-on:click="save({ city_id: city.id })" role="option" x-bind:aria-selected="i === highlighted"
                                        x-bind:class="i === highlighted ? 'bg-zinc-100 dark:bg-zinc-800' : ''"
                                        class="flex w-full items-center justify-between px-4 py-2.5 text-start text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <span x-text="city.label"></span>
                                    <span class="text-xs text-zinc-400" x-text="city.country === 'CA' ? 'Canada' : 'USA'"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                <label for="place-radius" class="mt-4 block text-sm font-medium">{{ __('Show results within') }}</label>
                <select id="place-radius" x-model="radius" class="mt-2 w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-950">
                    @foreach ($radii as $miles)
                        <option value="{{ $miles }}">{{ \App\Modules\Geo\Support\Distance::format($miles, $km) }}</option>
                    @endforeach
                </select>

                <p x-show="error" x-text="error" class="mt-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>

                <div class="mt-5 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <p class="mb-3 text-sm font-medium">{{ __('Language') }}</p>
                    <x-language-picker inline />
                </div>
            </div>
        </div>

        {{-- Live radio mini player: survives page changes while it plays (Livewire @persist) --}}
        @persist('radio')
            <div x-data="radioPlayer" x-cloak x-show="station"
                 x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 class="fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+5rem)] z-40 sm:inset-x-auto sm:end-5 sm:w-96 md:bottom-5"
                 role="region" aria-label="{{ __('Audio player') }}">
                <audio x-ref="audio" preload="none"></audio>
                <div class="flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white/95 p-2.5 pe-3 shadow-2xl shadow-zinc-900/15 backdrop-blur-xl dark:border-zinc-700 dark:bg-zinc-900/95">
                    <div class="relative size-12 shrink-0 overflow-hidden rounded-xl bg-brand-gradient">
                        <template x-if="station?.logo"><img x-bind:src="station.logo" alt="" class="size-full object-cover" x-on:error="$el.remove()"></template>
                        <div class="absolute inset-0 flex items-end justify-center gap-[3px] pb-2" x-show="playing" aria-hidden="true">
                            <span class="fa-eq w-1 rounded-full bg-white/90"></span><span class="fa-eq w-1 rounded-full bg-white/90 [animation-delay:-.4s]"></span><span class="fa-eq w-1 rounded-full bg-white/90 [animation-delay:-.2s]"></span>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-brand-red">
                            <span class="size-1.5 rounded-full bg-brand-red" x-bind:class="playing && 'fa-live-dot'"></span>
                            <span x-text="loading ? @js(__('Connecting…')) : (isEpisode() ? (station.subtitle || @js(__('Podcast'))) : (playing ? @js(__('Live')) : @js(__('Paused'))))" class="truncate"></span>
                        </p>
                        <p class="truncate font-semibold" x-text="station?.name"></p>
                        <div x-show="isEpisode()" class="mt-1 flex items-center gap-2 text-[10px] tabular-nums text-zinc-500">
                            <span x-text="clock(current)"></span>
                            <div x-on:click="seek($event)" class="relative h-1.5 flex-1 cursor-pointer rounded-full bg-zinc-200 dark:bg-zinc-700" role="slider" :aria-valuenow="Math.round(current)" aria-valuemin="0" :aria-valuemax="Math.round(duration)" aria-label="{{ __('Position') }}">
                                <div class="absolute inset-y-0 start-0 rounded-full bg-brand-red" :style="`width: ${duration ? current / duration * 100 : 0}%`"></div>
                            </div>
                            <span x-text="clock(duration)"></span>
                        </div>
                        <p class="truncate text-xs text-red-600" x-show="error" x-text="error"></p>
                    </div>
                    <button type="button" x-show="isEpisode()" x-on:click="skip(-15)" class="rounded-full p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-brand-red dark:hover:bg-zinc-800" aria-label="{{ __('Back 15 seconds') }}">
                        <flux:icon.backward variant="mini" />
                    </button>
                    <button type="button" x-on:click="toggle()" class="fa-press flex size-11 items-center justify-center rounded-full bg-brand-red text-white shadow-md shadow-brand-red/30" x-bind:aria-label="playing ? @js(__('Pause')) : @js(__('Play'))">
                        <flux:icon.play variant="solid" class="size-5" x-show="! playing" />
                        <flux:icon.pause variant="solid" class="size-5" x-show="playing" x-cloak />
                    </button>
                    <button type="button" x-on:click="close()" class="rounded-full p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="{{ __('Close player') }}">
                        <flux:icon.x-mark variant="mini" />
                    </button>
                </div>
            </div>
        @endpersist

        @livewireScripts
        @fluxScripts
    </body>
</html>
