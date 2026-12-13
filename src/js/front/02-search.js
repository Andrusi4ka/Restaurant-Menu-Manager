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

