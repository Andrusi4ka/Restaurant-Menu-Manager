/**
 * Restaurant Menu Manager – Settings → Appearance: the preview on the right.
 *
 * A page of the website with the demo menu (CMM_Preview) in a frame. The
 * settings of the form are sent to it as they are, saved or not: only with the
 * button at the end of the tabs (Update the preview), not after each change –
 * a change marks the button. The new page loads in a second, invisible frame and replaces the old one
 * when it is ready, at the same place of the page – no blinking.
 *
 * The screen of the preview (computer, tablet, phone) is the one chosen with
 * the screen icons, here or by any field (admin-cart.js: .cmm-devices__btn).
 * The page is drawn at the width of that screen and made smaller to fit.
 *
 * Shown always with the Appearance section, under its tabs, on the right of
 * the settings.
 */
(function ($) {
	'use strict';

	var pv = document.getElementById('cmm-pv');
	if (!pv) { return; }
	var settings = pv.closest('.cmm-settings');
	var panel = pv.closest('.cmm-panel');
	var form = settings.querySelector('form.cmm-form');
	var update = panel.querySelector('[data-pv-update]');
	var screen = pv.querySelector('.cmm-pv__screen');
	var stage = pv.querySelector('.cmm-pv__stage');
	var WIDTH = { d: 1280, t: 820, m: 390 };
	// The row of tabs stays at the top (admin.css): its height for the preview under it.
	var row = panel.querySelector('.cmm-tabsrow');
	if (row && window.ResizeObserver) {
		new window.ResizeObserver(function () { panel.style.setProperty('--cmm-tr-h', row.offsetHeight + 'px'); }).observe(row);
	}
	try { window.localStorage.removeItem('cmm-pv-hidden'); } catch (e) {} // Once the preview could be hidden.

	var dev = 'd';
	var current = null; // The frame shown.
	var loading = false;
	var again = false; // Changed while a page was loading: one more after it.
	var seq = 0;
	var stale = false; // Settings changed since the page shown was made: the button marked.
	var shownView = ''; // The part shown: '' all the menus | cats one menu, so its category buttons are there.

	// The tab of the settings open: Choosing a category or Categories, one menu (the category buttons are not
	// there with all the menus); the dish window: one menu with its first dish opened in the window.
	function shown(id) {
		var el = document.getElementById(id);
		return el && !el.hidden;
	}
	// The tab open: base | menus | search | catnav | cats | filters | dishes | window | fixed | cart | carticon.
	var TABS = ['base', 'menus', 'menu', 'search', 'catnav', 'cats', 'filters', 'dishes', 'window', 'fixed', 'cart', 'carticon'];
	function tab() {
		for (var i = 0; i < TABS.length; i++) {
			if (shown('cmm-subpanel-' + TABS[i])) { return TABS[i]; }
		}
		return 'base';
	}
	// Only the part of the open tab (p-…), or the whole page: all the menus; one menu for the category
	// tabs (its buttons) and the dish window (its first dish opened). Basics: the whole page always.
	var MODE_KEY = 'cmm-pv-whole';
	var whole = false;
	try { whole = window.localStorage.getItem(MODE_KEY) === '1'; } catch (e) {}
	function view() {
		var t = tab();
		if (whole || t === 'base') {
			if (t === 'window') { return 'dish'; }
			if (t === 'cart' || t === 'carticon') { return t; } // The whole page with the demo cart (CMM_Preview::render()).
			return t === 'catnav' || t === 'cats' ? 'cats' : '';
		}
		return 'p-' + t;
	}
	var modeBtns = pv.querySelectorAll('[data-pv-mode]');
	function syncMode() {
		var base = tab() === 'base';
		modeBtns.forEach(function (b) {
			b.setAttribute('aria-pressed', (b.getAttribute('data-pv-mode') === 'whole') === (whole || base) ? 'true' : 'false');
			b.disabled = base; // Basics: the whole page (the colours and fonts are everywhere).
		});
	}
	modeBtns.forEach(function (b) {
		b.addEventListener('click', function () {
			whole = b.getAttribute('data-pv-mode') === 'whole';
			try {
				if (whole) { window.localStorage.setItem(MODE_KEY, '1'); } else { window.localStorage.removeItem(MODE_KEY); }
			} catch (e) {}
			syncMode();
			if (view() !== shownView) { later(); }
		});
	});
	syncMode();
	// The filters' part: the allergy filter's list opened, to see its ticks.
	function openFilters(frame) {
		try {
			var t = frame.contentDocument.querySelector('.cmm-allergen-filter__toggle[aria-expanded="false"]');
			if (t) { t.click(); }
		} catch (e) {}
	}
	// The dish window tab: the first dish opened, as a click on it does (only while a click opens the window).
	function openDish(frame) {
		try {
			var doc = frame.contentDocument;
			var root = doc.querySelector('.cmm[data-dish-open="modal"]');
			var name = root && root.querySelector('.cmm-dish .cmm-dish__name');
			if (name) { name.click(); }
		} catch (e) {}
	}

	// Wide enough for the settings and the preview side by side (admin.css).
	var wide = window.matchMedia ? window.matchMedia('(min-width: 1280px)') : { matches: true };
	function open() { return !panel.hidden && wide.matches; }

	// Shown with the Appearance section only; the settings get narrower for it.
	function sync() {
		var design = !panel.hidden;
		pv.hidden = !design;
		update.hidden = !design;
		settings.classList.toggle('has-pv', design);
		if (open()) {
			fit();
			if (!current && !loading) { load(); }
		}
	}

	// The page at the width of the screen chosen, smaller to fit, in the middle.
	function fit() {
		var w = WIDTH[dev] || WIDTH.d;
		var sw = screen.clientWidth;
		var sh = screen.clientHeight;
		if (!sw || !sh) { return; }
		var scale = Math.min(1, sw / w);
		stage.querySelectorAll('iframe').forEach(function (f) {
			f.style.width = w + 'px';
			f.style.height = Math.round(sh / scale) + 'px';
			f.style.transform = 'scale(' + scale + ')';
			f.style.left = Math.max(0, Math.round((sw - w * scale) / 2)) + 'px';
		});
		pv.setAttribute('data-dev', dev);
	}

	// A new page with the settings of the form, in a frame of its own.
	function load() {
		if (loading) { again = true; return; }
		loading = true;
		stale = false;
		update.classList.remove('is-stale');
		pv.classList.add('is-busy');
		update.classList.add('is-busy');
		var name = 'cmm-pv-frame-' + (++seq);
		var frame = document.createElement('iframe');
		frame.name = name;
		frame.title = pv.getAttribute('data-title') || '';
		frame.className = 'cmm-pv__frame is-next';
		frame.setAttribute('tabindex', '-1');
		stage.appendChild(frame);
		fit();

		var post = document.createElement('form');
		post.method = 'post';
		post.action = pv.getAttribute('data-url');
		post.target = name;
		post.hidden = true;
		shownView = view();
		var part = document.createElement('input');
		part.type = 'hidden';
		part.name = 'cmm_pv_view';
		part.value = shownView;
		post.appendChild(part);
		new window.FormData(form).forEach(function (value, key) {
			if (key.indexOf('s[') !== 0 || typeof value !== 'string') { return; }
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = key;
			input.value = value;
			post.appendChild(input);
		});
		document.body.appendChild(post);

		frame.addEventListener('load', function () {
			post.remove();
			if (shownView === 'dish' || shownView === 'p-window') { openDish(frame); }
			if (shownView === 'p-filters') { openFilters(frame); }
			// The same place of the page as before.
			var y = 0;
			try { y = current ? current.contentWindow.scrollY : 0; } catch (e) {}
			try { frame.contentWindow.scrollTo(0, y); } catch (e) {}
			frame.classList.remove('is-next');
			frame.removeAttribute('tabindex');
			if (current) { current.remove(); }
			current = frame;
			loading = false;
			pv.classList.remove('is-busy');
			update.classList.remove('is-busy');
			if (again) { again = false; load(); }
		}, { once: true });
		post.submit();
	}

	// Another part of the page (the tab or the mode): made again at once, with the settings as they are.
	function later() {
		if (open()) { load(); }
	}

	// A change of the form (also the ones made by scripts: the colour pickers send a jQuery “change”,
	// which only jQuery hears): not sent, only the button marked.
	$(form).on('input change', function (e) {
		if (e.target && e.target.name && e.target.name.indexOf('s[') === 0 && !stale) {
			stale = true;
			update.classList.add('is-stale');
		}
	});
	update.addEventListener('click', function () { if (open()) { load(); } });

	// Another tab of the Appearance: a new page when it needs another part (Categories: one menu).
	$(panel).on('click', '[role="tab"]', function () {
		setTimeout(function () { syncMode(); if (view() !== shownView) { later(); } }, 0);
	});

	// The screen chosen: here or by any field.
	$(document).on('click', '.cmm-devices__btn', function () {
		dev = String($(this).data('dev') || 'd');
		fit();
	});

	// The sections of the settings switch by the hidden attribute of their panels.
	if (window.MutationObserver) {
		new window.MutationObserver(sync).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
	}
	// The box changes its height with the settings next to it (admin.css), not only with the window.
	if (window.ResizeObserver) {
		new window.ResizeObserver(function () { if (open()) { fit(); } }).observe(screen);
	} else {
		window.addEventListener('resize', fit);
	}
	// Its bar (the title, Part / Whole page, the screens) always on the screen: at the end of the settings next to it
	// the box is made lower instead of going up under the row of tabs (as high as the space left, at least 240 px).
	var box = pv.querySelector('.cmm-pv__box');
	var busy = false;
	function room() {
		busy = false;
		if (!box || pv.offsetParent === null) { return; }
		var stuck = parseFloat(window.getComputedStyle(box).top) || 0;
		var r = pv.getBoundingClientRect();
		var h = Math.round(Math.min(window.innerHeight - 20, r.bottom) - Math.max(r.top, stuck));
		h = Math.max(240, h) + 'px';
		if (box.style.height !== h) { box.style.height = h; }
	}
	function later() { if (!busy) { busy = true; window.requestAnimationFrame(room); } }
	window.addEventListener('scroll', later, { passive: true });
	window.addEventListener('resize', later);
	if (window.ResizeObserver) { new window.ResizeObserver(later).observe(pv); }
	if (wide.addEventListener) { wide.addEventListener('change', sync); }
	sync();
	later();
}(jQuery));
