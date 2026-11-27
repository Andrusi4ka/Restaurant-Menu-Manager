<?php
/**
 * Shared helper functions.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default plugin settings.
 */
function cmm_default_settings() {
	return array(
		// Prices.
		'currency'          => 'kr',
		'currency_position' => 'after', // after | before | dash.
		'decimals'          => 0,
		// Business type (see cmm_business_types()).
		'business'          => 'food',
		// Design (see cmm_designs()).
		'design'            => 'classic',
		'accent_color'      => '#b5651d',
		'text_color'        => '#222222',
		'muted_color'       => '#6b6b6b',
		'bg_color'          => '#ffffff',
		'card_color'        => '#faf7f2',
		'font_family'       => 'inherit',
		'heading_font'      => 'inherit',
		'font_size'         => 16,
		'radius'            => 10,
		'default_layout'    => 'list',
		'show_images'       => 1,
		// Ordering.
		'holidays'          => '',
		// Language ('' = as in the system; see CMM_I18n).
		'lang_admin'        => '',
		'lang_site'         => '',
	);
}

/**
 * Business types (Settings → General). The plugin is made for food and
 * drink first; other types (shops, services …) are added here later and
 * will decide the words and fields the plugin uses (e.g. "dish" or
 * "product", allergens or not). For now the choice is only stored.
 *
 * @return array key => [ name, description ].
 */
function cmm_business_types() {
	$types = array(
		'food' => array(
			'name'        => __( 'Food and drink', 'catering-menu-manager' ),
			'description' => __( 'Cafés, restaurants and catering: dishes and drinks, allergens, prices per person, piece or portion.', 'catering-menu-manager' ),
		),
	);
	/**
	 * Filters the business types.
	 *
	 * @param array $types key => [ name, description ].
	 */
	return apply_filters( 'cmm_business_types', $types );
}

/**
 * Key of the chosen business type (falls back to "food").
 *
 * @return string
 */
function cmm_business_type() {
	$types = cmm_business_types();
	$key   = (string) cmm_setting( 'business' );
	return isset( $types[ $key ] ) ? $key : 'food';
}

/**
 * Designs of the menu on the website (Settings → Appearance).
 *
 * A design is a stylesheet in assets/designs/{key}.css for the same HTML
 * (the wrapper gets the class "cmm-design-{key}"). Colours, fonts and the
 * layouts (list, cards, compact) apply to every design.
 *
 * @return array key => [ name, description, file (relative to assets/) ].
 */
function cmm_designs() {
	$designs = array(
		'classic' => array(
			'name'        => __( 'Classic', 'catering-menu-manager' ),
			'description' => __( 'Calm and warm: categories with a line under the heading, dishes in soft cards or a list, prices on the right, a search field and filters at the top.', 'catering-menu-manager' ),
			'file'        => 'designs/classic.css',
		),
	);
	/**
	 * Filters the designs of the menu on the website.
	 *
	 * A design from another plugin or the theme may give 'url' (full URL of
	 * its stylesheet) instead of 'file'.
	 *
	 * @param array $designs key => [ name, description, file|url ].
	 */
	return apply_filters( 'cmm_designs', $designs );
}

/**
 * Key of the chosen design (falls back to "classic").
 *
 * @return string
 */
function cmm_design() {
	$designs = cmm_designs();
	$key     = (string) cmm_setting( 'design' );
	return isset( $designs[ $key ] ) ? $key : 'classic';
}

/**
 * Current settings merged with defaults.
 */
function cmm_settings() {
	$saved = get_option( 'cmm_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), cmm_default_settings() );
}

/**
 * Single setting.
 *
 * @param string $key Key.
 */
function cmm_setting( $key ) {
	$s = cmm_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

/**
 * The 14 EU allergens (Norwegian labels, translatable).
 */
function cmm_allergens() {
	return array(
		'gluten'     => __( 'Gluten', 'catering-menu-manager' ),
		'skalldyr'   => __( 'Crustaceans', 'catering-menu-manager' ),
		'egg'        => __( 'Eggs', 'catering-menu-manager' ),
		'fisk'       => __( 'Fish', 'catering-menu-manager' ),
		'peanotter'  => __( 'Peanuts', 'catering-menu-manager' ),
		'soya'       => __( 'Soy', 'catering-menu-manager' ),
		'melk'       => __( 'Milk', 'catering-menu-manager' ),
		'notter'     => __( 'Nuts', 'catering-menu-manager' ),
		'selleri'    => __( 'Celery', 'catering-menu-manager' ),
		'sennep'     => __( 'Mustard', 'catering-menu-manager' ),
		'sesam'      => __( 'Sesame seeds', 'catering-menu-manager' ),
		'sulfitt'    => __( 'Sulphur dioxide and sulphites', 'catering-menu-manager' ),
		'lupin'      => __( 'Lupin', 'catering-menu-manager' ),
		'blotdyr'    => __( 'Molluscs', 'catering-menu-manager' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'catering-menu-manager' ),
		'vegan'       => __( 'Vegan', 'catering-menu-manager' ),
		'glutenfree'  => __( 'Gluten-free', 'catering-menu-manager' ),
		'lactosefree' => __( 'Lactose-free', 'catering-menu-manager' ),
	);
}

/**
 * Highlight badges.
 */
function cmm_badges() {
	return array(
		'popular'     => __( 'Popular', 'catering-menu-manager' ),
		'recommended' => __( 'We recommend', 'catering-menu-manager' ),
		'new'         => __( 'New', 'catering-menu-manager' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / cover', 'catering-menu-manager' ),
			'suffix' => __( 'per person', 'catering-menu-manager' ),
			'qty'    => __( 'persons', 'catering-menu-manager' ),
		),
		'piece'   => array(
			'label'  => __( 'Per piece', 'catering-menu-manager' ),
			'suffix' => __( 'per piece', 'catering-menu-manager' ),
			'qty'    => __( 'pcs', 'catering-menu-manager' ),
		),
		'portion' => array(
			'label'  => __( 'Per portion', 'catering-menu-manager' ),
			'suffix' => __( 'per portion', 'catering-menu-manager' ),
			'qty'    => __( 'portions', 'catering-menu-manager' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'catering-menu-manager' ),
			'suffix' => __( 'per kg', 'catering-menu-manager' ),
			'qty'    => __( 'kg', 'catering-menu-manager' ),
		),
		'order'   => array(
			'label'  => __( 'Fixed price (per order)', 'catering-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'catering-menu-manager' ),
		),
		'request' => array(
			'label'  => __( 'Price on request', 'catering-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'catering-menu-manager' ),
		),
	);
}

/**
 * Validate a unit key.
 *
 * @param string $unit Unit.
 */
function cmm_unit( $unit ) {
	$units = cmm_units();
	return isset( $units[ $unit ] ) ? $unit : 'person';
}

/**
 * Format a money amount according to settings.
 *
 * @param float $amount Amount.
 */
function cmm_money( $amount ) {
	$s        = cmm_settings();
	$amount   = (float) $amount;
	$decimals = (int) $s['decimals'];
	if ( 0 === $decimals && abs( $amount - round( $amount ) ) > 0.004 ) {
		$decimals = 2;
	}
	$num = number_format( $amount, $decimals, ',', "\u{00A0}" );
	switch ( $s['currency_position'] ) {
		case 'before':
			return $s['currency'] . "\u{00A0}" . $num;
		case 'dash':
			return ( $decimals ? $num : $num . ',-' );
		default:
			return $num . "\u{00A0}" . $s['currency'];
	}
}

/**
 * Human price label, e.g. "fra 249 kr per person".
 *
 * @param float|null $price Price.
 * @param string     $unit  Unit.
 * @param bool       $from  Show "fra".
 */
function cmm_price_label( $price, $unit, $from = false ) {
	if ( 'request' === $unit || null === $price || '' === $price ) {
		return __( 'Price on request', 'catering-menu-manager' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'from %s', 'catering-menu-manager' ), $label );
	}
	$suffix = isset( $units[ $unit ] ) ? $units[ $unit ]['suffix'] : '';
	return trim( $label . ( $suffix ? ' ' . $suffix : '' ) );
}

/**
 * Parse a user-entered decimal ("249,50", "1 249") to float or null.
 *
 * @param mixed $value Value.
 */
function cmm_parse_decimal( $value ) {
	if ( null === $value ) {
		return null;
	}
	if ( is_int( $value ) || is_float( $value ) ) {
		return (float) $value;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}
	$value = str_replace( array( ' ', "\u{00A0}", 'kr', ',-' ), '', $value );
	$value = str_replace( ',', '.', $value );
	if ( ! is_numeric( $value ) ) {
		return null;
	}
	return round( (float) $value, 2 );
}

/**
 * Parse a CSV/array list of keys, keeping only allowed ones.
 *
 * @param mixed $value   Value.
 * @param array $allowed Allowed keys.
 */
function cmm_parse_keys( $value, $allowed ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	$value = array_map( 'sanitize_key', (array) $value );
	return array_values( array_intersect( array_unique( $value ), array_keys( $allowed ) ) );
}

/**
 * Parse a list of positive integer ids.
 *
 * @param mixed $value Value.
 */
function cmm_parse_ids( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
}

/**
 * Sanitize a Y-m-d date or return null.
 *
 * @param mixed $value Value.
 */
function cmm_parse_date( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m ) ) {
		$value = sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] );
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}
	$parts = array_map( 'intval', explode( '-', $value ) );
	return checkdate( $parts[1], $parts[2], $parts[0] ) ? $value : null;
}

/**
 * Sanitize a HH:MM time or return ''.
 *
 * @param mixed $value Value.
 */
function cmm_parse_time( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d{1,2})[:.](\d{2})$/', $value, $m ) && (int) $m[1] < 24 && (int) $m[2] < 60 ) {
		return sprintf( '%02d:%02d', $m[1], $m[2] );
	}
	return '';
}

/**
 * Parse lines of dates (one per line or comma separated).
 *
 * @param string $text Text.
 */
function cmm_parse_date_list( $text ) {
	$out = array();
	foreach ( preg_split( '/[\s,;]+/', (string) $text ) as $part ) {
		$d = cmm_parse_date( $part );
		if ( $d ) {
			$out[] = $d;
		}
	}
	$out = array_values( array_unique( $out ) );
	sort( $out );
	return $out;
}

/**
 * Parse lines of times.
 *
 * @param mixed $text Text or array.
 */
function cmm_parse_time_list( $text ) {
	$parts = is_array( $text ) ? $text : preg_split( '/[\s,;]+/', (string) $text );
	$out   = array();
	foreach ( $parts as $part ) {
		$t = cmm_parse_time( $part );
		if ( $t ) {
			$out[] = $t;
		}
	}
	$out = array_values( array_unique( $out ) );
	sort( $out );
	return $out;
}

/**
 * Norwegian public holidays (and Christmas/New Year's Eve) for a year.
 *
 * @param int $year Year.
 */
function cmm_norwegian_holidays( $year ) {
	$year = (int) $year;
	// Anonymous Gregorian algorithm for Easter Sunday.
	$a     = $year % 19;
	$b     = intdiv( $year, 100 );
	$c     = $year % 100;
	$d     = intdiv( $b, 4 );
	$e     = $b % 4;
	$f     = intdiv( $b + 8, 25 );
	$g     = intdiv( $b - $f + 1, 3 );
	$h     = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i     = intdiv( $c, 4 );
	$k     = $c % 4;
	$l     = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m     = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$month = intdiv( $h + $l - 7 * $m + 114, 31 );
	$day   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;

	$easter = new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $year, $month, $day ) );
	$rel    = static function ( $days ) use ( $easter ) {
		return $easter->modify( ( $days >= 0 ? '+' : '' ) . $days . ' days' )->format( 'Y-m-d' );
	};

	return array(
		"$year-01-01",
		$rel( -3 ), // Skjærtorsdag.
		$rel( -2 ), // Langfredag.
		$rel( 0 ),  // 1. påskedag.
		$rel( 1 ),  // 2. påskedag.
		"$year-05-01",
		"$year-05-17",
		$rel( 39 ), // Kristi himmelfartsdag.
		$rel( 49 ), // 1. pinsedag.
		$rel( 50 ), // 2. pinsedag.
		"$year-12-24",
		"$year-12-25",
		"$year-12-26",
		"$year-12-31",
	);
}

/**
 * Current time in the site timezone.
 */
function cmm_now() {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/**
 * Current user can manage menus.
 */
function cmm_can_manage() {
	return current_user_can( 'cmm_manage_menu' ) || current_user_can( 'manage_options' );
}

/**
 * Current user can change the plugin settings (and import / export).
 */
function cmm_can_manage_settings() {
	return current_user_can( 'cmm_manage_settings' ) || current_user_can( 'manage_options' );
}

/**
 * Translate a dynamic string through WPML String Translation (if active).
 *
 * @param string $value Original value.
 * @param string $name  String name, e.g. "dish_12_name".
 */
function cmm_t( $value, $name ) {
	if ( '' === (string) $value ) {
		return $value;
	}
	return apply_filters( 'wpml_translate_single_string', $value, 'Catering Menu Manager', $name );
}

/**
 * Register a dynamic string with WPML String Translation (if active).
 *
 * @param string $name  String name.
 * @param string $value Value.
 */
function cmm_register_string( $name, $value ) {
	if ( '' !== (string) $value ) {
		do_action( 'wpml_register_single_string', 'Catering Menu Manager', $name, $value );
	}
}

/**
 * Simple accent-insensitive lower-casing for search keys.
 *
 * @param string $text Text.
 */
function cmm_search_key( $text ) {
	$text = wp_strip_all_tags( (string) $text );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Asset version: plugin version + file modification time (busts browser cache after updates).
 *
 * @param string $file Path relative to the plugin's assets folder.
 */
function cmm_asset_ver( $file ) {
	$path = CMM_DIR . 'assets/' . $file;
	return CMM_VERSION . ( file_exists( $path ) ? '.' . filemtime( $path ) : '' );
}

/**
 * Colour palette for the colour pickers: the theme's colours first, then
 * black, white and greys. Each colour once (its first name).
 *
 * @return array [ [ 'color' => '#rrggbb', 'name' => string ], ... ]
 */
function cmm_palette() {
	$colors = array();

	// TheFox (Redux option "rd_data").
	if ( 'thefox' === get_template() ) {
		$rd    = get_option( 'rd_data' );
		$names = array(
			'rd_content_hl_color'      => __( 'Theme accent colour', 'catering-menu-manager' ),
			'rd_content_text_color'    => __( 'Theme text colour', 'catering-menu-manager' ),
			'rd_title_color'           => __( 'Theme heading colour', 'catering-menu-manager' ),
			'rd_content_grey_color'    => __( 'Theme light background', 'catering-menu-manager' ),
			'rd_content_border_color'  => __( 'Theme border', 'catering-menu-manager' ),
		);
		foreach ( $names as $key => $name ) {
			$colors[] = array(
				'color' => is_array( $rd ) && isset( $rd[ $key ] ) ? (string) sanitize_hex_color( $rd[ $key ] ) : '',
				'name'  => $name,
			);
		}
	}

	// Any theme's editor palette (theme.json / add_theme_support).
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['color'] ) ) {
				$colors[] = array(
					'color' => (string) sanitize_hex_color( $entry['color'] ),
					'name'  => isset( $entry['name'] ) ? sanitize_text_field( $entry['name'] ) : '',
				);
			}
		}
	}

	$colors = array_merge(
		$colors,
		array(
			array( 'color' => '#000000', 'name' => __( 'Black', 'catering-menu-manager' ) ),
			array( 'color' => '#444444', 'name' => __( 'Dark grey', 'catering-menu-manager' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grey', 'catering-menu-manager' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Light grey', 'catering-menu-manager' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'White', 'catering-menu-manager' ) ),
		)
	);

	$out  = array();
	$seen = array();
	foreach ( $colors as $c ) {
		$hex = strtolower( $c['color'] );
		if ( 7 !== strlen( $hex ) || isset( $seen[ $hex ] ) ) {
			continue;
		}
		$seen[ $hex ] = true;
		$out[]        = array( 'color' => $hex, 'name' => $c['name'] ? $c['name'] : $hex );
	}
	return $out;
}

/**
 * Sanitize rich text from the editor (same rules as post content).
 *
 * @param mixed $html HTML.
 */
function cmm_kses_rich( $html ) {
	return trim( wp_kses_post( (string) $html ) );
}

/**
 * Rich text for output: paragraphs + allowed HTML.
 *
 * @param string $html HTML.
 */
function cmm_rich_html( $html ) {
	return wp_kses_post( wpautop( (string) $html ) );
}

/**
 * TinyMCE settings for every description editor: full toolbar,
 * the colour palette (the theme's colours) and font sizes.
 */
function cmm_editor_tinymce( $for_php_editor = false ) {
	$map = array();
	foreach ( cmm_palette() as $c ) {
		$map[] = strtoupper( substr( $c['color'], 1 ) );
		$map[] = $c['name'];
	}
	return array(
		// Three rows that each fit a half-width window column (~520 px), so no button
		// wraps onto a line of its own: text style | paragraph, links, image | tools.
		'toolbar1'         => 'formatselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor',
		'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,blockquote,hr,link,unlink,cmmmedia',
		// "Insert image" in the toolbar (assets/tinymce-media.js) instead of the "Add Media" button above.
		'external_plugins' => $for_php_editor ? wp_json_encode( array( 'cmmmedia' => CMM_URL . 'assets/tinymce-media.js?ver=' . cmm_asset_ver( 'tinymce-media.js' ) ) ) : array( 'cmmmedia' => CMM_URL . 'assets/tinymce-media.js?ver=' . cmm_asset_ver( 'tinymce-media.js' ) ),
		'cmm_media_title'  => __( 'Insert image', 'catering-menu-manager' ),
		'toolbar3'         => 'removeformat,charmap,undo,redo,fullscreen',
		'toolbar4'         => '',
		'block_formats'    => __( 'Paragraph', 'catering-menu-manager' ) . '=p;' . __( 'Heading 3', 'catering-menu-manager' ) . '=h3;' . __( 'Heading 4', 'catering-menu-manager' ) . '=h4;' . __( 'Heading 5', 'catering-menu-manager' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// wp_editor() takes it as a JSON string; wp.editor.initialize() as an array.
		'textcolor_map'    => $for_php_editor ? wp_json_encode( $map ) : $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}
