{{-- Compact list of ListingSummary items. Expects $items, $empty and optional $cta (URL). --}}
@if ($items === [])
    <div class="mt-3 rounded-2xl border border-dashed border-zinc-300 bg-white p-5 text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">
        {{ $empty }}
        @if ($cta)<a href="{{ $cta }}" class="ms-1 font-semibold text-brand-red hover:underline">{{ __('Post one free') }}</a>@endif
    </div>
@else
    <ul class="mt-3 space-y-2">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item->url }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-2 pe-4 transition hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        @if ($item->thumbUrl)
                            <img src="{{ $item->thumbUrl }}" alt="" loading="lazy" class="size-full object-cover" onerror="this.remove()">
                        @else
                            <flux:icon.photo class="text-zinc-300" />
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium group-hover:text-brand-red">{{ $item->title }}</span>
                        <span class="block truncate text-xs text-zinc-500">{{ $item->place }}</span>
                    </span>
                    @if ($item->priceLabel)<span class="shrink-0 text-sm font-semibold">{{ $item->priceLabel }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
