{{-- Page hero for the guides. Expects $title and $lead; optional $tabsRoute (US | Canada switch). --}}
@php
    [$photo, $icon, $tone] = match (request()->route()?->getName()) {
        'guides.students', 'guides.campus' => ['page-students', 'academic-cap', 'blue'],
        'guides.travel' => ['page-travel', 'paper-airplane', 'cyan'],
        default => ['page-settle-in', 'map', 'violet'],
    };
@endphp
<x-page-hero :photo="$photo" :icon="$icon" :tone="$tone" :title="$title" :crumb="$title">
    {{ $lead }}
    @isset($tabsRoute)
        <x-slot:below>
            @include('guides::partials.country-tabs', ['route' => $tabsRoute])
        </x-slot:below>
    @endisset
</x-page-hero>
