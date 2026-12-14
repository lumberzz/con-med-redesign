/**
 * Specialist personal account (account.php).
 *
 * Gate/dashboard switch, identity summary, registered events, viewing
 * history, NMO portfolio with demo certificate dialog + HTML download,
 * favourite MED-LIBRARY issues and the editable profile are all driven by the
 * localStorage session through src/js/native/session.js.
 *
 * Server data arrives in a non-executable <script type="application/json">
 * island (#cm-account-data). All dynamic markup is built with DOM APIs and
 * textContent, so profile fields cannot inject HTML.
 */
import { isElementVisible, lockScroll, trapFocus, unlockScroll } from './utils.js';
import {
    getInitials,
    getSession,
    toggleRegistration,
    toggleSavedJournal,
    updateUser,
} from './session.js';

const PROFILE_ACTIONS = new Set(['init', 'login', 'register', 'profile', 'sync']);

function make(tagName, className, text) {
    const node = document.createElement(tagName);

    if (className) {
        node.className = className;
    }

    if (text !== undefined) {
        node.textContent = String(text);
    }

    return node;
}

function appendSeparator(parent) {
    const separator = make('span', 'cm-account__meta-sep', '·');
    separator.setAttribute('aria-hidden', 'true');
    parent.append(separator);
}

function pluralRu(count, one, few, many) {
    const mod100 = Math.abs(count) % 100;
    const mod10 = mod100 % 10;

    if (mod100 >= 11 && mod100 <= 14) {
        return many;
    }

    if (mod10 === 1) {
        return one;
    }

    if (mod10 >= 2 && mod10 <= 4) {
        return few;
    }

    return many;
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));
}

function safeEventUrl(url) {
    const value = String(url || '');

    return /^webinar-detail\.php\?id=\d+$/.test(value) ? value : '#';
}

function safeJournalUrl(url) {
    const value = String(url || '');

    return /^magazines\.php#[a-z0-9-]+$/.test(value) ? value : 'magazines.php';
}

function tableCell(label, text) {
    const cell = document.createElement('td');
    cell.dataset.label = label;

    if (text !== undefined) {
        cell.textContent = String(text);
    }

    return cell;
}

function buildCertificateHtml(user, cert) {
    const issued = escapeHtml(cert.date_label);
    const code = escapeHtml(cert.code);
    const person = escapeHtml(user.fullName);
    const doctorId = escapeHtml(user.doctorId || '—');
    const title = escapeHtml(cert.title);
    const spec = escapeHtml(cert.specialization);
    const points = Number(cert.points) || 0;

    return `<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Сертификат НМО ${code} — CON-MED.RU</title>
<style>
  @page { size: A4 landscape; margin: 12mm; }
  * { box-sizing: border-box; }
  body { margin: 0; padding: 32px; background: #f5f5f5; color: #1a1a1a; font-family: "Segoe UI", Arial, sans-serif; }
  .sheet { max-width: 980px; margin: 0 auto; padding: 56px 64px; background: #fff; border-top: 8px solid #e30d40; box-shadow: 0 8px 30px rgba(0,0,0,.08); }
  .brand { margin: 0 0 36px; font-family: Georgia, "Times New Roman", serif; font-size: 24px; font-weight: 700; }
  .brand span { color: #e30d40; }
  .kicker { margin: 0 0 8px; color: #e30d40; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
  h1 { margin: 0 0 28px; font-family: Georgia, "Times New Roman", serif; font-size: 42px; font-weight: 400; }
  .lead { margin: 0 0 8px; color: #555; font-size: 16px; }
  .person { margin: 0 0 18px; font-family: Georgia, "Times New Roman", serif; font-size: 32px; font-weight: 700; }
  .text { margin: 0 0 10px; color: #555; font-size: 16px; }
  .event { margin: 0 0 24px; font-family: Georgia, "Times New Roman", serif; font-size: 26px; line-height: 1.35; }
  .points { display: inline-block; margin: 0 0 32px; padding: 12px 20px; background: #e3f1ee; color: #0f6b5c; font-size: 18px; font-weight: 700; }
  .meta { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin: 0 0 36px; padding: 20px 0; border-top: 1px solid #ddd; border-bottom: 1px solid #ddd; }
  .meta dt { margin: 0 0 4px; color: #777; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
  .meta dd { margin: 0; font-size: 15px; }
  .sign { margin: 0; color: #777; font-size: 12px; }
  @media print { body { padding: 0; background: #fff; } .sheet { box-shadow: none; } }
</style>
</head>
<body>
  <article class="sheet">
    <p class="brand">CON-MED<span>.RU</span></p>
    <p class="kicker">Непрерывное медицинское образование</p>
    <h1>Сертификат участника</h1>
    <p class="lead">Настоящим подтверждается, что</p>
    <p class="person">${person}</p>
    <p class="text">ID врача: ${doctorId}. Принял(а) участие в образовательном мероприятии</p>
    <p class="event">${title}</p>
    <p class="points">${points} ЗЕТ (кредитов НМО)</p>
    <dl class="meta">
      <div><dt>Дата выдачи</dt><dd>${issued}</dd></div>
      <div><dt>Код подтверждения</dt><dd>${code}</dd></div>
      <div><dt>Специализация</dt><dd>${spec}</dd></div>
    </dl>
    <p class="sign">Главный редактор портала CON-MED.RU · Демонстрационный сертификат (не является документом об образовании)</p>
  </article>
</body>
</html>`;
}

export function initAccount() {
    const root = document.querySelector('[data-cm-account]');

    if (!root) {
        return;
    }

    const payloadElement = document.getElementById('cm-account-data');

    if (!payloadElement) {
        return;
    }

    let payload = null;

    try {
        payload = JSON.parse(payloadElement.textContent || '{}');
    } catch {
        return;
    }

    if (!payload || typeof payload !== 'object') {
        return;
    }

    const gate = root.querySelector('[data-cm-account-gate]');
    const dashboard = root.querySelector('[data-cm-account-dashboard]');

    if (!(gate instanceof HTMLElement) || !(dashboard instanceof HTMLElement)) {
        return;
    }

    const events = payload.events && typeof payload.events === 'object' ? payload.events : {};
    const certificates = Array.isArray(payload.certificates) ? payload.certificates : [];
    const certById = new Map(certificates.map((cert) => [String(cert.id), cert]));
    const journals = Array.isArray(payload.journals) ? payload.journals : [];
    const journalBySlug = new Map(journals.map((journal) => [String(journal.slug), journal]));
    const specializations = Array.isArray(payload.specializations) ? payload.specializations : [];
    const specBySlug = new Map(specializations.map((spec) => [String(spec.slug), String(spec.name)]));
    const nmoGoal = Number(payload.nmoGoal) > 0 ? Number(payload.nmoGoal) : 50;

    const nameEl = root.querySelector('[data-cm-account-name]');
    const avatarEl = root.querySelector('[data-cm-account-avatar]');
    const emailEls = Array.from(root.querySelectorAll('[data-cm-account-email]'));
    const doctorIdEl = root.querySelector('[data-cm-account-doctor-id]');
    const snilsEl = root.querySelector('[data-cm-account-snils]');
    const specsEl = root.querySelector('[data-cm-account-specs]');

    const nmoCurrentEls = Array.from(root.querySelectorAll('[data-cm-nmo-current]'));
    const nmoGoalEls = Array.from(root.querySelectorAll('[data-cm-nmo-goal]'));
    const nmoRemainingEls = Array.from(root.querySelectorAll('[data-cm-nmo-remaining]'));
    const nmoProgress = root.querySelector('[data-cm-nmo-progress]');
    const nmoNote = root.querySelector('[data-cm-nmo-note]');
    const certCountEls = Array.from(root.querySelectorAll('[data-cm-cert-count]'));
    const certsBody = root.querySelector('[data-cm-account-certs]');
    const certsWrap = root.querySelector('[data-cm-account-certs-wrap]');
    const certsEmpty = root.querySelector('[data-cm-account-certs-empty]');

    const registeredList = root.querySelector('[data-cm-account-registered]');
    const registeredEmpty = root.querySelector('[data-cm-account-registered-empty]');
    const availableList = root.querySelector('[data-cm-account-available]');
    const availableEmpty = root.querySelector('[data-cm-account-available-empty]');
    const availableItems = Array.from(root.querySelectorAll('[data-cm-account-available-item]'));
    const historyList = root.querySelector('[data-cm-account-history]');
    const historyEmpty = root.querySelector('[data-cm-account-history-empty]');
    const eventsStatus = root.querySelector('[data-cm-account-events-status]');
    const countEventsEl = root.querySelector('[data-cm-count-events]');

    const savedList = root.querySelector('[data-cm-account-saved]');
    const savedEmpty = root.querySelector('[data-cm-account-saved-empty]');
    const savedForm = root.querySelector('[data-cm-account-saved-form]');
    const savedSelect = root.querySelector('[data-cm-account-saved-select]');
    const savedSubmit = root.querySelector('[data-cm-account-saved-submit]');
    const savedStatus = root.querySelector('[data-cm-account-saved-status]');

    const profileForm = root.querySelector('[data-cm-account-form]');
    const fullNameField = root.querySelector('[data-cm-account-fullname]');
    const primarySelect = root.querySelector('[data-cm-account-primary]');
    const secondarySelect = root.querySelector('[data-cm-account-secondary]');
    const workplaceField = root.querySelector('[data-cm-account-workplace]');
    const positionField = root.querySelector('[data-cm-account-position]');
    const emailInput = root.querySelector('[data-cm-account-email-input]');
    const digestWeekly = root.querySelector('[data-cm-account-digest-weekly]');
    const digestEvents = root.querySelector('[data-cm-account-digest-events]');
    const digestLibrary = root.querySelector('[data-cm-account-digest-library]');
    const formStatus = root.querySelector('[data-cm-account-form-status]');

    // The certificate dialog is a sibling of .cm-account inside <main>, so it
    // is looked up on the document rather than inside the account root.
    const certModal = document.querySelector('[data-cm-cert-modal]');
    const certDialog = document.querySelector('[data-cm-cert-dialog]');
    const certStatus = document.querySelector('[data-cm-cert-status]');
    const certDownload = document.querySelector('[data-cm-cert-download]');
    const certFields = {
        person: document.querySelector('[data-cm-cert-person]'),
        event: document.querySelector('[data-cm-cert-event]'),
        points: document.querySelector('[data-cm-cert-points]'),
        date: document.querySelector('[data-cm-cert-date]'),
        code: document.querySelector('[data-cm-cert-code]'),
        spec: document.querySelector('[data-cm-cert-spec]'),
    };

    let wasAuthenticated = false;
    let activeCert = null;
    let certLastFocused = null;

    const setStatus = (element, message, state = '') => {
        if (!(element instanceof HTMLElement)) {
            return;
        }

        element.textContent = message;

        if (state) {
            element.dataset.state = state;
        } else {
            delete element.dataset.state;
        }
    };

    const specLabel = (slug) => specBySlug.get(String(slug || '')) || '';

    // -------------------------------------------------------------------------
    // Identity
    // -------------------------------------------------------------------------
    const renderIdentity = (user) => {
        if (nameEl instanceof HTMLElement) {
            nameEl.textContent = user.fullName;
        }

        if (avatarEl instanceof HTMLElement) {
            avatarEl.textContent = getInitials(user.fullName);
        }

        emailEls.forEach((element) => {
            element.textContent = user.email || '—';
        });

        if (doctorIdEl instanceof HTMLElement) {
            doctorIdEl.textContent = user.doctorId || 'не присвоен';
        }

        if (snilsEl instanceof HTMLElement) {
            snilsEl.textContent = user.snils || 'не указан';
        }

        if (specsEl instanceof HTMLElement) {
            const labels = [user.primarySpecialization, user.secondarySpecialization]
                .map(specLabel)
                .filter(Boolean);

            specsEl.textContent = labels.length > 0 ? labels.join(' · ') : 'Специализация не указана';
        }
    };

    // -------------------------------------------------------------------------
    // Events: registered, available, history
    // -------------------------------------------------------------------------
    const buildEventCard = (event, mode) => {
        const item = make('li', 'cm-account__event');
        item.dataset.cmAccountEvent = String(event.id);

        const main = make('div', 'cm-account__event-main');
        const meta = make('p', 'cm-account__event-meta');

        let badgeText = 'Вы записаны';
        let badgeModifier = 'registered';

        if (mode === 'history') {
            badgeText = 'Просмотрено';
            badgeModifier = 'viewed';
        } else if (event.status === 'past') {
            badgeText = 'В архиве';
            badgeModifier = 'past';
        }

        meta.append(make('span', `cm-account__event-status cm-account__event-status--${badgeModifier}`, badgeText));
        appendSeparator(meta);
        meta.append(make('span', 'cm-account__event-type', event.type || 'Вебинар'));

        const date = make('time', 'cm-account__event-date', event.starts_label || event.starts_short || '');
        date.dateTime = event.starts_at || '';
        appendSeparator(meta);
        meta.append(date);

        if (event.nmo) {
            meta.append(make('span', 'cm-badge cm-badge--nmo', `НМО · ${Number(event.nmo_points) || 0} ЗЕТ`));
        }

        main.append(meta);

        const title = make('h4', 'cm-account__event-title');
        const link = make('a', 'cm-account__event-link', event.title || 'Мероприятие');
        link.href = safeEventUrl(event.url);
        title.append(link);
        main.append(title);

        const noteText = [event.format, `${Number(event.duration_min) || 0} мин`].filter(Boolean).join(' · ');
        const note = make('p', 'cm-account__event-note', noteText);

        if (Array.isArray(event.specs) && event.specs.length > 0) {
            note.append(document.createTextNode(` · ${event.specs.join(', ')}`));
        }

        main.append(note);
        item.append(main);

        const actions = make('div', 'cm-account__event-actions');
        const open = make('a', 'cm-account__event-open', mode === 'history' ? 'Смотреть запись' : 'Открыть');
        open.href = safeEventUrl(event.url);
        actions.append(open);

        if (mode === 'registered') {
            const cancel = make('button', 'cm-account__event-cancel', 'Отменить запись');
            cancel.type = 'button';
            cancel.dataset.cmAccountCancel = String(event.id);
            actions.append(cancel);
        }

        item.append(actions);

        return item;
    };

    const renderEvents = (user) => {
        if (
            !(registeredList instanceof HTMLElement) ||
            !(availableList instanceof HTMLElement) ||
            !(historyList instanceof HTMLElement)
        ) {
            return;
        }

        const registeredIds = Array.isArray(user.registered) ? user.registered : [];
        const registeredSet = new Set(registeredIds.map(Number));

        registeredList.replaceChildren();

        let registeredCount = 0;

        registeredIds.forEach((id) => {
            const event = events[String(id)];

            if (!event) {
                return;
            }

            registeredList.append(buildEventCard(event, 'registered'));
            registeredCount += 1;
        });

        registeredList.hidden = registeredCount === 0;

        if (registeredEmpty instanceof HTMLElement) {
            registeredEmpty.hidden = registeredCount !== 0;
        }

        if (countEventsEl instanceof HTMLElement) {
            countEventsEl.textContent = String(registeredCount);
        }

        let availableCount = 0;

        availableItems.forEach((item) => {
            const id = Number(item.getAttribute('data-cm-account-available-item'));
            const visible = !registeredSet.has(id);

            item.hidden = !visible;

            if (visible) {
                availableCount += 1;
            }
        });

        availableList.hidden = availableCount === 0;

        if (availableEmpty instanceof HTMLElement) {
            availableEmpty.hidden = availableCount !== 0;
        }

        historyList.replaceChildren();

        let historyCount = 0;

        (Array.isArray(user.viewed) ? user.viewed : []).forEach((entry) => {
            const event = events[String(entry.id)];

            if (!event) {
                return;
            }

            historyList.append(buildEventCard(event, 'history'));
            historyCount += 1;
        });

        historyList.hidden = historyCount === 0;

        if (historyEmpty instanceof HTMLElement) {
            historyEmpty.hidden = historyCount !== 0;
        }
    };

    // -------------------------------------------------------------------------
    // NMO portfolio + certificates table
    // -------------------------------------------------------------------------
    const renderNmo = (user) => {
        const userCertificates = (Array.isArray(user.certificates) ? user.certificates : [])
            .map((id) => certById.get(String(id)))
            .filter(Boolean);
        const total = userCertificates.reduce((sum, cert) => sum + (Number(cert.points) || 0), 0);

        nmoCurrentEls.forEach((element) => {
            element.textContent = String(total);
        });

        nmoGoalEls.forEach((element) => {
            element.textContent = String(nmoGoal);
        });

        nmoRemainingEls.forEach((element) => {
            element.textContent = String(Math.max(0, nmoGoal - total));
        });

        certCountEls.forEach((element) => {
            element.textContent = String(userCertificates.length);
        });

        if (nmoProgress instanceof HTMLProgressElement) {
            nmoProgress.max = nmoGoal;
            nmoProgress.value = Math.min(total, nmoGoal);
            nmoProgress.textContent = `${total} из ${nmoGoal}`;
        }

        if (nmoNote instanceof HTMLElement) {
            nmoNote.textContent = total >= nmoGoal
                ? `Годовая цель достигнута: ${total} ЗЕТ из ${nmoGoal}.`
                : `Набрано ${total} ЗЕТ из ${nmoGoal}. До годовой цели — ${Math.max(0, nmoGoal - total)} ЗЕТ.`;
        }

        if (!(certsBody instanceof HTMLElement)) {
            return;
        }

        certsBody.replaceChildren();

        if (userCertificates.length === 0) {
            if (certsWrap instanceof HTMLElement) {
                certsWrap.hidden = true;
            }

            if (certsEmpty instanceof HTMLElement) {
                certsEmpty.hidden = false;
            }

            return;
        }

        if (certsWrap instanceof HTMLElement) {
            certsWrap.hidden = false;
        }

        if (certsEmpty instanceof HTMLElement) {
            certsEmpty.hidden = true;
        }

        userCertificates.forEach((cert) => {
            const row = document.createElement('tr');

            const dateCell = tableCell('Дата', cert.date_label);
            const eventCell = tableCell('Мероприятие');
            eventCell.append(make('span', 'cm-account__table-title', cert.title));
            eventCell.append(make('span', 'cm-account__table-note', cert.specialization));

            const pointsCell = tableCell('Баллы', `${Number(cert.points) || 0} ЗЕТ`);
            const codeCell = tableCell('Код подтверждения');
            codeCell.append(make('code', 'cm-account__cert-code', cert.code));

            const actionCell = tableCell('Сертификат');
            const openButton = make('button', 'cm-account__cert-button', 'Открыть');
            openButton.type = 'button';
            openButton.dataset.cmCertOpen = String(cert.id);
            openButton.setAttribute('aria-label', `Открыть демо-сертификат: ${cert.title}`);
            actionCell.append(openButton);

            row.append(dateCell, eventCell, pointsCell, codeCell, actionCell);
            certsBody.append(row);
        });
    };

    // -------------------------------------------------------------------------
    // Saved journals
    // -------------------------------------------------------------------------
    const renderSaved = (user) => {
        if (!(savedList instanceof HTMLElement)) {
            return;
        }

        const savedSlugs = [...new Set((Array.isArray(user.savedJournals) ? user.savedJournals : [])
            .filter((slug) => journalBySlug.has(String(slug))))];
        const savedSet = new Set(savedSlugs);

        savedList.replaceChildren();

        savedSlugs.forEach((slug) => {
            const journal = journalBySlug.get(String(slug));
            const issue = journal.issue || {};
            const item = make('li', 'cm-account__saved-item');
            item.dataset.cmAccountSavedItem = String(slug);

            const coverVariant = String(journal.cover_variant || 'slate').replace(/[^a-z-]/g, '');
            const cover = make('div', `cm-account__saved-cover cm-account__saved-cover--${coverVariant}`);
            cover.setAttribute('aria-hidden', 'true');
            cover.append(make('span', 'cm-account__saved-brand', 'MED-LIBRARY'));
            const coverTitle = make('span', 'cm-account__saved-cover-title');

            (Array.isArray(journal.cover_lines) ? journal.cover_lines : [journal.short_title || journal.title]).forEach((line) => {
                coverTitle.append(make('span', 'cm-account__saved-cover-line', line));
            });

            cover.append(coverTitle);
            cover.append(make('span', 'cm-account__saved-cover-issue', `№ ${issue.number || ''} · ${issue.year || ''}`));
            item.append(cover);

            const body = make('div', 'cm-account__saved-body');
            body.append(make('p', 'cm-account__saved-meta', `${journal.issn || ''} · № ${issue.number || ''} (${issue.year || ''})`));

            const title = make('h4', 'cm-account__saved-title');
            const link = make('a', 'cm-account__saved-link', journal.title || 'Журнал');
            link.href = safeJournalUrl(journal.url);
            title.append(link);
            body.append(title);

            const articlesCount = Number(issue.articles) || 0;
            const articlesWord = pluralRu(articlesCount, 'статья', 'статьи', 'статей');
            body.append(make('p', 'cm-account__saved-issue', `Выпуск от ${issue.date_label || '—'} · ${articlesCount} ${articlesWord}`));

            const toc = make('ol', 'cm-account__saved-articles');

            (Array.isArray(issue.contents) ? issue.contents : []).forEach((article) => {
                const tocItem = make('li', 'cm-account__saved-article');
                tocItem.append(make('span', 'cm-account__saved-article-title', article.title || ''));
                const details = [article.authors, article.pages ? `С. ${article.pages}` : ''].filter(Boolean).join(' · ');
                tocItem.append(make('span', 'cm-account__saved-article-authors', details));
                toc.append(tocItem);
            });

            body.append(toc);

            const actions = make('div', 'cm-account__saved-actions');
            const open = make('a', 'cm-account__saved-open', 'Открыть выпуск');
            open.href = safeJournalUrl(journal.url);
            actions.append(open);

            const remove = make('button', 'cm-account__saved-remove', 'Убрать из избранного');
            remove.type = 'button';
            remove.dataset.cmAccountSavedRemove = String(slug);
            actions.append(remove);

            body.append(actions);
            item.append(body);
            savedList.append(item);
        });

        savedList.hidden = savedSlugs.length === 0;

        if (savedEmpty instanceof HTMLElement) {
            savedEmpty.hidden = savedSlugs.length !== 0;
        }

        if (savedSelect instanceof HTMLSelectElement) {
            Array.from(savedSelect.options).forEach((option) => {
                const isSaved = savedSet.has(option.value);
                option.disabled = isSaved;
                option.hidden = isSaved;
            });

            const current = savedSelect.options[savedSelect.selectedIndex];

            if (!current || current.disabled) {
                const next = Array.from(savedSelect.options).find((option) => !option.disabled);

                if (next) {
                    savedSelect.value = next.value;
                }
            }
        }

        if (savedSubmit instanceof HTMLButtonElement) {
            savedSubmit.disabled = savedSlugs.length >= journals.length;
        }
    };

    // -------------------------------------------------------------------------
    // Profile form
    // -------------------------------------------------------------------------
    const renderProfile = (user) => {
        if (fullNameField instanceof HTMLInputElement) {
            fullNameField.value = user.fullName;
        }

        if (primarySelect instanceof HTMLSelectElement) {
            primarySelect.value = specBySlug.has(user.primarySpecialization) ? user.primarySpecialization : '';
        }

        if (secondarySelect instanceof HTMLSelectElement) {
            secondarySelect.value = specBySlug.has(user.secondarySpecialization) ? user.secondarySpecialization : '';
        }

        if (workplaceField instanceof HTMLInputElement) {
            workplaceField.value = user.workplace || '';
        }

        if (positionField instanceof HTMLInputElement) {
            positionField.value = user.position || '';
        }

        if (emailInput instanceof HTMLInputElement) {
            emailInput.value = user.email || '';
        }

        if (digestWeekly instanceof HTMLInputElement) {
            digestWeekly.checked = Boolean(user.digest && user.digest.weekly);
        }

        if (digestEvents instanceof HTMLInputElement) {
            digestEvents.checked = Boolean(user.digest && user.digest.events);
        }

        if (digestLibrary instanceof HTMLInputElement) {
            digestLibrary.checked = Boolean(user.digest && user.digest.library);
        }
    };

    // -------------------------------------------------------------------------
    // Demo certificate dialog
    // -------------------------------------------------------------------------
    const onCertKeydown = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeCertificate();
            return;
        }

        if (certDialog instanceof HTMLElement) {
            trapFocus(event, certDialog);
        }
    };

    const closeCertificate = (restoreFocus = true) => {
        if (!(certModal instanceof HTMLElement) || certModal.hidden) {
            return;
        }

        certModal.hidden = true;
        unlockScroll('cert');
        document.removeEventListener('keydown', onCertKeydown);
        setStatus(certStatus, '');
        activeCert = null;

        if (restoreFocus) {
            const target = certLastFocused && isElementVisible(certLastFocused)
                ? certLastFocused
                : Array.from(root.querySelectorAll('[data-cm-cert-open]')).find((button) => isElementVisible(button));

            if (target instanceof HTMLElement) {
                target.focus();
            }
        }
    };

    const openCertificate = (certId, trigger = null) => {
        const session = getSession();
        const cert = certById.get(String(certId));

        if (
            !session ||
            !cert ||
            !(certModal instanceof HTMLElement) ||
            !(certDialog instanceof HTMLElement)
        ) {
            return;
        }

        activeCert = cert;
        certLastFocused = trigger instanceof HTMLElement
            ? trigger
            : (document.activeElement instanceof HTMLElement ? document.activeElement : null);

        if (certFields.person instanceof HTMLElement) {
            certFields.person.textContent = session.user.fullName;
        }

        if (certFields.event instanceof HTMLElement) {
            certFields.event.textContent = cert.title;
        }

        if (certFields.points instanceof HTMLElement) {
            certFields.points.textContent = String(Number(cert.points) || 0);
        }

        if (certFields.date instanceof HTMLElement) {
            certFields.date.textContent = cert.date_label;
        }

        if (certFields.code instanceof HTMLElement) {
            certFields.code.textContent = cert.code;
        }

        if (certFields.spec instanceof HTMLElement) {
            certFields.spec.textContent = cert.specialization;
        }

        setStatus(certStatus, '');
        certModal.hidden = false;
        lockScroll('cert');
        document.addEventListener('keydown', onCertKeydown);

        window.requestAnimationFrame(() => {
            certDialog.focus();
        });
    };

    const downloadCertificate = () => {
        const session = getSession();

        if (!session || !activeCert) {
            return;
        }

        const html = buildCertificateHtml(session.user, activeCert);
        const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = `CON-MED-sertifikat-${activeCert.code}.html`;
        link.hidden = true;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1500);
        setStatus(certStatus, 'Демо-сертификат скачан в формате HTML.', 'success');
    };

    if (certModal instanceof HTMLElement) {
        certModal.addEventListener('click', (event) => {
            if (event.target.closest('[data-cm-cert-close]')) {
                event.preventDefault();
                closeCertificate();
            }
        });
    }

    if (certDownload instanceof HTMLButtonElement) {
        certDownload.addEventListener('click', downloadCertificate);
    }

    // -------------------------------------------------------------------------
    // Whole-account sync
    // -------------------------------------------------------------------------
    const syncAccount = (event) => {
        const action = event instanceof CustomEvent && event.detail && event.detail.action
            ? String(event.detail.action)
            : 'init';
        const session = getSession();
        const authenticated = Boolean(session);

        gate.hidden = authenticated;
        dashboard.hidden = !authenticated;

        if (!authenticated) {
            if (wasAuthenticated) {
                setStatus(eventsStatus, '');
                setStatus(savedStatus, '');
                setStatus(formStatus, '');
                closeCertificate(false);

                window.requestAnimationFrame(() => {
                    const active = document.activeElement;
                    const gateButton = gate.querySelector('[data-cm-auth-open="login"]');

                    if (
                        gateButton instanceof HTMLElement &&
                        isElementVisible(gateButton) &&
                        (!(active instanceof HTMLElement) || active === document.body || !isElementVisible(active))
                    ) {
                        gateButton.focus();
                    }
                });
            }

            wasAuthenticated = false;
            return;
        }

        if (!wasAuthenticated) {
            setStatus(eventsStatus, '');
            setStatus(savedStatus, '');
            setStatus(formStatus, '');
            setStatus(certStatus, '');
        }

        renderIdentity(session.user);
        renderEvents(session.user);
        renderNmo(session.user);
        renderSaved(session.user);

        if (PROFILE_ACTIONS.has(action) || !wasAuthenticated) {
            renderProfile(session.user);
        }

        if (!wasAuthenticated && action !== 'init') {
            // Login / registration / tab sync: focus the profile heading once
            // the auth dialog has closed (finishAuth skips if focus moved here).
            window.requestAnimationFrame(() => {
                const active = document.activeElement;

                if (active instanceof HTMLElement && active !== document.body && active !== nameEl && isElementVisible(active)) {
                    return;
                }

                if (nameEl instanceof HTMLElement) {
                    nameEl.focus();
                }
            });
        }

        wasAuthenticated = true;
    };

    document.addEventListener('cm:session-change', syncAccount);

    // -------------------------------------------------------------------------
    // Events: join / cancel
    // -------------------------------------------------------------------------
    const handleJoin = (id) => {
        if (!Number.isInteger(id) || id <= 0) {
            return;
        }

        const event = events[String(id)];
        setStatus(eventsStatus, '');

        try {
            const added = toggleRegistration(id);

            if (!added) {
                return;
            }

            setStatus(
                eventsStatus,
                `Вы записаны${event ? ` на «${event.title}»` : ''}. Событие добавлено в «Мои мероприятия».`,
                'success'
            );

            window.requestAnimationFrame(() => {
                const target = registeredList instanceof HTMLElement
                    ? registeredList.querySelector(`[data-cm-account-cancel="${id}"]`)
                    : null;

                if (target instanceof HTMLElement && isElementVisible(target)) {
                    target.focus();
                } else if (eventsStatus instanceof HTMLElement) {
                    eventsStatus.focus();
                }
            });
        } catch (error) {
            setStatus(eventsStatus, error instanceof Error ? error.message : 'Не удалось записаться на событие.', 'error');
        }
    };

    const handleCancel = (id) => {
        if (!Number.isInteger(id) || id <= 0) {
            return;
        }

        const event = events[String(id)];
        setStatus(eventsStatus, '');

        try {
            const added = toggleRegistration(id);

            if (added) {
                return;
            }

            setStatus(
                eventsStatus,
                `Запись${event ? ` на «${event.title}»` : ''} отменена. Событие снова доступно для записи.`,
                'success'
            );

            window.requestAnimationFrame(() => {
                const target = availableList instanceof HTMLElement
                    ? availableList.querySelector(`[data-cm-account-join="${id}"]`)
                    : null;

                if (target instanceof HTMLElement && isElementVisible(target)) {
                    target.focus();
                } else if (eventsStatus instanceof HTMLElement) {
                    eventsStatus.focus();
                }
            });
        } catch (error) {
            setStatus(eventsStatus, error instanceof Error ? error.message : 'Не удалось отменить запись.', 'error');
        }
    };

    // -------------------------------------------------------------------------
    // Saved journals: add / remove
    // -------------------------------------------------------------------------
    const handleSavedRemove = (slug) => {
        setStatus(savedStatus, '');

        try {
            const added = toggleSavedJournal(slug);

            if (added) {
                return;
            }

            setStatus(savedStatus, 'Журнал удалён из избранного.', 'success');

            window.requestAnimationFrame(() => {
                if (savedSelect instanceof HTMLSelectElement && isElementVisible(savedSelect)) {
                    savedSelect.focus();
                }
            });
        } catch (error) {
            setStatus(savedStatus, error instanceof Error ? error.message : 'Не удалось убрать журнал из избранного.', 'error');
        }
    };

    if (savedForm instanceof HTMLFormElement) {
        savedForm.addEventListener('submit', (event) => {
            event.preventDefault();
            setStatus(savedStatus, '');

            const session = getSession();

            if (!session || !(savedSelect instanceof HTMLSelectElement)) {
                return;
            }

            const slug = savedSelect.value;
            const journal = journalBySlug.get(String(slug));

            if (!journal) {
                setStatus(savedStatus, 'Выберите журнал из списка.', 'error');
                return;
            }

            if (session.user.savedJournals.includes(slug)) {
                setStatus(savedStatus, 'Этот выпуск уже сохранён в избранном.', 'info');
                return;
            }

            try {
                toggleSavedJournal(slug);
                setStatus(savedStatus, `Выпуск «${journal.title}» добавлен в избранное.`, 'success');
            } catch (error) {
                setStatus(savedStatus, error instanceof Error ? error.message : 'Не удалось сохранить выпуск.', 'error');
            }
        });
    }

    // -------------------------------------------------------------------------
    // Profile submit
    // -------------------------------------------------------------------------
    if (profileForm instanceof HTMLFormElement) {
        profileForm.addEventListener('input', () => {
            if (formStatus instanceof HTMLElement && formStatus.dataset.state === 'error') {
                setStatus(formStatus, '');
            }
        });

        profileForm.addEventListener('submit', (event) => {
            event.preventDefault();
            setStatus(formStatus, '');

            const session = getSession();

            if (!session) {
                setStatus(formStatus, 'Сессия завершена. Войдите снова, чтобы сохранить изменения.', 'error');
                return;
            }

            if (!profileForm.reportValidity()) {
                return;
            }

            const fail = (message, field) => {
                setStatus(formStatus, message, 'error');

                if (field instanceof HTMLElement) {
                    field.focus();
                }
            };

            const fullName = fullNameField instanceof HTMLInputElement
                ? fullNameField.value.replace(/\s+/g, ' ').trim()
                : '';
            const primary = primarySelect instanceof HTMLSelectElement ? primarySelect.value : '';
            const secondary = secondarySelect instanceof HTMLSelectElement ? secondarySelect.value : '';
            const workplace = workplaceField instanceof HTMLInputElement ? workplaceField.value.trim() : '';
            const position = positionField instanceof HTMLInputElement ? positionField.value.trim() : '';

            // Upper bounds mirror the maxlength attributes (defence-in-depth).
            if (fullName.length < 2) {
                fail('Укажите фамилию, имя и отчество (не менее 2 символов).', fullNameField);
                return;
            }

            if (fullName.length > 100) {
                fail('Сократите ФИО до 100 символов.', fullNameField);
                return;
            }

            if (!specBySlug.has(primary)) {
                fail('Выберите основную специализацию из списка.', primarySelect);
                return;
            }

            if (secondary !== '' && !specBySlug.has(secondary)) {
                fail('Выберите смежную специализацию из списка или оставьте поле пустым.', secondarySelect);
                return;
            }

            if (secondary !== '' && secondary === primary) {
                fail('Смежная специализация должна отличаться от основной или оставаться пустой.', secondarySelect);
                return;
            }

            if (workplace.length > 150) {
                fail('Сократите название места работы до 150 символов.', workplaceField);
                return;
            }

            if (position.length > 100) {
                fail('Сократите название должности до 100 символов.', positionField);
                return;
            }

            try {
                updateUser({
                    fullName,
                    primarySpecialization: primary,
                    secondarySpecialization: secondary,
                    workplace,
                    position,
                    digest: {
                        weekly: digestWeekly instanceof HTMLInputElement ? digestWeekly.checked : false,
                        events: digestEvents instanceof HTMLInputElement ? digestEvents.checked : false,
                        library: digestLibrary instanceof HTMLInputElement ? digestLibrary.checked : false,
                    },
                });
                setStatus(formStatus, 'Изменения сохранены. Профиль и подпись в шапке сайта обновлены.', 'success');
            } catch (error) {
                setStatus(formStatus, error instanceof Error ? error.message : 'Не удалось сохранить изменения.', 'error');
            }
        });
    }

    // -------------------------------------------------------------------------
    // Delegated clicks: join, cancel, saved remove, certificate open
    // -------------------------------------------------------------------------
    root.addEventListener('click', (event) => {
        const join = event.target.closest('[data-cm-account-join]');

        if (join && root.contains(join)) {
            handleJoin(Number(join.getAttribute('data-cm-account-join')));
            return;
        }

        const cancel = event.target.closest('[data-cm-account-cancel]');

        if (cancel && root.contains(cancel)) {
            handleCancel(Number(cancel.getAttribute('data-cm-account-cancel')));
            return;
        }

        const savedRemove = event.target.closest('[data-cm-account-saved-remove]');

        if (savedRemove && root.contains(savedRemove)) {
            handleSavedRemove(savedRemove.getAttribute('data-cm-account-saved-remove') || '');
            return;
        }

        const certOpen = event.target.closest('[data-cm-cert-open]');

        if (certOpen && root.contains(certOpen)) {
            openCertificate(certOpen.getAttribute('data-cm-cert-open') || '', certOpen);
        }
    });

    // Initial render from localStorage.
    syncAccount(new CustomEvent('cm:session-change', { detail: { action: 'init' } }));
}
