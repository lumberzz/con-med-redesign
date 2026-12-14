/**
 * Contact form on the «О проекте» page.
 *
 * Native ES module, no dependencies:
 *   • client-side validation with inline Russian error messages
 *     (aria-invalid + aria-describedby), native constraints kept as a
 *     no-JS fallback;
 *   • live re-validation of fields the user has already touched;
 *   • character counter for the message field;
 *   • accessible success state with a reference number and
 *     «Отправить ещё одно обращение» reset.
 *
 * The prototype has no backend: a valid submission only renders the
 * success panel and never sends data anywhere.
 */

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const MIN_MESSAGE_LENGTH = 20;
const MAX_MESSAGE_LENGTH = 1200;
// Upper bounds mirrored from the `maxlength` attributes (defence-in-depth:
// form.noValidate = true relies on these validators, not on the browser).
const MAX_NAME_LENGTH = 100;
const MAX_SPECIALTY_LENGTH = 150;
const MAX_EMAIL_LENGTH = 254;

const VALIDATORS = {
    topic(value) {
        return value.trim() !== '' ? '' : 'Выберите тему обращения.';
    },
    name(value) {
        const length = value.trim().length;

        if (length < 2) {
            return 'Укажите фамилию, имя и отчество.';
        }

        if (length > MAX_NAME_LENGTH) {
            return `Сократите ФИО до ${MAX_NAME_LENGTH} символов.`;
        }

        return '';
    },
    specialty(value) {
        const length = value.trim().length;

        if (length < 2) {
            return 'Укажите специальность или должность.';
        }

        if (length > MAX_SPECIALTY_LENGTH) {
            return `Сократите название специальности до ${MAX_SPECIALTY_LENGTH} символов.`;
        }

        return '';
    },
    email(value) {
        const trimmed = value.trim();

        if (trimmed.length > MAX_EMAIL_LENGTH || !EMAIL_PATTERN.test(trimmed)) {
            return 'Укажите корректный e-mail, например name@example.ru.';
        }

        return '';
    },
    message(value) {
        const length = value.trim().length;

        if (length === 0) {
            return 'Напишите текст обращения.';
        }

        if (length < MIN_MESSAGE_LENGTH) {
            return `Опишите вопрос подробнее — не менее ${MIN_MESSAGE_LENGTH} символов.`;
        }

        if (length > MAX_MESSAGE_LENGTH) {
            return `Сократите текст обращения до ${MAX_MESSAGE_LENGTH} символов (сейчас ${length}).`;
        }

        return '';
    },
    consent(checked) {
        return checked ? '' : 'Необходимо согласие на обработку персональных данных.';
    },
};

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

function makeReference() {
    const now = new Date();
    const pad = (value) => String(value).padStart(2, '0');
    const date = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}`;
    const suffix = Math.random().toString(36).slice(2, 6).toUpperCase().padEnd(4, '0');

    return `CM-${date}-${suffix}`;
}

export function initContactForm() {
    const block = document.querySelector('[data-cm-contact-block]');

    if (!block) {
        return;
    }

    const form = block.querySelector('[data-cm-contact-form]');
    const success = block.querySelector('[data-cm-contact-success]');

    if (!form || !success) {
        return;
    }

    // JS takes over validation; without JS the native constraints still work.
    form.noValidate = true;

    const fields = Array.from(form.querySelectorAll('[data-cm-contact-field]'));
    const summary = form.querySelector('[data-cm-contact-summary]');
    const messageField = form.elements.namedItem('message');
    const counter = form.querySelector('[data-cm-contact-counter]');
    const successTitle = success.querySelector('[data-cm-contact-success-title]');
    const successTopic = success.querySelector('[data-cm-contact-success-topic]');
    const successEmail = success.querySelector('[data-cm-contact-success-email]');
    const successRef = success.querySelector('[data-cm-contact-success-ref]');
    const againButton = success.querySelector('[data-cm-contact-again]');

    let submitted = false;

    const errorFor = (field) => form.querySelector(`[data-cm-contact-error="${field.name}"]`);
    const wrapperFor = (field) => (field.type === 'checkbox'
        ? field.closest('.cm-contact-form__consent')
        : field.closest('.cm-contact-form__field'));
    const invalidClassFor = (field) => (field.type === 'checkbox'
        ? 'cm-contact-form__consent--invalid'
        : 'cm-contact-form__field--invalid');

    const validateField = (field) => {
        const validator = VALIDATORS[field.name];

        if (!validator) {
            return true;
        }

        const value = field.type === 'checkbox' ? field.checked : field.value;
        const message = validator(value);
        const error = errorFor(field);
        const wrapper = wrapperFor(field);

        if (error) {
            error.textContent = message;
            error.hidden = message === '';
        }

        if (message === '') {
            field.removeAttribute('aria-invalid');
        } else {
            field.setAttribute('aria-invalid', 'true');
        }

        if (wrapper) {
            wrapper.classList.toggle(invalidClassFor(field), message !== '');
        }

        return message === '';
    };

    const invalidCount = () => fields.filter((field) => field.getAttribute('aria-invalid') === 'true').length;

    const renderSummary = () => {
        if (!summary) {
            return;
        }

        const count = invalidCount();

        if (count === 0) {
            summary.hidden = true;
            summary.textContent = '';
            return;
        }

        summary.textContent = `Проверьте, пожалуйста, выделенные поля: осталось ${count} ${pluralRu(count, 'замечание', 'замечания', 'замечаний')}.`;
        summary.hidden = false;
    };

    const updateCounter = () => {
        if (!messageField || !counter) {
            return;
        }

        counter.textContent = `${messageField.value.length} / ${MAX_MESSAGE_LENGTH}`;
    };

    const clearField = (field) => {
        const error = errorFor(field);
        const wrapper = wrapperFor(field);

        field.removeAttribute('aria-invalid');

        if (error) {
            error.textContent = '';
            error.hidden = true;
        }

        if (wrapper) {
            wrapper.classList.remove(invalidClassFor(field));
        }
    };

    const showFormAgain = () => {
        success.hidden = true;
        form.hidden = false;
        submitted = false;

        form.reset();
        fields.forEach(clearField);
        updateCounter();

        if (summary) {
            summary.hidden = true;
            summary.textContent = '';
        }

        const topicField = form.elements.namedItem('topic');

        if (topicField instanceof HTMLElement) {
            topicField.focus();
        }
    };

    fields.forEach((field) => {
        const eventName = field.type === 'checkbox' || field.tagName === 'SELECT' ? 'change' : 'input';

        field.addEventListener(eventName, () => {
            if (field === messageField) {
                updateCounter();
            }

            if (submitted || field.getAttribute('aria-invalid') === 'true') {
                validateField(field);

                if (submitted) {
                    renderSummary();
                }
            }
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submitted = true;

        // Validate every field (not just the first invalid one) so all errors
        // are shown at once and the summary reports the exact count.
        const firstInvalid = fields.filter((field) => !validateField(field))[0];

        if (firstInvalid) {
            renderSummary();

            if (firstInvalid instanceof HTMLElement) {
                firstInvalid.focus();
            }

            return;
        }

        if (summary) {
            summary.hidden = true;
            summary.textContent = '';
        }

        const topicField = form.elements.namedItem('topic');
        const emailField = form.elements.namedItem('email');
        const topicLabel = topicField instanceof HTMLSelectElement && topicField.selectedIndex >= 0
            ? topicField.options[topicField.selectedIndex].textContent.trim()
            : '';

        if (successTopic) {
            successTopic.textContent = topicLabel;
        }

        if (successEmail) {
            successEmail.textContent = emailField instanceof HTMLInputElement ? emailField.value.trim() : '';
        }

        if (successRef) {
            successRef.textContent = makeReference();
        }

        form.hidden = true;
        success.hidden = false;

        if (successTitle instanceof HTMLElement) {
            successTitle.focus();
        }
    });

    if (againButton) {
        againButton.addEventListener('click', showFormAgain);
    }

    updateCounter();
}
