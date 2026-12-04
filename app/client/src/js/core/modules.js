/**
 * Lädt Module bei Bedarf: <el data-module="name other"> → modules/name.js (default export: (el) => void)
 * Vite erzeugt pro Modul einen eigenen Chunk – Seiten ohne Partikel laden also auch keinen Partikel-Code.
 */
const registry = import.meta.glob('../modules/*.js');

export function initModules(root = document) {
    root.querySelectorAll('[data-module]').forEach((el) => {
        if (el.dataset.moduleReady) return;
        el.dataset.moduleReady = 'true';

        el.dataset.module.split(/\s+/).filter(Boolean).forEach(async (name) => {
            const load = registry[`../modules/${name}.js`];
            if (!load) {
                console.warn(`[modules] Unbekanntes Modul "${name}"`, el);
                return;
            }
            try {
                const mod = await load();
                mod.default?.(el);
            } catch (error) {
                console.error(`[modules] Fehler in "${name}"`, error);
            }
        });
    });
}
