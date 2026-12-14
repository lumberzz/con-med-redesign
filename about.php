<?php

declare(strict_types=1);

/**
 * About the project, editorial rules, legal information and contact form (Phase 7).
 *
 * Layout: two-column academic reading page.
 *   • .cm-about__aside   — sticky table of contents (.cm-about-nav) at ≥ 992px
 *   • .cm-about__content — editorial column capped at $cm-reading-measure (68ch)
 *
 * Sections (anchor ids close every footer/menu link):
 *   #overview   — mission, audience and key directions
 *   #rules      — terms of use, access for healthcare professionals
 *   #agreements — copyright and content placement agreement
 *   #privacy    — personal data processing policy
 *   #requisites — legal details of ООО «ММА «МедиаМедика»
 *   #contacts   — support/editorial contacts and the native-JS contact form
 */

$data = require __DIR__ . '/data/mock-data.php';

$site = $data['site'];
$navigation = $data['navigation'];
$footer = $data['footer'];
$currentPage = 'about';

require_once __DIR__ . '/includes/functions.php';

$cmStats = [];
foreach ((array) ($data['stats'] ?? []) as $cmStat) {
    $cmStats[(string) ($cmStat['key'] ?? '')] = $cmStat;
}

$cmDoctorCount = (int) ($site['doctor_count'] ?? 0);
$cmDoctorWord = cm_plural_ru($cmDoctorCount, 'специалист', 'специалиста', 'специалистов');
$cmSpecializationCount = count((array) ($data['specializations'] ?? []));
$cmSpecializationWord = cm_plural_ru($cmSpecializationCount, 'направление', 'направления', 'направлений');
$cmCopyrightSince = (int) ($site['copyright_since'] ?? 2014);
$cmSupportEmail = (string) ($site['emails']['support'] ?? 'id@con-med.ru');
$cmContentEmail = (string) ($site['emails']['content'] ?? 'content@con-med.ru');

$cmFacts = [
    [
        'value' => cm_format_number($cmDoctorCount),
        'label' => 'Специалистов здравоохранения',
    ],
    [
        'value' => cm_format_number((int) ($cmStats['events']['value'] ?? 1240)),
        'label' => 'Вебинаров и лекций ежегодно',
    ],
    [
        'value' => (string) (int) ($cmStats['journals']['value'] ?? count((array) $data['journals'])),
        'label' => 'Журналов и изданий',
    ],
    [
        'value' => (string) $cmSpecializationCount,
        'label' => 'Медицинских направлений',
    ],
];

$cmContactTopics = [
    'support' => 'Вопрос в службу поддержки',
    'editorial' => 'Обращение в редакцию',
    'partnership' => 'Сотрудничество и партнёрство',
    'placement' => 'Размещение материалов и рекламы',
    'feedback' => 'Предложение по работе портала',
];

$pageTitle = 'О проекте';
$pageDescription = 'О проекте CON-MED.RU: миссия портала, правила пользования, соглашения, политика обработки персональных данных, реквизиты ООО «ММА «МедиаМедика» и обратная связь.';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<main id="cm-main">
    <header class="cm-page-head">
        <div class="cm-container">
            <p class="cm-page-head__eyebrow">О проекте</p>
            <h1 class="cm-page-head__title">О проекте CON-MED.RU</h1>
            <p class="cm-page-head__lead">
                CON-MED.RU — профессиональный информационный ресурс для специалистов в области
                здравоохранения. Мы объединяем образовательные видеоконференции с баллами НМО,
                рецензируемые научные журналы и справочные материалы для ежедневной практики.
            </p>
            <p class="cm-page-head__meta">
                <span>С нами уже <?= cm_e(cm_format_number($cmDoctorCount)) ?> <?= cm_e($cmDoctorWord) ?></span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span>С <?= $cmCopyrightSince ?> года</span>
                <span class="cm-page-head__sep" aria-hidden="true">·</span>
                <span><?= $cmSpecializationCount ?> <?= cm_e($cmSpecializationWord) ?></span>
            </p>
        </div>
    </header>

    <div class="cm-about">
        <div class="cm-container cm-about__layout">
            <aside class="cm-about__aside">
                <nav class="cm-about-nav" aria-label="Содержание страницы «О проекте»" data-cm-about-nav>
                    <p class="cm-about-nav__title">На этой странице</p>
                    <ol class="cm-about-nav__list">
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#overview" aria-current="location">О ресурсе</a>
                        </li>
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#rules">Правила</a>
                        </li>
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#agreements">Соглашения</a>
                        </li>
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#privacy">Персональные данные</a>
                        </li>
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#requisites">Реквизиты</a>
                        </li>
                        <li class="cm-about-nav__item">
                            <a class="cm-about-nav__link" href="#contacts">Обратная связь</a>
                        </li>
                    </ol>
                    <div class="cm-about-nav__support">
                        <p class="cm-about-nav__support-label">Служба поддержки</p>
                        <a class="cm-about-nav__support-link" href="mailto:<?= cm_e($cmSupportEmail) ?>"><?= cm_e($cmSupportEmail) ?></a>
                    </div>
                </nav>
            </aside>

            <div class="cm-about__content">
                <section class="cm-about-section" id="overview" aria-labelledby="cm-about-overview-title">
                    <p class="cm-about-section__eyebrow">01 · Миссия</p>
                    <h2 class="cm-about-section__title" id="cm-about-overview-title">Профессиональная информация для тех, кто лечит</h2>
                    <p class="cm-about-section__lead">
                        Наша миссия — делать доказательную медицинскую информацию доступной,
                        структурированной и удобной в ежедневной работе врача, провизора
                        и организатора здравоохранения.
                    </p>
                    <p class="cm-about-section__text">
                        На портале собраны архивы специализированных тематических журналов, записи
                        видеоконференций, каталог лекарственных препаратов и современного медицинского
                        оборудования российского и зарубежного производства, а также актуальные вакансии
                        ведущих компаний.
                    </p>
                    <p class="cm-about-section__text">
                        Доступ к профессиональным материалам открыт только для специалистов
                        здравоохранения: регистрация подтверждает статус пользователя и открывает
                        персональную ленту, избранное и полные тексты публикаций.
                    </p>

                    <dl class="cm-about-facts" aria-label="Портал в цифрах">
                        <?php foreach ($cmFacts as $cmFact): ?>
                            <div class="cm-about-facts__item">
                                <dt class="cm-about-facts__label"><?= cm_e($cmFact['label']) ?></dt>
                                <dd class="cm-about-facts__value"><?= cm_e($cmFact['value']) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>

                    <h3 class="cm-about-section__subtitle">Ключевые направления</h3>
                    <ol class="cm-about-pillars">
                        <li class="cm-about-pillars__item">
                            <span class="cm-about-pillars__index" aria-hidden="true">01</span>
                            <div class="cm-about-pillars__body">
                                <h4 class="cm-about-pillars__title">Образовательные видеоконференции НМО</h4>
                                <p class="cm-about-pillars__text">
                                    Вебинары, лектории и научно-практические конференции с баллами
                                    непрерывного медицинского образования, записи прошедших трансляций
                                    и расписание событий.
                                </p>
                                <a class="cm-about-pillars__link" href="conferences.php">
                                    Расписание и архив
                                    <span class="cm-about-pillars__arrow" aria-hidden="true">→</span>
                                </a>
                            </div>
                        </li>
                        <li class="cm-about-pillars__item">
                            <span class="cm-about-pillars__index" aria-hidden="true">02</span>
                            <div class="cm-about-pillars__body">
                                <h4 class="cm-about-pillars__title">Рецензируемые научные журналы</h4>
                                <p class="cm-about-pillars__text">
                                    Собственные и партнёрские издания MED-LIBRARY, интерактивные проекты
                                    Digital Doctor и «Дневник гинеколога», оглавления свежих выпусков
                                    и рубрикатор медицинских специальностей.
                                </p>
                                <a class="cm-about-pillars__link" href="magazines.php">
                                    Каталог MED-LIBRARY
                                    <span class="cm-about-pillars__arrow" aria-hidden="true">→</span>
                                </a>
                            </div>
                        </li>
                        <li class="cm-about-pillars__item">
                            <span class="cm-about-pillars__index" aria-hidden="true">03</span>
                            <div class="cm-about-pillars__body">
                                <h4 class="cm-about-pillars__title">Справочник препаратов и оборудования</h4>
                                <p class="cm-about-pillars__text">
                                    Каталог лекарственных препаратов и современного медицинского
                                    оборудования, новости отрасли и вакансии ведущих компаний.
                                </p>
                                <a class="cm-about-pillars__link" href="https://con-med.ru/" target="_blank" rel="noopener noreferrer">
                                    Справочник на CON-MED.RU
                                    <span class="cm-about-pillars__arrow" aria-hidden="true">↗</span>
                                    <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                </a>
                            </div>
                        </li>
                    </ol>
                </section>

                <section class="cm-about-section" id="rules" aria-labelledby="cm-about-rules-title">
                    <p class="cm-about-section__eyebrow">02 · Правила</p>
                    <h2 class="cm-about-section__title" id="cm-about-rules-title">Правила пользования ресурсом</h2>
                    <p class="cm-about-section__lead">
                        Правила определяют условия использования портала, права и обязанности
                        пользователей и администрации. Регистрируясь на ресурсе, пользователь
                        подтверждает согласие с ними в полном объёме.
                    </p>

                    <ol class="cm-about-list">
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">01</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Доступ для специалистов здравоохранения</h3>
                                <p class="cm-about-list__text">
                                    Материалы портала, включая рекламные, предназначены для врачей,
                                    провизоров, организаторов здравоохранения, преподавателей и студентов
                                    медицинских вузов. Для доступа к профессиональным разделам необходима
                                    регистрация.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">02</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Подтверждение статуса</h3>
                                <p class="cm-about-list__text">
                                    Создавая учётную запись, пользователь подтверждает, что является
                                    профессионалом в области здравоохранения, и принимает правила
                                    пользования ресурсом.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">03</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Безопасность учётной записи</h3>
                                <p class="cm-about-list__text">
                                    Пользователь самостоятельно обеспечивает сохранность логина и пароля,
                                    не передаёт данные доступа третьим лицам и поддерживает регистрационные
                                    сведения в актуальном состоянии.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">04</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Использование материалов</h3>
                                <p class="cm-about-list__text">
                                    Публикации носят образовательный и информационный характер,
                                    не являются медицинской рекомендацией и не заменяют очную
                                    консультацию специалиста.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">05</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Модерация и изменения</h3>
                                <p class="cm-about-list__text">
                                    Администрация вправе изменять правила, ограничивать доступ и удалять
                                    материалы, нарушающие законодательство Российской Федерации или права
                                    третьих лиц.
                                </p>
                            </div>
                        </li>
                    </ol>

                    <p class="cm-about-section__link-row">
                        <a class="cm-about-section__link" href="https://con-med.ru/rules/" target="_blank" rel="noopener noreferrer">
                            Полная редакция правил на CON-MED.RU
                            <span class="cm-about-section__link-arrow" aria-hidden="true">↗</span>
                            <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                        </a>
                    </p>
                </section>

                <section class="cm-about-section" id="agreements" aria-labelledby="cm-about-agreements-title">
                    <p class="cm-about-section__eyebrow">03 · Соглашения</p>
                    <h2 class="cm-about-section__title" id="cm-about-agreements-title">Соглашения и авторские права</h2>
                    <p class="cm-about-section__lead">
                        Раздел регулирует отношения между администрацией портала, компаниями,
                        размещающими материалы, и пользователями ресурса.
                    </p>

                    <ol class="cm-about-list">
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">01</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Авторские права</h3>
                                <p class="cm-about-list__text">
                                    На портале уважается и защищается авторское право и связанные с ним
                                    личные неимущественные права. Использование материалов без согласия
                                    автора допускается только в случаях, установленных законодательством
                                    Российской Федерации.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">02</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Размещение материалов</h3>
                                <p class="cm-about-list__text">
                                    Компании размещают текстовую информацию, видеоматериалы, сведения
                                    о продуктах и вакансиях в соответствии с соглашением и самостоятельно
                                    отвечают за содержание и законность публикуемых сведений.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">03</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Права пользователей</h3>
                                <p class="cm-about-list__text">
                                    Пользователь вправе в любой момент потребовать скрыть от других
                                    пользователей предоставленные им данные и удалить собственную
                                    учётную запись.
                                </p>
                            </div>
                        </li>
                    </ol>

                    <p class="cm-about-section__link-row">
                        <a class="cm-about-section__link" href="https://con-med.ru/agreements/" target="_blank" rel="noopener noreferrer">
                            Текст соглашения на CON-MED.RU
                            <span class="cm-about-section__link-arrow" aria-hidden="true">↗</span>
                            <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                        </a>
                    </p>
                </section>

                <section class="cm-about-section" id="privacy" aria-labelledby="cm-about-privacy-title">
                    <p class="cm-about-section__eyebrow">04 · Персональные данные</p>
                    <h2 class="cm-about-section__title" id="cm-about-privacy-title">Политика обработки персональных данных</h2>
                    <p class="cm-about-section__lead">
                        Мы обрабатываем персональные данные в объёме, необходимом для работы личного
                        кабинета, доступа к материалам и обратной связи, в соответствии с Федеральным
                        законом № 152-ФЗ «О персональных данных».
                    </p>

                    <ol class="cm-about-list">
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">01</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Какие данные обрабатываются</h3>
                                <p class="cm-about-list__text">
                                    Фамилия, имя, отчество, адрес электронной почты, специальность
                                    и место работы, указанные при регистрации и в обращениях, а также
                                    обезличенные технические данные о посещении сайта.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">02</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Цели обработки</h3>
                                <p class="cm-about-list__text">
                                    Регистрация и авторизация, доступ к профессиональным материалам,
                                    формирование персональной ленты, ответы на обращения, аналитика
                                    и улучшение работы сервиса.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">03</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Правовые основания</h3>
                                <p class="cm-about-list__text">
                                    Согласие субъекта персональных данных, исполнение соглашения
                                    с пользователем и требования законодательства Российской Федерации.
                                </p>
                            </div>
                        </li>
                        <li class="cm-about-list__item">
                            <span class="cm-about-list__index" aria-hidden="true">04</span>
                            <div class="cm-about-list__body">
                                <h3 class="cm-about-list__title">Права пользователя</h3>
                                <p class="cm-about-list__text">
                                    Получить сведения об обработке данных, потребовать их уточнения,
                                    блокирования или удаления, а также отозвать согласие, направив запрос
                                    на <a class="cm-about-list__link" href="mailto:<?= cm_e($cmSupportEmail) ?>"><?= cm_e($cmSupportEmail) ?></a>.
                                </p>
                            </div>
                        </li>
                    </ol>

                    <p class="cm-about-section__link-row">
                        <a class="cm-about-section__link" href="https://con-med.ru/upload/pd.pdf" target="_blank" rel="noopener noreferrer">
                            Полная версия политики (PDF)
                            <span class="cm-about-section__link-arrow" aria-hidden="true">↗</span>
                            <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                        </a>
                    </p>
                </section>

                <section class="cm-about-section" id="requisites" aria-labelledby="cm-about-requisites-title">
                    <p class="cm-about-section__eyebrow">05 · Реквизиты</p>
                    <h2 class="cm-about-section__title" id="cm-about-requisites-title">Реквизиты организации</h2>
                    <p class="cm-about-section__lead">
                        Портал CON-MED.RU принадлежит и управляется издательством «ММА «МедиаМедика».
                    </p>

                    <dl class="cm-about-requisites">
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">Полное наименование</dt>
                            <dd class="cm-about-requisites__value"><?= cm_e((string) ($site['legal_name_full'] ?? '')) ?></dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">Сокращённое наименование</dt>
                            <dd class="cm-about-requisites__value"><?= cm_e((string) ($site['legal_name'] ?? '')) ?></dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">ИНН</dt>
                            <dd class="cm-about-requisites__value cm-about-requisites__value--numeric"><?= cm_e((string) ($site['inn'] ?? '')) ?></dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">ОГРН</dt>
                            <dd class="cm-about-requisites__value cm-about-requisites__value--numeric"><?= cm_e((string) ($site['ogrn'] ?? '')) ?></dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">Редакция</dt>
                            <dd class="cm-about-requisites__value">
                                <a class="cm-about-requisites__link" href="mailto:<?= cm_e($cmContentEmail) ?>"><?= cm_e($cmContentEmail) ?></a>
                            </dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">Служба поддержки</dt>
                            <dd class="cm-about-requisites__value">
                                <a class="cm-about-requisites__link" href="mailto:<?= cm_e($cmSupportEmail) ?>"><?= cm_e($cmSupportEmail) ?></a>
                            </dd>
                        </div>
                        <div class="cm-about-requisites__row">
                            <dt class="cm-about-requisites__label">Год начала работы портала</dt>
                            <dd class="cm-about-requisites__value cm-about-requisites__value--numeric"><?= $cmCopyrightSince ?></dd>
                        </div>
                    </dl>

                    <p class="cm-about-section__note">
                        Учредительные документы и полные реквизиты предоставляются по запросу
                        в редакцию.
                    </p>
                </section>

                <section class="cm-about-section" id="contacts" aria-labelledby="cm-about-contacts-title">
                    <p class="cm-about-section__eyebrow">06 · Контакты</p>
                    <h2 class="cm-about-section__title" id="cm-about-contacts-title">Обратная связь</h2>
                    <p class="cm-about-section__lead">
                        Напишите в службу поддержки или редакцию — мы отвечаем в течение
                        1–2 рабочих дней.
                    </p>

                    <ul class="cm-about-contacts">
                        <li class="cm-about-contacts__item">
                            <p class="cm-about-contacts__label">Служба поддержки</p>
                            <p class="cm-about-contacts__value">
                                <a class="cm-about-contacts__link" href="mailto:<?= cm_e($cmSupportEmail) ?>"><?= cm_e($cmSupportEmail) ?></a>
                            </p>
                            <p class="cm-about-contacts__note">Доступ к аккаунту, работа портала, технические вопросы.</p>
                        </li>
                        <li class="cm-about-contacts__item">
                            <p class="cm-about-contacts__label">Редакция</p>
                            <p class="cm-about-contacts__value">
                                <a class="cm-about-contacts__link" href="mailto:<?= cm_e($cmContentEmail) ?>"><?= cm_e($cmContentEmail) ?></a>
                            </p>
                            <p class="cm-about-contacts__note">Публикации, авторские материалы, сотрудничество и реклама.</p>
                        </li>
                        <li class="cm-about-contacts__item">
                            <p class="cm-about-contacts__label">Раздел «Помощь»</p>
                            <p class="cm-about-contacts__value">
                                <a class="cm-about-contacts__link" href="https://con-med.ru/help/" target="_blank" rel="noopener noreferrer">
                                    con-med.ru/help
                                    <span class="cm-about-contacts__arrow" aria-hidden="true">↗</span>
                                    <span class="cm-visually-hidden"> (откроется в новой вкладке)</span>
                                </a>
                            </p>
                            <p class="cm-about-contacts__note">Ответы на частые вопросы о регистрации, поиске и доступе к материалам.</p>
                        </li>
                    </ul>

                    <div class="cm-contact-form" data-cm-contact-block>
                        <form
                            class="cm-contact-form__form"
                            action="#"
                            method="post"
                            aria-labelledby="cm-contact-form-title"
                            data-cm-contact-form
                        >
                            <div class="cm-contact-form__head">
                                <h3 class="cm-contact-form__title" id="cm-contact-form-title">Форма обращения</h3>
                                <p class="cm-contact-form__note">
                                    Поля, отмеченные <span class="cm-contact-form__required" aria-hidden="true">*</span>,
                                    обязательны для заполнения.
                                </p>
                            </div>

                            <p class="cm-contact-form__summary" data-cm-contact-summary role="alert" hidden></p>

                            <div class="cm-contact-form__field">
                                <label class="cm-contact-form__label" for="cm-contact-topic">
                                    Тема обращения <span class="cm-contact-form__required" aria-hidden="true">*</span>
                                </label>
                                <div class="cm-contact-form__select-wrap">
                                    <select
                                        class="cm-contact-form__select"
                                        id="cm-contact-topic"
                                        name="topic"
                                        required
                                        aria-describedby="cm-contact-topic-error"
                                        data-cm-contact-field
                                    >
                                        <option value="" selected disabled>Выберите тему обращения</option>
                                        <?php foreach ($cmContactTopics as $cmTopicValue => $cmTopicLabel): ?>
                                            <option value="<?= cm_e((string) $cmTopicValue) ?>"><?= cm_e($cmTopicLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <svg class="cm-contact-form__select-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                                        <path d="M3.5 6l4.5 4.5L12.5 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </div>
                                <p class="cm-contact-form__error" id="cm-contact-topic-error" data-cm-contact-error="topic" hidden></p>
                            </div>

                            <div class="cm-contact-form__row">
                                <div class="cm-contact-form__field">
                                    <label class="cm-contact-form__label" for="cm-contact-name">
                                        Фамилия, имя, отчество <span class="cm-contact-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        class="cm-contact-form__input"
                                        id="cm-contact-name"
                                        name="name"
                                        type="text"
                                        autocomplete="name"
                                        placeholder="Иванова Анна Сергеевна"
                                        required
                                        minlength="2"
                                        maxlength="100"
                                        aria-describedby="cm-contact-name-error"
                                        data-cm-contact-field
                                    >
                                    <p class="cm-contact-form__error" id="cm-contact-name-error" data-cm-contact-error="name" hidden></p>
                                </div>

                                <div class="cm-contact-form__field">
                                    <label class="cm-contact-form__label" for="cm-contact-specialty">
                                        Специальность или должность <span class="cm-contact-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        class="cm-contact-form__input"
                                        id="cm-contact-specialty"
                                        name="specialty"
                                        type="text"
                                        autocomplete="organization-title"
                                        placeholder="Кардиолог, провизор…"
                                        list="cm-contact-specialties"
                                        required
                                        minlength="2"
                                        maxlength="150"
                                        aria-describedby="cm-contact-specialty-error"
                                        data-cm-contact-field
                                    >
                                    <p class="cm-contact-form__error" id="cm-contact-specialty-error" data-cm-contact-error="specialty" hidden></p>
                                </div>
                            </div>

                            <div class="cm-contact-form__field">
                                <label class="cm-contact-form__label" for="cm-contact-email">
                                    E-mail для ответа <span class="cm-contact-form__required" aria-hidden="true">*</span>
                                </label>
                                <input
                                    class="cm-contact-form__input"
                                    id="cm-contact-email"
                                    name="email"
                                    type="email"
                                    autocomplete="email"
                                    inputmode="email"
                                    placeholder="name@example.ru"
                                    required
                                    maxlength="254"
                                    aria-describedby="cm-contact-email-error"
                                    data-cm-contact-field
                                >
                                <p class="cm-contact-form__error" id="cm-contact-email-error" data-cm-contact-error="email" hidden></p>
                            </div>

                            <div class="cm-contact-form__field">
                                <div class="cm-contact-form__label-row">
                                    <label class="cm-contact-form__label" for="cm-contact-message">
                                        Текст обращения <span class="cm-contact-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <span class="cm-contact-form__counter" data-cm-contact-counter aria-hidden="true">0 / 1200</span>
                                </div>
                                <textarea
                                    class="cm-contact-form__textarea"
                                    id="cm-contact-message"
                                    name="message"
                                    rows="6"
                                    minlength="20"
                                    maxlength="1200"
                                    placeholder="Опишите вопрос, укажите журнал, выпуск или событие, если это важно…"
                                    required
                                    aria-describedby="cm-contact-message-error"
                                    data-cm-contact-field
                                ></textarea>
                                <p class="cm-contact-form__error" id="cm-contact-message-error" data-cm-contact-error="message" hidden></p>
                            </div>

                            <div class="cm-contact-form__consent">
                                <label class="cm-contact-form__check" for="cm-contact-consent">
                                    <input
                                        class="cm-contact-form__checkbox"
                                        id="cm-contact-consent"
                                        name="consent"
                                        type="checkbox"
                                        required
                                        aria-describedby="cm-contact-consent-error"
                                        data-cm-contact-field
                                    >
                                    <span class="cm-contact-form__check-text">
                                        Я согласен(на) на обработку персональных данных в соответствии
                                        с <a class="cm-contact-form__check-link" href="#privacy">политикой обработки персональных данных</a>.
                                    </span>
                                </label>
                                <p class="cm-contact-form__error" id="cm-contact-consent-error" data-cm-contact-error="consent" hidden></p>
                            </div>

                            <div class="cm-contact-form__actions">
                                <button class="cm-contact-form__submit" type="submit">
                                    Отправить обращение
                                    <span class="cm-contact-form__submit-arrow" aria-hidden="true">→</span>
                                </button>
                            </div>

                            <datalist id="cm-contact-specialties">
                                <?php foreach ((array) ($data['specializations'] ?? []) as $cmSpecialization): ?>
                                    <option value="<?= cm_e((string) ($cmSpecialization['name'] ?? '')) ?>"></option>
                                <?php endforeach; ?>
                                <option value="Провизор / фармацевт"></option>
                                <option value="Организатор здравоохранения"></option>
                                <option value="Преподаватель медицинского вуза"></option>
                                <option value="Студент / ординатор"></option>
                            </datalist>
                        </form>

                        <div class="cm-contact-form__success" id="cm-contact-success" data-cm-contact-success hidden>
                            <span class="cm-contact-form__success-icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 22 22" fill="none" focusable="false">
                                    <path d="M5 11.5l4 4 8-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </span>
                            <h3 class="cm-contact-form__success-title" id="cm-contact-success-title" data-cm-contact-success-title tabindex="-1">Обращение отправлено</h3>
                            <p class="cm-contact-form__success-text">
                                Спасибо! Мы получили ваше обращение по теме
                                «<span data-cm-contact-success-topic></span>» и ответим на
                                <strong data-cm-contact-success-email></strong> в течение 1–2 рабочих дней.
                            </p>
                            <p class="cm-contact-form__success-ref">
                                Номер обращения: <strong data-cm-contact-success-ref></strong>
                            </p>
                            <button class="cm-contact-form__again" type="button" data-cm-contact-again>
                                Отправить ещё одно обращение
                            </button>
                            <p class="cm-contact-form__success-note">
                                Демонстрационный режим прототипа: обращение не отправляется на сервер.
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
