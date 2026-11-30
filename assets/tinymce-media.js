/**
 * Restaurant Menu Manager – TinyMCE plugin "cmmmedia": an "Insert image"
 * button in the editor's toolbar (instead of WordPress's "Add Media" button
 * above the editor). Opens the media library (images only) and inserts the
 * chosen image. The tooltip comes from the editor setting "cmm_media_title".
 */
/* global tinymce, wp */
(function () {
	'use strict';

	tinymce.PluginManager.add('cmmmedia', function (editor) {
		var title = editor.getParam('cmm_media_title') || 'Insert image';

		editor.addButton('cmmmedia', {
			icon: 'image',
			tooltip: title,
			onclick: function () {
				if (!window.wp || !wp.media) { return; }
				var frame = wp.media({ title: title, multiple: false, library: { type: 'image' } });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					if (a.type !== 'image') { return; }
					var sizes = a.sizes || {};
					var size = sizes.medium_large || sizes.medium || null;
					// createHTML escapes the attribute values.
					editor.insertContent(editor.dom.createHTML('img', {
						src: size ? size.url : a.url,
						alt: a.alt || '',
						width: size ? size.width : a.width,
						height: size ? size.height : a.height,
						'class': 'wp-image-' + Number(a.id)
					}));
				});
				frame.open();
			}
		});
	});
})();
