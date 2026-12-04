export const EASE_OUT = [0.22, 1, 0.36, 1];
export const EASE_IN_OUT = [0.65, 0, 0.35, 1];

const reducedQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointerQuery = window.matchMedia('(hover: hover) and (pointer: fine)');

export const prefersReducedMotion = () => reducedQuery.matches;
export const hasFinePointer = () => finePointerQuery.matches;

/** Im CMS-Vorschau-iframe sollen Animationen nicht stören */
export const isCmsPreview = () => window.self !== window.top && /[?&]CMSPreview=1/.test(location.search);
