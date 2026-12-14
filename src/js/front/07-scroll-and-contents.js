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

