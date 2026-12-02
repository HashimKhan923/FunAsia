@props(['listingId', 'isOwner' => false])

@php
    $types = \App\Modules\Community\Models\TicketType::query()->where('listing_id', $listingId)->where('is_active', true)->orderBy('price_cents')->get();
    $max = (int) config('funasia.billing.tickets.max_per_order', 10);
@endphp

@if ($types->isNotEmpty() || $isOwner)
    <div class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
        <p class="flex items-center gap-1.5 text-sm font-semibold"><flux:icon.ticket variant="mini" class="text-brand-red" /> {{ __('Tickets') }}</p>
        <ul class="mt-3 space-y-3">
            @foreach ($types as $type)
                <li>
                    <form method="POST" action="{{ route('tickets.order') }}" class="flex items-center justify-between gap-2">
                        @csrf
                        <input type="hidden" name="ticket_type_id" value="{{ $type->id }}">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ $type->name }}</p>
                            <p class="text-xs text-zinc-500">{{ $type->priceLabel() }}{{ $type->remaining() <= 20 && $type->remaining() > 0 ? ' · '.__(':count left', ['count' => $type->remaining()]) : '' }}</p>
                        </div>
                        @if ($type->remaining() > 0)
                            <div class="flex shrink-0 items-center gap-1.5">
                                <select name="quantity" aria-label="{{ __('How many') }}" class="rounded-lg border-zinc-200 py-1 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                                    @for ($n = 1; $n <= min($max, $type->remaining()); $n++)
                                        <option value="{{ $n }}">{{ $n }}</option>
                                    @endfor
                                </select>
                                <flux:button type="submit" size="sm" variant="primary">{{ $type->isFree() ? __('Get') : __('Buy') }}</flux:button>
                            </div>
                        @else
                            <span class="text-xs font-semibold text-zinc-500">{{ __('Sold out') }}</span>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
        @if ($isOwner)
            <a href="{{ route('tickets.organiser', ['listing' => $listingId]) }}" class="mt-3 inline-block text-sm font-medium text-brand-red hover:underline">{{ $types->isEmpty() ? __('Sell tickets for this event') : __('Manage tickets') }}</a>
        @endif
    </div>
@endif
