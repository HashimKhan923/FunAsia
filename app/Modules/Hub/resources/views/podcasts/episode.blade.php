{{-- One playable episode row. Expects $episode (with ->podcast) and optional $showShow. --}}
@php
    $image = $episode->image_url ?? $episode->podcast->image_url;
@endphp
<div class="group flex h-full items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
    <button type="button" x-data x-on:click="$dispatch('radio-play', @js($episode->playerPayload()))"
            class="fa-press relative size-16 shrink-0 overflow-hidden rounded-xl bg-brand-gradient" aria-label="{{ __('Play :title', ['title' => $episode->title]) }}">
        @if ($image)<img src="{{ $image }}" alt="" loading="lazy" class="size-full object-cover" onerror="this.remove()" referrerpolicy="no-referrer">@endif
        <span class="absolute inset-0 grid place-items-center bg-black/25 text-white transition group-hover:bg-black/40"><flux:icon.play variant="solid" class="size-6" /></span>
    </button>
    <div class="min-w-0 flex-1">
        @if ($showShow ?? false)
            <a href="{{ route('hub.podcast', $episode->podcast) }}" class="block truncate text-xs font-semibold text-brand-red hover:underline">{{ $episode->podcast->title }}</a>
        @endif
        <p class="line-clamp-2 text-sm font-semibold leading-snug">{{ $episode->title }}</p>
        <p class="mt-0.5 text-xs text-zinc-500">{{ $episode->published_at->diffForHumans() }}@if ($episode->durationLabel()) · {{ $episode->durationLabel() }}@endif</p>
    </div>
</div>
