<x-layouts::public :title="__('Leads')">
    <x-page-hero compact icon="inbox-arrow-down" tone="teal" :title="__('Leads')">
        {{ __('People near your business asking for a quote. Unlock one to see their contact details; at most 3 businesses get each request.') }}
    </x-page-hero>
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($verified->isEmpty())
            <div class="mt-8 rounded-2xl border border-dashed border-zinc-300 bg-white p-6 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <p class="font-semibold">{{ $businesses->isEmpty() ? __('Add your business first') : __('Leads are for verified businesses') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Our team verifies businesses with a quick check. Pro and Premium plans are verified first.') }}</p>
                <flux:button class="mt-3" :href="$businesses->isEmpty() ? route('businesses.create') : $businesses->first()->url()">{{ $businesses->isEmpty() ? __('Add your business') : __('Your business page') }}</flux:button>
            </div>
        @else
            @if ($leadCredits > 0)
                <p class="mt-6 text-sm font-medium text-emerald-700">{{ trans_choice('You have :count free lead credit.|You have :count free lead credits.', $leadCredits) }}</p>
            @endif

            <ul class="mt-6 space-y-3">
                @forelse ($available as ['quote' => $quote, 'business' => $business])
                    @php
                        $price = \Illuminate\Support\Number::currency($quote->price()[$quote->currency()] / 100, in: $quote->currency());
                    @endphp
                    <li data-reveal class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                        <p class="text-xs font-semibold uppercase tracking-wide text-brand-red">{{ $quote->category->label() }} · {{ __('for :business', ['business' => $business->name]) }}</p>
                        <p class="mt-2 line-clamp-4 whitespace-pre-line">{{ $quote->details }}</p>
                        <p class="mt-2 text-xs text-zinc-500">{{ $quote->timing ? $quote->timing.' · ' : '' }}{{ $quote->created_at?->diffForHumans() }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('billing.checkout') }}">
                                @csrf
                                <input type="hidden" name="product" value="lead">
                                <input type="hidden" name="quote_request_id" value="{{ $quote->id }}">
                                <input type="hidden" name="business_id" value="{{ $business->id }}">
                                <flux:button type="submit" size="sm" variant="primary">{{ __('Unlock for :price', ['price' => $price]) }}</flux:button>
                            </form>
                            @if ($leadCredits > 0)
                                <form method="POST" action="{{ route('leads.unlock', $quote) }}">
                                    @csrf
                                    <input type="hidden" name="business_id" value="{{ $business->id }}">
                                    <flux:button type="submit" size="sm">{{ __('Use a free credit') }}</flux:button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">{{ __('No open requests near you right now. We keep looking.') }}</li>
                @endforelse
            </ul>

            @if ($unlocked->isNotEmpty())
                <h2 class="mt-12 font-display text-2xl">{{ __('Your unlocked leads') }}</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($unlocked as $unlock)
                        <li class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950" x-data="{ spam: false }">
                            <p class="font-semibold">{{ $unlock->quoteRequest->contact_name }} · {{ $unlock->quoteRequest->category->label() }}</p>
                            <p class="mt-1 text-sm">
                                <a href="mailto:{{ $unlock->quoteRequest->contact_email }}" class="text-brand-red hover:underline">{{ $unlock->quoteRequest->contact_email }}</a>
                                @if ($unlock->quoteRequest->contact_phone) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $unlock->quoteRequest->contact_phone) }}" class="text-brand-red hover:underline">{{ $unlock->quoteRequest->contact_phone }}</a>@endif
                            </p>
                            <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-300">{{ $unlock->quoteRequest->details }}</p>
                            @if ($unlock->spam_reported_at)
                                <p class="mt-2 text-xs text-zinc-500">{{ $unlock->refunded ? __('Confirmed as spam: a free credit was added.') : __('Reported as spam; our team is checking.') }}</p>
                            @else
                                <button type="button" x-on:click="spam = ! spam" class="mt-2 text-xs text-zinc-500 underline">{{ __('Fake or spam request?') }}</button>
                                <form x-show="spam" x-cloak method="POST" action="{{ route('leads.spam', $unlock) }}" class="mt-2 flex gap-2">
                                    @csrf
                                    <flux:input name="note" size="sm" :placeholder="__('What was wrong?')" required class="flex-1" />
                                    <flux:button type="submit" size="sm">{{ __('Report') }}</flux:button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</x-layouts::public>
