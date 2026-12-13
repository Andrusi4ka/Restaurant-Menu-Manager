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

