<!DOCTYPE html>
<html lang="{{lang.getLocale}}" data-default-theme="{{CORE.getConfigVal("default_theme_mode")|default("auto")}}" {{SHOW.htmlThemeAttrs}}>
    <head>
        {# Dark Mode sans flash (Anti-FOUC) exécuté immédiatement avant le rendu du CSS #}
        <script>
        !function(){
            try {
                var def = document.documentElement.getAttribute("data-default-theme") || "auto";
                var m = document.cookie.match(/(?:^|; )theme=([^;]*)/);
                var t = (m ? m[1] : null) || localStorage.getItem("theme_preference") || localStorage.getItem("user-theme");
                if (!t || t === "auto") {
                    t = def;
                }
                var d = "dark" === t || (("auto" === t || !t) && window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches);
                if (d) {
                    document.documentElement.setAttribute("data-theme", "dark");
                    document.documentElement.classList.add("theme-dark");
                    document.documentElement.classList.remove("theme-light");
                } else {
                    document.documentElement.setAttribute("data-theme", "light");
                    document.documentElement.classList.add("theme-light");
                    document.documentElement.classList.remove("theme-dark");
                }
            } catch(e) {}
        }();
        </script>

        {% HOOK.frontHead %}
        {% HOOK.publicHead %}

        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
        <title>{{SHOW.titleTag}}</title>
        <meta name="description" content="{{SHOW.metaDescriptionTag}}"/>
        <link rel="icon" href="{{SHOW.themeIcon}}"/>
        <base href="{{SHOW.siteUrl}}/">

        {# Feuilles de styles ordonnées par spécificité en couches CSS @layer #}
        {{SHOW.linkTags}}

        {# Scripts d'en-tête déclarés par le Core et les extensions #}
        {{SHOW.scriptTags}}

        {# Métadonnées SEO universelles (OpenGraph, Twitter Cards, Schema.org, Canonique) #}
        {{SHOW.showMetas}}

        {% HOOK.endFrontHead("") %}
        {% HOOK.endHead %}
    </head>
    <body class="evo-core-layout theme-{{CORE.getConfigVal("theme")|lower}} {{THEME_BODY_CLASS}} {{SHOW.bodyThemeClass}} {% if CORE.getPluginToCall %}plugin-{{ CORE.getPluginToCall|lower }} plugin-{{ CORE.getPluginToCall }} page-{{ CORE.getPluginToCall|lower }}{% endif %} {% if IS_LOGGED and USER.attributes.theme_preference == 'dark' %}theme-dark{% elseif IS_LOGGED and USER.attributes.theme_preference == 'light' %}theme-light{% endif %}" data-theme-save-url="{% HOOK.user:theme-save-url('') %}">
        {% HOOK.startBody %}
        {% HOOK.startFrontBody %}

        <div id="container" class="evo-app-shell theme-{{CORE.getConfigVal("theme")|lower}}-shell {{THEME_CONTAINER_CLASS}}">
            {% if THEME_DECORATION %}
                {{THEME_DECORATION}}
            {% endif %}

            {% if THEME_WINDOW_WRAPPER %}
                <div class="os-workspace">
                    <div class="os-window" id="main_window">
                        {{THEME_TITLEBAR}}
            {% endif %}

            {% HOOK.topBanner %}

            <header id="header" class="evo-header theme-{{CORE.getConfigVal("theme")|lower}}-header {{THEME_HEADER_CLASS}}">
                {% HOOK.beforeHeader %}
                {{THEME_HEADER}}
                {% HOOK.afterHeader %}
            </header>

            <div id="alert-msg" class="evo-alerts">
                {{SHOW.displayMsg}}
            </div>

            {{THEME_BANNER}}

            <main id="body" class="evo-main theme-{{CORE.getConfigVal("theme")|lower}}-main {{THEME_MAIN_CLASS}}" role="main">
                {% HOOK.beforeContent %}

                {% IF CORE.getConfigVal(hideTitles) == 0 and not HIDE_PAGE_TITLE %}
                    <header id="pageTitle" class="evo-page-header theme-{{CORE.getConfigVal("theme")|lower}}-page-header">
                        {% if PAGE_TITLE %}
                            <h1>{{PAGE_TITLE}}</h1>
                        {% else %}
                            {{SHOW.mainTitle}}
                        {% endif %}
                    </header>
                {% ENDIF %}

                <div id="body-page" class="evo-page-grid theme-{{CORE.getConfigVal("theme")|lower}}-grid {{THEME_GRID_CLASS}}">
                    <article id="content" class="evo-content theme-{{CORE.getConfigVal("theme")|lower}}-content {{THEME_CONTENT_CLASS}} {{SHOW.pluginId}}">
                        {{CONTENT}}
                    </article>
                    {{show.displayPublicSidebar()}}
                </div>

                {% HOOK.afterContent %}
            </main>

            {% if THEME_WINDOW_WRAPPER %}
                    </div>
                </div>
            {% endif %}

            <footer id="footer" class="evo-footer theme-{{CORE.getConfigVal("theme")|lower}}-footer {{THEME_FOOTER_CLASS}}">
                {% HOOK.beforeFooter %}
                {{THEME_FOOTER}}
                {% HOOK.afterFooter %}
            </footer>
        </div>

        {% HOOK.endFrontBody %}
        {% HOOK.endBody %}

        {# Script universel du basculeur de mode sombre #}
        {% if CORE.getConfigVal("enable_theme_toggle") %}
            <script src="{{Util.urlBuild("common/js/theme-toggle.js")}}" defer></script>
        {% endif %}

        {# Librairie interactive HTMX #}
        <script src="https://unpkg.com/htmx.org@1.9.10" defer></script>
    </body>
</html>

