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

