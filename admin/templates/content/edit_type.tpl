<div style="margin-bottom:1rem;">
    <a href="{{ROUTER.generate('content-admin-index')}}" class="button small secondary">← Back to content types</a>
</div>

<h2>{% if isNew %}New content type{% else %}Configure: {{typeData.label}}{% endif %}</h2>

<form method="post" action="{{ROUTER.generate('content-admin-type-save')}}" id="evo-type-form">
    <input type="hidden" name="token" value="{{token}}" />
    <input type="hidden" name="_csrf" value="{{csrfToken}}" />
    <input type="hidden" name="fields_json" id="fields_json" value="{{fieldsJson|escape}}" />

    <section class="content" style="margin-bottom:1rem;">
        <header><h3>General settings</h3></header>
        <p>
            <label for="type_id">Technical identifier (unique slug)</label><br>
            <input type="text" name="type_id" id="type_id" value="{{typeData.id}}" {% if !isNew %}readonly{% endif %} required pattern="[a-z0-9_\-]+" placeholder="ex: association" />
        </p>
        <p>
            <label for="label">Displayed label</label><br>
            <input type="text" name="label" id="label" value="{{typeData.label}}" required placeholder="ex: Association" />
        </p>
        <p>
            <label for="description">Description</label><br>
            <textarea name="description" id="description" rows="2">{{typeData.description}}</textarea>
        </p>
        <div>
            <label for="icon"><strong>FontAwesome icon</strong></label><br>
            <div style="display:flex;align-items:center;gap:.75rem;margin-top:.25rem;flex-wrap:wrap;">
                <div id="icon-preview" style="width:42px;height:42px;border-radius:8px;background:#f8fafc;border:2px solid #cbd5e1;display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#1f62a9;flex-shrink:0;">
                    <i class="{{typeData.icon}}"></i>
                </div>
                <input type="text" name="icon" id="icon" value="{{typeData.icon}}" style="max-width:300px;" placeholder="ex: fa-solid fa-layer-group" />
                <button type="button" class="button secondary small" id="toggle-icon-picker"><i class="fa-solid fa-icons"></i> Choose an icon...</button>
            </div>

            <div id="icon-picker-box" style="display:none;margin-top:.75rem;padding:1rem;background:#ffffff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 6px 12px -2px rgba(0,0,0,0.08);max-width:720px;">
                <div style="display:flex;gap:.5rem;margin-bottom:.75rem;flex-wrap:wrap;align-items:center;">
                    <input type="search" id="icon-search" placeholder="Search for an icon (e.g., book, project, map, tag, contact...)" style="flex:1;min-width:200px;padding:.4rem .6rem;border-radius:6px;border:1px solid #cbd5e1;" /> 
					<button type="button" class="button small icon-cat-btn primary" data-cat="all">All</button> 
					<button type="button" class="button small icon-cat-btn secondary" data-cat="content">Content</button>
					<button type="button" class="button small icon-cat-btn secondary" data-cat="commerce">Business</button> 
					<button type="button" class="button small icon-cat-btn secondary" data-cat="org">Organization</button> 
					<button type="button" class="button small icon-cat-btn secondary" data-cat="social">Social</button> 
					<button type="button" class="button small icon-cat-btn secondary" data-cat="tools">Tools</button>
                </div>
                <div id="icon-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(82px,1fr));gap:.5rem;max-height:260px;overflow-y:auto;padding:.25rem;border:1px solid #f1f5f9;border-radius:6px;background:#f8fafc;">
                </div>
            </div>
        </div>
        <p>   
			<input type="checkbox" name="cfg_rest_enabled" id="cfg_rest_enabled" value="1" {% if typeData.config.rest_enabled %}checked{% endif %} />  
			<label for="cfg_rest_enabled">Expose this type in REST API (<code>/api/v1/content/{{typeData.id}}</code>)</label><br>                    
				<input type="checkbox" name="cfg_translatable" id="cfg_translatable" value="1" {% if typeData.config.translatable %}checked{% endif %} /> 
			<label for="cfg_translatable">Activate multilingual management</label><br>                                                               
				<input type="checkbox" name="cfg_workflow" id="cfg_workflow" value="1" {% if typeData.config.workflow %}checked{% endif %} />            
			<label for="cfg_workflow">Enable editorial workflow</label><br>                                                                       
				<input type="checkbox" name="cfg_revisions" id="cfg_revisions" value="1" {% if typeData.config.revisions %}checked{% endif %} />     
			<label for="cfg_revisions">Enable revision history</label>
        </p>
        <p>
            <label for="api_exposed_fields">API whitelist (comma-separated list of allowed root fields; leave empty to allow the full schema)</label><br>
            <input type="text" name="api_exposed_fields" id="api_exposed_fields" value="{{apiExposedFieldsCsv}}" placeholder="ex: id, slug, title, status, fields, locale" />
        </p>
    </section>

    <section class="content" style="margin-bottom:1rem;">
        <header><h3>Permissions RBAC/ABAC</h3></header>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
		<p><label>Reading (view)</label><input type="text" name="perm_view" value="{{typeData.permissions.view}}" /></p> 
		<p><label>Creation (create)</label><input type="text" name="perm_create" value="{{typeData.permissions.create}}" /></p> 
		<p><label>Edit (edit)</label><input type="text" name="perm_edit" value="{{typeData.permissions.edit}}" /></p>         
		<p><label>Deletion (delete)</label><input type="text" name="perm_delete" value="{{typeData.permissions.delete}}" /></p> 
		<p><label>Publication (publish)</label><input type="text" name="perm_publish" value="{{typeData.permissions.publish}}" /></p>
        </div>
    </section>

    <section class="content" style="margin-bottom:1rem;">
        <header style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Champs personnalisés</h3>
            <button type="button" class="button small primary" id="evo-add-field-btn">+ Add a field</button>
        </header>
        <div id="evo-fields-builder"></div>
    </section>

    <p><button type="submit" class="button success">Save content type</button></p>
</form>

<script>
(function () {
    const input = document.getElementById('fields_json');
    const container = document.getElementById('evo-fields-builder');
    const addBtn = document.getElementById('evo-add-field-btn');
    const fieldTypes = {{supportedFieldTypesJson|raw}};
    let fields = [];
    try {
        fields = JSON.parse(input.value || '[]');
        if (!Array.isArray(fields)) fields = [];
    } catch (e) { fields = []; }

    function sync() {
        fields = fields.map((f, idx) => Object.assign({}, f, { order: idx }));
        input.value = JSON.stringify(fields);
    }

    function render() {
        container.innerHTML = '';
        if (fields.length === 0) {
            container.innerHTML = '<p><small>No field defined.</small></p>';
            sync();
            return;
        }
        fields.forEach((f, idx) => {
            const box = document.createElement('div');
            box.style.cssText = 'border:1px solid #d1d5db;border-radius:6px;padding:.75rem;margin-bottom:.75rem;background:#fff;';
            box.innerHTML = `
                <div style="display:flex;justify-content:space-between;margin-bottom:.5rem;">
                    <strong>Field #${idx + 1}</strong>
                    <div class="evo-f-actions"></div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.5rem;"> 
				<label>Key name <input type="text" data-k="name" value="${(f.name||'').replace(/"/g,'&quot;')}" required /></label>  
				<label>Label <input type="text" data-k="label" value="${(f.label||'').replace(/"/g,'&quot;')}" /></label>             
				<label>Type <select data-k="type">${fieldTypes.map(t => `<option value="${t}" ${f.type===t?'selected':''}>${t}</option>`).join('')}</select></label> 
				<label>Options (select, commas) <input type="text" data-k="options" value="${Array.isArray(f.options)?f.options.join(', '):''}" /></label>  
				<label>Perm. read <input type="text" data-k="readPermission" value="${f.readPermission||''}" placeholder="ex: public" /></label> 
				<label>Perm. write <input type="text" data-k="writePermission" value="${f.writePermission||''}" placeholder="ex: content.edit" /></label>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-top:.5rem;"> 
				<label><input type="checkbox" data-k="required" ${f.required?'checked':''}/> Required</label> 
				<label><input type="checkbox" data-k="translatable" ${f.translatable?'checked':''}/> Translatable</label>  
				<label><input type="checkbox" data-k="api_readable" ${f.api_readable!==false?'checked':''}/> Reading API</label> 
				<label><input type="checkbox" data-k="api_writable" ${f.api_writable!==false?'checked':''}/> Write API</label>
                </div>`;
            const act = box.querySelector('.evo-f-actions');
            const mk = (txt, fn) => { const b = document.createElement('button'); b.type='button'; b.className='button small secondary'; b.textContent=txt; b.onclick=fn; return b; };
            if (idx > 0) act.appendChild(mk('↑', () => { [fields[idx-1], fields[idx]] = [fields[idx], fields[idx-1]]; render(); }));
            if (idx < fields.length - 1) act.appendChild(mk('↓', () => { [fields[idx+1], fields[idx]] = [fields[idx], fields[idx+1]]; render(); }));
            act.appendChild(mk('Supprimer', () => { fields.splice(idx, 1); render(); }));

            box.querySelectorAll('[data-k]').forEach(el => {
                el.addEventListener('change', () => {
                    const k = el.getAttribute('data-k');
                    if (el.type === 'checkbox') {
                        f[k] = el.checked;
                    } else if (k === 'options') {
                        f[k] = el.value.split(',').map(s => s.trim()).filter(Boolean);
                    } else {
                        f[k] = el.value.trim();
                    }
                    sync();
                });
            });
            container.appendChild(box);
        });
        sync();
    }

    addBtn.onclick = () => {
        fields.push({ name: 'champ_' + (fields.length + 1), label: 'New field', type: 'text', required: false, translatable: false, api_readable: true, api_writable: true, options: [] });
        render();
    };
    render();

    // FontAwesome Icon Picker
    const iconInput = document.getElementById('icon');
    const iconPreview = document.getElementById('icon-preview');
    const togglePickerBtn = document.getElementById('toggle-icon-picker');
    const pickerBox = document.getElementById('icon-picker-box');
    const searchInput = document.getElementById('icon-search');
    const grid = document.getElementById('icon-grid');
    const catBtns = document.querySelectorAll('.icon-cat-btn');

    const iconsList = [
        // Contenu & Médias 
		{ cls: 'fa-solid fa-layer-group', name: 'Layers', cat: 'content', tags: 'layer group collection pile' },  
		{ cls: 'fa-solid fa-cubes', name: 'Cubes', cat: 'content', tags: 'cubes modules bloc types' },            
		{ cls: 'fa-solid fa-cube', name: 'Cube', cat: 'content', tags: 'cube module element' },                     
		{ cls: 'fa-solid fa-book', name: 'Book', cat: 'content', tags: 'livre book catalog guide' },                
		{ cls: 'fa-solid fa-book-open', name: 'Open book', cat: 'content', tags: 'book open manual reading' },        
		{ cls: 'fa-solid fa-bookmark', name: 'Bookmark', cat: 'content', tags: 'bookmark favorite bookmark' },        
		{ cls: 'fa-solid fa-newspaper', name: 'News', cat: 'content', tags: 'newspaper journal news article press blog' }, 
		{ cls: 'fa-solid fa-file-lines', name: 'Page/Doc', cat: 'content', tags: 'file document page text fiche' },       
		{ cls: 'fa-solid fa-pen-nib', name: 'Plume', cat: 'content', tags: 'pen plume redaction ecriture post' }, 
		{ cls: 'fa-solid fa-feather-pointed', name: 'Feather', cat: 'content', tags: 'feather plume blog ecrivain' },    
		{ cls: 'fa-solid fa-quote-left', name: 'Citation', cat: 'content', tags: 'quote citation testimony opinion' },  
		{ cls: 'fa-solid fa-image', name: 'Photo', cat: 'content', tags: 'image photo visual image' },                
		{ cls: 'fa-solid fa-images', name: 'Gallery', cat: 'content', tags: 'gallery images photos album' },  
		{ cls: 'fa-solid fa-camera', name: 'Device', cat: 'content', tags: 'camera photo shooting' },       
		{ cls: 'fa-solid fa-video', name: 'Video', cat: 'content', tags: 'video clip film media' },        
		{ cls: 'fa-solid fa-film', name: 'Film', cat: 'content', tags: 'film cinema cinema streaming' }, 
		{ cls: 'fa-solid fa-music', name: 'Music', cat: 'content', tags: 'music audio song album' },   
		{ cls: 'fa-solid fa-headphones', name: 'Audio', cat: 'content', tags: 'headphones podcast ecoute' },  
		{ cls: 'fa-solid fa-podcast', name: 'Podcast', cat: 'content', tags: 'podcast broadcast radio micro' },

        // Business & E-commerce  
		{ cls: 'fa-solid fa-briefcase', name: 'Projects', cat: 'commerce', tags: 'briefcase project portfolio work client business' },  
		{ cls: 'fa-solid fa-building', name: 'Company', cat: 'commerce', tags: 'building company firm agency' },  
		{ cls: 'fa-solid fa-shop', name: 'Shop', cat: 'commerce', tags: 'shop store retail e-commerce' },            
		{ cls: 'fa-solid fa-cart-shopping', name: 'Cart', cat: 'commerce', tags: 'cart basket sale product' },      
		{ cls: 'fa-solid fa-bag-shopping', name: 'Bag', cat: 'commerce', tags: 'bag boutique fashion shopping' },   
		{ cls: 'fa-solid fa-basket-shopping', name: 'Basket', cat: 'commerce', tags: 'basket market grocery crate' },  
		{ cls: 'fa-solid fa-tag', name: 'Tag', cat: 'commerce', tags: 'tag promo rate price reference' },             
		{ cls: 'fa-solid fa-tags', name: 'Tags', cat: 'commerce', tags: 'tags categories keywords' },                  
		{ cls: 'fa-solid fa-credit-card', name: 'Card', cat: 'commerce', tags: 'credit card banking payment' },        
		{ cls: 'fa-solid fa-receipt', name: 'Receipt', cat: 'commerce', tags: 'receipt note invoice bill ticket' },  
		{ cls: 'fa-solid fa-coins', name: 'Price', cat: 'commerce', tags: 'coins currency price finance' },           
		{ cls: 'fa-solid fa-boxes-stacked', name: 'Stock', cat: 'commerce', tags: 'boxes stock inventory logistics' }, 
		{ cls: 'fa-solid fa-chart-line', name: 'Statistics', cat: 'commerce', tags: 'chart stats performance profitability' },   
		{ cls: 'fa-solid fa-chart-pie', name: 'Diagram', cat: 'commerce', tags: 'chart pie distribution shares' },       
		{ cls: 'fa-solid fa-handshake', name: 'Partner', cat: 'commerce', tags: 'handshake contract agreement partnership' },

        // Organisation & Dates 
		{ cls: 'fa-solid fa-calendar', name: 'Calendar', cat: 'org', tags: 'calendar date calendar event' },  
		{ cls: 'fa-solid fa-calendar-days', name: 'Events', cat: 'org', tags: 'calendar planning festive dates' },       
		{ cls: 'fa-solid fa-calendar-check', name: 'RDV', cat: 'org', tags: 'calendar check reservation confirmation' },  
		{ cls: 'fa-solid fa-clock', name: 'Horaires', cat: 'org', tags: 'clock hour time duration planning' },            
		{ cls: 'fa-solid fa-list-check', name: 'Tasks', cat: 'org', tags: 'list check to-do checklist controle' },  
		{ cls: 'fa-solid fa-table-list', name: 'Tableau', cat: 'org', tags: 'table list grid directory' },     
		{ cls: 'fa-solid fa-folder', name: 'Folder', cat: 'org', tags: 'folder directory archives' },          
		{ cls: 'fa-solid fa-folder-open', name: 'Folder open', cat: 'org', tags: 'folder open files' }, 
		{ cls: 'fa-solid fa-bell', name: 'Alert', cat: 'org', tags: 'bell notification reminder alert' },    
		{ cls: 'fa-solid fa-location-dot', name: 'Location', cat: 'org', tags: 'location pin address map city map' },
		{ cls: 'fa-solid fa-map', name: 'Map', cat: 'org', tags: 'map plan geography route' },           
		{ cls: 'fa-solid fa-compass', name: 'Compass', cat: 'org', tags: 'compass orientation guide discover' },

        // Social & Personnes 
		{ cls: 'fa-solid fa-user', name: 'Member', cat: 'social', tags: 'user profile member person account' }, 
		{ cls: 'fa-solid fa-users', name: 'Members', cat: 'social', tags: 'users team membership community group' }, 
		{ cls: 'fa-solid fa-user-group', name: 'Team', cat: 'social', tags: 'team group collective contributors' },  
		{ cls: 'fa-solid fa-address-card', name: 'Profile Card', cat: 'social', tags: 'card contact directory' },      
		{ cls: 'fa-solid fa-comments', name: 'Forum', cat: 'social', tags: 'comments message chat opinion debates' }, 
		{ cls: 'fa-solid fa-comment-dots', name: 'Reaction', cat: 'social', tags: 'comment dialogue response opinion' },
		{ cls: 'fa-solid fa-envelope', name: 'Contact', cat: 'social', tags: 'envelope mail message email' },            
		{ cls: 'fa-solid fa-heart', name: 'Favorite', cat: 'social', tags: 'heart favorite like love donation' }, 
		{ cls: 'fa-solid fa-star', name: 'Star', cat: 'social', tags: 'star opinion rating featured premium' },   
		{ cls: 'fa-solid fa-award', name: 'Award', cat: 'social', tags: 'award medal diploma prize' },            
		{ cls: 'fa-solid fa-trophy', name: 'Trophy', cat: 'social', tags: 'trophy competition tournament achievements' },

        // Outils & Tech  
		{ cls: 'fa-solid fa-gear', name: 'Option', cat: 'tools', tags: 'gear mechanical configuration adjustment' },  
		{ cls: 'fa-solid fa-gears', name: 'System', cat: 'tools', tags: 'gears gear process automation' },       
		{ cls: 'fa-solid fa-wrench', name: 'Tool', cat: 'tools', tags: 'wrench key maintenance support sav' },
		{ cls: 'fa-solid fa-screwdriver-wrench', name: 'Services', cat: 'tools', tags: 'tools DIY artisan intervention' }, 
		{ cls: 'fa-solid fa-code', name: 'Code', cat: 'tools', tags: 'code developer integration tag' }, 
		{ cls: 'fa-solid fa-database', name: 'Data', cat: 'tools', tags: 'database base sql storage export' }, 
		{ cls: 'fa-solid fa-server', name: 'Server', cat: 'tools', tags: 'server hosting machine infra' }, 
		{ cls: 'fa-solid fa-globe', name: 'Internet', cat: 'tools', tags: 'globe web site monde network' },
		{ cls: 'fa-solid fa-link', name: 'Link', cat: 'tools', tags: 'link url external hyperlink' },      
		{ cls: 'fa-solid fa-paperclip', name: 'Attachment', cat: 'tools', tags: 'paperclip paper clip file clip' },  
		{ cls: 'fa-solid fa-lock', name: 'Secure', cat: 'tools', tags: 'private lock restricted padlock' },       
		{ cls: 'fa-solid fa-shield-halved', name: 'Security', cat: 'tools', tags: 'shield protection shield trust' },   
		{ cls: 'fa-solid fa-cloud', name: 'Nuage', cat: 'tools', tags: 'cloud drive sync hosting' },   
		{ cls: 'fa-solid fa-lightbulb', name: 'Idea', cat: 'tools', tags: 'lightbulb, light bulb, tip, advice, innovation' }
    ];

    let currentCat = 'all';
    let currentQuery = '';

    function updatePreview() {
        const val = (iconInput.value || '').trim();
        iconPreview.innerHTML = val ? `<i class="${val}"></i>` : '<i class="fa-solid fa-layer-group"></i>';
    }

    function renderIcons() {
        grid.innerHTML = '';
        const q = currentQuery.toLowerCase();
        const filtered = iconsList.filter(item => {
            if (currentCat !== 'all' && item.cat !== currentCat) return false;
            if (q) {
                const haystack = (item.cls + ' ' + item.name + ' ' + item.tags).toLowerCase();
                return haystack.includes(q);
            }
            return true;
        });

        if (filtered.length === 0) {
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:1rem;color:#64748b;font-size:.85rem;">No icons found. Try another keyword.</div>';
            return;
        }

        const currentVal = (iconInput.value || '').trim();
        filtered.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const isSelected = currentVal === item.cls;
            btn.style.cssText = `display:flex;flex-direction:column;align-items:center;justify-content:center;padding:.45rem .25rem;border-radius:6px;border:1px solid ${isSelected ? '#1f62a9' : '#e2e8f0'};background:${isSelected ? '#eff6ff' : '#ffffff'};cursor:pointer;transition:all .15s ease;`;
            btn.title = item.name + ' (' + item.cls + ')';
            btn.innerHTML = `<i class="${item.cls}" style="font-size:1.25rem;margin-bottom:.25rem;color:${isSelected ? '#1f62a9' : '#334155'};"></i><span style="font-size:10px;line-height:1.1;color:#64748b;text-align:center;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:70px;">${item.name}</span>`;
            btn.onmouseenter = () => { if (!isSelected) btn.style.borderColor = '#94a3b8'; };
            btn.onmouseleave = () => { if (!isSelected) btn.style.borderColor = '#e2e8f0'; };
            btn.onclick = () => {
                iconInput.value = item.cls;
                updatePreview();
                renderIcons();
            };
            grid.appendChild(btn);
        });
    }

    if (togglePickerBtn && pickerBox) {
        togglePickerBtn.onclick = () => {
            const isHidden = pickerBox.style.display === 'none';
            pickerBox.style.display = isHidden ? 'block' : 'none';
            if (isHidden) {
                renderIcons();
                if (searchInput) searchInput.focus();
            }
        };
    }

    if (searchInput) {
        searchInput.oninput = () => {
            currentQuery = searchInput.value.trim();
            renderIcons();
        };
    }

    catBtns.forEach(b => {
        b.onclick = () => {
            catBtns.forEach(other => {
                other.classList.remove('primary');
                other.classList.add('secondary');
            });
            b.classList.remove('secondary');
            b.classList.add('primary');
            currentCat = b.getAttribute('data-cat') || 'all';
            renderIcons();
        };
    });

    if (iconInput) {
        iconInput.addEventListener('input', () => {
            updatePreview();
            renderIcons();
        });
    }
})();
</script>
