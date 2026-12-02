<x-layouts::public :title="__('Test payment')">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="rounded-3xl border-2 border-dashed border-amber-400 bg-white p-6 shadow-xl dark:bg-zinc-950">
            <p class="inline-block rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold uppercase tracking-wide text-amber-800">{{ __('Test mode: no money moves') }}</p>
            <h1 class="mt-4 font-display text-3xl">{{ $purchase->label() }}</h1>
            <p class="text-zinc-500">{{ $purchase->subject_label }}</p>
            <p class="mt-4 font-display text-4xl">{{ $purchase->amount() }}</p>
            <p class="mt-3 text-sm text-zinc-500">{{ __('This page stands in for Stripe Checkout until a Stripe key is added. It is never shown in production.') }}</p>
            <form method="POST" action="{{ route('billing.test.pay', $purchase) }}" class="mt-6 flex gap-2">
                @csrf
                <flux:button type="submit" variant="primary" class="flex-1">{{ __('Pay (test)') }}</flux:button>
                <flux:button :href="route('billing.index')" variant="ghost">{{ __('Cancel') }}</flux:button>
            </form>
        </div>
    </div>
</x-layouts::public>
