/**
 * Persistent live-radio mini player (master plan, section 5: "Audio keeps playing as
 * the user browses"). Alpine component: x-data="radioPlayer".
 *
 * The player sits inside Livewire's @persist block. While it plays, internal links are
 * opened with Livewire.navigate so the page changes but the audio element survives.
 */
export function radioPlayer() {
    return {
        station: null, // { name, stream, logo, kind: 'live' | 'episode', subtitle }
        playing: false,
        loading: false,
        error: '',
        ad: null, // { name, url, stream, played } while a voice ad plays before a live station
        current: 0,
        duration: 0,

        init() {
            try {
                const saved = JSON.parse(localStorage.getItem('fa.radio') || 'null');
                if (saved && saved.stream) this.station = saved; // remembered, never auto-played
            } catch {}

            window.addEventListener('radio-play', (e) => this.play(e.detail));
            this.$refs.audio.addEventListener('playing', () => { this.loading = false; this.playing = true; this.sync(); });
            this.$refs.audio.addEventListener('pause', () => { this.playing = false; this.sync(); this.savePosition(); });
            this.$refs.audio.addEventListener('timeupdate', () => {
                this.current = this.$refs.audio.currentTime || 0;
                this.duration = Number.isFinite(this.$refs.audio.duration) ? this.$refs.audio.duration : 0;
                if (Math.floor(this.current) % 10 === 0) this.savePosition();
            });
            this.$refs.audio.addEventListener('loadedmetadata', () => {
                // Podcasts resume where you left off.
                if (this.isEpisode()) {
                    const at = this.positions()[this.station.stream];
                    if (at && at < (this.$refs.audio.duration || Infinity) - 15) this.$refs.audio.currentTime = at;
                }
            });
            this.$refs.audio.addEventListener('ended', () => {
                if (this.ad) { this.countAd(); this.startStream(); return; }
                this.forget();
            });
            this.$refs.audio.addEventListener('error', () => {
                if (this.ad) { this.startStream(); return; } // a broken ad never blocks the radio
                this.loading = false; this.playing = false; this.sync();
                this.error = 'This station is not responding. Try another one.';
            });
        },

        play(station) {
            if (station && station.stream) {
                const { ad, ...live } = station;
                const changed = this.station?.stream !== live.stream || ! this.$refs.audio.src;
                this.station = live;
                try { localStorage.setItem('fa.radio', JSON.stringify(live)); } catch {}
                if (changed) {
                    this.ad = ad && this.adIsDue() ? ad : null;
                    this.$refs.audio.src = this.ad ? this.ad.stream : live.stream;
                }
            }
            if (!this.station) return;
            if (!this.$refs.audio.src) this.$refs.audio.src = this.station.stream;

            this.error = '';
            this.loading = true;
            this.$refs.audio.play().catch(() => { this.loading = false; this.error = 'Tap play to start.'; });
            this.mediaSession();
        },

        /** At most one voice ad every 30 minutes per listener. */
        adIsDue() {
            try {
                if (Date.now() - Number(localStorage.getItem('fa.radio.ad') || 0) < 30 * 60 * 1000) return false;
                localStorage.setItem('fa.radio.ad', String(Date.now()));
                return true;
            } catch { return false; }
        },

        startStream() {
            this.ad = null;
            this.$refs.audio.src = this.station.stream;
            this.$refs.audio.play().catch(() => { this.loading = false; this.error = 'Tap play to start.'; });
        },

        countAd() {
            fetch(this.ad.played, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' } }).catch(() => {});
        },

        isEpisode() {
            return this.station?.kind === 'episode';
        },

        skip(seconds) {
            const audio = this.$refs.audio;
            audio.currentTime = Math.max(0, Math.min((audio.duration || 0) - 1, audio.currentTime + seconds));
        },

        seek(event) {
            const rect = event.currentTarget.getBoundingClientRect();
            const ratio = (event.clientX - rect.left) / rect.width;
            const rtl = document.documentElement.dir === 'rtl';
            if (this.duration) this.$refs.audio.currentTime = (rtl ? 1 - ratio : ratio) * this.duration;
        },

        clock(t) {
            if (!t) return '0:00';
            const h = Math.floor(t / 3600), m = Math.floor((t % 3600) / 60), s = String(Math.floor(t % 60)).padStart(2, '0');
            return h ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`;
        },

        positions() {
            try { return JSON.parse(localStorage.getItem('fa.podcast.positions') || '{}'); } catch { return {}; }
        },

        savePosition() {
            if (!this.isEpisode() || !this.current) return;
            try {
                const all = this.positions();
                all[this.station.stream] = Math.floor(this.current);
                const keys = Object.keys(all); // keep the 50 most recent
                if (keys.length > 50) delete all[keys[0]];
                localStorage.setItem('fa.podcast.positions', JSON.stringify(all));
            } catch {}
        },

        forget() {
            try { const all = this.positions(); delete all[this.station?.stream]; localStorage.setItem('fa.podcast.positions', JSON.stringify(all)); } catch {}
        },

        /** Lock-screen and headphone controls. */
        mediaSession() {
            if (!('mediaSession' in navigator) || !this.station) return;
            navigator.mediaSession.metadata = new MediaMetadata({
                title: this.station.name,
                artist: this.station.subtitle || 'FunAsia',
                artwork: this.station.logo ? [{ src: this.station.logo, sizes: '512x512' }] : [],
            });
            if (this.isEpisode()) {
                navigator.mediaSession.setActionHandler('seekbackward', () => this.skip(-15));
                navigator.mediaSession.setActionHandler('seekforward', () => this.skip(30));
            }
        },

        toggle() {
            this.playing ? this.$refs.audio.pause() : this.play();
        },

        close() {
            this.$refs.audio.pause();
            this.$refs.audio.removeAttribute('src');
            this.station = null;
            this.ad = null;
            try { localStorage.removeItem('fa.radio'); } catch {}
        },

        sync() {
            window.faRadioPlaying = this.playing;
            window.dispatchEvent(new CustomEvent('radio-state', { detail: { playing: this.playing, stream: this.station?.stream } }));
        },
    };
}

/** While radio plays, open same-site links without a full reload so the audio continues. */
export function keepRadioPlayingAcrossPages() {
    document.addEventListener('click', (e) => {
        if (!window.faRadioPlaying || !window.Livewire?.navigate) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target.closest('a[href]');
        if (!link || link.target || link.hasAttribute('download') || link.hasAttribute('wire:navigate')) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
        if (url.pathname.startsWith('/admin') || url.pathname.startsWith('/logout')) return;
        if (url.pathname === window.location.pathname && url.hash) return;

        e.preventDefault();
        window.Livewire.navigate(url.href);
    }, true);
}
