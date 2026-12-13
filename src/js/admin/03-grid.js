	/* ------------------------------------------------------------------ grid */

	function visibleDishes() {
		var q = norm(state.query).trim();
		if (q) {
			return sortDishes(state.dishes.filter(function (d) {
				return norm(d.name + ' ' + plain(d.description) + ' ' + d.ingredients + ' ' + catPath(d.category_id)).indexOf(q) !== -1;
			}));
		}
		if (state.current === 'all') {
			// Group by category tree order.
			var out = [];
			state.cats.forEach(function (c) {
				out = out.concat(sortDishes(state.dishes.filter(function (d) { return d.category_id === c.id; })));
			});
			return out.concat(sortDishes(state.dishes.filter(function (d) { return !d.category_id || !catById(d.category_id); })));
		}
		if (state.current === 0) {
			return sortDishes(state.dishes.filter(function (d) { return !d.category_id || !catById(d.category_id); }));
		}
		return sortDishes(state.dishes.filter(function (d) { return d.category_id === state.current; }));
	}

	function canSort() {
		return !state.query && typeof state.current === 'number';
	}

	// Nothing yet (no categories, no dishes): instead of the editor only the
	// start block with “Create a menu category” – a dish needs a category first.
	function isStart() {
		return !state.cats.length && !state.dishes.length;
	}

	function applyStart() {
		var start = isStart();
		$('#cmm-start').prop('hidden', !start);
		$('#cmm-app, #cmm-lead').prop('hidden', start);
	}

	$('#cmm-start-cat').on('click', function () {
		$('#cmm-add-cat').trigger('click');
	});

	function renderGrid() {
		applyStart();
		var list = visibleDishes();
		var title;
		if (state.query) { title = sprintf(T.searchResults, state.query); }
		else if (state.current === 'all') { title = T.allDishes; }
		else if (state.current === 0) { title = T.noCategory; }
		else { title = catPath(state.current); }
		$('#cmm-grid-title').text(title);
		$('#cmm-edit-cat').prop('hidden', !(typeof state.current === 'number' && state.current > 0) || !!state.query);

		var head = '<tr>' +
			// The drag column only where the order can be changed (one category, no search).
			(canSort() ? '<th class="cmm-col-drag"><span class="cmm-tip" tabindex="0" role="note" aria-label="' + esc(T.dragHint) + '" data-tip="' + esc(T.dragHint) + '"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></th>' : '') +
			'<th class="cmm-col-img"><span class="screen-reader-text">' + esc(T.colImage) + '</span></th>' +
			'<th class="cmm-col-name">' + esc(T.colName) + '</th>' +
			'<th class="cmm-col-desc">' + esc(T.colDesc) + '</th>' +
			'<th class="cmm-col-price">' + esc(T.colPrice) + '</th>' +
			'<th class="cmm-col-unit">' + esc(T.colUnit) + '</th>' +
			'<th class="cmm-col-all">' + esc(T.colAllergens) + '</th>' +
			'<th class="cmm-col-tags">' + esc(T.colTags) + '</th>' +
			'<th class="cmm-col-vis">' + esc(T.colVisible) + '</th>' +
			'<th class="cmm-col-act">' + esc(T.colActions) + '</th></tr>';
		$grid.find('thead').html(head);

		var body = '';
		var showCat = state.current === 'all' || !!state.query;
		var lastCat = null;
		list.forEach(function (d) {
			if (state.current === 'all' && !state.query && d.category_id !== lastCat) {
				lastCat = d.category_id;
				body += '<tr class="cmm-group-row"><th colspan="' + (canSort() ? 10 : 9) + '">' + esc(catPath(d.category_id)) + '</th></tr>';
			}
			body += rowHtml(d, showCat && !!state.query);
		});
		$grid.find('tbody').html(body);
		$('#cmm-grid-empty').prop('hidden', list.length > 0).text(state.query ? T.noResults : T.emptyList);

		var $tb = $grid.find('tbody');
		if ($tb.data('ui-sortable')) { $tb.sortable('destroy'); }
		if (canSort() && list.length > 1) {
			$tb.sortable({
				items: '> tr.cmm-grid-row',
				handle: '.cmm-handle',
				axis: false,
				helper: function (e, tr) {
					var $orig = tr.children();
					var $help = tr.clone();
					$help.children().each(function (i) { $(this).width($orig.eq(i).outerWidth()); });
					return $help.addClass('cmm-row--helper');
				},
				start: function () { droppedOnCategory = false; },
				stop: function () {
					if (droppedOnCategory) {
						$tb.sortable('cancel');
						droppedOnCategory = false;
						return;
					}
					var ids = $tb.find('tr.cmm-grid-row').map(function () { return Number($(this).attr('data-id')); }).get();
					// Update local order to match.
					var slots = ids.map(function (id) { return dishById(id).sort_order; }).sort(function (a, b) { return a - b; });
					ids.forEach(function (id, i) { dishById(id).sort_order = slots[i]; });
					req('/dishes/order', { ids: ids });
				}
			});
		}
	}

	function summary(keys, labels) {
		if (!keys || !keys.length) { return '<span class="cmm-muted">—</span>'; }
		return keys.map(function (k) { return '<span class="cmm-tag">' + esc(labels[k] || k) + '</span>'; }).join(' ');
	}

	function tagLabels() {
		return $.extend({}, C.diets);
	}

	/** Price as text, with the currency on the side chosen in the settings. */
	function moneyText(v) {
		if (v === null || v === undefined || v === '') { return '—'; }
		return C.currencyBefore ? C.currency + ' ' + fmt(v) : fmt(v) + ' ' + C.currency;
	}

	// The table only shows values; they are changed in the dish window
	// (a click anywhere on the row's cells opens it), so a price can't be
	// changed by accident.
	// The required fields (Settings → General → Dish fields) a saved dish has empty: their names.
	function dishMissing(d) {
		var blank = function (v) { return v === null || v === undefined || String(v).trim() === ''; };
		var byGroup = on('price_groups') && d.price_group_id > 0;
		var list = [
			['category', state.cats.length > 0 && !d.category_id, T.category],
			['price', blank(d.price) && !byGroup && d.price_unit !== 'request', T.price],
			['description', !plain(d.description), T.description],
			['image', !d.image_id, T.image],
			['ingredients', blank(d.ingredients), T.ingredients],
			['min_qty', blank(d.min_qty), T.minQty],
			['dish_menus', state.menus.length > 0 && !(d.menu_ids && d.menu_ids.length), T.inMenus]
		];
		return list.filter(function (x) { return x[1] && need(x[0]); }).map(function (x) { return x[2]; });
	}

	function rowHtml(d, showCat) {
		var g = d.price_group_id ? groupById(d.price_group_id) : null;
		var miss = dishMissing(d);
		var flag = miss.length ? '<span class="cmm-req-flag" title="' + esc(sprintf(T.fillIn, miss.join(', '))) + '" aria-label="' + esc(sprintf(T.fillIn, miss.join(', '))) + '">⚠</span>' : '';
		var img = d.image_url
			? '<img src="' + esc(d.image_url) + '" alt="">'
			: '<span class="cmm-img__plus">+</span>';
		var priceCell;
		if (g) {
			priceCell = '<span class="cmm-group-price" title="' + esc(T.groupHelp) + '">' + esc(sprintf(T.usesGroup, g.name)) + (g.price !== null ? '<br><strong>' + esc(moneyText(g.price)) + '</strong>' : '') + '</span>';
		} else if (d.price_unit === 'request') {
			priceCell = '<span class="cmm-muted">' + esc(C.units.request || '') + '</span>';
		} else {
			priceCell = '<strong class="cmm-price-text">' + esc(moneyText(d.price)) + '</strong>';
		}
		var unit = d.price_unit === 'request' ? '' : esc(C.units[d.price_unit] || '');

		return '<tr class="cmm-grid-row' + (d.is_hidden ? ' is-hidden' : '') + '" data-id="' + d.id + '">' +
			(canSort() ? '<td class="cmm-col-drag"><span class="cmm-handle" title="' + esc(T.dragHint) + '">⠿</span></td>' : '') +
			'<td class="cmm-col-img cmm-open-cell"><span class="cmm-img">' + img + '</span></td>' +
			// The name is the keyboard way in (Tab → Enter); the other cells open the window on a click.
			'<td class="cmm-col-name cmm-open-cell"><button type="button" class="cmm-name-link" data-act="open" aria-label="' + esc(T.editDish + ': ' + d.name) + '">' + esc(d.name) + '</button>' + flag +
			(showCat ? '<small class="cmm-muted">' + esc(catPath(d.category_id)) + '</small>' : '') + '</td>' +
			'<td class="cmm-col-desc cmm-open-cell"><span class="cmm-desc-text">' +
			(plain(d.description) ? esc(plain(d.description)) : '<span class="cmm-muted">—</span>') + '</span></td>' +
			'<td class="cmm-col-price cmm-open-cell">' + priceCell + '</td>' +
			'<td class="cmm-col-unit cmm-open-cell">' + unit + '</td>' +
			'<td class="cmm-col-all cmm-open-cell">' + summary(d.allergens, C.allergens) + '</td>' +
			'<td class="cmm-col-tags cmm-open-cell">' + summary(d.diets, tagLabels()) + '</td>' +
			'<td class="cmm-col-vis cmm-open-cell"><span class="cmm-pill' + (d.is_hidden ? '' : ' cmm-pill--published') + '">' + esc(d.is_hidden ? T.hidden : T.visible) + '</span></td>' +
			'<td class="cmm-col-act"><div class="cmm-row-actions">' +
			'<button type="button" class="cmm-btn cmm-btn--small" data-act="copy">' + esc(T.copy) + '</button>' +
			'<button type="button" class="cmm-btn cmm-btn--small cmm-btn--danger" data-act="delete">' + esc(T.delete) + '</button>' +
			'</div></td></tr>';
	}

	function refreshRow(id) {
		var d = dishById(id);
		var $tr = $grid.find('tr.cmm-grid-row[data-id="' + id + '"]');
		if (!d || !$tr.length) { return; }
		var $new = $(rowHtml(d, !!state.query));
		$tr.replaceWith($new);
	}

	function flash($el) {
		$el.addClass('is-saved-flash');
		setTimeout(function () { $el.removeClass('is-saved-flash'); }, 900);
	}

	function saveDish(id, data, opts) {
		return req('/dishes/' + id, data).then(function (r) {
			replaceDish(r.dish);
			if (!opts || opts.refresh !== false) { refreshRow(id); }
			return r.dish;
		});
	}

	function moveDish(id, catId) {
		var d = dishById(id);
		if (!d || d.category_id === catId) { return; }
		saveDish(id, { category_id: catId }, { refresh: false }).then(function () {
			renderTree();
			renderGrid();
			setStatus('info', sprintf(T.moved, catId ? catPath(catId) : T.noCategory));
		});
	}

	// A click on a cell of a row (not on the drag handle or the action buttons) opens the dish window.
	$grid.on('click', 'td.cmm-open-cell', function (e) {
		if ($(e.target).closest('[data-act]').length) { return; }
		openDishWindow(Number($(this).closest('tr').attr('data-id')));
	});

	// Row buttons.
	$grid.on('click', '[data-act]', function () {
		var $b = $(this);
		var id = Number($b.closest('tr').attr('data-id'));
		var d = dishById(id);
		var act = $b.attr('data-act');
		if (!d) { return; }
		if (act === 'copy') {
			req('/dishes/' + id + '/copy', {}).then(function (r) {
				state.dishes = r.dishes;
				renderTree();
				renderGrid();
				var $row = $grid.find('tr[data-id="' + r.dish.id + '"]').addClass('is-new');
				if ($row[0]) { $row[0].scrollIntoView({ block: 'center' }); }
				setTimeout(function () { $row.removeClass('is-new'); }, 2000);
			});
		} else if (act === 'delete') {
			if (!window.confirm(sprintf(T.confirmDelete, d.name))) { return; }
			req('/dishes/' + id + '/delete', {}).then(function () {
				state.dishes = state.dishes.filter(function (x) { return x.id !== id; });
				renderTree();
				renderGrid();
			});
		} else if (act === 'open') {
			openDishWindow(id);
		} else if (act === 'image') {
			chooseImage(function (att) {
				saveDish(id, { image_id: att.id });
			});
		}
	});

	$(document).on('click', function (e) {
		if (!$pop.prop('hidden') && !$(e.target).closest('#cmm-popover').length) { $pop.prop('hidden', true); }
	});
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') {
			$pop.prop('hidden', true);
			closeDrawer();
		}
	});

	// Search.
	var searchTimer;
	$('#cmm-search').on('input', function () {
		var v = this.value;
		clearTimeout(searchTimer);
		searchTimer = setTimeout(function () {
			state.query = v;
			renderGrid();
		}, 150);
	});
	// “Search” button / Enter: search right away.
	$('#cmm-search-form').on('submit', function (e) {
		e.preventDefault();
		clearTimeout(searchTimer);
		state.query = $('#cmm-search').val();
		renderGrid();
	});

