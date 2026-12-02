@php
    use App\Modules\Businesses\Enums\BusinessCategory;
    use App\Modules\Businesses\Support\Languages;

    $active = $filters['category'] ?? null;
    $km = $city?->usesKilometres() ?? false;
    $chipBase = 'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-medium transition';
    $chipOn = 'border-transparent bg-brand-red text-white shadow-md shadow-brand-red/20';
    $chipOff = 'border-zinc-200 bg-white hover:border-brand-red/40 hover:text-brand-red dark:border-zinc-700 dark:bg-zinc-900';
@endphp

<x-layouts::public :title="__('Local directory')">
    <x-page-hero photo="page-directory" icon="building-storefront" tone="teal" :title="__('Local directory')" :crumb="__('Directory')">
        @if ($city)
            {{ __('Restaurants, shops and services within :radius of :place.', ['radius' => $km ? round($radius * 1.609).' km' : $radius.' mi', 'place' => $city->label()]) }}
            <button type="button" x-on:click="$dispatch('open-location')" class="font-semibold text-brand-saffron hover:underline">{{ __('Change') }}</button>
        @else
            {{ __('Restaurants, shops and services across the US and Canada.') }}
            <button type="button" x-on:click="$dispatch('open-location')" class="font-semibold text-brand-saffron hover:underline">{{ __('Show what is near me') }}</button>
        @endif
        <x-slot:actions>
            <a href="{{ route('quotes.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white hover:text-teal-700"><flux:icon.chat-bubble-left-right variant="mini" /> {{ __('Request quotes') }}</a>
            <a href="{{ route('businesses.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold shadow-lg shadow-brand-red/30 transition hover:bg-brand-red-dark"><flux:icon.plus variant="mini" /> {{ __('Add your business') }}</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
        {{-- Category chips --}}
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="{{ __('Categories') }}">
            <a href="{{ route('businesses.index', array_filter([...$filters, 'category' => null])) }}" @class([$chipBase, $active === null ? $chipOn : $chipOff])>{{ __('All') }}</a>
            @foreach (BusinessCategory::cases() as $category)
                <a href="{{ route('businesses.index', array_filter([...$filters, 'category' => $category->value])) }}" @class([$chipBase, $active === $category->value ? $chipOn : $chipOff])>
                    <flux:icon :name="$category->icon()" variant="micro" /> {{ $category->label() }}
                </a>
            @endforeach
        </nav>

        {{-- Search + filters --}}
        <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 rounded-2xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
            @if ($active)<input type="hidden" name="category" value="{{ $active }}">@endif
            <div class="min-w-48 flex-1">
                <flux:input name="q" :value="$filters['q'] ?? ''" icon="magnifying-glass" :placeholder="__('Search by name, e.g. pizza or tax')" :aria-label="__('Search')" />
            </div>
            <flux:select name="language" :aria-label="__('Language spoken')" class="max-w-48">
                <option value="">{{ __('Any language') }}</option>
                @foreach (Languages::ALL as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['language'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </flux:select>
            <label class="inline-flex items-center gap-2 py-2 text-sm">
                <input type="checkbox" name="verified" value="1" @checked($filters['verified'] ?? false) class="rounded border-zinc-300 text-brand-red focus:ring-brand-red">
                {{ __('Verified only') }}
            </label>
            <flux:button type="submit">{{ __('Search') }}</flux:button>
        </form>

        @if ($businesses->isEmpty())
            <div class="mt-8 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.building-storefront class="size-8 text-brand-red" />
                <p class="font-semibold">{{ __('Nothing listed here yet') }}</p>
                <p class="max-w-md text-sm text-zinc-500">{{ __('Know a place your community loves? Owners can add their business for free, and anyone can suggest one.') }}</p>
                <flux:button variant="primary" :href="route('businesses.create')">{{ __('Add a business') }}</flux:button>
            </div>
        @else
            <ul class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($businesses as $business)
                    <li data-reveal class="min-w-0">
                        <a href="{{ $business->url() }}" data-tilt class="group flex h-full flex-col rounded-2xl border border-zinc-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-brand-red/30 hover:shadow-xl hover:shadow-brand-red/5 dark:border-zinc-800 dark:bg-zinc-950">
                            <div class="flex items-start gap-3">
                                <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $business->category->gradient() }} text-white shadow-md transition group-hover:scale-110 group-hover:rotate-3">
                                    <flux:icon :name="$business->category->icon()" class="size-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1.5 font-semibold group-hover:text-brand-red">
                                        <span class="truncate">{{ $business->name }}</span>
                                        @if ($business->isVerified())
                                            <flux:icon.check-badge variant="mini" class="shrink-0 text-sky-500" aria-label="{{ __('Verified') }}" />
                                        @endif
                                        @if ($business->isPremium())
                                            <span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-amber-800">{{ __('Featured') }}</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-zinc-500">{{ $business->typeLabel() }}</p>
                                </div>
                            </div>
                            @if ($business->activeOffer())
                                <p class="mt-3 inline-flex items-center gap-1 self-start rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-200"><flux:icon.tag variant="micro" /> {{ $business->activeOffer() }}</p>
                            @endif
                            @if ($business->description)
                                <p class="mt-3 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $business->description }}</p>
                            @endif
                            <div class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-4 text-xs text-zinc-500">
                                @if ($business->address)
                                    <span class="inline-flex min-w-0 items-center gap-1"><flux:icon.map-pin variant="micro" /> <span class="truncate">{{ $business->address }}</span></span>
                                @endif
                                @isset($business->distance_miles)
                                    <span class="tabular-nums">{{ $km ? round($business->distance_miles * 1.609, 1).' km' : round($business->distance_miles, 1).' mi' }}</span>
                                @endisset
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8">{{ $businesses->links() }}</div>
        @endif

        <p class="mt-10 text-xs text-zinc-500">
            {{ __('Some places come from OpenStreetMap.') }}
            <a href="https://www.openstreetmap.org/copyright" class="underline" rel="noopener" target="_blank">© OpenStreetMap contributors</a>, ODbL.
        </p>
    </div>
</x-layouts::public>
