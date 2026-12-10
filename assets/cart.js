/**
 * Restaurant Menu Manager – one cart for the whole website.
 *
 * The cart is kept in the browser (localStorage). “Add” on a dish (or “Add the
 * menu” on a complex menu) puts it in. It is shown in the side panel (opened by
 * [cmm_cart_button] or [cmm_cart_icon]) and on a page with [cmm_cart]. The server calculates the prices and checks the order
 * (REST /cart); this script only keeps the cart and shows what the server says.
 */
(function () {
	'use strict';

	var C = window.CMM_CART;
	var box = document.querySelector('.cmm-cartbox');
	if (!C || !box) { return; }
	var I = C.i18n;

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	var drawer = $('.cmm-drawer', box);
	var panel = $('.cmm-drawer__panel', box);
	var pageView = $('.cmm-cartview');  // [cmm_cart] on this page.
	var orderStep = $('.cmm-orderstep', box); // The order form as the second step (Settings: “In the cart”).

	// Every place where the cart is shown: the panel and [cmm_cart].
	var panes = $$('.cmm-cartpane').map(function (el) {
		return {
			el: el,
			lines: $('.cmm-cart__lines', el),
			empty: $('.cmm-cart__empty', el),
			foot: $('.cmm-drawer__foot', el),
			totals: $('.cmm-cart__totals', el),
			errors: $('.cmm-cart__errors', el),
			persons: $('.cmm-drawer__persons', el),
			childrenRow: $('.cmm-drawer__children', el),
			guestsLabel: $('.cmm-drawer__guests-label', el),
			guestsIn: $('.cmm-cart-guests', el),
			childIn: $('.cmm-cart-children', el),
			checkoutBtn: $('.cmm-checkout-btn', el)
		};
	});
	function paneOf(node) {
		for (var i = 0; i < panes.length; i++) { if (panes[i].el.contains(node)) { return panes[i]; } }
		return null;
	}

	/* ---------------------------------------------------------------- state */

	var state;
	var view = null;        // The last answer of the server.
	var showErrors = false; // Problems are shown after “Continue to order”.
	var lastFocus = null;

	// The order form on the page of the cart ([cmm_cart] and the form on one
	// page): it is filled while the cart changes, “Continue to order” is not
	// needed. (The form as the second step of the cart is not this one.)
	var inlineForm = null;
	if (pageView && C.form && C.form.id) {
		inlineForm = $$('form[id="wpforms-form-' + C.form.id + '"]').filter(function (f) { return !f.closest('.cmm-orderstep'); })[0] || null;
	}
	if (inlineForm) {
		pageView.classList.add('has-inline-form');
		showErrors = true; // No button to click first: problems are shown at once.
		var mark = document.createElement('input');
		mark.type = 'hidden';
		mark.name = 'cmm_inline'; // The server does not send this form without dishes.
		mark.value = '1';
		inlineForm.appendChild(mark);
	}
	// Give the form the order: the draft token and the order text (or nothing).
	function fillInline(r) {
		if (!inlineForm) { return; }
		var tok = $('input[name="cmm_token"]', inlineForm);
		var field = C.form.field ? $('[name="wpforms[fields][' + C.form.field + ']"]', inlineForm) : null;
		var ok = !!(r && r.token);
		state.token = ok ? r.token : state.token;
		if (tok) { tok.value = ok ? r.token : ''; }
		if (field) {
			field.value = ok ? (r.summary || '') : '';
			field.readOnly = true;
		}
	}

	function load() {
		var s = null;
		try { s = JSON.parse(window.localStorage.getItem(C.storage) || 'null'); } catch (e) {}
		state = {
			guests: s && s.guests > 0 ? Math.round(s.guests) : 1, // At least one person.
			children: s && s.children > 0 ? Math.round(s.children) : 0,
			items: s && Array.isArray(s.items) ? s.items.filter(function (i) { return i && i.menu; }) : [],
			total: s && s.total ? String(s.total) : '',
			token: s && s.token ? String(s.token) : '' // Draft for the order form on the cart page.
		};
	}
	function save() {
		try { window.localStorage.setItem(C.storage, JSON.stringify(state)); } catch (e) {}
	}

	// The last answer of the server, kept with the cart it was for: the cart is
	// shown at once when opened, and checked again by the server meanwhile.
	var VIEW = C.storage + '-view';
	function cartKey() { return JSON.stringify(payload()); }
	function saveView() {
		try { window.localStorage.setItem(VIEW, JSON.stringify({ key: cartKey(), view: view })); } catch (e) {}
	}
	// The kept answer when it is for this cart (exact = only for exactly this cart).
	function keptView(exact) {
		var k = null;
		try { k = JSON.parse(window.localStorage.getItem(VIEW) || 'null'); } catch (e) {}
		if (!k || !k.view || !k.view.parts) { return null; }
		return !exact || k.key === cartKey() ? k.view : null;
	}
	function viewIsFresh() { return !!view && !!keptView(true); }
	function find(menu, dish) {
		for (var i = 0; i < state.items.length; i++) {
			if (state.items[i].menu === menu && state.items[i].dish === dish) { return state.items[i]; }
		}
		return null;
	}
	function byKey(key) {
		var p = String(key).split(':');
		return find(Number(p[0]), Number(p[1]));
	}
	function removeItem(it) {
		state.items = state.items.filter(function (x) { return x !== it; });
	}
	function payload() {
		return {
			guests: state.guests,
			children: state.children,
			items: state.items.map(function (i) {
				return { menu: i.menu, dish: i.dish, qty: i.qty, child: i.child || 0, addons: i.addons || [], picks: i.picks || [] };
			})
		};
	}

	/* ---------------------------------------------------------------- server */

	var seq = 0;
	var timer = null;

	function post(checkout) {
		var headers = { 'Content-Type': 'application/json' };
		if (C.nonce) { headers['X-WP-Nonce'] = C.nonce; }
		return fetch(C.rest, {
			method: 'POST',
			headers: headers,
			credentials: 'same-origin',
			body: JSON.stringify({ cart: payload(), checkout: checkout ? 1 : 0, inline: inlineForm && !checkout ? 1 : 0, token: state.token || '' })
		}).then(function (r) { return r.json(); });
	}

	function busy(on) {
		panes.forEach(function (p) { p.el.classList.toggle('is-busy', on); });
	}

	// Ask the server for the cart (a little later, so quick clicks make one
	// request; at once with now = true).
	function refresh(now) {
		clearTimeout(timer);
		if (!state.items.length) {
			view = null;
			state.total = '';
			fillInline(null);
			save();
			renderAll();
			return;
		}
		busy(true);
		timer = setTimeout(function () {
			var my = ++seq;
			post(false).then(function (r) {
				if (my !== seq) { return; } // An older answer.
				busy(false);
				if (!r || !r.parts) { return; }
				view = r;
				state.total = r.total;
				fillInline(r);
				save();
				saveView();
				renderAll();
			}).catch(function () {
				if (my === seq) { busy(false); }
			});
		}, now ? 0 : 180);
	}

	/* ---------------------------------------------------------------- showing */

	function countText(n) { return n + ' ' + (n === 1 ? I.dish1 : I.dishes); }

	// The cart buttons [cmm_cart_button] and the cart icons [cmm_cart_icon].
	function renderFab() {
		var n = state.items.length;
		var floating = false;
		$$('.cmm-fab').forEach(function (b) {
			if (b.classList.contains('cmm-fab--float')) {
				b.hidden = !n || !!pageView; // On the cart page the cart is already there.
				floating = floating || !b.hidden;
			}
			$('.cmm-fab__count', b).textContent = n ? countText(n) : '';
			$('.cmm-fab__total', b).textContent = n ? state.total || '' : '';
		});
		document.documentElement.classList.toggle('cmm-has-cart', floating);
		$$('.cmm-carticon').forEach(function (a) {
			$$('.cmm-carticon__count', a).forEach(function (c) {
				c.hidden = !n;
				c.textContent = n;
			});
			var t = $('.cmm-carticon__total', a);
			if (t) { t.textContent = n ? state.total || '' : ''; }
			a.classList.toggle('has-items', !!n);
			var name = $('.cmm-carticon__text', a);
			a.setAttribute('aria-label', (name ? name.textContent : '') + (n ? ': ' + countText(n) : ''));
		});
	}

	// “Add” buttons on the page: “✓ Added” for what is in the cart.
	function renderButtons() {
		$$('.cmm-add[data-menu]').forEach(function (b) {
			var on = !!find(Number(b.getAttribute('data-menu')), Number(b.getAttribute('data-id')));
			b.classList.toggle('is-added', on);
			b.textContent = on ? '✓ ' + I.added : I.add;
		});
		$$('.cmm-add-set[data-menu]').forEach(function (b) {
			var on = !!find(Number(b.getAttribute('data-menu')), 0);
			b.classList.toggle('is-added', on);
			b.textContent = on ? '✓ ' + I.added : I.addMenu;
		});
	}

	function stepper(cls, stepAttr, step, value, label) {
		return '<div class="cmm-stepper cmm-stepper--small">' +
			'<button type="button" class="cmm-step" ' + stepAttr + '="-' + step + '" aria-label="−">−</button>' +
			'<input type="number" class="cmm-input ' + cls + '" min="0" step="' + step + '" value="' + esc(value) + '" aria-label="' + esc(label) + '">' +
			'<button type="button" class="cmm-step" ' + stepAttr + '="' + step + '" aria-label="+">+</button></div>';
	}

	// Picture of the dish, or the first letter of its name when it has none.
	function mediaHtml(l) {
		var inner = l.img
			? '<img src="' + esc(l.img) + '" alt="" loading="lazy" decoding="async">'
			: '<span class="cmm-line__letter">' + esc(String(l.name || '?').trim().charAt(0).toUpperCase()) + '</span>';
		return '<div class="cmm-line__media' + (l.img ? '' : ' is-empty') + '" aria-hidden="true">' + inner + (l.set ? '<span class="cmm-line__set">' + esc(I.set) + '</span>' : '') + '</div>';
	}

	function lineHtml(l) {
		var it = byKey(l.key);
		if (!it) { return ''; }
		var remove = '<button type="button" class="cmm-line__remove" aria-label="' + esc(I.remove + ' ' + l.name) + '">' + esc(I.remove) + '</button>';
		if (l.gone) {
			return '<div class="cmm-line cmm-line--gone" data-key="' + esc(l.key) + '">' + mediaHtml(l) + '<div class="cmm-line__body"><div class="cmm-line__top"><strong class="cmm-line__name">' + esc(l.name || I.gone) + '</strong></div>' +
				'<div class="cmm-line__ctrl"><span class="cmm-line__warn">' + esc(I.gone) + '</span>' + remove + '</div></div></div>';
		}
		var h = '<div class="cmm-line' + (l.set ? ' cmm-line--set' : '') + '" data-key="' + esc(l.key) + '">' + mediaHtml(l) + '<div class="cmm-line__body">' +
			'<div class="cmm-line__top"><strong class="cmm-line__name">' + esc(l.name) + '</strong><span class="cmm-line__total">' + esc(l.total) + '</span></div>' +
			(l.desc ? '<p class="cmm-line__desc">' + esc(l.desc) + '</p>' : '') +
			'<div class="cmm-line__ctrl">' + stepper('cmm-line-qty', 'data-line-step', l.step, it.qty, l.qtyName) +
			'<span class="cmm-line__unit">' + esc(l.qtyName) + (l.price ? '<span class="cmm-line__each"> × ' + esc(l.price) + '</span>' : '') + '</span>' + remove + '</div>';
		if (l.hasChild) {
			h += '<div class="cmm-line__ctrl">' + stepper('cmm-line-child', 'data-child-step', 1, it.child || 0, I.children) +
				'<span class="cmm-line__unit">' + esc(I.children) + (l.childPrice ? '<span class="cmm-line__each"> × ' + esc(l.childPrice) + '</span>' : '') + '</span></div>';
		}
		if (l.warn) { h += '<p class="cmm-line__warn">' + esc(l.warn) + '</p>'; }
		if (l.addons && l.addons.length) {
			h += '<div class="cmm-line__addons">';
			l.addons.forEach(function (a) {
				h += '<label class="cmm-check"><input type="checkbox" class="cmm-line-addon" value="' + esc(a.idx) + '"' + (a.on ? ' checked' : '') + '> ' +
					esc(a.name) + ' <span class="cmm-muted">(' + esc(a.price) + ')</span></label>';
			});
			h += '</div>';
		}
		return h + '</div></div>';
	}

	function renderPane(p) {
		var empty = !state.items.length;
		p.empty.hidden = !empty;
		p.foot.hidden = empty;
		if (empty) {
			p.lines.innerHTML = '';
			p.persons.hidden = true;
			p.errors.innerHTML = '';
			return;
		}
		if (!view) { // Waiting for the server.
			p.foot.hidden = true;
			p.persons.hidden = true;
			p.lines.innerHTML = '<p class="cmm-cart__loading" role="status"><span class="cmm-spinner" aria-hidden="true"></span>' + esc(I.loading) + '</p>';
			return;
		}

		p.persons.hidden = !view.needGuests;
		p.childrenRow.hidden = !view.needChildren;
		p.guestsLabel.textContent = p.guestsLabel.getAttribute(view.needChildren ? 'data-adults' : 'data-persons');
		if (document.activeElement !== p.guestsIn) { p.guestsIn.value = state.guests; }
		if (document.activeElement !== p.childIn) { p.childIn.value = state.children; }

		var many = view.parts.length > 1;
		var html = '';
		view.parts.forEach(function (part) {
			var lines = part.lines.map(lineHtml).join('');
			if (!lines) { return; }
			html += '<div class="cmm-cart__part">' + (many && !part.fixed ? '<h3 class="cmm-cart__menu">' + esc(part.name) + '</h3>' : '') + lines + '</div>';
		});
		// Keep the place of the cursor when the lines are drawn again.
		var focus = document.activeElement && p.lines.contains(document.activeElement) ? document.activeElement : null;
		var fKey = focus && focus.closest('.cmm-line') ? focus.closest('.cmm-line').getAttribute('data-key') : null;
		var fCls = focus ? focus.className : '';
		p.lines.innerHTML = html;
		if (fKey) {
			var again = $('.cmm-line[data-key="' + fKey + '"] [class="' + fCls + '"]', p.lines);
			if (again && again.focus) { again.focus(); }
		}

		var t = '';
		view.totals.forEach(function (r, i) {
			var last = i === view.totals.length - 1;
			t += '<div class="cmm-total-row' + (last ? ' cmm-total-row--grand' : '') + '"><span>' + esc(r[0]) + '</span><span>' + esc(r[1]) + '</span></div>';
		});
		if (view.note) { t += '<p class="cmm-hint">' + esc(view.note) + '</p>'; }
		p.totals.innerHTML = t;
		p.errors.innerHTML = showErrors && view.errors && view.errors.length
			? '<ul>' + view.errors.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '';
	}

	function renderPanes() { panes.forEach(renderPane); }

	function renderAll() {
		renderFab();
		renderButtons();
		renderPanes();
	}

	var toastTimer;
	// withOpen: “Open the cart” by the message (it stays a little longer).
	function toast(msg, withOpen) {
		var t = $('.cmm-toast', box);
		if (!t) {
			t = document.createElement('div');
			t.className = 'cmm-toast';
			t.setAttribute('role', 'status');
			box.appendChild(t);
		}
		t.textContent = msg;
		if (withOpen) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'cmm-toast__open';
			b.setAttribute('data-cmm-open', '');
			b.textContent = I.openCart;
			t.appendChild(b);
		}
		t.classList.toggle('has-open', !!withOpen);
		t.classList.remove('is-out');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.classList.add('is-out'); }, withOpen ? 3500 : 1800);
	}

	function bump() {
		$$('.cmm-carticon, .cmm-fab').forEach(function (el) {
			el.classList.remove('is-bump');
			void el.offsetWidth; // Restart the animation.
			el.classList.add('is-bump');
		});
	}

	/* ---------------------------------------------------------------- second step: the order form */

	// Show the order form in the cart where “Continue to order” was clicked.
	function showStep2(p) {
		p.el.appendChild(orderStep);
		orderStep.hidden = false;
		p.el.classList.add('is-step2');
		$('.cmm-orderstep__sum', orderStep).textContent = state.items.length
			? countText(state.items.length) + (state.total ? ' · ' + state.total : '') : '';
		orderStep.scrollTop = 0;
		var back = $('.cmm-orderstep__back', orderStep);
		if (back) { back.focus(); }
	}
	function backToCart() {
		if (!orderStep) { return; }
		panes.forEach(function (p) { p.el.classList.remove('is-step2'); });
		orderStep.hidden = true;
	}
	// The server said yes: give the form the order (token + text) and show it.
	function toStep2(p, r) {
		var form = orderStep && $('form', orderStep);
		if (!form) { // The form was sent already (its thank-you message is there): start again.
			toast(I.reload);
			setTimeout(function () { window.location.reload(); }, 1200);
			return;
		}
		var tok = $('input[name="cmm_token"]', form);
		if (tok) { tok.value = r.token; }
		if (C.form && C.form.field) {
			var f = $('[name="wpforms[fields][' + C.form.field + ']"]', form);
			if (f) { f.value = r.summary || ''; f.readOnly = true; }
		}
		showStep2(p);
	}

	/* ---------------------------------------------------------------- the panel */

	function open() {
		// On the cart page: go to the cart on the page instead.
		if (pageView) {
			pageView.scrollIntoView({ behavior: 'smooth', block: 'start' });
			return;
		}
		if (!drawer.hidden) { return; }
		lastFocus = document.activeElement;
		drawer.hidden = false;
		document.documentElement.classList.add('cmm-noscroll');
		panel.focus();
		renderPanes(); // At once with the kept answer, or “Loading…”.
		refresh(true); // Prices could have changed since: checked again.
	}
	function close() {
		if (drawer.hidden) { return; }
		drawer.hidden = true;
		backToCart();
		document.documentElement.classList.remove('cmm-noscroll');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	/* ---------------------------------------------------------------- changes */

	function changed() {
		save();
		renderFab();
		renderButtons();
		refresh();
	}

	// A complex menu put together by the customer (“choose 7, 8 or 9 dishes”): the “Choose” buttons
	// of its dishes, the number chosen and its price by “Add the menu”, which works only for a number
	// of the choice. In the cart the menu keeps the dishes chosen (picks); the server checks them.
	function choiceOf(btn) {
		try { return JSON.parse(btn.getAttribute('data-choice') || 'null'); } catch (e) { return null; }
	}
	function picksIn(root, menu) {
		return $$('.cmm-pick[data-menu="' + menu + '"][aria-pressed="true"]', root).map(function (b) { return Number(b.getAttribute('data-id')); });
	}
	function renderChoice(root) {
		$$('.cmm-add-set[data-choice]', root).forEach(function (btn) {
			var tiers = choiceOf(btn) || {};
			var menu = btn.getAttribute('data-menu');
			var n = picksIn(root, menu).length;
			var max = Math.max.apply(null, Object.keys(tiers).map(Number).concat([0]));
			var ok = Object.prototype.hasOwnProperty.call(tiers, String(n));
			btn.disabled = !ok;
			var st = btn.parentNode && $('.cmm-choice__status', btn.parentNode);
			if (st) {
				st.textContent = ok ? String(btn.getAttribute('data-ok') || '').replace('%1$d', n).replace('%2$s', tiers[String(n)])
					: String(btn.getAttribute('data-need') || '').replace(/^([^0-9]*)0/, '$1' + n);
				st.classList.toggle('is-ok', ok);
			}
			// In the cart with other dishes than those chosen now: “Add the menu” again (it takes these).
			var had = find(Number(menu), 0);
			if (had && (had.picks || []).slice().sort().join() !== picksIn(root, menu).sort().join()) {
				btn.classList.remove('is-added');
				btn.textContent = I.addMenu;
			}
			// No more than the largest number: the other “Choose” buttons wait.
			$$('.cmm-pick[data-menu="' + menu + '"]', root).forEach(function (b) {
				b.disabled = n >= max && b.getAttribute('aria-pressed') !== 'true';
			});
		});
	}
	function setPick(b, on) {
		b.setAttribute('aria-pressed', on ? 'true' : 'false');
		b.classList.toggle('is-on', on);
		b.textContent = b.getAttribute(on ? 'data-on' : 'data-off');
	}
	// The dishes chosen before (in the cart) chosen again on the page.
	function restorePicks() {
		state.items.forEach(function (it) {
			if (it.dish || !it.picks || !it.picks.length) { return; }
			$$('.cmm-pick[data-menu="' + it.menu + '"]').forEach(function (b) {
				if (it.picks.indexOf(Number(b.getAttribute('data-id'))) > -1) { setPick(b, true); }
			});
		});
		$$('.cmm').forEach(renderChoice);
	}

	function add(btn) {
		var menu = Number(btn.getAttribute('data-menu'));
		var isSet = btn.classList.contains('cmm-add-set');
		var dish = isSet ? 0 : Number(btn.getAttribute('data-id'));
		var tiers = isSet ? choiceOf(btn) : null;
		var picks = null;
		if (tiers) {
			picks = picksIn(btn.closest('.cmm') || document, menu);
			if (!Object.prototype.hasOwnProperty.call(tiers, String(picks.length))) { return; }
			// Chosen again: the menu in the cart takes the new dishes.
			var had = find(menu, 0);
			if (had) { removeItem(had); }
		}
		if (find(menu, dish)) { open(); return; } // Already in the cart: show it.
		var min = Number(btn.getAttribute('data-min')) || 0;
		var pp = isSet || btn.getAttribute('data-pp') === '1'; // Counted per person.
		// The dish window's − 1 +, or the card's (by its “Add”).
		var cardQty = btn.closest('.cmm-dish__actions') && $('.cmm-dish__qty input', btn.closest('.cmm-dish__actions'));
		var want = Number(btn.getAttribute('data-qty')) || (cardQty ? Math.max(1, Math.round(Number(cardQty.value) || 1)) : 1);
		// A complex menu with its own number of persons (− N + by “Add the menu”): that many, not following the cart's persons.
		var box = isSet && btn.closest('.cmm-fixed');
		var persons = box && $('.cmm-fixed__persons input', box);
		var own = persons ? Math.max(1, Math.round(Number(persons.value) || 1)) : 0;
		var qty = own ? Math.max(min, own) : (pp ? Math.max(min, state.guests || 1) : Math.max(min, want));
		state.items.push({ menu: menu, dish: dish, qty: qty, child: pp && !isSet ? state.children : 0, addons: [], pp: pp, sync: pp && !own, min: min, picks: picks || [] });
		changed();
		if (String(C.toast) !== '0') { toast('✓ ' + I.inCart, true); } // Off in the settings: the button and the cart icon show it.
		bump();
	}

	// The number of persons; lines per person follow it until changed by hand.
	function setGuests(n, isChild) {
		n = Math.max(isChild ? 0 : 1, Math.round(Number(n) || 0)); // At least one person.
		var prop = isChild ? 'children' : 'guests';
		var old = state[prop];
		state[prop] = n;
		state.items.forEach(function (it) {
			if (!it.pp || it.sync === false || !it.dish) { return; }
			if (isChild) {
				if (Number(it.child || 0) === old) { it.child = n; }
			} else if (Number(it.qty) === old || !old) {
				it.qty = Math.max(n, it.min || 0, 1);
			}
		});
		panes.forEach(function (p) { (isChild ? p.childIn : p.guestsIn).value = n; });
		changed();
	}

	function checkout(p) {
		var btn = p.checkoutBtn;
		showErrors = true;
		var label = btn.textContent;
		btn.disabled = true;
		btn.textContent = I.checking;
		clearTimeout(timer);
		var my = ++seq;
		function done() {
			btn.disabled = false;
			btn.textContent = label;
		}
		post(true).then(function (r) {
			if (r && r.ok && r.redirect) {
				window.location.href = r.redirect;
				return;
			}
			done();
			if (r && r.ok && r.token && orderStep) {
				showErrors = false;
				toStep2(p, r);
				return;
			}
			if (my === seq && r && r.parts) { view = r; }
			renderPanes();
			if (!r || !r.parts || (r.ok && !r.redirect)) {
				p.errors.innerHTML = '<ul><li>' + esc((r && r.errors && r.errors[0]) || (r && r.message) || I.error) + '</li></ul>';
			}
			p.errors.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
		}).catch(function () {
			done();
			p.errors.innerHTML = '<p>' + esc(I.error) + '</p>';
		});
	}

	/* ---------------------------------------------------------------- events */

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t.closest) { return; }
		// − 1 + by “Add” on a dish card.
		var cq = t.closest('[data-card-q]');
		if (cq) {
			var cin = cq.parentNode && $('input', cq.parentNode);
			if (cin) { cin.value = Math.max(Number(cin.min) || 1, (Number(cin.value) || 1) + Number(cq.getAttribute('data-card-q'))); }
			return;
		}
		// − N + of a complex menu's persons.
		var fq = t.closest('[data-fx-q]');
		if (fq) {
			var pin = fq.parentNode && $('input', fq.parentNode);
			if (pin) { pin.value = Math.max(Number(pin.min) || 1, (Number(pin.value) || 1) + Number(fq.getAttribute('data-fx-q'))); }
			return;
		}
		var pk = t.closest('.cmm-pick');
		if (pk && !pk.disabled) {
			setPick(pk, pk.getAttribute('aria-pressed') !== 'true');
			renderChoice(pk.closest('.cmm') || document);
			return;
		}
		var b = t.closest('.cmm-add[data-menu], .cmm-add-set[data-menu]');
		// In the dish window the click is passed on to the same button in the menu.
		if (b && !b.closest('.cmm-dmodal')) { add(b); return; }
		if (t.closest('[data-cmm-open]')) {
			e.preventDefault();
			// “Goes to a page”: there (on that page itself: to the cart on it).
			if (C.page && !pageView) { window.location.href = C.page; return; }
			var tt = t.closest('.cmm-toast');
			if (tt) { tt.classList.add('is-out'); }
			open();
			return;
		}
		if (t.closest('[data-cmm-page]') && pageView) { e.preventDefault(); open(); return; }
		if (t.closest('.cmm-drawer__close') || t.classList.contains('cmm-drawer__backdrop')) { close(); return; }
		if (t.closest('.cmm-orderstep__back')) { backToCart(); return; }

		var p = paneOf(t);
		if (!p) { return; }
		if (t.closest('.cmm-checkout-btn')) { checkout(p); return; }
		var gs = t.closest('[data-guests-step]');
		if (gs) {
			var isChild = gs.getAttribute('data-target') === 'children';
			setGuests((isChild ? state.children : state.guests) + Number(gs.getAttribute('data-guests-step')), isChild);
			return;
		}
		var row = t.closest('.cmm-line');
		var it = row && byKey(row.getAttribute('data-key'));
		if (!it) { return; }
		if (t.closest('.cmm-line__remove')) {
			removeItem(it);
			changed();
			return;
		}
		var ls = t.closest('[data-line-step]');
		if (ls) {
			it.qty = Math.max(0, Math.round((Number(it.qty) + Number(ls.getAttribute('data-line-step'))) * 10) / 10);
			it.sync = false;
			if (it.qty <= 0 && !(it.child > 0)) { removeItem(it); }
			$('.cmm-line-qty', row).value = it.qty;
			changed();
			return;
		}
		var cs = t.closest('[data-child-step]');
		if (cs) {
			it.child = Math.max(0, (Number(it.child) || 0) + Number(cs.getAttribute('data-child-step')));
			it.sync = false;
			$('.cmm-line-child', row).value = it.child;
			changed();
		}
	});

	document.addEventListener('change', function (e) {
		var t = e.target;
		var p = paneOf(t);
		if (!p) { return; }
		if (t === p.guestsIn) { setGuests(t.value, false); return; }
		if (t === p.childIn) { setGuests(t.value, true); return; }
		var row = t.closest('.cmm-line');
		var it = row && byKey(row.getAttribute('data-key'));
		if (!it) { return; }
		if (t.classList.contains('cmm-line-qty')) {
			it.qty = Math.max(0, Number(String(t.value).replace(',', '.')) || 0);
			it.sync = false;
		}
		if (t.classList.contains('cmm-line-child')) {
			it.child = Math.max(0, Math.round(Number(t.value) || 0));
			it.sync = false;
		}
		if (t.classList.contains('cmm-line-addon')) {
			it.addons = $$('.cmm-line-addon:checked', row).map(function (x) { return Number(x.value); });
		}
		changed();
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !drawer.hidden) { close(); }
	});

	// The same cart in other tabs.
	window.addEventListener('storage', function (e) {
		if (e.key !== C.storage) { return; }
		load();
		view = keptView(false);
		renderAll();
		if (!drawer.hidden || pageView) { refresh(); }
	});

	// Emptied after the order is sent (see CMM_WPForms).
	window.CMMCart = {
		clear: function () {
			state = { guests: 1, children: 0, items: [], total: '', token: '' };
			view = null;
			showErrors = false;
			save();
			try { window.localStorage.removeItem(VIEW); } catch (e) {}
			renderAll();
		},
		open: open
	};

	load();
	restorePicks(); // A menu put together: its dishes chosen before, chosen again on the page.
	view = state.items.length ? keptView(false) : null;
	renderAll();
	if (pageView) {
		refresh(true); // The cart is on this page: show it now.
	} else if (state.items.length && !viewIsFresh()) {
		// Something in the cart and no answer for it yet: ask the server while
		// the visitor looks at the page, so the cart opens at once.
		var idle = window.requestIdleCallback || function (f) { return setTimeout(f, 600); };
		idle(function () { refresh(true); });
	}

	// The form was sent without AJAX: the page came back with its thank-you
	// message or its errors – show them in the cart again.
	if (orderStep && $('.wpforms-confirmation-container, .wpforms-confirmation-container-full, .wpforms-error-container, .wpforms-error', orderStep)) {
		var inPage = pageView && paneOf(pageView);
		if (inPage) {
			showStep2(inPage);
			pageView.scrollIntoView({ block: 'start' });
		} else {
			drawer.hidden = false;
			document.documentElement.classList.add('cmm-noscroll');
			showStep2(paneOf(panel));
		}
	}
})();
