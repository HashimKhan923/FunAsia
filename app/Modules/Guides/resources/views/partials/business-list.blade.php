{{-- Compact list of BusinessSummary items. Expects $items, $empty and (optionally) $dist. --}}
@if ($items === [])
    <div class="mt-3 rounded-2xl border border-dashed border-zinc-300 bg-white p-5 text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">
        {{ $empty }} <a href="{{ route('businesses.create') }}" class="font-semibold text-brand-red hover:underline">{{ __('Add a business') }}</a>
    </div>
@else
    <ul class="mt-3 space-y-2">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item->url }}" class="group flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3 transition hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-gradient text-white"><flux:icon :icon="$item->icon" variant="mini" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1 truncate font-medium group-hover:text-brand-red">
                            {{ $item->name }}
                            @if ($item->isVerified)<flux:icon.check-badge variant="micro" class="shrink-0 text-sky-500" />@endif
                        </span>
                        <span class="block truncate text-xs text-zinc-500">{{ $item->typeLabel }}@if ($item->address) · {{ $item->address }}@endif</span>
                    </span>
                    @if (isset($dist) && $item->distanceMiles !== null)<span class="shrink-0 text-xs tabular-nums text-zinc-500">{{ $dist($item->distanceMiles) }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
