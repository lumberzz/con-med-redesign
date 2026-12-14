/**
 * Conferences archive: status tabs, combined filtering (specialization +
 * «Только с баллами НМО» + live search by title/speaker) and two-way URL
 * synchronisation.
 *
 * URL parameters:
 *   tab=upcoming|past                  — active status tab (default: upcoming)
 *   specialization=<slug>              — specialization slug (default: all)
 *   type=webinar|conference|lecture    — event type from the main menu (optional)
 *   nmo=1                              — only events with NMO points
 *   q=<text>                           — live search query
 *
 * Both tabs are rendered by PHP; this module only toggles [hidden] on the
 * cards and panels, so the page stays usable if a filter yields no results
 * (each tab has its own .cm-empty-state with a reset button).
 */

const DEFAULT_STATE = {
    tab: 'upcoming',
    specialization: 'all',
    type: '',
    nmo: false,
    query: '',
};

const TYPE_LABELS = {
    webinar: 'Вебинары',
    conference: 'Конференции',
    lecture: 'Лектории',
};

/**
 * Case- and «ё/е»-insensitive normalisation for Russian search queries.
 */
function normalize(value) {
    return String(value || '')
        .toLowerCase()
        .replace(/ё/g, 'е')
        .replace(/\s+/g, ' ')
        .trim();
}

function pluralRu(count, one, few, many) {
    const mod100 = Math.abs(count) % 100;
    const mod10 = mod100 % 10;

    if (mod100 >= 11 && mod100 <= 14) {
        return many;
    }

    if (mod10 === 1) {
        return one;
    }

    if (mod10 >= 2 && mod10 <= 4) {
        return few;
    }

    return many;
}

export function initConferencesFilter() {
    const root = document.querySelector('[data-cm-conferences]');

    if (!root) {
        return;
    }

    const form = root.querySelector('[data-cm-filter-form]');
    const tabs = Array.from(root.querySelectorAll('[data-cm-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-cm-panel]'));
    const specializationSelect = root.querySelector('[data-cm-filter-specialization]');
    const nmoCheckbox = root.querySelector('[data-cm-filter-nmo]');
    const searchInput = root.querySelector('[data-cm-filter-search]');
    const searchClear = root.querySelector('[data-cm-search-clear]');
    const statusRegion = root.querySelector('[data-cm-status]');
    const typeChip = root.querySelector('[data-cm-type-chip]');
    const typeChipLabel = typeChip ? typeChip.querySelector('[data-cm-type-chip-label]') : null;
    const resetButtons = Array.from(root.querySelectorAll('[data-cm-filter-reset]'));
    const cards = Array.from(root.querySelectorAll('[data-cm-event]'));

    if (
        !form ||
        tabs.length === 0 ||
        !specializationSelect ||
        !nmoCheckbox ||
        !searchInput ||
        cards.length === 0
    ) {
        return;
    }

    const validSpecializations = new Set(
        Array.from(specializationSelect.options).map((option) => option.value)
    );
    const validTypes = new Set(cards.map((card) => card.dataset.cmType).filter(Boolean));
    const statuses = tabs.map((tab) => tab.dataset.cmTab);
    const defaultTab = statuses.includes(DEFAULT_STATE.tab) ? DEFAULT_STATE.tab : statuses[0];

    // Pre-compute the searchable text once; cards never change at runtime.
    const items = cards.map((card) => ({
        item: card.closest('li') || card,
        status: card.dataset.cmStatus || '',
        type: card.dataset.cmType || '',
        specializations: (card.dataset.cmSpecializations || '').split(/\s+/).filter(Boolean),
        nmo: card.dataset.cmNmo === '1',
        haystack: normalize(`${card.dataset.cmTitle || ''} ${card.dataset.cmSpeakers || ''}`),
    }));

    const state = { ...DEFAULT_STATE, tab: defaultTab };

    // -------------------------------------------------------------------------
    // URL <-> state
    // -------------------------------------------------------------------------
    const readUrl = () => {
        const params = new URLSearchParams(window.location.search);
        const requestedTab = params.get('tab');
        const requestedSpecialization = params.get('specialization') || 'all';
        const requestedType = params.get('type') || '';

        return {
            tab: requestedTab === 'past' ? 'past' : defaultTab,
            specialization: validSpecializations.has(requestedSpecialization)
                ? requestedSpecialization
                : 'all',
            type: validTypes.has(requestedType) ? requestedType : '',
            nmo: params.get('nmo') === '1',
            // Client-side defence-in-depth: mirror the 100-char maxlength of
            // the search inputs so a crafted link cannot inject a huge query.
            query: (params.get('q') || '').slice(0, 100),
        };
    };

    const writeUrl = () => {
        const params = new URLSearchParams();

        if (state.tab !== defaultTab) {
            params.set('tab', state.tab);
        }

        if (state.specialization !== 'all') {
            params.set('specialization', state.specialization);
        }

        if (state.type !== '') {
            params.set('type', state.type);
        }

        if (state.nmo) {
            params.set('nmo', '1');
        }

        const trimmedQuery = state.query.trim();

        if (trimmedQuery !== '') {
            params.set('q', trimmedQuery);
        }

        const queryString = params.toString();
        const nextUrl = `${window.location.pathname}${queryString ? `?${queryString}` : ''}${window.location.hash}`;

        window.history.replaceState(window.history.state, '', nextUrl);
    };

    // -------------------------------------------------------------------------
    // Rendering
    // -------------------------------------------------------------------------
    const matches = (item, tokens) => {
        if (state.specialization !== 'all' && !item.specializations.includes(state.specialization)) {
            return false;
        }

        if (state.type !== '' && item.type !== state.type) {
            return false;
        }

        if (state.nmo && !item.nmo) {
            return false;
        }

        if (tokens.length > 0 && !tokens.every((token) => item.haystack.includes(token))) {
            return false;
        }

        return true;
    };

    const apply = () => {
        const tokens = normalize(state.query).split(' ').filter(Boolean);
        const counts = Object.fromEntries(statuses.map((status) => [status, 0]));

        items.forEach((item) => {
            const visible = matches(item, tokens);
            item.item.hidden = !visible;

            if (visible && Object.prototype.hasOwnProperty.call(counts, item.status)) {
                counts[item.status] += 1;
            }
        });

        tabs.forEach((tab) => {
            const status = tab.dataset.cmTab;
            const selected = status === state.tab;
            const counter = tab.querySelector('[data-cm-tab-count]');

            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;

            if (counter) {
                counter.textContent = String(counts[status] ?? 0);
            }
        });

        panels.forEach((panel) => {
            const status = panel.dataset.cmPanel;
            const active = status === state.tab;
            const count = counts[status] ?? 0;
            const grid = panel.querySelector('[data-cm-grid]');
            const empty = panel.querySelector('[data-cm-empty]');

            panel.hidden = !active;

            if (grid) {
                grid.hidden = count === 0;
            }

            if (empty) {
                empty.hidden = count !== 0;
            }
        });

        // Controls reflect the current state.
        specializationSelect.value = state.specialization;
        nmoCheckbox.checked = state.nmo;

        if (searchInput.value !== state.query) {
            searchInput.value = state.query;
        }

        if (searchClear) {
            searchClear.hidden = state.query === '';
        }

        if (typeChip) {
            typeChip.hidden = state.type === '';

            if (typeChipLabel) {
                typeChipLabel.textContent = TYPE_LABELS[state.type] || state.type;
            }
        }

        if (statusRegion) {
            const activeCount = counts[state.tab] ?? 0;
            const word = pluralRu(activeCount, 'событие', 'события', 'событий');
            statusRegion.textContent = `Найдено ${activeCount} ${word}`;
        }
    };

    const update = () => {
        apply();
        writeUrl();
    };

    // -------------------------------------------------------------------------
    // Tabs: click + ArrowLeft / ArrowRight / Home / End (roving tabindex)
    // -------------------------------------------------------------------------
    const activateTab = (nextTab, moveFocus = false) => {
        if (!statuses.includes(nextTab)) {
            return;
        }

        if (state.tab === nextTab) {
            if (moveFocus) {
                tabs.find((tab) => tab.dataset.cmTab === nextTab)?.focus();
            }

            return;
        }

        state.tab = nextTab;
        update();

        if (moveFocus) {
            tabs.find((tab) => tab.dataset.cmTab === nextTab)?.focus();
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            activateTab(tab.dataset.cmTab);
        });

        tab.addEventListener('keydown', (event) => {
            let nextIndex = null;

            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            }

            if (nextIndex === null) {
                return;
            }

            event.preventDefault();
            activateTab(tabs[nextIndex].dataset.cmTab, true);
        });
    });

    // -------------------------------------------------------------------------
    // Filter controls
    // -------------------------------------------------------------------------
    specializationSelect.addEventListener('change', () => {
        state.specialization = validSpecializations.has(specializationSelect.value)
            ? specializationSelect.value
            : 'all';
        update();
    });

    nmoCheckbox.addEventListener('change', () => {
        state.nmo = nmoCheckbox.checked;
        update();
    });

    searchInput.addEventListener('input', () => {
        state.query = searchInput.value;
        update();
    });

    if (searchClear) {
        searchClear.addEventListener('click', () => {
            state.query = '';
            searchInput.value = '';
            update();
            searchInput.focus();
        });
    }

    // Enter inside the search field must not reload the page.
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        state.query = searchInput.value;
        update();
    });

    if (typeChip) {
        typeChip.addEventListener('click', () => {
            state.type = '';
            update();
            specializationSelect.focus();
        });
    }

    resetButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const cameFromEmptyState = Boolean(button.closest('[data-cm-empty]'));

            state.specialization = 'all';
            state.type = '';
            state.nmo = false;
            state.query = '';
            update();

            // The empty state disappears after the reset; move focus to a
            // stable control instead of letting it fall back to <body>.
            if (cameFromEmptyState) {
                specializationSelect.focus();
            }
        });
    });

    // Specialization tags inside result cards act as quick filters.
    root.addEventListener('click', (event) => {
        const tagLink = event.target.closest('[data-cm-spec-link]');

        if (!tagLink || !root.contains(tagLink)) {
            return;
        }

        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const slug = tagLink.dataset.cmSpecLink || '';

        if (!validSpecializations.has(slug)) {
            return;
        }

        event.preventDefault();
        state.specialization = slug;
        update();
    });

    // Third-party back/forward navigation (e.g. returning from the home page).
    window.addEventListener('popstate', () => {
        Object.assign(state, readUrl());
        apply();
    });

    // -------------------------------------------------------------------------
    // Initial state comes from the URL (shared links, tags from the Home page)
    // -------------------------------------------------------------------------
    Object.assign(state, readUrl());
    apply();
}
