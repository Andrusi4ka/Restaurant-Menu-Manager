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


