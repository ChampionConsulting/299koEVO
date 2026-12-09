<?php

namespace Core\Plugin;

use Core\Core;
use Utils\Util;
use Core\Lang;
use Core\Storage\Cache;

/**
 * @copyright (C) 2024, 299Ko, based on code (2010-2021) 99ko https://github.com/99kocms/
 * @license https://www.gnu.org/licenses/gpl-3.0.en.html GPLv3
 * @author Jonathan Coulet <j.coulet@gmail.com>
 * @author Maxence Cauderlier <mx.koder@gmail.com>
 * @author Frédéric Kaplon <frederic.kaplon@me.com>
 * @author Florent Fortat <florent.fortat@maxgun.fr>
 * 
 * @package 299Ko https://github.com/299Ko/299ko
 */
defined('ROOT') OR exit('Access denied!');

class Plugin {

    private $infos;
    private $config;
    private $name;
    private $hooks;
    private $isValid;
    private $isDefaultPlugin;
    private $titleTag;
    private $metaDescriptionTag;
    private $mainTitle;
    private $libFile;
    private $publicFile;
    private $adminFile;
    private $paramTemplate;
    private $dataPath;
    private $initConfig;
    private $navigation;
    private $publicCssFile;
    private $publicJsFile;
    private $adminCssFile;
    private $adminJsFile;
    private $isDefaultAdminPlugin;
    private $helpTemplate;
    private $publicUrl;

    private bool $isCallableOnPublic = false;

    private array $callablePublic = [];

    private bool $isCallableOnAdmin = false;

    private array $callableAdmin = [];

    ## Constructeur

    public function __construct($name, $config = [], $infos = [], $hooks = [], $initConfig = []) {
        $core = Core::getInstance();
        // Identifiant du plugin
        $this->name = $name;
        // Tableau de configuration
        if (is_array($initConfig) && !empty($initConfig) && is_array($config)) {
            $this->config = array_merge($initConfig, $config);
        } else {
            $this->config = $config;
        }
        // Tableau d'informations
        $this->infos = $infos;
        // Liste des hooks
        $this->hooks = $hooks;
        // Validité du plugin
        $this->isValid = true;
        // On détermine si il s'agit du plugin par défaut en mode public
        $this->isDefaultPlugin = ($name == $core->getConfigVal('defaultPlugin')) ? true : false;
        // On détermine si il s'agit du plugin par défaut en mode admin
        $this->isDefaultAdminPlugin = ($name == $core->getConfigVal('defaultAdminPlugin')) ? true : false;
        // Meta title
        $this->setTitleTag(is_array($infos) && isset($infos['name']) ? $infos['name'] : $name);
        // Titre de page
        $this->setMainTitle(is_array($infos) && isset($infos['name']) ? $infos['name'] : $name);
        // Fichier php principal
        // Exception pour searchEVO qui utilise search.php au lieu de searchEVO.php
        if ($this->name === 'searchEVO') {
            $this->libFile = (file_exists(PLUGINS . $this->name . '/search.php')) ? PLUGINS . $this->name . '/search.php' : false;
        } else {
            $this->libFile = (file_exists(PLUGINS . $this->name . '/' . $this->name . '.php')) ? PLUGINS . $this->name . '/' . $this->name . '.php' : false;
        }

        $this->setCallables();
        
        // CSS
        if ($core->getConfigVal('disable_plugins_css')) {
            $this->publicCssFile = false;
        } else {
            $this->publicCssFile = (file_exists(PLUGINS . $this->name . '/template/public.css')) ? PLUGINS . $this->name . '/template/public.css' : false;
        }
        $this->adminCssFile = (file_exists(PLUGINS . $this->name . '/template/admin.css')) ? Util::urlBuild(PLUGINS . $this->name . '/template/admin.css') : false;
        // JS
        $this->publicJsFile = (file_exists(PLUGINS . $this->name . '/template/public.js')) ? PLUGINS . $this->name . '/template/public.js' : false;
        $this->adminJsFile = (file_exists(PLUGINS . $this->name . '/template/admin.js')) ? Util::urlBuild(PLUGINS . $this->name . '/template/admin.js') : false;
        // Répertoir de sauvegarde des données internes du plugin
        $this->dataPath = (is_dir(DATA_PLUGIN . $this->name)) ? DATA_PLUGIN . $this->name . '/' : false;
        // Configuration d'usine
        $this->initConfig = $initConfig;
        // Navigation
        $this->navigation = [];
        // URL public
        $this->publicUrl = $core->getConfigVal('siteUrl') . '/' . $this->name . '/';
        $this->determineTemplatesFiles();
    }

    protected function setCallables() {
        $homePublic = $this->getInfoVal('homePublicMethod') ?? false;
        if ($homePublic) {
            list($controller, $action) = explode('#', $homePublic);
            $this->callablePublic = [$controller, $action];
            $this->isCallableOnPublic = true;
        }
        $homeAdmin = $this->getInfoVal('homeAdminMethod') ?? false;
        if ($homeAdmin) {
            list($controller, $action) = explode('#', $homeAdmin);
            $this->callableAdmin = [$controller, $action];
            $this->isCallableOnAdmin = true;
        }
    }

    /**
     * Determine Templates Files if files exist or not
     */
    protected function determineTemplatesFiles() {
        $core = Core::getInstance();
        // Template public (peut etre le template par defaut ou un template présent dans le dossier du theme portant le nom du plugin)
       

        // Template parametres
        if (file_exists(PLUGINS . $this->name . DS . 'template' . DS . 'param.tpl'))
            $this->paramTemplate = PLUGINS . $this->name . DS . 'template' . DS . 'param.tpl';
        else
            $this->paramTemplate = false;

        // Template d'aide
        if (file_exists(PLUGINS . $this->name . DS . 'template' . DS . 'help.tpl'))
            $this->helpTemplate = PLUGINS . $this->name . DS . 'template' . DS . 'help.tpl';
        else
            $this->helpTemplate = false;
    }

    ## Getters

    public function getConfigVal($val) {
        return $this->config[$val] ?? false;
    }

    public function getConfig() {
        return $this->config;
    }

    public function getInfos() {
        return $this->infos;
    }

    public function getInitConfig() {
        return $this->initConfig;
    }

    public function getInfoVal($val) {
        return $this->infos[$val] ?? false;
    }

    public function getName() {
        return $this->name;
    }

    public function getTranslatedName() {
        if (Lang::get($this->name . '.name') === $this->name . '.name' ) {
            return $this->getInfoVal('name');
        }
        return Lang::get($this->name . '.name');
    }

    public function getTranslatedDesc() {
        if (Lang::get($this->name . '.description') === $this->name . '.description' ) {
            return $this->getInfoVal('description');
        }
        return Lang::get($this->name . '.description');
    }

    public function getHooks() {
        return $this->hooks;
    }

    public function getIsDefaultPlugin() {
        return $this->isDefaultPlugin;
    }

    public function getTitleTag() {
        return $this->titleTag;
    }

    public function getMetaDescriptionTag() {
        return $this->metaDescriptionTag;
    }

    public function getMainTitle() {
        return $this->mainTitle;
    }

    public function getLibFile() {
        return $this->libFile;
    }

    public function getPublicFile() {
        return $this->publicFile;
    }

    public function getAdminFile() {
        return $this->adminFile;
    }
    
    public function getPublicCssFile() {
        return $this->publicCssFile;
    }

    public function getAdminCssFile() {
        return $this->adminCssFile;
    }

    public function getPublicJsFile() {
        return $this->publicJsFile;
    }

    public function getAdminJsFile() {
        return $this->adminJsFile;
    }

    public function getDataPath() {
        if ($this->dataPath === false && is_dir(DATA_PLUGIN . $this->name)) {
            $this->dataPath = DATA_PLUGIN . $this->name . '/';
        }
        return $this->dataPath;
    }

    public function setConfig(array $config) {
        $this->config = $config;
        $this->dataPath = DATA_PLUGIN . $this->name . '/';
    }

    public function getParamTemplate() {
        return $this->paramTemplate;
    }

    public function getHelpTemplate() {
        return $this->helpTemplate;
    }

    public function getIsValid() {
        return $this->isValid;
    }

    public function getNavigation() {
        return $this->navigation;
    }

    public function getIsDefaultAdminPlugin() {
        return $this->isDefaultAdminPlugin;
    }

    public function getPublicUrl() {
        return $this->publicUrl;
    }

    public function getPath() {
        return PLUGINS . $this->name . DS;
    }

    ## Permet de modifier une valeur de configuration

    public function setConfigVal($k, $v) {
        $this->config[$k] = $v;
        if ($k == 'activate' && $v < 1 && $this->isRequired())
            $this->isValid = false;
    }

    ## Permet de forcer la meta title

    public function setTitleTag($val) {
        $this->titleTag = trim($val ?? '');
    }

    ## Permet de forcer la meta description

    public function setMetaDescriptionTag($val) {
        $this->metaDescriptionTag = trim($val ?? '');
    }

    ## Permet de forcer le titre de page

    public function setMainTitle($val) {
        $this->mainTitle = trim($val ?? '');
    }

    ## Ajoute un item dans la navigation

    public function addToNavigation($label, $target, $targetAttribut = '_self', $id = 0, $parent = 0, $cssClass = '') {
        $this->navigation[] = array('label' => $label, 'target' => $target, 'targetAttribut' => $targetAttribut, 'id' => $id, 'parent' => $parent, 'cssClass' => $cssClass);
    }

    ## Supprime un item de la navigation

    public function removeToNavigation($k) {
        unset($this->navigation[$k]);
    }

    ## Initialise la navigation

    public function initNavigation() {
        $this->navigation = [];
    }

    ## Détermine si le plugin est installé

    public function isInstalled() {
        if (!file_exists(DATA_PLUGIN . $this->name . '/config.json')) {
            return false;
        }
        if (empty($this->config)) {
            $saved = \Utils\Util::readJsonFile(DATA_PLUGIN . $this->name . '/config.json');
            if (is_array($saved) && !empty($saved)) {
                $this->config = $saved;
                $this->dataPath = DATA_PLUGIN . $this->name . '/';
                return true;
            }
            return false;
        }
        return true;
    }

    ## Détermine si le plugin est protégé, ce qui empèche de le désactiver

    public function isRequired() {
        if (isset($this->config['protected']) && $this->config['protected'] == 1)
            return true;
        if ($this->isDefaultPlugin)
            return true;
        return false;
    }
    
    public function loadLangFile() {
        Lang::loadLanguageFile(PLUGINS . $this->name . '/langs/');
    }
    
    public function loadRoutes() {
        if (is_file(PLUGINS . $this->name . '/param/routes.php')) {
            require_once PLUGINS . $this->name . '/param/routes.php';
        }
    }

    /**
     * Get public routes defined in param/nav.json
     * Fallback to auto-discovery if nav.json is missing or empty
     * @return array
     */
    public function getPublicRoutes(): array
    {
        $file = PLUGINS . $this->name . '/param/nav.json';
        if (is_file($file)) {
            $data = Util::readJsonFile($file, true);
            if (!empty($data) && is_array($data)) {
                return $data;
            }
        }
        return $this->discoverPublicRoutes();
    }

    /**
     * Automatically discover public routes from param/routes.php
     * 
     * @return array
     */
    public function discoverPublicRoutes(): array
    {
        $file = PLUGINS . $this->name . '/param/routes.php';
        if (!is_file($file)) {
            return [];
        }

        $content = file_get_contents($file);
        // Regex to capture Group 1: method, Group 2: url, Group 3: target, Group 4: name
        $regex = '/\$router->map\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i';
        
        $routes = [];
        if (preg_match_all($regex, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $method = $match[1];
                $url = $match[2];
                $target = $match[3];
                $routeName = $match[4];

                // Ignore POST-only routes (usually not useful for a navigation link)
                if (strpos(strtoupper($method), 'POST') !== false && strpos(strtoupper($method), 'GET') === false) {
                    continue;
                }

                // Ignore admin routes based on name OR url
                if (strpos($routeName, 'admin') === 0 || strpos($url, '/admin') === 0) {
                    continue;
                }
                
                $routes[] = [
                    'route' => $routeName,
                    'label' => $routeName . " (" . $target . ")",
                    'description' => 'Discovered via ' . $url
                ];
            }
        }
        
        return $routes;
    }
    
    public function loadControllers() {
        foreach (glob(PLUGINS . $this->name . '/controllers/' . "*.php") as $file) {
            include_once $file;
        }
        foreach (glob(PLUGINS . $this->name . '/src/Controllers/' . "*.php") as $file) {
            include_once $file;
        }
    }

	/**
     * Return if this plugin is callbale in public mode
	 * @return bool
	 */
	public function getIsCallableOnPublic(): bool {
		return $this->isCallableOnPublic;
	}

	/**
     * Get a callable array from a plugin
     * This callable is the plugin's homepage
	 * @return array
	 */
	public function getCallablePublic(): array {
		return $this->callablePublic;
	}

    /**
     * Return if this plugin is callbale in admin mode
	 * @return bool
	 */
	public function getIsCallableOnAdmin(): bool {
		return $this->isCallableOnAdmin;
	}

	/**
     * Get a callable array from a plugin
     * This callable is the plugin's admin homepage
	 * @return array
	 */
	public function getCallableAdmin(): array {
		return $this->callableAdmin;
	}

	/**
	 * Invalidate plugin cache
	 * 
	 * @return void
	 */
	public function invalidateCache(): void
	{
		$cache = new Cache();
		$cache->deleteByTag('plugin_' . $this->name);
	}
}
