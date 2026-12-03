{{-- Any element that plays a station: <x-hub::listen class="…">Listen live</x-hub::listen>. Without :station it plays the first one. --}}
@props(['station' => null, 'ad' => null])
@php
    $station ??= app(\App\Modules\Hub\Services\Radio::class)->stations()[0] ?? null;
    $ad ??= $station ? app(\App\Modules\Radio\Contracts\Stations::class)->adForPlayer() : null;
@endphp
@if ($station)
    <button type="button" x-data x-on:click="$dispatch('radio-play', {{ \Illuminate\Support\Js::from(['id' => $station['id'], 'name' => $station['name'], 'stream' => $station['stream'], 'logo' => $station['logo'], 'ad' => $ad]) }})"
            {{ $attributes->merge(['aria-label' => __('Listen live to :name', ['name' => $station['name']])]) }}>{{ $slot }}</button>
@endif
