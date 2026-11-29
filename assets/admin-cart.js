/**
 * WP Catalog Commerce – Settings → Ordering on the website: the tabs
 * “Cart” and “Icon”, and the cart icon.
 * Own picture from the media library (or back to the standard icon), and a
 * preview that follows the size and “Next to the icon”.
 */
(function ($) {
	'use strict';

	var T = window.CMM_CARTSET || {};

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
			var i = $tabs.index(this);
			var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: $tabs.length - 1 }[e.key];
			if (to === undefined) { return; }
			e.preventDefault();
			show($tabs.eq((to + $tabs.length) % $tabs.length).data('sub'), true);
		});
		var saved = null;
		try { saved = window.sessionStorage.getItem(key); } catch (e) {}
		if (saved && $tabs.filter('[data-sub="' + saved + '"]').length) { show(saved, false); }
	}

	$(function () {
		$('.cmm-subtabs[data-remember]').each(function () { subtabs($(this)); });

		// Settings → Appearance: a picture field (the picture of “All”).
		$('.cmm-imgpick').each(function () {
			var $p = $(this);
			var frame = null;
			function set(id, url) {
				$p.find('.cmm-imgpick__id').val(id || 0);
				$p.find('.cmm-imgpick__preview img').attr('src', url || '').prop('hidden', !url);
				$p.find('.cmm-imgpick__remove').prop('hidden', !url);
			}
			$p.on('click', '.cmm-imgpick__choose', function () {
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
			$p.on('click', '.cmm-imgpick__remove', function () { set(0, ''); });
		});
		// Own ratio of the menu pictures: width and height only for “Own”.
		$('#cmm-menus-ratio').on('change', function () {
			$('.cmm-ratio-own').prop('hidden', this.value !== 'custom');
		});
		// The picture of “All” only when the menus are pictures.
		$('#cmm-menus-nav').on('change', function () {
			$('.cmm-menus-allimg').prop('hidden', this.value !== 'images');
		});

		// “Goes to a page”: the choice of the page.
		$('#cmm-cart-click').on('change', function () {
			$('.cmm-cart-pagefield').prop('hidden', this.value !== 'page');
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
		var $id = $box.find('.cmm-cartset__id');
		var $img = $box.find('.cmm-cartset__img');
		var $std = $box.find('.cmm-cartset__std');
		var $reset = $box.find('.cmm-cartset__reset');
		var $preview = $box.find('.cmm-cartset__preview');
		var frame = null;

		function setPicture(id, url) {
			$id.val(id || 0);
			$img.attr('src', url || '').prop('hidden', !url);
			$std.prop('hidden', !!url);
			$reset.prop('hidden', !url);
		}

		$box.on('click', '.cmm-cartset__choose', function () {
			if (!window.wp || !window.wp.media) { return; }
			if (!frame) {
				frame = window.wp.media({
					title: T.title,
					button: { text: T.button },
					multiple: false,
					library: { type: 'image' }
				});
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					var s = a.sizes || {};
					setPicture(a.id, (s.medium || s.full || a).url);
				});
			}
			frame.open();
		});

		$box.on('click', '.cmm-cartset__reset', function () { setPicture(0, ''); });

		function preview() {
			var size = Math.max(14, Math.min(64, parseInt($('#cmm-cart-icon-size').val(), 10) || 22));
			var show = $('#cmm-cart-icon-show').val();
			var view = $('#cmm-cart-icon-view').val();
			var $text = $('#cmm-cart-icon-text');
			var count = show === 'count' || show === 'both';
			$preview.find('.cmm-cartset__pic').prop('hidden', view === 'text');
			$preview.find('.cmm-cartset__text').prop('hidden', view === 'icon').text($.trim($text.val()) || $text.data('default'));
			$box.find('.cmm-cartset__textfield').prop('hidden', view === 'icon');
			$box.find('.cmm-cartset__sizefield, .cmm-cartset__actions').prop('hidden', view === 'text');
			$preview.css('--cmm-icon', size + 'px');
			$preview.find('svg').attr({ width: size, height: size });
			// The number: on the picture, or after the text when there is no picture.
			$preview.find('.cmm-cartset__pic .cmm-cartset__badge').prop('hidden', !count);
			$preview.find('.cmm-cartset__badge--text').prop('hidden', !count || view !== 'text');
			$preview.find('.cmm-cartset__total').prop('hidden', show !== 'total' && show !== 'both');
		}
		$box.on('input change', '#cmm-cart-icon-size, #cmm-cart-icon-show, #cmm-cart-icon-view, #cmm-cart-icon-text', preview);
		preview();
	});
})(jQuery);
