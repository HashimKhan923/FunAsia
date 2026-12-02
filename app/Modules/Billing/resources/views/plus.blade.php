@php
    $plans = config('funasia.billing.plus');
    $discount = $student ? (int) config('funasia.billing.student_discount_percent', 50) : 0;
    $money = fn (int $cents, int $precision = 2) => \Illuminate\Support\Number::currency($cents * (100 - $discount) / 10000, in: $currency, precision: $precision);
    $rows = [
        [__('Live ads at once'), config('funasia.listings.free_live_ads'), config('funasia.listings.plus_live_ads')],
        [__('Photos per ad'), config('funasia.listings.photos.max_count'), config('funasia.listings.photos.plus_max_count')],
        [__('How long ads last'), __('Standard'), __('Twice as long, and renew themselves')],
        [__('Bumps to the top'), __('Pay per bump'), __(':count free every month', ['count' => config('funasia.billing.plus_monthly_bumps')])],
        [__('Golden highlight'), __('Pay per ad'), __('On every ad, always')],
        [__('Search alerts'), __('Daily email'), __('Within the hour')],
        [__('Badge'), '—', __('“Plus member” next to your name')],
    ];
@endphp

<x-layouts::public :title="__('FunAsia Plus')" :description="__('For people who sell every week: 25 live ads, 3 free bumps a month and every ad highlighted.')">
    <section class="relative isolate overflow-hidden bg-zinc-950 text-white">
        <div class="fa-mesh -z-10 opacity-60" aria-hidden="true"></div>
        <div class="mx-auto max-w-5xl px-4 pb-12 pt-12 text-center sm:px-6">
            <p data-hero-fade class="mx-auto inline-flex items-center gap-1.5 rounded-full bg-amber-400 px-3 py-1 text-sm font-bold text-amber-950"><flux:icon.star variant="micro" /> FunAsia Plus</p>
            <h1 data-hero-title class="mt-4 font-display text-4xl sm:text-6xl">{{ __('Sell more, every week') }}</h1>
            <p data-hero-fade class="mx-auto mt-3 max-w-2xl text-white/80">{{ __('For people who post often: more ads, ads that stay up, and a boost every week, for less than the price of two bumps.') }}</p>
            @if ($member)
                <p data-hero-fade class="mt-6 inline-block rounded-2xl bg-white/10 px-4 py-2 backdrop-blur">{{ __('You are a Plus member until :date.', ['date' => $member->plus_until->isoFormat('LL')]) }} <a href="{{ route('billing.index') }}" class="underline">{{ __('Manage') }}</a></p>
            @endif
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @if ($student)
            <p class="mb-6 rounded-2xl bg-emerald-50 p-4 text-center text-sm font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ __('Student price: your school email gets :percent% off.', ['percent' => $discount]) }}</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($plans as $key => $plan)
                <div data-reveal @class(['rounded-3xl border bg-white p-6 dark:bg-zinc-950', 'border-brand-red/40 ring-2 ring-brand-red/20' => $plan['interval'] === 'year', 'border-zinc-200 dark:border-zinc-800' => $plan['interval'] !== 'year'])>
                    <p class="font-semibold">{{ $plan['interval'] === 'year' ? __('Yearly') : __('Monthly') }}
                        @if ($plan['interval'] === 'year')<span class="ms-1 rounded-full bg-brand-red px-2 py-0.5 text-xs font-bold text-white">{{ __('2 months free') }}</span>@endif
                    </p>
                    <p class="mt-2 font-display text-5xl">{{ $money($plan['price'][$currency]) }}<span class="font-sans text-base text-zinc-500"> {{ $plan['interval'] === 'year' ? __('/ year') : __('/ month') }}</span></p>
                    @auth
                        @unless ($member)
                            <form method="POST" action="{{ route('billing.checkout') }}" class="mt-5">
                                @csrf
                                <input type="hidden" name="product" value="{{ $key }}">
                                <flux:button type="submit" :variant="$plan['interval'] === 'year' ? 'primary' : 'filled'" class="w-full" :disabled="! $available">{{ __('Get Plus') }}</flux:button>
                            </form>
                        @endunless
                    @else
                        <flux:button class="mt-5 w-full" :href="route('register')" variant="primary">{{ __('Sign up to get Plus') }}</flux:button>
                    @endauth
                </div>
            @endforeach
        </div>
        @unless ($available)
            <p class="mt-3 text-center text-sm text-amber-700">{{ __('Payments are coming soon.') }}</p>
        @endunless

        <div data-reveal class="mt-10 overflow-hidden rounded-3xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-zinc-200 text-start dark:border-zinc-800"><th class="px-4 py-3 text-start"></th><th class="px-4 py-3 text-start">{{ __('Free') }}</th><th class="px-4 py-3 text-start text-brand-red">Plus</th></tr></thead>
                <tbody>
                    @foreach ($rows as [$what, $free, $plus])
                        <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-900"><th scope="row" class="px-4 py-3 text-start font-medium">{{ $what }}</th><td class="px-4 py-3 text-zinc-500">{{ $free }}</td><td class="px-4 py-3 font-semibold">{{ $plus }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-center text-xs text-zinc-500">{{ __('Renews automatically until you cancel; cancel in two taps from Billing. Taxes may apply. Plus buys visibility, never a verified badge.') }}</p>
    </div>
</x-layouts::public>
