<x-layouts::public :title="$title">
    <x-page-hero compact icon="scale" tone="zinc" :title="$title" :crumb="$title">
        {{ __('Effective :date', ['date' => \Carbon\Carbon::parse(config('funasia.legal.effective'))->isoFormat('LL')]) }}
        <x-slot:below>
            <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 text-sm sm:mx-0 sm:px-0" aria-label="{{ __('Legal') }}">
                @foreach ($pages as $key => $label)
                    <a href="{{ route('legal.'.$key) }}" @if ($page === $key) aria-current="page" @endif
                       @class(['shrink-0 rounded-full px-3.5 py-1.5 font-medium transition',
                           'bg-white text-zinc-900 shadow' => $page === $key,
                           'bg-white/15 text-white ring-1 ring-white/25 hover:bg-white hover:text-brand-red' => $page !== $key])>{{ __($label) }}</a>
                @endforeach
            </nav>
        </x-slot:below>
    </x-page-hero>

    <div class="mx-auto grid max-w-5xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[14rem_1fr]">
        @if (count($document['sections']) > 2)
            <nav aria-label="{{ __('On this page') }}" class="hidden lg:block">
                <ul class="sticky top-32 space-y-1 text-sm">
                    @foreach ($document['sections'] as $section)
                        <li><a href="#{{ $section['id'] }}" class="block rounded-lg px-2 py-1 text-zinc-600 hover:bg-white hover:text-brand-red dark:text-zinc-300 dark:hover:bg-zinc-900">{{ $section['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <article class="fa-prose min-w-0 max-w-3xl text-zinc-700 dark:text-zinc-300">
            @if (session('status'))
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            <div class="text-lg">{!! $document['intro'] !!}</div>
            @foreach ($document['sections'] as $section)
                <h2 id="{{ $section['id'] }}" class="mb-2 mt-8 scroll-mt-24 font-display text-2xl text-zinc-900 dark:text-white">{{ $section['title'] }}</h2>
                {!! $section['html'] !!}
            @endforeach

            @if ($page === 'copyright')
                @include('legal::copyright-form')
            @endif
        </article>
    </div>
</x-layouts::public>
