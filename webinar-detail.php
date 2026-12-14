<?php

declare(strict_types=1);

/**
 * Webinar / conference detail page (Stage 2).
 *
 * Routing: webinar-detail.php?id=<numeric detail_id>. The public id is cast
 * with (int) and looked up in the mock dataset; unknown or missing ids fall
 * back to the reference webinar WEB-3352266 («Сквозь туман депрессии…»).
 *
 * Sections:
 *   • breadcrumbs            — Главная → Видеоконференции → Название
 *   • .cm-detail-head        — dates, НМО badge, title, tags, views
 *   • .cm-video-gate         — academic stub for guests (video not playable)
 *   • .cm-video-player       — native HTML5 player, unlocked after login
 *   • .cm-detail-booking     — registration button + event facts
 *   • .cm-speaker-card       — lecturers with degree, position, institution
 *   • .cm-program            — timed programme; timecodes seek the video
 *
 * Content gating is client-side and demonstration-only: PHP renders both
 * states, src/js/native/webinar-detail.js toggles them from the localStorage
 * session and unlocks the local MP4 stream without reloading the page.
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'webinar-detail';

require_once __DIR__ . '/includes/functions.php';

$cmEvents = (array) ($data['webinars'] ?? []);
$cmDefaultDetailId = 3352266;

$cmRawId = $_GET['id'] ?? 0;
$cmRequestedId = is_scalar($cmRawId) ? (int) $cmRawId : 0;
$cmEvent = cm_find_event_by_detail_id($cmEvents, $cmRequestedId);

if ($cmEvent === null) {
    $cmEvent = cm_find_event_by_detail_id($cmEvents, $cmDefaultDetailId);
}

if ($cmEvent === null) {
    $cmEvent = $cmEvents[0] ?? null;
}

if ($cmEvent === null) {
    http_response_code(404);
    exit('Событие не найдено.');
}

$cmDetail = cm_webinar_detail($data, $cmEvent);
$cmEvent = $cmDetail['event'];
$cmLecturers = $cmDetail['lecturers'];
$cmProgram = $cmDetail['program'];
$cmVideo = $cmDetail['video'];
$cmPublishedAt = $cmDetail['published_at'];
$cmViews = $cmDetail['views'];

$cmSpecializations = cm_specializations_index((array) ($data['specializations'] ?? []));
$cmSpecName = static function (string $slug) use ($cmSpecializations): string {
    return (string) ($cmSpecializations[$slug]['name'] ?? $slug);
};
$cmSpecTagUrl = static function (string $slug): string {
    return 'conferences.php?specialization=' . rawurlencode($slug);
};

$cmDetailId = (int) ($cmEvent['detail_id'] ?? 0);
$cmEventId = (string) ($cmEvent['id'] ?? '');
$cmTitle = (string) ($cmEvent['title'] ?? '');
$cmLead = (string) ($cmEvent['lead'] ?? '');
$cmStartsAt = (string) ($cmEvent['starts_at'] ?? '');
$cmDurationMin = (int) ($cmEvent['duration_min'] ?? 90);
$cmDurationWord = cm_plural_ru($cmDurationMin, 'минута', 'минуты', 'минут');
$cmEventType = cm_event_type_label((string) ($cmEvent['type'] ?? 'webinar'));
$cmSpecs = array_values(array_map('strval', (array) ($cmEvent['specializations'] ?? [])));
$cmIsPast = ($cmEvent['status'] ?? '') === 'past';
$cmHasNmo = !empty($cmEvent['nmo']);
$cmNmoPoints = (int) ($cmEvent['nmo_points'] ?? 0);
$cmViewsWord = cm_plural_ru($cmViews, 'просмотр', 'просмотра', 'просмотров');
$cmAddLabel = $cmIsPast ? 'Добавить в мои мероприятия' : 'Записаться на вебинар';
$cmVideoSrc = cm_safe_href((string) ($cmVideo['src'] ?? 'assets/media/webinar-demo.mp4'));
$cmVideoPoster = cm_safe_href((string) ($cmVideo['poster'] ?? 'assets/media/webinar-poster.svg'));
$cmVideoDuration = (string) ($cmVideo['duration_label'] ?? '01:00');

$pageTitle = $cmTitle;
$pageDescription = cm_excerpt($cmLead, 160);

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main
    id="cm-main"
    data-cm-webinar-detail
    data-cm-event-id="<?= $cmDetailId ?>"
>
    <div class="cm-detail">
        <div class="cm-container">
            <nav class="cm-breadcrumbs" aria-label="Хлебные крошки">
                <ol class="cm-breadcrumbs__list">
                    <li class="cm-breadcrumbs__item">
                        <a class="cm-breadcrumbs__link" href="index.php">Главная</a>
                    </li>
                    <li class="cm-breadcrumbs__item">
                        <a class="cm-breadcrumbs__link" href="conferences.php">Видеоконференции</a>
                    </li>
                    <li class="cm-breadcrumbs__item">
                        <span class="cm-breadcrumbs__current" aria-current="page"><?= cm_e($cmTitle) ?></span>
                    </li>
                </ol>
            </nav>
        </div>

        <header class="cm-detail-head">
            <div class="cm-container">
                <p class="cm-detail-head__meta">
                    <span class="cm-detail-head__type"><?= cm_e($cmEventType) ?></span>
                    <span class="cm-detail-head__sep" aria-hidden="true">·</span>
                    <span class="cm-detail-head__format"><?= cm_e((string) ($cmEvent['format'] ?? '')) ?></span>
                    <?php if ($cmHasNmo): ?>
                        <span class="cm-badge cm-badge--nmo">НМО · <?= $cmNmoPoints ?> ЗЕТ</span>
                    <?php else: ?>
                        <span class="cm-detail-head__no-nmo">Без начисления баллов НМО</span>
                    <?php endif; ?>
                </p>

                <h1 class="cm-detail-head__title"><?= cm_e($cmTitle) ?></h1>
                <p class="cm-detail-head__lead"><?= cm_e($cmLead) ?></p>

                <dl class="cm-detail-head__facts">
                    <div class="cm-detail-head__fact">
                        <dt class="cm-detail-head__fact-label">Опубликовано</dt>
                        <dd class="cm-detail-head__fact-value">
                            <time datetime="<?= cm_e($cmPublishedAt) ?>"><?= cm_e(cm_format_date($cmPublishedAt, 'long')) ?></time>
                        </dd>
                    </div>
                    <div class="cm-detail-head__fact">
                        <dt class="cm-detail-head__fact-label"><?= $cmIsPast ? 'Трансляция состоялась' : 'Трансляция' ?></dt>
                        <dd class="cm-detail-head__fact-value">
                            <time datetime="<?= cm_e($cmStartsAt) ?>"><?= cm_e(cm_format_date($cmStartsAt, 'long_time')) ?> МСК</time>
                        </dd>
                    </div>
                    <div class="cm-detail-head__fact">
                        <dt class="cm-detail-head__fact-label">Длительность</dt>
                        <dd class="cm-detail-head__fact-value"><?= $cmDurationMin ?> <?= cm_e($cmDurationWord) ?></dd>
                    </div>
                    <div class="cm-detail-head__fact">
                        <dt class="cm-detail-head__fact-label">Просмотры</dt>
                        <dd class="cm-detail-head__fact-value">
                            <svg class="cm-detail-head__views-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                <path d="M1.5 8s2.4-4 6.5-4 6.5 4 6.5 4-2.4 4-6.5 4S1.5 8 1.5 8z" stroke="currentColor" stroke-width="1.3"></path>
                                <circle cx="8" cy="8" r="1.8" stroke="currentColor" stroke-width="1.3"></circle>
                            </svg>
                            <?= cm_e(cm_format_number($cmViews)) ?> <?= cm_e($cmViewsWord) ?>
                        </dd>
                    </div>
                </dl>

                <?php if ($cmSpecs !== []): ?>
                    <ul class="cm-detail-head__tags" aria-label="Специальности">
                        <?php foreach ($cmSpecs as $cmSpecSlug): ?>
                            <li class="cm-detail-head__tag">
                                <a class="cm-detail-head__tag-link" href="<?= cm_e($cmSpecTagUrl($cmSpecSlug)) ?>">
                                    <?= cm_e($cmSpecName($cmSpecSlug)) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </header>

        <div class="cm-container cm-detail__layout">
            <!-- Video with content gating -->
            <section class="cm-detail__video" aria-label="Видеозапись вебинара">
                <div class="cm-video-gate" data-cm-video-gate>
                    <div class="cm-video-gate__frame">
                        <img
                            class="cm-video-gate__poster"
                            src="<?= cm_e($cmVideoPoster) ?>"
                            alt=""
                            width="1280"
                            height="720"
                        >
                        <div class="cm-video-gate__overlay">
                            <p class="cm-video-gate__badge">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                    <rect x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"></rect>
                                    <path d="M5.5 7V5.2a2.5 2.5 0 0 1 5 0V7" stroke="currentColor" stroke-width="1.3"></path>
                                </svg>
                                Доступ для специалистов
                            </p>
                            <h2 class="cm-video-gate__title" id="cm-video-gate-title">Для просмотра видео требуется войти на сайт</h2>
                            <p class="cm-video-gate__text">
                                Видеозапись доступна зарегистрированным специалистам здравоохранения.
                                Войдите в личный кабинет или зарегистрируйтесь — доступ откроется сразу.
                            </p>
                            <div class="cm-video-gate__actions">
                                <button
                                    class="cm-video-gate__button"
                                    type="button"
                                    data-cm-auth-open="login"
                                    aria-haspopup="dialog"
                                >Войти / Зарегистрироваться</button>
                                <button
                                    class="cm-video-gate__register"
                                    type="button"
                                    data-cm-auth-open="register"
                                    aria-haspopup="dialog"
                                >Создать аккаунт</button>
                            </div>
                            <p class="cm-video-gate__hint">Демо-вход «Войти как демо-врач» доступен в окне авторизации — один клик</p>
                        </div>
                        <p class="cm-video-gate__duration">
                            <span aria-hidden="true">▶</span>
                            <?= cm_e($cmVideoDuration) ?> · демо-поток
                        </p>
                    </div>
                    <p class="cm-video-gate__caption">
                        Превью записи. Длительность демонстрационного видеопотока — <?= cm_e($cmVideoDuration) ?>.
                    </p>
                </div>

                <div class="cm-video-player" data-cm-video-player hidden>
                    <div class="cm-video-player__frame">
                        <video
                            class="cm-video-player__video"
                            controls
                            preload="metadata"
                            playsinline
                            poster="<?= cm_e($cmVideoPoster) ?>"
                            tabindex="-1"
                            data-cm-video
                        >
                            <source src="<?= cm_e($cmVideoSrc) ?>" type="<?= cm_e((string) ($cmVideo['mime'] ?? 'video/mp4')) ?>">
                            Ваш браузер не поддерживает встроенное воспроизведение видео.
                            <a href="<?= cm_e($cmVideoSrc) ?>">Открыть демонстрационный ролик</a>.
                        </video>
                    </div>
                    <div class="cm-video-player__bar">
                        <p class="cm-video-player__status">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                <rect x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"></rect>
                                <path d="M5.5 7V5.2a2.5 2.5 0 0 1 4.7-1.1" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"></path>
                            </svg>
                            <span data-cm-player-access>Доступ открыт для специалиста</span>
                        </p>
                        <p class="cm-video-player__note">
                            Демонстрационный поток · <?= cm_e($cmVideoDuration) ?>. Нажмите на таймкод в программе, чтобы перемотать видео.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Booking / participation card -->
            <aside class="cm-detail__booking" aria-labelledby="cm-booking-title">
                <div class="cm-detail-booking">
                    <p class="cm-detail-booking__eyebrow"><?= $cmIsPast ? 'Архив трансляции' : 'Участие в вебинаре' ?></p>
                    <h2 class="cm-detail-booking__title" id="cm-booking-title"><?= $cmIsPast ? 'Добавить в мои мероприятия' : 'Запись на событие' ?></h2>

                    <dl class="cm-detail-booking__facts">
                        <div class="cm-detail-booking__fact">
                            <dt class="cm-detail-booking__fact-label">Дата и время</dt>
                            <dd class="cm-detail-booking__fact-value"><?= cm_e(cm_format_date($cmStartsAt, 'long_time')) ?> МСК</dd>
                        </div>
                        <div class="cm-detail-booking__fact">
                            <dt class="cm-detail-booking__fact-label">Длительность</dt>
                            <dd class="cm-detail-booking__fact-value"><?= $cmDurationMin ?> <?= cm_e($cmDurationWord) ?></dd>
                        </div>
                        <div class="cm-detail-booking__fact">
                            <dt class="cm-detail-booking__fact-label">Формат</dt>
                            <dd class="cm-detail-booking__fact-value"><?= cm_e((string) ($cmEvent['format'] ?? '')) ?></dd>
                        </div>
                        <div class="cm-detail-booking__fact">
                            <dt class="cm-detail-booking__fact-label">Баллы НМО</dt>
                            <dd class="cm-detail-booking__fact-value">
                                <?= $cmHasNmo ? $cmNmoPoints . ' ЗЕТ' : 'Не предусмотрены' ?>
                            </dd>
                        </div>
                        <div class="cm-detail-booking__fact">
                            <dt class="cm-detail-booking__fact-label">Просмотры</dt>
                            <dd class="cm-detail-booking__fact-value"><?= cm_e(cm_format_number($cmViews)) ?></dd>
                        </div>
                    </dl>

                    <button
                        class="cm-detail-booking__button"
                        type="button"
                        data-cm-booking
                        data-cm-booking-label-add="<?= cm_e($cmAddLabel) ?>"
                        data-cm-booking-label-remove="Отменить запись"
                        aria-pressed="false"
                    ><?= cm_e($cmAddLabel) ?></button>

                    <p class="cm-detail-booking__status" role="status" aria-live="polite" data-cm-booking-status></p>

                    <a class="cm-detail-booking__account" href="account.php" data-cm-booking-account hidden>
                        Перейти в личный кабинет
                        <span aria-hidden="true">→</span>
                    </a>

                    <p class="cm-detail-booking__note">
                        Демонстрационный режим: запись сохраняется в личном кабинете на этом устройстве.
                    </p>
                </div>
            </aside>

            <!-- Lecturers -->
            <section class="cm-detail__speakers" aria-labelledby="cm-speakers-title">
                <header class="cm-detail-section-head">
                    <p class="cm-detail-section-head__eyebrow">Спикеры</p>
                    <h2 class="cm-detail-section-head__title" id="cm-speakers-title">Лекторы</h2>
                </header>

                <ul class="cm-speakers">
                    <?php foreach ($cmLecturers as $cmLecturer): ?>
                        <li class="cm-speakers__item">
                            <article class="cm-speaker-card">
                                <div class="cm-speaker-card__avatar" aria-hidden="true"><?= cm_e((string) $cmLecturer['initials']) ?></div>
                                <div class="cm-speaker-card__body">
                                    <h3 class="cm-speaker-card__name"><?= cm_e((string) $cmLecturer['name']) ?></h3>
                                    <?php if ($cmLecturer['degree'] !== '' || $cmLecturer['position'] !== ''): ?>
                                        <p class="cm-speaker-card__regalia">
                                            <?php if ($cmLecturer['degree'] !== ''): ?>
                                                <span class="cm-speaker-card__degree"><?= cm_e((string) $cmLecturer['degree']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($cmLecturer['position'] !== ''): ?>
                                                <span class="cm-speaker-card__position"><?= cm_e((string) $cmLecturer['position']) ?></span>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($cmLecturer['institution'] !== ''): ?>
                                        <p class="cm-speaker-card__institution"><?= cm_e((string) $cmLecturer['institution']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($cmLecturer['city'] !== ''): ?>
                                        <p class="cm-speaker-card__city"><?= cm_e((string) $cmLecturer['city']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($cmLecturer['bio'] !== ''): ?>
                                        <p class="cm-speaker-card__bio"><?= cm_e((string) $cmLecturer['bio']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Timed programme -->
            <section class="cm-detail__program" aria-labelledby="cm-program-title">
                <header class="cm-detail-section-head">
                    <p class="cm-detail-section-head__eyebrow">Расписание</p>
                    <h2 class="cm-detail-section-head__title" id="cm-program-title">Программа вебинара</h2>
                    <p class="cm-detail-section-head__note">
                        Время указано московское. Нажмите на таймкод, чтобы перейти к нужному докладу
                        в видеоплеере — после входа в личный кабинет.
                    </p>
                </header>

                <ol class="cm-program">
                    <?php foreach ($cmProgram as $cmIndex => $cmItem): ?>
                        <li class="cm-program__item" data-cm-chapter>
                            <button
                                class="cm-program__button"
                                type="button"
                                data-cm-seek="<?= (int) $cmItem['start_sec'] ?>"
                            >
                                <span class="cm-program__time">
                                    <span class="cm-program__clock"><?= cm_e((string) $cmItem['time']) ?></span>
                                    <span class="cm-program__duration"><?= (int) $cmItem['duration_min'] ?> мин</span>
                                </span>
                                <span class="cm-program__content">
                                    <span class="cm-program__title"><?= cm_e((string) $cmItem['title']) ?></span>
                                    <?php if ($cmItem['speaker_line'] !== ''): ?>
                                        <span class="cm-program__speakers"><?= cm_e((string) $cmItem['speaker_line']) ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="cm-program__timecode">
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false">
                                        <path d="M3.5 2.4l5.5 3.6-5.5 3.6V2.4z" fill="currentColor"></path>
                                    </svg>
                                    <span><?= cm_e((string) $cmItem['timecode']) ?></span>
                                    <span class="cm-visually-hidden"> — перейти к докладу</span>
                                </span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
