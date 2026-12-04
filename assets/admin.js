/**
 * Restaurant Menu Manager – dishes & categories editor (spreadsheet-like).
 * Uses only WordPress-bundled libraries: jQuery UI sortable/droppable, wp.apiFetch, wp.media.
 */
(function ($) {
	'use strict';

	var C = window.CMM_ADMIN;
	var T = C.i18n;
	var api = window.wp.apiFetch;

	var state = { cats: [], dishes: [], groups: [], menus: [], current: 'all', query: '' };
	var pending = 0;
	var droppedOnCategory = false;

	var $tree = $('#cmm-cat-tree');
	var $grid = $('#cmm-grid');
	var $status = $('#cmm-status');
	var $drawer = $('#cmm-drawer');
	var $pop = $('#cmm-popover');

	/* ------------------------------------------------------------------ helpers */

	function esc(s) {
		return String(s === null || s === undefined ? '' : s)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}
	function fmt(n) {
		if (n === null || n === undefined || n === '') { return ''; }
		n = Number(n);
		return (Math.round(n) === n ? String(n) : n.toFixed(2)).replace('.', ',');
	}
	function sprintf(str, val) { return String(str).replace(/%[sd]/, val); }
	function norm(s) { return String(s || '').toLowerCase(); }

	function setStatus(kind, msg) {
		$status.removeClass('is-saving is-saved is-error');
		if (kind === 'saving') { $status.addClass('is-saving').text(T.saving); }
		if (kind === 'saved') { $status.addClass('is-saved').text('✓ ' + T.saved); }
		if (kind === 'error') { $status.addClass('is-error').text(msg || T.saveError); }
		if (kind === 'info') { $status.addClass('is-saved').text(msg); }
	}

	function req(path, data, method) {
		pending++;
		setStatus('saving');
		return api({ path: '/cmm/v1' + path, method: method || 'POST', data: data })
			.then(function (r) {
				pending--;
				if (!pending) { setStatus('saved'); }
				return r;
			})
			.catch(function (e) {
				pending--;
				setStatus('error', e && e.message ? e.message : T.saveError);
				throw e;
			});
	}

	/**
	 * Saving a form: spinner and “Saving…” on its submit button, the form locked
	 * (no second submit, also not with Enter) until the server answers. Returns
	 * the promise; on an error the button comes back so the user can try again.
	 */
	function busy($form, promise) {
		var $btn = $form.find('button[type="submit"]').first();
		if (!$btn.length && $form.attr('id')) { $btn = $('button[type="submit"][form="' + $form.attr('id') + '"]').first(); }
		var label = $btn.html();
		$form.data('cmmBusy', true).addClass('is-busy');
		$btn.prop('disabled', true).attr('aria-busy', 'true').html('<span class="cmm-spinner" aria-hidden="true"></span>' + esc(T.saving));
		var done = function () {
			$form.removeData('cmmBusy').removeClass('is-busy');
			$btn.prop('disabled', false).removeAttr('aria-busy').html(label);
		};
		promise.then(done, done);
		return promise;
	}
	function isBusy($form) {
		return !!$form.data('cmmBusy');
	}

	function dishById(id) {
		id = Number(id);
		for (var i = 0; i < state.dishes.length; i++) {
			if (state.dishes[i].id === id) { return state.dishes[i]; }
		}
		return null;
	}
	function catById(id) {
		id = Number(id);
		for (var i = 0; i < state.cats.length; i++) {
			if (state.cats[i].id === id) { return state.cats[i]; }
		}
		return null;
	}
	function groupById(id) {
		id = Number(id);
		for (var i = 0; i < state.groups.length; i++) {
			if (state.groups[i].id === id) { return state.groups[i]; }
		}
		return null;
	}
	function replaceDish(d) {
		for (var i = 0; i < state.dishes.length; i++) {
			if (state.dishes[i].id === d.id) { state.dishes[i] = d; return; }
		}
		state.dishes.push(d);
	}
	function catPath(id) {
		var c = catById(id);
		if (!c) { return T.noCategory; }
		var p = c.parent_id ? catById(c.parent_id) : null;
		return p ? p.name + ' › ' + c.name : c.name;
	}
	function sortDishes(list) {
		return list.slice().sort(function (a, b) { return a.sort_order - b.sort_order || a.id - b.id; });
	}

	/* ------------------------------------------------------------------ load */

	function load() {
		// The first time the data came with the page itself.
		var first = C.initial;
		C.initial = null;
		return (first ? Promise.resolve(first) : api({ path: '/cmm/v1/admin/data' })).then(function (r) {
			state.cats = r.categories;
			state.dishes = r.dishes;
			state.groups = r.price_groups;
			state.menus = r.menus;
			if (C.page === 'cmm-menus') {
				initMenusPage();
				return;
			}
			renderTree();
			renderGrid();
		}).catch(function (e) {
			$tree.text(e && e.message ? e.message : T.saveError);
		});
	}

	/* ------------------------------------------------------------------ category tree */

	function countIn(catId) {
		return state.dishes.filter(function (d) { return d.category_id === catId; }).length;
	}

	function renderTree() {
		var tops = state.cats.filter(function (c) { return c.depth === 0; });
		var html = '<ul class="cmm-tree">';
		html += '<li class="cmm-tree__item" data-id="all"><div class="cmm-tree__row' + (state.current === 'all' ? ' is-active' : '') + '" data-select="all">' +
			'<span class="cmm-tree__name">' + esc(T.allDishes) + '</span><span class="cmm-tree__count">' + state.dishes.length + '</span></div></li>';
		html += '</ul><ul class="cmm-tree cmm-tree--top">';
		tops.forEach(function (c) {
			html += treeItem(c);
		});
		html += '</ul>';
		var orphans = state.dishes.filter(function (d) { return !d.category_id || !catById(d.category_id); }).length;
		if (orphans) {
			html += '<ul class="cmm-tree"><li class="cmm-tree__item" data-id="0"><div class="cmm-tree__row cmm-drop' + (state.current === 0 ? ' is-active' : '') + '" data-select="0" data-drop="0">' +
				'<span class="cmm-tree__name">' + esc(T.noCategory) + '</span><span class="cmm-tree__count">' + orphans + '</span></div></li></ul>';
		}
		$tree.html(html);
		applyStart();

		$tree.find('.cmm-tree--top').sortable({
			items: '> li', handle: '> .cmm-tree__row .cmm-handle', axis: 'y', update: saveCatOrder
		});
		$tree.find('.cmm-tree--sub').sortable({
			items: '> li', handle: '.cmm-handle', axis: 'y', update: saveCatOrder
		});
		$tree.find('.cmm-drop').droppable({
			accept: '.cmm-grid-row',
			tolerance: 'pointer',
			hoverClass: 'is-drop-target',
			drop: function (e, ui) {
				droppedOnCategory = true;
				var id = Number(ui.draggable.attr('data-id'));
				var cat = Number($(this).attr('data-drop'));
				moveDish(id, cat);
			}
		});
	}

	function treeItem(c) {
		var kids = state.cats.filter(function (k) { return k.parent_id === c.id && k.depth === 1; });
		var html = '<li class="cmm-tree__item" data-id="' + c.id + '">';
		html += '<div class="cmm-tree__row cmm-drop' + (state.current === c.id ? ' is-active' : '') + (c.is_hidden ? ' is-hidden' : '') + '" data-select="' + c.id + '" data-drop="' + c.id + '">' +
			'<span class="cmm-handle" title="' + esc(T.colDrag) + '">⠿</span>' +
			'<span class="cmm-tree__name">' + esc(c.name) + (c.is_hidden ? ' <em>(' + esc(T.hiddenTag) + ')</em>' : '') + '</span>' +
			'<span class="cmm-tree__count">' + countIn(c.id) + '</span></div>';
		html += '<ul class="cmm-tree cmm-tree--sub">';
		kids.forEach(function (k) {
			html += '<li class="cmm-tree__item" data-id="' + k.id + '"><div class="cmm-tree__row cmm-tree__row--sub cmm-drop' + (state.current === k.id ? ' is-active' : '') + (k.is_hidden ? ' is-hidden' : '') + '" data-select="' + k.id + '" data-drop="' + k.id + '">' +
				'<span class="cmm-handle" title="' + esc(T.colDrag) + '">⠿</span>' +
				'<span class="cmm-tree__name">' + esc(k.name) + (k.is_hidden ? ' <em>(' + esc(T.hiddenTag) + ')</em>' : '') + '</span>' +
				'<span class="cmm-tree__count">' + countIn(k.id) + '</span></div></li>';
		});
		html += '</ul></li>';
		return html;
	}

	function saveCatOrder() {
		var items = [];
		$tree.find('.cmm-tree--top > li').each(function () {
			var id = Number($(this).attr('data-id'));
			items.push({ id: id, parent_id: 0 });
			$(this).find('.cmm-tree--sub > li').each(function () {
				items.push({ id: Number($(this).attr('data-id')), parent_id: id });
			});
		});
		req('/categories/order', { items: items }).then(function (r) {
			state.cats = r.categories;
		});
	}

	$tree.on('click', '[data-select]', function (e) {
		if ($(e.target).hasClass('cmm-handle')) { return; }
		var v = $(this).attr('data-select');
		state.current = v === 'all' ? 'all' : Number(v);
		state.query = '';
		$('#cmm-search').val('');
		renderTree();
		renderGrid();
	});

	$('#cmm-add-cat').on('click', function () {
		openCategory(0, 0);
	});

	$('#cmm-edit-cat').on('click', function () {
		if (typeof state.current === 'number' && state.current > 0) { openCategory(state.current); }
	});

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
		return $.extend({}, C.diets, C.badges);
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
			['price_child', blank(d.price_child), T.priceChild],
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
			'<td class="cmm-col-tags cmm-open-cell">' + summary(d.diets.concat(d.badges), tagLabels()) + '</td>' +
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
		var advanced = !!(d && ((on('recommend') && hasRecs) || (on('badges') && d.badges.length) || (on('price_from') && d.price_from) ||
			(on('price_child') && d.price_child !== null) || (on('min_qty') && d.min_qty !== null) || (on('price_groups') && d.price_group_id) ||
			(on('dish_season') && (d.available_from || d.available_to)) || (on('addons') && d.addons && d.addons.length)));
		var canRecommend = hasRecs || state.dishes.some(function (x) { return x.id !== id; });
		// Anything to show under “Advanced” (of the features turned on)?
		var advAny = ['price_from', 'price_child', 'min_qty', 'price_groups', 'badges', 'dish_season', 'addons', 'dish_menus'].some(on) ||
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
				// Diets belong to the dish; badges like “Popular” are under “Advanced”.
				feat('diets', field(T.diet, checks('diets', C.diets, d && d.diets, 'cmm-checks--diets'))) +
				feat('allergens', field(T.colAllergens, checks('allergens', C.allergens, d && d.allergens) + allergenHintHtml())), 'cmm-box--allergens cmm-area-allergens') +
			'</div></div>' +

			// Across the whole width, closed unless in use: everything else about the dish.
			// Every feature in it turned off (Settings → General): no switch, the block stays
			// closed (its hidden fields keep their values when saving).
			(advAny ? switchHtml('advanced', T.advanced, advanced) : '') +
			'<div class="cmm-advanced"' + (advanced ? '' : ' hidden') + '>' +
				'<div class="cmm-adv-grid">' +
					featBox(['price_from', 'price_child', 'min_qty', 'price_groups'],
						feat('price_from', '<label class="cmm-check"><input type="checkbox" name="price_from" value="1"' + (d && d.price_from ? ' checked' : '') + '> ' + esc(T.priceFrom) + '</label>') +
						'<div class="cmm-row">' +
							feat('price_child', field(T.priceChild, moneyInput('price_child', d ? fmt(d.price_child) : '', T.priceChild))) +
							feat('min_qty', field(T.minQty, '<input type="text" inputmode="decimal" name="min_qty" value="' + esc(d ? fmt(d.min_qty) : '') + '">')) +
						'</div>' +
						feat('price_groups', field(T.priceGroup, '<select name="price_group_id">' + groupOpts + '</select>', T.groupHelp))) +
					featBox(['badges', 'dish_season'],
						feat('badges', field(T.colTags, checks('badges', C.badges, d && d.badges))) +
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
				['price_child', $form.find('[name="price_child"]'), T.priceChild],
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
				badges: checked('badges'),
				price_from: $form.find('[name="price_from"]').is(':checked') ? 1 : 0,
				price_child: $form.find('[name="price_child"]').val(),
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
				price_child: blank(data.price_child),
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

	/* ------------------------------------------------------------------ media */

	function chooseImage(cb) {
		var frame = window.wp.media({ title: T.chooseImage, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			cb(frame.state().get('selection').first().toJSON());
		});
		frame.open();
	}

	/**
	 * Image tile (category window): an empty square with a camera and “+”;
	 * with a photo the photo fills it (“Change” on hover) and × removes it.
	 * The whole square is one button that opens the media library.
	 */
	function imageFieldHtml(imageId, url) {
		return '<div class="cmm-image-field cmm-tile' + (url ? ' has-image' : '') + '">' +
			'<button type="button" class="cmm-tile__btn" data-img="choose" aria-label="' + esc(url ? T.changeImage : T.addPhoto) + '">' +
				'<span class="cmm-image-preview">' + (url ? '<img src="' + esc(url) + '" alt="">' : '') + '</span>' +
				'<span class="cmm-tile__empty" aria-hidden="true">' +
					'<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>' +
					'<span class="cmm-tile__label">' + esc(T.addPhoto) + '</span>' +
				'</span>' +
				'<span class="cmm-tile__change" aria-hidden="true">' + esc(T.changeImage) + '</span>' +
			'</button>' +
			'<button type="button" class="cmm-tile__remove" data-img="remove" aria-label="' + esc(T.removeImage) + '" title="' + esc(T.removeImage) + '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' +
			'<input type="hidden" name="image_id" value="' + (Number(imageId) || 0) + '">' +
			'</div>';
	}
	/** Price field with the currency from the settings inside it (before or after, as in Settings → Prices). */
	function moneyInput(name, value, label) {
		var unit = '<span class="cmm-money__unit" aria-hidden="true">' + esc(C.currency) + '</span>';
		return '<span class="cmm-money' + (C.currencyBefore ? ' cmm-money--before' : '') + '">' + (C.currencyBefore ? unit : '') +
			'<input type="text" inputmode="decimal" name="' + esc(name) + '" value="' + esc(value || '') + '" aria-label="' + esc(label + ', ' + C.currency) + '">' +
			(C.currencyBefore ? '' : unit) + '</span>';
	}

	/** Note under the allergens: which regulation, with a link to it (new tab). */
	function allergenHintHtml() {
		return '<p class="cmm-hint">' + esc(T.allergenHint) + ' <a href="' + esc(T.allergenUrl) + '" target="_blank" rel="noopener noreferrer">' +
			esc(T.allergenLink) + '<span class="screen-reader-text"> ' + esc(T.newTab) + '</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a></p>';
	}

	/** On/off switch (a checkbox with role="switch"), e.g. “Advanced”. */
	/** “Show on the website” switch at the top of a window (on = visible). */
	function visibleSwitchHtml(on) {
		return '<label class="cmm-switch cmm-switch--visible"><input type="checkbox" role="switch" name="visible" value="1"' + (on ? ' checked' : '') + '>' +
			'<span class="cmm-switch__track" aria-hidden="true"></span><span class="cmm-switch__label">' + esc(T.showOnSite) + '</span></label>';
	}

	// Settings → General → Features: is a feature on (C.feat; unknown: on).
	function on(key) {
		return !(C.feat && C.feat[key] === false);
	}
	// A field of a feature: as it is when on; off – hidden but kept in the form, so saving keeps its value.
	function feat(key, html) {
		return on(key) ? html : '<div class="cmm-feat-off" hidden>' + html + '</div>';
	}
	// A box of fields of some features: hidden as a whole when all of them are off.
	function featBox(keys, inner, cls) {
		var any = keys.some(on);
		return '<div class="cmm-box' + (cls ? ' ' + cls : '') + '"' + (any ? '' : ' hidden') + '>' + inner + '</div>';
	}
	// Settings → General → Dish fields / Menu fields: must this field be filled in (C.req)?
	function need(key) {
		return !!(C.req && C.req[key]);
	}
	/**
	 * Before saving a window: the required fields left empty get a red frame and
	 * are listed over the buttons; returns false then. list: [ [empty?, key, $field, label] ].
	 */
	function checkRequired($form, $bar, list) {
		$form.find('.is-invalid').removeClass('is-invalid');
		$bar.prev('.cmm-req-msg').remove();
		var miss = [], $first = null;
		list.forEach(function (x) {
			if (!x[0] || !need(x[1])) { return; }
			miss.push(x[3]);
			var $f = x[2].first().closest('.cmm-inline-field, .cmm-field, .cmm-box').addClass('is-invalid');
			if (!$first) { $first = $f; }
		});
		if (!miss.length) { return true; }
		// A field under the closed “Advanced”: open it.
		if ($first.closest('.cmm-advanced').prop('hidden')) { $form.find('[data-switch="advanced"]').prop('checked', true).trigger('change'); }
		$('<p class="cmm-req-msg" role="alert"></p>').text(sprintf(T.fillIn, miss.join(', '))).insertBefore($bar);
		$first[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
		return false;
	}
	// The required fields get a red star (their field or box).
	function markRequired(list) {
		list.forEach(function (x) {
			if (need(x[0])) { x[1].first().closest('.cmm-inline-field, .cmm-field, .cmm-box').addClass('is-required'); }
		});
	}

	function switchHtml(key, label, on) {
		return '<label class="cmm-switch"><input type="checkbox" role="switch" data-switch="' + esc(key) + '"' + (on ? ' checked' : '') + '>' +
			'<span class="cmm-switch__track" aria-hidden="true"></span><span class="cmm-switch__label">' + esc(label) + '</span></label>';
	}
	function bindImageField($body) {
		$body.on('click', '[data-img]', function () {
			var $f = $(this).closest('.cmm-image-field');
			var set = function (id, url) {
				$f.find('input').val(id);
				$f.find('.cmm-image-preview').html(url ? '<img src="' + esc(url) + '" alt="">' : '');
				$f.toggleClass('has-image', !!url);
				$f.find('.cmm-tile__btn').attr('aria-label', url ? T.changeImage : T.addPhoto);
			};
			if ($(this).attr('data-img') === 'remove') {
				set(0, '');
				$f.find('.cmm-tile__btn').trigger('focus');
				return;
			}
			chooseImage(function (att) {
				var sizes = att.sizes || {};
				var url = sizes.medium ? sizes.medium.url : (sizes.thumbnail ? sizes.thumbnail.url : att.url);
				set(att.id, url);
			});
		});
	}

	/* ------------------------------------------------------------------ drawer */

	/* --- rich text editor (WordPress TinyMCE) for descriptions --- */
	var editorSeq = 0;

	// height: of the editing area in px (default 220).
	function editorField(value, height) {
		var id = 'cmmeditor' + (++editorSeq);
		return { id: id, html: '<textarea id="' + id + '" class="cmm-editor" rows="8" data-height="' + (Number(height) || 220) + '">' + esc(value) + '</textarea>' };
	}
	function startEditors() {
		$drawer.find('textarea.cmm-editor').each(function () {
			window.wp.editor.initialize(this.id, {
				tinymce: $.extend({}, C.editor, { height: Number(this.getAttribute('data-height')) || 220 }),
				quicktags: true,
				mediaButtons: false // "Insert image" is in the toolbar (tinymce-media.js).
			});
		});
	}
	function removeEditors() {
		$drawer.find('textarea.cmm-editor').each(function () {
			if (window.wp && window.wp.editor) { window.wp.editor.remove(this.id); }
		});
	}
	function editorValue(id) {
		return window.wp.editor.getContent(id);
	}
	/** Plain text of HTML without running or loading anything in it. */
	function plain(html) {
		if (!html) { return ''; }
		var doc = new window.DOMParser().parseFromString(String(html), 'text/html');
		return (doc.body.textContent || '').replace(/\s+/g, ' ').trim();
	}

	// modal: a window in the middle of the screen instead of the panel on the right.
	function openDrawer(title, $body, modal) {
		removeEditors();
		$(document).off('tinymce-editor-init.cmmfit tinymce-editor-init.cmmdirty');
		$(window).off('resize.cmmfit');
		$drawer.toggleClass('cmm-drawer--modal', !!modal).toggleClass('cmm-drawer--wide', modal === 'wide');
		$drawer.find('#cmm-drawer-title').text(title);
		$drawer.find('.cmm-drawer__body').empty().append($body);
		$drawer.prop('hidden', false);
		$('body').addClass('cmm-drawer-open');
		// The text editor grows the window a moment after it opens (slowest the
		// first time after a page load). A window in the middle would jump, so it
		// stays invisible until the editors are ready (or 0.8 s at most).
		var pending = modal ? $body.find('textarea.cmm-editor').length : 0;
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal');
		if (pending) {
			$drawer.addClass('is-loading');
			$(document).on('tinymce-editor-init.cmmreveal', function () {
				if (--pending <= 0) { reveal(); }
			});
			revealTimer = setTimeout(reveal, 800);
		} else {
			$drawer.removeClass('is-loading');
		}
		startEditors();
		setTimeout(function () { $drawer.find('input:not([type=hidden]), select').first().trigger('focus'); }, 50);
	}
	var revealTimer;
	function reveal() {
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal');
		// Next frame: the editor has its final height before the window shows.
		window.requestAnimationFrame(function () { $drawer.removeClass('is-loading'); });
	}
	function closeDrawer() {
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal tinymce-editor-init.cmmfit tinymce-editor-init.cmmdirty');
		$(window).off('resize.cmmfit');
		$drawer.removeClass('is-loading');
		removeEditors();
		$drawer.prop('hidden', true);
		$('body').removeClass('cmm-drawer-open');
	}
	$drawer.on('click', '[data-close]', closeDrawer);

	function field(label, inner, help) {
		return '<div class="cmm-field"><label>' + esc(label) + '</label>' + inner + (help ? '<p class="cmm-hint">' + esc(help) + '</p>' : '') + '</div>';
	}

	function catOptions(selected, allowNone) {
		var html = allowNone ? '<option value="0">' + esc(T.noCategory) + '</option>' : '';
		state.cats.forEach(function (c) {
			html += '<option value="' + c.id + '"' + (c.id === selected ? ' selected' : '') + '>' + (c.depth ? '— ' : '') + esc(c.name) + '</option>';
		});
		return html;
	}

	/** Searchable checklist of dishes. */
	function dishPicker(name, selected, excludeId) {
		var html = '<div class="cmm-picker" data-name="' + name + '"><input type="search" class="cmm-picker__q" placeholder="' + esc(T.filter) + '"><div class="cmm-picker__list">';
		sortDishes(state.dishes).forEach(function (d) {
			if (d.id === excludeId) { return; }
			html += '<label class="cmm-check" data-q="' + esc(norm(d.name + ' ' + catPath(d.category_id))) + '"><input type="checkbox" value="' + d.id + '"' + (selected.indexOf(d.id) !== -1 ? ' checked' : '') + '> ' + esc(d.name) + ' <small class="cmm-muted">' + esc(catPath(d.category_id)) + '</small></label>';
		});
		return html + '</div></div>';
	}
	$drawer.on('input', '.cmm-picker__q', function () {
		var q = norm(this.value);
		$(this).siblings('.cmm-picker__list').find('label').each(function () {
			this.hidden = q !== '' && this.getAttribute('data-q').indexOf(q) === -1;
		});
	});
	function pickerValue($root, name) {
		return $root.find('.cmm-picker[data-name="' + name + '"] input:checked').map(function () { return Number(this.value); }).get();
	}

	function addonRow(a) {
		a = a || { name: '', price: '', per: 'unit' };
		return '<div class="cmm-addon">' +
			'<input type="text" class="cmm-addon__name" value="' + esc(a.name) + '" placeholder="' + esc(T.addonName) + '">' +
			'<input type="text" inputmode="decimal" class="cmm-addon__price small-text" value="' + esc(fmt(a.price)) + '" placeholder="' + esc(T.addonPrice) + '">' +
			'<select class="cmm-addon__per"><option value="unit"' + (a.per !== 'order' ? ' selected' : '') + '>' + esc(T.perUnit) + '</option><option value="order"' + (a.per === 'order' ? ' selected' : '') + '>' + esc(T.perOrder) + '</option></select>' +
			'<button type="button" class="cmm-btn cmm-btn--small cmm-btn--danger cmm-addon__del" aria-label="' + esc(T.delete) + '">×</button></div>';
	}

	function loadHistory(id, $body) {
		api({ path: '/cmm/v1/dishes/' + id + '/history' }).then(function (r) { renderHistory(r, $body); });
	}

	function renderHistory(r, $body) {
		var $h = $body.find('.cmm-history');
		if (!r.history.length) {
			$h.html('<p class="cmm-hint">' + esc(T.noHistory) + '</p>');
		} else {
			var html = '<div class="cmm-table-scroll"><table class="widefat striped"><thead><tr><th>' + esc(T.date) + '</th><th>' + esc(T.price) + '</th><th>' + esc(T.old) + '</th><th>' + esc(T.new) + '</th><th>' + esc(T.who) + '</th><th>' + esc(T.source) + '</th></tr></thead><tbody>';
			r.history.forEach(function (h) {
				html += '<tr><td>' + esc(h.date) + '</td><td>' + esc(h.field) + '</td><td>' + esc(h.old) + '</td><td><strong>' + esc(h.new) + '</strong></td><td>' + esc(h.user) + '</td><td>' + esc(h.source) + '</td></tr>';
			});
			$h.html(html + '</tbody></table></div>');
		}
		var $p = $body.find('.cmm-pending');
		if (r.pending.length) {
			var ph = '<h4>' + esc(T.planned) + '</h4><ul>';
			r.pending.forEach(function (p) { ph += '<li><strong>' + esc(p.date) + '</strong> – ' + esc(p.change) + ' <small class="cmm-muted">(' + esc(p.scope) + ')</small></li>'; });
			$p.html(ph + '</ul>');
		} else {
			$p.empty();
		}
	}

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

	/* ------------------------------------------------------------------ menu window (menus page) */

	// The cards on the menus page are drawn by PHP; “New menu”, “Edit” and the
	// menu names open this window. Before the data is loaded the links still
	// work: they lead to ?action=new / ?action=edit&menu=…, which opens the
	// window after loading (also used after “Clone”).
	function initMenusPage() {
		$(document).on('click', '[data-menu-open]', function (e) {
			e.preventDefault();
			openMenu(Number($(this).attr('data-menu-open')) || 0);
		});
		var q = new URLSearchParams(window.location.search);
		if (q.get('action') === 'new') {
			openMenu(0);
		} else if (q.get('action') === 'edit' && q.get('menu')) {
			openMenu(Number(q.get('menu')));
		}
		if (q.get('action') && window.history.replaceState) {
			q.delete('action');
			q.delete('menu');
			window.history.replaceState(null, '', window.location.pathname + '?' + q.toString());
		}
	}

	function openMenu(id) {
		if (!id) {
			showMenuWindow(null);
			return;
		}
		// The menus came with the page: open at once (the page is reloaded after a save).
		if (C.menusFull && C.menusFull[id]) {
			showMenuWindow(JSON.parse(JSON.stringify(C.menusFull[id])));
			return;
		}
		api({ path: '/cmm/v1/menus/' + id }).then(showMenuWindow).catch(function (e) {
			window.alert(e && e.message ? e.message : T.menuNotFound);
		});
	}

	/** Price of a dish as on its row in the dishes table (price group applied): the amount, the unit under it. */
	function dishPriceHtml(d) {
		var g = d.price_group_id ? groupById(d.price_group_id) : null;
		var unit = g ? g.price_unit : d.price_unit;
		if (unit === 'request') { return '<span class="cmm-pick__unit">' + esc(C.units.request || '') + '</span>'; }
		return '<strong>' + esc(moneyText(g ? g.price : d.price)) + '</strong>' +
			(C.units[unit] ? '<span class="cmm-pick__unit">' + esc(C.units[unit]) + '</span>' : '');
	}

	/**
	 * Dishes of the menu: categories as an accordion (one open at a time),
	 * each dish with its photo, price and an own price for this menu.
	 * The first category with chosen dishes is open (else the first one).
	 */
	function menuDishPicker(items) {
		var byCat = {};
		sortDishes(state.dishes).forEach(function (d) {
			var key = d.category_id && catById(d.category_id) ? d.category_id : 0;
			(byCat[key] = byCat[key] || []).push(d);
		});
		var groups = [];
		state.cats.forEach(function (c) {
			if (byCat[c.id]) {
				groups.push({ title: c.name + (c.is_hidden ? ' (' + T.hiddenTag + ')' : ''), depth: c.depth, list: byCat[c.id] });
			}
		});
		if (byCat[0]) { groups.push({ title: T.noCategory, depth: 0, list: byCat[0] }); }
		if (!groups.length) {
			return '<p>' + esc(T.noDishesYet) + ' <a href="' + esc(C.dishesUrl) + '">' + esc(T.addDishes) + '</a></p>';
		}
		var has = function (id) { return Object.prototype.hasOwnProperty.call(items, String(id)); };
		var open = 0;
		for (var i = 0; i < groups.length; i++) {
			if (groups[i].list.some(function (d) { return has(d.id); })) { open = i; break; }
		}
		var html = '<input type="search" class="cmm-filter-dishes cmm-menu-pick__q" placeholder="' + esc(T.findDish) + '" aria-label="' + esc(T.findDish) + '"><div class="cmm-pick cmm-pick--accordion">';
		groups.forEach(function (g, gi) {
			var chosen = g.list.filter(function (d) { return has(d.id); }).length;
			var isOpen = gi === open;
			var bodyId = 'cmm-pick-body-' + editorSeq + '-' + gi;
			html += '<div class="cmm-pick__group' + (isOpen ? ' is-open' : '') + '">' +
				'<div class="cmm-pick__head cmm-pick__cat--d' + g.depth + '">' +
					'<input type="checkbox" class="cmm-pick-all" aria-label="' + esc(g.title) + '"' + (chosen === g.list.length ? ' checked' : '') + '>' +
					'<button type="button" class="cmm-pick__toggle" aria-expanded="' + (isOpen ? 'true' : 'false') + '" aria-controls="' + bodyId + '">' +
						'<span class="cmm-pick__title">' + esc(g.title) + '</span>' +
						'<span class="cmm-pick__count">' + chosen + ' / ' + g.list.length + '</span>' +
						'<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>' +
					'</button>' +
				'</div>' +
				'<div class="cmm-pick__body" id="' + bodyId + '"' + (isOpen ? '' : ' hidden') + '><table class="cmm-pick__table"><tbody>';
			g.list.forEach(function (d) {
				var on = has(d.id);
				var own = on && items[d.id] !== null ? fmt(items[d.id]) : '';
				html += '<tr class="cmm-pick__row' + (d.is_hidden ? ' is-hidden' : '') + '" data-name="' + esc(norm(d.name)) + '">' +
					'<td class="cmm-pick__check"><input type="checkbox" id="cmm-md-' + d.id + '" value="' + d.id + '"' + (on ? ' checked' : '') + '></td>' +
					'<td class="cmm-pick__img">' + (d.image_url ? '<img src="' + esc(d.image_url) + '" alt="" loading="lazy">' : '<span aria-hidden="true"></span>') + '</td>' +
					'<td><label for="cmm-md-' + d.id + '">' + esc(d.name) + (d.is_hidden ? ' <em>(' + esc(T.hiddenTag) + ')</em>' : '') + '</label></td>' +
					'<td class="cmm-pick__price">' + dishPriceHtml(d) + '</td>' +
					// Same field as the prices in the dish window: the currency from the settings inside it.
					'<td class="cmm-pick__override">' + moneyInput('own_' + d.id, own, T.ownPriceLabel + ': ' + d.name)
						.replace('<input ', '<input data-own="' + d.id + '" placeholder="' + esc(T.ownPrice) + '" ') + '</td>' +
					'</tr>';
			});
			html += '</tbody></table></div></div>';
		});
		return html + '</div>';
	}

	/** Accordion, counts and search of menuDishPicker() inside $root. */
	function bindMenuDishPicker($root) {
		var $groups = $root.find('.cmm-pick__group');
		// animate: a short slide (clicks on a category); searching changes at once.
		var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var setOpen = function ($g, on, animate) {
			var $body = $g.find('.cmm-pick__body');
			$g.toggleClass('is-open', on);
			$g.find('.cmm-pick__toggle').attr('aria-expanded', on ? 'true' : 'false');
			$body.stop(true, true);
			if (!animate || still) {
				$body.css('display', '').prop('hidden', !on);
				return;
			}
			if (on) {
				$body.hide().prop('hidden', false).slideDown(200, function () { $body.css('display', ''); });
			} else if (!$body.prop('hidden')) {
				$body.slideUp(180, function () { $body.prop('hidden', true).css('display', ''); });
			}
		};
		var refresh = function ($g) {
			var $boxes = $g.find('.cmm-pick__check input');
			var chosen = $boxes.filter(':checked').length;
			$g.find('.cmm-pick__count').text(chosen + ' / ' + $boxes.length);
			$g.find('.cmm-pick-all').prop({ checked: chosen === $boxes.length, indeterminate: chosen > 0 && chosen < $boxes.length });
		};
		$groups.each(function () { refresh($(this)); });

		// One category open at a time; a click on the open one closes it.
		$root.on('click', '.cmm-pick__toggle', function () {
			var $g = $(this).closest('.cmm-pick__group');
			var on = !$g.hasClass('is-open');
			$groups.not($g).each(function () { setOpen($(this), false, true); });
			setOpen($g, on, true);
		});
		// Counts (the “all” box itself is handled in admin-common.js).
		$root.on('change', '.cmm-pick__check input, .cmm-pick-all', function () {
			var $g = $(this).closest('.cmm-pick__group');
			// admin-common.js ticks the rows after this handler: count a moment later.
			setTimeout(function () { refresh($g); }, 0);
		});
		$root.on('input', '[data-own]', function () {
			var $g = $(this).closest('.cmm-pick__group');
			setTimeout(function () { refresh($g); }, 0);
		});

		// Search: every category with a match is open; empty field: back to one open.
		var remembered = null;
		$root.on('input', '.cmm-menu-pick__q', function () {
			var q = norm(this.value).trim();
			if (q && remembered === null) { remembered = $groups.filter('.is-open').first(); }
			$groups.each(function () {
				var $g = $(this);
				var any = false;
				$g.find('.cmm-pick__row').each(function () {
					var hit = !q || this.getAttribute('data-name').indexOf(q) !== -1;
					this.hidden = !hit;
					any = any || hit;
				});
				$g.prop('hidden', !!q && !any);
				if (q) { setOpen($g, any); }
			});
			if (!q && remembered !== null) {
				$groups.each(function () { setOpen($(this), false); });
				if (remembered.length) { setOpen(remembered, true); }
				remembered = null;
			}
		});
	}

	/**
	 * “Show inside the menu”: a menu can go inside another one (e.g. complex
	 * breakfasts inside “Breakfasts”). Two levels only: only menus of their own
	 * can be parents, and a menu that has menus inside it stays a menu of its own.
	 */
	function menuParentField(m) {
		var hasKids = !!m.id && state.menus.some(function (x) { return Number(x.parent_id) === Number(m.id); });
		var opts = '<option value="0">' + esc(T.ownMenu) + '</option>';
		state.menus.forEach(function (x) {
			if (Number(x.id) !== Number(m.id) && !Number(x.parent_id) && x.menu_type !== 'fixed') {
				opts += '<option value="' + x.id + '"' + (Number(x.id) === Number(m.parent_id) ? ' selected' : '') + '>' + esc(x.name) + '</option>';
			}
		});
		return field(T.insideMenu, '<select name="parent_id"' + (hasKids ? ' disabled' : '') + '>' + opts + '</select>', hasKids ? T.insideMenuHasKids : T.insideMenuHint);
	}

	// Menu window: like the dish window – large, in the middle, blocks in two
	// columns (the dishes on the right). Narrow screens: one column (admin.css).
	function showMenuWindow(m) {
		var isNew = !m;
		m = m || { id: 0, name: '', description: '', status: 'draft', menu_type: 'alacarte', fixed_price: null, fixed_price_child: null, min_persons: 0, active_from: '', active_to: '', items: {} };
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
					'<label class="cmm-inline-field"><span>' + esc(T.pricePerChild) + '</span>' + moneyInput('fixed_price_child', fmt(m.fixed_price_child), T.pricePerChild) + '</label>' +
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
				fixed_price_child: val('fixed_price_child'),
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

	load();
})(jQuery);
