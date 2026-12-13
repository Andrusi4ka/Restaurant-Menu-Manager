	/* ------------------------------------------------------------------ drawer */

	/* --- rich text editor (WordPress TinyMCE) for descriptions --- */
	var editorSeq = 0;

	// height: of the editing area in px (default 220).
	function editorField(value, height) {
		var id = 'cmmeditor' + (++editorSeq);
		return { id: id, html: '<textarea id="' + id + '" class="cmm-editor" rows="8" data-height="' + (Number(height) || 220) + '">' + esc(value) + '</textarea>' };
	}
	function startEditors() {
		$drawer.find('textarea.cmm-editor').each(function () {
			window.wp.editor.initialize(this.id, {
				tinymce: $.extend({}, C.editor, { height: Number(this.getAttribute('data-height')) || 220 }),
				quicktags: true,
				mediaButtons: false // "Insert image" is in the toolbar (tinymce-media.js).
			});
		});
	}
	function removeEditors() {
		$drawer.find('textarea.cmm-editor').each(function () {
			if (window.wp && window.wp.editor) { window.wp.editor.remove(this.id); }
		});
	}
	function editorValue(id) {
		return window.wp.editor.getContent(id);
	}
	/** Plain text of HTML without running or loading anything in it. */
	function plain(html) {
		if (!html) { return ''; }
		var doc = new window.DOMParser().parseFromString(String(html), 'text/html');
		return (doc.body.textContent || '').replace(/\s+/g, ' ').trim();
	}

	// modal: a window in the middle of the screen instead of the panel on the right.
	function openDrawer(title, $body, modal) {
		removeEditors();
		$(document).off('tinymce-editor-init.cmmfit tinymce-editor-init.cmmdirty');
		$(window).off('resize.cmmfit');
		$drawer.toggleClass('cmm-drawer--modal', !!modal).toggleClass('cmm-drawer--wide', modal === 'wide');
		$drawer.find('#cmm-drawer-title').text(title);
		$drawer.find('.cmm-drawer__body').empty().append($body);
		$drawer.prop('hidden', false);
		$('body').addClass('cmm-drawer-open');
		// The text editor grows the window a moment after it opens (slowest the
		// first time after a page load). A window in the middle would jump, so it
		// stays invisible until the editors are ready (or 0.8 s at most).
		var pending = modal ? $body.find('textarea.cmm-editor').length : 0;
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal');
		if (pending) {
			$drawer.addClass('is-loading');
			$(document).on('tinymce-editor-init.cmmreveal', function () {
				if (--pending <= 0) { reveal(); }
			});
			revealTimer = setTimeout(reveal, 800);
		} else {
			$drawer.removeClass('is-loading');
		}
		startEditors();
		setTimeout(function () { $drawer.find('input:not([type=hidden]), select').first().trigger('focus'); }, 50);
	}
	var revealTimer;
	function reveal() {
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal');
		// Next frame: the editor has its final height before the window shows.
		window.requestAnimationFrame(function () { $drawer.removeClass('is-loading'); });
	}
	function closeDrawer() {
		clearTimeout(revealTimer);
		$(document).off('tinymce-editor-init.cmmreveal tinymce-editor-init.cmmfit tinymce-editor-init.cmmdirty');
		$(window).off('resize.cmmfit');
		$drawer.removeClass('is-loading');
		removeEditors();
		$drawer.prop('hidden', true);
		$('body').removeClass('cmm-drawer-open');
	}
	$drawer.on('click', '[data-close]', closeDrawer);

	function field(label, inner, help) {
		return '<div class="cmm-field"><label>' + esc(label) + '</label>' + inner + (help ? '<p class="cmm-hint">' + esc(help) + '</p>' : '') + '</div>';
	}

	function catOptions(selected, allowNone) {
		var html = allowNone ? '<option value="0">' + esc(T.noCategory) + '</option>' : '';
		state.cats.forEach(function (c) {
			html += '<option value="' + c.id + '"' + (c.id === selected ? ' selected' : '') + '>' + (c.depth ? '— ' : '') + esc(c.name) + '</option>';
		});
		return html;
	}

	/** Searchable checklist of dishes. */
	function dishPicker(name, selected, excludeId) {
		var html = '<div class="cmm-picker" data-name="' + name + '"><input type="search" class="cmm-picker__q" placeholder="' + esc(T.filter) + '"><div class="cmm-picker__list">';
		sortDishes(state.dishes).forEach(function (d) {
			if (d.id === excludeId) { return; }
			html += '<label class="cmm-check" data-q="' + esc(norm(d.name + ' ' + catPath(d.category_id))) + '"><input type="checkbox" value="' + d.id + '"' + (selected.indexOf(d.id) !== -1 ? ' checked' : '') + '> ' + esc(d.name) + ' <small class="cmm-muted">' + esc(catPath(d.category_id)) + '</small></label>';
		});
		return html + '</div></div>';
	}
	$drawer.on('input', '.cmm-picker__q', function () {
		var q = norm(this.value);
		$(this).siblings('.cmm-picker__list').find('label').each(function () {
			this.hidden = q !== '' && this.getAttribute('data-q').indexOf(q) === -1;
		});
	});
	function pickerValue($root, name) {
		return $root.find('.cmm-picker[data-name="' + name + '"] input:checked').map(function () { return Number(this.value); }).get();
	}

	function addonRow(a) {
		a = a || { name: '', price: '', per: 'unit' };
		return '<div class="cmm-addon">' +
			'<input type="text" class="cmm-addon__name" value="' + esc(a.name) + '" placeholder="' + esc(T.addonName) + '">' +
			'<input type="text" inputmode="decimal" class="cmm-addon__price small-text" value="' + esc(fmt(a.price)) + '" placeholder="' + esc(T.addonPrice) + '">' +
			'<select class="cmm-addon__per"><option value="unit"' + (a.per !== 'order' ? ' selected' : '') + '>' + esc(T.perUnit) + '</option><option value="order"' + (a.per === 'order' ? ' selected' : '') + '>' + esc(T.perOrder) + '</option></select>' +
			'<button type="button" class="cmm-btn cmm-btn--small cmm-btn--danger cmm-addon__del" aria-label="' + esc(T.delete) + '">×</button></div>';
	}

	function loadHistory(id, $body) {
		api({ path: '/cmm/v1/dishes/' + id + '/history' }).then(function (r) { renderHistory(r, $body); });
	}

	function renderHistory(r, $body) {
		var $h = $body.find('.cmm-history');
		if (!r.history.length) {
			$h.html('<p class="cmm-hint">' + esc(T.noHistory) + '</p>');
		} else {
			var html = '<div class="cmm-table-scroll"><table class="widefat striped"><thead><tr><th>' + esc(T.date) + '</th><th>' + esc(T.price) + '</th><th>' + esc(T.old) + '</th><th>' + esc(T.new) + '</th><th>' + esc(T.who) + '</th><th>' + esc(T.source) + '</th></tr></thead><tbody>';
			r.history.forEach(function (h) {
				html += '<tr><td>' + esc(h.date) + '</td><td>' + esc(h.field) + '</td><td>' + esc(h.old) + '</td><td><strong>' + esc(h.new) + '</strong></td><td>' + esc(h.user) + '</td><td>' + esc(h.source) + '</td></tr>';
			});
			$h.html(html + '</tbody></table></div>');
		}
		var $p = $body.find('.cmm-pending');
		if (r.pending.length) {
			var ph = '<h4>' + esc(T.planned) + '</h4><ul>';
			r.pending.forEach(function (p) { ph += '<li><strong>' + esc(p.date) + '</strong> – ' + esc(p.change) + ' <small class="cmm-muted">(' + esc(p.scope) + ')</small></li>'; });
			$p.html(ph + '</ul>');
		} else {
			$p.empty();
		}
	}

