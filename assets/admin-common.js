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

	// Settings → General → Shortcodes: a search over a table (data-table="<id>"): the rows with all the words.
	document.addEventListener('input', function (e) {
		if (!e.target.matches || !e.target.matches('.cmm-sc-find')) { return; }
		var table = document.getElementById(e.target.getAttribute('data-table'));
		if (!table) { return; }
		var words = e.target.value.toLowerCase().split(/\s+/).filter(Boolean);
		Array.prototype.forEach.call(table.tBodies[0].rows, function (row) {
			var text = row.textContent.toLowerCase();
			row.hidden = !words.every(function (w) { return text.indexOf(w) !== -1; });
		});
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
})();
