/**
 * Restaurant Menu Manager – colour fields, the same picker as WP Swiper:
 * a swatch that opens Pickr (colour, hue, the palette: the theme's colours,
 * black, white and greys; HEX / RGB / HSL; Cancel: back to the colour it had
 * when opened; Default; the eyedropper where the browser has one).
 * The chosen colour goes into the field's hidden input as "#rrggbb".
 */
(function ($) {
	'use strict';

	var C = window.CMM_COLORS || {};
	var I = C.i18n || {};
	var PICK = '.cmm-color-pick';
	var EYEDROPPER = '<svg viewBox="314 314 380 380" aria-hidden="true" focusable="false" fill="currentColor">' +
		'<rect x="480.78" y="406.64" width="177.31" height="63.87" rx="31.93" ry="31.93" transform="translate(476.9 -274.19) rotate(45)"/>' +
		'<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-miterlimit="10" stroke-width="20" d="M621.5,373.23c7.35-7.35,19.25-7.35,26.6,0"/>' +
		'<path d="M653.93,354.08c13.82,13.82,13.82,36.32,0,50.15l-194.31,194.31c-8.98,8.98-22.19,12.47-34.48,9.11l-11.21-3.06-57.7,57.7c-2.72,2.72-7.13,2.72-9.84,0-3.08-3.08-3.08-8.1,0-11.17l57.04-57.04-3.06-11.21c-3.37-12.29.13-25.5,9.11-34.48l194.31-194.31c13.82-13.82,36.32-13.82,50.15,0M668.07,339.94h0c-21.66-21.66-56.77-21.66-78.43,0l-194.31,194.31c-14.6,14.6-19.35,35.31-14.26,53.9l-48.82,48.82c-10.9,10.9-10.9,28.56,0,39.46h0c10.53,10.53,27.6,10.53,38.13,0l49.48-49.48c18.59,5.08,39.3.34,53.9-14.26l194.31-194.31c21.66-21.66,21.66-56.77,0-78.43h0Z"/>' +
		'</svg>';
	var swatches = (C.palette || []).map(function (p) { return p.color; });
	var names = (C.palette || []).map(function (p) { return p.name; });

	function parseHex(value) {
		value = String(value || '').trim().toLowerCase();
		if (/^#[0-9a-f]{3}$/.test(value)) {
			value = '#' + value[1] + value[1] + value[2] + value[2] + value[3] + value[3];
		}
		return /^#[0-9a-f]{6}$/.test(value) ? value : '';
	}

	// "#rrggbb" or "rgba(r,g,b,a)" → { hex, a } (a: 0…1); '' when it is neither.
	function parseColor(value) {
		var hex = parseHex(value);
		if (hex) { return { hex: hex, a: 1 }; }
		var m = /^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+)\s*)?\)$/i.exec(String(value || '').trim());
		if (!m) { return null; }
		return {
			hex: '#' + [m[1], m[2], m[3]].map(function (c) { return ('0' + Math.min(255, Number(c)).toString(16)).slice(-2); }).join(''),
			a: m[4] === undefined ? 1 : Math.max(0, Math.min(1, Number(m[4])))
		};
	}
	// What the field keeps: "#rrggbb" when opaque, else "rgba(r,g,b,a)".
	function colorValue(hex, a) {
		a = Math.round(a * 100) / 100;
		if (a >= 1) { return hex; }
		return 'rgba(' + parseInt(hex.substr(1, 2), 16) + ',' + parseInt(hex.substr(3, 2), 16) + ',' + parseInt(hex.substr(5, 2), 16) + ',' + a + ')';
	}

	// The swatch shows the colour with its opacity (over a checkerboard, CSS),
	// the code by it the colour and, when see-through, its %.
	function setColor($pick, hex, a) {
		if (a === undefined) { a = $pick.data('alpha') === undefined ? 1 : $pick.data('alpha'); }
		$pick.data('hex', hex).data('alpha', a);
		var value = colorValue(hex, a);
		$pick.find('.cmm-color-pick__chip').css('background-color', value);
		$pick.find('.cmm-color-pick__code').text(a < 1 ? hex + ' · ' + Math.round(a * 100) + '%' : hex);
		var $input = $pick.find('.cmm-color-pick__value');
		if ($input.val() !== value) {
			$input.val(value).trigger('change');
		}
	}

	// Into Pickr without counting it as a new colour.
	function pickrShow($pick) {
		var pickr = $pick.data('pickr');
		if (!pickr || !$pick.data('pickrReady')) { return; }
		var shown = pickr.getColorRepresentation() || 'HEXA';
		var a = $pick.data('alpha') === undefined ? 1 : $pick.data('alpha');
		$pick.data('pickrSync', true);
		pickr.setColor($pick.data('hex') + ('0' + Math.round(a * 255).toString(16)).slice(-2), true); // #rrggbbaa
		pickr.setColorRepresentation(shown);
		$pick.data('pickrSync', false);
		pickr.applyColor(true); // What Cancel goes back to.
	}

	function fromPickr($pick, color) {
		if (!color || $pick.data('pickrSync')) { return; }
		var rgba = color.toRGBA();
		var hex = '#' + [0, 1, 2].map(function (i) {
			return ('0' + Math.max(0, Math.min(255, Math.round(rgba[i]))).toString(16)).slice(-2);
		}).join('');
		var a = rgba[3] === undefined ? 1 : Math.round(rgba[3] * 100) / 100;
		if (hex !== $pick.data('hex') || a !== $pick.data('alpha')) { setColor($pick, hex, a); }
	}

	function makePickr($pick) {
		var button = $pick.find('.cmm-color-pick__swatch')[0];
		var pickr = window.Pickr.create({
			el: button,
			useAsButton: true,
			theme: 'classic',
			appClass: 'cmm-pcr',
			position: 'bottom-start',
			default: $pick.data('hex'),
			defaultRepresentation: 'HEXA',
			lockOpacity: false,
			swatches: swatches,
			i18n: $.extend({}, I, { 'btn:toggle': button.getAttribute('aria-label') }),
			components: {
				preview: false,
				opacity: true, // The opacity slider (as WP Swiper).
				hue: true,
				interaction: { hex: true, rgba: true, hsla: true, input: true, cancel: true }
			}
		});
		$pick.data('pickr', pickr);

		pickr.on('init', function (instance) {
			var $app = $(instance.getRoot().app);
			$app.find('.pcr-swatches > button').each(function (i) {
				if (names[i]) {
					this.setAttribute('title', names[i]);
					this.setAttribute('aria-label', names[i]);
				}
			});
			// Default: back to the plugin's own colour for this field.
			$('<input type="button" class="pcr-clear cmm-pcr__default">')
				.val(I['default'] || 'Default')
				.attr('aria-label', I.defaultLabel || '')
				.appendTo($app.find('.pcr-interaction'))
				.on('click', function () {
					var d = parseColor($pick.attr('data-default')) || { hex: '#000000', a: 1 };
					setColor($pick, d.hex, d.a);
					// A field that may stay empty (“as normal”, “as the layout”): Default empties it.
					if ($pick.attr('data-empty') === '1') {
						$pick.find('.cmm-color-pick__value').val('').trigger('change');
					}
					pickrShow($pick);
				});
			// Eyedropper (Chrome, Edge, Opera): a colour from anywhere on the screen.
			if (window.EyeDropper) {
				var label = I.eyedropper || 'Pick a colour from the screen';
				var $drop = $('<button type="button" class="cmm-pcr__dropper"></button>')
					.attr({ title: label, 'aria-label': label })
					.html(EYEDROPPER)
					.on('click', function () {
						new window.EyeDropper().open().then(function (picked) {
							var value = String(picked && picked.sRGBHex || '');
							var m = /^rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec(value);
							var hex = m ? '#' + [m[1], m[2], m[3]].map(function (c) {
								return ('0' + Math.min(255, Number(c)).toString(16)).slice(-2);
							}).join('') : parseHex(value);
							if (hex) {
								setColor($pick, hex);
								pickrShow($pick);
							}
						}).catch(function () { /* Escape: no change. */ });
					});
				$app.find('.pcr-result').after($drop, '<span class="cmm-pcr__break"></span>');
			}
			$pick.data('pickrReady', true);
			instance.show();
		});
		pickr.on('show', function () {
			pickrShow($pick);
			button.setAttribute('aria-expanded', 'true');
		});
		pickr.on('hide', function () { button.setAttribute('aria-expanded', 'false'); });
		pickr.on('change', function (color) { fromPickr($pick, color); });
		pickr.on('cancel', function (instance) {
			fromPickr($pick, instance.getColor());
			instance.hide();
		});
	}

	// Pickr is made on the first click; after that it opens/closes itself.
	$(document).on('click', '.cmm-color-pick__swatch', function () {
		var $pick = $(this).closest(PICK);
		if (!$pick.data('pickr') && window.Pickr) { makePickr($pick); }
	});

	// Fields show their saved colour.
	$(PICK).each(function () {
		var $pick = $(this);
		var c = parseColor($pick.find('.cmm-color-pick__value').val()) || parseColor($pick.attr('data-default')) || { hex: '#000000', a: 1 };
		$pick.find('.cmm-color-pick__swatch').attr('aria-expanded', 'false');
		$pick.data('hex', c.hex).data('alpha', c.a);
		$pick.find('.cmm-color-pick__chip').css('background-color', colorValue(c.hex, c.a));
		$pick.find('.cmm-color-pick__code').text(c.a < 1 ? c.hex + ' · ' + Math.round(c.a * 100) + '%' : c.hex);
	});
})(jQuery);

/**
 * Settings → Appearance → Fonts.
 * - “Own…” shows its field.
 * - “Choose from Google Fonts…” opens a search in the whole catalogue
 *   (assets/google-fonts.json: [family, category, weights, cyrillic], most used
 *   first) by name; each name in its own font, loaded only
 *   for the names on the screen and only their letters (Google's "text=").
 *   The chosen font becomes the list's Google option "g:{family}".
 * - The sample under the fonts shows the main / headings font and the base size.
 */
(function ($) {
	'use strict';

	var STEP = 60;
	var loaded = {};
	var catalog = null;
	var generic = { r: 'serif', h: 'cursive', m: 'monospace' };

	function loadCss(href) {
		if (!loaded[href]) {
			loaded[href] = true;
			$('<link rel="stylesheet">').attr('href', href).appendTo('head');
		}
	}

	// The same as cmm_google_family_param(): only weights the font has.
	function familyParam(f) {
		var p = f[0].replace(/[^A-Za-z0-9 -]/g, '').replace(/ /g, '+');
		if (/^\d+\.\.\d+$/.test(f[2])) {
			return p + ':wght@' + f[2];
		}
		if (/^\d+(,\d+)+$/.test(f[2]) || (/^\d+$/.test(f[2]) && '400' !== f[2])) {
			return p + ':wght@' + f[2].replace(/,/g, ';'); // Several, or one other than 400.
		}
		return p;
	}

	// For a name in the list: one weight (400 if it has it) and only the name's letters.
	function sampleHref(f) {
		var w = f[2];
		var range = /\.\./.test(w) ? w.split('..') : null;
		var has400 = range ? (+range[0] <= 400 && +range[1] >= 400) : (',' + w + ',').indexOf(',400,') > -1;
		var p = f[0].replace(/ /g, '+') + (has400 ? '' : ':wght@' + (range ? range[0] : w.split(',')[0]));
		return 'https://fonts.googleapis.com/css2?family=' + p + '&text=' + encodeURIComponent(f[0]) + '&display=swap';
	}

	function stackOf(f) {
		return '"' + f[0] + '", ' + (generic[f[1]] || 'sans-serif');
	}

	function getCatalog(url) {
		if (!catalog) {
			catalog = $.getJSON(url);
		}
		return catalog;
	}

	var observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (e) {
			if (e.isIntersecting) {
				var el = e.target;
				observer.unobserve(el);
				loadCss(el.getAttribute('data-sample'));
				el.style.fontFamily = el.getAttribute('data-stack');
			}
		});
	}, { rootMargin: '100px' }) : null;

	function render($panel, more) {
		var list = $panel.data('fonts') || [];
		var q = $.trim($panel.find('.cmm-gfonts__q').val()).toLowerCase();
		var found = list.filter(function (f) {
			return !q || f[0].toLowerCase().indexOf(q) > -1;
		});
		var $box = $panel.find('.cmm-gfonts__list');
		var from = more ? $box.children().length : 0;
		if (!more) {
			$box.empty().scrollTop(0);
		}
		found.slice(from, from + STEP).forEach(function (f) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'cmm-gfonts__item';
			btn.textContent = f[0];
			btn.setAttribute('data-family', f[0]);
			btn.setAttribute('data-sample', sampleHref(f));
			btn.setAttribute('data-stack', stackOf(f));
			$box[0].appendChild(btn);
			if (observer) {
				observer.observe(btn);
			}
		});
		$panel.data('found', found);
		var $count = $panel.find('.cmm-gfonts__count');
		$count.text(String($count.data('text') || '%d').replace('%d', found.length));
	}

	function preview() {
		var $card = $('.cmm-typo');
		if (!$card.length) {
			return;
		}
		function stack(id) {
			var $pick = $card.find(id).closest('.cmm-fontpick');
			var $sel = $pick.find('.cmm-fontpick__list');
			if ('__own' === $sel.val()) {
				return $.trim($pick.find('.cmm-fontpick__own').val()) || '';
			}
			var $opt = $sel.find('option:selected');
			if ($opt.attr('data-gparam')) {
				loadCss('https://fonts.googleapis.com/css2?family=' + $opt.attr('data-gparam') + '&display=swap');
			}
			return $opt.attr('data-stack') || '';
		}
		var main = stack('#cmm-font-family');
		var head = stack('#cmm-heading-font');
		var size = parseInt($card.find('#cmm-font-size-d').val(), 10) || 16; // The computer's size.
		$card.find('.cmm-typo__pv-text').css({ fontFamily: main || 'inherit', fontSize: size + 'px' });
		$card.find('.cmm-typo__pv-head').css({ fontFamily: head || main || 'inherit', fontSize: Math.round(size * 1.5) + 'px' });
	}

	// The list remembers its value, so “Choose from Google Fonts…” can go back to it.
	$(function () {
		$('.cmm-fontpick__list').each(function () {
			$(this).data('prev', this.value);
		});
		preview();
	});

	$(document).on('change', '.cmm-fontpick__list', function () {
		var $sel = $(this);
		var $pick = $sel.closest('.cmm-fontpick');
		var $panel = $pick.find('.cmm-gfonts');
		if ('__google' === this.value) {
			$sel.val($sel.data('prev'));
			$panel.prop('hidden', false);
			$panel.find('.cmm-gfonts__q').trigger('focus');
			if (!$panel.data('fonts')) {
				getCatalog($sel.closest('.cmm-typo').data('gfonts')).done(function (list) {
					$panel.data('fonts', list);
					render($panel, false);
				});
			}
			return;
		}
		$sel.data('prev', this.value);
		$pick.find('.cmm-fontpick__own').prop('hidden', '__own' !== this.value);
		$panel.prop('hidden', true);
		preview();
	});

	$(document).on('input', '.cmm-gfonts__q', function () {
		render($(this).closest('.cmm-gfonts'), false);
	});

	$(document).on('keydown', '.cmm-gfonts__q', function (e) {
		if ('Enter' === e.key) {
			e.preventDefault(); // Not the settings form.
			$(this).closest('.cmm-gfonts').find('.cmm-gfonts__item').first().trigger('focus');
		}
	});

	$(document).on('keydown', '.cmm-gfonts', function (e) {
		if ('Escape' === e.key) {
			$(this).prop('hidden', true).closest('.cmm-fontpick').find('.cmm-fontpick__list').trigger('focus');
		}
	});

	$(document).on('click', '.cmm-gfonts__close', function () {
		$(this).closest('.cmm-gfonts').prop('hidden', true);
	});

	// More names when the list is scrolled near its end.
	document.addEventListener('scroll', function (e) {
		var box = e.target;
		if (box.classList && box.classList.contains('cmm-gfonts__list') && box.scrollTop + box.clientHeight > box.scrollHeight - 200) {
			var $panel = $(box).closest('.cmm-gfonts');
			if ($(box).children().length < ($panel.data('found') || []).length) {
				render($panel, true);
			}
		}
	}, true);

	$(document).on('click', '.cmm-gfonts__item', function () {
		var family = this.getAttribute('data-family');
		var $pick = $(this).closest('.cmm-fontpick');
		var $sel = $pick.find('.cmm-fontpick__list');
		var f = ($pick.find('.cmm-gfonts').data('fonts') || []).filter(function (x) { return x[0] === family; })[0];
		if (!f) {
			return;
		}
		var $group = $sel.find('.cmm-fontpick__gchosen');
		$group.find('option').not('[value="__google"]').remove();
		$('<option>').val('g:' + f[0]).text(f[0]).attr({ 'data-stack': stackOf(f), 'data-gparam': familyParam(f) }).prependTo($group);
		$sel.val('g:' + f[0]).data('prev', 'g:' + f[0]);
		$pick.find('.cmm-fontpick__own').prop('hidden', true);
		$pick.find('.cmm-gfonts').prop('hidden', true);
		$sel.trigger('focus');
		preview();
	});

	$(document).on('input change', '.cmm-fontpick__own, #cmm-font-size-d', preview);
})(jQuery);
