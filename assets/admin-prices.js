/**
 * Restaurant Menu Manager – Prices.
 * - The tabs (the chosen one is remembered).
 * - Change prices: the new prices show while the change is set (REST
 *   /prices/preview); a dish can be left out (its tick) or its new price typed
 *   by hand; then the change is made or planned (/prices/apply). The last
 *   change can be undone (/prices/undo).
 * - All prices: every price in one list, saved together (/prices/save).
 */
(function () {
	'use strict';

	var C = window.CMM_PRICES || {};
	var T = C.i18n || {};
	var api = window.wp && window.wp.apiFetch;
	var form = document.getElementById('cmm-pc-form');
	if (!form || !api) { return; }

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function sprintf(s) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(s).replace(/%(\d+\$)?[sd]/g, function (m, n) { return String(n ? args[parseInt(n, 10) - 1] : args[i++]); });
	}
	// As cmm_money(): the currency of the settings.
	function money(n) {
		if (n === null || n === undefined || n === '') { return '–'; }
		var m = C.money || {};
		var v = Number(n);
		var d = m.decimals || 0;
		if (!d && Math.abs(v - Math.round(v)) > 0.004) { d = 2; }
		var num = v.toFixed(d).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
		if (m.position === 'before') { return m.currency + ' ' + num; }
		if (m.position === 'dash') { return d ? num : num + ',-'; }
		return num + ' ' + m.currency;
	}
	// A number for an input: 129 or 129,5.
	function plain(n) {
		if (n === null || n === undefined) { return ''; }
		var v = Math.round(Number(n) * 100) / 100;
		return String(v).replace('.', ',');
	}
	function num(s) {
		var v = parseFloat(String(s).replace(/\s/g, '').replace(',', '.'));
		return isNaN(v) ? null : v;
	}
	function same(a, b) {
		return (a === null && b === null) || (a !== null && b !== null && Math.abs(a - b) < 0.001);
	}
	function errText(e) { return (e && e.message) ? e.message : String(e); }

	/* ================================================================ tabs */

	$$('.cmm-subtabs[data-remember]').forEach(function (list) {
		var key = 'cmm-subtab-' + list.getAttribute('data-remember');
		var tabs = $$('[role="tab"]', list);
		function show(name, focus) {
			tabs.forEach(function (t) {
				var on = t.getAttribute('data-sub') === name;
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.setAttribute('tabindex', on ? '0' : '-1');
				var panel = document.getElementById(t.getAttribute('aria-controls'));
				if (panel) { panel.hidden = !on; }
				if (on && focus) { t.focus(); }
			});
			try { window.sessionStorage.setItem(key, name); } catch (e) {}
		}
		list.addEventListener('click', function (e) {
			var t = e.target.closest('[role="tab"]');
			if (t) { show(t.getAttribute('data-sub'), false); }
		});
		list.addEventListener('keydown', function (e) {
			var i = tabs.indexOf(e.target);
			var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
			if (i < 0 || to === undefined) { return; }
			e.preventDefault();
			show(tabs[(to + tabs.length) % tabs.length].getAttribute('data-sub'), true);
		});
		var saved = null;
		try { saved = window.sessionStorage.getItem(key); } catch (e) {}
		if (saved && tabs.some(function (t) { return t.getAttribute('data-sub') === saved; })) { show(saved, false); }
	});

	/* ================================================================ change prices */

	var table = document.getElementById('cmm-pc-table');
	var sumEl = document.getElementById('cmm-pc-sum');
	var applyBtn = document.getElementById('cmm-pc-apply');
	var msgEl = document.getElementById('cmm-pc-msg');
	var labelEl = $('.cmm-pc-label');
	var rows = [];
	var excluded = {};  // Dish id => true: left out.
	var overrides = {}; // Dish id => { price, price_child }: typed by hand.
	var timer = null;
	var seq = 0;

	function params() {
		var f = new FormData(form);
		return {
			pick: f.get('pick') === '1' ? 1 : 0,
			cats: f.getAll('cats'),
			menus: f.getAll('menus'),
			direction: f.get('direction'),
			value: f.get('value'),
			unit: f.get('unit'),
			rounding: f.get('rounding'),
			apply_child: f.get('apply_child') ? 1 : 0,
			groups: f.get('groups') ? 1 : 0
		};
	}

	// What a row changes to now (a typed price wins).
	function finalOf(r) {
		var o = overrides[r.id] || {};
		var price = (r.kind === 'dish' && o.price !== undefined && o.price !== '') ? num(o.price) : r.new;
		var child = (r.kind === 'dish' && o.price_child !== undefined && o.price_child !== '') ? num(o.price_child) : r.new_child;
		return { price: price, child: child };
	}
	function changes(r) {
		if (r.kind === 'dish' && excluded[r.id]) { return 0; }
		var f = finalOf(r);
		return (f.price !== null && !same(f.price, r.old) ? 1 : 0) + (C.child && f.child !== null && !same(f.child, r.old_child) ? 1 : 0);
	}

	function updateSum() {
		var n = rows.reduce(function (s, r) { return s + changes(r); }, 0);
		sumEl.textContent = rows.length ? sprintf(T.sum, n) : '';
		applyBtn.disabled = !n;
		rows.forEach(function (r) {
			var tr = table.querySelector('tr[data-key="' + r.kind + r.id + '"]');
			if (!tr) { return; }
			tr.classList.toggle('is-off', r.kind === 'dish' && !!excluded[r.id]);
			tr.classList.toggle('is-same', !changes(r) && !(r.kind === 'dish' && excluded[r.id]));
			var o = overrides[r.id] || {};
			tr.classList.toggle('is-typed', r.kind === 'dish' && ((o.price !== undefined && o.price !== '') || (o.price_child !== undefined && o.price_child !== '')));
		});
	}

	function render(data) {
		rows = data.rows || [];
		labelEl.textContent = data.label || '';
		if (!rows.length) {
			table.innerHTML = '<p class="cmm-hint">' + esc(T.noRows) + '</p>';
			updateSum();
			return;
		}
		var groups = params().groups;
		var h = '<div class="cmm-table-scroll"><table class="widefat cmm-table cmm-pc-rows"><thead><tr>' +
			'<th class="cmm-pc-check"><input type="checkbox" class="cmm-pc-all" checked aria-label="' + esc(T.all) + '"></th>' +
			'<th>' + esc(T.dish) + '</th><th>' + esc(T.now) + '</th><th>' + esc(T.new) + '</th>' +
			(C.child ? '<th>' + esc(T.childNow) + '</th><th>' + esc(T.childNew) + '</th>' : '') +
			'</tr></thead><tbody>';
		rows.forEach(function (r) {
			var o = overrides[r.id] || {};
			var isDish = r.kind === 'dish';
			var note = isDish && r.group && !groups ? '<span class="cmm-pc-note">' + esc(sprintf(T.fromGroup, r.group)) + '</span>' : '';
			h += '<tr data-key="' + r.kind + r.id + '"' + (isDish ? '' : ' class="is-group"') + '>' +
				'<td class="cmm-pc-check">' + (isDish ? '<input type="checkbox" class="cmm-pc-inc" data-id="' + r.id + '"' + (excluded[r.id] ? '' : ' checked') + ' aria-label="' + esc(T.include + ': ' + r.name) + '">' : '') + '</td>' +
				'<td><strong>' + esc(r.name) + '</strong><span class="cmm-pc-cat">' + esc(isDish ? r.category : T.groupRow) + '</span>' + note + '</td>' +
				'<td>' + esc(money(r.old)) + '</td>' +
				'<td>' + (isDish ? '<input type="text" inputmode="decimal" class="cmm-pc-own" data-id="' + r.id + '" data-field="price" value="' + esc(o.price !== undefined ? o.price : plain(r.new)) + '" aria-label="' + esc(T.new + ': ' + r.name) + '">' : '<strong>' + esc(money(r.new)) + '</strong>') + '</td>' +
				(C.child ? '<td>' + esc(money(r.old_child)) + '</td><td>' + (isDish ? (r.old_child === null && r.new_child === null && o.price_child === undefined ? '–' : '<input type="text" inputmode="decimal" class="cmm-pc-own" data-id="' + r.id + '" data-field="price_child" value="' + esc(o.price_child !== undefined ? o.price_child : plain(r.new_child)) + '" aria-label="' + esc(T.childNew + ': ' + r.name) + '">') : esc(money(r.new_child))) + '</td>' : '') +
				'</tr>';
		});
		table.innerHTML = h + '</tbody></table></div>';
		updateSum();
	}

	function preview() {
		var p = params();
		msgEl.textContent = '';
		if (num(p.value) === null) {
			rows = [];
			labelEl.textContent = '';
			table.innerHTML = '<p class="cmm-hint">' + esc(T.enterValue) + '</p>';
			updateSum();
			return;
		}
		var my = ++seq;
		table.classList.add('is-busy');
		api({ path: '/cmm/v1/prices/preview', method: 'POST', data: p }).then(function (data) {
			if (my !== seq) { return; } // An older answer.
			table.classList.remove('is-busy');
			render(data);
		}).catch(function (e) {
			table.classList.remove('is-busy');
			msgEl.textContent = errText(e);
		});
	}
	function later() {
		clearTimeout(timer);
		timer = setTimeout(preview, 250);
	}

	form.addEventListener('input', later);
	form.addEventListener('change', function (e) {
		var n = e.target.name;
		if (n === 'pick') { $('#cmm-pc-pick').hidden = form.querySelector('[name="pick"]:checked').value !== '1'; }
		// Another selection: the dishes left out and the typed prices start again.
		if (n === 'pick' || n === 'cats' || n === 'menus') { excluded = {}; overrides = {}; }
		later();
	});
	form.addEventListener('submit', function (e) { e.preventDefault(); });

	table.addEventListener('change', function (e) {
		var t = e.target;
		if (t.classList.contains('cmm-pc-all')) {
			excluded = {};
			if (!t.checked) { rows.forEach(function (r) { if (r.kind === 'dish') { excluded[r.id] = true; } }); }
			$$('.cmm-pc-inc', table).forEach(function (cb) { cb.checked = t.checked; });
			updateSum();
		} else if (t.classList.contains('cmm-pc-inc')) {
			var id = Number(t.getAttribute('data-id'));
			if (t.checked) { delete excluded[id]; } else { excluded[id] = true; }
			updateSum();
		}
	});
	table.addEventListener('input', function (e) {
		var t = e.target;
		if (!t.classList.contains('cmm-pc-own')) { return; }
		var id = Number(t.getAttribute('data-id'));
		overrides[id] = overrides[id] || {};
		overrides[id][t.getAttribute('data-field')] = t.value;
		updateSum();
	});

	applyBtn.addEventListener('click', function () {
		var p = params();
		var n = rows.reduce(function (s, r) { return s + changes(r); }, 0);
		if (!window.confirm(sprintf(T.confirmNow, n))) { return; }
		p.exclude = Object.keys(excluded);
		p.overrides = {};
		Object.keys(overrides).forEach(function (id) {
			if (!excluded[id]) { p.overrides[id] = overrides[id]; }
		});
		applyBtn.disabled = true;
		api({ path: '/cmm/v1/prices/apply', method: 'POST', data: p }).then(function (data) {
			excluded = {};
			overrides = {};
			msgEl.textContent = '✓ ' + data.message;
			refresh(data);
			preview();
			setTimeout(function () { msgEl.textContent = '✓ ' + data.message; }, 0);
		}).catch(function (e) {
			msgEl.textContent = errText(e);
			updateSum();
		});
	});

	/* ================================================================ undo */

	var lastBox = document.getElementById('cmm-pc-last');
	function showLast(last) {
		lastBox.hidden = !last;
		if (last) {
			$('.cmm-pc-last__text', lastBox).textContent = sprintf(T.last, last.label + (last.note ? ' – ' + last.note : ''), last.when);
		}
	}
	document.getElementById('cmm-pc-undo').addEventListener('click', function () {
		if (!window.confirm(T.confirmUndo)) { return; }
		api({ path: '/cmm/v1/prices/undo', method: 'POST', data: {} }).then(function (data) {
			msgEl.textContent = '✓ ' + data.message;
			refresh(data);
			preview();
			setTimeout(function () { msgEl.textContent = '✓ ' + data.message; }, 0);
		}).catch(function (e) { msgEl.textContent = errText(e); });
	});

	/* ================================================================ all prices */

	var list = document.getElementById('cmm-pl-table');
	var saveBtn = document.getElementById('cmm-pl-save');
	var listMsg = document.getElementById('cmm-pl-msg');
	var search = document.getElementById('cmm-pl-q');
	var dishes = [];
	var dirty = {}; // Dish id => { price, price_child }.

	function drawList() {
		var byCat = {};
		dishes.forEach(function (d) { (byCat[d.category_id] = byCat[d.category_id] || []).push(d); });
		var order = (C.cats || []).slice();
		var known = {};
		order.forEach(function (c) { known[c.id] = true; });
		var otherIds = Object.keys(byCat).filter(function (k) { return !known[k]; });
		if (otherIds.length) { order.push({ id: 'other', name: T.other, depth: 0, ids: otherIds }); }
		var h = '<div class="cmm-table-scroll"><table class="widefat cmm-table cmm-pl-rows"><thead><tr><th>' + esc(T.dish) + '</th><th>' + esc(T.price) + '</th>' +
			(C.child ? '<th>' + esc(T.child) + '</th>' : '') + '<th>' + esc(T.unit) + '</th></tr></thead>';
		order.forEach(function (c) {
			var items = c.ids ? c.ids.reduce(function (a, k) { return a.concat(byCat[k]); }, []) : (byCat[c.id] || []);
			if (!items.length) { return; }
			h += '<tbody class="cmm-pl-cat" data-cat="' + esc(c.id) + '"><tr class="cmm-pl-head"><th colspan="' + (C.child ? 4 : 3) + '"' + (c.depth ? ' class="is-sub"' : '') + '>' + esc(c.name) + '</th></tr>';
			items.forEach(function (d) {
				var dd = dirty[d.id] || {};
				var note = d.group ? '<span class="cmm-pc-note">' + esc(sprintf(T.fromGroup, d.group)) + ' · ' + esc(money(d.group_price)) + '</span>' : '';
				h += '<tr class="cmm-pl-row' + (dirty[d.id] ? ' is-dirty' : '') + '" data-name="' + esc(String(d.name).toLowerCase()) + '">' +
					'<td><strong>' + esc(d.name) + '</strong>' + note + '</td>' +
					'<td>' + (d.request ? '<span class="cmm-hint">' + esc(T.onRequest) + '</span>' : '<input type="text" inputmode="decimal" class="cmm-pl-in" data-id="' + d.id + '" data-field="price" value="' + esc(dd.price !== undefined ? dd.price : plain(d.price)) + '" aria-label="' + esc(T.price + ': ' + d.name) + '">') + '</td>' +
					(C.child ? '<td>' + (d.request ? '' : '<input type="text" inputmode="decimal" class="cmm-pl-in" data-id="' + d.id + '" data-field="price_child" value="' + esc(dd.price_child !== undefined ? dd.price_child : plain(d.price_child)) + '" aria-label="' + esc(T.child + ': ' + d.name) + '">') + '</td>' : '') +
					'<td class="cmm-hint">' + esc(d.unit) + '</td></tr>';
			});
			h += '</tbody>';
		});
		list.innerHTML = h + '</table></div><p class="cmm-hint cmm-pl-none" hidden>' + esc(T.noMatch) + '</p>';
		filterList();
		saveBtn.disabled = !Object.keys(dirty).length;
	}
	function filterList() {
		var q = search.value.trim().toLowerCase();
		var any = false;
		$$('.cmm-pl-cat', list).forEach(function (tb) {
			var shown = 0;
			$$('.cmm-pl-row', tb).forEach(function (tr) {
				var ok = !q || tr.getAttribute('data-name').indexOf(q) !== -1;
				tr.hidden = !ok;
				if (ok) { shown++; }
			});
			tb.hidden = !shown;
			if (shown) { any = true; }
		});
		var none = $('.cmm-pl-none', list);
		if (none) { none.hidden = any; }
	}
	search.addEventListener('input', filterList);
	list.addEventListener('input', function (e) {
		var t = e.target;
		if (!t.classList.contains('cmm-pl-in')) { return; }
		var id = Number(t.getAttribute('data-id'));
		var d = dishes.filter(function (x) { return x.id === id; })[0];
		var field = t.getAttribute('data-field');
		dirty[id] = dirty[id] || {};
		dirty[id][field] = t.value;
		// Back to what it was: nothing to save for it.
		var orig = d ? d[field] : null;
		if (same(num(t.value), orig === undefined ? null : orig)) { delete dirty[id][field]; }
		if (!Object.keys(dirty[id]).length) { delete dirty[id]; }
		t.closest('tr').classList.toggle('is-dirty', !!dirty[id]);
		saveBtn.disabled = !Object.keys(dirty).length;
		listMsg.textContent = '';
	});
	saveBtn.addEventListener('click', function () {
		var items = Object.keys(dirty).map(function (id) {
			var it = { id: Number(id) };
			if (dirty[id].price !== undefined) { it.price = dirty[id].price; }
			if (dirty[id].price_child !== undefined) { it.price_child = dirty[id].price_child; }
			return it;
		});
		saveBtn.disabled = true;
		api({ path: '/cmm/v1/prices/save', method: 'POST', data: { items: items } }).then(function (data) {
			dirty = {};
			refresh(data);
			listMsg.textContent = '✓ ' + data.message;
			preview();
		}).catch(function (e) {
			listMsg.textContent = errText(e);
			saveBtn.disabled = false;
		});
	});
	window.addEventListener('beforeunload', function (e) {
		if (Object.keys(dirty).length) {
			e.preventDefault();
			e.returnValue = T.unsaved;
			return T.unsaved;
		}
	});

	/* ================================================================ start */

	function refresh(data) {
		dishes = data.dishes || [];
		showLast(data.last);
		drawList();
	}
	refresh(C.data || {});
	preview();
})();
