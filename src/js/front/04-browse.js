	/* ================================================================ browse */

	function setupBrowse(root) {
		var f = finder(root);
		var search = f.one('.cmm-search__input');
		var noRes = $('.cmm-noresults', root);
		var CHIPS = '.cmm-nav:not(.cmm-nav--menus) .cmm-chip';
		var activeCat = '';
		var anchor = catMode(f.one(CHIPS)) === 'anchor'; // The buttons go to their category (no filter).
		var deepLink = false; // A category is being shown for a link (no scroll, the address is kept).
		var sel = { diets: [], without: [] }; // The diets chosen, the allergens left out.
		var everywhere = searchesAll(search);
		var shown = searchExtras(search, function () { apply(); });

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var any = false;
			var cat = words.length && everywhere ? '' : activeCat;
			if (!anchor) {
				f.all(CHIPS).forEach(function (c) { c.classList.toggle('is-active', (c.getAttribute('data-cat') || '') === cat); });
			}
			// A menu's own block ([cmm_dishes menu="…"] of a menu inside another): its button shows it all.
			var whole = cat.indexOf('menu-') === 0 && cat.slice(5) === root.getAttribute('data-menu');
			$$('.cmm-cat', root).forEach(function (sec) {
				var secVisible = false;
				var catOk = !cat || whole || sec.getAttribute('data-cat') === cat;
				$$('.cmm-dish', sec).forEach(function (art) {
					var ok = catOk && dishMatch(art, words, sel);
					art.parentNode.hidden = !ok;
					if (ok) { secVisible = true; }
				});
				$$('.cmm-subcat', sec).forEach(function (sub) {
					sub.hidden = !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
				});
				sec.hidden = !secVisible;
				if (secVisible) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
			groupResults(root, cat || words.length || sel.diets.length || sel.without.length);
			shown(groupBoxes(root), words.length > 0);
			showClear(f, sel.diets.length > 0 || sel.without.length > 0);
			refold(root); // Long categories: a search or filter shows every match.
			groupSpy(root);
		}
		root.cmmApply = apply;

		// Table of contents (only the group's first block moves the page).
		if (anchor && groupBoxes(root)[0] === root) {
			root.cmmSpy = setupAnchors(f.all(CHIPS), root, function (chip) { reveal(chip, root, search); });
		}
		if (groupBoxes(root)[0] === root) { hideLost(f.all(CHIPS), root); }

		(anchor ? [] : f.all(CHIPS)).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				// Searching in all categories: choosing one means browsing it, so the search is emptied.
				if (search && search.value && everywhere && !deepLink) { search.value = ''; }
				if (!deepLink) { clearHash(); }
				apply();
				// To the dishes as set, or when they are above (only the group's first block scrolls,
				// once every block of the group has shown its part).
				if (deepLink || groupBoxes(root)[0] !== root) { return; }
				setTimeout(function () {
					if (!scrollToDishes(chip, root)) { backToDishes(chip, root); }
				}, 0);
			});
		});

		// [cmm_menus] with dish blocks of single menus: only the chosen menu's block shows.
		if (groupOf(root) !== null) {
			groupParts(root).forEach(function (part) {
				$$('.cmm-nav--menus .cmm-chip', part).forEach(function (chip) {
					chip.addEventListener('click', function () {
						var id = chip.getAttribute('data-menu-filter') || '';
						root.hidden = !!id && id !== root.getAttribute('data-menu');
					});
				});
			});
		}

		wireFilters(f, search, groupBoxes(root), sel, apply);

		// Share a direct link to a dish.
		$$('.cmm-share', root).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = location.href.split('#')[0] + '#' + btn.getAttribute('data-anchor');
				var copied = root.getAttribute('data-copied');
				if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
					navigator.share({ title: btn.getAttribute('data-title'), url: url }).catch(function () {});
					return;
				}
				if (navigator.clipboard) {
					navigator.clipboard.writeText(url).then(function () { toast(root, copied || '✓'); });
				} else {
					window.prompt('', url);
				}
			});
		});

		// A link to a dish or a category (“Share”, the “#” next to a category):
		// show that category, then one scroll to the target (the same place the
		// browser jumps to, so it does not jump twice) and a short highlight.
		if (location.hash) {
			var target = document.getElementById(decodeURIComponent(location.hash.slice(1)));
			if (target && root.contains(target)) {
				target.classList.add('cmm-target');
				if (target.classList.contains('cmm-cat')) {
					var chip = f.one('.cmm-nav:not(.cmm-nav--menus) .cmm-chip[data-cat="' + target.getAttribute('data-cat') + '"]');
					deepLink = true;
					if (chip && !anchor) { chip.click(); } // Anchors: all is shown already.
					deepLink = false;
				}
				setTimeout(function () { target.scrollIntoView({ block: 'start' }); }, 200);
				setTimeout(function () { target.classList.remove('cmm-target'); }, 3500);
			}
		}
	}

