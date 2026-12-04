/**
 * Header: bleibt fest oben, wird beim Scrollen kompakter. Burger-Menü.
 *
 * Die Verkleinerung hängt direkt an der Scrollposition: Über die ersten RANGE Pixel läuft
 * --header-p von 0 bis 1 (Stile in layout/header.scss). Dadurch folgt die Leiste dem Scrollen
 * Bild für Bild – auch mit Lenis – statt an einer Schwelle verzögert umzuschalten.
 * .is-scrolled bleibt als Zustand für „ganz kompakt“ erhalten.
 */
const RANGE = 120;

export default function header(el) {
    const burger = el.querySelector('[data-toggle-menu]');
    let ticking = false;
    let last = -1;

    const update = () => {
        ticking = false;
        const p = Math.min(Math.max(window.scrollY / RANGE, 0), 1);
        const rounded = Math.round(p * 1000) / 1000;
        if (rounded === last) return;
        last = rounded;
        el.style.setProperty('--header-p', String(rounded));
        el.classList.toggle('is-scrolled', rounded === 1);
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    update();

    burger?.addEventListener('click', () => {
        const open = !el.classList.contains('is-open');
        el.classList.toggle('is-open', open);
        burger.setAttribute('aria-expanded', String(open));
        if (open) window.lenis?.stop(); else window.lenis?.start();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && el.classList.contains('is-open')) burger?.click();
    });
}
