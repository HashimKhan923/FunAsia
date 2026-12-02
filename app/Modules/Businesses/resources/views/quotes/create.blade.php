<x-layouts::public :title="__('Request a quote')">
    <x-page-hero compact icon="clipboard-document-list" tone="teal" :title="__('Request a quote')">
        {{ __('Describe the job once. Up to 3 verified businesses near you get in touch. Free for you.') }}
    </x-page-hero>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">

        @if (! $city)
            <div class="mt-8 rounded-2xl border border-dashed border-zinc-300 bg-white p-6 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <p class="font-semibold">{{ __('Where do you need it?') }}</p>
                <flux:button class="mt-3" variant="primary" icon="map-pin" x-on:click="$dispatch('open-location')">{{ __('Set your location') }}</flux:button>
            </div>
        @else
            <form method="POST" action="{{ route('quotes.store') }}" class="mt-8 space-y-5">
                @csrf
                @if ($errors->any())<p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>@endif
                <flux:select name="category" :label="__('What do you need?')" required>
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $selected) === $value)>{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:textarea name="details" :label="__('Describe the job')" rows="5" required minlength="20" maxlength="1000"
                               :placeholder="__('E.g. A buffet for 80 guests on a Saturday in March, delivered to Plano.')">{{ old('details') }}</flux:textarea>
                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input name="timing" :label="__('When?')" :value="old('timing')" maxlength="60" :placeholder="__('This week, by 15 March…')" />
                    <flux:input name="contact_phone" type="tel" :label="__('Phone (optional)')" :value="old('contact_phone')" maxlength="30" />
                </div>
                <p class="text-sm text-zinc-500">{{ __('Near :place.', ['place' => $city->label()]) }} <button type="button" x-on:click="$dispatch('open-location')" class="font-medium text-brand-red hover:underline">{{ __('Change') }}</button></p>
                <label class="flex gap-2 text-sm">
                    <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-zinc-300 text-brand-red">
                    {{ __('Share my name, email and phone with up to 3 verified businesses that take this request.') }}
                </label>
                <flux:button type="submit" variant="primary">{{ __('Send request') }}</flux:button>
            </form>
        @endif
    </div>
</x-layouts::public>
