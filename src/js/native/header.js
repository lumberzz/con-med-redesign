import { isElementVisible, lockScroll, trapFocus, unlockScroll } from './utils.js';

const DESKTOP_QUERY = '(min-width: 62rem)';
const WIDE_QUERY = '(min-width: 75rem)';

/**
 * Header interactions:
 *   • mobile off-canvas drawer (< 992px)
 *   • MED-LIBRARY mega menu (desktop dropdown, mobile accordion)
 *   • expandable search panel (< 1200px)
 */
export function initHeader() {
    const header = document.querySelector('[data-cm-header]');

    if (!header) {
        return;
    }

    const nav = header.querySelector('.cm-nav');
    const drawer = header.querySelector('[data-cm-nav-drawer]');
    const navToggle = header.querySelector('[data-cm-nav-toggle]');
    const scrim = header.querySelector('[data-cm-nav-scrim]');
    const megaToggle = header.querySelector('[data-cm-mega-toggle]');
    const megaPanel = header.querySelector('[data-cm-mega-panel]');
    const searchToggle = header.querySelector('[data-cm-search-toggle]');
    const searchPanel = header.querySelector('[data-cm-search-panel]');
    const desktop = window.matchMedia(DESKTOP_QUERY);
    const wide = window.matchMedia(WIDE_QUERY);

    if (!nav || !drawer || !navToggle) {
        return;
    }

    let navOpen = false;
    let lastFocused = null;

    const focusNavClose = () => {
        const closeButton = drawer.querySelector('[data-cm-nav-close]');

        if (closeButton) {
            closeButton.focus();
        }
    };

    const setNavOpen = (open, restoreFocus = true) => {
        if (open === navOpen) {
            return;
        }

        navOpen = open;
        nav.classList.toggle('cm-nav--open', open);
        navToggle.setAttribute('aria-expanded', String(open));
        navToggle.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');

        if (scrim) {
            scrim.hidden = !open;
        }

        // On mobile the closed drawer is removed from the tab order and the
        // accessibility tree. On desktop it is the normal navigation row.
        drawer.toggleAttribute('inert', !open && !desktop.matches);

        if (open) {
            const active = document.activeElement;
            lastFocused = active instanceof HTMLElement && active !== document.body
                ? active
                : navToggle;
            lockScroll('nav');
            setSearchOpen(false, false);
            setMegaOpen(false);

            window.requestAnimationFrame(() => {
                focusNavClose();
            });
        } else {
            unlockScroll('nav');

            if (restoreFocus && lastFocused && isElementVisible(lastFocused)) {
                lastFocused.focus();
            } else if (restoreFocus && isElementVisible(navToggle)) {
                navToggle.focus();
            }
        }
    };

    navToggle.addEventListener('click', () => {
        if (!desktop.matches) {
            setNavOpen(!navOpen);
        }
    });

    // Close button and scrim both carry data-cm-nav-close.
    nav.addEventListener('click', (event) => {
        const closer = event.target.closest('[data-cm-nav-close]');

        if (closer && nav.contains(closer)) {
            event.preventDefault();
            setNavOpen(false);
        }
    });

    // Following any link from the mobile drawer dismisses it (also covers
    // placeholder anchors that do not navigate).
    drawer.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (link && !desktop.matches) {
            setNavOpen(false);
        }
    });

    // -------------------------------------------------------------------------
    // Mega menu
    // -------------------------------------------------------------------------
    const setMegaOpen = (open, restoreFocus = false) => {
        if (!megaToggle || !megaPanel) {
            return;
        }

        megaPanel.hidden = !open;
        megaToggle.setAttribute('aria-expanded', String(open));

        if (!open && restoreFocus && isElementVisible(megaToggle)) {
            megaToggle.focus();
        }
    };

    if (megaToggle && megaPanel) {
        megaToggle.addEventListener('click', () => {
            setMegaOpen(megaPanel.hidden);

            if (!megaPanel.hidden) {
                setSearchOpen(false, false);
            }
        });

        // Following a mega-menu link closes the dropdown before navigation.
        megaPanel.addEventListener('click', (event) => {
            if (event.target.closest('.cm-mega__link')) {
                setMegaOpen(false);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Search panel
    // -------------------------------------------------------------------------
    const setSearchOpen = (open, restoreFocus = true) => {
        if (!searchToggle || !searchPanel) {
            return;
        }

        searchPanel.hidden = !open;
        searchToggle.setAttribute('aria-expanded', String(open));
        searchToggle.setAttribute('aria-label', open ? 'Закрыть поиск' : 'Открыть поиск');

        if (open) {
            window.requestAnimationFrame(() => {
                const input = searchPanel.querySelector('input[type="search"]');

                if (input) {
                    input.focus();
                }
            });
        } else if (restoreFocus && isElementVisible(searchToggle)) {
            searchToggle.focus();
        }
    };

    if (searchToggle && searchPanel) {
        searchToggle.addEventListener('click', () => {
            setSearchOpen(searchPanel.hidden);
        });
    }

    // -------------------------------------------------------------------------
    // Shared dismissal
    // -------------------------------------------------------------------------
    document.addEventListener('click', (event) => {
        if (
            megaPanel &&
            megaToggle &&
            !megaPanel.hidden &&
            !megaPanel.contains(event.target) &&
            !megaToggle.contains(event.target)
        ) {
            setMegaOpen(false);
        }

        if (
            searchPanel &&
            searchToggle &&
            !searchPanel.hidden &&
            !searchPanel.contains(event.target) &&
            !searchToggle.contains(event.target)
        ) {
            setSearchOpen(false, false);
        }
    });

    document.addEventListener('keydown', (event) => {
        const authOpen = document.querySelector('[data-cm-auth-modal]:not([hidden])');

        if (authOpen) {
            return;
        }

        if (event.key === 'Escape') {
            if (navOpen) {
                event.preventDefault();
                setNavOpen(false);
                return;
            }

            if (megaPanel && !megaPanel.hidden) {
                event.preventDefault();
                setMegaOpen(false, true);
                return;
            }

            if (searchPanel && !searchPanel.hidden) {
                event.preventDefault();
                setSearchOpen(false);
            }

            return;
        }

        if (navOpen) {
            trapFocus(event, drawer);
        }
    });

    // Opening the auth dialog from the mobile drawer closes the drawer first,
    // so two overlays never compete for focus or scroll lock.
    document.addEventListener('cm:auth-open', () => {
        if (navOpen) {
            setNavOpen(false, false);
        }
    });

    // -------------------------------------------------------------------------
    // Breakpoint synchronisation
    // -------------------------------------------------------------------------
    const syncBreakpoint = () => {
        if (desktop.matches) {
            if (navOpen) {
                setNavOpen(false, false);
            }

            drawer.removeAttribute('inert');
        } else if (!navOpen) {
            drawer.setAttribute('inert', '');
        }

        if (wide.matches) {
            setSearchOpen(false, false);
        }

        setMegaOpen(false);
    };

    desktop.addEventListener('change', syncBreakpoint);
    wide.addEventListener('change', syncBreakpoint);

    // Initial state: the drawer is inert on mobile until opened.
    drawer.toggleAttribute('inert', !desktop.matches);
}
