{{-- Shown on the home page when a public holiday in the visitor's country is today or within 3 days. --}}
@inject('location', 'App\Modules\Geo\Contracts\VisitorLocation')
@php
    $country = strtolower($location->city()?->countryCode ?? '');
    $holiday = \App\Modules\Community\Models\Festival::query()
        ->where('starts_on', '<=', now()->addDays(3)->toDateString())
        ->when(in_array($country, ['us', 'ca'], true), fn ($q) => $q->inCountry($country))
        ->upcoming()
        ->first();
    $today = $holiday?->isOn() ?? false;
@endphp

@if ($holiday)
    <div class="mx-auto mt-6 max-w-6xl px-4 sm:px-6">
    <a href="{{ route('community.festivals') }}" data-reveal @if ($today) data-fireworks @endif
       class="group relative isolate flex items-center gap-4 overflow-hidden rounded-3xl bg-gradient-to-r from-amber-400 via-brand-red to-fuchsia-600 px-5 py-4 text-white shadow-xl shadow-brand-red/20 sm:px-6">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/20 backdrop-blur"><flux:icon.calendar-days class="size-6" /></span>
        <span class="min-w-0 flex-1">
            <span class="block font-display text-2xl leading-tight">{{ $today ? ($holiday->greeting ? __($holiday->greeting) : __($holiday->name)) : __(':name is coming', ['name' => __($holiday->name)]) }}</span>
            <span class="block truncate text-sm text-white/85">
                {{ $today ? __('Public holiday today') : $holiday->starts_on->isoFormat('dddd D MMMM') }} · {{ $holiday->countryLabels() }}
            </span>
        </span>
        <flux:icon.arrow-right class="shrink-0 transition group-hover:translate-x-1" />
    </a>
    </div>
@endif
