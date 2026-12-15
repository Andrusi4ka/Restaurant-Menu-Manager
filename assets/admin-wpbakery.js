/**
 * WPBakery's backend editor: under each element that holds a shortcode of the
 * plugin, what the shortcode shows – “Dishes: Lunch → Soups” instead of
 * numbers only. Only in the editor: nothing is saved with the page.
 */
(function ($) {
	'use strict';

	var D = window.CMM_WPB, vc = window.vc;
	if (!D || !vc || !vc.events) { return; }
	var T = D.i18n;

	/** The text of an element's setting: Raw HTML is kept encoded (base64 of a URL-encoded text). */
	function decode(v) {
		if (typeof v !== 'string' || !v) { return ''; }
		if (v.indexOf('[') !== -1) { return v; }
		if (!/^[A-Za-z0-9+\/\s]+=*\s*$/.test(v)) { return ''; }
		try { return decodeURIComponent(window.atob(v.replace(/\s+/g, ''))); } catch (e) { return ''; }
	}
	function attrs(s) {
		var out = {}, re = /([\w-]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'\]]+))/g, m;
		// The editor of a text block can turn the quotes into entities or curly ones.
		s = s.replace(/&quot;|&#34;|&#8220;|&#8221;|&#8243;|[“”″]/g, '"');
		while ((m = re.exec(s))) { out[m[1].toLowerCase()] = m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]); }
		return out;
	}
	function ids(v) {
		return String(v || '').split(',').map(function (x) { return parseInt(x, 10) || 0; }).filter(function (x) { return x > 0; });
	}
	/** Names by their numbers: [ { text, note } ]; one that does not exist or is not shown has a note. */
	function names(list, v, missing) {
		return ids(v).map(function (id) {
			var one = list[id];
			if (!one) { return { text: '', note: missing.replace('%s', id), wrong: true }; }
			return { text: one[0], note: one[1] ? '' : T.hidden };
		});
	}
	var none = [{ text: '', note: T.noId, wrong: true }];
	var all = [{ text: T.allMenus, note: '' }];
	function menu(v, empty) {
		var r = names(D.menus, v, T.noMenu);
		return r.length ? r : empty;
	}
	/** What of a menu: “Lunch → Soups”; parts: [ [names], [names] ]. */
	function withPart(a, first) {
		var parts = [first];
		var cats = names(D.cats, a.category, T.noCat), dishes = names(D.dishes, a.dish, T.noDish);
		if (cats.length) { parts.push(cats); }
		if (dishes.length) { parts.push(dishes); }
		return parts;
	}
	function info(a, texts) { return texts[a.show] || texts.image; }
	/** The parts of show="name,dishes" (the elements), the known ones; [] without a list. */
	function shown(a, known) {
		var given = String(a.show || '').toLowerCase().split(',').map(function (s) {
			s = s.trim();
			return s === 'photo' || s === 'picture' ? 'image' : s;
		});
		// In the order they are shown on the page.
		return known.filter(function (k) { return given.indexOf(k) !== -1; });
	}
	/** “Category (name, dishes)”. */
	function titled(what, list) {
		return what + ' (' + list.map(function (k) { return String(T.parts[k] || k).toLocaleLowerCase(); }).join(', ') + ')';
	}

	// Shortcode => [ what it is, its parts ].
	var whole = function (a) { return [T.menu, withPart(a, menu(a.id || a.menu, all))]; };
	var MENU = ['image', 'name', 'description', 'search', 'catnav', 'filters', 'dishes'];
	var COMPLEX = ['image', 'name', 'description', 'dishes', 'price'];
	var kinds = {
		catalog_commerce: whole,
		catering_menu: whole,
		cmm_menu: function (a) {
			// The element Menu: the parts chosen (none: as before, the whole menu).
			var l = shown(a, MENU);
			return l.length ? [titled(T.menuParts, l), withPart(a, menu(a.id || a.menu, all))] : whole(a);
		},
		cmm_complex: function (a) {
			var l = shown(a, COMPLEX);
			return [titled(T.complex, l.length ? l : COMPLEX), [menu(a.id || a.menu, none)]];
		},
		cmm_dishes: function (a) { return [T.dishes, withPart(a, menu(a.menu || a.id, all))]; },
		cmm_menus: function (a) { return [T.menus, [menu(a.menus, all)]]; },
		cmm_categories: function (a) { return [T.categories, [menu(a.menu || a.id, none)]]; },
		cmm_menu_price: function (a) { return [T.price, [menu(a.menu || a.id, none)]]; },
		cmm_menu_info: function (a) {
			return [info(a, { image: T.menuImage, name: T.menuName, description: T.menuDesc }), [menu(a.menu, none)]];
		},
		cmm_category: function (a) {
			var c = names(D.cats, a.id, T.noCat), l = shown(a, ['image', 'name', 'description', 'dishes']);
			// The element Category: several parts or its dishes – what of it, then the category and, with the dishes, its menu.
			if (l.length > 1 || l.indexOf('dishes') !== -1) {
				var parts = [c.length ? c : none];
				if (l.indexOf('dishes') !== -1) { parts.push(menu(a.menu, none)); }
				return [titled(T.category, l), parts];
			}
			return [info(a, { image: T.catImage, name: T.catName, description: T.catDesc }), [c.length ? c : none]];
		},
		cmm_dish: function (a) { var d = names(D.dishes, a.id, T.noDish); return [T.dish, [d.length ? d : none]]; },
		cmm_dish_info: function (a) { var d = names(D.dishes, a.id, T.noDish); return [T.dishInfo, [d.length ? d : none]]; },
		cmm_search: function () { return [T.search, []]; },
		cmm_filters: function () { return [T.filters, []]; },
		cmm_cart: function () { return [T.cart, []]; },
		cmm_cart_icon: function () { return [T.cartIcon, []]; },
		cmm_cart_button: function () { return [T.cartButton, []]; }
	};

	/** One line, built as text (a name is never HTML here). */
	function line(kind) {
		var $l = $('<span class="cmm-wpb-names__one"></span>').text(kind[0] + (kind[1].length ? ': ' : ''));
		kind[1].forEach(function (part, i) {
			if (i) { $l.append(document.createTextNode(' → ')); }
			part.forEach(function (n, j) {
				if (j) { $l.append(document.createTextNode(', ')); }
				if (n.text) { $l.append($('<b></b>').text(n.text)); }
				if (n.note) { $l.append($('<em></em>').text(n.text ? ' (' + n.note + ')' : n.note)); }
				if (n.wrong) { $l.addClass('is-wrong'); }
			});
		});
		return $l;
	}

	function linesOf(model) {
		var out = [], params = model.get('params') || {}, kind = kinds[model.get('shortcode')];
		// The plugin's own element: its settings are the shortcode's.
		if (kind) { return [line(kind(params))]; }
		var re = /\[(catalog_commerce|catering_menu|cmm_[a-z_]+)((?:\s[^\]]*)?)\]/g, text = decode(params.content), m;
		while ((m = re.exec(text))) {
			if (kinds[m[1]]) { out.push(line(kinds[m[1]](attrs(m[2])))); }
		}
		return out;
	}

	function show(view) {
		if (!view || !view.model || !view.$el) { return; }
		var $in = view.$el.children('.wpb_element_wrapper, .vc_element-wrapper').first();
		$in.children('.cmm-wpb-names').remove();
		var lines = linesOf(view.model);
		if ($in.length && lines.length) { $('<div class="cmm-wpb-names"></div>').append(lines).appendTo($in); }
	}
	function viewOf(model) {
		return vc.app && vc.app.views ? vc.app.views[model.get('id')] : null;
	}

	vc.events.on('shortcodeView:ready', show);
	// After a change in the element's window: its view draws itself first.
	if (vc.shortcodes) {
		vc.shortcodes.on('change:params', function (model) {
			setTimeout(function () { show(viewOf(model)); }, 0);
		});
	}
	// Drawn before this script.
	$(function () {
		if (vc.app && vc.app.views) { Object.keys(vc.app.views).forEach(function (k) { show(vc.app.views[k]); }); }
	});
})(window.jQuery);
