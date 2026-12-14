<?php

declare(strict_types=1);

/**
 * Podcasts catalogue (Stage 3).
 *
 * Sections:
 *   1. .cm-page-head      — section title, lead and totals
 *   2. .cm-filter-bar     — specialization select + search by title/host
 *   3. .cm-podcasts       — cards with «Слушать выпуск» (data-cm-podcast-play)
 *   4. .cm-empty-state    — shown when filters match nothing
 *
 * Filtering is handled by src/js/native/podcasts-filter.js and synced with
 * the URL (?specialization=<slug>&q=<text>). Playback is handled globally by
 * src/js/native/audio-player.js, which controls the fixed .cm-audio-bar from
 * includes/audio-bar.php on every page.
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'podcasts';

require_once __DIR__ . '/includes/functions.php';

$cmPodcasts = (array) ($data['podcasts'] ?? []);
usort(
    $cmPodcasts,
    static fn (array $a, array $b): int => strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? ''))
);

$cmSpecializations = cm_specializations_index((array) ($data['specializations'] ?? []));
$cmSpecName = static function (string $slug) use ($cmSpecializations): string {
    return (string) ($cmSpecializations[$slug]['name'] ?? $slug);
};

$cmPodcastCount = count($cmPodcasts);
$cmCycles = [];
$cmUsedSpecs = [];

foreach ($cmPodcasts as $cmPodcast) {
    $cmCycles[(string) $cmPodcast['cycle']] = true;

    foreach ((array) ($cmPodcast['specializations'] ?? []) as $cmSpecSlug) {
        $cmUsedSpecs[(string) $cmSpecSlug] = true;
    }
}

$cmCycleCount = count($cmCycles);

// Canonical directory order for the select: only specializations that have episodes.
$cmFilterSpecs = [];

foreach ((array) ($data['specializations'] ?? []) as $cmSpec) {
    $cmSlug = (string) ($cmSpec['slug'] ?? '');

    if ($cmSlug !== '' && isset($cmUsedSpecs[$cmSlug])) {
        $cmFilterSpecs[] = ['slug' => $cmSlug, 'name' => (string) $cmSpec['name']];
    }
}

$cmSpecCount = count($cmFilterSpecs);
$cmEpisodeWord = cm_plural_ru($cmPodcastCount, 'выпуск', 'выпуска', 'выпусков');
$cmCycleWord = cm_plural_ru($cmCycleCount, 'цикл', 'цикла', 'циклов');
$cmSpecWord = cm_plural_ru($cmSpecCount, 'специальность', 'специальности', 'специальностей');

$pageTitle = 'Медицинские подкасты';
$pageDescription = 'Медицинские подкасты CON-MED.RU для врачей и провизоров: циклы «Кардиология без границ», «Неврологический консилиум», «Аптечный практикум» и «Клинический разбор в педиатрии».';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <header class="cm-page-head">
        <div class="cm-container">
            <p class="cm-page-head__eyebrow">Аудиолекции и подкасты</p>
            <h1 class="cm-page-head__title">Медицинские подкасты</h1>
            <p class="cm-page-head__lead">
                Разговоры о клинической практике, которые удобно слушать по дороге на работу или между
                приёмами. Врачи и провизоры CON-MED.RU разбирают реальные случаи, спорные назначения
                и ответы на вопросы пациентов.
            </p>
            <p class="cm-page-head__meta">
                <span><?= $cmPodcastCount ?> <?= cm_e($cmEpisodeWord) ?></span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span><?= $cmCycleCount ?> <?= cm_e($cmCycleWord) ?></span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span><?= $cmSpecCount ?> <?= cm_e($cmSpecWord) ?></span>
            </p>
        </div>
    </header>

    <section class="cm-podcasts" aria-labelledby="cm-podcasts-title" data-cm-podcasts>
        <div class="cm-container">
            <h2 class="cm-visually-hidden" id="cm-podcasts-title">Каталог выпусков подкастов</h2>

            <form
                class="cm-filter-bar"
                role="search"
                aria-label="Фильтр подкастов"
                data-cm-podcast-filter-form
            >
                <div class="cm-filter-bar__controls">
                    <div class="cm-filter-bar__field">
                        <label class="cm-filter-bar__label" for="cm-podcast-specialization">Специализация</label>
                        <div class="cm-filter-bar__select-wrap">
                            <select
                                class="cm-filter-bar__select"
                                id="cm-podcast-specialization"
                                name="specialization"
                                data-cm-podcast-specialization
                            >
                                <option value="all">Все специализации</option>
                                <?php foreach ($cmFilterSpecs as $cmFilterSpec): ?>
                                    <option value="<?= cm_e($cmFilterSpec['slug']) ?>"><?= cm_e($cmFilterSpec['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <svg class="cm-filter-bar__select-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                <path d="M3.5 6l4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="cm-filter-bar__field">
                        <label class="cm-filter-bar__label" for="cm-podcast-search">Поиск по названию или ведущему</label>
                        <div class="cm-filter-bar__search">
                            <svg class="cm-filter-bar__search-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                                <circle cx="7.75" cy="7.75" r="5" stroke="currentColor" stroke-width="1.5"></circle>
                                <path d="M11.5 11.5L15.5 15.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                            </svg>
                            <input
                                class="cm-filter-bar__input"
                                id="cm-podcast-search"
                                type="search"
                                name="q"
                                maxlength="100"
                                placeholder="Например: мигрень или Лебедева"
                                autocomplete="off"
                                spellcheck="false"
                                data-cm-podcast-search
                            >
                            <button
                                class="cm-filter-bar__search-clear"
                                type="button"
                                aria-label="Очистить поиск"
                                data-cm-podcast-search-clear
                                hidden
                            >
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                    <path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="cm-filter-bar__actions">
                    <div class="cm-filter-bar__actions-main">
                        <p class="cm-filter-bar__note">
                            Аудиофрагменты выпусков — демонстрационные, воспроизводятся встроенным плеером без внешних сервисов.
                        </p>
                    </div>

                    <button class="cm-filter-bar__reset" type="button" data-cm-podcast-reset>Сбросить фильтры</button>
                </div>
            </form>

            <p class="cm-podcasts__status" role="status" data-cm-podcast-status>
                Найдено <?= $cmPodcastCount ?> <?= cm_e($cmEpisodeWord) ?>
            </p>

            <ul class="cm-podcasts__grid" data-cm-podcast-grid>
                <?php foreach ($cmPodcasts as $cmPodcast): ?>
                    <?php
                    $cmPodcastId = (string) $cmPodcast['id'];
                    $cmPodcastSlug = (string) $cmPodcast['slug'];
                    $cmPodcastAudio = cm_safe_href((string) $cmPodcast['audio']);
                    $cmPodcastSpecs = array_values(array_map('strval', (array) ($cmPodcast['specializations'] ?? [])));
                    $cmPodcastSpecNames = array_map($cmSpecName, $cmPodcastSpecs);
                    $cmPodcastDuration = cm_format_timecode((int) $cmPodcast['duration_sec']);
                    $cmPodcastDate = cm_format_date((string) $cmPodcast['published_at'], 'long');
                    $cmPodcastHaystack = implode(' ', array_filter([
                        (string) $cmPodcast['title'],
                        (string) $cmPodcast['host'],
                        (string) ($cmPodcast['guest'] ?? ''),
                        (string) $cmPodcast['cycle'],
                        (string) $cmPodcast['number'],
                        implode(' ', $cmPodcastSpecNames),
                    ]));
                    ?>
                    <li
                        class="cm-podcasts__item"
                        data-cm-podcast-item
                        data-cm-podcast-specializations="<?= cm_e(implode(' ', $cmPodcastSpecs)) ?>"
                        data-cm-podcast-search-text="<?= cm_e($cmPodcastHaystack) ?>"
                    >
                        <article class="cm-podcast-card" id="<?= cm_e($cmPodcastSlug) ?>" data-cm-podcast-card>
                            <div class="cm-podcast-card__head">
                                <p class="cm-podcast-card__cycle"><?= cm_e((string) $cmPodcast['cycle']) ?></p>
                                <p class="cm-podcast-card__meta">
                                    <span>Выпуск <?= (int) $cmPodcast['number'] ?></span>
                                    <span class="cm-podcast-card__sep" aria-hidden="true">·</span>
                                    <time datetime="<?= cm_e((string) $cmPodcast['published_at']) ?>"><?= cm_e($cmPodcastDate) ?></time>
                                </p>
                            </div>

                            <h3 class="cm-podcast-card__title"><?= cm_e((string) $cmPodcast['title']) ?></h3>
                            <p class="cm-podcast-card__description"><?= cm_e((string) $cmPodcast['description']) ?></p>

                            <dl class="cm-podcast-card__details">
                                <div class="cm-podcast-card__detail">
                                    <dt class="cm-podcast-card__detail-label">Ведущий</dt>
                                    <dd class="cm-podcast-card__detail-value">
                                        <?= cm_e((string) $cmPodcast['host']) ?>
                                        <span class="cm-podcast-card__detail-note"><?= cm_e((string) $cmPodcast['host_credentials']) ?></span>
                                    </dd>
                                </div>
                                <?php if (!empty($cmPodcast['guest'])): ?>
                                    <div class="cm-podcast-card__detail">
                                        <dt class="cm-podcast-card__detail-label">Гость</dt>
                                        <dd class="cm-podcast-card__detail-value">
                                            <?= cm_e((string) $cmPodcast['guest']) ?>
                                            <span class="cm-podcast-card__detail-note"><?= cm_e((string) ($cmPodcast['guest_credentials'] ?? '')) ?></span>
                                        </dd>
                                    </div>
                                <?php endif; ?>
                            </dl>

                            <?php if ($cmPodcastSpecs !== []): ?>
                                <ul class="cm-podcast-card__tags" aria-label="Специальности">
                                    <?php foreach ($cmPodcastSpecs as $cmIndex => $cmSpecSlug): ?>
                                        <li class="cm-podcast-card__tag">
                                            <a
                                                class="cm-podcast-card__tag-link"
                                                href="podcasts.php?specialization=<?= cm_e(rawurlencode($cmSpecSlug)) ?>"
                                                data-cm-podcast-spec-link="<?= cm_e($cmSpecSlug) ?>"
                                            ><?= cm_e($cmPodcastSpecNames[$cmIndex] ?? $cmSpecSlug) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <div class="cm-podcast-card__footer">
                                <p class="cm-podcast-card__duration">
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                        <circle cx="8" cy="8" r="6" stroke="currentColor" stroke-width="1.3"></circle>
                                        <path d="M8 4.6V8l2.2 1.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                    <span><?= cm_e($cmPodcastDuration) ?></span>
                                    <span class="cm-podcast-card__duration-note">демо-фрагмент</span>
                                </p>

                                <p class="cm-podcast-card__now">
                                    <span class="cm-podcast-card__pulse" aria-hidden="true"></span>
                                    Сейчас играет
                                </p>

                                <button
                                    class="cm-podcast-card__play"
                                    type="button"
                                    data-cm-podcast-play="<?= cm_e($cmPodcastId) ?>"
                                    data-cm-audio-src="<?= cm_e($cmPodcastAudio) ?>"
                                    data-cm-audio-title="<?= cm_e((string) $cmPodcast['title']) ?>"
                                    data-cm-audio-cycle="<?= cm_e((string) $cmPodcast['cycle'] . ' · выпуск ' . (int) $cmPodcast['number']) ?>"
                                    data-cm-audio-duration="<?= (int) $cmPodcast['duration_sec'] ?>"
                                    aria-pressed="false"
                                >
                                    <svg class="cm-podcast-card__icon cm-podcast-card__icon--play" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                        <path d="M4.5 3.2l8 4.8-8 4.8V3.2z" fill="currentColor"></path>
                                    </svg>
                                    <svg class="cm-podcast-card__icon cm-podcast-card__icon--pause" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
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

            <div class="cm-empty-state" data-cm-podcast-empty hidden>
                <p class="cm-empty-state__eyebrow">Поиск без результатов</p>
                <h3 class="cm-empty-state__title">Выпуски не найдены</h3>
                <p class="cm-empty-state__text">
                    Попробуйте изменить специализацию или скорректировать поисковый запрос —
                    например, указать фамилию ведущего или ключевое слово из названия выпуска.
                </p>
                <button class="cm-empty-state__button" type="button" data-cm-podcast-reset>Сбросить фильтры</button>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
