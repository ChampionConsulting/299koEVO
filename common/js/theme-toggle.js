/* theme-toggle.js
   - gère 3 états : 'auto' (suivre le système), 'dark', 'light'
   - persiste le choix dans localStorage sous la clé 'user-theme'
   - applique une classe sur <body> : theme-dark ou theme-light (ou aucune classe pour 'auto')
   - réagit aux changements de préférence système quand l'état est 'auto'
*/

(function () {
    const THEME_KEY = 'theme_preference'; // clé localStorage compatible avec l'existant
    const DEFAULT_THEME = (document.documentElement && document.documentElement.getAttribute('data-default-theme')) || 'auto';
    // IDs utilisés dans le layout (à adapter si besoin)
    let toggleBtn = null;
    const mq = window.matchMedia('(prefers-color-scheme: dark)');

    // Application immédiate avant le rendu complet du DOM pour éliminer tout flash
    try {
        const earlySaved = (document.cookie.match(/(?:^|; )theme=([^;]*)/) || [])[1] || localStorage.getItem(THEME_KEY) || DEFAULT_THEME;
        const isDark = (earlySaved === 'dark') || (earlySaved === 'auto' && mq.matches);
        const html = document.documentElement;
        if (isDark) {
            html.setAttribute('data-theme', 'dark');
            html.classList.add('theme-dark');
            html.classList.remove('theme-light');
        } else if (earlySaved === 'light') {
            html.setAttribute('data-theme', 'light');
            html.classList.add('theme-light');
            html.classList.remove('theme-dark');
        }
    } catch(e) {}

    // Applique l'état sur le DOM (ajoute/enlève classes sur <body> et <html>)
    function applyTheme(theme) {
        const body = document.body;
        const html = document.documentElement;
        if (!body) return;

        // Retire toutes classes "forcées"
        body.classList.remove('theme-dark', 'theme-light');
        if (html) {
            html.classList.remove('theme-dark', 'theme-light');
        }

        if (theme === 'dark') {
            body.classList.add('theme-dark');
            if (html) {
                html.classList.add('theme-dark');
                html.setAttribute('data-theme', 'dark');
            }
        } else if (theme === 'light') {
            body.classList.add('theme-light');
            if (html) {
                html.classList.add('theme-light');
                html.setAttribute('data-theme', 'light');
            }
        } else {
            // 'auto'
            const prefersDark = mq.matches;
            if (html) {
                html.setAttribute('data-theme', prefersDark ? 'dark' : 'light');
                html.classList.add(prefersDark ? 'theme-dark' : 'theme-light');
            }
            body.classList.add(prefersDark ? 'theme-dark' : 'theme-light');
        }
        updateToggleUI(theme);
    }

    // Met à jour l'UI du bouton pour indiquer l'état
    function updateToggleUI(theme) {
        // Mise à jour des boutons segmentés [data-theme-value] (ex: Ebene, DesktopOS)
        const segmentedBtns = document.querySelectorAll('[data-theme-value]');
        segmentedBtns.forEach(btn => {
            const isActive = btn.dataset.themeValue === theme;
            btn.setAttribute('aria-checked', String(isActive));
            btn.classList.toggle('is-active', isActive);
            btn.classList.toggle('active', isActive);
        });

        // Mise à jour de l'indicateur glissant dans les conteneurs .theme-toggle
        document.querySelectorAll('.theme-toggle').forEach(container => {
            const indicator = container.querySelector('.theme-toggle-indicator');
            const activeBtn = container.querySelector('[data-theme-value="' + theme + '"]');
            if (indicator && activeBtn) {
                indicator.style.left = activeBtn.offsetLeft + 'px';
                indicator.style.width = activeBtn.offsetWidth + 'px';
            }
        });

        if (!toggleBtn) return;

        // Gestion checkbox (si c'est un input type checkbox comme dans profile.tpl)
        if (toggleBtn.type === 'checkbox') {
            const isDark = (theme === 'dark') || (theme === 'auto' && mq.matches);
            toggleBtn.checked = isDark;
            return;
        }

        // Gestion bouton simple (si c'est un <button> ou <a>)
        toggleBtn.setAttribute('aria-pressed', String(theme !== 'auto'));
        toggleBtn.dataset.state = theme;

        const effectiveDark = (theme === 'dark') || (theme === 'auto' && mq.matches);

        // Optionnel : icône/texte si existent
        const themeIcon = document.getElementById('theme-icon');
        const themeLabel = document.getElementById('theme-label');
        if (themeIcon) {
            const iconEl = themeIcon.querySelector('i');
            if (iconEl) {
                iconEl.className = (theme === 'dark') ? 'fa-solid fa-moon' : (theme === 'light') ? 'fa-solid fa-sun' : 'fa-solid fa-circle-half-stroke';
            } else {
                themeIcon.textContent = (theme === 'dark') ? '🌙' : (theme === 'light') ? '☀️' : '🌓';
            }
        }
        if (themeLabel) {
            themeLabel.textContent = '';
        }
        const modeLabel = (theme === 'dark') ? 'Sombre' : (theme === 'light') ? 'Clair' : 'Auto';
        toggleBtn.setAttribute('title', 'Mode : ' + modeLabel + ' (Cliquer pour changer)');
        toggleBtn.setAttribute('aria-label', 'Mode : ' + modeLabel);
    }

    // Sauvegarde la préférence et l'applique
    function setTheme(theme) {
        localStorage.setItem(THEME_KEY, theme);
        document.cookie = "theme=" + theme + "; path=/; max-age=31536000; samesite=lax"; // Sync cookie pour PHP
        applyTheme(theme);

        // Appel AJAX optionnel pour sauvegarder en BDD si logué (gardé pour compatibilité)
        if (window.saveThemePreference && typeof window.saveThemePreference === 'function') {
            window.saveThemePreference(theme);
        }
    }

    // Lecture initiale au chargement
    function init() {
        toggleBtn = document.getElementById('theme-toggle-btn') || document.getElementById('theme-toggle');

        const saved = localStorage.getItem(THEME_KEY) || DEFAULT_THEME;
        applyTheme(saved);

        // Si l'utilisateur est en 'auto', on veut écouter les changements système
        mq.addEventListener('change', () => {
            const current = localStorage.getItem(THEME_KEY) || DEFAULT_THEME;
            if (current === 'auto') {
                applyTheme('auto'); // déclenche relecture via CSS :prefers-color-scheme
            }
        });

        // Gestion des boutons segmentés [data-theme-value] (ex: Ebene, DesktopOS)
        document.querySelectorAll('[data-theme-value]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const val = btn.dataset.themeValue;
                if (val) {
                    setTheme(val);
                }
            });
        });

        // Gestion du clic bouton unique : bascule immédiate entre le mode visuel courant (clair <-> sombre)
        if (toggleBtn) {
            if (toggleBtn.tagName === 'INPUT' && toggleBtn.type === 'checkbox') {
                toggleBtn.addEventListener('change', () => {
                    const next = toggleBtn.checked ? 'dark' : 'light';
                    setTheme(next);
                });
            } else {
                toggleBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const activeAttr = document.documentElement.getAttribute('data-theme');
                    const isCurrentlyDark = activeAttr === 'dark' || document.documentElement.classList.contains('theme-dark');
                    const next = isCurrentlyDark ? 'light' : 'dark';
                    setTheme(next);
                    document.dispatchEvent(new CustomEvent('evo:theme-changed', { detail: { theme: next } }));
                });
            }
        }
    }

    // Exécution initiale
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
