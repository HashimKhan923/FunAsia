@php
    use App\Modules\Community\Enums\Topic;
@endphp

<x-layouts::public :title="__('Ask a question')">
    <x-page-hero compact icon="chat-bubble-left-right" tone="violet" :title="__('Ask a question')">
        {{ __('Be specific and kind. Never share your passport, SIN/SSN or bank details here.') }}
    </x-page-hero>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">

        <form method="POST" action="{{ route('ask.store') }}" class="mt-8 space-y-5">
            @csrf
            <flux:select name="topic" :label="__('Topic')" required>
                <option value="">{{ __('Choose…') }}</option>
                @foreach (Topic::cases() as $topic)
                    <option value="{{ $topic->value }}" @selected(old('topic') === $topic->value)>{{ $topic->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input name="title" :label="__('Your question')" :value="old('title')" required minlength="10" maxlength="160"
                        :placeholder="__('E.g. Which documents do I need to renew my passport in Toronto?')" />
            <flux:textarea name="body" :label="__('Details (optional)')" rows="5" maxlength="5000">{{ old('body') }}</flux:textarea>
            <div class="flex gap-3">
                <flux:button type="submit" variant="primary">{{ __('Post question') }}</flux:button>
                <flux:button :href="route('ask.index')" variant="ghost">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    </div>
</x-layouts::public>
