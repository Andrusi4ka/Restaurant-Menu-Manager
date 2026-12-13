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
			guestsIn: $('.cmm-cart-guests', el),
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
		if (C.preview) { s = JSON.parse(JSON.stringify(C.preview.cart)); } // The preview of the appearance: its demo cart.
		state = {
			guests: s && s.guests > 0 ? Math.round(s.guests) : 1, // At least one person.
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
			items: state.items.map(function (i) {
				return { menu: i.menu, dish: i.dish, qty: i.qty, picks: i.picks || [] };
			})
		};
	}

