import { prefersReducedMotion } from '../core/env.js';

/**
 * Portfolio-Übersicht (App/Pages/Layout/ProjectsPage.ss): Filter, Suche und Nachladen beim Scrollen.
 *
 * - Der Server rendert nur die erste Seite (passend zu den Filtern in der Adresse). Weitere Kacheln kommen
 *   von data-endpoint (ProjectsPageController::cards: { html, total, next }), sobald das Ende des Rasters
 *   in Sichtweite kommt. Ohne JS bleibt der Link „Weitere Projekte laden“.
 * - Status, Kategorie, beteiligtes Mitglied und Suche lassen sich kombinieren und werden serverseitig
 *   gefiltert. Die Auswahl steht in der Adresse (?status=upcoming&kategorie=musikvideo&mitglied=…&suche=…),
 *   dazu ?seite=n für die geladenen Seiten – so stimmt beim Zurückkehren aus einem Projekt auch die Scrollposition.
 * - Filterwechsel laufen als View Transition: Kacheln gleiten an ihren neuen Platz, neue blenden ein
 *   (html[data-vt="filter"], Stile in pages/portfolio.scss). Die Suche schaltet ohne Übergang um.
 */

const PARAMS = { status: 'status', category: 'kategorie', member: 'mitglied', query: 'suche' };

export default function portfolio(grid) {
    const section = grid.closest('.portfolio');
    const groups = [...section.querySelectorAll('[data-filter]')];
    const empty = section.querySelector('[data-portfolio-empty]');
    const live = section.querySelector('[data-portfolio-count]');
    const search = section.querySelector('[data-search]');
    const more = section.querySelector('[data-portfolio-more]');
    const moreLink = more?.querySelector('a');
    const endpoint = grid.dataset.endpoint;
    const root = document.documentElement;

    const state = { status: '', category: '', member: '', query: '' };
    let total = Number(grid.dataset.total) || 0;
    let next = grid.dataset.next === '' ? null : Number(grid.dataset.next);
    const pageSize = Number(grid.dataset.pageSize) || 12;
    let controller = null;
    let loading = false;
    let nearEnd = false;

    // Startauswahl aus der Adresse – der Server hat bereits danach gefiltert
    const params = new URLSearchParams(location.search);
    groups.forEach((group) => {
        const key = group.dataset.filter;
        const value = params.get(PARAMS[key]) || '';
        if (group.querySelector(`button[data-value="${CSS.escape(value)}"]`)) state[key] = value;
    });
    if (search) {
        state.query = params.get(PARAMS.query) || '';
        search.value = state.query;
    }

    const filterParams = () => {
        const query = new URLSearchParams();
        Object.entries(PARAMS).forEach(([key, param]) => {
            const value = state[key].trim();
            if (value) query.set(param, value);
        });
        return query;
    };

    const syncUrl = () => {
        const url = new URL(location.href);
        Object.values(PARAMS).forEach((param) => url.searchParams.delete(param));
        url.searchParams.delete('seite');
        filterParams().forEach((value, param) => url.searchParams.set(param, value));
        const loaded = grid.children.length;
        if (loaded > pageSize) url.searchParams.set('seite', String(Math.ceil(loaded / pageSize)));
        history.replaceState(history.state, '', url);
    };

    const syncButtons = () => {
        groups.forEach((group) => {
            group.querySelectorAll('button[data-value]').forEach((button) => {
                const active = button.dataset.value === state[group.dataset.filter];
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });
        });
    };

    const syncMeta = () => {
        if (empty) empty.hidden = total > 0;
        if (live) live.textContent = `${total} ${total === 1 ? 'Eintrag' : 'Einträge'}`;
        if (more) {
            more.hidden = next === null;
            if (moreLink && next !== null) {
                const query = filterParams();
                query.set('seite', String(Math.floor(next / pageSize) + 1));
                moreLink.href = `${location.pathname}?${query}#portfolio`;
            }
        }
    };

    const fetchCards = async (start) => {
        controller?.abort();
        controller = new AbortController();
        const query = filterParams();
        query.set('start', String(start));
        const response = await fetch(`${endpoint}?${query}`, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error(`Portfolio: ${response.status}`);
        return response.json();
    };

    const toCards = (html, revealed) => {
        const template = document.createElement('template');
        template.innerHTML = html;
        const cards = [...template.content.children];
        if (revealed) cards.forEach((card) => { card.dataset.revealed = 'true'; });
        return cards;
    };

    const setBusy = (busy) => {
        grid.setAttribute('aria-busy', String(busy));
        section.classList.toggle('is-loading', busy);
    };

    // --- Nachladen beim Scrollen ---
    const loadMore = async () => {
        if (loading || next === null) return;
        loading = true;
        setBusy(true);
        try {
            const data = await fetchCards(next);
            grid.append(...toCards(data.html, false));
            total = data.total;
            next = data.next;
            syncMeta();
            syncUrl();
        } catch (error) {
            if (error.name === 'AbortError') return; // ein Filterwechsel hat übernommen
            console.error(error);
            loading = false;
            setBusy(false);
            return; // Link bleibt als Ausweg stehen
        }
        loading = false;
        setBusy(false);
        // Steht das Ende noch im Bild (große Bildschirme), gleich weiter
        if (nearEnd) requestAnimationFrame(loadMore);
    };

    if (more) {
        new IntersectionObserver((entries) => {
            nearEnd = entries.some((entry) => entry.isIntersecting);
            if (nearEnd) loadMore();
        }, { rootMargin: '0px 0px 900px 0px' }).observe(more);

        moreLink?.addEventListener('click', (event) => {
            event.preventDefault();
            loadMore();
        });
    }

    // --- Filter ---
    const nameCards = (on) => {
        [...grid.children].forEach((card) => {
            card.style.viewTransitionName = on ? `project-${card.dataset.id}` : '';
            card.style.viewTransitionClass = on ? 'project-card' : '';
        });
    };

    const applyFilter = async (change, { transition = true } = {}) => {
        change();
        syncButtons();
        loading = true;
        setBusy(true);

        let data;
        try {
            data = await fetchCards(0);
        } catch (error) {
            if (error.name === 'AbortError') return; // neuere Auswahl ist unterwegs
            console.error(error);
            loading = false;
            setBusy(false);
            return;
        }

        const swap = () => {
            grid.replaceChildren(...toCards(data.html, true));
            total = data.total;
            next = data.next;
            grid.masonryLayout?.();
            syncMeta();
            syncUrl();
        };

        if (!transition || !document.startViewTransition || prefersReducedMotion()) {
            swap();
        } else {
            // Jede Kachel bekommt kurz einen eigenen Namen, damit sie an ihren neuen Platz gleitet
            root.dataset.vt = 'filter';
            nameCards(true);
            const vt = document.startViewTransition(() => {
                swap();
                nameCards(true);
            });
            vt.ready.catch(() => {});
            await vt.updateCallbackDone.catch(() => {});
            vt.finished.finally(() => {
                nameCards(false);
                delete root.dataset.vt;
            });
        }

        loading = false;
        setBusy(false);
        if (nearEnd) loadMore();
    };

    groups.forEach((group) => {
        group.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-value]');
            if (!button || button.dataset.value === state[group.dataset.filter]) return;
            applyFilter(() => { state[group.dataset.filter] = button.dataset.value; });
        });
    });

    // Suche: kurz nach dem Tippen filtern, ohne Übergang
    let timer;
    search?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (state.query === search.value) return;
            applyFilter(() => { state.query = search.value; }, { transition: false });
        }, 250);
    });
    search?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') search.blur(); // Tastatur auf dem Handy schließen
    });

    section.querySelector('[data-filter-reset]')?.addEventListener('click', () => {
        if (search) search.value = '';
        applyFilter(() => {
            Object.keys(state).forEach((key) => { state[key] = ''; });
        });
    });

    syncButtons();
    syncMeta();
}
