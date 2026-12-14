# Отчёт по аудиту безопасности CON-MED.RU

**Дата аудита:** 15.12.2026  
**Объект:** локальная кодовая база CON-MED.RU (PHP 8+, без БД и фреймворков; HTML5/SCSS/Bootstrap 5.3.3 CDN/Native ES6+) и задеплоенный стенд `https://masterskaya-dereva-77.ru`  
**Методика:** статический анализ кода (PHP/JS/SCSS/конфигурация сборки), неинтрузивные HTTP `GET`/`HEAD`-запросы к публичным и служебным путям, анализ ответных заголовков и TLS-рукопожатия. Нагрузочные атаки, брутфорс и эксплуатация уязвимостей не проводились.

---

## 1. Executive Summary

### Общая оценка

- **Качество кода приложения — высокое (≈ 8/10).** В коде нет ни одной классической XSS-уязвимости: PHP вообще не читает пользовательский ввод (`$_GET`, `$_POST`, `$_SERVER` и т. п. не используются), весь вывод из `data/mock-data.php` проходит через `cm_e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`), а клиентский JS не использует опасные DOM-стоки (`innerHTML`, `document.write` и др.) — только `textContent` и свойства элементов. SRI-хеши Bootstrap 5.3.3 совпадают с актуальными файлами CDN, у всех `target="_blank"` есть `rel="noopener noreferrer"`, секретов в репозитории нет.
- **Эксплуатационная конфигурация — критически не подтверждена.** Указанный стенд `https://masterskaya-dereva-77.ru` **обслуживает совершенно другой сайт** («Мастерская дерева», статический лендинг мебельной мастерской: `styles.css`, `script.js`, `FurnitureStore` JSON-LD). Ни одна точка входа CON-MED.RU (`/index.php`, `/conferences.php`, `/magazines.php`, `/about.php`) на этом хосте не открывается — все возвращают `404`. Проверить реальные HTTP-заголовки и доступность путей именно CON-MED.RU на стенде невозможно; заголовки ниже сняты с фактически отвечающего хоста.
- **HTTP-заголовки безопасности фактически отсутствуют.** На стенде есть только `Strict-Transport-Security: max-age=31536000`; нет `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`. `Server: nginx` без версии, `X-Powered-By` отсутствует, листинг каталогов выключен (`/assets/` → `403`), TLS 1.3 и валидный сертификат Let's Encrypt.
- **Формы:** базовая гигиена (`autocomplete`, `type="password"`, `new-password`/`current-password`, `minlength`, `maxlength` у текста обращения, `POST`) соблюдена, но не хватает `maxlength` у полей входа/регистрации/контактов, JS-валидация не проверяет верхнюю границу длины сообщения, а при будущем подключении API потребуется CSRF-защита.

### Сводка по уровням критичности

| Уровень | Кол-во | Кратко |
|---|---:|---|
| **Critical** | 1 | Стенд не соответствует аудируемому приложению (обслуживается другой сайт) |
| **High** | 0 | — |
| **Medium** | 3 | Нет CSP; нет защиты от clickjacking; риск раскрытия служебных файлов/исходников при деплое из корня |
| **Low** | 7 | Нет `nosniff`, `Referrer-Policy`, `Permissions-Policy`; неполный HSTS; нет `maxlength` в формах; JS не проверяет максимум длины; нет CSRF-контракта для будущего API |
| **Info** | 3 | Google Fonts без SRI (ограничение технологии); `Math.random()` для номера обращения; нет валидации схемы URL из данных |
| **Итого** | **14** | Критических уязвимостей в коде приложения не найдено |

> **Важно про оценку Critical.** C-01 — это инфраструктурно-деплойментная находка, а не уязвимость PHP-кода. Она имеет критический приоритет, потому что делает невозможной проверку продакшн-поверхности CON-MED.RU и указывает на ошибку конфигурации vhost/деплоя (либо на то, что домен относится к другому проекту).

---

## 2. Детальный разбор находок

### C-01 — Critical — Стенд обслуживает другой сайт; CON-MED.RU не развёрнут по указанному URL

- **Категория (OWASP Top 10):** A05:2021 Security Misconfiguration; A08:2021 Software and Data Integrity Failures (деплой/целостность стенда). CWE-1188 / CWE-16.
- **Где:** `https://masterskaya-dereva-77.ru/` (HTTP-ответы, а не строка кода).
- **Фактические наблюдения:**

| Запрос | Статус | Content-Type | Размер | Комментарий |
|---|---:|---|---:|---|
| `GET /` | 200 | `text/html` | 47025 | HTML другого сайта: `<title>Мастерская дерева…</title>`, `styles.css`, `script.js`, JSON-LD `FurnitureStore`, `hello@masterskaya-dereva-77.ru` |
| `GET /index.php` | 404 | `text/html` | 5290 | Кастомная 404-страница «Мастерской дерева» |
| `GET /conferences.php` | 404 | `text/html` | 5290 | — |
| `GET /magazines.php` | 404 | `text/html` | 5290 | — |
| `GET /about.php` | 404 | `text/html` | 5290 | — |
| `GET /robots.txt`, `/sitemap.xml` | 200 | `text/plain`, `text/xml` | 78 / 468 | Указывают только на `masterskaya-dereva-77.ru` и `/privacy.html` |
| `GET /script.js`, `/styles.css`, `/privacy.html` | 200 | JS/CSS/HTML | 4574 / 29226 / 15174 | Ресурсы «Мастерской дерева» |

- **Механика риска:** аудируемый код и заявленный стенд — разные системы. Если CON-MED.RU должен был находиться на этом домене, то пользователи получают чужой контент, а все HTTP-меры защиты (CSP, HSTS с `includeSubDomains`, запреты на служебные пути, настройки PHP-FPM) к нему не применяются. Любые выводы о заголовках хоста нельзя переносить на CON-MED.RU без повторной проверки. Дополнительно это создаёт риск фишинга/подмены бренда, если домен использовался в документации или рекламе CON-MED.RU.
- **Исправление (проверка и восстановление корректного vhost):**

```bash
# 1. Проверить, какой vhost и root реально обслуживают домен
sudo nginx -T | grep -nE 'server_name|root|index' | grep -B2 -A2 masterskaya-dereva-77
dig +short masterskaya-dereva-77.ru
curl -sS https://masterskaya-dereva-77.ru/ | grep -oP '(?<=<title>).*?(?=</title>)'

# 2. Убедиться, что в каталоге лежит именно CON-MED.RU
ls -la /var/www/conmed/public   # ожидаются index.php, conferences.php, magazines.php, about.php

# 3. После исправления vhost / деплоя
sudo nginx -t && sudo systemctl reload nginx
for p in / /conferences.php /magazines.php /about.php; do
  curl -sS -o /dev/null -w "$p -> %{http_code}\n" "https://masterskaya-dereva-77.ru$p"
done
```

Ожидаемый результат: `200` на всех четырёх страницах и заголовок `<title>` вида «… — CON-MED.RU». Если домен `masterskaya-dereva-77.ru` намеренно занят другим проектом, для CON-MED.RU нужен отдельный домен/`server_name` и повторный HTTP-аудит уже на нём.

---

### M-01 — Medium — Отсутствует Content-Security-Policy (CSP)

- **Категория:** A05:2021 Security Misconfiguration (CWE-693, CWE-1021 в части фрейминга).
- **Где:** ответные заголовки `https://masterskaya-dereva-77.ru/` и `/about.php` — заголовок `Content-Security-Policy` отсутствует. В репозитории конфигурация Nginx не хранится.
- **Механика риска:** без CSP браузер не ограничивает источники скриптов, стилей, шрифтов и фреймов. Если в будущем появится XSS (например, при подключении API или выводе пользовательских данных), CSP не остановит выполнение внедрённого скрипта и эксфильтрацию данных. Кроме того, без CSP компрометация CDN (`cdn.jsdelivr.net`) или Google Fonts даёт атакующему возможность подгрузить произвольный CSS/скрипт. Сейчас приложение не имеет inline-скриптов и inline-стилей, поэтому строгий CSP внедряется без `unsafe-inline`.
- **Исправление (Nginx + готовая политика под CON-MED.RU):**

```nginx
# /etc/nginx/snippets/conmed-security-headers.conf
add_header Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; upgrade-insecure-requests" always;
```

```nginx
# В server { ... } для CON-MED.RU
include /etc/nginx/snippets/conmed-security-headers.conf;
```

Политика разрешает только: собственные скрипты (`src/js/native/*.js`), Bootstrap CSS с `cdn.jsdelivr.net`, Google Fonts CSS и файлы шрифтов, собственные изображения и `data:`. `frame-ancestors 'none'` запрещает встраивание сайта в iframe, `object-src 'none'` и `base-uri 'none'` закрывают классические векторы. При появлении новых внешних источников их нужно добавлять точечно, без `'unsafe-inline'`/`'unsafe-eval'`.

> **Нюанс Nginx:** директива `add_header` в дочернем `location` отменяет наследование всех `add_header` из `server`. Если в `location` добавляется, например, `Cache-Control`, подключайте сниппет заголовков повторно внутри этого `location`.

---

### M-02 — Medium — Отсутствует защита от clickjacking (`X-Frame-Options` / `frame-ancestors`)

- **Категория:** A05:2021 Security Misconfiguration (CWE-1021 Improper Restriction of Rendered UI Layers).
- **Где:** ответные заголовки стенда: `X-Frame-Options` отсутствует, `Content-Security-Policy` (с `frame-ancestors`) отсутствует.
- **Механика риска:** сайт можно загрузить в `<iframe>` на стороннем ресурсе и наложить невидимые элементы поверх интерфейса (UI redressing). Для CON-MED.RU значимы модальные окна входа/регистрации и форма обратной связи — клик по замаскированной кнопке может подтолкнуть пользователя к вводу учётных данных или отправке обращения. После подключения реального API кликджекинг становится ещё опаснее.
- **Исправление:**

```nginx
add_header X-Frame-Options "DENY" always;
# Дублирующая современная директива в CSP (см. M-01):
# Content-Security-Policy: ...; frame-ancestors 'none'
```

`frame-ancestors` работает только в HTTP-заголовке (в `<meta>` игнорируется), поэтому CSP должен отдаваться Nginx. `X-Frame-Options: DENY` оставляем для совместимости со старыми браузерами; если понадобится встраивание на доверенных партнёрских доменах — заменить на `SAMEORIGIN` и `frame-ancestors 'self' https://partner.example`.

---

### M-03 — Medium — Риск раскрытия служебных файлов и исходников при деплое из корня проекта

- **Категория:** A05:2021 Security Misconfiguration; Information Disclosure (CWE-538, CWE-540, CWE-200).
- **Где:**
  - корень проекта содержит `data/mock-data.php`, `includes/*.php`, `docs/` (скриншоты, `design-tokens.md`), `src/scss/` (39 SCSS-файлов), `package.json`, `package-lock.json`, `README.md`, `IMPLEMENTATION_PLAN.md`, `.gitignore`, `assets/css/main.css.map`;
  - `.gitignore:1-5` не исключает эти каталоги/файлы из деплоя;
  - `package.json:7` — сборка CSS выполняется с `--source-map`, поэтому `assets/css/main.css.map` попадает в `assets/css/`;
  - `README.md:222-224` и `package.json:10` предлагают запуск `php -S localhost:8000` из корня проекта.
- **Фактические наблюдения:** на стенде все перечисленные пути вернули `404` (включая `/includes/functions.php`, `/data/mock-data.php`, `/docs/`, `/src/scss/main.scss`, `/package.json`, `/.git/HEAD`, `/assets/css/main.css.map`), но это следствие C-01 (на хосте другой сайт), а не настроенного запрета. При деплое CON-MED.RU в корень проекта без deny-правил Nginx или при `php -S 0.0.0.0:8000` файлы `README.md`, `package.json`, `docs/screenshots/*`, `src/scss/*`, `main.css.map`, `.gitignore` будут отданы как статика. `*.php` из `includes/` и `data/` при стандартном PHP-FPM выполнятся (не отдадут исходник), но всё равно являются лишней поверхностью: `includes/modals.php`/`head.php` при прямом вызове могут отдать фрагменты разметки и ошибки.
- **Механика риска:** `README.md` и `IMPLEMENTATION_PLAN.md` раскрывают архитектуру, этапы и особенности демо-режима; `main.css.map` — структуру исходников SCSS; `docs/` — внутренние материалы; `package.json` — стек и версии зависимостей. Это помогает атакующему на этапе разведки и увеличивает поверхность атаки. Встроенный PHP-сервер (`php -S`) не имеет контроля доступа и не предназначен для публичного прослушивания.
- **Исправление (предпочтительно — вынести public docroot):**

```text
/var/www/conmed/
├── app/                  # вне docroot: includes/, data/, src/scss/, docs/, portfolio-case/, node_modules/
│   ├── includes/
│   └── data/
└── public/               # docroot Nginx
    ├── index.php         # require __DIR__ . '/../app/data/mock-data.php' и т. д.
    ├── conferences.php
    ├── magazines.php
    ├── about.php
    ├── assets/
    └── src/js/native/
```

```nginx
# Nginx: только public/ является корнем
root /var/www/conmed/public;
index index.php;

# Запреты — ДО regex-локации \.php$, т. к. Nginx выбирает первый подошедший regex
location ~ ^/(includes|data|docs|portfolio-case|node_modules)/ { return 404; }
location ^~ /src/scss/ { return 404; }
location ~* \.map$ { return 404; }
location ~ ^/(README\.md|IMPLEMENTATION_PLAN\.md|package(-lock)?\.json|\.gitignore)$ { return 404; }
location ~ /\.(?!well-known) { return 404; }

location ~ \.php$ {
    try_files $uri =404;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    fastcgi_hide_header X-Powered-By;
}
```

Дополнительно:

```diff
- "buildcss": "sass src/scss/main.scss assets/css/main.css --style=compressed --source-map",
+ "buildcss": "sass src/scss/main.scss assets/css/main.css --style=compressed --no-source-map",
```

```bash
# Для локальной разработки — только loopback, не 0.0.0.0
php -S 127.0.0.1:8000
```

Если `portfolio-case/` планируется публиковать как часть портфолио на этом же домене — исключите его из deny-правила осознанно и не храните там внутренние заметки.

---

### L-01 — Low — Отсутствует `X-Content-Type-Options: nosniff`

- **Категория:** A05:2021 Security Misconfiguration (CWE-693).
- **Где:** ответные заголовки стенда (отсутствует).
- **Механика риска:** браузер может «угадать» MIME-тип файла вопреки `Content-Type`. Для статики (например, загруженных в будущем файлов) это открывает путь к MIME-sniffing XSS. Сейчас приложение отдаёт только собственные JS/CSS/HTML/шрифты, поэтому риск низкий, но заголовок обязателен как базовая гигиена.
- **Исправление:**

```nginx
add_header X-Content-Type-Options "nosniff" always;
```

Дополнительно для Nginx можно явно задать `charset utf-8;` (сейчас `Content-Type: text/html` без `charset`, хотя в HTML есть `<meta charset="UTF-8">`).

---

### L-02 — Low — Отсутствует `Referrer-Policy`

- **Категория:** A05:2021 Security Misconfiguration (CWE-200 / CWE-693).
- **Где:** ответные заголовки стенда (отсутствует).
- **Механика риска:** при переходе по внешним ссылкам (`con-med.ru`, соцсети, `t.me`) браузер по умолчанию может передавать полный URL с параметрами фильтрации (`?q=…`, `?specialization=…`) в заголовке `Referer` сторонним сайтам. Для медицинского портала поисковые запросы могут косвенно раскрывать интерес пользователя к заболеванию/специальности.
- **Исправление:**

```nginx
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
```

---

### L-03 — Low — Отсутствует `Permissions-Policy`

- **Категория:** A05:2021 Security Misconfiguration (CWE-693).
- **Где:** ответные заголовки стенда (отсутствует).
- **Механика риска:** без явного запрета встроенные и сторонние скрипты (включая потенциально скомпрометированный CDN) могут запрашивать доступ к камере, микрофону, геолокации и другим API браузера. Сейчас сайт их не использует, поэтому риск низкий, но принцип наименьших привилегий требует явного запрета.
- **Исправление:**

```nginx
add_header Permissions-Policy "accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()" always;
```

---

### L-04 — Low — HSTS настроен неполно (`includeSubDomains`/`preload` отсутствуют)

- **Категория:** A05:2021 Security Misconfiguration (CWE-319 / CWE-693).
- **Где:** заголовок ответа стенда: `Strict-Transport-Security: max-age=31536000` (строка заголовка).
- **Механика риска:** `max-age=31536000` (1 год) корректен, но без `includeSubDomains` поддомены (например, `ru.masterskaya-dereva-77.ru`, `www.…`) не защищены от downgrade/SSL-stripping на первом визите. `preload` без `includeSubDomains` невозможен.
- **Исправление:**

```nginx
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

`includeSubDomains` включайте только после проверки, что **все** поддомены (в сертификате Let's Encrypt заявлены `masterskaya-dereva-77.ru`, `www.masterskaya-dereva-77.ru`, `ru.masterskaya-dereva-77.ru`) доступны только по HTTPS. `preload` добавляйте осознанно, после стабильной работы и подачи домена в hstspreload.org. HTTP-порт 80 на стенде сейчас закрыт (`Connection refused`) — это хорошо (нет plaintext-точки входа), но для полноценного редиректа `http → https` можно поднять отдельный `server` на 80 порту с `return 301 https://$host$request_uri;`.

---

### L-05 — Low — В формах отсутствуют ограничения `maxlength` (и `autocomplete` настроен не везде оптимально)

- **Категория:** A04:2021 Insecure Design / CWE-20 Improper Input Validation, CWE-770 (неограниченный ввод).
- **Где:**
  - `includes/modals.php:69-76` — логин (`name="login"`), нет `maxlength`;
  - `includes/modals.php:81-88` — пароль входа, нет `maxlength`;
  - `includes/modals.php:120-127` — e-mail регистрации, нет `maxlength`;
  - `includes/modals.php:132-140` — пароль регистрации (`minlength="8"` на строке 138), нет `maxlength`;
  - `includes/modals.php:167-174` — e-mail восстановления, нет `maxlength`;
  - `about.php:535-546` — ФИО (`minlength="2"` на строке 543), нет `maxlength`;
  - `about.php:554-566` — специальность/должность (`minlength="2"` на строке 563), нет `maxlength`;
  - `about.php:575-586` — e-mail для ответа, нет `maxlength`;
  - `about.php:597-608` — текст обращения: `minlength="20" maxlength="1200"` уже есть (строки 602–603) — ок;
  - `includes/header.php:147-154` и `198-205` — поисковые поля `q`, нет `maxlength`.
- **Что уже хорошо:** `autocomplete="username"` (логин), `autocomplete="current-password"` (пароль входа), `autocomplete="new-password"` (пароль регистрации), `autocomplete="email"` (e-mail), `autocomplete="name"`, `autocomplete="organization-title"`; поля пароля имеют `type="password"`; формы используют `method="post"`. Это соответствует рекомендациям OWASP/MDN и не требует изменений.
- **Механика риска:** без `maxlength` пользователь или скрипт может отправить строку произвольной длины. Сейчас формы демонстрационные (JS перехватывает `submit` и никуда данные не отправляет), поэтому риск низкий. После подключения API длинные значения создадут риск раздувания запросов/БД, DoS через дорогую валидацию e-mail и превышение лимитов полей. Для пароля отсутствие верхней границы также позволяет отправить мегабайтную строку в `password_hash()`, что повышает стоимость вычисления хеша.
- **Исправление (HTML-атрибуты):**

```diff
  <!-- includes/modals.php: логин -->
  <input ... id="cm-auth-login-email" name="login" type="text"
         autocomplete="username" maxlength="254" required>

  <!-- includes/modals.php: пароль входа -->
  <input ... id="cm-auth-login-password" name="password" type="password"
         autocomplete="current-password" maxlength="128" required>

  <!-- includes/modals.php: e-mail регистрации -->
  <input ... id="cm-auth-register-email" name="email" type="email"
         autocomplete="email" maxlength="254" required>

  <!-- includes/modals.php: пароль регистрации -->
  <input ... id="cm-auth-register-password" name="password" type="password"
         autocomplete="new-password" minlength="8" maxlength="128" required>

  <!-- includes/modals.php: e-mail восстановления -->
  <input ... id="cm-auth-reset-email" name="email" type="email"
         autocomplete="email" maxlength="254" required>
```

```diff
  <!-- about.php: ФИО -->
  <input ... id="cm-contact-name" name="name" type="text"
         autocomplete="name" minlength="2" maxlength="100" required ...>

  <!-- about.php: специальность -->
  <input ... id="cm-contact-specialty" name="specialty" type="text"
         autocomplete="organization-title" minlength="2" maxlength="150" required ...>

  <!-- about.php: e-mail -->
  <input ... id="cm-contact-email" name="email" type="email"
         autocomplete="email" inputmode="email" maxlength="254" required ...>
```

```diff
  <!-- includes/header.php: оба поисковых поля -->
  <input ... name="q" type="search" maxlength="100" ...>
```

```diff
  // src/js/native/conferences-filter.js:128 — ограничить q из URL
  - query: params.get('q') || '',
  + query: (params.get('q') || '').slice(0, 100),
```

> Клиентские `maxlength`/`minlength` — только UX. После подключения backend все ограничения должны дублироваться на сервере (и там же ограничиваться `client_max_body_size 16k;` для маршрутов форм).

---

### L-06 — Low — Клиентская валидация формы обратной связи не проверяет верхнюю границу длины сообщения

- **Категория:** A04:2021 Insecure Design / CWE-20 Improper Input Validation.
- **Где:** `src/js/native/contact-form.js:17-19` — объявлены `MIN_MESSAGE_LENGTH = 20` и `MAX_MESSAGE_LENGTH = 1200`; `src/js/native/contact-form.js:36-48` — валидатор `message(value)` проверяет только пустоту и минимум, но не `length > MAX_MESSAGE_LENGTH`; `MAX_MESSAGE_LENGTH` используется лишь для отображения счётчика (`:168-174`).
- **Механика риска:** JS вызывает `form.noValidate = true` (`contact-form.js:97`), полностью отключая нативную браузерную валидацию, и полагается на `VALIDATORS`. Если значение в `textarea` попало в обход `maxlength` (автозаполнение, DOM-манипуляция, изменение атрибута, будущая интеграция), форма примет текст длиннее 1200 символов и покажет успех. Сейчас данные никуда не отправляются, поэтому это дефект валидации/UX, а не прямая уязвимость; при подключении API приведёт к обходу серверного лимита, если тот не продублирован.
- **Исправление:**

```diff
  // src/js/native/contact-form.js
  message(value) {
      const length = value.trim().length;

      if (length === 0) {
          return 'Напишите текст обращения.';
      }

      if (length < MIN_MESSAGE_LENGTH) {
          return `Опишите вопрос подробнее — не менее ${MIN_MESSAGE_LENGTH} символов.`;
      }

+     if (length > MAX_MESSAGE_LENGTH) {
+         return `Сократите текст обращения до ${MAX_MESSAGE_LENGTH} символов (сейчас ${length}).`;
+     }

      return '';
  },
```

Аналогично стоит добавить проверки максимума в `name` (100) и `specialty` (150), синхронно с `maxlength` из L-05. На сервере — `mb_strlen($message, 'UTF-8') > 1200` → `400/422` с понятной ошибкой.

---

### L-07 — Low (станет High после подключения API) — В формах нет CSRF-токенов и явного серверного контракта

- **Категория:** A01:2021 Broken Access Control (CSRF, CWE-352); A04:2021 Insecure Design.
- **Где:**
  - `includes/modals.php:66`, `:117`, `:160` — `<form ... action="#" method="post" data-cm-auth-form="login|register|reset">`, скрытого поля с токеном нет;
  - `about.php:488-494` — `<form ... action="#" method="post" ... data-cm-contact-form>`, токена нет;
  - `src/js/native/auth-modal.js:245-246` и `src/js/native/contact-form.js:231-232` — `submit` перехватывается и отменяется (`preventDefault()`), данные никуда не уходят; backend-обработчиков в проекте нет (`README.md:235-236`).
- **Механика риска:** **сейчас** CSRF-уязвимости нет: нет сессий, cookie, аутентификации и серверных действий, а `action="#"` с `method="post"` без JS приведёт лишь к бесполезному POST на ту же страницу, которая его игнорирует. Однако формы спроектированы под будущий API. Если подключить `/api/login`, `/api/register`, `/api/reset` и `/api/contact` без CSRF-защиты, злоумышленник сможет с чужого сайта инициировать действие от имени залогиненного врача (например, сменить e-mail/пароль или отправить обращение). Для медицинского портала с персональными данными это критично.
- **Исправление (шаблон для будущего backend):**

```php
<?php
// В начале страницы/обработчика — безопасная сессия
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$cmCsrfToken = $_SESSION['csrf_token'];
?>
```

```php
<!-- В каждой форме -->
<input type="hidden" name="csrf_token" value="<?= cm_e($cmCsrfToken) ?>">
```

```php
<?php
// В обработчике POST
if (
    !is_string($_POST['csrf_token'] ?? null) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('CSRF token mismatch');
}
// Дополнительно: password_hash($password, PASSWORD_ARGON2ID),
// password_verify(), session_regenerate_id(true) после входа,
// rate limiting на login/reset, единый ответ на reset (без перечисления e-mail).
```

---

### I-01 — Info — Google Fonts подключается без SRI (ограничение технологии)

- **Категория:** A06:2021 Vulnerable and Outdated Components / Supply Chain (CWE-1104), информационно.
- **Где:** `includes/head.php:63-68` — `<link rel="stylesheet" href="https://fonts.googleapis.com/css2?…">` без `integrity` и `crossorigin="anonymous"`.
- **Механика риска:** CSS с `fonts.googleapis.com` генерируется динамически под User-Agent и периодически меняется, поэтому стабильный SRI-хеш для него технически невозможен; отсутствие `integrity` означает, что компрометация Google Fonts/CDN или MITM при доверии к сертификату может внедрить произвольные CSS-правила (включая `@import`). Bootstrap от этого защищён (см. чек-лист).
- **Рекомендация:** лучший вариант — self-host шрифтов (положить WOFF2 в `assets/fonts/`, `@font-face` в собственный CSS и убрать оба внешних домена из CSP). Если оставлять Google Fonts — зафиксировать домены в CSP (`style-src … https://fonts.googleapis.com; font-src https://fonts.gstatic.com`), как в M-01; SRI для этого ответа не применяется.

---

### I-02 — Info — `Math.random()` используется для генерации номера обращения

- **Категория:** CWE-338 Use of Cryptographically Weak PRNG (информационно).
- **Где:** `src/js/native/contact-form.js:73-80`, строка 77: `Math.random().toString(36).slice(2, 6)…`; вывод — через `textContent` на строке 269 (XSS безопасен).
- **Механика риска:** `Math.random()` предсказуем и не подходит для секретов. Сейчас номер `CM-YYYYMMDD-XXXX` — только отображаемый реквизит демо-режима (нигде не сохраняется и не проверяется), поэтому риска нет. Если номер обращения станет реальным идентификатором тикета/доступа к переписке, его можно будет угадать/перебрать.
- **Исправление (на будущее):**

```js
function makeReference() {
    const now = new Date();
    const pad = (value) => String(value).padStart(2, '0');
    const date = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}`;
    const bytes = new Uint8Array(3);
    crypto.getRandomValues(bytes);
    const suffix = Array.from(bytes, (b) => b.toString(36).padStart(2, '0')).join('').slice(0, 6).toUpperCase();

    return `CM-${date}-${suffix}`;
}
```

Но настоящий номер тикета всё равно должен генерировать сервер (UUIDv4/случайные байты), а не клиент.

---

### I-03 — Info — Схема URL из `data/mock-data.php` не валидируется (defense-in-depth)

- **Категория:** CWE-20 / CWE-601 (open redirect / опасные схемы) — потенциально, при переходе на CMS/API.
- **Где:** значения `url` и `href` из `data/mock-data.php` выводятся в `href` через `cm_e()` без проверки схемы: `index.php:32-34`, `:384-400`; `includes/footer.php:61-69`, `:108-114`; `magazines.php:176-180`, `:253-258`, `:288-293`; `includes/header.php:107`, `:123`.
- **Механика риска:** `htmlspecialchars()` экранирует кавычки и угловые скобки, но не нейтрализует схему `javascript:`/`data:`. Сейчас все URL в `mock-data.php` — `https://…` или относительные (`conferences.php`, `magazines.php#…`), проверка показала отсутствие опасных значений, поэтому уязвимости нет. Но если данные начнут приходить из CMS/API, скомпрометированная запись сможет выполнить JS по клику (XSS через `href`) или увести на фишинговый сайт.
- **Исправление (хелпер в `includes/functions.php`):**

```php
/**
 * Allow only relative anchors/paths and explicit safe schemes.
 */
function cm_safe_href(?string $href, string $fallback = '#'): string
{
    $href = trim((string) $href);

    if ($href === '' || $href[0] === '/' || $href[0] === '#' || $href[0] === '?') {
        return $href;
    }

    if (preg_match('/^(https?:\/\/|mailto:|tel:)/i', $href) === 1) {
        return $href;
    }

    return $fallback;
}
```

```php
<!-- Пример использования -->
<a href="<?= cm_e(cm_safe_href($cmNewsHref)) ?>" ...>
```

Дополнительно можно проверять, что внешние ссылки имеют `https://`, атрибут `target="_blank"` выдаётся только для `http(s)` (как уже сделано в `footer.php:19-21`) и всегда вместе с `rel="noopener noreferrer"`.

---

## Сводная рекомендуемая конфигурация Nginx для CON-MED.RU (Ubuntu 24.04, Nginx 1.24 + PHP-FPM 8.3)

```nginx
# /etc/nginx/sites-available/conmed
server {
    listen 80;
    listen [::]:80;
    server_name con-med.example;  # заменить на реальный домен CON-MED.RU

    location ^~ /.well-known/acme-challenge/ { root /var/www/letsencrypt; }
    location / { return 301 https://$host$request_uri; }
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name con-med.example;

    root /var/www/conmed/public;
    index index.php;
    server_tokens off;
    autoindex off;

    ssl_certificate     /etc/letsencrypt/live/con-med.example/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/con-med.example/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;
    ssl_session_tickets off;

    # Security headers (server level)
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; upgrade-insecure-requests" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()" always;

    charset utf-8;

    location / {
        try_files $uri $uri/ =404;
    }

    # Служебные каталоги и файлы — до regex-локации \.php$
    location ~ ^/(includes|data|docs|portfolio-case|node_modules)/ { return 404; }
    location ^~ /src/scss/ { return 404; }
    location ~* \.map$ { return 404; }
    location ~ ^/(README\.md|IMPLEMENTATION_PLAN\.md|package(-lock)?\.json|\.gitignore)$ { return 404; }
    location ~ /\.(?!well-known) { return 404; }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_hide_header X-Powered-By;
    }
}
```

```ini
; /etc/php/8.3/fpm/php.ini
expose_php = Off
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = /var/log/php8.3-fpm.log
```

> Если `add_header` используется внутри `location` (например, для `Cache-Control` статики), продублируйте туда все security-заголовки через `include` — иначе они перестанут отдаваться в этом `location`.

---

## 3. Чек-лист пройденных проверок (уже реализовано безопасно)

### 3.1. XSS (Reflected / Stored / DOM-based)

- [x] **Нет серверных точек входа пользовательских данных.** Поиск по `*.php` показал отсутствие обращений к `$_GET`, `$_POST`, `$_REQUEST`, `$_SERVER['REQUEST_URI']`, `$_SERVER['PHP_SELF']`, `$_COOKIE`, `$_FILES`, `$_ENV`. `q`, `tab`, `specialization`, `type`, `nmo` обрабатываются только на клиенте; PHP их не выводит. Это полностью исключает reflected/stored XSS на текущем backend.
- [x] **Строгое экранирование вывода.** `includes/functions.php:16-19`:
  `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` — экранируются кавычки, угловые скобки, а `ENT_SUBSTITUTE` + `'UTF-8'` корректно обрабатывают некорректные последовательности.
- [x] **Весь вывод из `data/mock-data.php` экранируется.** Проверены все шаблоны (`index.php`, `conferences.php`, `magazines.php`, `about.php`, `includes/head.php`, `header.php`, `footer.php`, `modals.php`, `webinar-card.php`): текстовые значения, атрибуты `title`, `content`, `aria-label`, `placeholder`, `data-*`, `id`, `href` проходят через `cm_e()`.
- [x] **Контекстно-зависимая обработка.** URL-параметр специализации кодируется `rawurlencode()` (`index.php:37-39`, `conferences.php:35-37`); CSS-модификатор обложки фильтруется `preg_replace('/[^a-z-]/', '', …)` (`index.php:321`, `magazines.php:122`); slug для `id` нормализуется (`webinar-card.php:29`); `data-cm-auth-open` допускает только `login|register` (`webinar-card.php:41`, `:76`); числа приводятся к `(int)` и `count()`.
- [x] **Опасные DOM-стоки отсутствуют.** В `src/js/native/*.js` нет `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function`, `srcdoc`. Все динамические значения пишутся через `textContent` (`conferences-filter.js:208,246,253`; `contact-form.js:132,164,173,261,265,269`; `auth-modal.js:59,81,82,241,253`).
- [x] **`URLSearchParams` и `location.hash` безопасны.** `conferences-filter.js:115-130`: `tab` допускает только `upcoming|past`, `specialization` проверяется по `Set` значений из `<select>`, `type` — по `Set` из `data-cm-type`, `nmo` сравнивается с `'1'`, `q` нигде не вставляется как HTML (только `input.value` и поиск по нормализованному тексту карточек). `history.replaceState` (`:132-161`) использует сериализацию `URLSearchParams`, `window.location.hash` только дописывается к URL.
- [x] **Поиск в шапке.** `includes/header.php:145-161, 196-207` — `method="get"`, `action="conferences.php"`, `autocomplete="off"`; значение `q` сервером не подставляется в HTML (нет отражения), на клиенте попадает только в `searchInput.value`.
- [x] **Форма обратной связи.** `contact-form.js:254-270`: тема, e-mail и номер обращения выводятся через `textContent`; DOM-инъекция через e-mail (`<img onerror=…>`) или тему невозможна. `successRef` (`$makeReference`) не содержит пользовательского ввода.
- [x] **Нет inline-скриптов/обработчиков.** В PHP-шаблонах отсутствуют `onclick=`/`onerror=`/`javascript:` и inline `<style>`/`style=`; это позволяет использовать строгий CSP без `unsafe-inline`.

### 3.2. Сторонние зависимости и ссылки

- [x] **SRI Bootstrap 5.3.3 корректен.** Пересчитанный SHA-384 файлов с `cdn.jsdelivr.net` совпал с `integrity` в `includes/head.php:72-83`:
  - `bootstrap-grid.min.css` — `sha384-fmZzkB5FaSyz2fHsFdE3/hJZL5DoXoksqtGmj/ceh67vi7uY+MXjBITJATdQsrMM` ✅
  - `bootstrap-utilities.min.css` — `sha384-Q51rgXP88lzrflg5bs/XnX/2BpyaSqnUXdNLptG3K+bDUcIxjjls1yD3RZIKZE+o` ✅
- [x] **`crossorigin="anonymous"` присутствует** у обоих Bootstrap-подключений (без него SRI не сработал бы для кросс-доменного ресурса).
- [x] **Bootstrap JS не загружается** — только CSS grid/utilities; версия зафиксирована (`@5.3.3`). Единственная devDependency — `sass`, есть `package-lock.json`; секретов и ключей в репозитории нет.
- [x] **`preconnect` к `fonts.gstatic.com` имеет `crossorigin`** (`includes/head.php:64`) — корректно для шрифтов.
- [x] **`target="_blank"` защищён от tabnabbing.** Проверены все 13 вхождений: `about.php:198,277,331,395,477`; `index.php:372-373,400`; `magazines.php:178-179,236-237,256-257,291-292`; `footer.php:68,113` — везде `rel="noopener noreferrer"`. Динамические ссылки в `footer.php` и `index.php` добавляют `rel` автоматически для `http/https`; скрытые подсказки для скринридеров присутствуют.
- [x] **Внешние URL в `data/mock-data.php`** — только `https://…` и относительные ссылки; смешанного контента (`http://`) нет.

### 3.3. Формы и клиентская валидация

- [x] **Корректные `autocomplete`:** `username` (логин), `current-password` (вход), `new-password` (регистрация), `email` (e-mail), `name` (ФИО), `organization-title` (специальность); поисковые поля — `autocomplete="off"`.
- [x] **Пароли не выводятся и не логируются:** `type="password"`, статусные сообщения не содержат введённых значений; `auth-modal.js` не пишет значения в DOM/консоль/URL.
- [x] **`method="post"` у всех форм** — при подключении backend пароли и персональные данные не попадут в query string/логи доступа.
- [x] **Нативные ограничения и fallback:** `required`, `type="email"`, `minlength`, `maxlength="1200"` у `textarea` (`about.php:602-603`); JS включает `form.noValidate` только после инициализации собственной валидации, при отключённом JS работают нативные ограничения.
- [x] **Безопасная работа с DOM в модалках/табах:** состояния и тексты переключаются через `hidden`, `textContent`, `setAttribute`, `classList`; пользовательский ввод не интерполируется в селекторы (`errorFor` использует `field.name` из фиксированного набора полей, а не из пользовательских данных).
- [x] **CSRF сейчас не применим:** нет сессий, cookie, аутентификации и серверных обработчиков; формы демонстрационные (`README.md:235-236`). Меры для будущего API описаны в L-07.

### 3.4. HTTP-инфраструктура и раскрытие информации (фактические наблюдения на стенде)

- [x] **`Server: nginx` без версии** — `server_tokens off` эффективно скрывает версию Nginx.
- [x] **`X-Powered-By` отсутствует** — версия PHP не раскрывается.
- [x] **Листинг каталогов выключен:** `GET /assets/` → `403 Forbidden` (без `autoindex`), содержимое каталога не выводится.
- [x] **Служебные пути на стенде не отдают содержимое:** `/includes/functions.php`, `/includes/head.php`, `/includes/modals.php`, `/data/mock-data.php`, `/docs/`, `/docs/design-tokens.md`, `/src/scss/main.scss`, `/package.json`, `/package-lock.json`, `/.git/HEAD`, `/.git/config`, `/.gitignore`, `/assets/css/main.css.map`, `/README.md`, `/IMPLEMENTATION_PLAN.md`, `/node_modules/`, `/.env`, `/composer.json`, `/vendor/` — все вернули `404` (напоминание: на хосте сейчас другой сайт, см. C-01; для CON-MED.RU запреты нужно явно закрепить в Nginx по M-03).
- [x] **Кастомная страница ошибки** не раскрывает стек, версии PHP/Nginx и пути файловой системы.
- [x] **TLS:** `TLS 1.3`, шифр `AES-256` (ECDSA-сертификат Let's Encrypt `YE2`, `CN=masterskaya-dereva-77.ru`, SAN: `masterskaya-dereva-77.ru`, `www.masterskaya-dereva-77.ru`, `ru.masterskaya-dereva-77.ru`), срок действия `16.11.2026 – 14.02.2027`. Рекомендация: проконтролировать автопродление (`systemctl list-timers | grep certbot` / `certbot renew --dry-run`).
- [x] **HTTP (порт 80) не слушает** — `http://masterskaya-dereva-77.ru/` возвращает `Connection refused`, plaintext-соединение невозможно.
- [x] **HSTS присутствует** (базовый `max-age=31536000`) — доработка по L-04.
- [x] **Секреты и конфиги окружения в коде отсутствуют:** нет `.env`, ключей API, паролей БД, токенов; `data/mock-data.php` содержит только публичные демонстрационные данные.

---

## Приложение: ограничения аудита

1. **Стенд не соответствует приложению (C-01).** Заголовки, TLS и коды ответов сняты с фактически работающего на `masterskaya-dereva-77.ru` сайта «Мастерская дерева». После развёртывания CON-MED.RU на корректном vhost необходимо повторить проверку заголовков (`curl -sSI https://<host>/about.php`) и доступности служебных путей.
2. **Конфигурация сервера в репозитории отсутствует** — Nginx/PHP-FPM конфиги не входят в кодовую базу, поэтому выводы по `display_errors`, `server_tokens`, `autoindex` сделаны по HTTP-наблюдениям; для PHP-FPM значения `expose_php`/`display_errors` заданы рекомендательно.
3. **Динамическое сканирование и нагрузочные тесты не проводились** в соответствии с ограничениями задания; проверка SRI выполнена сравнением SHA-384 актуальных файлов CDN с атрибутами `integrity`.
