@php
    $radio = config('funasia.billing.radio');
    $prices = array_map(fn (array $p) => $p['price'][$currency], $radio['packages']);
    $megabytes = (int) round($radio['max_upload_kb'] / 1024);
@endphp
<x-layouts::app :title="$campaign->exists ? __('Edit radio ad') : __('Book a radio ad')">
    <x-portal-heading icon="microphone" :title="$campaign->exists ? __('Edit radio ad') : __('Book a radio ad')">{{ __('Nothing to pay now. You pay after our team approves the ad.') }}</x-portal-heading>

    <form method="POST" enctype="multipart/form-data" action="{{ $campaign->exists ? route('radio-ads.update', $campaign) : route('radio-ads.store') }}" class="mt-6 max-w-2xl space-y-6"
          x-data="{ voice: @js(old('voice', $campaign->voice)), pack: @js(old('package', $campaign->package)), weeks: @js((int) old('weeks', $campaign->weeks)), prices: @js($prices), studio: @js($radio['studio_fee'][$currency]),
                    total() { return new Intl.NumberFormat(document.documentElement.lang, { style: 'currency', currency: @js($currency) }).format(((this.prices[this.pack] || 0) * (parseInt(this.weeks) || 0) + (this.voice === 'studio' ? this.studio : 0)) / 100) } }">
        @csrf
        @if ($campaign->exists) @method('PUT') @endif
        @if ($campaign->staff_note)
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">{{ __('Note from our team: :note', ['note' => $campaign->staff_note]) }}</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input name="business_name" :label="__('Business name')" :value="old('business_name', $campaign->business_name)" required maxlength="120" />
            <flux:input name="phone" type="tel" :label="__('Phone')" :value="old('phone', $campaign->phone)" required maxlength="30" />
        </div>
        <flux:input name="website" type="url" :label="__('Website (optional)')" :value="old('website', $campaign->website)" placeholder="https://" maxlength="300" />

        <fieldset class="space-y-3">
            <legend class="text-sm font-medium">{{ __('The voice') }}</legend>
            <label class="flex gap-3"><input type="radio" name="voice" value="upload" x-model="voice" class="mt-1 accent-brand-red"><span><span class="font-medium">{{ __('I have a recording') }}</span><span class="block text-sm text-zinc-500">{{ __('MP3, WAV or M4A, up to :size MB. 15 to 60 seconds works best.', ['size' => $megabytes]) }}</span></span></label>
            <label class="flex gap-3"><input type="radio" name="voice" value="studio" x-model="voice" class="mt-1 accent-brand-red"><span><span class="font-medium">{{ __('Record it for me') }}</span><span class="block text-sm text-zinc-500">{{ __('We record your script for :price.', ['price' => \Illuminate\Support\Number::currency($radio['studio_fee'][$currency] / 100, in: $currency)]) }}</span></span></label>
            <div x-show="voice === 'upload'">
                <flux:input type="file" name="audio" :label="__('Recording')" accept=".mp3,.wav,.m4a,audio/*" />
                @if ($campaign->audio_path)<p class="mt-1 text-sm text-zinc-500">{{ __('Leave empty to keep the recording you sent.') }}</p>@endif
            </div>
            <flux:textarea name="script" rows="5" maxlength="1500" :label="__('Script or notes for our team')" :placeholder="__('What the ad should say: your name, your offer, how to reach you.')">{{ old('script', $campaign->script) }}</flux:textarea>
        </fieldset>

        <fieldset class="space-y-2">
            <legend class="text-sm font-medium">{{ __('Package') }}</legend>
            @foreach ($radio['packages'] as $key => $package)
                <label class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-white p-3 has-checked:border-brand-red dark:border-zinc-800 dark:bg-zinc-950">
                    <input type="radio" name="package" value="{{ $key }}" x-model="pack" class="accent-brand-red">
                    <span class="flex-1"><span class="font-medium">{{ __($package['label']) }}</span> <span class="text-sm text-zinc-500">{{ __(':count plays on air each week', ['count' => $package['spots']]) }}</span></span>
                    <span class="tabular-nums">{{ \Illuminate\Support\Number::currency($package['price'][$currency] / 100, in: $currency, precision: 0) }}</span>
                </label>
            @endforeach
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input type="date" name="starts_on" :label="__('First day')" :value="old('starts_on', $campaign->starts_on?->toDateString() ?? now()->addDays(7)->toDateString())" :min="now()->addDay()->toDateString()" required />
            <flux:input type="number" name="weeks" :label="__('Weeks')" min="1" max="12" x-model="weeks" required />
        </div>
        @if ($stations->isNotEmpty())
            <flux:select name="radio_station_id" :label="__('Station')">
                <option value="">{{ __('Any station') }}</option>
                @foreach ($stations as $station)
                    <option value="{{ $station->id }}" @selected((int) old('radio_station_id', $campaign->radio_station_id) === $station->id)>{{ $station->name }}</option>
                @endforeach
            </flux:select>
        @endif

        <div>
            <label class="flex gap-3 text-sm"><input type="checkbox" name="rights" value="1" required class="mt-0.5 accent-brand-red"><span>{{ __('I may use the voice and music in this ad, and what it says is true.') }}</span></label>
            <flux:error name="rights" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-zinc-200 pt-5 dark:border-zinc-800">
            <p>{{ __('Total after approval') }}: <strong class="text-xl tabular-nums" x-text="total()"></strong></p>
            <flux:button type="submit" variant="primary">{{ __('Send for review') }}</flux:button>
        </div>
    </form>
</x-layouts::app>
