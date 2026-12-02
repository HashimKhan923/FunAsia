<x-layouts::public :title="__('Redeem a code')" :description="__('Heard a code on FunAsia radio? Enter it here for free boosts on your ads.')">
    <section class="relative isolate overflow-hidden">
        <div class="fa-mesh -z-10 opacity-50" aria-hidden="true"></div>
        <div class="mx-auto max-w-md px-4 py-14 text-center sm:px-6">
            <span data-hero-fade class="inline-flex size-14 items-center justify-center rounded-2xl bg-brand-gradient text-white shadow-lg shadow-brand-red/25"><flux:icon.radio /></span>
            <h1 data-hero-title class="mt-4 font-display text-4xl">{{ __('Listen and earn') }}</h1>
            <p data-hero-fade class="mt-2 text-zinc-600 dark:text-zinc-300">{{ __('Heard a code on FunAsia radio? Enter it for free boosts on your ads.') }}</p>

            @auth
                <form method="POST" action="{{ route('billing.redeem.store') }}" data-reveal class="mt-8 space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 text-left dark:border-zinc-800 dark:bg-zinc-950">
                    @csrf
                    <flux:input name="code" :label="__('Code')" :value="old('code', $code)" required maxlength="30" autocomplete="off" class="uppercase" />
                    <flux:button type="submit" variant="primary" class="w-full">{{ __('Redeem') }}</flux:button>
                </form>
            @else
                <div class="mt-8 flex justify-center gap-2">
                    <flux:button variant="primary" :href="route('register')">{{ __('Join free') }}</flux:button>
                    <flux:button :href="route('login')">{{ __('Log in') }}</flux:button>
                </div>
                <p class="mt-3 text-sm text-zinc-500">{{ __('Codes are added to your account, so log in first.') }}</p>
            @endauth
        </div>
    </section>
</x-layouts::public>
