/**
 * WP Catalog Commerce – front end (no dependencies).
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
	function storageGet(key) {
		try { return JSON.parse(window.localStorage.getItem(key) || 'null'); } catch (e) { return null; }
	}
	function storageSet(key, val) {
		try {
			if (val === null) { window.localStorage.removeItem(key); } else { window.localStorage.setItem(key, JSON.stringify(val)); }
		} catch (e) { /* private mode – fine */ }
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

	/* ================================================================ browse */

	function setupBrowse(root) {
		var search = $('.cmm-search__input', root);
		var noRes = $('.cmm-noresults', root);
		var activeCat = '';
		var diets = [];
		var without = [];

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var any = false;
			$$('.cmm-cat', root).forEach(function (sec) {
				var secVisible = false;
				var catOk = !activeCat || sec.getAttribute('data-cat') === activeCat;
				$$('.cmm-dish', sec).forEach(function (art) {
					var key = art.getAttribute('data-search') || '';
					var d = (art.getAttribute('data-diets') || '').split(' ');
					var a = (art.getAttribute('data-allergens') || '').split(' ');
					var ok = catOk &&
						words.every(function (w) { return key.indexOf(w) !== -1; }) &&
						diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
						!without.some(function (x) { return a.indexOf(x) !== -1; });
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
		}

		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}

		$$('.cmm-nav .cmm-chip', root).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				$$('.cmm-nav .cmm-chip', root).forEach(function (c) { c.classList.toggle('is-active', c === chip); });
				var href = chip.getAttribute('href');
				if (href && window.history && window.history.replaceState) {
					window.history.replaceState(null, '', href);
				}
				apply();
				var main = $('.cmm-main', root);
				if (main && main.getBoundingClientRect().top < 0) {
					main.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			});
		});

		$$('.cmm-chip--diet', root).forEach(function (chip) {
			chip.addEventListener('click', function () {
				var k = chip.getAttribute('data-diet');
				var on = chip.getAttribute('aria-pressed') !== 'true';
				chip.setAttribute('aria-pressed', on ? 'true' : 'false');
				chip.classList.toggle('is-active', on);
				diets = on ? diets.concat([k]) : diets.filter(function (x) { return x !== k; });
				apply();
			});
		});

		$$('.cmm-allergen-filter input', root).forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = $$('.cmm-allergen-filter input:checked', root).map(function (x) { return x.value; });
				var sum = $('.cmm-allergen-filter summary', root);
				if (sum) { sum.classList.toggle('is-active', without.length > 0); }
				apply();
			});
		});

		// Share a direct link to a dish.
		$$('.cmm-share', root).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = location.href.split('#')[0] + '#' + btn.getAttribute('data-anchor');
				var data = window.CMM_SHARED_I18N || {};
				if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
					navigator.share({ title: btn.getAttribute('data-title'), url: url }).catch(function () {});
					return;
				}
				if (navigator.clipboard) {
					navigator.clipboard.writeText(url).then(function () { toast(root, data.copied || '✓'); });
				} else {
					window.prompt('', url);
				}
			});
		});

		// Deep link highlight.
		if (location.hash) {
			var target = document.getElementById(decodeURIComponent(location.hash.slice(1)));
			if (target && root.contains(target)) {
				target.classList.add('cmm-target');
				setTimeout(function () { target.scrollIntoView({ block: 'center' }); }, 200);
				setTimeout(function () { target.classList.remove('cmm-target'); }, 3500);
				if (target.classList.contains('cmm-cat')) {
					var chip = $('.cmm-nav .cmm-chip[data-cat="' + target.getAttribute('data-cat') + '"]', root);
					if (chip) { chip.click(); }
				}
			}
		}
	}

	/* ================================================================ order */

	function setupOrder(root, data) {
		var D = data.dishes;
		var R = data.rules;
		var I = data.i18n;
		window.CMM_SHARED_I18N = I;
		var key = 'cmm-cart-' + data.menu;
		var cart = $('.cmm-cart', root);
		var linesEl = $('.cmm-cart__lines', root);
		var totalsEl = $('.cmm-cart__totals', root);
		var errorsEl = $('.cmm-cart__errors', root);
		var upsell = $('.cmm-upsell', root);
		var mobilebar = $('.cmm-mobilebar', root);
		var guestsIn = $('.cmm-guests', root);
		var childIn = $('.cmm-children', root);
		var emptyEl = $('.cmm-cart__empty', root);
		var emptyText = emptyEl ? emptyEl.textContent : '';

		// The cart holds only dishes and persons; date, delivery and contact
		// details are asked for in the order form on its own page.
		var saved = storageGet(key);
		var state = {
			guests: Number(guestsIn ? guestsIn.value : 0) || 0,
			children: 0,
			lines: []
		};
		if (saved && typeof saved === 'object') {
			['guests', 'children'].forEach(function (k) { if (saved[k] !== undefined) { state[k] = saved[k]; } });
			state.lines = (saved.lines || []).filter(function (l) { return D[l.dish]; });
		}

		function money(n) {
			var m = data.money;
			n = Number(n) || 0;
			var dec = m.decimals || (Math.abs(n - Math.round(n)) > 0.004 ? 2 : 0);
			var s = n.toFixed(dec).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
			if (m.position === 'before') { return m.currency + ' ' + s; }
			if (m.position === 'dash') { return dec ? s : s + ',-'; }
			return s + ' ' + m.currency;
		}
		function numTxt(n) { return String(Math.round(n * 10) / 10).replace('.', ','); }
		function persons() { return (state.guests || 0) + (R.children ? (state.children || 0) : 0); }
		function lineFor(id) {
			for (var i = 0; i < state.lines.length; i++) { if (state.lines[i].dish === id) { return state.lines[i]; } }
			return null;
		}
		function perPerson(d) { return d.unit === 'person' || d.unit === 'portion'; }
		function hasChild(d) { return R.children && perPerson(d) && d.child !== null && d.child !== undefined; }

		function save() { storageSet(key, state); }

		/* --- calculation (mirrors the server) --- */
		function calc() {
			var sub = 0;
			var onReq = false;
			var out = [];
			if (R.fixed) {
				if (R.fixedPrice === null) { onReq = true; } else {
					sub += state.guests * R.fixedPrice + (R.children ? state.children * (R.fixedChild || 0) : 0);
				}
			}
			state.lines.forEach(function (l) {
				var d = D[l.dish];
				if (!d || (R.fixed && d.inMenu)) { return; }
				var qty = Number(l.qty) || 0;
				var child = hasChild(d) ? (Number(l.child) || 0) : 0;
				var total = 0;
				var req = d.price === null || d.unit === 'request';
				if (!req) { total = qty * d.price + child * (d.child || 0); }
				(l.addons || []).forEach(function (idx) {
					var a = d.addons[idx];
					if (a) { total += a.per === 'order' ? Number(a.price) : (qty + child) * Number(a.price); }
				});
				if (req) { onReq = true; }
				sub += total;
				out.push({ line: l, dish: d, total: total, req: req, qty: qty, child: child });
			});
			var pct = 0;
			(R.discounts || []).forEach(function (t) { if (persons() >= t.min_persons) { pct = Math.max(pct, t.percent); } });
			var discount = Math.round(sub * pct) / 100;
			return { lines: out, sub: sub, pct: pct, discount: discount, total: sub - discount, onReq: onReq };
		}

		/* --- rendering --- */
		function render() {
			var c = calc();
			var html = '';
			if (R.fixed) {
				html += '<div class="cmm-line cmm-line--fixed"><div class="cmm-line__top"><strong>' + esc(I.fixedLine) + '</strong><span class="cmm-line__total">' +
					(R.fixedPrice === null ? esc(I.onRequest) : money(state.guests * R.fixedPrice + (R.children ? state.children * (R.fixedChild || 0) : 0))) + '</span></div>' +
					'<div class="cmm-line__meta">' + state.guests + ' × ' + (R.fixedPrice === null ? '' : money(R.fixedPrice)) +
					(R.children && state.children ? ' · ' + state.children + ' ' + esc(I.children) + ' × ' + money(R.fixedChild || 0) : '') + '</div></div>';
			}
			c.lines.forEach(function (x) {
				var d = x.dish;
				var l = x.line;
				var step = d.unit === 'kg' ? 0.5 : 1;
				html += '<div class="cmm-line" data-dish="' + d.id + '">' +
					'<div class="cmm-line__top"><strong class="cmm-line__name">' + esc(d.name) + '</strong>' +
					'<span class="cmm-line__total">' + (x.req ? esc(I.onRequest) : money(x.total)) + '</span></div>' +
					'<div class="cmm-line__ctrl"><div class="cmm-stepper cmm-stepper--small">' +
					'<button type="button" class="cmm-step" data-line-step="-' + step + '" aria-label="−">−</button>' +
					'<input type="number" class="cmm-input cmm-line-qty" min="0" step="' + step + '" value="' + esc(l.qty) + '" aria-label="' + esc(d.qtyName) + '">' +
					'<button type="button" class="cmm-step" data-line-step="' + step + '" aria-label="+">+</button></div>' +
					'<span class="cmm-line__unit">' + esc(hasChild(d) ? I.adults : d.qtyName) + (x.req ? '' : ' × ' + money(d.price)) + '</span>' +
					'<button type="button" class="cmm-line__remove" aria-label="' + esc(I.remove + ' ' + d.name) + '">' + esc(I.remove) + '</button></div>';
				if (hasChild(d)) {
					html += '<div class="cmm-line__ctrl"><div class="cmm-stepper cmm-stepper--small">' +
						'<button type="button" class="cmm-step" data-child-step="-1" aria-label="−">−</button>' +
						'<input type="number" class="cmm-input cmm-line-child" min="0" step="1" value="' + esc(l.child || 0) + '" aria-label="' + esc(I.children) + '">' +
						'<button type="button" class="cmm-step" data-child-step="1" aria-label="+">+</button></div>' +
						'<span class="cmm-line__unit">' + esc(I.children) + ' × ' + money(d.child) + '</span></div>';
				}
				if (d.min && x.qty + x.child < d.min) {
					html += '<p class="cmm-line__warn">' + esc(I.minQty.replace('%s', numTxt(d.min) + ' ' + d.qtyName)) + '</p>';
				}
				if (d.addons && d.addons.length) {
					html += '<div class="cmm-line__addons">';
					d.addons.forEach(function (a, idx) {
						var on = (l.addons || []).indexOf(idx) !== -1;
						html += '<label class="cmm-check"><input type="checkbox" class="cmm-line-addon" value="' + idx + '"' + (on ? ' checked' : '') + '> ' + esc(a.name) +
							' <span class="cmm-muted">(+' + money(a.price) + ' ' + esc(a.per === 'order' ? I.perOrder : d.suffix) + ')</span></label>';
					});
					html += '</div>';
				}
				html += '</div>';
			});
			if (!R.fixed && !c.lines.length) {
				html = '<p class="cmm-cart__empty">' + esc(emptyText) + '</p>';
			}
			linesEl.innerHTML = html;

			var t = '<div class="cmm-total-row"><span>' + esc(I.sum) + '</span><span>' + money(c.sub) + '</span></div>';
			if (c.discount > 0) {
				t += '<div class="cmm-total-row cmm-total-row--discount"><span>' + esc(I.discount) + ' (' + numTxt(c.pct) + ' %)</span><span>−' + money(c.discount) + '</span></div>';
			}
			t += '<div class="cmm-total-row cmm-total-row--grand"><span>' + esc(I.total) + '</span><span>' + money(c.total) + '</span></div>';
			if (c.onReq) { t += '<p class="cmm-hint">' + esc(I.reqNote) + '</p>'; }
			if (R.minOrder > 0 && c.sub < R.minOrder) { t += '<p class="cmm-line__warn">' + esc(I.minOrder.replace('%s', money(R.minOrder))) + '</p>'; }
			totalsEl.innerHTML = t;

			renderUpsell();
			$$('.cmm-add', root).forEach(function (b) {
				var on = !!lineFor(Number(b.getAttribute('data-id')));
				b.classList.toggle('is-added', on);
				b.textContent = on ? '✓ ' + I.added : I.add;
			});
			var count = c.lines.length;
			if (mobilebar) {
				mobilebar.hidden = !(count || R.fixed);
				$('.cmm-mobilebar__info', mobilebar).textContent = (R.fixed ? persons() + ' ' + I.persons : count + ' ' + I.items) + ' · ' + money(c.total);
			}
			save();
		}

		function renderUpsell() {
			if (!upsell) { return; }
			if (!R.upsell) { upsell.hidden = true; return; }
			var chosen = {};
			state.lines.forEach(function (l) { chosen[l.dish] = true; });
			var basis = R.fixed
				? Object.keys(D).map(Number).filter(function (id) { return D[id].inMenu; })
				: Object.keys(chosen).map(Number);
			var ids = [];
			basis.forEach(function (id) {
				var d = D[id];
				if (!d) { return; }
				var rec = (d.rec || []).slice();
				var cat = data.cats[d.cat];
				if (cat) {
					rec = rec.concat(cat.rec || []);
					if (cat.parent && data.cats[cat.parent]) { rec = rec.concat(data.cats[cat.parent].rec || []); }
				}
				rec.forEach(function (r) {
					if (D[r] && !chosen[r] && ids.indexOf(r) === -1 && !(R.fixed && D[r].inMenu)) { ids.push(r); }
				});
			});
			ids = ids.slice(0, 6);
			if (!ids.length) { upsell.hidden = true; return; }
			upsell.hidden = false;
			$('.cmm-upsell__list', upsell).innerHTML = ids.map(function (id) {
				var d = D[id];
				return '<div class="cmm-upsell__item">' + (d.img ? '<img src="' + esc(d.img) + '" alt="" loading="lazy">' : '') +
					'<div class="cmm-upsell__text"><strong>' + esc(d.name) + '</strong><span>' + esc(d.label) + '</span></div>' +
					'<button type="button" class="cmm-btn cmm-btn--small cmm-upsell-add" data-id="' + id + '">+ ' + esc(I.add) + '</button></div>';
			}).join('');
		}

		/* --- actions --- */
		function addDish(id) {
			var d = D[id];
			if (!d) { return; }
			var l = lineFor(id);
			if (!l) {
				var qty = perPerson(d) ? (state.guests || d.min || 1) : (d.min || 1);
				if (d.min && qty < d.min) { qty = d.min; }
				l = { dish: id, qty: qty, child: hasChild(d) ? (state.children || 0) : 0, addons: [], sync: perPerson(d) };
				state.lines.push(l);
			}
			errorsEl.innerHTML = '';
			render();
			var row = $('.cmm-line[data-dish="' + id + '"]', linesEl);
			if (row) {
				row.classList.add('cmm-line--new');
				setTimeout(function () { row.classList.remove('cmm-line--new'); }, 1200);
			}
		}

		function setGuests(n, isChild) {
			n = Math.max(0, Math.round(Number(n) || 0));
			var prop = isChild ? 'children' : 'guests';
			var old = state[prop];
			state[prop] = n;
			// Per-person lines follow the number of persons until edited by hand.
			state.lines.forEach(function (l) {
				var d = D[l.dish];
				if (!d || !perPerson(d) || l.sync === false) { return; }
				if (isChild) {
					if (hasChild(d) && Number(l.child || 0) === old) { l.child = n; }
				} else if (Number(l.qty) === old || !old) {
					l.qty = Math.max(n, d.min || 0);
				}
			});
			if (isChild) { childIn.value = n; } else { guestsIn.value = n; }
			render();
		}

		root.addEventListener('click', function (e) {
			var t = e.target;
			var add = t.closest('.cmm-add, .cmm-upsell-add');
			if (add) {
				addDish(Number(add.getAttribute('data-id')));
				if (add.classList.contains('cmm-add') && window.matchMedia('(max-width: 900px)').matches && mobilebar) {
					toast(root, '✓ ' + I.added);
				}
				return;
			}
			var step = t.closest('[data-step]');
			if (step) {
				var isChild = step.getAttribute('data-target') === 'children';
				setGuests((isChild ? state.children : state.guests) + Number(step.getAttribute('data-step')), isChild);
				return;
			}
			var line = t.closest('.cmm-line');
			if (line && line.getAttribute('data-dish')) {
				var l = lineFor(Number(line.getAttribute('data-dish')));
				if (!l) { return; }
				if (t.closest('.cmm-line__remove')) {
					state.lines = state.lines.filter(function (x) { return x !== l; });
					render();
					return;
				}
				var ls = t.closest('[data-line-step]');
				if (ls) {
					l.qty = Math.max(0, Math.round((Number(l.qty) + Number(ls.getAttribute('data-line-step'))) * 10) / 10);
					l.sync = false;
					if (l.qty <= 0 && !(l.child > 0)) { state.lines = state.lines.filter(function (x) { return x !== l; }); }
					render();
					return;
				}
				var cs = t.closest('[data-child-step]');
				if (cs) {
					l.child = Math.max(0, (Number(l.child) || 0) + Number(cs.getAttribute('data-child-step')));
					l.sync = false;
					render();
				}
			}
			if (t.closest('.cmm-mobilebar__open')) { root.classList.add('cmm--cart-open'); }
			if (t.closest('.cmm-cart__close')) { root.classList.remove('cmm--cart-open'); }
			if (t.closest('.cmm-checkout-btn')) { goCheckout(); }
		});

		root.addEventListener('change', function (e) {
			var t = e.target;
			if (t === guestsIn) { setGuests(t.value, false); return; }
			if (t === childIn) { setGuests(t.value, true); return; }
			var line = t.closest('.cmm-line');
			if (line) {
				var l = lineFor(Number(line.getAttribute('data-dish')));
				if (!l) { return; }
				if (t.classList.contains('cmm-line-qty')) { l.qty = Math.max(0, Number(String(t.value).replace(',', '.')) || 0); l.sync = false; }
				if (t.classList.contains('cmm-line-child')) { l.child = Math.max(0, Math.round(Number(t.value) || 0)); l.sync = false; }
				if (t.classList.contains('cmm-line-addon')) {
					l.addons = $$('.cmm-line-addon:checked', line).map(function (x) { return Number(x.value); });
				}
				render();
			}
		});

		/* --- checkout --- */
		function payload(isCheckout) {
			return {
				menu: data.menu,
				checkout: isCheckout ? 1 : 0,
				cart: {
					guests: state.guests,
					children: state.children,
					lines: state.lines.map(function (l) { return { dish: l.dish, qty: l.qty, child: l.child || 0, addons: l.addons || [] }; })
				}
			};
		}

		function post(isCheckout) {
			var headers = { 'Content-Type': 'application/json' };
			if (data.nonce) { headers['X-WP-Nonce'] = data.nonce; }
			return fetch(data.rest, { method: 'POST', headers: headers, credentials: 'same-origin', body: JSON.stringify(payload(isCheckout)) })
				.then(function (r) { return r.json(); });
		}

		// The server checks the cart and answers with the address of the page
		// with the order form; the list of dishes is filled in there.
		function goCheckout() {
			var btn = $('.cmm-checkout-btn', root);
			btn.disabled = true;
			var label = btn.textContent;
			btn.textContent = I.checking;
			errorsEl.innerHTML = '';
			post(true).then(function (r) {
				if (r && r.ok && r.redirect) {
					window.location.href = r.redirect;
					return;
				}
				btn.disabled = false;
				btn.textContent = label;
				var errs = (r && r.errors && r.errors.length) ? r.errors : [(r && r.message) || I.error];
				errorsEl.innerHTML = '<ul>' + errs.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>';
				errorsEl.scrollIntoView({ block: 'center', behavior: 'smooth' });
			}).catch(function () {
				btn.disabled = false;
				btn.textContent = label;
				errorsEl.innerHTML = '<p>' + esc(I.error) + '</p>';
			});
		}

		// Initial UI state.
		if (guestsIn) { guestsIn.value = state.guests; }
		if (childIn) { childIn.value = state.children; }
		render();
	}

	function init(root) {
		if (root.getAttribute('data-cmm-ready')) { return; }
		root.setAttribute('data-cmm-ready', '1');
		setupBrowse(root);
		var el = root.querySelector('script.cmm-data');
		if (el) {
			try { setupOrder(root, JSON.parse(el.textContent)); } catch (e) { if (window.console) { console.error(e); } }
		}
	}

	/* ================================================================ several menus */

	// [catalog_commerce] without id and several menus: one search and one set of
	// filters for all menus, buttons “All · Breakfast · Lunch …”, the menus one
	// under another. A link to a menu (#meny-ID) shows only that menu.
	function setupMulti(box) {
		if (box.getAttribute('data-cmm-ready')) { return; }
		box.setAttribute('data-cmm-ready', '1');
		var search = $('.cmm-search__input', box);
		var noRes = $(':scope > .cmm-noresults', box);
		var menus = $$('.cmm-multi__menu', box);
		var chips = $$('.cmm-nav--menus .cmm-chip', box);
		var activeMenu = '';
		var diets = [];
		var without = [];

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var filtering = words.length || diets.length || without.length;
			var any = false;
			menus.forEach(function (menu) {
				var menuOk = !activeMenu || menu.getAttribute('data-menu-id') === activeMenu;
				var menuAny = false;
				$$('.cmm-cat', menu).forEach(function (cat) {
					var catAny = false;
					$$('.cmm-dish', cat).forEach(function (art) {
						var key = art.getAttribute('data-search') || '';
						var d = (art.getAttribute('data-diets') || '').split(' ');
						var a = (art.getAttribute('data-allergens') || '').split(' ');
						var ok = menuOk &&
							words.every(function (w) { return key.indexOf(w) !== -1; }) &&
							diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
							!without.some(function (x) { return a.indexOf(x) !== -1; });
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
					sub.hidden = !!filtering && !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
				});
				// Without a search or filter a chosen menu shows even when it has no dishes.
				menu.hidden = !(menuOk && (menuAny || !filtering));
				if (!menu.hidden) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
		}

		function choose(id, push) {
			activeMenu = id;
			chips.forEach(function (c) {
				var on = (c.getAttribute('data-menu-filter') || '') === id;
				c.classList.toggle('is-active', on);
				c.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			if (push && window.history && window.history.replaceState) {
				window.history.replaceState(null, '', id ? '#meny-' + id : location.pathname + location.search);
			}
			apply();
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				choose(chip.getAttribute('data-menu-filter') || '', true);
				if (box.getBoundingClientRect().top < 0) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
			});
		});
		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}
		$$('.cmm-chip--diet', box).forEach(function (chip) {
			chip.addEventListener('click', function () {
				var k = chip.getAttribute('data-diet');
				var on = chip.getAttribute('aria-pressed') !== 'true';
				chip.setAttribute('aria-pressed', on ? 'true' : 'false');
				chip.classList.toggle('is-active', on);
				diets = on ? diets.concat([k]) : diets.filter(function (x) { return x !== k; });
				apply();
			});
		});
		$$('.cmm-allergen-filter input', box).forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = $$('.cmm-allergen-filter input:checked', box).map(function (x) { return x.value; });
				var sum = $('.cmm-allergen-filter summary', box);
				if (sum) { sum.classList.toggle('is-active', without.length > 0); }
				apply();
			});
		});

		// #meny-ID: only that menu.
		var m = /^#meny-(\d+)$/.exec(location.hash);
		if (m && $('.cmm-multi__menu[data-menu-id="' + m[1] + '"]', box)) { choose(m[1], false); }
	}

	function boot() {
		$$('.cmm-multi').forEach(setupMulti);
		$$('.cmm[data-menu]').forEach(init);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
