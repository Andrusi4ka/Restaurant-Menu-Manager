/**
 * Restaurant Menu Manager – dishes & categories editor (spreadsheet-like).
 * Uses only WordPress-bundled libraries: jQuery UI sortable/droppable, wp.apiFetch, wp.media.
 */
(function ($) {
	'use strict';

	var C = window.CMM_ADMIN;
	var T = C.i18n;
	var api = window.wp.apiFetch;

	var state = { cats: [], dishes: [], groups: [], menus: [], current: 'all', query: '' };
	var pending = 0;
	var droppedOnCategory = false;

	var $tree = $('#cmm-cat-tree');
	var $grid = $('#cmm-grid');
	var $status = $('#cmm-status');
	var $drawer = $('#cmm-drawer');
	var $pop = $('#cmm-popover');

	/* ------------------------------------------------------------------ helpers */

	function esc(s) {
		return String(s === null || s === undefined ? '' : s)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}
	function fmt(n) {
		if (n === null || n === undefined || n === '') { return ''; }
		n = Number(n);
		return (Math.round(n) === n ? String(n) : n.toFixed(2)).replace('.', ',');
	}
	function sprintf(str, val) { return String(str).replace(/%[sd]/, val); }
	function norm(s) { return String(s || '').toLowerCase(); }

	function setStatus(kind, msg) {
		$status.removeClass('is-saving is-saved is-error');
		if (kind === 'saving') { $status.addClass('is-saving').text(T.saving); }
		if (kind === 'saved') { $status.addClass('is-saved').text('✓ ' + T.saved); }
		if (kind === 'error') { $status.addClass('is-error').text(msg || T.saveError); }
		if (kind === 'info') { $status.addClass('is-saved').text(msg); }
	}

	function req(path, data, method) {
		pending++;
		setStatus('saving');
		return api({ path: '/cmm/v1' + path, method: method || 'POST', data: data })
			.then(function (r) {
				pending--;
				if (!pending) { setStatus('saved'); }
				return r;
			})
			.catch(function (e) {
				pending--;
				setStatus('error', e && e.message ? e.message : T.saveError);
				throw e;
			});
	}

	/**
	 * Saving a form: spinner and “Saving…” on its submit button, the form locked
	 * (no second submit, also not with Enter) until the server answers. Returns
	 * the promise; on an error the button comes back so the user can try again.
	 */
	function busy($form, promise) {
		var $btn = $form.find('button[type="submit"]').first();
		if (!$btn.length && $form.attr('id')) { $btn = $('button[type="submit"][form="' + $form.attr('id') + '"]').first(); }
		var label = $btn.html();
		$form.data('cmmBusy', true).addClass('is-busy');
		$btn.prop('disabled', true).attr('aria-busy', 'true').html('<span class="cmm-spinner" aria-hidden="true"></span>' + esc(T.saving));
		var done = function () {
			$form.removeData('cmmBusy').removeClass('is-busy');
			$btn.prop('disabled', false).removeAttr('aria-busy').html(label);
		};
		promise.then(done, done);
		return promise;
	}
	function isBusy($form) {
		return !!$form.data('cmmBusy');
	}

	function dishById(id) {
		id = Number(id);
		for (var i = 0; i < state.dishes.length; i++) {
			if (state.dishes[i].id === id) { return state.dishes[i]; }
		}
		return null;
	}
	function catById(id) {
		id = Number(id);
		for (var i = 0; i < state.cats.length; i++) {
			if (state.cats[i].id === id) { return state.cats[i]; }
		}
		return null;
	}
	function groupById(id) {
		id = Number(id);
		for (var i = 0; i < state.groups.length; i++) {
			if (state.groups[i].id === id) { return state.groups[i]; }
		}
		return null;
	}
	function replaceDish(d) {
		for (var i = 0; i < state.dishes.length; i++) {
			if (state.dishes[i].id === d.id) { state.dishes[i] = d; return; }
		}
		state.dishes.push(d);
	}
	function catPath(id) {
		var c = catById(id);
		if (!c) { return T.noCategory; }
		var p = c.parent_id ? catById(c.parent_id) : null;
		return p ? p.name + ' › ' + c.name : c.name;
	}
	function sortDishes(list) {
		return list.slice().sort(function (a, b) { return a.sort_order - b.sort_order || a.id - b.id; });
	}

