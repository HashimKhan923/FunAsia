@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
@php
    use App\Modules\Taxonomy\Enums\AttributeType;

    $heading = $category
        ? __($category->name)
        : ($filters->q ? __('Results for “:q”', ['q' => $filters->q]) : __('All listings'));
    $pathFor = fn (string $scopeSlug, ?string $categoryPath = null) => $categoryPath
        ? route('listings.category', array_values([$scopeSlug, ...explode('/', $categoryPath)]))
        : route('listings.browse', $scopeSlug);
    $formAction = $pathFor($scope->slug, $category?->path);
    $isSelected = fn ($c) => $category && $c->id === $category->id;
    $km = $scope->usesKilometres();

    // Quick scope switches: near me, this hub, the whole country.
    $switches = array_filter([
        ['near-me', __('Near me')],
        $scope->metro ? [$scope->metro->slug, $scope->metro->name] : null,
        ['us', __('United States')],
        ['ca', __('Canada')],
    ]);

    // Banner photo and icon by section; otherwise the hub's own photo.
    $section = (string) ($parent?->path ?? $category?->path);
    [$photo, $look] = match (true) {
        str_starts_with((string) $category?->path, 'for-sale/vehicles') => ['page-cars', ['truck', 'rose']],
        $section === 'jobs' => ['page-jobs', ['briefcase', 'blue']],
        $section === 'housing' => ['page-housing', ['home-modern', 'emerald']],
        $section === 'for-sale' => ['page-for-sale', ['shopping-bag', 'orange']],
        $section === 'services' => ['page-services', ['wrench-screwdriver', 'violet']],
        $section === 'events' => ['page-events', ['calendar-days', 'rose']],
        default => [
            'hub-'.($scope->metro && in_array($scope->metro->slug, (array) config('funasia.photos.hubs'), true) ? $scope->metro->slug : config('funasia.photos.default')),
            ['squares-2x2', 'brand'],
        ],
    };
@endphp

<x-layouts::public :title="$heading.' – '.$scope->name">
    {{-- Header band --}}
    <x-page-hero :photo="$photo" :icon="$look[0]" :tone="$look[1]" :title="$heading">
        <x-slot:top>
            <nav aria-label="{{ __('Breadcrumb') }}">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a></li>
                    <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                    <li><a href="{{ $pathFor($scope->slug) }}" class="hover:text-white">{{ $scope->name }}</a></li>
                    @if ($parent)
                        <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                        <li><a href="{{ $pathFor($scope->slug, $parent->path) }}" class="hover:text-white">{{ __($parent->name) }}</a></li>
                    @endif
                    @if ($category)
                        <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                        <li aria-current="page" class="text-white">{{ __($category->name) }}</li>
                    @endif
                </ol>
            </nav>
        </x-slot:top>

        <span class="font-semibold text-white" data-count-to="{{ $listings->total() }}">{{ number_format($listings->total()) }}</span>
        {{ trans_choice('listing|listings', $listings->total()) }} ·
        {{ $scope->name }}@if ($scope->type === 'nearby'), {{ __('within :radius', ['radius' => $scope->radiusLabel()]) }}@endif

        <x-slot:actions>
            {{-- Saved search with daily email: "job alerts", "room alerts"… --}}
            @php
                $alertLabel = str_starts_with((string) $category?->path, 'jobs') ? __('Get job alerts') : __('Get alerts');
                $glass = 'fa-press inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-brand-red';
            @endphp
            @auth
                <form method="POST" action="{{ route('alerts.store') }}">
                    @csrf
                    <input type="hidden" name="scope" value="{{ $scope->slug }}">
                    @if ($category)<input type="hidden" name="category" value="{{ $category->path }}">@endif
                    @foreach (request()->query() as $key => $value)
                        @if (is_string($value) && ! in_array($key, ['page', 'sort'], true))
                            <input type="hidden" name="params[{{ $key }}]" value="{{ $value }}">
                        @endif
                    @endforeach
                    <button type="submit" class="{{ $glass }}"><flux:icon.bell-alert variant="mini" /> {{ $alertLabel }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="{{ $glass }}"><flux:icon.bell-alert variant="mini" /> {{ $alertLabel }}</a>
            @endauth
            <a href="{{ route('listings.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold shadow-lg shadow-brand-red/30 transition hover:bg-brand-red-dark max-md:hidden"><flux:icon.plus variant="mini" /> {{ __('Post an ad') }}</a>
        </x-slot:actions>

        <x-slot:below>
            @if (session('status'))
                <p class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-sm font-medium text-emerald-800">
                    <flux:icon.check-circle variant="micro" /> {{ session('status') }} <a href="{{ route('alerts.index') }}" class="underline">{{ __('Manage') }}</a>
                </p>
            @endif

            <div class="flex flex-wrap items-center gap-2 text-sm">
                @foreach ($switches as [$slug, $label])
                    <a href="{{ $pathFor($slug, $category?->path) }}" @if ($slug === $scope->slug) aria-current="page" @endif
                       class="fa-press inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-medium transition {{ $slug === $scope->slug ? 'bg-white text-zinc-900 shadow' : 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-brand-red' }}">
                        @if ($slug === 'near-me') <flux:icon.map-pin variant="micro" /> @endif
                        {{ $label }}
                    </a>
                @endforeach
                <button type="button" x-on:click="$dispatch('open-location')" class="ms-1 font-semibold text-brand-saffron hover:underline">{{ __('Change location') }}</button>
            </div>

            @if ($subcategories !== [])
                <ul class="mt-4 flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('Categories') }}">
                    @foreach ($subcategories as $sub)
                        <li class="shrink-0">
                            <a href="{{ $pathFor($scope->slug, $sub->path) }}" @if ($isSelected($sub)) aria-current="page" @endif
                               class="fa-press inline-flex rounded-full px-3.5 py-1.5 text-sm font-medium transition {{ $isSelected($sub) ? 'bg-brand-red text-white shadow-md shadow-brand-red/25' : 'bg-white/90 text-zinc-800 hover:bg-white hover:text-brand-red' }}">
                                {{ __($sub->name) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-slot:below>
    </x-page-hero>

    <div class="mx-auto mt-6 grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[17rem_1fr]">
        {{-- Filters --}}
        <aside class="lg:sticky lg:top-32 lg:self-start">
            <details id="filters" class="group rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950" @if ($filters->isFiltered()) open @endif>
                <summary class="flex cursor-pointer items-center justify-between p-4 font-semibold">
                    <span class="inline-flex items-center gap-2"><flux:icon.adjustments-horizontal variant="mini" /> {{ __('Filters') }}</span>
                    <flux:icon.chevron-down class="size-4 transition group-open:rotate-180 lg:hidden" />
                </summary>

                <form method="GET" action="{{ $formAction }}" class="space-y-4 border-t border-zinc-200 p-4 dark:border-zinc-800">
                    <flux:input name="q" :label="__('Keywords')" :value="$filters->q" icon="magnifying-glass" />

                    @if ($cities !== [])
                        <flux:select name="city" :label="__('City')">
                            <option value="">{{ __('All of :area', ['area' => $scope->name]) }}</option>
                            @foreach ($cities as $cityOption)
                                <option value="{{ $cityOption->id }}" @selected($filters->cityId === $cityOption->id)>{{ $cityOption->name }}</option>
                            @endforeach
                        </flux:select>
                    @endif

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium">{{ __('Price (:currency)', ['currency' => $scope->countryCode === 'CA' ? 'CAD' : 'USD']) }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input name="min_price" type="number" min="0" inputmode="numeric" :placeholder="__('Min')" :value="$filters->minPrice" :aria-label="__('Minimum price')" />
                            <flux:input name="max_price" type="number" min="0" inputmode="numeric" :placeholder="__('Max')" :value="$filters->maxPrice" :aria-label="__('Maximum price')" />
                        </div>
                    </fieldset>

                    @foreach ($attributes as $attribute)
                        @if ($attribute->type === AttributeType::Select)
                            <flux:select :name="$attribute->key" :label="__($attribute->label)">
                                <option value="">{{ __('Any') }}</option>
                                @foreach ($attribute->options as $option)
                                    <option value="{{ $option['value'] }}" @selected(($filters->details[$attribute->key] ?? null) === $option['value'])>{{ __($option['label']) }}</option>
                                @endforeach
                            </flux:select>
                        @elseif ($attribute->type === AttributeType::Boolean)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="{{ $attribute->key }}" value="1" @checked($filters->details[$attribute->key] ?? false) class="size-4 rounded border-zinc-300 accent-brand-red">
                                {{ __($attribute->label) }}
                            </label>
                        @endif
                    @endforeach

                    <flux:select name="sort" :label="__('Sort by')">
                        <option value="newest" @selected($filters->sort === 'newest')>{{ __('Newest first') }}</option>
                        @if ($scope->type === 'nearby')
                            <option value="nearest" @selected($filters->sort === 'nearest')>{{ __('Nearest first') }}</option>
                        @endif
                        <option value="price_asc" @selected($filters->sort === 'price_asc')>{{ __('Price: low to high') }}</option>
                        <option value="price_desc" @selected($filters->sort === 'price_desc')>{{ __('Price: high to low') }}</option>
                    </flux:select>

                    <div class="flex gap-2">
                        <flux:button type="submit" variant="primary" class="flex-1">{{ __('Apply') }}</flux:button>
                        @if ($filters->isFiltered())
                            <flux:button :href="$formAction" variant="ghost">{{ __('Clear') }}</flux:button>
                        @endif
                    </div>
                </form>
            </details>
            {{-- Filters start open beside the results on wide screens, collapsed on phones. --}}
            <script>if (window.matchMedia('(min-width: 1024px)').matches) document.getElementById('filters').open = true;</script>
        </aside>

        {{-- Results --}}
        <section aria-label="{{ __('Listings') }}">
            <x-sponsors::slot name="browse_inline" class="mb-4" />
            @if ($listings->isNotEmpty())
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($listings as $listing)
                        <div data-reveal>@include('listings::partials.card', ['km' => $km])</div>
                    @endforeach
                </div>
                <div class="mt-8">{{ $listings->links() }}</div>
            @else
                <div data-reveal class="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-950">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-red/10 text-brand-red"><flux:icon.magnifying-glass class="size-7" /></span>
                    <p class="text-lg font-semibold">
                        {{ $filters->isFiltered() ? __('Nothing matches those filters here') : __('Nothing here yet in :area', ['area' => $scope->name]) }}
                    </p>
                    <p class="max-w-md text-sm text-zinc-500 dark:text-zinc-400">
                        {{ $closest && $closest->isNotEmpty() ? __('Here are the closest matches instead.') : __('Be the first to post here. It is free and takes a minute.') }}
                    </p>
                    <flux:button variant="primary" icon="plus" :href="route('listings.create')" class="mt-1">{{ __('Post an ad') }}</flux:button>
                </div>

                @if ($closest && $closest->isNotEmpty())
                    <h2 data-reveal class="font-display mt-10 text-2xl">{{ __('Closest to :area', ['area' => $scope->city?->label() ?? $scope->name]) }}</h2>
                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($closest as $listing)
                            <div data-reveal>@include('listings::partials.card', ['km' => $km])</div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-layouts::public>
