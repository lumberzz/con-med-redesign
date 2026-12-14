# CON-MED.RU — Academic Editorial Redesign

**Учебный/портфельный кейс:** редизайн медицинского портала для специалистов
здравоохранения CON-MED.RU в академической редакционной эстетике The Lancet.
Четыре полноценные страницы на PHP 8, SCSS и нативных ES-модулях: без фреймворков,
без jQuery, без переопределения Bootstrap.

> **EN — short summary.** A production-style frontend prototype of CON-MED.RU
> (Russian medical portal for healthcare professionals) built around a
> Lancet-inspired editorial design system. Four data-driven PHP pages, a
> token-based SCSS architecture with 36 strict-BEM (`cm-*`) blocks, isolated
> Bootstrap 5.3.3 grid/utilities (zero base-class overrides) and dependency-free
> native ES modules for the mobile drawer, auth dialog, tabs, URL-synced archive
> filters, sticky scroll-spy and validated contact form. Verified at 320–1920 px:
> W3C-valid, WCAG AA contrast, keyboard accessible, zero console warnings.

![Home page](docs/screenshots/home.png)

| Вебинары и конференции | MED-LIBRARY |
| --- | --- |
| ![Conferences](docs/screenshots/conferences.png) | ![Magazines](docs/screenshots/magazines.png) |

| О проекте | Мобильная версия (375 px) |
| --- | --- |
| ![About](docs/screenshots/about.png) | ![Mobile](docs/screenshots/home-mobile.png) |

## Содержание

- [Что реализовано](#что-реализовано)
- [Страницы и функциональность](#страницы-и-функциональность)
- [Архитектура](#архитектура)
- [Дизайн-система](#дизайн-система)
- [Доступность и UX](#доступность-и-ux)
- [Качество и проверки](#качество-и-проверки)
- [Структура проекта](#структура-проекта)
- [Локальный запуск](#локальный-запуск)
- [Данные и допущения](#данные-и-допущения)
- [Этапы работы](#этапы-работы)

## Что реализовано

- **4 страницы:** главная (`index.php`), архив видеоконференций (`conferences.php`),
  каталог MED-LIBRARY (`magazines.php`), «О проекте» (`about.php`).
- **Главная:** асимметричный hero с флагманской конференцией и ближайшими событиями,
  вкладки «Предстоящие / Прошедшие» с карточками, полоса из четырёх журналов
  с типографическими обложками `3:4`, двухколоночная редакционная лента новостей.
- **Архив событий:** 12 предстоящих и 12 прошедших событий, комбинированная фильтрация
  (статус + специализация + «Только с баллами НМО» + живой поиск по названию и спикеру),
  информативное пустое состояние с кнопкой сброса, полная синхронизация с URL
  (`?tab=`, `?specialization=`, `?type=`, `?nmo=1`, `?q=`).
- **MED-LIBRARY:** 7 собственных журналов с реальными ISSN (там, где они публично
  подтверждены), периодичностью, текущим выпуском и оглавлением из 3 статей с авторами;
  2 интерактивных проекта и 7 изданий-партнёров в двухколоночном списке; рубрикатор
  из 17 специальностей со счётчиками материалов и переходом в отфильтрованный архив.
- **О проекте:** липкое оглавление со scroll-spy, редакционная колонка с мерой строки
  `68ch`, разделы о миссии, правилах, соглашениях, персональных данных, реквизитах
  и обратной связи; форма с клиентской валидацией, состоянием успеха и номером обращения.
- **Сквозные элементы:** двухуровневая шапка с мега-меню MED-LIBRARY, мобильным
  drawer, поиском, модалка входа/регистрации специалиста, футер с реквизитами
  и социальными каналами. Все ссылки и якоря на всех страницах резолвятся.

## Страницы и функциональность

| Страница | Ключевые блоки | Интерактив (native ES) |
| --- | --- | --- |
| `index.php` | `.cm-hero`, `.cm-webinars-section`, `.cm-journals-strip`, `.cm-news-section`, `.cm-journal-tile` | ARIA-вкладки (`tabs.js`), модалка входа (`auth-modal.js`) |
| `conferences.php` | `.cm-page-head`, `.cm-filter-bar`, `.cm-webinar-grid--wide`, `.cm-empty-state` | Фильтры и URL-состояние (`conferences-filter.js`), модалка регистрации/входа |
| `magazines.php` | `.cm-library-stats`, `.cm-journals-catalog`, `.cm-journal-card`, `.cm-partners-section`, `.cm-spec-directory` | Модалка «Читать выпуск» (переиспользует `auth-modal.js`) |
| `about.php` | `.cm-about`, `.cm-about-nav`, `.cm-about-section`, `.cm-about-facts`, `.cm-about-list`, `.cm-about-requisites`, `.cm-contact-form` | Sticky scroll-spy (`about-nav.js`), валидация формы (`contact-form.js`) |
| Шапка/футер | `.cm-header`, `.cm-nav`, `.cm-mega`, `.cm-search`, `.cm-auth-modal`, `.cm-footer` | Drawer с focus trap, мега-меню, поиск, модалка входа (`header.js`, `auth-modal.js`) |

## Архитектура

```text
PHP 8 (шаблоны, partials, data-driven циклы)
  └─ data/mock-data.php        единый источник данных: события, журналы, проекты, новости, специализации, навигация
  └─ includes/functions.php    хелперы: экранирование, даты, плюрализация, подписи ISSN
  └─ includes/head.php|header.php|footer.php|modals.php|webinar-card.php

SCSS (Sass 1.109, без фреймворков)
  └─ _variables.scss           дизайн-токены: цвет, шрифт, ритм 4px, линии 1px, радиусы, тени, брейкпоинты
  └─ _mixins.scss              cm-up/cm-down, cm-container, cm-serif, cm-meta, cm-truncate, cm-focus-ring
  └─ _base.scss                типографика элементов, .cm-container, skip-link, visually-hidden, reduced-motion
  └─ blocks/_cm-*.scss         36 партиалов — один BEM-блок на файл (.cm-блок__элемент--модификатор)
  └─ main.scss                 точка входа → assets/css/main.css (минифицирован, без source map)

Bootstrap 5.3.3 — только изолированные bootstrap-grid.min.css и bootstrap-utilities.min.css
  └─ подключаются с CDN + SRI; Reboot и компоненты (.btn, .card, .navbar, .modal, .form-control…) не загружаются;
     в разметке нет ни одного bootstrap-класса, в CSS нет ни одного переопределения базовых классов.

JavaScript — только нативные ES-модули (src/js/native/, 8 файлов, 0 зависимостей)
  └─ app.js                    единая точка входа
  └─ header.js                 off-canvas меню, мега-меню, панель поиска
  └─ auth-modal.js             вход/регистрация/восстановление, focus trap, scroll lock
  └─ tabs.js                   ARIA-вкладки: roving tabindex, ←/→/Home/End
  └─ conferences-filter.js     комбинированные фильтры + синхронизация с URL
  └─ about-nav.js              scroll-spy липкого оглавления (aria-current="location")
  └─ contact-form.js           валидация формы, счётчик символов, состояние успеха
  └─ utils.js                  focus trap, visibility, reference-counted scroll lock
  src/js/jquery/               зарезервировано под сторонние плагины; сейчас пусто (.gitkeep)
```

**Принципы, которые выдержаны на всех страницах:**

- **Строгий BEM `cm-*`.** Все классы начинаются с `cm-`, один блок — один SCSS-партиал;
  модификаторы — `--modifier`, элементы — `__element`. Селекторы не привязаны к тегам
  Bootstrap и не переопределяют его классы. Автоматическая проверка: `0` не-`cm-` классов в разметке.
- **Изолированный Bootstrap.** Подключены только grid и utilities (CDN, SRI-хеши). Компоненты
  и Reboot не загружаются, поэтому Bootstrap-оверрайды невозможны в принципе.
- **Прогрессивное улучшение.** Вкладки и фильтры рендерятся на сервере; JS только
  переключает `hidden`/атрибуты. Форма имеет нативные `required`, `type="email"`, `minlength`
  как fallback без JS.
- **Единый источник данных.** Контент, меню, футер, подписи и ссылки — из `data/mock-data.php`;
  даты событий генерируются относительно текущего дня, чтобы демо не «устаревало».
- **Переиспользуемые компоненты.** `includes/webinar-card.php` используется и на главной,
  и в архиве (с опциональными ссылками-тегами, режимом открытия модалки и data-атрибутами
  для фильтрации).

## Дизайн-система

- **Типографика:** PT Serif — редакционные заголовки; Source Sans 3 — интерфейс и основной
  текст (кириллица, вес 300–700). Шкала 12 / 14 / 15 / 16 / 18 / 24 / 30 / 40+ px.
- **Цвет:** чернильный `#000`, вторичный текст `#333`, приглушённый `#727272`, бумага `#fff`,
  тонированные полосы `#f5f5f5`, фирменный crimson `#e30d40` (hover `#b60a33`), функциональный
  зелёный НМО `#0f6b5c`, ссылки `#00549e`, линии `#e4e4e4` / `#bdbdbd`, 7 цветов обложек журналов.
- **Сетка и ритм:** контейнер 1232 px, ритм 4 px, тонкие линии 1 px, радиусы 2/5 px,
  «рабочая» мера строки `68ch` для редакционных страниц.
- **Редакционные приёмы:** eyebrow с короткой crimson-линейкой, serif-заголовки, хайрлайны
  вместо теней, нумерованные списки `01–05`, типографические обложки `3:4` без растровых
  изображений, крупные счётчики-факты.
- Полный отчёт по токенам и измерениям — в [`docs/design-tokens.md`](docs/design-tokens.md).

## Доступность и UX

- **Семантика и ориентиры:** `lang="ru"`, один `<h1>` на страницу, корректная иерархия
  заголовков без пропусков, `<header>`, `<nav>`, `<main id="cm-main">`, `<footer>`,
  skip-link «Перейти к основному содержанию».
- **Клавиатура:** видимый `:focus-visible`-ринг (2 px, `#00549e`, offset 2 px) на всех
  интерактивных элементах; вкладки — roving tabindex + `←/→/Home/End`; фокус-ловушки
  в мобильном drawer и модалке входа; закрытие по `Escape` и клику по фону с возвратом фокуса.
- **Модальные окна и скролл:** `role="dialog" aria-modal="true"`, `aria-labelledby/aria-describedby`;
  reference-counted блокировка прокрутки (если открыть меню, а из него модалку — скролл
  разблокируется только после закрытия обоих слоёв).
- **Фильтры архива:** `<form role="search">`, связанные подписи, `role="tablist"`/`tab`/`tabpanel`,
  живой регион `role="status"` («Найдено N событий»), информативное пустое состояние
  с кнопкой сброса и корректным переносом фокуса. Поиск нормализует регистр и `ё/е`.
- **Форма обратной связи:** ошибки выводятся под полями, поля получают `aria-invalid` и
  `aria-describedby`, сводка — `role="alert"`, фокус переводится на первое невалидное поле;
  после успеха фокус — на заголовок панели подтверждения; кнопка «Отправить ещё одно обращение»
  сбрасывает форму и возвращает фокус.
- **Контраст WCAG AA:** проверен для всех текстовых элементов четырёх страниц — `0` провалов
  (включая тонированные полосы, обложки, ошибки формы и панель успеха). Декоративные
  разделители-точки помечены `aria-hidden`.
- **Тач-цели:** все интерактивные элементы на ширине 320 px — не меньше 24 px по короткой стороне.
- **Анимации:** уважается `prefers-reduced-motion` — плавный скролл и переходы отключаются.

## Качество и проверки

Финальный сквозной аудит (Phase 8) на локальном сервере PHP 8.3:

| Проверка | Результат |
| --- | --- |
| W3C HTML Validator (`validator.w3.org/nu`) для 4 страниц | 200 OK, **0 сообщений** на каждой |
| `php -l` (11 PHP-файлов) | 0 синтаксических ошибок |
| Консоль браузера (52 загрузки страниц: 4 страницы × 13 ширин) | **0 ошибок, 0 предупреждений, 0 исключений** |
| Горизонтальное переполнение, ширины 320–1920 px | 0 px на всех страницах и ширинах |
| Внутренние ссылки и якоря | 54 локальных URL — 200; 0 битых фрагментов; `href="#"` — 0 |
| Внешние ссылки | 35 уникальных URL — все 200 |
| Контраст WCAG AA (4 страницы) | 0 провалов |
| Тач-цели на 320 px | 0 элементов меньше 24 px |
| Классы и Bootstrap | 0 не-`cm-` классов; 0 Bootstrap-оверрайдов; 0 инлайн-стилей и обработчиков |
| Доступные имена ссылок/кнопок и подписи полей | 0 нарушений |
| Сломанные сценарии (проверено в headless Chrome) | вкладки, фильтры+URL, модалки, фокус-ловушки, форма — OK |

Дополнительно проверены сценарии: 10 комбинаций фильтров архива (сверены с независимым
пересчётом по data-атрибутам), прямые ссылки с параметрами, клики по тегам специализаций
(с главной и внутри архива), пустое состояние и сброс, переключение вкладок клавиатурой,
валидация формы (пустая, частично заполненная, пробелы в имени, успех, повторный ввод).

## Структура проекта

```text
index.php                  Главная: hero, вебинары, журналы, новости
conferences.php            Архив событий: фильтры, вкладки, сетка карточек, пустое состояние
magazines.php              MED-LIBRARY: журналы, проекты, партнёры, рубрикатор специализаций
about.php                  О проекте: оглавление, правила, соглашения, ПД, реквизиты, форма связи
includes/
  head.php                 <head>: meta, Open Graph, шрифты, Bootstrap grid/utilities, main.css
  header.php               Двухуровневая шапка, мега-меню, поиск, мобильный drawer
  footer.php               Редакционный футер, реквизиты, соцканалы, подключение app.js
  modals.php               Модалка входа / регистрации / восстановления пароля
  functions.php            Хелперы шаблонов (экранирование, даты, плюрализация, ISSN)
  webinar-card.php         Переиспользуемая карточка события (.cm-webinar-card)
data/
  mock-data.php            События, журналы, проекты, новости, специализации, навигация, футер
docs/
  design-tokens.md         Отчёт по токенам и шрифтам (Phase 2)
  screenshots/             Скриншоты страниц для README (1440 px и 375 px)
portfolio-case/            Материалы для резюме и подготовки к интервью
                          01-resume-highlights.md, 02-implemented-functionality.md,
                          03-before-after-comparison.md, 04-interview-qa.md
                          (документация; в продакшн-деплой не входит)
src/scss/
  _variables.scss          Токены
  _mixins.scss             Миксины
  _base.scss               Базовая типографика и глобальные cm-блоки
  blocks/                  36 BEM-партиалов (.cm-*)
  main.scss                Точка входа
src/js/native/             8 нативных ES-модулей (см. «Архитектура»)
src/js/jquery/             Зарезервировано под legacy-плагины (пусто)
assets/css/main.css        Скомпилированный CSS (минифицирован, без source map)
assets/icons/favicon.svg   Фавикон
```

## Локальный запуск

**Требования:** PHP 8.1+ (проверено на PHP 8.3 NTS), Node.js 18+ и npm (нужны только для
пересборки стилей; готовый CSS уже лежит в `assets/css/main.css`).

```bash
# 1. (опционально) пересобрать CSS
npm install
npm run buildcss        # sass src/scss/main.scss → assets/css/main.css (compressed, no source map)
npm run watchcss        # режим наблюдения при разработке

# 2. запустить встроенный сервер PHP из корня проекта
php -S localhost:8000
# или: npm run serve
```

Откройте <http://localhost:8000/index.php>. Другие страницы:
`/conferences.php`, `/magazines.php`, `/about.php`.

> На Windows, если PowerShell блокирует `npm.ps1`, используйте `npm.cmd run buildcss`.
> База данных и backend не требуются: прототип полностью статичен.

## Данные и допущения

- **Демо-режим.** Вход/регистрация и отправка формы обратной связи не обращаются к серверу:
  модалка показывает статус демо-режима, форма — панель успеха с пометкой о прототипе.
- **Реальные сущности.** Названия событий, журналов, партнёров, проектов и новостей взяты
  из публичных разделов CON-MED.RU; реквизиты (полное наименование, ИНН 7705551514,
  ОГРН 1147746078050, почта редакции) — с официальной страницы «О сайте».
- **ISSN.** Проверены по Crossref/OpenAlex и сайтам изданий: 2713-2552 / 2782-5671,
  2713-0177 / 2713-0185, 2782-4071, 0375-9660 / 2308-1430, 2078-1008 / 2687-1483,
  1993-5234, 2409-2231 / 2410-1893. Для изданий без публично подтверждённого ISSN в интерфейсе
  выводится «ISSN уточняется» — номер не выдумывается; для газеты «Беседы о здоровье» указано
  реальное свидетельство СМИ ПИ №ФС77-83374.
- **Оглавления выпусков** собраны из открытых публикаций соответствующих номеров; отдельные
  страницы/авторы являются демонстрационными и подлежат замене при CMS-интеграции.
- **Внешние ссылки** (сайты изданий, правила, соглашения, PDF политики, раздел «Помощь»,
  соцсети) открываются в новой вкладке с `rel="noopener noreferrer"` и скрытой подсказкой
  «откроется в новой вкладке» для скринридеров.
- **Figma MCP** не использовался: токены сняты с архивных страниц The Lancet в headless Chrome
  (живой сайт закрыт Cloudflare), детали — в `docs/design-tokens.md`.

## Этапы работы

| Этап | Содержание | Статус |
| --- | --- | --- |
| 1 | Каркас проекта, SCSS-пайплайн, mock-данные, общие partials | ✅ |
| 2 | Дизайн-токены по референсу The Lancet | ✅ |
| 3 | Глобальная оболочка: шапка, мега-меню, поиск, модалка, футер | ✅ |
| 4 | Главная страница: hero, вкладки вебинаров, журналы, новости | ✅ |
| 5 | Архив событий: фильтры, URL-состояние, пустое состояние | ✅ |
| 6 | MED-LIBRARY: журналы, проекты, партнёры, рубрикатор | ✅ |
| 7 | «О проекте»: оглавление, правовые разделы, форма обратной связи | ✅ |
| 8 | Финальный сквозной QA, скриншоты, портфельный README | ✅ |

---

### English summary

CON-MED.RU Academic Editorial Redesign is a four-page frontend prototype built with
PHP 8 templates and a single mock-data source, a token-driven SCSS system with 36 strict
`cm-*` BEM blocks, and isolated Bootstrap 5.3.3 grid/utilities loaded from CDN (no
components, no overrides, no Bootstrap JS, no jQuery). All interactivity is implemented
as dependency-free native ES modules: off-canvas navigation, mega menu, auth dialog with
focus trap and reference-counted scroll lock, accessible tabs, URL-synchronised archive
filters with Russian-aware search, sticky table-of-contents scroll-spy, and a validated
contact form with an accessible success state. The result is W3C-valid, passes WCAG AA
contrast checks, shows zero console warnings/errors and no horizontal overflow from 320
to 1920 px. Run locally with `php -S localhost:8000` (rebuild CSS with `npm run buildcss`).
