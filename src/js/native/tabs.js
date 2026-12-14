/**
 * Accessible tab switcher for native ARIA tabs.
 *
 * Markup contract:
 *   <div data-cm-tabs>
 *     <button role="tab" aria-selected="true" aria-controls="panel-id">…
 *     <div role="tabpanel" id="panel-id">…
 *
 * Supports mouse/touch, ←/→, Home and End; keeps a single tab in the
 * tab order (roving tabindex) and toggles the panels' [hidden] attribute.
 */
export function initTabs() {
    const roots = document.querySelectorAll('[data-cm-tabs]');

    roots.forEach((root) => {
        const tabs = Array.from(root.querySelectorAll('[role="tab"]'));

        if (tabs.length === 0) {
            return;
        }

        const panels = new Map();

        tabs.forEach((tab) => {
            const controls = tab.getAttribute('aria-controls');
            const panel = controls ? document.getElementById(controls) : null;

            if (panel) {
                panels.set(tab, panel);
            }
        });

        if (panels.size === 0) {
            return;
        }

        const activate = (nextTab, moveFocus) => {
            tabs.forEach((tab) => {
                const selected = tab === nextTab;
                const panel = panels.get(tab);

                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                tab.tabIndex = selected ? 0 : -1;

                if (panel) {
                    panel.hidden = !selected;
                }
            });

            if (moveFocus) {
                nextTab.focus();
            }
        };

        const initial = tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') ?? tabs[0];
        activate(initial, false);

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                activate(tab, false);
            });

            tab.addEventListener('keydown', (event) => {
                let nextIndex = null;

                if (event.key === 'ArrowRight') {
                    nextIndex = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft') {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabs.length - 1;
                }

                if (nextIndex === null) {
                    return;
                }

                event.preventDefault();
                activate(tabs[nextIndex], true);
            });
        });
    });
}
