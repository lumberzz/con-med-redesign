import { isElementVisible, lockScroll, trapFocus, unlockScroll } from './utils.js';

const COPY = {
    login: {
        title: 'Вход для специалистов',
        note: 'Доступ к профессиональным материалам открыт только для специалистов здравоохранения.',
    },
    register: {
        title: 'Регистрация специалиста',
        note: 'Укажите рабочий e-mail. После регистрации откроется доступ к журналам, вебинарам и лекториям.',
    },
    reset: {
        title: 'Восстановление пароля',
        note: 'Укажите e-mail, указанный при регистрации. Мы отправим ссылку для восстановления пароля.',
    },
};

const STATUS = {
    login: 'Демонстрационный режим: данные проверены. Отправка формы будет подключена к API.',
    register: 'Демонстрационный режим: данные проверены. Регистрация будет доступна после подключения API.',
    reset: 'Демонстрационный режим: если адрес зарегистрирован, ссылка для восстановления будет отправлена.',
};

/**
 * Doctor authentication dialog: login / register tabs, password reset,
 * native validation, focus trap, Escape/backdrop dismissal and scroll lock.
 */
export function initAuthModal() {
    const modal = document.querySelector('[data-cm-auth-modal]');

    if (!modal) {
        return;
    }

    const dialog = modal.querySelector('[data-cm-auth-dialog]');
    const title = modal.querySelector('[data-cm-auth-title]');
    const note = modal.querySelector('[data-cm-auth-note]');
    const tabs = modal.querySelector('[data-cm-auth-tabs]');
    const tabButtons = Array.from(modal.querySelectorAll('[data-cm-auth-tab]'));
    const panels = Array.from(modal.querySelectorAll('[data-cm-auth-panel]'));
    const forms = Array.from(modal.querySelectorAll('[data-cm-auth-form]'));
    const resetButton = modal.querySelector('[data-cm-auth-reset]');
    const backButton = modal.querySelector('[data-cm-auth-back]');

    if (!dialog || !title || !note || !tabs) {
        return;
    }

    let activeMode = 'login';
    let lastFocused = null;

    const panelFor = (mode) => panels.find((panel) => panel.dataset.cmAuthPanel === mode);

    const clearStatuses = () => {
        forms.forEach((form) => {
            const status = form.querySelector('.cm-auth-form__status');

            if (status) {
                status.textContent = '';
            }
        });
    };

    const focusFirstField = (mode) => {
        const panel = panelFor(mode);
        const field = panel ? panel.querySelector('input:not([type="hidden"]), button') : null;

        if (field) {
            field.focus();
        } else {
            dialog.focus();
        }
    };

    const setMode = (mode, focus = false) => {
        if (!COPY[mode]) {
            return;
        }

        activeMode = mode;
        title.textContent = COPY[mode].title;
        note.textContent = COPY[mode].note;
        tabs.hidden = mode === 'reset';
        clearStatuses();

        tabButtons.forEach((button) => {
            const selected = button.dataset.cmAuthTab === mode;

            button.setAttribute('aria-selected', String(selected));
            button.tabIndex = selected ? 0 : -1;
        });

        panels.forEach((panel) => {
            panel.hidden = panel.dataset.cmAuthPanel !== mode;
        });

        dialog.scrollTop = 0;

        if (focus) {
            window.requestAnimationFrame(() => {
                focusFirstField(mode);
            });
        }
    };

    const onKeydown = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        trapFocus(event, dialog);
    };

    const open = (mode = 'login', opener = null) => {
        if (!modal.hidden) {
            setMode(mode, true);
            return;
        }

        const active = document.activeElement;
        lastFocused = active instanceof HTMLElement && active !== document.body
            ? active
            : opener;
        modal.hidden = false;
        lockScroll('auth');
        setMode(mode);
        document.addEventListener('keydown', onKeydown);

        document.dispatchEvent(new CustomEvent('cm:auth-open', { detail: { mode } }));

        window.requestAnimationFrame(() => {
            focusFirstField(mode);
        });
    };

    const close = () => {
        if (modal.hidden) {
            return;
        }

        modal.hidden = true;
        unlockScroll('auth');
        document.removeEventListener('keydown', onKeydown);
        clearStatuses();

        if (lastFocused && isElementVisible(lastFocused)) {
            lastFocused.focus();
            return;
        }

        // The opener may live inside the now-closed mobile drawer.
        const navToggle = document.querySelector('[data-cm-nav-toggle]');

        if (navToggle && isElementVisible(navToggle)) {
            navToggle.focus();
        }
    };

    // -------------------------------------------------------------------------
    // Openers and dismissal
    // -------------------------------------------------------------------------
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-cm-auth-open]');

        if (!opener) {
            return;
        }

        event.preventDefault();
        open(opener.getAttribute('data-cm-auth-open') || 'login', opener);
    });

    modal.addEventListener('click', (event) => {
        if (event.target.closest('[data-cm-auth-close]')) {
            event.preventDefault();
            close();
        }
    });

    // -------------------------------------------------------------------------
    // Tabs: click and arrow-key navigation
    // -------------------------------------------------------------------------
    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setMode(button.dataset.cmAuthTab);
        });

        button.addEventListener('keydown', (event) => {
            const order = ['login', 'register'];
            const current = order.indexOf(activeMode);
            let next = -1;

            if (event.key === 'ArrowRight') {
                next = (current + 1) % order.length;
            } else if (event.key === 'ArrowLeft') {
                next = (current - 1 + order.length) % order.length;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = order.length - 1;
            }

            if (next === -1) {
                return;
            }

            event.preventDefault();
            const nextMode = order[next];
            setMode(nextMode);
            const nextTab = tabButtons.find((tab) => tab.dataset.cmAuthTab === nextMode);

            if (nextTab) {
                nextTab.focus();
            }
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', () => {
            setMode('reset', true);
        });
    }

    if (backButton) {
        backButton.addEventListener('click', () => {
            setMode('login', true);
        });
    }

    // -------------------------------------------------------------------------
    // Demo submit — validates, then explains that the API is not connected yet
    // -------------------------------------------------------------------------
    forms.forEach((form) => {
        const status = form.querySelector('.cm-auth-form__status');
        const kind = form.dataset.cmAuthForm;

        if (status) {
            form.addEventListener('input', () => {
                status.textContent = '';
            });
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            if (status) {
                status.textContent = STATUS[kind] || STATUS.login;
            }
        });
    });
}
