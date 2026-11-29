/**
 * WP Catalog Commerce – front end (no dependencies).
 * Search/filter/navigation for every menu, plus the optional order panel.
 * Prices shown here are estimates; the server recalculates everything.
 */
(function () {
	'use strict';

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function norm(s) {
		return String(s || '').toLowerCase().trim();
	}
	function storageGet(key) {
		try { return JSON.parse(window.localStorage.getItem(key) || 'null'); } catch (e) { return null; }
	}
	function storageSet(key, val) {
		try {
			if (val === null) { window.localStorage.removeItem(key); } else { window.localStorage.setItem(key, JSON.stringify(val)); }
		} catch (e) { /* private mode – fine */ }
	}
	function toast(root, msg) {
		var t = document.createElement('div');
		t.className = 'cmm-toast';
		t.setAttribute('role', 'status');
		t.textContent = msg;
		root.appendChild(t);
		setTimeout(function () { t.classList.add('is-out'); }, 1800);
		setTimeout(function () { t.remove(); }, 2300);
	}

	/* ================================================================ browse */

	function setupBrowse(root) {
		var search = $('.cmm-search__input', root);
		var noRes = $('.cmm-noresults', root);
		var activeCat = '';
		var deepLink = false; // A category is being shown for a link (no scroll, the address is kept).
		var diets = [];
		var without = [];

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var any = false;
			$$('.cmm-cat', root).forEach(function (sec) {
				var secVisible = false;
				var catOk = !activeCat || sec.getAttribute('data-cat') === activeCat;
				$$('.cmm-dish', sec).forEach(function (art) {
					var key = art.getAttribute('data-search') || '';
					var d = (art.getAttribute('data-diets') || '').split(' ');
					var a = (art.getAttribute('data-allergens') || '').split(' ');
					var ok = catOk &&
						words.every(function (w) { return key.indexOf(w) !== -1; }) &&
						diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
						!without.some(function (x) { return a.indexOf(x) !== -1; });
					art.parentNode.hidden = !ok;
					if (ok) { secVisible = true; }
				});
				$$('.cmm-subcat', sec).forEach(function (sub) {
					sub.hidden = !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
				});
				sec.hidden = !secVisible;
				if (secVisible) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
		}

		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}

		$$('.cmm-nav .cmm-chip', root).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				$$('.cmm-nav .cmm-chip', root).forEach(function (c) { c.classList.toggle('is-active', c === chip); });
				if (!deepLink) { clearHash(); }
				apply();
				var main = $('.cmm-main', root);
				if (!deepLink && main && main.getBoundingClientRect().top < 0) {
					main.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			});
		});

		$$('.cmm-chip--diet', root).forEach(function (chip) {
			chip.addEventListener('click', function () {
				var k = chip.getAttribute('data-diet');
				var on = chip.getAttribute('aria-pressed') !== 'true';
				chip.setAttribute('aria-pressed', on ? 'true' : 'false');
				chip.classList.toggle('is-active', on);
				diets = on ? diets.concat([k]) : diets.filter(function (x) { return x !== k; });
				apply();
			});
		});

		$$('.cmm-allergen-filter input', root).forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = $$('.cmm-allergen-filter input:checked', root).map(function (x) { return x.value; });
				var sum = $('.cmm-allergen-filter summary', root);
				if (sum) { sum.classList.toggle('is-active', without.length > 0); }
				apply();
			});
		});

		// Share a direct link to a dish.
		$$('.cmm-share', root).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = location.href.split('#')[0] + '#' + btn.getAttribute('data-anchor');
				var copied = root.getAttribute('data-copied');
				if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
					navigator.share({ title: btn.getAttribute('data-title'), url: url }).catch(function () {});
					return;
				}
				if (navigator.clipboard) {
					navigator.clipboard.writeText(url).then(function () { toast(root, copied || '✓'); });
				} else {
					window.prompt('', url);
				}
			});
		});

		// A link to a dish or a category (“Share”, the “#” next to a category):
		// show that category, then one scroll to the target (the same place the
		// browser jumps to, so it does not jump twice) and a short highlight.
		if (location.hash) {
			var target = document.getElementById(decodeURIComponent(location.hash.slice(1)));
			if (target && root.contains(target)) {
				target.classList.add('cmm-target');
				if (target.classList.contains('cmm-cat')) {
					var chip = $('.cmm-nav .cmm-chip[data-cat="' + target.getAttribute('data-cat') + '"]', root);
					deepLink = true;
					if (chip) { chip.click(); }
					deepLink = false;
				}
				setTimeout(function () { target.scrollIntoView({ block: 'start' }); }, 200);
				setTimeout(function () { target.classList.remove('cmm-target'); }, 3500);
			}
		}
	}

	/* ================================================================ dish description and window */

	// The description is shortened to some lines (Settings → Appearance). “Read more”
	// shows the whole description in the card, or – when set so – a click on the
	// dish opens it in a window.
	var dishModal = null;
	var dishModalFrom = null; // The original dish shown in the window.
	var dishModalFocus = null;

	function closeDishModal() {
		if (!dishModal || dishModal.hidden) { return; }
		dishModal.hidden = true;
		document.documentElement.classList.remove('cmm-noscroll');
		$('.cmm-dmodal__body', dishModal).innerHTML = '';
		dishModalFrom = null;
		if (dishModalFocus && dishModalFocus.focus) { dishModalFocus.focus(); }
	}

	// Buttons in the window do what the same buttons in the menu do.
	function syncDishModal() {
		if (!dishModal || !dishModalFrom) { return; }
		$$('[data-cmm-b]', dishModal).forEach(function (b) {
			var orig = $('[data-cmm-b="' + b.getAttribute('data-cmm-b') + '"]', dishModalFrom);
			if (orig) {
				b.className = orig.className;
				b.textContent = orig.textContent;
			}
		});
	}

	function openDishModal(root, art) {
		if (!dishModal) {
			dishModal = document.createElement('div');
			dishModal.hidden = true;
			dishModal.innerHTML = '<div class="cmm-dmodal__backdrop"></div>' +
				'<div class="cmm-dmodal__box" role="dialog" aria-modal="true" tabindex="-1">' +
				'<button type="button" class="cmm-dmodal__close">×</button>' +
				'<div class="cmm-dmodal__body"></div></div>';
			document.body.appendChild(dishModal);
			dishModal.addEventListener('click', function (e) {
				if (e.target.closest('.cmm-dmodal__close') || e.target.classList.contains('cmm-dmodal__backdrop')) {
					closeDishModal();
					return;
				}
				var b = e.target.closest('[data-cmm-b]');
				var orig = b && dishModalFrom && $('[data-cmm-b="' + b.getAttribute('data-cmm-b') + '"]', dishModalFrom);
				if (orig) {
					orig.click();
					setTimeout(syncDishModal, 0);
				}
			});
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') { closeDishModal(); }
			});
		}
		// The window takes the design and colours of the menu it is opened from.
		dishModal.className = 'cmm cmm-dmodal ' + Array.prototype.filter.call(root.classList, function (c) { return c.indexOf('cmm-design-') === 0; }).join(' ');
		dishModal.setAttribute('style', root.getAttribute('style') || '');
		$('.cmm-dmodal__close', dishModal).setAttribute('aria-label', root.getAttribute('data-close') || 'Close');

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
			img.setAttribute('sizes', '(max-width: 640px) 100vw, 640px');
			img.removeAttribute('loading');
		});
		var body = $('.cmm-dmodal__body', dishModal);
		body.innerHTML = '';
		body.appendChild(copy);
		$('.cmm-dmodal__box', dishModal).setAttribute('aria-labelledby', 'cmm-dmodal-title');

		dishModalFrom = art;
		dishModalFocus = document.activeElement;
		dishModal.hidden = false;
		document.documentElement.classList.add('cmm-noscroll');
		$('.cmm-dmodal__box', dishModal).scrollTop = 0;
		$('.cmm-dmodal__close', dishModal).focus();
	}

	// Filters are not kept in the address: a “#…” there would make the browser
	// jump to it after a reload. An old one is taken away.
	function clearHash() {
		if (location.hash && window.history && window.history.replaceState) {
			window.history.replaceState(null, '', location.pathname + location.search);
		}
	}

	function setupDishes(root) {
		var modal = root.getAttribute('data-dish-open') === 'modal';

		// “Read more” only for descriptions that do not fit.
		function measure() {
			$$('.cmm-dish__desc', root).forEach(function (desc) {
				var btn = desc.nextElementSibling;
				if (!btn || !btn.classList.contains('cmm-more') || desc.classList.contains('is-open')) { return; }
				if (!desc.offsetHeight) { return; } // Hidden now (search or filter).
				var cut = root.classList.contains('cmm--clamp') && desc.scrollHeight > desc.clientHeight + 2;
				if (btn.hidden === cut) { btn.hidden = !cut; } // Only on a change: the observer below watches “hidden”.
				desc.classList.toggle('is-cut', cut);
			});
		}
		measure();
		window.addEventListener('load', measure);
		var rt;
		window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(measure, 150); });
		// Dishes hidden by a search or a filter have no height: measure them when they show again.
		if (window.MutationObserver) {
			new MutationObserver(function () { clearTimeout(rt); rt = setTimeout(measure, 50); })
				.observe(root, { subtree: true, attributes: true, attributeFilter: ['hidden'] });
		}

		function toggle(desc) {
			var btn = desc.nextElementSibling;
			var open = !desc.classList.contains('is-open');
			desc.classList.toggle('is-open', open);
			desc.classList.toggle('is-cut', !open);
			if (!btn.hasAttribute('data-more')) { btn.setAttribute('data-more', btn.textContent); }
			btn.textContent = open ? btn.getAttribute('data-less') : btn.getAttribute('data-more');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		if (modal) {
			// The dish name can be reached with the keyboard too.
			$$('.cmm-dish__name', root).forEach(function (n) {
				n.setAttribute('tabindex', '0');
				n.setAttribute('role', 'button');
			});
			root.addEventListener('keydown', function (e) {
				var n = (e.key === 'Enter' || e.key === ' ') && e.target.closest && e.target.closest('.cmm-dish__name');
				if (n) {
					e.preventDefault();
					openDishModal(root, n.closest('.cmm-dish'));
				}
			});
		}

		root.addEventListener('click', function (e) {
			var t = e.target;
			var art = t.closest('.cmm-dish');
			if (!art || !root.contains(art)) { return; }
			var more = t.closest('.cmm-more');
			if (modal) {
				// Buttons and links in the card keep their own job.
				if (!more && t.closest('button, a, input, select, textarea, label')) { return; }
				openDishModal(root, art);
				return;
			}
			var desc = more ? more.previousElementSibling : t.closest('.cmm-dish__desc.is-cut, .cmm-dish__desc.is-open');
			if (desc && !t.closest('a')) { toggle(desc); }
		});
	}

	function init(root) {
		if (root.getAttribute('data-cmm-ready')) { return; }
		root.setAttribute('data-cmm-ready', '1');
		setupBrowse(root);
		setupDishes(root);
	}

	/* ================================================================ several menus */

	// [catalog_commerce] without id and several menus: one search and one set of
	// filters for all menus, buttons “All · Breakfast · Lunch …”, the menus one
	// under another. A link to a menu (#meny-ID) shows only that menu.
	function setupMulti(box) {
		if (box.getAttribute('data-cmm-ready')) { return; }
		box.setAttribute('data-cmm-ready', '1');
		var search = $('.cmm-search__input', box);
		var noRes = $(':scope > .cmm-noresults', box);
		var menus = $$('.cmm-multi__menu', box);
		var chips = $$('.cmm-nav--menus .cmm-chip', box);
		var activeMenu = '';
		var diets = [];
		var without = [];

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var filtering = words.length || diets.length || without.length;
			var any = false;
			menus.forEach(function (menu) {
				var menuOk = !activeMenu || menu.getAttribute('data-menu-id') === activeMenu;
				var menuAny = false;
				$$('.cmm-cat', menu).forEach(function (cat) {
					var catAny = false;
					$$('.cmm-dish', cat).forEach(function (art) {
						var key = art.getAttribute('data-search') || '';
						var d = (art.getAttribute('data-diets') || '').split(' ');
						var a = (art.getAttribute('data-allergens') || '').split(' ');
						var ok = menuOk &&
							words.every(function (w) { return key.indexOf(w) !== -1; }) &&
							diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
							!without.some(function (x) { return a.indexOf(x) !== -1; });
						art.parentNode.hidden = !ok;
						if (ok) { catAny = true; }
					});
					$$('.cmm-subcat', cat).forEach(function (sub) {
						sub.hidden = !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
					});
					cat.hidden = !catAny;
					if (catAny) { menuAny = true; }
				});
				// Menus inside this menu: hidden with their title when nothing in them matches.
				$$('.cmm-multi__sub', menu).forEach(function (sub) {
					sub.hidden = !!filtering && !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; });
				});
				// Without a search or filter a chosen menu shows even when it has no dishes.
				menu.hidden = !(menuOk && (menuAny || !filtering));
				if (!menu.hidden) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
		}

		function choose(id, push) {
			activeMenu = id;
			chips.forEach(function (c) {
				var on = (c.getAttribute('data-menu-filter') || '') === id;
				c.classList.toggle('is-active', on);
				c.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			if (push) { clearHash(); }
			apply();
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				choose(chip.getAttribute('data-menu-filter') || '', true);
				if (box.getBoundingClientRect().top < 0) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
			});
		});
		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}
		$$('.cmm-chip--diet', box).forEach(function (chip) {
			chip.addEventListener('click', function () {
				var k = chip.getAttribute('data-diet');
				var on = chip.getAttribute('aria-pressed') !== 'true';
				chip.setAttribute('aria-pressed', on ? 'true' : 'false');
				chip.classList.toggle('is-active', on);
				diets = on ? diets.concat([k]) : diets.filter(function (x) { return x !== k; });
				apply();
			});
		});
		$$('.cmm-allergen-filter input', box).forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = $$('.cmm-allergen-filter input:checked', box).map(function (x) { return x.value; });
				var sum = $('.cmm-allergen-filter summary', box);
				if (sum) { sum.classList.toggle('is-active', without.length > 0); }
				apply();
			});
		});

		// #meny-ID: only that menu.
		var m = /^#meny-(\d+)$/.exec(location.hash);
		if (m && $('.cmm-multi__menu[data-menu-id="' + m[1] + '"]', box)) { choose(m[1], false); }
	}

	function boot() {
		$$('.cmm-multi').forEach(setupMulti);
		$$('.cmm[data-menu]').forEach(init);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
