<nav id="header_content" class="header-container evo-nav" aria-label="Navigation principale">
    <div class="header-brand evo-header-brand">
        <a href="{{SHOW.siteUrl}}" class="brand-logo">
            {% if CORE.getConfigVal("siteLogo") != "" and CORE.getConfigVal("siteLogoPlacement") == "siteName" %}
                <img class="site-logo site-logo-inline" src="{{SHOW.siteLogoUrl}}" alt="{{SHOW.siteName}}" />
            {% endif %}
            <span id="siteName" class="brand-title">{{SHOW.siteName}}</span>
        </a>
    </div>

    <div class="nav-wrapper evo-nav-wrapper">
        <input type="checkbox" id="nav_toggle" class="nav-toggle" aria-hidden="true" />
        <div class="header-links evo-header-links">
            <ul id="navigation" class="evo-navigation">
                {{SHOW.mainNavigation('<li><a class="[cssClass]" href="[target]" target="[targetAttribut]">[icon] [label]</a>[childrens]</li>')}}
                {% HOOK.endMainNavigation("") %}
                <li class="nav-search-item">{% HOOK.299search:navbar %}</li>
                {% if REGISTRATION_ENABLED and IS_LOGGED == false %}
                    <li class="nav-auth-links">
                        <a class="register-link" href="{% HOOK.user:register-url('') %}">{{Lang.core-register}}</a>
                        <a class="login-link" href="{% HOOK.user:login-url('') %}">{{Lang.core-connection}}</a>
                    </li>
                {% endif %}
                {% if IS_LOGGED %}
                    {{SHOW.userAvatarMenu}}
                {% endif %}
            </ul>
        </div>

        <div class="header-utilities evo-header-utilities">
            {% HOOK.meteoWidgetHeader %}
            {{SHOW.themeToggle}}
            <label for="nav_toggle" id="mobile_menu" aria-label="{{Lang.site-menu-label}}">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </label>
        </div>
    </div>
</nav>
