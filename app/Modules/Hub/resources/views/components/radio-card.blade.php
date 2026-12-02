{{-- Homepage panel: FunAsia radio, a photo card with a big play button. <x-hub::radio-card /> --}}
@php($onAir = app(\App\Modules\Hub\Services\Radio::class)->stations() !== [])
<a href="{{ route('hub.radio') }}" {{ $attributes->merge(['class' => 'fa-card group relative isolate flex min-h-64 flex-col justify-between overflow-hidden rounded-2xl bg-zinc-950 p-5 text-white shadow-lg']) }}>
    <img src="{{ asset('images/photos/card-radio.webp') }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover opacity-70 transition duration-700 group-hover:scale-105">
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-indigo-950/90 via-indigo-900/60 to-fuchsia-900/40"></div>

    <p class="flex items-center gap-2 font-semibold">
        <flux:icon.radio variant="mini" /> {{ $onAir ? __('Live radio') : __('Radio') }}
        @if ($onAir)
            <span class="inline-flex items-center gap-1 rounded bg-brand-red px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide"><span class="fa-live-dot size-1.5 rounded-full bg-white"></span>{{ __('Live') }}</span>
        @else
            <span class="rounded bg-white/20 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">{{ __('Coming soon') }}</span>
        @endif
    </p>

    <div class="flex items-center gap-4">
        <span class="flex size-16 shrink-0 items-center justify-center rounded-full border-2 border-white/80 bg-white/10 backdrop-blur transition group-hover:scale-110 group-hover:bg-white group-hover:text-indigo-700">
            <flux:icon.play class="ms-1 size-8" />
        </span>
        <div>
            <p class="font-display text-2xl leading-tight">{{ config('app.name') }} {{ __('Radio') }}</p>
            <p class="text-sm text-white/80">{{ $onAir ? __('Our own stations, live') : __('Our own stations are coming soon') }}</p>
        </div>
    </div>

    {{-- An equaliser that dances while you hover --}}
    <div class="flex h-6 items-end gap-1" aria-hidden="true">
        @foreach ([40, 70, 55, 90, 35, 65, 80, 45, 60, 30, 75, 50, 85, 40, 65, 55] as $h)
            <span class="w-1.5 rounded-full bg-white/60 transition-all duration-300 group-hover:bg-brand-saffron" style="height: {{ $h }}%; animation: fa-eq {{ 0.6 + ($loop->index % 5) / 10 }}s ease-in-out {{ $loop->index / 20 }}s infinite alternate"></span>
        @endforeach
    </div>
</a>
