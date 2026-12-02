{{-- Share buttons: WhatsApp first (where the community talks), then the phone's share sheet, then copy link.
     <x-share :url="…" :title="…" /> --}}
@props(['url', 'title', 'compact' => false])
@php
    $text = $title.' '.$url;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}
     x-data="{ copied: false, canShare: !! navigator.share,
               async share() { try { await navigator.share({ title: @js($title), url: @js($url) }) } catch (e) {} },
               async copy() { try { await navigator.clipboard.writeText(@js($url)); this.copied = true; setTimeout(() => this.copied = false, 2000) } catch (e) {} } }">
    @unless ($compact)<span class="text-sm text-zinc-500">{{ __('Share') }}</span>@endunless
    <a href="https://wa.me/?text={{ rawurlencode($text) }}" target="_blank" rel="noopener"
       class="fa-press inline-flex items-center gap-1.5 rounded-full bg-[#25D366] px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-95">
        <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.4zM12 2C6.5 2 2 6.5 2 12c0 1.8.5 3.5 1.3 5L2 22l5.1-1.3c1.5.8 3.1 1.2 4.9 1.2 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3C4 15.1 3.6 13.6 3.6 12c0-4.6 3.8-8.4 8.4-8.4s8.4 3.8 8.4 8.4-3.8 8.2-8.4 8.2z"/></svg>
        WhatsApp
    </a>
    <button type="button" x-show="canShare" x-cloak x-on:click="share()"
            class="fa-press inline-flex items-center gap-1.5 rounded-full border border-zinc-200 px-3 py-1.5 text-sm font-medium transition hover:border-brand-red hover:text-brand-red dark:border-zinc-700">
        <flux:icon.share variant="micro" /> {{ __('Share') }}
    </button>
    <button type="button" x-on:click="copy()"
            class="fa-press inline-flex items-center gap-1.5 rounded-full border border-zinc-200 px-3 py-1.5 text-sm font-medium transition hover:border-brand-red hover:text-brand-red dark:border-zinc-700">
        <flux:icon.link variant="micro" /> <span x-text="copied ? @js(__('Copied!')) : @js(__('Copy link'))"></span>
    </button>
</div>
