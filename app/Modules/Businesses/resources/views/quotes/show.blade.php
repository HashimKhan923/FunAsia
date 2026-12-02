<x-layouts::public :title="__('Your request')">
    <x-page-hero compact icon="clipboard-document-check" tone="teal" :title="$quote->category->label()">
        {{ $quote->status === 'open' && $quote->expires_at->isFuture() ? __('Open until :date', ['date' => $quote->expires_at->isoFormat('LL')]) : __('Closed') }}
    </x-page-hero>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        <div class="mt-6 whitespace-pre-line rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">{{ $quote->details }}</div>

        <h2 class="mt-8 font-display text-2xl">{{ trans_choice(':count business took it|:count businesses took it', $unlocks->count()) }}</h2>
        @forelse ($unlocks as $unlock)
            <a href="{{ $unlock->business->url() }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-4 hover:border-brand-red/40 dark:border-zinc-800 dark:bg-zinc-950">
                <span><span class="block font-semibold">{{ $unlock->business->name }}</span><span class="text-sm text-zinc-500">{{ $unlock->business->phone }}</span></span>
                <flux:icon.check-badge class="text-sky-500" />
            </a>
        @empty
            <p class="mt-2 text-sm text-zinc-500">{{ __('No one yet. We will email you when a business takes your request.') }}</p>
        @endforelse

        @if ($quote->status === 'open')
            <form method="POST" action="{{ route('quotes.close', $quote) }}" class="mt-8">
                @csrf
                <flux:button type="submit" variant="ghost">{{ __('I have what I need: close the request') }}</flux:button>
            </form>
        @endif
    </div>
</x-layouts::public>
