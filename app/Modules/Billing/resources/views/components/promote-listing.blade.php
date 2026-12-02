{{-- "Promote this ad" for the ad's owner. <x-billing::promote-listing :listing-id="…" :currency="…" :featured-until="…" :highlighted-until="…" /> --}}
@props(['listingId', 'currency' => 'USD', 'featuredUntil' => null, 'highlightedUntil' => null, 'isJob' => false])
@php
    $currency = in_array($currency, ['USD', 'CAD'], true) ? $currency : 'USD';
    $boosts = config('funasia.billing.boosts');
    $credits = auth()->check() ? app(\App\Modules\Billing\Services\Wallet::class)->balances((int) auth()->id()) : [];
    $money = fn (int $cents) => \Illuminate\Support\Number::currency($cents / 100, in: $currency);
    $icons = ['bump' => 'arrow-up-circle', 'highlight' => 'sparkles', 'feature' => 'star'];
    $hints = [
        'bump' => __('Moves your ad back to the top of the newest list, once.'),
        'highlight' => __('A golden border that stands out for 7 days.'),
        'feature' => __('Shown above other ads, with a Featured badge, for 7 days.'),
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-4 dark:border-amber-900/50 dark:from-amber-950/40 dark:to-zinc-950']) }}>
    <p class="flex items-center gap-1.5 font-semibold"><flux:icon.rocket-launch variant="mini" class="text-amber-500" /> {{ __('Promote this ad') }}</p>
    @if ($featuredUntil?->isFuture())
        <p class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-300">{{ __('Featured until :date', ['date' => $featuredUntil->isoFormat('ddd D MMM')]) }}</p>
    @elseif ($highlightedUntil?->isFuture())
        <p class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-300">{{ __('Highlighted until :date', ['date' => $highlightedUntil->isoFormat('ddd D MMM')]) }}</p>
    @endif
    @if (session('status'))
        <p class="mt-2 rounded-lg bg-emerald-50 px-2 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
    @endif
    <div class="mt-3 space-y-2">
        @foreach ($boosts as $key => $boost)
            @php
                $have = $credits[$key] ?? 0;
            @endphp
            <form method="POST" action="{{ $have > 0 ? route('billing.credits.use') : route('billing.checkout') }}">
                @csrf
                <input type="hidden" name="product" value="{{ $key }}">
                <input type="hidden" name="listing_id" value="{{ $listingId }}">
                <button type="submit" @class(['fa-press flex w-full items-center gap-3 rounded-xl border px-3 py-2 text-start transition hover:border-amber-400 dark:bg-zinc-900',
                    'border-emerald-300 bg-emerald-50/60 dark:border-emerald-800' => $have > 0,
                    'border-zinc-200 bg-white dark:border-zinc-700' => $have === 0])>
                    <flux:icon :icon="$icons[$key] ?? 'sparkles'" variant="mini" class="shrink-0 text-amber-500" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">{{ __($boost['label']) }}</span>
                        <span class="block text-xs text-zinc-500">{{ $hints[$key] ?? '' }}</span>
                    </span>
                    @if ($have > 0)
                        <span class="shrink-0 text-right text-xs font-bold text-emerald-700 dark:text-emerald-300">{{ __('Use a credit') }}<span class="block font-medium">{{ trans_choice(':count left|:count left', $have) }}</span></span>
                    @else
                        <span class="shrink-0 text-sm font-bold">{{ $money($key === 'feature' && $isJob ? config('funasia.billing.featured_job_price')[$currency] : $boost['price'][$currency]) }}</span>
                    @endif
                </button>
            </form>
        @endforeach
    </div>

    {{-- Boost Packs: about 30% off; seasonal offers multiply the credits --}}
    @php
        $offers = \App\Modules\Billing\Models\SeasonalOffer::running();
    @endphp
    <div class="mt-3 grid grid-cols-2 gap-2">
        @foreach (config('funasia.billing.packs') as $key => $pack)
            <form method="POST" action="{{ route('billing.checkout') }}">
                @csrf
                <input type="hidden" name="product" value="{{ $key }}">
                <button type="submit" class="fa-press w-full rounded-xl border border-dashed border-amber-300 px-2 py-1.5 text-center text-xs transition hover:bg-amber-50 dark:border-amber-800 dark:hover:bg-amber-950/40">
                    @if (isset($offers[$key]))
                        <span class="block font-semibold text-brand-red">{{ $offers[$key]->name }}</span>
                        <span class="block font-semibold">{{ __(':count credits', ['count' => $pack['quantity'] * $offers[$key]->multiplier]) }}</span>
                    @else
                        <span class="block font-semibold">{{ __($pack['label']) }}</span>
                    @endif
                    <span class="text-zinc-500">{{ $money($pack['price'][$currency]) }}</span>
                </button>
            </form>
        @endforeach
    </div>
    <p class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-zinc-500">
        <a href="{{ route('billing.plus') }}" class="font-semibold text-brand-red hover:underline">{{ __('Plus: 3 bumps every month') }}</a>
        <a href="{{ route('billing.pricing') }}" class="underline">{{ __('How promotions work') }}</a>
    </p>
</div>
