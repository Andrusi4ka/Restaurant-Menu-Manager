	// Category window. id 0: a new category (under parentId) – nothing is
	// created until “Create” is clicked, closing the window creates nothing.
	function openCategory(id, parentId) {
		var isNew = !id;
		var c = isNew ? { id: 0, name: '', parent_id: parentId || 0, depth: parentId ? 1 : 0, description: '', image_id: 0, image_url: '', is_hidden: 0, recommend_ids: [] } : catById(id);
		if (!c) { return; }
		var hasKids = !isNew && state.cats.some(function (k) { return k.parent_id === c.id; });
		var catEd = editorField(c.description);
		var parentOpts = '<option value="0">' + esc(T.topLevel) + '</option>';
		var parents = 0;
		state.cats.forEach(function (p) {
			if (p.depth === 0 && p.id !== c.id) {
				parents++;
				parentOpts += '<option value="' + p.id + '"' + (p.id === c.parent_id ? ' selected' : '') + '>' + esc(p.name) + '</option>';
			}
		});
		var hasRecs = !!(c.recommend_ids && c.recommend_ids.length);
		// Recommendations are dishes from other categories: no such dish, nothing to choose.
		var canRecommend = hasRecs || state.dishes.some(function (d) { return isNew || d.category_id !== c.id; });
		var advanced = hasRecs;
		// Window in the middle, one column of blocks like in the dish window:
		// name with the main category under it, then image and description.
		var html = '<form class="cmm-cat-form">' +
			visibleSwitchHtml(!c.is_hidden) +
			'<div class="cmm-box">' +
				field(T.name, '<input type="text" name="name" class="cmm-input-big" value="' + esc(c.name) + '" placeholder="' + esc(T.catExample) + '" required>') +
				// Only when there is another main category to put it in.
				(parents ? field(T.parent, '<select name="parent_id"' + (hasKids ? ' disabled' : '') + '>' + parentOpts + '</select>', hasKids ? T.parentHasKids : '') : '') +
			'</div>' +
			'<div class="cmm-box">' +
				field(T.image, imageFieldHtml(c.image_id, c.image_url)) +
				field(T.description, catEd.html) +
			'</div>' +
			// Rarely needed: behind the “Advanced” switch – open when something in it is in use.
			// Nothing to recommend, or recommendations off (Settings → General → Features): no switch either.
			(canRecommend && on('recommend') ?
				switchHtml('advanced', T.advanced, advanced) +
				'<div class="cmm-advanced"' + (advanced ? '' : ' hidden') + '>' +
					'<div class="cmm-box">' + field(T.recommendCat, dishPicker('recommend', c.recommend_ids, 0), T.recommendHelp) + '</div>' +
				'</div>' : '') +
			'<div class="cmm-drawer__save"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(isNew ? T.create : T.save) + '</button> ' +
			(isNew ? '<button type="button" class="cmm-btn cmm-btn--big" data-close>' + esc(T.cancel) + '</button>' :
				(c.depth === 0 ? '<button type="button" class="cmm-btn cmm-btn--big" data-cat="sub">' + '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' + esc(T.newSubcategory) + '</button> ' : '') +
				'<button type="button" class="cmm-btn cmm-btn--danger cmm-btn--big" data-cat="delete">' + esc(T.delete) + '</button> <span class="cmm-drawer__msg" aria-live="polite"></span>') +
			'</div>' +
			'</form>';
		var $body = $(html);
		openDrawer(isNew ? (parentId ? T.newSubcategoryTitle : T.newCategory) : T.editCat + ': ' + c.name, $body, true);
		bindImageField($body);
		$body.on('change', '[data-switch="advanced"]', function () {
			$body.find('.cmm-advanced').prop('hidden', !this.checked);
		});
		$body.find('[name="name"]').trigger('select');

		$body.on('submit', function (e) {
			e.preventDefault();
			if (isBusy($body)) { return; }
			var data = {
				name: $body.find('[name="name"]').val(),
				description: editorValue(catEd.id),
				image_id: Number($body.find('[name="image_id"]').val()) || 0,
				is_hidden: $body.find('[name="visible"]').is(':checked') ? 0 : 1
			};
			// Only when the field is shown (a hidden field must not clear saved ones).
			if ($body.find('.cmm-picker[data-name="recommend"]').length) { data.recommend_ids = pickerValue($body, 'recommend'); }
			var $parent = $body.find('[name="parent_id"]');
			if (!hasKids) { data.parent_id = $parent.length ? Number($parent.val()) : c.parent_id; }
			if (isNew) {
				busy($body, req('/categories', data)).then(function (r) {
					state.cats = r.categories;
					state.current = r.category.id;
					closeDrawer();
					renderTree();
					renderGrid();
				});
				return;
			}
			busy($body, req('/categories/' + id, data)).then(function (r) {
				state.cats = r.categories;
				renderTree();
				renderGrid();
				$body.find('.cmm-drawer__msg').text('✓ ' + T.saved);
			});
		});
		$body.on('click', '[data-cat="sub"]', function () {
			openCategory(0, id);
		});
		$body.on('click', '[data-cat="delete"]', function () {
			if (!window.confirm(sprintf(T.confirmDelCat, c.name))) { return; }
			req('/categories/' + id + '/delete', {}).then(function (r) {
				state.cats = r.categories;
				state.dishes = r.dishes;
				state.current = 'all';
				closeDrawer();
				renderTree();
				renderGrid();
			});
		});
	}

