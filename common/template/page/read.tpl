<section>
	{% if page.isUnlocked(pageItem) %}
		{% HOOK.page:content-header(pageItem) %}
		{{pageItem.getParsedContent()|raw}}
	{% else %}
		<header>
			<div class="item-head">
<<<<<<< Updated upstream
				<p>This page is password-protected.</p>
=======
				<p>{{Lang.password-protect-text}}  </p>
>>>>>>> Stashed changes
			</div>
		</header>
		<form method="post" action="">
			<input type="hidden" name="unlock" value="{{sendUrl}}"/>
			<input type="hidden" name="_csrf" value="{{_csrfToken}}"/>
			<p>
<<<<<<< Updated upstream
				<label>Password</label><br>
=======
				<label>{{Lang.password-protect-label}}  </label><br>
>>>>>>> Stashed changes
				<input required="required" type="password" name="password" value=""/>
			</p>
			<p>
				<input type="submit" value="Submit"/>
			</p>
		</form>
	{% endif %}
</section>
