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
		state.items.push({ menu: menu, dish: dish, qty: qty, addons: [], pp: pp, sync: pp && !own, min: min, picks: picks || [] });
		changed();
		if (String(C.toast) !== '0') { toast('✓ ' + I.inCart, true); } // Off in the settings: the button and the cart icon show it.
		bump();
	}

	// The number of persons; lines per person follow it until changed by hand.
	function setGuests(n) {
		n = Math.max(1, Math.round(Number(n) || 0)); // At least one person.
		var old = state.guests;
		state.guests = n;
		state.items.forEach(function (it) {
			if (!it.pp || it.sync === false || !it.dish) { return; }
			if (Number(it.qty) === old || !old) {
				it.qty = Math.max(n, it.min || 0, 1);
			}
		});
		panes.forEach(function (p) { p.guestsIn.value = n; });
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

