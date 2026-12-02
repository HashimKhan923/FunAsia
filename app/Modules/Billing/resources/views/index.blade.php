<x-layouts::public :title="__('Billing')">
    <x-page-hero compact icon="credit-card" tone="brand" :title="__('Billing')">
        {{ __('Your promotions and plans.') }} <a href="{{ route('billing.pricing') }}" class="text-brand-red hover:underline">{{ __('See prices') }}</a>
    </x-page-hero>
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            {{-- Credits --}}
            <div data-reveal class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Your credits') }}</p>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach (config('funasia.billing.boosts') as $key => $boost)
                        <li class="flex justify-between"><span>{{ __($boost['label']) }}</span><span class="font-semibold tabular-nums">{{ $credits[$key] ?? 0 }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-zinc-500">{{ __('Use them from “Promote this ad” on any of your live ads.') }}</p>
                <a href="{{ route('billing.redeem') }}" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-red hover:underline"><flux:icon.radio variant="micro" /> {{ __('Have a radio code? Redeem it') }}</a>
            </div>

            {{-- Plus --}}
            <div data-reveal @class(['rounded-2xl border p-5', 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/40' => $user->isPlus(), 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950' => ! $user->isPlus()])>
                <p class="flex items-center gap-1.5 font-semibold"><flux:icon.star variant="mini" class="text-amber-500" /> FunAsia Plus</p>
                @if ($user->isPlus())
                    <p class="mt-2 text-sm">{{ __('Active until :date.', ['date' => $user->plus_until->isoFormat('LL')]) }}</p>
                @else
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ __('25 live ads, 3 free bumps a month, every ad highlighted.') }}</p>
                    <flux:button size="sm" variant="primary" class="mt-3" :href="route('billing.plus')">{{ __('See Plus') }}</flux:button>
                @endif
            </div>
        </div>

        {{-- Pro packs --}}
        <div data-reveal class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
            @if ($user->activeProPlan())
                <p class="text-sm"><span class="font-semibold">{{ __(config('funasia.billing.pro.'.$user->activeProPlan().'.label')) }}</span> · {{ __('active until :date', ['date' => $user->pro_until->isoFormat('LL')]) }}</p>
                <flux:button size="sm" icon="building-storefront" :href="route('pro.edit')">{{ __('Edit your page') }}</flux:button>
            @else
                <p class="text-sm"><span class="font-semibold">{{ __('Hiring, renting or selling cars?') }}</span> {{ __('Recruiter, Landlord and Dealer packs from $29 a month.') }}</p>
                <flux:button size="sm" :href="route('billing.pro')">{{ __('See packs') }}</flux:button>
            @endif
        </div>

        {{-- Invite friends --}}
        <div data-reveal class="mt-4 rounded-2xl bg-brand-gradient p-5 text-white shadow-lg shadow-brand-red/20">
            <p class="font-display text-2xl">{{ __('Invite a friend, both get a free Featured week') }}</p>
            <p class="mt-1 text-sm text-white/85">{{ __('When someone joins with your link and their first ad goes live, you each get a Featured week.') }}</p>
            <div class="mt-3 rounded-xl bg-white p-2 text-zinc-900">
                <p class="mb-2 truncate px-1 text-sm font-medium">{{ $inviteUrl }}</p>
                <x-share :url="$inviteUrl" :title="__('Join me on FunAsia: rooms, jobs, businesses and events for our community')" compact />
            </div>
        </div>

        @if ($purchases->isEmpty())
            <div class="mt-8 rounded-3xl border border-dashed border-zinc-300 bg-white p-10 text-center text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">{{ __('Nothing bought yet. Posting is always free.') }}</div>
        @else
            <ul class="mt-8 divide-y divide-zinc-100 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-900 dark:border-zinc-800 dark:bg-zinc-950">
                @foreach ($purchases as $purchase)
                    <li class="flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $purchase->label() }} <span class="font-normal text-zinc-500">· {{ $purchase->subject_label }}</span></p>
                            <p class="text-xs text-zinc-500">
                                {{ $purchase->amount() }} · {{ $purchase->paid_at?->isoFormat('LL') ?? $purchase->created_at?->isoFormat('LL') }}
                                @if ($purchase->provider === 'test') · <span class="font-semibold text-amber-600">{{ __('test payment') }}</span>@endif
                            </p>
                        </div>
                        @if ($purchase->isPlan() && $purchase->status === 'paid')
                            @if ($purchase->canceled_at)
                                <span class="text-xs text-zinc-500">{{ __('Ends :date', ['date' => $purchase->renews_at?->isoFormat('LL')]) }}</span>
                            @else
                                <span class="text-xs text-zinc-500">{{ __('Renews :date', ['date' => $purchase->renews_at?->isoFormat('LL')]) }}</span>
                                <form method="POST" action="{{ route('billing.cancel', $purchase) }}" onsubmit="return confirm(@js(__('Stop this plan renewing?')))">
                                    @csrf
                                    <flux:button type="submit" size="sm" variant="ghost">{{ __('Cancel plan') }}</flux:button>
                                </form>
                            @endif
                        @else
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $purchase->status === 'paid',
                                'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $purchase->status !== 'paid'])>{{ __(ucfirst($purchase->status)) }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $purchases->links() }}</div>
        @endif
    </div>
</x-layouts::public>
