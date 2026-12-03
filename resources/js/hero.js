/**
 * Home page banners. Alpine component: x-data="heroSlider(count)".
 * Changes every 7 seconds, but waits while someone points at it, types in the search box,
 * has another tab open, pressed pause, or prefers reduced motion.
 */
export function heroSlider(count) {
    return {
        i: 0,
        ready: false,
        hold: false,
        playing: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        timer: null,
        startX: 0,

        init() {
            const load = () => setTimeout(() => { this.ready = true; }, 800);
            document.readyState === 'complete' ? load() : window.addEventListener('load', load, { once: true });
            this.restart();
        },

        destroy() {
            clearInterval(this.timer);
        },

        restart() {
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                // :focus-visible is the search box, or anything reached with the keyboard; not a dot clicked with the mouse.
                const busy = this.hold || document.hidden || this.$root.querySelector(':focus-visible');
                if (this.playing && !busy) this.i = (this.i + 1) % count;
            }, 7000);
        },

        go(n) {
            this.ready = true;
            this.i = (n + count) % count;
            this.restart();
        },

        touch(e) {
            this.startX = e.changedTouches[0].clientX;
        },

        swipe(e) {
            const moved = e.changedTouches[0].clientX - this.startX;
            if (Math.abs(moved) > 60) this.go(this.i + (moved < 0 ? 1 : -1));
        },
    };
}
