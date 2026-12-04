<div class="customizer-admin-wrap">
    <div class="customizer-topbar cust-studio-topbar">
        <div class="customizer-topbar-info">
            <a href="/admin" class="button secondary small" title="Revenir à la page précédente" onclick="if (document.referrer && document.referrer.indexOf(window.location.origin) === 0 && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }"><i class="fa-solid fa-arrow-left"></i></a>
            <h1 class="customizer-title">
                <i class="fa-solid fa-palette"></i> <span class="highlight">{{ themeName }}</span>
            </h1>
            <span class="cust-unsaved-badge" id="custUnsavedBadge"><i class="fa-solid fa-circle-check"></i> Enregistré</span>
        </div>
        <div class="customizer-topbar-actions">
            <div class="cust-history-group" role="group" aria-label="Historique des modifications">
                <button type="button" id="custBtnUndo" class="button secondary small" title="Annuler la dernière modification" disabled>
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
                <button type="button" id="custBtnRedo" class="button secondary small" title="Rétablir la modification" disabled>
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
            </div>
            <button type="button" id="custBtnCollapsePanel" class="button secondary small" aria-pressed="false" title="Réduire le panneau de gauche pour agrandir l'aperçu">
                <i class="fa-solid fa-compress"></i> Agrandir l'aperçu
            </button>
            <a href="{{ siteHomeUrl }}" target="_blank" class="button secondary small" title="Ouvrir le site public dans un nouvel onglet">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Prévisualiser
            </a>
            <button type="submit" form="evoCustomizerForm" class="button primary small">
                <i class="fa-solid fa-floppy-disk"></i> Enregistrer
            </button>
            <form action="{{ resetUrl }}" method="post" class="customizer-reset-form" onsubmit="return confirm('Attention : toutes vos couleurs et réglages personnalisés seront réinitialisés aux valeurs natives du thème {{ themeName }}. Confirmer ?');">
                {{ SHOW.tokenField }}
                <input type="hidden" name="token" value="{{ csrf_token }}" />
                <button type="submit" class="button alert small" title="Rétablir le thème natif">
                    <i class="fa-solid fa-arrow-rotate-left"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="customizer-grid">
        <!-- Colonne Gauche : Formulaire par Composants & Réglages Visuels -->
        <form id="evoCustomizerForm" action="{{ saveUrl }}" method="post" class="customizer-controls-panel" data-active-mode="light">
            {{ SHOW.tokenField }}
            <input type="hidden" name="token" value="{{ csrf_token }}" />

            <!-- Navigation par Onglets de Groupes -->
            <div class="cust-tabs-nav" role="tablist">
                {% for idx, g in groups %}
                    <button type="button" class="cust-tab-btn {% if idx == 0 %}is-active{% endif %}" data-target-pane="cust-pane-{{ g.id }}" role="tab">
                        <i class="{{ g.icon }}"></i> <span>{{ g.title }}</span>
                    </button>
                {% endfor %}
            </div>

            <!-- CONTENU DES ONGLETS -->
            {% for idx, g in groups %}
                <div class="cust-tab-pane {% if idx == 0 %}is-active{% endif %}" id="cust-pane-{{ g.id }}" data-pane-group="{{ g.id }}">
                    
                    {% if g.id == 'general' %}
                        <!-- 1. TYPOGRAPHIE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-font"></i> Polices de caractères</div>
                                <div class="cust-card-desc">Typographies appliquées aux titres et aux paragraphes de lecture.</div>
                            </div>
                            <div class="cust-select-grid">
                                {% for f in g.fields %}
                                    {% if f.key == 'font_family' || f.key == 'heading_font_family' %}
                                        <div class="cust-select-field">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}">
                                                {% for optKey, optLabel in f.options %}
                                                    <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                                {% endfor %}
                                            </select>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu visuel des polices :</div>
                                <div class="cust-mini-preview-body" style="flex-direction:column; align-items:flex-start; gap:4px; width:100%;">
                                    <div id="custFontSpecHead" style="font-size:1.05rem; font-weight:800;">Aa Bb Cc — Titre de votre site</div>
                                    <div id="custFontSpecBody" style="font-size:0.84rem; color:var(--mu-muted-color);">Voici l'aspect d'un paragraphe de lecture courant sur vos articles et pages.</div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. COULEUR PRINCIPALE D'ACCENTUATION -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-wand-magic-sparkles"></i> Couleur principale d'accentuation</div>
                                <div class="cust-card-desc">Pilote l'identité de marque, les badges actifs, icônes et boutons principaux.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.key == 'accent_color' || f.key == 'accent_hover_color' %}
                                        <div class="cust-mini-picker-chip">
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct de l'accentuation :</div>
                                <div class="cust-mini-preview-body">
                                    <span class="cust-mini-chip is-active js-mini-accent-badge"><i class="fa-solid fa-tag"></i> Badge d'état</span>
                                    <span class="cust-mini-tab is-active js-mini-accent-tab"><i class="fa-solid fa-circle-check"></i> Onglet actif</span>
                                    <span class="cust-mini-avatar js-mini-avatar">DE</span>
                                </div>
                            </div>
                        </div>

                        <!-- 3. MISE EN PAGE & ARRONDIS -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-ruler-combined"></i> Mise en page & Arrondis</div>
                                <div class="cust-card-desc">Contrôle l'amplitude horizontale et la rondeur des cartes.</div>
                            </div>
                            <div class="cust-select-grid">
                                {% for f in g.fields %}
                                    {% if f.key == 'content_max_width' or f.key == 'wide_content_max_width' %}
                                        <div class="cust-select-field">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}">
                                                {% for optKey, optLabel in f.options %}
                                                    <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                                {% endfor %}
                                            </select>
                                        </div>
                                    {% elseif f.key == 'page_shell_mode' %}
                                        <div class="cust-select-field" style="grid-column: 1 / -1;">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}" class="cust-sr-select">
                                                {% for optKey, optLabel in f.options %}
                                                    <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                                {% endfor %}
                                            </select>
                                            <div class="cust-visual-choice-group" data-sync-select="cust_{{ f.key }}">
                                                <button type="button" class="cust-visual-card" data-val="seamless">
                                                    <svg viewBox="0 0 80 46" aria-hidden="true"><rect x="2" y="2" width="76" height="42" rx="4" fill="currentColor" opacity=".08"/><rect x="8" y="8" width="64" height="10" rx="2" fill="currentColor" opacity=".28"/><rect x="8" y="22" width="40" height="4" rx="2" fill="currentColor" opacity=".18"/><rect x="8" y="30" width="54" height="4" rx="2" fill="currentColor" opacity=".14"/></svg>
                                                    <span>Sans encadrement (Seamless)</span>
                                                </button>
                                                <button type="button" class="cust-visual-card" data-val="boxed">
                                                    <svg viewBox="0 0 80 46" aria-hidden="true"><rect x="2" y="2" width="76" height="42" rx="4" fill="currentColor" opacity=".06"/><rect x="10" y="6" width="60" height="34" rx="4" fill="none" stroke="currentColor" stroke-width="2" opacity=".45"/><rect x="16" y="12" width="48" height="8" rx="2" fill="currentColor" opacity=".28"/><rect x="16" y="24" width="36" height="4" rx="2" fill="currentColor" opacity=".18"/></svg>
                                                    <span>Avec encadrement (Boxed)</span>
                                                </button>
                                            </div>
                                        </div>
                                    {% elseif f.key == 'page_hero_style' %}
                                        <div class="cust-select-field" style="grid-column: 1 / -1;">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}" class="cust-sr-select">
                                                {% for optKey, optLabel in f.options %}
                                                    <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                                {% endfor %}
                                            </select>
                                            <div class="cust-visual-choice-group" data-sync-select="cust_{{ f.key }}">
                                                <button type="button" class="cust-visual-card" data-val="immersive">
                                                    <svg viewBox="0 0 80 46" aria-hidden="true"><rect x="2" y="2" width="76" height="24" rx="4" fill="currentColor" opacity=".35"/><rect x="16" y="10" width="48" height="6" rx="2" fill="#fff" opacity=".9"/><rect x="10" y="32" width="60" height="8" rx="2" fill="currentColor" opacity=".14"/></svg>
                                                    <span>Immersif (Bandeau visuel)</span>
                                                </button>
                                                <button type="button" class="cust-visual-card" data-val="minimal">
                                                    <svg viewBox="0 0 80 46" aria-hidden="true"><rect x="8" y="8" width="42" height="6" rx="2" fill="currentColor" opacity=".45"/><line x1="8" y1="20" x2="72" y2="20" stroke="currentColor" opacity=".2"/><rect x="8" y="26" width="64" height="12" rx="2" fill="currentColor" opacity=".12"/></svg>
                                                    <span>Minimal (Titre épuré)</span>
                                                </button>
                                            </div>
                                        </div>
                                    {% elseif f.key == 'border_radius' %}
                                        <div class="cust-select-field">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <div class="customizer-range-row">
                                                <input type="range" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" min="{{ f.minVal }}" max="{{ f.maxVal }}" step="{{ f.stepVal }}" value="{{ f.value }}" data-preview-key="{{ f.key }}" />
                                                <span class="customizer-range-badge" id="badge_{{ f.key }}">
                                                    {% if f.value < 0 %}Auto{% else %}{{ f.value }} px{% endif %}
                                                </span>
                                            </div>
                                        </div>
                                    {% elseif f.key == 'card_shadow' %}
                                        <div class="cust-select-field">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}">
                                                {% for optKey, optLabel in f.options %}
                                                    <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                                {% endfor %}
                                            </select>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                        </div>

                    {% elseif g.id == 'header' %}
                        <!-- EN-TÊTE & MENUS -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-window-maximize"></i> Barre de navigation & Menus déroulants</div>
                                <div class="cust-card-desc">Arrière-plans et couleurs des liens du menu principal et des sous-menus.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'header' && f.type == 'color' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            {% for f in g.fields %}
                                {% if f.key == 'header_height' %}
                                    <div class="cust-select-field" style="margin-top:10px;">
                                        <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                        <select id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" data-preview-key="{{ f.key }}">
                                            {% for optKey, optLabel in f.options %}
                                                <option value="{{ optKey }}" {% if f.value == optKey %}selected{% endif %}>{{ optLabel }}</option>
                                            {% endfor %}
                                        </select>
                                    </div>
                                {% endif %}
                            {% endfor %}
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct de l'en-tête :</div>
                                <div class="cust-mini-preview-body cust-mini-header-box js-mini-header">
                                    <div style="display:flex; align-items:center; justify-content:space-between; width:100%; gap:10px;">
                                        <span style="font-weight:700; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
                                            <i class="fa-solid fa-gem" style="color:var(--mu-primary);"></i> {{ themeName }}
                                        </span>
                                        <div style="display:flex; align-items:center; gap:8px; font-size:0.82rem;">
                                            <span class="js-mini-nav-link" style="padding:4px 6px;">Accueil</span>
                                            <span class="js-mini-nav-hover" style="padding:4px 8px; border-radius:6px; font-weight:600;">Découvrir ▾</span>
                                            <div class="js-mini-avatar" style="width:24px; height:24px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.65rem; font-weight:700;">DE</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BANDEAU D'ANNONCE (OPTIONNEL) -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-bullhorn"></i> Bandeau d'annonce</div>
                                <div class="cust-card-desc">Affiche un bandeau événementiel ou d'information en haut des pages (si pris en charge par le thème).</div>
                            </div>
                            <div class="cust-form-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
                                {% for f in g.fields %}
                                    {% if f.key == 'announcement_enabled' %}
                                        <div class="cust-select-field" style="grid-column: 1 / -1;">
                                            <label class="cust-chip-label" style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                                <input type="hidden" name="customizer[{{ f.key }}]" value="0" />
                                                <input type="checkbox" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="1" {% if f.value %}checked{% endif %} />
                                                <span>{{ f.label }}</span>
                                            </label>
                                        </div>
                                    {% elseif f.key == 'announcement_badge' || f.key == 'announcement_text' || f.key == 'announcement_cta_label' || f.key == 'announcement_cta_url' %}
                                        <div class="cust-select-field" {% if f.key == 'announcement_text' %}style="grid-column: 1 / -1;"{% endif %}>
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" />
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu miniature du bandeau d'annonce :</div>
                                <div class="cust-ann-mini-preview" id="custAnnouncementLivePreview">
                                    <span class="js-ann-badge cust-ann-badge">INFO</span>
                                    <span class="js-ann-text cust-ann-text">Texte de votre annonce</span>
                                    <span class="js-ann-cta cust-ann-cta">Découvrir</span>
                                </div>
                            </div>
                        </div>

                    {% elseif g.id == 'content' %}
                        <!-- 1. ARRIÈRE-PLANS, SECTIONS & CARTES -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-layer-group"></i> Surfaces de page, Sections & Cartes</div>
                                <div class="cust-card-desc">Contrôle les fonds de la page, les encarts de sections alternées et les cartes.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'surfaces' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct de la composition de page :</div>
                                <div class="cust-mini-preview-body cust-mini-surface-box js-mini-page-bg">
                                    <div class="js-mini-section-alt" style="width:100%; padding:10px 12px; border-radius:8px; border:1px dashed var(--mu-border-color); margin-bottom:8px;">
                                        <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; display:block; margin-bottom:6px;">Encart de section alternée</span>
                                        <div class="card js-mini-card" style="padding:8px 10px; border-radius:6px; border:1px solid var(--mu-border-color); margin:0;">
                                            <div style="font-weight:700; font-size:0.82rem;">Carte (.card)</div>
                                            <div style="font-size:0.76rem; color:var(--mu-muted-color);">Surface de carte posée sur la section.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. COULEURS DES TEXTES ET TITRES -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-heading"></i> Couleurs des textes et titres</div>
                                <div class="cust-card-desc">Contraste et lisibilité des grands titres, paragraphes et métadonnées.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'typography' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct de la typographie :</div>
                                <div class="cust-mini-preview-body js-mini-typo-box" style="flex-direction:column; align-items:flex-start; gap:4px; width:100%;">
                                    <div class="js-mini-h3" style="font-size:0.98rem; font-weight:700;">Grand titre de démonstration (H1–H3)</div>
                                    <div class="js-mini-text" style="font-size:0.84rem; line-height:1.4;">Corps de texte général des articles et paragraphes du site.</div>
                                    <div class="js-mini-muted" style="font-size:0.75rem;"><i class="fa-regular fa-clock"></i> Texte atténué / métadonnées (publié il y a 2h)</div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. BANNIÈRE D'ACCUEIL / HERO -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-star"></i> Bannière d'accueil & Hero</div>
                                <div class="cust-card-desc">Arrière-plan et grand titre mis en valeur sur le bandeau d'accueil.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'hero' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct du bandeau Hero :</div>
                                <div class="cust-mini-preview-body js-mini-hero-box" style="width:100%; padding:14px; border-radius:8px; border:1px solid var(--mu-border-color); display:flex; flex-direction:column; align-items:center; text-align:center;">
                                    <div class="js-mini-hero-title" style="font-weight:800; font-size:1.05rem; margin-bottom:4px;">Grand Titre d'Accueil Hero</div>
                                    <div style="font-size:0.8rem; color:var(--mu-muted-color);">Sous-titre et descriptif de mise en valeur de votre site.</div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. FORMULAIRES & SAISIE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-pen-to-square"></i> Formulaires & Champs de saisie</div>
                                <div class="cust-card-desc">Fonds, bordures, étiquettes (labels) et halo de focus actif.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'forms' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct des formulaires :</div>
                                <div class="cust-mini-preview-body js-mini-forms-box" style="width:100%; display:flex; flex-direction:column; gap:8px;">
                                    <div>
                                        <label class="js-mini-form-label" style="font-size:0.78rem; font-weight:600; display:block; margin-bottom:3px;">Libellé de champ (Label)</label>
                                        <input type="text" class="js-mini-input" value="Texte saisi au repos..." readonly style="width:100%; padding:6px 10px; font-size:0.82rem; border-radius:6px; box-sizing:border-box;" />
                                    </div>
                                    <div>
                                        <label class="js-mini-form-label" style="font-size:0.78rem; font-weight:600; display:block; margin-bottom:3px;">Champ au focus / actif</label>
                                        <input type="text" class="js-mini-input-focus" value="Champ actif avec halo d'accentuation" readonly style="width:100%; padding:6px 10px; font-size:0.82rem; border-radius:6px; box-sizing:border-box;" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. COMPOSANTS D'ÉTAT & TAXONOMIE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-tags"></i> Badges d'état & Pastilles filtres</div>
                                <div class="cust-card-desc">Fonds et textes des badges, compteurs et pastilles filtres actives/inactives.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'status_components' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct des badges et pastilles :</div>
                                <div class="cust-mini-preview-body" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                    <span class="js-mini-badge" style="padding:3px 8px; border-radius:999px; font-size:0.75rem; font-weight:700;"><i class="fa-solid fa-bell"></i> 3 Nouveautés</span>
                                    <span class="js-mini-chip-inactive" style="padding:4px 10px; border-radius:6px; font-size:0.8rem; border:1px solid var(--mu-border-color);"><i class="fa-solid fa-tag"></i> Filtre inactif</span>
                                    <span class="js-mini-chip-active" style="padding:4px 10px; border-radius:6px; font-size:0.8rem; font-weight:700;"><i class="fa-solid fa-check"></i> Filtre actif</span>
                                </div>
                            </div>
                        </div>

                        <!-- 6. TABLEAUX & LISTES DE DONNÉES -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-table"></i> Tableaux & Données structurées</div>
                                <div class="cust-card-desc">Couleurs de la ligne d'en-tête (thead) et des lignes zébrées alternées.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'tables' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct du tableau :</div>
                                <div class="cust-mini-preview-body" style="padding:0; overflow:hidden; border-radius:6px; border:1px solid var(--mu-border-color); width:100%;">
                                    <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                                        <thead>
                                            <tr class="js-mini-thead">
                                                <th style="padding:6px 10px; text-align:left;">Élément</th>
                                                <th style="padding:6px 10px; text-align:left;">Catégorie</th>
                                                <th style="padding:6px 10px; text-align:right;">État</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="js-mini-trow-odd">
                                                <td style="padding:6px 10px;">Article principal</td>
                                                <td style="padding:6px 10px;">Actualités</td>
                                                <td style="padding:6px 10px; text-align:right;"><span style="color:#10b981; font-weight:700;">Publié</span></td>
                                            </tr>
                                            <tr class="js-mini-trow-even">
                                                <td style="padding:6px 10px;">Guide d'installation</td>
                                                <td style="padding:6px 10px;">Documentation</td>
                                                <td style="padding:6px 10px; text-align:right;"><span style="color:#64748b;">En cours</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    {% elseif g.id == 'buttons' %}
                        <!-- 1. FORME DES BOUTONS -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-shapes"></i> Forme & Arrondi des boutons</div>
                                <div class="cust-card-desc">Contrôle l'arrondi (carré, adouci ou pilule) indépendant des cartes.</div>
                            </div>
                            <div class="cust-select-grid">
                                {% for f in g.fields %}
                                    {% if f.key == 'btn_radius' %}
                                        <div class="cust-select-field">
                                            <label for="cust_{{ f.key }}" class="cust-chip-label">{{ f.label }}</label>
                                            <div class="customizer-range-row">
                                                <input type="range" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" min="{{ f.minVal }}" max="{{ f.maxVal }}" step="{{ f.stepVal }}" value="{{ f.value }}" data-preview-key="{{ f.key }}" />
                                                <span class="customizer-range-badge" id="badge_{{ f.key }}">
                                                    {% if f.value < 0 %}Auto{% else %}{{ f.value }} px{% endif %}
                                                </span>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                        </div>

                        <!-- 2. BOUTON PRINCIPAL -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-check"></i> Bouton principal (.button.primary)</div>
                                <div class="cust-card-desc">Bouton d'appel à l'action clé du site (validation, achat, contact).</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'btn_primary' %}
                                        <div class="cust-mini-picker-chip">
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct du bouton principal :</div>
                                <div class="cust-mini-preview-body">
                                    <button type="button" class="button primary js-mini-btn-pri"><i class="fa-solid fa-check"></i> Bouton principal</button>
                                    <button type="button" class="button primary js-mini-btn-pri-hover"><i class="fa-solid fa-hand-pointer"></i> Survol (témoin)</button>
                                </div>
                            </div>
                        </div>

                        <!-- 3. BOUTON SECONDAIRE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-filter"></i> Bouton secondaire (.button.secondary)</div>
                                <div class="cust-card-desc">Bouton d'action neutre (filtres, annulation, contour). Tous les aspects sur un seul bloc.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'btn_secondary' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct du bouton secondaire :</div>
                                <div class="cust-mini-preview-body">
                                    <button type="button" class="button secondary js-mini-btn-sec"><i class="fa-solid fa-filter"></i> Bouton secondaire</button>
                                    <button type="button" class="button secondary js-mini-btn-sec-hover"><i class="fa-solid fa-hand-pointer"></i> Survol (témoin)</button>
                                </div>
                            </div>
                        </div>

                        <!-- 4. LIENS DE TEXTE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-link"></i> Liens hypertextes (dans le texte)</div>
                                <div class="cust-card-desc">Couleur normale et couleur au survol des liens dans les articles et pages.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'links' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct des liens :</div>
                                <div class="cust-mini-preview-body" style="font-size:0.88rem;">
                                    <span>Exemple de <a href="#demo" class="js-mini-link" onclick="return false;">lien texte normal</a> et de <span class="js-mini-link-hover" style="font-weight:600; text-decoration:underline;">lien au survol (témoin)</span>.</span>
                                </div>
                            </div>
                        </div>

                    {% elseif g.id == 'footer' %}
                        <!-- PIED DE PAGE -->
                        <div class="cust-component-card">
                            <div class="cust-card-header">
                                <div class="cust-card-title"><i class="fa-solid fa-shoe-prints"></i> Pied de page (Footer)</div>
                                <div class="cust-card-desc">Couleur d'arrière-plan, textes légaux et liens du pied de page.</div>
                            </div>
                            <div class="cust-pickers-toolbar">
                                {% for f in g.fields %}
                                    {% if f.component == 'footer' %}
                                        <div class="cust-mini-picker-chip" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                            <span class="cust-chip-label" title="{{ f.label }}">{{ f.shortLabel }}</span>
                                            <div class="cust-picker-pill">
                                                <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                                <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" maxlength="7" class="cust-hex-input" data-preview-key="{{ f.key }}" />
                                                <button type="button" class="btn-clear-color js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Rétablir Auto (Thème)"><i class="fa-solid fa-rotate-left"></i></button>
                                            </div>
                                        </div>
                                    {% endif %}
                                {% endfor %}
                            </div>
                            <div class="cust-mini-preview-wrap">
                                <div class="cust-mini-preview-label">Aperçu direct du pied de page :</div>
                                <div class="cust-mini-preview-body cust-mini-footer-box js-mini-footer-box" style="padding:10px 14px; border-radius:8px; border:1px solid var(--mu-border-color); width:100%; display:flex; justify-content:space-between; align-items:center; font-size:0.82rem;">
                                    <span class="js-mini-footer-text">© 2026 {{ themeName }} · Tous droits réservés.</span>
                                    <div style="display:flex; gap:10px;">
                                        <span class="js-mini-footer-link">Mentions</span>
                                        <span class="js-mini-footer-hover" style="font-weight:600; text-decoration:underline;">Contact</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CONSTRUCTEUR DE FOOTER MULTI-COLONNES (NATIF CORE) -->
                        <div class="cust-component-card" id="evoRichFooterBuilder">
                            <div class="cust-card-header" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                                <div>
                                    <div class="cust-card-title"><i class="fa-solid fa-table-columns"></i> Footer Riche Multi-Colonnes (Natif Core)</div>
                                    <div class="cust-card-desc">Gérez les colonnes de liens, les icônes et leur couleur directement depuis l'administration, sans modifier aucun fichier du thème.</div>
                                </div>
                                <label style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:0.86rem; cursor:pointer; margin:0;">
                                    <input type="checkbox" id="rfEnabledToggle" style="width:auto; margin:0;" />
                                    <span>Activer</span>
                                </label>
                            </div>
                            <input type="hidden" name="rich_footer_json" id="richFooterJsonInput" value="{{ richFooterJson|escape }}" />
                            <div id="rfBuilderBody" style="margin-top:12px; display:flex; flex-direction:column; gap:14px;">
                                <div style="padding:12px; border:1px solid var(--mu-border-color); border-radius:10px; background:var(--mu-background-color);">
                                    <div style="font-weight:700; font-size:0.85rem; margin-bottom:8px;"><i class="fa-solid fa-id-badge"></i> Colonne Marque &amp; Présentation</div>
                                    <div style="display:grid; grid-template-columns:1fr 100px; gap:8px; margin-bottom:8px;">
                                        <input type="text" id="rfBrandTitle" placeholder="Titre (ex: Mon Site)" style="margin:0;" />
                                        <input type="text" id="rfBrandAccent" placeholder=".fr" style="margin:0;" />
                                    </div>
                                    <input type="text" id="rfBrandLogo" placeholder="URL du logo (ex: /theme/default/logo.webp)" style="margin-bottom:8px;" />
                                    <textarea id="rfBrandDesc" rows="2" placeholder="Courte description affichée dans le pied de page..." style="margin:0;"></textarea>
                                </div>

                                <div id="rfColumnsContainer" style="display:flex; flex-direction:column; gap:12px;"></div>

                                <div>
                                    <button type="button" id="rfAddColumnBtn" class="button secondary small">
                                        <i class="fa-solid fa-plus"></i> Ajouter une colonne (max 3)
                                    </button>
                                </div>
                            </div>
                        </div>
                        <script>
                        (function() {
                            const hiddenInput = document.getElementById('richFooterJsonInput');
                            const enabledEl = document.getElementById('rfEnabledToggle');
                            const bodyEl = document.getElementById('rfBuilderBody');
                            const colsEl = document.getElementById('rfColumnsContainer');
                            const addColBtn = document.getElementById('rfAddColumnBtn');
                            const brandTitleEl = document.getElementById('rfBrandTitle');
                            const brandAccentEl = document.getElementById('rfBrandAccent');
                            const brandLogoEl = document.getElementById('rfBrandLogo');
                            const brandDescEl = document.getElementById('rfBrandDesc');
                            if (!hiddenInput || !colsEl) return;

                            let state = { enabled: false, brand: { logo: '', title: '', accent: '', description: '', links: [] }, columns: [] };
                            try {
                                const parsed = JSON.parse(hiddenInput.value || '{}');
                                if (parsed && typeof parsed === 'object') {
                                    state.enabled = !!parsed.enabled;
                                    state.brand = Object.assign(state.brand, parsed.brand || {});
                                    state.columns = Array.isArray(parsed.columns) ? parsed.columns : [];
                                }
                            } catch (e) {}

                            function sync() {
                                state.enabled = enabledEl.checked;
                                state.brand.title = brandTitleEl.value;
                                state.brand.accent = brandAccentEl.value;
                                state.brand.logo = brandLogoEl.value;
                                state.brand.description = brandDescEl.value;
                                hiddenInput.value = JSON.stringify(state);
                                bodyEl.style.opacity = state.enabled ? '1' : '0.5';
                                addColBtn.style.display = state.columns.length >= 3 ? 'none' : 'inline-flex';
                            }

                            function renderCols() {
                                colsEl.innerHTML = '';
                                state.columns.forEach((col, cIdx) => {
                                    const card = document.createElement('div');
                                    card.style.cssText = 'padding:12px; border:1px solid var(--mu-border-color); border-radius:10px; background:var(--mu-background-color);';

                                    const head = document.createElement('div');
                                    head.style.cssText = 'display:grid; grid-template-columns:1fr 140px 38px 34px; gap:6px; align-items:center; margin-bottom:10px;';
                                    head.innerHTML =
                                        '<input type="text" value="' + (col.title || '').replace(/"/g, '&quot;') + '" placeholder="Titre de colonne" style="margin:0; font-weight:700;" />' +
                                        '<input type="text" value="' + (col.icon || '').replace(/"/g, '&quot;') + '" placeholder="fa-solid fa-compass" style="margin:0; font-size:0.8rem;" />' +
                                        '<input type="color" value="' + (col.color || '#f59e0b') + '" title="Couleur icône titre" style="margin:0; padding:2px; height:34px; width:38px;" />' +
                                        '<button type="button" class="button alert small" title="Supprimer la colonne" style="padding:4px 8px; margin:0;"><i class="fa-solid fa-trash"></i></button>';

                                    const headInputs = head.querySelectorAll('input');
                                    headInputs[0].addEventListener('input', e => { col.title = e.target.value; sync(); });
                                    headInputs[1].addEventListener('input', e => { col.icon = e.target.value; sync(); });
                                    headInputs[2].addEventListener('input', e => { col.color = e.target.value; sync(); });
                                    head.querySelector('button').addEventListener('click', () => { state.columns.splice(cIdx, 1); renderCols(); sync(); });
                                    card.appendChild(head);

                                    const list = document.createElement('div');
                                    list.style.cssText = 'display:flex; flex-direction:column; gap:6px; margin-bottom:8px;';
                                    (col.links || []).forEach((lnk, lIdx) => {
                                        const row = document.createElement('div');
                                        row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr 130px 34px 30px; gap:5px; align-items:center;';
                                        row.innerHTML =
                                            '<input type="text" value="' + (lnk.label || '').replace(/"/g, '&quot;') + '" placeholder="Libellé" style="margin:0; font-size:0.82rem; padding:5px 8px;" />' +
                                            '<input type="text" value="' + (lnk.url || '').replace(/"/g, '&quot;') + '" placeholder="/slug-page" style="margin:0; font-size:0.82rem; padding:5px 8px;" />' +
                                            '<input type="text" value="' + (lnk.icon || '').replace(/"/g, '&quot;') + '" placeholder="fa-solid fa-link" style="margin:0; font-size:0.78rem; padding:5px 8px;" />' +
                                            '<input type="color" value="' + (lnk.color || '#94a3b8') + '" title="Couleur de l\'icône" style="margin:0; padding:1px; height:30px; width:34px;" />' +
                                            '<button type="button" class="button secondary small" title="Retirer ce lien" style="padding:3px 6px; margin:0;"><i class="fa-solid fa-xmark"></i></button>';
                                        const rInputs = row.querySelectorAll('input');
                                        rInputs[0].addEventListener('input', e => { lnk.label = e.target.value; sync(); });
                                        rInputs[1].addEventListener('input', e => { lnk.url = e.target.value; sync(); });
                                        rInputs[2].addEventListener('input', e => { lnk.icon = e.target.value; sync(); });
                                        rInputs[3].addEventListener('input', e => { lnk.color = e.target.value; sync(); });
                                        row.querySelector('button').addEventListener('click', () => { col.links.splice(lIdx, 1); renderCols(); sync(); });
                                        list.appendChild(row);
                                    });
                                    card.appendChild(list);

                                    const addLinkBtn = document.createElement('button');
                                    addLinkBtn.type = 'button';
                                    addLinkBtn.className = 'button secondary small';
                                    addLinkBtn.innerHTML = '<i class="fa-solid fa-plus"></i> Ajouter un lien';
                                    addLinkBtn.addEventListener('click', () => {
                                        col.links = col.links || [];
                                        col.links.push({ label: 'Nouveau lien', url: '/', icon: 'fa-solid fa-link', color: '#38bdf8' });
                                        renderCols();
                                        sync();
                                    });
                                    card.appendChild(addLinkBtn);
                                    colsEl.appendChild(card);
                                });
                            }

                            enabledEl.checked = state.enabled;
                            brandTitleEl.value = state.brand.title || '';
                            brandAccentEl.value = state.brand.accent || '';
                            brandLogoEl.value = state.brand.logo || '';
                            brandDescEl.value = state.brand.description || '';

                            [enabledEl, brandTitleEl, brandAccentEl, brandLogoEl, brandDescEl].forEach(el => {
                                el.addEventListener('input', sync);
                                el.addEventListener('change', sync);
                            });
                            addColBtn.addEventListener('click', () => {
                                if (state.columns.length >= 3) return;
                                state.columns.push({ title: 'Nouvelle colonne', icon: 'fa-solid fa-folder', color: '#f59e0b', links: [] });
                                renderCols();
                                sync();
                            });

                            renderCols();
                            sync();
                        })();
                        </script>

                    {% else %}
                        <!-- AUTRES GROUPES OU EXTENSIONS TIERCES -->
                        {% for f in g.fields %}
                            <div class="customizer-field" {% if f.mode != "" %}data-field-mode="{{ f.mode }}"{% endif %}>
                                <div class="customizer-label-wrap">
                                    <label for="cust_{{ f.key }}" class="customizer-label">{{ f.label }}</label>
                                    {% if f.mode == "light" %}
                                        <span class="cust-mode-indicator tag-light"><i class="fa-regular fa-sun"></i> Clair</span>
                                    {% elseif f.mode == "dark" %}
                                        <span class="cust-mode-indicator tag-dark"><i class="fa-solid fa-moon"></i> Sombre</span>
                                    {% endif %}
                                </div>
                                {% if f.description %}<p class="customizer-help">{{ f.description }}</p>{% endif %}
                                {% if f.type == 'color' %}
                                    <div class="customizer-color-row">
                                        <button type="button" class="cust-swatch-btn js-open-colorpicker" id="picker_{{ f.key }}" style="background-color: {{ f.pickerValue }};" data-target="cust_{{ f.key }}" data-theme-default="{{ f.themeDefault }}" title="Palette 2D"></button>
                                        <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" placeholder="{{ f.placeholder }}" pattern="^$|^#[0-9a-fA-F]{6}$" class="customizer-color-hex" data-preview-key="{{ f.key }}" data-mode-hint="{{ f.mode }}" data-field-key="{{ f.key }}" />
                                        <button type="button" class="button small secondary js-clear-color" data-target="cust_{{ f.key }}" data-default="{{ f.themeDefault }}" title="Revenir à la valeur native du thème">Auto</button>
                                    </div>
                                {% else %}
                                    <input type="text" id="cust_{{ f.key }}" name="customizer[{{ f.key }}]" value="{{ f.value }}" data-preview-key="{{ f.key }}" />
                                {% endif %}
                            </div>
                        {% endfor %}
                    {% endif %}

                </div>
            {% endfor %}

            <div class="customizer-submit-bar">
                <button type="submit" class="button primary">
                    <i class="fa-solid fa-floppy-disk"></i> Enregistrer la personnalisation
                </button>
            </div>
        </form>

        <!-- Colonne Droite : Prévisualisation en Direct (Site Réel ou Composants µCSS) -->
        <aside class="customizer-preview-panel" aria-label="Gabarit de prévisualisation des composants">
            <div class="preview-toolbar">
                <div class="preview-toolbar-left">
                    <div class="cust-view-switcher" role="group" aria-label="Mode de prévisualisation">
                        <button type="button" id="btnViewLiveSite" class="cust-view-btn is-active" data-view="live" title="Voir votre site en direct avec le thème actif">
                            <i class="fa-solid fa-globe"></i> <span>Mon Site en direct</span>
                        </button>
                        <button type="button" id="btnViewComponents" class="cust-view-btn" data-view="components" title="Voir tous les composants du framework µCSS">
                            <i class="fa-solid fa-shapes"></i> <span>Composants µCSS</span>
                        </button>
                    </div>
                    <div class="preview-device-pills">
                        <button type="button" class="cust-device-btn is-active" data-device="desktop" title="Vue Bureau (résolution 1280px)">
                            <i class="fa-solid fa-desktop"></i>
                        </button>
                        <button type="button" class="cust-device-btn" data-device="tablet" title="Vue Tablette (768px)">
                            <i class="fa-solid fa-tablet-screen-button"></i>
                        </button>
                        <button type="button" class="cust-device-btn" data-device="mobile" title="Vue Mobile (390px)">
                            <i class="fa-solid fa-mobile-screen"></i>
                        </button>
                    </div>
                </div>
                <div class="preview-toolbar-right">
                    <div class="preview-mode-pills">
                        <button type="button" id="btnPreviewLight" class="lp-mode-btn is-active" title="Passer en mode Clair (affiche les réglages clairs à gauche)"><i class="fa-regular fa-sun"></i> Clair</button>
                        <button type="button" id="btnPreviewDark" class="lp-mode-btn" title="Passer en mode Sombre (affiche les réglages sombres à gauche)"><i class="fa-solid fa-moon"></i> Sombre</button>
                    </div>
                    <button type="button" id="btnReloadFrame" class="cust-tool-btn" title="Réinitialiser l'affichage du gabarit">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                </div>
            </div>

            <!-- Conteneur d'affichage de la Frame avec simulation responsive -->
            <div class="cust-preview-frame-wrap" id="custPreviewWrap" data-device-view="desktop">
                <iframe id="custPreviewFrame" class="cust-preview-iframe" title="Gabarit interactif du Core"></iframe>
            </div>
        </aside>
    </div>
</div>

<!-- Fenêtre Flottante : Sélecteur de Couleur Pro 2D (Saturation/Luminosité + Teinte Hue 1D) -->
<div id="evoColorPickerPopover" class="evo-cp-popover" style="display:none;" role="dialog" aria-modal="true" aria-label="Sélecteur de couleur 2D">
    <div class="evo-cp-panel">
        <div class="evo-cp-header">
            <span class="evo-cp-title"><i class="fa-solid fa-palette"></i> Nuancier 2D Précis</span>
            <button type="button" class="evo-cp-close" id="evoCpClose" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <!-- Grand Carré 2D : Saturation (axe X) & Luminosité/Valeur (axe Y) -->
        <div class="evo-cp-sat-val" id="evoCpSatVal">
            <div class="evo-cp-sat-white"></div>
            <div class="evo-cp-val-black"></div>
            <div class="evo-cp-cursor" id="evoCpCursor"></div>
        </div>
        <!-- Réglette Arc-en-ciel 1D : Teinte / Hue (0 à 360°) -->
        <div class="evo-cp-hue-slider-wrap">
            <div class="evo-cp-hue-slider" id="evoCpHueSlider">
                <div class="evo-cp-hue-thumb" id="evoCpHueThumb"></div>
            </div>
        </div>
        <!-- Pied de popover : Témoin + Saisie Hexadécimale + Bouton Auto -->
        <div class="evo-cp-footer">
            <div class="evo-cp-swatch-preview" id="evoCpPreviewSwatch"></div>
            <div class="evo-cp-hex-input-wrap">
                <span class="evo-cp-hex-prefix">#</span>
                <input type="text" id="evoCpHexInput" maxlength="6" class="evo-cp-hex-input" spellcheck="false" autocomplete="off" />
            </div>
            <button type="button" class="button small secondary evo-cp-auto-btn" id="evoCpAutoBtn" title="Rétablir la valeur native du thème">Auto</button>
        </div>
    </div>
</div>

<!-- GABARIT HTML DU SHOWROOM (Dédié pour le srcdoc de la frame) -->
<template id="evoShowroomTemplate">
<!DOCTYPE html>
<html lang="fr" class="theme-light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Showroom µCSS & Thème - {{ themeName }}</title>
    <link rel="stylesheet" href="{{ fontAwesomeCssUrl }}">
    <link rel="stylesheet" href="{{ mucssUrl }}">
    {% if themeCssUrl != "" %}
        <link rel="stylesheet" href="{{ themeCssUrl }}">
    {% endif %}
    <style id="evo-customizer-live"></style>
    <style>
        body { margin: 0; padding: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--mu-background-color); color: var(--mu-color); font-family: var(--mu-font-family); transition: background-color 0.15s ease, color 0.15s ease; }
        .showroom-main { flex: 1; max-width: var(--container-max, 1200px); width: 100%; margin: 0 auto; padding: 24px 20px 48px; box-sizing: border-box; }
        .showroom-section { margin-bottom: 2.25rem; }
        .showroom-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--mu-muted-color); margin-bottom: 0.85rem; font-weight: 700; border-bottom: 1px dashed var(--mu-border-color); padding-bottom: 0.45rem; display: flex; align-items: center; gap: 0.4rem; }
        .interactive-subnav-demo:hover > ul { opacity: 1; visibility: visible; transform: translateY(0); pointer-events: auto; }
        .interactive-subnav-demo > ul { display: block; position: absolute; top: 100%; left: 0; z-index: 9999; }
    </style>
</head>
<body>
    <!-- 1. En-tête & Barre de navigation principale (avec sous-menu déroulant et profil avatar) -->
    <header id="evo-header" class="evo-header declic-header">
        <nav id="header_content" class="header-container evo-nav" aria-label="Navigation principale">
            <div class="header-brand evo-header-brand">
                <a href="#demo" class="brand-logo" onclick="return false;">
                    <i class="fa-solid fa-gem" style="color: var(--mu-primary);"></i>
                    <span id="siteName" class="brand-title">{{ themeName }}</span>
                </a>
            </div>
            <div class="nav-wrapper evo-nav-wrapper">
                <div class="header-links evo-header-links" style="display:flex;">
                    <ul id="navigation" class="evo-navigation">
                        <li><a href="#demo" class="active js-nav-active" onclick="return false;"><i class="fa-solid fa-house"></i> Accueil</a></li>
                        <li class="interactive-subnav-demo" style="position:relative;">
                            <a href="#demo" class="js-nav-item" onclick="return false;"><i class="fa-solid fa-layer-group"></i> Découvrir <i class="fa-solid fa-chevron-down" style="font-size:0.68em; margin-left:4px;"></i></a>
                            <ul class="js-nav-dropdown" style="background:var(--header-dropdown-bg)); border:1px solid var(--mu-border-color); border-radius:calc(var(--mu-border-radius, 8px) * 0.75); box-shadow:0 10px 24px rgba(15, 23, 42, 0.1); list-style:none; padding:6px; margin:0; min-width:200px; opacity:0; visibility:hidden; transform:translateY(6px); transition:all 0.18s ease;">
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-newspaper"></i> Actualités</a></li>
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-store"></i> Annuaire Pro</a></li>
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-calendar-days"></i> Agenda</a></li>
                            </ul>
                        </li>
                        <li><a href="#demo" class="js-nav-item" onclick="return false;"><i class="fa-solid fa-envelope"></i> Contact</a></li>
                        <li class="nav-user-avatar-menu interactive-subnav-demo" style="position:relative;">
                            <a href="#demo" class="nav-avatar-link js-nav-avatar" onclick="return false;" aria-label="Menu utilisateur">
                                <span class="nav-avatar-badge-wrap">
                                    <div class="user-avatar-css" style="background: var(--mu-primary); color: var(--mu-primary-inverse);">DE</div>
                                </span>
                                <span class="nav-avatar-username js-avatar-name">Démo</span>
                            </a>
                            <ul class="js-nav-dropdown" style="background:var(--header-dropdown-bg)); border:1px solid var(--mu-border-color); border-radius:calc(var(--mu-border-radius, 8px) * 0.75); box-shadow:0 10px 24px rgba(15, 23, 42, 0.1); list-style:none; padding:6px; margin:0; min-width:200px; right:0; left:auto; opacity:0; visibility:hidden; transform:translateY(6px); transition:all 0.18s ease;">
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-user"></i> Mon Profil</a></li>
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-gear"></i> Paramètres</a></li>
                                <li class="avatar-menu-separator" style="margin:4px 0;"><hr style="border:none; border-top:1px solid var(--mu-border-color); margin:0;"></li>
                                <li><a href="#demo" onclick="return false;"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="showroom-main">
        <!-- 2. Typographie & Niveaux de Titres -->
        <section class="showroom-section">
            <div class="showroom-section-title"><i class="fa-solid fa-heading"></i> Typographie & Titres (H1–H3)</div>
            <h1 class="js-demo-h1" style="margin: 0 0 0.5rem;">Titre H1 : Le journal de votre territoire</h1>
            <h2 class="js-demo-h2" style="margin: 0 0 0.5rem;">Sous-titre H2 : Découvrez les initiatives et temps forts</h2>
            <h3 class="js-demo-h3" style="margin: 0 0 0.75rem;">Sous-titre H3 : Des services conçus pour les usagers</h3>
            <p class="js-demo-p" style="margin: 0 0 0.75rem; line-height: 1.6;">
                Voici un paragraphe type avec son corps de texte. Découvrez les dernières actualités locales, les événements culturels et les commerces du centre-ville.
                Voici un <a href="#demo" class="js-demo-link" onclick="return false;">lien interactif normal</a> et voici un <span class="js-demo-link-hover" style="color: var(--mu-primary-hover)); text-decoration: underline; font-weight: 600;">lien au survol (témoin)</span>.
            </p>
            <p class="js-demo-muted" style="margin: 0; color: var(--mu-muted-color); font-size: 0.9rem;">
                <i class="fa-solid fa-circle-info"></i> Texte atténué / métadonnées : Publié il y a 2 heures · 4 commentaires · Centre-ville
            </p>
        </section>

        <!-- 3. Boutons d'Action & Déclencheurs -->
        <section class="showroom-section">
            <div class="showroom-section-title"><i class="fa-solid fa-computer-mouse"></i> Boutons d'Action & Déclencheurs</div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center;">
                <button type="button" class="button primary js-demo-btn-primary"><i class="fa-solid fa-check"></i> Bouton principal</button>
                <button type="button" class="button primary js-demo-btn-primary-hover"><i class="fa-solid fa-hand-pointer"></i> Principal (survol)</button>
                <button type="button" class="button secondary js-demo-btn-secondary"><i class="fa-solid fa-filter"></i> Bouton secondaire</button>
                <button type="button" class="button secondary js-demo-btn-secondary-hover"><i class="fa-solid fa-hand-pointer"></i> Secondaire (survol)</button>
                <button type="button" class="button outline js-demo-btn-outline">Bouton contour</button>
                <button type="button" class="button primary small js-demo-btn-small"><i class="fa-solid fa-bolt"></i> Petit bouton</button>
            </div>
        </section>

        <!-- 4. Sections alternées, Cartes (.card) & Surfaces -->
        <section class="showroom-section">
            <div class="showroom-section-title"><i class="fa-solid fa-layer-group"></i> Sections alternées (.section-alt) & Cartes (.card)</div>
            
            <!-- Démonstration d'une section alternée avec carte posée dessus -->
            <div class="showroom-section-alt js-demo-section-alt" style="background: var(--section-bg, #f1f5f9); padding: 22px; border-radius: var(--mu-border-radius, 8px); border: 1px solid var(--mu-border-color); margin-bottom: 1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <div style="font-weight: 700; font-size: 1rem; color: var(--heading-color, var(--mu-color));">
                        <i class="fa-solid fa-layer-group" style="color:var(--mu-primary);"></i> Arrière-plan de section alternée (.section-alt)
                    </div>
                    <span class="badge js-demo-badge" style="background:var(--mu-primary); color:var(--mu-primary-inverse);">Zone mise en valeur</span>
                </div>
                <p style="margin: 0 0 16px; font-size: 0.92rem; color: var(--mu-color);">
                    Cette surface utilise la couleur "Fond des sections alternées". Elle permet de rythmer visuellement les pages longues en alternant fond principal et encarts.
                </p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                    <div class="card js-demo-card">
                        <div class="card-header js-demo-card-header" style="font-weight: 700; display:flex; justify-content:space-between; align-items:center;">
                            <span><i class="fa-solid fa-store" style="color:var(--mu-primary);"></i> Carte standard</span>
                            <span class="badge js-demo-badge" style="background:var(--mu-primary); color:var(--mu-primary-inverse);">Ouvert</span>
                        </div>
                        <div class="card-body js-demo-card-body">
                            <h4 style="margin: 0 0 0.5rem;">Boutique & Créations</h4>
                            <p style="margin: 0 0 0.75rem; font-size: 0.92rem;">
                                Surface de carte utilisant les bordures, l'arrondi et la couleur de fond des cartes configurés.
                            </p>
                            <div style="display:flex; gap:0.5rem;">
                                <span class="evo-chip is-active js-demo-chip">Artisanat</span>
                                <span class="evo-chip">Centre</span>
                            </div>
                        </div>
                        <div class="card-footer js-demo-card-footer" style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; color:var(--mu-muted-color);">
                            <span>Mis à jour aujourd'hui</span>
                            <a href="#demo" class="js-demo-link" onclick="return false;">En savoir plus →</a>
                        </div>
                    </div>

                    <div class="card js-demo-card">
                        <div class="card-header js-demo-card-header" style="font-weight: 700;">
                            <i class="fa-solid fa-sliders" style="color:var(--mu-primary);"></i> Formulaires & Contrôles
                        </div>
                        <div class="card-body js-demo-card-body">
                            <div class="form-group" style="margin-bottom: 0.75rem;">
                                <label class="form-label" style="display:block; margin-bottom:0.25rem; font-size:0.85rem; font-weight:600;">Champ de recherche ou saisie</label>
                                <input type="text" class="js-demo-input" placeholder="Tapez un mot-clé..." value="Exemple de texte" style="width: 100%; box-sizing: border-box; padding: 7px 10px; border-radius: calc(var(--mu-border-radius, 8px) * 0.75); border: 1px solid var(--mu-border-color); background: var(--mu-card-background-color); color: inherit;" />
                            </div>
                            <label class="evo-switch" style="display:inline-flex; align-items:center; gap:0.5rem; cursor:pointer; font-size:0.88rem;">
                                <input type="checkbox" checked onclick="return false;" />
                                <span>Recevoir les notifications</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Composants Universels (.evo-tabs, .evo-accordion, .msg) -->
        <section class="showroom-section">
            <div class="showroom-section-title"><i class="fa-solid fa-cube"></i> Onglets (.evo-tabs) & FAQ (.evo-accordion)</div>
            <div class="evo-tabs js-demo-tabs" style="margin-bottom: 1.25rem; display:flex; border-bottom: 2px solid var(--mu-border-color); gap:1rem;">
                <button type="button" class="tab-item is-active js-demo-tab-active" style="padding: 8px 14px; border:none; background:none; cursor:pointer; font-weight:700; border-bottom: 2px solid var(--mu-primary); margin-bottom:-2px; color:var(--mu-primary);"><i class="fa-solid fa-star"></i> Populaire</button>
                <button type="button" class="tab-item js-demo-tab-item" style="padding: 8px 14px; border:none; background:none; cursor:pointer; color:var(--mu-muted-color);"><i class="fa-solid fa-clock"></i> Récents</button>
                <button type="button" class="tab-item js-demo-tab-item" style="padding: 8px 14px; border:none; background:none; cursor:pointer; color:var(--mu-muted-color);"><i class="fa-solid fa-heart"></i> Favoris</button>
            </div>

            <div class="evo-accordion js-demo-accordion" style="display:flex; flex-direction:column; gap:0.5rem; margin-bottom: 1.25rem;">
                <div class="accordion-item js-demo-acc-item" style="border: 1px solid var(--mu-border-color); border-radius: calc(var(--mu-border-radius, 8px) * 0.75); background: var(--mu-card-background-color); padding: 10px 14px;">
                    <div style="font-weight: 700; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fa-solid fa-circle-question" style="color:var(--mu-primary);"></i> Comment s'appliquent vos réglages graphiques ?</span>
                        <i class="fa-solid fa-chevron-up" style="font-size:0.75rem;"></i>
                    </div>
                    <div style="margin-top: 8px; font-size: 0.9rem; color: var(--mu-muted-color);">
                        Toutes les variables CSS sont injectées au niveau du conteneur racine et adaptées au mode clair et sombre en temps réel.
                    </div>
                </div>
            </div>

            <div class="msg success js-demo-msg" style="padding: 10px 16px; border-radius: calc(var(--mu-border-radius, 8px) * 0.75); background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; display:flex; align-items:center; gap:0.5rem; font-size:0.92rem;">
                <i class="fa-solid fa-circle-check"></i> Opération validée avec succès. Les composants respectent vos réglages d'arrondi et d'espacement.
            </div>
        </section>
    </main>

    <!-- 6. Pied de page universel -->
    <footer id="evo-footer" class="evo-footer declic-footer" style="border-top: 1px solid var(--mu-border-color); padding: 24px 20px; background: var(--footer-bg)); color: var(--footer-text)); font-size: 0.9rem;">
        <div id="footer_content" class="footer-container evo-footer-container" style="max-width: var(--container-max, 1200px); margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
            <div class="evo-footer-meta">
                <span>© 2026 {{ themeName }} · Propulsé par Déclic & 299ko EVO.</span>
            </div>
            <div class="evo-footer-links" style="display: flex; gap: 1.25rem;">
                <a href="#demo" class="js-footer-link" onclick="return false;">Mentions légales</a>
                <a href="#demo" class="js-footer-link" onclick="return false;">Accessibilité</a>
                <a href="#demo" class="js-footer-link" onclick="return false;">Plan du site</a>
            </div>
        </div>
    </footer>
</body>
</html>
</template>

<style>
/* ==========================================================================
   Design System Universel du Customizer 299ko
   ========================================================================== */
.customizer-admin-wrap {
    max-width: 1680px;
    margin: 0 auto;
    padding: 0 4px 32px;
}

.customizer-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--mu-border-color);
}
.customizer-title {
    font-size: 1.35rem;
    font-weight: 800;
    margin: 0 0 0.25rem;
    color: var(--heading-color, var(--mu-color));
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.customizer-title .highlight {
    color: var(--mu-primary);
}
.customizer-subtitle {
    margin: 0;
    font-size: 0.88rem;
    color: var(--mu-muted-color);
}
.customizer-topbar-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* Grille principale : Formulaire (gauche) + Showroom (droite) */
.customizer-grid {
    display: grid;
    grid-template-columns: minmax(420px, 500px) 1fr;
    gap: 1.75rem;
    align-items: start;
}

.customizer-controls-panel {
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: var(--mu-border-radius, 8px);
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    padding: 1.25rem;
}
:root[data-theme="dark"] .customizer-controls-panel {
    background: #101824;
    border-color: #1e293b;
}

/* Onglets horizontaux de navigation dans le customizer */
.cust-tabs-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    margin-bottom: 1.25rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--mu-border-color);
}
.cust-tab-btn {
    background: transparent;
    border: 1px solid transparent;
    color: var(--mu-muted-color);
    padding: 0.45rem 0.75rem;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
}
.cust-tab-btn:hover {
    color: var(--mu-color);
    background: rgba(0,0,0,0.04);
}
.cust-tab-btn.is-active {
    background: var(--mu-primary);
    color: var(--mu-primary-inverse);
}

.cust-tab-pane {
    display: none;
}
.cust-tab-pane.is-active {
    display: block;
}

/* Filtrage dynamique clair/sombre */
#evoCustomizerForm[data-active-mode="light"] .cust-mini-picker-chip[data-field-mode="dark"],
#evoCustomizerForm[data-active-mode="light"] .customizer-field[data-field-mode="dark"] {
    display: none;
}
#evoCustomizerForm[data-active-mode="dark"] .cust-mini-picker-chip[data-field-mode="light"],
#evoCustomizerForm[data-active-mode="dark"] .customizer-field[data-field-mode="light"] {
    display: none;
}

/* ==========================================================================
   CARTES DE COMPOSANTS UNIFIÉES & MINI-PREVIEWS INLINE
   ========================================================================== */
.cust-component-card {
    background: var(--mu-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: var(--mu-border-radius, 8px);
    padding: 14px 16px;
    margin-bottom: 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}
:root[data-theme="dark"] .cust-component-card {
    background: #141e2a;
    border-color: #233142;
}

.cust-card-header {
    margin-bottom: 12px;
}
.cust-card-title {
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--mu-color);
    display: flex;
    align-items: center;
    gap: 6px;
}
.cust-card-desc {
    font-size: 0.78rem;
    color: var(--mu-muted-color);
    margin-top: 2px;
    line-height: 1.35;
}

/* Barre de mini-sélecteurs compacts sur une ou deux lignes */
.cust-pickers-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 10px;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px dashed var(--mu-border-color);
}

.cust-mini-picker-chip {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 100px;
    flex: 1 1 110px;
}

.cust-chip-label {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--mu-muted-color);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
:root[data-theme="dark"] .cust-chip-label {
    color: #94a3b8;
}

.cust-picker-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: 6px;
    padding: 2px 5px;
}
:root[data-theme="dark"] .cust-picker-pill {
    background: #0f172a;
    border-color: #334155;
}

.cust-picker-pill input[type="color"] {
    -webkit-appearance: none;
    border: none;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    cursor: pointer;
    background: none;
    padding: 0;
    flex-shrink: 0;
}
.cust-picker-pill input[type="color"]::-webkit-color-swatch-wrapper { padding: 0; }
.cust-picker-pill input[type="color"]::-webkit-color-swatch { border: 1px solid rgba(0,0,0,0.18); border-radius: 50%; }

.cust-hex-input {
    width: 68px;
    font-family: ui-monospace, monospace;
    font-size: 0.76rem;
    border: none;
    background: transparent;
    color: var(--mu-color);
    padding: 2px 0;
    outline: none;
}

.btn-clear-color {
    background: transparent;
    border: none;
    color: var(--mu-muted-color);
    cursor: pointer;
    padding: 2px 3px;
    font-size: 0.7rem;
    border-radius: 4px;
    transition: all 0.15s ease;
}
.btn-clear-color:hover {
    color: var(--mu-primary);
    background: rgba(0,0,0,0.06);
}

/* Grilles pour sélecteurs et sliders */
.cust-select-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}
.cust-select-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.cust-select-field select {
    padding: 7px 10px;
    border: 1px solid var(--mu-border-color);
    border-radius: 6px;
    background: var(--mu-card-background-color);
    color: inherit;
    font-size: 0.85rem;
}

/* Encart de prévisualisation directe du composant */
.cust-mini-preview-wrap {
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: 8px;
    padding: 10px 12px;
}
:root[data-theme="dark"] .cust-mini-preview-wrap {
    background: #0d141f;
    border-color: #1e293b;
}

.cust-mini-preview-label {
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    font-weight: 700;
    color: var(--mu-muted-color);
    margin-bottom: 6px;
}

.cust-mini-preview-body {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.cust-mini-chip {
    padding: 4px 10px;
    font-size: 0.78rem;
    border-radius: 9999px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.cust-mini-tab {
    padding: 4px 10px;
    font-size: 0.78rem;
    border-bottom: 2px solid;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.cust-mini-avatar {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 700;
}

.customizer-range-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.customizer-range-row input[type="range"] {
    flex: 1;
}
.customizer-range-badge {
    min-width: 58px;
    text-align: center;
    font-size: 0.78rem;
    font-weight: 700;
    padding: 3px 8px;
    background: var(--mu-background-color);
    border-radius: 6px;
    color: var(--mu-muted-color);
    border: 1px solid var(--mu-border-color);
}

.customizer-submit-bar {
    margin-top: 1.25rem;
    padding-top: 1rem;
    border-top: 1px solid var(--mu-border-color);
}
.customizer-submit-bar button {
    width: 100%;
    justify-content: center;
}

/* ==========================================================================
   PANNEAU DE PRÉVISUALISATION (COLONNE DROITE)
   ========================================================================== */
.customizer-preview-panel {
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: var(--mu-border-radius, 8px);
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: sticky;
    top: 20px;
}
:root[data-theme="dark"] .customizer-preview-panel {
    background: #101824;
    border-color: #1e293b;
}

.preview-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.65rem 1rem;
    background: var(--mu-background-color);
    border-bottom: 1px solid var(--mu-border-color);
    gap: 0.75rem;
    flex-wrap: wrap;
}
:root[data-theme="dark"] .preview-toolbar {
    background: #0b1118;
    border-color: #1e293b;
}

.preview-toolbar-left,
.preview-toolbar-right {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.cust-view-switcher {
    display: inline-flex;
    background: var(--section-bg, #f1f5f9);
    padding: 3px;
    border-radius: 8px;
    gap: 3px;
    border: 1px solid var(--mu-border-color);
}
:root[data-theme="dark"] .cust-view-switcher {
    background: #141f2e;
    border-color: #233142;
}

.cust-view-btn {
    border: none;
    background: none;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    color: var(--mu-muted-color);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.cust-view-btn:hover {
    color: var(--mu-color);
}
:root[data-theme="dark"] .cust-view-btn:hover {
    color: #f8fafc;
}
.cust-view-btn.is-active {
    background: var(--mu-card-background-color);
    color: var(--mu-primary);
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
}
:root[data-theme="dark"] .cust-view-btn.is-active {
    background: #0b1118;
    color: var(--mu-primary);
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);
}

.preview-device-pills,
.preview-mode-pills {
    display: inline-flex;
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: 8px;
    padding: 2px;
}
:root[data-theme="dark"] .preview-device-pills,
:root[data-theme="dark"] .preview-mode-pills {
    background: #131c26;
    border-color: #233142;
}

.cust-device-btn,
.lp-mode-btn {
    background: transparent;
    border: none;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--mu-muted-color);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    transition: all 0.15s ease;
}
.cust-device-btn:hover,
.lp-mode-btn:hover {
    color: var(--mu-color);
}
.cust-device-btn.is-active,
.lp-mode-btn.is-active {
    background: var(--mu-primary);
    color: #ffffff;
}

.cust-tool-btn {
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: 8px;
    padding: 5px 8px;
    color: var(--mu-muted-color);
    cursor: pointer;
    transition: all 0.15s ease;
    font-size: 0.8rem;
}
.cust-tool-btn:hover {
    color: var(--mu-primary);
    border-color: var(--mu-primary);
}

.cust-preview-frame-wrap {
    background: #e2e8f0;
    height: 720px;
    overflow: hidden;
    position: relative;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 12px 0;
}
:root[data-theme="dark"] .cust-preview-frame-wrap {
    background: #080d14;
}

.cust-preview-iframe {
    border: none;
    width: 1280px;
    height: 980px;
    background: #ffffff;
    border-radius: 8px;
    transform-origin: top center;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
    transition: width 0.2s ease, transform 0.2s ease;
    display: block;
    flex-shrink: 0;
    max-width: none;
    min-width: 0;
}

@media (max-width: 1024px) {
    .customizer-grid { grid-template-columns: 1fr; }
    .customizer-preview-panel { position: static; }
    .cust-preview-frame-wrap { height: 520px; }
}

/* ==========================================================================
   Sélecteur de Couleur 2D Professionnel (Saturation/Luminosité + Teinte Hue 1D)
   ========================================================================== */
.evo-cp-popover {
    position: absolute;
    z-index: 10000;
    width: 260px;
    background: var(--mu-card-background-color);
    border: 1px solid var(--mu-border-color);
    border-radius: var(--mu-border-radius, 8px);
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.16);
    padding: 12px;
    box-sizing: border-box;
    user-select: none;
    -webkit-user-select: none;
}
:root[data-theme="dark"] .evo-cp-popover,
html[data-theme="dark"] .evo-cp-popover {
    background: #141e2a;
    border-color: #233142;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
}

.evo-cp-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}
.evo-cp-title {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--heading-color, var(--mu-color));
    display: flex;
    align-items: center;
    gap: 5px;
}
:root[data-theme="dark"] .evo-cp-title,
html[data-theme="dark"] .evo-cp-title {
    color: #e2e8f0;
}
.evo-cp-close {
    background: none;
    border: none;
    color: var(--mu-muted-color);
    cursor: pointer;
    padding: 2px 6px;
    font-size: 0.85rem;
    border-radius: 4px;
}
.evo-cp-close:hover {
    background: rgba(0, 0, 0, 0.05);
    color: var(--mu-color);
}

/* Zone 2D : Saturation (X) & Luminosité/Valeur (Y) */
.evo-cp-sat-val {
    position: relative;
    width: 100%;
    height: 150px;
    border-radius: 8px;
    cursor: crosshair;
    overflow: hidden;
    margin-bottom: 10px;
    background-color: #ff0000;
}
.evo-cp-sat-white {
    position: absolute;
    inset: 0;
    background: linear-gradient(to right, #ffffff, rgba(255, 255, 255, 0));
}
.evo-cp-val-black {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, #000000, rgba(0, 0, 0, 0));
}
.evo-cp-cursor {
    position: absolute;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid #ffffff;
    box-shadow: 0 0 3px rgba(0, 0, 0, 0.8), inset 0 0 2px rgba(0, 0, 0, 0.5);
    transform: translate(-50%, -50%);
    pointer-events: none;
    top: 0;
    left: 0;
}

/* Réglette Arc-en-ciel 1D (Teinte / Hue 0–360°) */
.evo-cp-hue-slider-wrap {
    margin-bottom: 10px;
}
.evo-cp-hue-slider {
    position: relative;
    width: 100%;
    height: 14px;
    border-radius: 7px;
    background: linear-gradient(to right, #f00 0%, #ff0 17%, #0f0 33%, #0ff 50%, #00f 67%, #f0f 83%, #f00 100%);
    cursor: pointer;
}
.evo-cp-hue-thumb {
    position: absolute;
    top: 50%;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: #ffffff;
    border: 2px solid rgba(0, 0, 0, 0.4);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    transform: translate(-50%, -50%);
    pointer-events: none;
    left: 0;
}

/* Footer : Échantillon témoin + Champ Hex + Bouton Auto */
.evo-cp-footer {
    display: flex;
    align-items: center;
    gap: 8px;
}
.evo-cp-swatch-preview {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    border: 1px solid var(--mu-border-color);
    flex-shrink: 0;
    box-shadow: inset 0 0 2px rgba(0, 0, 0, 0.1);
}
.evo-cp-hex-input-wrap {
    display: flex;
    align-items: center;
    flex: 1;
    border: 1px solid var(--mu-border-color);
    border-radius: 6px;
    padding: 0 6px;
    background: var(--mu-background-color);
}
:root[data-theme="dark"] .evo-cp-hex-input-wrap,
html[data-theme="dark"] .evo-cp-hex-input-wrap {
    background: #0d1520;
    border-color: #233142;
}
.evo-cp-hex-prefix {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--mu-muted-color);
    user-select: none;
}
.evo-cp-hex-input {
    border: none;
    outline: none;
    background: transparent;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 0.85rem;
    color: var(--mu-color);
    padding: 5px 4px;
    width: 100%;
}
:root[data-theme="dark"] .evo-cp-hex-input,
html[data-theme="dark"] .evo-cp-hex-input {
    color: #e2e8f0;
}
.evo-cp-auto-btn {
    padding: 5px 10px;
    font-size: 0.78rem;
    flex-shrink: 0;
}
</style>

<script>
(function() {
    const frame = document.getElementById('custPreviewFrame');
    const wrap = document.getElementById('custPreviewWrap');
    const form = document.getElementById('evoCustomizerForm');
    const btnLight = document.getElementById('btnPreviewLight');
    const btnDark = document.getElementById('btnPreviewDark');
    const btnReload = document.getElementById('btnReloadFrame');

    // Dictionnaire des valeurs par défaut injecté par PHP
    window.THEME_DEFAULTS = {{ themeDefaultsJson | raw }};

    let previewMode = 'light';

    const fontStacks = {
        default: 'inherit',
        system: 'system-ui, -apple-system, sans-serif',
        jakarta: '"Plus Jakarta Sans", Inter, system-ui, sans-serif',
        serif: 'Georgia, "Times New Roman", serif',
        humanist: '"Gill Sans", "Trebuchet MS", sans-serif',
        monospace: 'ui-monospace, monospace'
    };

    function isHex(v) {
        return typeof v === 'string' && /^#[0-9a-fA-F]{6}$/.test(v.trim());
    }

    // Récupère la valeur active brute (nombre, texte, select, hex)
    function rawValOf(id, fallback) {
        const el = document.getElementById('cust_' + id);
        if (el && el.value !== undefined && el.value !== null && String(el.value).trim() !== '') {
            return String(el.value).trim();
        }
        if (window.THEME_DEFAULTS && window.THEME_DEFAULTS[id] !== undefined && window.THEME_DEFAULTS[id] !== null && String(window.THEME_DEFAULTS[id]).trim() !== '') {
            return String(window.THEME_DEFAULTS[id]).trim();
        }
        return fallback !== undefined ? fallback : '';
    }

    // Récupère la valeur active couleur hexadécimale validée
    function valOf(id, fallback) {
        const raw = rawValOf(id, '');
        if (isHex(raw)) return raw;
        if (fallback !== undefined && fallback !== null) return fallback;
        return '';
    }

    function darkenHex(hex, factor) {
        if (!isHex(hex)) return hex;
        const num = parseInt(hex.replace('#', ''), 16);
        const r = Math.max(0, Math.min(255, Math.floor(((num >> 16) & 255) * factor)));
        const g = Math.max(0, Math.min(255, Math.floor(((num >> 8) & 255) * factor)));
        const b = Math.max(0, Math.min(255, Math.floor((num & 255) * factor)));
        return '#' + (16777216 + (r << 16) + (g << 8) + b).toString(16).slice(1);
    }

    function contrastFor(hex) {
        if (!isHex(hex)) return '#ffffff';
        const num = parseInt(hex.replace('#', ''), 16);
        const r = (num >> 16) & 255;
        const g = (num >> 8) & 255;
        const b = num & 255;
        const yiq = (r * 299 + g * 587 + b * 114) / 1000;
        return yiq >= 150 ? '#0f172a' : '#ffffff';
    }

    function getFrameDoc() {
        try {
            return frame.contentDocument || frame.contentWindow.document;
        } catch(e) {
            return null;
        }
    }

    // Bascule du Mode Clair / Sombre
    function setPreviewMode(mode) {
        previewMode = (mode === 'dark') ? 'dark' : 'light';
        if (btnLight) btnLight.classList.toggle('is-active', previewMode === 'light');
        if (btnDark) btnDark.classList.toggle('is-active', previewMode === 'dark');
        if (form) form.dataset.activeMode = previewMode;

        const doc = getFrameDoc();
        if (doc && doc.documentElement) {
            if (previewMode === 'dark') {
                doc.documentElement.setAttribute('data-theme', 'dark');
                doc.documentElement.classList.add('theme-dark');
                doc.documentElement.classList.remove('theme-light');
            } else {
                doc.documentElement.removeAttribute('data-theme');
                doc.documentElement.classList.add('theme-light');
                doc.documentElement.classList.remove('theme-dark');
            }
        }
        syncPreview();
    }

    // Extraction du gabarit HTML depuis la balise <template>
    function buildShowroomHtml() {
        const tpl = document.getElementById('evoShowroomTemplate');
        return tpl ? tpl.innerHTML : '';
    }

    let currentView = 'live'; // 'live' (site réel) ou 'components' (showroom complet)

    function initPreview() {
        if (!frame) return;
        if (currentView === 'live') {
            frame.removeAttribute('srcdoc');
            const targetUrl = '{{ siteHomeUrl }}' + (('{{ siteHomeUrl }}'.indexOf('?') === -1) ? '?' : '&') + 'preview_customizer=1';
            frame.src = targetUrl;
        } else {
            frame.removeAttribute('src');
            frame.srcdoc = buildShowroomHtml();
        }
    }

    frame.addEventListener('load', function() {
        setPreviewMode(previewMode);
        syncPreview();
        updatePreviewScale();
        setTimeout(updatePreviewScale, 80);
    });

    // Synchronisation universelle en direct :
    // 1. Met à jour les éléments du showroom dans l'iframe
    // 2. Met à jour les mini-previews inline sous les yeux de l'utilisateur
    function syncPreview() {
        const doc = getFrameDoc();
        const isDark = (previewMode === 'dark');

        // Récupération des valeurs actives
        const accent = valOf('accent_color', '#1d4ed8');
        const accentHover = valOf('accent_hover_color', darkenHex(accent, 0.84));
        const accentFg = contrastFor(accent);
        const btnRadius = parseInt(rawValOf('btn_radius', '-1'), 10);
        const borderRadius = parseInt(rawValOf('border_radius', '-1'), 10);
        const maxWidth = rawValOf('content_max_width', 'default');
        const fontBodyKey = rawValOf('font_family', 'default');
        const fontHKey = rawValOf('heading_font_family', 'default');

        // Couleurs de surface et de page
        const pageBg = isDark ? valOf('dark_bg_color', '#0b1118') : valOf('light_bg_color', '#faf9f6');
        const sectionBg = isDark ? valOf('dark_section_bg_color', '#111827') : valOf('light_section_bg_color', '#f1f5f9');
        const cardBg = isDark ? valOf('dark_card_bg_color', '#141e2a') : valOf('light_card_bg_color', '#ffffff');
        const borderColor = isDark ? valOf('dark_border_color', '#233142') : valOf('light_border_color', '#e2e8f0');

        // Typographie
        const headingColor = isDark ? valOf('dark_heading_color', '#f1f5f9') : valOf('light_heading_color', '#0f172a');
        const textColor = isDark ? valOf('dark_text_color', '#e2e8f0') : valOf('light_text_color', '#1e293b');
        const mutedColor = isDark ? valOf('dark_muted_color', '#94a3b8') : valOf('light_muted_color', '#64748b');

        // En-tête & Menus
        const headerBg = isDark ? valOf('dark_header_bg_color', '#131c26') : valOf('light_header_bg_color', '#ffffff');
        const headerDropdownBg = isDark ? valOf('dark_header_dropdown_bg', '#131c26') : valOf('header_dropdown_bg', '#ffffff');
        const headerLink = valOf('header_link_color', isDark ? '#e2e8f0' : '#1e293b');
        const headerLinkHover = valOf('header_link_hover', accent);
        const headerLinkHoverBg = valOf('header_link_hover_bg', isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.04)');

        // Bouton principal
        const btnPriText = valOf('btn_primary_text_color', accentFg);

        // Bouton secondaire
        const btnSecBg = isDark ? valOf('dark_btn_secondary_bg', '#1e293b') : valOf('btn_secondary_bg', '#f1f5f9');
        const btnSecText = isDark ? valOf('dark_btn_secondary_text', '#e2e8f0') : valOf('btn_secondary_text', '#334155');
        const btnSecBorder = isDark ? valOf('dark_btn_secondary_border', '#334458') : valOf('btn_secondary_border', '#cbd5e1');
        const btnSecHoverBg = isDark ? valOf('dark_btn_secondary_hover_bg', '#283244') : valOf('btn_secondary_hover_bg', '#e2e8f0');
        const btnSecHoverText = isDark ? valOf('dark_btn_secondary_hover_text', '#ffffff') : valOf('btn_secondary_hover_text', '#0f172a');

        // Liens
        const linkColor = isDark ? valOf('dark_link_color', '#60a5fa') : valOf('link_color', accent);
        const linkHoverColor = isDark ? valOf('dark_link_hover_color', '#93c5fd') : valOf('link_hover_color', accentHover);

        // Footer
        const footerBg = isDark ? valOf('dark_footer_bg_color', '#0b1118') : valOf('light_footer_bg_color', '#faf9f6');
        const footerText = valOf('footer_text_color', mutedColor);
        const footerLink = valOf('footer_link_color', linkColor);
        const footerLinkHover = valOf('footer_link_hover_color', linkHoverColor);

        // Nouveaux composants ultra-ciblés
        // 1. Hero Banner
        const heroBg = isDark ? valOf('dark_hero_bg_color', '#131c26') : valOf('hero_bg_color', sectionBg);
        const heroTitle = isDark ? valOf('dark_hero_title_color', '#ffffff') : valOf('hero_title_color', headingColor);

        // 2. Formulaires & Saisie
        const formInputBg = isDark ? valOf('dark_form_input_bg', '#101824') : valOf('form_input_bg', cardBg);
        const formInputBorder = isDark ? valOf('dark_form_input_border', '#233142') : valOf('form_input_border', borderColor);
        const formInputFocus = valOf('form_input_focus', accent);
        const formLabel = isDark ? valOf('dark_form_label_color', '#cbd5e1') : valOf('form_label_color', textColor);

        // 3. Statuts & Pastilles
        const badgeBg = valOf('badge_bg_color', accent);
        const badgeText = valOf('badge_text_color', accentFg);
        const chipBg = valOf('chip_bg_color', isDark ? '#1e293b' : '#f1f5f9');
        const chipText = valOf('chip_text_color', isDark ? '#e2e8f0' : '#475569');
        const chipActiveBg = valOf('chip_active_bg_color', accent);
        const chipActiveText = valOf('chip_active_text_color', accentFg);

        // 4. Tableaux
        const tableHeaderBg = isDark ? valOf('dark_table_header_bg', '#1e293b') : valOf('table_header_bg', '#f8fafc');
        const tableStripeBg = valOf('table_stripe_bg', isDark ? 'rgba(255,255,255,0.02)' : 'rgba(0,0,0,0.02)');

        // 5. En-tête granularisé
        const headerBrand = isDark ? valOf('dark_header_brand_color', '#ffffff') : valOf('header_brand_color', headingColor);
        const headerBorder = isDark ? valOf('dark_header_border_color', '#233142') : valOf('header_border_color', borderColor);
        const headerHeight = rawValOf('header_height', 'default');
        const cardShadow = rawValOf('card_shadow', 'default');

        // -------------------------------------------------------------
        // A. MISE À JOUR DES MINI-PREVIEWS DANS LE FORMULAIRE DE GAUCHE
        // -------------------------------------------------------------
        const updateMiniEl = (sel, styles) => {
            document.querySelectorAll(sel).forEach(el => {
                for (const [prop, val] of Object.entries(styles)) {
                    el.style[prop] = val;
                }
            });
        };

        // Bouton principal
        const brVal = btnRadius >= 0 ? btnRadius + 'px' : '';
        updateMiniEl('.js-mini-btn-pri', { background: accent, borderColor: accent, color: btnPriText, borderRadius: brVal });
        updateMiniEl('.js-mini-btn-pri-hover', { background: accentHover, borderColor: accentHover, color: btnPriText, borderRadius: brVal });
        updateMiniEl('.js-mini-accent-badge', { background: accent, color: accentFg });
        updateMiniEl('.js-mini-accent-tab', { borderColor: accent, color: accent });
        updateMiniEl('.js-mini-avatar', { background: accent, color: accentFg });

        // Bouton secondaire
        updateMiniEl('.js-mini-btn-sec', { background: btnSecBg, color: btnSecText, borderColor: btnSecBorder, borderRadius: brVal });
        updateMiniEl('.js-mini-btn-sec-hover', { background: btnSecHoverBg, color: btnSecHoverText, borderColor: btnSecHoverBg, borderRadius: brVal });

        // Liens
        updateMiniEl('.js-mini-link', { color: linkColor });
        updateMiniEl('.js-mini-link-hover', { color: linkHoverColor });

        // En-tête
        updateMiniEl('.js-mini-header', { background: headerBg, borderColor: headerBorder });
        updateMiniEl('.js-mini-nav-link', { color: headerLink });
        updateMiniEl('.js-mini-nav-hover', { color: headerLinkHover, background: headerLinkHoverBg });
        updateMiniEl('.js-mini-brand', { color: headerBrand });

        // Surfaces & Sections
        updateMiniEl('.js-mini-page-bg', { background: pageBg, borderColor: borderColor });
        updateMiniEl('.js-mini-section-alt', { background: sectionBg, borderColor: borderColor });
        const cardRad = borderRadius >= 0 ? borderRadius + 'px' : '';
        updateMiniEl('.js-mini-card', { background: cardBg, borderColor: borderColor, borderRadius: cardRad });

        // Typographie
        updateMiniEl('.js-mini-h3', { color: headingColor });
        updateMiniEl('.js-mini-text', { color: textColor });
        updateMiniEl('.js-mini-muted', { color: mutedColor });

        // Hero Banner
        updateMiniEl('.js-mini-hero-box', { background: heroBg, borderColor: borderColor });
        updateMiniEl('.js-mini-hero-title', { color: heroTitle });

        // Formulaires
        updateMiniEl('.js-mini-form-label', { color: formLabel });
        updateMiniEl('.js-mini-input', { background: formInputBg, borderColor: formInputBorder, color: textColor });
        updateMiniEl('.js-mini-input-focus', { background: formInputBg, borderColor: formInputFocus, outline: '2px solid ' + formInputFocus, color: textColor });

        // Badges & Chips
        updateMiniEl('.js-mini-badge', { background: badgeBg, color: badgeText });
        updateMiniEl('.js-mini-chip-inactive', { background: chipBg, color: chipText, borderColor: borderColor });
        updateMiniEl('.js-mini-chip-active', { background: chipActiveBg, color: chipActiveText });

        // Tableaux
        updateMiniEl('.js-mini-thead', { background: tableHeaderBg, color: headingColor });
        updateMiniEl('.js-mini-trow-odd', { background: 'transparent', color: textColor });
        updateMiniEl('.js-mini-trow-even', { background: tableStripeBg, color: textColor });

        // Footer
        updateMiniEl('.js-mini-footer-box', { background: footerBg, borderColor: borderColor });
        updateMiniEl('.js-mini-footer-text', { color: footerText });
        updateMiniEl('.js-mini-footer-link', { color: footerLink });
        updateMiniEl('.js-mini-footer-hover', { color: footerLinkHover });

        // -------------------------------------------------------------
        // B. MISE À JOUR DU SHOWROOM DANS L'IFRAME DE DROITE
        // -------------------------------------------------------------
        if (!doc || !doc.head) return;

        let styleTag = doc.getElementById('evo-customizer-live');
        if (!styleTag) {
            styleTag = doc.createElement('style');
            styleTag.id = 'evo-customizer-live';
            doc.head.appendChild(styleTag);
        }

        const rules = [];
        const extraSelectors = [];
        const setVar = (k, v) => { if (v) rules.push(k + ': ' + v + ';'); };

        // Variables d'accentuation

        // Variables passerelle µCSS (mucss.org)
        setVar('--mu-primary', accent);
        setVar('--mu-primary-hover', accentHover);
        setVar('--mu-primary-inverse', accentFg);
        setVar('--mu-background-color', pageBg);
        setVar('--mu-card-background-color', cardBg);
        setVar('--mu-card-border-color', borderColor);
        setVar('--mu-border-color', borderColor);
        setVar('--mu-color', textColor);
        setVar('--mu-accordion-border-color', borderColor);

        // Variables de surface

        // Variables de texte

        // Variables d'en-tête & footer

        // Liens & Boutons

        // Arrondis
        if (borderRadius >= 0) {
            setVar('--mu-border-radius', borderRadius + 'px');

            extraSelectors.push(`
                .card, .js-demo-card, .showroom-card, article, .declic-content, article#content, .sidebarModule, .alert, .msg, .panel, details, input, select, textarea {
                    border-radius: ${borderRadius}px;
                }
            `);
        }

        // Forme des boutons
        if (btnRadius >= 0) {
            setVar('--mu-button-border-radius', btnRadius + 'px');
            extraSelectors.push(`
                .button, button, input[type="button"], input[type="submit"], .btn, a[role="button"] {
                    border-radius: ${btnRadius}px;
                }
            `);
        }

        // Amplitude maximale du contenu (Largeur)
        if (maxWidth && maxWidth !== 'default') {
            setVar('--mu-container-max-width', maxWidth);

            extraSelectors.push(`
                .showroom-main, .declic-main, .declic-header-inner, .declic-banner-inner, .declic-footer-inner, .standard-page-container, .header-container, .homepage-container, #body-page, #header_content, .container, main {
                    max-width: ${maxWidth};
                }
            `);
        }

        // Polices de caractères
        if (fontBodyKey !== 'default' && fontStacks[fontBodyKey]) {
            setVar('--mu-font-family', fontStacks[fontBodyKey]);
            setVar('--mu-font-family-sans-serif', fontStacks[fontBodyKey]);
            extraSelectors.push(`body, p, input, select, button, article { font-family: ${fontStacks[fontBodyKey]}; }`);
        }
        if (fontHKey !== 'default' && fontStacks[fontHKey]) {
            extraSelectors.push(`h1, h2, h3, h4, h5, h6, .brand-title, .evo-page-header h1 { font-family: ${fontStacks[fontHKey]}; }`);
        }

        // Hero Banner
        extraSelectors.push(`
            #banner, .evo-banner, .declic-banner { background: ${heroBg}; }
            #banner h1, .banner-site-title, .evo-banner h1, .declic-banner h1, #siteDesc h1 { color: ${heroTitle}; }
        `);

        // Formulaires & Saisie
        extraSelectors.push(`
            input:not([type="button"]):not([type="submit"]):not([type="checkbox"]):not([type="radio"]):not([type="range"]),
            textarea, select {
                background: ${formInputBg};
                border-color: ${formInputBorder};
                color: ${textColor};
            }
            input:focus, textarea:focus, select:focus {
                border-color: ${formInputFocus};
                outline: 2px solid ${formInputFocus};
            }
            label, .form-label, fieldset legend {
                color: ${formLabel};
            }
        `);

        // Badges d'état & Pastilles filtres
        extraSelectors.push(`
            .badge { background: ${badgeBg}; color: ${badgeText}; }
            .evo-chip:not(.is-active) { background: ${chipBg}; color: ${chipText}; }
            .evo-chip.is-active { background: ${chipActiveBg}; color: ${chipActiveText}; }
        `);

        // Tableaux & Données structurées
        extraSelectors.push(`
            table thead th, table thead td, th { background: ${tableHeaderBg}; color: ${headingColor}; }
            table.table-striped tbody tr:nth-child(even), table tbody tr:nth-child(even) { background: ${tableStripeBg}; }
        `);

        // En-tête marque, bordure & hauteur
        extraSelectors.push(`
            .brand-title, #siteName { color: ${headerBrand}; }
            #evo-header, .evo-header, #header { border-bottom-color: ${headerBorder}; }
        `);
        if (headerHeight === 'compact') {
        } else if (headerHeight === 'spacious') {
        } else if (headerHeight === 'default') {
        }

        // Ombres des cartes
        if (cardShadow === 'none') {
            extraSelectors.push(`.card, .declic-card { box-shadow: none; }`);
        } else if (cardShadow === 'sm') {
            extraSelectors.push(`.card, .declic-card { box-shadow: 0 1px 3px rgba(0,0,0,0.06); }`);
        } else if (cardShadow === 'md') {
            extraSelectors.push(`.card, .declic-card { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }`);
        } else if (cardShadow === 'lg') {
            extraSelectors.push(`.card, .declic-card { box-shadow: 0 10px 25px rgba(0,0,0,0.12); }`);
        }

        // Sélecteurs prioritaires directs
        extraSelectors.push(`
            body { background: ${pageBg}; color: ${textColor}; }
            #evo-header, .evo-header, .declic-header, #header { background: ${headerBg}; border-color: ${borderColor}; }
            #navigation > li > ul, .nav-user-avatar-menu > ul, .js-nav-dropdown { background: ${headerDropdownBg}; border-color: ${borderColor}; }
            #navigation > li > a, .header-links a { color: ${headerLink}; }
            #navigation > li > a:hover, .header-links a:hover { color: ${headerLinkHover}; background: ${headerLinkHoverBg}; }
            .button.primary, button.primary, a.button.primary, a[role="button"] { background: ${accent}; border-color: ${accent}; color: ${btnPriText}; }
            .js-demo-btn-primary-hover, .button.primary:hover { background: ${accentHover}; border-color: ${accentHover}; color: ${btnPriText}; }
            .user-avatar-css { background: ${accent}; color: ${accentFg}; }
            .button.secondary, button.secondary, a.button.secondary, .js-demo-btn-secondary { background: ${btnSecBg}; color: ${btnSecText}; border-color: ${btnSecBorder}; }
            .js-demo-btn-secondary-hover, .button.secondary:hover { background: ${btnSecHoverBg}; color: ${btnSecHoverText}; border-color: ${btnSecHoverBg}; }
            .showroom-section-alt, .js-demo-section-alt, .section-alt, .evo-section-alt { background: ${sectionBg}; border-color: ${borderColor}; }
            .card, .js-demo-card, article, .declic-content, article#content, .sidebarModule { background: ${cardBg}; border-color: ${borderColor}; }
            main h1, main h2, main h3, .showroom-main h1, .showroom-main h2, .showroom-main h3, .js-demo-h1, .js-demo-h2, .js-demo-h3 { color: ${headingColor}; }
            main p, .showroom-main p, .js-demo-p, article p, section p, .card p, .declic-content p p { color: ${textColor}; }
            .showroom-section-title, .js-demo-muted { color: ${mutedColor}; border-color: ${borderColor}; }
            main a:not(.button):not([class*="btn"]):not([role="button"]), .showroom-main a:not(.button):not([class*="btn"]):not([role="button"]), .js-demo-link, article a:not(.button):not([class*="btn"]):not([role="button"]) { color: ${linkColor}; }
            main a:not(.button):not([class*="btn"]):not([role="button"]):hover, .showroom-main a:not(.button):not([class*="btn"]):not([role="button"]):hover, .js-demo-link-hover, article a:not(.button):not([class*="btn"]):not([role="button"]):hover { color: ${linkHoverColor}; }
            #evo-footer, .evo-footer { background: ${footerBg}; border-color: ${borderColor}; }
            #evo-footer, .evo-footer, #evo-footer p, .evo-footer p, #evo-footer span, .evo-footer span, .evo-footer-meta, .evo-footer-meta * { color: ${footerText}; }
            #evo-footer a, .evo-footer a, .evo-footer-links a, .footer-nav a, #evo-footer a *, .evo-footer a * { color: ${footerLink}; }
            #evo-footer a:hover, .evo-footer a:hover, .evo-footer-links a:hover, .footer-nav a:hover, #evo-footer a:hover *, .evo-footer a:hover * { color: ${footerLinkHover}; }
        `);

        styleTag.textContent = `
            :root, html, body {
                ${rules.join('\n')}
            }
            ${extraSelectors.join('\n')}
        `;
    }

    // Gestion de l'échelle d'affichage responsive du showroom
    function updatePreviewScale() {
        if (!frame || !wrap) return;
        const device = wrap.dataset.deviceView || 'desktop';
        const targetWidths = { desktop: 1280, tablet: 768, mobile: 390 };
        const w = targetWidths[device] || 1280;
        frame.style.width = w + 'px';

        const wrapW = wrap.clientWidth;
        const wrapH = wrap.clientHeight;
        const availableW = Math.max(280, wrapW - 24);
        const scale = Math.min(1, availableW / w);
        frame.style.transform = `scale(${scale})`;
        frame.style.height = Math.round(wrapH / scale) + 'px';
    }

    // Changement de taille d'appareil (Desktop, Tablette, Mobile)
    document.querySelectorAll('.cust-device-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.cust-device-btn').forEach(b => b.classList.remove('is-active'));
            this.classList.add('is-active');
            wrap.dataset.deviceView = this.dataset.device;
            updatePreviewScale();
        });
    });

    // Bascule des onglets de configuration (Général, En-tête, Contenu, Boutons, Footer)
    document.querySelectorAll('.cust-tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.cust-tab-btn').forEach(b => b.classList.remove('is-active'));
            document.querySelectorAll('.cust-tab-pane').forEach(p => p.classList.remove('is-active'));
            this.classList.add('is-active');
            const targetId = this.dataset.targetPane;
            const targetPane = document.getElementById(targetId);
            if (targetPane) targetPane.classList.add('is-active');
        });
    });

    // =========================================================================
    // CONTRÔLEUR DU SÉLECTEUR DE COULEUR 2D PROFESSIONNEL (FIGMA / CHROME DEVTOOLS)
    // =========================================================================
    const cpPopover = document.getElementById('evoColorPickerPopover');
    const cpSatVal = document.getElementById('evoCpSatVal');
    const cpCursor = document.getElementById('evoCpCursor');
    const cpHueSlider = document.getElementById('evoCpHueSlider');
    const cpHueThumb = document.getElementById('evoCpHueThumb');
    const cpSwatchPreview = document.getElementById('evoCpPreviewSwatch');
    const cpHexInput = document.getElementById('evoCpHexInput');
    const cpAutoBtn = document.getElementById('evoCpAutoBtn');
    const cpCloseBtn = document.getElementById('evoCpClose');

    let cpActiveTargetId = null;
    let cpActiveSwatchBtn = null;
    let cpActiveDefault = '';
    let cpH = 0; // 0 à 360
    let cpS = 1; // 0 à 1
    let cpV = 1; // 0 à 1

    function hsvToRgb(h, s, v) {
        const c = v * s;
        const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
        const m = v - c;
        let r = 0, g = 0, b = 0;
        if (h < 60) { r = c; g = x; }
        else if (h < 120) { r = x; g = c; }
        else if (h < 180) { g = c; b = x; }
        else if (h < 240) { g = x; b = c; }
        else if (h < 300) { r = x; b = c; }
        else { r = c; b = x; }
        return [Math.round((r + m) * 255), Math.round((g + m) * 255), Math.round((b + m) * 255)];
    }

    function rgbToHex(r, g, b) {
        return '#' + [r, g, b].map(x => x.toString(16).padStart(2, '0')).join('');
    }

    function hexToHsv(hex) {
        hex = hex.replace('#', '').trim();
        if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
        if (hex.length !== 6) return { h: 0, s: 1, v: 1 };
        const r = parseInt(hex.substring(0, 2), 16) / 255;
        const g = parseInt(hex.substring(2, 4), 16) / 255;
        const b = parseInt(hex.substring(4, 6), 16) / 255;
        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        const d = max - min;
        let h = 0;
        if (d !== 0) {
            if (max === r) h = ((g - b) / d) % 6;
            else if (max === g) h = (b - r) / d + 2;
            else h = (r - g) / d + 4;
            h = h * 60;
            if (h < 0) h += 360;
        }
        const s = max === 0 ? 0 : d / max;
        const v = max;
        return { h, s, v };
    }

    function updateColorPickerUI(triggerSync = true) {
        const pureRgb = hsvToRgb(cpH, 1, 1);
        if (cpSatVal) cpSatVal.style.backgroundColor = rgbToHex(...pureRgb);

        if (cpCursor) {
            cpCursor.style.left = (cpS * 100) + '%';
            cpCursor.style.top = ((1 - cpV) * 100) + '%';
        }

        if (cpHueThumb) {
            cpHueThumb.style.left = ((cpH / 360) * 100) + '%';
        }

        const currentRgb = hsvToRgb(cpH, cpS, cpV);
        const hex = rgbToHex(...currentRgb);

        if (cpSwatchPreview) cpSwatchPreview.style.backgroundColor = hex;
        if (cpHexInput) cpHexInput.value = hex.replace('#', '');

        if (cpActiveTargetId) {
            const input = document.getElementById(cpActiveTargetId);
            if (input) input.value = hex;
        }
        if (cpActiveSwatchBtn) {
            cpActiveSwatchBtn.style.backgroundColor = hex;
        }

        if (triggerSync) {
            syncPreview();
        }
    }

    function openColorPicker(btn) {
        cpActiveSwatchBtn = btn;
        cpActiveTargetId = btn.dataset.target;
        cpActiveDefault = btn.dataset.themeDefault || '';

        const input = document.getElementById(cpActiveTargetId);
        let startHex = (input && input.value && isHex(input.value)) ? input.value : cpActiveDefault;
        if (!isHex(startHex)) startHex = '#1d4ed8';

        const hsv = hexToHsv(startHex);
        cpH = hsv.h;
        cpS = hsv.s;
        cpV = hsv.v;

        const rect = btn.getBoundingClientRect();
        const popoverWidth = 260;
        const popoverHeight = 280;
        let left = rect.left + window.scrollX;
        let top = rect.bottom + window.scrollY + 6;

        if (left + popoverWidth > window.innerWidth - 10) {
            left = window.innerWidth - popoverWidth - 14;
        }
        if (rect.bottom + popoverHeight > window.innerHeight && rect.top > popoverHeight) {
            top = rect.top + window.scrollY - popoverHeight - 6;
        }

        cpPopover.style.left = Math.max(8, left) + 'px';
        cpPopover.style.top = Math.max(8, top) + 'px';
        cpPopover.style.display = 'block';

        updateColorPickerUI(false);
    }

    function closeColorPicker() {
        if (cpPopover) cpPopover.style.display = 'none';
        cpActiveSwatchBtn = null;
        cpActiveTargetId = null;
    }

    let isDraggingSatVal = false;
    function handleSatValEvent(e) {
        if (!cpSatVal) return;
        const rect = cpSatVal.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        const x = Math.max(0, Math.min(rect.width, clientX - rect.left));
        const y = Math.max(0, Math.min(rect.height, clientY - rect.top));
        cpS = x / rect.width;
        cpV = 1 - (y / rect.height);
        updateColorPickerUI(true);
    }

    if (cpSatVal) {
        cpSatVal.addEventListener('mousedown', function(e) {
            isDraggingSatVal = true;
            handleSatValEvent(e);
        });
        cpSatVal.addEventListener('touchstart', function(e) {
            isDraggingSatVal = true;
            handleSatValEvent(e);
        }, { passive: true });
    }

    let isDraggingHue = false;
    function handleHueEvent(e) {
        if (!cpHueSlider) return;
        const rect = cpHueSlider.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const x = Math.max(0, Math.min(rect.width, clientX - rect.left));
        cpH = (x / rect.width) * 360;
        if (cpH >= 360) cpH = 359.9;
        updateColorPickerUI(true);
    }

    if (cpHueSlider) {
        cpHueSlider.addEventListener('mousedown', function(e) {
            isDraggingHue = true;
            handleHueEvent(e);
        });
        cpHueSlider.addEventListener('touchstart', function(e) {
            isDraggingHue = true;
            handleHueEvent(e);
        }, { passive: true });
    }

    document.addEventListener('mousemove', function(e) {
        if (isDraggingSatVal) handleSatValEvent(e);
        if (isDraggingHue) handleHueEvent(e);
    });
    document.addEventListener('touchmove', function(e) {
        if (isDraggingSatVal) handleSatValEvent(e);
        if (isDraggingHue) handleHueEvent(e);
    }, { passive: true });

    document.addEventListener('mouseup', function() {
        isDraggingSatVal = false;
        isDraggingHue = false;
    });
    document.addEventListener('touchend', function() {
        isDraggingSatVal = false;
        isDraggingHue = false;
    });

    if (cpHexInput) {
        cpHexInput.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9a-fA-F]/g, '');
            if (val.length === 6) {
                const hex = '#' + val;
                const hsv = hexToHsv(hex);
                cpH = hsv.h;
                cpS = hsv.s;
                cpV = hsv.v;
                updateColorPickerUI(true);
            }
        });
    }

    if (cpAutoBtn) {
        cpAutoBtn.addEventListener('click', function() {
            if (cpActiveTargetId) {
                const input = document.getElementById(cpActiveTargetId);
                if (input) input.value = '';
            }
            if (cpActiveSwatchBtn) {
                cpActiveSwatchBtn.style.backgroundColor = cpActiveDefault || 'transparent';
            }
            closeColorPicker();
            syncPreview();
        });
    }

    if (cpCloseBtn) cpCloseBtn.addEventListener('click', closeColorPicker);

    document.addEventListener('mousedown', function(e) {
        if (cpPopover && cpPopover.style.display !== 'none') {
            if (!cpPopover.contains(e.target) && !e.target.closest('.js-open-colorpicker')) {
                closeColorPicker();
            }
        }
    });

    document.querySelectorAll('.js-open-colorpicker').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (cpActiveSwatchBtn === this && cpPopover.style.display !== 'none') {
                closeColorPicker();
            } else {
                openColorPicker(this);
            }
        });
    });

    // Synchronisation en cas de saisie clavier directe dans le champ hex
    document.querySelectorAll('.cust-hex-input, .customizer-color-hex').forEach(input => {
        input.addEventListener('input', function() {
            const picker = document.getElementById('picker_' + this.id.replace('cust_', ''));
            if (picker && isHex(this.value.trim())) {
                picker.style.backgroundColor = this.value.trim();
            }
            syncPreview();
        });
    });

    // Bouton de réinitialisation "Auto" vers la valeur du thème
    document.querySelectorAll('.js-clear-color').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const key = targetId.replace('cust_', '');
            const input = document.getElementById(targetId);
            const picker = document.getElementById('picker_' + key);
            const defaultVal = this.dataset.default || (window.THEME_DEFAULTS && window.THEME_DEFAULTS[key]) || '';
            if (input) {
                input.value = '';
            }
            if (picker && defaultVal) {
                picker.style.backgroundColor = defaultVal;
            }
            syncPreview();
        });
    });

    // Sliders et Sélecteurs
    document.querySelectorAll('input[type="range"]').forEach(range => {
        range.addEventListener('input', function() {
            const badge = document.getElementById('badge_' + this.id.replace('cust_', ''));
            if (badge) {
                const v = parseInt(this.value, 10);
                badge.textContent = v < 0 ? 'Auto' : (v + ' px');
            }
            syncPreview();
        });
    });

    document.querySelectorAll('select').forEach(sel => {
        sel.addEventListener('change', syncPreview);
    });

    // Commutateur de vue : Mon Site en direct vs Tous les Composants (µCSS)
    document.querySelectorAll('.cust-view-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.cust-view-btn').forEach(b => b.classList.remove('is-active'));
            this.classList.add('is-active');
            currentView = this.dataset.view;
            initPreview();
        });
    });

    // Boutons de bascule Clair / Sombre et Rafraîchissement
    if (btnLight) btnLight.addEventListener('click', () => setPreviewMode('light'));
    if (btnDark) btnDark.addEventListener('click', () => setPreviewMode('dark'));
    if (btnReload) btnReload.addEventListener('click', () => initPreview());

    window.addEventListener('resize', updatePreviewScale);

    // Démarrage initial
    initPreview();
})();
</script>
<style>
.cust-studio-topbar { position: sticky; top: 0; z-index: 20; background: var(--mu-card-background-color); border-bottom: 1px solid var(--mu-border-color); padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; }
.cust-studio-topbar .customizer-topbar-info { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.cust-studio-topbar .customizer-title { margin: 0; font-size: 1.05rem; }
.cust-unsaved-badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 600; background: var(--section-bg, var(--mu-background-color)); border: 1px solid var(--mu-border-color); color: var(--mu-muted-color); }
.cust-unsaved-badge.is-dirty { color: var(--mu-warning, #d97706); border-color: var(--mu-warning, #d97706); }
.cust-dirty-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--mu-warning, #d97706); }
.cust-history-group { display: inline-flex; gap: 4px; }
.customizer-grid.is-panel-collapsed { grid-template-columns: 0fr 1fr; gap: 0; }
.customizer-grid.is-panel-collapsed .customizer-controls-panel { overflow: hidden; opacity: 0; pointer-events: none; padding: 0; border: 0; }
.cust-sr-select { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
.cust-visual-choice-group { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-top: 6px; }
.cust-visual-card { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 10px; border-radius: 10px; border: 2px solid var(--mu-border-color); background: var(--mu-background-color); color: var(--mu-color); cursor: pointer; font-size: 0.78rem; font-weight: 600; text-align: center; transition: border-color .15s, transform .15s; }
.cust-visual-card svg { width: 72px; height: 42px; color: var(--mu-primary); }
.cust-visual-card:hover { border-color: var(--mu-primary); transform: translateY(-1px); }
.cust-visual-card.is-selected { border-color: var(--mu-primary); background: color-mix(in srgb, var(--mu-primary) 10%, var(--mu-card-background-color)); }
.cust-ann-mini-preview { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 8px; padding: 8px 12px; border-radius: 8px; background: var(--mu-primary); color: var(--mu-primary-inverse, #fff); font-size: 0.78rem; width: 100%; }
.cust-ann-mini-preview.is-disabled { opacity: 0.4; filter: grayscale(0.7); }
.cust-ann-badge { display: inline-flex; padding: 2px 7px; border-radius: 999px; background: rgba(255,255,255,0.22); font-weight: 700; font-size: 0.7rem; }
.cust-ann-cta { display: inline-flex; padding: 2px 9px; border-radius: 999px; background: #fff; color: #0f172a; font-weight: 700; font-size: 0.72rem; }
.cust-collapsible-card .cust-card-header { cursor: pointer; position: relative; padding-right: 26px; user-select: none; }
.cust-accordion-chevron { position: absolute; right: 4px; top: 4px; font-size: 0.8rem; color: var(--mu-muted-color); transition: transform .2s; }
.cust-collapsible-card.is-collapsed .cust-accordion-chevron { transform: rotate(-90deg); }
.cust-collapsible-card.is-collapsed > :not(.cust-card-header) { display: none; }
.cust-mini-picker-chip.is-custom-color .cust-chip-label::after { content: ' •'; color: var(--mu-primary); font-weight: 800; }
.evo-cp-swatches { display: grid; grid-template-columns: repeat(10, 1fr); gap: 5px; padding: 8px 12px 4px; }
.evo-cp-quick-swatch { width: 100%; aspect-ratio: 1; border-radius: 5px; border: 1px solid rgba(15,23,42,0.2); cursor: pointer; padding: 0; }
.evo-cp-quick-swatch:hover { transform: scale(1.12); }
/* === CUSTOMIZER PLEIN ÉCRAN À BARRE HORIZONTALE SUPÉRIEURE === */
body.evo-studio-fullscreen-active #header.adm-topbar,
body.evo-studio-fullscreen-active .adm-page-header,
body.evo-studio-fullscreen-active #alert-msg,
body.evo-studio-fullscreen-active #container > :not(#body),
body:has(.cust-fullscreen-studio) #header.adm-topbar,
body:has(.cust-fullscreen-studio) .adm-page-header { display: none; }
.customizer-admin-wrap.cust-fullscreen-studio {
    --mu-background-color: #f1f5f9;
    --mu-card-background-color: #ffffff;
    --mu-border-color: #e2e8f0;
    --mu-color: #0f172a;
    --mu-muted-color: #64748b;
    --mu-primary: var(--primary-color, #2563eb);
    --mu-primary-inverse: #ffffff;
    position: fixed; inset: 0; z-index: 1070; margin: 0; padding: 0; background: #f1f5f9; display: flex; flex-direction: column; overflow: hidden;
}
.cust-fullscreen-studio .cust-studio-topbar { height: 56px; flex: 0 0 56px; margin: 0; border-radius: 0; padding: 0 14px; background: #ffffff; border-bottom: 1px solid #e2e8f0; color: #0f172a; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: nowrap; z-index: 30; }
.cust-fullscreen-studio .customizer-topbar-info { display: inline-flex; align-items: center; gap: 8px; flex-wrap: nowrap; white-space: nowrap; flex-shrink: 0; }
.cust-fullscreen-studio .customizer-topbar-actions { display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap; white-space: nowrap; flex-shrink: 0; }
.cust-fullscreen-studio .cust-top-horiz-nav { display: inline-flex; align-items: center; gap: 4px; margin: 0; padding: 4px; border-radius: 9px; background: #f1f5f9; border: 1px solid #e2e8f0; overflow-x: auto; flex-wrap: nowrap; min-width: 0; scrollbar-width: none; }
.cust-fullscreen-studio .cust-top-horiz-nav::-webkit-scrollbar { display: none; }
.cust-fullscreen-studio .cust-top-horiz-nav .cust-tab-btn { flex: 0 0 auto; padding: 6px 10px; font-size: 0.77rem; white-space: nowrap; border-radius: 7px; }
.cust-fullscreen-studio .customizer-grid { position: relative; flex: 1 1 auto; display: block; height: calc(100vh - 56px); overflow: hidden; }
.cust-fullscreen-studio .customizer-preview-panel { position: absolute; inset: 0; height: 100%; max-height: none; border-radius: 0; border: 0; z-index: 1; display: flex; flex-direction: column; }
.cust-fullscreen-studio .cust-preview-frame-wrap { flex: 1 1 auto; height: auto; }
.cust-fullscreen-studio .customizer-controls-panel { position: absolute; top: 12px; left: 12px; bottom: 12px; width: min(410px, calc(100vw - 24px)); z-index: 15; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 14px; box-shadow: 0 20px 48px rgba(15, 23, 42, 0.25); padding: 14px; overflow-y: auto; transition: transform .22s cubic-bezier(.16,1,.3,1), opacity .18s; }
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] {
    --mu-card-background-color: #131826;
    --mu-background-color: #0f172a;
    --mu-border-color: #293548;
    --mu-color: #f1f5f9;
    --mu-muted-color: #94a3b8;
    background: #131826;
    color: #f1f5f9;
    border-color: #293548;
}
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-component-card { background: #1a2234; border-color: #293548; color: #f1f5f9; }
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-card-title,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-chip-label,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-drawer-head,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] #custFontSpecHead { color: #f8fafc; }
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-card-desc,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] .cust-mini-preview-label,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] #custFontSpecBody { color: #94a3b8; }
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] select,
.cust-fullscreen-studio .customizer-controls-panel[data-active-mode="dark"] input[type="text"]:not(.cust-hex-input) { background: #0f172a; color: #f1f5f9; border-color: #334155; }
.cust-fullscreen-studio .customizer-grid.is-panel-collapsed .customizer-controls-panel { transform: translateX(-110%); opacity: 0; pointer-events: none; }
.cust-drawer-head { display: flex; align-items: center; justify-content: space-between; padding-bottom: 10px; margin-bottom: 12px; border-bottom: 1px solid var(--mu-border-color, #e2e8f0); font-weight: 700; font-size: 0.85rem; }
.cust-drawer-close { width: 28px; height: 28px; border-radius: 7px; border: 1px solid var(--mu-border-color, #cbd5e1); background: var(--mu-background-color, #f1f5f9); color: var(--mu-color, #0f172a); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0; }
</style>
<script src="/admin/customizer-studio.js?v=20261202c" defer></script>