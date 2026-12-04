import Lenis from 'lenis';
import { prefersReducedMotion, isCmsPreview } from './env.js';

/** Weiches Scrollen mit Lenis. Nutzt natives Scrolling, daher funktionieren Motion-Scroll-Effekte weiter. */
export function initSmoothScroll() {
    if (prefersReducedMotion() || isCmsPreview()) return null;

    const lenis = new Lenis({
        autoRaf: true,
        lerp: 0.11,
        anchors: { offset: -80 },
    });

    // Scroll-Hinweis im Hero: zum nächsten Block springen
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-scroll-next]');
        if (!trigger) return;
        const next = trigger.closest('.element')?.nextElementSibling;
        if (!next) return;
        event.preventDefault();
        lenis.scrollTo(next, { offset: -60, duration: 1.4 });
    });

    window.lenis = lenis;
    return lenis;
}
