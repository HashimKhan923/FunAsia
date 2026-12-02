<x-layouts::public :title="__('Attendees')">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('tickets.organiser') }}" class="text-sm text-zinc-500 hover:text-brand-red">← {{ __('Sell tickets') }}</a>
        <h1 data-hero-title class="mt-2 font-display text-4xl">{{ $type->name }}</h1>
        <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ __(':sold of :total sold', ['sold' => $type->sold, 'total' => $type->quantity]) }}</p>

        <ul class="mt-6 divide-y divide-zinc-100 rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
            @forelse ($orders as $order)
                <li class="p-4">
                    <p class="font-semibold">{{ $order->buyer?->name ?? __('Deleted account') }} · {{ trans_choice(':count ticket|:count tickets', $order->quantity) }}</p>
                    <p class="mt-1 flex flex-wrap gap-2 text-xs">
                        @foreach ($order->tickets as $ticket)
                            <span @class(['rounded-md px-2 py-0.5 font-mono',
                                          'bg-emerald-100 text-emerald-800' => $ticket->checked_in_at,
                                          'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $ticket->checked_in_at])>
                                {{ $ticket->code }}{{ $ticket->checked_in_at ? ' ✓' : '' }}
                            </span>
                        @endforeach
                    </p>
                </li>
            @empty
                <li class="p-6 text-center text-sm text-zinc-500">{{ __('No tickets sold yet.') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts::public>
