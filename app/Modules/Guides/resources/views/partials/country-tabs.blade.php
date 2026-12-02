{{-- United States | Canada switch, on a photo banner. Expects $country and $route. --}}
<nav class="inline-flex rounded-full bg-white/15 p-1 ring-1 ring-white/25 backdrop-blur" aria-label="{{ __('Country') }}">
    @foreach (['us' => __('United States'), 'ca' => __('Canada')] as $code => $label)
        <a href="{{ route($route, ['country' => $code]) }}" @if ($country === $code) aria-current="page" @endif
           @class(['fa-press rounded-full px-4 py-1.5 text-sm font-semibold transition',
               'bg-white text-brand-red shadow' => $country === $code,
               'text-white hover:bg-white/20' => $country !== $code])>{{ $label }}</a>
    @endforeach
</nav>
