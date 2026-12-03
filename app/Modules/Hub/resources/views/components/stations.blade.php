{{-- The network's stations as playable cards with their own logos. <x-hub::stations :stations="$stations" /> --}}
@props(['stations'])
<ul {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5']) }}>
    @foreach ($stations as $station)
        <li data-reveal class="min-w-0 max-sm:first:col-span-2">
            <x-hub::listen :station="$station" class="fa-card group flex h-full w-full flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white text-start dark:border-zinc-800 dark:bg-zinc-950">
                <span class="relative flex aspect-[2/1] w-full items-center justify-center overflow-hidden bg-white">
                    @if ($station['logo'])
                        <img src="{{ $station['logo'] }}" alt="" loading="lazy" class="size-full object-cover">
                    @else
                        <span class="flex size-full items-center justify-center bg-brand-gradient font-display text-4xl text-white">{{ mb_strtoupper(mb_substr($station['name'], 0, 1)) }}</span>
                    @endif
                </span>
                <span class="flex w-full flex-1 items-center gap-2 border-t border-zinc-100 p-3 sm:gap-3 sm:p-4 dark:border-zinc-800">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold sm:text-base group-hover:text-brand-red">{{ $station['name'] }}</span>
                        @if ($station['genre'])<span class="block truncate text-sm text-zinc-500">{{ $station['genre'] }}</span>@endif
                    </span>
                    <span class="flex size-8 shrink-0 sm:size-10 items-center justify-center rounded-full bg-brand-red text-white transition group-hover:scale-110"><flux:icon.play variant="micro" /></span>
                </span>
            </x-hub::listen>
        </li>
    @endforeach
</ul>
