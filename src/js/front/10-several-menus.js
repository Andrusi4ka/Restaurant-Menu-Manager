	/* ================================================================ several menus */

	// [catalog_commerce] without id and several menus: one search and one set of
	// filters for all menus, buttons “All · Breakfast · Lunch …”, the menus one
	// under another. A link to a menu (#meny-ID) shows only that menu.
	// One menu with menus inside it: buttons of its categories and of those
	// menus (data-cat="menu-ID"); such a button shows the whole menu inside.
	function subKey(sub) {
		return 'menu-' + sub.id.replace(/^meny-/, '');
	}

	function setupMulti(box) {
		if (box.getAttribute('data-cmm-ready')) { return; }
		box.setAttribute('data-cmm-ready', '1');
		var f = finder(box);
		var search = f.one('.cmm-search__input');
		var noRes = $(':scope > .cmm-noresults', box);
		var menus = $$('.cmm-multi__menu', box);
		var chips = f.all('.cmm-nav--menus .cmm-chip[data-menu-filter]');
		var activeMenu = '';
		var catChips = f.all('.cmm-nav:not(.cmm-nav--menus) .cmm-chip');
		var activeCat = '';
		var anchor = catMode(catChips[0]) === 'anchor'; // The buttons go to their category (no filter).
		var sel = { diets: [], without: [] }; // The diets chosen, the allergens left out.
		var everywhere = searchesAll(search);
		var shown = searchExtras(search, function () { apply(); });

		function mark(id) {
			chips.forEach(function (c) {
				var on = (c.getAttribute('data-menu-filter') || '') === id;
				c.classList.toggle('is-active', on);
				c.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		}

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var filtering = words.length || sel.diets.length || sel.without.length;
			var any = false;
			var cur = words.length && everywhere ? '' : activeMenu; // “In all menus”: “All” while searching.
			var pick = words.length && everywhere ? '' : activeCat;
			mark(cur);
			if (!anchor) {
				catChips.forEach(function (c) { c.classList.toggle('is-active', (c.getAttribute('data-cat') || '') === pick); });
			}
			menus.forEach(function (menu) {
				var menuOk = !cur || menu.getAttribute('data-menu-id') === cur;
				var menuAny = false;
				$$('.cmm-cat', menu).forEach(function (cat) {
					var catAny = false;
					// A category of the menu, or the whole of a menu inside it.
					var sub = cat.closest('.cmm-multi__sub');
					var partOk = !pick || pick === (sub ? subKey(sub) : cat.getAttribute('data-cat'));
					$$('.cmm-dish', cat).forEach(function (art) {
						var ok = menuOk && partOk && dishMatch(art, words, sel);
						art.parentNode.hidden = !ok;
						if (ok) { catAny = true; }
					});
					$$('.cmm-subcat', cat).forEach(function (sub) {
						sub.hidden = !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
					});
					cat.hidden = !catAny;
					if (catAny) { menuAny = true; }
				});
				// Menus inside this menu: hidden with their title when nothing in them matches.
				$$('.cmm-multi__sub', menu).forEach(function (sub) {
					sub.hidden = (!!pick && pick !== subKey(sub)) || (!!filtering && !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; }));
				});
				// Without a search, filter or category a chosen menu shows even when it has no dishes.
				menu.hidden = !(menuOk && (menuAny || !(filtering || pick)));
				if (!menu.hidden) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
			groupResults(box, filtering || pick);
			shown(groupBoxes(box), words.length > 0);
			showClear(f, sel.diets.length > 0 || sel.without.length > 0);
			refold(box); // Long categories: a search or filter shows every match.
			groupSpy(box);
		}
		box.cmmApply = apply;

		function choose(id, push) {
			activeMenu = id;
			// Searching in all menus: choosing one means browsing it, so the search is emptied.
			if (push && search && search.value && everywhere) { search.value = ''; }
			if (push) { clearHash(); }
			apply();
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				choose(chip.getAttribute('data-menu-filter') || '', true);
				backToDishes(chip, box);
			});
		});
		// Table of contents: a hidden part is shown again by emptying the search.
		if (anchor && groupBoxes(box)[0] === box) {
			box.cmmSpy = setupAnchors(catChips, box, function (chip) { reveal(chip, box, search); });
		}
		if (groupBoxes(box)[0] === box) { hideLost(catChips, box); }
		(anchor ? [] : catChips).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				// Searching in all categories: choosing one means browsing it, so the search is emptied.
				if (search && search.value && everywhere) { search.value = ''; }
				clearHash();
				apply();
				if (groupBoxes(box)[0] !== box) { return; }
				setTimeout(function () {
					if (!scrollToDishes(chip, box)) { backToDishes(chip, box); }
				}, 0);
			});
		});
		wireFilters(f, search, groupBoxes(box), sel, apply);

		// #meny-ID: only that menu.
		var m = /^#meny-(\d+)$/.exec(location.hash);
		if (m && $('.cmm-multi__menu[data-menu-id="' + m[1] + '"]', box)) { choose(m[1], false); }
		// #meny-ID of a menu inside: its button (anchors: the browser goes there itself).
		if (m && !anchor && catChips.some(function (c) { return c.getAttribute('data-cat') === 'menu-' + m[1]; })) {
			activeCat = 'menu-' + m[1];
			apply();
		}
	}

