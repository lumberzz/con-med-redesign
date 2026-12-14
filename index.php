<?php

declare(strict_types=1);

/**
 * Home page — editorial dashboard of CON-MED.RU (Phase 4).
 *
 * Sections:
 *   1. .cm-hero             — flagship event + upcoming events sidebar
 *   2. .cm-webinars-section — «Предстоящие / Прошедшие» tabs with card grid
 *   3. .cm-journals-strip   — four MED-LIBRARY journals with uniform covers
 *   4. .cm-news-section     — two-column editorial news list
 *
 * All content is read from data/mock-data.php.
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'home';

require_once __DIR__ . '/includes/functions.php';

$cmSpecializations = cm_specializations_index($data['specializations']);

$cmSpecializationName = static function (string $slug) use ($cmSpecializations): string {
    return (string) ($cmSpecializations[$slug]['name'] ?? $slug);
};

$cmIsExternal = static function (string $href): bool {
    return str_starts_with($href, 'http://') || str_starts_with($href, 'https://');
};

// Specialization tags lead to the filtered conferences archive.
$cmSpecializationTagUrl = static function (string $slug): string {
    return 'conferences.php?specialization=' . rawurlencode($slug);
};

// -----------------------------------------------------------------------------
// Events: split by status and sort chronologically
// -----------------------------------------------------------------------------
$cmUpcoming = array_values(
    array_filter($data['webinars'], static fn (array $event): bool => ($event['status'] ?? '') === 'upcoming')
);
usort($cmUpcoming, static fn (array $a, array $b): int => strcmp((string) $a['starts_at'], (string) $b['starts_at']));

$cmPast = array_values(
    array_filter($data['webinars'], static fn (array $event): bool => ($event['status'] ?? '') === 'past')
);
usort($cmPast, static fn (array $a, array $b): int => strcmp((string) $b['starts_at'], (string) $a['starts_at']));

// Flagship: featured conference → featured event → first upcoming event.
$cmFlagship = null;
$cmFlagshipRules = [
    static fn (array $event): bool => !empty($event['featured']) && ($event['type'] ?? '') === 'conference',
    static fn (array $event): bool => !empty($event['featured']),
    static fn (array $event): bool => true,
];

foreach ($cmFlagshipRules as $cmRule) {
    foreach ($cmUpcoming as $cmCandidate) {
        if ($cmRule($cmCandidate)) {
            $cmFlagship = $cmCandidate;
            break 2;
        }
    }
}

$cmHeroEvents = [];
if ($cmFlagship !== null) {
    foreach ($cmUpcoming as $cmCandidate) {
        if ($cmCandidate['id'] === $cmFlagship['id']) {
            continue;
        }

        $cmHeroEvents[] = $cmCandidate;

        if (count($cmHeroEvents) === 4) {
            break;
        }
    }
}

$cmUpcomingCards = array_slice($cmUpcoming, 0, 6);
$cmPastCards = array_slice($cmPast, 0, 6);

// -----------------------------------------------------------------------------
// Journals: the four MED-LIBRARY titles shown on the home strip
// -----------------------------------------------------------------------------
$cmHomeJournalSlugs = [
    'klinicheskiy-razbor-v-obshchey-meditsine',
    'focus-endokrinologiya',
    'klinicheskiy-razbor-v-pediatrii',
    'apteka-segodnya',
];

$cmJournalsBySlug = [];
foreach ($data['journals'] as $cmJournal) {
    $cmJournalsBySlug[(string) $cmJournal['slug']] = $cmJournal;
}

$cmHomeJournals = [];
foreach ($cmHomeJournalSlugs as $cmJournalSlug) {
    if (isset($cmJournalsBySlug[$cmJournalSlug])) {
        $cmHomeJournals[] = $cmJournalsBySlug[$cmJournalSlug];
    }
}

// -----------------------------------------------------------------------------
// News
// -----------------------------------------------------------------------------
$cmHomeNews = array_slice($data['news'], 0, 6);
$cmNewsArchiveUrl = 'https://con-med.ru/news/';

// -----------------------------------------------------------------------------
// Podcasts: the three freshest episodes for the home strip
// -----------------------------------------------------------------------------
$cmHomePodcasts = (array) ($data['podcasts'] ?? []);
usort(
    $cmHomePodcasts,
    static fn (array $a, array $b): int => strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? ''))
);
$cmHomePodcasts = array_slice($cmHomePodcasts, 0, 3);
$cmPodcastCount = count((array) ($data['podcasts'] ?? []));

$pageTitle = 'Медицинский портал для специалистов здравоохранения';
$pageDescription = 'CON-MED.RU — вебинары и конференции НМО, медицинские журналы, подкасты и новости для врачей, провизоров и организаторов здравоохранения.';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <?php if ($cmFlagship !== null): ?>
        <?php
        $cmHeroStartsAt = (string) $cmFlagship['starts_at'];
        $cmHeroSpeaker = $cmFlagship['speakers'][0] ?? null;
        $cmHeroDetailId = (int) ($cmFlagship['detail_id'] ?? 0);
        $cmHeroHref = $cmHeroDetailId > 0 ? 'webinar-detail.php?id=' . $cmHeroDetailId : 'conferences.php';
        ?>
        <section class="cm-hero" aria-labelledby="cm-hero-title">
            <div class="cm-container cm-hero__inner">
                <div class="cm-hero__lead">
                    <p class="cm-hero__eyebrow">Главное событие</p>

                    <p class="cm-hero__meta">
                        <time class="cm-hero__datetime" datetime="<?= cm_e($cmHeroStartsAt) ?>">
                            <?= cm_e(cm_format_date($cmHeroStartsAt, 'long_time')) ?> МСК
                        </time>
                        <span class="cm-hero__meta-sep" aria-hidden="true">·</span>
                        <span class="cm-hero__type"><?= cm_e(cm_event_type_label((string) $cmFlagship['type'])) ?></span>
                        <span class="cm-hero__meta-sep" aria-hidden="true">·</span>
                        <span class="cm-hero__format"><?= cm_e((string) $cmFlagship['format']) ?></span>
                        <?php if (!empty($cmFlagship['nmo'])): ?>
                            <span class="cm-badge cm-badge--nmo">НМО · <?= (int) $cmFlagship['nmo_points'] ?> ЗЕТ</span>
                        <?php endif; ?>
                    </p>

                    <h1 class="cm-hero__title" id="cm-hero-title"><?= cm_e((string) $cmFlagship['title']) ?></h1>

                    <p class="cm-hero__annotation"><?= cm_e((string) $cmFlagship['lead']) ?></p>

                    <?php if (!empty($cmFlagship['specializations'])): ?>
                        <ul class="cm-hero__tags" aria-label="Специальности">
                            <?php foreach ((array) $cmFlagship['specializations'] as $cmSpecializationSlug): ?>
                                <li class="cm-hero__tag">
                                    <a
                                        class="cm-hero__tag-link"
                                        href="<?= cm_e($cmSpecializationTagUrl((string) $cmSpecializationSlug)) ?>"
                                    ><?= cm_e($cmSpecializationName((string) $cmSpecializationSlug)) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="cm-hero__actions">
                        <a class="cm-hero__cta" href="<?= cm_e($cmHeroHref) ?>">Регистрация на событие</a>
                        <a class="cm-hero__secondary" href="conferences.php">
                            Все события
                            <span class="cm-hero__secondary-arrow" aria-hidden="true">→</span>
                        </a>
                    </div>

                    <?php if (is_array($cmHeroSpeaker) && !empty($cmHeroSpeaker['name'])): ?>
                        <p class="cm-hero__speaker">
                            <span class="cm-hero__speaker-label">Спикер</span>
                            <span class="cm-hero__speaker-name"><?= cm_e((string) $cmHeroSpeaker['name']) ?></span><?php if (!empty($cmHeroSpeaker['credentials'])): ?><span class="cm-hero__speaker-credentials">, <?= cm_e((string) $cmHeroSpeaker['credentials']) ?></span><?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if ($cmHeroEvents !== []): ?>
                    <aside class="cm-hero__aside" aria-labelledby="cm-hero-aside-title">
                        <div class="cm-hero__aside-head">
                            <h2 class="cm-hero__aside-title" id="cm-hero-aside-title">Ближайшие события</h2>
                        </div>

                        <ol class="cm-hero__events">
                            <?php foreach ($cmHeroEvents as $cmEvent): ?>
                                <?php
                                $cmEventParts = cm_date_parts((string) $cmEvent['starts_at']);
                                $cmEventDetailId = (int) ($cmEvent['detail_id'] ?? 0);
                                $cmEventHref = $cmEventDetailId > 0
                                    ? 'webinar-detail.php?id=' . $cmEventDetailId
                                    : 'conferences.php';
                                ?>
                                <li class="cm-hero__event">
                                    <a class="cm-hero__event-link" href="<?= cm_e($cmEventHref) ?>">
                                        <span class="cm-hero__event-date">
                                            <time datetime="<?= cm_e((string) $cmEvent['starts_at']) ?>">
                                                <?= cm_e($cmEventParts['day'] . ' ' . $cmEventParts['month_short']) ?>
                                            </time>
                                            <span class="cm-hero__event-time"><?= cm_e($cmEventParts['time']) ?> МСК</span>
                                        </span>
                                        <span class="cm-hero__event-title"><?= cm_e((string) $cmEvent['title']) ?></span>
                                        <span class="cm-hero__event-meta">
                                            <span class="cm-hero__event-type">
                                                <?= cm_e(cm_event_type_label((string) $cmEvent['type'])) ?> · <?= (int) $cmEvent['duration_min'] ?> мин
                                            </span>
                                            <?php if (!empty($cmEvent['nmo'])): ?>
                                                <span class="cm-badge cm-badge--nmo">НМО · <?= (int) $cmEvent['nmo_points'] ?> ЗЕТ</span>
                                            <?php endif; ?>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </aside>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="cm-webinars-section" aria-labelledby="cm-webinars-title" data-cm-tabs>
        <div class="cm-container">
            <header class="cm-section-head">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">Образование</p>
                    <h2 class="cm-section-head__title" id="cm-webinars-title">Вебинары и конференции</h2>
                </div>
                <a class="cm-section-head__link" href="conferences.php">
                    Все видеоконференции
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                </a>
            </header>

            <div class="cm-webinars-section__tabs" role="tablist" aria-label="События по статусу">
                <button
                    class="cm-webinars-section__tab"
                    type="button"
                    role="tab"
                    id="cm-webinars-tab-upcoming"
                    aria-selected="true"
                    aria-controls="cm-webinars-panel-upcoming"
                    tabindex="0"
                >
                    Предстоящие
                    <span class="cm-webinars-section__tab-count"><?= count($cmUpcoming) ?></span>
                </button>
                <button
                    class="cm-webinars-section__tab"
                    type="button"
                    role="tab"
                    id="cm-webinars-tab-past"
                    aria-selected="false"
                    aria-controls="cm-webinars-panel-past"
                    tabindex="-1"
                >
                    Прошедшие
                    <span class="cm-webinars-section__tab-count"><?= count($cmPast) ?></span>
                </button>
            </div>

            <div
                class="cm-webinars-section__panel"
                id="cm-webinars-panel-upcoming"
                role="tabpanel"
                aria-labelledby="cm-webinars-tab-upcoming"
            >
                <ul class="cm-webinar-grid">
                    <?php foreach ($cmUpcomingCards as $cmEvent): ?>
                        <li class="cm-webinar-grid__item">
                            <?php
                            $cmCardEvent = $cmEvent;
                            $cmCardSpecializationName = $cmSpecializationName;
                            $cmCardTagUrl = $cmSpecializationTagUrl;
                            $cmCardHref = 'webinar-detail.php?id=' . (int) $cmEvent['detail_id'];
                            $cmCardAuthMode = '';
                            require __DIR__ . '/includes/webinar-card.php';
                            ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div
                class="cm-webinars-section__panel"
                id="cm-webinars-panel-past"
                role="tabpanel"
                aria-labelledby="cm-webinars-tab-past"
                hidden
            >
                <ul class="cm-webinar-grid">
                    <?php foreach ($cmPastCards as $cmEvent): ?>
                        <li class="cm-webinar-grid__item">
                            <?php
                            $cmCardEvent = $cmEvent;
                            $cmCardSpecializationName = $cmSpecializationName;
                            $cmCardTagUrl = $cmSpecializationTagUrl;
                            $cmCardHref = 'webinar-detail.php?id=' . (int) $cmEvent['detail_id'];
                            $cmCardAuthMode = '';
                            require __DIR__ . '/includes/webinar-card.php';
                            ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <section class="cm-journals-strip" aria-labelledby="cm-journals-title">
        <div class="cm-container">
            <header class="cm-section-head cm-section-head--tinted">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">MED-LIBRARY</p>
                    <h2 class="cm-section-head__title" id="cm-journals-title">Журналы</h2>
                </div>
                <a class="cm-section-head__link" href="magazines.php">
                    Все журналы
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                </a>
            </header>

            <ul class="cm-journals-strip__list">
                <?php foreach ($cmHomeJournals as $cmJournal): ?>
                    <?php
                    $cmIssue = (array) $cmJournal['latest_issue'];
                    $cmIssueDate = cm_date_parts((string) $cmIssue['published_at']);
                    $cmCoverVariant = (string) preg_replace('/[^a-z-]/', '', (string) $cmJournal['cover_variant']);
                    $cmCoverLines = (array) ($cmJournal['cover_lines'] ?? [$cmJournal['short_title'] ?? $cmJournal['title']]);
                    $cmArticlesCount = (int) $cmIssue['articles'];
                    $cmArticlesWord = cm_plural_ru($cmArticlesCount, 'статья', 'статьи', 'статей');
                    ?>
                    <li class="cm-journals-strip__item">
                        <article class="cm-journal-tile">
                            <div class="cm-journal-tile__cover cm-journal-tile__cover--<?= cm_e($cmCoverVariant) ?>" aria-hidden="true">
                                <span class="cm-journal-tile__cover-brand">CON-MED · MED-LIBRARY</span>
                                <span class="cm-journal-tile__cover-title">
                                    <?php foreach ($cmCoverLines as $cmCoverLine): ?>
                                        <span class="cm-journal-tile__cover-line"><?= cm_e((string) $cmCoverLine) ?></span>
                                    <?php endforeach; ?>
                                </span>
                                <span class="cm-journal-tile__cover-footer">
                                    <span>№ <?= (int) $cmIssue['number'] ?></span>
                                    <span><?= (int) $cmIssue['year'] ?></span>
                                </span>
                            </div>

                            <div class="cm-journal-tile__body">
                                <p class="cm-journal-tile__meta"><?= cm_e(cm_journal_issn_label($cmJournal, false)) ?></p>
                                <h3 class="cm-journal-tile__title">
                                    <a class="cm-journal-tile__link" href="magazines.php#<?= cm_e((string) $cmJournal['slug']) ?>">
                                        <?= cm_e((string) $cmJournal['title']) ?>
                                    </a>
                                </h3>
                                <p class="cm-journal-tile__issue">
                                    <span>№ <?= (int) $cmIssue['number'] ?> (<?= (int) $cmIssue['year'] ?>)</span>
                                    <span class="cm-journal-tile__sep" aria-hidden="true">·</span>
                                    <span><?= $cmArticlesCount ?> <?= cm_e($cmArticlesWord) ?></span>
                                </p>
                                <p class="cm-journal-tile__date">Выпуск от <?= cm_e($cmIssueDate['day'] . ' ' . $cmIssueDate['month']) ?></p>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <?php if ($cmHomePodcasts !== []): ?>
        <section class="cm-podcasts-strip" aria-labelledby="cm-podcasts-strip-title">
            <div class="cm-container">
                <header class="cm-section-head">
                    <div class="cm-section-head__main">
                        <p class="cm-section-head__eyebrow">Аудио · <?= $cmPodcastCount ?> выпусков</p>
                        <h2 class="cm-section-head__title" id="cm-podcasts-strip-title">Медицинские подкасты</h2>
                    </div>
                    <a class="cm-section-head__link" href="podcasts.php">
                        Все подкасты
                        <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                    </a>
                </header>

                <ul class="cm-podcasts-strip__list">
                    <?php foreach ($cmHomePodcasts as $cmPodcast): ?>
                        <?php
                        $cmPodcastSlug = (string) ($cmPodcast['slug'] ?? $cmPodcast['id'] ?? '');
                        $cmPodcastAudio = cm_safe_href((string) ($cmPodcast['audio'] ?? ''));
                        $cmPodcastDuration = cm_format_timecode((int) ($cmPodcast['duration_sec'] ?? 0));
                        $cmPodcastDate = cm_format_date((string) ($cmPodcast['published_at'] ?? ''), 'long');
                        ?>
                        <li class="cm-podcasts-strip__item">
                            <article class="cm-podcasts-strip__card">
                                <p class="cm-podcasts-strip__meta">
                                    <span class="cm-podcasts-strip__cycle"><?= cm_e((string) $cmPodcast['cycle']) ?></span>
                                    <span class="cm-podcasts-strip__sep" aria-hidden="true">·</span>
                                    <span>Выпуск <?= (int) $cmPodcast['number'] ?></span>
                                </p>
                                <h3 class="cm-podcasts-strip__title">
                                    <a class="cm-podcasts-strip__link" href="podcasts.php#<?= cm_e($cmPodcastSlug) ?>">
                                        <?= cm_e((string) $cmPodcast['title']) ?>
                                    </a>
                                </h3>
                                <p class="cm-podcasts-strip__host">Ведущий: <?= cm_e((string) $cmPodcast['host']) ?></p>
                                <div class="cm-podcasts-strip__footer">
                                    <p class="cm-podcasts-strip__duration">
                                        <time datetime="<?= cm_e((string) $cmPodcast['published_at']) ?>"><?= cm_e($cmPodcastDate) ?></time>
                                        <span class="cm-podcasts-strip__sep" aria-hidden="true">·</span>
                                        <span><?= cm_e($cmPodcastDuration) ?></span>
                                    </p>
                                    <button
                                        class="cm-podcasts-strip__play"
                                        type="button"
                                        data-cm-podcast-play="<?= cm_e((string) $cmPodcast['id']) ?>"
                                        data-cm-audio-src="<?= cm_e($cmPodcastAudio) ?>"
                                        data-cm-audio-title="<?= cm_e((string) $cmPodcast['title']) ?>"
                                        data-cm-audio-cycle="<?= cm_e((string) $cmPodcast['cycle'] . ' · выпуск ' . (int) $cmPodcast['number']) ?>"
                                        data-cm-audio-duration="<?= (int) $cmPodcast['duration_sec'] ?>"
                                        aria-pressed="false"
                                    >
                                        <svg class="cm-podcasts-strip__icon cm-podcasts-strip__icon--play" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                            <path d="M4.5 3.2l8 4.8-8 4.8V3.2z" fill="currentColor"></path>
                                        </svg>
                                        <svg class="cm-podcasts-strip__icon cm-podcasts-strip__icon--pause" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                            <path d="M5 3.5v9M11 3.5v9" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                        </svg>
                                        <span data-cm-play-label>Слушать выпуск</span>
                                        <span class="cm-visually-hidden">: <?= cm_e((string) $cmPodcast['title']) ?></span>
                                    </button>
                                </div>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <section class="cm-news-section" aria-labelledby="cm-news-title">
        <div class="cm-container">
            <header class="cm-section-head">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">Редакция</p>
                    <h2 class="cm-section-head__title" id="cm-news-title">Новости медицины и образования</h2>
                </div>
                <a
                    class="cm-section-head__link"
                    href="<?= cm_e($cmNewsArchiveUrl) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Архив новостей
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                    <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                </a>
            </header>

            <ul class="cm-news-list">
                <?php foreach ($cmHomeNews as $cmNewsItem): ?>
                    <?php
                    $cmNewsHref = cm_safe_href((string) ($cmNewsItem['url'] ?? '#'));
                    $cmNewsIsExternal = $cmIsExternal($cmNewsHref);
                    ?>
                    <li class="cm-news-list__item">
                        <article class="cm-news-item">
                            <p class="cm-news-item__meta">
                                <time class="cm-news-item__date" datetime="<?= cm_e((string) $cmNewsItem['published_at']) ?>">
                                    <?= cm_e(cm_format_date((string) $cmNewsItem['published_at'], 'long')) ?>
                                </time>
                                <span class="cm-news-item__sep" aria-hidden="true">·</span>
                                <span class="cm-news-item__category"><?= cm_e((string) $cmNewsItem['category']) ?></span>
                            </p>
                            <h3 class="cm-news-item__title">
                                <a
                                    class="cm-news-item__link"
                                    href="<?= cm_e($cmNewsHref) ?>"
                                    <?= $cmNewsIsExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                >
                                    <?= cm_e((string) $cmNewsItem['title']) ?>
                                    <?php if ($cmNewsIsExternal): ?>
                                        <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                    <?php endif; ?>
                                </a>
                            </h3>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
