import { prefersReducedMotion } from '../core/env.js';

/**
 * Filter der Portfolio-Übersicht (App/Pages/Layout/ProjectsPage.ss).
 *
 * - Status (Geplant / In Arbeit / Abgeschlossen), Kategorie, beteiligtes Mitglied und Suche lassen sich kombinieren.
 * - Die Auswahl steht in der Adresse (?status=upcoming&kategorie=musikvideo&mitglied=…&suche=…) –
 *   teilbar und beim Zurückkehren erhalten.
 * - Suche: alle Wörter müssen vorkommen, Groß-/Kleinschreibung und Akzente egal („muller“ findet „Müller“).
 *   Durchsucht wird data-search der Kacheln (Project::getSearchText).
 * - Wechsel laufen als View Transition: Kacheln gleiten an ihren neuen Platz, neue blenden ein
 *   (html[data-vt="filter"], Stile in pages/portfolio.scss). Ohne Unterstützung wird einfach umgeschaltet.
 *   Die Suche schaltet beim Tippen ohne Übergang um, damit das Eingabefeld nicht kurz einfriert.
 */

const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ß/g, 'ss');
export default function portfolio(grid) {
    const section = grid.closest('.portfolio');
    const cards = [...grid.querySelectorAll('.project-card')];
    const groups = [...section.querySelectorAll('[data-filter]')];
    const empty = section.querySelector('[data-portfolio-empty]');
    const live = section.querySelector('[data-portfolio-count]');
    const search = section.querySelector('[data-search]');
    const root = document.documentElement;

    const PARAMS = { status: 'status', category: 'kategorie', member: 'mitglied', query: 'suche' };
    const state = { status: '', category: '', member: '', query: '' };
    const haystacks = new Map(cards.map((card) => [card, normalize(card.dataset.search || '')]));

    // Startauswahl aus der Adresse (nur Werte, die es als Knopf gibt)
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

    const matchesQuery = (card) => {
        const words = normalize(state.query).split(/\s+/).filter(Boolean);
        const haystack = haystacks.get(card);
        return words.every((word) => haystack.includes(word));
    };

    const matches = (card) =>
        (!state.status || card.dataset.status === state.status)
        && (!state.category || card.dataset.categories.split(' ').includes(state.category))
        && (!state.member || card.dataset.members.split(' ').includes(state.member))
        && (!state.query.trim() || matchesQuery(card));

    const render = () => {
        let count = 0;
        cards.forEach((card) => {
            const show = matches(card);
            if (show && card.hidden) {
                // Wieder eingeblendete Kacheln nicht zusätzlich per Scroll-Animation hereinholen
                card.dataset.revealed = 'true';
                card.style.opacity = '1';
                card.style.transform = 'none';
            }
            card.hidden = !show;
            if (show) count++;
        });

        groups.forEach((group) => {
            group.querySelectorAll('button[data-value]').forEach((button) => {
                const active = button.dataset.value === state[group.dataset.filter];
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });
        });

        if (empty) empty.hidden = count > 0;
        if (live) live.textContent = `${count} ${count === 1 ? 'Eintrag' : 'Einträge'}`;
        grid.masonryLayout?.();
    };

    const syncUrl = () => {
        const url = new URL(location.href);
        Object.entries(PARAMS).forEach(([key, param]) => {
            const value = state[key].trim();
            if (value) url.searchParams.set(param, value);
            else url.searchParams.delete(param);
        });
        history.replaceState(history.state, '', url);
    };

    const update = (change) => {
        const run = () => {
            change();
            render();
            syncUrl();
        };
        if (!document.startViewTransition || prefersReducedMotion()) {
            run();
            return;
        }

        // Jede Kachel bekommt kurz einen eigenen Namen, damit sie an ihren neuen Platz gleitet
        root.dataset.vt = 'filter';
        cards.forEach((card) => {
            card.style.viewTransitionName = `project-${card.dataset.id}`;
            card.style.viewTransitionClass = 'project-card';
        });
        const transition = document.startViewTransition(run);
        transition.ready.catch(() => {});
        transition.finished.finally(() => {
            cards.forEach((card) => {
                card.style.viewTransitionName = '';
                card.style.viewTransitionClass = '';
            });
            delete root.dataset.vt;
        });
    };

    groups.forEach((group) => {
        group.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-value]');
            if (!button || button.dataset.value === state[group.dataset.filter]) return;
            update(() => { state[group.dataset.filter] = button.dataset.value; });
        });
    });

    // Suche: kurz nach dem Tippen filtern, ohne Übergang
    let timer;
    search?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (state.query === search.value) return;
            state.query = search.value;
            render();
            syncUrl();
        }, 120);
    });
    search?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') search.blur(); // Tastatur auf dem Handy schließen
    });

    section.querySelector('[data-filter-reset]')?.addEventListener('click', () => {
        if (search) search.value = '';
        update(() => {
            Object.keys(state).forEach((key) => { state[key] = ''; });
        });
    });

    render();
}
