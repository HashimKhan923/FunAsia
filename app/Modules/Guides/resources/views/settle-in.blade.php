@php
    $help = [
        ['legal', 'scale', __('Immigration lawyers')],
        ['health', 'heart', __('Doctors & clinics')],
        ['tax', 'calculator', __('Tax preparers')],
        ['real_estate', 'home-modern', __('Real estate agents')],
    ];
@endphp

<x-layouts::public :title="__('Settle in')">
    @include('guides::partials.hero', [
        'title' => __('Settle in'),
        'lead' => __('Just arrived? Your first weeks, step by step, with people who speak your language.'),
        'tabsRoute' => 'guides.settle-in',
    ])

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @include('guides::partials.steps')

        {{-- Help in your language --}}
        <section data-reveal class="mt-12 rounded-3xl bg-brand-gradient p-6 text-white shadow-xl shadow-brand-red/20 sm:p-8"
                 x-data="{ language: 'spanish' }">
            <h2 class="font-display text-3xl">{{ __('Get help in your language') }}</h2>
            <p class="mt-1 text-white/85">{{ __('Professionals near you who speak your language.') }}</p>
            <label class="mt-4 inline-flex items-center gap-2 text-sm font-medium">
                {{ __('I speak') }}
                <select x-model="language" class="rounded-lg border-0 bg-white/95 py-1.5 text-sm text-zinc-900">
                    @foreach ($languages as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($help as [$category, $icon, $label])
                    <a :href="@js(route('businesses.index', ['category' => $category])) + '&language=' + language"
                       class="fa-press flex items-center gap-2 rounded-2xl bg-white/15 p-4 font-semibold backdrop-blur transition hover:bg-white/25">
                        <flux:icon :icon="$icon" class="size-5 shrink-0" /> {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('ask.index', ['topic' => 'immigration']) }}" data-reveal class="fa-card rounded-2xl border border-zinc-200 bg-white p-5 transition hover:border-brand-red/30 dark:border-zinc-800 dark:bg-zinc-950">
                <flux:icon.chat-bubble-left-right class="text-brand-red" />
                <p class="mt-2 font-semibold">{{ __('Ask people who did it') }}</p>
                <p class="text-sm text-zinc-500">{{ __('Questions about visas, PR and paperwork.') }}</p>
            </a>
            <a href="{{ route('listings.category', ['metro' => 'near-me', 'root' => 'housing']) }}" data-reveal class="fa-card rounded-2xl border border-zinc-200 bg-white p-5 transition hover:border-brand-red/30 dark:border-zinc-800 dark:bg-zinc-950">
                <flux:icon.home-modern class="text-brand-red" />
                <p class="mt-2 font-semibold">{{ __('Find a room or home') }}</p>
                <p class="text-sm text-zinc-500">{{ __('Rooms and rentals posted by the community.') }}</p>
            </a>
            <a href="{{ route('listings.category', ['metro' => 'near-me', 'root' => 'jobs']) }}" data-reveal class="fa-card rounded-2xl border border-zinc-200 bg-white p-5 transition hover:border-brand-red/30 dark:border-zinc-800 dark:bg-zinc-950">
                <flux:icon.briefcase class="text-brand-red" />
                <p class="mt-2 font-semibold">{{ __('Find work') }}</p>
                <p class="text-sm text-zinc-500">{{ __('Full-time, part-time and shift jobs near you.') }}</p>
            </a>
        </div>

        <p class="mt-8 text-xs text-zinc-500">{{ __('General information, not legal advice. Rules change: always check the official site linked in each step.') }}</p>
    </div>
</x-layouts::public>
