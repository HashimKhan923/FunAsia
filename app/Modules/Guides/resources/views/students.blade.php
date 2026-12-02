<x-layouts::public :title="__('Students')">
    @include('guides::partials.hero', [
        'title' => __('Students'),
        'lead' => __('Rooms, part-time jobs, food and events around your campus.'),
        'tabsRoute' => 'guides.students',
    ])

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <x-sponsors::slot name="students" class="mb-8" />

        <section aria-labelledby="campus-heading" x-data="{ q: '' }">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="campus-heading" class="font-display text-3xl">{{ __('Pick your campus') }}</h2>
                <input x-model="q" type="search" placeholder="{{ __('Search campuses') }}" aria-label="{{ __('Search campuses') }}"
                       class="w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm sm:w-64 dark:border-zinc-700 dark:bg-zinc-900">
            </div>
            @foreach ([$country === 'ca' ? 'CA' : 'US', $country === 'ca' ? 'US' : 'CA'] as $code)
                <h3 class="mt-6 text-sm font-semibold uppercase tracking-wide text-zinc-500">{{ $code === 'CA' ? __('Canada') : __('United States') }}</h3>
                <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($campuses[$code] ?? [] as $slug => $campus)
                        <li x-show="! q || @js(mb_strtolower($campus['name'].' '.$campus['city'])).includes(q.toLowerCase())">
                            <a href="{{ route('guides.campus', $slug) }}" class="fa-press flex items-center gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3 transition hover:border-brand-red/40 hover:text-brand-red dark:border-zinc-800 dark:bg-zinc-950">
                                <flux:icon.academic-cap class="shrink-0 text-brand-red" />
                                <span class="min-w-0"><span class="block truncate font-medium">{{ $campus['name'] }}</span><span class="block text-xs text-zinc-500">{{ $campus['city'] }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>

        <h2 class="mb-4 mt-12 font-display text-3xl">{{ $country === 'ca' ? __('Studying in Canada') : __('Studying in the US') }}</h2>
        @include('guides::partials.steps')
        <p class="mt-8 text-xs text-zinc-500">{{ __('General information, not legal advice. Rules change: always check the official site linked in each step.') }}</p>
    </div>
</x-layouts::public>
