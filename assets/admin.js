/**
 * Catering Menu Manager – dishes & categories editor (spreadsheet-like).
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
		return api({ path: '/cmm/v1/admin/data' }).then(function (r) {
			state.cats = r.categories;
			state.dishes = r.dishes;
			state.groups = r.price_groups;
			state.menus = r.menus;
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
		req('/categories', { name: T.newCategory, parent_id: 0 }).then(function (r) {
			state.cats = r.categories;
			state.current = r.category.id;
			renderTree();
			renderGrid();
			openCategory(r.category.id);
		});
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

	function renderGrid() {
		var list = visibleDishes();
		var title;
		if (state.query) { title = sprintf(T.searchResults, state.query); }
		else if (state.current === 'all') { title = T.allDishes; }
		else if (state.current === 0) { title = T.noCategory; }
		else { title = catPath(state.current); }
		$('#cmm-grid-title').text(title);
		$('#cmm-edit-cat').prop('hidden', !(typeof state.current === 'number' && state.current > 0) || !!state.query);
		$('#cmm-grid-hint').text(canSort() ? T.dragHint + ' ' + T.pasteHint : T.pasteHint);

		var head = '<tr>' +
			'<th class="cmm-col-drag"><span class="screen-reader-text">' + esc(T.colDrag) + '</span></th>' +
			'<th class="cmm-col-img">' + esc(T.colImage) + '</th>' +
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
				body += '<tr class="cmm-group-row"><th colspan="10">' + esc(catPath(d.category_id)) + '</th></tr>';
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
		if (!keys || !keys.length) { return '<span class="cmm-muted">' + esc(T.choose) + '</span>'; }
		return keys.map(function (k) { return '<span class="cmm-tag">' + esc(labels[k] || k) + '</span>'; }).join(' ');
	}

	function tagLabels() {
		return $.extend({}, C.diets, C.badges);
	}

	function rowHtml(d, showCat) {
		var g = d.price_group_id ? groupById(d.price_group_id) : null;
		var unitOpts = '';
		Object.keys(C.units).forEach(function (k) {
			unitOpts += '<option value="' + k + '"' + (k === d.price_unit ? ' selected' : '') + '>' + esc(C.units[k]) + '</option>';
		});
		var img = d.image_url
			? '<img src="' + esc(d.image_url) + '" alt="">'
			: '<span class="cmm-img__plus">+</span>';
		var priceCell = g
			? '<span class="cmm-group-price" title="' + esc(T.groupHelp) + '">' + esc(sprintf(T.usesGroup, g.name)) + (g.price !== null ? '<br><strong>' + esc(fmt(g.price)) + ' ' + esc(C.currency) + '</strong>' : '') + '</span>'
			: '<input type="text" inputmode="decimal" class="cmm-cell cmm-cell--price" data-field="price" value="' + esc(fmt(d.price)) + '" aria-label="' + esc(T.colPrice) + '"' + (d.price_unit === 'request' ? ' disabled' : '') + '>';

		return '<tr class="cmm-grid-row' + (d.is_hidden ? ' is-hidden' : '') + '" data-id="' + d.id + '">' +
			'<td class="cmm-col-drag">' + (canSort() ? '<span class="cmm-handle" title="' + esc(T.colDrag) + '">⠿</span>' : '') + '</td>' +
			'<td class="cmm-col-img"><button type="button" class="cmm-img" data-act="image" aria-label="' + esc(T.chooseImage) + '">' + img + '</button></td>' +
			'<td class="cmm-col-name"><input type="text" class="cmm-cell cmm-cell--name" data-field="name" value="' + esc(d.name) + '" aria-label="' + esc(T.colName) + '">' +
			(showCat ? '<small class="cmm-muted">' + esc(catPath(d.category_id)) + '</small>' : '') + '</td>' +
			'<td class="cmm-col-desc"><button type="button" class="cmm-desc-btn" data-act="desc" aria-label="' + esc(T.colDesc) + '">' +
			(plain(d.description) ? esc(plain(d.description)) : '<span class="cmm-muted">' + esc(T.writeDesc) + '</span>') + '</button></td>' +
			'<td class="cmm-col-price">' + priceCell + '</td>' +
			'<td class="cmm-col-unit"><select class="cmm-cell" data-field="price_unit" aria-label="' + esc(T.colUnit) + '"' + (g ? ' disabled' : '') + '>' + unitOpts + '</select></td>' +
			'<td class="cmm-col-all"><button type="button" class="cmm-pick-btn" data-pick="allergens">' + summary(d.allergens, C.allergens) + '</button></td>' +
			'<td class="cmm-col-tags"><button type="button" class="cmm-pick-btn" data-pick="tags">' + summary(d.diets.concat(d.badges), tagLabels()) + '</button></td>' +
			'<td class="cmm-col-vis"><button type="button" class="cmm-toggle' + (d.is_hidden ? '' : ' is-on') + '" data-act="visible" aria-pressed="' + (d.is_hidden ? 'false' : 'true') + '">' + esc(d.is_hidden ? T.hidden : T.visible) + '</button></td>' +
			'<td class="cmm-col-act"><div class="cmm-row-actions">' +
			'<button type="button" class="cmm-btn cmm-btn--small" data-act="more">' + esc(T.more) + '</button>' +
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

	// Cell edits.
	$grid.on('change', '.cmm-cell', function () {
		var $c = $(this);
		var id = Number($c.closest('tr').attr('data-id'));
		var field = $c.attr('data-field');
		var value = $c.val();
		var data = {};
		data[field] = value;
		var refresh = field === 'price_unit';
		saveDish(id, data, { refresh: refresh }).then(function (d) {
			if (field === 'price') { $c.val(fmt(d.price)); }
			if (field === 'name' && !$c.val()) { $c.val(d.name); }
			flash(refresh ? $grid.find('tr[data-id="' + id + '"] [data-field="' + field + '"]') : $c);
		});
	});

	// Keyboard navigation: Enter / arrows move between rows like a spreadsheet.
	$grid.on('keydown', '.cmm-cell', function (e) {
		var $c = $(this);
		var isArea = this.tagName === 'TEXTAREA';
		var isSelect = this.tagName === 'SELECT';
		var dir = 0;
		if (e.key === 'Enter' && !isArea && !isSelect) { dir = e.shiftKey ? -1 : 1; }
		if (e.key === 'Enter' && isArea && (e.ctrlKey || e.metaKey)) { dir = 1; }
		if (!isArea && !isSelect && e.key === 'ArrowDown') { dir = 1; }
		if (!isArea && !isSelect && e.key === 'ArrowUp') { dir = -1; }
		if (!dir) { return; }
		e.preventDefault();
		var field = $c.attr('data-field');
		var $rows = $grid.find('tr.cmm-grid-row');
		var idx = $rows.index($c.closest('tr'));
		var $target = $rows.eq(idx + dir).find('[data-field="' + field + '"]');
		$c.trigger('change');
		if (idx + dir >= 0 && $target.length) {
			$target.trigger('focus');
			if ($target[0].select) { $target[0].select(); }
		}
	});

	// Paste several rows from Excel: columns name, description, price (starting at the pasted column).
	$grid.on('paste', '.cmm-cell--name, .cmm-cell--price', function (e) {
		var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text');
		if (!text || (text.indexOf('\t') === -1 && text.indexOf('\n') === -1)) { return; }
		var lines = text.replace(/\r/g, '').replace(/\n+$/, '').split('\n');
		if (lines.length < 2 && text.indexOf('\t') === -1) { return; }
		e.preventDefault();
		var order = ['name', 'description', 'price'];
		var start = order.indexOf($(this).attr('data-field'));
		var $rows = $grid.find('tr.cmm-grid-row');
		var idx = $rows.index($(this).closest('tr'));
		var catId = typeof state.current === 'number' ? state.current : 0;
		var rows = lines.map(function (line, i) {
			var cols = line.split('\t');
			var row = {};
			var $tr = $rows.eq(idx + i);
			if ($tr.length) { row.id = Number($tr.attr('data-id')); } else { row.category_id = catId; }
			cols.forEach(function (val, j) {
				var f = order[start + j];
				if (f) { row[f] = val.trim(); }
			});
			return row;
		});
		req('/dishes/bulk', { rows: rows }).then(function (r) {
			r.dishes.forEach(replaceDish);
			renderTree();
			renderGrid();
			setStatus('info', sprintf(T.pasted, r.dishes.length));
		});
	});

	// Row buttons.
	$grid.on('click', '[data-act]', function () {
		var $b = $(this);
		var id = Number($b.closest('tr').attr('data-id'));
		var d = dishById(id);
		var act = $b.attr('data-act');
		if (!d) { return; }
		if (act === 'visible') {
			saveDish(id, { is_hidden: d.is_hidden ? 0 : 1 });
		} else if (act === 'copy') {
			req('/dishes/' + id + '/copy', {}).then(function (r) {
				state.dishes = r.dishes;
				renderTree();
				renderGrid();
				var $n = $grid.find('tr[data-id="' + r.dish.id + '"] .cmm-cell--name');
				$n.trigger('focus');
				if ($n[0]) { $n[0].select(); }
			});
		} else if (act === 'delete') {
			if (!window.confirm(sprintf(T.confirmDelete, d.name))) { return; }
			req('/dishes/' + id + '/delete', {}).then(function () {
				state.dishes = state.dishes.filter(function (x) { return x.id !== id; });
				renderTree();
				renderGrid();
			});
		} else if (act === 'desc') {
			openDescription(id);
		} else if (act === 'more') {
			openDish(id);
		} else if (act === 'image') {
			chooseImage(function (att) {
				saveDish(id, { image_id: att.id });
			});
		}
	});

	// Allergen / tag picker popover.
	$grid.on('click', '.cmm-pick-btn', function (e) {
		e.stopPropagation();
		var $b = $(this);
		var id = Number($b.closest('tr').attr('data-id'));
		var d = dishById(id);
		var kind = $b.attr('data-pick');
		var labels = kind === 'allergens' ? C.allergens : tagLabels();
		var selected = kind === 'allergens' ? d.allergens : d.diets.concat(d.badges);
		var html = '<div class="cmm-popover__list">';
		Object.keys(labels).forEach(function (k) {
			html += '<label class="cmm-check"><input type="checkbox" value="' + k + '"' + (selected.indexOf(k) !== -1 ? ' checked' : '') + '> ' + esc(labels[k]) + '</label>';
		});
		html += '</div><button type="button" class="cmm-btn cmm-btn--primary cmm-btn--block" data-pop-close>' + esc(T.done) + '</button>';
		$pop.html(html).prop('hidden', false).data({ id: id, kind: kind });
		var off = $b.offset();
		var left = Math.min(off.left, $(window).width() - $pop.outerWidth() - 10);
		$pop.css({ top: off.top + $b.outerHeight() + 4, left: Math.max(10, left) });
		$pop.find('input').first().trigger('focus');
	});

	$pop.on('change', 'input', function () {
		var id = $pop.data('id');
		var kind = $pop.data('kind');
		var vals = $pop.find('input:checked').map(function () { return this.value; }).get();
		var data = {};
		if (kind === 'allergens') {
			data.allergens = vals;
		} else {
			data.diets = vals.filter(function (v) { return C.diets[v]; });
			data.badges = vals.filter(function (v) { return C.badges[v]; });
		}
		saveDish(id, data, { refresh: false }).then(function (d) {
			var $btn = $grid.find('tr[data-id="' + id + '"] [data-pick="' + kind + '"]');
			$btn.html(kind === 'allergens' ? summary(d.allergens, C.allergens) : summary(d.diets.concat(d.badges), tagLabels()));
			if (kind !== 'allergens') {
				// Vegan implies vegetarian (server side) – reflect it.
				$pop.find('input').each(function () { this.checked = d.diets.concat(d.badges).indexOf(this.value) !== -1; });
			}
		});
	});
	$pop.on('click', '[data-pop-close]', function () { $pop.prop('hidden', true); });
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

	// New dish.
	$('#cmm-add-dish').on('click', function () {
		var catId = typeof state.current === 'number' ? state.current : 0;
		if (state.query) {
			state.query = '';
			$('#cmm-search').val('');
		}
		req('/dishes', { name: T.newDish, category_id: catId, price_unit: 'person' }).then(function (r) {
			replaceDish(r.dish);
			if (state.current === 'all' && catId === 0) { state.current = 'all'; }
			renderTree();
			renderGrid();
			var $n = $grid.find('tr[data-id="' + r.dish.id + '"] .cmm-cell--name');
			if ($n.length) {
				$n[0].scrollIntoView({ block: 'center' });
				$n.trigger('focus');
				$n[0].select();
			}
		});
	});

	/* ------------------------------------------------------------------ media */

	function chooseImage(cb) {
		var frame = window.wp.media({ title: T.chooseImage, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			cb(frame.state().get('selection').first().toJSON());
		});
		frame.open();
	}

	/* ------------------------------------------------------------------ drawer */

	/* --- rich text editor (WordPress TinyMCE) for descriptions --- */
	var editorSeq = 0;

	function editorField(value) {
		var id = 'cmmeditor' + (++editorSeq);
		return { id: id, html: '<textarea id="' + id + '" class="cmm-editor" rows="8">' + esc(value) + '</textarea>' };
	}
	function startEditors() {
		$drawer.find('textarea.cmm-editor').each(function () {
			window.wp.editor.initialize(this.id, {
				tinymce: $.extend({}, C.editor, { height: 220 }),
				quicktags: true,
				mediaButtons: true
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

	function openDrawer(title, $body) {
		removeEditors();
		$drawer.find('#cmm-drawer-title').text(title);
		$drawer.find('.cmm-drawer__body').empty().append($body);
		$drawer.prop('hidden', false);
		$('body').addClass('cmm-drawer-open');
		startEditors();
		setTimeout(function () { $drawer.find('input:not([type=hidden]), select').first().trigger('focus'); }, 50);
	}
	function closeDrawer() {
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

	/** Only the description, from the table's description cell. */
	function openDescription(id) {
		var d = dishById(id);
		if (!d) { return; }
		var ed = editorField(d.description);
		var $body = $('<form class="cmm-desc-form">' + ed.html +
			'<div class="cmm-drawer__save"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(T.save) + '</button> ' +
			'<button type="button" class="cmm-btn cmm-btn--big" data-close>' + esc(T.cancel) + '</button> <span class="cmm-drawer__msg" aria-live="polite"></span></div></form>');
		openDrawer(T.editDesc + ': ' + d.name, $body);
		$body.on('submit', function (e) {
			e.preventDefault();
			saveDish(id, { description: editorValue(ed.id) }).then(function () {
				closeDrawer();
				setStatus('info', T.savedDesc);
			});
		});
	}

	function openDish(id) {
		var d = dishById(id);
		if (!d) { return; }
		var descEd = editorField(d.description);
		var unitOpts = '';
		Object.keys(C.units).forEach(function (k) {
			unitOpts += '<option value="' + k + '"' + (k === d.price_unit ? ' selected' : '') + '>' + esc(C.units[k]) + '</option>';
		});
		var groupOpts = '<option value="0">' + esc(T.groupNone) + '</option>';
		state.groups.forEach(function (g) {
			groupOpts += '<option value="' + g.id + '"' + (g.id === d.price_group_id ? ' selected' : '') + '>' + esc(g.name) + (g.price !== null ? ' (' + esc(fmt(g.price)) + ' ' + esc(C.currency) + ')' : '') + '</option>';
		});
		var allergenHtml = '<div class="cmm-checks">';
		Object.keys(C.allergens).forEach(function (k) {
			allergenHtml += '<label class="cmm-check"><input type="checkbox" name="allergens" value="' + k + '"' + (d.allergens.indexOf(k) !== -1 ? ' checked' : '') + '> ' + esc(C.allergens[k]) + '</label>';
		});
		allergenHtml += '</div>';
		var tagsHtml = '<div class="cmm-checks">';
		var labels = tagLabels();
		var sel = d.diets.concat(d.badges);
		Object.keys(labels).forEach(function (k) {
			tagsHtml += '<label class="cmm-check"><input type="checkbox" name="tags" value="' + k + '"' + (sel.indexOf(k) !== -1 ? ' checked' : '') + '> ' + esc(labels[k]) + '</label>';
		});
		tagsHtml += '</div>';
		var menusHtml = state.menus.length ? '<div class="cmm-checks">' : '<p class="cmm-hint">' + esc(T.noMenus) + '</p>';
		state.menus.forEach(function (m) {
			menusHtml += '<label class="cmm-check"><input type="checkbox" name="menus" value="' + m.id + '"' + (d.menu_ids.indexOf(m.id) !== -1 ? ' checked' : '') + '> ' + esc(m.name) + '</label>';
		});
		if (state.menus.length) { menusHtml += '</div>'; }

		var html = '<form class="cmm-dish-form">' +
			field(T.name, '<input type="text" name="name" class="cmm-input-big" value="' + esc(d.name) + '" required>') +
			field(T.category, '<select name="category_id">' + catOptions(d.category_id, true) + '</select>') +
			field(T.description, descEd.html) +
			field(T.ingredients, '<textarea name="ingredients" rows="2">' + esc(d.ingredients) + '</textarea>') +
			'<div class="cmm-row">' +
			field(T.price, '<input type="text" inputmode="decimal" name="price" value="' + esc(fmt(d.price)) + '">') +
			field(T.priceChild, '<input type="text" inputmode="decimal" name="price_child" value="' + esc(fmt(d.price_child)) + '">') +
			'</div>' +
			field(T.unit, '<select name="price_unit">' + unitOpts + '</select>') +
			'<label class="cmm-check"><input type="checkbox" name="price_from" value="1"' + (d.price_from ? ' checked' : '') + '> ' + esc(T.priceFrom) + '</label>' +
			field(T.priceGroup, '<select name="price_group_id">' + groupOpts + '</select>', T.groupHelp) +
			field(T.minQty, '<input type="text" inputmode="decimal" name="min_qty" class="small-text" value="' + esc(fmt(d.min_qty)) + '">') +
			field(T.image, '<div class="cmm-image-field"><span class="cmm-image-preview">' + (d.image_url ? '<img src="' + esc(d.image_url) + '" alt="">' : '') + '</span><input type="hidden" name="image_id" value="' + d.image_id + '"><button type="button" class="cmm-btn" data-image="choose">' + esc(T.chooseImage) + '</button> <button type="button" class="cmm-btn" data-image="remove">' + esc(T.removeImage) + '</button></div>') +
			field(T.colAllergens, allergenHtml) +
			field(T.colTags, tagsHtml) +
			'<fieldset class="cmm-field"><legend>' + esc(T.season) + '</legend><div class="cmm-row">' +
			field(T.from, '<input type="date" name="available_from" value="' + esc(d.available_from) + '">') +
			field(T.to, '<input type="date" name="available_to" value="' + esc(d.available_to) + '">') +
			'</div></fieldset>' +
			'<label class="cmm-check cmm-check--big"><input type="checkbox" name="is_hidden" value="1"' + (d.is_hidden ? ' checked' : '') + '> ' + esc(T.hideDish) + '</label>' +
			'<fieldset class="cmm-field"><legend>' + esc(T.addons) + '</legend><p class="cmm-hint">' + esc(T.addonsHelp) + '</p><div class="cmm-addons">' +
			(d.addons || []).map(addonRow).join('') + '</div><button type="button" class="cmm-btn" data-addon="add">' + esc(T.addAddon) + '</button></fieldset>' +
			field(T.recommend, dishPicker('recommend', d.recommend_ids, d.id), T.recommendHelp) +
			field(T.inMenus, menusHtml) +
			'<div class="cmm-drawer__save"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(T.save) + '</button> <span class="cmm-drawer__msg" aria-live="polite"></span></div>' +
			'</form>' +
			'<div class="cmm-drawer__section"><h3>' + esc(T.schedule) + '</h3><p class="cmm-hint">' + esc(T.scheduleHelp) + '</p>' +
			'<form class="cmm-schedule-form cmm-row">' +
			field(T.newPrice, '<input type="text" inputmode="decimal" name="price" class="small-text" required>') +
			field(T.date, '<input type="date" name="date" required>') +
			field(T.time, '<input type="time" name="time" value="00:00">') +
			'<div class="cmm-field cmm-field--button"><button type="submit" class="cmm-btn">' + esc(T.schedule) + '</button></div>' +
			'</form><div class="cmm-pending"></div></div>' +
			'<div class="cmm-drawer__section"><h3>' + esc(T.history) + '</h3><div class="cmm-history">' + esc(T.loading) + '</div></div>';

		var $body = $(html);
		openDrawer(T.editDish + ': ' + d.name, $body);
		loadHistory(id, $body);

		$body.on('click', '[data-addon="add"]', function () {
			$body.find('.cmm-addons').append(addonRow());
		});
		$body.on('click', '.cmm-addon__del', function () {
			$(this).closest('.cmm-addon').remove();
		});
		$body.on('click', '[data-image]', function () {
			var $f = $body.find('.cmm-image-field');
			if ($(this).attr('data-image') === 'remove') {
				$f.find('input').val(0);
				$f.find('.cmm-image-preview').empty();
				return;
			}
			chooseImage(function (att) {
				$f.find('input').val(att.id);
				var url = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
				$f.find('.cmm-image-preview').html('<img src="' + esc(url) + '" alt="">');
			});
		});

		$body.filter('form.cmm-dish-form').on('submit', function (e) {
			e.preventDefault();
			var $f = $(this);
			var tags = $f.find('input[name="tags"]:checked').map(function () { return this.value; }).get();
			var data = {
				name: $f.find('[name="name"]').val(),
				category_id: Number($f.find('[name="category_id"]').val()),
				description: editorValue(descEd.id),
				ingredients: $f.find('[name="ingredients"]').val(),
				price: $f.find('[name="price"]').val(),
				price_child: $f.find('[name="price_child"]').val(),
				price_unit: $f.find('[name="price_unit"]').val(),
				price_from: $f.find('[name="price_from"]').is(':checked') ? 1 : 0,
				price_group_id: Number($f.find('[name="price_group_id"]').val()),
				min_qty: $f.find('[name="min_qty"]').val(),
				image_id: Number($f.find('[name="image_id"]').val()),
				allergens: $f.find('input[name="allergens"]:checked').map(function () { return this.value; }).get(),
				diets: tags.filter(function (v) { return C.diets[v]; }),
				badges: tags.filter(function (v) { return C.badges[v]; }),
				available_from: $f.find('[name="available_from"]').val(),
				available_to: $f.find('[name="available_to"]').val(),
				is_hidden: $f.find('[name="is_hidden"]').is(':checked') ? 1 : 0,
				addons: $f.find('.cmm-addon').map(function () {
					return { name: $(this).find('.cmm-addon__name').val(), price: $(this).find('.cmm-addon__price').val(), per: $(this).find('.cmm-addon__per').val() };
				}).get(),
				recommend_ids: pickerValue($f, 'recommend'),
				menu_ids: $f.find('input[name="menus"]:checked').map(function () { return Number(this.value); }).get()
			};
			saveDish(id, data, { refresh: false }).then(function () {
				renderTree();
				renderGrid();
				$f.find('.cmm-drawer__msg').text('✓ ' + T.savedDish);
				loadHistory(id, $body);
			});
		});

		$body.filter('.cmm-drawer__section').find('form.cmm-schedule-form').on('submit', function (e) {
			e.preventDefault();
			var $f = $(this);
			req('/dishes/' + id + '/schedule', {
				price: $f.find('[name="price"]').val(),
				date: $f.find('[name="date"]').val(),
				time: $f.find('[name="time"]').val()
			}).then(function (r) {
				$f[0].reset();
				renderHistory(r, $body);
				setStatus('info', T.scheduled);
			});
		});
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

	function openCategory(id) {
		var c = catById(id);
		if (!c) { return; }
		var hasKids = state.cats.some(function (k) { return k.parent_id === c.id; });
		var catEd = editorField(c.description);
		var parentOpts = '<option value="0">' + esc(T.topLevel) + '</option>';
		state.cats.forEach(function (p) {
			if (p.depth === 0 && p.id !== c.id) {
				parentOpts += '<option value="' + p.id + '"' + (p.id === c.parent_id ? ' selected' : '') + '>' + esc(p.name) + '</option>';
			}
		});
		var html = '<form class="cmm-cat-form">' +
			field(T.name, '<input type="text" name="name" class="cmm-input-big" value="' + esc(c.name) + '" required>') +
			field(T.parent, '<select name="parent_id"' + (hasKids ? ' disabled' : '') + '>' + parentOpts + '</select>') +
			field(T.description, catEd.html) +
			'<label class="cmm-check cmm-check--big"><input type="checkbox" name="is_hidden" value="1"' + (c.is_hidden ? ' checked' : '') + '> ' + esc(T.hideCat) + '</label>' +
			field(T.recommendCat, dishPicker('recommend', c.recommend_ids, 0), T.recommendHelp) +
			'<div class="cmm-drawer__save"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big">' + esc(T.save) + '</button> ' +
			(c.depth === 0 ? '<button type="button" class="cmm-btn cmm-btn--big" data-cat="sub">' + esc(T.newSubcategory) + '</button> ' : '') +
			'<button type="button" class="cmm-btn cmm-btn--danger" data-cat="delete">' + esc(T.delete) + '</button> <span class="cmm-drawer__msg" aria-live="polite"></span></div>' +
			'</form>';
		var $body = $(html);
		openDrawer(T.editCat + ': ' + c.name, $body);
		$body.find('[name="name"]').trigger('select');

		$body.on('submit', function (e) {
			e.preventDefault();
			var data = {
				name: $body.find('[name="name"]').val(),
				description: editorValue(catEd.id),
				is_hidden: $body.find('[name="is_hidden"]').is(':checked') ? 1 : 0,
				recommend_ids: pickerValue($body, 'recommend')
			};
			if (!hasKids) { data.parent_id = Number($body.find('[name="parent_id"]').val()); }
			req('/categories/' + id, data).then(function (r) {
				state.cats = r.categories;
				renderTree();
				renderGrid();
				$body.find('.cmm-drawer__msg').text('✓ ' + T.saved);
			});
		});
		$body.on('click', '[data-cat="sub"]', function () {
			req('/categories', { name: T.newCategory, parent_id: id }).then(function (r) {
				state.cats = r.categories;
				state.current = r.category.id;
				renderTree();
				renderGrid();
				openCategory(r.category.id);
			});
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

	load();
})(jQuery);
