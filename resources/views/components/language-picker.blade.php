{{-- Language switcher. <x-language-picker /> = globe menu for the header; <x-language-picker inline /> = chips. --}}
@props(['inline' => false])
@php
    $locales = \App\Support\Locale::all();
    $current = app()->getLocale();
@endphp

@if ($inline)
    <form method="POST" action="{{ route('language') }}" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
        @csrf
        @foreach ($locales as $code => $locale)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if ($current === $code) aria-pressed="true" @endif
                    @class(['fa-press rounded-full border px-3 py-1 text-sm font-medium transition',
                        'border-brand-red bg-brand-red text-white shadow-md shadow-brand-red/25' => $current === $code,
                        'border-zinc-200 bg-white/80 text-zinc-700 hover:border-brand-red hover:text-brand-red dark:border-zinc-700 dark:bg-zinc-900/70 dark:text-zinc-200' => $current !== $code])>
                {{ $locale['native'] }}
            </button>
        @endforeach
    </form>
@else
    <div x-data="{ open: false }" class="relative" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
        <button type="button" x-on:click="open = ! open" :aria-expanded="open" aria-haspopup="true"
                class="fa-press inline-flex items-center gap-1 rounded-full px-2.5 py-1.5 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-brand-red dark:text-zinc-300 dark:hover:bg-zinc-800"
                title="{{ __('Language') }}">
            <flux:icon.language variant="mini" />
            <span lang="{{ $current }}" class="max-sm:sr-only xl:max-2xl:sr-only">{{ $locales[$current]['native'] ?? 'English' }}</span>
            <span class="sr-only">{{ __('Change language') }}</span>
        </button>
        <form method="POST" action="{{ route('language') }}" x-show="open" x-cloak x-transition.origin.top
              class="absolute end-0 z-50 mt-2 w-48 overflow-hidden rounded-2xl border border-zinc-200 bg-white py-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
            @csrf
            @foreach ($locales as $code => $locale)
                <button type="submit" name="locale" value="{{ $code }}" @if ($current === $code) aria-current="true" @endif
                        @class(['flex w-full items-center justify-between gap-3 px-4 py-2 text-start text-sm transition hover:bg-zinc-50 dark:hover:bg-zinc-800',
                            'font-semibold text-brand-red' => $current === $code])>
                    <span lang="{{ $code }}">{{ $locale['native'] }}</span>
                    <span class="text-xs text-zinc-400">{{ $locale['name'] }}</span>
                </button>
            @endforeach
        </form>
    </div>
@endif
