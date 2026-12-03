@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')

<x-layouts::app :title="__('My posts')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="xl" level="1">{{ __('My posts') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Everything you have posted on :app.', ['app' => config('app.name')]) }}</flux:text>
            </div>
            <flux:button variant="primary" icon="plus" :href="route('listings.create')">{{ __('Post an ad') }}</flux:button>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-[var(--radius-card)] border border-trust/30 bg-trust-soft px-4 py-3 text-sm text-trust dark:bg-trust/15 dark:text-green-300">
                {{ session('status') }}
            </div>
        @endif

        {{-- Live-ad allowance: free 5, Plus 25 (earning strategy, step 1) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[var(--radius-card)] border border-zinc-200 bg-white px-4 py-3 text-sm dark:border-zinc-800 dark:bg-zinc-950">
            <span>
                {{ __(':open of :limit live ads', ['open' => $open, 'limit' => $limit]) }}
                @if ($isPlus)
                    <span class="ms-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ __('Plus') }}</span>
                @endif
            </span>
            @unless ($isPlus)
                <a href="{{ route('billing.plus') }}" class="font-semibold text-brand-red hover:underline">{{ __('Get up to :count with FunAsia Plus', ['count' => config('funasia.listings.plus_live_ads')]) }}</a>
            @endunless
        </div>

        <nav class="flex gap-2 overflow-x-auto" aria-label="{{ __('Filter') }}">
            @foreach ([null => __('All'), 'live' => __('Live'), 'pending' => __('In review'), 'draft' => __('Drafts'), 'expired' => __('Expired'), 'sold' => __('Sold')] as $key => $name)
                @php($on = (string) $filter === (string) $key)
                <a href="{{ route('listings.mine', $key ? ['status' => $key] : []) }}" @if ($on) aria-current="page" @endif
                   @class(['whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium', 'bg-brand-red text-white' => $on, 'border border-zinc-200 bg-white hover:border-brand-red/50 dark:border-zinc-800 dark:bg-zinc-950' => ! $on])>
                    {{ $name }}@if ($key && ($counts[$key] ?? 0)) <span class="tabular-nums">{{ $counts[$key] }}</span>@endif
                </a>
            @endforeach
        </nav>

        @if ($listings->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-[var(--radius-card)] border border-dashed border-zinc-300 bg-white px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.megaphone class="size-8 text-brand-red dark:text-brand-coral" />
                <p class="font-semibold">{{ $filter ? __('Nothing here') : __('You have not posted anything yet') }}</p>
                <p class="max-w-md text-sm text-zinc-500 dark:text-zinc-400">{{ __('Rooms, furniture, jobs, services or events: posting takes about a minute and is free.') }}</p>
            </div>
        @else
            @include('listings::partials.my-posts-list')

            {{ $listings->links() }}
        @endif
    </div>
</x-layouts::app>
