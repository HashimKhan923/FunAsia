@php
    use App\Modules\Community\Enums\Topic;

    $active = $filters['topic'] ?? null;
    $chip = 'fa-press inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium transition';
    $on = 'bg-brand-red text-white shadow-md shadow-brand-red/25';
    $off = 'bg-zinc-100 text-zinc-700 hover:text-brand-red dark:bg-zinc-800 dark:text-zinc-200';
@endphp

<x-layouts::public :title="__('Ask the community')">
    <x-page-hero photo="page-ask" icon="chat-bubble-left-right" tone="violet" :title="__('Ask the community')" :crumb="__('Ask the community')">
        {{ __('New to the city or stuck with paperwork? Ask people who have been through it.') }}
        <x-slot:actions>
            <a href="{{ route('ask.create') }}" class="fa-press inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold shadow-lg shadow-brand-red/30 transition hover:bg-brand-red-dark"><flux:icon.plus variant="mini" /> {{ __('Ask a question') }}</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="{{ __('Topics') }}">
            <a href="{{ route('ask.index', array_filter([...$filters, 'topic' => null])) }}" @class([$chip, $active === null ? $on : $off])>{{ __('All topics') }}</a>
            @foreach (Topic::cases() as $topic)
                <a href="{{ route('ask.index', array_filter([...$filters, 'topic' => $topic->value])) }}" @class([$chip, $active === $topic->value ? $on : $off])>
                    <flux:icon :name="$topic->icon()" variant="micro" /> {{ $topic->label() }}
                </a>
            @endforeach
        </nav>

        <form method="GET" class="mt-4 flex flex-wrap items-center gap-3">
            @if ($active)<input type="hidden" name="topic" value="{{ $active }}">@endif
            <div class="min-w-48 flex-1"><flux:input name="q" :value="$filters['q'] ?? ''" icon="magnifying-glass" :placeholder="__('Search questions')" :aria-label="__('Search')" /></div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="unanswered" value="1" @checked($filters['unanswered'] ?? false) class="rounded border-zinc-300 text-brand-red focus:ring-brand-red"> {{ __('Unanswered') }}
            </label>
            <flux:button type="submit">{{ __('Search') }}</flux:button>
        </form>

        @if ($questions->isEmpty())
            <div class="mt-8 flex flex-col items-center gap-3 rounded-3xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-950">
                <flux:icon.chat-bubble-left-right class="size-8 text-brand-red" />
                <p class="font-semibold">{{ __('No questions here yet') }}</p>
                <flux:button variant="primary" :href="route('ask.create')">{{ __('Be the first to ask') }}</flux:button>
            </div>
        @else
            <ul class="mt-6 divide-y divide-zinc-100 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-900 dark:border-zinc-800 dark:bg-zinc-950">
                @foreach ($questions as $question)
                    <li data-reveal>
                        <a href="{{ $question->url() }}" class="group flex gap-4 p-4 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                            <div @class(['grid w-14 shrink-0 place-items-center rounded-xl py-2 text-center',
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $question->accepted_answer_id,
                                'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $question->accepted_answer_id])>
                                <span class="font-display text-xl leading-none">{{ $question->answers_count }}</span>
                                <span class="text-[0.65rem]">{{ trans_choice('answer|answers', $question->answers_count) }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold group-hover:text-brand-red">{{ $question->title }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500">{{ $question->topic->label() }} · {{ $question->user->name ?? __('Member') }} · {{ $question->created_at?->diffForHumans() }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $questions->links() }}</div>
        @endif
    </div>
</x-layouts::public>
