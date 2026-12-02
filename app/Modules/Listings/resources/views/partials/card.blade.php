{{-- One listing in a grid. Expects $listing and $presenter (ListingPresenter); optional $km. --}}
@php
    $price = $listing->formattedPrice();
    $distance = $presenter->distance($listing, $km ?? false);
@endphp
<a href="{{ $presenter->url($listing) }}"
   @class(['fa-card group flex h-full flex-col overflow-hidden rounded-2xl border bg-white hover:border-brand-red/40 focus-visible:outline-2 focus-visible:outline-brand-red dark:bg-zinc-950',
       'border-amber-300 ring-2 ring-amber-300/60 shadow-lg shadow-amber-500/10 dark:border-amber-500/60' => $listing->isHighlighted() || $listing->isFeatured(),
       'border-zinc-200 dark:border-zinc-800' => ! $listing->isHighlighted() && ! $listing->isFeatured()])>
    <div class="relative aspect-[4/3] overflow-hidden bg-zinc-100 dark:bg-zinc-900">
        @if ($listing->coverPhoto)
            {{-- Shares a view-transition name with the ad page's first photo, so it grows into the gallery. --}}
            <img src="{{ $listing->coverPhoto->thumbUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105"
                 style="view-transition-name: listing-photo-{{ $listing->id }}">
        @else
            @include('listings::partials.placeholder')
        @endif
        @if ($price)
            <span class="absolute bottom-2 start-2 rounded-lg bg-white/95 px-2 py-0.5 text-sm font-bold text-zinc-900 shadow-sm backdrop-blur dark:bg-zinc-900/90 dark:text-white">{{ $price }}</span>
        @endif
        @if ($listing->isFeatured())
            {{-- Paid placement is always labelled (FTC / Competition Bureau). --}}
            <span class="absolute start-2 top-2 inline-flex items-center gap-1 rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-amber-950 shadow-sm"><flux:icon.star variant="micro" class="size-3" /> {{ __('Featured') }}</span>
        @endif
        @if ($distance)
            <span class="absolute end-2 top-2 rounded-full bg-zinc-900/75 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">{{ $distance }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <p class="line-clamp-2 font-medium text-zinc-900 transition group-hover:text-brand-red dark:text-zinc-100 dark:group-hover:text-brand-coral">{{ $listing->title }}</p>
        <p class="mt-auto flex items-center gap-1 pt-1 text-xs text-zinc-500 dark:text-zinc-400">
            <flux:icon.map-pin variant="micro" class="size-3.5 shrink-0" />
            <span class="truncate">{{ $presenter->placeName($listing) }}</span>
            @if ($listing->published_at)
                <span aria-hidden="true">·</span>
                <time datetime="{{ $listing->published_at->toIso8601String() }}" class="shrink-0">{{ $listing->published_at->diffForHumans(short: true) }}</time>
            @endif
        </p>
    </div>
</a>
