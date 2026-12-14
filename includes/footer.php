<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Shared editorial footer: navigation columns, legal information, social links.
 *
 * Expected variables (set by the page or inherited from mock-data.php):
 *   $site   — site config
 *   $footer — footer config (defaults to $data['footer'])
 */

$cmSite = $site ?? [];
$cmFooter = $footer ?? ($data['footer'] ?? []);
$cmYear = date('Y');

$cmIsExternalLink = static function (string $href): bool {
    return str_starts_with($href, 'http://') || str_starts_with($href, 'https://');
};

$cmDoctorCount = (int) ($cmSite['doctor_count'] ?? 0);
$cmDoctorWord = cm_plural_ru($cmDoctorCount, 'врач', 'врача', 'врачей');
$cmContentEmail = (string) ($cmSite['emails']['content'] ?? 'content@con-med.ru');
$cmCopyrightSince = (int) ($cmSite['copyright_since'] ?? 0);
$cmCopyrightYears = $cmCopyrightSince > 0 && $cmCopyrightSince < (int) $cmYear
    ? $cmCopyrightSince . '–' . $cmYear
    : $cmYear;
?>
<footer class="cm-footer">
    <div class="cm-footer__top">
        <div class="cm-container">
            <div class="cm-footer__grid">
                <div class="cm-footer__brand">
                    <a class="cm-footer__logo" href="index.php" aria-label="<?= cm_e((string) ($cmSite['name'] ?? 'CON-MED.RU')) ?> — на главную">
                        CON-MED<span class="cm-footer__logo-accent">.RU</span>
                    </a>
                    <p class="cm-footer__tagline"><?= cm_e((string) ($cmSite['tagline'] ?? '')) ?></p>

                    <?php if ($cmDoctorCount > 0): ?>
                        <p class="cm-footer__counter">
                            С нами уже <strong><?= cm_e(cm_format_number($cmDoctorCount)) ?></strong>
                            <?= cm_e($cmDoctorWord) ?>
                        </p>
                    <?php endif; ?>

                    <p class="cm-footer__email">
                        <span class="cm-footer__email-label">Редакция</span>
                        <a class="cm-footer__email-link" href="mailto:<?= cm_e($cmContentEmail) ?>"><?= cm_e($cmContentEmail) ?></a>
                    </p>
                </div>

                <?php foreach (($cmFooter['columns'] ?? []) as $cmColumn): ?>
                    <?php $cmColumnTitle = (string) ($cmColumn['title'] ?? ''); ?>
                    <nav class="cm-footer__nav" aria-label="<?= cm_e('Навигация в подвале: ' . $cmColumnTitle) ?>">
                        <h2 class="cm-footer__nav-title"><?= cm_e($cmColumnTitle) ?></h2>
                        <ul class="cm-footer__nav-list">
                            <?php foreach (($cmColumn['links'] ?? []) as $cmLink): ?>
                                <?php
                                $cmHref = cm_safe_href((string) ($cmLink['href'] ?? '#'));
                                $cmIsExternal = $cmIsExternalLink($cmHref);
                                ?>
                                <li class="cm-footer__nav-item">
                                    <a
                                        class="cm-footer__nav-link"
                                        href="<?= cm_e($cmHref) ?>"
                                        <?= $cmIsExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                    ><?= cm_e((string) ($cmLink['label'] ?? '')) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($cmSite['disclaimer'])): ?>
                <p class="cm-footer__disclaimer"><?= cm_e((string) $cmSite['disclaimer']) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="cm-footer__legal">
        <div class="cm-container">
            <div class="cm-footer__legal-inner">
                <div class="cm-footer__legal-info">
                    <p class="cm-footer__copyright">
                        © <?= cm_e($cmCopyrightYears) ?> <?= cm_e((string) ($cmSite['name'] ?? 'CON-MED.RU')) ?>. Все права защищены.
                    </p>
                    <p class="cm-footer__legal-name"><?= cm_e((string) ($cmSite['legal_name_full'] ?? '')) ?></p>
                    <p class="cm-footer__requisites">
                        <?php if (!empty($cmSite['inn'])): ?>
                            <span>ИНН <?= cm_e((string) $cmSite['inn']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($cmSite['ogrn'])): ?>
                            <span aria-hidden="true"> · </span>
                            <span>ОГРН <?= cm_e((string) $cmSite['ogrn']) ?></span>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="cm-footer__socials">
                    <?php foreach (($cmFooter['socials'] ?? []) as $cmSocialGroup): ?>
                        <div class="cm-footer__social-group">
                            <h2 class="cm-footer__social-title"><?= cm_e((string) ($cmSocialGroup['title'] ?? '')) ?></h2>
                            <ul class="cm-footer__social-list">
                                <?php foreach (($cmSocialGroup['links'] ?? []) as $cmSocialLink): ?>
                                    <?php $cmSocialHref = cm_safe_href((string) ($cmSocialLink['href'] ?? '#')); ?>
                                    <li>
                                        <a
                                            class="cm-footer__social-link"
                                            href="<?= cm_e($cmSocialHref) ?>"
                                            <?= $cmIsExternalLink($cmSocialHref) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                        ><?= cm_e((string) ($cmSocialLink['label'] ?? '')) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/modals.php'; ?>
<?php require __DIR__ . '/audio-bar.php'; ?>

<?php
$cmNativeScriptFile = __DIR__ . '/../src/js/native/app.js';
$cmNativeScriptVersion = is_file($cmNativeScriptFile) ? (string) filemtime($cmNativeScriptFile) : '1';
?>
<script type="module" src="src/js/native/app.js?v=<?= cm_e($cmNativeScriptVersion) ?>"></script>
</body>
</html>
