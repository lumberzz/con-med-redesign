/**
 * Podcasts catalogue: specialization select + live search by title/host.
 *
 * URL parameters mirror the controls:
 *   ?specialization=<slug>   — specialization slug (default: all)
 *   ?q=<text>                — search query (max 100 characters)
 *
 * All cards are server-rendered; the module only toggles [hidden] on list
 * items and drives the empty state, so playback (audio-player.js) is not
 * interrupted when the currently playing card is filtered out.
 */

const DEFAULT_STATE = {
    specialization: 'all',
    query: '',
};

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

export function initPodcastsFilter() {
    const root = document.querySelector('[data-cm-podcasts]');

    if (!root) {
        return;
    }

    const form = root.querySelector('[data-cm-podcast-filter-form]');
    const specializationSelect = root.querySelector('[data-cm-podcast-specialization]');
    const searchInput = root.querySelector('[data-cm-podcast-search]');
    const searchClear = root.querySelector('[data-cm-podcast-search-clear]');
    const statusRegion = root.querySelector('[data-cm-podcast-status]');
    const grid = root.querySelector('[data-cm-podcast-grid]');
    const empty = root.querySelector('[data-cm-podcast-empty]');
    const resetButtons = Array.from(root.querySelectorAll('[data-cm-podcast-reset]'));
    const items = Array.from(root.querySelectorAll('[data-cm-podcast-item]'));

    if (
        !form ||
        !(specializationSelect instanceof HTMLSelectElement) ||
        !(searchInput instanceof HTMLInputElement) ||
        !grid ||
        !empty ||
        items.length === 0
    ) {
        return;
    }

    const validSpecializations = new Set(Array.from(specializationSelect.options).map((option) => option.value));
    const state = { ...DEFAULT_STATE };

    const entries = items.map((item) => ({
        item,
        specializations: (item.dataset.cmPodcastSpecializations || '').split(/\s+/).filter(Boolean),
        haystack: normalize(item.dataset.cmPodcastSearchText || ''),
    }));

    const readUrl = () => {
        const params = new URLSearchParams(window.location.search);
        const requestedSpec = params.get('specialization') || 'all';

        return {
            specialization: validSpecializations.has(requestedSpec) ? requestedSpec : 'all',
            // Mirror the 100-character maxlength as client-side defence-in-depth.
            query: (params.get('q') || '').slice(0, 100),
        };
    };

    const writeUrl = () => {
        const params = new URLSearchParams();

        if (state.specialization !== 'all') {
            params.set('specialization', state.specialization);
        }

        const trimmedQuery = state.query.trim();

        if (trimmedQuery !== '') {
            params.set('q', trimmedQuery);
        }

        const queryString = params.toString();
        const nextUrl = `${window.location.pathname}${queryString ? `?${queryString}` : ''}${window.location.hash}`;

        window.history.replaceState(window.history.state, '', nextUrl);
    };

    const apply = () => {
        const tokens = normalize(state.query).split(' ').filter(Boolean);
        let visibleCount = 0;

        entries.forEach((entry) => {
            const matchesSpecialization = state.specialization === 'all'
                || entry.specializations.includes(state.specialization);
            const matchesQuery = tokens.length === 0 || tokens.every((token) => entry.haystack.includes(token));
            const visible = matchesSpecialization && matchesQuery;

            entry.item.hidden = !visible;

            if (visible) {
                visibleCount += 1;
            }
        });

        grid.hidden = visibleCount === 0;
        empty.hidden = visibleCount !== 0;

        specializationSelect.value = state.specialization;

        if (searchInput.value !== state.query) {
            searchInput.value = state.query;
        }

        if (searchClear) {
            searchClear.hidden = state.query === '';
        }

        if (statusRegion) {
            const word = pluralRu(visibleCount, 'выпуск', 'выпуска', 'выпусков');
            statusRegion.textContent = `Найдено ${visibleCount} ${word}`;
        }
    };

    const update = () => {
        apply();
        writeUrl();
    };

    specializationSelect.addEventListener('change', () => {
        state.specialization = validSpecializations.has(specializationSelect.value)
            ? specializationSelect.value
            : 'all';
        update();
    });

    searchInput.addEventListener('input', () => {
        state.query = searchInput.value.slice(0, 100);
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

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        state.query = searchInput.value.slice(0, 100);
        update();
    });

    resetButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const cameFromEmptyState = Boolean(button.closest('[data-cm-podcast-empty]'));

            state.specialization = 'all';
            state.query = '';
            update();

            if (cameFromEmptyState) {
                specializationSelect.focus();
            }
        });
    });

    // Specialization tags on cards act as quick filters.
    root.addEventListener('click', (event) => {
        const tagLink = event.target.closest('[data-cm-podcast-spec-link]');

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

        const slug = tagLink.getAttribute('data-cm-podcast-spec-link') || '';

        if (!validSpecializations.has(slug)) {
            return;
        }

        event.preventDefault();
        state.specialization = slug;
        update();
        specializationSelect.focus();
    });

    window.addEventListener('popstate', () => {
        Object.assign(state, readUrl());
        apply();
    });

    Object.assign(state, readUrl());
    apply();
}
