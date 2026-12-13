	/* ---------------------------------------------- what the category buttons do */
	// Settings → Appearance → Categories (the buttons' data-mode):
	// none = filter; "scroll" = filter, then to the dishes; "anchor" = all stay,
	// a button goes to its category and the button of the category on the
	// screen is lit while scrolling.

	function catMode(chip) {
		var nav = chip && chip.closest('.cmm-nav');
		return nav ? nav.getAttribute('data-mode') || '' : '';
	}

	// How far from the top a category ends up: the space set (--cmm-top) and
	// what stays at the top – the buttons, the tools, or the small copy of the
	// category pictures (setupCompact(); counted while hidden too, it shows there).
	function topLimit(chip, box) {
		// The tools staying at the top for the menu tabs have the menus' space above (has-menutop).
		var tools = $('.cmm-tools.has-menutop', box);
		var limit = parseFloat(getComputedStyle(tools || box).getPropertyValue('--cmm-top')) || 0;
		[chip.closest('.cmm-part--sticky'), $('.cmm-tools', box)].forEach(function (bar) {
			if (bar && bar.offsetParent !== null && getComputedStyle(bar).position === 'sticky') { limit += bar.offsetHeight; }
		});
		var nav = chip.closest('.cmm-nav');
		if (nav && nav.cmmCompact) { limit += nav.cmmCompact.offsetHeight; }
		return limit;
	}

	function scrollUnder(el, limit) {
		window.scrollTo({ top: window.pageYOffset + el.getBoundingClientRect().top - limit - 8, behavior: 'smooth' });
	}

	// The allergy filter's button: its list opens and closes under the row of buttons (the button stays where it is).
	document.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('.cmm-allergen-filter__toggle');
		if (!t) { return; }
		var panel = document.getElementById(t.getAttribute('aria-controls'));
		if (!panel) { return; }
		var open = panel.hidden;
		panel.hidden = !open;
		t.setAttribute('aria-expanded', open ? 'true' : 'false');
	});

	// Choosing a menu → Behaviour “Scroll to the menu”, or [cmm_menus menus="…"]: a button goes down to its menu
	// on the same page (in the whole menu: its part of it), under the space at the top set and what stays there.
	function jumpTarget(b) {
		var id = b.getAttribute('data-menu-jump');
		var multi = b.closest('.cmm-multi');
		return (multi && $('.cmm-multi__menu[data-menu-id="' + id + '"]', multi)) || document.querySelector('.cmm[data-menu="' + id + '"]');
	}
	function jumpLimit(b, to) {
		var limit = parseFloat(getComputedStyle(b.closest('.cmm-nav') || to).getPropertyValue('--cmm-top')) || 0;
		var bar = b.closest('.cmm-part--sticky, .cmm-tools');
		if (bar && getComputedStyle(bar).position === 'sticky') { limit += bar.offsetHeight; }
		var nav = b.closest('.cmm-nav');
		if (nav && nav.cmmCompact) { limit += nav.cmmCompact.offsetHeight; }
		return limit;
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-menu-jump]');
		if (!b) { return; }
		e.preventDefault();
		var to = jumpTarget(b);
		if (to) { scrollUnder(to, jumpLimit(b, to)); }
	});
	// While scrolling, the button of the menu on the screen lights up (as a table of contents; first: the first).
	function setupJumpSpy(nav) {
		var chips = $$('.cmm-chip[data-menu-jump]', nav);
		if (!chips.length) { return; }
		var ticking = false;
		function update() {
			ticking = false;
			var lit = chips[0];
			chips.forEach(function (c) {
				var to = jumpTarget(c);
				if (to && to.getBoundingClientRect().top <= jumpLimit(c, to) + 24) { lit = c; }
			});
			chips.forEach(function (c) {
				c.classList.toggle('is-active', c === lit);
				c.setAttribute('aria-current', c === lit ? 'true' : 'false');
			});
		}
		window.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			window.requestAnimationFrame(update);
		}, { passive: true });
		update();
	}

	// Category pictures that stay at the top (Settings → Appearance → Filters
	// and categories): not the big pictures themselves – they would cover the
	// dishes, and making them small there would move the page – but a small
	// copy of them (a round picture and the name) at the top of the screen,
	// shown once the pictures have gone up past it while the dishes are on the
	// screen. Its buttons click the page's; the lit one follows the page's.
	function setupCompact(nav) {
		var host = nav.closest('.cmm-part--sticktiles, .cmm-tools--tiles, .cmm-menustick');
		if (!host || nav.cmmCompact) { return; }
		var root = nav.closest('.cmm');
		// Where the dishes end: the last dish block of the group (several, e.g. a category each).
		var boxes = host.classList.contains('cmm-part') ? groupBoxes(host) : [host.closest('.cmm-multi, .cmm[data-menu]')];
		var box = boxes[boxes.length - 1];
		var bar = document.createElement('div');
		bar.className = 'cmm ' + ((root.className.match(/cmm-design-[\w-]+/) || ['cmm-design-classic'])[0]) + ' cmm-compactbar is-stuck' + (host.classList.contains('has-menutop') ? ' has-menutop' : '');
		bar.setAttribute('style', root.getAttribute('style') || '');
		bar.setAttribute('aria-hidden', 'true'); // A copy: keyboards and screen readers use the buttons in the page.
		var copy = nav.cloneNode(true);
		copy.removeAttribute('aria-label');
		bar.appendChild(copy);
		document.body.appendChild(bar);
		nav.cmmCompact = bar;

		var orig = $$('.cmm-chip', nav);
		var dup = $$('.cmm-chip', copy);
		dup.forEach(function (c, i) {
			c.setAttribute('tabindex', '-1');
			c.addEventListener('click', function (e) {
				e.preventDefault();
				orig[i].click();
			});
		});
		// The lit button as in the page (in a row wider than the screen: in the middle).
		new MutationObserver(function () {
			orig.forEach(function (c, i) {
				var lit = c.classList.contains('is-active');
				var was = dup[i].classList.contains('is-active');
				dup[i].className = c.className;
				if (lit && !was && copy.scrollWidth > copy.clientWidth + 1) {
					var n = copy.getBoundingClientRect();
					var r = dup[i].getBoundingClientRect();
					copy.scrollBy({ left: r.left - n.left - (n.width - r.width) / 2, behavior: 'smooth' });
				}
			});
		}).observe(nav, { attributes: true, subtree: true, attributeFilter: ['class'] });

		function place() {
			var r = host.getBoundingClientRect();
			bar.style.left = r.left + 'px';
			bar.style.width = r.width + 'px';
		}
		function update() {
			var top = parseFloat(getComputedStyle(bar).top) || 0;
			// Once the pictures would show only under it (it covers what is left of them), while the dishes go on below it.
			var under = top + bar.offsetHeight;
			var show = nav.getBoundingClientRect().bottom < under + 8 && (!box || box.getBoundingClientRect().bottom > under);
			if (show !== bar.classList.contains('is-shown')) {
				if (show) { place(); }
				bar.classList.toggle('is-shown', show);
			}
		}
		var ticking = false;
		window.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			window.requestAnimationFrame(function () { ticking = false; update(); });
		}, { passive: true });
		window.addEventListener('resize', function () { place(); update(); });
		place();
		update();
	}

