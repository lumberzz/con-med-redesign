/**
 * Shared native helpers for the CON-MED.RU prototype.
 * No dependencies; ES2020+ (inert, matchMedia, CustomEvent).
 */

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

/**
 * A conservative visibility check: ignores [hidden], [inert] and anything
 * whose computed style removes it from the rendering tree.
 */
export function isElementVisible(element) {
    if (!(element instanceof HTMLElement)) {
        return false;
    }

    if (element.closest('[hidden], [inert]')) {
        return false;
    }

    const style = window.getComputedStyle(element);

    if (style.display === 'none' || style.visibility === 'hidden') {
        return false;
    }

    return element.getClientRects().length > 0;
}

export function getFocusable(container) {
    return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(isElementVisible);
}

/**
 * Keep Tab / Shift+Tab inside an open overlay.
 */
export function trapFocus(event, container) {
    if (event.key !== 'Tab') {
        return;
    }

    const focusable = getFocusable(container);

    if (focusable.length === 0) {
        event.preventDefault();
        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = document.activeElement;

    if (!container.contains(active)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
        return;
    }

    if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
    }
}

// -----------------------------------------------------------------------------
// Scroll lock — reference counted across overlays
// -----------------------------------------------------------------------------
const scrollLocks = new Set();
let scrollLocked = false;
let previousPaddingRight = '';

function syncScrollLock() {
    const shouldLock = scrollLocks.size > 0;

    if (shouldLock === scrollLocked) {
        return;
    }

    if (shouldLock) {
        // Measure before overflow:hidden removes the scrollbar.
        const scrollbarWidth = Math.max(0, window.innerWidth - document.documentElement.clientWidth);

        previousPaddingRight = document.body.style.paddingRight;

        if (scrollbarWidth > 0) {
            document.body.style.paddingRight = `${scrollbarWidth}px`;
        }

        document.body.classList.add('cm-page--locked');
    } else {
        document.body.classList.remove('cm-page--locked');
        document.body.style.paddingRight = previousPaddingRight;
    }

    scrollLocked = shouldLock;
}

export function lockScroll(token) {
    scrollLocks.add(token);
    syncScrollLock();
}

export function unlockScroll(token) {
    scrollLocks.delete(token);
    syncScrollLock();
}
