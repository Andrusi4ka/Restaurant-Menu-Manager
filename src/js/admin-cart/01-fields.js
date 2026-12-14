/**
 * Restaurant Menu Manager – Settings → Appearance → Cart: the tabs
 * “Cart”, “Icon” and “Look of the cart”, and the cart icon.
 * Own picture from the media library (or back to the standard icon), and a
 * preview that follows the size and “Next to the icon”.
 */
(function ($) {
	'use strict';

	var T = window.CMM_CARTSET || {};

	/* The shadow title's switch in hover / active: on (own), off (none); not set yet: as the normal one.
	   Its numbers show when it is on (empty: the normal numbers). */
	function syncShadowState($set) {
		var normal = $set.find('.cmm-shadow-on').prop('checked');
		$set.find('.cmm-shadow-state').each(function () {
			var $mode = $('#' + $(this).data('for')),
				mode = $mode.val();
			this.checked = mode === 'own' || (mode === '' && normal);
			$mode.closest('.cmm-stateonly').find('.cmm-shadow-own').prop('hidden', !this.checked);
		});
	}

	/* Tabs inside a settings section (role="tablist"); the chosen tab is remembered. */
	function subtabs($list) {
		var key = 'cmm-subtab-' + $list.data('remember');
		var $tabs = $list.find('[role="tab"]');
		function show(name, focus) {
			$tabs.each(function () {
				var on = $(this).data('sub') === name;
				$(this).attr({ 'aria-selected': on ? 'true' : 'false', tabindex: on ? '0' : '-1' });
				$('#' + $(this).attr('aria-controls')).prop('hidden', !on);
				if (on && focus) { this.focus(); }
			});
			try { window.sessionStorage.setItem(key, name); } catch (e) {}
		}
		$list.on('click', '[role="tab"]', function () { show($(this).data('sub'), false); });
		$list.on('keydown', '[role="tab"]', function (e) {
			var $on = $tabs.not(':disabled'), i = $on.index(this); // A tab off (disabled) is skipped.
			var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: $on.length - 1 }[e.key];
			if (to === undefined) { return; }
			e.preventDefault();
			show($on.eq((to + $on.length) % $on.length).data('sub'), true);
		});
		var saved = null;
		try { saved = window.sessionStorage.getItem(key); } catch (e) {}
		var open = $list.attr('data-open'); // Set by the page (Maintenance: the tab with the result of an action).
		if (open && $tabs.filter('[data-sub="' + open + '"]').length) { show(open, false); } else if (saved && $tabs.filter('[data-sub="' + saved + '"]:not(:disabled)').length) { show(saved, false); }
		// A tab shown by a switch (the label's number of dishes: “Show the number of dishes”): off with it; open, the first tab instead.
		$tabs.filter('[data-shown-by]').each(function () {
			var $t = $(this), $sw = $('input[type="checkbox"][name="' + $t.data('shown-by') + '"]');
			$sw.on('change', function () {
				$t.prop('disabled', !this.checked);
				if (!this.checked && $t.attr('aria-selected') === 'true') { show($tabs.first().data('sub'), false); }
			});
		});
	}

	/* Fields with a value on each screen (computer / tablet / phone icons by the
	   label) and each state (normal / hover / active), and the box of the
	   spaces, the frame and the corners. */
	var DEVS = ['d', 't', 'm'];
	var GROUPS = ['margin', 'border', 'padding', 'radius'];
	var curDev = 'd';
	var curState = 'normal';
	// Switches with their own states (data-group: the search field's normal / focus).
	var groupStates = {};
	function stateOf(group) { return group ? (groupStates[group] || 'normal') : curState; }

	// Groups of a box with a value for each state (its data-stated: the
	// pictures' border and radius; the tabs' none).
	function isStated($f, g) { return (' ' + ($f.attr('data-stated') || '') + ' ').indexOf(' ' + g + ' ') >= 0; }
	function boxStates($f, g) { return isStated($f, g) ? ['normal', 'hover', 'active'] : ['normal']; }

	// The input of a part on a screen in a state (margin, padding: normal's only).
	function boxInput($f, g, part, dev, st) {
		st = isStated($f, g) ? (st || curState) : 'normal';
		return $f.find('.cmm-dev-input[data-group="' + g + '"][data-part="' + part + '"][data-dev="' + dev + '"][data-state="' + st + '"]');
	}
	// The number a part shows: its own, or the one it inherits (its placeholder).
	function boxValue($f, g, part, dev, st) {
		var $i = boxInput($f, g, part, dev, st);
		var v = $i.val();
		return Number(v !== '' ? v : ($i.attr('placeholder') || 0)) || 0;
	}
	function boxLinked($f, g) { return $f.find('.cmm-quad__linked[data-group="' + g + '"]').val() === '1'; }

	function syncBox($f) {
		var frame = $f.find('.cmm-bm__frame')[0];
		GROUPS.forEach(function (g) {
			var on = boxLinked($f, g);
			var $link = $f.find('.cmm-quad__link[data-group="' + g + '"]');
			var titles = $link.data('titles') || [];
			$link.attr({ 'aria-pressed': on ? 'true' : 'false', title: titles[on ? 0 : 1] || '' });
			boxStates($f, g).forEach(function (st) {
				[0, 1, 2, 3].forEach(function (part) {
					// hover / active corners on the computer, empty: normal's.
					if (st !== 'normal' && g === 'radius') {
						boxInput($f, g, part, 'd', st).attr('placeholder', String(boxValue($f, g, part, 'd', 'normal')));
					}
					// Tablet and phone: the larger screen's number greyed, while empty (a look of their own: the larger
					// screen's own number, else theirs – data-look).
					var $t = boxInput($f, g, part, 't', st), $m = boxInput($f, g, part, 'm', st);
					var dOwn = boxInput($f, g, part, 'd', st).val();
					if ($t.is('[data-look]')) {
						var tOwn = $t.val() !== '' ? $t.val() : dOwn;
						$t.attr('placeholder', dOwn !== '' ? dOwn : String($t.data('look')));
						$m.attr('placeholder', tOwn !== '' ? tOwn : String($m.data('look')));
					} else {
						$t.attr('placeholder', String(boxValue($f, g, part, 'd', st)));
						$m.attr('placeholder', String(boxValue($f, g, part, 't', st)));
					}
				});
			});
		});
		// The picture: the frame and the corners of the screen and the state shown
		// (hover / active: the frame drawn over the picture, in the main colour).
		var other = curState !== 'normal' && ['menus', 'cats', 'tabs', 'chips', 'filt'].indexOf($f.data('prefix')) !== -1; // The search field, the dish cards: no hover / active here.
		['Top', 'Right', 'Bottom', 'Left'].forEach(function (side, part) {
			var w = boxValue($f, 'border', part, curDev);
			frame.style['border' + side] = w ? Math.min(6, w) + 'px solid ' + (other ? 'var(--cmm-a, #2271b1)' : '#50575e') : '1px dashed #c3c4c7';
			// A corner only shown as round or not (its size not drawn).
			frame.style['border' + ['TopLeft', 'TopRight', 'BottomRight', 'BottomLeft'][part] + 'Radius'] = boxValue($f, 'radius', part, curDev) > 0 ? '14px' : '0';
		});
		$f.find('.cmm-bm').toggleClass('is-other-state', other);
		// A dot on tablet / phone when that screen has its own numbers.
		$f.find('.cmm-devices__btn').each(function () {
			var d = $(this).data('dev');
			var own = d !== 'd' && $f.find('.cmm-dev-input[data-dev="' + d + '"]').filter(function () { return this.value !== ''; }).length > 0;
			$(this).toggleClass('has-value', own);
		});
	}

	// A block with a state “fixed” (the menu tabs' block at the top): what is empty there is as in normal – its
	// numbers with their units and its colours, greyed, as they are now (the space over and under it: 0).
	function syncFixed() {
		$('.cmm-stateonly[data-normal]').each(function () {
			var $card = $(this).closest('.cmm-card');
			var $n = $card.find('.cmm-boxfield[data-prefix="' + $(this).data('normal') + '"]');
			var $f = $(this).find('.cmm-boxfield');
			GROUPS.forEach(function (g) {
				[0, 1, 2, 3].forEach(function (part) {
					var none = g === 'margin' && part % 2 === 0;
					var own = false;
					DEVS.forEach(function (dev) {
						var $i = boxInput($f, g, part, dev);
						var v = none ? 0 : boxValue($n, g, part, dev);
						own = own || $i.val() !== '';
						if (dev === 'd') { $i.attr('placeholder', String(v)); } else { $i.data('look', v); }
					});
					if (own || none || g === 'border') { return; }
					var unit = $n.find('.cmm-bm__uval[data-group="' + g + '"][data-part="' + part + '"]').val();
					var $u = $f.find('.cmm-bm__uval[data-group="' + g + '"][data-part="' + part + '"]').val(unit);
					$u.closest('.cmm-bm__part').find('.cmm-bm__uswitch button').each(function () { $(this).attr('aria-pressed', $(this).data('unit') === unit ? 'true' : 'false'); });
				});
			});
			var $from = $n.nextAll('.cmm-boxset__border').find('.cmm-color-pick');
			$(this).find('.cmm-color-pick').each(function (i) {
				var $p = $from.eq(i);
				var col = $p.find('.cmm-color-pick__value').val() || $p.attr('data-default');
				$(this).attr('data-default', col);
				if (!$(this).find('.cmm-color-pick__value').val()) { $(this).find('.cmm-color-pick__chip').css('background-color', col); }
			});
		});
	}

	// What shows: the inputs of the screen and the state chosen (margin and
	// padding: normal's, greyed in hover / active), the fields of the state.
	function showFields() {
		$('.cmm-devices__btn').each(function () {
			var on = $(this).data('dev') === curDev;
			$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
		});
		$('.cmm-states__btn').each(function () {
			var on = $(this).data('state') === stateOf($(this).closest('.cmm-states').data('group'));
			$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
		});
		$('.cmm-dev-input').each(function () {
			var st = $(this).data('state');
			var g = $(this).data('group');
			var stateOk = !st || st === curState || (st === 'normal' && g && !isStated($(this).closest('.cmm-boxfield'), g));
			this.hidden = !($(this).data('dev') === curDev && stateOk);
		});
		$('.cmm-stateonly').each(function () { this.hidden = $(this).data('state') !== stateOf($(this).data('group')); });
		syncFixed();
		borderLook();
		$('.cmm-boxfield').each(function () { syncBox($(this)); });
	}

	// border-style and border-color: in normal only with a border (above 0 on
	// any screen); in hover / active always (the colour also paints the border).
	function borderLook() {
		// Each one by the frame of its own card (the menu pictures, the category pictures).
		$('.cmm-borderlook').each(function () {
			var any = $(this).closest('.cmm-card').find('.cmm-boxfield .cmm-dev-input[data-group="border"][data-state="normal"]').filter(function () { return Number(this.value) > 0; }).length > 0;
			this.hidden = curState === 'normal' && !any;
		});
		// The styles (a category's block, the complex menu, the dish window, the dish card): border-style and border-color greyed
		// while the frame has no border on any screen – its own number, else the greyed one it takes (a preset's, the larger screen's).
		$('.cmm-bdep').each(function () {
			var any = $(this).closest('.cmm-card').find('.cmm-boxfield .cmm-dev-input[data-group="border"][data-state="normal"]').filter(function () { return Number(this.value !== '' ? this.value : (this.getAttribute('placeholder') || 0)) > 0; }).length > 0;
			$(this).toggleClass('is-off', !any).find('select, input, button').attr('tabindex', any ? null : '-1');
		});
	}

	function setupDevices() {
		$(document).on('click', '.cmm-devices__btn', function () { curDev = $(this).data('dev'); showFields(); });
		$(document).on('click', '.cmm-states__btn', function () {
			var group = $(this).closest('.cmm-states').data('group');
			if (group) { groupStates[group] = $(this).data('state'); } else { curState = $(this).data('state'); }
			showFields();
		});
		// Linked: a number typed is the four of its screen and state (sides or corners).
		$(document).on('input change', '.cmm-boxfield .cmm-dev-input', function () {
			var $f = $(this).closest('.cmm-boxfield');
			var g = $(this).data('group');
			if (boxLinked($f, g)) {
				var v = this.value;
				var dev = $(this).data('dev');
				var st = $(this).data('state');
				[0, 1, 2, 3].forEach(function (part) { boxInput($f, g, part, dev, st).val(v); });
			}
			if (g === 'border') { borderLook(); }
			syncBox($f);
		});
		// Set together again: the first one's on all four of each screen and state.
		$(document).on('click', '.cmm-quad__link', function () {
			var $f = $(this).closest('.cmm-boxfield');
			var g = $(this).data('group');
			var on = !boxLinked($f, g);
			if (on) {
				boxStates($f, g).forEach(function (st) {
					DEVS.forEach(function (dev) {
						var v = boxInput($f, g, 0, dev, st).val();
						[1, 2, 3].forEach(function (part) { boxInput($f, g, part, dev, st).val(v); });
					});
				});
			}
			$f.find('.cmm-quad__linked[data-group="' + g + '"]').val(on ? '1' : '0');
			// Set together: the first one's unit on the four.
			var $u0 = $f.find('.cmm-bm__uval[data-group="' + g + '"][data-part="0"]');
			if (on && $u0.length) { $u0.closest('.cmm-bm__part').find('.cmm-bm__uswitch button[data-unit="' + $u0.val() + '"]').trigger('click'); }
			syncBox($f);
		});
		// Each number's unit, px or % (corners: 50% = a circle or an oval), the same
		// in every state: set together, the four take it; % at most 50.
		$(document).on('click', '.cmm-bm__uswitch button', function () {
			var $f = $(this).closest('.cmm-boxfield');
			var $part = $(this).closest('.cmm-bm__part');
			var g = $part.find('.cmm-bm__uval').data('group');
			var unit = $(this).data('unit');
			var $parts = boxLinked($f, g) ? $f.find('.cmm-bm__uval[data-group="' + g + '"]').closest('.cmm-bm__part') : $part;
			$parts.each(function () {
				$(this).find('.cmm-bm__uval').val(unit);
				$(this).find('.cmm-bm__uswitch button').each(function () { $(this).attr('aria-pressed', $(this).data('unit') === unit ? 'true' : 'false'); });
				$(this).find('.cmm-dev-input').each(function () {
					var max = unit === '%' ? 50 : Number($(this).data('px-max'));
					this.max = max;
					if (this.value !== '' && Number(this.value) > max) { this.value = max; }
				});
			});
			syncBox($f);
		});
		// hover / active shadow: its own numbers only for “Own”.
		$(document).on('change', '.cmm-shadow-mode', function () {
			$(this).closest('.cmm-stateonly').find('.cmm-shadow-own').prop('hidden', this.value !== 'own');
			syncShadowState($(this).closest('.cmm-shadowset'));
		});
		// The title's switch in hover / active: on = a shadow, off = none.
		$(document).on('change', '.cmm-shadow-state', function () {
			$('#' + $(this).data('for')).val(this.checked ? 'own' : 'none');
			syncShadowState($(this).closest('.cmm-shadowset'));
		});
		// A number or colour of hover / active typed while “as normal”: from now on its own.
		$(document).on('input change', '.cmm-shadow-own input', function () {
			var $mode = $(this).closest('.cmm-stateonly').find('.cmm-shadow-modeval');
			if ($mode.length && $mode.val() === '') { $mode.val('own'); }
		});
		$('.cmm-boxfield').each(function () { syncBox($(this)); });
	}

