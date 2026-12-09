/**
 * Restaurant Menu Manager – Settings → Appearance: the preview on the right.
 *
 * A page of the website with the demo menu (CMM_Preview) in a frame. The
 * settings of the form are sent to it as they are, saved or not: after a
 * change the page is made again (a moment later, once for many quick changes).
 * The new page loads in a second, invisible frame and replaces the old one
 * when it is ready, at the same place of the page – no blinking.
 *
 * The screen of the preview (computer, tablet, phone) is the one chosen with
 * the screen icons, here or by any field (admin-cart.js: .cmm-devices__btn).
 * The page is drawn at the width of that screen and made smaller to fit.
 *
 * Shown only with the Appearance section, under its tabs, on the right of the
 * settings. The button at the end of the tabs shows or hides it; hidden is
 * remembered.
 */
(function ($) {
	'use strict';

	var pv = document.getElementById('cmm-pv');
	if (!pv) { return; }
	var settings = pv.closest('.cmm-settings');
	var panel = pv.closest('.cmm-panel');
	var form = settings.querySelector('form.cmm-form');
	var toggle = panel.querySelector('[data-pv-toggle]');
	var toggleText = toggle.querySelector('.cmm-pv-toggle__text');
	var toggleIcon = toggle.querySelector('.dashicons');
	var screen = pv.querySelector('.cmm-pv__screen');
	var stage = pv.querySelector('.cmm-pv__stage');
	var WIDTH = { d: 1280, t: 820, m: 390 };
	var KEY = 'cmm-pv-hidden';

	var dev = 'd';
	var closed = false;
	try { closed = window.localStorage.getItem(KEY) === '1'; } catch (e) {}
	var current = null; // The frame shown.
	var loading = false;
	var again = false; // Changed while a page was loading: one more after it.
	var timer = null;
	var seq = 0;
	var stale = false; // Changed while not shown: a new page when shown again.
	var shownView = ''; // The part shown: '' all the menus | cats one menu, so its category buttons are there.

	// The tab of the settings open: Choosing a category or Categories, one menu (the category buttons are not
	// there with all the menus); the dish window: one menu with its first dish opened in the window.
	function shown(id) {
		var el = document.getElementById(id);
		return el && !el.hidden;
	}
	function view() {
		if (shown('cmm-subpanel-window')) { return 'dish'; }
		return shown('cmm-subpanel-catnav') || shown('cmm-subpanel-cats') ? 'cats' : '';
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
	function open() { return !panel.hidden && !closed && wide.matches; }

	// Shown with the Appearance section only; the settings get narrower for it.
	function sync() {
		var design = !panel.hidden;
		pv.hidden = !design || closed;
		toggle.hidden = !design;
		toggle.setAttribute('aria-expanded', closed ? 'false' : 'true');
		toggleText.textContent = toggle.getAttribute(closed ? 'data-show' : 'data-hide');
		toggleIcon.className = 'dashicons ' + (closed ? 'dashicons-visibility' : 'dashicons-hidden');
		settings.classList.toggle('has-pv', design && !closed);
		if (open()) {
			fit();
			if ((!current || stale) && !loading) { stale = false; load(); }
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
		pv.classList.add('is-busy');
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
			if (shownView === 'dish') { openDish(frame); }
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
			if (again) { again = false; load(); }
		}, { once: true });
		post.submit();
	}

	function later() {
		if (!open()) { stale = true; return; }
		clearTimeout(timer);
		timer = setTimeout(load, 450);
	}

	// Every change of the form (also the ones made by scripts: the colour
	// pickers send a jQuery “change”, which only jQuery hears).
	$(form).on('input change', function (e) {
		if (e.target && e.target.name && e.target.name.indexOf('s[') === 0) { later(); }
	});

	// Another tab of the Appearance: a new page when it needs another part (Categories: one menu).
	$(panel).on('click', '[role="tab"]', function () {
		setTimeout(function () { if (view() !== shownView) { later(); } }, 0);
	});

	// The screen chosen: here or by any field.
	$(document).on('click', '.cmm-devices__btn', function () {
		dev = String($(this).data('dev') || 'd');
		fit();
	});

	function setClosed(on) {
		closed = on;
		try {
			if (on) { window.localStorage.setItem(KEY, '1'); } else { window.localStorage.removeItem(KEY); }
		} catch (e) {}
		sync();
	}
	toggle.addEventListener('click', function () { setClosed(!closed); });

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
	if (wide.addEventListener) { wide.addEventListener('change', sync); }
	sync();
}(jQuery));
