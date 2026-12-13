	/* ================================================================ parts of a group */

	// [cmm_dishes] and the parts [cmm_search], [cmm_categories], [cmm_filters],
	// [cmm_menus] of the same group (data-group; by default all on the page)
	// work together: a dish block takes their fields and buttons as its own.
	function groupOf(el) {
		return el.hasAttribute('data-group') ? el.getAttribute('data-group') : null;
	}

	// The parts of the block's group (a block without a group: none).
	function groupParts(box) {
		var g = groupOf(box);
		return g === null ? [] : $$('.cmm-part').filter(function (p) { return p.getAttribute('data-group') === g; });
	}

	// The dish blocks of the group (for the number found and the one that scrolls).
	function groupBoxes(box) {
		var g = groupOf(box);
		return g === null ? [box] : $$('.cmm[data-group]').filter(function (b) {
			return !b.classList.contains('cmm-part') && b.getAttribute('data-group') === g;
		});
	}

	// Finds in the block and in its parts.
	function finder(box) {
		var where = [box].concat(groupParts(box));
		return {
			one: function (sel) {
				for (var i = 0; i < where.length; i++) {
					var el = $(sel, where[i]);
					if (el) { return el; }
				}
				return null;
			},
			all: function (sel) {
				return where.reduce(function (list, w) { return list.concat($$(sel, w)); }, []);
			}
		};
	}

	// A diet button turns on / off once per click, also when several dish blocks listen to it.
	function toggleDiet(chip, e) {
		if (e.cmmDietDone) { return; }
		e.cmmDietDone = true;
		var on = chip.getAttribute('aria-pressed') !== 'true';
		chip.setAttribute('aria-pressed', on ? 'true' : 'false');
		chip.classList.toggle('is-active', on);
	}

	// Filters with data-hide-empty: a diet button no dish has, an allergen no dish
	// contains – hidden (in the dish blocks the filters work for).
	function pruneFilters(f, boxes) {
		var rows = f.all('.cmm-filters[data-hide-empty]');
		if (!rows.length) { return; }
		var diets = {};
		var allergens = {};
		boxes.forEach(function (box) {
			$$('.cmm-dish', box).forEach(function (art) {
				(art.getAttribute('data-diets') || '').split(' ').forEach(function (k) { if (k) { diets[k] = true; } });
				(art.getAttribute('data-allergens') || '').split(' ').forEach(function (k) { if (k) { allergens[k] = true; } });
			});
		});
		rows.forEach(function (row) {
			$$('.cmm-chip--diet', row).forEach(function (chip) { chip.hidden = !diets[chip.getAttribute('data-diet')]; });
			var labels = $$('.cmm-allergen-filter__list label', row);
			labels.forEach(function (label) { label.hidden = !allergens[$('input', label).value]; });
			var details = $('.cmm-allergen-filter', row);
			if (details) { details.hidden = !labels.some(function (l) { return !l.hidden; }); }
			row.hidden = !$$('.cmm-chip--diet, .cmm-allergen-filter', row).some(function (el) { return !el.hidden; });
		});
	}

	// “Clear filters”: every diet button off, every allergen unticked.
	function clearFilters(f) {
		f.all('.cmm-chip--diet[aria-pressed="true"]').forEach(function (chip) {
			chip.setAttribute('aria-pressed', 'false');
			chip.classList.remove('is-active');
		});
		f.all('.cmm-allergen-filter input:checked').forEach(function (cb) { cb.checked = false; });
		f.all('.cmm-allergen-filter__toggle').forEach(function (sum) { sum.classList.remove('is-active'); });
	}

	// The “Clear filters” buttons show while a filter is on.
	function showClear(f, on) {
		f.all('.cmm-filters__clear').forEach(function (b) { b.hidden = !on; });
	}

