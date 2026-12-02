<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Privacy')" :subheading="__('Your data, your choice. We never sell or share your personal information.')">
        <div class="space-y-8">
            <div>
                <flux:heading size="sm">{{ __('Download my data') }}</flux:heading>
                <flux:text class="mt-1">{{ __('A file with your profile, ads, messages you sent, questions, answers, businesses, purchases and reports.') }}</flux:text>
                <flux:button class="mt-3" icon="arrow-down-tray" wire:click="download">{{ __('Download (JSON)') }}</flux:button>
                @error('download') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <flux:heading size="sm">{{ __('Emails') }}</flux:heading>
                <flux:text class="mt-1">{{ __('We always send messages about your account, ads and chats. Everything else is optional.') }}</flux:text>
                <div class="mt-3">
                    <flux:switch wire:model.live="marketing" :label="__('Send me news and offers from FunAsia')" />
                    @if ($user->marketing_opt_in_at)
                        <flux:text class="mt-1 text-xs">{{ __('You agreed on :date. Switch off any time.', ['date' => $user->marketing_opt_in_at->isoFormat('LL')]) }}</flux:text>
                    @endif
                </div>
            </div>

            <div>
                <flux:heading size="sm">{{ __('Advertising and tracking') }}</flux:heading>
                <flux:text class="mt-1">{{ __('FunAsia uses no advertising or tracking cookies and never sells or shares your personal information, so there is nothing to switch off. Your browser’s Global Privacy Control signal is respected automatically.') }}</flux:text>
            </div>

            <div>
                <flux:heading size="sm">{{ __('Delete my account') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Removes your profile, ads, photos, chats, questions and answers.') }}</flux:text>
                <flux:button class="mt-3" variant="danger" icon="trash" :href="route('profile.edit')" wire:navigate>{{ __('Go to account deletion') }}</flux:button>
            </div>

            <flux:text class="text-xs">
                {{ __('Questions? Contact our :officer at :email.', ['officer' => config('funasia.legal.privacy_officer'), 'email' => config('funasia.legal.privacy_email')]) }}
                <a href="{{ route('legal.privacy') }}" class="underline">{{ __('Privacy policy') }}</a>
            </flux:text>
        </div>
    </x-pages::settings.layout>
</section>
