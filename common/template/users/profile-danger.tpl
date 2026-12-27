<section class="user-profile-danger">
    <div class="profile-danger-header">
        <h1>{{Lang.profile-danger-header}}</h1>
        <a href="{{ ROUTER.generate("profile") }}" class="button secondary">
            <i class="fa-solid fa-arrow-left"></i> {{Lang.profile-back-to-profile}} 
        </a>
    </div>

    <!-- Section de suppression de compte -->
    <div class="user-delete-account">
        <h2>
            <i class="fa-solid fa-exclamation-triangle"></i> {{Lang.profile-user-delete-account}} 
        </h2>
        <p class="user-delete-lead">    
		{{Lang.profile-user-delete-lead}} 
        </p>
        <ul class="user-delete-list">
		{{Lang.profile-user-delete-list}} 
        </ul>
        <p class="user-delete-warn">
            {{Lang.profile-user-delete-warn}} 
        </p>
        <form method="post" action="{{profileDeleteLink}}" autocomplete="off" onsubmit="return confirm('Are you absolutely sure you want to delete your account? This action is irreversible, and all your data will be permanently lost.');">
            <input type="hidden" name="_csrf" value="{{_csrfToken}}">
            <p>
                <label for="delete-confirmation" class="user-delete-label">
                    To confirm, type "delete" below:
                </label>
                <input id="delete-confirmation" type="text" name="delete_confirmation"
                       placeholder="DELETE"
                       class="user-delete-confirm-input"
                       required autocomplete="off">
            </p>
            <p class="user-delete-actions">
                <button type="submit" class="button alert user-delete-submit-btn">
                    <i class="fa-solid fa-trash"></i> Delete my account permanently
                </button>
                <a href="{{ ROUTER.generate("profile") }}" class="button secondary user-delete-cancel-btn"> {{Lang.profile-user-delete-cancel-btn}} </a>
            </p>
        </form>
    </div>
</section>


