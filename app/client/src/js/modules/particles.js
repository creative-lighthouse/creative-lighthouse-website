import { prefersReducedMotion } from '../core/env.js';

/**
 * Leichte, leuchtende Partikel auf einem <canvas data-module="particles">.
 * Farben kommen aus CSS: --particle-1 / --particle-2 (pro Theme und Hintergrund gesetzt).
 *
 * Optionen (data-Attribute):
 *   data-density="1"   Menge (relativ zur Fläche)
 *   data-speed="1"     Geschwindigkeit
 *
 * Läuft nur, solange das Canvas sichtbar ist, und pausiert bei reduzierter Bewegung.
 */
export default function particles(canvas) {
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const reduced = prefersReducedMotion();
    const density = parseFloat(canvas.dataset.density || '1');
    const speed = parseFloat(canvas.dataset.speed || '1');
    const host = canvas.parentElement;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);

    let width = 0;
    let height = 0;
    let points = [];
    let running = false;
    let frame = 0;
    let colors = [];
    let sprites = [];
    const pointer = { x: -9999, y: -9999, active: false };

    // Vorgerenderte Glow-Sprites je Farbe – viel schneller als shadowBlur
    const makeSprite = (color) => {
        const size = 64;
        const c = document.createElement('canvas');
        c.width = c.height = size;
        const g = c.getContext('2d');
        const gradient = g.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        gradient.addColorStop(0, color);
        gradient.addColorStop(0.18, color);
        gradient.addColorStop(0.4, withAlpha(color, 0.35));
        gradient.addColorStop(1, withAlpha(color, 0));
        g.fillStyle = gradient;
        g.fillRect(0, 0, size, size);
        return c;
    };

    const readColors = () => {
        const style = getComputedStyle(canvas);
        const next = [style.getPropertyValue('--particle-1'), style.getPropertyValue('--particle-2')]
            .map((c) => c.trim())
            .filter(Boolean);
        if (next.join() !== colors.join()) {
            colors = next.length ? next : ['#ffffff'];
            sprites = colors.map(makeSprite);
        }
    };

    const createPoint = (randomY = true) => ({
        x: Math.random() * width,
        y: randomY ? Math.random() * height : height + 10,
        r: 1.5 + Math.random() * 4.5,
        vx: (Math.random() - 0.5) * 0.15,
        vy: -(0.1 + Math.random() * 0.35),
        phase: Math.random() * Math.PI * 2,
        twinkle: 0.4 + Math.random() * 1.4,
        sprite: Math.floor(Math.random() * 2),
        ox: 0,
        oy: 0,
    });

    const resize = () => {
        const rect = host.getBoundingClientRect();
        width = rect.width;
        height = rect.height;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const target = Math.round(((width * height) / 14000) * density);
        const count = Math.max(12, Math.min(target, 160));
        while (points.length < count) points.push(createPoint());
        points.length = count;
        if (reduced) draw(0);
    };

    const draw = (t) => {
        ctx.clearRect(0, 0, width, height);
        for (const p of points) {
            if (!reduced) {
                p.phase += 0.01 * p.twinkle;
                p.x += (p.vx + Math.sin(p.phase) * 0.12) * speed;
                p.y += p.vy * speed;

                // Partikel weichen dem Mauszeiger aus
                if (pointer.active) {
                    const dx = p.x - pointer.x;
                    const dy = p.y - pointer.y;
                    const dist = Math.hypot(dx, dy);
                    if (dist < 130 && dist > 0.1) {
                        const force = (1 - dist / 130) * 6;
                        p.ox += (dx / dist) * force;
                        p.oy += (dy / dist) * force;
                    }
                }
                p.ox *= 0.92;
                p.oy *= 0.92;

                if (p.y < -20) Object.assign(p, createPoint(false));
                if (p.x < -20) p.x = width + 20;
                if (p.x > width + 20) p.x = -20;
            }

            const alpha = 0.35 + (Math.sin(p.phase * 2 + t * 0.0004) + 1) * 0.3;
            const size = p.r * 6;
            ctx.globalAlpha = alpha;
            ctx.drawImage(sprites[p.sprite % sprites.length], p.x + p.ox - size / 2, p.y + p.oy - size / 2, size, size);
        }
        ctx.globalAlpha = 1;
    };

    const loop = (t) => {
        if (!running) return;
        // Farben gelegentlich neu lesen (z. B. Hover-Wechsel im Portal)
        if (frame++ % 20 === 0) readColors();
        draw(t);
        requestAnimationFrame(loop);
    };

    readColors();
    new ResizeObserver(resize).observe(host);
    resize();

    if (!reduced) {
        new IntersectionObserver(([entry]) => {
            const visible = entry.isIntersecting;
            if (visible && !running) {
                running = true;
                requestAnimationFrame(loop);
            } else if (!visible) {
                running = false;
            }
        }).observe(canvas);

        host.addEventListener('pointermove', (event) => {
            const rect = canvas.getBoundingClientRect();
            pointer.x = event.clientX - rect.left;
            pointer.y = event.clientY - rect.top;
            pointer.active = true;
        });
        host.addEventListener('pointerleave', () => { pointer.active = false; });
    } else {
        draw(0);
    }
}

/** Fügt einer beliebigen CSS-Farbe einen Alphawert hinzu (über ein 1×1-Canvas normalisiert). */
const colorCache = new Map();
function withAlpha(color, alpha) {
    if (!colorCache.has(color)) {
        const c = document.createElement('canvas').getContext('2d');
        c.fillStyle = color;
        c.fillRect(0, 0, 1, 1);
        const [r, g, b] = c.getImageData(0, 0, 1, 1).data;
        colorCache.set(color, [r, g, b]);
    }
    const [r, g, b] = colorCache.get(color);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}
