<?php
/**
 * Shared helpers: fonts (own, Google) and the typography of each element.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The base size of the menu's texts on each screen (Appearance → Basics →
 * Fonts), px, 12–24; a tablet's or phone's empty one is the larger screen's.
 * The old single number counts for every screen.
 *
 * @param array $s Settings.
 * @return int[] d, t, m.
 */
function cmm_font_sizes( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['font_size'] ) ? $s['font_size'] : '', '16' ) as $dev => $px ) {
		$out[ $dev ] = max( 12, min( 24, is_numeric( $px ) ? (int) $px : 16 ) );
	}
	return $out;
}

/**
 * Fonts on every computer (Settings → Appearance → Fonts): key =>
 * [ label, CSS font-family ]. Saved as "f:{key}". A Google font is saved as
 * "g:{family}" (see cmm_google_catalog()); anything else saved is “inherit”
 * or an own font-family.
 *
 * @return array
 */
function cmm_fonts() {
	$fonts = array(
		'system'    => array( __( 'System (as the device)', 'restaurant-menu-manager' ), 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif' ),
		'arial'     => array( 'Arial / Helvetica', 'Arial, Helvetica, sans-serif' ),
		'verdana'   => array( 'Verdana', 'Verdana, Geneva, sans-serif' ),
		'trebuchet' => array( 'Trebuchet MS', '"Trebuchet MS", Tahoma, sans-serif' ),
		'georgia'   => array( 'Georgia', 'Georgia, "Times New Roman", serif' ),
		'times'     => array( 'Times New Roman', '"Times New Roman", Times, serif' ),
	);
	return apply_filters( 'cmm_fonts', $fonts );
}

/**
 * The Google Fonts catalogue (assets/google-fonts.json, made by
 * tools/make-google-fonts.php): family => [ category, weights, cyrillic ].
 * Read only in the admin (saving a font); the website uses what was saved.
 *
 * @return array
 */
function cmm_google_catalog() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		$raw  = json_decode( (string) file_get_contents( CMM_DIR . 'assets/google-fonts.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( is_array( $raw ) ? $raw : array() as $f ) {
			$list[ $f[0] ] = array( $f[1], $f[2], $f[3] );
		}
	}
	return $list;
}

/**
 * The Google font of a saved value "g:{family}": [ family, category, weights ]
 * from what was saved with the settings (else from the catalogue), or null.
 *
 * @param string     $value Saved value.
 * @param array|null $s     Settings.
 * @return array|null
 */
function cmm_google_font( $value, $s = null ) {
	$value = (string) $value;
	if ( 0 !== strpos( $value, 'g:' ) ) {
		return null;
	}
	$family = substr( $value, 2 );
	$s      = $s ? $s : cmm_settings();
	$saved  = isset( $s['google_fonts'] ) && is_array( $s['google_fonts'] ) ? $s['google_fonts'] : array();
	if ( isset( $saved[ $family ] ) && is_array( $saved[ $family ] ) ) {
		return array( $family, (string) $saved[ $family ][0], (string) $saved[ $family ][1] );
	}
	$all = cmm_google_catalog();
	return isset( $all[ $family ] ) ? array( $family, $all[ $family ][0], $all[ $family ][1] ) : null;
}

/**
 * The chosen font of the list ("f:{key}"), or null.
 *
 * @param string $value Saved value.
 * @return array|null
 */
function cmm_font_preset( $value ) {
	$fonts = cmm_fonts();
	$key   = 0 === strpos( (string) $value, 'f:' ) ? substr( (string) $value, 2 ) : '';
	return isset( $fonts[ $key ] ) ? $fonts[ $key ] : null;
}

/**
 * CSS font-family of a saved font ('' = as the website).
 *
 * @param string     $value Saved value: "f:{key}", "g:{family}", "inherit" / '' or an own font-family.
 * @param array|null $s     Settings.
 * @return string
 */
function cmm_font_stack( $value, $s = null ) {
	$preset = cmm_font_preset( $value );
	if ( $preset ) {
		return $preset[1];
	}
	$google = cmm_google_font( $value, $s );
	if ( $google ) {
		$generic = array( 'r' => 'serif', 'h' => 'cursive', 'm' => 'monospace' );
		$family  = preg_replace( '/[^A-Za-z0-9 -]/', '', $google[0] );
		return '"' . $family . '", ' . ( isset( $generic[ $google[1] ] ) ? $generic[ $google[1] ] : 'sans-serif' );
	}
	if ( 0 === strpos( (string) $value, 'f:' ) || 0 === strpos( (string) $value, 'g:' ) ) {
		return ''; // A font no longer in the list: as the website.
	}
	$own = trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', (string) $value ) );
	return 'inherit' === strtolower( $own ) ? '' : $own;
}

/**
 * “family=…” value of a Google font for fonts.googleapis.com/css2, asking only
 * for weights the font has (any other makes Google answer an error).
 * admin-colors.js builds the same for the preview.
 *
 * @param array $google [ family, category, weights ] (cmm_google_font()).
 * @return string
 */
function cmm_google_family_param( $google ) {
	$w     = (string) $google[2];
	$param = str_replace( ' ', '+', preg_replace( '/[^A-Za-z0-9 -]/', '', $google[0] ) );
	if ( preg_match( '/^\d+\.\.\d+$/', $w ) ) {
		$param .= ':wght@' . $w;
	} elseif ( preg_match( '/^\d+(,\d+)+$/', $w ) || ( ctype_digit( $w ) && '400' !== $w ) ) {
		$param .= ':wght@' . str_replace( ',', ';', $w ); // Several, or one other than 400 (the one asked for without weights).
	}
	return $param;
}

/**
 * Google Fonts stylesheet for the chosen fonts ('' = none of them is one).
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_google_fonts_url( $s = null ) {
	$s        = $s ? $s : cmm_settings();
	$families = array();
	foreach ( array( 'font_family', 'heading_font' ) as $k ) {
		$google = cmm_google_font( isset( $s[ $k ] ) ? $s[ $k ] : '', $s );
		if ( ! $google ) {
			continue;
		}
		$param              = cmm_google_family_param( $google );
		$families[ $param ] = 'family=' . $param;
	}
	return $families ? 'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap' : '';
}

/**
 * Texts of the menu whose font can be set (Settings → Appearance → Fonts →
 * Typography): key => [ label, CSS selectors ]. One line here adds the row in
 * the settings and its CSS on the website.
 *
 * @return array
 */
function cmm_type_elements() {
	$items = array(
		// dishes: set under Appearance → Dish cards → Content of the cards (the dish window takes them too, unless it has its own).
		'name'  => array( __( 'Dish name', 'restaurant-menu-manager' ), '.cmm .cmm-dish__name, .cmm-dmodal .cmm-dish__name', 'dishes' ),
		'desc'  => array( __( 'Description', 'restaurant-menu-manager' ), '.cmm .cmm-dish__desc, .cmm-dmodal .cmm-dish__desc', 'dishes' ),
		'price' => array( __( 'Price', 'restaurant-menu-manager' ), '.cmm .cmm-dish__price, .cmm-dmodal .cmm-dish__price, .cmm .cmm-fixed-price', 'dishes' ),
		// menu: set under Appearance → Menu (the name and the description of a menu), not under Fonts.
		'menutitle' => array( __( 'Name of the menu', 'restaurant-menu-manager' ), '.cmm .cmm-title, .cmm .cmm-multi__title', 'menu' ),
		'menudesc'  => array( __( 'Description of the menu', 'restaurant-menu-manager' ), '.cmm .cmm-intro', 'menu' ),
		// cats: set under Appearance → Categories (the name, the description), not under Fonts.
		'cat'     => array( __( 'Category name', 'restaurant-menu-manager' ), '.cmm .cmm-cat__title', 'cats' ),
		'catdesc' => array( __( 'Description of a category', 'restaurant-menu-manager' ), '.cmm .cmm-cat__desc', 'cats' ),
		// fx: set under Appearance → Complex menu (shown as a category: the name and description of the menu).
		'fxcat'     => array( __( 'Name of the complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fx-category .cmm-cat__title', 'fx' ),
		'fxcatdesc' => array( __( 'Description of the complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fx-category .cmm-cat__desc', 'fx' ),
		// fx: its dishes and its price (Appearance → Complex menu → Content of the dishes; empty: as the dish cards).
		'fxname'    => array( __( 'Name of a dish in a complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fixed .cmm-dish__name', 'fx' ),
		'fxprice'   => array( __( 'Price of a complex menu', 'restaurant-menu-manager' ), '.cmm .cmm-fixed .cmm-fixed-price', 'fx' ),
		'fxdesc'    => array( __( 'Description of a dish in a complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fixed .cmm-dish__desc', 'fx' ),
		// cart: set under Appearance → Cart icon (the text of the cart icon, anywhere on the website).
		'carticon' => array( __( 'Text of the cart icon', 'restaurant-menu-manager' ), '.cmm-carticon .cmm-carticon__text', 'cart' ),
		// Appearance → Cart → Look of the cart.
		'carttitle' => array( __( 'Title of the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-drawer__title, .cmm-drawer .cmm-drawer__title', 'cart' ),
		'cartname'  => array( __( 'Name of a dish in the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-line__name', 'cart' ),
		'cartprice' => array( __( 'Price of a dish in the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-line__total', 'cart' ),
		'carttotal' => array( __( 'Total of the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-total-row--grand', 'cart' ),
	);
	return apply_filters( 'cmm_type_elements', $items );
}

/**
 * What can be set for each text. 'dev': a value on each screen.
 *
 * @return array prop => [ CSS property, on each screen ].
 */
function cmm_type_props() {
	return array(
		'font'      => array( 'font-family', false ), // '' | main | heading.
		'size'      => array( 'font-size', true ),    // px.
		'weight'    => array( 'font-weight', true ),
		'transform' => array( 'text-transform', true ),
		'style'     => array( 'font-style', true ),   // normal | italic.
		'line'      => array( 'line-height', true ),  // Number, e.g. 1.4.
	);
}

/**
 * Allowed values of the lists ('' = as now).
 *
 * @return array prop => [ values ].
 */
function cmm_type_choices() {
	return array(
		'font'      => array( 'main', 'heading' ),
		'weight'    => array( '300', '400', '500', '600', '700', '800' ),
		'transform' => array( 'none', 'uppercase', 'capitalize' ),
		'style'     => array( 'normal', 'italic' ),
	);
}

/**
 * Settings keys of the typography, all empty (= as now): type_{element}_{prop}.
 *
 * @return array
 */
function cmm_type_defaults() {
	$out = array();
	foreach ( array_keys( cmm_type_elements() ) as $el ) {
		foreach ( cmm_type_props() as $prop => $meta ) {
			$out[ 'type_' . $el . '_' . $prop ] = $meta[1] ? array( 'd' => '', 't' => '', 'm' => '' ) : '';
		}
	}
	$out['type_price_color'] = ''; // Colour of the prices ('' = the main colour).
	$out['type_name_color']  = ''; // Colour of the dish names ('' = the text colour).
	$out['type_desc_color']  = ''; // Colour of the description, ingredients, allergens ('' = the muted colour).
	$out['type_fxname_color'] = ''; // The same of a complex menu's dishes ('' = the dish cards').
	$out['type_fxdesc_color'] = '';
	$out['type_fxprice_color'] = ''; // The complex menu's price ('' = as the dish cards' price).
	$out['type_carticon_color'] = ''; // The text of the cart icon ('' = as the menu of the website).
	return $out;
}

/**
 * The largest font size of a text, px: the headings (the name of a menu, a category, a complex menu) can be
 * as large as a page's title, the other texts up to 80.
 *
 * @param string $el Element of cmm_type_elements().
 * @return int
 */
function cmm_type_size_max( $el ) {
	return in_array( $el, array( 'menutitle', 'cat', 'fxcat' ), true ) ? 200 : 80;
}

/**
 * One typography value made safe for CSS ('' = not set).
 *
 * @param string $prop  Prop of cmm_type_props().
 * @param string $value Saved value.
 * @param string $el    Element of cmm_type_elements() (its largest size).
 * @return string
 */
function cmm_type_value( $prop, $value, $el = '' ) {
	$value   = trim( (string) $value );
	$choices = cmm_type_choices();
	if ( '' === $value ) {
		return '';
	}
	if ( isset( $choices[ $prop ] ) ) {
		return in_array( $value, $choices[ $prop ], true ) ? $value : '';
	}
	if ( ! is_numeric( $value ) ) {
		return '';
	}
	if ( 'size' === $prop ) {
		return (string) max( 8, min( cmm_type_size_max( $el ), (int) round( (float) $value ) ) );
	}
	return (string) max( 0.8, min( 3, round( (float) $value, 2 ) ) ); // line.
}

/**
 * CSS of the typography: only what is set; tablet (up to 1024 px) and phone
 * (up to 600 px) only where they differ. Added after the design's stylesheet,
 * so it wins over the design.
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_type_css( $s = null ) {
	$s     = $s ? $s : cmm_settings();
	$fonts = array( 'main' => 'var(--cmm-font, inherit)', 'heading' => 'var(--cmm-heading-font, inherit)' );
	$rules = array( 'd' => '', 't' => '', 'm' => '' );
	// A headings font of its own; “as on the website”: nothing, the theme's headings font stays.
	$heading = cmm_font_stack( isset( $s['heading_font'] ) ? $s['heading_font'] : '', $s );
	if ( '' !== $heading ) {
		// The dish window is outside the menu (no variables there): the font itself.
		$rules['d'] .= '.cmm h2,.cmm h3,.cmm h4,.cmm h5,.cmm-dmodal .cmm-dish__name{font-family:' . $heading . '}';
	}
	$fonts['main']    = cmm_font_stack( isset( $s['font_family'] ) ? $s['font_family'] : '', $s );
	$fonts['main']    = '' !== $fonts['main'] ? $fonts['main'] : 'inherit';
	$fonts['heading'] = $heading; // '' = the theme's: see below.
	// The headings font “as on the website”: the theme gives it only to its headings (h2, h3).
	// The other texts set to it (prices, labels on pictures, the cart) take the font the
	// theme's headings have, found by cmm_theme_heading_js() on the page: until then, as now.
	$theme = '' === $heading;
	$th    = '';
	$pre   = static function ( $sel ) {
		return implode( ',', array_map( static function ( $one ) {
			return '.cmm-th ' . trim( $one );
		}, explode( ',', $sel ) ) );
	};
	foreach ( cmm_type_elements() as $el => $meta ) {
		$decl = array( 'd' => '', 't' => '', 'm' => '' );
		foreach ( cmm_type_props() as $prop => $p ) {
			$key = 'type_' . $el . '_' . $prop;
			$raw = isset( $s[ $key ] ) ? $s[ $key ] : '';
			if ( ! $p[1] ) {
				$v = cmm_type_value( $prop, is_scalar( $raw ) ? $raw : '' );
				if ( $theme && 'font' === $prop && 'heading' === $v ) {
					$th .= $pre( $meta[1] ) . '{font-family:var(--cmm-theme-heading)}';
					continue;
				}
				if ( '' !== $v && ( 'font' !== $prop || '' !== $fonts[ $v ] ) ) {
					$decl['d'] .= $p[0] . ':' . ( 'font' === $prop ? $fonts[ $v ] : $v ) . ';';
				}
				continue;
			}
			foreach ( cmm_dev_values( $raw ) as $dev => $one ) {
				$v = cmm_type_value( $prop, $one, $el );
				if ( '' !== $v ) {
					$decl[ $dev ] .= $p[0] . ':' . $v . ( 'size' === $prop ? 'px' : '' ) . ';';
					if ( 'line' === $prop ) {
						$decl[ $dev ] .= '--cmm-type-lh:' . $v . ';'; // The cut description counts its lines with it.
					}
				}
			}
		}
		foreach ( $decl as $dev => $d ) {
			if ( '' !== $d ) {
				$rules[ $dev ] .= $meta[1] . '{' . $d . '}';
			}
		}
	}
	if ( $theme ) {
		$rules['d'] .= '.cmm-th .cmm,.cmm-th .cmm-dmodal,.cmm-th .cmm-drawer{--cmm-heading-font:var(--cmm-theme-heading)}' . $th;
	}
	// Colour of the prices: the dishes, the dish window, a menu's fixed price (on a photo: its round label too).
	$pc = isset( $s['type_price_color'] ) ? cmm_sanitize_color( $s['type_price_color'] ) : '';
	if ( $pc ) {
		$rules['d'] .= '.cmm .cmm-dish__price,.cmm-dmodal .cmm-dish__price,.cmm .cmm-fixed-price strong,.cmm--gs-overlay.cmm--price-img .cmm-dish:has(.cmm-dish__img) .cmm-dish__price{color:' . $pc . '}';
	}
	// Colour of the dish names and of their texts (description, ingredients, allergens): the cards and the dish window
	// (its own colours are stronger); on a photo (Text over the photo) they stay white.
	foreach ( array( 'type_name_color' => '.cmm .cmm-dish__name,.cmm-dmodal .cmm-dish__name', 'type_desc_color' => '.cmm :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens),.cmm-dmodal :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens)', 'type_fxname_color' => '.cmm.cmm--fixed .cmm-dish__name', 'type_fxdesc_color' => '.cmm.cmm--fixed :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens)', 'type_fxprice_color' => '.cmm .cmm-fixed .cmm-fixed-price strong', 'type_carticon_color' => '.cmm-carticon .cmm-carticon__text' ) as $k => $sel ) {
		$c = isset( $s[ $k ] ) ? cmm_sanitize_color( $s[ $k ] ) : '';
		if ( $c ) {
			$rules['d'] .= $sel . '{color:' . $c . '}';
		}
	}
	return $rules['d'] .
		( '' !== $rules['t'] ? '@media (max-width:1024px){' . $rules['t'] . '}' : '' ) .
		( '' !== $rules['m'] ? '@media (max-width:600px){' . $rules['m'] . '}' : '' );
}
