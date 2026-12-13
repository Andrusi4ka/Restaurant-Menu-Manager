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
		var $img = $box.find('.cmm-cartset__img');
		var $std = $box.find('.cmm-cartset__std');
		var $preview = $box.find('.cmm-cartset__preview');

		// Own picture chosen or removed (the tile above): the preview follows.
		$box.on('cmm:picked', '.cmm-tilepicker', function (e, id, url) {
			$img.attr('src', url || '').prop('hidden', !url);
			$std.prop('hidden', !!url);
		});

		// The value on the screen shown (the icons by the labels): an empty tablet / phone takes the larger screen's.
		function onDev(key) {
			var v = '';
			DEVS.slice(0, DEVS.indexOf(curDev) + 1).forEach(function (dev) {
				var x = $('#cmm-cart-icon-' + key + '-' + dev).val();
				v = x ? x : v;
			});
			return v;
		}
		function preview() {
			var size = Math.max(14, Math.min(64, parseInt(onDev('size'), 10) || 22));
			var show = onDev('show') || 'count';
			var view = onDev('view') || 'icon';
			var $text = $('#cmm-cart-icon-text');
			var count = show === 'count' || show === 'both';
			$preview.find('.cmm-cartset__pic').prop('hidden', view === 'text');
			$preview.find('.cmm-cartset__text').prop('hidden', view === 'icon').text($.trim($text.val()) || $text.data('default'));
			$box.find('.cmm-cartset__actions').prop('hidden', view === 'text');
			$preview.css('--cmm-icon', size + 'px');
			$preview.find('svg').attr({ width: size, height: size });
			// The number: on the picture, or after the text when there is no picture.
			$preview.find('.cmm-cartset__pic .cmm-cartset__badge').prop('hidden', !count);
			$preview.find('.cmm-cartset__badge--text').prop('hidden', !count || view !== 'text');
			$preview.find('.cmm-cartset__total').prop('hidden', show !== 'total' && show !== 'both');
		}
		$box.on('input change', '[id^="cmm-cart-icon-"], #cmm-cart-icon-text', preview);
		$(document).on('click', '.cmm-devices__btn', function () { setTimeout(preview, 0); });
		preview();
	});

	// Settings → General → Dish fields / Menu fields: a field not shown is greyed out (its “Required” waits, kept).
	$(document).on('change', '.cmm-fields [data-fld-show]', function () {
		$(this).closest('tr').toggleClass('is-off', !this.checked);
	});
})(jQuery);
