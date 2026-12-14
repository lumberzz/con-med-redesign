/**
 * Sticky «На этой странице» navigation on the «О проекте» page.
 *
 * Scroll-spy without dependencies: marks the link of the section currently
 * in view with aria-current="location" (and removes it from the others).
 * Smooth scrolling itself is handled by CSS (scroll-behavior + reduced-motion).
 */
export function initAboutNav() {
    const nav = document.querySelector('[data-cm-about-nav]');

    if (!nav) {
        return;
    }

    const links = Array.from(nav.querySelectorAll('.cm-about-nav__link[href^="#"]'));
    const entries = links
        .map((link) => {
            const id = link.getAttribute('href').slice(1);
            const section = id ? document.getElementById(id) : null;

            return section ? { link, section } : null;
        })
        .filter(Boolean);

    if (entries.length === 0) {
        return;
    }

    // Distance from the viewport top at which a section counts as current.
    const OFFSET = 128;
    let frame = null;

    const setCurrent = (activeLink) => {
        links.forEach((link) => {
            if (link === activeLink) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const update = () => {
        frame = null;

        const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
        let current = entries[0];

        if (atBottom) {
            current = entries[entries.length - 1];
        } else {
            entries.forEach((entry) => {
                if (entry.section.getBoundingClientRect().top <= OFFSET) {
                    current = entry;
                }
            });
        }

        setCurrent(current.link);
    };

    const requestUpdate = () => {
        if (frame === null) {
            frame = window.requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate);
    window.addEventListener('hashchange', requestUpdate);
    window.addEventListener('load', requestUpdate, { once: true });

    update();
}
