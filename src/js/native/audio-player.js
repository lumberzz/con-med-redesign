/**
 * Global podcast audio player.
 *
 * Any [data-cm-podcast-play] button on a page (home strip or podcasts.php)
 * feeds the single native <audio> element inside the fixed .cm-audio-bar.
 * Pure ES module: play/pause, ±15 s, seek range, 1x/1.25x/1.5x/2x speed,
 * volume/mute, close, ARIA state and «Сейчас играет» indicators on cards.
 */
import { isElementVisible } from './utils.js';

const ALLOWED_RATES = [1, 1.25, 1.5, 2];

function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds <= 0) {
        return '0:00';
    }

    const total = Math.floor(seconds);

    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}

/**
 * Only same-origin audio files are accepted, even though the src comes from
 * server-rendered data attributes.
 */
function normalizeAudioSrc(src) {
    if (typeof src !== 'string' || src.trim() === '') {
        return '';
    }

    try {
        const url = new URL(src, window.location.href);

        if (url.origin !== window.location.origin) {
            return '';
        }

        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return '';
        }

        return url.href;
    } catch {
        return '';
    }
}

export function initAudioPlayer() {
    const bar = document.querySelector('[data-cm-audio-bar]');

    if (!bar) {
        return;
    }

    const audio = bar.querySelector('[data-cm-audio-element]');
    const titleEl = bar.querySelector('[data-cm-audio-title]');
    const cycleEl = bar.querySelector('[data-cm-audio-cycle]');
    const currentEl = bar.querySelector('[data-cm-audio-current]');
    const durationEl = bar.querySelector('[data-cm-audio-duration]');
    const progress = bar.querySelector('[data-cm-audio-progress]');
    const toggleButton = bar.querySelector('[data-cm-audio-toggle]');
    const skipButtons = Array.from(bar.querySelectorAll('[data-cm-audio-skip]'));
    const rateButtons = Array.from(bar.querySelectorAll('[data-cm-audio-rate]'));
    const muteButton = bar.querySelector('[data-cm-audio-mute]');
    const volumeInput = bar.querySelector('[data-cm-audio-volume]');
    const closeButton = bar.querySelector('[data-cm-audio-close]');
    const statusEl = bar.querySelector('[data-cm-audio-status]');
    const playButtons = Array.from(document.querySelectorAll('[data-cm-podcast-play]'));

    if (
        !(audio instanceof HTMLAudioElement) ||
        !(titleEl instanceof HTMLElement) ||
        !(cycleEl instanceof HTMLElement) ||
        !(currentEl instanceof HTMLElement) ||
        !(durationEl instanceof HTMLElement) ||
        !(progress instanceof HTMLInputElement) ||
        !(toggleButton instanceof HTMLButtonElement) ||
        !(muteButton instanceof HTMLButtonElement) ||
        !(volumeInput instanceof HTMLInputElement) ||
        !(closeButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    let currentId = null;
    let currentButton = null;
    let selectedRate = 1;

    const setStatus = (message) => {
        if (statusEl) {
            statusEl.textContent = message;
        }
    };

    const playingNow = () => currentId !== null && !audio.paused && !audio.ended;

    const syncButtons = () => {
        const playing = playingNow();

        playButtons.forEach((button) => {
            const id = button.getAttribute('data-cm-podcast-play') || '';
            const isCurrent = currentId !== null && id === currentId;
            button.setAttribute('aria-pressed', String(isCurrent && playing));

            const card = button.closest('[data-cm-podcast-card]');

            if (card) {
                card.classList.toggle('cm-podcast-card--playing', isCurrent && playing);
            }

            const label = button.querySelector('[data-cm-play-label]');

            if (label) {
                if (isCurrent) {
                    label.textContent = playing ? 'Пауза' : 'Продолжить';
                } else {
                    label.textContent = 'Слушать выпуск';
                }
            }
        });

        toggleButton.setAttribute('aria-pressed', String(playing));
        toggleButton.setAttribute('aria-label', playing ? 'Пауза' : 'Воспроизвести');
    };

    const knownDuration = () => {
        if (Number.isFinite(audio.duration) && audio.duration > 0) {
            return audio.duration;
        }

        const fromData = Number(currentButton ? currentButton.getAttribute('data-cm-audio-duration') : 0);

        return Number.isFinite(fromData) && fromData > 0 ? fromData : 0;
    };

    const updateProgress = () => {
        const duration = knownDuration();
        const current = Number.isFinite(audio.currentTime) ? Math.max(0, audio.currentTime) : 0;

        progress.max = String(duration > 0 ? duration : 100);
        progress.value = String(duration > 0 ? Math.min(current, duration) : 0);
        progress.setAttribute('aria-valuetext', `${formatTime(current)} из ${formatTime(duration)}`);
        currentEl.textContent = formatTime(current);
        durationEl.textContent = formatTime(duration);
    };

    const syncVolume = () => {
        const volume = Math.min(1, Math.max(0, Number(audio.volume)));
        const muted = audio.muted || volume === 0;

        if (Math.abs(Number(volumeInput.value) - volume) > 0.001) {
            volumeInput.value = String(volume);
        }

        muteButton.setAttribute('aria-pressed', String(audio.muted));
        muteButton.setAttribute('aria-label', muted ? 'Включить звук' : 'Выключить звук');
    };

    const syncRates = () => {
        rateButtons.forEach((button) => {
            const rate = Number(button.getAttribute('data-cm-audio-rate'));
            button.setAttribute('aria-pressed', String(Math.abs(rate - selectedRate) < 0.001));
        });
    };

    const startPlayback = async () => {
        if (currentId === null) {
            return;
        }

        try {
            await audio.play();
        } catch (error) {
            // AbortError fires when the user switches tracks quickly — ignore it.
            if (error && error.name === 'AbortError') {
                return;
            }

            setStatus('Не удалось запустить воспроизведение. Попробуйте нажать кнопку ещё раз.');
            syncButtons();
        }
    };

    const loadTrack = (button) => {
        const id = button.getAttribute('data-cm-podcast-play') || '';
        const src = normalizeAudioSrc(button.getAttribute('data-cm-audio-src') || '');

        if (id === '' || src === '') {
            setStatus('Не удалось открыть выпуск: аудиофайл недоступен.');
            return false;
        }

        currentId = id;
        currentButton = button;

        bar.hidden = false;
        document.body.classList.add('cm-has-audio-bar');

        cycleEl.textContent = button.getAttribute('data-cm-audio-cycle') || 'Подкаст CON-MED.RU';
        titleEl.textContent = button.getAttribute('data-cm-audio-title') || 'Подкаст';

        const declaredDuration = Number(button.getAttribute('data-cm-audio-duration')) || 0;
        progress.max = String(declaredDuration > 0 ? declaredDuration : 100);
        progress.value = '0';
        progress.setAttribute('aria-valuetext', `0:00 из ${formatTime(declaredDuration)}`);
        currentEl.textContent = '0:00';
        durationEl.textContent = formatTime(declaredDuration);

        audio.pause();
        audio.src = src;
        audio.load();
        audio.playbackRate = selectedRate;
        audio.volume = Math.min(1, Math.max(0, Number(volumeInput.value)));
        audio.defaultPlaybackRate = selectedRate;

        syncButtons();
        syncRates();
        syncVolume();
        updateProgress();

        return true;
    };

    // -------------------------------------------------------------------------
    // Episode buttons (delegated so future server-rendered cards also work)
    // -------------------------------------------------------------------------
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cm-podcast-play]');

        if (!(button instanceof HTMLElement)) {
            return;
        }

        const id = button.getAttribute('data-cm-podcast-play') || '';

        if (id === currentId) {
            if (audio.paused) {
                startPlayback();
            } else {
                audio.pause();
            }

            return;
        }

        if (loadTrack(button)) {
            startPlayback();
        }
    });

    // -------------------------------------------------------------------------
    // Native audio events
    // -------------------------------------------------------------------------
    audio.addEventListener('play', () => {
        syncButtons();

        if (currentId !== null) {
            setStatus(`Воспроизводится: ${titleEl.textContent || 'подкаст'}`);
        }
    });

    audio.addEventListener('pause', () => {
        syncButtons();
    });

    audio.addEventListener('ended', () => {
        updateProgress();
        syncButtons();
        setStatus('Выпуск завершён. Нажмите «Продолжить», чтобы прослушать ещё раз.');
    });

    audio.addEventListener('timeupdate', updateProgress);
    audio.addEventListener('loadedmetadata', updateProgress);
    audio.addEventListener('durationchange', updateProgress);
    audio.addEventListener('volumechange', syncVolume);
    audio.addEventListener('error', () => {
        if (currentId !== null) {
            setStatus('Не удалось загрузить аудиофайл выпуска. Проверьте соединение и попробуйте снова.');
            syncButtons();
        }
    });

    // -------------------------------------------------------------------------
    // Transport
    // -------------------------------------------------------------------------
    toggleButton.addEventListener('click', () => {
        if (!playingNow()) {
            startPlayback();
        } else {
            audio.pause();
        }
    });

    skipButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (currentId === null) {
                return;
            }

            const delta = Number(button.getAttribute('data-cm-audio-skip')) || 0;
            const duration = knownDuration();

            if (audio.readyState < 1) {
                return;
            }

            let next = Math.max(0, audio.currentTime + delta);

            if (duration > 0) {
                // Keep a tiny margin before the end so «+15» does not end the
                // fragment abruptly when the user just wants to seek forward.
                const maxTime = Math.max(0, duration - 0.1);
                next = Math.min(maxTime, next);
            }

            try {
                audio.currentTime = next;
            } catch {
                return;
            }

            updateProgress();
            setStatus(delta < 0 ? 'Назад на 15 секунд' : 'Вперёд на 15 секунд');
        });
    });

    progress.addEventListener('input', () => {
        const value = Number(progress.value);
        const duration = knownDuration();

        if (!Number.isFinite(value)) {
            return;
        }

        if (duration > 0 && audio.readyState >= 1) {
            try {
                audio.currentTime = Math.min(duration, Math.max(0, value));
            } catch {
                // Seeking is not available yet — the range still shows the position.
            }
        }

        currentEl.textContent = formatTime(value);
        progress.setAttribute('aria-valuetext', `${formatTime(value)} из ${formatTime(duration)}`);
    });

    // -------------------------------------------------------------------------
    // Playback speed
    // -------------------------------------------------------------------------
    rateButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const rate = Number(button.getAttribute('data-cm-audio-rate'));

            if (!ALLOWED_RATES.includes(rate)) {
                return;
            }

            selectedRate = rate;
            audio.defaultPlaybackRate = rate;
            audio.playbackRate = rate;
            syncRates();
            setStatus(`Скорость воспроизведения: ${rate}x`);
        });
    });

    // -------------------------------------------------------------------------
    // Volume
    // -------------------------------------------------------------------------
    volumeInput.addEventListener('input', () => {
        const value = Math.min(1, Math.max(0, Number(volumeInput.value)));

        audio.volume = Number.isFinite(value) ? value : 1;

        if (audio.muted && audio.volume > 0) {
            audio.muted = false;
        }

        syncVolume();
    });

    muteButton.addEventListener('click', () => {
        audio.muted = !audio.muted;
        syncVolume();
        setStatus(audio.muted ? 'Звук выключен' : 'Звук включён');
    });

    // -------------------------------------------------------------------------
    // Close
    // -------------------------------------------------------------------------
    closeButton.addEventListener('click', () => {
        const lastTrigger = currentButton;

        audio.pause();
        audio.removeAttribute('src');
        audio.load();

        currentId = null;
        currentButton = null;
        bar.hidden = true;
        document.body.classList.remove('cm-has-audio-bar');

        titleEl.textContent = 'Выпуск не выбран';
        cycleEl.textContent = 'Подкаст CON-MED.RU';
        currentEl.textContent = '0:00';
        durationEl.textContent = '0:00';
        progress.max = '100';
        progress.value = '0';
        progress.setAttribute('aria-valuetext', '0:00 из 0:00');

        syncButtons();
        setStatus('Аудиоплеер закрыт.');

        window.requestAnimationFrame(() => {
            const target = lastTrigger && isElementVisible(lastTrigger)
                ? lastTrigger
                : playButtons.find((button) => isElementVisible(button));

            if (target instanceof HTMLElement) {
                target.focus();
            }
        });
    });

    syncButtons();
    syncRates();
    updateProgress();
}
