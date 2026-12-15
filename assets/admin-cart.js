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

	$(function () {
		$('.cmm-subtabs[data-remember]').each(function () { subtabs($(this)); });
		setupDevices();

		// Own margin, border, padding & radius (the tabs, the category / filter buttons): the editor only when on.
		$('.cmm-box-on').on('change', function () {
			$(this).closest('.cmm-card').find('.cmm-boxset__more').prop('hidden', !this.checked);
		});

		// Basics → Buttons: the frame only for Custom.
		$('.cmm-btnframe-pick').on('change', function () {
			$(this).closest('.cmm-btnset').find('.cmm-btnframe').prop('hidden', this.value !== 'custom');
		});

		// Shadow (the menu pictures, the tabs): its fields only when it is on.
		$('.cmm-shadow-on').on('change', function () {
			var $set = $(this).closest('.cmm-shadowset');
			$set.find('.cmm-shadowset__more').prop('hidden', !this.checked);
			// The normal switch is for every state: hover / active follow it again (off: no shadow anywhere);
			// each may then get its own switch on or off. Their own numbers are kept.
			$set.find('.cmm-shadow-modeval').val('');
			syncShadowState($set);
		});

		// A field that may be empty on each screen (the tabs' gap): the computer's
		// greyed number is the look's, the tablet's the computer's, the phone's the tablet's.
		function chainResp() {
			$('.cmm-resp--chain').each(function () {
				var $in = {};
				DEVS.forEach(function (d) { $in[d] = $(this).find('.cmm-dev-input[data-dev="' + d + '"]'); }, this);
				if ($in.d.is('select')) {
					// A list: tablet / phone empty shows the larger screen's choice, greyed.
					[['t', 'd'], ['m', 't']].forEach(function (p) {
						var $s = $in[p[0]];
						$s.find('.cmm-resp__inherit').text($in[p[1]].find('option:selected').text());
						$s.toggleClass('is-inherit', $s.val() === '');
					});
					return;
				}
				// Each screen with its own standard (data-look): the larger screen's only when set there.
				if ($in.d.is('[data-look]')) {
					var prev = '';
					DEVS.forEach(function (d) {
						if ($in[d].val() !== '') { prev = $in[d].val(); return; }
						$in[d].attr('placeholder', prev !== '' ? prev : String($in[d].data('look')));
					});
					return;
				}
				$in.t.attr('placeholder', $in.d.val() || $in.d.attr('placeholder') || '');
				$in.m.attr('placeholder', $in.t.val() || $in.t.attr('placeholder') || '');
			});
		}
		$(document).on('input change', '.cmm-resp--chain .cmm-dev-input', chainResp);
		chainResp();

		// Dish cards: the cards of the view chosen (grid / list); the card's empty
		// numbers show that view's (a list as lines: its own); the list's gap 0 as lines.
		function dishView() {
			var view = $('.cmm-dish-view:checked').val() || 'list';
			var ls = $('.cmm-list-style:checked').val() || 'cards';
			$('.cmm-dish-for').each(function () { this.hidden = $(this).data('view') !== view; });
			applyType();
			// Layout → Placement: the text on the photo, its own look.
			syncGov();
			var key = view === 'grid' ? (gridPick('#cmm-grid-text') === 'photo' ? 'grid_overlay' : 'grid') : (ls === 'cards' ? 'list' : (ls === 'lines' ? 'lines' : 'list_' + ls));
			var look = ($('.cmm-dishview').data('looks') || {})[key];
			if (!look) { return; }
			var $f = $('.cmm-boxfield[data-prefix="dish"]');
			GROUPS.forEach(function (g) {
				[0, 1, 2, 3].forEach(function (part) { boxInput($f, g, part, 'd', 'normal').attr('placeholder', String(look[g][part])); });
			});
			syncBox($f);
			borderLook(); // Its border-style and border-color: by the preset's border too.
			// The list style's standard picture size and gap (as cmm_list_looks()).
			var small = ls === 'menu' || ls === 'compact';
			var imgs = small ? { d: 64, t: 64, m: 56 } : { d: 120, t: 120, m: 84 };
			DEVS.forEach(function (d) { $('#cmm-list-img-' + d).data('look', imgs[d]).attr('data-look', imgs[d]); });
			var gap = ls === 'cards' ? 14 : (ls === 'compact' ? 8 : 0);
			DEVS.forEach(function (d) { $('#cmm-list-gap-' + d).data('look', gap).attr('data-look', gap); });
			chainResp();
		}
		$('.cmm-dish-view, .cmm-list-style, #cmm-grid-text').on('change', function () { dishView(); });
		// Dish cards → Behaviour: how many dishes at first, greyed while its switch is off.
		function syncMore() {
			var on = $('.cmm-more-on').prop('checked');
			$('#cmm-more-count').toggleClass('is-off', !on).find('input, select, button').attr('tabindex', on ? null : '-1');
		}
		$('.cmm-more-on').on('change', syncMore);
		syncMore();
		// Dish cards → Arrangement (a list): the line between the columns greyed while the list has fewer than 2 columns
		// on every screen (an empty tablet / phone: as the larger screen when that one is set, else Default: 2, a phone 1 –
		// cmm_list_cols()); its colour also while the line is off.
		function syncDivider() {
			var look = { d: '2', t: '2', m: '1' }, prev = '', cols = false;
			DEVS.forEach(function (d) {
				var v = String($('[name="s[list_cols][' + d + ']"]').val() || '');
				prev = v !== '' ? v : prev;
				cols = cols || Number(prev !== '' ? prev : look[d]) > 1;
			});
			var on = $('.cmm-divider-on').prop('checked');
			$('.cmm-divider-dep').toggleClass('is-off', !cols);
			$('.cmm-divider-more').toggleClass('is-unset', !on);
			$('.cmm-divider-on').attr('tabindex', cols ? null : '-1');
			$('.cmm-divider-more').find('input, button').attr('tabindex', cols && on ? null : '-1');
		}
		$('.cmm-divider-on').on('change', syncDivider);
		$(document).on('change', '[name^="s[list_cols]"]', syncDivider);
		syncDivider();
		// The type left as Default: the preset's of the view chosen (a grid's preset, a list's style), greyed.
		function applyType() {
			var view = $('.cmm-dish-view:checked').val() || 'list';
			var all = view === 'grid' ? ($('.cmm-dish-presets').data('presets') || {}) : ($('.cmm-list-presets').data('presets') || {});
			var key = view === 'grid' ? $('.cmm-dish-preset:checked').val() : $('.cmm-list-style:checked').val();
			var p = all[key] || all[view === 'grid' ? 'classic' : 'cards'];
			if (!p || !p.type) { return; }
			DEVS.forEach(function (d) {
				if (p.ir) { $('#cmm-dish-img-radius-' + d).attr('data-look', p.ir[d]).data('look', p.ir[d]); }
				['name', 'price', 'desc'].forEach(function (el) {
					['size', 'line'].forEach(function (prop) {
						$('[name="s[type_' + el + '_' + prop + '][' + d + ']"]').attr('data-look', p.type[el][prop][d]).data('look', p.type[el][prop][d]);
					});
				});
			});
		}
		// Dish cards → Preset: its Default values greyed at once (the columns, gap, placement, overlay, photos, type, box).
		function applyPreset() {
			var all = $('.cmm-dish-presets').data('presets') || {};
			var p = all[$('.cmm-dish-preset:checked').val()] || all.classic;
			if (!p) { return; }
			$('#cmm-grid-text').attr('data-preset', p.values.grid_text).data('preset', p.values.grid_text);
			$('#cmm-grid-shade').attr('data-preset', p.values.grid_shade).data('preset', p.values.grid_shade);
			DEVS.forEach(function (d) {
				$('#cmm-grid-gap-' + d).attr('data-look', p.gap[d]).data('look', p.gap[d]);
			});
			var $r = $('.cmm-grid-ratio').attr('data-def', p.ratio.join(':'));
			$r.find('input').first().trigger('change');
			var looks = $('.cmm-dishview').data('looks') || {};
			looks.grid = p.look;
			$('.cmm-dishview').data('looks', looks);
			chainResp();
			dishView();
		}
		$('.cmm-dish-preset').on('change', applyPreset);
		// Text and photo: the overlay's kind greyed under the photo; the whole photo's colour in each state.
		// A choice of the grid's cards; Default (''): the preset's.
		function gridPick(sel) {
			var $sel = $(sel);
			return $sel.val() || String($sel.data('preset') || '');
		}
		function syncGov() {
			var photo = gridPick('#cmm-grid-text') === 'photo', flat = photo && gridPick('.cmm-gov-type') === 'flat';
			$('.cmm-gov').toggleClass('is-off', !photo).find('select').attr('tabindex', photo ? null : '-1');
			$('.cmm-gov-states').prop('hidden', !flat);
			$('.cmm-gtext .cmm-gov-flat').each(function () { this.hidden = !flat || $(this).data('state') !== ($('.cmm-states[data-group="gov"] .is-active').data('state') || 'normal'); });
		}
		$('.cmm-gov-type').on('change', syncGov);
		$(document).on('click', '.cmm-states[data-group="gov"] .cmm-states__btn', function () { setTimeout(syncGov, 0); });

		// The look of the tabs: the numbers and colours left empty show the new look's.
		function hexOf(c) {
			var m = /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/i.exec(String(c || ''));
			if (!m) { return { hex: String(c || '#000000'), a: 1 }; }
			return {
				hex: '#' + [m[1], m[2], m[3]].map(function (n) { return ('0' + Number(n).toString(16)).slice(-2); }).join(''),
				a: m[4] === undefined ? 1 : Number(m[4])
			};
		}
		// The menu tabs (tabs) or the category / filter buttons' own look (chips / filt): the same cards.
		$('.cmm-tabs-style').on('change', function () {
			var p = $(this).data('p') || 'tabs';
			var looks = $(this).closest('[data-looks]').data('looks') || {};
			var look = looks[this.value];
			if (!look) { return; }
			var $f = $('.cmm-boxfield[data-prefix="' + p + '"]');
			GROUPS.forEach(function (g) {
				[0, 1, 2, 3].forEach(function (part) { boxInput($f, g, part, 'd', 'normal').attr('placeholder', String(look[g][part])); });
			});
			syncBox($f);
			$('#cmm-' + p + '-gap-d').attr('placeholder', String(look.gap));
			chainResp();
			$('.cmm-tabcolor[data-p="' + p + '"]').each(function () {
				var col = look.colors[$(this).data('state')][$(this).data('key')];
				var $pick = $(this).find('.cmm-color-pick').attr('data-default', col);
				if ($pick.find('.cmm-color-pick__value').val() === '') {
					var c = hexOf(col);
					$pick.data('hex', c.hex).data('alpha', c.a);
					$pick.find('.cmm-color-pick__chip').css('background-color', col);
				}
			});
		});

		// Picture fields as in the dish window (the picture of “All”, the cart
		// icon's own picture): the square opens the media library, × removes it.
		// “cmm:picked” tells others (the icon's preview) the new picture.
		$('.cmm-tilepicker').each(function () {
			var $t = $(this);
			var frame = null;
			function set(id, url) {
				$t.find('.cmm-tilepicker__id').val(id || 0);
				$t.toggleClass('has-image', !!url);
				var $prev = $t.find('.cmm-image-preview').empty();
				if (url) { $('<img alt="">').attr('src', url).appendTo($prev); }
				var $btn = $t.find('.cmm-tile__btn'); // Its own name (the cart icon: “Replace the icon”), else Add / Change photo.
				$btn.attr('aria-label', $btn.data('label') || (url ? (T.changePhoto || '') : (T.addPhoto || '')));
				$t.trigger('cmm:picked', [id || 0, url || '']);
			}
			$t.on('click', '[data-pick="choose"]', function () {
				if (!window.wp || !window.wp.media) { return; }
				if (!frame) {
					frame = window.wp.media({ title: T.pickTitle, button: { text: T.button }, multiple: false, library: { type: 'image' } });
					frame.on('select', function () {
						var a = frame.state().get('selection').first().toJSON();
						var s = a.sizes || {};
						set(a.id, (s.medium || s.full || a).url);
					});
				}
				frame.open();
			});
			$t.on('click', '[data-pick="remove"]', function () {
				set(0, '');
				$t.find('.cmm-tile__btn').trigger('focus');
			});
		});
		// Search: its settings only when it is shown; the alignment only for a narrow field.
		$('#cmm-search-show').on('change', function () {
			$('.cmm-searchset__more').prop('hidden', !this.checked);
		});
		// Dish window: a layout: its width and box numbers greyed (its switch: Dish cards → Behaviour; off, its tab is off).
		// The side panel has no rounded corners (against the edge of the screen): its corners greyed, not to be changed.
		function syncDmCorners() {
			var panel = $('.cmm-dm-layout:checked').val() === 'panel';
			var $f = $('.cmm-boxfield[data-prefix="dm"]');
			$f.toggleClass('is-no-radius', panel);
			$f.find('input[data-group="radius"]').prop('readonly', panel).attr('tabindex', panel ? '-1' : null);
		}
		syncDmCorners();
		$('.cmm-dm-layout').on('change', syncDmCorners);
		$('.cmm-dm-layout').on('change', function () {
			var $c = $(this).closest('.cmm-dmlayout');
			var look = ($c.data('looks') || {})[this.value];
			$('#cmm-dm-width-d').attr('placeholder', String(($c.data('widths') || {})[this.value] || ''));
			// Its type and photo proportions (the preset's, greyed where empty).
			var pre = ($c.data('presets') || {})[this.value];
			if (pre) {
				[['name-size', 'ns'], ['name-line', 'nlh'], ['price-size', 'ps'], ['price-line', 'plh'], ['text-size', 'xs'], ['text-line', 'xlh']].forEach(function (f) {
					DEVS.forEach(function (d) { $('#cmm-dm-' + f[0] + '-' + d).attr('data-look', String(pre[f[1]][d])).data('look', pre[f[1]][d]); });
				});
				$('#cmm-dm-name-size-d').trigger('change');
				var own = null;
				DEVS.forEach(function (d) {
					var $n = $('input[name="s[dm_ratio_w][' + d + ']"], input[name="s[dm_ratio_h][' + d + ']"]');
					if ($n.eq(0).val() !== '') { own = [$n.eq(0).val(), $n.eq(1).val()]; return; }
					var ph = own || pre.ratio;
					$n.eq(0).attr('placeholder', ph[0]);
					$n.eq(1).attr('placeholder', ph[1]);
				});
			}
			if (!look) { return; }
			var $f = $('.cmm-boxfield[data-prefix="dm"]');
			GROUPS.forEach(function (g) {
				[0, 1, 2, 3].forEach(function (part) { boxInput($f, g, part, 'd', 'normal').attr('placeholder', String(look[g][part])); });
			});
			syncBox($f);
		});

		// Dish cards → Content: the description's lines only when it is shown.
		// Content of the cards → Photo: its proportions only while it is shown (as the dish window's).
		// “Choose” as a round “+”: its text, width and look greyed (as the dish cards' Button tab).
		$('.cmm-fxpick-plus').on('change', function () { $('.cmm-fxpick-text').toggleClass('is-off', this.checked); });
		$('#cmm-fx-show-desc').on('change', function () { $('.cmm-fx-desc-more').prop('hidden', !this.checked); });
		$('#cmm-fx-show-allergens').on('change', function () { $('.cmm-fx-allergens-more').prop('hidden', !this.checked); });
		$('#cmm-fx-show-images').on('change', function () {
			$('.cmm-fxc-photo-more').prop('hidden', !this.checked);
		});
		$('#cmm-show-images').on('change', function () {
			$('.cmm-dcc-photo-more').prop('hidden', !this.checked);
		});
		// The allergens (the cards, the window): the look of the diets and allergens beside them only while they are on;
		// that look is one setting in both places, kept the same.
		$('#cmm-show-allergens').on('change', function () { $('.cmm-allergens-more').prop('hidden', !this.checked); });
		$('#cmm-dm-show-allergens').on('change', function () { $('.cmm-dm-allergens-more').prop('hidden', !this.checked); });
		$(document).on('change', '.cmm-iconcards', function () { $('.cmm-iconcards').val(this.value); });
		$('#cmm-show-desc').on('change', function () {
			$('.cmm-desc-more').prop('hidden', !this.checked);
		});
		// The search button on each screen: its settings only while it is on for the screen chosen (the icons).
		function syncSearchBtn() {
			var $on = $('.cmm-searchbtn-on').not('[hidden]').find('.cmm-search-btn');
			$('.cmm-searchbtn__more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-search-btn').on('change', syncSearchBtn);
		$(document).on('click', '.cmm-devices__btn', function () { setTimeout(syncSearchBtn, 0); });
		// Own ratio (the menu pictures, the grid cards, the dish window): its width and height, by the list, only for “Own”.
		// Fields of some layouts only (the backgrounds and corners of the label's boxes).
		// The layout: radios (the category pictures) or a list (the menu pictures' Placement; Default: under the picture).
		function tileOf(name) {
			var $el = $('[name="' + name + '"]').not('[type="hidden"]');
			return $el.is('select') ? ($el.val() || String($el.data('preset') || '') || 'below') : $el.filter(':checked').val();
		}
		$('.cmm-tile-only').each(function () {
			var $f = $(this), layouts = $f.data('layouts') || [];
			$('[name="' + $f.data('tile') + '"]').on('change', function () {
				$f.prop('hidden', layouts.indexOf(tileOf($f.data('tile'))) === -1);
			});
		});
		// The menu (category) pictures: Kind greyed under the picture; the whole photo's colours only for it. Each in its own
		// tab of the settings (Choosing a menu, Choosing a category: the same cards, their own names).
		function picScope(el) { return $(el).closest('.cmm-subpanel'); }
		function syncMenusPlace($sc) {
			var photo = gridPick($sc.find('.cmm-menus-place')) === 'bottom', flat = photo && gridPick($sc.find('.cmm-menus-kind-type')) === 'flat';
			$sc.find('.cmm-menus-kind').toggleClass('is-off', !photo).find('select').attr('tabindex', photo ? null : '-1');
			$sc.find('.cmm-menus-ovlflat').prop('hidden', !flat);
		}
		$('.cmm-menus-place, .cmm-menus-kind-type').on('change', function () { syncMenusPlace(picScope(this)); });
		// The pictures → Presets: what the empty fields take, greyed at once (placement, overlay, ratio, the photo's corners, the frame).
		$('.cmm-menus-preset').on('change', function () {
			var $sc = picScope(this);
			var p = ($sc.find('.cmm-menus-presets').data('presets') || {})[this.value];
			if (!this.checked || !p) { return; }
			$sc.find('.cmm-menus-place').attr('data-preset', p.tile).data('preset', p.tile).trigger('change');
			$sc.find('.cmm-menus-kind-type').attr('data-preset', p.shade).data('preset', p.shade);
			syncMenusPlace($sc);
			$sc.find('.cmm-tile-ratio[data-preset-ratio]').attr('data-preset-ratio', JSON.stringify(p.ratio)).data('presetRatio', p.ratio).find('input').first().trigger('change');
			$sc.find('[name$="_img_radius][d]"]').attr('placeholder', String(p.imr));
			var $f = $sc.find('.cmm-boxfield[data-prefix="menus"], .cmm-boxfield[data-prefix="cats"]').first(); // The pictures' frame (the tabs' is in the same tab).
			GROUPS.forEach(function (g) {
				[0, 1, 2, 3].forEach(function (part) {
					['normal', 'hover', 'active'].forEach(function (st) { boxInput($f, g, part, 'd', st).attr('placeholder', String(p.look[g][part])); });
				});
			});
			syncBox($f);
			borderLook();
		});
		// The pictures → Content → Number of dishes: its fields only while it is shown.
		$('.cmm-menus-count-on input').on('change', function () { picScope(this).find('.cmm-menus-count-more').prop('hidden', !this.checked); });
		// An aspect-ratio's width : height on each screen: the empty ones show the larger screen's (the computer's: prev).
		function ratioPlaceholders($r, prev) {
			$r.find('.cmm-ratio-own__inputs').each(function () {
				var $n = $(this).find('input');
				$n.eq(0).attr('placeholder', prev[0]);
				$n.eq(1).attr('placeholder', prev[1]);
				if (Number($n.eq(0).val()) > 0 && Number($n.eq(1).val()) > 0) { prev = [$n.eq(0).val(), $n.eq(1).val()]; }
			});
		}
		// The pictures' aspect-ratio on each screen: empty numbers greyed, the larger screen's
		// (the computer: the layout's, 4 : 3; the name on the picture 4 : 5).
		$('.cmm-tile-ratio').each(function () {
			var $r = $(this), ratios = $r.data('ratios') || {};
			var $tile = $('[name="' + $r.data('tile') + '"]');
			function sync() {
				var prev = $r.data('presetRatio') || ratios[tileOf($r.data('tile'))] || [4, 3]; // The menu pictures: their preset's.
				ratioPlaceholders($r, prev);
			}
			$tile.on('change', sync);
			$r.on('input change', 'input', sync);
		});
		// Filters: an icon's own picture only for “Own picture”.
		$('.cmm-icon-mode').on('change', function () {
			$(this).closest('.cmm-iconrow').find('.cmm-iconrow__pic').prop('hidden', this.value !== 'own');
		});
		// The cards of the pictures or of the tabs, as the menus are shown.
		$('.cmm-menus-nav').on('change', function () {
			if (!this.checked) { return; }
			$('.cmm-menus-allimg').prop('hidden', this.value !== 'images');
			$('.cmm-menus-tabs').prop('hidden', this.value === 'images');
		});
		// On / off on each screen as one checkbox (device_check): its tick is the screen chosen's
		// (an empty tablet / phone: the larger screen's); a dot on a screen with its own.
		function checkVal($f, dev) {
			var prev = '1';
			DEVS.slice(0, DEVS.indexOf(dev) + 1).forEach(function (d) {
				var v = $f.find('.cmm-dev-input[data-dev="' + d + '"]').val();
				prev = v ? v : prev;
			});
			return prev;
		}
		// One value for every screen (data-one, no screen icons): always the computer's.
		function checkDev($f) { return $f.is('[data-one]') ? 'd' : curDev; }
		function syncChecks() {
			$('.cmm-resp--check').each(function () {
				var $f = $(this);
				$f.find('.cmm-resp__check').prop('checked', checkVal($f, checkDev($f)) !== '0');
				$f.find('.cmm-devices__btn').each(function () {
					var d = $(this).data('dev');
					$(this).toggleClass('has-value', d !== 'd' && $f.find('.cmm-dev-input[data-dev="' + d + '"]').val() !== '');
				});
			});
		}
		$('.cmm-resp__check').on('change', function () {
			var $f = $(this).closest('.cmm-resp--check');
			var v = this.checked ? '1' : '0';
			var dev = checkDev($f);
			// The same as the larger screen: back to “as the larger screen”.
			var same = dev !== 'd' && checkVal($f, DEVS[DEVS.indexOf(dev) - 1]) === v;
			$f.find('.cmm-dev-input[data-dev="' + dev + '"]').val(same ? '' : v).trigger('change');
			syncChecks();
		});
		$(document).on('click', '.cmm-devices__btn', function () { setTimeout(syncChecks, 0); });
		syncChecks();
		// Categories: the cards of their own tabs or pictures (the tile chosen).
		function syncCatView() {
			var v = $('.cmm-cat-view:checked').val();
			$('.cmm-cats-tabs').prop('hidden', v !== 'buttons');
			$('#cmm-cats-own').prop('hidden', v !== 'images');
		}
		$('.cmm-cat-view').on('change', syncCatView);
		// The dish window's photo: its proportions only while it is shown.
		function syncDmImg() {
			var $on = $('.cmm-dm-img-on').not('[hidden]').find('.cmm-dm-img');
			$('.cmm-dmc-photo-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-dm-img').on('change', syncDmImg);
		// The cart's photo of a dish (Look of the cart): so too.
		function syncCartImg() {
			var $on = $('.cmm-cart-img-on').not('[hidden]').find('.cmm-cart-img');
			$('.cmm-cart-photo-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-cart-img').on('change', syncCartImg);
		// The heading of a menu: its settings only while it is on for the screen chosen.
		function syncMt() {
			var $on = $('.cmm-mt-on').not('[hidden]').find('.cmm-mt-show');
			$('.cmm-mt-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-mt-show').on('change', syncMt);
		function syncMi() {
			var $on = $('.cmm-mi-on').not('[hidden]').find('.cmm-mi-show');
			$('.cmm-mi-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-mi-show').on('change', syncMi);
		// The menu (category) tabs' small picture: its settings while it is on the screen chosen, each in its card.
		function syncTp() {
			$('.cmm-tp-more').each(function () {
				$(this).prop('hidden', !$(this).closest('.cmm-card').find('.cmm-tp-on').not('[hidden]').find('.cmm-tp-show').prop('checked'));
			});
		}
		$('.cmm-tp-show').on('change', syncTp);
		// The photo of a category (and of a complex menu as a category): its settings while it is on the screen chosen.
		function syncCi() {
			$('.cmm-ci-card').each(function () {
				var $on = $(this).find('.cmm-ci-on').not('[hidden]').find('.cmm-ci-show');
				$(this).find('.cmm-ci-more').prop('hidden', !$on.prop('checked'));
			});
		}
		$('.cmm-ci-show').on('change', syncCi);
		// The name of a category (and of a complex menu as a category): its settings while it is on the screen chosen.
		function syncCt() {
			$('.cmm-ct-card').each(function () {
				var $on = $(this).find('.cmm-ct-on').not('[hidden]').find('.cmm-ct-show');
				$(this).find('.cmm-ct-more').prop('hidden', !$on.prop('checked'));
			});
		}
		$('.cmm-ct-show').on('change', syncCt);
		// The description of a category (and of a complex menu as a category): the same.
		function syncCd() {
			$('.cmm-cd-card').each(function () {
				var $on = $(this).find('.cmm-cd-on').not('[hidden]').find('.cmm-cd-show');
				$(this).find('.cmm-cd-more').prop('hidden', !$on.prop('checked'));
			});
		}
		$('.cmm-cd-show').on('change', syncCd);
		// The ornament over the name: its fields while it is on.
		$('.cmm-orn-on').on('change', function () {
			$(this).closest('.cmm-ct-orn').find('.cmm-orn__more').prop('hidden', !this.checked);
		});
		// The inner line of a category's block: its fields while it is on.
		$('.cmm-cbi-on').on('change', function () {
			$(this).closest('.cmm-cb-inner').find('.cmm-cbi__more').prop('hidden', !this.checked);
		});
		// Its kind: the fields of that kind only (the text before the number, the diamond, its own picture).
		$('.cmm-orn-kind').on('change', function () {
			var kind = this.value;
			$(this).closest('.cmm-ct-orn').find('.cmm-orn-for').each(function () {
				$(this).prop('hidden', String($(this).data('orn')).split(' ').indexOf(kind) < 0);
			});
		});
		// Aspect-ratio on each screen (the dish window, the menu and category photos): an empty tablet / phone shows the larger screen's.
		$('.cmm-resp').not('.cmm-tile-ratio').has('.cmm-ratio-own__inputs').each(function () {
			var $r = $(this);
			var $first = $r.find('.cmm-ratio-own__inputs').first().find('input');
			var def = [$first.eq(0).attr('placeholder'), $first.eq(1).attr('placeholder')];
			$r.on('input change', 'input', function () {
				// The dish cards' photos: the preset's (data-def, changed with it).
				var prev = $r.is('[data-def]') ? String($r.attr('data-def')).split(':') : def;
				ratioPlaceholders($r, prev);
			});
		});
		function syncMd() {
			var $on = $('.cmm-md-on').not('[hidden]').find('.cmm-md-show');
			$('.cmm-md-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-md-show').on('change', syncMd);
		// The “Cart” button in the dish window: its icon greyed while the button is off (its value kept).
		$(document).on('change', '.cmm-cartdm', function () {
			$('.cmm-dmc-sub').not('.cmm-cardcart-sub').toggleClass('is-off', !this.checked).find('input').attr('tabindex', this.checked ? null : '-1');
		});
		// The dish cards' Button tab: without “Add” the rest greyed; with the round “+” (of the view chosen) its text
		// button's − 1 +, “Cart” and width greyed; the “Cart” icon greyed while the button is off. Their values kept.
		function syncCardBtn() {
			var view = $('.cmm-dish-view:checked').val() || 'list';
			var off = function ($el, yes) { $el.toggleClass('is-off', yes).find('input').attr('tabindex', yes ? '-1' : null); };
			var plus = $('.cmm-plus-on[name="s[' + view + '_plus]"]').prop('checked');
			off($('.cmm-dcc-addmore'), !$('#cmm-show-add').prop('checked'));
			off($('.cmm-dcc-textadd'), !!plus);
			off($('.cmm-cardcart-sub'), !$('.cmm-cartcard').prop('checked'));
		}
		$(document).on('change', '#cmm-show-add, .cmm-plus-on, .cmm-cartcard, .cmm-dish-view', syncCardBtn);
		// The dots between the name and the price: their look only while they are on the screen chosen.
		function syncDmLd() {
			var $on = $('.cmm-dm-ld-on').not('[hidden]').find('.cmm-dm-ld');
			$('.cmm-dmc-ld-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-dm-ld').on('change', syncDmLd);
		// The same for the dish cards' dots (Content of the cards → Price).
		function syncCardLd() {
			var $on = $('.cmm-card-ld-on').not('[hidden]').find('.cmm-card-ld');
			$('.cmm-cardld-more').prop('hidden', !$on.prop('checked'));
		}
		$('.cmm-card-ld').on('change', syncCardLd);
		// Never switched (Default): they follow the list's preset (on in Restaurant menu only) and are not sent, so they
		// stay the preset's; the first switch by hand makes them the visitor's own.
		var ldAuto = $('.cmm-dmc-ldhead').is('[data-auto]');
		function ldNames(on) {
			$('.cmm-card-ld-on input').each(function () {
				var $i = $(this);
				if (on) { if ($i.data('n')) { $i.attr('name', $i.data('n')); } } else if ($i.attr('name')) { $i.data('n', $i.attr('name')).removeAttr('name'); }
			});
		}
		if (ldAuto) { ldNames(false); }
		$('.cmm-card-ld').on('change', function (e, auto) {
			if (auto || !ldAuto) { return; }
			ldAuto = false;
			ldNames(true);
		});
		$('.cmm-list-style').on('change', function () {
			if (ldAuto) { $('.cmm-card-ld').prop('checked', this.value === 'menu').trigger('change', [true]); }
		});
		$(document).on('click', '.cmm-devices__btn', function () { setTimeout(function () { syncDmImg(); syncCartImg(); syncDmLd(); syncCardLd();syncMt(); syncMd(); syncMi(); syncTp(); syncCi(); syncCt(); syncCd(); }, 0); });
		// The space at the top (and its screen icons): greyed while the buttons do not stay at the top.
		function syncStick(sw) {
			$(sw).closest('.cmm-card').find('.cmm-stick-dep').toggleClass('is-off', !sw.checked).find('input, select, button').attr('tabindex', sw.checked ? null : '-1');
		}
		$('#cmm-cat-sticky, #cmm-menu-sticky').on('change', function () { syncStick(this); }).each(function () { syncStick(this); });
		// Dish window → Behaviour: the window's settings under it only while a click opens the window.
		function syncDm(sw) { $(sw).closest('.cmm-dmset').nextAll('.cmm-card').prop('hidden', !sw.checked); }
		$('#cmm-dm-on').on('change', function () { syncDm(this); }).each(function () { syncDm(this); });

		// Menu → Presets → Photo at the side: its tile turned with Left / Right.
		$('[name="s[menu_side]"], [name="s[cat_side]"]').on('change', function () {
			var card = this.name === 's[cat_side]' ? '.cmm-catpreset' : '.cmm-menupreset';
			$(card + ' .cmm-menudemo--side, ' + card + ' .cmm-menudemo--top').toggleClass('cmm-menudemo--right', this.value === 'right');
		});
		// Style of the menu choice tabs → Icon: the window of the Font Awesome Free icons (loaded when first opened),
		// a search and solid / regular; a click chooses it (s[tabicon] = 's:name'), Remove: none.
		$('.cmm-iconpick').each(function () {
			var $f = $(this), $val = $f.find('.cmm-iconpick__value'), icons = null, dlg = null;
			var L = { search: $f.data('search'), solid: $f.data('solid'), regular: $f.data('regular'), close: $f.data('close'), none: $f.data('none') };
			function svgOf(one) {
				return '<svg viewBox="0 0 ' + one[0] + ' ' + one[1] + '" aria-hidden="true"><path d="' + one[2] + '"/></svg>';
			}
			function choose(key, one) {
				$val.val(key).trigger('change');
				$f.find('.cmm-iconpick__now').html(one ? svgOf(one) : '');
				$f.find('.cmm-iconpick__remove').prop('hidden', !key);
			}
			function draw() {
				var q = String($(dlg).find('input[type="search"]').val() || '').toLowerCase().trim(), st = $(dlg).find('select').val(), out = [], now = $val.val();
				(icons || []).forEach(function (ic) {
					if (!ic[st]) { return; }
					if (q && (ic.n + ' ' + ic.l + ' ' + (ic.t || '')).toLowerCase().indexOf(q) === -1) { return; }
					var key = st + ':' + ic.n;
					out.push('<button type="button" data-key="' + key + '" title="' + ic.l.replace(/"/g, '&quot;') + '"' + (key === now ? ' class="is-on"' : '') + '>' + svgOf(ic[st]) + '<span>' + ic.n + '</span></button>');
				});
				$(dlg).find('.cmm-icondlg__grid').html(out.length ? out.join('') : '<p class="cmm-icondlg__empty">' + (L.none || 'No icons found.') + '</p>');
			}
			function open() {
				if (!dlg) {
					dlg = $('<dialog class="cmm-icondlg"><div class="cmm-icondlg__head"><input type="search" placeholder="' + (L.search || 'Search icons') + '"><select><option value="s">' + (L.solid || 'Solid') + '</option><option value="r">' + (L.regular || 'Regular') + '</option></select><button type="button" class="button cmm-icondlg__close">' + (L.close || 'Close') + '</button></div><div class="cmm-icondlg__grid"></div></dialog>').appendTo(document.body)[0];
					$(dlg).on('input change', 'input, select', draw);
					$(dlg).on('click', '.cmm-icondlg__close', function () { dlg.close(); });
					$(dlg).on('click', '.cmm-icondlg__grid button', function () {
						var key = $(this).data('key'), parts = String(key).split(':'), one = null;
						(icons || []).some(function (ic) { if (ic.n === parts[1]) { one = ic[parts[0]]; return true; } return false; });
						choose(key, one);
						dlg.close();
					});
				}
				var now = String($val.val() || '');
				$(dlg).find('select').val(now.indexOf('r:') === 0 ? 'r' : 's');
				dlg.showModal();
				if (icons) { draw(); return; }
				$(dlg).find('.cmm-icondlg__grid').html('<p class="cmm-icondlg__empty">…</p>');
				$.getJSON($f.data('src')).done(function (data) { icons = data.icons || []; draw(); });
			}
			$f.on('click', '.cmm-iconpick__now, .cmm-iconpick__choose', open);
			$f.on('click', '.cmm-iconpick__remove', function () { choose('', null); });
		});
		// Style of the menu choice tabs → Image: the fields of the kind chosen (the menu picture or the icon).
		$('.cmm-tabimg-kind').on('change', function () {
			var k = this.value;
			$(this).closest('.cmm-tp-more').find('.cmm-tabimg-for').each(function () { this.hidden = $(this).data('kind') !== k; });
		});
		// “Goes to a page”: the choice of the page.
		$('.cmm-cart-click').on('change', function () {
			$('.cmm-cart-pagefield').prop('hidden', this.value !== 'page');
		});

		// Look of the cart: a line on, its fields shown (Window: the line between the dishes, its style sent – off: “none”, the hidden field; Total and bottom: the line over the total).
		$(document).on('change', '.cmm-cartv-line-on', function () {
			$(this).closest('.cmm-cartv-line').find('.cmm-cartv-line__more').prop('hidden', !this.checked).find('select[name="s[cartv_line_style]"]').prop('disabled', !this.checked);
		});

		// Settings → Texts: find a text (its label, the standard text or your own).
		$('.cmm-texts__find').on('input', function () {
			var q = $.trim(this.value).toLowerCase();
			var any = false;
			$('.cmm-texts__group').each(function () {
				var shown = 0;
				$(this).find('.cmm-texts__row').each(function () {
					var $f = $(this).find('input, textarea');
					var hay = ($(this).find('label').text() + ' ' + $f.attr('placeholder') + ' ' + $f.val()).toLowerCase();
					var on = !q || hay.indexOf(q) !== -1;
					$(this).prop('hidden', !on);
					if (on) { shown++; }
				});
				$(this).prop('hidden', !shown);
				any = any || shown > 0;
			});
			$('.cmm-texts__none').prop('hidden', any);
		});


		var $box = $('.cmm-cartset');
		if (!$box.length) { return; }
		// What the icon shows on the screen chosen (Presets): an empty tablet / phone takes the larger screen's.
		function viewOn() {
			var v = '';
			DEVS.slice(0, DEVS.indexOf(curDev) + 1).forEach(function (dev) {
				v = $('input[name="s[cart_icon_view][' + dev + ']"]:checked').val() || v;
			});
			return v || 'icon';
		}
		// Style → the Icon tab: only with a preset showing the icon; open when it goes, the next tab (Text) instead.
		function syncIconTab() {
			var text = viewOn() === 'text', $tab = $('#cmm-cis-icon-tab');
			$tab.prop({ hidden: text, disabled: text });
			if (text && $tab.attr('aria-selected') === 'true') { $('#cmm-cis-text-tab').trigger('click'); }
		}
		// Presets of the icon (what it shows, each screen): a tablet / phone without its own, the larger screen's tile outlined.
		function syncIconView() {
			var prev = 'icon';
			DEVS.forEach(function (dev) {
				var own = $('input[name="s[cart_icon_view][' + dev + ']"]:checked').val() || '';
				var v = own || prev;
				$('.cmm-iconviews[data-dev="' + dev + '"] .cmm-tilepick__item').each(function () {
					$(this).toggleClass('is-inherited', !own && $(this).find('input').val() === v);
				});
				prev = v;
			});
		}
		$(document).on('change', '.cmm-icon-view', function () { syncIconView(); syncIconTab(); });
		$(document).on('click', '.cmm-devices__btn', function () { setTimeout(syncIconTab, 0); });
		syncIconView();
		syncIconTab();
	});

	// Settings → General → Dish fields / Menu fields: a field not shown is greyed out (its “Required” waits, kept).
	$(document).on('change', '.cmm-fields [data-fld-show]', function () {
		$(this).closest('tr').toggleClass('is-off', !this.checked);
	});
})(jQuery);
