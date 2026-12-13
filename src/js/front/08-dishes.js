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

