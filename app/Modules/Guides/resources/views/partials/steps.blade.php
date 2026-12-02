{{-- Numbered guide steps with a jump list. Expects $sections from Guide::sections(). --}}
<div class="grid gap-8 lg:grid-cols-[15rem_1fr]">
    <nav aria-label="{{ __('Steps') }}" class="hidden lg:block">
        <ol class="sticky top-32 space-y-1 text-sm">
            @foreach ($sections as $section)
                <li><a href="#{{ $section['id'] }}" class="flex gap-2 rounded-lg px-2 py-1.5 text-zinc-600 transition hover:bg-white hover:text-brand-red dark:text-zinc-300 dark:hover:bg-zinc-900">
                    <span class="tabular-nums text-zinc-400">{{ $loop->iteration }}.</span> {{ $section['title'] }}
                </a></li>
            @endforeach
        </ol>
    </nav>
    <ol class="relative space-y-5 border-s-2 border-dashed border-brand-red/25 ps-8">
        @foreach ($sections as $section)
            <li id="{{ $section['id'] }}" data-reveal class="relative scroll-mt-24">
                <span class="absolute -start-[2.85rem] top-4 grid size-9 place-items-center rounded-full bg-brand-gradient font-display text-lg text-white shadow-md shadow-brand-red/25">{{ $loop->iteration }}</span>
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                    <h2 class="font-display text-2xl">{{ $section['title'] }}</h2>
                    <div class="fa-prose mt-2 text-zinc-700 dark:text-zinc-300">{!! $section['html'] !!}</div>
                </div>
            </li>
        @endforeach
    </ol>
</div>
