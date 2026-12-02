{{-- A colourful stand-in for an ad with no photo, tinted by its kind. Expects $listing; optional $iconSize. --}}
@php
    $look = match ($listing->type) {
        \App\Modules\Taxonomy\Enums\ListingType::Housing => ['home-modern', 'from-emerald-100 via-teal-50 to-white text-emerald-500 dark:from-emerald-950 dark:via-teal-950 dark:to-zinc-900'],
        \App\Modules\Taxonomy\Enums\ListingType::Job => ['briefcase', 'from-sky-100 via-blue-50 to-white text-blue-500 dark:from-sky-950 dark:via-blue-950 dark:to-zinc-900'],
        \App\Modules\Taxonomy\Enums\ListingType::Service => ['wrench-screwdriver', 'from-violet-100 via-purple-50 to-white text-violet-500 dark:from-violet-950 dark:via-purple-950 dark:to-zinc-900'],
        \App\Modules\Taxonomy\Enums\ListingType::Event => ['calendar-days', 'from-rose-100 via-pink-50 to-white text-rose-500 dark:from-rose-950 dark:via-pink-950 dark:to-zinc-900'],
        default => ['shopping-bag', 'from-amber-100 via-orange-50 to-white text-orange-500 dark:from-amber-950 dark:via-orange-950 dark:to-zinc-900'],
    };
@endphp
<div class="relative flex size-full items-center justify-center overflow-hidden bg-gradient-to-br {{ $look[1] }}" aria-hidden="true">
    <svg class="absolute inset-0 size-full opacity-[0.18]" viewBox="0 0 120 90" preserveAspectRatio="xMidYMid slice">
        <circle cx="100" cy="12" r="22" fill="currentColor" />
        <circle cx="14" cy="80" r="16" fill="currentColor" />
        <circle cx="72" cy="78" r="6" fill="currentColor" />
    </svg>
    <flux:icon :icon="$look[0]" class="relative {{ $iconSize ?? 'size-12' }} drop-shadow-sm transition duration-500 group-hover:scale-110" />
</div>
