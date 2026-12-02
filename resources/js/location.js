/**
 * Location picker (research doc: "Location in one tap").
 * Alpine component: x-data="locationPicker({ searchUrl, saveUrl, radius })"
 */
export function locationPicker({ searchUrl, saveUrl, radius = 25 }) {
    return {
        open: false,
        query: '',
        results: [],
        radius,
        busy: false,
        error: '',
        highlighted: -1,

        async search() {
            this.error = '';
            this.highlighted = -1;
            if (this.query.trim().length < 2) { this.results = []; return; }
            try {
                const response = await fetch(`${searchUrl}?q=${encodeURIComponent(this.query.trim())}`, { headers: { Accept: 'application/json' } });
                this.results = response.ok ? await response.json() : [];
            } catch {
                this.results = [];
            }
        },

        move(step) {
            if (this.results.length === 0) return;
            this.highlighted = (this.highlighted + step + this.results.length) % this.results.length;
        },

        chooseHighlighted() {
            const city = this.results[this.highlighted] ?? this.results[0];
            if (city) this.save({ city_id: city.id });
        },

        useMyLocation() {
            if (!('geolocation' in navigator)) {
                this.error = 'Your browser cannot share its location. Type your city instead.';
                return;
            }
            this.busy = true;
            navigator.geolocation.getCurrentPosition(
                (position) => this.save({ latitude: position.coords.latitude, longitude: position.coords.longitude }),
                () => { this.busy = false; this.error = 'Location was not shared. Type your city instead.'; },
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 },
            );
        },

        async save(payload) {
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({ ...payload, radius: Number(this.radius) }),
                });
                if (!response.ok) {
                    const data = await response.json().catch(() => ({}));
                    throw new Error(data.message || 'Something went wrong. Please try again.');
                }
                window.location.reload();
            } catch (e) {
                this.busy = false;
                this.error = e.message;
            }
        },
    };
}
