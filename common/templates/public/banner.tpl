{% if CORE.getConfigVal("showBanner") != false %}
<section id="banner" class="evo-banner">
    <div class="evo-banner-inner">
        <div id="siteDesc" class="evo-site-desc">
            {% if CORE.getConfigVal("siteLogo") != "" and CORE.getConfigVal("siteLogoPlacement") == "header" %}
                <img class="site-logo site-logo-banner" src="{{SHOW.siteLogoUrl}}" alt="{{SHOW.siteName}}" />
            {% endif %}
            {% if not CORE.getConfigVal("hideBannerTitle") %}
                <span class="evo-banner-kicker">{{SHOW.siteName}}</span>
            {% endif %}
            <div class="evo-banner-tagline">{{SHOW.siteDesc}}</div>
        </div>
        {% HOOK.banner %}
    </div>
</section>
{% endif %}

