<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{-- Share cards (WhatsApp, Facebook, iMessage…). Pages pass :description and :image to the layout. --}}
@php
    $shareTitle = filled($title ?? null) ? $title : config('app.name');
    $shareDescription = \Illuminate\Support\Str::limit(strip_tags((string) ($description ?? __('Jobs, rooms, things for sale, events, local businesses and news across the US and Canada.'))), 200);
    $shareImage = filled($image ?? null) ? url($image) : url('/icons/icon-512.png');
@endphp
<meta name="description" content="{{ $shareDescription }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $shareImage }}">
<meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
<meta name="twitter:card" content="{{ filled($image ?? null) ? 'summary_large_image' : 'summary' }}">
<link rel="canonical" href="{{ url()->current() }}">

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

<meta name="theme-color" content="#E31E24">
<link rel="manifest" href="/manifest.webmanifest">

{{-- Light is the default look. Set once per browser, so a later choice of Dark or System in Settings sticks. --}}
<script>
    try {
        if (! localStorage.getItem('fa.theme-default-set')) {
            if (! localStorage.getItem('flux.appearance')) localStorage.setItem('flux.appearance', 'light');
            localStorage.setItem('fa.theme-default-set', '1');
        }
    } catch (e) {}
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
