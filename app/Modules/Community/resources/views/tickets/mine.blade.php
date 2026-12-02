<x-layouts::public :title="__('My tickets')">
    <x-page-hero compact icon="ticket" tone="rose" :title="__('My tickets')">
        {{ __('Show the QR code at the door. Turn your screen brightness up.') }}
    </x-page-hero>
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="mt-8 space-y-8">
            @forelse ($orders as $order)
                @php
                    $event = $events[$order->ticketType->listing_id] ?? null;
                @endphp
                <section data-reveal>
                    <h2 class="font-display text-2xl">
                        @if ($event)
                            <a href="{{ $event->url }}" class="hover:text-brand-red">{{ $event->title }}</a>
                        @else
                            {{ __('Event') }}
                        @endif
                    </h2>
                    <p class="text-sm text-zinc-500">{{ $order->ticketType->name }}{{ $event ? ' · '.$event->place : '' }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        @foreach ($order->tickets as $ticket)
                            <div class="flex flex-col items-center rounded-2xl border border-zinc-200 bg-white p-5 text-zinc-900 shadow-sm">
                                <div class="size-48 [&>svg]:size-full" role="img" aria-label="{{ __('QR code for ticket :code', ['code' => $ticket->code]) }}">{!! $ticket->qrSvg() !!}</div>
                                <p class="mt-2 font-mono text-lg tracking-widest">{{ $ticket->code }}</p>
                                @if ($ticket->checked_in_at)
                                    <p class="text-xs font-semibold text-emerald-700">{{ __('Checked in') }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
                    {{ __('No tickets yet.') }}
                    <a href="{{ route('community.events') }}" class="font-medium text-brand-red hover:underline">{{ __('Find an event') }}</a>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts::public>
