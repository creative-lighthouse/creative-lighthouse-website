import { animate } from 'motion';
import { hasFinePointer, prefersReducedMotion } from './env.js';

const SPRING = { type: 'spring', stiffness: 220, damping: 18, mass: 0.6 };

/**
 * data-magnetic  → Element folgt leicht dem Mauszeiger (Buttons)
 * data-tilt      → Karte kippt leicht in 3D Richtung Mauszeiger
 */
export function initPointerEffects(root = document) {
    if (!hasFinePointer() || prefersReducedMotion()) return;

    root.querySelectorAll('[data-magnetic]').forEach((el) => {
        const strength = parseFloat(el.dataset.magnetic) || 0.3;
        el.addEventListener('pointermove', (event) => {
            const rect = el.getBoundingClientRect();
            const x = (event.clientX - rect.left - rect.width / 2) * strength;
            const y = (event.clientY - rect.top - rect.height / 2) * strength;
            animate(el, { x, y }, SPRING);
        });
        el.addEventListener('pointerleave', () => animate(el, { x: 0, y: 0 }, SPRING));
    });

    root.querySelectorAll('[data-tilt]').forEach((el) => {
        const max = parseFloat(el.dataset.tilt) || 6;
        // Perspektive sofort setzen, nicht animieren: Eine Feder von 0 → 900px würde die Karte
        // beim ersten Hover riesig verzerren (perspective nahe 0)
        animate(el, { transformPerspective: 900, rotateX: 0, rotateY: 0 }, { duration: 0 });
        el.addEventListener('pointermove', (event) => {
            const rect = el.getBoundingClientRect();
            const px = (event.clientX - rect.left) / rect.width - 0.5;
            const py = (event.clientY - rect.top) / rect.height - 0.5;
            animate(el, { rotateY: px * max, rotateX: -py * max }, SPRING);
        });
        el.addEventListener('pointerleave', () => animate(el, { rotateX: 0, rotateY: 0 }, SPRING));
    });
}
