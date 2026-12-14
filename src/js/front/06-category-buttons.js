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

	// chip: its space after scrolling (gapOf()).
	function scrollUnder(el, limit, chip) {
		window.scrollTo({ top: pageTop(el) - limit - gapOf(chip), behavior: 'smooth' });
	}

	// Its place on the page without the effects that move it for a moment (page builders: rows that slide in
	// when they come on the screen, e.g. WPBakery “fadeInUp”).
	function pageTop(el) {
		var y = 0;
		for (var n = el; n; n = n.offsetParent) { y += n.offsetTop + (n === el ? 0 : n.clientTop); }
		return y;
	}

	// Behaviour → Space after scrolling, of the menus or of the categories (nothing set: 8 px).
	function gapOf(chip) {
		var nav = chip.closest('.cmm-nav');
		var px = parseFloat(getComputedStyle(chip).getPropertyValue(nav && nav.classList.contains('cmm-nav--menus') ? '--cmm-mgap' : '--cmm-gap'));
		return isNaN(px) ? 8 : px;
	}

	// Where a menu or category begins on the page: its name put over the dishes with a shortcode of its own
	// ([cmm_menu_info show="name"], [cmm_category show="name"]), between the dish block before and this one;
	// none: the part itself. A menu: its name or the first category's, the first of them.
	function headOf(el) {
		var outer = el.closest('.cmm-multi') || el.closest('.cmm[data-menu]');
		if (!outer || $('.cmm-header', outer)) { return el; }
		var first = $$('.cmm-cat', outer).filter(function (c) { return c.offsetParent !== null; })[0];
		if (el !== outer && first && el !== first && !el.contains(first)) { return el; } // Further down in its block.
		var names = [];
		if (!el.classList.contains('cmm-cat')) {
			names.push('.cmm-of-menu-' + (el.getAttribute('data-menu-id') || el.getAttribute('data-menu')));
		}
		if (first) { names.push('.cmm-of-cat-' + first.getAttribute('data-cat')); }
		if (!names.length) { return el; }
		var before = function (a, b) { return !!(a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING); };
		var prev = $$('.cmm[data-menu], .cmm-multi').filter(function (b) { return before(b, outer) && !b.contains(outer); }).pop();
		var top = el.getBoundingClientRect().top;
		return $$(names.join(',')).filter(function (n) {
			return before(n, outer) && (!prev || before(prev, n)) && n.offsetParent !== null && n.getBoundingClientRect().top <= top;
		})[0] || el;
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
		if (to) { scrollUnder(headOf(to), jumpLimit(b, to), b); }
	});
	// While scrolling, the button of the menu on the screen lights up (as a table of contents; first: the first).
	function setupJumpSpy(nav) {
		var chips = $$('.cmm-chip[data-menu-jump]', nav);
		if (!chips.length || nav.closest('.cmm-compactbar')) { return; } // The copy at the top follows the page's.
		var ticking = false;
		function update() {
			ticking = false;
			var lit = chips[0];
			chips.forEach(function (c) {
				var to = jumpTarget(c);
				if (to && headOf(to).getBoundingClientRect().top <= jumpLimit(c, to) + gapOf(c) + 16) { lit = c; }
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
		var host = nav.closest('.cmm-part--sticktiles, .cmm-part--sticktabs, .cmm-tools--tiles, .cmm-menustick');
		if (!host || nav.cmmCompact) { return; }
		var tabs = host.classList.contains('cmm-part--sticktabs'); // Tabs: the copy takes over exactly where they are.
		var root = nav.closest('.cmm');
		// Where the dishes end: the last dish block of the group (several, e.g. a category each).
		var boxes = host.classList.contains('cmm-part') ? groupBoxes(host) : [host.closest('.cmm-multi, .cmm[data-menu]')];
		var box = boxes[boxes.length - 1];
		var bar = document.createElement('div');
		bar.className = 'cmm ' + ((root.className.match(/cmm-design-[\w-]+/) || ['cmm-design-classic'])[0]) + ' cmm-compactbar is-stuck' + (tabs ? ' cmm-compactbar--tabs' : '') + (host.classList.contains('has-menutop') ? ' has-menutop' : '');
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
				e.stopPropagation(); // The page's button does it (a menu's button would scroll twice).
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
			var up = tabs
				? nav.getBoundingClientRect().top <= top + (parseFloat(getComputedStyle(bar).paddingTop) || 0)
				: nav.getBoundingClientRect().bottom < under + 8;
			var show = up && (!box || box.getBoundingClientRect().bottom > under);
			if (show !== bar.classList.contains('is-shown')) {
				if (show) { place(); }
				bar.classList.toggle('is-shown', show);
			}
			if (tabs) { // Not seen above the copy (a space at the top) once it took over.
				nav.style.opacity = up ? '0' : '';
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

