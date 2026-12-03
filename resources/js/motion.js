/**
 * FunAsia motion system (research doc, "Motion design: make it feel alive").
 *
 * Opt-in through data attributes so Blade stays declarative:
 *   data-hero-title      headline rises word by word
 *   data-hero-fade       fades up after the headline
 *   data-fireworks       the logo's firework dots burst, then float
 *   data-rotate-words    types a list of words in turn: data-rotate-words='["Toronto","Houston"]'
 *   data-reveal          fades up as it scrolls into view (siblings stagger)
 *   data-tilt            follows the pointer with a gentle 3D tilt
 *   data-count-to        counts up to its number when visible
 *   data-celebrate       fires brand-coloured confetti once on load
 *   data-shrink-header   gets .is-scrolled once the page scrolls
 *
 * Everything respects the "reduce motion" setting: the final state shows at once.
 */
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(ScrollTrigger, SplitText);

const BRAND = ['#E31E24', '#EE8030', '#F4B136', '#FFFFFF'];
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

function heroIntro(root) {
    root.querySelectorAll('[data-hero-title]').forEach((el) => {
        const split = SplitText.create(el, { type: 'words', mask: 'words' });
        gsap.from(split.words, { yPercent: 110, opacity: 0, duration: 0.9, ease: 'power4.out', stagger: 0.06, delay: 0.15,
            onComplete: () => split.revert(), // the mask would cut off the tails of g and y
        });
    });

    gsap.from(root.querySelectorAll('[data-hero-fade]'), {
        y: 24, opacity: 0, duration: 0.8, ease: 'power3.out', stagger: 0.1, delay: 0.55,
    });
}

function fireworks(root) {
    root.querySelectorAll('[data-fireworks]').forEach((group) => {
        const dots = group.querySelectorAll('[data-dot]');
        gsap.from(dots, {
            scale: 0, opacity: 0, x: () => gsap.utils.random(-30, 30), y: () => gsap.utils.random(20, 60),
            duration: 0.9, ease: 'back.out(2.2)', stagger: { each: 0.04, from: 'random' }, delay: 0.1,
        });
        gsap.to(dots, {
            y: () => gsap.utils.random(-6, 6), x: () => gsap.utils.random(-4, 4),
            duration: () => gsap.utils.random(2.4, 3.6), ease: 'sine.inOut', repeat: -1, yoyo: true, delay: 1.1,
            stagger: { each: 0.15, from: 'random' },
        });
    });
}

function rotateWords(root, reduced) {
    root.querySelectorAll('[data-rotate-words]').forEach((el) => {
        let words;
        try { words = JSON.parse(el.dataset.rotateWords); } catch { return; }
        if (!Array.isArray(words) || words.length === 0) return;

        if (reduced) { el.textContent = words[words.length - 1]; return; }

        let index = 0;
        const typeWord = (word, done) => {
            const state = { n: 0 };
            gsap.to(state, {
                n: word.length, duration: word.length * 0.07, ease: 'none',
                onUpdate: () => { el.textContent = word.slice(0, Math.round(state.n)); },
                onComplete: done,
            });
        };
        const eraseWord = (done) => {
            const word = el.textContent;
            const state = { n: word.length };
            gsap.to(state, {
                n: 0, duration: word.length * 0.035, ease: 'none', delay: 1.4,
                onUpdate: () => { el.textContent = word.slice(0, Math.round(state.n)); },
                onComplete: done,
            });
        };
        const next = () => {
            const word = words[index];
            const last = index === words.length - 1;
            typeWord(word, () => {
                if (last) return; // land on the visitor's own city and stay
                eraseWord(() => { index += 1; next(); });
            });
        };
        el.textContent = '';
        next();
    });
}

function reveals(root) {
    const items = root.querySelectorAll('[data-reveal]');
    if (items.length === 0) return;

    gsap.set(items, { y: 28, opacity: 0 });
    ScrollTrigger.batch(items, {
        start: 'top 92%',
        once: true,
        onEnter: (batch) => gsap.to(batch, { y: 0, opacity: 1, duration: 0.7, ease: 'power3.out', stagger: 0.07, overwrite: true }),
    });
}

function tilt(root) {
    if (!finePointer.matches) return;

    root.querySelectorAll('[data-tilt]').forEach((card) => {
        gsap.set(card, { transformPerspective: 900, transformOrigin: 'center' });
        const rotX = gsap.quickTo(card, 'rotationX', { duration: 0.5, ease: 'power3.out' });
        const rotY = gsap.quickTo(card, 'rotationY', { duration: 0.5, ease: 'power3.out' });

        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            rotY(((e.clientX - r.left) / r.width - 0.5) * 8);
            rotX(-((e.clientY - r.top) / r.height - 0.5) * 8);
        });
        card.addEventListener('pointerleave', () => { rotX(0); rotY(0); });
    });
}

function counters(root) {
    root.querySelectorAll('[data-count-to]').forEach((el) => {
        const target = Number(el.dataset.countTo);
        if (!Number.isFinite(target)) return;
        const state = { n: 0 };
        const format = new Intl.NumberFormat();
        gsap.to(state, {
            n: target, duration: 1.6, ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 90%', once: true },
            onUpdate: () => { el.textContent = format.format(Math.round(state.n)); },
        });
    });
}

/** Brand-coloured confetti burst from the top centre. */
export function celebrate() {
    const layer = document.createElement('div');
    layer.setAttribute('aria-hidden', 'true');
    layer.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:9999;overflow:hidden';
    document.body.appendChild(layer);

    const pieces = Array.from({ length: 90 }, () => {
        const piece = document.createElement('span');
        const size = gsap.utils.random(6, 11);
        piece.style.cssText = `position:absolute;left:50%;top:-12px;width:${size}px;height:${size * 0.45}px;border-radius:2px;background:${gsap.utils.random(BRAND)}`;
        layer.appendChild(piece);
        return piece;
    });

    gsap.timeline({ onComplete: () => layer.remove() })
        .to(pieces, {
            x: () => gsap.utils.random(-window.innerWidth / 2, window.innerWidth / 2),
            y: () => gsap.utils.random(window.innerHeight * 0.55, window.innerHeight * 1.05),
            rotation: () => gsap.utils.random(-540, 540),
            duration: () => gsap.utils.random(1.6, 2.6),
            ease: 'power1.in',
            stagger: 0.006,
        })
        .to(pieces, { opacity: 0, duration: 0.4 }, '-=0.5');
}

function shrinkHeader() {
    const header = document.querySelector('[data-shrink-header]');
    if (!header) return;
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

export function initMotion(root = document) {
    shrinkHeader();

    const mm = gsap.matchMedia();
    mm.add(
        { motion: '(prefers-reduced-motion: no-preference)', reduced: '(prefers-reduced-motion: reduce)' },
        (context) => {
            const { reduced } = context.conditions;

            rotateWords(root, reduced);
            if (reduced) return; // final states are the default in CSS

            heroIntro(root);
            fireworks(root);
            reveals(root);
            tilt(root);
            counters(root);

            if (root.querySelector('[data-celebrate]')) celebrate();
        },
    );

    // Without motion, counters still need their final numbers.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        root.querySelectorAll('[data-count-to]').forEach((el) => {
            el.textContent = new Intl.NumberFormat().format(Number(el.dataset.countTo) || 0);
        });
    }
}

window.faCelebrate = celebrate;
