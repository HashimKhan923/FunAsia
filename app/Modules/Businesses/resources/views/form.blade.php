@php
    use App\Modules\Businesses\Enums\BusinessCategory;
    use App\Modules\Businesses\Support\Languages;

    $editing = $business->exists;
    $startCity = $editing ? app(\App\Modules\Geo\Contracts\GeoDirectory::class)->city($business->city_id) : app(\App\Modules\Geo\Contracts\VisitorLocation::class)->city();
    $cityId = old('city_id', $startCity?->id);
    $cityLabel = $startCity?->label() ?? '';
    $category = old('category', $business->category?->value);
    $chosenLanguages = old('languages', $business->languages ?? []);
@endphp

<x-layouts::public :title="$editing ? __('Edit :name', ['name' => $business->name]) : __('Add your business')">
    <x-page-hero compact icon="building-storefront" tone="teal" :title="$editing ? __('Edit details') : __('Add your business')">
        {{ __('Free for every business and association. Takes two minutes.') }}
    </x-page-hero>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">

        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">{{ __('Please fix the highlighted fields.') }}</div>
        @endif

        <form method="POST" action="{{ $editing ? route('businesses.update', $business) : route('businesses.store') }}" class="mt-8 space-y-5"
              x-data="{ category: @js($category), cityId: @js($cityId), cityLabel: @js($cityLabel), q: '', results: [], picking: @js(! $cityId),
                        async search() { if (this.q.trim().length < 2) { this.results = []; return; }
                            const r = await fetch(@js(route('location.search')) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } });
                            this.results = r.ok ? await r.json() : []; },
                        pick(c) { this.cityId = c.id; this.cityLabel = c.label; this.picking = false; this.results = []; this.q = ''; } }">
            @csrf
            @if ($editing) @method('PUT') @endif

            <flux:input name="name" :label="__('Name')" :value="old('name', $business->name)" required maxlength="160" />

            <flux:select name="category" :label="__('Type')" x-model="category" required>
                <option value="">{{ __('Choose…') }}</option>
                @foreach (BusinessCategory::cases() as $option)
                    <option value="{{ $option->value }}" @selected($category === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </flux:select>


            {{-- City --}}
            <div class="relative">
                <p class="mb-2 text-sm font-medium">{{ __('City') }}</p>
                <input type="hidden" name="city_id" :value="cityId">
                <div x-show="! picking" class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                    <span class="inline-flex items-center gap-1.5"><flux:icon.map-pin variant="micro" class="text-brand-red" /> <span x-text="cityLabel"></span></span>
                    <button type="button" class="text-sm font-medium text-brand-red hover:underline" x-on:click="picking = true; $nextTick(() => $refs.city.focus())">{{ __('Change') }}</button>
                </div>
                <div x-show="picking" x-cloak>
                    <input x-ref="city" x-model="q" x-on:input.debounce.250ms="search()" autocomplete="off" aria-label="{{ __('Search for your city') }}"
                           placeholder="{{ __('Type your city, e.g. Brampton or Plano, TX') }}"
                           class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs focus:border-brand-red focus:ring-brand-red dark:border-zinc-700 dark:bg-zinc-900">
                    <ul x-show="results.length" class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-900" role="listbox">
                        <template x-for="c in results" :key="c.id">
                            <li><button type="button" role="option" x-on:click="pick(c)" class="flex w-full justify-between px-3 py-2 text-start text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                <span x-text="c.label"></span><span class="text-xs text-zinc-400" x-text="c.country === 'CA' ? @js(__('Canada')) : @js(__('USA'))"></span>
                            </button></li>
                        </template>
                    </ul>
                </div>
                @error('city_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <flux:input name="address" :label="__('Street address')" :value="old('address', $business->address)" maxlength="300" />
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input name="phone" type="tel" :label="__('Phone')" :value="old('phone', $business->phone)" maxlength="30" />
                <flux:input name="website" type="url" :label="__('Website')" :value="old('website', $business->website)" placeholder="https://" maxlength="300" />
            </div>
            <flux:input name="hours" :label="__('Opening hours')" :value="old('hours', $business->hours)" :placeholder="__('E.g. Mon–Sat 10am–9pm, Sun closed')" maxlength="300" />
            <flux:textarea name="description" :label="__('About')" rows="4" maxlength="3000">{{ old('description', $business->description) }}</flux:textarea>

            @if ($editing && $business->activePlan() !== 'free')
                <flux:input name="offer" :label="__('Special offer')" :value="old('offer', $business->offer)" maxlength="160" icon="tag"
                            :placeholder="__('E.g. 10% off family platters on Fridays')" :description="__('Shown on your listing while your Pro or Premium plan is active.')" />
            @endif

            <fieldset>
                <legend class="mb-2 text-sm font-medium">{{ __('Languages spoken') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (Languages::ALL as $value => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="languages[]" value="{{ $value }}" @checked(in_array($value, $chosenLanguages, true)) class="peer sr-only">
                            <span class="inline-block rounded-full border border-zinc-200 px-3 py-1 text-sm transition peer-checked:border-transparent peer-checked:bg-brand-red peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-red dark:border-zinc-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex gap-3 pt-2">
                <flux:button type="submit" variant="primary">{{ $editing ? __('Save') : __('Add business') }}</flux:button>
                <flux:button :href="$editing ? $business->url() : route('businesses.index')" variant="ghost">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    </div>
</x-layouts::public>
