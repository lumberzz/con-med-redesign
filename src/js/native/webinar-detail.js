/**
 * Webinar detail page: content gating + programme timecodes + booking.
 *
 *   • Guests see .cm-video-gate; after login (localStorage session) the gate
 *     is replaced by the native HTML5 player .cm-video-player in place,
 *     without reloading the page.
 *   • Programme rows carry data-cm-seek="<seconds>"; clicking one seeks the
 *     video and starts playback. For guests the click opens the auth modal
 *     and remembers the requested second until login succeeds.
 *   • «Записаться / Добавить в мои мероприятия» toggles the event in the
 *     session's registered list; guests are asked to sign in first.
 *   • The first play records the broadcast in the viewing history.
 */
import { isElementVisible } from './utils.js';
import {
    formatShortName,
    getSession,
    isRegistered,
    markViewed,
    toggleRegistration,
} from './session.js';

export function initWebinarDetail() {
    const root = document.querySelector('[data-cm-webinar-detail]');

    if (!root) {
        return;
    }

    const eventId = Number(root.getAttribute('data-cm-event-id'));

    if (!Number.isInteger(eventId) || eventId <= 0) {
        return;
    }

    const gate = root.querySelector('[data-cm-video-gate]');
    const player = root.querySelector('[data-cm-video-player]');
    const video = root.querySelector('[data-cm-video]');
    const gateLoginButton = gate ? gate.querySelector('[data-cm-auth-open="login"]') : null;
    const accessEl = root.querySelector('[data-cm-player-access]');
    const bookingButton = root.querySelector('[data-cm-booking]');
    const bookingStatus = root.querySelector('[data-cm-booking-status]');
    const bookingAccount = root.querySelector('[data-cm-booking-account]');
    const programButtons = Array.from(root.querySelectorAll('[data-cm-seek]'));
    const chapterItems = Array.from(root.querySelectorAll('[data-cm-chapter]'));

    if (
        !(gate instanceof HTMLElement) ||
        !(player instanceof HTMLElement) ||
        !(video instanceof HTMLVideoElement) ||
        !(bookingButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    let wasAuthenticated = false;
    let pendingSeek = null;
    let pendingBooking = false;
    let metadataFallbackBound = false;
    let authOpenedFromGate = false;

    const bookingLabelAdd = bookingButton.getAttribute('data-cm-booking-label-add') || 'Записаться';
    const bookingLabelRemove = bookingButton.getAttribute('data-cm-booking-label-remove') || 'Отменить запись';

    const setBookingStatus = (message, state = '') => {
        if (!(bookingStatus instanceof HTMLElement)) {
            return;
        }

        bookingStatus.textContent = message;

        if (state) {
            bookingStatus.dataset.state = state;
        } else {
            delete bookingStatus.dataset.state;
        }
    };

    // -------------------------------------------------------------------------
    // Programme: active chapter + seeking
    // -------------------------------------------------------------------------
    const setActiveChapter = (time) => {
        let activeIndex = -1;

        chapterItems.forEach((item, index) => {
            const button = item.querySelector('[data-cm-seek]');
            const start = Number(button instanceof HTMLElement ? button.getAttribute('data-cm-seek') : NaN);

            if (Number.isFinite(start) && time + 0.05 >= start) {
                activeIndex = index;
            }
        });

        if (activeIndex === -1 && chapterItems.length > 0) {
            activeIndex = 0;
        }

        chapterItems.forEach((item, index) => {
            const active = index === activeIndex;
            const button = item.querySelector('[data-cm-seek]');

            item.classList.toggle('cm-program__item--active', active);

            if (button instanceof HTMLElement) {
                if (active) {
                    button.setAttribute('aria-current', 'true');
                } else {
                    button.removeAttribute('aria-current');
                }
            }
        });
    };

    const clampSeek = (seconds) => {
        const max = Number.isFinite(video.duration) && video.duration > 0 ? video.duration : seconds;

        return Math.max(0, Math.min(seconds, max));
    };

    const playVideo = () => {
        const result = video.play();

        if (result && typeof result.catch === 'function') {
            result.catch(() => {
                // Autoplay policies may still require the user to press Play:
                // the seek already happened, so the frame stays on the chapter.
            });
        }
    };

    const seekTo = (seconds) => {
        if (!Number.isFinite(seconds)) {
            return;
        }

        if (video.readyState < 1) {
            pendingSeek = seconds;

            if (!metadataFallbackBound) {
                metadataFallbackBound = true;
                video.addEventListener('loadedmetadata', () => {
                    if (pendingSeek === null) {
                        return;
                    }

                    const target = clampSeek(pendingSeek);
                    pendingSeek = null;
                    video.currentTime = target;
                    setActiveChapter(target);
                    playVideo();
                }, { once: true });
            }

            return;
        }

        const target = clampSeek(seconds);

        try {
            video.currentTime = target;
        } catch {
            pendingSeek = seconds;
            return;
        }

        setActiveChapter(target);
        playVideo();
    };

    programButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const seconds = Number(button.getAttribute('data-cm-seek'));

            if (!Number.isFinite(seconds)) {
                return;
            }

            if (!getSession()) {
                pendingSeek = seconds;
                video.pause();

                if (gateLoginButton instanceof HTMLElement) {
                    gateLoginButton.click();
                }

                return;
            }

            seekTo(seconds);
        });
    });

    video.addEventListener('timeupdate', () => {
        setActiveChapter(video.currentTime);
    });

    video.addEventListener('play', () => {
        if (getSession()) {
            markViewed(eventId);
        }
    });

    // -------------------------------------------------------------------------
    // Session-driven UI
    // -------------------------------------------------------------------------
    const syncBooking = () => {
        const session = getSession();
        const registered = Boolean(session) && isRegistered(eventId);

        bookingButton.textContent = registered ? bookingLabelRemove : bookingLabelAdd;
        bookingButton.setAttribute('aria-pressed', String(registered));
        bookingButton.dataset.state = registered ? 'registered' : 'idle';

        if (bookingAccount instanceof HTMLElement) {
            bookingAccount.hidden = !session;
        }
    };

    const syncAll = ({ initial = false } = {}) => {
        const session = getSession();
        const authenticated = Boolean(session);

        gate.hidden = authenticated;
        player.hidden = !authenticated;

        if (authenticated && accessEl instanceof HTMLElement) {
            accessEl.textContent = `Доступ открыт: ${formatShortName(session.user.fullName)}`;
        }

        if (!authenticated) {
            if (!video.paused) {
                video.pause();
            }

            if (!initial) {
                pendingSeek = null;
                pendingBooking = false;
                setBookingStatus('');
            }
        }

        syncBooking();

        if (authenticated && !wasAuthenticated && !initial) {
            if (pendingSeek !== null) {
                const target = pendingSeek;
                pendingSeek = null;
                pendingBooking = false;
                setBookingStatus('');

                window.requestAnimationFrame(() => {
                    seekTo(target);
                    video.focus();
                });
            } else if (pendingBooking) {
                pendingBooking = false;
                setBookingStatus(
                    `Вход выполнен. Нажмите «${bookingLabelAdd}», чтобы добавить вебинар в мои мероприятия.`,
                    'info'
                );

                window.requestAnimationFrame(() => {
                    bookingButton.focus();
                });
            } else if (authOpenedFromGate) {
                // The gate button that opened the auth dialog is now hidden:
                // hand keyboard focus to the unlocked player instead.
                window.requestAnimationFrame(() => {
                    const active = document.activeElement;

                    if (active instanceof HTMLElement && active !== document.body && active !== video && isElementVisible(active)) {
                        return;
                    }

                    video.focus();
                });
            }
        }

        if (!authenticated) {
            authOpenedFromGate = false;
        }

        wasAuthenticated = authenticated;
    };

    document.addEventListener('cm:session-change', () => {
        syncAll();
    });

    document.addEventListener('cm:auth-open', (event) => {
        const opener = event instanceof CustomEvent && event.detail ? event.detail.opener : null;

        if (opener instanceof Node && gate.contains(opener)) {
            authOpenedFromGate = true;
        }
    });

    // Closing the auth dialog without signing in forgets the pending intent.
    document.addEventListener('cm:auth-close', () => {
        if (!getSession()) {
            pendingSeek = null;
            pendingBooking = false;

            if (bookingStatus instanceof HTMLElement && bookingStatus.dataset.state === 'info') {
                setBookingStatus('');
            }
        }
    });

    // -------------------------------------------------------------------------
    // Booking
    // -------------------------------------------------------------------------
    bookingButton.addEventListener('click', () => {
        if (!getSession()) {
            pendingBooking = true;
            setBookingStatus('Войдите или зарегистрируйтесь, чтобы записаться на вебинар.', 'info');

            if (gateLoginButton instanceof HTMLElement) {
                gateLoginButton.click();
            }

            return;
        }

        try {
            const added = toggleRegistration(eventId);

            if (added) {
                setBookingStatus('Вы записаны. Вебинар появился в разделе «Мои мероприятия».', 'success');
            } else {
                setBookingStatus('Запись отменена. Вебинар удалён из «Моих мероприятий».', 'success');
            }
        } catch (error) {
            setBookingStatus(
                error instanceof Error ? error.message : 'Не удалось изменить запись. Попробуйте ещё раз.',
                'error'
            );
        }
    });

    // Initial state from localStorage (no reload needed after form login).
    syncAll({ initial: true });
    setActiveChapter(0);
}
