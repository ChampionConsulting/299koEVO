<?php

namespace Core;

use Utils\Util;
use Core\Storage\Cache;

/**
 * @copyright (C) 2025, 299Ko
 * @license https://www.gnu.org/licenses/gpl-3.0.en.html GPLv3
 * @author Maxence Cauderlier <mx.koder@gmail.com>
 *
 * @package 299Ko https://github.com/299Ko/299ko
 */
defined('ROOT') or exit('Access denied!');

/**
 * Class Theme
 */
class Theme {

    public string $slug = '';

    public string $name = '';

    public string $version = '';

    public string $authorEmail = '';

    public string $authorWebsite = '';

    public array $pics = [];

    public array $requiredPlugins = [];

    public string $folderName = '';

    public string $folderPath = '';

    public string $parentName = '';

    public ?Theme $parent;

    /**
     * Marqueur explicite d'adhésion au layout universel du Core.
     * Si absent ou false : le thème utilise son layout.tpl historique (rétrocompatibilité totale).
     */
    public bool $coreLayout = false;

    /**
     * Classes CSS additionnelles pour la balise <body> du thème
     */
    public string $bodyClass = '';

    /**
     * Classes CSS additionnelles pour le conteneur principal #container
     */
    public string $containerClass = '';

    /**
     * Classes CSS déclaratives de layout (lues depuis infos.json > layout ou à la racine)
     */
    public string $headerClass = '';
    public string $mainClass = '';
    public string $gridClass = '';
    public string $contentClass = '';
    public string $footerClass = '';

    /**
     * Valeurs par défaut du ThemeCustomizer déclarées par le thème dans infos.json ("customizer_defaults")
     */
    public array $customizerDefaults = [];

    /**
     * Construct a new instance of the Theme class
     *
     * @param string $folderName The name of the theme folder
     */
    public function __construct(string $folderName) {
        $this->folderName = $folderName;
        $this->folderPath = THEMES . $folderName . DS;
        if (file_exists($this->folderPath . 'infos.json')) {
            $infos = Util::readJsonFile($this->folderPath . 'infos.json');
            if (is_array($infos)) {
                $layout = is_array($infos['layout'] ?? null) ? $infos['layout'] : [];
                foreach ($infos as $key => $info) {
                    if ($key === 'parent') {
                        $this->parentName = (string) $info;
                        continue;
                    }
                    if ($key === 'core_layout' || $key === 'coreLayout') {
                        $this->coreLayout = (bool) $info;
                        continue;
                    }
                    if ($key === 'body_class' || $key === 'bodyClass') {
                        $this->bodyClass = (string) $info;
                        continue;
                    }
                    if ($key === 'container_class' || $key === 'containerClass') {
                        $this->containerClass = (string) $info;
                        continue;
                    }
                    if ($key === 'header_class' || $key === 'headerClass') {
                        $this->headerClass = (string) $info;
                        continue;
                    }
                    if ($key === 'main_class' || $key === 'mainClass') {
                        $this->mainClass = (string) $info;
                        continue;
                    }
                    if ($key === 'grid_class' || $key === 'gridClass') {
                        $this->gridClass = (string) $info;
                        continue;
                    }
                    if ($key === 'content_class' || $key === 'contentClass') {
                        $this->contentClass = (string) $info;
                        continue;
                    }
                    if ($key === 'footer_class' || $key === 'footerClass') {
                        $this->footerClass = (string) $info;
                        continue;
                    }
                    if ($key === 'customizer_defaults' || $key === 'customizerDefaults') {
                        $this->customizerDefaults = is_array($info) ? $info : [];
                        continue;
                    }
                    if ($key === 'layout') {
                        continue;
                    }
                    if (property_exists($this, $key)) {
                        $this->$key = $info;
                    }
                }
                if (!empty($layout['body_class']) && $this->bodyClass === '') {
                    $this->bodyClass = (string) $layout['body_class'];
                }
                if (!empty($layout['container_class']) && $this->containerClass === '') {
                    $this->containerClass = (string) $layout['container_class'];
                }
                if (!empty($layout['header_class']) && $this->headerClass === '') {
                    $this->headerClass = (string) $layout['header_class'];
                }
                if (!empty($layout['main_class']) && $this->mainClass === '') {
                    $this->mainClass = (string) $layout['main_class'];
                }
                if (!empty($layout['grid_class']) && $this->gridClass === '') {
                    $this->gridClass = (string) $layout['grid_class'];
                }
                if (!empty($layout['content_class']) && $this->contentClass === '') {
                    $this->contentClass = (string) $layout['content_class'];
                }
                if (!empty($layout['footer_class']) && $this->footerClass === '') {
                    $this->footerClass = (string) $layout['footer_class'];
                }
            }
        }
        $this->parent = $this->getParent($this->parentName);
    }

    public function isInstalled():bool {
        return is_dir($this->folderPath);
    }

    /**
     * Get the list of required plugins for this theme
     *
     * @return array
     */
    public function getRequiredPlugins(): array {
        return (array)($this->requiredPlugins ?? []);
    }

    /**
     * Check if all required plugins are installed and active
     *
     * @param \Core\Plugin\PluginsManager $pluginsManager
     * @return array List of missing plugin names
     */
    public function checkDependencies(\Core\Plugin\PluginsManager $pluginsManager): array {
        $missing = [];
        $required = $this->getRequiredPlugins();
        // Fallback pour les thèmes connus avec dépendances strictes
        if (empty($required) && strtolower($this->folderName) === 'socialx') {
            $required = ['SocialFeed'];
        }
        foreach ($required as $pluginName) {
            $p = $pluginsManager->getPlugin($pluginName);
            if (!$p || !$p->getConfigVal('activate')) {
                $missing[] = $pluginName;
            }
        }
        return $missing;
    }

    /**
     * Get the parent theme
     *
     * @param string $parentName The name of the parent theme
     * @return Theme|null The parent theme or null if the parent does not exist
     */
    protected function getParent($parentName): ?Theme {
        if (empty($parentName)) {
            return null;
        }
        return new Theme($parentName);
    }

    /**
     * Vérifie si le thème actif adhère au contrat du layout universel du Core.
     * Règle stricte :
     * - "core_layout": true dans infos.json -> true
     * - "core_layout": false dans infos.json -> false
     * - Absence du marqueur dans infos.json -> false (comportement historique préservé)
     *
     * @return bool
     */
    public function usesCoreLayout(): bool {
        return (bool) ($this->coreLayout ?? false);
    }

    /**
     * Récupère les classes CSS pour <body> adaptées au thème.
     * Priorité : infos.json ("body_class"), puis parent, puis inférence contractuelle.
     */
    public function getBodyClass(): string {
        if (!empty($this->bodyClass)) {
            return $this->bodyClass;
        }
        if (!is_null($this->parent)) {
            $parentClass = $this->parent->getBodyClass();
            if (!empty($parentClass)) {
                return $parentClass;
            }
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) {
            return 'ag-shell';
        }
        if ($lower === 'cyberdark') {
            return 'cyber-shell';
        }
        if ($lower === 'desktopos') {
            return 'theme-desktop-os os-shell';
        }
        if ($lower === 'socialx') {
            return 'socialx-body socialx-shell';
        }
        if (in_array($lower, ['ebene', 'ignis', 'vegetal'], true)) {
            return 'theme-' . $lower;
        }
        return 'theme-' . preg_replace('/[^a-z0-9_-]/', '', $lower);
    }

    /**
     * Récupère les classes CSS pour #container adaptées au thème.
     * Priorité : infos.json ("container_class" ou "layout.container_class"), puis parent, puis inférence.
     */
    public function getContainerClass(): string {
        if (!empty($this->containerClass)) {
            return $this->containerClass;
        }
        if (!is_null($this->parent)) {
            $parentContainer = $this->parent->getContainerClass();
            if (!empty($parentContainer)) {
                return $parentContainer;
            }
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-container';
        if ($lower === 'cyberdark') return 'cyber-shell';
        if ($lower === 'desktopos') return 'os-desktop';
        if ($lower === 'ebene') return 'ebene-shell';
        if ($lower === 'ignis') return 'ignis-shell';
        if ($lower === 'vegetal') return 'vegetal-shell';
        if ($lower === 'declic') return 'declic-shell';
        if ($lower === 'socialx') return 'socialx-app-wrapper';
        return '';
    }

    /**
     * Récupère la classe CSS spécifique pour <header id="header">
     */
    public function getHeaderClass(): string {
        if (!empty($this->headerClass)) {
            return $this->headerClass;
        }
        if (!is_null($this->parent)) {
            $p = $this->parent->getHeaderClass();
            if (!empty($p)) return $p;
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-header';
        if ($lower === 'cyberdark') return 'cyber-header';
        if ($lower === 'ebene') return 'ebene-header';
        if ($lower === 'ignis') return 'ignis-header';
        if ($lower === 'vegetal') return 'vegetal-header';
        if ($lower === 'adcomdigitale') return 'adcom-header';
        if ($lower === 'declic') return 'declic-header';
        if ($lower === 'socialx') return 'socialx-sidebar-left';
        return '';
    }

    /**
     * Récupère la classe CSS spécifique pour <main id="body">
     */
    public function getMainClass(): string {
        if (!empty($this->mainClass)) {
            return $this->mainClass;
        }
        if (!is_null($this->parent)) {
            $p = $this->parent->getMainClass();
            if (!empty($p)) return $p;
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-main';
        if ($lower === 'cyberdark') return 'cyber-main';
        if ($lower === 'ebene') return 'ebene-main-body ebene-main';
        if ($lower === 'ignis') return 'ignis-main';
        if ($lower === 'vegetal') return 'vegetal-main';
        if ($lower === 'desktopos') return 'os-window-body';
        if ($lower === 'socialx') return 'socialx-main-stream';
        if ($lower === 'declic') return 'declic-main';
        return '';
    }

    /**
     * Récupère la classe CSS spécifique pour <div id="body-page">
     */
    public function getGridClass(): string {
        if (!empty($this->gridClass)) {
            return $this->gridClass;
        }
        if (!is_null($this->parent)) {
            $p = $this->parent->getGridClass();
            if (!empty($p)) return $p;
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-grid';
        if ($lower === 'cyberdark') return 'cyber-grid';
        if ($lower === 'ebene') return 'ebene-grid';
        if ($lower === 'ignis') return 'ignis-grid';
        if ($lower === 'vegetal') return 'vegetal-grid';
        if ($lower === 'desktopos') return 'os-grid';
        if ($lower === 'declic') return 'declic-grid';
        return '';
    }

    /**
     * Récupère la classe CSS spécifique pour <article id="content">
     */
    public function getContentClass(): string {
        if (!empty($this->contentClass)) {
            return $this->contentClass;
        }
        if (!is_null($this->parent)) {
            $p = $this->parent->getContentClass();
            if (!empty($p)) return $p;
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-content';
        if ($lower === 'cyberdark') return 'cyber-content';
        if ($lower === 'ebene') return 'ebene-content';
        if ($lower === 'ignis') return 'ignis-content';
        if ($lower === 'vegetal') return 'vegetal-content';
        if ($lower === 'desktopos') return 'os-content';
        if ($lower === 'declic') return 'declic-content';
        return '';
    }

    /**
     * Récupère la classe CSS spécifique pour <footer id="footer">
     */
    public function getFooterClass(): string {
        if (!empty($this->footerClass)) {
            return $this->footerClass;
        }
        if (!is_null($this->parent)) {
            $p = $this->parent->getFooterClass();
            if (!empty($p)) return $p;
        }
        $lower = strtolower($this->folderName);
        if (str_starts_with($lower, 'ambientgeek')) return 'ag-footer';
        if ($lower === 'cyberdark') return 'cyber-footer';
        if ($lower === 'ebene') return 'ebene-footer';
        if ($lower === 'ignis') return 'ignis-footer';
        if ($lower === 'vegetal') return 'vegetal-footer';
        if ($lower === 'adcomdigitale') return 'adcom-footer';
        if ($lower === 'desktopos') return 'os-taskbar';
        if ($lower === 'declic') return 'declic-footer';
        return '';
    }

    /**
     * Retourne les valeurs par défaut du ThemeCustomizer déclarées dans infos.json ("customizer_defaults")
     */
    public function getCustomizerDefaults(): array {
        $parentDefaults = !is_null($this->parent) ? $this->parent->getCustomizerDefaults() : [];
        return array_merge($parentDefaults, $this->customizerDefaults);
    }

    /**
     * Indique si le thème utilise un conteneur fenêtré (Desktop OS / Windowed).
     */
    public function hasWindowWrapper(): bool {
        return strtolower($this->folderName) === 'desktopos';
    }

    /**
     * Décoration d'arrière-plan ou couche visuelle globale (Canvas Wallpaper, etc.).
     */
    public function getThemeDecoration(): string {
        $lower = strtolower($this->folderName);
        if ($lower === 'desktopos') {
            return '<div class="os-wallpaper-canvas" aria-hidden="true">
    <svg class="os-wallpaper-svg" viewBox="0 0 1440 900" preserveAspectRatio="none" fill="none">
        <defs>
            <linearGradient id="osGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="var(--os-ribbon-1)" stop-opacity="0.55"/>
                <stop offset="100%" stop-color="var(--os-ribbon-2)" stop-opacity="0.15"/>
            </linearGradient>
            <linearGradient id="osGrad2" x1="100%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="var(--os-ribbon-3)" stop-opacity="0.45"/>
                <stop offset="100%" stop-color="var(--os-ribbon-1)" stop-opacity="0.1"/>
            </linearGradient>
            <filter id="osBlur" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="60"/>
            </filter>
        </defs>
        <g filter="url(#osBlur)">
            <path class="os-silk-ribbon os-ribbon-a" fill="url(#osGrad1)" d="M-100,200 C300,50 600,450 1100,220 C1350,110 1500,320 1600,280 L1600,900 L-100,900 Z" />
            <path class="os-silk-ribbon os-ribbon-b" fill="url(#osGrad2)" d="M-50,600 C400,350 800,750 1250,420 C1450,280 1550,550 1600,500 L1600,900 L-50,900 Z" />
        </g>
    </svg>
</div>';
        }
        return '';
    }

    /**
     * Barre de titre système pour fenêtres OS.
     */
    public function getThemeTitlebar(): string {
        $lower = strtolower($this->folderName);
        if ($lower === 'desktopos') {
            $core = Core::getInstance();
            $title = $core->getPluginToCall() ?: $core->getConfigVal('siteName');
            return '<div class="os-titlebar">
    <div class="os-traffic-lights" aria-hidden="true">
        <button type="button" class="os-dot os-btn-close" aria-label="Fermer" title="Fermer"></button>
        <button type="button" class="os-dot os-btn-min" aria-label="Réduire" title="Réduire"></button>
        <button type="button" class="os-dot os-btn-max" aria-label="Agrandir" title="Plein écran"></button>
    </div>
    <div class="os-titlebar-title">
        <i class="fa-solid fa-window-maximize os-win-icon" aria-hidden="true"></i>
        <span class="titlebar-text">' . htmlspecialchars($title ?? '', ENT_QUOTES, 'UTF-8') . '</span>
    </div>
    <div class="os-titlebar-meta">
        <span class="os-badge-os">v0.2.2</span>
    </div>
</div>';
        }
        return '';
    }

    /**
     * Get the path of the theme's layout file
     *
     * Si core_layout est actif : charge le layout universel du Core.
     * Sinon : conserve la résolution historique (layout.tpl du thème, parent, ou default).
     *
     * @return string|null The path of the theme's layout file or null if the file does not exist
     */
    public function getLayout(): ?string {
        if ($this->usesCoreLayout()) {
            if (file_exists(COMMON . 'templates/public/layout.tpl')) {
                return COMMON . 'templates/public/layout.tpl';
            }
            if (file_exists(COMMON . 'template/public/layout.tpl')) {
                return COMMON . 'template/public/layout.tpl';
            }
        }
        if (file_exists($this->folderPath . 'layout.tpl')) {
            return $this->folderPath . 'layout.tpl';
        }
        if (!is_null($this->parent)) {
            $layoutParent = $this->parent->getLayout();
            if (!empty($layoutParent)) {
                return $layoutParent;
            }
        }
        if ($this->folderName !== 'default' && file_exists(THEMES . 'default/layout.tpl')) {
            return THEMES . 'default/layout.tpl';
        }
        return null;
    }

    /**
     * Récupère le template d'en-tête (header) personnalisé du thème s'il existe.
     * Permet au thème d'adapter sa composition d'en-tête tout en respectant le contrat du Core Layout.
     *
     * @return string|null
     */
    public function getHeaderTemplate(): ?string {
        if (file_exists($this->folderPath . 'header.tpl')) {
            return $this->folderPath . 'header.tpl';
        }
        if (file_exists($this->folderPath . 'template' . DS . 'header.tpl')) {
            return $this->folderPath . 'template' . DS . 'header.tpl';
        }
        if (!is_null($this->parent)) {
            $parentHeader = $this->parent->getHeaderTemplate();
            if ($parentHeader) {
                return $parentHeader;
            }
        }
        return null;
    }

    /**
     * Récupère le template de bannière (banner) personnalisé du thème s'il existe.
     * Permet au thème d'adapter sa composition décorative tout en respectant le contrat du Core Layout.
     *
     * @return string|null
     */
    public function getBannerTemplate(): ?string {
        if (file_exists($this->folderPath . 'banner.tpl')) {
            return $this->folderPath . 'banner.tpl';
        }
        if (file_exists($this->folderPath . 'template' . DS . 'banner.tpl')) {
            return $this->folderPath . 'template' . DS . 'banner.tpl';
        }
        if (!is_null($this->parent)) {
            $parentBanner = $this->parent->getBannerTemplate();
            if ($parentBanner) {
                return $parentBanner;
            }
        }
        return null;
    }

    /**
     * Récupère le template de pied de page (footer) personnalisé du thème s'il existe.
     * Permet au thème d'adapter sa composition de footer tout en respectant le contrat du Core Layout.
     *
     * @return string|null
     */
    public function getFooterTemplate(): ?string {
        if (file_exists($this->folderPath . 'footer.tpl')) {
            return $this->folderPath . 'footer.tpl';
        }
        if (file_exists($this->folderPath . 'template' . DS . 'footer.tpl')) {
            return $this->folderPath . 'template' . DS . 'footer.tpl';
        }
        if (!is_null($this->parent)) {
            $parentFooter = $this->parent->getFooterTemplate();
            if ($parentFooter) {
                return $parentFooter;
            }
        }
        return null;
    }

    /**
     * Retrieve the path for a plugin's template file.
     *
     * This function checks for the existence of a template file specific to a plugin within the current theme's directory. 
     * If the template file does not exist, it recursively checks in the parent theme's directory.
     *
     * @param string $pluginName The name of the plugin.
     * @param string $templateName The name of the template file.
     * @return string|null The path to the template file if found, or null if the file does not exist.
     */
    public function getPluginTemplatePath(string $pluginName, string $templateName): ?string {
        if (file_exists($this->folderPath . 'template' . DS . $pluginName . '.' . $templateName . '.tpl')) {
            return $this->folderPath . 'template' . DS . $pluginName . '.' . $templateName . '.tpl';
        }
        if (!is_null($this->parent)) {
            $tplParent = $this->parent->getPluginTemplatePath($pluginName, $templateName);
            if (!empty($tplParent)) {
                return $tplParent;
            }
        }
        return null;
    }

    /**
     * Retrieve the path for a core template file.
     *
     * This function checks for the existence of a core template file within the current theme's directory. 
     * If the template file does not exist, it recursively checks in the parent theme's directory.
     *
     * @param string $templateName The name of the template file.
     * @return string|null The path to the template file if found, or null if the file does not exist.
     */
    public function getCoreTemplatePath(string $templateName): ?string {
        if (file_exists($this->folderPath . 'template' . DS . 'core' . '.' . $templateName . '.tpl')) {
            return $this->folderPath . 'template' . DS . 'core' . '.' .  $templateName . '.tpl';
        }
        if (!is_null($this->parent)) {
            $tplParent = $this->parent->getCoreTemplatePath($templateName);
            if (!empty($tplParent)) {
                return $tplParent;
            }
        }
        return null;
    }

    /**
     * Retrieve the CSS links of the theme.
     *
     * This function will check if there is a 'styles.css' file in the current theme's directory, and if it does not exist, it will check in the parent theme's directory.
     * If the 'styles.css' file does not exist in any of the parent themes, it will return an empty string.
     *
     * @return string The CSS links of the theme.
     */
    public function getCSSLinks(): string {
        $str = '';
        if (!is_null($this->parent)) {
            $str .= $this->parent->getCSSLinks();
        }
        if (file_exists($this->folderPath . 'styles.min.css')) {
            $ver = '?v=' . filemtime($this->folderPath . 'styles.min.css');
            $str .= '<link rel="stylesheet" href="' . Util::urlBuild(THEMES . $this->folderName . '/styles.min.css') . $ver . '" />';
        } elseif (file_exists($this->folderPath . 'styles.css')) {
            $ver = '?v=' . filemtime($this->folderPath . 'styles.css');
            $str .= '<link rel="stylesheet" href="' . Util::urlBuild(THEMES . $this->folderName . '/styles.css') . $ver . '" />';
        }
        return $str;
    }

    /**
     * Retrieve the JavaScript links of the theme.
     *
     * This function checks for the presence of a 'script.js' file in the current theme's directory and 
     * returns an HTML script tag referencing it. If the file does not exist, it will recursively check 
     * in the parent theme's directory for JavaScript links.
     *
     * @return string The JavaScript links of the theme if found, otherwise an empty string.
     */
    public function getJSLinks(): string {
        if (file_exists($this->folderPath . 'scripts.js')) {
            $ver = '?v=' . filemtime($this->folderPath . 'scripts.js');
            return '<script type="text/javascript" src="' . Util::urlBuild(THEMES . $this->folderName . '/scripts.js') . $ver . '" defer></script>';
        }
        $js = '';
        if (!is_null($this->parent)) {
            $js = $this->parent->getJSLinks();
        }
        return $js;
    }

    /**
     * Retrieve the URL of the theme's icon.
     *
     * This function first checks in the current theme's directory for an 'icon.png' file, and if it does not exist, it will
     * recursively check in the parent theme's directory. If the 'icon.png' file does not exist in any of the parent themes, it
     * will return an empty string.
     *
     * @return string The URL of the theme's icon if found, otherwise an empty string.
     */
    public function getIconUrl():string {
        if (file_exists($this->folderPath . 'icon.png')) {
            return Util::urlBuild(THEMES . $this->folderName . '/icon.png');
        }
        $url = '';
        if (!is_null($this->parent)) {
            $url = $this->parent->getIconUrl();
        }
        return $url;
    }

    /**
     * Invalidate theme cache
     * 
     * @return void
     */
    public function invalidateCache(): void
    {
        $cache = new Cache();
        $cache->deleteByTag('theme_' . $this->folderName);
        
        // Also invalidate parent theme cache if exists
        if ($this->parent) {
            $this->parent->invalidateCache();
        }
    }
}