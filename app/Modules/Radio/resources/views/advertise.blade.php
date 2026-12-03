@php($money = fn (int $cents) => \Illuminate\Support\Number::currency($cents / 100, in: $currency, precision: 0))
<x-layouts::public :title="__('Advertise on FunAsia Radio')" :description="__('Put your voice ad on FunAsia Radio. Upload a recording or let us record it. Pay only after approval.')">
    <x-page-hero photo="page-radio" icon="microphone" tone="violet" :title="__('Advertise on FunAsia Radio')" :crumb="__('Advertise')">
        {{ __('Your voice ad on air and before the live stream on our website.') }}
        <x-slot:actions><flux:button variant="primary" :href="route('radio-ads.create')">{{ __('Book a radio ad') }}</flux:button></x-slot:actions>
    </x-page-hero>
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <h2 class="font-display text-3xl">{{ __('How it works') }}</h2>
        <ol class="mt-5 grid gap-6 md:grid-cols-4">
            @foreach ([__('Send your recording, or your script if you want us to record it.'), __('Our radio team checks it and approves it or asks for a change.'), __('You pay once it is approved. Your dates are then booked.'), __('It airs, and your account shows how many times it played.')] as $step)
                <li class="border-t-2 border-brand-red pt-3"><span class="font-display text-2xl text-brand-red">{{ $loop->iteration }}</span><p class="mt-1 text-sm">{{ $step }}</p></li>
            @endforeach
        </ol>
        <h2 class="mt-12 font-display text-3xl">{{ __('Prices per week') }}</h2>
        <ul class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach (config('funasia.billing.radio.packages') as $key => $package)
                <li class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                    <p class="font-semibold">{{ __($package['label']) }}</p>
                    <p class="mt-2 text-4xl font-semibold tabular-nums">{{ $money($package['price'][$currency]) }}</p>
                    <p class="mt-1 text-sm text-zinc-500">{{ __(':count plays on air each week', ['count' => $package['spots']]) }}</p>
                    <flux:button class="mt-5" :href="route('radio-ads.create', ['package' => $key])">{{ __('Choose :name', ['name' => __($package['label'])]) }}</flux:button>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Need a recording? We write and record the voice for :price, once per ad.', ['price' => $money(config('funasia.billing.radio.studio_fee')[$currency])]) }} {{ __('Prices in :currency.', ['currency' => $currency]) }}</p>
        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-y border-zinc-200 py-6 dark:border-zinc-800">
            <div><p class="text-lg font-semibold">{{ __('Want a plan across radio, website and events?') }}</p><p class="text-zinc-600 dark:text-zinc-300">{{ __('Talk to our sales team.') }}</p></div>
            <div class="flex flex-wrap gap-2">
                <flux:button icon="phone" href="tel:{{ config('funasia.contact.sales_phone') }}">{{ config('funasia.contact.sales_phone') }}</flux:button>
                <flux:button icon="envelope" href="mailto:{{ config('funasia.contact.sales_email') }}">{{ config('funasia.contact.sales_email') }}</flux:button>
            </div>
        </div>
        <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Not allowed: alcohol, tobacco, gambling, dating, adult content, payday loans, crypto schemes, and religious or political promotion.') }}</p>
    </div>
</x-layouts::public>
