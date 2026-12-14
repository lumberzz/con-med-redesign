/**
 * Client-side demo session for CON-MED.RU specialists.
 *
 * The prototype has no backend, so authentication, the doctor profile and the
 * personal activity (registrations, viewed broadcasts, NMO certificates,
 * favourite journals, digest settings) live in localStorage:
 *   • cm_conmed_session_v1  — active demo session (authenticated + profile)
 *   • cm_conmed_accounts_v1 — accounts registered on this device (demo only)
 *
 * Passwords of locally registered accounts are stored as SHA-256 hashes, but
 * localStorage is NOT a secure credential store: the module exists purely to
 * demonstrate the UI flow and must be replaced by a server API in production.
 *
 * Every mutation writes storage and dispatches `cm:session-change` on document
 * so independent modules (header, auth modal, account, webinar player) stay in
 * sync without reloads.
 */

export const SESSION_KEY = 'cm_conmed_session_v1';
export const ACCOUNTS_KEY = 'cm_conmed_accounts_v1';
export const SESSION_EVENT = 'cm:session-change';

const DEMO_CERTIFICATES = ['cert-01', 'cert-02', 'cert-03', 'cert-04', 'cert-05'];
const MAX_TEXT = 200;
const MAX_ENTRIES = 50;

function pad2(value) {
    return String(value).padStart(2, '0');
}

function isoDaysAgo(days) {
    const date = new Date(Date.now() - days * 24 * 60 * 60 * 1000);

    return date.toISOString();
}

function uniqueIds(list, max = MAX_ENTRIES) {
    const source = Array.isArray(list) ? list : [];
    const result = [];

    source.forEach((value) => {
        const id = Number(value);

        if (Number.isInteger(id) && id > 0 && !result.includes(id)) {
            result.push(id);
        }
    });

    return result.slice(0, max);
}

function uniqueSlugs(list, max = MAX_ENTRIES) {
    const source = Array.isArray(list) ? list : [];
    const result = [];

    source.forEach((value) => {
        if (typeof value === 'string' && /^[a-z0-9-]{1,80}$/.test(value) && !result.includes(value)) {
            result.push(value);
        }
    });

    return result.slice(0, max);
}

function shortText(value, max = MAX_TEXT) {
    return typeof value === 'string' ? value.slice(0, max) : '';
}

function normalizeDigest(raw) {
    const source = raw && typeof raw === 'object' ? raw : {};

    return {
        weekly: source.weekly !== false,
        events: source.events !== false,
        library: Boolean(source.library),
    };
}

function normalizeViewed(raw) {
    const source = Array.isArray(raw) ? raw : [];
    const result = [];
    const seen = new Set();

    source.forEach((entry) => {
        const id = Number(entry && typeof entry === 'object' ? entry.id : entry);

        if (!Number.isInteger(id) || id <= 0 || seen.has(id)) {
            return;
        }

        seen.add(id);
        result.push({
            id,
            viewedAt: shortText(entry && typeof entry === 'object' ? entry.viewedAt : '', 40),
        });
    });

    return result.slice(0, MAX_ENTRIES);
}

export function normalizeUser(raw) {
    if (!raw || typeof raw !== 'object') {
        return null;
    }

    const fullName = shortText(raw.fullName, 100).replace(/\s+/g, ' ').trim();

    if (fullName === '') {
        return null;
    }

    const certificates = Array.isArray(raw.certificates)
        ? raw.certificates.filter((id) => typeof id === 'string' && DEMO_CERTIFICATES.includes(id))
        : [];

    return {
        id: shortText(raw.id, 40),
        doctorId: shortText(raw.doctorId, 40),
        snils: shortText(raw.snils, 40),
        fullName,
        email: shortText(raw.email, 254),
        primarySpecialization: shortText(raw.primarySpecialization, 80),
        secondarySpecialization: shortText(raw.secondarySpecialization, 80),
        workplace: shortText(raw.workplace, 150).trim(),
        position: shortText(raw.position, 100).trim(),
        registered: uniqueIds(raw.registered),
        viewed: normalizeViewed(raw.viewed),
        savedJournals: uniqueSlugs(raw.savedJournals),
        certificates: [...new Set(certificates)],
        digest: normalizeDigest(raw.digest),
        demo: Boolean(raw.demo),
        createdAt: shortText(raw.createdAt, 40),
    };
}

function readJson(key, fallback) {
    try {
        const raw = window.localStorage.getItem(key);

        if (!raw) {
            return fallback;
        }

        const parsed = JSON.parse(raw);

        return parsed ?? fallback;
    } catch {
        return fallback;
    }
}

function writeJson(key, value) {
    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        throw new Error('Не удалось сохранить данные: локальное хранилище браузера недоступно.');
    }
}

function emitSession(session, action = 'sync', extra = {}) {
    document.dispatchEvent(new CustomEvent(SESSION_EVENT, {
        detail: { session, action, ...extra },
    }));
}

function makeDemoUser() {
    return {
        id: 'DOC-2417-8801',
        doctorId: '77-2417-8801',
        snils: '123-456-789 00',
        fullName: 'Смирнов Алексей Викторович',
        email: 'a.smirnov@demo.con-med.ru',
        primarySpecialization: 'kardiologiya',
        secondarySpecialization: 'terapiya',
        workplace: 'Городская клиническая больница № 1, кардиологическое отделение',
        position: 'Врач-кардиолог',
        registered: [3352266, 3335354],
        viewed: [
            { id: 3355979, viewedAt: isoDaysAgo(3) },
            { id: 3355487, viewedAt: isoDaysAgo(9) },
        ],
        savedJournals: [
            'klinicheskiy-razbor-v-obshchey-meditsine',
            'focus-endokrinologiya',
        ],
        certificates: [...DEMO_CERTIFICATES],
        digest: { weekly: true, events: true, library: false },
        demo: true,
        createdAt: new Date().toISOString(),
    };
}

function randomId(prefix) {
    const bytes = new Uint8Array(3);

    if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
        window.crypto.getRandomValues(bytes);
    } else {
        bytes[0] = Math.floor(Math.random() * 256);
        bytes[1] = Math.floor(Math.random() * 256);
        bytes[2] = Math.floor(Math.random() * 256);
    }

    return `${prefix}-${Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('').toUpperCase()}`;
}

/**
 * @returns {{version: number, authenticated: true, user: object}|null}
 */
export function getSession() {
    const raw = readJson(SESSION_KEY, null);

    if (!raw || typeof raw !== 'object' || raw.authenticated !== true) {
        return null;
    }

    const user = normalizeUser(raw.user);

    if (!user) {
        return null;
    }

    return { version: 1, authenticated: true, user };
}

export function isAuthenticated() {
    return getSession() !== null;
}

function saveSession(user) {
    const session = { version: 1, authenticated: true, user: normalizeUser(user) };

    writeJson(SESSION_KEY, session);

    return session;
}

function readAccounts() {
    const raw = readJson(ACCOUNTS_KEY, []);

    return Array.isArray(raw)
        ? raw.filter((account) => account && typeof account === 'object' && typeof account.email === 'string')
        : [];
}

function normalizeEmail(email) {
    return String(email || '').trim().toLowerCase().slice(0, 254);
}

async function hashPassword(password) {
    const value = String(password || '');

    if (window.crypto && window.crypto.subtle && typeof TextEncoder === 'function') {
        const digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(value));

        return `sha256:${Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, '0')).join('')}`;
    }

    // Insecure-context fallback (e.g. file://): deterministic non-cryptographic hash.
    let h1 = 0xdeadbeef ^ value.length;
    let h2 = 0x41c6ce57 ^ value.length;

    for (let i = 0; i < value.length; i += 1) {
        const code = value.charCodeAt(i);
        h1 = Math.imul(h1 ^ code, 2654435761);
        h2 = Math.imul(h2 ^ code, 1597334677);
    }

    h1 = Math.imul(h1 ^ (h1 >>> 16), 2246822507) ^ Math.imul(h2 ^ (h2 >>> 13), 3266489909);
    h2 = Math.imul(h2 ^ (h2 >>> 16), 2246822507) ^ Math.imul(h1 ^ (h1 >>> 13), 3266489909);

    return `local:${(h2 >>> 0).toString(16).padStart(8, '0')}${(h1 >>> 0).toString(16).padStart(8, '0')}`;
}

/**
 * One-click demo login as Д-р Смирнов А.В.
 */
export function loginDemo() {
    const session = saveSession(makeDemoUser());

    emitSession(session, 'login', { demo: true });

    return session;
}

/**
 * Sign in with an account registered on this device.
 *
 * @param {string} email
 * @param {string} password
 */
export async function login(email, password) {
    const normalizedEmail = normalizeEmail(email);
    const accounts = readAccounts();
    const account = accounts.find((item) => normalizeEmail(item.email) === normalizedEmail);

    if (!account) {
        throw new Error('Аккаунт с таким e-mail не найден на этом устройстве. Зарегистрируйтесь или войдите как демо-врач.');
    }

    const hash = await hashPassword(password);

    if (account.passwordHash !== hash) {
        throw new Error('Неверный пароль. Проверьте раскладку клавиатуры и попробуйте ещё раз.');
    }

    const user = normalizeUser(account.user);

    if (!user) {
        throw new Error('Не удалось прочитать профиль специалиста. Зарегистрируйтесь заново.');
    }

    const session = saveSession(user);

    emitSession(session, 'login');

    return session;
}

/**
 * Register a specialist on this device and sign them in immediately.
 *
 * @param {{fullName: string, email: string, password: string}} payload
 */
export async function register(payload) {
    const email = normalizeEmail(payload && payload.email);
    const fullName = shortText(payload && payload.fullName, 100).replace(/\s+/g, ' ').trim();
    const password = String((payload && payload.password) || '');

    if (fullName.length < 2) {
        throw new Error('Укажите фамилию, имя и отчество.');
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
        throw new Error('Укажите корректный e-mail, например name@example.ru.');
    }

    if (password.length < 8) {
        throw new Error('Пароль должен содержать не менее 8 символов.');
    }

    const accounts = readAccounts();

    if (accounts.some((item) => normalizeEmail(item.email) === email)) {
        throw new Error('Аккаунт с таким e-mail уже зарегистрирован на этом устройстве. Выполните вход.');
    }

    const user = normalizeUser({
        id: randomId('DOC'),
        doctorId: randomId('ID'),
        snils: '',
        fullName,
        email,
        primarySpecialization: '',
        secondarySpecialization: '',
        workplace: '',
        position: '',
        registered: [],
        viewed: [],
        savedJournals: [],
        certificates: [],
        digest: { weekly: true, events: true, library: false },
        demo: false,
        createdAt: new Date().toISOString(),
    });

    const passwordHash = await hashPassword(password);

    accounts.push({ email, passwordHash, user });
    writeJson(ACCOUNTS_KEY, accounts);

    const session = saveSession(user);

    emitSession(session, 'register');

    return session;
}

export function logout() {
    try {
        window.localStorage.removeItem(SESSION_KEY);
    } catch {
        // Storage is unavailable — there is nothing to clear.
    }

    emitSession(null, 'logout');
}

/**
 * Merge a patch into the active profile and persist it.
 *
 * @param {object} patch
 */
export function updateUser(patch) {
    const session = getSession();

    if (!session) {
        throw new Error('Сессия завершена. Войдите снова, чтобы сохранить изменения.');
    }

    const updated = normalizeUser({ ...session.user, ...patch });

    if (!updated) {
        throw new Error('Проверьте корректность заполнения профиля.');
    }

    const next = saveSession(updated);

    emitSession(next, 'profile');

    return next;
}

export function isRegistered(eventId) {
    const session = getSession();
    const id = Number(eventId);

    return Boolean(session && Number.isInteger(id) && session.user.registered.includes(id));
}

/**
 * Add or remove an event from «Мои мероприятия».
 *
 * @returns {boolean} new registration state
 */
export function toggleRegistration(eventId) {
    const session = getSession();
    const id = Number(eventId);

    if (!session) {
        throw new Error('Войдите, чтобы управлять списком мероприятий.');
    }

    if (!Number.isInteger(id) || id <= 0) {
        throw new Error('Некорректный идентификатор мероприятия.');
    }

    const registered = [...session.user.registered];
    const index = registered.indexOf(id);
    const added = index === -1;

    if (added) {
        registered.unshift(id);
    } else {
        registered.splice(index, 1);
    }

    const next = saveSession({ ...session.user, registered });

    emitSession(next, 'registration', { eventId: id, added });

    return added;
}

export function hasViewed(eventId) {
    const session = getSession();
    const id = Number(eventId);

    return Boolean(session && Number.isInteger(id) && session.user.viewed.some((entry) => entry.id === id));
}

/**
 * Record a broadcast in the viewing history (called when the video starts).
 */
export function markViewed(eventId) {
    const session = getSession();
    const id = Number(eventId);

    if (!session || !Number.isInteger(id) || id <= 0) {
        return false;
    }

    if (session.user.viewed.some((entry) => entry.id === id)) {
        return false;
    }

    const viewed = [{ id, viewedAt: new Date().toISOString() }, ...session.user.viewed];
    const next = saveSession({ ...session.user, viewed });

    emitSession(next, 'viewed', { eventId: id });

    return true;
}

/**
 * Toggle a MED-LIBRARY journal issue in «Избранное».
 *
 * @returns {boolean} new saved state
 */
export function toggleSavedJournal(slug) {
    const session = getSession();

    if (!session) {
        throw new Error('Войдите, чтобы сохранять журналы в избранное.');
    }

    const value = shortText(slug, 80);

    if (!/^[a-z0-9-]+$/.test(value)) {
        throw new Error('Некорректный идентификатор журнала.');
    }

    const saved = [...session.user.savedJournals];
    const index = saved.indexOf(value);
    const added = index === -1;

    if (added) {
        saved.unshift(value);
    } else {
        saved.splice(index, 1);
    }

    const next = saveSession({ ...session.user, savedJournals: saved });

    emitSession(next, 'saved-journals', { slug: value, added });

    return added;
}

/**
 * «Смирнов Алексей Викторович» → «Смирнов А.В.»
 */
export function formatShortName(fullName) {
    const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return 'Специалист';
    }

    if (parts.length === 1) {
        return parts[0].slice(0, 22);
    }

    const initials = parts
        .slice(1, 3)
        .map((part) => `${part.charAt(0).toLocaleUpperCase('ru-RU')}.`)
        .join('');

    return `${parts[0]} ${initials}`.slice(0, 34);
}

export function getInitials(fullName) {
    const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean).slice(0, 2);

    if (parts.length === 0) {
        return 'С';
    }

    return parts.map((part) => part.charAt(0).toLocaleUpperCase('ru-RU')).join('');
}

/**
 * Keep several open tabs in sync when another tab changes the session.
 */
export function initSessionSync() {
    window.addEventListener('storage', (event) => {
        if (event.key === SESSION_KEY || event.key === null) {
            emitSession(getSession(), 'sync');
        }
    });
}
