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
