{{-- "Next holiday" card for the home page Today strip. <x-community::next-holiday :country="'US'" /> --}}
@props(['country' => null])
@php
    $code = strtolower((string) $country);
    $holiday = \App\Modules\Community\Models\Festival::query()
        ->when(in_array($code, ['us', 'ca'], true), fn ($q) => $q->inCountry($code))
        ->upcoming()
        ->first();
    $days = $holiday ? (int) now()->startOfDay()->diffInDays($holiday->starts_on) : null;
@endphp

<a href="{{ route('community.festivals') }}" {{ $attributes->merge(['class' => 'fa-card block rounded-2xl bg-brand-saffron p-5 text-zinc-900']) }}>
    <p class="text-sm font-medium text-zinc-900/75">{{ __('Next holiday') }}</p>
    @if ($holiday)
        <p class="font-display mt-1 text-3xl leading-tight">{{ __($holiday->name) }}</p>
        <p class="mt-1 text-sm">{{ $holiday->starts_on->isoFormat('ddd D MMM') }} · {{ $days === 0 ? __('Today') : trans_choice('in :count day|in :count days', $days) }}</p>
    @else
        <p class="mt-2 text-sm">{{ __('See the holiday calendar') }}</p>
    @endif
</a>
