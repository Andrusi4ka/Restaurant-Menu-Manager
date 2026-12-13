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

