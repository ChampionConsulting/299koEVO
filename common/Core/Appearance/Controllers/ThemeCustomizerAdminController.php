<?php

namespace Core\Appearance\Controllers;

use Core\Appearance\ThemeCustomizer;
use Core\Controllers\AdminController;
use Core\Responses\AdminResponse;
use Core\Storage\Cache;
use Utils\Show;
use Utils\Util;

defined('ROOT') or exit('Access denied!');

class ThemeCustomizerAdminController extends AdminController
{
    public function index(): AdminResponse
    {
        $customizer = ThemeCustomizer::getInstance();
        $themeSlug = $customizer->getActiveThemeSlug();
        $schema = $customizer->getSchema($themeSlug);
        $values = $customizer->getValues($themeSlug);
        $themeDefaults = $customizer->getThemeDefaults($themeSlug);

        $themeInfos = Util::readJsonFile(THEMES . $themeSlug . '/infos.json', true) ?: [];
        $themeName = $themeInfos['name'] ?? $themeSlug;

        $groupDefinitions = [
            'general' => ['id' => 'general', 'title' => 'Général & Typographie', 'icon' => 'fa-solid fa-sliders', 'fields' => []],
            'header'  => ['id' => 'header', 'title' => 'En-tête & Menu', 'icon' => 'fa-solid fa-window-maximize', 'fields' => []],
            'content' => ['id' => 'content', 'title' => 'Contenu & Cartes', 'icon' => 'fa-solid fa-layer-group', 'fields' => []],
            'buttons' => ['id' => 'buttons', 'title' => 'Boutons & Actions', 'icon' => 'fa-solid fa-computer-mouse', 'fields' => []],
            'footer'  => ['id' => 'footer', 'title' => 'Pied de page (Footer)', 'icon' => 'fa-solid fa-shoe-prints', 'fields' => []],
            'theme'   => ['id' => 'theme', 'title' => 'Options propres au thème', 'icon' => 'fa-solid fa-wand-magic-sparkles', 'fields' => []],
        ];

        $legacyAliases = [
            'identity' => 'general',
            'layout'   => 'general',
            'light'    => 'content',
            'dark'     => 'content',
        ];

        foreach ($schema as $key => $def) {
            $gKey = $def['group'] ?? 'general';
            if (isset($legacyAliases[$gKey])) {
                $gKey = $legacyAliases[$gKey];
            }
            if (!isset($groupDefinitions[$gKey])) {
                $gKey = 'theme';
            }

            // Détection du mode clair / sombre pour filtrage dynamique
            $mode = '';
            if (str_starts_with($key, 'dark_') || str_contains($key, 'dark_')) {
                $mode = 'dark';
            } elseif (str_starts_with($key, 'light_')) {
                $mode = 'light';
            } elseif (in_array($key, [
                'btn_secondary_bg', 'btn_secondary_text', 'btn_secondary_border',
                'btn_secondary_hover_bg', 'btn_secondary_hover_text',
                'link_color', 'link_hover_color', 'header_dropdown_bg'
            ], true)) {
                $mode = 'light';
            }

            $rawLabel = $def['label'] ?? $key;
            $cleanLabel = trim((string) preg_replace('/\s*\((Mode Clair|Mode Sombre|Clair|Sombre)\)\s*/i', '', $rawLabel));
            $val = $values[$key] ?? ($def['default'] ?? '');
            $themeDefault = $themeDefaults[$key] ?? '#1d4ed8';
            $isCustom = ($val !== '' && $val !== null && $val !== -1 && $val !== 'default');
            $pickerValue = ($isCustom && is_string($val) && preg_match('/^#[0-9a-fA-F]{6}$/', $val)) ? $val : $themeDefault;
            $placeholder = $isCustom ? (string) $val : ($themeDefault . ' (Thème)');

            // Catégorisation du composant visuel
            $component = 'other';
            if (in_array($key, ['accent_color', 'btn_primary_text_color', 'accent_hover_color'], true)) {
                $component = 'btn_primary';
            } elseif (in_array($key, [
                'btn_secondary_bg', 'dark_btn_secondary_bg',
                'btn_secondary_text', 'dark_btn_secondary_text',
                'btn_secondary_border', 'dark_btn_secondary_border',
                'btn_secondary_hover_bg', 'dark_btn_secondary_hover_bg',
                'btn_secondary_hover_text', 'dark_btn_secondary_hover_text'
            ], true)) {
                $component = 'btn_secondary';
            } elseif (in_array($key, ['link_color', 'dark_link_color', 'link_hover_color', 'dark_link_hover_color'], true)) {
                $component = 'links';
            } elseif (in_array($key, [
                'light_bg_color', 'dark_bg_color',
                'light_section_bg_color', 'dark_section_bg_color',
                'light_card_bg_color', 'dark_card_bg_color',
                'light_border_color', 'dark_border_color'
            ], true)) {
                $component = 'surfaces';
            } elseif (in_array($key, [
                'light_heading_color', 'dark_heading_color',
                'light_text_color', 'dark_text_color',
                'light_muted_color', 'dark_muted_color'
            ], true)) {
                $component = 'typography';
            } elseif (in_array($key, [
                'light_header_bg_color', 'dark_header_bg_color',
                'header_dropdown_bg', 'dark_header_dropdown_bg',
                'header_link_color', 'header_link_hover', 'header_link_hover_bg',
                'header_brand_color', 'dark_header_brand_color',
                'header_border_color', 'dark_header_border_color',
                'header_height'
            ], true)) {
                $component = 'header';
            } elseif (in_array($key, [
                'light_footer_bg_color', 'dark_footer_bg_color',
                'footer_text_color', 'footer_link_color', 'footer_link_hover_color'
            ], true)) {
                $component = 'footer';
            } elseif (in_array($key, [
                'hero_bg_color', 'dark_hero_bg_color',
                'hero_title_color', 'dark_hero_title_color'
            ], true)) {
                $component = 'hero';
            } elseif (in_array($key, [
                'form_input_bg', 'dark_form_input_bg',
                'form_input_border', 'dark_form_input_border',
                'form_input_focus',
                'form_label_color', 'dark_form_label_color'
            ], true)) {
                $component = 'forms';
            } elseif (in_array($key, [
                'badge_bg_color', 'badge_text_color',
                'chip_bg_color', 'chip_text_color',
                'chip_active_bg_color', 'chip_active_text_color'
            ], true)) {
                $component = 'status_components';
            } elseif (in_array($key, [
                'table_header_bg', 'dark_table_header_bg',
                'table_stripe_bg'
            ], true)) {
                $component = 'tables';
            }

            // Libellé court pour puce compacte
            $shortLabel = $cleanLabel;
            if (str_contains($key, 'hover_bg')) {
                $shortLabel = 'Survol fond';
            } elseif (str_contains($key, 'hover_text')) {
                $shortLabel = 'Survol texte';
            } elseif (str_contains($key, 'hover')) {
                $shortLabel = 'Survol';
            } elseif (str_contains($key, 'dropdown_bg')) {
                $shortLabel = 'Sous-menus';
            } elseif (str_contains($key, 'section_bg')) {
                $shortLabel = 'Fond sections';
            } elseif (str_contains($key, 'card_bg')) {
                $shortLabel = 'Fond cartes';
            } elseif (str_contains($key, 'bg_color') || str_ends_with($key, '_bg')) {
                $shortLabel = 'Fond';
            } elseif (str_contains($key, 'border')) {
                $shortLabel = 'Bordure';
            } elseif (str_contains($key, 'text')) {
                $shortLabel = 'Texte';
            } elseif (str_contains($key, 'heading')) {
                $shortLabel = 'Titres H1–H3';
            } elseif (str_contains($key, 'muted')) {
                $shortLabel = 'Secondaire';
            } elseif ($key === 'accent_color') {
                $shortLabel = 'Couleur d\'accent';
            } elseif (str_contains($key, 'link')) {
                $shortLabel = 'Lien';
            }

            $groupDefinitions[$gKey]['fields'][] = [
                'key' => $key,
                'group' => $gKey,
                'mode' => $mode,
                'component' => $component,
                'shortLabel' => $shortLabel,
                'type' => $def['type'] ?? 'text',
                'label' => $cleanLabel,
                'rawLabel' => $rawLabel,
                'description' => $def['description'] ?? '',
                'value' => $val,
                'pickerValue' => $pickerValue,
                'themeDefault' => $themeDefault,
                'placeholder' => $placeholder,
                'isCustom' => $isCustom,
                'default' => $def['default'] ?? '',
                'min' => $def['min'] ?? 0,
                'max' => $def['max'] ?? 32,
                'step' => $def['step'] ?? 1,
                'minVal' => $def['min'] ?? 0,
                'maxVal' => $def['max'] ?? 32,
                'stepVal' => $def['step'] ?? 1,
                'options' => $def['options'] ?? [],
            ];
        }

        $groups = array_values(array_filter($groupDefinitions, static fn($g) => !empty($g['fields'])));

        $response = new AdminResponse();
        $response->setTitle('Apparence & Personnalisation du Thème');
        $tpl = $response->createPluginTemplate('customizer', 'index');
        $tpl->set('themeSlug', $themeSlug);
        $tpl->set('themeName', $themeName);
        $tpl->set('groups', $groups);
        $tpl->set('values', $values);
        $tpl->set('themeDefaults', $themeDefaults);
        $tpl->set('themeDefaultsJson', json_encode($themeDefaults));
        $tpl->set('saveUrl', $this->router->generate('customizer-admin-save'));
        $tpl->set('resetUrl', $this->router->generate('customizer-admin-reset'));
        $siteHomeUrl = $this->router->generate('home');
        $tpl->set('siteHomeUrl', $siteHomeUrl);

        $siteUrl = rtrim((string) $this->core->getConfigVal('siteUrl'), '/');
        $tpl->set('siteUrl', $siteUrl . '/');
        $tpl->set('fontAwesomeCssUrl', $siteUrl . '/common/css/fontawesome/all.min.css?v=' . (file_exists(ROOT . 'common/css/fontawesome/all.min.css') ? filemtime(ROOT . 'common/css/fontawesome/all.min.css') : time()));
        $tpl->set('mucssUrl', $siteUrl . '/common/css/mucss.min.css?v=' . (file_exists(ROOT . 'common/css/mucss.min.css') ? filemtime(ROOT . 'common/css/mucss.min.css') : time()));
        $themeCssPath = THEMES . $themeSlug . '/styles.css';
        $tpl->set('themeCssUrl', file_exists($themeCssPath) ? ($siteUrl . '/theme/' . $themeSlug . '/styles.css?v=' . filemtime($themeCssPath)) : '');
        $richFooterCfg = Show::getRichFooterConfig();
        $tpl->set('richFooterJson', json_encode($richFooterCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
        $tpl->set('csrf_token', \Core\Security\Csrf::token());

        $response->addTemplate($tpl);
        return $response;
    }

    public function save(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->core->redirect($this->router->generate('customizer-admin'));
            return;
        }

        if (!$this->validateCsrfToken()) {
            Show::msg('Jeton de sécurité CSRF invalide.', 'error');
            $this->core->redirect($this->router->generate('customizer-admin'));
            return;
        }

        $customizer = ThemeCustomizer::getInstance();
        $input = isset($_POST['customizer']) && is_array($_POST['customizer']) ? $_POST['customizer'] : [];
        $savedOk = $customizer->saveValues($input);

        if (isset($_POST['rich_footer_json']) && is_string($_POST['rich_footer_json']) && trim($_POST['rich_footer_json']) !== '') {
            $decoded = json_decode($_POST['rich_footer_json'], true);
            if (is_array($decoded)) {
                $cleanColor = static fn($v): string => (is_string($v) && preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', trim($v))) ? trim($v) : '';
                $cleanLinks = static function ($list) use ($cleanColor): array {
                    $out = [];
                    if (!is_array($list)) return $out;
                    foreach ($list as $lnk) {
                        if (!is_array($lnk)) continue;
                        $label = trim((string) ($lnk['label'] ?? ''));
                        $url = trim((string) ($lnk['url'] ?? ''));
                        if ($label === '' && $url === '') continue;
                        $entry = ['label' => $label, 'url' => $url ?: '#'];
                        $icon = trim((string) ($lnk['icon'] ?? ''));
                        if ($icon !== '') $entry['icon'] = $icon;
                        $col = $cleanColor($lnk['color'] ?? '');
                        if ($col !== '') $entry['color'] = $col;
                        $out[] = $entry;
                    }
                    return $out;
                };

                $brandIn = is_array($decoded['brand'] ?? null) ? $decoded['brand'] : [];
                $footerPayload = [
                    'enabled' => !empty($decoded['enabled']),
                    'brand' => [
                        'logo' => trim((string) ($brandIn['logo'] ?? '')),
                        'title' => trim((string) ($brandIn['title'] ?? '')),
                        'accent' => trim((string) ($brandIn['accent'] ?? '')),
                        'description' => trim((string) ($brandIn['description'] ?? '')),
                        'links' => $cleanLinks($brandIn['links'] ?? []),
                    ],
                    'columns' => [],
                ];
                if (!empty($decoded['columns']) && is_array($decoded['columns'])) {
                    foreach (array_slice($decoded['columns'], 0, 3) as $c) {
                        if (!is_array($c)) continue;
                        $colEntry = [
                            'title' => trim((string) ($c['title'] ?? '')),
                            'icon' => trim((string) ($c['icon'] ?? '')),
                            'links' => $cleanLinks($c['links'] ?? []),
                        ];
                        $cc = $cleanColor($c['color'] ?? '');
                        if ($cc !== '') $colEntry['color'] = $cc;
                        $footerPayload['columns'][] = $colEntry;
                    }
                }
                $footerFile = (defined('DATA_CORE_SETTINGS') ? DATA_CORE_SETTINGS : (DATA . 'core/settings/')) . 'footer.json';
                @file_put_contents($footerFile, json_encode($footerPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        if ($savedOk) {
            (new Cache())->clear();
            Show::msg('Personnalisation du thème et du pied de page enregistrée.', 'success');
        } else {
            Show::msg('Erreur lors de la sauvegarde des réglages d\'apparence.', 'error');
        }

        $this->core->redirect($this->router->generate('customizer-admin'));
    }

    public function reset(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->core->redirect($this->router->generate('customizer-admin'));
            return;
        }

        if (!$this->validateCsrfToken()) {
            Show::msg('Jeton de sécurité CSRF invalide.', 'error');
            $this->core->redirect($this->router->generate('customizer-admin'));
            return;
        }

        $customizer = ThemeCustomizer::getInstance();
        $customizer->resetValues();
        (new Cache())->clear();
        Show::msg('Les couleurs, fonds et typographies par défaut du thème ont été restaurés.', 'success');
        $this->core->redirect($this->router->generate('customizer-admin'));
    }
}
