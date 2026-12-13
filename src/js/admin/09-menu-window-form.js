	// Menu window: like the dish window – large, in the middle, blocks in two
	// columns (the dishes on the right). Narrow screens: one column (admin.css).
	function showMenuWindow(m) {
		var isNew = !m;
		m = m || { id: 0, name: '', description: '', status: 'draft', menu_type: 'alacarte', fixed_price: null, min_persons: 0, active_from: '', active_to: '', items: {} };
		var fixed = m.menu_type === 'fixed';
		// Menus inside this one: it keeps its own prices (no complex menu with menus inside).
		var hasMenusInside = !!m.id && state.menus.some(function (x) { return Number(x.parent_id) === Number(m.id); });
		var ed = editorField(m.description, 150);
		var formId = 'cmm-menu-form-' + (++editorSeq);
		var box = function (cls, title, inner) {
			return '<div class="cmm-box ' + cls + '">' + (title ? '<h3>' + esc(title) + '</h3>' : '') + inner + '</div>';
		};

		var html = '<form class="cmm-menu-form cmm-dish-new" id="' + formId + '">' +
			visibleSwitchHtml(m.status === 'published') +
			'<p class="cmm-hint cmm-switch__hint">' + esc(T.menuStatusHint) + '</p>' +
			'<div class="cmm-dish-new__grid"><div class="cmm-dish-new__col">' +
			box('cmm-mo-1', '',
				field(T.menuName, '<input type="text" name="name" class="cmm-input-big" value="' + esc(m.name) + '" placeholder="' + esc(T.menuExample) + '" required>') +
				feat('menu_nested', menuParentField(m)) +
				// Shown when the menus are pictures on the website (Settings → Appearance).
				feat('menu_image', field(T.menuImage, imageFieldHtml(m.image_id || 0, m.image_url || ''))) +
				feat('menu_desc', field(need('menu_desc') ? T.menuIntroReq : T.menuIntro, ed.html))) +
			// “Complex menu”: one set of dishes for a price per person (the dishes are
			// one list on the website, without categories or own prices). Off: every
			// dish has its own price and the dishes are grouped by category.
			feat('menu_complex', box('cmm-mo-2', '',
				'<label class="cmm-switch cmm-switch--visible"><input type="checkbox" role="switch" name="complex" value="1" data-toggle="cmm-menu-fixed"' + (fixed ? ' checked' : '') + (hasMenusInside ? ' disabled' : '') + '>' +
					'<span class="cmm-switch__track" aria-hidden="true"></span><span class="cmm-switch__label">' + esc(T.complexMenu) + '</span></label>' +
				'<p class="cmm-hint cmm-switch__hint">' + esc(hasMenusInside ? T.complexHasKids : T.complexHint) + '</p>' +
				'<div class="cmm-inline-fields" id="cmm-menu-fixed"' + (fixed ? '' : ' hidden') + '>' +
					'<label class="cmm-inline-field"><span>' + esc(T.pricePerson) + '</span>' + moneyInput('fixed_price', fmt(m.fixed_price), T.pricePerson) + '</label>' +
					'<label class="cmm-inline-field"><span>' + esc(T.minPersons) + '</span><input type="number" min="0" step="1" name="min_persons" class="small-text" value="' + esc(m.min_persons || 0) + '"></label>' +
					// A menu the customer puts together: “7 = 440” per line (CMM_DB::sanitize_choice()).
					'<label class="cmm-inline-field cmm-choice-field"><span>' + esc(T.choice) + '</span><textarea name="choice" rows="3" placeholder="7 = 440&#10;8 = 485&#10;9 = 525">' + esc(((m.settings && m.settings.choice) || []).map(function (t) { return t.count + ' = ' + fmt(t.price); }).join('\n')) + '</textarea>' +
						'<small class="cmm-hint">' + esc(T.choiceHint) + '</small></label>' +
				'</div>')) +
			feat('menu_season', box('cmm-mo-4', T.menuSeason,
				'<p class="cmm-hint">' + esc(T.seasonHint) + '</p>' +
				'<div class="cmm-row">' +
					field(T.fromDate, '<input type="date" name="active_from" value="' + esc(m.active_from || '') + '">') +
					field(T.toDate, '<input type="date" name="active_to" value="' + esc(m.active_to || '') + '">') +
				'</div>')) +
			'</div><div class="cmm-dish-new__col">' +
			box('cmm-mo-3', T.menuDishes, '<p class="cmm-hint">' + esc(T.menuDishesHint) + '</p>' + menuDishPicker(m.items || {})) +
			'</div></div>' +
			'</form>' +
			'<div class="cmm-drawer__save">' +
				'<button type="submit" form="' + formId + '" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(T.saveMenu) + '</button> ' +
				'<button type="button" class="cmm-btn cmm-btn--big" data-close>' + esc(T.cancel) + '</button>' +
				// Last, like in the dish and category windows (an existing menu only).
				// Excel (an existing menu only): the file of this menu, and bringing one in.
				(isNew ? '' :
					' <button type="button" class="cmm-btn cmm-btn--big" data-menu-import>' + esc(T.importExcel) + '</button>' +
					' <a class="cmm-btn cmm-btn--big" data-menu-export href="' + esc(C.exportUrl + '&menu=' + m.id) + '">' + esc(T.exportExcel) + '</a>' +
					' <button type="button" class="cmm-btn cmm-btn--danger cmm-btn--big cmm-drawer__save-end" data-menu-delete>' + esc(T.delete) + '</button>') +
			'</div>';

		var $body = $(html);
		var $form = $body.filter('form');
		$body.filter('.cmm-drawer__save').on('click', '[data-menu-delete]', function () {
			if (!window.confirm(sprintf(T.confirmDelMenu, m.name))) { return; }
			req('/menus/' + m.id + '/delete', {}).then(function () {
				window.location.href = C.menusUrl + '&cmm_msg=deleted';
			});
		});
		openDrawer(isNew ? T.newMenu : sprintf(T.editMenu, m.name), $body, 'wide');
		bindMenuDishPicker($form);
		bindImageField($form);
		var menuFields = function () {
			return [
				['menu_desc', $form.find('#' + ed.id), T.menuIntroReq],
				['menu_image', $form.find('[name="image_id"]'), T.menuImage],
				['menu_dishes', $form.find('.cmm-mo-3'), T.menuDishes],
				['menu_complex', $form.find('[name="fixed_price"]'), T.pricePerson]
			];
		};
		markRequired(menuFields());

		// Unsaved changes: “Export to Excel” would give the saved menu, not what
		// is on the screen – so it waits until the menu is saved.
		var $bar = $body.filter('.cmm-drawer__save');
		var $export = $bar.find('[data-menu-export]');
		var dirty = false;
		var markDirty = function () {
			if (dirty) { return; }
			dirty = true;
			$export.addClass('is-disabled').attr({ 'aria-disabled': 'true', title: T.saveFirst });
		};
		$form.on('input change', function (e) {
			if (!$(e.target).is('.cmm-filter-dishes')) { markDirty(); } // Searching changes nothing.
		});
		var watchEditor = function (editor) {
			if (editor && editor.id === ed.id && !editor.cmmDirtyWatch) {
				editor.cmmDirtyWatch = true;
				editor.on('input change undo redo', markDirty);
			}
		};
		watchEditor(window.tinymce && window.tinymce.get(ed.id)); // Already started.
		$(document).on('tinymce-editor-init.cmmdirty', function (e, editor) { watchEditor(editor); });
		$bar.on('click', '[data-menu-export]', function (e) {
			if (dirty) { e.preventDefault(); }
		});

		// “Import from Excel”: choose a file, then the same import as at the bottom of the page.
		$bar.on('click', '[data-menu-import]', function () {
			if (dirty && !window.confirm(T.loseChanges)) { return; }
			var $up = $('<form method="post" enctype="multipart/form-data" hidden>' +
				'<input type="hidden" name="action" value="cmm_import">' +
				'<input type="hidden" name="_wpnonce" value="' + esc(C.importNonce) + '">' +
				'<input type="hidden" name="cmm_mode" value="update">' +
				'<input type="file" name="cmm_file" accept=".csv,text/csv"></form>').attr('action', C.importUrl);
			$up.appendTo(document.body).find('[type=file]').on('change', function () {
				if (this.files && this.files.length) { $up.trigger('submit'); }
			}).trigger('click');
		});

		// An own price ticks its dish.
		$form.on('input', '[data-own]', function () {
			if (this.value.trim() !== '') { $form.find('#cmm-md-' + $(this).attr('data-own')).prop('checked', true); }
		});

		$form.on('submit', function (e) {
			e.preventDefault();
			if (isBusy($form)) { return; }
			var items = {};
			$form.find('.cmm-pick__check input:checked').each(function () {
				var own = String($form.find('[data-own="' + this.value + '"]').val() || '').trim();
				items[this.value] = own === '' ? null : own;
			});
			var val = function (name) { return $form.find('[name="' + name + '"]').val(); };
			var data = {
				name: val('name'),
				description: editorValue(ed.id),
				image_id: Number($form.find('[name="image_id"]').val()) || 0,
				published: $form.find('[name="visible"]').is(':checked') ? 1 : 0,
				parent_id: Number(val('parent_id')) || 0,
				menu_type: $form.find('[name="complex"]').is(':checked') ? 'fixed' : 'alacarte',
				fixed_price: val('fixed_price'),
				min_persons: val('min_persons'),
				choice: $form.find('[name="complex"]').is(':checked') ? String(val('choice') || '') : '',
				active_from: val('active_from'),
				active_to: val('active_to'),
				items: items,
				full: 1
			};
			// Required fields (Settings → General → Menu fields); the server checks them again.
			var empty = {
				menu_desc: !plain(data.description),
				menu_image: !data.image_id,
				menu_dishes: !Object.keys(items).length,
				menu_complex: data.menu_type === 'fixed' && String(data.fixed_price || '').trim() === '' && String(data.choice || '').trim() === ''
			};
			if (!checkRequired($form, $body.filter('.cmm-drawer__save'), menuFields().map(function (x) { return [empty[x[0]], x[0], x[1], x[2]]; }))) { return; }
			busy($form, req(isNew ? '/menus' : '/menus/' + m.id, data)).then(function () {
				// The cards are drawn by PHP: back to the list, fresh.
				window.location.href = C.menusUrl + '&cmm_msg=saved';
			});
		});
	}
