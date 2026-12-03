{{-- Presenters with their show times; scrolls sideways. <x-hub::presenters :shows="$shows" /> --}}
@props(['shows'])
<ul {{ $attributes->merge(['class' => 'flex snap-x gap-4 overflow-x-auto pb-4']) }} tabindex="0" aria-label="{{ __('Presenters') }}">
    @foreach ($shows as $show)
        <li class="w-44 shrink-0 snap-start sm:w-52">
            <div class="relative aspect-[4/5] overflow-hidden rounded-2xl bg-zinc-800">
                <img src="{{ $show['photo'] }}" alt="{{ $show['host'] }}" loading="lazy" class="size-full object-cover">
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-zinc-950/95 via-zinc-950/70 to-transparent px-4 pb-3 pt-14 text-white">
                    <p class="font-semibold leading-tight">{{ $show['host'] }}</p>
                    <p class="text-sm text-white/80">{{ $show['title'] }}</p>
                </div>
                @if ($show['on_air'])
                    <span class="absolute start-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-brand-red px-2.5 py-1 text-xs font-semibold text-white"><span class="fa-live-dot size-1.5 rounded-full bg-white"></span>{{ __('On air') }}</span>
                @endif
            </div>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $show['days'] }}<br>{{ $show['time'] }} {{ $show['zone'] }}</p>
        </li>
    @endforeach
</ul>
