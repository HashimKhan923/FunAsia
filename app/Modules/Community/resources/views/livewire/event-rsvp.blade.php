@php
    $status = $this->mine?->status;
@endphp

<div class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
    <p class="text-sm font-semibold">{{ __('Are you going?') }}</p>
    <p class="mt-0.5 text-sm text-zinc-500" aria-live="polite">
        {{ trans_choice(':count going|:count going', $this->counts['going']) }} · {{ trans_choice(':count interested|:count interested', $this->counts['interested']) }}
    </p>
    <div class="mt-3 grid grid-cols-2 gap-2">
        <button type="button" wire:click="respond('going')" @if ($status === 'going') data-celebrate @endif aria-pressed="{{ $status === 'going' ? 'true' : 'false' }}"
                @class(['fa-press inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold transition',
                        'bg-brand-red text-white shadow-md shadow-brand-red/25' => $status === 'going',
                        'border border-zinc-200 hover:border-brand-red hover:text-brand-red dark:border-zinc-700' => $status !== 'going'])>
            <flux:icon.check-circle variant="mini" /> {{ __('Going') }}
        </button>
        <button type="button" wire:click="respond('interested')" aria-pressed="{{ $status === 'interested' ? 'true' : 'false' }}"
                @class(['fa-press inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold transition',
                        'bg-amber-500 text-white shadow-md shadow-amber-500/25' => $status === 'interested',
                        'border border-zinc-200 hover:border-amber-500 hover:text-amber-600 dark:border-zinc-700' => $status !== 'interested'])>
            <flux:icon.star variant="mini" /> {{ __('Interested') }}
        </button>
    </div>
    @if ($status === 'going')
        <label class="mt-3 flex items-center justify-between gap-2 text-sm">
            {{ __('Bringing guests?') }}
            <select wire:model.live="guests" class="rounded-lg border-zinc-200 py-1 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @for ($n = 0; $n <= 9; $n++)<option value="{{ $n }}">{{ $n === 0 ? __('Just me') : '+'.$n }}</option>@endfor
            </select>
        </label>
    @endif
    @guest
        <p class="mt-2 text-xs text-zinc-500">{{ __('Log in to RSVP.') }}</p>
    @endguest
</div>
