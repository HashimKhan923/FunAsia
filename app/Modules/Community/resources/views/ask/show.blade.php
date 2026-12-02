@php
    $user = auth()->user();
    $isAsker = $user && $user->id === $question->user_id;
@endphp

<x-layouts::public :title="$question->title" :description="$question->body ?: __('A question on Ask the community.')">
    <x-page-hero compact icon="chat-bubble-left-right" tone="violet" :title="$question->title">
        <x-slot:top>
            <a href="{{ route('ask.index') }}" class="hover:text-white">{{ __('Ask the community') }}</a>
            <flux:icon.chevron-right variant="micro" class="inline rtl:rotate-180" />
            <a href="{{ route('ask.index', ['topic' => $question->topic->value]) }}" class="font-semibold text-white hover:underline">{{ $question->topic->label() }}</a>
        </x-slot:top>
        {{ __('Asked by :name', ['name' => $question->user->name ?? __('a member')]) }} · {{ $question->created_at?->diffForHumans() }}
    </x-page-hero>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">

        @if (session('status'))
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        <article class="mt-4">
            @if ($question->body)
                <div data-reveal class="whitespace-pre-line rounded-2xl border border-zinc-200 bg-white p-5 leading-relaxed dark:border-zinc-800 dark:bg-zinc-950">{{ $question->body }}</div>
            @endif
            <x-share :url="$question->url()" :title="$question->title" class="mt-4" />
            @auth
                @unless ($isAsker)
                    @include('community::ask.report', ['action' => route('ask.report', $question), 'label' => __('Report question')])
                @endunless
            @endauth
        </article>

        <h2 class="mt-10 font-display text-2xl">{{ trans_choice(':count answer|:count answers', $answers->count()) }}</h2>

        <ul class="mt-4 space-y-4">
            @foreach ($answers as $answer)
                <li id="answer-{{ $answer->id }}" data-reveal @class(['scroll-mt-24 rounded-2xl border bg-white p-5 dark:bg-zinc-950',
                    'border-emerald-300 ring-1 ring-emerald-300 dark:border-emerald-800 dark:ring-emerald-800' => $question->accepted_answer_id === $answer->id,
                    'border-zinc-200 dark:border-zinc-800' => $question->accepted_answer_id !== $answer->id])>
                    @if ($question->accepted_answer_id === $answer->id)
                        <p class="mb-2 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"><flux:icon.check-circle variant="micro" /> {{ __('Solved it') }}</p>
                    @endif
                    <div class="whitespace-pre-line leading-relaxed">{{ $answer->body }}</div>
                    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-zinc-500">
                        <span>{{ $answer->user->name ?? __('Member') }} · {{ $answer->created_at?->diffForHumans() }}</span>
                        <span class="flex-1"></span>
                        @auth
                            @if ($user->id !== $answer->user_id)
                                <form method="POST" action="{{ route('ask.helpful', $answer) }}">
                                    @csrf
                                    <button type="submit" @class(['fa-press inline-flex items-center gap-1 rounded-full px-3 py-1 font-medium transition',
                                        'bg-brand-red text-white' => in_array($answer->id, $voted, true),
                                        'border border-zinc-200 hover:border-brand-red hover:text-brand-red dark:border-zinc-700' => ! in_array($answer->id, $voted, true)])
                                        aria-pressed="{{ in_array($answer->id, $voted, true) ? 'true' : 'false' }}">
                                        <flux:icon.hand-thumb-up variant="micro" /> {{ __('Helpful') }} · {{ $answer->helpful_count }}
                                    </button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1"><flux:icon.hand-thumb-up variant="micro" /> {{ $answer->helpful_count }}</span>
                            @endif
                            @if ($isAsker)
                                <form method="POST" action="{{ route('ask.accept', $answer) }}">
                                    @csrf
                                    <button type="submit" class="font-medium text-emerald-700 hover:underline dark:text-emerald-300">
                                        {{ $question->accepted_answer_id === $answer->id ? __('Unmark') : __('This solved it') }}
                                    </button>
                                </form>
                            @endif
                            @if ($user->id !== $answer->user_id)
                                @include('community::ask.report', ['action' => route('ask.answer.report', $answer), 'label' => __('Report')])
                            @endif
                        @else
                            <span class="inline-flex items-center gap-1"><flux:icon.hand-thumb-up variant="micro" /> {{ $answer->helpful_count }}</span>
                        @endauth
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-8 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
            @auth
                <form method="POST" action="{{ route('ask.answer.store', $question) }}" class="space-y-3">
                    @csrf
                    <flux:textarea name="body" :label="__('Your answer')" rows="4" required minlength="5" maxlength="5000">{{ old('body') }}</flux:textarea>
                    <flux:button type="submit" variant="primary">{{ __('Post answer') }}</flux:button>
                </form>
            @else
                <p class="text-sm">{{ __('Know the answer?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-red hover:underline">{{ __('Log in to help') }}</a></p>
            @endauth
        </div>
    </div>
</x-layouts::public>
