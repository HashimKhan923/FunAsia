<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-linear-to-b dark:from-zinc-950 dark:to-zinc-900 dark:text-zinc-100">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-2">
                <a href="{{ route('home') }}" class="mb-2 flex flex-col items-center gap-2" wire:navigate>
                    <img src="{{ asset('images/funasia-logo.png') }}" alt="{{ config('app.name', 'FunAsia') }}" width="200" height="88" class="h-auto w-[200px]">
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Bringing The Community Together') }}</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
