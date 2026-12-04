import { animate, scroll } from 'motion';
import { prefersReducedMotion } from './env.js';

/**
 * data-parallax="0.3"
 *   Für Bilder in einem Rahmen (overflow: hidden). Das Bild muss im CSS um (1 + speed)
 *   höher als der Rahmen sein und mittig sitzen (z. B. top: -15%; height: 130%).
 *   Es wandert dann beim Scrollen von oben nach unten durch den Rahmen.
 *
 * data-float="0.2"  (negativ = entgegengesetzt)
 *   Für beliebige Elemente: verschiebt sich um speed × 100vh/3 relativ zur Scrollposition.
 *
 * Beide Effekte laufen über Motions scroll() – hardwarebeschleunigt und mit ScrollTimeline,
 * wo der Browser es unterstützt.
 */
export function initParallax(root = document) {
    if (prefersReducedMotion()) return;

    root.querySelectorAll('[data-parallax]').forEach((el) => {
        const speed = parseFloat(el.dataset.parallax) || 0.2;
        const target = el.parentElement;
        // Verschiebung in % der eigenen Höhe, damit das Bild nie aus dem Rahmen läuft
        const travel = ((speed / 2) / (1 + speed)) * 100;
        scroll(
            animate(el, { y: [`-${travel}%`, `${travel}%`] }, { ease: 'linear' }),
            { target, offset: ['start end', 'end start'] },
        );
    });

    root.querySelectorAll('[data-float]').forEach((el) => {
        const speed = parseFloat(el.dataset.float) || 0.2;
        const distance = speed * (window.innerHeight / 3);
        const target = el.closest('.element') || el.parentElement;
        scroll(
            animate(el, { y: [-distance, distance] }, { ease: 'linear' }),
            { target, offset: ['start end', 'end start'] },
        );
    });
}
