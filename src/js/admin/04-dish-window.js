	// New dish: a window in the middle; nothing is saved until “Create”.
	$('#cmm-add-dish').on('click', function () {
		openNewDish(typeof state.current === 'number' ? state.current : 0);
	});

	function openNewDish(catId) {
		openDishWindow(0, catId);
	}

	/**
	 * The dish window, for a new dish and for editing one. id 0: a new dish in
	 * category catId – nothing is saved until “Create”. Otherwise the dish's
	 * values are filled in, the title says which dish, and “Save” saves them.
	 */
	function openDishWindow(id, catId) {
		var isNew = !id;
		var d = isNew ? null : dishById(id);
		if (!isNew && !d) { return; }
		if (d) { catId = d.category_id; }
		var unit;
		if (d) {
			unit = d.price_unit;
		} else {
			// Price unit: as the last dish of the category, else “per piece”.
			var inCat = sortDishes(state.dishes.filter(function (x) { return x.category_id === catId; }));
			unit = inCat.length ? inCat[inCat.length - 1].price_unit : 'piece';
		}
		if (!C.units[unit]) { unit = Object.keys(C.units)[0]; }
		var has = function (list, k) { return !!(list && list.indexOf(k) !== -1); };
		var hasRecs = !!(d && d.recommend_ids && d.recommend_ids.length);
		// “Advanced” opens by itself when something in it is in use (of the features turned on).
		var advanced = !!(d && ((on('recommend') && hasRecs) || (on('price_from') && d.price_from) ||
			(on('min_qty') && d.min_qty !== null) || (on('price_groups') && d.price_group_id) ||
			(on('dish_season') && (d.available_from || d.available_to)) || (on('addons') && d.addons && d.addons.length)));
		var canRecommend = hasRecs || state.dishes.some(function (x) { return x.id !== id; });
		// Anything to show under “Advanced” (of the features turned on)?
		var advAny = ['price_from', 'min_qty', 'price_groups', 'dish_season', 'addons', 'dish_menus'].some(on) ||
			(canRecommend && on('recommend')) || (!isNew && on('price_schedule'));
		advanced = advanced && advAny;
		var formId = 'cmm-dish-form-' + (++editorSeq);

		var options = function (list, selected) {
			var out = '';
			Object.keys(list).forEach(function (k) {
				out += '<option value="' + esc(k) + '"' + (k === selected ? ' selected' : '') + '>' + esc(list[k]) + '</option>';
			});
			return out;
		};
		var checks = function (name, list, selected, cls) {
			var out = '<div class="cmm-checks' + (cls ? ' ' + cls : '') + '">';
			Object.keys(list).forEach(function (k) {
				out += '<label class="cmm-check"><input type="checkbox" name="' + name + '" value="' + esc(k) + '"' + (has(selected, k) ? ' checked' : '') + '> ' + esc(list[k]) + '</label>';
			});
			return out + '</div>';
		};
		var groupOpts = '<option value="0">' + esc(T.groupNone) + '</option>';
		state.groups.forEach(function (g) {
			groupOpts += '<option value="' + g.id + '"' + (d && g.id === d.price_group_id ? ' selected' : '') + '>' + esc(g.name) + (g.price !== null ? ' (' + esc(moneyText(g.price)) + ')' : '') + '</option>';
		});
		var menuList = {};
		state.menus.forEach(function (m) { menuList[m.id] = m.name; });
		var menuIds = d && d.menu_ids ? d.menu_ids.map(String) : [];
		var ed = editorField(d ? d.description : '', 150);

		// Large window, two columns: name/price and description on the left;
		// photo, ingredients and diet/allergens on the right. Narrow screens: one
		// column in the order name, photo, ingredients, allergens, description (admin.css).
		var html = '<form class="cmm-dish-new" id="' + formId + '">' +
			visibleSwitchHtml(!(d && d.is_hidden)) +
			'<div class="cmm-dish-new__grid">' +
			'<div class="cmm-dish-new__col">' +
			'<div class="cmm-box cmm-area-name">' +
				'<div class="cmm-row cmm-row--name">' +
					field(T.colName, '<input type="text" name="name" class="cmm-input-big" value="' + esc(d ? d.name : '') + '" placeholder="' + esc(T.dishExample) + '" required>') +
					(state.cats.length ? field(T.category, '<select name="category_id">' + catOptions(catId, true) + '</select>') : '') +
				'</div>' +
				'<div class="cmm-row cmm-row--name">' +
					field(T.price, moneyInput('price', d ? fmt(d.price) : '', T.price)) +
					field(T.unit, '<select name="price_unit">' + options(C.units, unit) + '</select>') +
				'</div>' +
			'</div>' +
			featBox(['description'], field(T.description, ed.html), 'cmm-area-desc') +
			'</div><div class="cmm-dish-new__col">' +
			featBox(['image'], field(T.image, imageFieldHtml(d ? d.image_id : 0, d ? d.image_url : '')), 'cmm-area-photo') +
			featBox(['ingredients'], field(T.ingredients, '<textarea name="ingredients" rows="2" placeholder="' + esc(T.ingredientsExample) + '">' + esc(d ? d.ingredients : '') + '</textarea>'), 'cmm-area-ingr') +
			featBox(['diets', 'allergens'],
				feat('diets', field(T.diet, checks('diets', C.diets, d && d.diets, 'cmm-checks--diets'))) +
				feat('allergens', field(T.colAllergens, checks('allergens', C.allergens, d && d.allergens) + allergenHintHtml())), 'cmm-box--allergens cmm-area-allergens') +
			'</div></div>' +

			// Across the whole width, closed unless in use: everything else about the dish.
			// Every feature in it turned off (Settings → General): no switch, the block stays
			// closed (its hidden fields keep their values when saving).
			(advAny ? switchHtml('advanced', T.advanced, advanced) : '') +
			'<div class="cmm-advanced"' + (advanced ? '' : ' hidden') + '>' +
				'<div class="cmm-adv-grid">' +
					featBox(['price_from', 'min_qty', 'price_groups'],
						feat('price_from', '<label class="cmm-check"><input type="checkbox" name="price_from" value="1"' + (d && d.price_from ? ' checked' : '') + '> ' + esc(T.priceFrom) + '</label>') +
						'<div class="cmm-row">' +
							feat('min_qty', field(T.minQty, '<input type="text" inputmode="decimal" name="min_qty" value="' + esc(d ? fmt(d.min_qty) : '') + '">')) +
						'</div>' +
						feat('price_groups', field(T.priceGroup, '<select name="price_group_id">' + groupOpts + '</select>', T.groupHelp))) +
					featBox(['dish_season'],
						feat('dish_season', '<fieldset class="cmm-field"><legend>' + esc(T.season) + '</legend><div class="cmm-row">' +
							field(T.from, '<input type="date" name="available_from" value="' + esc(d ? d.available_from || '' : '') + '">') +
							field(T.to, '<input type="date" name="available_to" value="' + esc(d ? d.available_to || '' : '') + '">') +
						'</div></fieldset>')) +
				'</div>' +
				featBox(['addons'],
					'<fieldset class="cmm-field"><legend>' + esc(T.addons) + '</legend><p class="cmm-hint">' + esc(T.addonsHelp) + '</p>' +
					'<div class="cmm-addons">' + ((d && d.addons) || []).map(addonRow).join('') + '</div>' +
					'<button type="button" class="cmm-btn" data-addon="add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' + esc(T.addAddon) + '</button></fieldset>') +
				'<div class="cmm-adv-grid">' +
					(canRecommend ? featBox(['recommend'], field(T.recommend, dishPicker('recommend', d ? d.recommend_ids : [], id), T.recommendHelp)) : '') +
					featBox(['dish_menus'], field(T.inMenus, state.menus.length ? checks('menus', menuList, menuIds) : '<p class="cmm-hint">' + esc(T.noMenus) + '</p>')) +
				'</div>' +
			'</div>' +
			'</form>' +

			// Editing only, outside the dish form (a form can't hold another form). Planned prices off: none.
			(isNew || !on('price_schedule') ? '' :
				'<div class="cmm-advanced cmm-adv-grid"' + (advanced ? '' : ' hidden') + '>' +
					'<div class="cmm-box"><h3>' + esc(T.schedule) + '</h3><p class="cmm-hint">' + esc(T.scheduleHelp) + '</p>' +
					'<form class="cmm-schedule-form cmm-row">' +
						field(T.newPrice, moneyInput('price', '', T.newPrice).replace('<input ', '<input required ')) +
						field(T.date, '<input type="date" name="date" required>') +
						field(T.time, '<input type="time" name="time" value="00:00">') +
						'<div class="cmm-field cmm-field--button"><button type="submit" class="cmm-btn">' + esc(T.schedule) + '</button></div>' +
					'</form><div class="cmm-pending"></div></div>' +
					'<div class="cmm-box"><h3>' + esc(T.history) + '</h3><div class="cmm-history">' + esc(T.loading) + '</div></div>' +
				'</div>') +

			(isNew ? '<p class="cmm-hint">' + esc(T.newDishHint) + '</p>' : '') +
			// The buttons belong to the dish form (form="…"), wherever they stand.
			'<div class="cmm-drawer__save"><button type="submit" form="' + formId + '" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(isNew ? T.create : T.save) + '</button> ' +
			'<button type="button" class="cmm-btn cmm-btn--big" data-close>' + esc(T.cancel) + '</button>' +
			// Last, like in the category window (an existing dish only).
			(isNew ? '' : ' <button type="button" class="cmm-btn cmm-btn--danger cmm-btn--big" data-dish-delete>' + esc(T.delete) + '</button>') +
			'</div>';

		var $body = $(html);
		var $form = $body.filter('form.cmm-dish-new');
		$body.filter('.cmm-drawer__save').on('click', '[data-dish-delete]', function () {
			if (!window.confirm(sprintf(T.confirmDelete, d.name))) { return; }
			req('/dishes/' + id + '/delete', {}).then(function () {
				state.dishes = state.dishes.filter(function (x) { return x.id !== id; });
				closeDrawer();
				renderTree();
				renderGrid();
			});
		});
		openDrawer(isNew ? T.newDish : T.editDish + ': ' + d.name, $body, 'wide');
		bindImageField($form);
		var dishFields = function () {
			return [
				['category', $form.find('[name="category_id"]'), T.category],
				['price', $form.find('[name="price"]'), T.price],
				['description', $form.find('#' + ed.id), T.description],
				['image', $form.find('[name="image_id"]'), T.image],
				['ingredients', $form.find('[name="ingredients"]'), T.ingredients],
				['min_qty', $form.find('[name="min_qty"]'), T.minQty],
				['dish_menus', $form.find('[name="menus"]'), T.inMenus]
			];
		};
		markRequired(dishFields());
		$form.on('change', '[data-switch="advanced"]', function () {
			$body.filter('.cmm-advanced').add($form.find('.cmm-advanced')).prop('hidden', !this.checked);
		});
		$form.on('click', '[data-addon="add"]', function () {
			$form.find('.cmm-addons').append(addonRow());
		});
		$form.on('click', '.cmm-addon__del', function () {
			$(this).closest('.cmm-addon').remove();
		});
		if (!isNew && on('price_schedule')) { loadHistory(id, $body); }

		// The description editor grows so the left column ends where the right
		// one does (two columns only; never below 150 px).
		var fitEditor = function () {
			var mce = window.tinymce && window.tinymce.get(ed.id);
			var $ifr = $('#' + ed.id + '_ifr');
			if (!mce || !$ifr.length) { return; }
			var $cols = $form.find('.cmm-dish-new__col');
			var target = 150;
			if ($cols.length === 2 && !window.matchMedia('(max-width: 960px)').matches) {
				var diff = $cols[1].getBoundingClientRect().height - $cols[0].getBoundingClientRect().height;
				target = Math.max(150, Math.round($ifr.height() + diff));
			}
			if (Math.abs($ifr.height() - target) < 2) { return; }
			if (mce.theme && mce.theme.resizeTo) { mce.theme.resizeTo(null, target); } else { $ifr.css('height', target); }
			$('#' + ed.id).css('height', target); // the “Code” tab
		};
		var fitTimer;
		$(document).on('tinymce-editor-init.cmmfit', function (e, editor) {
			if (editor && editor.id === ed.id) { fitEditor(); }
		});
		$(window).on('resize.cmmfit', function () {
			clearTimeout(fitTimer);
			fitTimer = setTimeout(fitEditor, 120);
		});

		var checked = function (name) {
			return $form.find('input[name="' + name + '"]:checked').map(function () { return this.value; }).get();
		};
		$form.on('submit', function (e) {
			e.preventDefault();
			if (isBusy($form)) { return; }
			var $cat = $form.find('[name="category_id"]');
			var data = {
				name: $form.find('[name="name"]').val(),
				category_id: $cat.length ? Number($cat.val()) : catId,
				price: $form.find('[name="price"]').val(),
				price_unit: $form.find('[name="price_unit"]').val(),
				image_id: Number($form.find('[name="image_id"]').val()) || 0,
				description: editorValue(ed.id),
				ingredients: $form.find('[name="ingredients"]').val(),
				diets: checked('diets'),
				allergens: checked('allergens'),
				price_from: $form.find('[name="price_from"]').is(':checked') ? 1 : 0,
				min_qty: $form.find('[name="min_qty"]').val(),
				price_group_id: Number($form.find('[name="price_group_id"]').val()) || 0,
				available_from: $form.find('[name="available_from"]').val(),
				available_to: $form.find('[name="available_to"]').val(),
				is_hidden: $form.find('[name="visible"]').is(':checked') ? 0 : 1,
				addons: $form.find('.cmm-addon').map(function () {
					return { name: $(this).find('.cmm-addon__name').val(), price: $(this).find('.cmm-addon__price').val(), per: $(this).find('.cmm-addon__per').val() };
				}).get(),
				menu_ids: checked('menus').map(Number)
			};
			// Only when the list is shown (a hidden list must not clear saved ones).
			if ($form.find('.cmm-picker[data-name="recommend"]').length) { data.recommend_ids = pickerValue($form, 'recommend'); }
			// Required fields (Settings → General → Dish fields); the server checks them again (full).
			var blank = function (v) { return String(v === null || v === undefined ? '' : v).trim() === ''; };
			var byGroup = on('price_groups') && data.price_group_id > 0;
			var empty = {
				category: $cat.length > 0 && !data.category_id,
				price: blank(data.price) && !byGroup && data.price_unit !== 'request',
				description: !plain(data.description),
				image: !data.image_id,
				ingredients: blank(data.ingredients),
				min_qty: blank(data.min_qty),
				dish_menus: state.menus.length > 0 && !data.menu_ids.length
			};
			if (!checkRequired($form, $body.filter('.cmm-drawer__save'), dishFields().map(function (x) { return [empty[x[0]], x[0], x[1], x[2]]; }))) { return; }
			data.full = 1;
			if (!isNew) {
				busy($form, saveDish(id, data, { refresh: false })).then(function () {
					closeDrawer();
					renderTree();
					renderGrid();
					var $row = $grid.find('tr[data-id="' + id + '"]');
					$row.addClass('is-new');
					setTimeout(function () { $row.removeClass('is-new'); }, 2000);
				});
				return;
			}
			busy($form, req('/dishes', data)).then(function (r) {
				replaceDish(r.dish);
				closeDrawer();
				// Show the category the dish went to, with the new row highlighted.
				state.query = '';
				$('#cmm-search').val('');
				if (state.current !== 'all') { state.current = r.dish.category_id; }
				renderTree();
				renderGrid();
				var $row = $grid.find('tr[data-id="' + r.dish.id + '"]');
				if ($row.length) {
					$row[0].scrollIntoView({ block: 'center' });
					$row.addClass('is-new');
					setTimeout(function () { $row.removeClass('is-new'); }, 2000);
				}
			});
		});

		// Schedule a new price (editing only).
		$body.find('form.cmm-schedule-form').on('submit', function (e) {
			e.preventDefault();
			var $f = $(this);
			if (isBusy($f)) { return; }
			busy($f, req('/dishes/' + id + '/schedule', {
				price: $f.find('[name="price"]').val(),
				date: $f.find('[name="date"]').val(),
				time: $f.find('[name="time"]').val()
			})).then(function (r) {
				$f[0].reset();
				renderHistory(r, $body);
				setStatus('info', T.scheduled);
			});
		});
	}

