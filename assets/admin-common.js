/* Catering Menu Manager – small helpers shared by all admin screens. */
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

	// Mark checked groups' "select all" boxes.
	document.querySelectorAll('.cmm-pick__group').forEach(function (group) {
		var all = group.querySelector('.cmm-pick-all');
		var boxes = group.querySelectorAll('.cmm-pick__row input[type=checkbox]');
		if (all && boxes.length) {
			all.checked = Array.prototype.every.call(boxes, function (b) { return b.checked; });
		}
	});
})();
