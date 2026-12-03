{{-- Heading of a page in the member portal. Same slots as <x-page-hero compact>. --}}
@props(['title', 'icon' => null, 'tone' => null])
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-start justify-between gap-3']) }}>
    <div class="min-w-0">
        <flux:heading size="xl" level="1" class="flex items-center gap-2">
            @if ($icon)<flux:icon :icon="$icon" class="size-6 text-brand-red" />@endif
            {{ $title }}
        </flux:heading>
        @if (trim((string) $slot) !== '')
            <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $slot }}</div>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
