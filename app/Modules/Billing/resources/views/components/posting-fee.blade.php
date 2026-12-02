{{-- "Publish this ad" for a professional post waiting as a draft. <x-billing::posting-fee :listing-id :product :currency /> --}}
@props(['listingId', 'product', 'currency' => 'USD'])
@php
    $currency = in_array($currency, ['USD', 'CAD'], true) ? $currency : 'USD';
    $rule = config("funasia.billing.posting.{$product}");
    $have = auth()->check() ? app(\App\Modules\Billing\Contracts\Credits::class)->balance((int) auth()->id(), $product) : 0;
    $pack = collect(config('funasia.billing.pro'))->filter(fn ($p) => isset($p['credits'][$product]))->keys()->first();
    $packConfig = $pack ? config("funasia.billing.pro.{$pack}") : null;
    $money = fn (int $cents) => \Illuminate\Support\Number::currency($cents / 100, in: $currency);
    $allowance = match ($rule['window']) {
        'live' => trans_choice('Your first :count rental is free while it is live.|Your first :count rentals are free while they are live.', $rule['free']),
        'days' => trans_choice(':count free listing every :days days.|:count free listings every :days days.', $rule['free'], ['days' => $rule['days'] ?? 30]),
        default => trans_choice(':count free post each month.|:count free posts each month.', $rule['free']),
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border-2 border-brand-red/30 bg-white p-4 dark:bg-zinc-950']) }}>
    <p class="flex items-center gap-1.5 font-semibold"><flux:icon.paper-airplane variant="mini" class="text-brand-red" /> {{ __('Publish this ad') }}</p>
    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $allowance }} {{ __('You have used it, so this one has a small fee. It still goes through our normal review.') }}</p>

    <form method="POST" action="{{ $have > 0 ? route('billing.credits.use') : route('billing.checkout') }}" class="mt-3">
        @csrf
        <input type="hidden" name="product" value="{{ $product }}">
        <input type="hidden" name="listing_id" value="{{ $listingId }}">
        <flux:button type="submit" variant="primary" class="w-full">
            {{ $have > 0 ? trans_choice('Use a posting credit (:count left)|Use a posting credit (:count left)', $have) : __(':label: :price', ['label' => __($rule['label']), 'price' => $money($rule['price'][$currency])]) }}
        </flux:button>
    </form>

    @if ($packConfig && ! auth()->user()?->activeProPlan())
        <div class="mt-3 rounded-xl bg-zinc-50 p-3 text-sm dark:bg-zinc-900">
            <p class="font-semibold">{{ __($packConfig['label']) }} · {{ $money($packConfig['price'][$currency]) }} {{ __('/ month') }}</p>
            <p class="text-zinc-500">{{ __('Includes :count of these a month, and :page.', ['count' => $packConfig['credits'][$product], 'page' => mb_strtolower(__($packConfig['page']))]) }}</p>
            <a href="{{ route('billing.pro') }}" class="mt-1 inline-block font-semibold text-brand-red hover:underline">{{ __('See packs') }}</a>
        </div>
    @endif
</div>
