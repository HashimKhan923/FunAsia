<x-layouts::public :title="$podcast->title" :description="$podcast->description" :image="$podcast->image_url">
    <section class="relative isolate overflow-hidden bg-zinc-950 text-white">
        {{-- The show's own artwork, blurred, behind the header --}}
        @if ($podcast->image_url)
            <img src="{{ $podcast->image_url }}" alt="" referrerpolicy="no-referrer" onerror="this.remove()" class="absolute inset-0 -z-20 size-full scale-125 object-cover opacity-50 blur-3xl">
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-zinc-950/90 via-zinc-950/70 to-zinc-950/40"></div>
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 pb-10 pt-10 sm:flex-row sm:items-end sm:px-6">
            <div class="relative size-40 shrink-0 overflow-hidden rounded-3xl bg-brand-gradient shadow-2xl">
                @if ($podcast->image_url)<img src="{{ $podcast->image_url }}" alt="" class="size-full object-cover" onerror="this.remove()" referrerpolicy="no-referrer">@endif
            </div>
            <div class="min-w-0">
                <a href="{{ route('hub.podcasts', ['group' => $podcast->group]) }}" class="inline-flex items-center gap-1 text-sm text-white/70 hover:text-white"><flux:icon.arrow-left variant="micro" class="fa-flip-rtl" /> {{ __('Podcasts') }}</a>
                <h1 data-hero-title class="mt-2 font-display text-3xl sm:text-5xl">{{ $podcast->title }}</h1>
                @if ($podcast->author)<p data-hero-fade class="mt-1 text-white/75">{{ $podcast->author }}</p>@endif
                @if ($episodes->isNotEmpty())
                    <flux:button data-hero-fade variant="primary" icon="play" class="mt-4" x-data x-on:click="$dispatch('radio-play', @js($episodes->first()->playerPayload()))">{{ __('Play latest') }}</flux:button>
                @endif
                <x-share data-hero-fade :url="route('hub.podcast', $podcast)" :title="$podcast->title" class="mt-4 [&_span]:text-white/70" />
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        @if ($podcast->description)
            <p class="mb-6 max-w-3xl text-zinc-600 dark:text-zinc-300">{{ $podcast->description }}</p>
        @endif
        <ul class="space-y-3">
            @foreach ($episodes as $episode)
                <li data-reveal>@include('hub::podcasts.episode', ['episode' => $episode])</li>
            @endforeach
        </ul>
        @if ($podcast->link)
            <p class="mt-8 text-xs text-zinc-500">{{ __('From') }} <a href="{{ $podcast->link }}" class="underline" target="_blank" rel="noopener nofollow">{{ parse_url($podcast->link, PHP_URL_HOST) }}</a>. {{ __('Titles and artwork belong to the publisher.') }}</p>
        @endif
    </div>
</x-layouts::public>
