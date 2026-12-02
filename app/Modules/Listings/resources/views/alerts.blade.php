<x-layouts::public :title="__('My alerts')">
    <x-page-hero compact icon="bell-alert" tone="amber" :title="__('My alerts')">
        {{ __('We email you new matches once a day. Set an alert from any search or category page.') }}
    </x-page-hero>
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        @if ($searches->isEmpty())
            <div class="mt-8 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.bell-alert class="size-8 text-brand-red" />
                <p class="font-semibold">{{ __('No alerts yet') }}</p>
                <p class="max-w-sm text-sm text-zinc-500">{{ __('Looking for a job, a room or a car? Search, then tap “Get alerts”.') }}</p>
                <flux:button variant="primary" :href="route('listings.category', ['metro' => 'near-me', 'root' => 'jobs'])">{{ __('Browse jobs') }}</flux:button>
            </div>
        @else
            <ul class="mt-8 space-y-3">
                @foreach ($searches as $search)
                    <li data-reveal class="flex flex-wrap items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <span @class(['grid size-10 shrink-0 place-items-center rounded-xl', 'bg-brand-red/10 text-brand-red' => ! $search->paused_at, 'bg-zinc-100 text-zinc-400 dark:bg-zinc-800' => $search->paused_at])>
                            <flux:icon :icon="$search->paused_at ? 'bell-slash' : 'bell-alert'" variant="mini" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <a href="{{ $search->url() }}" class="block truncate font-semibold hover:text-brand-red">{{ $search->label }}</a>
                            <p class="text-xs text-zinc-500">
                                {{ $search->paused_at ? __('Paused') : __('Daily email') }}
                                @if ($search->last_sent_at) · {{ __('last sent :when', ['when' => $search->last_sent_at->diffForHumans()]) }} @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('alerts.toggle', $search) }}">
                            @csrf
                            <flux:button type="submit" size="sm" variant="ghost">{{ $search->paused_at ? __('Resume') : __('Pause') }}</flux:button>
                        </form>
                        <form method="POST" action="{{ route('alerts.destroy', $search) }}">
                            @csrf @method('DELETE')
                            <flux:button type="submit" size="sm" variant="ghost" icon="trash" :aria-label="__('Remove')" />
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts::public>
