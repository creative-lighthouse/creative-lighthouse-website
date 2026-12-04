import { animate, inView, stagger } from 'motion';
import { EASE_OUT, prefersReducedMotion } from './env.js';

/** Presets – die Schlüssel entsprechen den Optionen im CMS (ElementMotionExtension::ANIMATIONS) */
const PRESETS = {
    'fade-up': { opacity: [0, 1], y: [60, 0] },
    'fade-in': { opacity: [0, 1] },
    'zoom': { opacity: [0, 1], scale: [0.92, 1] },
    'slide-left': { opacity: [0, 1], x: [-100, 0] },
    'slide-right': { opacity: [0, 1], x: [100, 0] },
};

export function initReveal(root = document) {
    const blocks = root.querySelectorAll('[data-animate]');
    const reveals = root.querySelectorAll('[data-reveal]');

    if (prefersReducedMotion()) {
        [...blocks, ...reveals, ...root.querySelectorAll('[data-animate-item]')]
            .forEach((el) => { el.style.opacity = 1; });
        return;
    }

    blocks.forEach((block) => {
        const preset = PRESETS[block.dataset.animate] ?? PRESETS['fade-up'];
        const items = block.querySelectorAll('[data-animate-item]');

        inView(block, () => {
            if (items.length) {
                // Container sofort zeigen, Kinder gestaffelt hereinholen
                animate(block, { opacity: 1 }, { duration: 0.3 });
                animate(items, preset, { duration: 0.9, ease: EASE_OUT, delay: stagger(0.1) });
            } else {
                animate(block, preset, { duration: 1, ease: EASE_OUT });
            }
        }, { amount: 0.15 });
    });

    reveals.forEach((el) => {
        const delay = parseFloat(el.dataset.revealDelay || '0');
        inView(el, () => {
            animate(el, { opacity: [0, 1], y: [24, 0] }, { duration: 0.9, delay, ease: EASE_OUT });
        }, { amount: 0.3 });
    });
}
