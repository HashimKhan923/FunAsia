@php
    $lead = $stories->first(fn ($s) => $s->image_url) ?? $stories->first();
    $rest = $stories->reject(fn ($s) => $s->is($lead));
    $initials = fn (string $source) => collect(explode(' ', $source))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
@endphp

<x-layouts::public :title="$category ? __(':topic news', ['topic' => __($categories[$category])]) : __('News')">
    <x-page-hero photo="page-news" icon="newspaper" tone="indigo" :title="$category ? __(':topic news', ['topic' => __($categories[$category])]) : __('News')" :crumb="__('News')">
        {{ __('Headlines from trusted publishers across the US, Canada and the world. Tap a story to read it on the publisher\'s site.') }}
        <x-slot:below>
            <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('News topics') }}">
                <a href="{{ route('hub.news') }}" @class(['fa-press shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition', 'bg-brand-red text-white shadow-md shadow-brand-red/25' => $category === null, 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red' => $category !== null])>{{ __('Front page') }}</a>
                @foreach ($categories as $key => $label)
                    <a href="{{ route('hub.news', $key) }}" @class(['fa-press shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition', 'bg-brand-red text-white shadow-md shadow-brand-red/25' => $category === $key, 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red' => $category !== $key])>{{ __($label) }}</a>
                @endforeach
            </nav>
        </x-slot:below>
    </x-page-hero>
    <x-sponsors::slot name="news_inline" class="mx-4 mt-6 max-w-7xl sm:mx-6 xl:mx-auto" />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        @if ($stories->isEmpty())
            <div class="rounded-3xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Headlines are on their way') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Stories refresh every 15 minutes.') }}</p>
            </div>
        @else
            {{-- Lead story --}}
            <a href="{{ $lead->url }}" target="_blank" rel="noopener nofollow" data-reveal
               class="fa-card group grid overflow-hidden rounded-3xl border border-zinc-200 bg-white md:grid-cols-2 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="aspect-[16/9] overflow-hidden bg-brand-gradient md:aspect-auto">
                    @if ($lead->image_url) <img src="{{ $lead->image_url }}" alt="" class="size-full object-cover" referrerpolicy="no-referrer" onerror="this.remove()"> @endif
                </div>
                <div class="flex flex-col justify-center gap-3 p-6 sm:p-8">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-red">{{ $lead->source }} · {{ __($categories[$lead->category] ?? '') }}</p>
                    <h2 class="font-display text-2xl leading-tight transition group-hover:text-brand-red sm:text-3xl">{{ $lead->title }}</h2>
                    @if ($lead->summary) <p class="text-zinc-600 dark:text-zinc-300">{{ $lead->summary }}</p> @endif
                    <p class="text-sm text-zinc-500">{{ $lead->published_at?->diffForHumans() }} · <span class="inline-flex items-center gap-1 font-medium text-brand-red">{{ __('Read on :source', ['source' => $lead->source]) }} <flux:icon.arrow-up-right variant="micro" /></span></p>
                </div>
            </a>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rest as $story)
                    <a href="{{ $story->url }}" target="_blank" rel="noopener nofollow" data-reveal
                       class="fa-card group flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-zinc-100 to-zinc-200 dark:from-zinc-900 dark:to-zinc-800">
                            {{-- Publisher initials sit underneath; the photo covers them unless it fails to load. --}}
                            <span class="absolute inset-0 flex items-center justify-center font-display text-4xl text-zinc-300 dark:text-zinc-600">{{ $initials($story->source) }}</span>
                            @if ($story->image_url)
                                <img src="{{ $story->image_url }}" alt="" loading="lazy" class="relative size-full object-cover" referrerpolicy="no-referrer" onerror="this.remove()">
                            @endif
                            <span class="absolute start-2 top-2 z-10 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-zinc-700 backdrop-blur dark:bg-zinc-900/90 dark:text-zinc-200">{{ __($categories[$story->category] ?? '') }}</span>
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-4">
                            <h3 class="font-semibold leading-snug transition group-hover:text-brand-red">{{ $story->title }}</h3>
                            @if ($story->summary) <p class="line-clamp-2 text-sm text-zinc-500 dark:text-zinc-400">{{ $story->summary }}</p> @endif
                            <p class="mt-auto pt-1 text-xs text-zinc-400">{{ $story->source }} · {{ $story->published_at?->diffForHumans(short: true) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts::public>
