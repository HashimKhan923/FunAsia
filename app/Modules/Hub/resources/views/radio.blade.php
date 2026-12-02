<x-layouts::public :title="__('FunAsia Radio')">
    <x-page-hero photo="page-radio" icon="radio" tone="violet" :title="__('FunAsia Radio')" :crumb="__('Radio')">
        @if ($stations !== [])
            <span class="mb-2 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-sm font-medium ring-1 ring-white/25 backdrop-blur">
                <span class="fa-live-dot size-2 rounded-full bg-brand-red"></span> {{ __('On air now') }}
            </span>
        @endif
        <span class="block">{{ __('Our own stations, live. The music keeps playing while you browse FunAsia.') }}</span>
        <x-slot:actions>
            <a href="{{ route('hub.podcasts') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-violet-700">
                <flux:icon.microphone variant="mini" /> {{ __('Podcasts') }} <flux:icon.arrow-right variant="micro" class="fa-flip-rtl" />
            </a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        @if ($stations === [])
            <div data-reveal class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-700 via-violet-700 to-fuchsia-700 p-10 text-center text-white shadow-xl">
                <div class="mx-auto flex h-10 max-w-xs items-end justify-center gap-1" aria-hidden="true">
                    @foreach ([40, 70, 55, 90, 35, 65, 80, 45, 60, 30, 75, 50] as $h)
                        <span class="fa-eq w-2 rounded-full bg-white/70" style="height: {{ $h }}%; animation-delay: {{ $loop->index / 10 }}s"></span>
                    @endforeach
                </div>
                <p class="mt-6 font-display text-3xl">{{ __('FunAsia Radio is coming soon') }}</p>
                <p class="mx-auto mt-2 max-w-md text-white/85">{{ __('Our stations are getting ready to go on air. Check back soon.') }}</p>
            </div>
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($stations as $station)
                    <li data-reveal>
                        <button type="button" x-data x-on:click="$dispatch('radio-play', @js(['id' => $station['id'], 'name' => $station['name'], 'stream' => $station['stream'], 'logo' => $station['logo']]))"
                                class="fa-card group flex w-full items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-5 text-start dark:border-zinc-800 dark:bg-zinc-950">
                            <span class="relative flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-brand-gradient font-display text-3xl text-white">
                                {{ mb_strtoupper(mb_substr($station['name'], 0, 1)) }}
                                @if ($station['logo'])
                                    <img src="{{ $station['logo'] }}" alt="" loading="lazy" class="absolute inset-0 size-full bg-white object-contain p-1" onerror="this.remove()">
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-lg font-semibold transition group-hover:text-brand-red">{{ $station['name'] }}</span>
                                @if ($station['genre'])<span class="block truncate text-sm text-zinc-500">{{ $station['genre'] }}</span>@endif
                                @if ($station['description'])<span class="mt-1 block text-xs text-zinc-500">{{ $station['description'] }}</span>@endif
                            </span>
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-red text-white shadow-md shadow-brand-red/30 transition group-hover:scale-110">
                                <flux:icon.play variant="solid" class="size-5" />
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts::public>
