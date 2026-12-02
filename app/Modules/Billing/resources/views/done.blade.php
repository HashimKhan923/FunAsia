<x-layouts::public :title="__('Thank you')">
    <div class="mx-auto max-w-xl px-4 py-16 text-center sm:px-6" @if ($purchase->status === 'paid') data-celebrate @endif>
        <div class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950"><flux:icon.check class="size-8" /></div>
        <h1 data-hero-title class="mt-5 font-display text-4xl">{{ $purchase->status === 'paid' ? __('You’re all set!') : __('Thanks! Finishing up…') }}</h1>
        <p data-hero-fade class="mt-2 text-zinc-600 dark:text-zinc-300">
            @if ($purchase->status === 'paid')
                {{ __(':product is now active on “:subject”.', ['product' => $purchase->label(), 'subject' => $purchase->subject_label]) }}
            @else
                {{ __('Your payment is being confirmed. This usually takes a few seconds.') }}
            @endif
        </p>
        <div class="mt-6 flex justify-center gap-3">
            <flux:button variant="primary" :href="route('billing.index')">{{ __('Billing') }}</flux:button>
            <flux:button :href="route('dashboard')">{{ __('My ads') }}</flux:button>
        </div>
        @if ($purchase->status !== 'paid')
            <script>setTimeout(() => window.location.reload(), 4000)</script>
        @endif
    </div>
</x-layouts::public>
