import { animate, stagger } from 'motion';
import { EASE_OUT, hasFinePointer, prefersReducedMotion } from '../core/env.js';

const SPRING = { type: 'spring', stiffness: 120, damping: 20, mass: 0.8 };

/**
 * Landingpage:
 *  - Portale kommen beim Laden gestaffelt herein
 *  - Farbverlauf öffnet sich vom Eintrittspunkt der Maus (CSS-Variablen --mx/--my)
 *  - Logo und Text bewegen sich mit unterschiedlicher Tiefe (data-depth) → 3D-Parallax
 */
export default function landing(el) {
    const portals = [...el.querySelectorAll('[data-portal]')];
    const reduced = prefersReducedMotion();

    if (!reduced) {
        animate(portals, { opacity: [0, 1], y: [80, 0] }, {
            duration: 1.2,
            ease: EASE_OUT,
            delay: stagger(0.12, { startDelay: 0.35 }),
        });
    }

    portals.forEach((portal) => {
        const layers = [...portal.querySelectorAll('[data-depth]')];

        const setOrigin = (event) => {
            const rect = portal.getBoundingClientRect();
            portal.style.setProperty('--mx', `${((event.clientX - rect.left) / rect.width) * 100}%`);
            portal.style.setProperty('--my', `${((event.clientY - rect.top) / rect.height) * 100}%`);
        };

        portal.addEventListener('pointerenter', setOrigin);

        if (reduced || !hasFinePointer()) return;

        portal.addEventListener('pointermove', (event) => {
            const rect = portal.getBoundingClientRect();
            const px = (event.clientX - rect.left) / rect.width - 0.5;
            const py = (event.clientY - rect.top) / rect.height - 0.5;
            layers.forEach((layer) => {
                const depth = parseFloat(layer.dataset.depth) || 10;
                animate(layer, { x: px * depth * 2, y: py * depth * 2 }, SPRING);
            });
        });

        portal.addEventListener('pointerleave', (event) => {
            setOrigin(event); // Verlauf schließt sich zum Austrittspunkt hin
            layers.forEach((layer) => animate(layer, { x: 0, y: 0 }, SPRING));
        });
    });
}
