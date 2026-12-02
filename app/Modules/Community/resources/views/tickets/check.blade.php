<x-layouts::public :title="__('Check in')">
    <div class="mx-auto max-w-md px-4 py-10 sm:px-6">
        <a href="{{ route('tickets.organiser') }}" class="text-sm text-zinc-500 hover:text-brand-red">← {{ __('Sell tickets') }}</a>

        @if (session('status'))
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif

        <div @class(['mt-4 rounded-3xl border-2 p-6 text-center',
                     'border-amber-300 bg-amber-50' => $ticket->checked_in_at,
                     'border-emerald-300 bg-emerald-50' => ! $ticket->checked_in_at])>
            <p class="font-mono text-2xl tracking-widest">{{ $ticket->code }}</p>
            <p class="mt-2 text-lg font-semibold">{{ $ticket->order->buyer?->name ?? __('Deleted account') }}</p>
            <p class="text-sm text-zinc-600">{{ $ticket->order->ticketType->name }}{{ $event ? ' · '.$event->title : '' }}</p>
            @if ($ticket->checked_in_at)
                <p class="mt-4 font-semibold text-amber-800">{{ __('Already checked in at :time', ['time' => $ticket->checked_in_at->format('g:i A')]) }}</p>
            @else
                <form method="POST" action="{{ route('tickets.checkin', $ticket->code) }}" class="mt-5">
                    @csrf
                    <flux:button type="submit" variant="primary" class="w-full">{{ __('Check in') }}</flux:button>
                </form>
            @endif
        </div>
    </div>
</x-layouts::public>
