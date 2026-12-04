import { scroll } from 'motion';
import { prefersReducedMotion } from '../core/env.js';

/**
 * Leuchtturm-Szene: Scroll-Fortschritt als CSS-Variable --scene-p (0 → 1),
 * daraus verschiebt components/scene.scss die Ebenen unterschiedlich stark.
 * Die Dauer-Animationen (Wolken, Lichtkegel, Wellen) laufen rein per CSS.
 * Außerhalb des Viewports werden sie pausiert, um Akku zu sparen.
 */
export default function scene(el) {
    const target = el.closest('.element') || el.parentElement;

    const io = new IntersectionObserver(([entry]) => {
        el.classList.toggle('is-paused', !entry.isIntersecting);
    });
    io.observe(el);

    if (prefersReducedMotion()) return;

    scroll((progress) => {
        el.style.setProperty('--scene-p', progress.toFixed(4));
    }, { target, offset: ['start start', 'end start'] });
}
