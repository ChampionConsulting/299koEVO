/**
 * Theme Customizer Studio UX Enhancements (299ko EVO)
 * - Undo / Redo history stack
 * - Unsaved changes indicator + beforeunload guard
 * - Collapsible left panel toggle
 * - Visual SVG cards for page_shell_mode & page_hero_style
 * - Live typography specimen preview
 * - Live Announcement Bar mini-preview
 * - Collapsible accordions for the Content tab (34 fields)
 * - Quick harmonic color swatches in 2D color picker + Theme/Custom state indicator
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('evoCustomizerForm');
        if (!form) return;

        // 1. STUDIO PLEIN ÉCRAN À BARRE HORIZONTALE SUPÉRIEURE + TIROIR FLOTTANT RÉTRACTABLE
        var wrap = document.querySelector('.customizer-admin-wrap');
        var topbar = document.querySelector('.cust-studio-topbar');
        var tabsNav = document.querySelector('.cust-tabs-nav');
        var grid = document.querySelector('.customizer-grid');
        var collapseBtn = document.getElementById('custBtnCollapsePanel');

        if (wrap) {
            wrap.classList.add('cust-fullscreen-studio');
            document.body.classList.add('evo-studio-fullscreen-active');
        }
        if (topbar && tabsNav) {
            topbar.insertBefore(tabsNav, topbar.children[1] || null);
            tabsNav.classList.add('cust-top-horiz-nav');
        }
        if (form && !form.querySelector('.cust-drawer-head')) {
            var dHead = document.createElement('div');
            dHead.className = 'cust-drawer-head';
            dHead.innerHTML = '<span><i class="fa-solid fa-sliders"></i> Réglages de la catégorie</span>' +
                '<button type="button" class="cust-drawer-close" title="Masquer ce panneau (Échap)"><i class="fa-solid fa-xmark"></i></button>';
            form.insertBefore(dHead, form.firstChild);
            dHead.querySelector('.cust-drawer-close').addEventListener('click', function () {
                if (grid) grid.classList.add('is-panel-collapsed');
                window.dispatchEvent(new Event('resize'));
            });
        }
        if (tabsNav && grid) {
            tabsNav.querySelectorAll('.cust-tab-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    grid.classList.remove('is-panel-collapsed');
                    if (collapseBtn) {
                        collapseBtn.setAttribute('aria-pressed', 'false');
                        collapseBtn.innerHTML = '<i class="fa-solid fa-eye"></i> Plein aperçu';
                    }
                    window.dispatchEvent(new Event('resize'));
                });
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && grid && !grid.classList.contains('is-panel-collapsed')) {
                grid.classList.add('is-panel-collapsed');
                window.dispatchEvent(new Event('resize'));
            }
        });
        if (collapseBtn && grid) {
            collapseBtn.addEventListener('click', function () {
                var collapsed = grid.classList.toggle('is-panel-collapsed');
                collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
                collapseBtn.innerHTML = collapsed
                    ? '<i class="fa-solid fa-sliders"></i> Réglages'
                    : '<i class="fa-solid fa-eye"></i> Plein aperçu';
                window.dispatchEvent(new Event('resize'));
            });
        }

        // 2. HISTORIQUE ANNULER / RÉTABLIR + INDICATEUR MODIFICATIONS NON ENREGISTRÉES
        var btnUndo = document.getElementById('custBtnUndo');
        var btnRedo = document.getElementById('custBtnRedo');
        var unsavedBadge = document.getElementById('custUnsavedBadge');

        var historyStack = [];
        var historyIndex = -1;
        var isRestoring = false;
        var initialSnapshot = '';
        var isDirty = false;
        var snapTimer = null;

        function takeSnapshot() {
            var data = {};
            form.querySelectorAll('input[name^="customizer["], select[name^="customizer["]').forEach(function (el) {
                if (el.type === 'hidden') return;
                if (el.type === 'checkbox') {
                    data[el.name] = el.checked ? '1' : '0';
                } else {
                    data[el.name] = el.value;
                }
            });
            return JSON.stringify(data);
        }

        function updateHistoryUI() {
            if (btnUndo) btnUndo.disabled = historyIndex <= 0;
            if (btnRedo) btnRedo.disabled = historyIndex >= historyStack.length - 1;
            var cur = historyStack[historyIndex] || initialSnapshot;
            isDirty = cur !== initialSnapshot;
            if (unsavedBadge) {
                unsavedBadge.classList.toggle('is-dirty', isDirty);
                unsavedBadge.innerHTML = isDirty
                    ? '<span class="cust-dirty-dot"></span> Modifications non enregistrées'
                    : '<i class="fa-solid fa-circle-check"></i> Enregistré';
            }
        }

        function pushSnapshot() {
            if (isRestoring) return;
            var snap = takeSnapshot();
            if (historyIndex >= 0 && historyStack[historyIndex] === snap) {
                updateHistoryUI();
                return;
            }
            historyStack = historyStack.slice(0, historyIndex + 1);
            historyStack.push(snap);
            if (historyStack.length > 40) {
                historyStack.shift();
            }
            historyIndex = historyStack.length - 1;
            updateHistoryUI();
        }

        function applySnapshot(snapJson) {
            var data;
            try { data = JSON.parse(snapJson); } catch (e) { return; }
            isRestoring = true;
            form.querySelectorAll('input[name^="customizer["], select[name^="customizer["]').forEach(function (el) {
                if (el.type === 'hidden' || !(el.name in data)) return;
                if (el.type === 'checkbox') {
                    el.checked = data[el.name] === '1';
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                } else if (el.value !== data[el.name]) {
                    el.value = data[el.name];
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            isRestoring = false;
            syncVisualCards();
            syncColorStates();
            syncFontSpecimens();
            syncAnnouncementPreview();
            updateHistoryUI();
        }

        initialSnapshot = takeSnapshot();
        historyStack = [initialSnapshot];
        historyIndex = 0;
        updateHistoryUI();

        form.addEventListener('input', function () {
            if (isRestoring) return;
            clearTimeout(snapTimer);
            snapTimer = setTimeout(pushSnapshot, 350);
            syncColorStates();
            syncFontSpecimens();
            syncAnnouncementPreview();
        });
        form.addEventListener('change', function () {
            if (isRestoring) return;
            clearTimeout(snapTimer);
            pushSnapshot();
            syncVisualCards();
            syncColorStates();
            syncFontSpecimens();
            syncAnnouncementPreview();
        });

        if (btnUndo) {
            btnUndo.addEventListener('click', function () {
                if (historyIndex > 0) {
                    historyIndex--;
                    applySnapshot(historyStack[historyIndex]);
                }
            });
        }
        if (btnRedo) {
            btnRedo.addEventListener('click', function () {
                if (historyIndex < historyStack.length - 1) {
                    historyIndex++;
                    applySnapshot(historyStack[historyIndex]);
                }
            });
        }

        form.addEventListener('submit', function () {
            isDirty = false;
        });
        window.addEventListener('beforeunload', function (e) {
            if (isDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // 3. CARTES VISUELLES SVG (page_shell_mode & page_hero_style)
        function syncVisualCards() {
            document.querySelectorAll('.cust-visual-choice-group').forEach(function (group) {
                var targetId = group.getAttribute('data-sync-select');
                var sel = document.getElementById(targetId);
                if (!sel) return;
                group.querySelectorAll('.cust-visual-card').forEach(function (card) {
                    var active = card.getAttribute('data-val') === sel.value;
                    card.classList.toggle('is-selected', active);
                    card.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            });
        }

        document.querySelectorAll('.cust-visual-card').forEach(function (card) {
            card.addEventListener('click', function () {
                var group = card.closest('.cust-visual-choice-group');
                if (!group) return;
                var sel = document.getElementById(group.getAttribute('data-sync-select'));
                if (!sel) return;
                sel.value = card.getAttribute('data-val');
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                syncVisualCards();
            });
        });
        syncVisualCards();

        // 4. SPÉCIMEN VISUEL DES POLICES
        function syncFontSpecimens() {
            var bodySel = document.getElementById('cust_font_family');
            var headSel = document.getElementById('cust_heading_font_family');
            var specHead = document.getElementById('custFontSpecHead');
            var specBody = document.getElementById('custFontSpecBody');
            if (headSel && specHead) {
                specHead.style.fontFamily = headSel.value && headSel.value !== 'default' ? headSel.value : '';
            }
            if (bodySel && specBody) {
                specBody.style.fontFamily = bodySel.value && bodySel.value !== 'default' ? bodySel.value : '';
            }
        }
        syncFontSpecimens();

        // 5. APERÇU MINIATURE DU BANDEAU D'ANNONCE
        function syncAnnouncementPreview() {
            var box = document.getElementById('custAnnouncementLivePreview');
            if (!box) return;
            var enabled = document.getElementById('cust_announcement_enabled');
            var badge = document.getElementById('cust_announcement_badge');
            var text = document.getElementById('cust_announcement_text');
            var ctaLabel = document.getElementById('cust_announcement_cta_label');

            var isOn = enabled ? enabled.checked : false;
            box.classList.toggle('is-disabled', !isOn);
            var bEl = box.querySelector('.js-ann-badge');
            var tEl = box.querySelector('.js-ann-text');
            var cEl = box.querySelector('.js-ann-cta');
            if (bEl) {
                var bv = badge ? badge.value.trim() : '';
                bEl.textContent = bv;
                bEl.style.display = bv ? 'inline-flex' : 'none';
            }
            if (tEl) {
                var tv = text ? text.value.trim() : '';
                tEl.textContent = tv || 'Aperçu du texte de votre bandeau d\'annonce…';
            }
            if (cEl) {
                var cv = ctaLabel ? ctaLabel.value.trim() : '';
                cEl.textContent = cv;
                cEl.style.display = cv ? 'inline-flex' : 'none';
            }

            // Synchroniser également le bandeau d'annonce dans l'iframe du site en direct !
            var pFrame = document.getElementById('custPreviewFrame');
            if (pFrame) {
                try {
                    var fDoc = pFrame.contentDocument || pFrame.contentWindow.document;
                    if (fDoc && fDoc.body) {
                        var ctaUrlEl = document.getElementById('cust_announcement_cta_url');
                        var banner = fDoc.querySelector('.noel-announcement-banner');
                        if (!banner && isOn && (text && text.value.trim() !== '')) {
                            banner = fDoc.createElement('aside');
                            banner.className = 'noel-announcement-banner';
                            banner.innerHTML = '<div class="noel-banner-content"><span class="noel-banner-badge"></span><span class="noel-banner-text"></span><a class="noel-banner-btn" href="#"></a></div>';
                            fDoc.body.insertBefore(banner, fDoc.body.firstChild);
                        }
                        if (banner) {
                            var tv2 = text ? text.value.trim() : '';
                            banner.style.display = (isOn && tv2 !== '') ? '' : 'none';
                            var fb = banner.querySelector('.noel-banner-badge');
                            var ft = banner.querySelector('.noel-banner-text');
                            var fc = banner.querySelector('.noel-banner-btn');
                            if (fb) {
                                var bv2 = badge ? badge.value.trim() : '';
                                fb.textContent = bv2;
                                fb.style.display = bv2 ? '' : 'none';
                            }
                            if (ft) ft.textContent = tv2;
                            if (fc) {
                                var cv2 = ctaLabel ? ctaLabel.value.trim() : '';
                                var uv2 = ctaUrlEl ? ctaUrlEl.value.trim() : '#';
                                fc.textContent = cv2;
                                fc.setAttribute('href', uv2 || '#');
                                fc.style.display = cv2 ? '' : 'none';
                            }
                        }
                    }
                } catch (e) {}
            }
        }
        syncAnnouncementPreview();

        // 6. SOUS-SECTIONS REPLIABLES POUR L'ONGLET CONTENU (34 RÉGLAGES)
        var contentPane = document.getElementById('cust-pane-content');
        if (contentPane) {
            var cards = contentPane.querySelectorAll('.cust-component-card');
            cards.forEach(function (card, idx) {
                var header = card.querySelector('.cust-card-header');
                if (!header || card.dataset.accordionReady) return;
                card.dataset.accordionReady = '1';
                card.classList.add('cust-collapsible-card');
                if (idx > 0) {
                    card.classList.add('is-collapsed');
                }
                var chev = document.createElement('i');
                chev.className = 'fa-solid fa-chevron-down cust-accordion-chevron';
                header.appendChild(chev);
                header.setAttribute('role', 'button');
                header.setAttribute('tabindex', '0');
                header.setAttribute('aria-expanded', idx === 0 ? 'true' : 'false');

                function toggleCard() {
                    var collapsed = card.classList.toggle('is-collapsed');
                    header.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                }
                header.addEventListener('click', toggleCard);
                header.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        toggleCard();
                    }
                });
            });
        }

        // 7. INDICATEUR THÈME VS PERSONNALISÉ SUR CHAQUE COULEUR + PALETTE RAPIDE DANS LE POPOVER 2D
        function syncColorStates() {
            form.querySelectorAll('.cust-hex-input').forEach(function (inp) {
                var chip = inp.closest('.cust-mini-picker-chip');
                if (!chip) return;
                var isCustom = inp.value.trim() !== '';
                chip.classList.toggle('is-custom-color', isCustom);
            });
        }
        syncColorStates();

        var cpPanel = document.querySelector('#evoColorPickerPopover .evo-cp-panel');
        if (cpPanel && !cpPanel.querySelector('.evo-cp-swatches')) {
            var palette = ['#b91c1c', '#dc2626', '#d97706', '#059669', '#0284c7', '#2563eb', '#4f46e5', '#7c3aed', '#0f172a', '#ffffff'];
            var swWrap = document.createElement('div');
            swWrap.className = 'evo-cp-swatches';
            swWrap.setAttribute('aria-label', 'Palette rapide');
            palette.forEach(function (hex) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'evo-cp-quick-swatch';
                btn.style.backgroundColor = hex;
                btn.title = hex;
                btn.addEventListener('click', function () {
                    var hexInp = document.getElementById('evoCpHexInput');
                    if (hexInp) {
                        hexInp.value = hex.replace('#', '');
                        hexInp.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
                swWrap.appendChild(btn);
            });
            var footer = cpPanel.querySelector('.evo-cp-footer');
            if (footer) {
                cpPanel.insertBefore(swWrap, footer);
            } else {
                cpPanel.appendChild(swWrap);
            }
        }
    });
})();

