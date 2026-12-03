<x-layouts::app :title="__('Radio ads')">
    <x-portal-heading icon="microphone" :title="__('Radio ads')">
        {{ __('Your voice ads on FunAsia Radio.') }} <a href="{{ route('radio-ads.info') }}" class="text-brand-red hover:underline">{{ __('How it works and prices') }}</a>
        <x-slot:actions><flux:button variant="primary" icon="plus" :href="route('radio-ads.create')">{{ __('Book a radio ad') }}</flux:button></x-slot:actions>
    </x-portal-heading>

    @if (session('status'))
        <div role="status" class="mt-6 rounded-[var(--radius-card)] border border-trust/30 bg-trust-soft px-4 py-3 text-sm text-trust dark:bg-trust/15 dark:text-green-300">{{ session('status') }}</div>
    @endif

    @if ($campaigns->isEmpty())
        <div class="mt-6 rounded-[var(--radius-card)] border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-950">
            <p class="font-semibold">{{ __('No radio ads yet') }}</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500">{{ __('Upload your recording or send a script. You pay only after our team approves it.') }}</p>
        </div>
    @endif

    <ul class="mt-6 grid gap-4">
        @foreach ($campaigns as $ad)
            <li class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-lg font-semibold">{{ $ad->business_name }}</p>
                        <p class="text-sm text-zinc-500">{{ $ad->packageLabel() }} · {{ trans_choice(':count week|:count weeks', $ad->weeks) }} · {{ $ad->starts_on->isoFormat('LL') }} – {{ $ad->ends_on->isoFormat('LL') }} · {{ $ad->station?->name ?? __('Any station') }}</p>
                    </div>
                    <flux:badge :color="['warning' => 'amber', 'info' => 'sky', 'success' => 'green', 'danger' => 'red'][$ad->stageColor()] ?? 'zinc'">{{ $ad->stageLabel() }}</flux:badge>
                </div>

                @if ($ad->staff_note)
                    <p class="mt-3 text-sm text-amber-700 dark:text-amber-300">{{ __('Note from our team: :note', ['note' => $ad->staff_note]) }}</p>
                @endif
                @if ($ad->audio_path)
                    <audio controls preload="none" src="{{ route('radio-ads.audio', $ad) }}" class="mt-4 w-full max-w-md"></audio>
                @endif

                @if ($ad->paid_at)
                    <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                        <div><dt class="text-zinc-500">{{ __('Played on air') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ (int) $ad->airings_sum_spots }} / {{ $ad->spotsBooked() }}</dd></div>
                        <div><dt class="text-zinc-500">{{ __('Played on the website') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ $ad->web_plays }}</dd></div>
                    </dl>
                    @if ($ad->airings->isNotEmpty())
                        <details class="mt-3 text-sm">
                            <summary class="cursor-pointer font-medium">{{ __('When it aired') }}</summary>
                            <ul class="mt-2 space-y-1 text-zinc-600 dark:text-zinc-300">
                                @foreach ($ad->airings as $airing)
                                    <li>{{ $airing->aired_on->isoFormat('LL') }}: {{ trans_choice(':count time|:count times', $airing->spots) }}{{ $airing->note ? ' · '.$airing->note : '' }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @if ($ad->status === \App\Modules\Radio\Models\RadioCampaign::APPROVED)
                        @if ($payments)
                            <form method="POST" action="{{ route('billing.checkout') }}">
                                @csrf
                                <input type="hidden" name="product" value="radio">
                                <input type="hidden" name="campaign_id" value="{{ $ad->id }}">
                                <flux:button type="submit" variant="primary">{{ __('Pay :amount and book', ['amount' => $ad->amount()]) }}</flux:button>
                            </form>
                        @else
                            <p class="text-sm">{{ __('Your ad is approved. Our team will contact you about payment (:amount).', ['amount' => $ad->amount()]) }}</p>
                        @endif
                    @endif
                    @if ($ad->canBeEdited())
                        <flux:button icon="pencil-square" :href="route('radio-ads.edit', $ad)">{{ __('Edit') }}</flux:button>
                        <span class="text-sm text-zinc-500">{{ __('Price: :amount, after approval', ['amount' => $ad->amount()]) }}</span>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-6">{{ $campaigns->links() }}</div>
</x-layouts::app>
