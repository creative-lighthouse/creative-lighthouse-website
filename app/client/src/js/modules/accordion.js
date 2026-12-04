import { animate } from 'motion';
import { EASE_OUT, prefersReducedMotion } from '../core/env.js';

/**
 * Animiertes Akkordeon auf Basis von <details>/<summary>.
 * Ohne JS funktioniert es weiterhin (nur ohne Animation).
 * data-single="false" auf dem Container erlaubt mehrere offene Einträge.
 */
export default function accordion(el) {
    const single = el.dataset.single !== 'false';
    const items = [...el.querySelectorAll('details')];

    const close = (item) => {
        const panel = item.querySelector('.faq_answer');
        if (prefersReducedMotion()) {
            item.open = false;
            return;
        }
        item.classList.add('is-closing');
        animate(panel, { height: [panel.offsetHeight, 0], opacity: [1, 0] }, { duration: 0.4, ease: EASE_OUT })
            .then(() => {
                item.open = false;
                item.classList.remove('is-closing');
                panel.style.height = '';
                panel.style.opacity = '';
            });
    };

    const open = (item) => {
        const panel = item.querySelector('.faq_answer');
        item.open = true;
        if (prefersReducedMotion()) return;
        const height = panel.scrollHeight;
        animate(panel, { height: [0, height], opacity: [0, 1] }, { duration: 0.5, ease: EASE_OUT })
            .then(() => { panel.style.height = ''; });
    };

    items.forEach((item) => {
        item.querySelector('summary').addEventListener('click', (event) => {
            event.preventDefault();
            if (item.classList.contains('is-closing')) return;

            if (item.open) {
                close(item);
            } else {
                if (single) items.filter((other) => other !== item && other.open).forEach(close);
                open(item);
            }
        });
    });
}
