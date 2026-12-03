{{-- Advertise band: radio, website, events. <x-hub::advertise /> --}}
@php($contact = config('funasia.contact'))
<section {{ $attributes->merge(['class' => 'bg-zinc-900 text-white dark:bg-zinc-950']) }} aria-labelledby="advertise-heading">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[1fr_1.2fr] lg:items-center">
        <div data-reveal>
            <h2 id="advertise-heading" class="font-display text-4xl leading-tight sm:text-5xl">{{ __('Put your business on air') }}</h2>
            <p class="mt-4 max-w-md text-lg text-white/80">{{ __('One team for radio, website and event advertising. Tell us your goal and we build the plan.') }}</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('radio-ads.info') }}" class="fa-press rounded-xl bg-brand-saffron px-6 py-3 font-semibold text-zinc-900 transition hover:bg-white">{{ __('See prices and book') }}</a>
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $contact['sales_phone']) }}" class="fa-press inline-flex items-center gap-2 rounded-xl border border-white/30 px-6 py-3 font-semibold transition hover:border-white"><flux:icon.phone variant="mini" /> {{ $contact['sales_phone'] }}</a>
            </div>
            <p class="mt-4 text-sm text-white/70"><a href="mailto:{{ $contact['sales_email'] }}" class="underline hover:text-white">{{ $contact['sales_email'] }}</a></p>
        </div>
        <ul class="divide-y divide-white/15 border-y border-white/15">
            @foreach ([
                ['microphone', __('Radio'), __('Your voice ad on air and before the live stream. Send a recording or let us record it.')],
                ['computer-desktop', __('Website'), __('Banners on the home page, news and listings, in the cities you choose.')],
                ['ticket', __('Events'), __('List your event and sell tickets to the people who listen.')],
            ] as [$icon, $label, $text])
                <li data-reveal class="flex gap-5 py-5">
                    <flux:icon :icon="$icon" class="size-7 shrink-0 text-brand-saffron" />
                    <div><p class="text-lg font-semibold">{{ $label }}</p><p class="mt-1 text-white/75">{{ $text }}</p></div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
