<x-layouts::public :title="__('Your page')">
    <x-page-hero compact icon="building-storefront" tone="blue" :title="__(config('funasia.billing.pro.'.$plan.'.page', 'Your page'))">
        {{ __('Shown on all your ads and at its own link. Our team checks pages and adds the Verified badge.') }}
    </x-page-hero>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">

        <form method="POST" action="{{ route('pro.update') }}" enctype="multipart/form-data" class="mt-8 space-y-5">
            @csrf @method('PUT')
            <flux:input name="name" :label="__('Business name')" :value="old('name', $profile->name)" required maxlength="120" />
            <flux:textarea name="about" :label="__('About')" rows="5" maxlength="3000">{{ old('about', $profile->about) }}</flux:textarea>
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input name="website" type="url" :label="__('Website')" :value="old('website', $profile->website)" placeholder="https://" maxlength="300" />
                <flux:input name="phone" type="tel" :label="__('Phone')" :value="old('phone', $profile->phone)" maxlength="30" />
            </div>
            <flux:input name="logo" type="file" accept="image/png,image/jpeg,image/webp" :label="__('Logo (PNG, JPG or WebP, up to 2 MB)')" />
            @if ($errors->any())<p class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <div class="flex gap-3">
                <flux:button type="submit" variant="primary">{{ __('Save page') }}</flux:button>
                @if ($profile->exists)<flux:button :href="$profile->url()" variant="ghost">{{ __('View page') }}</flux:button>@endif
            </div>
        </form>
    </div>
</x-layouts::public>
