@php
    $packs = config('funasia.billing.pro');
    $postings = config('funasia.billing.posting');
    $money = fn (int $cents) => \Illuminate\Support\Number::currency($cents / 100, in: $currency, precision: 0);
    $creditWords = [
        'job_post' => __('job posts'), 'rental_post' => __('rental listings'), 'vehicle_post' => __('vehicle listings'),
        'feature' => __('Featured weeks'), 'highlight' => __('highlights'), 'bump' => __('bumps'),
    ];
@endphp

<x-layouts::public :title="__('Packs for professionals')" :description="__('Recruiter, Landlord and Dealer packs: monthly posts, boosts and your own page.')">
    <x-page-hero photo="page-jobs" icon="briefcase" tone="blue" :title="__('Hiring, renting or selling cars?')" :crumb="__('Packs for professionals')">
        {{ __('Individuals post free. Employers, landlords with several units and dealers get a free allowance, then pay per post or save with a monthly pack.') }}
    </x-page-hero>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @if ($active)
            <p class="mb-6 rounded-2xl bg-emerald-50 p-4 text-center text-sm font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                {{ __('You have the :pack until :date.', ['pack' => __($packs[$active]['label']), 'date' => auth()->user()->pro_until->isoFormat('LL')]) }}
                <a href="{{ route('pro.edit') }}" class="underline">{{ __('Edit your page') }}</a>
            </p>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($packs as $key => $pack)
                <div data-reveal @class(['flex flex-col rounded-3xl border bg-white p-6 dark:bg-zinc-950', 'border-brand-red/40 ring-2 ring-brand-red/20' => $active === $key, 'border-zinc-200 dark:border-zinc-800' => $active !== $key])>
                    <p class="font-semibold">{{ __($pack['label']) }}</p>
                    <p class="mt-1 font-display text-4xl">{{ $money($pack['price'][$currency]) }}<span class="font-sans text-sm text-zinc-500"> {{ __('/ month') }}</span></p>
                    <ul class="mt-4 flex-1 space-y-1.5 text-sm text-zinc-600 dark:text-zinc-300">
                        @foreach ($pack['credits'] as $product => $count)
                            <li class="flex gap-1.5"><flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-emerald-600" /> {{ $count }} {{ $creditWords[$product] ?? $product }} {{ __('a month') }}</li>
                        @endforeach
                        <li class="flex gap-1.5"><flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-emerald-600" /> {{ __($pack['page']) }} {{ __('with your logo') }}</li>
                        <li class="flex gap-1.5"><flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-emerald-600" /> {{ __('Verified badge after our check') }}</li>
                    </ul>
                    @auth
                        @unless ($active)
                            <form method="POST" action="{{ route('billing.checkout') }}" class="mt-5">
                                @csrf
                                <input type="hidden" name="product" value="{{ $key }}">
                                <flux:button type="submit" variant="primary" class="w-full" :disabled="! $available">{{ __('Choose :pack', ['pack' => __($pack['label'])]) }}</flux:button>
                            </form>
                        @endunless
                    @else
                        <flux:button class="mt-5 w-full" variant="primary" :href="route('register')">{{ __('Sign up') }}</flux:button>
                    @endauth
                </div>
            @endforeach
        </div>

        <h2 class="mt-12 font-display text-2xl">{{ __('Or pay per post') }}</h2>
        <div data-reveal class="mt-4 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-zinc-200 dark:border-zinc-800"><th class="px-4 py-3 text-start">{{ __('Post') }}</th><th class="px-4 py-3 text-start">{{ __('Free') }}</th><th class="px-4 py-3 text-start">{{ __('Then') }}</th></tr></thead>
                <tbody>
                    @foreach ($postings as $key => $rule)
                        <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-900">
                            <th scope="row" class="px-4 py-3 text-start font-medium">{{ __($rule['label']) }}</th>
                            <td class="px-4 py-3 text-zinc-500">{{ match ($rule['window']) {
                                'live' => trans_choice(':count live at once|:count live at once', $rule['free']),
                                'days' => trans_choice(':count every :days days|:count every :days days', $rule['free'], ['days' => $rule['days'] ?? 30]),
                                default => trans_choice(':count a month|:count a month', $rule['free']),
                            } }}</td>
                            <td class="px-4 py-3 font-semibold">{{ \Illuminate\Support\Number::currency($rule['price'][$currency] / 100, in: $currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-zinc-500">{{ __('Rooms and roommates are always free. Every post, paid or not, is reviewed before it goes live. Packs renew monthly; cancel any time from Billing.') }}</p>
    </div>
</x-layouts::public>
