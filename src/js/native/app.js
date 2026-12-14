/**
 * CON-MED.RU — native JavaScript entry point.
 *
 * Modules are dependency-free ES modules. jQuery is never imported here;
 * src/js/jquery is reserved for third-party legacy plugins only.
 */
import { initAboutNav } from './about-nav.js';
import { initAccount } from './account.js';
import { initAudioPlayer } from './audio-player.js';
import { initAuthModal } from './auth-modal.js';
import { initConferencesFilter } from './conferences-filter.js';
import { initContactForm } from './contact-form.js';
import { initHeader } from './header.js';
import { initPodcastsFilter } from './podcasts-filter.js';
import { initSessionSync } from './session.js';
import { initTabs } from './tabs.js';
import { initWebinarDetail } from './webinar-detail.js';

(() => {
    'use strict';

    document.documentElement.classList.add('cm-has-js');

    initSessionSync();
    initHeader();
    initAuthModal();
    initTabs();
    initConferencesFilter();
    initAboutNav();
    initContactForm();
    initWebinarDetail();
    initPodcastsFilter();
    initAudioPlayer();
    initAccount();
})();
