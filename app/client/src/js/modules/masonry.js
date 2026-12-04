import { animate, inView } from 'motion';
import { EASE_OUT, prefersReducedMotion } from '../core/env.js';

/**
 * Masonry-Raster: <div class="masonry" data-module="masonry"> mit Einträgen der Form  Eintrag > Inhalt.
 *
 * Das Raster ist ein CSS-Grid mit sehr feinen Zeilen (grid-auto-rows, siehe components/masonry.scss).
 * Jeder Eintrag bekommt so viele Zeilen, wie sein Inhalt hoch ist – dadurch entstehen versetzte Spalten,
 * die Reihenfolge bleibt aber zeilenweise von links nach rechts (anders als bei CSS-Spalten).
 * Ein ResizeObserver passt die Höhe an, sobald sich die Breite ändert oder Bilder nachladen.
 *
 * Später eingefügte Einträge (Nachladen im Portfolio) werden automatisch erfasst (MutationObserver).
 * Einträge mit data-revealed="true" erscheinen sofort, ohne Scroll-Animation.
 *
 * Für andere Module: grid.masonryLayout() rechnet alle Einträge sofort neu (z. B. nach dem Filtern).
 */
export default function masonry(grid) {
    const items = () => [...grid.children];
    const reduced = prefersReducedMotion();
    const stopReveal = new WeakMap();

    const fit = (item) => {
        const inner = item?.firstElementChild;
        if (!inner || item.hidden) return;
        const row = parseFloat(getComputedStyle(grid).gridAutoRows) || 4;
        const gap = parseFloat(getComputedStyle(item).paddingBottom) || 0;
        const height = inner.getBoundingClientRect().height;
        item.style.gridRowEnd = `span ${Math.max(1, Math.ceil((height + gap) / row))}`;
    };

    grid.masonryLayout = () => items().forEach(fit);

    const observer = new ResizeObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.target.parentElement?.parentElement === grid) fit(entry.target.parentElement);
        });
    });

    // Einblenden: Einträge kommen beim Scrollen von unten, leicht versetzt von links nach rechts
    const reveal = (item) => {
        if (reduced || item.dataset.revealed) {
            item.style.opacity = 1;
            return;
        }
        stopReveal.set(item, inView(item, () => {
            if (item.dataset.revealed) return;
            item.dataset.revealed = 'true';
            const delay = (item.offsetLeft / Math.max(grid.clientWidth, 1)) * 0.3;
            animate(item, { opacity: [0, 1], y: [48, 0] }, { duration: 0.9, ease: EASE_OUT, delay });
        }, { amount: 0.05 }));
    };

    const add = (item) => {
        if (!(item instanceof HTMLElement)) return;
        if (item.firstElementChild) observer.observe(item.firstElementChild);
        fit(item);
        reveal(item);
    };

    const remove = (item) => {
        if (!(item instanceof HTMLElement)) return;
        if (item.firstElementChild) observer.unobserve(item.firstElementChild);
        stopReveal.get(item)?.();
        stopReveal.delete(item);
    };

    items().forEach(add);
    grid.classList.add('is-ready');

    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.removedNodes.forEach(remove);
            mutation.addedNodes.forEach(add);
        });
    }).observe(grid, { childList: true });
}
