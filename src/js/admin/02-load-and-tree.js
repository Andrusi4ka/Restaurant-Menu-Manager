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

