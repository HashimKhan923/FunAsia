@php
    use App\Modules\Businesses\Models\BusinessClaim;
    use App\Modules\Businesses\Support\Languages;

    $user = auth()->user();
    $isOwner = $user && $user->id === $business->owner_id;
    $mapQuery = urlencode($business->address ?: $business->latitude.','.$business->longitude);
    $languages = collect($business->languages ?? [])->map(fn ($l) => Languages::ALL[$l] ?? null)->filter();
@endphp

<x-layouts::public :title="$business->name" :description="$business->description ?: $business->typeLabel().' · '.$business->address">
    {{-- Cover in the category's colour (no stock photo: it could pass for this business's own shop) --}}
    <section class="relative">
        <div class="relative isolate h-40 overflow-hidden bg-gradient-to-br {{ $business->category->gradient() }} sm:h-52">
            <flux:icon :name="$business->category->icon()" class="absolute -end-6 -top-8 -z-10 size-72 text-white/15" />
            <svg class="absolute inset-0 -z-10 size-full text-white/10" aria-hidden="true"><defs><pattern id="dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="2" fill="currentColor" /></pattern></defs><rect width="100%" height="100%" fill="url(#dots)" /></svg>
            <nav aria-label="{{ __('Breadcrumb') }}" class="mx-auto max-w-4xl px-4 pt-5 text-sm text-white/85 sm:px-6">
                <a href="{{ route('businesses.index') }}" class="hover:text-white">{{ __('Directory') }}</a>
                <flux:icon.chevron-right variant="micro" class="inline rtl:rotate-180" />
                <a href="{{ route('businesses.index', ['category' => $business->category->value]) }}" class="font-semibold text-white hover:underline">{{ $business->category->label() }}</a>
            </nav>
        </div>
        <div class="relative z-10 mx-auto -mt-16 max-w-4xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end gap-4 rounded-3xl bg-white p-5 shadow-xl shadow-zinc-900/10 ring-1 ring-zinc-200/70 dark:bg-zinc-950 dark:ring-zinc-800">
                <span class="grid size-20 shrink-0 place-items-center rounded-2xl bg-gradient-to-br {{ $business->category->gradient() }} text-white shadow-lg ring-4 ring-white dark:ring-zinc-950">
                    <flux:icon :name="$business->category->icon()" class="size-9" />
                </span>
                <div class="min-w-0 flex-1">
                    <h1 data-hero-title class="font-display text-3xl sm:text-4xl">{{ $business->name }}</h1>
                    <p data-hero-fade class="mt-1 flex flex-wrap items-center gap-2 text-zinc-600 dark:text-zinc-300">
                        {{ $business->typeLabel() }}
                        @if ($business->isVerified())
                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 dark:bg-sky-950 dark:text-sky-300"><flux:icon.check-badge variant="micro" /> {{ __('Verified') }}</span>
                        @endif
                        @if ($business->isPremium())
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800"><flux:icon.star variant="micro" /> {{ __('Featured') }}</span>
                        @endif
                        @if ($business->is_hidden)
                            <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-semibold text-zinc-600 dark:bg-zinc-800">{{ __('Hidden by moderators') }}</span>
                        @endif
                    </p>
                </div>
                <div class="flex gap-2">
                    @if ($business->phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->phone) }}" class="fa-press inline-flex items-center gap-1.5 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-brand-red/25 transition hover:bg-brand-red-dark"><flux:icon.phone variant="mini" /> {{ __('Call') }}</a>
                    @endif
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener" class="fa-press inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 px-4 py-2.5 text-sm font-semibold transition hover:border-brand-red hover:text-brand-red dark:border-zinc-700"><flux:icon.map variant="mini" /> {{ __('Directions') }}</a>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-4xl gap-6 px-4 py-8 sm:px-6 md:grid-cols-[1fr_18rem]">
        <div class="space-y-6">
            @if (session('status'))
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif

            @if ($business->activeOffer())
                <div data-reveal class="flex items-center gap-3 rounded-2xl bg-gradient-to-r from-amber-400 to-brand-red p-4 font-semibold text-white shadow-lg shadow-brand-red/20">
                    <flux:icon.tag class="shrink-0" /> {{ $business->activeOffer() }}
                </div>
            @endif

            @if ($business->description)
                <div data-reveal class="whitespace-pre-line rounded-2xl border border-zinc-200 bg-white p-5 leading-relaxed dark:border-zinc-800 dark:bg-zinc-950">{{ $business->description }}</div>
            @endif

            <div data-reveal class="overflow-hidden rounded-2xl border border-zinc-200 dark:border-zinc-800">
                <iframe title="{{ __('Map') }}" loading="lazy" class="h-64 w-full"
                        src="https://www.openstreetmap.org/export/embed.html?bbox={{ $business->longitude - 0.01 }},{{ $business->latitude - 0.006 }},{{ $business->longitude + 0.01 }},{{ $business->latitude + 0.006 }}&layer=mapnik&marker={{ $business->latitude }},{{ $business->longitude }}"></iframe>
            </div>

            {{-- Claim --}}
            @if (! $business->isClaimed())
                <div data-reveal class="rounded-2xl border border-dashed border-zinc-300 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-950" x-data="{ open: false }">
                    <p class="font-semibold">{{ __('Is this your business?') }}</p>
                    @if ($myClaim?->status === BusinessClaim::PENDING)
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Your claim is being checked. We will email you.') }}</p>
                    @else
                        @if ($myClaim?->status === BusinessClaim::REJECTED)
                            <p class="mt-1 text-sm text-red-600">{{ __('Your last claim was not approved.') }} {{ $myClaim->note }}</p>
                        @endif
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Claim it for free to update the details and get the verified badge.') }}</p>
                        @auth
                            <flux:button size="sm" class="mt-3" x-on:click="open = ! open">{{ __('Claim this business') }}</flux:button>
                            <form x-show="open" x-cloak method="POST" action="{{ route('businesses.claim', $business) }}" class="mt-4 space-y-3">
                                @csrf
                                <flux:input name="role" :label="__('Your role')" :placeholder="__('Owner, manager, board member…')" required />
                                <flux:textarea name="evidence" :label="__('How can we confirm it?')" rows="3" required
                                               :placeholder="__('E.g. call the listed phone number and ask for me, or check my email at the business domain.')" />
                                <flux:button type="submit" variant="primary" size="sm">{{ __('Send claim') }}</flux:button>
                            </form>
                        @else
                            <flux:button size="sm" class="mt-3" :href="route('login')">{{ __('Log in to claim') }}</flux:button>
                        @endauth
                    @endif
                </div>
            @endif
        </div>

        <aside class="space-y-4">
            <div data-reveal class="space-y-3 rounded-2xl border border-zinc-200 bg-white p-5 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                @if ($business->address)
                    <p class="flex gap-2"><flux:icon.map-pin variant="mini" class="shrink-0 text-brand-red" /> {{ $business->address }}</p>
                @endif
                @if ($business->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->phone) }}" class="flex gap-2 hover:text-brand-red"><flux:icon.phone variant="mini" class="shrink-0 text-brand-red" /> {{ $business->phone }}</a>
                @endif
                @if ($business->website)
                    <a href="{{ $business->website }}" rel="nofollow noopener" target="_blank" class="flex gap-2 break-all hover:text-brand-red"><flux:icon.globe-alt variant="mini" class="shrink-0 text-brand-red" /> {{ parse_url($business->website, PHP_URL_HOST) ?: $business->website }}</a>
                @endif
                @if ($business->hours)
                    <p class="flex gap-2"><flux:icon.clock variant="mini" class="shrink-0 text-brand-red" /> {{ $business->hours }}</p>
                @endif
                @if ($languages->isNotEmpty())
                    <p class="flex gap-2"><flux:icon.language variant="mini" class="shrink-0 text-brand-red" /> {{ $languages->join(', ') }}</p>
                @endif
                <flux:button size="sm" icon="map" class="w-full" href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank">{{ __('Directions') }}</flux:button>
                <x-share :url="$business->url()" :title="$business->name" compact />
            </div>

            @if (! $isOwner && array_key_exists($business->category->value, config('funasia.billing.leads.price')))
                <div data-reveal class="rounded-2xl border border-zinc-200 bg-white p-5 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <p class="font-semibold">{{ __('Need a quote?') }}</p>
                    <p class="mt-1 text-zinc-500">{{ __('Describe the job once; up to 3 trusted local businesses get back to you.') }}</p>
                    <flux:button size="sm" class="mt-3 w-full" icon="chat-bubble-left-right" :href="route('quotes.create', ['category' => $business->category->value])">{{ __('Request quotes') }}</flux:button>
                </div>
            @endif

            @if ($isOwner)
                <flux:button icon="pencil-square" class="w-full" :href="route('businesses.edit', $business)">{{ __('Edit details') }}</flux:button>
                <flux:button icon="inbox-arrow-down" class="w-full" :href="route('leads.index')">{{ __('Customer leads') }}</flux:button>
                @if ($business->activePlan() !== 'free')
                    @php
                        $views = $business->viewCounts();
                    @endphp
                    <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                        <p class="flex items-center gap-1.5 font-semibold"><flux:icon.chart-bar variant="mini" class="text-brand-red" /> {{ __('Insights') }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-3 text-center">
                            <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-900"><p class="font-display text-3xl tabular-nums">{{ $views['week'] }}</p><p class="text-xs text-zinc-500">{{ __('views, 7 days') }}</p></div>
                            <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-900"><p class="font-display text-3xl tabular-nums">{{ $views['month'] }}</p><p class="text-xs text-zinc-500">{{ __('views, 30 days') }}</p></div>
                        </div>
                    </div>
                @endif
                <x-billing::business-plans :business-id="$business->id" :current="$business->activePlan()" :currency="$business->country_code === 'CA' ? 'CAD' : 'USD'" :until="$business->plan_until" />
            @endif

            @if ($business->source === 'osm')
                <p class="text-xs text-zinc-500">{{ __('Details from') }} <a href="https://www.openstreetmap.org/copyright" class="underline" target="_blank" rel="noopener">© OpenStreetMap contributors</a>, ODbL.</p>
            @elseif ($business->source === 'overture')
                <p class="text-xs text-zinc-500">{{ __('Details from') }} <a href="https://docs.overturemaps.org/attribution/" class="underline" target="_blank" rel="noopener">Overture Maps Foundation</a> (CDLA Permissive 2.0 / Apache 2.0).</p>
            @endif
        </aside>
    </div>
</x-layouts::public>
