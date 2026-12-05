import { scroll } from 'motion';
import { prefersReducedMotion } from '../core/env.js';

/**
 * Leuchtturm-Szene: Scroll-Fortschritt als CSS-Variable --scene-p (0 → 1),
 * daraus verschiebt components/scene.scss die Ebenen unterschiedlich stark.
 * Die Dauer-Animationen (Wolken, Lichtkegel, Wellen) laufen rein per CSS.
 * Außerhalb des Viewports werden sie pausiert, um Akku zu sparen.
 *
 * Ausschnitt: Bis 16:9 füllt die Szene die Fläche wie „xMidYMax slice“ (Seiten werden abgeschnitten).
 * Auf breiteren Flächen darf oben höchstens MAX_CUT_TOP abgeschnitten werden – danach wächst die Insel nicht
 * weiter, sondern Himmel, Wasser und Sand setzen sich zu den Seiten fort (LighthouseScene.ss). Dazu wird die
 * viewBox passend zur Fläche gesetzt (unten bündig, waagerecht mittig).
 * Den ersten Ausschnitt setzt schon ein Inline-Skript in LighthouseScene.ss (kein Sprung beim Laden) –
 * Rechnung und Konstanten dort gleich halten. Hier wird nur bei Größenänderungen nachgeführt.
 */
const VIEW_W = 8000;
const VIEW_H = 4500;
const MAX_CUT_TOP = 300; // so viel darf oben höchstens fehlen – Laterne (y ≈ 1060) und Lichtkranz bleiben sichtbar

export default function scene(el) {
    const target = el.closest('.element') || el.parentElement;

    const fit = () => {
        const { width, height } = el.getBoundingClientRect();
        if (!width || !height) return;
        const scale = Math.max(height / VIEW_H, Math.min(width / VIEW_W, height / (VIEW_H - MAX_CUT_TOP)));
        const w = width / scale;
        const h = height / scale;
        el.setAttribute('viewBox', `${Math.round(VIEW_W / 2 - w / 2)} ${Math.round(VIEW_H - h)} ${Math.round(w)} ${Math.round(h)}`);
    };
    new ResizeObserver(fit).observe(el);
    fit();

    const io = new IntersectionObserver(([entry]) => {
        el.classList.toggle('is-paused', !entry.isIntersecting);
    });
    io.observe(el);

    if (prefersReducedMotion()) return;

    scroll((progress) => {
        el.style.setProperty('--scene-p', progress.toFixed(4));
    }, { target, offset: ['start start', 'end start'] });
}
