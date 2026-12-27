<div class="evo-admin-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
    <div>
        <h2><i class="fa-solid fa-cubes"></i> Content types</h2>
        <p><small>Define custom content types, and configure their fields, permissions, and entries.</small></p>
    </div>
    <div>
        <a href="{{ROUTER.generate('content-admin-type-new')}}" class="button primary">+ New content type</a>
    </div>
</div>

<table>
    <thead>
        <tr>  
		<th>Identifier</th> 
		<th>Label</th>       
		<th>Fields</th>      
		<th>Entries</th>    
		<th>REST API</th>  
		<th>Multilingual</th> 
		<th>Origin</th>     
		<th>Actions</th>
        </tr>
    </thead>
    <tbody>
        {% for t in types %}
        <tr>
            <td><code>{{t.id}}</code></td>
            <td><i class="{{t.icon}}"></i> <strong>{{t.label}}</strong><br><small>{{t.description}}</small></td>
            <td>{{t.fieldsCount}}</td>
            <td>{{t.entriesCount}}</td>
            <td>{% if t.restEnabled %}Yes{% else %}No{% endif %}</td>
            <td>{% if t.translatable %}Yes{% else %}No{% endif %}</td>
            <td>{% if t.isCustom %}Back-office{% else %}{{t.plugin}}{% endif %}</td>
            <td style="white-space:nowrap;">
                {% if t.id != 'page' %}
                    <a href="{{ROUTER.generate('content-admin-entries', ['type' => t.id])}}" class="button small">Entry</a>
                {% endif %}
                <a href="{{ROUTER.generate('content-admin-type-edit', ['type' => t.id])}}" class="button small secondary">Configure</a>
                {% if t.isCustom %}
                <form method="post" action="{{ROUTER.generate('content-admin-type-delete', ['type' => t.id])}}" style="display:inline;" onsubmit="return confirm('Delete this type of content?');">
                    <input type="hidden" name="token" value="{{token}}" />
                    <input type="hidden" name="_csrf" value="{{csrfToken}}" />
                    <button type="submit" class="button small alert">Delete</button>
                </form>
                {% endif %}
            </td>
        </tr>
        {% endfor %}
    </tbody>
</table>
