@php
    $chip = 'fa-press shrink-0 rounded-full px-4 py-1.5 text-sm font-medium transition';
    $on = 'bg-brand-red text-white shadow-md shadow-brand-red/25';
    $off = 'bg-zinc-100 text-zinc-700 hover:text-brand-red dark:bg-zinc-800 dark:text-zinc-200';
@endphp

<x-layouts::public :title="__('Podcasts')">
    <x-page-hero photo="page-podcasts" icon="microphone" tone="zinc" :title="__('Podcasts')" :crumb="__('Podcasts')">
        {{ __('News, money, science and culture shows from public broadcasters. Keeps playing while you browse.') }}
        <x-slot:below>
            <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('Podcast groups') }}">
                <a href="{{ route('hub.podcasts') }}" @class([$chip, $group === null ? $on : 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red'])>{{ __('All') }}</a>
                @foreach ($groups as $key => $definition)
                    <a href="{{ route('hub.podcasts', ['group' => $key]) }}" @class([$chip, $group === $key ? $on : 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red'])>{{ __($definition['label']) }}</a>
                @endforeach
            </nav>
        </x-slot:below>
    </x-page-hero>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        @if ($latest->isNotEmpty())
            <h2 class="font-display text-2xl">{{ __('New episodes') }}</h2>
            <ul class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($latest as $episode)
                    <li data-reveal class="min-w-0">@include('hub::podcasts.episode', ['episode' => $episode, 'showShow' => true])</li>
                @endforeach
            </ul>
        @endif

        @forelse ($podcasts as $key => $shows)
            <h2 class="mb-4 mt-10 font-display text-2xl">{{ __($groups[$key]['label'] ?? $key) }}</h2>
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($shows as $podcast)
                    <li data-reveal class="min-w-0">
                        <a href="{{ route('hub.podcast', $podcast) }}" data-tilt class="fa-card group block">
                            <span class="relative block aspect-square overflow-hidden rounded-2xl bg-brand-gradient shadow-lg">
                                <span class="absolute inset-0 grid place-items-center p-3 text-center font-display text-xl text-white">{{ \Illuminate\Support\Str::limit($podcast->title, 40) }}</span>
                                @if ($podcast->image_url)
                                    <img src="{{ $podcast->image_url }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105" onerror="this.remove()" referrerpolicy="no-referrer">
                                @endif
                            </span>
                            <span class="mt-2 block truncate font-semibold group-hover:text-brand-red">{{ $podcast->title }}</span>
                            <span class="block truncate text-xs text-zinc-500">{{ $podcast->latest_episode_at?->diffForHumans() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @empty
            <p class="text-zinc-500">{{ __('Podcasts are on their way.') }}</p>
        @endforelse

        <p class="mt-10 text-xs text-zinc-500">{{ __('Episodes play from each publisher’s own feed. Titles and artwork belong to their publishers.') }}</p>
    </div>
</x-layouts::public>
