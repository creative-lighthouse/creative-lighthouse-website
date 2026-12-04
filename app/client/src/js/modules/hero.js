import { animate } from 'motion';
import { hasFinePointer, prefersReducedMotion } from '../core/env.js';

const SPRING = { type: 'spring', stiffness: 60, damping: 18 };

/** Hero: Farbflächen folgen sanft der Maus. */
export default function hero(el) {
    if (prefersReducedMotion() || !hasFinePointer()) return;

    const blobs = [...el.querySelectorAll('.hero_blob')];

    el.addEventListener('pointermove', (event) => {
        const rect = el.getBoundingClientRect();
        const px = (event.clientX - rect.left) / rect.width - 0.5;
        const py = (event.clientY - rect.top) / rect.height - 0.5;

        blobs.forEach((blob, i) => {
            const depth = (i + 1) * 30;
            animate(blob, { x: px * depth, y: py * depth }, SPRING);
        });
    });
}
