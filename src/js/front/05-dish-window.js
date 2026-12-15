	/* ================================================================ dish description and window */

	// The description is shortened to some lines (Settings → Appearance). “Read more”
	// shows the whole description in the card, or – when set so – a click on the
	// dish opens it in a window.
	var dishModal = null;
	var dishModalFrom = null; // The original dish shown in the window.
	var dishModalRoot = null; // The menu it is opened from.
	var dishModalFocus = null;

	function closeDishModal() {
		if (!dishModal || dishModal.hidden) { return; }
		dishModal.hidden = true;
		document.documentElement.classList.remove('cmm-noscroll');
		$('.cmm-dmodal__body', dishModal).innerHTML = '';
		dishModalFrom = null;
		if (dishModalFocus && dishModalFocus.focus) { dishModalFocus.focus(); }
	}

	// “Add” in the window: its own texts (Dish window → Content → Button: data-add / data-added), else the card's.
	function dmAddText(b) {
		var on = b.classList.contains('is-added');
		var own = b.getAttribute(on ? 'data-added' : 'data-add');
		if (own) { b.textContent = on ? '✓ ' + own : own; }
	}

	// Buttons in the window do what the same buttons in the menu do.
	function syncDishModal() {
		if (!dishModal || !dishModalFrom) { return; }
		$$('[data-cmm-b]', dishModal).forEach(function (b) {
			var orig = $('[data-cmm-b="' + b.getAttribute('data-cmm-b') + '"]', dishModalFrom);
			if (orig) {
				b.className = orig.className.replace(' cmm-add--plus', '');
				b.textContent = orig.textContent;
				if (b.classList.contains('cmm-add')) { dmAddText(b); }
			}
		});
		// In the cart already: no quantity (“Add” then shows the cart).
		var add = $('.cmm-add', dishModal);
		var qty = $('.cmm-dmodal__qty', dishModal);
		if (qty && add) { qty.hidden = add.classList.contains('is-added'); }
	}

	// The dishes before and after in the same list (those shown now, not hidden by a search or filter).
	function dishNeighbours(art) {
		var list = art.closest('.cmm-dishes');
		if (!list) { return [null, null]; }
		var arts = $$('.cmm-dishes__item', list).filter(function (li) { return !li.closest('[hidden]'); }).map(function (li) { return $('.cmm-dish', li); });
		var i = arts.indexOf(art);
		return [i > 0 ? arts[i - 1] : null, i >= 0 && i < arts.length - 1 ? arts[i + 1] : null];
	}

	function openDishModal(root, art) {
		if (!dishModal) {
			dishModal = document.createElement('div');
			dishModal.hidden = true;
			dishModal.innerHTML = '<div class="cmm-dmodal__backdrop"></div>' +
				'<div class="cmm-dmodal__box" role="dialog" aria-modal="true" tabindex="-1">' +
				// The cross drawn (a × letter sits off the middle in many fonts).
				'<button type="button" class="cmm-dmodal__close"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button>' +
				'<div class="cmm-dmodal__body"></div></div>' +
				// ‹ › at the sides of the screen (in the window they would scroll away).
				'<button type="button" class="cmm-dmodal__nav cmm-dmodal__nav--prev" data-dm-go="-1"><span aria-hidden="true">‹</span></button>' +
				'<button type="button" class="cmm-dmodal__nav cmm-dmodal__nav--next" data-dm-go="1"><span aria-hidden="true">›</span></button>';
			document.body.appendChild(dishModal);
			dishModal.addEventListener('click', function (e) {
				if (e.target.closest('.cmm-dmodal__close') || e.target.classList.contains('cmm-dmodal__backdrop')) {
					closeDishModal();
					return;
				}
				// “Cart”: the window closes, the cart opens (the click goes on to cart.js).
				if (e.target.closest('.cmm-dmodal__cart')) {
					closeDishModal();
					return;
				}
				var go = e.target.closest('[data-dm-go]');
				if (go) {
					var to = dishModalFrom && dishNeighbours(dishModalFrom)[go.getAttribute('data-dm-go') === '-1' ? 0 : 1];
					if (to) { openDishModal(dishModalRoot, to); }
					return;
				}
				// − 1 +: the quantity “Add” puts in the cart.
				var q = e.target.closest('[data-dm-q]');
				if (q) {
					var input = $('.cmm-dmodal__qty input', dishModal);
					input.value = Math.max(Number(input.min) || 1, (Number(input.value) || 1) + Number(q.getAttribute('data-dm-q')));
					return;
				}
				var b = e.target.closest('[data-cmm-b]');
				var orig = b && dishModalFrom && $('[data-cmm-b="' + b.getAttribute('data-cmm-b') + '"]', dishModalFrom);
				if (orig) {
					var qin = b.classList.contains('cmm-add') && $('.cmm-dmodal__qty:not([hidden]) input', dishModal);
					if (qin) { orig.setAttribute('data-qty', String(Math.max(1, Number(qin.value) || 1))); }
					orig.click();
					orig.removeAttribute('data-qty');
					setTimeout(syncDishModal, 0);
				}
			});
			document.addEventListener('keydown', function (e) {
				if (!dishModal || dishModal.hidden) { return; }
				if (e.key === 'Escape') { closeDishModal(); return; }
				// ← →: the dish before / after (not while typing a number).
				if ((e.key === 'ArrowLeft' || e.key === 'ArrowRight') && !(e.target.closest && e.target.closest('input'))) {
					var nav = $('.cmm-dmodal__nav--' + (e.key === 'ArrowLeft' ? 'prev' : 'next'), dishModal);
					if (nav && !nav.hidden) { nav.click(); }
				}
			});
		}
		// The window takes the design, colours and its settings from the menu it is opened from.
		dishModal.className = 'cmm cmm-dmodal ' + Array.prototype.filter.call(root.classList, function (c) { return c.indexOf('cmm-design-') === 0; }).join(' ') + ' ' + (root.getAttribute('data-dm-class') || '');
		dishModal.setAttribute('style', root.getAttribute('style') || '');
		var closeBtn = $('.cmm-dmodal__close', dishModal);
		closeBtn.setAttribute('aria-label', root.getAttribute('data-close') || 'Close');

		$$('button', art).forEach(function (b, i) { b.setAttribute('data-cmm-b', String(i)); });
		var copy = art.cloneNode(true);
		copy.removeAttribute('id');
		copy.removeAttribute('tabindex');
		copy.removeAttribute('role');
		copy.classList.remove('cmm-target');
		$$('.cmm-more', copy).forEach(function (b) { b.remove(); });
		$$('[id]', copy).forEach(function (x) { x.removeAttribute('id'); });
		$$('.cmm-dish__name', copy).forEach(function (n) { n.removeAttribute('tabindex'); n.removeAttribute('role'); n.id = 'cmm-dmodal-title'; });
		$$('img', copy).forEach(function (img) {
			img.setAttribute('sizes', '(max-width: 640px) 100vw, 900px');
			img.removeAttribute('loading');
		});
		// A dish of a menu put together: chosen on its card, not in the window.
		$$('.cmm-pick', copy).forEach(function (b) { b.parentNode.removeChild(b); });
		// The card's own − 1 + and “Cart” (Content of the cards → Button): the window has its own (its settings).
		$$('.cmm-dish__qty, .cmm-dish__cart', copy).forEach(function (x) { x.parentNode.removeChild(x); });
		// The round “+” of the card: a button under the text in the window.
		var actions = $('.cmm-dish__actions', copy);
		$$('.cmm-add--plus', copy).forEach(function (b) {
			b.classList.remove('cmm-add--plus');
			if (actions) { actions.appendChild(b); }
		});
		// − 1 + by “Add” (not for dishes counted per person: they follow the number of persons).
		var add = $('.cmm-add', copy);
		if (add) {
			['add', 'added'].forEach(function (k) {
				var t = root.getAttribute('data-dm-' + k);
				if (t) { add.setAttribute('data-' + k, t); }
			});
			dmAddText(add);
		}
		if (add && actions && root.getAttribute('data-dm-qty') === '1' && add.getAttribute('data-pp') !== '1') {
			var label = root.getAttribute('data-qty-label') || 'Quantity';
			var qty = document.createElement('div');
			qty.className = 'cmm-stepper cmm-dmodal__qty';
			// − and + drawn (the letters sit low in many fonts), in the middle of the box.
			var minus = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
			var plus = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
			qty.innerHTML = '<button type="button" class="cmm-step" data-dm-q="-1" aria-label="−">' + minus + '</button>' +
				'<input type="number" class="cmm-input" min="1" step="1" value="1" inputmode="numeric">' +
				'<button type="button" class="cmm-step" data-dm-q="1" aria-label="+">' + plus + '</button>';
			$('input', qty).setAttribute('aria-label', label);
			qty.hidden = add.classList.contains('is-added');
			actions.insertBefore(qty, add);
		}
		// “Cart” by “Add” (Settings → Appearance → Cart): opens the cart (cart.js: [data-cmm-open]).
		var cartLabel = root.getAttribute('data-dm-cart');
		if (cartLabel && actions) {
			var cartBtn = document.createElement('button');
			cartBtn.type = 'button';
			cartBtn.className = 'cmm-btn cmm-dmodal__cart';
			cartBtn.setAttribute('data-cmm-open', '');
			// Its icon: the cart icon of the website (Settings → Appearance → Cart icon), unless switched off.
			var cartIcon = root.getAttribute('data-dm-cart-icon');
			if (cartIcon) {
				var ico = document.createElement('span');
				ico.className = 'cmm-dmodal__cartico';
				ico.setAttribute('aria-hidden', 'true');
				ico.innerHTML = cartIcon;
				cartBtn.appendChild(ico);
			}
			cartBtn.appendChild(document.createTextNode(cartLabel));
			actions.appendChild(cartBtn);
		}
		var body = $('.cmm-dmodal__body', dishModal);
		body.innerHTML = '';
		body.appendChild(copy);
		$('.cmm-dmodal__box', dishModal).setAttribute('aria-labelledby', 'cmm-dmodal-title');

		// ‹ ›: shown when there is a dish there.
		var near = dishNeighbours(art);
		var arrows = root.getAttribute('data-dm-arrows') === '1';
		[['prev', 0, 'data-prev'], ['next', 1, 'data-next']].forEach(function (n) {
			var btn = $('.cmm-dmodal__nav--' + n[0], dishModal);
			btn.hidden = !arrows || !near[n[1]];
			btn.setAttribute('aria-label', root.getAttribute(n[2]) || '');
		});

		var wasOpen = !dishModal.hidden;
		dishModalFrom = art;
		dishModalRoot = root;
		if (!wasOpen) { dishModalFocus = document.activeElement; }
		dishModal.hidden = false;
		document.documentElement.classList.add('cmm-noscroll');
		$('.cmm-dmodal__box', dishModal).scrollTop = 0;
		if (!wasOpen) { (root.getAttribute('data-dm-class') || '').indexOf('no-dm-close') === -1 ? $('.cmm-dmodal__close', dishModal).focus() : $('.cmm-dmodal__box', dishModal).focus(); }
	}

