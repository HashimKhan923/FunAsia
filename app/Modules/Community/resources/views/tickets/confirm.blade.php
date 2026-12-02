<x-layouts::public :title="__('Your tickets')">
    <x-page-hero compact icon="ticket" tone="rose" :title="__('Your tickets')">
        @if ($event)
            {{ $event->title }} · {{ $event->place }}
        @endif
    </x-page-hero>
    <div class="mx-auto max-w-lg px-4 py-10 sm:px-6">

        <dl class="mt-6 space-y-2 rounded-2xl border border-zinc-200 bg-white p-5 text-sm dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex justify-between"><dt>{{ $order->quantity }} × {{ $order->ticketType->name }}</dt><dd>{{ $order->money($order->subtotal_cents) }}</dd></div>
            <div class="flex justify-between text-zinc-500"><dt>{{ __('Service fee') }}</dt><dd>{{ $order->money($order->fee_cents) }}</dd></div>
            <div class="flex justify-between border-t border-zinc-100 pt-2 text-base font-semibold dark:border-zinc-800"><dt>{{ __('Total') }}</dt><dd>{{ $order->money($order->subtotal_cents + $order->fee_cents) }}</dd></div>
        </dl>
        <p class="mt-3 text-xs text-zinc-500">{{ __('The ticket price is paid to the organiser. Refunds are up to the organiser; the service fee is kept unless the event is cancelled.') }}</p>

        <form method="POST" action="{{ route('billing.checkout') }}" class="mt-6">
            @csrf
            <input type="hidden" name="product" value="ticket">
            <input type="hidden" name="order_id" value="{{ $order->id }}">
            <flux:button type="submit" variant="primary" class="w-full">{{ __('Pay :total', ['total' => $order->money($order->subtotal_cents + $order->fee_cents)]) }}</flux:button>
        </form>
    </div>
</x-layouts::public>
