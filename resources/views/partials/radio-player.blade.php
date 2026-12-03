        {{-- Live radio mini player: survives page changes while it plays (Livewire @persist) --}}
        @persist('radio')
            <div x-data="radioPlayer" x-cloak x-show="station"
                 x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 class="fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+5rem)] z-40 sm:inset-x-auto sm:end-5 sm:w-96 md:bottom-5"
                 role="region" aria-label="{{ __('Audio player') }}">
                <audio x-ref="audio" preload="none"></audio>
                <div class="flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white/95 p-2.5 pe-3 shadow-2xl shadow-zinc-900/15 backdrop-blur-xl dark:border-zinc-700 dark:bg-zinc-900/95">
                    <div class="relative size-12 shrink-0 overflow-hidden rounded-xl bg-brand-gradient">
                        <template x-if="station?.logo"><img x-bind:src="station.logo" alt="" class="size-full object-cover" x-on:error="$el.remove()"></template>
                        <div class="absolute inset-0 flex items-end justify-center gap-[3px] pb-2" x-show="playing" aria-hidden="true">
                            <span class="fa-eq w-1 rounded-full bg-white/90"></span><span class="fa-eq w-1 rounded-full bg-white/90 [animation-delay:-.4s]"></span><span class="fa-eq w-1 rounded-full bg-white/90 [animation-delay:-.2s]"></span>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-brand-red">
                            <span class="size-1.5 rounded-full bg-brand-red" x-bind:class="playing && 'fa-live-dot'"></span>
                            <span x-text="loading ? @js(__('Connecting…')) : (isEpisode() ? (station.subtitle || @js(__('Podcast'))) : (playing ? @js(__('Live')) : @js(__('Paused'))))" class="truncate"></span>
                        </p>
                        <p class="truncate font-semibold" x-show="! ad" x-text="station?.name"></p>
                        <p class="truncate text-sm" x-show="ad" x-cloak><span class="font-semibold">{{ __('Ad') }}:</span> <a x-bind:href="ad?.url || null" target="_blank" rel="sponsored noopener" x-text="ad?.name" x-bind:class="ad?.url && 'underline'"></a></p>
                        <div x-show="isEpisode()" class="mt-1 flex items-center gap-2 text-[10px] tabular-nums text-zinc-500">
                            <span x-text="clock(current)"></span>
                            <div x-on:click="seek($event)" class="relative h-1.5 flex-1 cursor-pointer rounded-full bg-zinc-200 dark:bg-zinc-700" role="slider" :aria-valuenow="Math.round(current)" aria-valuemin="0" :aria-valuemax="Math.round(duration)" aria-label="{{ __('Position') }}">
                                <div class="absolute inset-y-0 start-0 rounded-full bg-brand-red" :style="`width: ${duration ? current / duration * 100 : 0}%`"></div>
                            </div>
                            <span x-text="clock(duration)"></span>
                        </div>
                        <p class="truncate text-xs text-red-600" x-show="error" x-text="error"></p>
                    </div>
                    <button type="button" x-show="isEpisode()" x-on:click="skip(-15)" class="rounded-full p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-brand-red dark:hover:bg-zinc-800" aria-label="{{ __('Back 15 seconds') }}">
                        <flux:icon.backward variant="mini" />
                    </button>
                    <button type="button" x-on:click="toggle()" class="fa-press flex size-11 items-center justify-center rounded-full bg-brand-red text-white shadow-md shadow-brand-red/30" x-bind:aria-label="playing ? @js(__('Pause')) : @js(__('Play'))">
                        <flux:icon.play variant="solid" class="size-5" x-show="! playing" />
                        <flux:icon.pause variant="solid" class="size-5" x-show="playing" x-cloak />
                    </button>
                    <button type="button" x-on:click="close()" class="rounded-full p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" aria-label="{{ __('Close player') }}">
                        <flux:icon.x-mark variant="mini" />
                    </button>
                </div>
            </div>
        @endpersist
