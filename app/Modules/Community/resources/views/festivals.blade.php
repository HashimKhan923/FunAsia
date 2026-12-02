@php
    use App\Modules\Community\Models\Festival;

    $chip = 'fa-press shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition';
    $on = 'bg-brand-red text-white shadow-md shadow-brand-red/25';
    $off = 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red';
@endphp

<x-layouts::public :title="__('Public holidays')">
    <x-page-hero photo="page-festivals" icon="calendar-days" tone="amber" :title="__('Public holidays')" :crumb="__('Holidays')">
        {{ __('National public holidays in the United States and Canada: plan your long weekends.') }}
        <x-slot:below>
            <x-sponsors::slot name="festivals" style="presented" class="mb-4 !text-white/80 [&_a]:!text-white" />
            <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="{{ __('Country') }}">
                <a href="{{ route('community.festivals') }}" @class([$chip, $filter === null ? $on : $off])>{{ __('Both countries') }}</a>
                @foreach (Festival::COUNTRIES as $code => $label)
                    <a href="{{ route('community.festivals', ['country' => $code]) }}" @class([$chip, $filter === $code ? $on : $off])>{{ __($label) }}</a>
                @endforeach
            </nav>
        </x-slot:below>
    </x-page-hero>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        @forelse ($months as $month => $holidays)
            <h2 class="mb-3 mt-8 font-display text-2xl first:mt-0">{{ \Carbon\Carbon::parse($month.'-01')->isoFormat('MMMM YYYY') }}</h2>
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($holidays as $holiday)
                    <li data-reveal @class(['rounded-2xl border bg-white p-4 dark:bg-zinc-950',
                        'border-brand-red/40 shadow-lg shadow-brand-red/10' => $holiday->isOn(),
                        'border-zinc-200 dark:border-zinc-800' => ! $holiday->isOn()])>
                        <div class="flex items-start gap-3">
                            <div class="grid w-14 shrink-0 place-items-center rounded-xl bg-brand-gradient py-1.5 text-white">
                                <span class="text-[0.65rem] font-semibold uppercase">{{ $holiday->starts_on->isoFormat('MMM') }}</span>
                                <span class="font-display text-xl leading-none">{{ $holiday->starts_on->format('j') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold">{{ __($holiday->name) }}</p>
                                <p class="text-xs text-zinc-500">
                                    {{ $holiday->starts_on->isoFormat('dddd D MMMM') }}@if ($holiday->ends_on) – {{ $holiday->ends_on->isoFormat('ddd D MMM') }}@endif
                                    · {{ trans_choice('in :count day|in :count days', (int) now()->startOfDay()->diffInDays($holiday->starts_on)) }}
                                </p>
                                <p class="mt-2 text-xs font-medium text-brand-red">{{ $holiday->countryLabels() }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @empty
            <p class="text-zinc-500">{{ __('No holidays listed yet.') }}</p>
        @endforelse

        <p class="mt-10 text-xs text-zinc-500">{{ __('National holidays only; provinces and states add their own. Holiday data: Nager.Date.') }}</p>
    </div>
</x-layouts::public>
