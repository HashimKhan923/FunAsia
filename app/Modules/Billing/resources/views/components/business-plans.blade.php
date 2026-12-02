{{-- Plan picker for a business owner. <x-billing::business-plans :business-id :current="free|pro|premium" :currency :until /> --}}
@props(['businessId', 'current' => 'free', 'currency' => 'USD', 'until' => null])
@php
    $plans = config('funasia.billing.plans');
    $perks = [
        'pro' => [__('A special offer shown on your listing'), __('Visitor insights'), __('Priority verification')],
        'premium' => [__('Everything in Pro'), __('Shown first in the directory, labelled Featured'), __('Shown first near campuses and in guides')],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950']) }}>
    <p class="font-semibold">{{ __('Your plan') }}: <span class="text-brand-red">{{ $current === 'free' ? __('Free') : __($plans[$current]['label'] ?? $current) }}</span></p>
    @if ($current !== 'free' && $until)
        <p class="text-xs text-zinc-500">{{ __('Active until :date', ['date' => $until->isoFormat('LL')]) }} · <a href="{{ route('billing.index') }}" class="underline">{{ __('Manage') }}</a></p>
    @endif
    <div class="mt-4 grid gap-3">
        @foreach ($plans as $key => $plan)
            @continue($key === $current)
            <form method="POST" action="{{ route('billing.checkout') }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                @csrf
                <input type="hidden" name="product" value="{{ $key }}">
                <input type="hidden" name="business_id" value="{{ $businessId }}">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-display text-xl">{{ __($plan['label']) }}</p>
                    <p class="text-sm"><span class="font-bold">{{ \Illuminate\Support\Number::currency($plan['price'][$currency] / 100, in: $currency, precision: 0) }}</span> {{ __('/ month') }}</p>
                </div>
                <ul class="mt-2 space-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                    @foreach ($perks[$key] ?? [] as $perk)
                        <li class="flex gap-1.5"><flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-emerald-600" /> {{ $perk }}</li>
                    @endforeach
                </ul>
                <flux:button type="submit" size="sm" :variant="$key === 'premium' ? 'primary' : 'filled'" class="mt-3 w-full">{{ __('Choose :plan', ['plan' => __($plan['label'])]) }}</flux:button>
            </form>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-zinc-500">{{ __('Monthly, cancel any time. Taxes may apply.') }}</p>
</div>
