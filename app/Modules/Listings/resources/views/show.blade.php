@php
    use App\Modules\Listings\Enums\ListingStatus;

    $price = $listing->formattedPrice();
    $metroSlug = request()->route('metro');
    [$rootSlug, $childSlug] = explode('/', $category->path) + [1 => null];
    $statusText = [
        'draft' => __('Draft – not submitted yet.'),
        'pending' => __('Waiting for review. Only you can see this ad for now.'),
        'expired' => __('This ad has expired.'),
        'sold' => __('You marked this ad as sold.'),
        'removed' => __('This ad was removed.'),
    ][$listing->status->value] ?? null;
    [$typeIcon, $band, $chip, $priceTone] = match ($listing->type) {
        \App\Modules\Taxonomy\Enums\ListingType::Housing => ['home-modern', 'from-emerald-600 to-teal-500', 'bg-emerald-50 text-emerald-700', 'bg-emerald-600'],
        \App\Modules\Taxonomy\Enums\ListingType::Job => ['briefcase', 'from-blue-600 to-sky-500', 'bg-blue-50 text-blue-700', 'bg-blue-600'],
        \App\Modules\Taxonomy\Enums\ListingType::Service => ['wrench-screwdriver', 'from-violet-600 to-fuchsia-500', 'bg-violet-50 text-violet-700', 'bg-violet-600'],
        \App\Modules\Taxonomy\Enums\ListingType::Event => ['calendar-days', 'from-rose-600 to-pink-500', 'bg-rose-50 text-rose-700', 'bg-rose-600'],
        default => ['shopping-bag', 'from-orange-500 to-amber-400', 'bg-orange-50 text-orange-700', 'bg-brand-red'],
    };
@endphp

<x-layouts::public :title="$listing->title" :description="$listing->description" :image="$listing->photos->first()?->url()">
    {{-- Coloured band in the ad's section colour, with the breadcrumb --}}
    <div class="relative isolate overflow-hidden bg-gradient-to-r {{ $band }} text-white">
        <svg class="absolute -end-10 -top-10 -z-10 w-72 text-white/10" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="90" fill="currentColor" /></svg>
        <nav aria-label="{{ __('Breadcrumb') }}" class="mx-auto max-w-6xl px-4 py-4 text-sm sm:px-6">
            <ol class="flex flex-wrap items-center gap-1.5 text-white/80">
                <li><a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a></li>
                <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                <li><a href="{{ route('listings.browse', $metroSlug) }}" class="hover:text-white">{{ \Illuminate\Support\Str::headline($metroSlug) }}</a></li>
                <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                <li><a href="{{ route('listings.category', [$metroSlug, $rootSlug]) }}" class="inline-flex items-center gap-1 hover:text-white"><flux:icon :icon="$typeIcon" variant="micro" /> {{ __(\Illuminate\Support\Str::headline($rootSlug)) }}</a></li>
                <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="rtl:rotate-180" /></li>
                <li><a href="{{ route('listings.category', [$metroSlug, $rootSlug, $childSlug]) }}" class="font-semibold text-white hover:underline">{{ __($category->name) }}</a></li>
            </ol>
        </nav>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('status'))
            <div role="status" @if (session('celebrate')) data-celebrate @endif class="mb-4 rounded-2xl border border-trust/30 bg-trust-soft px-4 py-3 text-sm text-trust dark:bg-trust/15 dark:text-green-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($isOwner && ! $listing->status->isPublic() && $statusText)
            <div class="mb-4 rounded-[var(--radius-card)] border border-brand-saffron/50 bg-brand-saffron/10 px-4 py-3 text-sm">
                {{ $statusText }}
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
            <div class="min-w-0">
                {{-- Gallery: swipe on phones; thumbnails jump to a photo. No JavaScript needed. --}}
                @if ($listing->photos->isNotEmpty())
                    <div class="flex snap-x snap-mandatory overflow-x-auto rounded-3xl bg-zinc-900 shadow-xl shadow-zinc-900/10" tabindex="0" aria-label="{{ __('Photos') }}">
                        @foreach ($listing->photos as $photo)
                            {{-- The first photo shares its view-transition name with the card it came from. --}}
                            <img id="photo-{{ $loop->iteration }}" src="{{ $photo->url() }}" width="{{ $photo->width }}" height="{{ $photo->height }}"
                                 alt="{{ __('Photo :n of :total', ['n' => $loop->iteration, 'total' => $loop->count]) }}"
                                 class="aspect-[4/3] w-full shrink-0 snap-center object-contain"
                                 @if ($loop->first) style="view-transition-name: listing-photo-{{ $listing->id }}" @else loading="lazy" @endif>
                        @endforeach
                    </div>
                    @if ($listing->photos->count() > 1)
                        <ul class="mt-2 flex gap-2 overflow-x-auto">
                            @foreach ($listing->photos as $photo)
                                <li class="shrink-0">
                                    <a href="#photo-{{ $loop->iteration }}" class="block overflow-hidden rounded-md border border-zinc-200 focus-visible:outline-2 focus-visible:outline-brand-red dark:border-zinc-700">
                                        <img src="{{ $photo->thumbUrl() }}" alt="{{ __('Show photo :n', ['n' => $loop->iteration]) }}" class="size-16 object-cover" loading="lazy">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <div class="group aspect-[16/9] overflow-hidden rounded-3xl shadow-xl shadow-zinc-900/5">
                        @include('listings::partials.placeholder', ['iconSize' => 'size-24'])
                    </div>
                @endif

                <div class="mt-6 rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <a href="{{ route('listings.category', [$metroSlug, $rootSlug, $childSlug]) }}" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 {{ $chip }}"><flux:icon :icon="$typeIcon" variant="micro" /> {{ __($category->name) }}</a>
                        @if ($listing->isFeatured())
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-1 text-amber-950"><flux:icon.star variant="micro" /> {{ __('Featured') }}</span>
                        @endif
                        @if ($listing->published_at)
                            <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-1 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300"><flux:icon.clock variant="micro" /> {{ __('Posted :when', ['when' => $listing->published_at->diffForHumans()]) }}</span>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h1 data-hero-title class="font-display text-3xl leading-tight sm:text-4xl">{{ $listing->title }}</h1>
                            <p class="mt-2 flex items-center gap-1 text-sm text-zinc-500 dark:text-zinc-400"><flux:icon.map-pin variant="micro" class="text-brand-red" /> {{ $place }}</p>
                        </div>
                        @if ($price)
                            <p class="shrink-0 rounded-2xl {{ $priceTone }} px-5 py-2.5 font-display text-3xl text-white shadow-lg">{{ $price }}</p>
                        @endif
                    </div>
                </div>

                @if ($facts !== [])
                    <h2 class="mt-8 flex items-center gap-2 text-lg font-semibold"><flux:icon.list-bullet variant="mini" class="text-brand-red" /> {{ __('Details') }}</h2>
                    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($facts as $label => $value)
                            <div class="rounded-2xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950">
                                <dt class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __($label) }}</dt>
                                <dd class="font-medium">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <h2 class="mt-8 flex items-center gap-2 text-lg font-semibold"><flux:icon.document-text variant="mini" class="text-brand-red" /> {{ __('Description') }}</h2>
                <div class="mt-3 whitespace-pre-line break-words rounded-2xl border border-zinc-200 bg-white p-5 leading-relaxed text-zinc-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">{{ $listing->description }}</div>

                @if (! $listing->show_exact_location)
                    <p class="mt-6 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Location shown as an area around :place. The exact address is shared only when you choose to.', ['place' => $place]) }}
                    </p>
                @endif
            </div>

            {{-- Side panel --}}
            <aside class="space-y-4 lg:sticky lg:top-32 lg:self-start">
                @if ($isOwner && $listing->status === ListingStatus::Draft && $postingFee)
                    <x-billing::posting-fee :listing-id="$listing->id" :product="$postingFee" :currency="$listing->currency" />
                @endif
                @if ($isOwner && $listing->status === ListingStatus::Live)
                    <div id="promote" class="scroll-mt-32"></div>
                    <x-billing::promote-listing :listing-id="$listing->id" :currency="$listing->currency" :featured-until="$listing->featured_until" :highlighted-until="$listing->highlighted_until" :is-job="str_starts_with($category->path, 'jobs')" />
                @endif
                @if ($listing->type === \App\Modules\Taxonomy\Enums\ListingType::Event && $listing->status === ListingStatus::Live)
                    <x-community::ticket-box :listing-id="$listing->id" :is-owner="$isOwner" />
                    <livewire:community.event-rsvp :listing-id="$listing->id" :key="'rsvp-'.$listing->id" />
                @endif
                <div class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="flex items-center gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br {{ $band }} font-display text-xl text-white shadow-md">{{ mb_strtoupper(mb_substr($proProfile->name ?? $listing->user->name, 0, 1)) }}</span>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Posted by') }}</p>
                    </div>
                    @if ($proProfile)
                        <a href="{{ $proProfile->url() }}" class="mt-1 flex items-center gap-2 font-semibold hover:text-brand-red">
                            @if ($proProfile->logoUrl())<img src="{{ $proProfile->logoUrl() }}" alt="" class="size-8 rounded-lg bg-white object-contain">@endif
                            {{ $proProfile->name }}
                            @if ($proProfile->verified_at)<flux:icon.check-badge variant="mini" class="text-sky-500" aria-label="{{ __('Verified') }}" />@endif
                        </a>
                        <p class="text-xs text-zinc-500">{{ $proProfile->kindLabel() }}</p>
                    @endif
                    <p @class(['mt-1 flex items-center gap-1.5 font-semibold', 'text-sm font-normal text-zinc-500' => $proProfile])>
                        {{ $listing->user->name }}
                        @if ($listing->user->isPlus())
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">{{ __('Plus member') }}</span>
                        @endif
                    </p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Member since :date', ['date' => $listing->user->created_at?->isoFormat('MMMM YYYY')]) }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @if ($listing->user->phone_verified_at)
                            <p class="inline-flex items-center gap-1 rounded-full bg-trust-soft px-2 py-0.5 text-xs font-medium text-trust dark:bg-trust/15 dark:text-green-300">
                                <flux:icon.device-phone-mobile variant="micro" /> {{ __('Phone verified') }}
                            </p>
                        @endif
                        @if ($listing->user->hasVerifiedEmail())
                            <p class="inline-flex items-center gap-1 rounded-full bg-trust-soft px-2 py-0.5 text-xs font-medium text-trust dark:bg-trust/15 dark:text-green-300">
                                <flux:icon.check-badge variant="micro" /> {{ __('Email verified') }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-4">
                        @if ($isOwner)
                            <p class="text-sm">{{ __('This is your ad.') }}</p>
                            @if (in_array($listing->status, [ListingStatus::Live, ListingStatus::Pending, ListingStatus::Draft, ListingStatus::Expired], true))
                                <div class="mt-3 flex flex-col gap-2">
                                    @if (in_array($listing->status, \App\Modules\Listings\Actions\UpdateListing::EDITABLE, true))
                                        <flux:button icon="pencil-square" class="w-full" :href="route('listings.edit', $listing)">{{ __('Edit ad') }}</flux:button>
                                    @endif
                                    @if ($listing->status === ListingStatus::Live)
                                        <form method="POST" action="{{ route('listings.status', $listing) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="sold">
                                            <flux:button type="submit" class="w-full">{{ __('Mark as sold') }}</flux:button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('listings.status', $listing) }}" onsubmit="return confirm(@js(__('Remove this ad? This cannot be undone.')))">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="removed">
                                        <flux:button type="submit" variant="danger" class="w-full">{{ __('Remove ad') }}</flux:button>
                                    </form>
                                </div>
                            @endif
                        @elseif (! $listing->status->isPublic())
                            <p class="text-sm text-zinc-500">{{ __('This ad is not taking messages.') }}</p>
                        @elseif (auth()->guest())
                            <flux:button variant="primary" icon="chat-bubble-left-right" class="w-full" :href="route('login')">{{ __('Log in to message') }}</flux:button>
                        @else
                            {{-- Message seller: quick questions fill the box; one tap sends --}}
                            <form method="POST" action="{{ route('messaging.contact', $listing->id) }}" x-data="{ text: @js(__('Hi! Is this still available?')) }" class="space-y-2">
                                @csrf
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ([__('Hi! Is this still available?'), __('Can I see it this week?'), __('What is your best price?')] as $question)
                                        <button type="button" x-on:click="text = @js($question)" class="fa-press rounded-full border border-zinc-200 px-2.5 py-1 text-xs text-zinc-700 transition hover:border-brand-red hover:text-brand-red dark:border-zinc-700 dark:text-zinc-200">{{ $question }}</button>
                                    @endforeach
                                </div>
                                <label for="contact-message" class="sr-only">{{ __('Message') }}</label>
                                <textarea id="contact-message" name="message" x-model="text" rows="3" maxlength="2000"
                                          class="w-full resize-none rounded-xl border border-zinc-200 px-3 py-2 text-sm outline-none transition focus:border-brand-red focus:ring-4 focus:ring-brand-red/15 dark:border-zinc-700 dark:bg-zinc-900"></textarea>
                                <flux:button type="submit" variant="primary" icon="paper-airplane" class="w-full">{{ __('Message seller') }}</flux:button>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Chat on FunAsia: your phone number and email stay private.') }}</p>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($listing->status->isPublic())
                    <div class="space-y-3 rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    @if (! $isOwner)
                        @auth
                            <div class="flex justify-center" x-data="{ saved: @js($saved), async toggle() {
                                    const r = await fetch(@js(route('listings.save', $listing->id)), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                                    if (r.ok) this.saved = (await r.json()).saved; } }">
                                <button type="button" x-on:click="toggle()" :aria-pressed="saved"
                                        class="fa-press inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-sm font-semibold transition"
                                        :class="saved ? 'border-brand-red bg-brand-red text-white' : 'border-zinc-200 hover:border-brand-red hover:text-brand-red dark:border-zinc-700'">
                                    <flux:icon.heart variant="micro" /> <span x-text="saved ? @js(__('Saved')) : @js(__('Save'))"></span>
                                </button>
                            </div>
                        @else
                            <div class="flex justify-center"><flux:button size="sm" icon="heart" :href="route('login')">{{ __('Save') }}</flux:button></div>
                        @endauth
                    @endif
                    <x-share :url="url()->current()" :title="$listing->title" class="justify-center" />
                    </div>
                @endif

                @if (! $isOwner && $listing->status->isPublic())
                    <div x-data="{ open: false }" class="text-center">
                        <button type="button" x-on:click="open = true" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-brand-red">
                            <flux:icon.flag variant="micro" /> {{ __('Report this ad') }}
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/40 p-4 backdrop-blur-sm sm:items-center" x-on:keydown.escape.window="open = false">
                            <div class="w-full max-w-sm rounded-3xl bg-white p-6 text-start shadow-2xl dark:bg-zinc-900" x-on:click.outside="open = false">
                                @auth
                                    <form method="POST" action="{{ route('reports.listing', $listing->id) }}" class="space-y-4">
                                        @csrf
                                        <p class="font-display text-2xl">{{ __('Report this ad') }}</p>
                                        <p class="text-sm text-zinc-500">{{ __('Our team reviews reports within a few hours. The seller will not know who reported.') }}</p>
                                        <flux:select name="reason" :label="__('What is wrong?')" required>
                                            <option value="">{{ __('Choose…') }}</option>
                                            @foreach (\App\Modules\Trust\Enums\ReportReason::options() as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </flux:select>
                                        <flux:textarea name="details" rows="3" :label="__('Anything else? (optional)')" maxlength="2000" />
                                        <div class="flex justify-end gap-2">
                                            <flux:button type="button" variant="ghost" x-on:click="open = false">{{ __('Cancel') }}</flux:button>
                                            <flux:button type="submit" variant="danger">{{ __('Send report') }}</flux:button>
                                        </div>
                                    </form>
                                @else
                                    <p class="font-display text-2xl">{{ __('Report this ad') }}</p>
                                    <p class="mt-2 text-sm text-zinc-500">{{ __('Log in so we can follow up if needed.') }}</p>
                                    <flux:button variant="primary" class="mt-4 w-full" :href="route('login')">{{ __('Log in') }}</flux:button>
                                @endauth
                            </div>
                        </div>
                    </div>
                @endif

                <div class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 text-sm dark:border-zinc-800 dark:bg-zinc-950">
                    <p class="flex items-center gap-2 font-semibold"><flux:icon.shield-check class="size-5 text-trust" /> {{ __('Stay safe') }}</p>
                    <ul class="mt-2 list-disc space-y-1 ps-5 text-zinc-600 dark:text-zinc-300">
                        <li>{{ __('Meet in a public place and see the item or room first.') }}</li>
                        <li>{{ __('Never pay a deposit by Zelle, gift card or wire before a viewing.') }}</li>
                        <li>{{ __('Be wary of anyone who overpays and asks for money back.') }}</li>
                    </ul>
                </div>
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="similar-heading" class="mt-14">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="similar-heading" class="font-display text-2xl">{{ __('More like this') }}</h2>
                    <a href="{{ route('listings.category', [$metroSlug, $rootSlug, $childSlug]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-red">{{ __('See all') }} <flux:icon.arrow-right variant="micro" class="fa-flip-rtl" /></a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
                    @foreach ($similar as $other)
                        <div data-reveal>@include('listings::partials.card', ['listing' => $other])</div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts::public>
