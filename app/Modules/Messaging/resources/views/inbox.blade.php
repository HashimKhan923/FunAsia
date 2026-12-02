@php
    use App\Modules\Messaging\Enums\MessageType;
    use App\Modules\Messaging\Enums\OfferStatus;

    $me = auth()->id();
    $active = $this->active;
    $listing = $active ? ($this->listings[$active->listing_id] ?? null) : null;
    $other = $active ? ($this->people[$active->otherPartyId($me)] ?? null) : null;
    $iAmSeller = $active?->isSeller($me) ?? false;
    $money = fn (?int $cents) => \Illuminate\Support\Number::currency(($cents ?? 0) / 100, in: $listing->currency ?? 'USD', precision: 0);
    $quick = $iAmSeller
        ? [__('Yes, it is still available.'), __('When would you like to see it?'), __('Sorry, it is no longer available.')]
        : [__('Is this still available?'), __('Can I see it this week?'), __('What is your best price?')];
@endphp

<div class="-mx-4 -my-4 sm:mx-0 sm:my-0">
    <div class="grid h-[calc(100dvh-7rem)] min-h-[30rem] overflow-hidden border-zinc-200 bg-white sm:rounded-3xl sm:border lg:h-[calc(100dvh-5rem)] lg:grid-cols-[22rem_1fr] dark:border-zinc-800 dark:bg-zinc-950">

        {{-- ===================== Conversation list ===================== --}}
        <aside @class(['flex min-h-0 flex-col border-zinc-200 lg:border-e dark:border-zinc-800', 'max-lg:hidden' => $active !== null])>
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <h1 class="font-display text-2xl">{{ __('Inbox') }}</h1>
                <span class="text-xs text-zinc-500">{{ trans_choice(':count chat|:count chats', $this->conversations->count()) }}</span>
            </div>

            <ul class="min-h-0 flex-1 overflow-y-auto">
                @forelse ($this->conversations as $conversation)
                    @php
                        $item = $this->listings[$conversation->listing_id] ?? null;
                        $person = $this->people[$conversation->otherPartyId($me)] ?? null;
                        $unread = $conversation->id !== $active?->id && $conversation->hasUnreadFor($me);
                        $last = $conversation->latestMessage;
                        $snippet = match ($last?->type) {
                            MessageType::Offer => __('Offer: :amount', ['amount' => \Illuminate\Support\Number::currency(($last->offer_cents ?? 0) / 100, in: $item->currency ?? 'USD', precision: 0)]),
                            default => $last?->body,
                        };
                    @endphp
                    <li wire:key="conv-{{ $conversation->id }}">
                        <a href="{{ route('inbox', $conversation->id) }}" wire:navigate
                           @class([
                               'flex gap-3 border-b border-zinc-100 px-4 py-3 transition hover:bg-zinc-50 dark:border-zinc-900 dark:hover:bg-zinc-900',
                               'bg-brand-red/5 dark:bg-brand-red/10' => $conversation->id === $active?->id,
                           ])>
                            <div class="size-12 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                                @if ($item?->thumbUrl) <img src="{{ $item->thumbUrl }}" alt="" class="size-full object-cover"> @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p @class(['truncate text-sm', 'font-bold' => $unread, 'font-medium' => ! $unread])>{{ $person?->name ?? __('FunAsia member') }}</p>
                                    <time class="shrink-0 text-[11px] text-zinc-400">{{ $conversation->last_message_at?->diffForHumans(short: true) }}</time>
                                </div>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $item?->title }}</p>
                                <p @class(['truncate text-sm', 'font-semibold text-zinc-900 dark:text-white' => $unread, 'text-zinc-500 dark:text-zinc-400' => ! $unread])>
                                    @if ($last?->sender_id === $me) <span class="text-zinc-400">{{ __('You:') }}</span> @endif {{ $snippet }}
                                </p>
                            </div>
                            @if ($unread) <span class="fa-live-dot mt-2 size-2.5 shrink-0 rounded-full bg-brand-red" aria-label="{{ __('Unread') }}"></span> @endif
                        </a>
                    </li>
                @empty
                    <li class="flex flex-col items-center gap-3 px-6 py-16 text-center">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-red/10 text-brand-red"><flux:icon.chat-bubble-left-right class="size-7" /></span>
                        <p class="font-semibold">{{ __('No messages yet') }}</p>
                        <p class="text-sm text-zinc-500">{{ __('When you message a seller, or someone asks about your ad, the chat appears here.') }}</p>
                        <flux:button variant="primary" :href="route('listings.browse', 'near-me')">{{ __('Browse ads') }}</flux:button>
                    </li>
                @endforelse
            </ul>
        </aside>

        {{-- ===================== Thread ===================== --}}
        <section @class(['flex min-h-0 flex-col', 'max-lg:hidden' => $active === null])
                 @if ($active) wire:poll.4s.visible="refreshThread" @endif>
            @if ($active === null)
                <div class="m-auto flex max-w-sm flex-col items-center gap-3 p-8 text-center">
                    <span class="flex size-16 items-center justify-center rounded-3xl bg-brand-gradient text-white shadow-lg shadow-brand-red/25"><flux:icon.chat-bubble-oval-left-ellipsis class="size-8" /></span>
                    <p class="font-display text-2xl">{{ __('Your conversations') }}</p>
                    <p class="text-sm text-zinc-500">{{ __('Pick a chat on the left. Your phone number and email stay private.') }}</p>
                </div>
            @else
                {{-- Header --}}
                <header class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <a href="{{ route('inbox') }}" wire:navigate class="rounded-full p-1.5 text-zinc-500 hover:bg-zinc-100 lg:hidden dark:hover:bg-zinc-800" aria-label="{{ __('Back to inbox') }}"><flux:icon.arrow-left /></a>
                    <a href="{{ $listing?->url }}" class="size-11 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                        @if ($listing?->thumbUrl) <img src="{{ $listing->thumbUrl }}" alt="" class="size-full object-cover"> @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <a href="{{ $listing?->url }}" class="block truncate font-semibold hover:text-brand-red">{{ $listing?->title }}</a>
                        <p class="flex items-center gap-1.5 truncate text-xs text-zinc-500">
                            {{ $listing?->priceLabel }} @if ($listing?->priceLabel) · @endif {{ $other?->name }}
                            @if ($other?->phone_verified_at)
                                <span class="inline-flex items-center gap-0.5 text-trust"><flux:icon.check-badge variant="micro" /> {{ __('Phone verified') }}</span>
                            @endif
                            @unless ($listing?->isLive) <span class="rounded bg-zinc-100 px-1.5 text-zinc-500 dark:bg-zinc-800">{{ __('Ad closed') }}</span> @endunless
                        </p>
                    </div>

                    <flux:dropdown position="bottom" align="end">
                        <flux:button variant="ghost" icon="ellipsis-vertical" :aria-label="__('More options')" />
                        <flux:menu>
                            <flux:menu.item icon="flag" x-on:click="$dispatch('open-report')">{{ __('Report') }}</flux:menu.item>
                            <flux:menu.item icon="no-symbol" wire:click="toggleBlock" variant="danger">{{ $this->blockedByMe ? __('Unblock') : __('Block') }}</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </header>

                {{-- Messages --}}
                <div class="min-h-0 flex-1 space-y-3 overflow-y-auto bg-zinc-50 px-4 py-5 dark:bg-zinc-900/40"
                     x-data x-init="$el.scrollTop = $el.scrollHeight"
                     x-on:message-sent.window="$nextTick(() => $el.scrollTo({ top: $el.scrollHeight, behavior: 'smooth' }))">
                    <p class="mx-auto max-w-md rounded-2xl bg-white px-4 py-2 text-center text-xs text-zinc-500 shadow-xs dark:bg-zinc-900">
                        <flux:icon.shield-check variant="micro" class="inline-block text-trust" />
                        {{ __('Meet in a public place and never pay before you have seen it in person.') }}
                    </p>

                    @foreach ($this->thread as $message)
                        @php $mine = $message->sender_id === $me; @endphp
                        <div wire:key="msg-{{ $message->id }}" class="fa-bubble-in">
                            @if ($message->type === MessageType::System)
                                <p class="mx-auto w-fit max-w-md rounded-full bg-zinc-200/70 px-3 py-1 text-center text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $message->body }}</p>
                            @elseif ($message->type === MessageType::Offer)
                                <div @class(['flex', 'justify-end' => $mine])>
                                    <div class="w-64 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        <div class="bg-brand-gradient px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white">{{ $mine ? __('Your offer') : __('Offer') }}</div>
                                        <div class="px-4 py-3">
                                            <p class="font-display text-3xl">{{ $money($message->offer_cents) }}</p>
                                            @if ($listing?->priceCents)
                                                <p class="text-xs text-zinc-500">{{ __('Asking :price', ['price' => $listing->priceLabel]) }}</p>
                                            @endif
                                            <p @class([
                                                'mt-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                                'bg-brand-saffron/20 text-zinc-700' => $message->offer_status === OfferStatus::Pending,
                                                'bg-trust-soft text-trust' => $message->offer_status === OfferStatus::Accepted,
                                                'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' => in_array($message->offer_status, [OfferStatus::Declined, OfferStatus::Withdrawn], true),
                                            ])>{{ $message->offer_status?->label() }}</p>
                                            @if ($iAmSeller && $message->offer_status === OfferStatus::Pending)
                                                <div class="mt-3 grid grid-cols-2 gap-2">
                                                    <flux:button size="sm" variant="primary" wire:click="respond({{ $message->id }}, true)">{{ __('Accept') }}</flux:button>
                                                    <flux:button size="sm" wire:click="respond({{ $message->id }}, false)">{{ __('Decline') }}</flux:button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div @class(['flex flex-col', 'items-end' => $mine, 'items-start' => ! $mine])>
                                    <div @class([
                                        'max-w-[80%] whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-[15px] shadow-xs',
                                        'rounded-br-md bg-brand-red text-white' => $mine,
                                        'rounded-bl-md bg-white text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => ! $mine,
                                    ])>{{ $message->body }}</div>
                                    <time class="mt-1 px-1 text-[11px] text-zinc-400">{{ $message->created_at->format('g:i A') }}</time>

                                    {{-- Scam shield: warnings only for the person receiving the message --}}
                                    @if (! $mine && $message->scamSignals() !== [])
                                        <div class="mt-1 max-w-[80%] rounded-xl border border-brand-saffron/60 bg-brand-saffron/10 px-3 py-2 text-xs text-zinc-700 dark:text-zinc-200" role="note">
                                            <p class="flex items-center gap-1 font-semibold"><flux:icon.exclamation-triangle variant="micro" class="text-brand-orange" /> {{ __('Scam shield') }}</p>
                                            @foreach ($message->scamSignals() as $signal)
                                                <p class="mt-0.5">{{ $signal->advice() }}</p>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Composer --}}
                <footer class="border-t border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950" x-data="{ offering: false }" x-on:offer-accepted.window="window.faCelebrate && window.faCelebrate()">
                    @if ($this->blockedEitherWay)
                        <p class="py-2 text-center text-sm text-zinc-500">{{ $this->blockedByMe ? __('You blocked this person. Unblock them to keep chatting.') : __('You cannot reply to this conversation.') }}</p>
                    @else
                        @if ($this->thread->count() < 4)
                            <div class="mb-2 flex gap-2 overflow-x-auto pb-1">
                                @foreach ($quick as $reply)
                                    <button type="button" wire:click="quickReply(@js($reply))" class="fa-press shrink-0 rounded-full border border-zinc-200 px-3 py-1.5 text-sm text-zinc-700 transition hover:border-brand-red hover:text-brand-red dark:border-zinc-700 dark:text-zinc-200">{{ $reply }}</button>
                                @endforeach
                            </div>
                        @endif

                        @if (! $iAmSeller && $listing?->isLive)
                            <form x-show="offering" x-cloak x-transition wire:submit="makeOffer" class="mb-2 flex items-center gap-2 rounded-2xl bg-zinc-50 p-2 dark:bg-zinc-900">
                                <flux:input wire:model="offer" type="number" min="1" step="1" inputmode="numeric" icon="currency-dollar" :placeholder="__('Your offer')" class="flex-1" :aria-label="__('Offer amount')" />
                                <flux:button type="submit" variant="primary">{{ __('Send offer') }}</flux:button>
                            </form>
                            @error('offer') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                        @endif

                        <form wire:submit="send" class="flex items-end gap-2">
                            @if (! $iAmSeller && $listing?->isLive)
                                <button type="button" x-on:click="offering = ! offering" class="fa-press rounded-xl border border-zinc-200 p-2.5 text-zinc-600 hover:border-brand-red hover:text-brand-red dark:border-zinc-700" aria-label="{{ __('Make an offer') }}" title="{{ __('Make an offer') }}">
                                    <flux:icon.currency-dollar />
                                </button>
                            @endif
                            <label for="chat-body" class="sr-only">{{ __('Message') }}</label>
                            <textarea id="chat-body" wire:model="body" rows="1" maxlength="{{ \App\Modules\Messaging\Actions\Chat::MAX_LENGTH }}"
                                      x-on:keydown.enter.prevent="if (! $event.shiftKey) $wire.send()"
                                      placeholder="{{ __('Write a message…') }}"
                                      class="max-h-32 min-h-11 flex-1 resize-none rounded-xl border border-zinc-200 bg-white px-4 py-2.5 outline-none transition focus:border-brand-red focus:ring-4 focus:ring-brand-red/15 dark:border-zinc-700 dark:bg-zinc-900"></textarea>
                            <button type="submit" class="fa-press rounded-xl bg-brand-red p-2.5 text-white shadow-md shadow-brand-red/25 transition hover:bg-brand-red-dark disabled:opacity-50" wire:loading.attr="disabled" aria-label="{{ __('Send') }}">
                                <flux:icon.paper-airplane />
                            </button>
                        </form>
                        @error('body') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    @endif
                </footer>

                {{-- Report dialog --}}
                <div x-data="{ open: false, sent: false }" x-on:open-report.window="open = true; sent = false" x-on:reported.window="sent = true" x-on:keydown.escape.window="open = false">
                    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/40 p-4 backdrop-blur-sm sm:items-center" x-transition.opacity>
                        <div class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl dark:bg-zinc-900" x-on:click.outside="open = false">
                            <template x-if="! sent">
                                <form wire:submit="report" class="space-y-4">
                                    <p class="font-display text-2xl">{{ __('Report :name', ['name' => $other?->name ?? __('this person')]) }}</p>
                                    <p class="text-sm text-zinc-500">{{ __('Our team reviews reports within a few hours. They will not know you reported them.') }}</p>
                                    <flux:select wire:model="reportReason" :label="__('What is wrong?')">
                                        <option value="">{{ __('Choose…') }}</option>
                                        @foreach (\App\Modules\Trust\Enums\ReportReason::options() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </flux:select>
                                    <div class="flex justify-end gap-2">
                                        <flux:button type="button" variant="ghost" x-on:click="open = false">{{ __('Cancel') }}</flux:button>
                                        <flux:button type="submit" variant="danger">{{ __('Send report') }}</flux:button>
                                    </div>
                                </form>
                            </template>
                            <template x-if="sent">
                                <div class="space-y-3 text-center">
                                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-trust-soft text-trust"><flux:icon.check /></span>
                                    <p class="font-semibold">{{ __('Thanks, we will take a look.') }}</p>
                                    <p class="text-sm text-zinc-500">{{ __('You can also block them from the menu.') }}</p>
                                    <flux:button x-on:click="open = false">{{ __('Close') }}</flux:button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>
