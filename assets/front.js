/**
 * Restaurant Menu Manager – front end (no dependencies).
 * Search/filter/navigation for every menu, plus the optional order panel.
 * Prices shown here are estimates; the server recalculates everything.
 */
(function () {
	'use strict';

	function $(sel, ctx) { return (ctx || document).querySelector(sel); }
	function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
	function norm(s) {
		return String(s || '').toLowerCase().trim();
	}
	// Whether a dish matches the search words, the diets chosen and the allergens left out.
	function dishMatch(art, words, sel) {
		var key = art.getAttribute('data-search') || '';
		var d = (art.getAttribute('data-diets') || '').split(' ');
		var a = (art.getAttribute('data-allergens') || '').split(' ');
		return words.every(function (w) { return key.indexOf(w) !== -1; }) &&
			sel.diets.every(function (x) { return d.indexOf(x) !== -1; }) &&
			!sel.without.some(function (x) { return a.indexOf(x) !== -1; });
	}
	// The search, the diet buttons, the allergens and “Clear” of a block (f: its finder): each change
	// keeps the choice in sel and calls apply.
	function wireFilters(f, search, boxes, sel, apply) {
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
				sel.diets = f.all('.cmm-chip--diet[aria-pressed="true"]').map(function (x) { return x.getAttribute('data-diet'); })
					.filter(function (k, i, all) { return all.indexOf(k) === i; });
				apply();
			});
		});
		f.all('.cmm-allergen-filter input').forEach(function (cb) {
			cb.addEventListener('change', function () {
				sel.without = f.all('.cmm-allergen-filter input:checked').map(function (x) { return x.value; });
				f.all('.cmm-allergen-filter__toggle').forEach(function (sum) { sum.classList.toggle('is-active', sel.without.length > 0); });
				apply();
			});
		});
		pruneFilters(f, boxes);
		f.all('.cmm-filters__clear').forEach(function (btn) {
			btn.addEventListener('click', function () {
				clearFilters(f);
				sel.diets = [];
				sel.without = [];
				apply();
			});
		});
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
					if (!w) { input.style.paddingRight = ''; if (clear) { clear.style.right = ''; } return; } // Hidden on this screen: as without it.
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
		f.all('.cmm-allergen-filter__toggle').forEach(function (sum) { sum.classList.remove('is-active'); });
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
		var anchor = catMode(f.one(CHIPS)) === 'anchor'; // The buttons go to their category (no filter).
		var deepLink = false; // A category is being shown for a link (no scroll, the address is kept).
		var sel = { diets: [], without: [] }; // The diets chosen, the allergens left out.
		var everywhere = searchesAll(search);
		var shown = searchExtras(search, function () { apply(); });

		function apply() {
			var q = norm(search ? search.value : '');
			var words = q ? q.split(/\s+/) : [];
			var any = false;
			var cat = words.length && everywhere ? '' : activeCat;
			if (!anchor) {
				f.all(CHIPS).forEach(function (c) { c.classList.toggle('is-active', (c.getAttribute('data-cat') || '') === cat); });
			}
			// A menu's own block ([cmm_dishes menu="…"] of a menu inside another): its button shows it all.
			var whole = cat.indexOf('menu-') === 0 && cat.slice(5) === root.getAttribute('data-menu');
			$$('.cmm-cat', root).forEach(function (sec) {
				var secVisible = false;
				var catOk = !cat || whole || sec.getAttribute('data-cat') === cat;
				$$('.cmm-dish', sec).forEach(function (art) {
					var ok = catOk && dishMatch(art, words, sel);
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
			groupResults(root, cat || words.length || sel.diets.length || sel.without.length);
			shown(groupBoxes(root), words.length > 0);
			showClear(f, sel.diets.length > 0 || sel.without.length > 0);
			refold(root); // Long categories: a search or filter shows every match.
			groupSpy(root);
		}
		root.cmmApply = apply;

		// Table of contents (only the group's first block moves the page).
		if (anchor && groupBoxes(root)[0] === root) {
			root.cmmSpy = setupAnchors(f.all(CHIPS), root, function (chip) { reveal(chip, root, search); });
		}
		if (groupBoxes(root)[0] === root) { hideLost(f.all(CHIPS), root); }

		(anchor ? [] : f.all(CHIPS)).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				// Searching in all categories: choosing one means browsing it, so the search is emptied.
				if (search && search.value && everywhere && !deepLink) { search.value = ''; }
				if (!deepLink) { clearHash(); }
				apply();
				// To the dishes as set, or when they are above (only the group's first block scrolls,
				// once every block of the group has shown its part).
				if (deepLink || groupBoxes(root)[0] !== root) { return; }
				setTimeout(function () {
					if (!scrollToDishes(chip, root)) { backToDishes(chip, root); }
				}, 0);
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

		wireFilters(f, search, groupBoxes(root), sel, apply);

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
					if (chip && !anchor) { chip.click(); } // Anchors: all is shown already.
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
				? nav.getBoundingClientRect().top <= copy.getBoundingClientRect().top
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

	// "scroll": to the first dishes shown, unless they are at the top already.
	// Another mode: false (the block's own scrolling).
	function scrollToDishes(chip, box) {
		if (catMode(chip) !== 'scroll') { return false; }
		var target = shownParts(box)[0];
		if (!target) { return true; }
		target = headOf(target);
		var limit = topLimit(chip, box);
		var top = target.getBoundingClientRect().top;
		if (top < limit || top > limit + window.innerHeight * 0.25) { scrollUnder(target, limit, chip); }
		return true;
	}

	// "filter" (and the menu buttons): back to the dishes only when they start
	// above the screen or under what stays at the top (a sticky header: the
	// space at the top). el: where they start (else the first part shown).
	function backToDishes(chip, box, el) {
		var target = el || shownParts(box)[0];
		if (!target) { return; }
		var limit = topLimit(chip, box);
		if (target.getBoundingClientRect().top < limit) { scrollUnder(headOf(target), limit, chip); }
	}

	// The part of the page a button stands for: its category, or a menu inside
	// ("menu-ID": its block #meny-ID).
	// In any dish block of the box's group (blocks one under another, e.g. a category
	// each with the page's own pictures between them): the first that has it.
	function partOf(chip, box) {
		var key = chip.getAttribute('data-cat') || '';
		var found = null;
		groupBoxes(box).some(function (b) {
			if (key.indexOf('menu-') === 0) {
				// The menu's own block, or the menu inside the block of its menu.
				var id = key.slice(5);
				found = b.getAttribute('data-menu') === id ? b : $('#meny-' + id, b);
			} else {
				found = $$('.cmm-cat[data-cat="' + key + '"]', b).filter(function (el) { return !el.closest('.cmm-multi__sub'); })[0] || null;
			}
			return !!found;
		});
		return found;
	}

	// The parts shown (categories, menus inside) of every dish block of the group, in the page's order.
	function shownParts(box) {
		return groupBoxes(box).reduce(function (all, b) {
			return all.concat($$('.cmm-multi__sub, .cmm-cat', b));
		}, []).filter(function (el) { return el.offsetParent !== null; });
	}

	// After a search, a filter or a category: one “Nothing matches” for the group (in its first
	// block), and the group's blocks with nothing to show out of the way meanwhile (not the
	// first while it says so). active: something chosen or typed.
	function groupResults(box, active) {
		var list = groupBoxes(box);
		if (list.length < 2) { return; }
		var has = list.map(function (b) {
			return $$('.cmm-dishes__item', b).some(function (li) { return !li.hidden && !li.closest('[hidden]'); });
		});
		var any = has.some(Boolean);
		list.forEach(function (b, i) {
			var note = b.classList.contains('cmm-multi') ? $(':scope > .cmm-noresults', b) : $('.cmm-noresults', b);
			if (note) { note.hidden = i > 0 || any; }
			b.classList.toggle('cmm--none', !!active && !has[i] && !(i === 0 && !any));
		});
	}

	// The lit button of the table of contents after any block of the group changed.
	function groupSpy(box) {
		var first = groupBoxes(box)[0];
		if (first && first.cmmSpy) { first.cmmSpy(); }
	}

	// A button whose part a search hides: the search emptied (every block of the group).
	function reveal(chip, box, search) {
		var part = partOf(chip, box);
		if ((!part || part.offsetParent === null) && search && search.value) {
			search.value = '';
			groupBoxes(box).forEach(function (b) { if (b.cmmApply) { b.cmmApply(); } });
		}
	}

	// Buttons with nothing on the page to show (a category or menu no dish block of the group has).
	function hideLost(chips, box) {
		chips.forEach(function (chip) {
			if (chip.getAttribute('data-cat') && !partOf(chip, box)) { chip.hidden = true; }
		});
	}

	// "anchor": the buttons as a table of contents. reveal(chip) makes its
	// part shown when a search hides it. Returns spy (to call after a search).
	function setupAnchors(chips, box, reveal) {
		var lock = 0; // Until then (a scroll after a click) the lit button stays.
		var clicked = null;
		function shown(chip) {
			var part = partOf(chip, box);
			return part && part.offsetParent !== null ? part : null;
		}
		function mark(chip) {
			chips.forEach(function (c) { c.classList.toggle('is-active', c === chip); });
			// In a row that scrolls sideways (a phone): the lit button in the middle.
			var nav = chip.closest('.cmm-nav');
			if (nav && nav.scrollWidth > nav.clientWidth + 1) {
				var n = nav.getBoundingClientRect();
				var c = chip.getBoundingClientRect();
				nav.scrollBy({ left: c.left - n.left - (n.width - c.width) / 2, behavior: 'smooth' });
			}
		}
		function spy() {
			if (Date.now() < lock) { return; }
			var limit = topLimit(chips[0], box) + gapOf(chips[0]) + 16;
			var list = chips.filter(shown);
			var cur = null;
			// At the end of the page the last categories can't reach the top: the one clicked,
			// else the last one on the screen.
			if (window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 4) {
				var onScreen = function (chip) {
					var r = shown(chip).getBoundingClientRect();
					return r.top < window.innerHeight && r.bottom > limit;
				};
				cur = clicked && shown(clicked) && onScreen(clicked) ? clicked : null;
				if (!cur) {
					list.forEach(function (chip) { if (onScreen(chip)) { cur = chip; } });
				}
			} else {
				list.forEach(function (chip) { if (headOf(shown(chip)).getBoundingClientRect().top <= limit) { cur = chip; } });
			}
			cur = cur || list[0];
			if (cur && !cur.classList.contains('is-active')) { mark(cur); }
		}
		var ticking = false;
		window.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			window.requestAnimationFrame(function () { ticking = false; spy(); });
		}, { passive: true });
		window.addEventListener('scrollend', function () { lock = 0; spy(); });
		chips.forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				reveal(chip);
				var part = shown(chip);
				if (!part) { return; }
				clicked = chip;
				mark(chip);
				lock = Date.now() + 1200;
				clearHash();
				scrollUnder(headOf(part), topLimit(chip, box), chip);
			});
		});
		spy();
		return function () { lock = 0; spy(); };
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

	/* ================================================================ long categories */

	// Settings → Appearance → Dish cards → Long categories (data-more="d,t,m" on the
	// menu, or more="…" in the shortcode): each list of dishes shows its first N, a
	// button “Show all dishes (N)” the rest. While a search or a filter hides dishes
	// every matching dish shows, without the button. Only a class: the dishes stay in
	// the page for the search, print, links to a dish and the dish window's arrows.
	var moreMq = { t: window.matchMedia('(max-width: 1024px)'), m: window.matchMedia('(max-width: 600px)') };
	var foldSeq = 0;

	function moreCount(root) {
		var n = (root.getAttribute('data-more') || '').split(',').map(function (x) { return parseInt(x, 10) || 0; });
		return moreMq.m.matches ? n[2] : (moreMq.t.matches ? n[1] : n[0]);
	}

	function showAllText(btn, list, root) {
		var open = list.classList.contains('is-unfolded');
		var total = $$(':scope > .cmm-dishes__item', list).length;
		btn.textContent = open ? root.getAttribute('data-more-less') : (root.getAttribute('data-more-all') || '').replace('%d', total);
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	function foldList(list, n, root) {
		var items = $$(':scope > .cmm-dishes__item', list);
		var filtered = items.some(function (li) { return li.hidden; });
		var next = list.nextElementSibling;
		var btn = next && next.classList.contains('cmm-showall') ? next : null;
		var fold = n > 0 && items.length > n && !filtered;
		if (fold && !btn) {
			if (!list.id) { list.id = (root.id || 'cmm') + '-list-' + (++foldSeq); }
			btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'cmm-showall';
			btn.setAttribute('aria-controls', list.id);
			list.parentNode.insertBefore(btn, list.nextSibling);
			btn.addEventListener('click', function () {
				var open = !list.classList.contains('is-unfolded');
				list.classList.toggle('is-unfolded', open);
				showAllText(btn, list, root);
				// Folded back from far below: the button (end of the shorter list) back in view.
				if (!open && btn.getBoundingClientRect().top < 0) { btn.scrollIntoView({ block: 'center' }); }
			});
		}
		items.forEach(function (li, i) { li.classList.toggle('is-over', fold && i >= n); });
		list.classList.toggle('is-folded', fold);
		if (btn) {
			btn.hidden = !fold;
			if (fold) { showAllText(btn, list, root); }
		}
	}

	function refold(box) {
		var roots = box.matches('.cmm[data-more]') ? [box] : $$('.cmm[data-more]', box);
		roots.forEach(function (root) {
			var n = moreCount(root);
			$$('.cmm-dishes', root).forEach(function (list) { foldList(list, n, root); });
		});
	}

	// Another screen size (a phone turned, a window resized): its own number.
	['t', 'm'].forEach(function (k) {
		var again = function () { $$('.cmm[data-more]').forEach(refold); };
		if (moreMq[k].addEventListener) { moreMq[k].addEventListener('change', again); } else if (moreMq[k].addListener) { moreMq[k].addListener(again); }
	});

	// A link to a dish further down a folded list: that list opens.
	function unfoldTarget(root) {
		if (!location.hash || !root.hasAttribute('data-more')) { return; }
		var t = null;
		try { t = document.getElementById(decodeURIComponent(location.hash.slice(1))); } catch (e) { return; }
		var li = t && root.contains(t) ? t.closest('.cmm-dishes__item.is-over') : null;
		if (!li) { return; }
		var list = li.parentNode;
		var btn = list.nextElementSibling;
		list.classList.add('is-unfolded');
		if (btn && btn.classList.contains('cmm-showall')) { showAllText(btn, list, root); }
	}

	function init(root) {
		if (root.getAttribute('data-cmm-ready')) { return; }
		root.setAttribute('data-cmm-ready', '1');
		setupBrowse(root);
		setupDishes(root);
		refold(root);
		unfoldTarget(root);
	}

	/* ================================================================ several menus */

	// [catalog_commerce] without id and several menus: one search and one set of
	// filters for all menus, buttons “All · Breakfast · Lunch …”, the menus one
	// under another. A link to a menu (#meny-ID) shows only that menu.
	// One menu with menus inside it: buttons of its categories and of those
	// menus (data-cat="menu-ID"); such a button shows the whole menu inside.
	function subKey(sub) {
		return 'menu-' + sub.id.replace(/^meny-/, '');
	}

	function setupMulti(box) {
		if (box.getAttribute('data-cmm-ready')) { return; }
		box.setAttribute('data-cmm-ready', '1');
		var f = finder(box);
		var search = f.one('.cmm-search__input');
		var noRes = $(':scope > .cmm-noresults', box);
		var menus = $$('.cmm-multi__menu', box);
		var chips = f.all('.cmm-nav--menus .cmm-chip[data-menu-filter]');
		var activeMenu = '';
		var catChips = f.all('.cmm-nav:not(.cmm-nav--menus) .cmm-chip');
		var activeCat = '';
		var anchor = catMode(catChips[0]) === 'anchor'; // The buttons go to their category (no filter).
		var sel = { diets: [], without: [] }; // The diets chosen, the allergens left out.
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
			var filtering = words.length || sel.diets.length || sel.without.length;
			var any = false;
			var cur = words.length && everywhere ? '' : activeMenu; // “In all menus”: “All” while searching.
			var pick = words.length && everywhere ? '' : activeCat;
			mark(cur);
			if (!anchor) {
				catChips.forEach(function (c) { c.classList.toggle('is-active', (c.getAttribute('data-cat') || '') === pick); });
			}
			menus.forEach(function (menu) {
				var menuOk = !cur || menu.getAttribute('data-menu-id') === cur;
				var menuAny = false;
				$$('.cmm-cat', menu).forEach(function (cat) {
					var catAny = false;
					// A category of the menu, or the whole of a menu inside it.
					var sub = cat.closest('.cmm-multi__sub');
					var partOk = !pick || pick === (sub ? subKey(sub) : cat.getAttribute('data-cat'));
					$$('.cmm-dish', cat).forEach(function (art) {
						var ok = menuOk && partOk && dishMatch(art, words, sel);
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
					sub.hidden = (!!pick && pick !== subKey(sub)) || (!!filtering && !$$('.cmm-dishes__item', sub).some(function (li) { return !li.hidden; }));
				});
				// Without a search, filter or category a chosen menu shows even when it has no dishes.
				menu.hidden = !(menuOk && (menuAny || !(filtering || pick)));
				if (!menu.hidden) { any = true; }
			});
			if (noRes) { noRes.hidden = any; }
			groupResults(box, filtering || pick);
			shown(groupBoxes(box), words.length > 0);
			showClear(f, sel.diets.length > 0 || sel.without.length > 0);
			refold(box); // Long categories: a search or filter shows every match.
			groupSpy(box);
		}
		box.cmmApply = apply;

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
				backToDishes(chip, box);
			});
		});
		// Table of contents: a hidden part is shown again by emptying the search.
		if (anchor && groupBoxes(box)[0] === box) {
			box.cmmSpy = setupAnchors(catChips, box, function (chip) { reveal(chip, box, search); });
		}
		if (groupBoxes(box)[0] === box) { hideLost(catChips, box); }
		(anchor ? [] : catChips).forEach(function (chip) {
			chip.addEventListener('click', function (e) {
				e.preventDefault();
				activeCat = chip.getAttribute('data-cat') || '';
				// Searching in all categories: choosing one means browsing it, so the search is emptied.
				if (search && search.value && everywhere) { search.value = ''; }
				clearHash();
				apply();
				if (groupBoxes(box)[0] !== box) { return; }
				setTimeout(function () {
					if (!scrollToDishes(chip, box)) { backToDishes(chip, box); }
				}, 0);
			});
		});
		wireFilters(f, search, groupBoxes(box), sel, apply);

		// #meny-ID: only that menu.
		var m = /^#meny-(\d+)$/.exec(location.hash);
		if (m && $('.cmm-multi__menu[data-menu-id="' + m[1] + '"]', box)) { choose(m[1], false); }
		// #meny-ID of a menu inside: its button (anchors: the browser goes there itself).
		if (m && !anchor && catChips.some(function (c) { return c.getAttribute('data-cat') === 'menu-' + m[1]; })) {
			activeCat = 'menu-' + m[1];
			apply();
		}
	}

	// Buttons that stay at the top: a block around them with “overflow: hidden”
	// (page builders' rows, e.g. WPBakery in WoodMart) stops that. “clip”
	// cuts off the same, without stopping it. One that scrolls itself: left so.
	function freeSticky(el) {
		for (var a = el.parentElement; a && a !== document.body && a !== document.documentElement; a = a.parentElement) {
			var cs = getComputedStyle(a);
			if (/auto|scroll/.test(cs.overflowX + cs.overflowY)) { return; }
			if (cs.overflowX === 'hidden') { a.style.overflowX = 'clip'; }
			if (cs.overflowY === 'hidden') { a.style.overflowY = 'clip'; }
		}
	}

	// [cmm_menus] as tabs in a block of its own (page builders: WPBakery, Elementor): “sticky” holds only inside
	// the block around them, which ends with them. Then a copy of them stays at the top instead (setupCompact()).
	function tabsToCopy(part) {
		var boxes = groupBoxes(part);
		var last = boxes[boxes.length - 1];
		// With a look of its own at the top (Block → fixed): always the copy, so the page does not move when it changes.
		if (!last || (part.parentElement.contains(last) && !$('.has-tabsfix', part))) { return; }
		part.classList.remove('cmm-part--sticky');
		part.classList.add('cmm-part--sticktabs');
	}

	// The bar staying at the top (the search, the tabs): solid only while it is there and the page scrolls under it
	// (is-pinned); in its own place it is as the page (no band of another colour). A mark of 1 px just before it
	// shows where its own place is.
	function pinWatch(bar) {
		var mark = document.createElement('span');
		mark.setAttribute('aria-hidden', 'true');
		mark.style.cssText = 'display:block;height:0;margin:0;padding:0;visibility:hidden';
		bar.parentNode.insertBefore(mark, bar);
		var busy = false;
		function check() {
			busy = false;
			var cs = getComputedStyle(bar);
			var pinned = cs.position === 'sticky' && mark.getBoundingClientRect().top < (parseFloat(cs.top) || 0) - 0.5;
			bar.classList.toggle('is-pinned', pinned);
		}
		function later() { if (!busy) { busy = true; window.requestAnimationFrame(check); } }
		window.addEventListener('scroll', later, { passive: true });
		window.addEventListener('resize', later);
		check();
	}

	function boot() {
		$$('.cmm-part--menus.cmm-part--sticky').forEach(tabsToCopy);
		$$('.cmm-part--sticky').forEach(freeSticky);
		$$('.cmm-tools, .cmm.cmm-part--sticky').forEach(pinWatch);
		$$('.cmm-multi').forEach(setupMulti);
		$$('.cmm[data-menu]').forEach(init);
		$$('.cmm-cattiles').forEach(setupCompact);
		// The menu pictures staying at the top (Choosing a menu → Behaviour): a small copy of them too.
		$$('.cmm-part--sticktiles .cmm-nav--menus.cmm-menutiles, .cmm-part--sticktabs .cmm-nav--menus, .cmm-menustick .cmm-nav--menus').forEach(setupCompact);
		$$('.cmm-nav--menus').forEach(setupJumpSpy);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
