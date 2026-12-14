<?php

declare(strict_types=1);

/**
 * Video conferences & webinars archive (Phase 5).
 *
 * Sections:
 *   1. .cm-page-head      — section title, lead and live totals
 *   2. .cm-filter-bar     — status tabs + specialization / НМО / search
 *   3. .cm-webinar-grid   — 12 upcoming + 12 past cards (includes/webinar-card.php)
 *   4. .cm-empty-state    — shown per tab when filters match nothing
 *
 * Both tabs are server-rendered; src/js/native/conferences-filter.js
 * combines the conditions and syncs them with the URL:
 *   ?tab=upcoming|past  ?specialization=<slug>  ?nmo=1  ?q=<text>
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'conferences';

require_once __DIR__ . '/includes/functions.php';

$cmSpecializations = cm_specializations_index($data['specializations']);

$cmSpecializationName = static function (string $slug) use ($cmSpecializations): string {
    return (string) ($cmSpecializations[$slug]['name'] ?? $slug);
};

// Specialization tags link to the filtered archive.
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

// The full specialization directory — every slug used by magazines.php
// (conferences.php?specialization=<slug>) resolves to a valid option; a
// direction without events yet shows the informative empty state.
$cmFilterSpecializations = [];
foreach ($data['specializations'] as $cmSpecialization) {
    $cmSpecializationSlug = (string) ($cmSpecialization['slug'] ?? '');

    if ($cmSpecializationSlug !== '') {
        $cmFilterSpecializations[] = [
            'slug' => $cmSpecializationSlug,
            'name' => (string) ($cmSpecialization['name'] ?? $cmSpecializationSlug),
        ];
    }
}

$cmNmoCount = count(array_filter($data['webinars'], static fn (array $event): bool => !empty($event['nmo'])));

$cmUpcomingCount = count($cmUpcoming);
$cmPastCount = count($cmPast);
$cmUpcomingWord = cm_plural_ru($cmUpcomingCount, 'событие', 'события', 'событий');
$cmUpcomingLabel = $cmUpcomingCount . ' ' . cm_plural_ru($cmUpcomingCount, 'предстоящее', 'предстоящих', 'предстоящих');

$pageTitle = 'Вебинары и конференции';
$pageDescription = 'Расписание вебинаров, видеоконференций и лекториев с баллами НМО и архив записей прошедших трансляций CON-MED.RU.';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <header class="cm-page-head">
        <div class="cm-container">
            <p class="cm-page-head__eyebrow">Образование</p>
            <h1 class="cm-page-head__title">Вебинары и конференции</h1>
            <p class="cm-page-head__lead">
                Расписание видеоконференций, вебинаров и лекториев для специалистов здравоохранения
                и архив записей прошедших трансляций. Выберите направление, отметьте события
                с баллами НМО или найдите спикера по имени.
            </p>
            <p class="cm-page-head__meta">
                <span><?= cm_e($cmUpcomingLabel) ?></span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span><?= $cmPastCount ?> в архиве</span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span><?= $cmNmoCount ?> с баллами НМО</span>
            </p>
        </div>
    </header>

    <section class="cm-conferences" aria-labelledby="cm-conferences-title" data-cm-conferences>
        <div class="cm-container">
            <h2 class="cm-visually-hidden" id="cm-conferences-title">Расписание и архив событий</h2>

            <form
                class="cm-filter-bar"
                role="search"
                aria-label="Фильтр вебинаров и конференций"
                data-cm-filter-form
            >
                <div class="cm-filter-bar__tabs" role="tablist" aria-label="Статус событий">
                    <button
                        class="cm-filter-bar__tab"
                        type="button"
                        role="tab"
                        id="cm-tab-upcoming"
                        aria-selected="true"
                        aria-controls="cm-panel-upcoming"
                        tabindex="0"
                        data-cm-tab="upcoming"
                    >
                        Предстоящие
                        <span class="cm-filter-bar__tab-count" data-cm-tab-count="upcoming"><?= $cmUpcomingCount ?></span>
                    </button>
                    <button
                        class="cm-filter-bar__tab"
                        type="button"
                        role="tab"
                        id="cm-tab-past"
                        aria-selected="false"
                        aria-controls="cm-panel-past"
                        tabindex="-1"
                        data-cm-tab="past"
                    >
                        Прошедшие
                        <span class="cm-filter-bar__tab-count" data-cm-tab-count="past"><?= $cmPastCount ?></span>
                    </button>
                </div>

                <div class="cm-filter-bar__controls">
                    <div class="cm-filter-bar__field">
                        <label class="cm-filter-bar__label" for="cm-filter-specialization">Специализация</label>
                        <div class="cm-filter-bar__select-wrap">
                            <select
                                class="cm-filter-bar__select"
                                id="cm-filter-specialization"
                                name="specialization"
                                data-cm-filter-specialization
                            >
                                <option value="all">Все специализации</option>
                                <?php foreach ($cmFilterSpecializations as $cmFilterSpecialization): ?>
                                    <option value="<?= cm_e($cmFilterSpecialization['slug']) ?>">
                                        <?= cm_e($cmFilterSpecialization['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <svg class="cm-filter-bar__select-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                <path d="M3.5 6l4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="cm-filter-bar__field">
                        <label class="cm-filter-bar__label" for="cm-filter-search">Поиск</label>
                        <div class="cm-filter-bar__search">
                            <svg class="cm-filter-bar__search-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                                <circle cx="7.75" cy="7.75" r="5" stroke="currentColor" stroke-width="1.5"></circle>
                                <path d="M11.5 11.5L15.5 15.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                            </svg>
                            <input
                                class="cm-filter-bar__input"
                                id="cm-filter-search"
                                type="search"
                                name="q"
                                maxlength="100"
                                placeholder="Название или спикер"
                                autocomplete="off"
                                spellcheck="false"
                                data-cm-filter-search
                            >
                            <button
                                class="cm-filter-bar__search-clear"
                                type="button"
                                aria-label="Очистить поиск"
                                data-cm-search-clear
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
                        <label class="cm-filter-bar__toggle" for="cm-filter-nmo">
                            <input
                                class="cm-filter-bar__checkbox"
                                id="cm-filter-nmo"
                                type="checkbox"
                                name="nmo"
                                value="1"
                                data-cm-filter-nmo
                            >
                            <span class="cm-filter-bar__toggle-label">Только с баллами НМО</span>
                        </label>

                        <button class="cm-filter-bar__chip" type="button" data-cm-type-chip hidden>
                            <span class="cm-filter-bar__chip-text">Тип: <span data-cm-type-chip-label></span></span>
                            <svg class="cm-filter-bar__chip-icon" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false">
                                <path d="M2.5 2.5l7 7M9.5 2.5l-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                            </svg>
                            <span class="cm-visually-hidden">— снять фильтр по типу</span>
                        </button>
                    </div>

                    <button class="cm-filter-bar__reset" type="button" data-cm-filter-reset>Сбросить фильтры</button>
                </div>
            </form>

            <p class="cm-conferences__status" role="status" data-cm-status>Найдено <?= $cmUpcomingCount ?> <?= cm_e($cmUpcomingWord) ?></p>

            <div
                class="cm-conferences__panel"
                id="cm-panel-upcoming"
                role="tabpanel"
                aria-labelledby="cm-tab-upcoming"
                data-cm-panel="upcoming"
            >
                <ul class="cm-webinar-grid cm-webinar-grid--wide" data-cm-grid>
                    <?php foreach ($cmUpcoming as $cmEvent): ?>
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

                <div class="cm-empty-state" data-cm-empty hidden>
                    <p class="cm-empty-state__eyebrow">Поиск без результатов</p>
                    <h3 class="cm-empty-state__title">Ничего не найдено</h3>
                    <p class="cm-empty-state__text">
                        Среди предстоящих событий нет подходящих записей. Попробуйте изменить специализацию,
                        снять ограничения по баллам НМО или типу события либо скорректировать поисковый запрос.
                    </p>
                    <button class="cm-empty-state__button" type="button" data-cm-filter-reset>Сбросить фильтры</button>
                </div>
            </div>

            <div
                class="cm-conferences__panel"
                id="cm-panel-past"
                role="tabpanel"
                aria-labelledby="cm-tab-past"
                data-cm-panel="past"
                hidden
            >
                <ul class="cm-webinar-grid cm-webinar-grid--wide" data-cm-grid>
                    <?php foreach ($cmPast as $cmEvent): ?>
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

                <div class="cm-empty-state" data-cm-empty hidden>
                    <p class="cm-empty-state__eyebrow">Поиск без результатов</p>
                    <h3 class="cm-empty-state__title">Ничего не найдено</h3>
                    <p class="cm-empty-state__text">
                        Среди записей прошедших трансляций нет подходящих событий. Попробуйте изменить
                        специализацию, снять ограничения по баллам НМО или типу события либо
                        скорректировать поисковый запрос.
                    </p>
                    <button class="cm-empty-state__button" type="button" data-cm-filter-reset>Сбросить фильтры</button>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
