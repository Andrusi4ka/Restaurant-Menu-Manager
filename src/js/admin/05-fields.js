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
		// A field under the closed “Advanced”: open it.
		if ($first.closest('.cmm-advanced').prop('hidden')) { $form.find('[data-switch="advanced"]').prop('checked', true).trigger('change'); }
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

	function switchHtml(key, label, on) {
		return '<label class="cmm-switch"><input type="checkbox" role="switch" data-switch="' + esc(key) + '"' + (on ? ' checked' : '') + '>' +
			'<span class="cmm-switch__track" aria-hidden="true"></span><span class="cmm-switch__label">' + esc(label) + '</span></label>';
	}
	function bindImageField($body) {
		$body.on('click', '[data-img]', function () {
			var $f = $(this).closest('.cmm-image-field');
			var set = function (id, url) {
				$f.find('input').val(id);
				$f.find('.cmm-image-preview').html(url ? '<img src="' + esc(url) + '" alt="">' : '');
				$f.toggleClass('has-image', !!url);
				$f.find('.cmm-tile__btn').attr('aria-label', url ? T.changeImage : T.addPhoto);
			};
			if ($(this).attr('data-img') === 'remove') {
				set(0, '');
				$f.find('.cmm-tile__btn').trigger('focus');
				return;
			}
			chooseImage(function (att) {
				var sizes = att.sizes || {};
				var url = sizes.medium ? sizes.medium.url : (sizes.thumbnail ? sizes.thumbnail.url : att.url);
				set(att.id, url);
			});
		});
	}

