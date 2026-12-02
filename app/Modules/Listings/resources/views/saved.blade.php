@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')

<x-layouts::public :title="__('Saved ads')">
    <x-page-hero compact icon="heart" tone="rose" :title="__('Saved ads')">
        {{ __('Ads you tapped the heart on. Sold or expired ads drop off this list.') }}
    </x-page-hero>
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">

        @if ($listings->isEmpty())
            <div class="mt-8 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.heart class="size-8 text-brand-red" />
                <p class="font-semibold">{{ __('Nothing saved yet') }}</p>
                <flux:button variant="primary" :href="route('listings.browse', 'near-me')">{{ __('Browse ads') }}</flux:button>
            </div>
        @else
            <ul class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($listings as $listing)
                    <li data-reveal class="min-w-0">@include('listings::partials.card', ['listing' => $listing])</li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts::public>
