/**
 * CON-MED.RU — native JavaScript entry point.
 *
 * Modules are dependency-free ES modules. jQuery is never imported here;
 * src/js/jquery is reserved for third-party legacy plugins only.
 */
import { initAboutNav } from './about-nav.js';
import { initAuthModal } from './auth-modal.js';
import { initConferencesFilter } from './conferences-filter.js';
import { initContactForm } from './contact-form.js';
import { initHeader } from './header.js';
import { initTabs } from './tabs.js';

(() => {
    'use strict';

    document.documentElement.classList.add('cm-has-js');

    initHeader();
    initAuthModal();
    initTabs();
    initConferencesFilter();
    initAboutNav();
    initContactForm();
})();
