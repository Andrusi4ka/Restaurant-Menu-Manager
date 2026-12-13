/**
 * Restaurant Menu Manager – front end (no dependencies).
 * Search/filter/navigation for every menu, plus the optional order panel.
 * Prices shown here are estimates; the server recalculates everything.
 */
(function () {
	'use strict';

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function norm(s) {
		return String(s || '').toLowerCase().trim();
	}
	// Whether a dish matches the search words, the diets chosen and the allergens left out.
	function dishMatch(art, words, sel) {
		var key = art.getAttribute('data-search') || '';
		var d = (art.getAttribute('data-diets') || '').split(' ');
		var a = (art.getAttribute('data-allergens') || '').split(' ');
		return words.every(function (w) { return key.indexOf(w) !== -1; }) &&
			sel.diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
			!sel.without.some(function (x) { return a.indexOf(x) !== -1; });
	}
	// The search, the diet buttons, the allergens and “Clear” of a block (f: its finder): each change
	// keeps the choice in sel and calls apply.
	function wireFilters(f, search, boxes, sel, apply) {
		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}
		f.all('.cmm-chip--diet').forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				toggleDiet(chip, e);
				sel.diets = f.all('.cmm-chip--diet[aria-pressed="true"]').map(function (x) { return x.getAttribute('data-diet'); })
					.filter(function (k, i, all) { return all.indexOf(k) === i; });
				apply();
			});
		});
		f.all('.cmm-allergen-filter input').forEach(function (cb) {
			cb.addEventListener('change', function () {
				sel.without = f.all('.cmm-allergen-filter input:checked').map(function (x) { return x.value; });
				f.all('.cmm-allergen-filter__toggle').forEach(function (sum) { sum.classList.toggle('is-active', sel.without.length > 0); });
				apply();
			});
		});
		pruneFilters(f, boxes);
		f.all('.cmm-filters__clear').forEach(function (btn) {
			btn.addEventListener('click', function () {
				clearFilters(f);
				sel.diets = [];
				sel.without = [];
				apply();
			});
		});
	}
	function toast(root, msg) {
		var t = document.createElement('div');
		t.className = 'cmm-toast';
		t.setAttribute('role', 'status');
		t.textContent = msg;
		root.appendChild(t);
		setTimeout(function () { t.classList.add('is-out'); }, 1800);
		setTimeout(function () { t.remove(); }, 2300);
	}

