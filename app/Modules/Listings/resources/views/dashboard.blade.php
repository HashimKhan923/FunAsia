@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
@php
    $badge = [
        'draft' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
        'pending' => 'bg-brand-saffron/20 text-zinc-800 dark:text-brand-saffron',
        'live' => 'bg-trust-soft text-trust dark:bg-trust/15 dark:text-green-300',
        'expired' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
        'sold' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
        'removed' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    ];
    $label = [
        'draft' => __('Draft'), 'pending' => __('In review'), 'live' => __('Live'),
        'expired' => __('Expired'), 'sold' => __('Sold'), 'removed' => __('Not approved'),
    ];
@endphp

<x-layouts::app :title="__('My listings')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="xl" level="1">{{ __('My listings') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Everything you have posted on :app.', ['app' => config('app.name')]) }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:button icon="bell-alert" :href="route('alerts.index')">{{ __('My alerts') }}</flux:button>
                <flux:button icon="ticket" :href="route('tickets.mine')">{{ __('My tickets') }}</flux:button>
                <flux:button icon="credit-card" :href="route('billing.index')">{{ __('Billing') }}</flux:button>
                <flux:button variant="primary" icon="plus" :href="route('listings.create')" wire:navigate>{{ __('Post an ad') }}</flux:button>
            </div>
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

        @if ($listings->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-[var(--radius-card)] border border-dashed border-zinc-300 bg-white px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.megaphone class="size-8 text-brand-red dark:text-brand-coral" />
                <p class="font-semibold">{{ __('You have not posted anything yet') }}</p>
                <p class="max-w-md text-sm text-zinc-500 dark:text-zinc-400">{{ __('Rooms, furniture, jobs, services or events: posting takes about a minute and is free.') }}</p>
            </div>
        @else
            <ul class="divide-y divide-zinc-200 overflow-hidden rounded-[var(--radius-card)] border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                @foreach ($listings as $listing)
                    <li class="flex items-center gap-4 p-3">
                        <div class="size-16 shrink-0 overflow-hidden rounded-md bg-zinc-100 dark:bg-zinc-900">
                            @if ($listing->coverPhoto)
                                <img src="{{ $listing->coverPhoto->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ $presenter->url($listing) }}" class="block truncate font-medium hover:text-brand-red dark:hover:text-brand-coral">{{ $listing->title }}</a>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{ $listing->formattedPrice() ?? $presenter->category($listing->category_id)?->name }}
                                · {{ $presenter->placeName($listing) }}
                                @if ($listing->expires_at && $listing->status->isPublic())
                                    · {{ __('Expires :when', ['when' => $listing->expires_at->diffForHumans()]) }}
                                @endif
                            </p>
                            @php
                                $s = $stats[$listing->id] ?? null;
                            @endphp
                            @if ($s && $listing->status->isPublic())
                                <p class="mt-1 flex flex-wrap items-center gap-x-3 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span class="inline-flex items-center gap-1"><flux:icon.eye variant="micro" /> {{ trans_choice(':count view|:count views', $s['views']) }}</span>
                                    <span class="inline-flex items-center gap-1"><flux:icon.chat-bubble-left variant="micro" /> {{ trans_choice(':count message|:count messages', $s['messages']) }}</span>
                                    <span class="inline-flex items-center gap-1"><flux:icon.heart variant="micro" /> {{ trans_choice(':count save|:count saves', $s['saves']) }}</span>
                                    @if ($s['lift'])
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">
                                            <flux:icon.arrow-trending-up variant="micro" /> {{ __('Featured: :x× more views than the week before', ['x' => rtrim(rtrim(number_format($s['lift'], 1), '0'), '.')]) }}
                                        </span>
                                    @endif
                                    @if ($isPlus || $listing->isFeatured() || $listing->isHighlighted())
                                        @php
                                            $peak = max(1, max($s['days']));
                                        @endphp
                                        <svg viewBox="0 0 70 16" class="h-4 w-[70px]" role="img" aria-label="{{ __('Views per day, last 14 days') }}">
                                            @foreach ($s['days'] as $i => $v)
                                                <rect x="{{ $i * 5 }}" y="{{ 16 - max(1, $v / $peak * 16) }}" width="4" height="{{ max(1, $v / $peak * 16) }}" rx="1" class="fill-brand-red/70"><title>{{ $v }}</title></rect>
                                            @endforeach
                                        </svg>
                                    @endif
                                </p>
                            @endif
                            @if ($listing->latestStatusChange?->reason_code)
                                <p class="mt-1 text-sm text-red-700 dark:text-red-300">
                                    {{ $listing->latestStatusChange->reason_code->ownerMessage() }}
                                    @if ($listing->latestStatusChange->reason)
                                        <span class="block text-zinc-600 dark:text-zinc-400">{{ __('Note from our team: :note', ['note' => $listing->latestStatusChange->reason]) }}</span>
                                    @endif
                                </p>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge[$listing->status->value] ?? '' }}">
                            {{ $label[$listing->status->value] ?? $listing->status->value }}
                        </span>
                    </li>
                @endforeach
            </ul>

            {{ $listings->links() }}
        @endif
    </div>
</x-layouts::app>
