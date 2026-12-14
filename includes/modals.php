<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Global modal layer. Phase 3 ships the doctor authentication dialog;
 * future phases append their own `cm-` blocks here.
 */
?>
<div class="cm-auth-modal" id="cm-auth-modal" data-cm-auth-modal hidden>
    <div class="cm-auth-modal__backdrop" data-cm-auth-close></div>

    <div
        class="cm-auth-modal__dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cm-auth-title"
        aria-describedby="cm-auth-note"
        tabindex="-1"
        data-cm-auth-dialog
    >
        <button class="cm-auth-modal__close" type="button" data-cm-auth-close aria-label="Закрыть окно">
            <svg class="cm-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                <path d="M4 4l12 12M16 4L4 16" stroke="currentColor" stroke-width="1.5"></path>
            </svg>
        </button>

        <p class="cm-auth-modal__eyebrow">CON-MED.RU</p>
        <h2 class="cm-auth-modal__title" id="cm-auth-title" data-cm-auth-title>Вход для специалистов</h2>
        <p class="cm-auth-modal__note" id="cm-auth-note" data-cm-auth-note>
            Доступ к профессиональным материалам открыт только для специалистов здравоохранения.
        </p>

        <div class="cm-auth-modal__tabs" role="tablist" aria-label="Вход или регистрация" data-cm-auth-tabs>
            <button
                class="cm-auth-modal__tab"
                type="button"
                role="tab"
                id="cm-auth-tab-login"
                aria-controls="cm-auth-panel-login"
                aria-selected="true"
                tabindex="0"
                data-cm-auth-tab="login"
            >Вход</button>
            <button
                class="cm-auth-modal__tab"
                type="button"
                role="tab"
                id="cm-auth-tab-register"
                aria-controls="cm-auth-panel-register"
                aria-selected="false"
                tabindex="-1"
                data-cm-auth-tab="register"
            >Регистрация</button>
        </div>

        <div
            class="cm-auth-modal__panel"
            id="cm-auth-panel-login"
            role="tabpanel"
            aria-labelledby="cm-auth-tab-login"
            data-cm-auth-panel="login"
        >
            <form class="cm-auth-form" action="#" method="post" data-cm-auth-form="login">
                <div class="cm-auth-form__demo">
                    <button class="cm-auth-form__demo-button" type="button" data-cm-auth-demo>
                        <svg class="cm-auth-form__demo-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
                            <path d="M9 1.75l1.9 4.1 4.45.55-3.3 3.05.86 4.4L9 11.7l-3.91 2.15.86-4.4-3.3-3.05 4.45-.55L9 1.75z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"></path>
                        </svg>
                        <span>Войти как демо-врач</span>
                    </button>
                    <p class="cm-auth-form__hint cm-auth-form__hint--demo">
                        Д-р Смирнов А.В. · Кардиология, Терапия · 18 ЗЕТ НМО — вход в один клик, без пароля
                    </p>
                </div>

                <p class="cm-auth-form__divider"><span>или по e-mail и паролю</span></p>

                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-login-email">E-mail или логин</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-login-email"
                        name="login"
                        type="text"
                        autocomplete="username"
                        maxlength="254"
                        required
                    >
                </div>

                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-login-password">Пароль</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-login-password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        maxlength="128"
                        required
                    >
                </div>

                <div class="cm-auth-form__row">
                    <label class="cm-auth-form__check">
                        <input type="checkbox" name="remember" value="1">
                        <span>Запомнить меня</span>
                    </label>
                    <button class="cm-auth-form__link" type="button" data-cm-auth-reset>Забыли пароль?</button>
                </div>

                <label class="cm-auth-form__check cm-auth-form__check--consent">
                    <input type="checkbox" name="professional" value="1" required>
                    <span>Информация предназначена только для профессионалов в области здравоохранения</span>
                </label>

                <button class="cm-auth-form__submit" type="submit">Войти</button>
                <p class="cm-auth-form__status" role="status" aria-live="polite" data-cm-auth-status="login"></p>
            </form>
        </div>

        <div
            class="cm-auth-modal__panel"
            id="cm-auth-panel-register"
            role="tabpanel"
            aria-labelledby="cm-auth-tab-register"
            data-cm-auth-panel="register"
            hidden
        >
            <form class="cm-auth-form" action="#" method="post" data-cm-auth-form="register">
                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-register-name">Фамилия, имя, отчество</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-register-name"
                        name="fullName"
                        type="text"
                        autocomplete="name"
                        minlength="2"
                        maxlength="100"
                        placeholder="Иванова Мария Сергеевна"
                        required
                    >
                </div>

                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-register-email">E-mail</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-register-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        maxlength="254"
                        required
                    >
                </div>

                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-register-password">Пароль</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-register-password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="128"
                        required
                    >
                    <span class="cm-auth-form__hint">Не менее 8 символов</span>
                </div>

                <label class="cm-auth-form__check cm-auth-form__check--consent">
                    <input type="checkbox" name="professional" value="1" required>
                    <span>Информация предназначена только для профессионалов в области здравоохранения</span>
                </label>

                <button class="cm-auth-form__submit" type="submit">Зарегистрироваться</button>
                <p class="cm-auth-form__status" role="status" aria-live="polite" data-cm-auth-status="register"></p>
            </form>
        </div>

        <div
            class="cm-auth-modal__panel"
            id="cm-auth-panel-reset"
            data-cm-auth-panel="reset"
            hidden
        >
            <form class="cm-auth-form" action="#" method="post" data-cm-auth-form="reset">
                <p class="cm-auth-form__intro">
                    Укажите e-mail, указанный при регистрации. Мы отправим ссылку для восстановления пароля.
                </p>

                <div class="cm-auth-form__field">
                    <label class="cm-auth-form__label" for="cm-auth-reset-email">E-mail</label>
                    <input
                        class="cm-auth-form__input"
                        id="cm-auth-reset-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        maxlength="254"
                        required
                    >
                </div>

                <button class="cm-auth-form__submit" type="submit">Отправить ссылку</button>
                <p class="cm-auth-form__status" role="status" aria-live="polite" data-cm-auth-status="reset"></p>
            </form>

            <button class="cm-auth-form__back" type="button" data-cm-auth-back>← Вернуться ко входу</button>
        </div>
    </div>
</div>
