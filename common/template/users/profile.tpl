    <div class="profile-tabs-nav" role="tablist">
        <button type="button" class="profile-tab-button active" role="tab" aria-selected="true" aria-controls="tab-profile" id="tab-button-profile" data-tab="profile">
<<<<<<< Updated upstream
            <i class="fa-solid fa-user"></i> <span>Profile</span>
        </button>
        {% IF hasStats %}
        <button type="button" class="profile-tab-button" role="tab" aria-selected="false" aria-controls="tab-contributions" id="tab-button-contributions" data-tab="contributions">
            <i class="fa-solid fa-chart-line"></i> <span>My contributions</span>
        </button>
        {% ENDIF %}
        <a href="{{ ROUTER.generate("profile-edit") }}" class="profile-tab-button" role="tab">
            <i class="fa-solid fa-edit"></i> <span>Edit</span>
        </a>
        <a href="{{ ROUTER.generate("profile-danger") }}" class="profile-tab-button profile-tab-danger" role="tab">
             <i class="fa-solid fa-exclamation-triangle"></i> <span>Danger zone</span>
=======
            <i class="fa-solid fa-user"></i> <span> {{Lang.profile-profile-tab-profile}} </span>
        </button>
        {% IF hasStats %}
        <button type="button" class="profile-tab-button" role="tab" aria-selected="false" aria-controls="tab-contributions" id="tab-button-contributions" data-tab="contributions">
            <i class="fa-solid fa-chart-line"></i> <span> {{Lang.profile-profile-tab-contributions}} </span>
        </button>
        {% ENDIF %}
        <a href="{{ ROUTER.generate("profile-edit") }}" class="profile-tab-button" role="tab">
            <i class="fa-solid fa-edit"></i> <span> {{Lang.profile-profile-tab-edit}} </span>
        </a>
        <a href="{{ ROUTER.generate("profile-danger") }}" class="profile-tab-button profile-tab-danger" role="tab">
             <i class="fa-solid fa-exclamation-triangle"></i> <span> {{Lang.profile-profile-tab-danger-zone}} </span>
>>>>>>> Stashed changes
        </a>
        {% HOOK.user:profile-tabs(user) %}
    </div>
    
    <section class="user-profile">
    <!-- Tab system -->

<<<<<<< Updated upstream
    <div class="profile-tabs"> 
            <!-- Onglet Profil -->
=======
            <!-- Profile picture -->
>>>>>>> Stashed changes
        <div class="profile-tab-content active" id="tab-profile" role="tabpanel" aria-labelledby="tab-button-profile">
            <div class="profile-header">
                <div class="profile-avatar-section">
                    {% if hasProfilePhoto %}
                    <img src="{{profilePhotoUrl}}" alt="Profile picture" class="profile-avatar-img">
                    {% else %}
                    <div class="profile-avatar-css" style="background-color: {{avatarData.color}};">
                        {{avatarData.initials}}
                    </div>
                    {% endif %}
                </div>
                <div class="profile-info">
                    <h1 class="profile-username">{{user.username}}</h1>
                    {% if user.custom_badge %}
                    <div class="profile-custom-badge-wrap">
                        <span class="profile-custom-badge">
                            <i class="fa-solid fa-award"></i> {{ user.custom_badge }}
                        </span>
                    </div>
                    {% endif %}
                    
                    <div class="profile-data-list">
                        <div class="profile-data-item">
<<<<<<< Updated upstream
                            <span class="data-label" title="Username"><i class="fa-solid fa-user"></i></span>
=======
                            <span class="data-label" title="username"><i class="fa-solid fa-user"></i></span>
>>>>>>> Stashed changes
                            <span class="data-value">{{user.username}}</span>
                        </div>
                        <div class="profile-data-item">
                            <span class="data-label" title="Email"><i class="fa-solid fa-envelope"></i></span>
                            <span class="data-value">
                                {{user.email}}
                                {% IF public_email %}
                                    <span class="badge success profile-badge">Public</span>
                                {% ELSE %}
<<<<<<< Updated upstream
                                    <span class="badge secondary profile-badge"><i class="fa-solid fa-eye-slash"></i> Private</span>
=======
                                    <span class="badge secondary profile-badge"><i class="fa-solid fa-eye-slash"></i>Private</span>
>>>>>>> Stashed changes
                                {% ENDIF %}
                            </span>
                        </div>
                        {% FOR field IN dynamicFields %}
                        {% IF field.value %}
                        <div class="profile-data-item">
                            <span class="data-label" title="{{field.label}}"><i class="{{field.icon}}"></i></span>
                            <span class="data-value">{{field.value}}</span>
                        </div>
                        {% ENDIF %}
                        {% ENDFOR %}
                    </div>
                </div>
            </div>

            <!-- Section Settings -->
            <div class="profile-settings-section">
                <h2 class="profile-settings-title"><i class="fa-solid fa-cog"></i> Settings</h2>
                
                <div class="settings-list">
                    
                    <!-- Confidentialité Email -->
                    <div class="setting-item">
                        <label class="toggle-switch">
                            <input type="checkbox" class="toggle-input" data-setting="public_email" {% IF public_email %}checked{% ENDIF %}>
                            <span class="toggle-slider"></span>
                        </label>
                        <div class="setting-info">
<<<<<<< Updated upstream
                            <span class="setting-label">Make my email public</span>
                            <span class="setting-description">
                                Allows other users to see your email address on your profile.
=======
                            <span class="setting-label"> {{Lang.profile-email-public}} </span>
                            <span class="setting-description">
                                {{Lang.profile-setting-public-email}} 
>>>>>>> Stashed changes
                            </span>
                        </div>
                    </div>

                    <!-- Theme Toggle (if enabled) -->
                    {% if CORE.getConfigVal("enable_theme_toggle") %}
                    <div class="setting-item">
                        <label class="toggle-switch">
                            <input type="checkbox" class="toggle-input" id="theme-toggle-btn">
                            <span class="toggle-slider"></span>
                        </label>
                        <div class="setting-info">
<<<<<<< Updated upstream
                            <span class="setting-label">Dark Mode</span>
                            <span class="setting-description">
                                Toggles the site's appearance between light mode and dark mode.
=======
                            <span class="setting-label">{{Lang.profile-setting-label}} </span>
                            <span class="setting-description">
                               {{Lang.profile-setting-description}}  
>>>>>>> Stashed changes
                            </span>
                        </div>
                    </div>
                    {% endif %}

                    <!-- Settings injected by plugins -->
                    {% HOOK.user:profile-settings(user) %}
                </div>
            </div>
        </div>

        <!-- Onglet Mes contributions -->
        <div class="profile-tab-content" id="tab-contributions" role="tabpanel" aria-labelledby="tab-button-contributions">
            <div class="profile-stats">
<<<<<<< Updated upstream
                <h2 class="profile-subsection-title">My statistics</h2>
=======
                <h2 class="profile-subsection-title">{{Lang.profile-subsection-title}} </h2>
>>>>>>> Stashed changes
                
                {% IF stats %}
                <div class="profile-stats-grid">
                    {% FOR stat IN stats %}
                    <div class="profile-stat-card">
                        <div class="profile-stat-icon" style="color: {{stat.color}};">
                            <i class="{{stat.icon}}"></i>
                        </div>
                        <div class="profile-stat-value">{{stat.value}}</div>
                        <div class="profile-stat-label">{{stat.label}}</div>
                    </div>
                    {% ENDFOR %}
                </div>
                {% ELSE %}
                <div class="profile-empty-state">
                    <i class="fa-solid fa-chart-line profile-empty-icon"></i>
<<<<<<< Updated upstream
                    <p class="profile-empty-text">No statistics available at the moment.</p>
                </div>
                {% ENDIF %}

                <h2 class="profile-subsection-title">Recent activities</h2>
=======
                    <p class="profile-empty-text">{{Lang.profile-empty-stats-activity}}</p>
                </div>
                {% ENDIF %}

                <h2 class="profile-subsection-title"> {{Lang.profile-subsection-recent-acttivity}} </h2>
>>>>>>> Stashed changes
                
                {% IF activities %}
                    {% FOR activityGroup IN activities %}
                    <div class="activity-group">
                        <h3 class="activity-group-title">{{activityGroup.title}}</h3>
                        <div class="activity-list">
                            {% FOR item IN activityGroup.items %}
                            <a href="{{item.url}}" class="activity-list-item">
                                <div class="activity-icon-wrapper">
                                    <i class="{{item.icon}}"></i>
                                </div>
                                <div class="activity-content-wrapper">
                                    <div class="activity-text-main">{{item.text}}</div>
                                    <div class="activity-text-sub">{{item.subtext}}</div>
                                    <div class="activity-date-small">{{item.date}}</div>
                                </div>
                            </a>
                            {% ENDFOR %}
                        </div>
                    </div>
                    {% ENDFOR %}
                {% ELSE %}
                    <div class="profile-empty-activity">
<<<<<<< Updated upstream
                        <p>No recent activity.</p>
=======
                      <p>  {{Lang.profile-empty-activity}} </p>
>>>>>>> Stashed changes
                    </div>
                {% ENDIF %}
            </div>
        </div>
        {% HOOK.user:profile-tabs-content(user) %}
    </div>
</section>


<script>
(function() {
    function initProfilePage() {
        const tabButtons = document.querySelectorAll('.profile-tab-button[data-tab]');
        const tabContents = document.querySelectorAll('.profile-tab-content');

        function activateTab(targetTab, updateHistory) {
            const targetContent = document.getElementById('tab-' + targetTab);
            if (!targetContent) return;

            tabButtons.forEach(btn => {
                const match = btn.getAttribute('data-tab') === targetTab;
                btn.classList.toggle('active', match);
                btn.setAttribute('aria-selected', match ? 'true' : 'false');
            });
            tabContents.forEach(content => {
                content.classList.toggle('active', content.id === 'tab-' + targetTab);
            });

            if (updateHistory && history.pushState) {
                const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tab=' + encodeURIComponent(targetTab);
                window.history.pushState({path: newUrl}, '', newUrl);
            }
        }

        tabButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                activateTab(this.getAttribute('data-tab'), true);
            });
        });

        const urlParams = new URLSearchParams(window.location.search);
        const queryTab = urlParams.get('tab');
        const hashTab = window.location.hash ? window.location.hash.substring(1) : '';
        const initialTab = queryTab || hashTab;
        if (initialTab) {
            activateTab(initialTab, false);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfilePage);
    } else {
        initProfilePage();
    }

    // Gestion des réglages AJAX
    const toggles = document.querySelectorAll('.toggle-switch input[data-setting]');
    toggles.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const setting = this.getAttribute('data-setting');
            const value = this.checked ? '1' : '0';
            const container = this.closest('.toggle-switch');
            
            // Effet visuel immédiat
            container.style.opacity = '0.5';
            
            // Si on change "allow_notifications", on grise/dégrise les préférences
            if (setting === 'allow_notifications') {
                const prefsContainer = document.getElementById('notif-prefs-container');
                if (prefsContainer) {
                    if (this.checked) {
                        prefsContainer.style.opacity = '1';
                        prefsContainer.style.pointerEvents = 'auto';
                    } else {
                        prefsContainer.style.opacity = '0.5';
                        prefsContainer.style.pointerEvents = 'none';
                    }
                }
            }

            const formData = new FormData();
            formData.append('setting', setting);
            formData.append('value', value);
            formData.append('_csrf', '{{_csrfToken}}');
            formData.append('request', 'ajax');
            
            fetch('{{ ROUTER.generate("profile-update-setting") }}', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                container.style.opacity = '1';
                if (data.status === 'success') {
                    // Update visual feedback for email visibility
                    if (setting === 'public_email') {
                        const emailContainer = document.querySelector('.profile-data-item:nth-child(2) .data-value');
                        if (emailContainer) {
                            if (this.checked) {
                                emailContainer.innerHTML = '{{user.email}} <span class="badge success profile-badge"> {{Lang.profile-badge-public}} </span>';
                            } else {
<<<<<<< Updated upstream
                                emailContainer.innerHTML = '{{user.email}} <span class="badge secondary profile-badge"><i class="fa-solid fa-eye-slash"></i> Private</span>';
=======
                                emailContainer.innerHTML = '{{user.email}} <span class="badge secondary profile-badge"><i class="fa-solid fa-eye-slash"></i> {{Lang.profile-badge-private}} </span>';
>>>>>>> Stashed changes
                            }
                        }
                    }
                    
                    // Rafraîchir le menu avatar si nécessaire
                    if (setting === 'allow_messaging' || setting === 'allow_notifications') {
                        fetch('{{ ROUTER.generate("profile-avatar-menu") }}')
                            .then(res => res.text())
                            .then(html => {
                                const avatarMenu = document.querySelector('.nav-user-avatar-menu');
                                if (avatarMenu) {
                                    avatarMenu.outerHTML = html;
                                }
                            });
                    }
                    console.log('Setting updated:', setting);
                } else {
                    // Revenir en arrière en cas d'erreur
                    this.checked = !this.checked;
                    alert('Erreur: ' + (data.message || 'Unable to save the setting'));
                }
            })
            .catch(error => {
                container.style.opacity = '1';
                this.checked = !this.checked;
                console.error('AJAX error:', error);
<<<<<<< Updated upstream
                alert('Erreur réseau ou serveur');
=======
                alert('Network or server error');
>>>>>>> Stashed changes
            });
        });
    });

// Send presence flags during a full save (in case a plugin makes use of them)
// In this context, it primarily applies to saving via a submit button, should one exist. 
// For the edit page, we add nothing, as we WANT them to be absent.
    
})();
</script>
