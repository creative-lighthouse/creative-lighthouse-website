import GLightbox from 'glightbox';
import 'glightbox/dist/css/glightbox.min.css';

/**
 * Galerie auf der Projektseite: Klick auf ein Bild öffnet die Großansicht (wischen, Pfeiltasten, Esc).
 * Während die Großansicht offen ist, pausiert das weiche Scrollen (Lenis).
 */
export default function gallery(el) {
    const first = el.querySelector('[data-gallery]');
    if (!first) return;

    const lightbox = GLightbox({
        selector: `[data-gallery="${first.dataset.gallery}"]`,
        touchNavigation: true,
        loop: true,
        openEffect: 'fade',
        closeEffect: 'fade',
    });
    lightbox.on('open', () => window.lenis?.stop());
    lightbox.on('close', () => window.lenis?.start());
}
