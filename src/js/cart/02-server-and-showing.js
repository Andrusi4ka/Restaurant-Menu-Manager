	/* ---------------------------------------------------------------- server */

	var seq = 0;
	var timer = null;

	// The preview of the appearance: the answer made with the page (its demo dishes are not in the database the
	// server reads now), with the dishes still in the cart and their numbers; an order is not sent.
	function previewAnswer(checkout) {
		var v = JSON.parse(JSON.stringify(C.preview.view));
		var qty = {};
		state.items.forEach(function (i) { qty[i.menu + ':' + i.dish] = i.qty; });
		v.parts = v.parts.map(function (p) {
			p.lines = p.lines.filter(function (l) { return qty[l.key] !== undefined; });
			p.lines.forEach(function (l) { l.qty = qty[l.key]; });
			return p;
		}).filter(function (p) { return p.lines.length; });
		v.count = state.items.length;
		if (checkout) {
			v.ok = false;
			v.errors = [I.preview];
		}
		return v;
	}

	function post(checkout) {
		if (C.preview) { return Promise.resolve(previewAnswer(checkout)); }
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
			// The dish window's “Add” may have texts of its own (front.js: data-add / data-added).
			b.textContent = on ? '✓ ' + (b.getAttribute('data-added') || I.added) : (b.getAttribute('data-add') || I.add);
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
		if (l.warn) { h += '<p class="cmm-line__warn">' + esc(l.warn) + '</p>'; }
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
		if (document.activeElement !== p.guestsIn) { p.guestsIn.value = state.guests; }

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

