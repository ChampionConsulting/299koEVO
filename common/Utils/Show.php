<?php

namespace Utils;

use Core\Core;
use Core\Theme;
use Core\Plugin\PluginsManager;
use Core\Extensions\ExtensionsService;
use Core\Settings\SettingsService;
use Core\Media\MediaService;
use Core\Auth\UsersManager;
use Core\Lang;
use Utils\Util;

/**
 * @copyright (C) 2022, 299Ko, based on code (2010-2021) 99ko https://github.com/99kocms/
 * @license https://www.gnu.org/licenses/gpl-3.0.en.html GPLv3
 * @author Jonathan Coulet <j.coulet@gmail.com>
 * @author Maxence Cauderlier <mx.koder@gmail.com>
 * @author Frédéric Kaplon <frederic.kaplon@me.com>
 * @author Florent Fortat <florent.fortat@maxgun.fr>
 * 
 * @package 299Ko https://github.com/299Ko/299ko
 */
defined('ROOT') OR exit('Access denied!');

class Show
{

    /**
     * @var array Modules
     */
    protected static $sidebarPublicModules = [];

    /**
     * Add a message to display in the next view, saved in session
     * 
     * Class can be error, success, info (default), warning
     *
     * @param string Message Content
     * @param string Class Message
     */
    public static function msg($content, $class = 'info')
    {
        if (function_exists('msg')) {
            call_user_func('msg', $content, $class);
            return;
        }

        if (!isset($_SESSION['flash_msg']) || !is_array($_SESSION['flash_msg'])) {
            $_SESSION['flash_msg'] = [];
        }
        foreach ($_SESSION['flash_msg'] as $existing) {
            if (isset($existing['content'], $existing['class']) && $existing['content'] === $content && $existing['class'] === $class) {
                return;
            }
        }
        $_SESSION['flash_msg'][] = [
            'class' => $class,
            'content' => $content
        ];
    }

    /**
     * Vérifie s'il y a des messages flash en attente
     */
    public static function hasMsg(): bool
    {
        return !empty($_SESSION['flash_msg']) && is_array($_SESSION['flash_msg']);
    }

    /**
     * Display all messages added with 'msg' method, who were saved in session
     */
    public static function displayMsg()
    {
        if (function_exists('displayMsg')) {
            return call_user_func('displayMsg');
        }
        if (!isset($_SESSION['flash_msg']) || !is_array($_SESSION['flash_msg']) || empty($_SESSION['flash_msg'])) {
            return;
        }
        foreach ($_SESSION['flash_msg'] as $msg) {
            $class = htmlspecialchars($msg['class'] ?? 'info');
            $content = $msg['content'] ?? '';
            echo '<div class="msg ' . $class . '"><p>' . $content . '</p><a href="javascript:" class="msg-button-close"><i class="fa-solid fa-xmark"></i></a></div>';
        }
        unset($_SESSION['flash_msg']);
    }

    private static function isAdminAssetsMode(): bool
    {
        return defined('ADMIN_MODE') && \ADMIN_MODE && !Core::getInstance()->isForcePublicRender();
    }

    ## Affiche les balises "link" type css (admin + theme)

    public static function linkTags()
    {
        if (function_exists('linkTags'))
            call_user_func('linkTags');
        else {
            $core = Core::getInstance();
            $theme = new Theme($core->getConfigVal('theme'));
            $pluginsManager = PluginsManager::getInstance();
            $activePlugin = $core->getPluginToCall();
            $isAdminAssets = self::isAdminAssetsMode();
            // Script Anti-FOUC immédiat : applique le mode sombre/clair sur <html> et <body> dès le parsing de l'en-tête, avant le 1er rendu CSS
            echo '<script>!function(){try{var m=document.cookie.match(/(?:^|; )theme=([^;]*)/);var t=(m?m[1]:null)||localStorage.getItem("theme_preference")||localStorage.getItem("user-theme");var d="dark"===t||(!t&&window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches);if(d){document.documentElement.setAttribute("data-theme","dark");document.documentElement.classList.add("theme-dark");document.documentElement.classList.remove("theme-light");}else if("light"===t){document.documentElement.setAttribute("data-theme","light");document.documentElement.classList.add("theme-light");document.documentElement.classList.remove("theme-dark");}if(window.MutationObserver){new MutationObserver(function(b,o){if(document.body){if(d){document.body.classList.add("theme-dark");document.body.classList.remove("theme-light");}else if("light"===t){document.body.classList.add("theme-light");document.body.classList.remove("theme-dark");}o.disconnect();}}).observe(document.documentElement,{childList:true});}}catch(e){}}();</script>';
            if (!$isAdminAssets) {
                $mucss = 'common/css/mucss.min.css';
                if (file_exists(ROOT . $mucss)) {
                    $ver = '?v=' . filemtime(ROOT . $mucss);
                    echo '<link href="' . Util::urlBuild($mucss) . $ver . '" rel="stylesheet" type="text/css" />';
                }
            }
            foreach ($core->getCss() as $k => $v) {
                $ver = file_exists($v) ? ('?v=' . filemtime($v)) : '';
                if (!$isAdminAssets) {
                    echo '<link href="' . Util::urlBuild($v) . $ver . '" rel="stylesheet" type="text/css" media="print" onload="this.media=\'all\'" /><noscript><link href="' . Util::urlBuild($v) . $ver . '" rel="stylesheet" type="text/css" /></noscript>';
                } else {
                    echo '<link href="' . Util::urlBuild($v) . $ver . '" rel="stylesheet" type="text/css" />';
                }
            }
            foreach ($pluginsManager->getPlugins() as $k => $plugin)
                if ($plugin->getConfigval('activate') == 1) {
                    if (!$isAdminAssets && $plugin->getConfigVal('activate') && $plugin->getPublicCssFile()) {
                        $cssFile = $plugin->getPublicCssFile();
                        if (file_exists($cssFile)) {
                            $ver = '?v=' . filemtime($cssFile);
                            $pName = $plugin->getName();
                            $isCritical = ($activePlugin && strcasecmp($activePlugin, $pName) === 0)
                                       || in_array(strtolower($pName), ['weatherheader', 'localfeed']);
                            if ($isCritical) {
                                echo '<link href="' . Util::urlBuild($cssFile) . $ver . '" rel="stylesheet" type="text/css" />';
                            } else {
                                echo '<link href="' . Util::urlBuild($cssFile) . $ver . '" rel="stylesheet" type="text/css" media="print" onload="this.media=\'all\'" /><noscript><link href="' . Util::urlBuild($cssFile) . $ver . '" rel="stylesheet" type="text/css" /></noscript>';
                            }
                        }
                    } elseif ($isAdminAssets && $plugin->getConfigVal('activate') && $plugin->getAdminCssFile()) {
                        $cssFile = $plugin->getAdminCssFile();
                        $ver = file_exists($cssFile) ? ('?v=' . filemtime($cssFile)) : '';
                        echo '<link href="' . $plugin->getAdminCssFile() . $ver . '" rel="stylesheet" type="text/css" />';
                    }
                }
            if ($isAdminAssets) {
                foreach (Core::getInstance()->extensions()->getAdminCssUrls() as $cssUrl) {
                    echo '<link href="' . $cssUrl . '" rel="stylesheet" type="text/css" />';
                }
                foreach (Core::getInstance()->settings()->getAdminCssUrls() as $cssUrl) {
                    echo '<link href="' . $cssUrl . '" rel="stylesheet" type="text/css" />';
                }
                foreach (Core::getInstance()->media()->getAdminCssUrls() as $cssUrl) {
                    echo '<link href="' . $cssUrl . '" rel="stylesheet" type="text/css" />';
                }
            }
            if (!$isAdminAssets)
                echo $theme->getCSSLinks();
        }
    }

    ## Affiche les balises "script" type javascript (admin + theme)

    public static function scriptTags()
    {
        if (function_exists('scriptTags'))
            call_user_func('scriptTags');
        else {
            $core = Core::getInstance();
            $theme = new Theme($core->getConfigVal('theme'));
            $pluginsManager = PluginsManager::getInstance();
            $isAdminAssets = self::isAdminAssetsMode();
            $isFront = !$isAdminAssets;
            $deferAttr = $isFront ? ' defer' : '';
            foreach ($core->getJs() as $k => $v) {
                $ver = file_exists($v) ? ('?v=' . filemtime($v)) : '';
                echo '<script type="text/javascript" src="' . Util::urlBuild($v) . $ver . '"' . $deferAttr . '></script>';
            }
            foreach ($pluginsManager->getPlugins() as $k => $plugin)
                if ($plugin->getConfigval('activate') == 1) {
                    if (!$isAdminAssets && $plugin->getConfigVal('activate') && $plugin->getPublicJsFile()) {
                        $jsFile = $plugin->getPublicJsFile();
                        if (file_exists($jsFile)) {
                            $ver = '?v=' . filemtime($jsFile);
                            echo '<script type="text/javascript" src="' . Util::urlBuild($jsFile) . $ver . '" defer></script>';
                        }
                    } elseif ($isAdminAssets && $plugin->getConfigVal('activate') && $plugin->getAdminJsFile()) {
                        $jsFile = $plugin->getAdminJsFile();
                        $ver = file_exists($jsFile) ? ('?v=' . filemtime($jsFile)) : '';
                        echo '<script type="text/javascript" src="' . $plugin->getAdminJsFile() . $ver . '"></script>';
                    }
                }
            if ($isAdminAssets) {
                foreach (Core::getInstance()->extensions()->getAdminJsUrls() as $jsUrl) {
                    echo '<script type="text/javascript" src="' . $jsUrl . '"></script>';
                }
                foreach (Core::getInstance()->settings()->getAdminJsUrls() as $jsUrl) {
                    echo '<script type="text/javascript" src="' . $jsUrl . '"></script>';
                }
                foreach (Core::getInstance()->media()->getAdminJsUrls() as $jsUrl) {
                    echo '<script type="text/javascript" src="' . $jsUrl . '"></script>';
                }
            }
            if (!$isAdminAssets)
                echo $theme->getJSLinks();
        }
    }

    public static function showMetas()
    {
        $str = '';
        $core = Core::getInstance();
        foreach ($core->getMetas() as $meta) {
            $str .= $meta . "\n";
        }
        echo $str;
    }

    ## Affiche un champ de formulaire contenant le jeton CSRF

    public static function tokenField()
    {
        echo \Core\Security\Csrf::hiddenField();
    }

    ## Affiche le code langue BCP 47 (ex: fr-FR)

    public static function htmlLang()
    {
        echo htmlspecialchars(\Core\Lang::getBcp47Locale(), ENT_QUOTES, 'UTF-8');
    }

    ## Affiche le contenu de la meta title (theme)

    public static function titleTag()
    {
        if (function_exists('titleTag')) {
            call_user_func('titleTag');
        } else {
            $core = Core::getInstance();
            global $runPlugin, $pageItem;
            $siteName = (string)$core->getConfigVal('siteName');
            $title = $core->getTitleTag();
            if ($title === null && $runPlugin) {
                $title = $runPlugin->getTitleTag();
            }
            if (($title === null || $title === '') && isset($pageItem) && $pageItem instanceof \Core\Page\PageItem) {
                $title = $pageItem->getMetaTitle() ?: $pageItem->getName();
            }
            if ($title === null || $title === '') {
                $title = \Core\Lang::get('core-404-title');
            }
            // Si la page d'accueil possède un metaTitle spécifique travaillé, ou si le nom du site est déjà dans le titre
            if (isset($pageItem) && $pageItem instanceof \Core\Page\PageItem && ($pageItem->getIsHomepage() || $pageItem->getPosition() == 1) && !empty($pageItem->getMetaTitle())) {
                echo htmlspecialchars($pageItem->getMetaTitle(), ENT_QUOTES, 'UTF-8');
            } elseif (stripos((string)$title, $siteName) !== false) {
                echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            } else {
                echo htmlspecialchars($title . ' - ' . $siteName, ENT_QUOTES, 'UTF-8');
            }
        }
    }

    ## Affiche le contenu de la meta description (theme)

    public static function metaDescriptionTag()
    {
        if (function_exists('metaDescriptionTag')) {
            call_user_func('metaDescriptionTag');
        } else {
            $core = Core::getInstance();
            global $runPlugin, $pageItem;
            $description = $core->getMetaDescription();
            if (($description === null || trim((string)$description) === '') && $runPlugin) {
                $description = $runPlugin->getMetaDescriptionTag();
            }
            if (($description === null || trim((string)$description) === '') && isset($pageItem) && $pageItem instanceof \Core\Page\PageItem) {
                $description = $pageItem->getMetaDescription();
            }
            if ($description === null || trim((string)$description) === '') {
                $description = (string)$core->getConfigVal('siteDesc');
            }
            $cleanDescription = trim(preg_replace('/\s+/', ' ', strip_tags((string)$description)));
            echo htmlspecialchars($cleanDescription, ENT_QUOTES, 'UTF-8');
        }
    }

    ## Affiche le titre de page (theme)

    public static function mainTitle($format = '<h1>[mainTitle]</h1>')
    {
        if (function_exists('mainTitle'))
            call_user_func('mainTitle', $format);
        else {
            $core = Core::getInstance();
            global $runPlugin;
            $data = $format;
            $mainTitle = $core->getMainTitle();
            if ($mainTitle === null && $runPlugin) {
                $mainTitle = $runPlugin->getMainTitle();
            }
            if ($mainTitle === null || $mainTitle === '') {
                $mainTitle = \Core\Lang::get('core-404-title');
            }
            if ($core->getConfigVal('hideTitles') == 0 && $mainTitle != '') {
                $data = str_replace('[mainTitle]', $mainTitle, $format);
            } else {
                $data = '';
            }
            echo $data;
        }
    }

    ## Affiche le nom du site (theme)

    public static function siteName()
    {
        if (function_exists('siteName'))
            call_user_func('siteName');
        else {
            $core = Core::getInstance();
            echo $core->getConfigVal('siteName');
        }
    }

    public static function siteDesc()
    {
        if (function_exists('siteDesc')) {
            call_user_func('siteDesc');
        } else {
            $core = Core::getInstance();
            // Permettre une surcharge dynamique via les hooks (ex: plugin SEO ou DynamicMeta)
            $dynamicDesc = $core->callHook('site:desc');
            
            if (!empty($dynamicDesc)) {
                echo $dynamicDesc;
            } else {
                echo $core->getConfigVal('siteDesc');
            }
        }
    }

    ## Attributs de thème pour <html> (anti-flash FOUC)
    public static function htmlThemeAttrs(): void
    {
        $theme = $_COOKIE['theme'] ?? null;
        if (!$theme && class_exists('\Core\Auth\UsersManager')) {
            $user = \Core\Auth\UsersManager::getCurrentUser();
            if ($user && isset($user->theme_preference)) {
                $theme = $user->theme_preference;
            }
        }
        if ($theme === 'dark') {
            echo 'data-theme="dark" class="theme-dark"';
        } elseif ($theme === 'light') {
            echo 'data-theme="light" class="theme-light"';
        }
    }

    ## Classe de thème pour <body> (anti-flash FOUC)
    public static function bodyThemeClass(): void
    {
        $theme = $_COOKIE['theme'] ?? null;
        if (!$theme && class_exists('\Core\Auth\UsersManager')) {
            $user = \Core\Auth\UsersManager::getCurrentUser();
            if ($user && isset($user->theme_preference)) {
                $theme = $user->theme_preference;
            }
        }
        if ($theme === 'dark') {
            echo 'theme-dark';
        } elseif ($theme === 'light') {
            echo 'theme-light';
        }
    }

    ## Affiche l'url du site (theme)

    public static function siteUrl()
    {
        if (function_exists('siteUrl'))
            call_user_func('siteUrl');
        else {
            $core = Core::getInstance();
            echo $core->getConfigVal('siteUrl');
        }
    }

    public static function siteLogoUrl()
    {
        if (function_exists('siteLogoUrl')) {
            call_user_func('siteLogoUrl');
            return;
        }
        echo self::getSiteLogoUrl();
    }

    public static function getSiteLogoUrl()
    {
        $core = Core::getInstance();
        $logo = trim((string) ($core->getConfigVal('siteLogo') ?? ''));
        if ($logo === '') {
            return '';
        }
        return Util::urlBuild($logo);
    }

    public static function siteLogoPlacement()
    {
        if (function_exists('siteLogoPlacement')) {
            call_user_func('siteLogoPlacement');
            return;
        }
        echo self::getSiteLogoPlacement();
    }

    public static function getSiteLogoPlacement()
    {
        $core = Core::getInstance();
        return $core->getConfigVal('siteLogoPlacement') ?? 'none';
    }

    ## Affiche la navigation principale (theme)

    public static function mainNavigation($format = '<li><a class="[cssClass]" href="[target]" target="[targetAttribut]">[label]</a>[childrens]</li>')
    {
        if (function_exists('mainNavigation'))
            call_user_func('mainNavigation', $format);
        else {
            // Utiliser le nouveau système de navigation (sans fallback pour exposer les erreurs)
            $navigationService = \Core\Navigation\NavigationService::getInstance();
            $tree = $navigationService->getTreeForChannel('main');

            // Créer le renderer avec le format personnalisé
            $renderer = \Core\Navigation\NavigationRenderer::create(
                $format,
                '<ul>[childrens]</ul>',
                [
                    'escapeHtml' => true,
                    'showIcons' => \Core\Core::getInstance()->getConfigVal('showPageIcons')
                ]
            );

            echo $renderer->render($tree);
        }
    }

    /**
     * Display the Administration items
     * 
     * It only display the <li> items. You have to put it between <ul>.
     * Links are sorted by plugin's name, and current plugin had li.activePlugin class
     */
    /**
     * Affiche le menu d'administration regroupé par catégories pour la barre horizontale.
     */
    public static function adminNavigation()
    {
        if (function_exists('adminNavigation')) {
            call_user_func('adminNavigation');
            return;
        }

        $core = Core::getInstance();
        $siteUrl = rtrim((string)$core->getConfigVal('siteUrl'), '/');
        $currentPlugin = strtolower((string)$core->getPluginToCall());
        $pluginsManager = PluginsManager::getInstance();

        $categoriesMeta = [
            'contenu'    => ['label' => 'Contenu',      'icon' => 'fa-solid fa-pen-nib'],
            'commerce'   => ['label' => 'Boutique',     'icon' => 'fa-solid fa-shop'],
            'communaute' => ['label' => 'Communauté',   'icon' => 'fa-solid fa-comments'],
            'stats'      => ['label' => 'Stats & SEO',  'icon' => 'fa-solid fa-chart-line'],
            'outils'     => ['label' => 'Outils & Dév', 'icon' => 'fa-solid fa-toolbox'],
            'systeme'    => ['label' => 'Système',      'icon' => 'fa-solid fa-sliders'],
        ];

        $categoryByModule = [
            // Contenu
            'page'          => 'contenu',
            'content'       => 'contenu',
            'menu'          => 'contenu',
            'menus'         => 'contenu',
            'blog'          => 'contenu',
            'agenda'        => 'contenu',
            'galerie'       => 'contenu',
            'annonces'      => 'contenu',
            'filemanager'   => 'contenu',
            'searchmaps'    => 'contenu',
            'searchui'      => 'contenu',
            'poimanager'    => 'contenu',
            'poiedit'       => 'contenu',
            'poidata'       => 'contenu',
            'docs'          => 'contenu',
            'faq'           => 'contenu',
            'homebuilder'   => 'contenu',
            'localfeed'     => 'contenu',
            'weatherheader' => 'contenu',
            'rss'           => 'contenu',

            // Boutique & Commerce
            'ecommerce'            => 'commerce',
            'paiement'             => 'commerce',
            'dons'                 => 'commerce',
            'prordv'               => 'commerce',
            'businessdashboard'    => 'commerce',
            'claim'                => 'commerce',
            'offers'               => 'commerce',
            'gooddeals'            => 'commerce',
            'parrainage'           => 'commerce',
            'subscription'         => 'commerce',
            'conversionorchestrator'=> 'commerce',

            // Communauté & Membres
            'users'             => 'communaute',
            'auth'              => 'communaute',
            'oauth'             => 'communaute',
            'forum'             => 'communaute',
            'livechat'          => 'communaute',
            'contact'           => 'communaute',
            'newsletter'        => 'communaute',
            'sondage'           => 'communaute',
            'guestbook'         => 'communaute',
            'messaging'         => 'communaute',
            'notifications'     => 'communaute',
            'gamification'      => 'communaute',
            'socialfeed'        => 'communaute',
            'communitypipeline' => 'communaute',
            'poireviews'        => 'communaute',
            'poifavorites'      => 'communaute',

            // Stats & Référencement
            'lightstats'     => 'stats',
            'lightstatspro'  => 'stats',
            'publicstats'    => 'stats',
            'seo'            => 'stats',
            'telemetryadmin' => 'stats',
            'sessionreporter'=> 'stats',

            // Outils & Développement
            'tinymce'       => 'outils',
            'mdeditor'      => 'outils',
            'pelleditor'    => 'outils',
            'highlight'     => 'outils',
            'csseditor'     => 'outils',
            'libmanager'    => 'outils',
            'bugtracker'    => 'outils',
            'demo'          => 'outils',
            'agglobus'      => 'outils',
            'qrpoi'         => 'outils',
            'searchengine'  => 'outils',

            // Système & Administration
            'configmanager' => 'systeme',
            'storage'       => 'systeme',
            'monitor'       => 'systeme',
            'workflows'     => 'systeme',
            'backups'       => 'systeme',
            'pluginsmanager'=> 'systeme',
            'marketplace'   => 'systeme',
            'antispam'      => 'systeme',
            'pwa'           => 'systeme',
            'meteo'         => 'systeme',
            '299search'     => 'systeme',
        ];

        $updatesInfo = [];
        try {
            $updatesInfo = $core->extensions()->getAvailableUpdates();
        } catch (\Throwable $e) {}

        $pluginsWithUpdate = $updatesInfo['plugins'] ?? [];
        $pluginsUpdatesCount = (int)($updatesInfo['plugins_count'] ?? 0);
        $totalUpdatesCount = (int)($updatesInfo['total'] ?? 0);

        $grouped = [];
        foreach (array_keys($categoriesMeta) as $catKey) {
            $grouped[$catKey] = [];
        }

        $pushEntry = function (array $entry, ?string $customCat = null) use (&$grouped, $categoryByModule, $categoriesMeta) {
            $idLower = strtolower((string)$entry['name']);
            $cat = ($customCat && isset($categoriesMeta[$customCat]))
                ? $customCat
                : ($categoryByModule[$idLower] ?? 'systeme');
            $grouped[$cat][] = [
                'name'      => (string)$entry['name'],
                'slug'      => $idLower,
                'label'     => (string)$entry['label'],
                'icon'      => !empty($entry['icon']) ? (string)$entry['icon'] : 'fa-regular fa-font-awesome',
                'hasUpdate' => !empty($entry['hasUpdate']),
                'badge'     => $entry['badge'] ?? null,
            ];
        };

        foreach ($pluginsManager->getPlugins() as $plugin) {
            if ($plugin->getConfigVal('activate') && $plugin->getIsCallableOnAdmin()) {
                $slug = strtolower($plugin->getName());
                $hasUpdate = !empty($pluginsWithUpdate[$slug]);
                $customCat = $plugin->getInfoVal('adminCategory');
                $pushEntry([
                    'name'      => $plugin->getName(),
                    'label'     => $plugin->getTranslatedName(),
                    'icon'      => $plugin->getInfoVal('icon'),
                    'hasUpdate' => $hasUpdate,
                ], is_string($customCat) ? strtolower($customCat) : null);
            }
        }

        $coreServices = [
            $core->extensions()->getAdminNavigationEntries(),
            $core->settings()->getAdminNavigationEntries(),
            $core->media()->getAdminNavigationEntries(),
            $core->auth()->getAdminNavEntries(),
            $core->pages()->getAdminNavigationEntries(),
            $core->menus()->getAdminNavigationEntries(),
        ];
        foreach ($coreServices as $entries) {
            foreach ($entries as $entry) {
                $pushEntry($entry);
            }
        }

        $isDashActive = ($currentPlugin === 'dashboard' || $currentPlugin === '');
        $html = '<li class="adm-nav-item' . ($isDashActive ? ' is-active activePlugin' : '') . '">'
              . '<a class="adm-nav-link" href="' . htmlspecialchars($siteUrl . '/admin') . '" title="Dashboard">'
              . '<i class="fa-solid fa-gauge-high" aria-hidden="true"></i>'
              . '<span>Dashboard</span>'
              . '</a></li>';

        foreach ($categoriesMeta as $catKey => $meta) {
            $items = $grouped[$catKey];
            if (empty($items)) {
                continue;
            }
            usort($items, fn($a, $b) => strcasecmp($a['label'], $b['label']));

            $catActive = false;
            $catHasUpdate = false;
            $cmsHasUpdate = false;
            $catBadgeTotal = 0;
            foreach ($items as $it) {
                if ($currentPlugin === $it['slug']) {
                    $catActive = true;
                }
                if (!empty($it['hasUpdate'])) {
                    $catHasUpdate = true;
                    if ($it['slug'] === 'configmanager') {
                        $cmsHasUpdate = true;
                    }
                }
                if (!empty($it['badge']) && is_numeric($it['badge'])) {
                    $catBadgeTotal += (int)$it['badge'];
                }
            }

            $badgeHtml = '';
            if ($catBadgeTotal > 0) {
                $badgeHtml = '<span class="adm-cat-badge" style="background:#ef4444; color:#fff;" title="' . $catBadgeTotal . ' élément(s) en attente">' . $catBadgeTotal . '</span>';
            } elseif ($catKey === 'systeme') {
                if ($pluginsUpdatesCount > 0) {
                    $badgeHtml = '<span class="adm-cat-badge" title="' . $pluginsUpdatesCount . ' plugin(s) à mettre à jour">MAJ plugins (' . $pluginsUpdatesCount . ')</span>';
                } elseif ($cmsHasUpdate) {
                    $badgeHtml = '<span class="adm-cat-badge" title="Mise à jour du CMS disponible">MAJ CMS</span>';
                } elseif ($totalUpdatesCount > 0) {
                    $badgeHtml = '<span class="adm-cat-badge" title="' . $totalUpdatesCount . ' mise(s) à jour disponible(s)">MAJ (' . $totalUpdatesCount . ')</span>';
                }
            } elseif ($catHasUpdate) {
                $badgeHtml = '<span class="adm-cat-dot" title="Mise à jour disponible"></span>';
            }

            $html .= '<li class="adm-nav-item adm-has-drop' . ($catActive ? ' is-active' : '') . '">';
            $html .= '<button type="button" class="adm-drop-btn' . ($badgeHtml !== '' ? ' has-updates' : '') . '" aria-expanded="false" title="' . htmlspecialchars($meta['label']) . '">';
            $html .= '<i class="' . htmlspecialchars($meta['icon']) . '" aria-hidden="true"></i>';
            $html .= '<span>' . htmlspecialchars($meta['label']) . '</span>';
            if ($badgeHtml !== '') {
                $html .= $badgeHtml;
            }
            $html .= '<i class="fa-solid fa-chevron-down adm-caret" aria-hidden="true"></i>';
            $html .= '</button>';
            $html .= '<ul class="adm-drop-menu">';
            foreach ($items as $it) {
                $itemActive = ($currentPlugin === $it['slug']);
                $href = $siteUrl . '/admin/' . $it['slug'];
                $itemDot = !empty($it['hasUpdate'])
                    ? '<span class="adm-update-dot" title="Mise à jour disponible">●</span>'
                    : '';
                $itemBadge = !empty($it['badge'])
                    ? '<span class="adm-menu-badge">' . htmlspecialchars((string)$it['badge']) . '</span>'
                    : '';

                $html .= '<li' . ($itemActive ? ' class="activePlugin"' : '') . '>';
                $html .= '<a href="' . htmlspecialchars($href) . '"' . ($itemActive ? ' aria-current="page"' : '') . '>';
                $html .= '<i class="' . htmlspecialchars($it['icon']) . '" aria-hidden="true"></i>';
                $html .= $itemDot;
                $html .= '<span>' . htmlspecialchars($it['label']) . '</span>';
                $html .= $itemBadge;
                $html .= '</a></li>';
            }
            $html .= '</ul></li>';
        }

        echo $html;
    }

    /**
     * Affiche le menu avatar administrateur à droite de la barre horizontale admin.
     */
    public static function adminAvatarMenu(): void
    {
        $user = UsersManager::getCurrentUser();
        if (!$user) {
            return;
        }

        $core = Core::getInstance();
        $router = \Core\Router\Router::getInstance();
        $siteUrl = rtrim((string)$core->getConfigVal('siteUrl'), '/');
        $avatarData = \Core\Auth\UserAvatarHelper::prepareAvatarData($user);

        $profileUrl = $router->generate('profile');
        if ($profileUrl === '#') {
            $profileUrl = $siteUrl . '/users/profile';
        }
        $logoutUrl = $router->generate('logout');
        if ($logoutUrl === '#') {
            $logoutUrl = $siteUrl . '/users/logout';
        }
        $version = defined('VERSION') ? VERSION : '0.1.0';

        $html = '<div class="adm-avatar-wrap adm-has-drop">';
        $html .= '<button type="button" class="adm-avatar-btn" aria-expanded="false" aria-label="Menu compte administrateur">';
        if ($avatarData['has_photo']) {
            $html .= '<img src="' . htmlspecialchars($avatarData['photo_url']) . '" alt="' . htmlspecialchars($user->username()) . '" class="adm-avatar-img">';
        } else {
            $html .= '<span class="adm-avatar-initials" style="background-color:' . htmlspecialchars($avatarData['color']) . ';">' . htmlspecialchars($avatarData['initials']) . '</span>';
        }
        $html .= '<span class="adm-avatar-name">' . htmlspecialchars($user->username()) . '</span>';
        $html .= '<i class="fa-solid fa-chevron-down adm-caret" aria-hidden="true"></i>';
        $html .= '</button>';

        $html .= '<ul class="adm-drop-menu adm-drop-menu-right">';
        $html .= '<li><a href="' . htmlspecialchars($profileUrl) . '"><i class="fa-solid fa-user"></i><span>Mon profil</span></a></li>';
        $html .= '<li><a href="' . htmlspecialchars($siteUrl . '/admin/configmanager') . '"><i class="fa-solid fa-sliders"></i><span>Configuration</span></a></li>';
        $html .= '<li><a href="' . htmlspecialchars($siteUrl . '/admin/pluginsmanager') . '"><i class="fa-solid fa-plug"></i><span>Plugins</span></a></li>';
        $html .= '<li class="adm-drop-sep"><hr></li>';
        $html .= '<li><a class="adm-logout-link" href="' . htmlspecialchars($logoutUrl) . '"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>' . htmlspecialchars(Lang::get('core-disconnection')) . '</span></a></li>';
        $html .= '<li class="adm-drop-version"><span><i class="fa-solid fa-flask"></i> 299koEVO v' . htmlspecialchars((string)$version) . '</span></li>';
        $html .= '</ul></div>';

        echo $html;
    }

    ## Affiche le theme courant (theme)

    public static function theme($format = '<a target="_blank" href="[authorWebsite]">[name]</a>')
    {
        if (function_exists('theme'))
            call_user_func('theme', $format);
        else {
            $core = Core::getInstance();
            $data = $format;
            $data = str_replace('[authorWebsite]', $core->getThemeInfo('authorWebsite'), $data);
            $data = str_replace('[name]', $core->getThemeInfo('name'), $data);
            $data = str_replace('[id]', $core->getConfigVal('theme'), $data);
            echo $data;
        }
    }

    ## Affiche l'identifiant du plugin courant (theme)

    public static function pluginId()
    {
        if (function_exists('pluginId'))
            call_user_func('pluginId');
        else {
            $core = Core::getInstance();
            global $runPlugin;
            if (!$runPlugin)
                echo '';
            else
                echo $runPlugin->getName();
        }
    }

    ## Affiche l'URL courante (theme)

    public static function currentUrl()
    {
        if (function_exists('currentUrl'))
            call_user_func('currentUrl');
        else {
            $core = Core::getInstance();
            echo $core->getConfigVal('siteUrl') . $_SERVER['REQUEST_URI'];
        }
    }

    ## Affiche l'URL de l'icon du thème

    public static function themeIcon()
    {
        if (function_exists('themeIcon'))
            call_user_func('themeIcon');
        $core = Core::getInstance();
        $theme = new Theme($core->getConfigVal('theme'));
        echo $theme->getIconUrl();
    }

    /**
     * Add a module in the Public Sidebar
     * 
     * @param string Title
     * @param string Content
     */
    public static function addSidebarPublicModule(string $title, string $content)
    {
        self::$sidebarPublicModules[] = [
            'title' => $title,
            'content' => $content
        ];
    }

    /**
     * Display the Public Sidebar
     */
    public static function displayPublicSidebar()
    {
        if (function_exists('displayPublicSidebar')) {
            call_user_func('displayPublicSidebar');
            return;
        }
        if (empty(self::$sidebarPublicModules)) {
            return;
        }
        echo '<aside id="modulesSidebar">';
        foreach (self::$sidebarPublicModules as $module) {
            echo '<div class="sidebarModule card">';
            echo '<header class="sidebarModuleTitle">' . $module['title'] . '</header>';
            echo '<div class="sidebarModuleContent">';
            echo $module['content'];
            echo '</div></div>';
        }
        echo '</aside>';
    }


    /**
     * Composant universel officiel : Bouton de bascule de mode Clair / Sombre
     */
    public static function themeToggle(): string
    {
        $core = Core::getInstance();
        if (!$core->getConfigVal('enable_theme_toggle')) {
            return '';
        }
        return '<button type="button" id="theme-toggle-btn" class="theme-toggle-btn" title="Changer de mode (Auto / Sombre / Clair)" aria-label="Changer de thème">'
            . '<span id="theme-icon" aria-hidden="true"><i class="fa-solid fa-circle-half-stroke"></i></span>'
            . '</button>';
    }

    /**
     * Affiche le menu avatar utilisateur avec dropdown intelligent
     */
    public static function userAvatarMenu()
    {
        $currentUser = \Core\Auth\CurrentUser::get();
        if (!$currentUser->isLogged()) {
            return;
        }

        $core = Core::getInstance();
        $router = \Core\Router\Router::getInstance();
        
        // 1. Préparer les données d'avatar
        $user = UsersManager::getCurrentUser();
        $avatarData = \Core\Auth\UserAvatarHelper::prepareAvatarData($user);

        // 2. Initialiser les items du menu
        $menuItems = [];
        
        // -- Administration (Réservé aux admins, tout en haut) --
        if ($currentUser->can_access('system:admin-access')) {
            $menuItems[] = [
                'label' => 'Administration',
                'url' => $router->generate('admin'),
                'icon' => 'fa-solid fa-cogs',
                'class' => 'avatar-admin-link',
                'order' => 0
            ];
        }

        // -- Profil (Toujours présent) --
        $menuItems[] = [
            'label' => 'Mon profil',
            'url' => $router->generate('profile'),
            'icon' => 'fa-solid fa-user-gear',
            'order' => 10
        ];

        // TODO: utiliser les hook espace Pro (ex: user:avatar-menu dans le plugin dédié)
        /*
        // -- Espace Pro (Si propriétaire de fiche ou admin) --
        $isAdmin = $currentUser->can_access('system:admin-access') || (isset($user->is_admin) && $user->is_admin);
        if ($currentUser->hasClaims() || $isAdmin) {
            $menuItems[] = [
                'label' => 'Espace Pro',
                'url' => '/business-dashboard',
                'icon' => 'fa-solid fa-gauge-high',
                'class' => 'avatar-pro-link',
                'order' => 15
            ];
        }
        */

        // 3. Récupérer les items du NavigationService (ex: liens de pages personnalisés)
        try {
            $navService = \Core\Navigation\NavigationService::getInstance();
            $avatarTree = $navService->getTreeForChannel('avatar');
            if ($avatarTree) {
                foreach ($avatarTree->getRootItems() as $navItem) {
                    if (!$navItem->isEnabled()) continue;
                    
                    $menuItems[] = [
                        'label' => $navItem->getLabel(),
                        'url' => $navItem->getTarget(),
                        'icon' => $navItem->getIcon(),
                        'class' => $navItem->getCssClass(),
                        'order' => $navItem->getPosition(),
                        'badge' => $navItem->getMetadata()['badge'] ?? 0,
                    ];
                }
            }
        } catch (\Exception $e) {}

        // 4. Appel des hooks plugins (Gérés désormais par les plugins : Claim, Subscription, Messaging, etc.)
        // IMPORTANT : Chaque plugin doit renvoyer ses items dans la clé 'items'
        $hookResult = $core->callHook('user:avatar-menu', [
            'items' => $menuItems
        ]);
        $menuItems = $hookResult['items'] ?? $menuItems;

        // Filtrage des entrées retirées du menu déroulant ("Ma progression", "Revendiquer", "Agenda")
        $excludedLabels = ['Ma progression', 'Revendiquer', 'Agenda (Ajouter)', 'Agenda'];
        $menuItems = array_values(array_filter($menuItems, function ($item) use ($excludedLabels) {
            $label = trim($item['label'] ?? '');
            if (in_array($label, $excludedLabels, true)) {
                return false;
            }
            $url = $item['url'] ?? '';
            if (str_contains($url, 'tab=gamification') && str_contains(mb_strtolower($label), 'progression')) {
                return false;
            }
            if (str_contains($url, 'comment-revendiquer')) {
                return false;
            }
            if (str_contains($url, 'agenda/event/propose')) {
                return false;
            }
            return true;
        }));

        // 5. Tri global par priorité ('order')
        usort($menuItems, function($a, $b) {
            $orderA = (int)($a['order'] ?? 100);
            $orderB = (int)($b['order'] ?? 100);
            return $orderA <=> $orderB;
        });

        // 6. Ajouter la déconnexion à la fin (toujours)
        // On vérifie si un separator est nécessaire
        $menuItems[] = ['class' => 'avatar-menu-separator', 'order' => 998];
        $menuItems[] = [
            'label' => Lang::get('core-disconnection'),
            'url' => $router->generate('logout'),
            'icon' => 'fa-solid fa-sign-out-alt',
            'class' => 'avatar-menu-item-logout',
            'order' => 999
        ];

        // 7. Générer le HTML
        $html = '<li class="nav-user-avatar-menu">';
        $html .= '<a href="' . $router->generate('profile') . '" class="nav-avatar-link" aria-label="Menu utilisateur: ' . htmlspecialchars($currentUser->username()) . '">';
        
        $html .= '<span class="nav-avatar-badge-wrap">';
        $html .= $core->callHook('user:avatar-overlay', '');

        if ($avatarData['has_photo']) {
            $html .= '<img src="' . htmlspecialchars($avatarData['photo_url']) . '" alt="' . htmlspecialchars($currentUser->username()) . '" class="user-avatar-img">';
        } else {
            $html .= '<div class="user-avatar-css" style="background-color: ' . htmlspecialchars($avatarData['color']) . ';">';
            $html .= htmlspecialchars($avatarData['initials']);
            $html .= '</div>';
        }
        $html .= '</span>';
        $html .= '<span class="nav-avatar-username">' . htmlspecialchars($currentUser->username()) . '</span>';
        $html .= '</a>';
        $html .= '<ul>';

        foreach ($menuItems as $item) {
            if (($item['class'] ?? '') === 'avatar-menu-separator') {
                $html .= '<li class="avatar-menu-separator"><hr></li>';
            } else {
                $html .= '<li>';
                $html .= '<a href="' . htmlspecialchars($item['url'] ?? '#') . '" class="' . htmlspecialchars($item['class'] ?? '') . '">';
                if (!empty($item['icon'])) {
                    $html .= '<i class="' . htmlspecialchars($item['icon']) . '"></i> ';
                }
                $html .= htmlspecialchars($item['label'] ?? '');
                
                // Badges
                if (isset($item['badge']) && $item['badge'] > 0) {
                    $html .= ' <span class="nav-badge">' . (int) $item['badge'] . '</span>';
                }
                if (!empty($item['badge_text'])) {
                    $html .= ' <span class="nav-badge-text" style="background-color: ' . htmlspecialchars($item['badge_color'] ?? '#95a5a6') . ';">' . htmlspecialchars($item['badge_text']) . '</span>';
                }
                $html .= '</a>';
                $html .= '</li>';
            }
        }

        $html .= '</ul>';
        $html .= '<script>!function(){function t(){var e=document.querySelector(".nav-user-avatar-menu");if(e&&!e.dataset.touchInit){e.dataset.touchInit="1";var n=e.querySelector(".nav-avatar-link");n&&n.addEventListener("click",function(t){window.innerWidth<=1024&&(e.classList.contains("is-open")||(t.preventDefault(),e.classList.add("is-open")))}),document.addEventListener("click",function(n){e.contains(n.target)||e.classList.remove("is-open")})}}"loading"===document.readyState?document.addEventListener("DOMContentLoaded",t):t()}();</script>';
        $html .= '</li>';
        echo $html;
    }

    /**
     * Renders the search input for the header.
     *
     * @param string|null $position If provided, checks if it matches the plugin's configured position.
     *                              'manual' can be used to force rendering regardless of config position.
     * @return string The HTML for the search input, or an empty string if not active/positioned correctly.
     */
    public static function searchHeaderSearch($position = null): string
    {
        $pluginsManager = \Core\Plugin\PluginsManager::getInstance();
        $plugin = $pluginsManager->getPlugin('search');
        if (!$plugin || !$plugin->getConfigVal('activate')) {
            return '';
        }

        $configPos = $plugin->getConfigVal('position') ?: 'header';
        $expandable = $plugin->getConfigVal('expandable') !== '0';

        // Si position est fournie, on vérifie si elle correspond à la config
        // Sauf si c'est 'manual' ou null
        if ($position !== null && $position !== 'manual' && $position !== $configPos) {
            return '';
        }

        $currentPos = ($position === 'manual' || $position === null) ? $configPos : $position;

        $router = \Core\Router\Router::getInstance();
        try {
            $url = $router->generate('search-index');
        } catch (\Exception $e) {
            $url = '/search';
        }
        
        $containerClass = 'header-search-container search-pos-' . $currentPos;
        if (!$expandable && $currentPos === 'header') {
            $containerClass .= ' search-static';
        }

        $html = '<div class="' . $containerClass . '">
            <form action="' . $url . '" method="GET" class="header-search-form">
                <input type="text" name="q" placeholder="Rechercher..." aria-label="Rechercher" autocomplete="off">
                <button type="submit">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>';
        
        return $html;
    }

    /**
     * Récupère le nombre de messages non lus
     */
    private static function getUnreadMessagingCount(): int
    {
        $user = UsersManager::getCurrentUser();
        if (!$user) {
            return 0;
        }

        $userId = (int) $user->attributes['id'];
        if ($userId <= 0) {
            return 0;
        }

        try {
            $pluginsManager = \Core\Plugin\PluginsManager::getInstance();
            $messagingPlugin = $pluginsManager->getPlugin('messaging');
            if ($messagingPlugin && $messagingPlugin->isInstalled() && $messagingPlugin->getConfigVal('activate')) {
                require_once PLUGINS . 'messaging/services/MessagingService.php';
                $messagingService = new \Messaging\Services\MessagingService();
                return $messagingService->getUnreadCount($userId);
            }
        } catch (\Exception $e) {
            // Ignorer les erreurs
        }

        return 0;
    }

    /**
     * Récupère les données de progression (gamification)
     */
    private static function getProgressionData(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            if (!\Core\Plugin\PluginsManager::isActivePlugin('gamification')) {
                return null;
            }

            $pointsServiceFile = PLUGINS . 'gamification/services/PointsService.php';
            if (!file_exists($pointsServiceFile)) {
                return null;
            }

            require_once $pointsServiceFile;
            $pointsService = new \Gamification\Services\PointsService();
            $pointsService->ensureUserHasPalier($userId);

            $currentPalier = $pointsService->getUserPalier($userId);
            if (!$currentPalier) {
                return null;
            }

            return [
                'has_data' => true,
                'badge_name' => $currentPalier['badge_name'] ?? 'Débutant',
                'badge_icon' => $currentPalier['badge_icon'] ?? 'fa-seedling',
                'badge_color' => $currentPalier['badge_color'] ?? '#95a5a6'
            ];
        } catch (\Exception $e) {
            return null;
        }
    }


    /**
     * Affiche la barre de recherche
     * @param string|null $position Position forcée ou null pour utiliser la config
     */
    public static function headerSearch($position = null)
    {
        if (function_exists('searchHeaderSearch')) {
            return searchHeaderSearch($position);
        }
        return '';
    }

    /**
     * Charge la configuration du Footer Riche Multi-Colonnes (data/core/settings/footer.json)
     */
    public static function getRichFooterConfig(): array
    {
        $file = (defined('DATA_CORE_SETTINGS') ? DATA_CORE_SETTINGS : (DATA . 'core/settings/')) . 'footer.json';
        if (!file_exists($file)) {
            return ['enabled' => false, 'brand' => [], 'columns' => []];
        }
        $cfg = json_decode((string) @file_get_contents($file), true);
        if (!is_array($cfg)) {
            return ['enabled' => false, 'brand' => [], 'columns' => []];
        }
        return $cfg;
    }

    /**
     * Affiche un footer riche multi-colonnes natif du Core si data/core/settings/footer.json est configuré.
     * Supporte les couleurs d'icône par lien et par colonne. Zéro fichier footer.tpl requis dans le thème.
     */
    public static function richFooter(): string
    {
        $cfg = self::getRichFooterConfig();
        if (empty($cfg) || (isset($cfg['enabled']) && !$cfg['enabled'])) {
            return '';
        }

        $brand = is_array($cfg['brand'] ?? null) ? $cfg['brand'] : [];
        $columns = is_array($cfg['columns'] ?? null) ? $cfg['columns'] : [];
        if (empty($brand) && empty($columns)) {
            return '';
        }

        $esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $safeColor = static function ($c): string {
            $c = trim((string) $c);
            return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $c) ? $c : '';
        };

        $colCount = (!empty($brand) ? 1 : 0) + count($columns);
        $colCount = max(1, min(4, $colCount));

        $html = '<div class="evo-rich-footer-grid evo-rich-footer-cols-' . $colCount . '">';

        if (!empty($brand)) {
            $html .= '<div class="evo-footer-col evo-footer-col-brand">';
            $html .= '<div class="evo-footer-brand-head">';
            if (!empty($brand['logo'])) {
                $html .= '<img src="' . $esc($brand['logo']) . '" alt="' . $esc($brand['title'] ?? '') . '" class="evo-footer-logo" width="32" height="32" loading="lazy" />';
            }
            if (!empty($brand['title'])) {
                $html .= '<span class="evo-footer-brand-title">' . $esc($brand['title']);
                if (!empty($brand['accent'])) {
                    $html .= '<span class="evo-footer-brand-accent">' . $esc($brand['accent']) . '</span>';
                }
                $html .= '</span>';
            }
            $html .= '</div>';
            if (!empty($brand['description'])) {
                $html .= '<p class="evo-footer-brand-desc">' . $esc($brand['description']) . '</p>';
            }
            if (!empty($brand['links']) && is_array($brand['links'])) {
                $html .= '<div class="evo-footer-pills">';
                foreach ($brand['links'] as $lnk) {
                    $c = $safeColor($lnk['color'] ?? '');
                    $styleAttr = $c !== '' ? ' style="color:' . $c . ';"' : '';
                    $icon = !empty($lnk['icon']) ? '<i class="' . $esc($lnk['icon']) . '"' . $styleAttr . ' aria-hidden="true"></i> ' : '';
                    $html .= '<a href="' . $esc($lnk['url'] ?? '#') . '" class="evo-footer-pill">' . $icon . $esc($lnk['label'] ?? '') . '</a>';
                }
                $html .= '</div>';
            }
            $html .= '</div>';
        }

        foreach ($columns as $col) {
            if (!is_array($col)) {
                continue;
            }
            $html .= '<div class="evo-footer-col">';
            if (!empty($col['title'])) {
                $cc = $safeColor($col['color'] ?? '');
                $cStyle = $cc !== '' ? ' style="color:' . $cc . ';"' : '';
                $cIcon = !empty($col['icon']) ? '<i class="' . $esc($col['icon']) . '"' . $cStyle . ' aria-hidden="true"></i> ' : '';
                $html .= '<h3 class="evo-footer-col-title">' . $cIcon . $esc($col['title']) . '</h3>';
            }
            if (!empty($col['links']) && is_array($col['links'])) {
                $html .= '<ul class="evo-footer-links">';
                foreach ($col['links'] as $lnk) {
                    $lc = $safeColor($lnk['color'] ?? '');
                    $lStyle = $lc !== '' ? ' style="color:' . $lc . ';"' : '';
                    $lIcon = !empty($lnk['icon']) ? '<i class="' . $esc($lnk['icon']) . '"' . $lStyle . ' aria-hidden="true"></i> ' : '';
                    $html .= '<li><a href="' . $esc($lnk['url'] ?? '#') . '">' . $lIcon . '<span>' . $esc($lnk['label'] ?? '') . '</span></a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Affiche les liens de navigation du footer (pages avec position="footer")
     */
    public static function footerNavigation()
    {
        // Utiliser le nouveau système de navigation
        $navigationService = \Core\Navigation\NavigationService::getInstance();
        $tree = $navigationService->getTreeForChannel('footer');

        // Créer le renderer pour des liens simples (pas de <ul>/<li> par défaut pour le footer)
        $renderer = \Core\Navigation\NavigationRenderer::create(
            '<a class="[cssClass]" href="[target]" target="[targetAttribut]">[label]</a>',
            '[childrens]', // Pas de wrapper ul pour le footer
            [
                'escapeHtml' => true,
                'showIcons' => false
            ]
        );

        return $renderer->render($tree);
    }

    /**
     * Affiche le lien Espace Pro dans la barre de navigation principale si l'utilisateur est un Pro ou Admin
     */
    public static function proNavLink(): string
    {
        if (!defined('IS_LOGGED') || !IS_LOGGED) {
            return '';
        }
        $currentUser = UsersManager::getCurrentUser();
        if (!$currentUser) {
            return '';
        }

        $isAdmin = (defined('IS_ADMIN') && IS_ADMIN) 
            || (!empty($currentUser->is_admin)) 
            || (method_exists($currentUser, 'getGroup') && $currentUser->getGroup() === 'admin');

        $authCurrentUser = \Core\Auth\CurrentUser::get();
        $hasClaims = $authCurrentUser ? $authCurrentUser->hasClaims() : false;

        // TODO: utiliser les hook espace Pro
        /*
        if ($hasClaims || $isAdmin) {
            $currentUri = $_SERVER['REQUEST_URI'] ?? '';
            $isActive = (strpos($currentUri, '/business-dashboard') === 0 || strpos($currentUri, '/BusinessDashboard') === 0 || strpos($currentUri, '/poimanager/edit') === 0) ? ' active' : '';
            return '<li class="nav-item-pro' . $isActive . '"><a class="nav-pro-badge' . $isActive . '" href="/business-dashboard" title="Accéder à votre Espace Pro &amp; Métriques"><i class="fa-solid fa-gauge-high"></i> <span>Espace Pro</span></a></li>';
        }
        */
        return '';
    }

    private static bool $performanceBadgeRendered = false;

    /**
     * Badge de performance et d'éco-conception calculé en direct
     * Affiche le temps de génération (ms), la RAM consommée et les requêtes SQL (0 en Flat-File)
     */
    public static function performanceBadge(): string
    {
        if (self::$performanceBadgeRendered) {
            return '';
        }

        $core = \Core\Core::getInstance();
        if (!$core->getConfigVal('show_performance_badge')) {
            return '';
        }

        self::$performanceBadgeRendered = true;

        $startTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? ($core->startTime ?? microtime(true));
        $durationMs = round((microtime(true) - $startTime) * 1000, 1);
        $memoryMb = number_format(memory_get_peak_usage(false) / (1024 * 1024), 1, '.', '');
        $sqlCount = method_exists($core, 'getQueryCount') ? $core->getQueryCount() : ($core->queryCount ?? 0);
        $sqlText = $sqlCount . ' requete' . ($sqlCount > 1 ? 's' : ($sqlCount === 0 ? 's' : '')) . ' sql';

        return '<span class="evo-perf-badge" title="Mesure en direct 299koEVO">'
            . '[page générée en : ' . $durationMs . ' ms | ' . $memoryMb . 'Mo Ram | ' . $sqlText . ']'
            . '</span>';
    }

    private static bool $footerAuthLinkRendered = false;

    public static function markFooterAuthLinkRendered(): void
    {
        self::$footerAuthLinkRendered = true;
    }

    public static function resetFooterAuthLink(): void
    {
        self::$footerAuthLinkRendered = false;
    }

    /**
     * Lien d'authentification universel pour le pied de page
     * Contrôlé par l'option 'show_footer_login' (activée par défaut)
     */
    public static function footerAuthLink(): string
    {
        if (self::$footerAuthLinkRendered) {
            return '';
        }

        $core = \Core\Core::getInstance();
        $show = $core->getConfigVal('show_footer_login');
        if ($show === false || $show === 0 || $show === '0') {
            self::$footerAuthLinkRendered = true;
            return '';
        }

        self::$footerAuthLinkRendered = true;

        $user = class_exists('\Core\Auth\UsersManager') ? \Core\Auth\UsersManager::getCurrentUser() : null;
        $isLogged = (defined('IS_LOGGED') && IS_LOGGED)
            || (class_exists('\Core\Auth\UsersManager') && \Core\Auth\UsersManager::isLogged())
            || ($user !== null);

        if ($isLogged) {
            $parts = [];
            $profileUrl = \Core\Router\Router::getInstance()->generate('profile');
            $myAccountLabel = \Core\Lang::get('core-my-account');
            if ($myAccountLabel === 'core-my-account' || empty($myAccountLabel)) {
                $myAccountLabel = 'Mon compte';
            }
            $parts[] = '<a href="' . htmlspecialchars($profileUrl) . '" class="footer-profile-link">' . htmlspecialchars($myAccountLabel) . '</a>';

            $logoutUrl = \Core\Router\Router::getInstance()->generate('logout');
            $logoutLabel = \Core\Lang::get('core-disconnection');
            if ($logoutLabel === 'core-disconnection' || empty($logoutLabel)) {
                $logoutLabel = 'Déconnexion';
            }
            $parts[] = '<a rel="nofollow" href="' . htmlspecialchars($logoutUrl) . '" class="footer-logout-link">' . htmlspecialchars($logoutLabel) . '</a>';

            $isAdmin = false;
            if (class_exists('\Core\Auth\CurrentUser')) {
                $cu = \Core\Auth\CurrentUser::get();
                if ($cu && ($cu->can_access('system:admin-access') || $cu->isPilot())) {
                    $isAdmin = true;
                }
            }
            if (!$isAdmin && $user) {
                if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                    $isAdmin = true;
                } elseif (method_exists($user, 'hasPermission') && $user->hasPermission('system:admin-access')) {
                    $isAdmin = true;
                } elseif (method_exists($user, 'can_access') && $user->can_access('system:admin-access')) {
                    $isAdmin = true;
                } elseif (!empty($user->attributes['is_admin']) || !empty($user->attributes['is_super_admin'])) {
                    $isAdmin = true;
                }
            }
            if ($isAdmin) {
                $adminUrl = \Core\Router\Router::getInstance()->generate('admin');
                $adminLabel = \Core\Lang::get('site-admin');
                if ($adminLabel === 'site-admin' || empty($adminLabel)) {
                    $adminLabel = 'Administration';
                }
                $parts[] = '<a rel="nofollow" href="' . htmlspecialchars($adminUrl) . '" class="footer-admin-link">' . htmlspecialchars($adminLabel) . '</a>';
            }
            return '<span class="footer-auth-wrap">' . implode(' <span class="evo-sep" aria-hidden="true">·</span> ', $parts) . '</span>';
        }

        $loginUrl = \Core\Router\Router::getInstance()->generate('login');
        $label = \Core\Lang::get('core-connection');
        if ($label === 'core-connection' || empty($label)) {
            $label = 'Connexion';
        }
        return '<span class="footer-auth-wrap"><a rel="nofollow" href="' . htmlspecialchars($loginUrl) . '" class="footer-login-link">' . htmlspecialchars($label) . '</a></span>';
    }

}