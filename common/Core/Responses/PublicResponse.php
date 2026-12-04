<?php

namespace Core\Responses;

use Core\Responses\Response;
use Core\Theme;
use Template\Template;
use Core\Core;

/**
 * @copyright (C) 2024, 299Ko
 * @license https://www.gnu.org/licenses/gpl-3.0.en.html GPLv3
 * @author Maxence Cauderlier <mx.koder@gmail.com>
 * 
 * @package 299Ko https://github.com/299Ko/299ko
 */
defined('ROOT') OR exit('Access denied!');

class PublicResponse extends Response {

    /**
     * Current theme
     * @var Theme
     */
    protected Theme $theme;

    /**
     * Layout
     * @var Template
     */
    protected Template $layout;

    protected ?string $title = null;

    protected bool $hidePageTitle = false;

    public function __construct() {
        parent::__construct();
        $this->theme = new Theme(Core::getInstance()->getConfigVal('theme'));
        $this->layout = new Template($this->theme->getLayout());
    }

    /**
     * Create a new Template, from plugin or core module
     * Eg : if plugin is 'blog' & asked template is 'read', look for 'THEMES/theme/template/blog.read.tpl'
     * else create tpl with PLUGINS/blog/template/read.tpl or COMMON/template/{pluginName}/{templateName}.tpl for core modules
     * @param string $pluginName
     * @param string $templateName
     * @return Template
     */
    public function createPluginTemplate(string $pluginName, string $templateName): Template {
        // 1. Try Theme override first
        $themeFile = $this->theme->getPluginTemplatePath($pluginName, $templateName) ?? '';
        if (file_exists($themeFile)) {
            return new Template($themeFile);
        }

        // 2. Try Plugin internal directory
        $pluginFile = PLUGINS . $pluginName . DS . 'template' . DS . $templateName . '.tpl';
        if (file_exists($pluginFile)) {
            return new Template($pluginFile);
        }

        // 3. Try Core common directory
        $commonFile = COMMON . 'template' . DS . $pluginName . DS . $templateName . '.tpl';
        if (file_exists($commonFile)) {
            return new Template($commonFile);
        }

        throw new \RuntimeException("Public template not found: $pluginName/$templateName (searched in theme, plugin, common)");
    }

    /**
     * Create a new Template, from core
     * Eg : if asked template is '404', look for 'THEMES/theme/template/core.404.tpl'
     * If the template exist in the current theme, use it, else use the one from common/template
     * @param string $templateName
     * @return Template
     */
    public function createCoreTemplate(string $templateName):Template {
        $themeFile = $this->theme->getCoreTemplatePath($templateName) ?? '';
        if (file_exists($themeFile)) {
            $tpl = new Template($themeFile);
        } else {
            $tpl = new Template(COMMON . 'template/' . $templateName . '.tpl');
        }
        return $tpl;
    }

    /**
     * Return the response
     * @return string Content of all template
     */
    public function output():string
    {
        // Ensure proper UTF-8 encoding
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        
        $content = '';
        foreach ($this->templates as $tpl) {
            $content .= $tpl->output();
        }
        $this->layout->set('CONTENT', Core::getInstance()->callHook('publicContent', $content));
        $this->layout->set('PAGE_TITLE' , $this->title ?? '');
        // Also set mainTitle and titleTag in Core to avoid 404 title
        if ($this->title !== null && $this->title !== '') {
            $core = Core::getInstance();
            $core->setMainTitle($this->title);
            // Strip HTML tags from title for browser tab (removes FontAwesome icons)
            $cleanTitle = strip_tags($this->title);
            $core->setTitleTag($cleanTitle);
        }
        // Hide page title for auth pages (login, register, profile), HomeBuilder, or unified Core Plugin Hero
        if (!empty($this->hidePageTitle) || str_contains($content, 'evo-plugin-hero') || str_contains($content, 'homebuilder-sections-stack')) {
            $this->layout->set('HIDE_PAGE_TITLE', true);
        }
        $this->layout->set('CSRF_TOKEN', \Core\Security\Csrf::token());

        // Si le thème adhère au contrat du Core Layout universel, injecter le header et le footer contractuels
        if ($this->theme->usesCoreLayout()) {
            $this->layout->set('THEME_BODY_CLASS', $this->theme->getBodyClass());
            $this->layout->set('THEME.bodyClass', $this->theme->getBodyClass());
            $this->layout->set('THEME_CONTAINER_CLASS', $this->theme->getContainerClass());
            $this->layout->set('THEME.containerClass', $this->theme->getContainerClass());
            $this->layout->set('THEME_HEADER_CLASS', $this->theme->getHeaderClass());
            $this->layout->set('THEME.headerClass', $this->theme->getHeaderClass());
            $this->layout->set('THEME_MAIN_CLASS', $this->theme->getMainClass());
            $this->layout->set('THEME.mainClass', $this->theme->getMainClass());
            $this->layout->set('THEME_GRID_CLASS', $this->theme->getGridClass());
            $this->layout->set('THEME.gridClass', $this->theme->getGridClass());
            $this->layout->set('THEME_CONTENT_CLASS', $this->theme->getContentClass());
            $this->layout->set('THEME.contentClass', $this->theme->getContentClass());
            $this->layout->set('THEME_FOOTER_CLASS', $this->theme->getFooterClass());
            $this->layout->set('THEME.footerClass', $this->theme->getFooterClass());
            $this->layout->set('THEME_WINDOW_WRAPPER', $this->theme->hasWindowWrapper());
            $this->layout->set('THEME.windowWrapper', $this->theme->hasWindowWrapper());
            $this->layout->set('THEME_DECORATION', $this->theme->getThemeDecoration());
            $this->layout->set('THEME.decoration', $this->theme->getThemeDecoration());
            $this->layout->set('THEME_TITLEBAR', $this->theme->getThemeTitlebar());
            $this->layout->set('THEME.titlebar', $this->theme->getThemeTitlebar());

            $headerFile = $this->theme->getHeaderTemplate() ?? (COMMON . 'templates/public/header.tpl');
            if (file_exists($headerFile)) {
                $headerTpl = new Template($headerFile);
                $headerHtml = $headerTpl->output();
            } else {
                $headerHtml = '';
            }
            $this->layout->set('THEME_HEADER', $headerHtml);
            $this->layout->set('THEME.header', $headerHtml);

            $bannerFile = $this->theme->getBannerTemplate() ?? (COMMON . 'templates/public/banner.tpl');
            if (file_exists($bannerFile)) {
                $bannerTpl = new Template($bannerFile);
                $bannerHtml = $bannerTpl->output();
            } else {
                $bannerHtml = '';
            }
            $this->layout->set('THEME_BANNER', $bannerHtml);
            $this->layout->set('THEME.banner', $bannerHtml);

            $footerFile = $this->theme->getFooterTemplate() ?? (COMMON . 'templates/public/footer.tpl');
            if (file_exists($footerFile)) {
                $footerTpl = new Template($footerFile);
                $footerHtml = $footerTpl->output();
            } else {
                $footerHtml = '';
            }
            $this->layout->set('THEME_FOOTER', $footerHtml);
            $this->layout->set('THEME.footer', $footerHtml);
        }

        return $this->layout->output();
    }

    /**
     * Set the title of the public page
     * @param string $title
     */
    public function setTitle(string $title): void
    {
        $this->title = $title;
        $core = Core::getInstance();
        $core->setTitleTag($title);
        $core->setMainTitle($title);
    }

    /**
     * Set meta description
     * @param string $description
     */
    public function setMetaDescription(string $description): void
    {
        $core = Core::getInstance();
        $core->setMetaDescription($description);
    }

    /**
     * Hide the page title for this response
     * @param bool $hide
     */
    public function hidePageTitle(bool $hide = true) {
        $this->hidePageTitle = $hide;
    }
}