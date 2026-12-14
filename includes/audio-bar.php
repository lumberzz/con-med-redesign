<?php

declare(strict_types=1);

/**
 * Fixed bottom podcast player. Rendered once per page (inside footer.php) and
 * controlled by src/js/native/audio-player.js: any [data-cm-podcast-play]
 * button on the page feeds the single native <audio> element below.
 */
?>
<section class="cm-audio-bar" aria-label="Аудиоплеер подкастов" data-cm-audio-bar hidden>
    <div class="cm-container cm-audio-bar__inner">
        <div class="cm-audio-bar__info">
            <p class="cm-audio-bar__eyebrow" data-cm-audio-cycle>Подкаст CON-MED.RU</p>
            <p class="cm-audio-bar__title" data-cm-audio-title>Выпуск не выбран</p>
        </div>

        <div class="cm-audio-bar__timeline">
            <span class="cm-audio-bar__time" data-cm-audio-current>0:00</span>
            <input
                class="cm-audio-bar__progress"
                type="range"
                min="0"
                max="100"
                step="0.1"
                value="0"
                aria-label="Позиция воспроизведения"
                aria-valuetext="0:00 из 0:00"
                data-cm-audio-progress
            >
            <span class="cm-audio-bar__time" data-cm-audio-duration>0:00</span>
        </div>

        <div class="cm-audio-bar__transport">
            <button class="cm-audio-bar__skip" type="button" data-cm-audio-skip="-15" aria-label="Назад на 15 секунд">
                <span class="cm-audio-bar__skip-label" aria-hidden="true">−15 с</span>
            </button>

            <button class="cm-audio-bar__toggle" type="button" data-cm-audio-toggle aria-label="Воспроизвести" aria-pressed="false">
                <svg class="cm-audio-bar__icon cm-audio-bar__icon--play" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                    <path d="M6.5 4.3l9.5 5.7-9.5 5.7V4.3z" fill="currentColor"></path>
                </svg>
                <svg class="cm-audio-bar__icon cm-audio-bar__icon--pause" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                    <path d="M7 4.5v11M13 4.5v11" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"></path>
                </svg>
            </button>

            <button class="cm-audio-bar__skip" type="button" data-cm-audio-skip="15" aria-label="Вперёд на 15 секунд">
                <span class="cm-audio-bar__skip-label" aria-hidden="true">+15 с</span>
            </button>
        </div>

        <div class="cm-audio-bar__controls">
            <div class="cm-audio-bar__rates" role="group" aria-label="Скорость воспроизведения">
                <button class="cm-audio-bar__rate" type="button" data-cm-audio-rate="1" aria-pressed="true">1x</button>
                <button class="cm-audio-bar__rate" type="button" data-cm-audio-rate="1.25" aria-pressed="false">1.25x</button>
                <button class="cm-audio-bar__rate" type="button" data-cm-audio-rate="1.5" aria-pressed="false">1.5x</button>
                <button class="cm-audio-bar__rate" type="button" data-cm-audio-rate="2" aria-pressed="false">2x</button>
            </div>

            <div class="cm-audio-bar__volume">
                <button class="cm-audio-bar__mute" type="button" data-cm-audio-mute aria-label="Выключить звук" aria-pressed="false">
                    <svg class="cm-audio-bar__icon cm-audio-bar__icon--sound" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                        <path d="M3 7h2.6L9 4.2v9.6L5.6 11H3V7z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"></path>
                        <path d="M11.6 6.6a3.1 3.1 0 0 1 0 4.8M13.6 4.8a5.6 5.6 0 0 1 0 8.4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"></path>
                    </svg>
                    <svg class="cm-audio-bar__icon cm-audio-bar__icon--muted" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                        <path d="M3 7h2.6L9 4.2v9.6L5.6 11H3V7z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"></path>
                        <path d="M12 7l3.5 4M15.5 7L12 11" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"></path>
                    </svg>
                </button>
                <input
                    class="cm-audio-bar__volume-range"
                    type="range"
                    min="0"
                    max="1"
                    step="0.05"
                    value="1"
                    aria-label="Громкость"
                    data-cm-audio-volume
                >
            </div>
        </div>

        <button class="cm-audio-bar__close" type="button" data-cm-audio-close aria-label="Закрыть аудиоплеер">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                <path d="M4 4l10 10M14 4L4 14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"></path>
            </svg>
        </button>

        <p class="cm-visually-hidden" role="status" aria-live="polite" data-cm-audio-status></p>
        <audio class="cm-audio-bar__audio" data-cm-audio-element preload="none" hidden></audio>
    </div>
</section>
