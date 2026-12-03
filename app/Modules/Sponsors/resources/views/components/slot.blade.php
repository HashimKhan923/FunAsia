{{-- A sponsor, ad or partner slot. <x-sponsors::slot name="home_banner" /> renders nothing when the slot is empty. --}}
@props(['name', 'style' => 'card'])
@php
    $placements = \App\Modules\Sponsors\Support\Placements::for($name);
@endphp

@if ($placements->isNotEmpty())
    @if ($style === 'presented')
        {{-- One line under a page title: "Presented by …" --}}
        @php
            $p = $placements->first();
        @endphp
        <p {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5 text-sm text-zinc-500']) }}>
            {{ __('Presented by') }}
            <a href="{{ $p->clickUrl() }}" rel="sponsored noopener" target="_blank" class="inline-flex items-center gap-1.5 font-semibold text-zinc-800 hover:text-brand-red dark:text-zinc-100">
                @if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" class="h-5 w-auto">@endif
                {{ $p->advertiser }}
            </a>
            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-zinc-500 dark:bg-zinc-800">{{ $p->disclosure() }}</span>
        </p>
    @elseif ($style === 'banner')
        {{-- Wide image banner ads; several rotate every 6 seconds. Always labelled. --}}
        <div {{ $attributes->merge(['class' => 'relative']) }}
             x-data="{ i: 0, n: {{ $placements->count() }}, init() { if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => this.i = (this.i + 1) % this.n, 6000) } }">
            <div class="relative grid overflow-hidden rounded-2xl shadow-lg shadow-zinc-900/10 ring-1 ring-zinc-200/70 dark:ring-zinc-800">
                @foreach ($placements as $p)
                    <a href="{{ $p->clickUrl() }}" rel="sponsored noopener" target="_blank" aria-label="{{ $p->disclosure() }}: {{ $p->advertiser }} – {{ $p->headline }}"
                       x-show="i === {{ $loop->index }}" x-transition.opacity.duration.500ms @if (! $loop->first) x-cloak @endif
                       class="group block [grid-area:1/1]">
                        @if ($p->imageUrl())
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->headline }}" loading="lazy" class="aspect-[3/1] w-full object-cover sm:aspect-[6/1]">
                        @else
                            <span class="flex aspect-[3/1] w-full items-center justify-between gap-4 bg-gradient-to-r from-zinc-900 via-indigo-900 to-brand-red px-6 text-white sm:aspect-[6/1] sm:px-10">
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold uppercase tracking-wider text-white/70">{{ $p->advertiser }}</span>
                                    <span class="block font-display text-2xl leading-tight sm:text-4xl">{{ $p->headline }}</span>
                                    @if ($p->body)<span class="mt-1 hidden text-sm text-white/85 sm:block">{{ $p->body }}</span>@endif
                                </span>
                                @if ($p->cta_label)<span class="shrink-0 rounded-xl bg-white px-4 py-2 text-sm font-bold text-zinc-900 transition group-hover:scale-105">{{ $p->cta_label }}</span>@endif
                            </span>
                        @endif
                    </a>
                @endforeach
                <span class="pointer-events-none absolute end-2 top-2 rounded bg-black/55 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white backdrop-blur">{{ $placements->first()->disclosure() }}</span>
            </div>
            @if ($placements->count() > 1)
                <div class="mt-2 flex justify-center gap-1.5">
                    @foreach ($placements as $p)
                        <button type="button" x-on:click="i = {{ $loop->index }}" class="h-1.5 rounded-full transition-all" x-bind:class="i === {{ $loop->index }} ? 'w-6 bg-brand-red' : 'w-1.5 bg-zinc-300'" aria-label="{{ __('Ad :n', ['n' => $loop->iteration]) }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif ($style === 'tiles')
        {{-- Image ads side by side (two or three). Always labelled. --}}
        <div {{ $attributes->merge(['class' => 'grid gap-4 sm:grid-cols-2 lg:grid-cols-'.min(3, max(2, $placements->count()))]) }}>
            @foreach ($placements as $p)
                <a href="{{ $p->clickUrl() }}" rel="sponsored noopener" target="_blank" class="fa-card group relative block overflow-hidden rounded-2xl shadow-md ring-1 ring-zinc-200/70 dark:ring-zinc-800">
                    @if ($p->imageUrl())
                        <img src="{{ $p->imageUrl() }}" alt="{{ $p->headline }}" loading="lazy" class="aspect-[2/1] w-full object-cover transition duration-500 group-hover:scale-105">
                    @else
                        <span class="flex aspect-[2/1] w-full flex-col justify-end bg-gradient-to-br from-brand-red via-brand-orange to-brand-saffron p-5 text-white">
                            <span class="text-xs font-semibold uppercase tracking-wider text-white/80">{{ $p->advertiser }}</span>
                            <span class="font-display text-2xl leading-tight">{{ $p->headline }}</span>
                            @if ($p->cta_label)<span class="mt-2 w-fit rounded-lg bg-white px-3 py-1 text-sm font-bold text-zinc-900">{{ $p->cta_label }}</span>@endif
                        </span>
                    @endif
                    <span class="absolute end-2 top-2 rounded bg-black/55 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white backdrop-blur">{{ $p->disclosure() }}</span>
                </a>
            @endforeach
        </div>
    @elseif ($style === 'partners')
        {{-- Affiliate partner links, side by side --}}
        <div {{ $attributes->merge(['class' => 'rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950']) }}>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-zinc-500">{{ $placements->first()->disclosure() }}</p>
            <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach ($placements as $p)
                    <li>
                        <a href="{{ $p->clickUrl() }}" rel="sponsored noopener" target="_blank" class="group flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-brand-red/40 dark:border-zinc-700">
                            @if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" class="size-10 shrink-0 rounded-lg bg-white object-contain">@endif
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold group-hover:text-brand-red">{{ $p->headline }}</span>
                                @if ($p->body)<span class="block truncate text-xs text-zinc-500">{{ $p->body }}</span>@endif
                            </span>
                            <flux:icon.arrow-top-right-on-square variant="micro" class="shrink-0 text-zinc-400" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        {{-- A card: banner on the home page, one card in results and news --}}
        @php
            $p = $placements->first();
        @endphp
        <a href="{{ $p->clickUrl() }}" rel="sponsored noopener" target="_blank"
           {{ $attributes->merge(['class' => 'group relative flex items-center gap-4 overflow-hidden rounded-2xl border border-zinc-200 bg-white p-4 transition hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950']) }}>
            @if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="" class="size-16 shrink-0 rounded-xl bg-white object-contain sm:size-20">@endif
            <span class="min-w-0 flex-1">
                <span class="text-[10px] font-semibold uppercase tracking-wide text-zinc-500">{{ $p->disclosure() }} · {{ $p->advertiser }}</span>
                <span class="block font-semibold group-hover:text-brand-red">{{ $p->headline }}</span>
                @if ($p->body)<span class="mt-0.5 block text-sm text-zinc-600 dark:text-zinc-300">{{ $p->body }}</span>@endif
            </span>
            @if ($p->cta_label)<span class="hidden shrink-0 rounded-full bg-brand-red px-3 py-1.5 text-sm font-semibold text-white sm:inline">{{ $p->cta_label }}</span>@endif
        </a>
    @endif
@endif
