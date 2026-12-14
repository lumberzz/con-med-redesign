<?php

declare(strict_types=1);

/**
 * Personal account of a healthcare specialist (Stage 1).
 *
 * The page is rendered in two states:
 *   • .cm-account__gate      — shown by default (and without JS): strict
 *                              «Доступ только для специалистов здравоохранения»
 *                              screen with a button that opens .cm-auth-modal;
 *   • .cm-account__dashboard — hidden until src/js/native/account.js finds an
 *                              authenticated session in localStorage.
 *
 * Dashboard tabs (ARIA, src/js/native/tabs.js):
 *   1. Мои мероприятия          — registered events, available webinars,
 *                                 viewing history;
 *   2. Портфолио НМО            — 18 ЗЕТ из 50, certificates, codes, demo
 *                                 certificate modal + HTML download;
 *   3. Избранные журналы        — saved MED-LIBRARY issues;
 *   4. Профиль специалиста      — editable profile + digest settings.
 *
 * A non-executable JSON island (#cm-account-data) carries the server data for
 * account.js — no inline scripts, CSP-friendly.
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'account';

require_once __DIR__ . '/includes/functions.php';

$cmSpecializations = (array) ($data['specializations'] ?? []);
$cmSpecIndex = cm_specializations_index($cmSpecializations);
$cmSpecName = static function (string $slug) use ($cmSpecIndex): string {
    return (string) ($cmSpecIndex[$slug]['name'] ?? $slug);
};

// -----------------------------------------------------------------------------
// Events passed to the client (indexed by numeric detail id)
// -----------------------------------------------------------------------------
$cmEventsPayload = [];
$cmUpcoming = [];

foreach ((array) ($data['webinars'] ?? []) as $cmEvent) {
    $cmDetailId = (int) ($cmEvent['detail_id'] ?? 0);

    if ($cmDetailId <= 0) {
        continue;
    }

    $cmEventSpecNames = array_map($cmSpecName, array_values(array_map('strval', (array) ($cmEvent['specializations'] ?? []))));
    $cmStartsAt = (string) ($cmEvent['starts_at'] ?? '');
    $cmItem = [
        'id' => $cmDetailId,
        'code' => (string) ($cmEvent['id'] ?? ''),
        'title' => (string) ($cmEvent['title'] ?? ''),
        'status' => (string) ($cmEvent['status'] ?? ''),
        'type' => cm_event_type_label((string) ($cmEvent['type'] ?? 'webinar')),
        'starts_at' => $cmStartsAt,
        'starts_label' => cm_format_date($cmStartsAt, 'long_time') . ' МСК',
        'starts_short' => cm_format_date($cmStartsAt, 'long_time'),
        'duration_min' => (int) ($cmEvent['duration_min'] ?? 0),
        'format' => (string) ($cmEvent['format'] ?? ''),
        'nmo' => !empty($cmEvent['nmo']),
        'nmo_points' => (int) ($cmEvent['nmo_points'] ?? 0),
        'specs' => $cmEventSpecNames,
        'url' => 'webinar-detail.php?id=' . $cmDetailId,
    ];

    $cmEventsPayload[$cmDetailId] = $cmItem;

    if ($cmItem['status'] === 'upcoming') {
        $cmUpcoming[] = $cmItem;
    }
}

usort($cmUpcoming, static fn (array $a, array $b): int => strcmp($a['starts_at'], $b['starts_at']));

// -----------------------------------------------------------------------------
// НМО certificates and goal
// -----------------------------------------------------------------------------
$cmNmoGoal = max(1, (int) ($data['nmo']['goal'] ?? 50));
$cmCertificatesPayload = [];

foreach ((array) ($data['nmo']['certificates'] ?? []) as $cmCert) {
    $cmCertificatesPayload[] = [
        'id' => (string) ($cmCert['id'] ?? ''),
        'title' => (string) ($cmCert['title'] ?? ''),
        'points' => (int) ($cmCert['points'] ?? 0),
        'date' => (string) ($cmCert['date'] ?? ''),
        'date_label' => cm_format_date((string) ($cmCert['date'] ?? ''), 'long'),
        'code' => (string) ($cmCert['code'] ?? ''),
        'specialization' => $cmSpecName((string) ($cmCert['specialization'] ?? '')),
    ];
}

// -----------------------------------------------------------------------------
// Own MED-LIBRARY journals with their latest issue
// -----------------------------------------------------------------------------
$cmJournalsPayload = [];

foreach ((array) ($data['journals'] ?? []) as $cmJournal) {
    if (($cmJournal['type'] ?? '') !== 'own') {
        continue;
    }

    $cmIssue = (array) ($cmJournal['latest_issue'] ?? []);
    $cmContents = [];
    $cmCoverLines = array_values(array_map(
        'strval',
        (array) ($cmJournal['cover_lines'] ?? [$cmJournal['short_title'] ?? $cmJournal['title'] ?? ''])
    ));

    foreach ((array) ($cmIssue['contents'] ?? []) as $cmArticle) {
        $cmContents[] = [
            'title' => (string) ($cmArticle['title'] ?? ''),
            'authors' => (string) ($cmArticle['authors'] ?? ''),
            'pages' => (string) ($cmArticle['pages'] ?? ''),
        ];
    }

    $cmJournalsPayload[] = [
        'slug' => (string) ($cmJournal['slug'] ?? ''),
        'title' => (string) ($cmJournal['title'] ?? ''),
        'short_title' => (string) ($cmJournal['short_title'] ?? $cmJournal['title'] ?? ''),
        'cover_variant' => (string) preg_replace('/[^a-z-]/', '', (string) ($cmJournal['cover_variant'] ?? 'slate')),
        'cover_lines' => $cmCoverLines,
        'issn' => cm_journal_issn_label($cmJournal),
        'url' => 'magazines.php#' . (string) ($cmJournal['slug'] ?? ''),
        'issue' => [
            'number' => (string) ($cmIssue['number'] ?? ''),
            'year' => (int) ($cmIssue['year'] ?? 0),
            'date_label' => cm_format_date((string) ($cmIssue['published_at'] ?? ''), 'long'),
            'articles' => (int) ($cmIssue['articles'] ?? 0),
            'contents' => $cmContents,
        ],
        'specs' => array_map($cmSpecName, array_values(array_map('strval', (array) ($cmJournal['specializations'] ?? [])))),
    ];
}

$cmAccountPayload = [
    'events' => $cmEventsPayload,
    'certificates' => $cmCertificatesPayload,
    'nmoGoal' => $cmNmoGoal,
    'journals' => $cmJournalsPayload,
    'specializations' => array_map(
        static fn (array $spec): array => [
            'slug' => (string) ($spec['slug'] ?? ''),
            'name' => (string) ($spec['name'] ?? ''),
        ],
        $cmSpecializations
    ),
    'demoEmail' => 'a.smirnov@demo.con-med.ru',
];

$pageTitle = 'Личный кабинет специалиста';
$pageDescription = 'Личный кабинет специалиста CON-MED.RU: мои мероприятия и история просмотров, портфолио НМО с сертификатами, избранные журналы MED-LIBRARY и настройки профиля.';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <header class="cm-page-head">
        <div class="cm-container">
            <p class="cm-page-head__eyebrow">Личный кабинет</p>
            <h1 class="cm-page-head__title">Кабинет специалиста</h1>
            <p class="cm-page-head__lead">
                Персональный раздел для врачей и провизоров: записи на вебинары, история просмотров,
                портфолио НМО с сертификатами, избранные выпуски MED-LIBRARY и настройки подписок.
            </p>
            <p class="cm-page-head__meta">
                <span>Доступ для специалистов здравоохранения</span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span>Демо-режим на этом устройстве</span>
            </p>
        </div>
    </header>

    <section class="cm-account" aria-labelledby="cm-account-title" data-cm-account>
        <div class="cm-container">
            <h2 class="cm-visually-hidden" id="cm-account-title">Личный кабинет специалиста</h2>

            <!-- Closed-access screen (default, also the no-JS state) -->
            <div class="cm-account__gate" data-cm-account-gate>
                <div class="cm-account__gate-inner">
                    <span class="cm-account__gate-icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 28 28" fill="none" focusable="false">
                            <rect x="6" y="12" width="16" height="12" rx="2" stroke="currentColor" stroke-width="1.6"></rect>
                            <path d="M9.5 12V9a4.5 4.5 0 0 1 9 0v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"></path>
                            <circle cx="14" cy="18" r="1.5" fill="currentColor"></circle>
                        </svg>
                    </span>
                    <p class="cm-account__gate-eyebrow">Закрытый раздел</p>
                    <h3 class="cm-account__gate-title">Доступ только для специалистов здравоохранения</h3>
                    <p class="cm-account__gate-text">
                        Личный кабинет открывается после входа. Если у вас ещё нет аккаунта, зарегистрируйтесь
                        в окне авторизации или воспользуйтесь демо-входом «Войти как демо-врач» — он доступен
                        в один клик.
                    </p>
                    <div class="cm-account__gate-actions">
                        <button
                            class="cm-account__gate-button"
                            type="button"
                            data-cm-auth-open="login"
                            aria-haspopup="dialog"
                        >Войти или зарегистрироваться</button>
                        <a class="cm-account__gate-link" href="about.php#rules">
                            Правила доступа для специалистов
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                    <p class="cm-account__gate-note">
                        Демонстрационный режим: сессия и данные профиля хранятся только в вашем браузере.
                    </p>
                </div>
            </div>

            <!-- Authenticated dashboard -->
            <div class="cm-account__dashboard" data-cm-account-dashboard hidden>
                <div class="cm-account__top">
                    <div class="cm-account__identity">
                        <span class="cm-account__avatar" data-cm-account-avatar aria-hidden="true">СА</span>
                        <div class="cm-account__identity-body">
                            <p class="cm-account__eyebrow">Профиль специалиста</p>
                            <h3 class="cm-account__name" id="cm-account-name" tabindex="-1" data-cm-account-name>Смирнов Алексей Викторович</h3>
                            <p class="cm-account__meta">
                                <span data-cm-account-email>a.smirnov@demo.con-med.ru</span>
                                <span class="cm-account__meta-sep" aria-hidden="true">·</span>
                                <span>ID врача: <span data-cm-account-doctor-id>77-2417-8801</span></span>
                                <span class="cm-account__meta-sep" aria-hidden="true">·</span>
                                <span>СНИЛС: <span data-cm-account-snils>123-456-789 00</span></span>
                            </p>
                            <p class="cm-account__specs" data-cm-account-specs>Кардиология · Терапия</p>
                        </div>
                    </div>

                    <div class="cm-account__nmo-summary" role="group" aria-label="Сводка НМО">
                        <p class="cm-account__nmo-label">Портфолио НМО</p>
                        <p class="cm-account__nmo-value">
                            <strong data-cm-nmo-current>18</strong> ЗЕТ из <span data-cm-nmo-goal>50</span>
                        </p>
                        <progress class="cm-account__progress" value="18" max="50" data-cm-nmo-progress>18 из 50</progress>
                        <p class="cm-account__nmo-note" data-cm-nmo-note>Набрано 18 баллов из 50. До годовой цели — 32 ЗЕТ.</p>
                    </div>
                </div>

                <div class="cm-account__tabs" data-cm-tabs>
                    <div class="cm-account__tablist" role="tablist" aria-label="Разделы личного кабинета">
                        <button
                            class="cm-account__tab"
                            type="button"
                            role="tab"
                            id="cm-account-tab-events"
                            aria-controls="cm-account-panel-events"
                            aria-selected="true"
                            tabindex="0"
                        >
                            Мои мероприятия
                            <span class="cm-account__tab-count" data-cm-count-events>0</span>
                        </button>
                        <button
                            class="cm-account__tab"
                            type="button"
                            role="tab"
                            id="cm-account-tab-nmo"
                            aria-controls="cm-account-panel-nmo"
                            aria-selected="false"
                            tabindex="-1"
                        >Портфолио НМО</button>
                        <button
                            class="cm-account__tab"
                            type="button"
                            role="tab"
                            id="cm-account-tab-saved"
                            aria-controls="cm-account-panel-saved"
                            aria-selected="false"
                            tabindex="-1"
                        >Избранные журналы</button>
                        <button
                            class="cm-account__tab"
                            type="button"
                            role="tab"
                            id="cm-account-tab-profile"
                            aria-controls="cm-account-panel-profile"
                            aria-selected="false"
                            tabindex="-1"
                        >Профиль специалиста</button>
                    </div>

                    <!-- Tab 1: events -->
                    <div
                        class="cm-account__panel"
                        id="cm-account-panel-events"
                        role="tabpanel"
                        aria-labelledby="cm-account-tab-events"
                    >
                        <p class="cm-account__status" role="status" aria-live="polite" tabindex="-1" data-cm-account-events-status></p>

                        <section class="cm-account__group" aria-labelledby="cm-account-registered-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-registered-title">Мои мероприятия</h3>
                                <p class="cm-account__group-note">Вебинары и конференции, на которые вы записаны</p>
                            </div>

                            <ul class="cm-account__events" data-cm-account-registered></ul>

                            <div class="cm-account__empty" data-cm-account-registered-empty hidden>
                                <p class="cm-account__empty-title">Пока нет записей</p>
                                <p class="cm-account__empty-text">Выберите вебинар из списка ниже — он появится здесь, а доступ к видеозаписи откроется после входа.</p>
                            </div>
                        </section>

                        <section class="cm-account__group" aria-labelledby="cm-account-available-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-available-title">Доступна запись</h3>
                                <p class="cm-account__group-note">Ближайшие вебинары, конференции и лектории — запишитесь в один клик</p>
                            </div>

                            <ul class="cm-account__available" data-cm-account-available>
                                <?php foreach ($cmUpcoming as $cmUpcomingItem): ?>
                                    <li class="cm-account__available-item" data-cm-account-available-item="<?= (int) $cmUpcomingItem['id'] ?>">
                                        <div class="cm-account__available-main">
                                            <p class="cm-account__available-meta">
                                                <time datetime="<?= cm_e($cmUpcomingItem['starts_at']) ?>"><?= cm_e($cmUpcomingItem['starts_short']) ?> МСК</time>
                                                <span class="cm-account__meta-sep" aria-hidden="true">·</span>
                                                <span><?= cm_e($cmUpcomingItem['type']) ?></span>
                                                <?php if ($cmUpcomingItem['nmo']): ?>
                                                    <span class="cm-badge cm-badge--nmo">НМО · <?= (int) $cmUpcomingItem['nmo_points'] ?> ЗЕТ</span>
                                                <?php endif; ?>
                                            </p>
                                            <h4 class="cm-account__available-title">
                                                <a class="cm-account__available-link" href="<?= cm_e($cmUpcomingItem['url']) ?>">
                                                    <?= cm_e($cmUpcomingItem['title']) ?>
                                                </a>
                                            </h4>
                                            <p class="cm-account__available-note"><?= cm_e($cmUpcomingItem['format']) ?> · <?= (int) $cmUpcomingItem['duration_min'] ?> мин</p>
                                        </div>
                                        <button
                                            class="cm-account__available-button"
                                            type="button"
                                            data-cm-account-join="<?= (int) $cmUpcomingItem['id'] ?>"
                                        >Записаться</button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="cm-account__empty" data-cm-account-available-empty hidden>
                                <p class="cm-account__empty-title">Вы записаны на все предстоящие события</p>
                                <p class="cm-account__empty-text">Отмените запись в списке «Мои мероприятия», чтобы выбрать другое событие.</p>
                            </div>
                        </section>

                        <section class="cm-account__group" aria-labelledby="cm-account-history-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-history-title">История просмотренных эфиров</h3>
                                <p class="cm-account__group-note">Записи, которые вы начали смотреть в видеоплеере</p>
                            </div>

                            <ul class="cm-account__events" data-cm-account-history></ul>

                            <div class="cm-account__empty" data-cm-account-history-empty hidden>
                                <p class="cm-account__empty-title">История пока пуста</p>
                                <p class="cm-account__empty-text">Откройте любой вебинар и запустите видео — он автоматически появится в истории просмотров.</p>
                            </div>
                        </section>
                    </div>

                    <!-- Tab 2: NMO portfolio -->
                    <div
                        class="cm-account__panel"
                        id="cm-account-panel-nmo"
                        role="tabpanel"
                        aria-labelledby="cm-account-tab-nmo"
                        hidden
                    >
                        <section class="cm-account__group" aria-labelledby="cm-account-nmo-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-nmo-title">Портфолио НМО (баллы ЗЕТ)</h3>
                                <p class="cm-account__group-note">Сводка начисленных кредитов и сертификаты с кодами подтверждения</p>
                            </div>

                            <div class="cm-account__nmo-cards">
                                <div class="cm-account__nmo-card">
                                    <p class="cm-account__nmo-card-label">Начислено</p>
                                    <p class="cm-account__nmo-card-value"><span data-cm-nmo-current>18</span> ЗЕТ</p>
                                    <p class="cm-account__nmo-card-note">За текущий учебный год</p>
                                </div>
                                <div class="cm-account__nmo-card">
                                    <p class="cm-account__nmo-card-label">До годовой цели</p>
                                    <p class="cm-account__nmo-card-value"><span data-cm-nmo-remaining>32</span> ЗЕТ</p>
                                    <p class="cm-account__nmo-card-note">Цель — <span data-cm-nmo-goal>50</span> ЗЕТ</p>
                                </div>
                                <div class="cm-account__nmo-card">
                                    <p class="cm-account__nmo-card-label">Сертификатов</p>
                                    <p class="cm-account__nmo-card-value"><span data-cm-cert-count>5</span></p>
                                    <p class="cm-account__nmo-card-note">С кодами подтверждения</p>
                                </div>
                            </div>

                            <h4 class="cm-account__subtitle">Сертификаты и коды подтверждения</h4>

                            <div class="cm-account__table-wrap" data-cm-account-certs-wrap>
                                <table class="cm-account__table">
                                    <caption class="cm-visually-hidden">Сертификаты НМО с кодами подтверждения</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Дата</th>
                                            <th scope="col">Мероприятие</th>
                                            <th scope="col">Баллы</th>
                                            <th scope="col">Код подтверждения</th>
                                            <th scope="col">Сертификат</th>
                                        </tr>
                                    </thead>
                                    <tbody data-cm-account-certs></tbody>
                                </table>
                            </div>

                            <div class="cm-account__empty" data-cm-account-certs-empty hidden>
                                <p class="cm-account__empty-title">Сертификаты появятся после первого вебинара</p>
                                <p class="cm-account__empty-text">Баллы ЗЕТ начисляются после подтверждения участия в аккредитованном мероприятии. Демо-врач уже имеет 18 ЗЕТ — войдите в демо-режиме, чтобы посмотреть пример портфолио.</p>
                            </div>
                        </section>
                    </div>

                    <!-- Tab 3: saved journals -->
                    <div
                        class="cm-account__panel"
                        id="cm-account-panel-saved"
                        role="tabpanel"
                        aria-labelledby="cm-account-tab-saved"
                        hidden
                    >
                        <section class="cm-account__group" aria-labelledby="cm-account-saved-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-saved-title">Избранные журналы и статьи</h3>
                                <p class="cm-account__group-note">Сохранённые выпуски MED-LIBRARY с оглавлением</p>
                            </div>

                            <ul class="cm-account__saved" data-cm-account-saved></ul>

                            <div class="cm-account__empty" data-cm-account-saved-empty hidden>
                                <p class="cm-account__empty-title">В избранном пока нет выпусков</p>
                                <p class="cm-account__empty-text">Добавьте свежий номер журнала из списка ниже, чтобы вернуться к его оглавлению в любой момент.</p>
                            </div>
                        </section>

                        <section class="cm-account__group" aria-labelledby="cm-account-saved-add-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-saved-add-title">Добавить выпуск в избранное</h3>
                                <p class="cm-account__group-note">Выберите журнал — свежий номер появится в избранном</p>
                            </div>

                            <form class="cm-account__saved-form" data-cm-account-saved-form>
                                <div class="cm-account__field">
                                    <label class="cm-account__label" for="cm-account-saved-select">Журнал и свежий выпуск</label>
                                    <select class="cm-account__select" id="cm-account-saved-select" data-cm-account-saved-select>
                                        <?php foreach ($cmJournalsPayload as $cmSavedJournal): ?>
                                            <option value="<?= cm_e($cmSavedJournal['slug']) ?>">
                                                <?= cm_e($cmSavedJournal['title']) ?> — № <?= cm_e($cmSavedJournal['issue']['number']) ?> (<?= (int) $cmSavedJournal['issue']['year'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button class="cm-account__button cm-account__button--secondary" type="submit" data-cm-account-saved-submit>
                                    Сохранить выпуск
                                </button>
                                <p class="cm-account__status" role="status" aria-live="polite" data-cm-account-saved-status></p>
                            </form>
                        </section>
                    </div>

                    <!-- Tab 4: profile -->
                    <div
                        class="cm-account__panel"
                        id="cm-account-panel-profile"
                        role="tabpanel"
                        aria-labelledby="cm-account-tab-profile"
                        hidden
                    >
                        <section class="cm-account__group" aria-labelledby="cm-account-profile-title">
                            <div class="cm-account__group-head">
                                <h3 class="cm-account__group-title" id="cm-account-profile-title">Профиль специалиста</h3>
                                <p class="cm-account__group-note">Данные сохраняются в браузере и сразу обновляют шапку сайта</p>
                            </div>

                            <form class="cm-account-form" data-cm-account-form>
                                <div class="cm-account-form__grid">
                                    <div class="cm-account-form__field cm-account-form__field--full">
                                        <label class="cm-account-form__label" for="cm-account-fullname">Фамилия, имя, отчество</label>
                                        <input
                                            class="cm-account-form__input"
                                            id="cm-account-fullname"
                                            name="fullName"
                                            type="text"
                                            autocomplete="name"
                                            required
                                            minlength="2"
                                            maxlength="100"
                                            data-cm-account-fullname
                                        >
                                    </div>

                                    <div class="cm-account-form__field">
                                        <label class="cm-account-form__label" for="cm-account-primary">Основная специализация</label>
                                        <div class="cm-account-form__select-wrap">
                                            <select class="cm-account-form__select" id="cm-account-primary" name="primarySpecialization" required data-cm-account-primary>
                                                <option value="" disabled>Выберите специализацию</option>
                                                <?php foreach ($cmSpecializations as $cmSpecOption): ?>
                                                    <option value="<?= cm_e((string) $cmSpecOption['slug']) ?>"><?= cm_e((string) $cmSpecOption['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <svg class="cm-account-form__select-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                                <path d="M3.5 6l4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="cm-account-form__field">
                                        <label class="cm-account-form__label" for="cm-account-secondary">Смежная специализация</label>
                                        <div class="cm-account-form__select-wrap">
                                            <select class="cm-account-form__select" id="cm-account-secondary" name="secondarySpecialization" data-cm-account-secondary>
                                                <option value="">Не выбрана</option>
                                                <?php foreach ($cmSpecializations as $cmSpecOption): ?>
                                                    <option value="<?= cm_e((string) $cmSpecOption['slug']) ?>"><?= cm_e((string) $cmSpecOption['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <svg class="cm-account-form__select-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                                <path d="M3.5 6l4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            </svg>
                                        </div>
                                        <p class="cm-account-form__hint">Необязательна; выберите направление, отличное от основного</p>
                                    </div>

                                    <div class="cm-account-form__field">
                                        <label class="cm-account-form__label" for="cm-account-workplace">Место работы</label>
                                        <input
                                            class="cm-account-form__input"
                                            id="cm-account-workplace"
                                            name="workplace"
                                            type="text"
                                            autocomplete="organization"
                                            maxlength="150"
                                            placeholder="Медицинская организация, отделение"
                                            data-cm-account-workplace
                                        >
                                    </div>

                                    <div class="cm-account-form__field">
                                        <label class="cm-account-form__label" for="cm-account-position">Должность</label>
                                        <input
                                            class="cm-account-form__input"
                                            id="cm-account-position"
                                            name="position"
                                            type="text"
                                            autocomplete="organization-title"
                                            maxlength="100"
                                            placeholder="Врач-кардиолог"
                                            data-cm-account-position
                                        >
                                    </div>

                                    <div class="cm-account-form__field cm-account-form__field--full">
                                        <label class="cm-account-form__label" for="cm-account-email">E-mail для входа</label>
                                        <input
                                            class="cm-account-form__input cm-account-form__input--readonly"
                                            id="cm-account-email"
                                            name="email"
                                            type="email"
                                            readonly
                                            data-cm-account-email-input
                                        >
                                        <p class="cm-account-form__hint">E-mail используется как логин и в демо-режиме не изменяется</p>
                                    </div>
                                </div>

                                <fieldset class="cm-account-form__fieldset">
                                    <legend class="cm-account-form__legend">Подписка на дайджесты</legend>

                                    <label class="cm-account-form__check" for="cm-account-digest-weekly">
                                        <input class="cm-account-form__checkbox" id="cm-account-digest-weekly" name="digestWeekly" type="checkbox" data-cm-account-digest-weekly>
                                        <span class="cm-account-form__check-body">
                                            <span class="cm-account-form__check-title">Еженедельный дайджест</span>
                                            <span class="cm-account-form__check-note">Главные материалы недели по вашим специализациям — по понедельникам</span>
                                        </span>
                                    </label>

                                    <label class="cm-account-form__check" for="cm-account-digest-events">
                                        <input class="cm-account-form__checkbox" id="cm-account-digest-events" name="digestEvents" type="checkbox" data-cm-account-digest-events>
                                        <span class="cm-account-form__check-body">
                                            <span class="cm-account-form__check-title">Анонсы вебинаров и конференций</span>
                                            <span class="cm-account-form__check-note">Напоминания о ближайших трансляциях и новых записях</span>
                                        </span>
                                    </label>

                                    <label class="cm-account-form__check" for="cm-account-digest-library">
                                        <input class="cm-account-form__checkbox" id="cm-account-digest-library" name="digestLibrary" type="checkbox" data-cm-account-digest-library>
                                        <span class="cm-account-form__check-body">
                                            <span class="cm-account-form__check-title">Новые выпуски MED-LIBRARY</span>
                                            <span class="cm-account-form__check-note">Свежие номера журналов и обзоры статей</span>
                                        </span>
                                    </label>
                                </fieldset>

                                <div class="cm-account-form__actions">
                                    <button class="cm-account__button" type="submit" data-cm-account-submit>Сохранить изменения</button>
                                    <p class="cm-account__status" role="status" aria-live="polite" data-cm-account-form-status></p>
                                </div>

                                <p class="cm-account-form__note">
                                    Демонстрационный режим: изменения сохраняются только в локальном хранилище этого браузера.
                                </p>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Demo certificate dialog -->
    <div class="cm-cert-modal" data-cm-cert-modal hidden>
        <div class="cm-cert-modal__backdrop" data-cm-cert-close></div>
        <div
            class="cm-cert-modal__dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cm-cert-title"
            aria-describedby="cm-cert-desc"
            tabindex="-1"
            data-cm-cert-dialog
        >
            <button class="cm-cert-modal__close" type="button" data-cm-cert-close aria-label="Закрыть сертификат">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                    <path d="M4 4l12 12M16 4L4 16" stroke="currentColor" stroke-width="1.5"></path>
                </svg>
            </button>

            <div class="cm-cert-modal__preview">
                <p class="cm-cert-modal__eyebrow">CON-MED.RU · Непрерывное медицинское образование</p>
                <p class="cm-cert-modal__kicker">Сертификат участника</p>
                <h2 class="cm-cert-modal__title" id="cm-cert-title">Сертификат НМО</h2>
                <p class="cm-cert-modal__desc" id="cm-cert-desc">Настоящим подтверждается, что</p>
                <p class="cm-cert-modal__person" data-cm-cert-person>Смирнов Алексей Викторович</p>
                <p class="cm-cert-modal__text">принял(а) участие в образовательном мероприятии</p>
                <p class="cm-cert-modal__event" data-cm-cert-event>—</p>
                <p class="cm-cert-modal__points"><strong data-cm-cert-points>0</strong> ЗЕТ (кредитов НМО)</p>
                <dl class="cm-cert-modal__meta">
                    <div class="cm-cert-modal__meta-item">
                        <dt>Дата выдачи</dt>
                        <dd data-cm-cert-date>—</dd>
                    </div>
                    <div class="cm-cert-modal__meta-item">
                        <dt>Код подтверждения</dt>
                        <dd><code data-cm-cert-code>—</code></dd>
                    </div>
                    <div class="cm-cert-modal__meta-item">
                        <dt>Специализация</dt>
                        <dd data-cm-cert-spec>—</dd>
                    </div>
                </dl>
                <p class="cm-cert-modal__sign">Главный редактор портала CON-MED.RU · Демонстрационный сертификат</p>
            </div>

            <div class="cm-cert-modal__actions">
                <button class="cm-cert-modal__download" type="button" data-cm-cert-download>Скачать демо-сертификат (.html)</button>
                <button class="cm-cert-modal__again" type="button" data-cm-cert-close>Закрыть</button>
            </div>
            <p class="cm-cert-modal__status" role="status" aria-live="polite" data-cm-cert-status></p>
        </div>
    </div>

    <script type="application/json" id="cm-account-data"><?= cm_json($cmAccountPayload) ?></script>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
