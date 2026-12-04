/**
 * Header: bleibt fest oben, wird beim Scrollen nur kompakter. Burger-Menü.
 * Zwei Schwellen (an/aus), damit er an der Grenze nicht hin- und herspringt.
 */
export default function header(el) {
    const burger = el.querySelector('[data-toggle-menu]');
    let ticking = false;

    const update = () => {
        const y = window.scrollY;
        if (y > 40) el.classList.add('is-scrolled');
        else if (y < 8) el.classList.remove('is-scrolled');
        ticking = false;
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
