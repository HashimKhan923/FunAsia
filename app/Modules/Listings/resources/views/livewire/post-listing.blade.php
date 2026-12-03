@php
    use App\Modules\Taxonomy\Enums\AttributeType;

    $optional = fn (bool $required) => $required ? '' : ' ('.__('optional').')';
@endphp

<div class="mx-auto w-full max-w-3xl">
    <flux:heading size="xl" level="1">{{ $listingId ? __('Edit your ad') : __('Post an ad') }}</flux:heading>
    <flux:text class="mt-1">{{ $listingId ? __('After you save, our team checks the changes before they go live.') : __('Free for individuals. It takes about a minute.') }}</flux:text>

    {{-- Progress --}}
    <nav aria-label="{{ __('Progress') }}" class="mt-6">
        <ol class="grid grid-cols-3 gap-2 text-sm">
            @foreach (\App\Modules\Listings\Livewire\PostListing::STEPS as $number => $name)
                <li>
                    <button type="button" wire:click="goTo({{ $number }})" @disabled($number >= $step)
                            @if ($number === $step) aria-current="step" @endif
                            class="w-full text-start disabled:cursor-default">
                        <span class="block h-1.5 rounded-full {{ $number <= $step ? 'bg-brand-red' : 'bg-zinc-200 dark:bg-zinc-700' }}"></span>
                        <span class="mt-2 block {{ $number === $step ? 'font-semibold text-zinc-900 dark:text-white' : 'text-zinc-500 dark:text-zinc-400' }}">
                            {{ $number }}. {{ __($name) }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="mt-6 rounded-[var(--radius-card)] border border-zinc-200 bg-white p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-950">
        {{-- Step 1: photos --}}
        @if ($step === 1)
            <flux:heading size="lg" level="2">{{ __('Add photos') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Ads with clear photos get more replies. Up to :count photos; location data is removed from every photo.', ['count' => config('funasia.listings.photos.max_count')]) }}
            </flux:text>

            @if ($this->currentPhotos->isNotEmpty())
                <ul class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
                    @foreach ($this->currentPhotos as $saved)
                        <li class="relative" wire:key="saved-{{ $saved->id }}">
                            <img src="{{ $saved->thumbUrl() }}" alt="" class="aspect-square w-full rounded-md object-cover">
                            <button type="button" wire:click="removeCurrentPhoto({{ $saved->id }})" class="absolute end-1 top-1 rounded-full bg-black/70 p-1 text-white hover:bg-black" aria-label="{{ __('Remove photo :n', ['n' => $loop->iteration]) }}"><flux:icon.x-mark variant="micro" /></button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <label class="mt-4 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-[var(--radius-card)] border-2 border-dashed border-zinc-300 px-6 py-10 text-center transition hover:border-brand-red/60 focus-within:border-brand-red dark:border-zinc-700">
                <flux:icon.camera class="size-8 text-brand-red dark:text-brand-coral" />
                <span class="font-medium">{{ __('Choose photos') }}</span>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('JPG, PNG or WebP, up to 12 MB each') }}</span>
                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>

            <div wire:loading wire:target="photos" class="mt-3 text-sm text-zinc-500">{{ __('Uploading…') }}</div>
            @error('photos') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            @foreach ($errors->get('photos.*') as $messages)
                <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $messages[0] }}</p>
            @endforeach

            @if ($photos !== [])
                <ul class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
                    @foreach ($photos as $index => $photo)
                        <li class="relative" wire:key="photo-{{ $index }}-{{ $photo->getFilename() }}">
                            @if ($photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="" class="aspect-square w-full rounded-md object-cover">
                            @endif
                            @if ($loop->first)
                                <span class="absolute start-1 top-1 rounded bg-black/70 px-1.5 py-0.5 text-[10px] font-medium text-white">{{ __('Cover') }}</span>
                            @endif
                            <button type="button" wire:click="removePhoto({{ $index }})" class="absolute end-1 top-1 rounded-full bg-black/70 p-1 text-white hover:bg-black" aria-label="{{ __('Remove photo :n', ['n' => $loop->iteration]) }}">
                                <flux:icon.x-mark variant="micro" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif

        {{-- Step 2: details --}}
        @if ($step === 2)
            <flux:heading size="lg" level="2">{{ __('Describe it') }}</flux:heading>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="rootCategoryId" :label="__('Category')" :disabled="$listingId !== null">
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($this->roots as $root)
                        <option value="{{ $root->id }}">{{ __($root->name) }}</option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="categoryId" :label="__('Subcategory')" :disabled="$rootCategoryId === null || $listingId !== null">
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($this->subcategories as $sub)
                        <option value="{{ $sub->id }}">{{ __($sub->name) }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="mt-4 space-y-4">
                <flux:input wire:model.blur="title" :label="__('Title')" maxlength="120" :placeholder="__('e.g. Private room near UT Dallas')" />

                <flux:textarea wire:model.blur="description" :label="__('Description')" rows="6" maxlength="5000"
                               :placeholder="__('What is it, what condition, and anything a buyer or renter should know.')" />

                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($this->hasPrice)
                        <flux:input wire:model.blur="price" type="number" min="0" step="0.01" inputmode="decimal" icon="currency-dollar"
                                    :label="__('Price').$optional(false)" :description="__('Leave empty to show no price; 0 shows Free.')" />
                    @endif

                    {{-- City: any town in the US or Canada, starting from the visitor's own place --}}
                    <div class="relative">
                        <p class="mb-2 text-sm font-medium">{{ __('City') }}</p>
                        @if ($this->city && $citySearch === '')
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                                <span class="inline-flex items-center gap-1.5"><flux:icon.map-pin variant="micro" class="text-brand-red" /> {{ $this->city->label() }}</span>
                                <button type="button" class="text-sm font-medium text-brand-red hover:underline dark:text-brand-coral" x-on:click="$wire.set('citySearch', ' '); $nextTick(() => $refs.citySearch?.focus())">{{ __('Change') }}</button>
                            </div>
                        @else
                            <flux:input x-ref="citySearch" wire:model.live.debounce.250ms="citySearch" icon="magnifying-glass" autocomplete="off"
                                        :placeholder="__('Type your city, e.g. Brampton or Plano, TX')" :aria-label="__('Search for your city')" />
                            @if ($this->cityResults !== [])
                                <ul class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-900" role="listbox">
                                    @foreach ($this->cityResults as $result)
                                        <li wire:key="city-{{ $result->id }}">
                                            <button type="button" wire:click="selectCity({{ $result->id }})" role="option"
                                                    class="flex w-full items-center justify-between px-3 py-2 text-start text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                                <span>{{ $result->label() }}</span>
                                                <span class="text-xs text-zinc-400">{{ $result->countryCode === 'CA' ? __('Canada') : __('USA') }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                        @error('cityId') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($this->fields !== [])
                    <div class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <p class="text-sm font-semibold">{{ __(':category details', ['category' => __($this->category?->name ?? '')]) }}</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            @foreach ($this->fields as $field)
                                @php($label = __($field->label).$optional($field->required).($field->unit ? ' – '.$field->unit : ''))
                                <div wire:key="field-{{ $categoryId }}-{{ $field->key }}" @class(['sm:col-span-2' => $field->type === AttributeType::Text])>
                                    @switch($field->type)
                                        @case(AttributeType::Select)
                                            <flux:select wire:model="details.{{ $field->key }}" :label="$label" :description="$field->help ? __($field->help) : null">
                                                <option value="">{{ __('Choose…') }}</option>
                                                @foreach ($field->options as $option)
                                                    <option value="{{ $option['value'] }}">{{ __($option['label']) }}</option>
                                                @endforeach
                                            </flux:select>
                                            @break
                                        @case(AttributeType::Boolean)
                                            <flux:checkbox wire:model="details.{{ $field->key }}" :label="__($field->label)" class="mt-6" />
                                            @break
                                        @case(AttributeType::Date)
                                            <flux:input wire:model="details.{{ $field->key }}" type="date" :label="$label" />
                                            @break
                                        @case(AttributeType::Number)
                                            <flux:input wire:model="details.{{ $field->key }}" type="number" inputmode="decimal" step="any"
                                                        :min="$field->min" :max="$field->max" :label="$label" />
                                            @break
                                        @default
                                            <flux:input wire:model="details.{{ $field->key }}" :label="$label" :maxlength="$field->maxLength" />
                                    @endswitch
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Step 3: review --}}
        @if ($step === 3)
            <flux:heading size="lg" level="2">{{ __('Check and publish') }}</flux:heading>

            @if ($photos !== [])
                <ul class="mt-4 flex gap-2 overflow-x-auto">
                    @foreach ($photos as $photo)
                        <li class="shrink-0">
                            @if ($photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="" class="size-20 rounded-md object-cover">
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <div><dt class="text-xs uppercase tracking-wide text-zinc-500">{{ __('Category') }}</dt><dd class="font-medium">{{ __($this->category?->name ?? '') }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-zinc-500">{{ __('City') }}</dt><dd class="font-medium">{{ $this->city?->label() }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs uppercase tracking-wide text-zinc-500">{{ __('Title') }}</dt><dd class="font-medium">{{ $title }}</dd></div>
                @if ($this->hasPrice && $price !== '')
                    <div><dt class="text-xs uppercase tracking-wide text-zinc-500">{{ __('Price') }}</dt><dd class="font-medium">{{ (float) $price == 0 ? __('Free') : \Illuminate\Support\Number::currency((float) $price, in: $this->city?->currency() ?? 'USD') }}</dd></div>
                @endif
                @foreach ($this->fields as $field)
                    @php($value = $details[$field->key] ?? null)
                    @continue($value === null || $value === '' || ($field->type !== AttributeType::Boolean && $value === false))
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-zinc-500">{{ __($field->label) }}</dt>
                        <dd class="font-medium">
                            @if ($field->type === AttributeType::Boolean)
                                {{ $value ? __('Yes') : __('No') }}
                            @elseif ($field->type === AttributeType::Select)
                                {{ __(collect($field->options)->firstWhere('value', $value)['label'] ?? $value) }}
                            @else
                                {{ $value }} {{ $field->unit }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4">
                <p class="text-xs uppercase tracking-wide text-zinc-500">{{ __('Description') }}</p>
                <p class="mt-1 whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $description }}</p>
            </div>

            @error('title') <p class="mt-4 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

            <p class="mt-6 rounded-md bg-zinc-50 p-3 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                {{ config('funasia.listings.auto_publish')
                    ? __('Your ad goes live as soon as you publish it.')
                    : __('Your ad is checked by our team before it goes live, usually within a few hours.') }}
                {{ __('It stays up for :days days and you can renew it.', ['days' => $this->category?->expiresAfterDays ?? 30]) }}
            </p>
        @endif

        {{-- Navigation --}}
        <div class="mt-6 flex items-center justify-between gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
            @if ($step > 1)
                <flux:button wire:click="back" variant="ghost" icon="arrow-left">{{ __('Back') }}</flux:button>
            @else
                <span></span>
            @endif

            @if ($step < 3)
                <flux:button wire:click="next" variant="primary" icon-trailing="arrow-right" wire:loading.attr="disabled" wire:target="photos,next">
                    {{ $step === 1 && $photos === [] && $listingId === null ? __('Continue without photos') : __('Continue') }}
                </flux:button>
            @else
                <flux:button wire:click="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">{{ $listingId ? __('Save changes') : __('Publish ad') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Publishing…') }}</span>
                </flux:button>
            @endif
        </div>
    </div>
</div>
