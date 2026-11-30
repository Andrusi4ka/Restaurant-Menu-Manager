/**
 * Restaurant Menu Manager – front end (no dependencies).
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

	/* ================================================================ search field */

	// The “×” and the number found (Settings → Appearance → Search). Returns
	// what apply() calls after each search: show “×” and the number found in box.
	function searchExtras(input, apply) {
		var wrap = input && input.closest('.cmm-search');
		if (!wrap) { return function () {}; }
		var clear = $('.cmm-search__clear', wrap);
		var count = $('.cmm-search__count', wrap);
		function empty() {
			input.value = '';
			apply();
		}
		if (clear) {
			clear.addEventListener('click', function () { empty(); input.focus(); });
		}
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && input.value) { e.preventDefault(); empty(); }
			// Enter: the results are there already; the phone's keyboard goes away.
			if (e.key === 'Enter') { e.preventDefault(); apply(); input.blur(); }
		});
		// The search button: searches (as typing does) and hides the phone's keyboard;
		// with an empty field it puts the cursor there.
		var btn = $('.cmm-search__btn', wrap);
		if (btn) {
			btn.addEventListener('click', function () {
				if (!input.value.trim()) { input.focus(); return; }
				apply();
				input.blur();
			});
			// In the field: the text stops before the button (and the “×” stands by it).
			if (wrap.classList.contains('cmm-search--btn-inside')) {
				var fit = function () {
					var w = btn.offsetWidth;
					if (!w) { return; }
					input.style.paddingRight = (w + 12 + (clear ? 36 : 0)) + 'px';
					if (clear) { clear.style.right = (w + 10) + 'px'; }
				};
				fit();
				window.addEventListener('resize', fit);
				if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
			}
		}
		return function (box, searching) {
			if (clear) { clear.hidden = !input.value; }
			if (count) {
				// Nothing found: “No dishes match …” says it already. All dish blocks the field searches in.
				var n = searching ? [].concat(box).reduce(function (sum, b) {
					return sum + $$('.cmm-dishes__item', b).filter(function (li) { return !li.closest('[hidden]'); }).length;
				}, 0) : 0;
				count.hidden = !n;
				$('b', count).textContent = String(n);
			}
		};
	}

	// “In all menus”: while searching, the chosen menu or category is set aside.
	function searchesAll(input) {
		var wrap = input && input.closest('.cmm-search');
		return !!wrap && wrap.getAttribute('data-scope') !== 'menu';
	}

	/* ================================================================ parts of a group */

	// [cmm_dishes] and the parts [cmm_search], [cmm_categories], [cmm_filters],
	// [cmm_menus] of the same group (data-group; by default all on the page)
	// work together: a dish block takes their fields and buttons as its own.
	function groupOf(el) {
		return el.hasAttribute('data-group') ? el.getAttribute('data-group') : null;
	}

	// The parts of the block's group (a block without a group: none).
	function groupParts(box) {
		var g = groupOf(box);
		return g === null ? [] : $$('.cmm-part').filter(function (p) { return p.getAttribute('data-group') === g; });
	}

	// The dish blocks of the group (for the number found and the one that scrolls).
	function groupBoxes(box) {
		var g = groupOf(box);
		return g === null ? [box] : $$('.cmm[data-group]').filter(function (b) {
			return !b.classList.contains('cmm-part') && b.getAttribute('data-group') === g;
		});
	}

	// Finds in the block and in its parts.
	function finder(box) {
		var where = [box].concat(groupParts(box));
		return {
			one: function (sel) {
				for (var i = 0; i < where.length; i++) {
					var el = $(sel, where[i]);
					if (el) { return el; }
				}
				return null;
			},
			all: function (sel) {
				return where.reduce(function (list, w) { return list.concat($$(sel, w)); }, []);
			}
		};
	}

	// A diet button turns on / off once per click, also when several dish blocks listen to it.
	function toggleDiet(chip, e) {
		if (e.cmmDietDone) { return; }
		e.cmmDietDone = true;
		var on = chip.getAttribute('aria-pressed') !== 'true';
		chip.setAttribute('aria-pressed', on ? 'true' : 'false');
		chip.classList.toggle('is-active', on);
	}

	// Filters with data-hide-empty: a diet button no dish has, an allergen no dish
	// contains – hidden (in the dish blocks the filters work for).
	function pruneFilters(f, boxes) {
		var rows = f.all('.cmm-filters[data-hide-empty]');
		if (!rows.length) { return; }
		var diets = {};
		var allergens = {};
		boxes.forEach(function (box) {
			$$('.cmm-dish', box).forEach(function (art) {
				(art.getAttribute('data-diets') || '').split(' ').forEach(function (k) { if (k) { diets[k] = true; } });
				(art.getAttribute('data-allergens') || '').split(' ').forEach(function (k) { if (k) { allergens[k] = true; } });
			});
		});
		rows.forEach(function (row) {
			$$('.cmm-chip--diet', row).forEach(function (chip) { chip.hidden = !diets[chip.getAttribute('data-diet')]; });
			var labels = $$('.cmm-allergen-filter__list label', row);
			labels.forEach(function (label) { label.hidden = !allergens[$('input', label).value]; });
			var details = $('.cmm-allergen-filter', row);
			if (details) { details.hidden = !labels.some(function (l) { return !l.hidden; }); }
			row.hidden = !$$('.cmm-chip--diet, .cmm-allergen-filter', row).some(function (el) { return !el.hidden; });
		});
	}

	// “Clear filters”: every diet button off, every allergen unticked.
	function clearFilters(f) {
		f.all('.cmm-chip--diet[aria-pressed="true"]').forEach(function (chip) {
			chip.setAttribute('aria-pressed', 'false');
			chip.classList.remove('is-active');
		});
		f.all('.cmm-allergen-filter input:checked').forEach(function (cb) { cb.checked = false; });
		f.all('.cmm-allergen-filter summary').forEach(function (sum) { sum.classList.remove('is-active'); });
	}

	// The “Clear filters” buttons show while a filter is on.
	function showClear(f, on) {
		f.all('.cmm-filters__clear').forEach(function (b) { b.hidden = !on; });
	}

	/* ================================================================ browse */

	function setupBrowse(root) {
		var f = finder(root);
		var search = f.one('.cmm-search__input');
		var noRes = $('.cmm-noresults', root);
		var CHIPS = '.cmm-nav:not(.cmm-nav--menus) .cmm-chip';
		var activeCat = '';
		var deepLink = false; // A category is being shown for a link (no scroll, the address is kept).
		var diets = [];
		var without = [];
		var everywhere = searchesAll(search);
		var shown = searchExtras(search, function () { apply(); });

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var any = false;
			var cat = words.length && everywhere ? '' : activeCat;
			f.all(CHIPS).forEach(function (c) { c.classList.toggle('is-active', (c.getAttribute('data-cat') || '') === cat); });
			$$('.cmm-cat', root).forEach(function (sec) {
				var secVisible = false;
				var catOk = !cat || sec.getAttribute('data-cat') === cat;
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
			shown(groupBoxes(root), words.length > 0);
			showClear(f, diets.length > 0 || without.length > 0);
		}

		if (search) {
			var timer;
			search.addEventListener('input', function () {
				clearTimeout(timer);
				timer = setTimeout(apply, 120);
			});
		}

		f.all(CHIPS).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				// Searching in all categories: choosing one means browsing it, so the search is emptied.
				if (search && search.value && everywhere && !deepLink) { search.value = ''; }
				if (!deepLink) { clearHash(); }
				apply();
				// To the dishes when they are above (only the group's first block scrolls).
				var main = $('.cmm-main', root);
				if (!deepLink && main && groupBoxes(root)[0] === root && main.getBoundingClientRect().top < 0) {
					main.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			});
		});

		// [cmm_menus] with dish blocks of single menus: only the chosen menu's block shows.
		if (groupOf(root) !== null) {
			groupParts(root).forEach(function (part) {
				$$('.cmm-nav--menus .cmm-chip', part).forEach(function (chip) {
					chip.addEventListener('click', function () {
						var id = chip.getAttribute('data-menu-filter') || '';
						root.hidden = !!id && id !== root.getAttribute('data-menu');
					});
				});
			});
		}

		f.all('.cmm-chip--diet').forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				toggleDiet(chip, e);
				diets = f.all('.cmm-chip--diet[aria-pressed="true"]').map(function (x) { return x.getAttribute('data-diet'); })
					.filter(function (k, i, all) { return all.indexOf(k) === i; });
				apply();
			});
		});

		f.all('.cmm-allergen-filter input').forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = f.all('.cmm-allergen-filter input:checked').map(function (x) { return x.value; });
				f.all('.cmm-allergen-filter summary').forEach(function (sum) { sum.classList.toggle('is-active', without.length > 0); });
				apply();
			});
		});

		pruneFilters(f, groupBoxes(root));
		f.all('.cmm-filters__clear').forEach(function (btn) {
			btn.addEventListener('click', function () {
				clearFilters(f);
				diets = [];
				without = [];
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
					var chip = f.one('.cmm-nav:not(.cmm-nav--menus) .cmm-chip[data-cat="' + target.getAttribute('data-cat') + '"]');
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

	// Buttons in the window do what the same buttons in the menu do.
	function syncDishModal() {
		if (!dishModal || !dishModalFrom) { return; }
		$$('[data-cmm-b]', dishModal).forEach(function (b) {
			var orig = $('[data-cmm-b="' + b.getAttribute('data-cmm-b') + '"]', dishModalFrom);
			if (orig) {
				b.className = orig.className.replace(' cmm-add--plus', '');
				b.textContent = orig.textContent;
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
				'<button type="button" class="cmm-dmodal__close">×</button>' +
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
		// The “×” over the window (outside it) or in it.
		var boxEl = $('.cmm-dmodal__box', dishModal);
		if (dishModal.classList.contains('cmm-dmodal--close-out')) {
			if (closeBtn.parentNode !== dishModal) { dishModal.appendChild(closeBtn); }
		} else if (closeBtn.parentNode !== boxEl) {
			boxEl.insertBefore(closeBtn, boxEl.firstChild);
		}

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
		// The round “+” of the card: a button under the text in the window.
		var actions = $('.cmm-dish__actions', copy);
		$$('.cmm-add--plus', copy).forEach(function (b) {
			b.classList.remove('cmm-add--plus');
			if (actions) { actions.appendChild(b); }
		});
		// − 1 + by “Add” (not for dishes counted per person: they follow the number of persons).
		var add = $('.cmm-add', copy);
		if (add && actions && root.getAttribute('data-dm-qty') === '1' && add.getAttribute('data-pp') !== '1') {
			var min = Math.max(1, Math.ceil(Number(add.getAttribute('data-min')) || 1));
			var label = root.getAttribute('data-qty-label') || 'Quantity';
			var qty = document.createElement('div');
			qty.className = 'cmm-stepper cmm-dmodal__qty';
			qty.innerHTML = '<button type="button" class="cmm-step" data-dm-q="-1" aria-label="−">−</button>' +
				'<input type="number" class="cmm-input" min="' + min + '" step="1" value="' + min + '" inputmode="numeric">' +
				'<button type="button" class="cmm-step" data-dm-q="1" aria-label="+">+</button>';
			$('input', qty).setAttribute('aria-label', label);
			qty.hidden = add.classList.contains('is-added');
			actions.insertBefore(qty, add);
		}
		// “Cart” by “Add” (Settings → Ordering → Cart): opens the cart (cart.js: [data-cmm-open]).
		var cartLabel = root.getAttribute('data-dm-cart');
		if (cartLabel && actions) {
			var cartBtn = document.createElement('button');
			cartBtn.type = 'button';
			cartBtn.className = 'cmm-btn cmm-dmodal__cart';
			cartBtn.setAttribute('data-cmm-open', '');
			cartBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M3 4h2l2.4 10.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="19" r="1.5" fill="currentColor"/><circle cx="17" cy="19" r="1.5" fill="currentColor"/></svg>';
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
		if (!wasOpen) { $('.cmm-dmodal__close', dishModal).focus(); }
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

		// The whole description in the card: the card opens over the dishes under it
		// (its place keeps its height, nothing moves), one at a time, as in WooCommerce.
		function toggle(desc, close) {
			var btn = desc.nextElementSibling;
			var open = close ? false : !desc.classList.contains('is-open');
			var item = desc.closest('.cmm-dishes__item');
			if (open) {
				$$('.cmm-dish__desc.is-open', root).forEach(function (d) { if (d !== desc) { toggle(d, true); } });
				if (item) {
					item.style.height = item.offsetHeight + 'px';
					item.classList.add('is-expanded');
				}
			} else if (item) {
				item.classList.remove('is-expanded');
				item.style.height = '';
			}
			desc.classList.toggle('is-open', open);
			desc.classList.toggle('is-cut', !open);
			if (!btn.hasAttribute('data-more')) { btn.setAttribute('data-more', btn.textContent); }
			btn.textContent = open ? btn.getAttribute('data-less') : btn.getAttribute('data-more');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		function closeAll() {
			$$('.cmm-dish__desc.is-open', root).forEach(function (d) { toggle(d, true); });
		}
		if (!modal) {
			// A click outside the open card, Escape, a new width: it closes.
			document.addEventListener('click', function (e) {
				var open = $('.cmm-dishes__item.is-expanded', root);
				if (open && !open.contains(e.target)) { closeAll(); }
			});
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(); } });
			// Only a new width (a phone's address bar coming and going changes the height only).
			var lastW = window.innerWidth;
			window.addEventListener('resize', function () {
				if (window.innerWidth === lastW) { return; }
				lastW = window.innerWidth;
				if ($('.cmm-dishes__item.is-expanded', root)) { closeAll(); }
			});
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
		var f = finder(box);
		var search = f.one('.cmm-search__input');
		var noRes = $(':scope > .cmm-noresults', box);
		var menus = $$('.cmm-multi__menu', box);
		var chips = f.all('.cmm-nav--menus .cmm-chip');
		var activeMenu = '';
		var diets = [];
		var without = [];
		var everywhere = searchesAll(search);
		var shown = searchExtras(search, function () { apply(); });

		function mark(id) {
			chips.forEach(function (c) {
				var on = (c.getAttribute('data-menu-filter') || '') === id;
				c.classList.toggle('is-active', on);
				c.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		}

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var filtering = words.length || diets.length || without.length;
			var any = false;
			var cur = words.length && everywhere ? '' : activeMenu; // “In all menus”: “All” while searching.
			mark(cur);
			menus.forEach(function (menu) {
				var menuOk = !cur || menu.getAttribute('data-menu-id') === cur;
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
			shown(groupBoxes(box), words.length > 0);
			showClear(f, diets.length > 0 || without.length > 0);
		}

		function choose(id, push) {
			activeMenu = id;
			// Searching in all menus: choosing one means browsing it, so the search is emptied.
			if (push && search && search.value && everywhere) { search.value = ''; }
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
		f.all('.cmm-chip--diet').forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				toggleDiet(chip, e);
				diets = f.all('.cmm-chip--diet[aria-pressed="true"]').map(function (x) { return x.getAttribute('data-diet'); })
					.filter(function (k, i, all) { return all.indexOf(k) === i; });
				apply();
			});
		});
		f.all('.cmm-allergen-filter input').forEach(function (cb) {
			cb.addEventListener('change', function () {
				without = f.all('.cmm-allergen-filter input:checked').map(function (x) { return x.value; });
				f.all('.cmm-allergen-filter summary').forEach(function (sum) { sum.classList.toggle('is-active', without.length > 0); });
				apply();
			});
		});

		pruneFilters(f, groupBoxes(box));
		f.all('.cmm-filters__clear').forEach(function (btn) {
			btn.addEventListener('click', function () {
				clearFilters(f);
				diets = [];
				without = [];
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
