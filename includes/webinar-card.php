<?php

declare(strict_types=1);

/**
 * Webinar / conference card partial (shared by the Home page and the
 * conferences archive).
 *
 * Required variables:
 *   $cmCardEvent              — event record from data/mock-data.php
 *   $cmCardSpecializationName — callable(string $slug): string
 *
 * Optional variables:
 *   $cmCardTagUrl    — callable(string $slug): string; renders tags as links
 *   $cmCardHref      — string; card link target (default: webinar-detail.php?id=…)
 *   $cmCardAuthMode  — 'login' | 'register'; optional legacy option that opens
 *                      the auth dialog instead of navigating (the href stays a
 *                      valid fallback target)
 *
 * The article carries data-cm-* attributes consumed by
 * src/js/native/conferences-filter.js (tab + specialization + НМО + search).
 */

if (!isset($cmCardEvent) || !is_array($cmCardEvent)) {
    return;
}

$cmCardSpecializationName = $cmCardSpecializationName ?? static fn (string $slug): string => $slug;
$cmCardTagUrl = $cmCardTagUrl ?? null;
$cmCardSlug = (string) preg_replace('/[^a-z0-9-]+/i', '-', (string) ($cmCardEvent['slug'] ?? $cmCardEvent['id'] ?? 'event'));
$cmCardTitleId = 'cm-event-' . $cmCardSlug;
$cmCardTitle = (string) ($cmCardEvent['title'] ?? '');
$cmCardStatus = (string) ($cmCardEvent['status'] ?? '');
$cmCardIsPast = $cmCardStatus === 'past';
$cmCardIsUpcoming = $cmCardStatus === 'upcoming';
$cmCardStartsAt = (string) ($cmCardEvent['starts_at'] ?? '');
$cmCardParts = cm_date_parts($cmCardStartsAt);
$cmCardDate = cm_format_date($cmCardStartsAt, 'long');
$cmCardAction = $cmCardIsPast ? 'Смотреть запись' : 'Регистрация';
$cmCardNmoPoints = (int) ($cmCardEvent['nmo_points'] ?? 0);
$cmCardDetailId = (int) ($cmCardEvent['detail_id'] ?? 0);
$cmCardDefaultHref = $cmCardDetailId > 0 ? 'webinar-detail.php?id=' . $cmCardDetailId : 'conferences.php';
$cmCardHref = isset($cmCardHref) && $cmCardHref !== '' ? (string) $cmCardHref : $cmCardDefaultHref;
$cmCardAuthMode = isset($cmCardAuthMode) && in_array($cmCardAuthMode, ['login', 'register'], true) ? (string) $cmCardAuthMode : '';
$cmCardSpecs = array_values(array_map('strval', (array) ($cmCardEvent['specializations'] ?? [])));
$cmCardSpeakerNames = [];

foreach ((array) ($cmCardEvent['speakers'] ?? []) as $cmCardSpeaker) {
    if (!empty($cmCardSpeaker['name'])) {
        $cmCardSpeakerNames[] = (string) $cmCardSpeaker['name'];
    }
}
?>
<article
    class="cm-webinar-card"
    aria-labelledby="<?= cm_e($cmCardTitleId) ?>"
    data-cm-event="<?= cm_e($cmCardSlug) ?>"
    data-cm-status="<?= cm_e($cmCardStatus) ?>"
    data-cm-type="<?= cm_e((string) ($cmCardEvent['type'] ?? 'webinar')) ?>"
    data-cm-title="<?= cm_e($cmCardTitle) ?>"
    data-cm-speakers="<?= cm_e(implode(', ', $cmCardSpeakerNames)) ?>"
    data-cm-specializations="<?= cm_e(implode(' ', $cmCardSpecs)) ?>"
    data-cm-nmo="<?= !empty($cmCardEvent['nmo']) ? '1' : '0' ?>"
>
    <div class="cm-webinar-card__top">
        <time class="cm-webinar-card__datetime" datetime="<?= cm_e($cmCardStartsAt) ?>">
            <span class="cm-webinar-card__date"><?= cm_e($cmCardDate) ?></span>
            <span class="cm-webinar-card__time"><?= cm_e($cmCardParts['time']) ?> МСК</span>
        </time>
        <?php if (!empty($cmCardEvent['nmo'])): ?>
            <span class="cm-badge cm-badge--nmo">НМО · <?= $cmCardNmoPoints ?> ЗЕТ</span>
        <?php endif; ?>
    </div>

    <h3 class="cm-webinar-card__title" id="<?= cm_e($cmCardTitleId) ?>">
        <a
            class="cm-webinar-card__link"
            href="<?= cm_e($cmCardHref) ?>"
            <?= $cmCardAuthMode !== '' ? 'data-cm-auth-open="' . cm_e($cmCardAuthMode) . '" aria-haspopup="dialog"' : '' ?>
        ><?= cm_e($cmCardTitle) ?></a>
    </h3>

    <p class="cm-webinar-card__lead"><?= cm_e(cm_excerpt((string) ($cmCardEvent['lead'] ?? ''), 132)) ?></p>

    <?php if ($cmCardSpecs !== []): ?>
        <ul class="cm-webinar-card__tags" aria-label="Специальности">
            <?php foreach ($cmCardSpecs as $cmCardSpecializationSlug): ?>
                <li class="cm-webinar-card__tag">
                    <?php if ($cmCardTagUrl !== null): ?>
                        <a
                            class="cm-webinar-card__tag-link"
                            href="<?= cm_e($cmCardTagUrl($cmCardSpecializationSlug)) ?>"
                            data-cm-spec-link="<?= cm_e($cmCardSpecializationSlug) ?>"
                        ><?= cm_e($cmCardSpecializationName($cmCardSpecializationSlug)) ?></a>
                    <?php else: ?>
                        <span class="cm-webinar-card__tag-link"><?= cm_e($cmCardSpecializationName($cmCardSpecializationSlug)) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="cm-webinar-card__footer">
        <span class="cm-webinar-card__format"><?= cm_e((string) ($cmCardEvent['format'] ?? '')) ?></span>
        <span class="cm-webinar-card__action">
            <?= cm_e($cmCardAction) ?>
            <span class="cm-webinar-card__arrow" aria-hidden="true">→</span>
        </span>
    </div>
</article>
