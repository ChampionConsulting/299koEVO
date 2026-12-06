<?php

namespace Core\Appearance;

use Core\Core;
use Utils\Util;

defined('ROOT') or exit('Access denied!');

/**
 * Gestionnaire universel de personnalisation sans code des thèmes (Theme Customizer).
 * Pilote l'ensemble des Design Tokens officiels µCSS (--mu-*) en mode Clair et Sombre
 * sans modifier aucun fichier source du thème.
 */
class ThemeCustomizer
{
    private static ?self $instance = null;
    private string $storageFile;

    private const ALLOWED_FONTS = [
        'default'   => ['label' => 'Police par défaut du thème', 'stack' => ''],
        'system'    => ['label' => 'System UI Moderne', 'stack' => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'],
        'jakarta'   => ['label' => 'Plus Jakarta Sans / Inter', 'stack' => '"Plus Jakarta Sans", Inter, system-ui, sans-serif'],
        'serif'     => ['label' => 'Éditorial Serif (Georgia / Playfair)', 'stack' => 'Georgia, "Playfair Display", "Times New Roman", serif'],
        'humanist'  => ['label' => 'Humaniste (Gill Sans / Trebuchet)', 'stack' => '"Gill Sans", "Trebuchet MS", system-ui, sans-serif'],
        'monospace' => ['label' => 'Technique Monospace', 'stack' => '"JetBrains Mono", "Fira Code", ui-monospace, monospace'],
    ];

    private const ALLOWED_WIDTHS = [
        'default' => 'Par défaut du thème',
        '960px'   => 'Étroite / Lecture (960 px)',
        '1080px'  => 'Compacte (1080 px)',
        '1200px'  => 'Standard équilibrée (1200 px)',
        '1360px'  => 'Large panoramique (1360 px)',
        '100%'    => 'Pleine largeur fluide (100 %)',
    ];

    public function __construct()
    {
        $this->storageFile = DATA_CORE_SETTINGS . 'theme_customizer.json';
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getActiveThemeSlug(): string
    {
        return (string) (Core::getInstance()->getConfigVal('theme') ?: 'default');
    }

    /**
     * Retourne la table des valeurs par défaut réelles du thème actif.
     * Permet aux pipettes de couleurs de refléter fidèlement le thème sans attendre JS.
     */
    public function getThemeDefaults(?string $themeSlug = null): array
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $slugLower = strtolower($slug);

        // Palette neutre universelle par défaut
        $defaults = [
            'accent_color' => '#1d4ed8',
            'accent_hover_color' => '#1e40af',
            'border_radius' => -1,
            'content_max_width' => 'default',
            'page_shell_mode' => 'boxed',
            'page_hero_style' => 'contained',
            'font_family' => 'default',
            'heading_font_family' => 'default',
            'btn_radius' => -1,
            'btn_primary_text_color' => '#ffffff',

            // Mode Clair
            'light_bg_color' => '#faf9f6',
            'light_section_bg_color' => '#f1f5f9',
            'light_header_bg_color' => '#ffffff',
            'header_dropdown_bg' => '#ffffff',
            'light_card_bg_color' => '#ffffff',
            'light_heading_color' => '#0f172a',
            'light_text_color' => '#1e293b',
            'light_muted_color' => '#64748b',
            'light_border_color' => '#e2e8f0',
            'btn_secondary_bg' => '#f1f5f9',
            'btn_secondary_text' => '#334155',
            'btn_secondary_border' => '#cbd5e1',
            'btn_secondary_hover_bg' => '#e2e8f0',
            'btn_secondary_hover_text' => '#0f172a',
            'header_link_color' => '#1e293b',
            'header_link_hover' => '#1d4ed8',
            'header_link_hover_bg' => '#f1f5f9',
            'link_color' => '#1d4ed8',
            'link_hover_color' => '#1e40af',
            'light_footer_bg_color' => '#faf9f6',
            'footer_text_color' => '#64748b',
            'footer_link_color' => '#1d4ed8',
            'footer_link_hover_color' => '#1e40af',

            // Mode Sombre
            'dark_bg_color' => '#0b1118',
            'dark_section_bg_color' => '#111827',
            'dark_header_bg_color' => '#131c26',
            'dark_header_dropdown_bg' => '#131c26',
            'dark_card_bg_color' => '#141e2a',
            'dark_heading_color' => '#f1f5f9',
            'dark_text_color' => '#e2e8f0',
            'dark_muted_color' => '#94a3b8',
            'dark_border_color' => '#233142',
            'dark_btn_secondary_bg' => '#1e293b',
            'dark_btn_secondary_text' => '#e2e8f0',
            'dark_btn_secondary_border' => '#334458',
            'dark_btn_secondary_hover_bg' => '#283244',
            'dark_btn_secondary_hover_text' => '#ffffff',
            'dark_link_color' => '#60a5fa',
            'dark_link_hover_color' => '#93c5fd',
            'dark_footer_bg_color' => '#0b1118',

            // Ombres, En-tête ciblé, Formulaires, Badges, Tableaux, Hero
            'card_shadow' => 'sm',
            'container_layout_mode' => 'fluid',
            'header_width' => 'full',
            'footer_width' => 'full',
            'header_brand_color' => '#1d4ed8',
            'dark_header_brand_color' => '#60a5fa',
            'header_border_color' => '#e2e8f0',
            'dark_header_border_color' => '#233142',
            'header_height' => 'default',
            'form_input_bg' => '#ffffff',
            'dark_form_input_bg' => '#141e2a',
            'form_input_border' => '#cbd5e1',
            'dark_form_input_border' => '#334458',
            'form_input_focus' => '#1d4ed8',
            'form_label_color' => '#334155',
            'dark_form_label_color' => '#e2e8f0',
            'badge_bg_color' => '#1d4ed8',
            'badge_text_color' => '#ffffff',
            'chip_bg_color' => '#f1f5f9',
            'chip_text_color' => '#475569',
            'chip_active_bg_color' => '#1d4ed8',
            'chip_active_text_color' => '#ffffff',
            'table_header_bg' => '#f8fafc',
            'dark_table_header_bg' => '#141e2a',
            'table_stripe_bg' => '#f8fafc',
            'hero_bg_color' => '#f1f5f9',
            'dark_hero_bg_color' => '#111827',
            'hero_title_color' => '#0f172a',
            'dark_hero_title_color' => '#f1f5f9',
        ];

        if ($slugLower === 'minimalcore') {
            $defaults['accent_color'] = '#0284c7';
            $defaults['accent_hover_color'] = '#0369a1';
            $defaults['light_bg_color'] = '#f8fafc';
            $defaults['light_section_bg_color'] = '#f1f5f9';
            $defaults['light_header_bg_color'] = '#ffffff';
            $defaults['header_dropdown_bg'] = '#ffffff';
            $defaults['link_color'] = '#0284c7';
            $defaults['link_hover_color'] = '#0369a1';
            $defaults['header_link_hover'] = '#0284c7';
            $defaults['footer_link_color'] = '#0284c7';
            $defaults['footer_link_hover_color'] = '#0369a1';
            $defaults['dark_link_color'] = '#38bdf8';
            $defaults['dark_link_hover_color'] = '#7dd3fc';
        } elseif ($slugLower === 'declic') {
            $defaults['accent_color'] = '#1d4ed8';
            $defaults['accent_hover_color'] = '#1e40af';
            $defaults['light_bg_color'] = '#faf9f6';
            $defaults['light_section_bg_color'] = '#f3f1ec';
            $defaults['light_header_bg_color'] = '#faf9f6';
            $defaults['header_dropdown_bg'] = '#ffffff';
            $defaults['light_heading_color'] = '#16181d';
            $defaults['light_text_color'] = '#16181d';
            $defaults['light_muted_color'] = '#5a6070';
            $defaults['light_border_color'] = '#e5e2da';
            $defaults['btn_secondary_bg'] = '#f3f1ec';
            $defaults['btn_secondary_text'] = '#16181d';
            $defaults['btn_secondary_border'] = '#d0ccc0';
            $defaults['btn_secondary_hover_bg'] = '#e5e2da';
            $defaults['btn_secondary_hover_text'] = '#16181d';
            $defaults['header_link_color'] = '#16181d';
            $defaults['header_link_hover'] = '#1d4ed8';
            $defaults['header_link_hover_bg'] = '#f3f1ec';
            $defaults['light_footer_bg_color'] = '#faf9f6';
            $defaults['footer_text_color'] = '#5a6070';
            $defaults['dark_bg_color'] = '#0c0f14';
            $defaults['dark_section_bg_color'] = '#131720';
            $defaults['dark_header_bg_color'] = '#0c0f14';
            $defaults['dark_header_dropdown_bg'] = '#131720';
            $defaults['dark_card_bg_color'] = '#131720';
            $defaults['dark_heading_color'] = '#f0ede6';
            $defaults['dark_text_color'] = '#d8d4cb';
            $defaults['dark_muted_color'] = '#8a867c';
            $defaults['dark_border_color'] = '#242a36';
            $defaults['dark_btn_secondary_bg'] = '#1a202c';
            $defaults['dark_btn_secondary_text'] = '#d8d4cb';
            $defaults['dark_btn_secondary_border'] = '#2d3545';
            $defaults['dark_footer_bg_color'] = '#0c0f14';
        }

        // Fusion déclarative des valeurs par défaut fournies par infos.json ("customizer_defaults") du thème
        if ($slug !== '') {
            $themeObj = new \Core\Theme($slug);
            $themeDeclaredDefaults = $themeObj->getCustomizerDefaults();
            if (!empty($themeDeclaredDefaults)) {
                $defaults = array_merge($defaults, $themeDeclaredDefaults);
            }
        }

        return $defaults;
    }

    public function getSchema(?string $themeSlug = null): array
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $fontOptions = [];
        foreach (self::ALLOWED_FONTS as $key => $meta) {
            $fontOptions[$key] = $meta['label'];
        }

        $universalSchema = [
            // =========================================================
            // ZONE 1 : Général & Typographie
            // =========================================================
            'font_family' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Typographie générale (texte)',
                'description' => 'Police appliquée au corps de texte de l\'ensemble du site.',
                'options' => $fontOptions,
                'default' => 'default',
            ],
            'heading_font_family' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Typographie des titres (H1–H6)',
                'description' => 'Police appliquée aux grands titres des pages, blocs et articles.',
                'options' => $fontOptions,
                'default' => 'default',
            ],
            'accent_color' => [
                'group' => 'general',
                'type' => 'color',
                'label' => 'Couleur principale d\'accentuation',
                'description' => 'Pilote les boutons principaux, liens actifs et badges sur tout le site.',
                'default' => '',
            ],
            'accent_hover_color' => [
                'group' => 'general',
                'type' => 'color',
                'label' => 'Couleur d\'accentuation au survol',
                'description' => 'Teinte appliquée lors du survol des éléments d\'action.',
                'default' => '',
            ],
            'border_radius' => [
                'group' => 'general',
                'type' => 'range',
                'label' => 'Arrondi des cartes et encarts (px)',
                'description' => 'Ajuste la douceur des angles. Laisser à -1 (Auto) pour garder le réglage du thème.',
                'min' => -1,
                'max' => 28,
                'step' => 1,
                'default' => -1,
            ],
            'content_max_width' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Largeur maximale du contenu',
                'description' => 'Contrôle l\'amplitude horizontale du conteneur principal du site.',
                'options' => self::ALLOWED_WIDTHS,
                'default' => 'default',
            ],
            'wide_content_max_width' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Largeur étendue (cartes & applications)',
                'description' => 'Largeur appliquée sur desktop aux pages et plugins larges (classe .evo-wide-layout).',
                'options' => [
                    '1280px' => 'Large (1280px)',
                    '1380px' => 'Très large (1380px — recommandé)',
                    '1520px' => 'Extra large (1520px)',
                    '100%'   => 'Pleine largeur (100%)',
                ],
                'default' => $defaults['wide_content_max_width'] ?? '1380px',
            ],
            'page_shell_mode' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Gabarit global des pages & plugins',
                'description' => 'Unifie l\'enveloppe visuelle de toutes les pages (accueil, pages CMS, recherche, agenda, blog…).',
                'options' => [
                    'seamless' => 'Moderne ouvert (sans boîte autour des plugins — unité Landing)',
                    'boxed'    => 'Éditorial encadré (carte centrée autour du contenu)',
                ],
                'default' => $defaults['page_shell_mode'] ?? 'boxed',
            ],
            'page_hero_style' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Style d\'en-tête des pages & plugins',
                'description' => 'Harmonise les bandeaux d\'en-tête de tous les plugins compatibles (.evo-plugin-hero).',
                'options' => [
                    'immersive' => 'Bandeau immersif pleine largeur (unité Landing)',
                    'contained' => 'Bandeau cadré (aligné au contenu)',
                    'minimal'   => 'Éditorial épuré (sans fond sombre)',
                ],
                'default' => $defaults['page_hero_style'] ?? 'contained',
            ],
            'container_layout_mode' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Agencement global du conteneur',
                'description' => 'Choisissez si les bandeaux s\'étirent d\'un bord à l\'autre ou si tout le site est contenu dans un cadre.',
                'options' => [
                    'fluid' => 'Bandeaux pleine largeur (Contenu central cadré)',
                    'boxed' => 'Tout encadré (Boîte centrée avec marges latérales)',
                    'full' => 'Tout étiré à 100%'
                ],
                'default' => 'fluid',
            ],
            'card_shadow' => [
                'group' => 'general',
                'type' => 'select',
                'label' => 'Ombre portée des cartes',
                'description' => 'Ajuste la profondeur et l\'élévation des blocs.',
                'options' => [
                    'none' => 'Aucune ombre (Flat)',
                    'sm' => 'Ombre douce (Éditorial)',
                    'md' => 'Ombre moyenne',
                    'lg' => 'Ombre marquée (Élévation forte)'
                ],
                'default' => 'sm',
            ],

            // =========================================================
            // ZONE 2 : En-tête & Menu (Header)
            // =========================================================
            'announcement_enabled' => [
                'group' => 'header',
                'type' => 'boolean',
                'label' => 'Afficher le bandeau d\'annonce supérieur',
                'description' => 'Affiche une barre d\'annonce discrète au-dessus de l\'en-tête (compatible avec les thèmes supportant le bandeau).',
                'default' => (bool) ($defaults['announcement_enabled'] ?? false),
            ],
            'announcement_badge' => [
                'group' => 'header',
                'type' => 'text',
                'label' => 'Bandeau d\'annonce : pastille / badge',
                'description' => 'Court libellé mis en avant à gauche du bandeau (ex : Info, Événement, Noël 2026).',
                'default' => (string) ($defaults['announcement_badge'] ?? ''),
            ],
            'announcement_text' => [
                'group' => 'header',
                'type' => 'text',
                'label' => 'Bandeau d\'annonce : texte principal',
                'description' => 'Message affiché dans la barre d\'annonce.',
                'default' => (string) ($defaults['announcement_text'] ?? ''),
            ],
            'announcement_cta_label' => [
                'group' => 'header',
                'type' => 'text',
                'label' => 'Bandeau d\'annonce : libellé du bouton',
                'description' => 'Texte du bouton d\'action à droite (ex : Découvrir, Programme).',
                'default' => (string) ($defaults['announcement_cta_label'] ?? ''),
            ],
            'announcement_cta_url' => [
                'group' => 'header',
                'type' => 'text',
                'label' => 'Bandeau d\'annonce : lien du bouton',
                'description' => 'URL interne ou externe ouverte au clic (ex : /agenda, /actualites).',
                'default' => (string) ($defaults['announcement_cta_url'] ?? ''),
            ],
            'light_header_bg_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Fond de l\'en-tête (Mode Clair)',
                'description' => 'Couleur de fond de la barre supérieure en mode clair.',
                'default' => '',
            ],
            'dark_header_bg_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Fond de l\'en-tête (Mode Sombre)',
                'description' => 'Couleur de la barre supérieure en mode sombre.',
                'default' => '',
            ],
            'header_dropdown_bg' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Fond des menus déroulants (Mode Clair)',
                'description' => 'Couleur de fond des sous-menus et du menu avatar en mode clair.',
                'default' => '',
            ],
            'dark_header_dropdown_bg' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Fond des menus déroulants (Mode Sombre)',
                'description' => 'Couleur de fond des sous-menus et du menu avatar en mode sombre.',
                'default' => '',
            ],
            'header_link_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Liens du menu : couleur',
                'description' => 'Couleur de texte des entrées de navigation principale.',
                'default' => '',
            ],
            'header_link_hover' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Liens du menu : couleur au survol',
                'description' => 'Couleur de texte quand la souris survole un élément du menu.',
                'default' => '',
            ],
            'header_link_hover_bg' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Liens du menu : fond au survol',
                'description' => 'Pastille d\'arrière-plan lors du survol d\'un lien de menu.',
                'default' => '',
            ],
            'header_brand_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Titre de marque / Logo (Mode Clair)',
                'description' => 'Couleur du titre du site dans l\'en-tête.',
                'default' => '',
            ],
            'dark_header_brand_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Titre de marque / Logo (Mode Sombre)',
                'description' => 'Couleur du titre du site en mode sombre.',
                'default' => '',
            ],
            'header_border_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Bordure inférieure de l\'en-tête (Mode Clair)',
                'description' => 'Ligne de séparation sous la barre de navigation.',
                'default' => '',
            ],
            'dark_header_border_color' => [
                'group' => 'header',
                'type' => 'color',
                'label' => 'Bordure inférieure de l\'en-tête (Mode Sombre)',
                'description' => 'Ligne sous la barre de navigation en mode sombre.',
                'default' => '',
            ],
            'header_height' => [
                'group' => 'header',
                'type' => 'select',
                'label' => 'Hauteur de la barre d\'en-tête',
                'description' => 'Format compact ou aéré.',
                'options' => [
                    'default' => 'Standard (70px)',
                    'compact' => 'Compacte (58px)',
                    'spacious' => 'Aérée (82px)'
                ],
                'default' => 'default',
            ],
            'header_width' => [
                'group' => 'header',
                'type' => 'select',
                'label' => 'Largeur de la barre d\'en-tête',
                'description' => 'Contrôle si l\'en-tête s\'étend bord à bord ou reste encadré avec le contenu.',
                'options' => [
                    'full' => 'Pleine largeur (100% de l\'écran, bord à bord)',
                    'boxed' => 'Encadré (aligné sur la largeur du contenu)'
                ],
                'default' => 'full',
            ],

            // =========================================================
            // ZONE 3 : Contenu & Cartes (Sections)
            // =========================================================
            'light_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond général de la page (Mode Clair)',
                'description' => 'Arrière-plan global du site en mode clair.',
                'default' => '',
            ],
            'dark_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond général de la page (Mode Sombre)',
                'description' => 'Arrière-plan global du site en mode sombre.',
                'default' => '',
            ],
            'light_section_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond des sections alternées (Mode Clair)',
                'description' => 'Arrière-plan des encarts, bannières et sections secondaires de page.',
                'default' => '',
            ],
            'dark_section_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond des sections alternées (Mode Sombre)',
                'description' => 'Arrière-plan des sections secondaires en mode sombre.',
                'default' => '',
            ],
            'light_card_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond des cartes et blocs (Mode Clair)',
                'description' => 'Surface des articles, encarts et sections de contenu.',
                'default' => '',
            ],
            'dark_card_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Fond des cartes et blocs (Mode Sombre)',
                'description' => 'Surface des cartes et conteneurs en mode sombre.',
                'default' => '',
            ],
            'light_heading_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur des titres H1–H3 (Mode Clair)',
                'description' => 'Couleur des titres principaux en mode clair.',
                'default' => '',
            ],
            'dark_heading_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur des titres H1–H3 (Mode Sombre)',
                'description' => 'Couleur des titres principaux en mode sombre.',
                'default' => '',
            ],
            'light_text_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur du texte principal (Mode Clair)',
                'description' => 'Couleur des paragraphes de lecture.',
                'default' => '',
            ],
            'dark_text_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur du texte principal (Mode Sombre)',
                'description' => 'Couleur des paragraphes en mode sombre.',
                'default' => '',
            ],
            'light_muted_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur du texte secondaire (Mode Clair)',
                'description' => 'Dates, légendes et métadonnées discrètes.',
                'default' => '',
            ],
            'dark_muted_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur du texte secondaire (Mode Sombre)',
                'description' => 'Légendes et métadonnées en mode sombre.',
                'default' => '',
            ],
            'light_border_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur des bordures (Mode Clair)',
                'description' => 'Contours des cartes, champs et séparateurs.',
                'default' => '',
            ],
            'dark_border_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Couleur des bordures (Mode Sombre)',
                'description' => 'Contours des cartes et séparateurs en mode sombre.',
                'default' => '',
            ],

            // Hero Banner
            'hero_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Bannière d\'accueil Hero : fond (Clair)',
                'description' => 'Couleur de fond du bandeau de présentation.',
                'default' => '',
            ],
            'dark_hero_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Bannière d\'accueil Hero : fond (Sombre)',
                'description' => 'Fond du bandeau en mode sombre.',
                'default' => '',
            ],
            'hero_title_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Bannière Hero : grand titre (Clair)',
                'description' => 'Couleur du grand titre dans la bannière.',
                'default' => '',
            ],
            'dark_hero_title_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Bannière Hero : grand titre (Sombre)',
                'description' => 'Couleur du titre hero en mode sombre.',
                'default' => '',
            ],

            // Formulaires & Saisie
            'form_input_bg' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Champs de saisie : fond (Clair)',
                'description' => 'Couleur de fond des inputs, textareas et selects.',
                'default' => '',
            ],
            'dark_form_input_bg' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Champs de saisie : fond (Sombre)',
                'description' => 'Fond des champs en mode sombre.',
                'default' => '',
            ],
            'form_input_border' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Champs de saisie : bordure (Clair)',
                'description' => 'Bordure au repos des champs de formulaire.',
                'default' => '',
            ],
            'dark_form_input_border' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Champs de saisie : bordure (Sombre)',
                'description' => 'Bordure des champs en mode sombre.',
                'default' => '',
            ],
            'form_input_focus' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Champs de saisie : halo actif / focus',
                'description' => 'Couleur de mise en valeur au clic / focus.',
                'default' => '',
            ],
            'form_label_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Libellés de formulaire (Labels Clair)',
                'description' => 'Couleur des étiquettes et légendes.',
                'default' => '',
            ],
            'dark_form_label_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Libellés de formulaire (Labels Sombre)',
                'description' => 'Couleur des étiquettes en mode sombre.',
                'default' => '',
            ],

            // Composants d'état & Taxonomie
            'badge_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Badges d\'état : couleur de fond',
                'description' => 'Arrière-plan des pastilles et compteurs.',
                'default' => '',
            ],
            'badge_text_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Badges d\'état : texte',
                'description' => 'Couleur du texte des badges.',
                'default' => '',
            ],
            'chip_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Pastilles / Filtres inactifs : fond',
                'description' => 'Fond des tags et boutons filtres non sélectionnés.',
                'default' => '',
            ],
            'chip_text_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Pastilles / Filtres inactifs : texte',
                'description' => 'Texte des pastilles non sélectionnées.',
                'default' => '',
            ],
            'chip_active_bg_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Pastilles / Filtres actifs : fond',
                'description' => 'Fond du tag ou filtre sélectionné.',
                'default' => '',
            ],
            'chip_active_text_color' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Pastilles / Filtres actifs : texte',
                'description' => 'Texte du filtre sélectionné.',
                'default' => '',
            ],

            // Tableaux & Données
            'table_header_bg' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Tableaux : fond en-tête (thead Clair)',
                'description' => 'Arrière-plan des cellules d\'en-tête de tableau.',
                'default' => '',
            ],
            'dark_table_header_bg' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Tableaux : fond en-tête (thead Sombre)',
                'description' => 'Arrière-plan thead en mode sombre.',
                'default' => '',
            ],
            'table_stripe_bg' => [
                'group' => 'content',
                'type' => 'color',
                'label' => 'Tableaux : lignes alternées zébrées',
                'description' => 'Fond des rangées impaires pour faciliter la lecture.',
                'default' => '',
            ],

            // =========================================================
            // ZONE 4 : Boutons & Actions
            // =========================================================
            'btn_radius' => [
                'group' => 'buttons',
                'type' => 'range',
                'label' => 'Forme des boutons (arrondi en px)',
                'description' => 'Indépendant de l\'arrondi des cartes. 0 = carré, 40 = pilule. -1 = Auto (thème).',
                'min' => -1,
                'max' => 40,
                'step' => 1,
                'default' => -1,
            ],
            'btn_primary_text_color' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Texte des boutons principaux',
                'description' => 'Par défaut calculé automatiquement pour rester lisible sur la couleur principale.',
                'default' => '',
            ],
            'btn_secondary_bg' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : fond',
                'description' => 'Fond des boutons secondaires (mode clair, et sombre si non redéfini).',
                'default' => '',
            ],
            'btn_secondary_text' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : texte',
                'description' => 'Couleur du texte des boutons secondaires.',
                'default' => '',
            ],
            'btn_secondary_border' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : bordure',
                'description' => 'Couleur du contour des boutons secondaires.',
                'default' => '',
            ],
            'btn_secondary_hover_bg' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : fond au survol',
                'description' => 'Fond du bouton secondaire quand on le survole.',
                'default' => '',
            ],
            'btn_secondary_hover_text' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : texte au survol',
                'description' => 'Couleur du texte du bouton secondaire au survol.',
                'default' => '',
            ],
            'dark_btn_secondary_bg' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : fond (Sombre)',
                'description' => 'Remplace le fond uniquement en mode sombre.',
                'default' => '',
            ],
            'dark_btn_secondary_text' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : texte (Sombre)',
                'description' => 'Remplace le texte uniquement en mode sombre.',
                'default' => '',
            ],
            'dark_btn_secondary_border' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : bordure (Sombre)',
                'description' => 'Remplace la bordure uniquement en mode sombre.',
                'default' => '',
            ],
            'dark_btn_secondary_hover_bg' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : fond au survol (Sombre)',
                'description' => 'Remplace le fond au survol uniquement en mode sombre.',
                'default' => '',
            ],
            'dark_btn_secondary_hover_text' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Boutons secondaires : texte au survol (Sombre)',
                'description' => 'Remplace le texte au survol uniquement en mode sombre.',
                'default' => '',
            ],
            'link_color' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Liens de texte : couleur',
                'description' => 'Couleur des liens dans les contenus (hors boutons).',
                'default' => '',
            ],
            'link_hover_color' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Liens de texte : couleur au survol',
                'description' => 'Couleur au survol des liens de texte, indépendante des boutons.',
                'default' => '',
            ],
            'dark_link_color' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Liens de texte : couleur (Sombre)',
                'description' => 'Remplace la couleur des liens en mode sombre.',
                'default' => '',
            ],
            'dark_link_hover_color' => [
                'group' => 'buttons',
                'type' => 'color',
                'label' => 'Liens de texte : survol (Sombre)',
                'description' => 'Remplace la couleur au survol des liens en mode sombre.',
                'default' => '',
            ],

            // =========================================================
            // ZONE 5 : Pied de page (Footer)
            // =========================================================
            'light_footer_bg_color' => [
                'group' => 'footer',
                'type' => 'color',
                'label' => 'Fond du pied de page (Mode Clair)',
                'description' => 'Couleur de fond du footer en mode clair.',
                'default' => '',
            ],
            'dark_footer_bg_color' => [
                'group' => 'footer',
                'type' => 'color',
                'label' => 'Fond du pied de page (Mode Sombre)',
                'description' => 'Couleur de fond du footer en mode sombre.',
                'default' => '',
            ],
            'footer_text_color' => [
                'group' => 'footer',
                'type' => 'color',
                'label' => 'Texte du pied de page',
                'description' => 'Couleur du texte général dans le footer.',
                'default' => '',
            ],
            'footer_link_color' => [
                'group' => 'footer',
                'type' => 'color',
                'label' => 'Liens du pied de page : couleur',
                'description' => 'Couleur des liens de navigation et mentions dans le footer.',
                'default' => '',
            ],
            'footer_link_hover_color' => [
                'group' => 'footer',
                'type' => 'color',
                'label' => 'Liens du pied de page : survol',
                'description' => 'Couleur lors du survol des liens dans le footer.',
                'default' => '',
            ],
            'footer_width' => [
                'group' => 'footer',
                'type' => 'select',
                'label' => 'Largeur du pied de page',
                'description' => 'Contrôle si le footer s\'étend bord à bord ou reste encadré avec le contenu.',
                'options' => [
                    'full' => 'Pleine largeur (100% de l\'écran, bord à bord)',
                    'boxed' => 'Encadré (aligné sur la largeur du contenu)'
                ],
                'default' => 'full',
            ],
        ];

        $infosPath = THEMES . $slug . '/infos.json';
        $infos = Util::readJsonFile($infosPath, true);
        if (is_array($infos) && isset($infos['customizer']) && is_array($infos['customizer'])) {
            foreach ($infos['customizer'] as $k => $def) {
                if (is_string($k) && preg_match('/^[a-zA-Z0-9_-]{1,48}$/', $k) && is_array($def)) {
                    $def['group'] = $def['group'] ?? 'theme';
                    $universalSchema[$k] = array_merge($universalSchema[$k] ?? [], $def);
                }
            }
        }

        return $universalSchema;
    }

    public function getValues(?string $themeSlug = null): array
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $schema = $this->getSchema($slug);
        $allStored = Util::readJsonFile($this->storageFile, true);
        $stored = (is_array($allStored) && isset($allStored[$slug]) && is_array($allStored[$slug]))
            ? $allStored[$slug]
            : [];

        $resolved = [];
        foreach ($schema as $key => $field) {
            $resolved[$key] = array_key_exists($key, $stored) ? $stored[$key] : ($field['default'] ?? '');
        }
        return $resolved;
    }

    public function saveValues(array $input, ?string $themeSlug = null): bool
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $schema = $this->getSchema($slug);
        $clean = [];

        foreach ($schema as $key => $field) {
            $type = $field['type'] ?? 'text';
            if (!array_key_exists($key, $input) && $type !== 'boolean') {
                continue;
            }
            $raw = $input[$key] ?? null;

            switch ($type) {
                case 'color':
                    $val = trim((string) $raw);
                    if ($val === '' || preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                        $clean[$key] = strtolower($val);
                    }
                    break;

                case 'select':
                    $val = (string) $raw;
                    $options = is_array($field['options'] ?? null) ? $field['options'] : [];
                    if (array_key_exists($val, $options)) {
                        $clean[$key] = $val;
                    }
                    break;

                case 'range':
                case 'number':
                    $min = isset($field['min']) ? (int) $field['min'] : 0;
                    $max = isset($field['max']) ? (int) $field['max'] : 100;
                    $clean[$key] = max($min, min($max, (int) $raw));
                    break;

                case 'boolean':
                    $clean[$key] = !empty($raw) && $raw !== '0' && $raw !== 'false';
                    break;

                default:
                    $clean[$key] = mb_substr(trim(strip_tags((string) $raw)), 0, 180);
                    break;
            }
        }

        $allStored = Util::readJsonFile($this->storageFile, true);
        if (!is_array($allStored)) {
            $allStored = [];
        }
        $allStored[$slug] = $clean;
        return (bool) Util::writeJsonFile($this->storageFile, $allStored);
    }

    public function resetValues(?string $themeSlug = null): bool
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $allStored = Util::readJsonFile($this->storageFile, true);
        if (!is_array($allStored)) {
            return true;
        }
        unset($allStored[$slug]);
        return (bool) Util::writeJsonFile($this->storageFile, $allStored);
    }

    public function buildCssOverrides(?string $themeSlug = null): string
    {
        $slug = $themeSlug ?: $this->getActiveThemeSlug();
        $schema = $this->getSchema($slug);
        $values = $this->getValues($slug);

        $globalVars = [];
        $lightVars = [];
        $darkVars = [];
        $extraRules = [];

        $isHex = static fn($v): bool => is_string($v) && (bool) preg_match('/^#[0-9a-f]{6}$/', $v);

        // 1. Identité & Survol (Standards universels µCSS mucss.org)
        $accent = (string) ($values['accent_color'] ?? '');
        if ($isHex($accent)) {
            $contrast = self::pickReadableContrast($accent);
            $globalVars[] = "--mu-primary: {$accent}";
            $globalVars[] = "--mu-primary-hover: {$accent}";
            $globalVars[] = "--mu-primary-focus: {$accent}";
            $globalVars[] = "--mu-primary-inverse: {$contrast}";
            $globalVars[] = "--primary-color: {$accent}";
        }

        $accentHover = (string) ($values['accent_hover_color'] ?? '');
        if ($isHex($accentHover)) {
            $globalVars[] = "--mu-primary-hover: {$accentHover}";
            $globalVars[] = "--mu-primary-focus: {$accentHover}";
            $globalVars[] = "--primary-hover-color: {$accentHover}";
        }

        // 2. Palette Mode Clair (Standards universels µCSS mucss.org)
        if ($isHex($values['light_bg_color'] ?? '')) {
            $c = $values['light_bg_color'];
            $lightVars[] = "--mu-background-color: {$c}";
            $lightVars[] = "--background-color: {$c}";
            $extraRules[] = 'html[data-theme="light"], html[data-theme="light"] body, html.theme-light body, body.theme-light { background-color: ' . $c . '; }';
        }
        if ($isHex($values['light_header_bg_color'] ?? '')) {
            $c = $values['light_header_bg_color'];
            $lightVars[] = "--header-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #header, html:not([data-theme="dark"]):not(.theme-dark) #header_content { background: ' . $c . '; }';
        }
        if ($isHex($values['header_dropdown_bg'] ?? '')) {
            $c = $values['header_dropdown_bg'];
            $lightVars[] = "--header-dropdown-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #navigation > li > ul, html:not([data-theme="dark"]):not(.theme-dark) .nav-user-avatar-menu > ul, html:not([data-theme="dark"]):not(.theme-dark) .js-nav-dropdown { background: ' . $c . '; }';
        }
        if ($isHex($values['light_section_bg_color'] ?? '')) {
            $c = $values['light_section_bg_color'];
            $lightVars[] = "--section-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) .section-alt, html:not([data-theme="dark"]):not(.theme-dark) .bg-alt, html:not([data-theme="dark"]):not(.theme-dark) .showroom-section-alt { background: ' . $c . '; }';
        }
        if ($isHex($values['light_card_bg_color'] ?? '')) {
            $c = $values['light_card_bg_color'];
            $lightVars[] = "--mu-card-background-color: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) .card, html:not([data-theme="dark"]):not(.theme-dark) article:not(.blog-article-editorial-card), html:not([data-theme="dark"]):not(.theme-dark) #content:not(:has(.blog-article-hero)), html:not([data-theme="dark"]):not(.theme-dark) .panel-body { background: ' . $c . '; }';
        }
        if ($isHex($values['light_heading_color'] ?? '')) {
            $c = $values['light_heading_color'];
            $lightVars[] = "--heading-color: {$c}";
            $extraRules[] = ':where(html:not([data-theme="dark"]):not(.theme-dark) main h1, html:not([data-theme="dark"]):not(.theme-dark) main h2, html:not([data-theme="dark"]):not(.theme-dark) main h3) { color: ' . $c . '; }';
        }
        if ($isHex($values['light_text_color'] ?? '')) {
            $c = $values['light_text_color'];
            $lightVars[] = "--mu-color: {$c}";
            $lightVars[] = "--font-color: {$c}";
        }
        if ($isHex($values['light_muted_color'] ?? '')) {
            $c = $values['light_muted_color'];
            $lightVars[] = "--mu-muted-color: {$c}";
            $lightVars[] = "--text-muted: {$c}";
        }
        if ($isHex($values['light_border_color'] ?? '')) {
            $c = $values['light_border_color'];
            $lightVars[] = "--mu-border-color: {$c}";
            $lightVars[] = "--mu-card-border-color: {$c}";
            $lightVars[] = "--border-color: {$c}";
        }

        // 3. Palette Mode Sombre (Standards universels µCSS mucss.org)
        if ($isHex($values['dark_bg_color'] ?? '')) {
            $c = $values['dark_bg_color'];
            $darkVars[] = "--mu-background-color: {$c}";
            $darkVars[] = "--background-color: {$c}";
            $extraRules[] = 'html[data-theme="dark"], html[data-theme="dark"] body, html.theme-dark body, body.theme-dark { background-color: ' . $c . '; }';
        }
        if ($isHex($values['dark_header_bg_color'] ?? '')) {
            $c = $values['dark_header_bg_color'];
            $darkVars[] = "--header-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #header, html.theme-dark #header, html[data-theme="dark"] #header_content, html.theme-dark #header_content { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_header_dropdown_bg'] ?? '')) {
            $c = $values['dark_header_dropdown_bg'];
            $darkVars[] = "--header-dropdown-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #navigation > li > ul, html[data-theme="dark"] .nav-user-avatar-menu > ul, html[data-theme="dark"] .js-nav-dropdown, body.theme-dark #navigation > li > ul, body.theme-dark .nav-user-avatar-menu > ul, body.theme-dark .js-nav-dropdown { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_section_bg_color'] ?? '')) {
            $c = $values['dark_section_bg_color'];
            $darkVars[] = "--section-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] .section-alt, html[data-theme="dark"] .bg-alt, html[data-theme="dark"] .showroom-section-alt, body.theme-dark .section-alt, body.theme-dark .showroom-section-alt { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_card_bg_color'] ?? '')) {
            $c = $values['dark_card_bg_color'];
            $darkVars[] = "--mu-card-background-color: {$c}";
            $extraRules[] = 'html[data-theme="dark"] .card, html[data-theme="dark"] article:not(.blog-article-editorial-card), html[data-theme="dark"] #content:not(:has(.blog-article-hero)), html[data-theme="dark"] .panel-body, body.theme-dark .card, body.theme-dark article:not(.blog-article-editorial-card), body.theme-dark #content:not(:has(.blog-article-hero)), body.theme-dark .panel-body { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_heading_color'] ?? '')) {
            $c = $values['dark_heading_color'];
            $darkVars[] = "--heading-color: {$c}";
            $extraRules[] = ':where(html[data-theme="dark"] main h1, html[data-theme="dark"] main h2, html[data-theme="dark"] main h3) { color: ' . $c . '; }';
        }
        if ($isHex($values['dark_text_color'] ?? '')) {
            $c = $values['dark_text_color'];
            $darkVars[] = "--mu-color: {$c}";
            $darkVars[] = "--font-color: {$c}";
        }
        if ($isHex($values['dark_muted_color'] ?? '')) {
            $c = $values['dark_muted_color'];
            $darkVars[] = "--mu-muted-color: {$c}";
            $darkVars[] = "--text-muted: {$c}";
        }
        if ($isHex($values['dark_border_color'] ?? '')) {
            $c = $values['dark_border_color'];
            $darkVars[] = "--mu-border-color: {$c}";
            $darkVars[] = "--mu-card-border-color: {$c}";
            $darkVars[] = "--border-color: {$c}";
        }

        // En-tête : liens et survol
        if ($isHex($values['header_link_color'] ?? '')) {
            $c = $values['header_link_color'];
            $globalVars[] = "--header-link: {$c}";
            $extraRules[] = '#navigation > li > a { color: ' . $c . '; }';
        }
        if ($isHex($values['header_link_hover'] ?? '')) {
            $c = $values['header_link_hover'];
            $globalVars[] = "--header-link-hover: {$c}";
            $extraRules[] = '#navigation > li > a:hover { color: ' . $c . '; }';
        }
        if ($isHex($values['header_link_hover_bg'] ?? '')) {
            $c = $values['header_link_hover_bg'];
            $globalVars[] = "--header-link-hover-bg: {$c}";
            $extraRules[] = '#navigation > li > a:hover { background: ' . $c . '; }';
        }

        // Pied de page (Footer)
        if ($isHex($values['light_footer_bg_color'] ?? '')) {
            $c = $values['light_footer_bg_color'];
            $lightVars[] = "--footer-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #footer, html:not([data-theme="dark"]):not(.theme-dark) #footer_content { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_footer_bg_color'] ?? '')) {
            $c = $values['dark_footer_bg_color'];
            $darkVars[] = "--footer-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #footer, html.theme-dark #footer, html[data-theme="dark"] #footer_content, html.theme-dark #footer_content { background: ' . $c . '; }';
        }
        if ($isHex($values['footer_text_color'] ?? '')) {
            $c = $values['footer_text_color'];
            $globalVars[] = "--footer-text: {$c}";
            $extraRules[] = '#footer, #footer p, #footer span, #footer_content, #footer_content * { color: ' . $c . '; }';
        }
        if ($isHex($values['footer_link_color'] ?? '')) {
            $c = $values['footer_link_color'];
            $globalVars[] = "--footer-link: {$c}";
            $extraRules[] = '#footer a, .footer-nav a, #footer_content a { color: ' . $c . '; }';
        }
        if ($isHex($values['footer_link_hover_color'] ?? '')) {
            $c = $values['footer_link_hover_color'];
            $globalVars[] = "--footer-link-hover: {$c}";
            $extraRules[] = '#footer a:hover, .footer-nav a:hover, #footer_content a:hover { color: ' . $c . '; }';
        }

        // 4. Typographie, Arrondi & Largeur
        $radius = isset($values['border_radius']) ? (int) $values['border_radius'] : -1;
        if ($radius >= 0 && $radius <= 28) {
            $globalVars[] = "--mu-border-radius: {$radius}px";
            $extraRules[] = ".card, article, #content, .sidebarModule, .alert { border-radius: {$radius}px; }";
        }

        $bodyFontKey = (string) ($values['font_family'] ?? 'default');
        if ($bodyFontKey !== 'default' && !empty(self::ALLOWED_FONTS[$bodyFontKey]['stack'])) {
            $stack = self::ALLOWED_FONTS[$bodyFontKey]['stack'];
            $globalVars[] = "--mu-font-family: {$stack}";
            $extraRules[] = "body, p, input, select, button, article { font-family: var(--mu-font-family); }";
        }

        $headingFontKey = (string) ($values['heading_font_family'] ?? 'default');
        if ($headingFontKey !== 'default' && !empty(self::ALLOWED_FONTS[$headingFontKey]['stack'])) {
            $stack = self::ALLOWED_FONTS[$headingFontKey]['stack'];
            $globalVars[] = "--font-heading: {$stack}";
            $extraRules[] = "h1, h2, h3, h4, h5, h6, .brand-title, #siteName { font-family: var(--font-heading); }";
        }

        $maxWidth = (string) ($values['content_max_width'] ?? 'default');
        $containerMode = (string) ($values['container_layout_mode'] ?? 'fluid');
        $headerWidth = (string) ($values['header_width'] ?? 'full');
        $footerWidth = (string) ($values['footer_width'] ?? 'full');

        if ($maxWidth !== 'default' && array_key_exists($maxWidth, self::ALLOWED_WIDTHS)) {
            $globalVars[] = "--container-max: {$maxWidth}";
            if ($maxWidth === '100%' || $containerMode === 'full') {
                $extraRules[] = "#container, #body-page { max-width: 100%; }";
                $extraRules[] = "#header_content, #footer_content { max-width: min(100%, 1440px); margin: 0 auto; padding-left: clamp(1rem, 3vw, 2.5rem); padding-right: clamp(1rem, 3vw, 2.5rem); }";
                $extraRules[] = ".evo-main, .declic-main, #body { max-width: 100%; padding-left: 0; padding-right: 0; }";
                $extraRules[] = "#body-page, #content { max-width: 100%; padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0; }";
                $extraRules[] = ".homepage-container { max-width: 100%; padding-left: 0; padding-right: 0; }";
            } elseif ($containerMode === 'boxed') {
                $extraRules[] = "#container { max-width: {$maxWidth}; margin-left: auto; margin-right: auto; box-shadow: var(--mu-card-box-shadow, 0 4px 20px rgba(0,0,0,0.08)); }";
                $extraRules[] = "#header, #footer { width: 100%; max-width: 100%; }";
                $extraRules[] = "#header_content, #body-page, #footer_content, .header-container, .footer-container { max-width: 100%; padding-left: 1.5rem; padding-right: 1.5rem; }";
            } else {
                $extraRules[] = "#container { width: 100%; max-width: 100%; }";
                if ($headerWidth === 'boxed') {
                    $extraRules[] = "#header { max-width: {$maxWidth}; margin-left: auto; margin-right: auto; }";
                } else {
                    $extraRules[] = "#header { width: 100%; max-width: 100%; }";
                    $extraRules[] = "#header_content, .header-container { max-width: {$maxWidth}; margin-left: auto; margin-right: auto; }";
                }
                if ($footerWidth === 'boxed') {
                    $extraRules[] = "#footer { max-width: {$maxWidth}; margin-left: auto; margin-right: auto; }";
                } else {
                    $extraRules[] = "#footer { width: 100%; max-width: 100%; }";
                    $extraRules[] = "#footer_content, .footer-container { max-width: {$maxWidth}; margin-left: auto; margin-right: auto; }";
                }
                $extraRules[] = "#body, .evo-main, .declic-main, #body-page { width: 100%; max-width: {$maxWidth}; margin-left: auto; margin-right: auto; }";
                $extraRules[] = "#body-page > #content { width: 100%; min-width: 0; flex: 1 1 auto; }";
                $wideWidth = (string) ($values['wide_content_max_width'] ?? '1380px');
                if (!in_array($wideWidth, ['1280px', '1380px', '1520px', '100%'], true)) {
                    $wideWidth = '1380px';
                }
                $wideExpr = ($wideWidth === '100%') ? '100%' : "min(96vw, {$wideWidth})";
                $extraRules[] = "body:has(.evo-wide-layout) #body, body:has(.evo-wide-layout) .evo-main, body:has(.evo-wide-layout) #body-page { max-width: {$wideExpr}; }";
                $extraRules[] = "body.plugin-homebuilder #body, body.page-homebuilder #body, body.plugin-homebuilder .evo-main, body.page-homebuilder .evo-main, body.plugin-homebuilder #body-page, body.page-homebuilder #body-page, body.plugin-homebuilder #content, body.page-homebuilder #content, body:has(.homebuilder-sections-stack) #body, body:has(.homebuilder-sections-stack) .evo-main, body:has(.homebuilder-sections-stack) #body-page, body:has(.homebuilder-sections-stack) #content { max-width: 100%; width: 100%; padding-left: 0; padding-right: 0; padding-top: 0; margin-left: 0; margin-right: 0; border-radius: 0; border: none; box-shadow: none; background: transparent; }";
            }
        } else {
            if ($headerWidth === 'boxed') {
                $extraRules[] = "#header { max-width: var(--container-max, 1180px); margin-left: auto; margin-right: auto; }";
            }
            if ($footerWidth === 'boxed') {
                $extraRules[] = "#footer { max-width: var(--container-max, 1180px); margin-left: auto; margin-right: auto; }";
            }
        }

        // 5b. Gabarit global unifié (Moderne ouvert vs Éditorial encadré — le Blog conserve toujours son confort éditorial)
        $shellMode = (string) ($values['page_shell_mode'] ?? 'boxed');
        if ($shellMode === 'seamless') {
            $extraRules[] = 'body.evo-core-layout:not(.plugin-blog) #content { background: transparent; border: none; box-shadow: none; border-radius: 0; padding-left: 0; padding-right: 0; }';
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) body.evo-core-layout:not(.plugin-blog) #content, html[data-theme="dark"] body.evo-core-layout:not(.plugin-blog) #content, body.theme-dark.evo-core-layout:not(.plugin-blog) #content { background: transparent; }';
        }

        // Pages système 403 / 404 / 500 (.dc-error-*)
        $extraRules[] = '.dc-error-wrap { min-height: 55vh; display: flex; align-items: center; justify-content: center; padding: 2.5rem 1.25rem; }';
        $extraRules[] = '.dc-error-card { width: 100%; max-width: 540px; padding: 2.5rem 2rem; text-align: center; background: var(--mu-card-background-color); border: 1px solid var(--mu-card-border-color, var(--mu-border-color)); border-radius: var(--mu-border-radius, 16px); box-shadow: var(--mu-card-box-shadow); color: var(--mu-color); }';
        $extraRules[] = '.dc-error-icon { width: 72px; height: 72px; margin: 0 auto 1.25rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.85rem; background: color-mix(in srgb, var(--mu-error, #dc2626) 12%, transparent); color: var(--mu-error, #dc2626); border: 1px solid color-mix(in srgb, var(--mu-error, #dc2626) 28%, transparent); }';
        $extraRules[] = '.dc-error-icon.tone-warning { background: color-mix(in srgb, var(--mu-warning, #d97706) 14%, transparent); color: var(--mu-warning, #d97706); border-color: color-mix(in srgb, var(--mu-warning, #d97706) 30%, transparent); }';
        $extraRules[] = '.dc-error-badge { display: inline-block; margin-bottom: 1rem; padding: 0.3rem 0.85rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; background: color-mix(in srgb, var(--mu-error, #dc2626) 12%, transparent); color: var(--mu-error, #dc2626); border: 1px solid color-mix(in srgb, var(--mu-error, #dc2626) 25%, transparent); }';
        $extraRules[] = '.dc-error-badge.tone-warning { background: color-mix(in srgb, var(--mu-warning, #d97706) 14%, transparent); color: var(--mu-warning, #d97706); border-color: color-mix(in srgb, var(--mu-warning, #d97706) 28%, transparent); }';
        $extraRules[] = '.dc-error-title { margin: 0 0 0.75rem; font-size: clamp(1.45rem, 2.5vw, 1.9rem); font-weight: 800; line-height: 1.25; color: var(--heading-color, var(--mu-color)); }';
        $extraRules[] = '.dc-error-msg { margin: 0 0 1.75rem; font-size: 1rem; line-height: 1.6; color: var(--mu-muted-color); }';
        $extraRules[] = '.dc-error-actions { display: flex; justify-content: center; gap: 0.75rem; margin-bottom: 1.25rem; }';
        $extraRules[] = '.dc-error-btn { display: inline-flex; align-items: center; gap: 0.5rem; }';
        $extraRules[] = '.dc-error-redirect { margin: 0; font-size: 0.85rem; color: var(--mu-muted-color); }';

        // 5c. Style d'en-tête unifié des pages & plugins (immersive | contained | minimal)
        $heroStyle = (string) ($values['page_hero_style'] ?? 'contained');
        if ($heroStyle === 'immersive') {
            $extraRules[] = 'body.evo-core-layout { overflow-x: clip; }';
            $extraRules[] = 'html[data-theme="light"] body, body.theme-light { background-color: var(--mu-background-color); color: var(--mu-color); }';
            $extraRules[] = 'html[data-theme="dark"] body, body.theme-dark { background-color: var(--mu-background-color); color: var(--mu-color); }';
            $extraRules[] = 'body.evo-core-layout:has(.evo-plugin-hero) #body, body.evo-core-layout:has(.evo-plugin-hero) #body-page, body.evo-core-layout:has(.evo-plugin-hero) #content { padding-top: 0; margin-top: 0; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero { width: 100vw; max-width: 100vw; margin-inline: calc(50% - 50vw); margin-top: 0; margin-bottom: clamp(1.25rem, 3vw, 2.25rem); border-radius: 0; border-left: none; border-right: none; border-top: none; padding: clamp(2.5rem, 5vw, 4rem) clamp(1rem, 4vw, 2.5rem); }';
            $extraRules[] = 'body.evo-core-layout .search-v2-section { margin-top: 0; padding-top: 0; }';
            $extraRules[] = 'body.evo-core-layout .search-hero-wrapper.evo-plugin-hero { padding-top: clamp(4.5rem, 9vw, 8.5rem); padding-bottom: 2.25rem; }';
        } elseif ($heroStyle === 'minimal') {
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero { background: transparent; background-image: none; border: none; border-bottom: 1px solid var(--mu-border-color, #e2e8f0); border-radius: 0; box-shadow: none; padding: clamp(1.5rem, 3vw, 2.25rem) 0 1.5rem; margin: 0 0 1.75rem; color: var(--mu-color); text-align: left; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__inner { margin: 0; text-align: left; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero h1, body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__title { color: var(--heading-color, var(--mu-color)); text-shadow: none; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero p, body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__subtitle { color: var(--mu-muted-color); margin-left: 0; text-shadow: none; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__topline, body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__actions { justify-content: flex-start; }';
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero .evo-plugin-hero__badge { background: color-mix(in srgb, var(--mu-primary) 12%, transparent); color: var(--mu-primary); border-color: color-mix(in srgb, var(--mu-primary) 30%, transparent); }';
        } else {
            $extraRules[] = 'body.evo-core-layout .evo-plugin-hero { border-radius: calc(var(--mu-border-radius, 12px) * 1.35); margin: 0.75rem 0 1.75rem; }';
        }

        // 6. Header brand, border & height
        if ($isHex($values['header_brand_color'] ?? '')) {
            $c = $values['header_brand_color'];
            $lightVars[] = "--header-brand: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) .brand-title, html:not([data-theme="dark"]):not(.theme-dark) #siteName { color: ' . $c . '; }';
        }
        if ($isHex($values['dark_header_brand_color'] ?? '')) {
            $c = $values['dark_header_brand_color'];
            $darkVars[] = "--header-brand: {$c}";
            $extraRules[] = 'html[data-theme="dark"] .brand-title, html.theme-dark .brand-title, html[data-theme="dark"] #siteName, html.theme-dark #siteName { color: ' . $c . '; }';
        }
        if ($isHex($values['header_border_color'] ?? '')) {
            $c = $values['header_border_color'];
            $lightVars[] = "--header-border: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #header { border-bottom: 1px solid ' . $c . '; }';
        }
        if ($isHex($values['dark_header_border_color'] ?? '')) {
            $c = $values['dark_header_border_color'];
            $darkVars[] = "--header-border: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #header, html.theme-dark #header { border-bottom: 1px solid ' . $c . '; }';
        }
        $headerHeight = (string) ($values['header_height'] ?? 'default');
        if ($headerHeight === 'compact') {
            $globalVars[] = "--header-height: 58px";
            $extraRules[] = "#header { min-height: 58px; }";
        } elseif ($headerHeight === 'spacious') {
            $globalVars[] = "--header-height: 82px";
            $extraRules[] = "#header { min-height: 82px; }";
        }

        // 7. Ombres des cartes
        $cardShadow = (string) ($values['card_shadow'] ?? 'sm');
        if ($cardShadow === 'none') {
            $globalVars[] = "--mu-card-box-shadow: none";
            $extraRules[] = ".card, article, #content { box-shadow: none; }";
        } elseif ($cardShadow === 'md') {
            $globalVars[] = "--mu-card-box-shadow: 0 4px 12px rgba(0,0,0,0.08)";
            $extraRules[] = ".card, article, #content { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }";
        } elseif ($cardShadow === 'lg') {
            $globalVars[] = "--mu-card-box-shadow: 0 10px 25px rgba(0,0,0,0.12)";
            $extraRules[] = ".card, article, #content { box-shadow: 0 10px 25px rgba(0,0,0,0.12); }";
        }

        // 8. Hero Banner
        if ($isHex($values['hero_bg_color'] ?? '')) {
            $c = $values['hero_bg_color'];
            $lightVars[] = "--hero-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #banner { background: ' . $c . '; }';
        }
        if ($isHex($values['dark_hero_bg_color'] ?? '')) {
            $c = $values['dark_hero_bg_color'];
            $darkVars[] = "--hero-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #banner, html.theme-dark #banner { background: ' . $c . '; }';
        }
        if ($isHex($values['hero_title_color'] ?? '')) {
            $c = $values['hero_title_color'];
            $lightVars[] = "--hero-title: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) #banner h1, html:not([data-theme="dark"]):not(.theme-dark) .banner-site-title { color: ' . $c . '; }';
        }
        if ($isHex($values['dark_hero_title_color'] ?? '')) {
            $c = $values['dark_hero_title_color'];
            $darkVars[] = "--hero-title: {$c}";
            $extraRules[] = 'html[data-theme="dark"] #banner h1, html.theme-dark #banner h1, html[data-theme="dark"] .banner-site-title, html.theme-dark .banner-site-title { color: ' . $c . '; }';
        }

        // 9. Formulaires & Saisie
        if ($isHex($values['form_input_bg'] ?? '')) {
            $c = $values['form_input_bg'];
            $lightVars[] = "--mu-form-element-background-color: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) input:not([type="submit"]):not([type="button"]):not([type="reset"]), html:not([data-theme="dark"]):not(.theme-dark) select, html:not([data-theme="dark"]):not(.theme-dark) textarea { background-color: ' . $c . '; }';
        }
        if ($isHex($values['dark_form_input_bg'] ?? '')) {
            $c = $values['dark_form_input_bg'];
            $darkVars[] = "--mu-form-element-background-color: {$c}";
            $extraRules[] = 'html[data-theme="dark"] input:not([type="submit"]):not([type="button"]):not([type="reset"]), html.theme-dark input:not([type="submit"]):not([type="button"]):not([type="reset"]), html[data-theme="dark"] select, html.theme-dark select, html[data-theme="dark"] textarea, html.theme-dark textarea { background-color: ' . $c . '; }';
        }
        if ($isHex($values['form_input_border'] ?? '')) {
            $c = $values['form_input_border'];
            $lightVars[] = "--mu-form-element-border-color: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) input:not([type="submit"]):not([type="button"]):not([type="reset"]), html:not([data-theme="dark"]):not(.theme-dark) select, html:not([data-theme="dark"]):not(.theme-dark) textarea { border-color: ' . $c . '; }';
        }
        if ($isHex($values['dark_form_input_border'] ?? '')) {
            $c = $values['dark_form_input_border'];
            $darkVars[] = "--mu-form-element-border-color: {$c}";
            $extraRules[] = 'html[data-theme="dark"] input:not([type="submit"]):not([type="button"]):not([type="reset"]), html.theme-dark input:not([type="submit"]):not([type="button"]):not([type="reset"]), html[data-theme="dark"] select, html.theme-dark select, html[data-theme="dark"] textarea, html.theme-dark textarea { border-color: ' . $c . '; }';
        }
        if ($isHex($values['form_input_focus'] ?? '')) {
            $c = $values['form_input_focus'];
            $globalVars[] = "--mu-form-element-focus-color: {$c}";
            $extraRules[] = 'input:focus, select:focus, textarea:focus { border-color: ' . $c . '; outline-color: ' . $c . '; }';
        }
        if ($isHex($values['form_label_color'] ?? '')) {
            $c = $values['form_label_color'];
            $lightVars[] = "--form-label: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) label, html:not([data-theme="dark"]):not(.theme-dark) fieldset legend { color: ' . $c . '; }';
        }
        if ($isHex($values['dark_form_label_color'] ?? '')) {
            $c = $values['dark_form_label_color'];
            $darkVars[] = "--form-label: {$c}";
            $extraRules[] = 'html[data-theme="dark"] label, html.theme-dark label, html[data-theme="dark"] fieldset legend, html.theme-dark fieldset legend { color: ' . $c . '; }';
        }

        // 10. Badges & Pastilles
        if ($isHex($values['badge_bg_color'] ?? '')) {
            $c = $values['badge_bg_color'];
            $globalVars[] = "--badge-bg: {$c}";
            $extraRules[] = '.badge { background-color: ' . $c . '; }';
        }
        if ($isHex($values['badge_text_color'] ?? '')) {
            $c = $values['badge_text_color'];
            $globalVars[] = "--badge-text: {$c}";
            $extraRules[] = '.badge { color: ' . $c . '; }';
        }
        if ($isHex($values['chip_bg_color'] ?? '')) {
            $c = $values['chip_bg_color'];
            $globalVars[] = "--chip-bg: {$c}";
            $extraRules[] = '.chip:not(.is-active) { background-color: ' . $c . '; }';
        }
        if ($isHex($values['chip_text_color'] ?? '')) {
            $c = $values['chip_text_color'];
            $globalVars[] = "--chip-text: {$c}";
            $extraRules[] = '.chip:not(.is-active) { color: ' . $c . '; }';
        }
        if ($isHex($values['chip_active_bg_color'] ?? '')) {
            $c = $values['chip_active_bg_color'];
            $globalVars[] = "--chip-active-bg: {$c}";
            $extraRules[] = '.chip.is-active { background-color: ' . $c . '; }';
        }
        if ($isHex($values['chip_active_text_color'] ?? '')) {
            $c = $values['chip_active_text_color'];
            $globalVars[] = "--chip-active-text: {$c}";
            $extraRules[] = '.chip.is-active { color: ' . $c . '; }';
        }

        // 11. Tableaux & Données
        if ($isHex($values['table_header_bg'] ?? '')) {
            $c = $values['table_header_bg'];
            $lightVars[] = "--table-header-bg: {$c}";
            $extraRules[] = 'html:not([data-theme="dark"]):not(.theme-dark) thead th, html:not([data-theme="dark"]):not(.theme-dark) thead td, html:not([data-theme="dark"]):not(.theme-dark) th { background-color: ' . $c . '; }';
        }
        if ($isHex($values['dark_table_header_bg'] ?? '')) {
            $c = $values['dark_table_header_bg'];
            $darkVars[] = "--table-header-bg: {$c}";
            $extraRules[] = 'html[data-theme="dark"] thead th, html.theme-dark thead th, html[data-theme="dark"] thead td, html.theme-dark thead td, html[data-theme="dark"] th, html.theme-dark th { background-color: ' . $c . '; }';
        }
        if ($isHex($values['table_stripe_bg'] ?? '')) {
            $c = $values['table_stripe_bg'];
            $globalVars[] = "--table-stripe-bg: {$c}";
            $extraRules[] = '.table-striped tbody tr:nth-child(odd) td, table tbody tr:nth-child(odd) td { background-color: ' . $c . '; }';
        }

        // 5. Boutons et liens
        $btnRadius = isset($values['btn_radius']) ? (int) $values['btn_radius'] : -1;
        $allBtn = ['.button', '.btn', 'button[type="submit"]', 'input[type="submit"]', 'input[type="button"]', 'input[type="reset"]'];
        $secBtn = ['.button.secondary', '.button.outline', '.btn-secondary', 'button.secondary', '.btn-outline', 'input[type="reset"]'];
        $primBtn = ['.button.primary', '.btn-primary', 'button[type="submit"]', 'input[type="submit"]'];
        $linkSel = 'main a:not(.button):not(.btn):not([class*="btn"]):not([class*="button"]):not([class*="read-more"]):not([class*="pill"])';

        $scoped = static function (array $sels, string $prefix, string $suffix = ''): string {
            return implode(', ', array_map(static fn($x) => $prefix . ' ' . $x . $suffix, $sels));
        };

        if ($btnRadius >= 0 && $btnRadius <= 40) {
            $extraRules[] = $scoped($allBtn, 'html body') . ' { border-radius: ' . $btnRadius . 'px; }';
        }

        $primText = (string) ($values['btn_primary_text_color'] ?? '');
        if ($isHex($primText)) {
            $extraRules[] = $scoped($primBtn, 'html body') . ', ' . $scoped($primBtn, 'html body', ':hover') . ' { color: ' . $primText . '; }';
        }

        $emitSecondary = function (string $pfx, string $prefix) use (&$extraRules, $values, $isHex, $scoped, $secBtn, $linkSel) {
            $g = static fn(string $k) => (string) ($values[$pfx . $k] ?? '');
            $bg = $g('btn_secondary_bg'); $tx = $g('btn_secondary_text'); $bd = $g('btn_secondary_border');
            $hbg = $g('btn_secondary_hover_bg'); $htx = $g('btn_secondary_hover_text');
            $rest = [];
            if ($isHex($bg)) { $rest[] = 'background: ' . $bg; }
            if ($isHex($tx)) { $rest[] = 'color: ' . $tx; }
            if ($isHex($bd)) { $rest[] = 'border-color: ' . $bd; }
            if ($rest) { $extraRules[] = $scoped($secBtn, $prefix) . ' { ' . implode('; ', $rest) . '; }'; }
            $hov = [];
            if ($isHex($hbg)) { $hov[] = 'background: ' . $hbg; $hov[] = 'border-color: ' . $hbg; }
            if ($isHex($htx)) { $hov[] = 'color: ' . $htx; }
            if ($hov) { $extraRules[] = $scoped($secBtn, $prefix, ':hover') . ' { ' . implode('; ', $hov) . '; }'; }

            $lc = $g('link_color'); $lh = $g('link_hover_color');
            if ($isHex($lc)) { $extraRules[] = ':where(' . $prefix . ' ' . $linkSel . ') { color: ' . $lc . '; }'; }
            if ($isHex($lh)) { $extraRules[] = ':where(' . $prefix . ' ' . $linkSel . ':hover) { color: ' . $lh . '; }'; }
        };
        $emitSecondary('', 'html body');
        $emitSecondary('dark_', 'html[data-theme="dark"] body');

        // Variables personnalisées additionnelles déclarées par un thème tiers
        foreach ($schema as $key => $field) {
            if (($field['group'] ?? '') !== 'theme') {
                continue;
            }
            $cssVar = $field['css_var'] ?? '';
            $val = $values[$key] ?? null;
            if (is_string($cssVar) && preg_match('/^--[a-zA-Z0-9_-]{2,48}$/', $cssVar) && is_string($val) && preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                $globalVars[] = "{$cssVar}: " . strtolower($val);
            }
        }

        $chunks = [$this->buildCoreFallbackLayerCss()];
        if (!empty($globalVars)) {
            $chunks[] = ':root, html, body, html[data-theme="light"], html[data-theme="dark"], body.theme-dark {' . implode('; ', $globalVars) . ';}';
        }
        if (!empty($lightVars)) {
            $chunks[] = ':root:not([data-theme="dark"]):not(.theme-dark), html[data-theme="light"], html:not([data-theme="dark"]):not(.theme-dark) body {' . implode('; ', $lightVars) . ';}';
        }
        if (!empty($darkVars)) {
            $chunks[] = ':root[data-theme="dark"], html[data-theme="dark"], html.theme-dark, body.theme-dark, html[data-theme="dark"] body {' . implode('; ', $darkVars) . ';}';
        }
        if (!empty($extraRules)) {
            $chunks[] = implode(' ', $extraRules);
        }

        return implode(' ', $chunks);
    }

    /**
     * Émet dans @layer evo-framework les valeurs de repli garanties pour les tokens
     * conditionnels du Customizer et les alias legacy, sans jamais écraser un thème
     * (non-layeré) ni une option explicite du Theme Customizer.
     */
    private function buildCoreFallbackLayerCss(): string
    {
        $globalFallbacks = [
            '--primary-color: var(--mu-primary)',
            '--primary-hover-color: var(--mu-primary-hover)',
            '--font-heading: var(--mu-font-family)',
            '--container-max: 1180px',
            '--header-height: 64px',
            '--header-link: var(--mu-color)',
            '--header-link-hover: var(--mu-primary)',
            '--header-link-hover-bg: var(--mu-card-sectioning-background-color)',
            '--footer-text: var(--mu-muted-color)',
            '--footer-link: var(--mu-color)',
            '--footer-link-hover: var(--mu-primary)',
        ];

        $modeFallbacks = [
            '--background-color: var(--mu-background-color)',
            '--font-color: var(--mu-color)',
            '--text-muted: var(--mu-muted-color)',
            '--border-color: var(--mu-border-color)',
            '--section-bg: var(--mu-card-sectioning-background-color)',
            '--heading-color: var(--mu-color)',
            '--header-bg: var(--mu-card-background-color)',
            '--header-dropdown-bg: var(--mu-dropdown-background-color, var(--mu-card-background-color))',
            '--header-border: var(--mu-border-color)',
            '--footer-bg: var(--mu-card-sectioning-background-color)',
            '--hero-bg: var(--mu-card-sectioning-background-color)',
            '--hero-title: var(--mu-color)',
        ];

        $all = array_merge($globalFallbacks, $modeFallbacks);
        return '@layer evo-framework { :root, :root[data-theme="light"], :root[data-theme="dark"] {' . implode('; ', $all) . ';} }';
    }

    public static function getAnnouncementConfig(?string $themeSlug = null): array
    {
        $vals = self::getInstance()->getValues($themeSlug);
        return [
            'enabled'   => !empty($vals['announcement_enabled']),
            'badge'     => trim((string) ($vals['announcement_badge'] ?? '')),
            'text'      => trim((string) ($vals['announcement_text'] ?? '')),
            'cta_label' => trim((string) ($vals['announcement_cta_label'] ?? '')),
            'cta_url'   => trim((string) ($vals['announcement_cta_url'] ?? '')),
        ];
    }

    public static function renderHeadStyleTag($param = ''): string
    {
        $output = (string) $param;
        $css = self::getInstance()->buildCssOverrides();
        if ($css === '') {
            return $output;
        }
        return $output . "\n" . '<style id="evo-theme-customizer">' . $css . '</style>';
    }

    private static function pickReadableContrast(string $hex): string
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        $lum = 0.2126 * ($r <= 0.03928 ? $r / 12.92 : (($r + 0.055) / 1.055) ** 2.4)
             + 0.7152 * ($g <= 0.03928 ? $g / 12.92 : (($g + 0.055) / 1.055) ** 2.4)
             + 0.0722 * ($b <= 0.03928 ? $b / 12.92 : (($b + 0.055) / 1.055) ** 2.4);
        return $lum > 0.42 ? '#0f172a' : '#ffffff';
    }
}
