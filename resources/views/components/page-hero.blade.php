{{--
    Photo banner for section pages.
    <x-page-hero photo="page-news" icon="newspaper" tone="indigo" :title="__('News')" :crumb="__('News')">
        Subtitle text (default slot)
        <x-slot:actions> buttons on the right </x-slot:actions>
        <x-slot:below> chips or tabs under the title </x-slot:below>
    </x-page-hero>
--}}
@props(['photo' => null, 'title', 'icon' => null, 'tone' => 'brand', 'crumb' => null, 'compact' => false])

@php
    $tones = [
        'brand' => 'from-brand-red to-brand-orange', 'blue' => 'from-blue-600 to-sky-400', 'emerald' => 'from-emerald-600 to-teal-400',
        'orange' => 'from-orange-500 to-amber-400', 'rose' => 'from-rose-600 to-pink-400', 'violet' => 'from-violet-600 to-fuchsia-400',
        'indigo' => 'from-indigo-600 to-violet-400', 'teal' => 'from-teal-600 to-cyan-400', 'green' => 'from-green-600 to-lime-400',
        'cyan' => 'from-cyan-600 to-sky-400', 'amber' => 'from-amber-500 to-yellow-300', 'zinc' => 'from-zinc-700 to-zinc-500',
    ];
@endphp

<section {{ $attributes->merge(['class' => 'relative isolate overflow-hidden bg-zinc-900 text-white']) }}>
    @if ($photo)
        <img src="{{ asset('images/photos/'.$photo.'.webp') }}" alt="" fetchpriority="high" class="fa-ken-burns absolute inset-0 -z-20 size-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-zinc-950/90 via-zinc-950/65 to-zinc-950/25"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-24 bg-gradient-to-t from-zinc-950/50 to-transparent"></div>
    @else
        {{-- No photo (account and form pages): the section colour, dots and a large faded icon --}}
        <div class="absolute inset-0 -z-20 bg-gradient-to-br {{ $tones[$tone] ?? $tones['brand'] }}"></div>
        <svg class="absolute inset-0 -z-10 size-full text-white/10" aria-hidden="true"><defs><pattern id="hero-dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.6" fill="currentColor" /></pattern></defs><rect width="100%" height="100%" fill="url(#hero-dots)" /></svg>
        @if ($icon)
            <flux:icon :icon="$icon" class="absolute -end-8 -top-10 -z-10 size-64 text-white/15" />
        @endif
    @endif

    <div @class(['mx-auto max-w-7xl px-4 sm:px-6', 'py-8 sm:py-10' => $compact, 'py-10 sm:py-14' => ! $compact])>
        @isset($top)
            <div data-hero-fade class="mb-4 text-sm text-white/75">{{ $top }}</div>
        @endisset
        @if ($crumb)
            <nav aria-label="{{ __('Breadcrumb') }}" data-hero-fade class="mb-4 flex items-center gap-1.5 text-sm text-white/70">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <flux:icon.chevron-right variant="micro" class="rtl:rotate-180" />
                <span class="text-white">{{ $crumb }}</span>
            </nav>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="flex min-w-0 items-start gap-4">
                @if ($icon)
                    <span data-hero-fade @class(['hidden size-14 shrink-0 items-center justify-center rounded-2xl shadow-lg shadow-black/20 sm:flex',
                        'bg-gradient-to-br '.($tones[$tone] ?? $tones['brand']) => $photo,
                        'bg-white/20 ring-1 ring-white/30 backdrop-blur' => ! $photo])>
                        <flux:icon :icon="$icon" class="size-7" />
                    </span>
                @endif
                <div class="min-w-0">
                    <h1 data-hero-title class="font-display text-4xl leading-tight drop-shadow-lg sm:text-5xl">{{ $title }}</h1>
                    @if (trim((string) $slot) !== '')
                        <div data-hero-fade class="mt-2 max-w-2xl text-base text-white/85 sm:text-lg">{{ $slot }}</div>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div data-hero-fade class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>

        @isset($below)
            <div data-hero-fade class="mt-6">{{ $below }}</div>
        @endisset
    </div>
</section>
