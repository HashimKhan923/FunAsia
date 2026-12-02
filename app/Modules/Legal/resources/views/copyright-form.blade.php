<form method="POST" action="{{ route('legal.copyright.store') }}" id="notice" class="mt-10 space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 not-prose dark:border-zinc-800 dark:bg-zinc-950">
    @csrf
    <h2 class="font-display text-2xl text-zinc-900 dark:text-white">{{ __('Send a copyright notice') }}</h2>
    @if ($errors->any())
        <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <flux:input name="name" :label="__('Full name')" :value="old('name')" required maxlength="120" />
        <flux:input name="email" type="email" :label="__('Email')" :value="old('email')" required maxlength="160" />
        <flux:input name="phone" type="tel" :label="__('Phone (optional)')" :value="old('phone')" maxlength="30" />
        <flux:input name="address" :label="__('Mailing address')" :value="old('address')" required maxlength="300" />
    </div>
    <flux:textarea name="work" :label="__('The copyrighted work')" rows="3" required maxlength="1000" :placeholder="__('E.g. my photograph of a red sofa, published at…')">{{ old('work') }}</flux:textarea>
    <flux:textarea name="urls" :label="__('Where it appears on FunAsia (one link per line)')" rows="3" required maxlength="5000">{{ old('urls') }}</flux:textarea>
    <label class="flex gap-2 text-sm"><input type="checkbox" name="good_faith" value="1" required @checked(old('good_faith')) class="mt-0.5 rounded border-zinc-300 text-brand-red">
        {{ __('I have a good-faith belief that this use is not authorised by the copyright owner, its agent or the law.') }}</label>
    <label class="flex gap-2 text-sm"><input type="checkbox" name="accurate" value="1" required @checked(old('accurate')) class="mt-0.5 rounded border-zinc-300 text-brand-red">
        {{ __('The information in this notice is accurate and, under penalty of perjury, I am the owner or authorised to act for the owner.') }}</label>
    <flux:input name="signature" :label="__('Signature (type your full name)')" :value="old('signature')" required maxlength="120" />
    <flux:button type="submit" variant="primary">{{ __('Send notice') }}</flux:button>
</form>
