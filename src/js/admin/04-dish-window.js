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
			'</form>' +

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
				['ingredients', $form.find('[name="ingredients"]'), T.ingredients]
			];
		};
		markRequired(dishFields());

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
				is_hidden: $form.find('[name="visible"]').is(':checked') ? 0 : 1
			};
			// Required fields (Settings → General → Dish fields); the server checks them again (full).
			var blank = function (v) { return String(v === null || v === undefined ? '' : v).trim() === ''; };
			var empty = {
				category: $cat.length > 0 && !data.category_id,
				price: blank(data.price) && data.price_unit !== 'request',
				description: !plain(data.description),
				image: !data.image_id,
				ingredients: blank(data.ingredients)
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
	}

