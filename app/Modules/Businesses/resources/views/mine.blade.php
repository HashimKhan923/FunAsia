<x-layouts::app :title="__('My business')">
    <x-portal-heading icon="building-storefront" :title="__('My business')">
        {{ __('Your pages in the FunAsia directory.') }}
        <x-slot:actions><flux:button variant="primary" icon="plus" :href="route('businesses.create')">{{ __('Add a business') }}</flux:button></x-slot:actions>
    </x-portal-heading>

    @if ($businesses->isEmpty() && $claims->isEmpty())
        <div class="mt-6 rounded-[var(--radius-card)] border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-950">
            <p class="font-semibold">{{ __('No business here yet') }}</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500">{{ __('Your business may already be in the directory. Search for it and claim it, or add a new page.') }}</p>
            <flux:button class="mt-4" icon="magnifying-glass" :href="route('businesses.index')">{{ __('Search the directory') }}</flux:button>
        </div>
    @endif

    <ul class="mt-6 grid gap-3">
        @foreach ($businesses as $business)
            <li class="flex flex-wrap items-center gap-3 rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="min-w-0 flex-1">
                    <a href="{{ $business->url() }}" class="font-semibold hover:text-brand-red">{{ $business->name }}</a>
                    <p class="text-sm text-zinc-500">{{ $business->typeLabel() }}{{ $business->address ? ' · '.$business->address : '' }}</p>
                </div>
                <span @class(['rounded-full px-2.5 py-0.5 text-xs font-medium', 'bg-trust-soft text-trust' => $business->isVerified(), 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $business->isVerified()])>{{ $business->isVerified() ? __('Verified') : __('Not verified yet') }}</span>
                <flux:button size="sm" icon="pencil-square" :href="route('businesses.edit', $business)">{{ __('Edit') }}</flux:button>
                <flux:button size="sm" icon="inbox-arrow-down" :href="route('leads.index')">{{ __('Customer requests') }}</flux:button>
            </li>
        @endforeach
        @foreach ($claims as $claim)
            <li class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                <span class="font-semibold">{{ $claim->business?->name }}</span> · {{ __('Your claim is being checked by our team.') }}
            </li>
        @endforeach
    </ul>
</x-layouts::app>
