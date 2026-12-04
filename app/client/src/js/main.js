/**
 * Einstiegspunkt.
 *
 * Aufbau:
 *  - core/     Globale "Behaviours", die über data-Attribute auf jedem Element funktionieren:
 *                data-animate="fade-up|fade-in|zoom|slide-left|slide-right"  (Block-Einblendung, aus dem CMS)
 *                data-animate-item                                          (gestaffelte Kinder darin)
 *                data-reveal [data-reveal-delay="0.3"]                       (kleine Einblendung)
 *                data-split                                                  (Überschrift Wort für Wort)
 *                data-parallax="0.3"                                         (Bild im Rahmen, Parallax)
 *                data-float="0.2"                                            (beliebiges Element, Parallax)
 *                data-magnetic / data-tilt                                   (Hover-Effekte)
 *  - modules/  Größere Komponenten, die nur geladen werden, wenn sie auf der Seite vorkommen:
 *                <div data-module="particles"> → modules/particles.js (eigener Chunk)
 */
import { prefersReducedMotion } from './core/env.js';
import { initSmoothScroll } from './core/smooth-scroll.js';
import { initSplitText } from './core/split-text.js';
import { initReveal } from './core/reveal.js';
import { initParallax } from './core/parallax.js';
import { initPointerEffects } from './core/pointer-effects.js';
import { initModules } from './core/modules.js';

const root = document;

initModules(root);
initSmoothScroll();
initSplitText(root);
initReveal(root);
initParallax(root);
initPointerEffects(root);

document.documentElement.classList.add('motion-ready');
if (prefersReducedMotion()) {
    document.documentElement.classList.add('reduced-motion');
}
