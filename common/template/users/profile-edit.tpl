{% INCLUDE COMMON ~ "template/users/auth-assets.tpl" %}
<section class="user-profile-edit">
    <div class="profile-edit-header">
        <a href="{{ ROUTER.generate("profile") }}" class="button secondary">
<<<<<<< Updated upstream
            <i class="fa-solid fa-arrow-left"></i> Back to profile
        </a>
    </div>

    <!-- BARRE DE NAVIGATION PAR ONGLETS -->
    <div class="profile-tabs-nav">
        <button type="button" class="profile-tab-btn active" data-tab="tab-account">
            <i class="fa-solid fa-user-gear"></i> Account information
        </button>
        <button type="button" class="profile-tab-btn" data-tab="tab-photo">
            <i class="fa-solid fa-camera"></i> Profile picture
        </button>
        <button type="button" class="profile-tab-btn" data-tab="tab-public">
            <i class="fa-solid fa-id-badge"></i> Public Profile & Networks
        </button>
    </div>

    <!-- CONTENEUR DES ONGLETS -->
    <div class="profile-tabs-content">
        <!-- 1. ONGLET PHOTO DE PROFIL -->
        <div class="profile-tab-pane" id="tab-photo" style="display: none;">
            <div class="user-auth-form user-profile-photo-container">
                <h2>Profile picture</h2>
                {% IF hasProfilePhoto %}
                <div class="profile-photo-preview">
                    <img src="{{profilePhotoUrl}}" alt="Profile picture">
                </div>
                <form method="post" action="{{profilePhotoDeleteLink}}" class="profile-photo-actions">
                    <input type="hidden" name="_csrf" value="{{_csrfToken}}">
                    <button type="submit" class="button alert">
                        <i class="fa-solid fa-trash"></i> Delete the photo
                    </button>
                </form>
                {% ENDIF %}
                
                <form method="post" action="{{profilePhotoUploadLink}}" enctype="multipart/form-data" class="profile-photo-upload-form">
                    <input type="hidden" name="_csrf" value="{{_csrfToken}}">
                    <p>
                        <label for="profile-photo-input">{% IF hasProfilePhoto %}Replace la photo{% ELSE %}Add a photo{% ENDIF %}</label>
                        <input id="profile-photo-input" type="file" name="profile_photo" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" required>
                        <small class="form-help">Accepted formats: JPG, PNG, GIF, WebP. Maximum size: 5 MB. The image will be resized to a maximum of 500x500px.</small>
                    </p>
                    <p>
                        <button type="submit" class="button success">
                            <i class="fa-solid fa-upload"></i> {% IF hasProfilePhoto %}Replace{% ELSE %}Download{% ENDIF %}
                        </button>
                    </p>
                </form>
            </div>
        </div>

        <!-- FORMULAIRE COMPTE & PROFIL PUBLIC -->
        <form method="post" action="{{profileSaveLink}}" autocomplete="off" id="profile-main-form">
            <input type="hidden" name="_csrf" value="{{_csrfToken}}">

            <!-- 2. ONGLET COMPTE & IDENTITÉ & MOT DE PASSE -->
            <div class="profile-tab-pane active" id="tab-account">
                <div class="user-auth-form">
                    <h2>Account information</h2>
=======
            <i class="fa-solid fa-arrow-left"></i> {{Lang.profile-back-to-profile}} 
        </a>
    </div>

    <!-- Photo de profil -->
    <div class="user-auth-form user-profile-photo-container">
        <h2>{{Lang.profile-user-picture}} </h2>
        {% IF hasProfilePhoto %}
        <div class="profile-photo-preview">
            <img src="{{profilePhotoUrl}}" alt="Profile picture">
        </div>
        <form method="post" action="{{profilePhotoDeleteLink}}" class="profile-photo-actions">
            <input type="hidden" name="_csrf" value="{{_csrfToken}}">
            <button type="submit" class="button alert">
                <i class="fa-solid fa-trash"></i> {{Lang.profile-delete-profile}} 
            </button>
        </form>
        {% ENDIF %}
        
        <form method="post" action="{{profilePhotoUploadLink}}" enctype="multipart/form-data" class="profile-photo-upload-form">
            <input type="hidden" name="_csrf" value="{{_csrfToken}}">
            <p>
                <label for="profile-photo-input">{% IF hasProfilePhoto %}Replace the photo{% ELSE %}Add a photo{% ENDIF %}</label>
                <input id="profile-photo-input" type="file" name="profile_photo" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" required>
                <small class="form-help">Accepted formats: JPG, PNG, GIF, WebP. Maximum size: 5 MB. The image will be resized to a maximum of 500x500px.</small>
            </p>
            <p>
                <button type="submit" class="button success">
                    <i class="fa-solid fa-upload"></i> {% IF hasProfilePhoto %} Replace {% ELSE %} Download {% ENDIF %}
                </button>
            </p>
        </form>
    </div>

    <!-- Formulaire de modification du profil -->
    <div class="user-auth-form">
        <h2>{{Lang.profile-account-information}} </h2>
        <form method="post" action="{{profileSaveLink}}" autocomplete="off">
            <input type="hidden" name="_csrf" value="{{_csrfToken}}">

            <p>
                <label for="profile-username">{{Lang.profile-registration-username}}</label>
                <input id="profile-username" type="text" name="username" value="{{user.username}}" required minlength="3" maxlength="60">
            </p>
>>>>>>> Stashed changes

            <p>
                <label for="profile-firstname">{{Lang.profile-registration-first-name}} </label>
                <input id="profile-firstname" type="text" name="firstname" value="{{firstname}}" maxlength="60" placeholder="First Name">
            </p>

<<<<<<< Updated upstream
                    <p>
                        <label for="profile-firstname">First Name </label>
                        <input id="profile-firstname" type="text" name="firstname" value="{{firstname}}" maxlength="60" placeholder="first name">
                    </p>

                    <p>
                        <label for="profile-lastname">Last Name</label>
                        <input id="profile-lastname" type="text" name="lastname" value="{{lastname}}" maxlength="60" placeholder="last name">
                    </p>
=======
            <p>
                <label for="profile-lastname"> {{Lang.profile-registration-last-name}} </label>
                <input id="profile-lastname" type="text" name="lastname" value="{{lastname}}" maxlength="60" placeholder="Last Name">
            </p>

            <p>
                <label for="profile-email">{{Lang.profile-registration-email}}</label>
                <input id="profile-email" type="email" name="email" value="{{user.email}}" required>
            </p>
            
            <div class="dynamic-profile-fields">
                <!-- Plugin specific fields injected via hook -->
                {% HOOK.user:profile-edit-dynamic-fields(user) %}
            </div>
>>>>>>> Stashed changes


<<<<<<< Updated upstream
                    <div style="margin-top: 2rem; border-top: 1px solid var(--border-color, #eee); padding-top: 1.5rem;">
                        <h3>{{Lang.users-registration-password}}</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">
                            Leave blank to keep your current password.
                        </p>
                        
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="profile-password">{{Lang.users-registration-password}}</label>
                            <div class="password-input-wrapper">
                                <input id="profile-password" type="password" name="password" autocomplete="new-password">
                                <button type="button" class="toggle-password" aria-label="Show/Hide password" title="Show/Hide password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="profile-password-confirm">{{Lang.users-registration-password-confirm}}</label>
                            <div class="password-input-wrapper">
                                <input id="profile-password-confirm" type="password" name="password_confirm" autocomplete="new-password">
                                <button type="button" class="toggle-password" aria-label="Show/Hide password" title="Show/Hide password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
=======

            <div style="margin-top: 2rem; border-top: 1px solid #eee; padding-top: 1.5rem;">
                <h3>{{Lang.users-registration-password}}</h3>                 
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="profile-password">{{Lang.users-registration-password}}</label>
                    <div class="password-input-wrapper">
                        <input id="profile-password" type="password" name="password" autocomplete="new-password">
                        <button type="button" class="toggle-password" aria-label="Show/Hide password" title="Show/Hide password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
>>>>>>> Stashed changes
                    </div>
                </div>

<<<<<<< Updated upstream
                    <div style="margin-top: 2rem; border-top: 1px solid var(--border-color, #eee); padding-top: 1rem;">
                        <button type="submit" class="button success">{{Lang.submit}}</button>
                        <a href="{{ ROUTER.generate("profile") }}" class="button secondary" style="margin-left: 0.5rem;">Cancel</a>
=======
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="profile-password-confirm">{{Lang.users-registration-password-confirm}}</label>
                    <div class="password-input-wrapper">
                        <input id="profile-password-confirm" type="password" name="password_confirm" autocomplete="new-password">
                        <button type="button" class="toggle-password" aria-label="Show/Hide password" title="Show/Hide password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
>>>>>>> Stashed changes
                    </div>
                </div>
            </div>

<<<<<<< Updated upstream
            <!-- 3. ONGLET PROFIL SOCIAL & PUBLIC -->
            <div class="profile-tab-pane" id="tab-public" style="display: none;">
                <div class="user-auth-form">
                    <h2>Social Profile and Public Information</h2>
                    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
                        This information is visible on your public community profile.
                    </p>

                    <div class="dynamic-profile-fields">
                        {% HOOK.user:profile-edit-dynamic-fields(user) %}
                    </div>

                    <div style="margin-top: 2rem; border-top: 1px solid var(--border-color, #eee); padding-top: 1rem;">
                        <button type="submit" class="button success">{{Lang.submit}}</button>
                        <a href="{{ ROUTER.generate("profile") }}" class="button secondary" style="margin-left: 0.5rem;">Cancel</a>
                    </div>
                </div>
=======
            <div style="margin-top: 2rem; border-top: 1px solid #eee; padding-top: 1rem;">
                <button type="submit" class="button success">{{Lang.submit}}</button>
                <a href="{{ ROUTER.generate("profile") }}" class="button secondary" style="margin-left: 0.5rem;"> {{Lang.profile-user-delete-cancel-btn}} </a>
>>>>>>> Stashed changes
            </div>
        </form>
    </div>
</section>

<script>
// The toggleCityOther and toggleDistrictOther functions have been replaced by generic logic within the FOR loop.
</script>



