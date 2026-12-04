/**
 * Gestion universelle des onglets (Core 299ko EVO)
 * Compatible avec :
 * - [role="tablist"] > [data-tab] / [role="tab"]
 * - .profile-tabs-nav > .profile-tab-button[data-tab]
 * - Navigation par URL ?tab=... ou hash #...
 */
(function () {
    'use strict';

    function initTabs() {
        var navs = document.querySelectorAll('[role="tablist"], .profile-tabs-nav, .tabs');
        if (!navs.length) return;

        navs.forEach(function (nav) {
            var buttons = Array.prototype.slice.call(nav.querySelectorAll('[data-tab]'));
            if (!buttons.length) return;

            var container = nav.closest('.user-profile, .profile-container, main, #container, body') || document;

            function getPanel(key) {
                return document.getElementById(key) || 
                       document.getElementById('tab-' + key) ||
                       container.querySelector('.profile-tab-content#tab-' + key) ||
                       container.querySelector('[role="tabpanel"]#tab-' + key) ||
                       container.querySelector('.profile-tab-content#' + key);
            }

            function activateTab(key, pushHistory) {
                var targetBtn = buttons.filter(function (b) {
                    return b.getAttribute('data-tab') === key;
                })[0];

                if (!targetBtn) return false;

                // Met à jour les boutons
                buttons.forEach(function (btn) {
                    var isCurrent = btn === targetBtn;
                    btn.classList.toggle('active', isCurrent);
                    btn.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
                    btn.setAttribute('tabindex', isCurrent ? '0' : '-1');
                });

                // Met à jour tous les panneaux du conteneur
                var allPanels = container.querySelectorAll('.profile-tab-content, [role="tabpanel"]');
                var targetPanel = getPanel(key);

                if (allPanels.length > 0 && targetPanel) {
                    allPanels.forEach(function (panel) {
                        var isCurrentPanel = (panel === targetPanel);
                        panel.classList.toggle('active', isCurrentPanel);
                        if (isCurrentPanel) {
                            panel.removeAttribute('hidden');
                            panel.style.display = 'block';
                        } else {
                            panel.setAttribute('hidden', 'hidden');
                            panel.style.display = 'none';
                        }
                    });
                }

                if (pushHistory && window.history && history.pushState) {
                    var url = new URL(window.location.href);
                    url.searchParams.set('tab', key);
                    url.hash = '';
                    history.pushState({ tab: key }, '', url.toString());
                }

                return true;
            }

            buttons.forEach(function (btn, index) {
                btn.addEventListener('click', function (e) {
                    if (btn.tagName === 'A' && btn.getAttribute('href') && !btn.getAttribute('href').startsWith('#') && !btn.getAttribute('data-tab')) {
                        return;
                    }
                    e.preventDefault();
                    var key = btn.getAttribute('data-tab');
                    if (key) {
                        activateTab(key, true);
                    }
                });

                btn.addEventListener('keydown', function (e) {
                    var next = null;
                    if (e.key === 'ArrowRight') next = buttons[(index + 1) % buttons.length];
                    else if (e.key === 'ArrowLeft') next = buttons[(index - 1 + buttons.length) % buttons.length];
                    if (next) {
                        e.preventDefault();
                        next.focus();
                        var key = next.getAttribute('data-tab');
                        if (key) activateTab(key, true);
                    }
                });
            });

            // Sélection initiale
            var params = new URLSearchParams(window.location.search);
            var initial = params.get('tab') || (window.location.hash ? window.location.hash.substring(1).replace('tab-', '') : '');
            if (initial && getPanel(initial)) {
                activateTab(initial, false);
            } else if (buttons[0] && buttons[0].getAttribute('data-tab')) {
                // Initialise l'état caché des autres panneaux par sécurité
                var firstKey = buttons[0].getAttribute('data-tab');
                activateTab(firstKey, false);
            }
        });

        window.addEventListener('popstate', function () {
            var q = new URLSearchParams(window.location.search).get('tab');
            if (q) {
                var btn = document.querySelector('[data-tab="' + q + '"]');
                if (btn) btn.click();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTabs);
    } else {
        initTabs();
    }
})();
