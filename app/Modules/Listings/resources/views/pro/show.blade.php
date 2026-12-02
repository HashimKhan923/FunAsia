@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')

<x-layouts::public :title="$profile->name" :description="$profile->about" :image="$profile->logoUrl()">
    {{-- Company, landlord or dealer page: a brand-colour cover with the logo card on top --}}
    <section class="relative">
        <div class="relative isolate h-36 overflow-hidden bg-gradient-to-br from-blue-600 via-indigo-600 to-violet-600 sm:h-44">
            <svg class="absolute inset-0 -z-10 size-full text-white/10" aria-hidden="true"><defs><pattern id="pro-dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.6" fill="currentColor" /></pattern></defs><rect width="100%" height="100%" fill="url(#pro-dots)" /></svg>
            <flux:icon.building-office-2 class="absolute -end-6 -top-6 -z-10 size-64 text-white/15" />
        </div>
        <div class="relative z-10 mx-auto -mt-14 max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-center gap-5 rounded-3xl bg-white p-5 shadow-xl shadow-zinc-900/10 ring-1 ring-zinc-200/70 dark:bg-zinc-950 dark:ring-zinc-800">
                <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-gradient font-display text-3xl text-white shadow-lg ring-4 ring-white dark:ring-zinc-950">
                    @if ($profile->logoUrl())
                        <img src="{{ $profile->logoUrl() }}" alt="" class="size-full bg-white object-contain p-1">
                    @else
                        {{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-blue-600">{{ $profile->kindLabel() }}</p>
                    <h1 data-hero-title class="flex flex-wrap items-center gap-2 font-display text-3xl sm:text-4xl">
                        {{ $profile->name }}
                        @if ($profile->verified_at)
                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 font-sans text-xs font-semibold text-sky-700 dark:bg-sky-950 dark:text-sky-300"><flux:icon.check-badge variant="micro" /> {{ __('Verified') }}</span>
                        @endif
                    </h1>
                    <p data-hero-fade class="mt-1 flex flex-wrap gap-x-4 text-sm text-zinc-600 dark:text-zinc-300">
                        @if ($profile->website)<a href="{{ $profile->website }}" rel="nofollow noopener" target="_blank" class="hover:text-brand-red">{{ parse_url($profile->website, PHP_URL_HOST) }}</a>@endif
                        @if ($profile->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $profile->phone) }}" class="hover:text-brand-red">{{ $profile->phone }}</a>@endif
                        <span>{{ trans_choice(':count live ad|:count live ads', $listings->total()) }}</span>
                    </p>
                </div>
                @if (auth()->id() === $profile->user_id)
                    <flux:button icon="pencil-square" :href="route('pro.edit')">{{ __('Edit page') }}</flux:button>
                @endif
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($profile->about)
            <div data-reveal class="mb-8 max-w-3xl whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $profile->about }}</div>
        @endif
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($listings as $listing)
                <li data-reveal class="min-w-0">@include('listings::partials.card', ['listing' => $listing])</li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-layouts::public>
