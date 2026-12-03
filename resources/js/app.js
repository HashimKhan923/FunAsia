import { initMotion } from './motion';
import { heroSlider } from './hero';
import { locationPicker } from './location';
import { radioPlayer, keepRadioPlayingAcrossPages } from './radio';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('heroSlider', heroSlider);
    window.Alpine.data('locationPicker', locationPicker);
    window.Alpine.data('radioPlayer', radioPlayer);
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initMotion());
} else {
    initMotion();
}

// Pages opened with Livewire.navigate (while the radio plays) replay their entrance.
// Livewire also fires this on the first load, which the block above already handled.
let firstNavigation = true;
document.addEventListener('livewire:navigated', () => {
    if (firstNavigation) { firstNavigation = false; return; }
    initMotion();
});

keepRadioPlayingAcrossPages();

// Installable app: cache the shell and assets so FunAsia opens instantly (research doc, ease-of-use rule 8).
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
