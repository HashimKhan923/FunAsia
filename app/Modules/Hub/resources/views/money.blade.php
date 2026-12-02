@php
    use App\Modules\Hub\Services\Rates;

    // Currency symbols in coloured badges (flag emoji do not render on Windows).
    $badges = [
        'USD' => ['$', 'from-blue-600 to-sky-500'],
        'CAD' => ['$', 'from-red-600 to-rose-500'],
        'EUR' => ['€', 'from-indigo-600 to-blue-500'],
        'GBP' => ['£', 'from-violet-600 to-indigo-500'],
        'MXN' => ['$', 'from-emerald-600 to-green-500'],
        'JPY' => ['¥', 'from-rose-600 to-pink-500'],
        'CNY' => ['¥', 'from-red-700 to-amber-500'],
    ];
    $primary = $home === 'CAD' ? $cad : $usd;
    $fmt = fn (?float $n, int $d = 2) => $n === null ? '—' : number_format($n, $d);
    $order = array_keys($primary['rates'] ?? []);
@endphp

<x-layouts::public :title="__('Exchange rates and gold')">
    <x-page-hero compact photo="page-money" icon="banknotes" tone="green" :title="__('Exchange rates and gold')" :crumb="__('Money')">
        {{ __('Today\'s reference exchange rates and the gold price. Banks and transfer services add their own margin, so compare before you send.') }}
    </x-page-hero>
    <x-sponsors::slot name="money_partners" style="partners" class="mx-4 mt-6 max-w-7xl sm:mx-6 xl:mx-auto" />

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[1.4fr_1fr]">
        @if ($primary === null)
            <div class="rounded-3xl border border-dashed border-zinc-300 bg-white p-10 text-center lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Rates are not available right now') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Please try again in a few minutes.') }}</p>
            </div>
        @else
            {{-- Rates --}}
            <section data-reveal class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950" aria-labelledby="rates-heading">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="rates-heading" class="font-display text-2xl">{{ __('1 :currency gets you', ['currency' => $primary['base']]) }}</h2>
                    <p class="text-xs text-zinc-500">{{ __('Reference rate, :date', ['date' => \Illuminate\Support\Carbon::parse($primary['date'])->isoFormat('LL')]) }}</p>
                </div>
                <ul class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($order as $code)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <span class="flex items-center gap-3">
                                <span class="flex size-11 items-center justify-center rounded-xl bg-gradient-to-br {{ $badges[$code][1] ?? 'from-zinc-500 to-zinc-700' }} text-lg font-bold text-white shadow-sm" aria-hidden="true">{{ $badges[$code][0] ?? '¤' }}</span>
                                <span><span class="block font-semibold">{{ $code }}</span><span class="text-sm text-zinc-500">{{ __(Rates::CURRENCIES[$code] ?? $code) }}</span></span>
                            </span>
                            <span class="font-display text-3xl tabular-nums">{{ $fmt($primary['rates'][$code] ?? null, $code === 'JPY' ? 1 : 3) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Converter + gold --}}
            <div class="space-y-6">
                <section data-reveal class="rounded-3xl bg-brand-gradient p-6 text-white shadow-xl shadow-brand-red/20"
                         x-data="{ amount: 100, from: @js($primary['base']), to: @js($order[0] ?? 'EUR'), rates: @js(['USD' => $usd['rates'] ?? [], 'CAD' => $cad['rates'] ?? []]) }"
                         aria-labelledby="convert-heading">
                    <h2 id="convert-heading" class="font-display text-2xl">{{ __('Quick converter') }}</h2>
                    <div class="mt-4 grid grid-cols-[1fr_auto] gap-2">
                        <label class="sr-only" for="convert-amount">{{ __('Amount') }}</label>
                        <input id="convert-amount" type="number" min="0" step="1" x-model.number="amount" class="rounded-xl border-0 bg-white/95 px-4 py-3 text-lg font-semibold text-zinc-900 outline-none">
                        <label class="sr-only" for="convert-from">{{ __('From') }}</label>
                        <select id="convert-from" x-model="from" class="rounded-xl border-0 bg-white/95 px-3 py-3 font-semibold text-zinc-900">
                            <option value="USD">USD</option><option value="CAD">CAD</option>
                        </select>
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3">
                        <p class="font-display text-4xl tabular-nums" x-text="new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format((amount || 0) * (from === to ? 1 : (rates[from]?.[to] || 0)))"></p>
                        <label class="sr-only" for="convert-to">{{ __('To') }}</label>
                        <select id="convert-to" x-model="to" class="rounded-xl border-0 bg-white/20 px-3 py-2 font-semibold text-white">
                            @foreach (array_keys(Rates::CURRENCIES) as $code)
                                <option value="{{ $code }}" class="text-zinc-900">{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                </section>

                <section data-reveal class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950" aria-labelledby="gold-heading">
                    <h2 id="gold-heading" class="flex items-center gap-2 font-display text-2xl">
                        <span class="inline-block size-6 rounded-full bg-gradient-to-br from-yellow-300 to-amber-500 shadow-inner" aria-hidden="true"></span>
                        {{ __('Gold today') }}
                    </h2>
                    <dl class="mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-zinc-500">{{ __('Per ounce (:c)', ['c' => $primary['base']]) }}</dt>
                            <dd class="font-display text-2xl tabular-nums">{{ $fmt($primary['gold_per_ounce'], 0) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-zinc-500">{{ __('Per gram (:c)', ['c' => $primary['base']]) }}</dt>
                            <dd class="font-display text-2xl tabular-nums">{{ $fmt($primary['gold_per_gram']) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-xs text-zinc-500">{{ __('Spot price, before dealer premiums and taxes.') }}</p>
                </section>
            </div>

            <p class="text-xs text-zinc-500 lg:col-span-2">{{ __('Rates: open exchange-rate data (fawazahmed0/exchange-api, CC0), updated daily. For information only, not financial advice.') }}</p>
        @endif
    </div>
</x-layouts::public>
