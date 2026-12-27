<div class="adm-dash-wrap">
    <!-- Hero Header Dynamique -->
    <section class="adm-dash-hero">
        <div class="adm-dash-hero-content">
            <span class="adm-dash-kicker"><i class="fa-solid fa-circle-check"></i> Control center• {{siteName|default('Déclic')}}</span>
            <h1 class="adm-dash-title">{{greeting}}, {{adminName}} !</h1>
            <p class="adm-dash-sub">{{formattedDate}} • Site overview and administration shortcuts.</p>
        </div>
        <div class="adm-dash-hero-actions">
            <a href="{{siteUrl}}" target="_blank" class="adm-btn-site-preview" title="Open the public site in a new tab">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <span>Voir le site</span>
            </a>
            <div class="adm-dash-quick">
                {% for ql in quickLinks %}
                    <a href="{{ql.url}}" class="adm-quick-btn">
                        <i class="{{ql.icon}}"></i>
                        <span>{{ql.label}}</span>
                    </a>
                {% endfor %}
            </div>
        </div>
    </section>

    <!-- Bannière Inscriptions en attente -->
    {% if stats.pendingRegistrationsCount > 0 %}
    <div class="adm-alert-banner adm-alert-warning" style="margin-bottom:24px; padding:16px 20px; border-radius:12px; background:rgba(239,68,68,0.08); border:1.5px solid #ef4444; display:flex; align-items:center; justify-content:space-between; gap:16px;">
        <div style="display:flex; align-items:center; gap:14px;">
            <div style="width:42px; height:42px; border-radius:10px; background:#ef4444; color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0;">
                <i class="fa-solid fa-user-clock"></i>
            </div>
            <div>
                <strong style="color:var(--text-color, #1e293b); font-size:1.05rem; display:block;">{{stats.pendingRegistrationsCount}} registration(s) awaiting approval</strong>
                <span style="font-size:0.875rem; color:var(--text-muted, #64748b);">New users have registered and are awaiting your validation to access their accounts.</span>
            </div>
        </div>
        <a href="/admin/users" class="adm-btn adm-btn-sm" style="background:#ef4444; color:#fff; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:700; white-space:nowrap; display:inline-flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-user-check"></i> Process requests ({{stats.pendingRegistrationsCount}})
        </a>
    </div>
    {% endif %}

    <!-- Grille de KPIs Temps Réel -->
    <div class="adm-kpi-grid">
        <a href="/admin/page" class="adm-kpi-card">
            <div class="kpi-icon kpi-blue"><i class="fa-regular fa-file-lines"></i></div>
            <div class="kpi-body">
                <span class="kpi-label">Pages</span>
                <strong class="kpi-val">{{stats.publishedPages|default(0)}}</strong>
                <span class="kpi-sub">{{stats.draftPages|default(0)}} (drafts)</span>
            </div>
        </a>

        <a href="/admin/lightstats" class="adm-kpi-card">
            <div class="kpi-icon kpi-green"><i class="fa-solid fa-chart-line"></i></div>
            <div class="kpi-body">
                <span class="kpi-label">Visitors Today</span>
                <strong class="kpi-val">{{trafficStats.todayVisits|default(0)}}</strong>
                <span class="kpi-sub">{{trafficStats.todayPageviews|default(0)}} page view(s)</span>
            </div>
        </a>

        <a href="/admin/users" class="adm-kpi-card{% if stats.pendingRegistrationsCount > 0 %} is-alert{% endif %}">
            <div class="kpi-icon kpi-indigo"><i class="fa-solid fa-users"></i></div>
            <div class="kpi-body">
                <span class="kpi-label">Users</span>
                <strong class="kpi-val">{{stats.usersCount|default(0)}}</strong>
                {% if stats.pendingRegistrationsCount > 0 %}
                    <span class="kpi-sub text-danger font-weight-bold" style="color:#ef4444; font-weight:700;">
                        <i class="fa-solid fa-clock"></i> {{stats.pendingRegistrationsCount}} on hold!
                    </span>
                {% else %}
                    <span class="kpi-sub">Registered accounts</span>
                {% endif %}
            </div>
        </a>

        <a href="/admin/pluginsmanager" class="adm-kpi-card">
            <div class="kpi-icon kpi-purple"><i class="fa-solid fa-puzzle-piece"></i></div>
            <div class="kpi-body">
                <span class="kpi-label">Plugins and Extensions</span>
                <strong class="kpi-val">{{stats.activePlugins|default(0)}} / {{stats.totalPlugins|default(0)}}</strong>
                <span class="kpi-sub">Installed modules</span>
            </div>
        </a>

        {% for card in pluginCards %}
        <a href="{{card.url}}" class="adm-kpi-card">
            <div class="kpi-icon kpi-{{card.accent|default('blue')}}"><i class="{{card.icon}}"></i></div>
            <div class="kpi-body">
                <span class="kpi-label">{{card.title}}</span>
                <strong class="kpi-val">{{card.value}}</strong>
                <span class="kpi-sub">{{card.sub}}</span>
            </div>
        </a>
        {% endfor %}
    </div>

    <!-- Disposition Double Colonne Activités & Santé Système -->
    <div class="adm-dash-columns">
        <!-- Colonne Principale (Gauche) : Activités Récentes -->
        <div class="adm-dash-main-col">
            <!-- Dernières Pages -->
            <div class="adm-card-panel">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-regular fa-file-lines"></i>
                        <h3>Recently edited pages</h3>
                    </div>
                    <a href="/admin/page" class="adm-card-header-link">See all pages →</a>
                </div>
                <div class="adm-card-body">
                    {% if recentPages %}
                    <table class="adm-table-simple">
                        <thead>
                            <tr>   
							<th>Page title</th> 
							<th>Status</th>      
							<th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {% for p in recentPages %}
                            <tr>
                                <td>
                                    <div class="adm-page-name-cell">
                                        <i class="fa-regular fa-file-code"></i>
                                        <span class="adm-page-title">{{p.name}}</span>
                                        {% if p.isHome %}
                                            <span class="adm-badge adm-badge-gold"><i class="fa-solid fa-house"></i> Home page</span>
                                        {% endif %}
                                    </div>
                                </td>
                                <td>
                                    {% if p.isHidden %}
                                        <span class="adm-badge adm-badge-muted">Draft</span>
                                    {% else %}
                                        <span class="adm-badge adm-badge-green">Published</span>
                                    {% endif %}
                                </td>
                                <td style="text-align:right;">
                                    <a href="/admin/page/edit/{{p.id}}" class="adm-table-btn" title="Edit this page">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                </td>
                            </tr>
                            {% endfor %}
                        </tbody>
                    </table>
                    {% else %}
                    <p class="adm-empty-state">No CMS page found.</p>
                    {% endif %}
                </div>
            </div>

            <!-- Derniers Messages Contact (si présents) -->
            {% if recentMessages %}
            <div class="adm-card-panel">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-regular fa-envelope"></i>
                        <h3>Latest messages received </h3>
                    </div>
                    <a href="/admin/contact" class="adm-card-header-link">Full messaging system →</a>
                </div>
                <div class="adm-card-body">
                    <div class="adm-msg-list">
                        {% for msg in recentMessages %}
                        <a href="/admin/contact" class="adm-msg-item">
                            <div class="adm-msg-avatar">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div class="adm-msg-details">
                                <div class="adm-msg-head">
                                    <strong class="adm-msg-sender">{{msg.name}}</strong>
                                    <span class="adm-msg-date">{{msg.date}}</span>
                                </div>
                                <div class="adm-msg-subject">{{msg.subject}}</div>
                            </div>
                        </a>
                        {% endfor %}
                    </div>
                </div>
            </div>
            {% endif %}

            <!-- Derniers Utilisateurs Inscrits -->
            {% if recentUsers %}
            <div class="adm-card-panel">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-solid fa-user-plus"></i>
                        <h3>Latest registered users</h3>
                    </div>
                    <a href="/admin/users" class="adm-card-header-link">Manage accounts →</a>
                </div>
                <div class="adm-card-body">
                    <div class="adm-users-grid">
                        {% for u in recentUsers %}
                        <div class="adm-user-mini-card">
                            <div class="adm-user-avatar">
                                <i class="fa-solid fa-circle-user"></i>
                            </div>
                            <div class="adm-user-info">
                                <strong>{{u.username}}</strong>
                                <span>{{u.email}}</span>
                                <small class="adm-badge {% if u.role == 'Administrator' %}adm-badge-gold{% else %}adm-badge-indigo{% endif %}">{{u.role}}</small>
                            </div>
                        </div>
                        {% endfor %}
                    </div>
                </div>
            </div>
            {% endif %}
        </div>

        <!-- Colonne Latérale (Droite) : Météo, Système & Raccourcis -->
        <div class="adm-dash-side-col">
            <!-- Widget Météo Temps Réel (si disponible) -->
            {% if weatherInfo %}
            <div class="adm-card-panel adm-weather-card">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-solid fa-cloud-sun"></i>
                        <h3>Live Local Weather</h3>
                    </div>
                    <span class="adm-weather-city">{{weatherInfo.city}}</span>
                </div>
                <div class="adm-weather-body">
                    <div class="adm-weather-main">
                        <span class="adm-weather-temp">{{weatherInfo.temp}}°C</span>
                        <div class="adm-weather-meta">
                            <span><i class="fa-solid fa-droplet"></i> {{weatherInfo.humidity}}% humidity</span>
                            <span><i class="fa-solid fa-wind"></i> {{weatherInfo.wind}} wind speed in km/h</span>
                        </div>
                    </div>
                </div>
            </div>
            {% endif %}

            <!-- Carte Santé & Sécurité Système -->
            <div class="adm-card-panel">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-solid fa-shield-halved"></i>
                        <h3>System Health</h3>
                    </div>
                </div>
                <div class="adm-card-body">
                    <ul class="adm-health-list">
                        <li class="adm-health-item">
                            <span class="adm-health-label"><i class="fa-solid fa-lock" style="color:var(--evo-success);"></i> SSL / HTTPS Security</span>
                            {% if systemHealth.https %}
                                <span class="adm-badge adm-badge-green"><i class="fa-solid fa-check"></i> Active</span>
                            {% else %}
                                <span class="adm-badge adm-badge-muted">Local / HTTP</span>
                            {% endif %}
                        </li>
                        <li class="adm-health-item">
                            <span class="adm-health-label"><i class="fa-solid fa-database"></i> Storage Engine</span>
                            <strong>{{storageDriver}}</strong>
                        </li>
                        <li class="adm-health-item">
                            <span class="adm-health-label"><i class="fa-solid fa-palette"></i> Active Theme</span>
                            <strong>{{systemHealth.activeTheme}}</strong>
                        </li>
                        <li class="adm-health-item">
                            <span class="adm-health-label"><i class="fa-solid fa-hard-drive"></i> System Cache</span>
                            <strong>{{systemHealth.cacheSizeMb}} Mo</strong>
                        </li>
                        <li class="adm-health-item">
                            <span class="adm-health-label"><i class="fa-solid fa-user-check"></i> Public registrations</span>
                            {% if systemHealth.registration %}
                                <span class="adm-badge adm-badge-green">Open</span>
                            {% else %}
                                <span class="adm-badge adm-badge-muted">Closed</span>
                            {% endif %}
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Raccourcis d'Administration Utiles -->
            <div class="adm-card-panel">
                <div class="adm-card-header">
                    <div class="adm-card-header-title">
                        <i class="fa-solid fa-bolt"></i>
                        <h3>Quick Actions</h3>
                    </div>
                </div>
                <div class="adm-card-body adm-side-actions">
                    <a href="/admin/page/new" class="adm-action-row">
                        <i class="fa-solid fa-file-circle-plus"></i>
                        <div>
                            <strong>Create a page</strong>
                            <small>Write and publish new content</small>
                        </div>
                    </a>
                    <a href="/admin/menus" class="adm-action-row">
                        <i class="fa-solid fa-bars-staggered"></i>
                        <div>
                            <strong>Organize menus</strong>
                            <small>Customize the site structuree</small>
                        </div>
                    </a>
                    <a href="/admin/filemanager" class="adm-action-row">
                        <i class="fa-solid fa-images"></i>
                        <div>
                            <strong>Media Library</strong>
                            <small>Manage photos, logos, and documents</small>
                        </div>
                    </a>
                    <a href="/admin/configmanager" class="adm-action-row">
                        <i class="fa-solid fa-sliders"></i>
                        <div>
                            <strong>General settings</strong>
                            <small>SEO, title, logo, and maintenance</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {% if extraWidgets %}
    <div class="adm-dash-widgets">
        {% for w in extraWidgets %}
            <div class="adm-dash-widget-box">{{w}}</div>
        {% endfor %}
    </div>
    {% endif %}

    <!-- Barre Inférieure d'Empreinte Système -->
    <div class="adm-dash-meta-bar">
        <span><i class="fa-solid fa-code-branch"></i> 299koEVO v{{cmsVersion}}</span>
        <span><i class="fa-brands fa-php"></i> PHP {{phpVersion}}</span>
        <span><i class="fa-solid fa-server"></i> {{storageDriver}}</span>
        <span><i class="fa-solid fa-shield"></i> Modular & Layered CSS Architecture</span>
    </div>
</div>
