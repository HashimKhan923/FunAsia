@php
    $currency = app(\App\Modules\Geo\Contracts\VisitorLocation::class)->city()?->countryCode === 'CA' ? 'CAD' : 'USD';
    $money = fn (int $cents, int $precision = 2) => \Illuminate\Support\Number::currency($cents / 100, in: $currency, precision: $precision);
    $boosts = config('funasia.billing.boosts');
    $plans = config('funasia.billing.plans');
@endphp

<x-layouts::public :title="__('Pricing')">
    <x-page-hero icon="sparkles" tone="brand" :title="__('Free to post. Pay only to stand out.')" :crumb="__('Pricing')">
        {{ __('Posting ads and listing your business is free for everyone. Promotions and plans are optional. Prices in :currency.', ['currency' => $currency]) }}
        @unless ($available)
            <span class="mt-3 block w-fit rounded-full bg-white/90 px-4 py-1 text-sm font-medium text-amber-800">{{ __('Payments are coming soon.') }}</span>
        @endunless
    </x-page-hero>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <h2 class="font-display text-3xl">{{ __('Promote an ad') }}</h2>
        <p class="text-zinc-500">{{ __('From your ad’s page: tap “Promote this ad”.') }}</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            @foreach ($boosts as $key => $boost)
                <div data-reveal @class(['rounded-2xl border bg-white p-5 dark:bg-zinc-950', 'border-amber-300 ring-2 ring-amber-300/50' => $key === 'feature', 'border-zinc-200 dark:border-zinc-800' => $key !== 'feature'])>
                    <p class="font-semibold">{{ __($boost['label']) }}</p>
                    <p class="mt-1 font-display text-4xl">{{ $money($boost['price'][$currency]) }}</p>
                    <p class="mt-2 text-sm text-zinc-500">{{ match ($key) {
                        'bump' => __('Moves your ad back to the top of the newest list, once.'),
                        'highlight' => __('A golden border that stands out for 7 days.'),
                        default => __('Shown above other ads, with a Featured badge, for 7 days.'),
                    } }}</p>
                </div>
            @endforeach
        </div>

        <div data-reveal class="mt-10 grid gap-4 sm:grid-cols-2">
            <a href="{{ route('billing.plus') }}" class="fa-card rounded-2xl bg-zinc-900 p-5 text-white">
                <p class="font-semibold">FunAsia Plus</p>
                <p class="mt-1 text-sm text-white/75">{{ __('For people who sell every week: 25 live ads, 3 free bumps a month, every ad highlighted.') }}</p>
            </a>
            <a href="{{ route('billing.pro') }}" class="fa-card rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Recruiter, Landlord and Dealer packs') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Employers, landlords with several units and dealers: a free allowance, then per post or a monthly pack.') }}</p>
            </a>
        </div>

        <h2 class="mt-14 font-display text-3xl">{{ __('Plans for businesses') }}</h2>
        <p class="text-zinc-500">{{ __('From your business page, once you own the listing.') }}</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <div data-reveal class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Free') }}</p>
                <p class="mt-1 font-display text-4xl">{{ $money(0, 0) }}</p>
                <ul class="mt-3 space-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                    <li>{{ __('Your listing, map, hours and phone') }}</li><li>{{ __('Verified badge after a check') }}</li>
                </ul>
            </div>
            @foreach ($plans as $key => $plan)
                <div data-reveal @class(['rounded-2xl border bg-white p-5 dark:bg-zinc-950', 'border-brand-red/40 ring-2 ring-brand-red/20' => $key === 'premium', 'border-zinc-200 dark:border-zinc-800' => $key !== 'premium'])>
                    <p class="font-semibold">{{ __($plan['label']) }}</p>
                    <p class="mt-1 font-display text-4xl">{{ $money($plan['price'][$currency], 0) }} <span class="font-sans text-sm text-zinc-500">{{ __('/ month') }}</span></p>
                    <ul class="mt-3 space-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                        @if ($key === 'pro')
                            <li>{{ __('A special offer shown on your listing') }}</li><li>{{ __('Visitor insights') }}</li><li>{{ __('Priority verification') }}</li>
                        @else
                            <li>{{ __('Everything in Pro') }}</li><li>{{ __('Shown first in the directory, labelled Featured') }}</li><li>{{ __('Shown first near campuses and in guides') }}</li>
                        @endif
                    </ul>
                </div>
            @endforeach
        </div>

        <div class="mt-12 rounded-2xl bg-zinc-100 p-5 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
            <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Good to know') }}</p>
            <ul class="mt-2 list-disc space-y-1 ps-5">
                <li>{{ __('Payments are handled by Stripe. FunAsia never sees or stores your card.') }}</li>
                <li>{{ __('Paid placements are always labelled “Featured”.') }}</li>
                <li>{{ __('Promotions do not skip review: every ad is checked before it goes live.') }}</li>
                <li>{{ __('Sales tax or GST/HST is added where it applies.') }}</li>
            </ul>
        </div>
    </div>
</x-layouts::public>
