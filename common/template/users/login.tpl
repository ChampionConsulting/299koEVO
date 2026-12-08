{% INCLUDE COMMON ~ "template/users/auth-assets.tpl" %}
<section class="user-auth-form auth-card">
    <form method="post" action="{{loginLink}}" autocomplete="off" id="login-form">
        <input type="hidden" name="_csrf" value="{{_csrfToken}}" class="csrf-hidden">
        <input type="text" name="_hp_website" value="" class="hp-field" aria-hidden="true" tabindex="-1" autocomplete="off" style="display:none; position:absolute; left:-9999px; visibility:hidden; pointer-events:none;" rel="nofollow">
        
        <p class="field">
            <label for="adminEmail">Adresse email ou pseudo</label>
            <input type="text" id="adminEmail" name="adminEmail" required autocomplete="username" placeholder="ex: mon_pseudo ou email@exemple.com">
            <span class="field-validation" id="email-validation"></span>
        </p>
        <p class="field">
            <label for="adminPwd">{{Lang.password}}</label>
            <div class="password-input-wrapper">
                <input type="password" id="adminPwd" name="adminPwd" required autocomplete="current-password">
                <button type="button" class="toggle-password" aria-label="Afficher/Masquer le mot de passe" title="Afficher/Masquer le mot de passe">
                    <i class="fa-solid fa-eye" id="toggle-password-icon"></i>
                </button>
            </div>
            <span class="field-validation" id="password-validation"></span>
        </p>
        <p class="field checkbox">
            <input type="checkbox" name="remember" id="remember"/>
            <label for="remember">{{Lang.users.remember}}</label>
        </p>
        {% if antispam %}
            <div class="field antispam-wrapper">
                {{antispamField|raw}}
            </div>
        {% endif %}
        <p class="actions">
            <button type="submit" class="button success">{{Lang.validate}}</button>
            <a class="button alert" href="{{CORE.getConfigVal("siteUrl") }}">{{ Lang.quit}}</a>
        </p>
        <p class="links">
            <a href="{{lostLink}}">{{Lang.lost-password}}</a>
            {% if registrationEnabled %}
                <span class="auth-sep">|</span>
                <a href="{{ ROUTER.generate('register') }}">Pas encore de compte ?</a>
            {% endif %}
        </p>
    </form>
</section>


