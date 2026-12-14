	/* ------------------------------------------------------------------ media */

	function chooseImage(cb) {
		var frame = window.wp.media({ title: T.chooseImage, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			cb(frame.state().get('selection').first().toJSON());
		});
		frame.open();
	}

	/**
	 * Image tile (category window): an empty square with a camera and “+”;
	 * with a photo the photo fills it (“Change” on hover) and × removes it.
	 * The whole square is one button that opens the media library.
	 */
	function imageFieldHtml(imageId, url) {
		return '<div class="cmm-image-field cmm-tile' + (url ? ' has-image' : '') + '">' +
			'<button type="button" class="cmm-tile__btn" data-img="choose" aria-label="' + esc(url ? T.changeImage : T.addPhoto) + '">' +
				'<span class="cmm-image-preview">' + (url ? '<img src="' + esc(url) + '" alt="">' : '') + '</span>' +
				'<span class="cmm-tile__empty" aria-hidden="true">' +
					'<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>' +
					'<span class="cmm-tile__label">' + esc(T.addPhoto) + '</span>' +
				'</span>' +
				'<span class="cmm-tile__change" aria-hidden="true">' + esc(T.changeImage) + '</span>' +
			'</button>' +
			'<button type="button" class="cmm-tile__remove" data-img="remove" aria-label="' + esc(T.removeImage) + '" title="' + esc(T.removeImage) + '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' +
			'<input type="hidden" name="image_id" value="' + (Number(imageId) || 0) + '">' +
			'</div>';
	}
	/**
	 * A picture with its focus point (category and menu window): under the tile
	 * the whole picture, where a click or a drag sets the point that stays in
	 * view; the frame is the part seen on the website on a computer.
	 * x: the category or menu; ratio: [ width, height ] of its picture.
	 */
	function focusImageHtml(x, ratio) {
		return '<div class="cmm-focusfield">' + imageFieldHtml(x.image_id || 0, x.image_url || '') +
			'<div class="cmm-focus" data-ratio="' + esc((ratio || [16, 9]).join('/')) + '"' + (x.image_full ? '' : ' hidden') + '>' +
				'<span class="cmm-focus__label">' + esc(T.focus) + '</span>' +
				'<div class="cmm-focus__pic" tabindex="0" role="application" aria-label="' + esc(T.focusKeys) + '">' +
					'<img src="' + esc(x.image_full || '') + '" alt="" draggable="false"><span class="cmm-focus__frame" aria-hidden="true"></span><span class="cmm-focus__dot" aria-hidden="true"></span></div>' +
				'<p class="cmm-hint">' + esc(T.focusHint) + '</p>' +
				'<button type="button" class="cmm-btn" data-focus-reset>' + esc(T.focusReset) + '</button>' +
				'<input type="hidden" name="image_focus" value="' + esc(x.focus || '') + '">' +
			'</div></div>';
	}
	/** The focus point as saved: “30 40”, '' = the centre. */
	function focusValue($form) {
		return String($form.find('[name="image_focus"]').val() || '');
	}
	function bindFocus($body) {
		$body.find('.cmm-focus').each(function () {
			var $f = $(this), $pic = $f.find('.cmm-focus__pic'), $in = $f.find('input'), img = $f.find('img')[0];
			var ratio = $f.attr('data-ratio').split('/');
			var get = function () {
				var p = String($in.val() || '50 50').split(' ');
				return [Number(p[0]), Number(p[1])];
			};
			// As cmm_focus_position(): the point in the middle of the frame, as near as the edge allows.
			var edge = function (point, part) { return Math.max(0, Math.min(100 - part, point - part / 2)); };
			var draw = function () {
				var p = get();
				$f.find('.cmm-focus__dot').css({ left: p[0] + '%', top: p[1] + '%' });
				if (!img.naturalWidth) { return; }
				var part = (ratio[0] / ratio[1]) / (img.naturalWidth / img.naturalHeight);
				var w = Math.min(1, part) * 100, h = Math.min(1, 1 / part) * 100;
				$f.find('.cmm-focus__frame').css({ width: w + '%', height: h + '%', left: edge(p[0], w) + '%', top: edge(p[1], h) + '%' });
				$f.find('[data-focus-reset]').prop('disabled', !$in.val());
			};
			var put = function (x, y) {
				var c = function (n) { return Math.max(0, Math.min(100, Math.round(n))); };
				var v = c(x) + ' ' + c(y);
				$in.val(v === '50 50' ? '' : v).trigger('change');
				draw();
			};
			var at = function (e) {
				var r = $pic[0].getBoundingClientRect();
				put((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100);
			};
			var drag = false;
			$pic[0].addEventListener('pointerdown', function (e) {
				if (e.button) { return; }
				drag = true;
				if ($pic[0].setPointerCapture) { try { $pic[0].setPointerCapture(e.pointerId); } catch (err) { /* The pointer is gone. */ } }
				at(e);
			});
			$pic[0].addEventListener('pointermove', function (e) { if (drag) { at(e); } });
			['pointerup', 'pointercancel'].forEach(function (n) { $pic[0].addEventListener(n, function () { drag = false; }); });
			$pic.on('keydown', function (e) {
				var d = { ArrowLeft: [-2, 0], ArrowRight: [2, 0], ArrowUp: [0, -2], ArrowDown: [0, 2] }[e.key];
				if (!d) { return; }
				e.preventDefault();
				var p = get();
				put(p[0] + d[0], p[1] + d[1]);
			});
			$f.on('click', '[data-focus-reset]', function () { put(50, 50); });
			// Another picture (bindImageField()): from the centre again; none: hidden.
			$f.on('cmm:picture', function (e, url) {
				$f.prop('hidden', !url);
				img.src = url || '';
				put(50, 50);
			});
			img.addEventListener('load', draw);
			draw();
		});
	}
	/** Price field with the currency from the settings inside it (before or after, as in Settings → Prices). */
	function moneyInput(name, value, label) {
		var unit = '<span class="cmm-money__unit" aria-hidden="true">' + esc(C.currency) + '</span>';
		return '<span class="cmm-money' + (C.currencyBefore ? ' cmm-money--before' : '') + '">' + (C.currencyBefore ? unit : '') +
			'<input type="text" inputmode="decimal" name="' + esc(name) + '" value="' + esc(value || '') + '" aria-label="' + esc(label + ', ' + C.currency) + '">' +
			(C.currencyBefore ? '' : unit) + '</span>';
	}

	/** Note under the allergens: which regulation, with a link to it (new tab). */
	function allergenHintHtml() {
		return '<p class="cmm-hint">' + esc(T.allergenHint) + ' <a href="' + esc(T.allergenUrl) + '" target="_blank" rel="noopener noreferrer">' +
			esc(T.allergenLink) + '<span class="screen-reader-text"> ' + esc(T.newTab) + '</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a></p>';
	}

	/** On/off switch (a checkbox with role="switch"), e.g. “Advanced”. */
	/** “Show on the website” switch at the top of a window (on = visible). */
	function visibleSwitchHtml(on) {
		return '<label class="cmm-switch cmm-switch--visible"><input type="checkbox" role="switch" name="visible" value="1"' + (on ? ' checked' : '') + '>' +
			'<span class="cmm-switch__track" aria-hidden="true"></span><span class="cmm-switch__label">' + esc(T.showOnSite) + '</span></label>';
	}

	// Settings → General → Features: is a feature on (C.feat; unknown: on).
	function on(key) {
		return !(C.feat && C.feat[key] === false);
	}
	// A field of a feature: as it is when on; off – hidden but kept in the form, so saving keeps its value.
	function feat(key, html) {
		return on(key) ? html : '<div class="cmm-feat-off" hidden>' + html + '</div>';
	}
	// A box of fields of some features: hidden as a whole when all of them are off.
	function featBox(keys, inner, cls) {
		var any = keys.some(on);
		return '<div class="cmm-box' + (cls ? ' ' + cls : '') + '"' + (any ? '' : ' hidden') + '>' + inner + '</div>';
	}
	// Settings → General → Dish fields / Menu fields: must this field be filled in (C.req)?
	function need(key) {
		return !!(C.req && C.req[key]);
	}
	/**
	 * Before saving a window: the required fields left empty get a red frame and
	 * are listed over the buttons; returns false then. list: [ [empty?, key, $field, label] ].
	 */
	function checkRequired($form, $bar, list) {
		$form.find('.is-invalid').removeClass('is-invalid');
		$bar.prev('.cmm-req-msg').remove();
		var miss = [], $first = null;
		list.forEach(function (x) {
			if (!x[0] || !need(x[1])) { return; }
			miss.push(x[3]);
			var $f = x[2].first().closest('.cmm-inline-field, .cmm-field, .cmm-box').addClass('is-invalid');
			if (!$first) { $first = $f; }
		});
		if (!miss.length) { return true; }
		$('<p class="cmm-req-msg" role="alert"></p>').text(sprintf(T.fillIn, miss.join(', '))).insertBefore($bar);
		$first[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
		return false;
	}
	// The required fields get a red star (their field or box).
	function markRequired(list) {
		list.forEach(function (x) {
			if (need(x[0])) { x[1].first().closest('.cmm-inline-field, .cmm-field, .cmm-box').addClass('is-required'); }
		});
	}

	function bindImageField($body) {
		$body.on('click', '[data-img]', function () {
			var $f = $(this).closest('.cmm-image-field');
			var set = function (id, url, full) {
				$f.find('input').val(id);
				$f.find('.cmm-image-preview').html(url ? '<img src="' + esc(url) + '" alt="">' : '');
				$f.toggleClass('has-image', !!url);
				$f.find('.cmm-tile__btn').attr('aria-label', url ? T.changeImage : T.addPhoto);
				$f.siblings('.cmm-focus').trigger('cmm:picture', [full || url]);
			};
			if ($(this).attr('data-img') === 'remove') {
				set(0, '');
				$f.find('.cmm-tile__btn').trigger('focus');
				return;
			}
			chooseImage(function (att) {
				var sizes = att.sizes || {};
				var url = sizes.medium ? sizes.medium.url : (sizes.thumbnail ? sizes.thumbnail.url : att.url);
				set(att.id, url, sizes.large ? sizes.large.url : att.url);
			});
		});
	}

