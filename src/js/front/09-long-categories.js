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

