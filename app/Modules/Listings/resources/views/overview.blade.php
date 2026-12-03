@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
@php
    $quick = [
        ['jobs', 'briefcase', __('Job'), __('Hire or share an opening')],
        ['services', 'wrench-screwdriver', __('Service'), __('Offer what you do')],
        ['housing', 'home-modern', __('Room or home'), __('Rent or find a roommate')],
        ['for-sale', 'shopping-bag', __('Something to sell'), __('Furniture, cars, phones')],
        ['events', 'calendar-days', __('Event'), __('Shows, classes, meetups')],
    ];
    $todo = array_filter([
        $unread ? ['chat-bubble-left-right', trans_choice(':count new message|:count new messages', $unread), route('inbox'), __('Read')] : null,
        $drafts ? ['pencil-square', trans_choice(':count draft is not published|:count drafts are not published', $drafts), route('listings.mine', ['status' => 'draft']), __('Finish')] : null,
        $expiring ? ['clock', trans_choice(':count post ends within 5 days|:count posts end within 5 days', $expiring), route('listings.mine', ['status' => 'live']), __('See')] : null,
        $expired ? ['arrow-path', trans_choice(':count post has expired|:count posts have expired', $expired), route('listings.mine', ['status' => 'expired']), __('Renew')] : null,
        ! $user->phone_verified_at ? ['phone', __('Verify your phone so people trust your posts'), route('phone.edit'), __('Verify')] : null,
    ]);
    $numbers = [
        [__('Live posts'), $live, __(':open of :limit used', ['open' => $open, 'limit' => $user->liveAdLimit()]), route('listings.mine', ['status' => 'live'])],
        [__('Views, last 14 days'), number_format($views), __('Across all your posts'), route('listings.mine')],
        [__('New messages'), $unread, __('From people who saw your posts'), route('inbox')],
        [__('Boost credits'), $credits, __('Use them to get seen first'), route('billing.index')],
    ];
@endphp

<x-layouts::app :title="__('Overview')">
    <div class="flex flex-col gap-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="xl" level="1">{{ __('Hello, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</flux:heading>
                <flux:text class="mt-1">{{ __('Your posts, messages and promotions in one place.') }}</flux:text>
            </div>
            <flux:button variant="primary" icon="plus" :href="route('listings.create')">{{ __('Post an ad') }}</flux:button>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-[var(--radius-card)] border border-trust/30 bg-trust-soft px-4 py-3 text-sm text-trust dark:bg-trust/15 dark:text-green-300">{{ session('status') }}</div>
        @endif

        <dl class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach ($numbers as [$label, $value, $hint, $url])
                <a href="{{ $url }}" class="rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 transition hover:border-brand-red/50 dark:border-zinc-800 dark:bg-zinc-950">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-semibold tabular-nums">{{ $value }}</dd>
                    <dd class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</dd>
                </a>
            @endforeach
        </dl>

        <section>
            <flux:heading size="lg" level="2">{{ __('What do you want to post?') }}</flux:heading>
            <div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                @foreach ($quick as [$type, $icon, $label, $hint])
                    <a href="{{ route('listings.create', ['type' => $type]) }}" class="group rounded-[var(--radius-card)] border border-zinc-200 bg-white p-4 transition hover:border-brand-red/50 dark:border-zinc-800 dark:bg-zinc-950">
                        <flux:icon :icon="$icon" class="size-6 text-brand-red" />
                        <p class="mt-3 font-semibold group-hover:text-brand-red">{{ $label }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($todo !== [])
            <section>
                <flux:heading size="lg" level="2">{{ __('Needs your attention') }}</flux:heading>
                <ul class="mt-3 divide-y divide-zinc-200 rounded-[var(--radius-card)] border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                    @foreach ($todo as [$icon, $text, $url, $action])
                        <li class="flex items-center gap-3 p-3">
                            <flux:icon :icon="$icon" variant="mini" class="shrink-0 text-amber-600" />
                            <span class="min-w-0 flex-1 text-sm">{{ $text }}</span>
                            <flux:button size="sm" :href="$url">{{ $action }}</flux:button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg" level="2">{{ __('Your latest posts') }}</flux:heading>
                <a href="{{ route('listings.mine') }}" class="text-sm font-semibold text-brand-red hover:underline">{{ __('See all') }}</a>
            </div>
            <div class="mt-3">
                @if ($listings->isEmpty())
                    <p class="rounded-[var(--radius-card)] border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">{{ __('You have not posted anything yet. Choose a type above: it takes about a minute and is free.') }}</p>
                @else
                    @include('listings::partials.my-posts-list')
                @endif
            </div>
        </section>

        <section>
            <flux:heading size="lg" level="2">{{ __('Reach more people') }}</flux:heading>
            <div class="mt-3 grid gap-3 lg:grid-cols-3">
                <div class="flex flex-col rounded-[var(--radius-card)] bg-brand-gradient p-5 text-white lg:col-span-1">
                    <flux:icon.microphone class="size-7" />
                    <p class="mt-3 text-lg font-semibold">{{ __('Advertise on FunAsia Radio') }}</p>
                    <p class="mt-1 flex-1 text-sm text-white/90">{{ __('Upload your voice ad or let us record it. You pay only after we approve it.') }}</p>
                    <a href="{{ route('radio-ads.create') }}" class="mt-4 inline-flex w-fit rounded-lg bg-white px-4 py-2 text-sm font-semibold text-brand-red">{{ __('Book a radio ad') }}</a>
                </div>
                <div class="flex flex-col rounded-[var(--radius-card)] border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <flux:icon.star class="size-7 text-amber-500" />
                    <p class="mt-3 text-lg font-semibold">FunAsia Plus</p>
                    <p class="mt-1 flex-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $isPlus ? __('Active until :date.', ['date' => $user->plus_until->isoFormat('LL')]) : __(':count live ads, free bumps every month, every ad highlighted.', ['count' => config('funasia.listings.plus_live_ads')]) }}</p>
                    <flux:button class="mt-4 w-fit" :href="route($isPlus ? 'billing.index' : 'billing.plus')">{{ $isPlus ? __('Manage') : __('See Plus') }}</flux:button>
                </div>
                <div class="flex flex-col rounded-[var(--radius-card)] border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <flux:icon.building-storefront class="size-7 text-teal-600" />
                    <p class="mt-3 text-lg font-semibold">{{ __('Have a business?') }}</p>
                    <p class="mt-1 flex-1 text-sm text-zinc-600 dark:text-zinc-300">{{ __('List it in the directory for free and get customer requests.') }}</p>
                    <flux:button class="mt-4 w-fit" :href="route('businesses.mine')">{{ __('My business') }}</flux:button>
                </div>
            </div>
        </section>
    </div>
</x-layouts::app>
