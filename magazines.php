<?php

declare(strict_types=1);

/**
 * MED-LIBRARY — medical journals, projects, partners and specializations (Phase 6).
 *
 * Sections:
 *   1. .cm-page-head        — title, lead and summary statistics
 *   2. .cm-journals-catalog — own journals with typographic covers and issue TOC
 *   3. .cm-partners-section — interactive projects + partner editions (2 columns)
 *   4. .cm-spec-directory   — specialization index linking to the filtered archive
 *
 * All content is read from data/mock-data.php. Every card carries an anchor id
 * so the mega menu, the footer and the home page journal strip can deep-link
 * to a specific journal, project, partner or specialization.
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'magazines';

require_once __DIR__ . '/includes/functions.php';

$cmOwnJournals = [];
$cmPartnerJournals = [];

foreach ($data['journals'] as $cmJournal) {
    if (($cmJournal['type'] ?? '') === 'own') {
        $cmOwnJournals[] = $cmJournal;
    } else {
        $cmPartnerJournals[] = $cmJournal;
    }
}

$cmProjects = (array) ($data['interactive_projects'] ?? []);
$cmSpecializations = (array) ($data['specializations'] ?? []);

$cmOwnCount = count($cmOwnJournals);
$cmPartnerCount = count($cmPartnerJournals);
$cmProjectCount = count($cmProjects);
$cmSpecializationCount = count($cmSpecializations);
$cmMaterialsTotal = (int) array_sum(array_map(
    static fn (array $specialization): int => (int) ($specialization['materials'] ?? 0),
    $cmSpecializations
));

$cmSpecializationWord = cm_plural_ru($cmSpecializationCount, 'направление', 'направления', 'направлений');
$cmMaterialsWord = cm_plural_ru($cmMaterialsTotal, 'материал', 'материала', 'материалов');

$pageTitle = 'MED-LIBRARY — научные журналы и библиотека';
$pageDescription = 'Научные журналы, издания-партнёры и интерактивные проекты для врачей и провизоров: свежие выпуски, оглавления статей и рубрикатор медицинских специальностей.';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <header class="cm-page-head">
        <div class="cm-container">
            <p class="cm-page-head__eyebrow">Издания для специалистов здравоохранения</p>
            <h1 class="cm-page-head__title">MED-LIBRARY — Научные журналы и библиотека</h1>
            <p class="cm-page-head__lead">
                Рецензируемые научно-практические журналы, партнёрские издания и цифровые проекты
                для врачей и провизоров. Свежие выпуски, оглавления номеров и полные тексты статей
                открываются специалистам здравоохранения после входа.
            </p>

            <dl class="cm-library-stats" aria-label="Библиотека в цифрах">
                <div class="cm-library-stats__item">
                    <dt class="cm-library-stats__label">Собственных журналов</dt>
                    <dd class="cm-library-stats__value"><?= $cmOwnCount ?></dd>
                </div>
                <div class="cm-library-stats__item">
                    <dt class="cm-library-stats__label">Изданий-партнёров</dt>
                    <dd class="cm-library-stats__value"><?= $cmPartnerCount ?></dd>
                </div>
                <div class="cm-library-stats__item">
                    <dt class="cm-library-stats__label">Интерактивных проекта</dt>
                    <dd class="cm-library-stats__value"><?= $cmProjectCount ?></dd>
                </div>
                <div class="cm-library-stats__item cm-library-stats__item--access">
                    <dt class="cm-library-stats__label">Открытый доступ для специалистов здравоохранения</dt>
                    <dd class="cm-library-stats__value cm-library-stats__value--access">
                        <svg class="cm-library-stats__access-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                            <path d="M5.5 9V6.5a4.5 4.5 0 0 1 8.56-1.9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                            <rect x="3.5" y="9" width="13" height="8" rx="1.5" stroke="currentColor" stroke-width="1.5"></rect>
                        </svg>
                        Открытый доступ
                    </dd>
                </div>
            </dl>
        </div>
    </header>

    <section class="cm-journals-catalog" aria-labelledby="cm-catalog-title">
        <div class="cm-container">
            <header class="cm-section-head">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">Собственные издания</p>
                    <h2 class="cm-section-head__title" id="cm-catalog-title">Журналы</h2>
                </div>
                <a class="cm-section-head__link" href="#partners">
                    Издания-партнёры
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                </a>
            </header>

            <ol class="cm-journals-catalog__list">
                <?php foreach ($cmOwnJournals as $cmJournal): ?>
                    <?php
                    $cmSlug = (string) ($cmJournal['slug'] ?? '');
                    $cmIssue = (array) ($cmJournal['latest_issue'] ?? []);
                    $cmIssueNumber = (string) ($cmIssue['number'] ?? '');
                    $cmIssueYear = (int) ($cmIssue['year'] ?? 0);
                    $cmIssueDate = cm_format_date((string) ($cmIssue['published_at'] ?? ''), 'long');
                    $cmArticlesCount = (int) ($cmIssue['articles'] ?? 0);
                    $cmArticlesWord = cm_plural_ru($cmArticlesCount, 'статья', 'статьи', 'статей');
                    $cmContents = (array) ($cmIssue['contents'] ?? []);
                    $cmCoverVariant = (string) preg_replace('/[^a-z-]/', '', (string) ($cmJournal['cover_variant'] ?? 'slate'));
                    $cmCoverLines = (array) ($cmJournal['cover_lines'] ?? [$cmJournal['short_title'] ?? $cmJournal['title']]);
                    $cmIndexing = (array) ($cmJournal['indexing'] ?? []);
                    $cmTitleId = 'cm-journal-' . $cmSlug . '-title';
                    ?>
                    <li class="cm-journals-catalog__item">
                        <article
                            class="cm-journal-card"
                            id="<?= cm_e($cmSlug) ?>"
                            aria-labelledby="<?= cm_e($cmTitleId) ?>"
                            data-cm-journal="<?= cm_e($cmSlug) ?>"
                        >
                            <div class="cm-journal-card__cover cm-journal-card__cover--<?= cm_e($cmCoverVariant) ?>" aria-hidden="true">
                                <span class="cm-journal-card__cover-brand">CON-MED · MED-LIBRARY</span>
                                <span class="cm-journal-card__cover-title">
                                    <?php foreach ($cmCoverLines as $cmCoverLine): ?>
                                        <span class="cm-journal-card__cover-line"><?= cm_e((string) $cmCoverLine) ?></span>
                                    <?php endforeach; ?>
                                </span>
                                <span class="cm-journal-card__cover-footer">
                                    <span>№ <?= cm_e($cmIssueNumber) ?></span>
                                    <span><?= $cmIssueYear ?></span>
                                </span>
                            </div>

                            <div class="cm-journal-card__main">
                                <p class="cm-journal-card__meta">
                                    <span class="cm-journal-card__issn"><?= cm_e(cm_journal_issn_label($cmJournal)) ?></span>
                                    <span class="cm-journal-card__meta-sep" aria-hidden="true">·</span>
                                    <span class="cm-journal-card__periodicity"><?= cm_e((string) ($cmJournal['periodicity'] ?? '')) ?></span>
                                </p>

                                <h3 class="cm-journal-card__title" id="<?= cm_e($cmTitleId) ?>"><?= cm_e((string) $cmJournal['title']) ?></h3>

                                <p class="cm-journal-card__description"><?= cm_e((string) ($cmJournal['description'] ?? '')) ?></p>

                                <?php if ($cmIndexing !== []): ?>
                                    <p class="cm-journal-card__indexing">
                                        <span class="cm-journal-card__indexing-label">Индексирование</span>
                                        <span class="cm-journal-card__indexing-list"><?= cm_e(implode(' · ', array_map('strval', $cmIndexing))) ?></span>
                                    </p>
                                <?php endif; ?>

                                <div class="cm-journal-card__actions">
                                    <button
                                        class="cm-journal-card__button"
                                        type="button"
                                        data-cm-auth-open="login"
                                        aria-haspopup="dialog"
                                    >
                                        Читать выпуск
                                        <span class="cm-journal-card__button-arrow" aria-hidden="true">→</span>
                                    </button>
                                    <a
                                        class="cm-journal-card__site-link"
                                        href="<?= cm_e(cm_safe_href((string) ($cmJournal['url'] ?? ''))) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Сайт журнала
                                        <span class="cm-journal-card__site-arrow" aria-hidden="true">↗</span>
                                        <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                    </a>
                                </div>
                            </div>

                            <div class="cm-journal-card__issue">
                                <div class="cm-journal-card__issue-head">
                                    <p class="cm-journal-card__issue-label">Содержание выпуска</p>
                                    <p class="cm-journal-card__issue-meta">
                                        № <?= cm_e($cmIssueNumber) ?> (<?= $cmIssueYear ?>)
                                        <span class="cm-journal-card__issue-sep" aria-hidden="true">·</span>
                                        <?= cm_e($cmIssueDate) ?>
                                        <span class="cm-journal-card__issue-sep" aria-hidden="true">·</span>
                                        <?= $cmArticlesCount ?> <?= cm_e($cmArticlesWord) ?>
                                    </p>
                                </div>

                                <ol class="cm-journal-card__toc">
                                    <?php foreach ($cmContents as $cmArticle): ?>
                                        <?php
                                        $cmArticleTitle = (string) ($cmArticle['title'] ?? '');
                                        $cmArticleAuthors = (string) ($cmArticle['authors'] ?? '');
                                        $cmArticlePages = trim((string) ($cmArticle['pages'] ?? ''));
                                        ?>
                                        <li class="cm-journal-card__toc-item">
                                            <p class="cm-journal-card__toc-title"><?= cm_e($cmArticleTitle) ?></p>
                                            <p class="cm-journal-card__toc-meta">
                                                <span class="cm-journal-card__toc-authors"><?= cm_e($cmArticleAuthors) ?></span>
                                                <?php if ($cmArticlePages !== ''): ?>
                                                    <span class="cm-journal-card__toc-pages">С. <?= cm_e($cmArticlePages) ?></span>
                                                <?php endif; ?>
                                            </p>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <section class="cm-partners-section" id="partners" aria-labelledby="cm-partners-title">
        <div class="cm-container">
            <header class="cm-section-head cm-section-head--tinted">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">Сотрудничество</p>
                    <h2 class="cm-section-head__title" id="cm-partners-title">Интерактивные проекты и издания-партнёры</h2>
                </div>
                <a
                    class="cm-section-head__link"
                    href="https://con-med.ru/magazines/"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Каталог на CON-MED.RU
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                    <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                </a>
            </header>

            <div class="cm-partners-section__grid">
                <div class="cm-partners-section__col" id="interactive">
                    <h3 class="cm-partners-section__col-title">Интерактивные проекты</h3>
                    <ul class="cm-partners-section__list">
                        <?php foreach ($cmProjects as $cmProject): ?>
                            <?php $cmProjectSlug = (string) ($cmProject['slug'] ?? ''); ?>
                            <li class="cm-partner-item" id="<?= cm_e($cmProjectSlug) ?>">
                                <h4 class="cm-partner-item__title">
                                    <a
                                        class="cm-partner-item__link"
                                        href="<?= cm_e(cm_safe_href((string) ($cmProject['url'] ?? ''))) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <?= cm_e((string) ($cmProject['title'] ?? '')) ?>
                                        <span class="cm-partner-item__arrow" aria-hidden="true">↗</span>
                                        <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                    </a>
                                </h4>
                                <p class="cm-partner-item__meta">
                                    <?php if (!empty($cmProject['issn'])): ?>
                                        <span class="cm-partner-item__issn">ISSN <?= cm_e((string) $cmProject['issn']) ?></span>
                                        <span class="cm-partner-item__sep" aria-hidden="true">·</span>
                                    <?php endif; ?>
                                    <?php if (!empty($cmProject['periodicity'])): ?>
                                        <span><?= cm_e((string) $cmProject['periodicity']) ?></span>
                                        <span class="cm-partner-item__sep" aria-hidden="true">·</span>
                                    <?php endif; ?>
                                    <span><?= cm_e((string) ($cmProject['type'] ?? '')) ?></span>
                                </p>
                                <p class="cm-partner-item__text"><?= cm_e((string) ($cmProject['description'] ?? '')) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="cm-partners-section__col" id="partner-journals">
                    <h3 class="cm-partners-section__col-title">Издания-партнёры</h3>
                    <ul class="cm-partners-section__list cm-partners-section__list--partners">
                        <?php foreach ($cmPartnerJournals as $cmPartner): ?>
                            <?php $cmPartnerSlug = (string) ($cmPartner['slug'] ?? ''); ?>
                            <li class="cm-partner-item" id="<?= cm_e($cmPartnerSlug) ?>">
                                <h4 class="cm-partner-item__title">
                                    <a
                                        class="cm-partner-item__link"
                                        href="<?= cm_e(cm_safe_href((string) ($cmPartner['url'] ?? ''))) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <?= cm_e((string) ($cmPartner['title'] ?? '')) ?>
                                        <span class="cm-partner-item__arrow" aria-hidden="true">↗</span>
                                        <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                    </a>
                                </h4>
                                <p class="cm-partner-item__meta">
                                    <span class="cm-partner-item__issn"><?= cm_e(cm_journal_issn_label($cmPartner)) ?></span>
                                </p>
                                <p class="cm-partner-item__topic"><?= cm_e((string) ($cmPartner['topic'] ?? '')) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="cm-spec-directory" id="specializations" aria-labelledby="cm-spec-title">
        <div class="cm-container">
            <header class="cm-section-head">
                <div class="cm-section-head__main">
                    <p class="cm-section-head__eyebrow">Рубрикатор</p>
                    <h2 class="cm-section-head__title" id="cm-spec-title">Специализации</h2>
                </div>
                <a class="cm-section-head__link" href="conferences.php">
                    Все вебинары
                    <span class="cm-section-head__arrow" aria-hidden="true">→</span>
                </a>
            </header>

            <p class="cm-spec-directory__note">
                <?= $cmSpecializationCount ?> <?= cm_e($cmSpecializationWord) ?>
                <span class="cm-spec-directory__note-sep" aria-hidden="true">·</span>
                <?= cm_e(cm_format_number($cmMaterialsTotal)) ?> <?= cm_e($cmMaterialsWord) ?>
                <span class="cm-spec-directory__note-sep" aria-hidden="true">·</span>
                выберите направление, чтобы открыть расписание вебинаров и конференций
            </p>

            <ul class="cm-spec-directory__list">
                <?php foreach ($cmSpecializations as $cmSpecialization): ?>
                    <?php
                    $cmSpecSlug = (string) ($cmSpecialization['slug'] ?? '');
                    $cmSpecName = (string) ($cmSpecialization['name'] ?? $cmSpecSlug);
                    $cmSpecMaterials = (int) ($cmSpecialization['materials'] ?? 0);
                    $cmSpecWord = cm_plural_ru($cmSpecMaterials, 'материал', 'материала', 'материалов');
                    ?>
                    <li class="cm-spec-directory__item" id="<?= cm_e($cmSpecSlug) ?>">
                        <a class="cm-spec-directory__link" href="conferences.php?specialization=<?= cm_e(rawurlencode($cmSpecSlug)) ?>">
                            <span class="cm-spec-directory__name"><?= cm_e($cmSpecName) ?></span>
                            <span class="cm-spec-directory__aside">
                                <span class="cm-spec-directory__count"><?= cm_e(cm_format_number($cmSpecMaterials)) ?> <span class="cm-spec-directory__unit"><?= cm_e($cmSpecWord) ?></span></span>
                                <span class="cm-spec-directory__arrow" aria-hidden="true">→</span>
                            </span>
                            <span class="cm-visually-hidden"> — вебинары и конференции по направлению</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
