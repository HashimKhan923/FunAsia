@php
    use App\Modules\Trust\Enums\ReportReason;
@endphp

<div x-data="{ open: false }" class="mt-2 inline-block">
    <button type="button" x-on:click="open = true" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-brand-red">
        <flux:icon.flag variant="micro" /> {{ $label }}
    </button>
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" x-on:keydown.escape.window="open = false">
        <form method="POST" action="{{ $action }}" x-on:click.outside="open = false" class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 text-start text-zinc-900 shadow-2xl dark:bg-zinc-900 dark:text-white">
            @csrf
            <p class="font-display text-2xl">{{ $label }}</p>
            <flux:select name="reason" :label="__('What is wrong?')" required>
                @foreach (ReportReason::cases() as $reason)
                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                @endforeach
            </flux:select>
            <flux:textarea name="details" :label="__('Anything else? (optional)')" rows="3" maxlength="2000" />
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="open = false">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="danger">{{ __('Send report') }}</flux:button>
            </div>
        </form>
    </div>
</div>
