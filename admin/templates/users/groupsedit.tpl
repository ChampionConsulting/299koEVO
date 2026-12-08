<section class="module-card">
	<header>{{Lang.groups-edit}}</header>
	<form method="POST" action="{{link}}">
		<input type="hidden" name="_csrf" value="{{_csrfToken}}" />
		<input type="hidden" name="id" value="{{group.id}}" />
		<fieldset>
			<label for="name">{{Lang.groups-name}} *</label>
			<input type="text" id="name" name="name" value="{{group.name}}" required />
		</fieldset>
		
		<fieldset>
			<legend>{{Lang.groups-permissions}}</legend>
			<?php
				$groupPerms = is_object($group) && method_exists($group, 'getPermissions')
					? $group->getPermissions()
					: (is_array($group['permissions'] ?? null) ? $group['permissions'] : []);
				$hasAll = in_array('*', $groupPerms, true);
			?>
			<div class="permissions-grid">
				{% FOR category, definition IN permissionsDefinitions %}
					<div class="permissions-category">
						<h4>{{definition.label}}</h4>
						{% FOR permission IN definition.items %}
							<?php $isChecked = $hasAll || in_array($permission['key'], $groupPerms, true); ?>
							<label class="checkbox">
								<input type="checkbox" name="permissions[]" value="{{permission.key}}" <?php echo $isChecked ? 'checked' : ''; ?> <?php echo $hasAll ? 'disabled' : ''; ?> />
								{{permission.label}}
							</label>
						{% ENDFOR %}
					</div>
				{% ENDFOR %}
			</div>
			<label class="checkbox">
				<input type="checkbox" name="permissions[]" value="*" id="permission-all" <?php echo $hasAll ? 'checked' : ''; ?> />
				<strong>{{Lang.permissions.all}}</strong>
			</label>
		</fieldset>
		
		<footer>
			<button type="submit" class="button success">{{Lang.submit}}</button>
			<a href="{ ROUTER.generate("groups-admin-home") }" class="button">{{Lang.cancel}}</a>
		</footer>
	</form>
</section>

<script>
document.getElementById('permission-all').addEventListener('change', function(e) {
	const checkboxes = document.querySelectorAll('input[name="permissions[]"]:not(#permission-all)');
	checkboxes.forEach(cb => {
		cb.checked = e.target.checked;
		cb.disabled = e.target.checked;
	});
});
</script>

