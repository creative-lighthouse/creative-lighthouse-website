import { animate, inView, stagger } from 'motion';
import { EASE_OUT, prefersReducedMotion } from './env.js';

/**
 * Zerlegt Text in Wörter (<span class="word"><span class="word_inner">) und lässt sie
 * nacheinander von unten hereingleiten. <br> und vorhandene Inline-Elemente bleiben erhalten.
 * Ist der Text schon serverseitig zerlegt (HeroElement), wird nur animiert.
 */
export function initSplitText(root = document) {
    root.querySelectorAll('[data-split]').forEach((el) => {
        if (!el.querySelector('.word')) splitWords(el);
        el.classList.add('is-split');

        const words = el.querySelectorAll('.word_inner');
        if (prefersReducedMotion() || !words.length) return;

        animate(words, { y: '110%', rotate: 4 }, { duration: 0 });
        inView(el, () => {
            animate(
                words,
                { y: ['110%', '0%'], rotate: [4, 0] },
                { duration: 1.1, ease: EASE_OUT, delay: stagger(0.06, { startDelay: 0.05 }) },
            );
        }, { amount: 0.3 });
    });
}

function splitWords(el) {
    const walk = (node) => {
        [...node.childNodes].forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                const parts = child.textContent.split(/(\s+)/);
                const fragment = document.createDocumentFragment();
                parts.forEach((part) => {
                    if (!part) return;
                    if (/^\s+$/.test(part)) {
                        fragment.append(document.createTextNode(' '));
                        return;
                    }
                    const word = document.createElement('span');
                    word.className = 'word';
                    const inner = document.createElement('span');
                    inner.className = 'word_inner';
                    inner.textContent = part;
                    word.append(inner);
                    fragment.append(word);
                });
                child.replaceWith(fragment);
            } else if (child.nodeType === Node.ELEMENT_NODE && child.tagName !== 'BR') {
                walk(child);
            }
        });
    };
    walk(el);
}
