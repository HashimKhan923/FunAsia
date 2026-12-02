<x-layouts::public :title="__('Sell tickets')">
    <x-page-hero compact icon="ticket" tone="rose" :title="__('Sell tickets')">
        {{ __('Add tickets to your event ads. Ticket money goes straight to your bank account; buyers pay a small service fee. Free tickets cost nothing.') }}
    </x-page-hero>
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div @class(['mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-5',
                     'border-emerald-200 bg-emerald-50/60' => $ready,
                     'border-amber-200 bg-amber-50/60' => ! $ready])>
            <div>
                <p class="font-semibold">{{ $ready ? __('Payouts are on') : __('Set up payouts to sell paid tickets') }}</p>
                <p class="text-sm text-zinc-600">{{ $ready ? __('Paid tickets are paid out to your account by Stripe.') : __('A short Stripe form (about 5 minutes). We never see your bank details.') }}</p>
            </div>
            <flux:button :href="$connectUrl" :variant="$ready ? 'ghost' : 'primary'">{{ $ready ? __('Update payout details') : __('Set up payouts') }}</flux:button>
        </div>

        @if ($selected)
            <form method="POST" action="{{ route('tickets.types.store') }}" data-reveal class="mt-8 space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                @csrf
                <input type="hidden" name="listing_id" value="{{ $selected->id }}">
                <p class="font-semibold">{{ __('New ticket for :event', ['event' => $selected->title]) }}</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input name="name" :label="__('Ticket name')" :value="old('name', __('General admission'))" required maxlength="60" />
                    <flux:input name="price" type="number" step="0.01" min="0" :label="__('Price (:currency, 0 for free)', ['currency' => $selected->currency])" :value="old('price', '0')" required />
                    <flux:input name="quantity" type="number" min="1" :label="__('How many')" :value="old('quantity', 100)" required />
                </div>
                <flux:button type="submit" variant="primary">{{ __('Start selling') }}</flux:button>
            </form>
        @else
            <p class="mt-8 text-sm text-zinc-500">{{ __('To add tickets, open one of your live event ads and choose “Sell tickets for this event”.') }}</p>
        @endif

        @foreach ($groups as $listingId => $types)
            @php
                $event = $events[$listingId] ?? null;
            @endphp
            <section class="mt-10">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-display text-2xl">
                        @if ($event)
                            <a href="{{ $event->url }}" class="hover:text-brand-red">{{ $event->title }}</a>
                        @else
                            {{ __('Removed event') }}
                        @endif
                    </h2>
                    @if ($event && $event->isLive)
                        <a href="{{ route('tickets.organiser', ['listing' => $listingId]) }}" class="text-sm font-medium text-brand-red hover:underline">{{ __('Add another ticket') }}</a>
                    @endif
                </div>
                <ul class="mt-3 divide-y divide-zinc-100 rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                    @foreach ($types as $type)
                        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                            <div>
                                <p class="font-semibold">{{ $type->name }} · {{ $type->priceLabel() }}</p>
                                <p class="text-sm text-zinc-500">{{ __(':sold of :total sold', ['sold' => $type->sold, 'total' => $type->quantity]) }}{{ $type->is_active ? '' : ' · '.__('Paused') }}</p>
                            </div>
                            <div class="flex gap-2">
                                <flux:button size="sm" :href="route('tickets.attendees', $type)">{{ __('Attendees') }}</flux:button>
                                <form method="POST" action="{{ route('tickets.types.toggle', $type) }}">
                                    @csrf
                                    <flux:button type="submit" size="sm" variant="ghost">{{ $type->is_active ? __('Pause sales') : __('Resume sales') }}</flux:button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($groups->isNotEmpty())
            <form method="POST" action="{{ route('tickets.lookup') }}" class="mt-10 flex flex-wrap items-end gap-3 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                @csrf
                <div class="grow">
                    <flux:input name="code" :label="__('Check in by code')" :placeholder="__('Or scan the QR code with your phone camera')" required maxlength="16" />
                </div>
                <flux:button type="submit">{{ __('Look up') }}</flux:button>
            </form>
        @endif
    </div>
</x-layouts::public>
