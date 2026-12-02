<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Phone')" :subheading="__('Verify your mobile number to earn the Phone verified badge. Your number is never shown on FunAsia.')">
        <div class="space-y-6" x-data x-on:phone-verified.window="window.faCelebrate && window.faCelebrate()">
            @if ($user->phone_verified_at)
                <div class="flex items-center gap-3 rounded-2xl border border-trust/30 bg-trust-soft p-4 dark:bg-trust/15">
                    <flux:icon.check-badge class="size-8 text-trust" />
                    <div>
                        <p class="font-semibold text-trust">{{ __('Phone verified') }}</p>
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">
                            {{ __('Ending in :digits, verified :when.', ['digits' => substr((string) $user->phone, -4), 'when' => $user->phone_verified_at->diffForHumans()]) }}
                        </p>
                    </div>
                </div>
                <flux:text>{{ __('Changed your number? Verify the new one below.') }}</flux:text>
            @endif

            @if ($pendingPhone === null)
                <form wire:submit="sendCode" class="space-y-4">
                    <flux:input wire:model="phone" type="tel" autocomplete="tel" inputmode="tel" icon="device-phone-mobile"
                                :label="__('Mobile number (US or Canada)')" placeholder="(214) 555-0147" />
                    <flux:button type="submit" variant="primary">{{ __('Send code') }}</flux:button>
                </form>
            @else
                <form wire:submit="confirm" class="space-y-4">
                    <flux:text>{{ __('We sent a 6-digit code to the number ending in :digits. It expires in 10 minutes.', ['digits' => substr($pendingPhone, -4)]) }}</flux:text>
                    <flux:input wire:model="code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" :label="__('Code')" placeholder="123456" class="max-w-40 tracking-[0.4em]" />
                    <div class="flex items-center gap-3">
                        <flux:button type="submit" variant="primary">{{ __('Verify') }}</flux:button>
                        <flux:button type="button" variant="ghost" wire:click="changeNumber">{{ __('Use a different number') }}</flux:button>
                    </div>
                </form>
            @endif
        </div>
    </x-pages::settings.layout>
</section>
