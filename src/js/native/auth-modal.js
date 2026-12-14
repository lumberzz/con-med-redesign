import { isElementVisible, lockScroll, trapFocus, unlockScroll } from './utils.js';
import { login, loginDemo, register } from './session.js';

const COPY = {
    login: {
        title: 'Вход для специалистов',
        note: 'Доступ к профессиональным материалам открыт только для специалистов здравоохранения.',
    },
    register: {
        title: 'Регистрация специалиста',
        note: 'Укажите ФИО и рабочий e-mail. После регистрации откроется доступ к журналам, вебинарам и личному кабинету.',
    },
    reset: {
        title: 'Восстановление пароля',
        note: 'Укажите e-mail, указанный при регистрации. Мы отправим ссылку для восстановления пароля.',
    },
};

const RESET_STATUS = 'Демонстрационный режим: если адрес зарегистрирован, ссылка для восстановления будет отправлена.';

/**
 * Doctor authentication dialog: login / registration tabs, one-click demo
 * login, password reset, localStorage-backed demo session, focus trap,
 * Escape/backdrop dismissal and scroll lock.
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
    const demoButton = modal.querySelector('[data-cm-auth-demo]');

    if (!dialog || !title || !note || !tabs) {
        return;
    }

    let activeMode = 'login';
    let lastFocused = null;
    let busy = false;

    const panelFor = (mode) => panels.find((panel) => panel.dataset.cmAuthPanel === mode);

    const setStatus = (form, message, state = 'success') => {
        const status = form.querySelector('.cm-auth-form__status');

        if (!status) {
            return;
        }

        status.textContent = message;
        status.dataset.state = state;
    };

    const clearStatuses = () => {
        forms.forEach((form) => {
            const status = form.querySelector('.cm-auth-form__status');

            if (status) {
                status.textContent = '';
                delete status.dataset.state;
            }
        });
    };

    const focusFirstField = (mode) => {
        const panel = panelFor(mode);
        const field = panel
            ? (panel.querySelector('input:not([type="hidden"])') || panel.querySelector('button'))
            : null;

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

    const close = ({ restoreFocus = true } = {}) => {
        if (modal.hidden) {
            return;
        }

        modal.hidden = true;
        unlockScroll('auth');
        document.removeEventListener('keydown', onKeydown);
        clearStatuses();
        document.dispatchEvent(new CustomEvent('cm:auth-close'));

        if (!restoreFocus) {
            return;
        }

        if (lastFocused && isElementVisible(lastFocused)) {
            lastFocused.focus();
            return;
        }

        // The opener may live inside the now-closed mobile drawer or has been
        // replaced by the authenticated profile block.
        const fallback = Array.from(document.querySelectorAll('[data-cm-auth-user] a[href="account.php"], [data-cm-nav-toggle]'))
            .find((element) => isElementVisible(element));

        if (fallback instanceof HTMLElement) {
            fallback.focus();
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
        lastFocused = opener instanceof HTMLElement
            ? opener
            : (active instanceof HTMLElement && active !== document.body ? active : null);
        modal.hidden = false;
        lockScroll('auth');
        setMode(mode);
        document.addEventListener('keydown', onKeydown);

        document.dispatchEvent(new CustomEvent('cm:auth-open', { detail: { mode, opener: lastFocused } }));

        window.requestAnimationFrame(() => {
            focusFirstField(mode);
        });
    };

    /**
     * Close after a successful login/registration. Focus is handed to the page
     * module that reacted to `cm:session-change` (account dashboard heading or
     * webinar player); otherwise it moves to the new header profile link.
     */
    const finishAuth = () => {
        close({ restoreFocus: false });

        window.requestAnimationFrame(() => {
            const active = document.activeElement;

            if (active instanceof HTMLElement && active !== document.body && isElementVisible(active)) {
                return;
            }

            const profileLink = Array.from(document.querySelectorAll('[data-cm-auth-user] a[href="account.php"]'))
                .find((element) => isElementVisible(element));

            if (profileLink instanceof HTMLElement) {
                profileLink.focus();
            }
        });
    };

    const setBusy = (state) => {
        busy = state;
        forms.forEach((form) => {
            const submit = form.querySelector('.cm-auth-form__submit');

            if (submit instanceof HTMLButtonElement) {
                submit.disabled = state;
            }
        });

        if (demoButton instanceof HTMLButtonElement) {
            demoButton.disabled = state;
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
    // One-click demo login
    // -------------------------------------------------------------------------
    if (demoButton) {
        demoButton.addEventListener('click', () => {
            if (busy) {
                return;
            }

            try {
                loginDemo();
                finishAuth();
            } catch (error) {
                const form = demoButton.closest('[data-cm-auth-form]');

                if (form) {
                    setStatus(form, error instanceof Error ? error.message : 'Не удалось выполнить вход.', 'error');
                }
            }
        });
    }

    // -------------------------------------------------------------------------
    // Forms: real client-side login / registration / reset
    // -------------------------------------------------------------------------
    forms.forEach((form) => {
        const kind = form.dataset.cmAuthForm;

        form.addEventListener('input', () => {
            setStatus(form, '');
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            if (kind === 'reset') {
                setStatus(form, RESET_STATUS, 'success');
                return;
            }

            if (busy) {
                return;
            }

            setBusy(true);
            setStatus(form, '');

            try {
                if (kind === 'login') {
                    const email = form.elements.namedItem('login');
                    const password = form.elements.namedItem('password');

                    await login(
                        email instanceof HTMLInputElement ? email.value : '',
                        password instanceof HTMLInputElement ? password.value : ''
                    );
                    form.reset();
                    finishAuth();
                } else if (kind === 'register') {
                    const fullName = form.elements.namedItem('fullName');
                    const email = form.elements.namedItem('email');
                    const password = form.elements.namedItem('password');

                    await register({
                        fullName: fullName instanceof HTMLInputElement ? fullName.value : '',
                        email: email instanceof HTMLInputElement ? email.value : '',
                        password: password instanceof HTMLInputElement ? password.value : '',
                    });
                    form.reset();
                    finishAuth();
                }
            } catch (error) {
                setStatus(
                    form,
                    error instanceof Error ? error.message : 'Не удалось выполнить действие. Попробуйте ещё раз.',
                    'error'
                );
            } finally {
                setBusy(false);
            }
        });
    });
}
