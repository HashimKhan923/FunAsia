{{-- Homepage panel: the latest headlines, the first with its picture. <x-hub::news-card /> --}}
@php
    $items = \App\Modules\Hub\Models\NewsItem::query()->latest('published_at')->limit(3)->get();
    $lead = $items->firstWhere('image_url') ?? $items->first();
    $rest = $items->reject(fn ($item) => $item->is($lead))->take(2);
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 dark:bg-zinc-950 dark:ring-zinc-800']) }}>
    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3.5 dark:border-zinc-800">
        <h3 class="flex items-center gap-2 font-semibold"><flux:icon.newspaper variant="mini" class="text-brand-red" /> {{ __('Latest news') }}</h3>
        <a href="{{ route('hub.news') }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-red hover:underline dark:text-brand-coral">{{ __('View all') }} <flux:icon.chevron-right variant="micro" /></a>
    </div>
    @if ($lead)
        <a href="{{ $lead->url }}" target="_blank" rel="noopener" class="group flex gap-3 p-4">
            <div class="relative size-24 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-zinc-100 to-zinc-200 dark:from-zinc-800 dark:to-zinc-900">
                @if ($lead->image_url)
                    <img src="{{ $lead->image_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="size-full object-cover transition duration-500 group-hover:scale-105"
                         onerror="this.remove()">
                @endif
                <flux:icon.newspaper class="absolute inset-0 m-auto size-8 text-zinc-400 -z-0" aria-hidden="true" />
            </div>
            <div class="min-w-0">
                <p class="line-clamp-3 font-semibold leading-snug transition group-hover:text-brand-red">{{ $lead->title }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ $lead->source }} · {{ $lead->published_at?->diffForHumans(short: true) }}</p>
            </div>
        </a>
        <ul class="mt-auto divide-y divide-zinc-100 border-t border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800">
            @foreach ($rest as $item)
                <li>
                    <a href="{{ $item->url }}" target="_blank" rel="noopener" class="flex items-start gap-2 px-4 py-2.5 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-900">
                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-brand-red"></span>
                        <span class="line-clamp-2">{{ $item->title }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p class="p-4 text-sm text-zinc-500">{{ __('Headlines from home and from here, in one place.') }} <a href="{{ route('hub.news') }}" class="font-medium text-brand-red">{{ __('Open news') }}</a></p>
    @endif
</div>
