/* Restaurant Menu Manager – small helpers shared by all admin screens. */
(function () {
	'use strict';

	document.addEventListener('click', function (e) {
		var confirmEl = e.target.closest('[data-confirm]');
		if (confirmEl && !window.confirm(confirmEl.getAttribute('data-confirm'))) {
			e.preventDefault();
			return;
		}
		var copyEl = e.target.closest('.cmm-copy');
		if (copyEl) {
			e.preventDefault();
			var text = copyEl.getAttribute('data-copy');
			var done = function () {
				// A shortcode copied by a click on it: a short mark, its text stays.
				if (copyEl.tagName === 'CODE') {
					copyEl.classList.add('is-copied');
					setTimeout(function () { copyEl.classList.remove('is-copied'); }, 1500);
					return;
				}
				var old = copyEl.textContent;
				copyEl.textContent = '✓';
				setTimeout(function () { copyEl.textContent = old; }, 1500);
			};
			if (navigator.clipboard) {
				navigator.clipboard.writeText(text).then(done, function () { window.prompt('', text); });
			} else {
				window.prompt('', text);
			}
		}
	});

	// A shortcode to copy: Enter or Space as a click.
	document.addEventListener('keydown', function (e) {
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('code.cmm-copy')) {
			e.preventDefault();
			e.target.click();
		}
	});

	// Settings → Shortcodes: links to a section of the page (data-target="<id>"): its tab
	// opened, the tabs scrolled to (not the address: its #cmm-tab-… is the open settings section).
	// From another settings section (e.g. Appearance → Cart): that section is opened first.
	document.addEventListener('click', function (e) {
		var jump = e.target.closest && e.target.closest('.cmm-sc-jump');
		if (!jump) { return; }
		var target = document.getElementById(jump.getAttribute('data-target'));
		if (!target) { return; }
		e.preventDefault();
		var panel = target.closest('.cmm-panel');
		var link = panel && panel.hidden ? document.querySelector('.cmm-settings__link[data-tab="' + panel.getAttribute('data-panel') + '"]') : null;
		if (link) { link.click(); }
		var tab = document.querySelector('[role="tab"][aria-controls="' + target.id + '"]');
		if (tab) {
			tab.click();
			tab.closest('[role="tablist"]').scrollIntoView({ behavior: 'smooth', block: 'start' });
			return;
		}
		target.scrollIntoView({ behavior: 'smooth', block: 'start' });
	});

	// Settings → Shortcodes: pages under a long table (.cmm-sc-pager[data-table="<id>"]).
	// All rows are in the page; one page of the rows the search left (no data-miss) is shown.
	var pagers = {};
	function pagerRender(id) {
		var p = pagers[id];
		// “All menus” stays under the menus, not counted in the pages (only the search hides it).
		var rows = Array.prototype.slice.call(p.table.tBodies[0].rows).filter(function (row) { return !row.classList.contains('cmm-sc-all'); });
		var match = rows.filter(function (row) { return !row.hasAttribute('data-miss'); });
		var pages = Math.max(1, Math.ceil(match.length / p.per));
		p.page = Math.min(Math.max(1, p.page), pages);
		var from = (p.page - 1) * p.per;
		rows.forEach(function (row) { row.hidden = true; });
		Array.prototype.forEach.call(p.table.tBodies[0].querySelectorAll('tr.cmm-sc-all'), function (row) { row.hidden = row.hasAttribute('data-miss'); });
		match.slice(from, from + p.per).forEach(function (row) { row.hidden = false; });

		// Hidden while everything fits on the smallest page (10 rows or fewer).
		p.el.hidden = match.length <= p.least;
		p.el.querySelector('.cmm-sc-pager__range').textContent = match.length ? p.el.getAttribute('data-range')
			.replace('%1$d', from + 1).replace('%2$d', Math.min(from + p.per, match.length)).replace('%3$d', match.length) : '';

		// ‹ 1 … 4 5 6 … 12 ›: the first, the last and the ones next to the current page.
		var nav = p.el.querySelector('.cmm-sc-pager__pages');
		nav.textContent = '';
		function button(label, page, title, current) {
			var b = document.createElement('button');
			b.type = 'button'; // In the settings form: never a submit.
			b.className = 'cmm-sc-pager__btn' + (current ? ' is-current' : '');
			b.textContent = label;
			b.setAttribute('data-page', page);
			if (title) { b.title = title; b.setAttribute('aria-label', title); }
			if (current) { b.setAttribute('aria-current', 'page'); }
			b.disabled = page < 1 || page > pages;
			nav.appendChild(b);
		}
		button('‹', p.page - 1, p.el.getAttribute('data-prev'));
		var last = 0;
		for (var i = 1; i <= pages; i++) {
			if (i === 1 || i === pages || Math.abs(i - p.page) <= 1) {
				if (i - last > 1) {
					var gap = document.createElement('span');
					gap.className = 'cmm-sc-pager__gap';
					gap.textContent = '…';
					nav.appendChild(gap);
				}
				button(String(i), i, '', i === p.page);
				last = i;
			}
		}
		button('›', p.page + 1, p.el.getAttribute('data-next'));
	}
	document.querySelectorAll('.cmm-sc-pager').forEach(function (el) {
		var id = el.getAttribute('data-table');
		var table = document.getElementById(id);
		if (!table) { return; }
		pagers[id] = { el: el, table: table, page: 1, per: parseInt(el.querySelector('.cmm-sc-pager__select').value, 10) || 10, least: parseInt(el.querySelector('.cmm-sc-pager__select option').value, 10) || 10 };
		pagerRender(id);
	});
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.cmm-sc-pager__btn');
		if (!b || b.disabled) { return; }
		var id = b.closest('.cmm-sc-pager').getAttribute('data-table');
		pagers[id].page = parseInt(b.getAttribute('data-page'), 10);
		pagerRender(id);
		// The top of the table back in view.
		var top = pagers[id].table.getBoundingClientRect().top;
		if (top < 0) { pagers[id].table.scrollIntoView({ block: 'start' }); }
	});
	document.addEventListener('change', function (e) {
		if (!e.target.matches || !e.target.matches('.cmm-sc-pager__select')) { return; }
		var id = e.target.closest('.cmm-sc-pager').getAttribute('data-table');
		pagers[id].per = parseInt(e.target.value, 10) || 10;
		pagers[id].page = 1;
		pagerRender(id);
	});

	// Settings → Shortcodes: a search over a table (data-table="<id>"): the rows with all the words.
	document.addEventListener('input', function (e) {
		if (!e.target.matches || !e.target.matches('.cmm-sc-find')) { return; }
		var id = e.target.getAttribute('data-table');
		var table = document.getElementById(id);
		if (!table) { return; }
		var words = e.target.value.toLowerCase().split(/\s+/).filter(Boolean);
		Array.prototype.forEach.call(table.tBodies[0].rows, function (row) {
			var text = row.textContent.toLowerCase();
			var miss = !words.every(function (w) { return text.indexOf(w) !== -1; });
			if (miss) { row.setAttribute('data-miss', ''); } else { row.removeAttribute('data-miss'); }
			if (!pagers[id]) { row.hidden = miss; }
		});
		if (pagers[id]) {
			pagers[id].page = 1;
			pagerRender(id);
		}
	});

	// Show/hide sections: inputs with data-toggle="<id>" (radio: data-show="1" shows).
	function applyToggles() {
		document.querySelectorAll('[data-toggle]').forEach(function (input) {
			var target = document.getElementById(input.getAttribute('data-toggle'));
			if (!target) { return; }
			if (input.type === 'checkbox') {
				target.hidden = !input.checked;
			} else if (input.type === 'radio' && input.checked) {
				target.hidden = input.getAttribute('data-show') !== '1';
			}
		});
	}
	document.addEventListener('change', function (e) {
		if (e.target.matches('[data-toggle]')) { applyToggles(); }
		if (e.target.matches('.cmm-pick-all')) {
			var group = e.target.closest('.cmm-pick__group');
			group.querySelectorAll('.cmm-pick__row:not([hidden]) input[type=checkbox]').forEach(function (cb) { cb.checked = e.target.checked; });
		}
	});
	applyToggles();

	// Filter dishes in the menu editor.
	document.addEventListener('input', function (e) {
		if (!e.target.matches('.cmm-filter-dishes')) { return; }
		var q = e.target.value.trim().toLowerCase();
		document.querySelectorAll('.cmm-pick__row').forEach(function (row) {
			row.hidden = q !== '' && row.getAttribute('data-name').indexOf(q) === -1;
		});
	});

	// Settings: the sections menu on the left shows one panel at a time.
	// The open section is in the address (#cmm-tab-…) and is sent with the
	// form, so saving comes back to it. Without JS all panels are shown.
	var settings = document.querySelector('.cmm-settings');
	if (settings) {
		var links = settings.querySelectorAll('.cmm-settings__link');
		var panels = settings.querySelectorAll('.cmm-panel');
		var bar = settings.querySelector('.cmm-savebar');
		var tabField = settings.querySelector('input[name="tab"]');
		var showTab = function (key, focus) {
			var active = null;
			panels.forEach(function (p) {
				var on = p.getAttribute('data-panel') === key;
				p.hidden = !on;
				if (on) { active = p; }
			});
			if (!active) {
				if (panels.length && key !== panels[0].getAttribute('data-panel')) { showTab(panels[0].getAttribute('data-panel'), focus); }
				return;
			}
			links.forEach(function (l) {
				var on = l.getAttribute('data-tab') === key;
				l.classList.toggle('is-active', on);
				if (on) { l.setAttribute('aria-current', 'true'); } else { l.removeAttribute('aria-current'); }
			});
			if (bar) { bar.hidden = active.hasAttribute('data-nosave'); }
			if (tabField) { tabField.value = key; }
			if (focus) { active.querySelector('.cmm-panel__title').focus(); }
		};
		var fromHash = function () {
			var m = /^#cmm-tab-([a-z]+)$/.exec(window.location.hash);
			return m ? m[1] : '';
		};
		settings.classList.add('is-tabs');
		links.forEach(function (l) {
			l.addEventListener('click', function (e) {
				e.preventDefault();
				var key = l.getAttribute('data-tab');
				showTab(key, true);
				if (window.history.replaceState) { window.history.replaceState(null, '', '#cmm-tab-' + key); }
			});
		});
		window.addEventListener('hashchange', function () { if (fromHash()) { showTab(fromHash(), false); } });
		showTab(fromHash() || 'general', false);
		// The browser jumps to the #anchor on load; the page should start at the top.
		if (fromHash()) { window.scrollTo(0, 0); }
	}

	// Mark checked groups' "select all" boxes.
	document.querySelectorAll('.cmm-pick__group').forEach(function (group) {
		var all = group.querySelector('.cmm-pick-all');
		var boxes = group.querySelectorAll('.cmm-pick__row input[type=checkbox]');
		if (all && boxes.length) {
			all.checked = Array.prototype.every.call(boxes, function (b) { return b.checked; });
		}
	});
	/*
	 * Unsaved changes (Settings): leaving the page – reloading, closing it, a
	 * link – asks first when what the form would save differs from what it was
	 * when the page opened (counted once the page's own scripts have filled it).
	 */
	var watched = document.querySelector('form[data-cmm-unsaved]');
	if (watched) {
		var formState = function () {
			var out = [];
			new FormData(watched).forEach(function (v, k) {
				// The open section is sent too, but is no change.
				if (typeof v === 'string' && k !== 'tab') { out.push(k + '=' + v); }
			});
			return out.join('&');
		};
		var savedState = null;
		var leaving = false;
		/*
		 * “Save settings” (in the form or for it: form="…"): greyed out while
		 * nothing differs from what was saved. Checked after every change (the
		 * page's own scripts change fields too, so also now and then); without
		 * JS, or before the page is counted, it stays usable.
		 */
		var saveButtons = Array.prototype.slice.call(watched.querySelectorAll('button[type="submit"]'));
		if (watched.id) {
			saveButtons = saveButtons.concat(Array.prototype.slice.call(document.querySelectorAll('button[type="submit"][form="' + watched.id + '"]')));
		}
		var syncSave = function () {
			if (savedState === null) { return; }
			var same = formState() === savedState;
			saveButtons.forEach(function (b) { b.disabled = same; });
		};
		var later = function () { setTimeout(syncSave, 0); };
		['input', 'change', 'click', 'keyup'].forEach(function (type) {
			document.addEventListener(type, later, true);
		});
		if (window.jQuery) { window.jQuery(document).on('change input', later); }
		window.addEventListener('load', function () {
			setTimeout(function () {
				savedState = formState();
				syncSave();
				setInterval(function () { if (!document.hidden) { syncSave(); } }, 1000);
			}, 300);
		});
		// Saving (or another form of the page sent on purpose): no question.
		document.addEventListener('submit', function () {
			leaving = true;
			setTimeout(function () { leaving = false; }, 3000);
		}, true);
		window.addEventListener('beforeunload', function (e) {
			if (leaving || savedState === null || formState() === savedState) {
				return;
			}
			// Browsers show their own text.
			e.preventDefault();
			e.returnValue = '';
			return '';
		});
	}
})();
