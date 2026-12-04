<div id="footer_content" class="evo-footer-inner">
    {{SHOW.richFooter}}
    <div class="evo-footer-row">
        <p class="evo-footer-meta">
            <span>{{SHOW.siteName}}</span>
            <span class="evo-sep" aria-hidden="true">·</span>
            <a target="_blank" rel="noopener" href="https://299ko.flexcb.fr">{{Lang.site-just-using( )}}</a>
            <span class="evo-sep" aria-hidden="true">·</span>
            <span>{{Lang.site-theme}} {{SHOW.theme}}</span>
            {% HOOK.endFooter %}
        </p>
        <div class="evo-footer-extras">
            {% HOOK.footer %}
            <nav class="footer-nav" aria-label="Navigation pied de page">
                {{SHOW.footerNavigation}}
            </nav>
        </div>
    </div>
</div>
