# Project Implementation Plan CON-MED.RU Academic Redesign

## 1. Project Overview & Goal
The objective of this project is to build a responsive, production-ready frontend prototype for CON-MED.RU (a Russian medical portal for healthcare professionals), adapting its existing functional structure and content into a strict, high-density academic editorial design inspired by The Lancet.

 Target Brand & Content CON-MED.RU (Russian language UI and medical content webinars, NMO conferences, medical journals, doctor authorization).
 Visual Reference The Lancet (editorial grid, serifsans-serif font pairing, thin `1px` borders, restrained academic color palette, zero visual clutterads).
 Important Constraint Do NOT copy The Lancet's branding, logos, or English text. Transfer only layout patterns, visual hierarchy, typography scales, and spacing systems.

---

## 2. Tech Stack & Strict Architectural Rules

### Core Stack
 Markup & Templating HTML5 + PHP 8+ (modular partials via `include``require`, dynamic rendering via PHP `foreach` loops over mock data arrays).
 Styling SCSS compiled to CSS + Bootstrap 5.3.3.
 JavaScript Strict separation between Native JS (ES6+) and jQuery.
 Viewport Range Fully responsive from `320px` to `1920px` (Mobile-first approach).

### Non-Negotiable Coding Standards
1. Bootstrap 5.3.3 Usage Use Bootstrap ONLY for its grid system (`.container`, `.row`, `.col-`) and spacingflex utilities (`d-flex`, `mb-3`, `gap-2`, etc.).
2. Strict BEM Methodology Every custom component MUST follow BEM naming with a `cm-` namespace (e.g., `.cm-header`, `.cm-header__nav-list`, `.cm-webinar-card__badge--nmo`).
3. ZERO Bootstrap Overrides NEVER override Bootstrap base classes (`.btn`, `.card`, `.navbar`, `.nav`, `.modal`, `.form-control`) in custom SCSS. Always create standalone BEM blocks (e.g., `.cm-btn`, `.cm-card`).
4. JS Separation
    `srcjsnative` All DOM manipulation, tab switching, live search, and specialization filtering MUST be written in pure, dependency-free ES6+ JavaScript.
    `srcjsjquery` Isolated jQuery scripts ONLY for third-party plugins or legacy integrations (e.g., input masks, carousels) if needed.
5. Figma MCP Protocol Fetch Figma nodes strictly by explicit `node-id` provided per phase. Never dump the entire Figma file into context at once.

---

## 3. Directory Structure

```text

├── index.php                  # Home Page (Ref Lancet Home + Con-Med Home)
├── conferences.php            # Webinars & Video Conferences (Ref Lancet Multimedia + Con-Med Conferences)
├── magazines.php              # Medical Journals  Med-Library (Ref Lancet Journal Home + Con-Med Magazines)
├── about.php                  # About Project & Legal Info (Ref Lancet About Us + Con-Med About)
├── includes
│   ├── head.php               # head, meta tags, Google Fonts, Bootstrap 5.3.3 CSS, compiled main.css
│   ├── header.php             # Two-tier academic header, mega-menu, doctor login modal trigger
│   ├── footer.php             # Strict editorial footer, legal info, JS script bundles
│   └── modals.php             # Doctor AuthRegistration modal (Только для специалистов здравоохранения)
├── data
│   └── mock-data.php          # Structured PHP arrays (webinars, journals, specializations, news)
├── src
│   ├── scss
│   │   ├── _variables.scss    # Design tokens extracted via Figma MCP
│   │   ├── _mixins.scss       # Breakpoints (320px–1920px) & typography mixins
│   │   ├── _base.scss         # Reset, custom container max-width (1440px), global typography
│   │   ├── blocks            # One SCSS file per BEM block (e.g., _cm-header.scss, _cm-card.scss)
│   │   └── main.scss          # Main SCSS entry point
│   └── js
│       ├── native            # app.js (filters, tabs, search, mobile drawer)
│       └── jquery            # plugins.js (isolated jQuery wrappers)
└── assets
    ├── css                   # Compiled CSS output
    ├── images                # Placeholders, journal covers, webinar thumbnails
    └── icons                 # Inline SVG sprites or clean icons
```

---

## 4. Phased Execution Plan

Execute this plan sequentially. Complete and verify one phase before moving to the next.

### Phase 1 Project Scaffolding & Environment Setup
 Task Create the directory structure above and configure `package.json` with `sass` compilation scripts (`npm run buildcss` and `npm run watchcss`).
 Task Create `includeshead.php`, `includesfooter.php`, and `datamock-data.php` populated with realistic Russian medical data from CON-MED.RU (upcomingpast webinars, NMO tags, medical specializations like Cardiology, Neurology, Endocrinology, and journals like Клинический разбор в общей медицине).
 Acceptance Criteria PHP pages render locally without errors; SCSS compiles cleanly into `assetscssmain.css`.

### Phase 2 Design Token Extraction via Figma MCP
 Input Figma `node-id`s for The Lancet reference frames.
 Task Inspect typography, color palette, border styles, and spacing in the reference frames via Figma MCP.
 Task Generate `srcscss_variables.scss` and `srcscss_mixins.scss`
   Define primarysecondary colors (deep academic navyslate, burgundycrimson accent, neutral off-white backgrounds, `1px solid` border colors).
   Define font families Academic Serif (e.g., Merriweather or PT Serif with Cyrillic support) for articlewebinar titles, and clean Sans-Serif (e.g., Inter or PT Sans with Cyrillic support) for UI, metadata, and navigation.
   Configure responsive breakpoints covering `320px` up to `1920px` (`max-width 1440px` for `.cm-container`).
 Acceptance Criteria `_variables.scss` contains clean, semantic SCSS variables with zero hardcoded magic numbers in block files.

### Phase 3 Global Shell (`header.php`, `footer.php`, `modals.php`)
 Input Figma `node-id`s for Header & Footer (Lancet structure + Con-Med navigation items).
 Task Build `includesheader.php` using strict BEM (`.cm-header`)
   Top utility bar Counter badge (С нами уже 445 529 врачей), Doctor Login  Register triggers.
   Main navigation bar Logo, clean dropdownmega-menu for MED-LIBRARY (Journals, Interactive Projects, Specializations, Partner Editions), ВЕБИНАРЫ, КОНФЕРЕНЦИИ НМО, ЛЕКТОРИИ, О ПРОЕКТЕ, and expandable search bar.
   Responsive off-canvas mobile menu for viewports ` 992px`.
 Task Build `includesmodals.php` (`.cm-auth-modal`) featuring the healthcare professional disclaimer checkbox (Информация предназначена только для профессионалов в области здравоохранения).
 Task Build `includesfooter.php` (`.cm-footer`) with editorial links, social links (Doctors  Pharmacists), and copyright.
 Acceptance Criteria Header and footer adapt smoothly from `320px` to `1920px`; zero Bootstrap base classes overridden.

### Phase 4 Page 1 — Home Page (`index.php`)
 Input Figma `node-id`s for Lancet Home & Con-Med Home.
 Task Implement the Home Page layout
   Academic Hero Section (`.cm-hero`) Asymmetric editorial grid featuring 1 flagship upcoming conferencewebinar on the left and 3–4 highlighted upcoming events on the right separated by `1px` rules.
   Upcoming & Past Webinars Grid (`.cm-webinar-grid`) Clean cards (`.cm-webinar-card`) displaying datetime, NMO accreditation badge, title (Serif), and specialization tags.
   Company & Medical News Feed (`.cm-news-list`) Compact editorial list layout without intrusive ad banners.
 Acceptance Criteria All data rendered dynamically from `datamock-data.php`.

### Phase 5 Page 2 — Video Conferences (`conferences.php`)
 Input Figma `node-id`s for Lancet Multimedia & Con-Med Conferences.
 Task Implement the Conferences & Webinars archive page
   Interactive tab switcher Предстоящие (Upcoming) vs. Прошедшие (Past Archive).
   Filter bar (`.cm-filter-bar`) Filter by Medical Specialization (Кардиология, Неврология, Терапия, Педиатрия, etc.), NMO status, and live keyword search.
   Implement client-side filtering and tab switching in `srcjsnativeconferences-filter.js`.
 Acceptance Criteria Filtering and search work instantaneously without page reload; responsive grid from 1 column (`320px`) to 3–4 columns (`1920px`).

### Phase 6 Page 3 — Medical Journals (`magazines.php`)
 Input Figma `node-id`s for Lancet Journal Home & Con-Med Magazines.
 Task Implement the Journals & Specializations catalog
   Featured Journals Grid (`.cm-journal-card`) High-contrast academic journal covers (Клинический разбор в общей медицине, FOCUS Эндокринология, etc.) with issue metadata and Читать выпуск actions.
   Specializations Directory (`.cm-spec-grid`) Clean typographic index of medical fields with articleissue counters.
 Acceptance Criteria Consistent aspect ratios for journal covers; strict BEM structure.

### Phase 7 Page 4 — About Project (`about.php`)
 Input Figma `node-id`s for Lancet About Us & Con-Med About.
 Task Implement the editorial About page
   Two-column academic reading layout (sticky sidebar navigation on desktop + main editorial column).
   Key platform metrics highlight block, mission statement, official company requisites (ООО «ММА «МедиаМедика», ИНН, ОГРН), and a clean feedbacksupport form (`.cm-contact-form`) with Native JS validation.
 Acceptance Criteria Optimal reading measure (`65ch–75ch`) on wide screens (`1440px–1920px`); clean mobile stacking.

### Phase 8 QA, Accessibility & Responsive Polish
 Task Audit all 4 pages across key breakpoints `320px`, `375px`, `768px`, `1024px`, `1440px`, and `1920px`.
