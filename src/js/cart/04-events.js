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
			setGuests(state.guests + Number(gs.getAttribute('data-guests-step')));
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
			if (it.qty <= 0) { removeItem(it); }
			$('.cmm-line-qty', row).value = it.qty;
			changed();
		}
	});

	document.addEventListener('change', function (e) {
		var t = e.target;
		var p = paneOf(t);
		if (!p) { return; }
		if (t === p.guestsIn) { setGuests(t.value); return; }
		var row = t.closest('.cmm-line');
		var it = row && byKey(row.getAttribute('data-key'));
		if (!it) { return; }
		if (t.classList.contains('cmm-line-qty')) {
			it.qty = Math.max(0, Number(String(t.value).replace(',', '.')) || 0);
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
			state = { guests: 1, items: [], total: '', token: '' };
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
