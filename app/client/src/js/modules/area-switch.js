import { prefersReducedMotion } from '../core/env.js';

/**
 * Bereichs-Umschalter in der Menüleiste.
 *
 * Die schwarze Pille ist im Ruhezustand reines CSS (.switch_option.is-active, components/switch.scss),
 * damit sie nie fehlt – auch nicht im ersten Bild einer neuen Seite. Nur beim Klick gleitet eine
 * eigene Pille (.switch_indicator) per Web Animations API von der aktiven zur gewählten Option;
 * danach wird navigiert. Die neue Seite wächst als Kreis aus dem Klickpunkt (Includes/ViewTransitionScript.ss).
 */
export default function areaSwitch(el) {
    const indicator = el.querySelector('.switch_indicator');
    const options = [...el.querySelectorAll('.switch_option')];
    let busy = false;

    const box = (option) => ({
        x: option.offsetLeft,
        y: option.offsetTop,
        w: option.offsetWidth,
        h: option.offsetHeight,
    });

    const place = ({ x, y, w, h }) => {
        Object.assign(indicator.style, {
            width: `${w}px`,
            height: `${h}px`,
            transform: `translate(${x}px, ${y}px)`,
        });
    };

    options.forEach((option) => {
        option.addEventListener('click', (event) => {
            if (option.classList.contains('is-active') || busy) {
                event.preventDefault();
                return;
            }
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
            event.preventDefault();
            busy = true;

            try {
                sessionStorage.setItem('cl-vt', JSON.stringify({
                    type: 'circle',
                    from: document.body.dataset.theme,
                    x: event.clientX || option.getBoundingClientRect().left,
                    y: event.clientY || option.getBoundingClientRect().top,
                    t: Date.now(),
                }));
            } catch (e) { /* private mode etc. */ }
            // Alte Seite: Inhalt nicht separat erfassen, damit er mit im Kreis-Effekt liegt (motion.scss)
            document.documentElement.dataset.vt = 'circle';

            const go = () => { window.location.href = option.href; };
            const from = el.querySelector('.switch_option.is-active') || option;
            const start = box(from);
            const end = box(option);

            option.classList.add('is-target');
            if (prefersReducedMotion() || !indicator?.animate) {
                from.classList.remove('is-active');
                option.classList.add('is-active');
                go();
                return;
            }

            place(end);
            el.classList.add('is-switching');
            const animation = indicator.animate([
                { width: `${start.w}px`, height: `${start.h}px`, transform: `translate(${start.x}px, ${start.y}px)` },
                { width: `${end.w}px`, height: `${end.h}px`, transform: `translate(${end.x}px, ${end.y}px)` },
            ], { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
            animation.finished.then(go, go);
        });
    });

    // Zurück per Browser-Cache: Umschalter wieder in den Ruhezustand
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        busy = false;
        el.classList.remove('is-switching');
        options.forEach((o) => o.classList.remove('is-target'));
    });
}
