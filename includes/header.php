<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Global site header.
 *
 * Expected variables (set by the page before including this file):
 *   $site        — site config from data/mock-data.php
 *   $navigation  — navigation config (defaults to $data['navigation'])
 *   $currentPage — page key used for the active state
 */

$cmSite = $site ?? [];
$cmNavigation = $navigation ?? ($data['navigation'] ?? []);
$cmCurrentPage = $currentPage ?? '';

$cmPrimaryNav = $cmNavigation['primary'] ?? [];
$cmMegaNav = $cmNavigation['mega'] ?? [];

$cmDoctorCount = (int) ($cmSite['doctor_count'] ?? 0);
$cmDoctorWord = cm_plural_ru($cmDoctorCount, 'врач', 'врача', 'врачей');
$cmContentEmail = (string) ($cmSite['emails']['content'] ?? 'content@con-med.ru');

$cmActiveNavKey = match ($cmCurrentPage) {
    'magazines' => 'library',
    'conferences', 'webinar-detail' => 'webinars',
    'podcasts' => 'podcasts',
    'about' => 'about',
    default => '',
};
?>
<header class="cm-header" data-cm-header>
    <div class="cm-header__utility">
        <div class="cm-container cm-header__utility-inner">
            <?php if ($cmDoctorCount > 0): ?>
                <p class="cm-header__counter">
                    <span class="cm-header__counter-prefix">С нами уже</span>
                    <strong><?= cm_e(cm_format_number($cmDoctorCount)) ?></strong>
                    <span><?= cm_e($cmDoctorWord) ?></span>
                </p>
            <?php endif; ?>

            <div class="cm-header__auth">
                <div class="cm-header__guest" data-cm-auth-guest>
                    <button class="cm-header__auth-link" type="button" data-cm-auth-open="login">Войти</button>
                    <span class="cm-header__auth-divider" aria-hidden="true"></span>
                    <button class="cm-header__auth-link cm-header__auth-link--accent" type="button" data-cm-auth-open="register">
                        <span class="cm-header__auth-full">Зарегистрироваться</span>
                        <span class="cm-header__auth-short">Регистрация</span>
                    </button>
                </div>

                <div class="cm-header__profile" data-cm-auth-user hidden>
                    <a class="cm-header__profile-link" href="account.php">
                        <span class="cm-header__profile-label-full">Личный кабинет</span>
                        <span class="cm-header__profile-label-short">Кабинет</span>
                        <span class="cm-header__profile-sep" aria-hidden="true">·</span>
                        <span class="cm-header__profile-name" data-cm-user-short>Смирнов А.В.</span>
                    </a>
                    <span class="cm-header__auth-divider" aria-hidden="true"></span>
                    <button class="cm-header__auth-link" type="button" data-cm-logout>Выйти</button>
                </div>
            </div>
        </div>
    </div>

    <div class="cm-header__main">
        <div class="cm-container cm-header__inner">
            <a class="cm-logo" href="index.php" aria-label="<?= cm_e((string) ($cmSite['name'] ?? 'CON-MED.RU')) ?> — на главную">
                <span class="cm-logo__name">CON-MED<span class="cm-logo__accent">.RU</span></span>
                <span class="cm-logo__tagline">Медицинский портал</span>
            </a>

            <nav class="cm-nav" aria-label="Основная навигация">
                <div class="cm-nav__drawer" id="cm-nav-drawer" data-cm-nav-drawer>
                    <div class="cm-nav__drawer-head">
                        <span class="cm-nav__drawer-title">Меню</span>
                        <button class="cm-nav__close" type="button" data-cm-nav-close aria-label="Закрыть меню">
                            <svg class="cm-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                                <path d="M4 4l12 12M16 4L4 16" stroke="currentColor" stroke-width="1.5"></path>
                            </svg>
                        </button>
                    </div>

                    <ul class="cm-nav__list">
                        <?php foreach ($cmPrimaryNav as $cmItem): ?>
                            <?php
                            $cmItemKey = (string) ($cmItem['key'] ?? '');
                            $cmItemType = (string) ($cmItem['type'] ?? 'link');
                            $cmItemLabel = (string) ($cmItem['label'] ?? '');
                            $cmItemHref = cm_safe_href((string) ($cmItem['href'] ?? '#'));
                            $cmIsActive = $cmActiveNavKey !== '' && $cmActiveNavKey === $cmItemKey;
                            ?>
                            <?php if ($cmItemType === 'mega' && $cmMegaNav !== []): ?>
                                <li class="cm-nav__item cm-nav__item--mega">
                                    <button
                                        class="cm-nav__link cm-nav__link--mega<?= $cmIsActive ? ' cm-nav__link--active' : '' ?>"
                                        type="button"
                                        aria-expanded="false"
                                        aria-controls="cm-mega-library"
                                        data-cm-mega-toggle
                                    >
                                        <span><?= cm_e($cmItemLabel) ?></span>
                                        <svg class="cm-nav__chevron" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false">
                                            <path d="M2.5 4.5L6 8l3.5-3.5" stroke="currentColor" stroke-width="1.5"></path>
                                        </svg>
                                    </button>

                                    <div class="cm-mega" id="cm-mega-library" data-cm-mega-panel hidden>
                                        <div class="cm-container">
                                            <div class="cm-mega__grid">
                                                <?php foreach ($cmMegaNav as $cmMegaGroup): ?>
                                                    <div class="cm-mega__group">
                                                        <p class="cm-mega__title"><?= cm_e((string) ($cmMegaGroup['title'] ?? '')) ?></p>
                                                        <ul class="cm-mega__list">
                                                            <?php foreach (($cmMegaGroup['links'] ?? []) as $cmMegaLink): ?>
                                                                <li>
                                                                    <a class="cm-mega__link" href="<?= cm_e(cm_safe_href((string) ($cmMegaLink['href'] ?? '#'))) ?>">
                                                                        <?= cm_e((string) ($cmMegaLink['label'] ?? '')) ?>
                                                                    </a>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php else: ?>
                                <li class="cm-nav__item">
                                    <a
                                        class="cm-nav__link<?= $cmIsActive ? ' cm-nav__link--active' : '' ?>"
                                        href="<?= cm_e($cmItemHref) ?>"
                                        <?= $cmIsActive ? 'aria-current="page"' : '' ?>
                                    ><?= cm_e($cmItemLabel) ?></a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>

                    <div class="cm-nav__footer">
                        <p class="cm-nav__footer-label" data-cm-auth-label>Доступ для специалистов</p>
                        <div class="cm-nav__footer-actions" data-cm-auth-guest>
                            <button class="cm-nav__footer-button" type="button" data-cm-auth-open="login">Войти</button>
                            <button class="cm-nav__footer-button cm-nav__footer-button--accent" type="button" data-cm-auth-open="register">Регистрация</button>
                        </div>
                        <div class="cm-nav__footer-user" data-cm-auth-user hidden>
                            <a class="cm-nav__footer-profile" href="account.php">
                                Личный кабинет · <span data-cm-user-short>Смирнов А.В.</span>
                            </a>
                            <button class="cm-nav__footer-button" type="button" data-cm-logout>Выйти</button>
                        </div>
                        <a class="cm-nav__email" href="mailto:<?= cm_e($cmContentEmail) ?>"><?= cm_e($cmContentEmail) ?></a>
                    </div>
                </div>

                <div class="cm-nav__scrim" data-cm-nav-scrim data-cm-nav-close hidden></div>
            </nav>

            <div class="cm-header__tools">
                <form class="cm-search cm-search--header" role="search" action="conferences.php" method="get">
                    <label class="cm-visually-hidden" for="cm-search-input">Поиск по сайту</label>
                    <input
                        class="cm-search__input"
                        id="cm-search-input"
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Поиск по сайту"
                        autocomplete="off"
                    >
                    <button class="cm-search__submit" type="submit" aria-label="Найти">
                        <svg class="cm-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                            <circle cx="7.5" cy="7.5" r="5" stroke="currentColor" stroke-width="1.5"></circle>
                            <path d="M11.2 11.2L16 16" stroke="currentColor" stroke-width="1.5"></path>
                        </svg>
                    </button>
                </form>

                <button
                    class="cm-header__tool cm-header__search-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="cm-search-panel"
                    aria-label="Открыть поиск"
                    data-cm-search-toggle
                >
                    <svg class="cm-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                        <circle cx="8.5" cy="8.5" r="5.75" stroke="currentColor" stroke-width="1.5"></circle>
                        <path d="M12.8 12.8L18 18" stroke="currentColor" stroke-width="1.5"></path>
                    </svg>
                </button>

                <button
                    class="cm-header__tool cm-header__menu-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="cm-nav-drawer"
                    aria-label="Открыть меню"
                    data-cm-nav-toggle
                >
                    <span class="cm-header__burger" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </button>
            </div>
        </div>

        <div class="cm-search-panel" id="cm-search-panel" data-cm-search-panel hidden>
            <div class="cm-container">
                <form class="cm-search cm-search--panel" role="search" action="conferences.php" method="get">
                    <label class="cm-visually-hidden" for="cm-search-panel-input">Поиск по сайту</label>
                    <input
                        class="cm-search__input"
                        id="cm-search-panel-input"
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Поиск по вебинарам, журналам и специальностям"
                        autocomplete="off"
                    >
                    <button class="cm-search__submit cm-search__submit--text" type="submit">Найти</button>
                </form>
            </div>
        </div>
    </div>
</header>
