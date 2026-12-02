{{-- FunAsia mark: the logo's tall "A" in the brand gradient, with its rising firework dots. --}}
@php($gid = 'fa-grad-'.\Illuminate\Support\Str::random(6))
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" role="img" aria-label="{{ config('app.name') }}" {{ $attributes }}>
    <defs>
        <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#F4B136" />
            <stop offset="0.45" stop-color="#EE8030" />
            <stop offset="1" stop-color="#E31E24" />
        </linearGradient>
    </defs>
    <path fill="url(#{{ $gid }})" fill-rule="evenodd" d="M25.5 1.5 37 38.5h-8.2l-2.1-7.2h-9.4l-2 7.2H9.5L25.5 1.5Zm-3.4 13.2-3.6 12.8h7.3l-3.7-12.8Z" />
    <circle cx="4.5" cy="9" r="2.6" fill="#E31E24" />
    <circle cx="8.4" cy="14.6" r="2" fill="#E31E24" />
    <circle cx="11.4" cy="19.6" r="1.5" fill="#E31E24" />
</svg>
