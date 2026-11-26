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
		// Design.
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
	);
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
		'skalldyr'   => __( 'Skalldyr', 'catering-menu-manager' ),
		'egg'        => __( 'Egg', 'catering-menu-manager' ),
		'fisk'       => __( 'Fisk', 'catering-menu-manager' ),
		'peanotter'  => __( 'Peanøtter', 'catering-menu-manager' ),
		'soya'       => __( 'Soya', 'catering-menu-manager' ),
		'melk'       => __( 'Melk', 'catering-menu-manager' ),
		'notter'     => __( 'Nøtter', 'catering-menu-manager' ),
		'selleri'    => __( 'Selleri', 'catering-menu-manager' ),
		'sennep'     => __( 'Sennep', 'catering-menu-manager' ),
		'sesam'      => __( 'Sesamfrø', 'catering-menu-manager' ),
		'sulfitt'    => __( 'Svoveldioksid og sulfitt', 'catering-menu-manager' ),
		'lupin'      => __( 'Lupin', 'catering-menu-manager' ),
		'blotdyr'    => __( 'Bløtdyr', 'catering-menu-manager' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarisk', 'catering-menu-manager' ),
		'vegan'       => __( 'Vegansk', 'catering-menu-manager' ),
		'glutenfree'  => __( 'Glutenfri', 'catering-menu-manager' ),
		'lactosefree' => __( 'Laktosefri', 'catering-menu-manager' ),
	);
}

/**
 * Highlight badges.
 */
function cmm_badges() {
	return array(
		'popular'     => __( 'Populær', 'catering-menu-manager' ),
		'recommended' => __( 'Vi anbefaler', 'catering-menu-manager' ),
		'new'         => __( 'Nyhet', 'catering-menu-manager' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / kuvert', 'catering-menu-manager' ),
			'suffix' => __( 'per person', 'catering-menu-manager' ),
			'qty'    => __( 'personer', 'catering-menu-manager' ),
		),
		'piece'   => array(
			'label'  => __( 'Per stykk', 'catering-menu-manager' ),
			'suffix' => __( 'per stk', 'catering-menu-manager' ),
			'qty'    => __( 'stk', 'catering-menu-manager' ),
		),
		'portion' => array(
			'label'  => __( 'Per porsjon', 'catering-menu-manager' ),
			'suffix' => __( 'per porsjon', 'catering-menu-manager' ),
			'qty'    => __( 'porsjoner', 'catering-menu-manager' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'catering-menu-manager' ),
			'suffix' => __( 'per kg', 'catering-menu-manager' ),
			'qty'    => __( 'kg', 'catering-menu-manager' ),
		),
		'order'   => array(
			'label'  => __( 'Fast pris (per bestilling)', 'catering-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'stk', 'catering-menu-manager' ),
		),
		'request' => array(
			'label'  => __( 'Pris på forespørsel', 'catering-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'stk', 'catering-menu-manager' ),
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
		return __( 'Pris på forespørsel', 'catering-menu-manager' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'fra %s', 'catering-menu-manager' ), $label );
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
			'rd_content_hl_color'      => __( 'Temaets fremhevingsfarge', 'catering-menu-manager' ),
			'rd_content_text_color'    => __( 'Temaets tekstfarge', 'catering-menu-manager' ),
			'rd_title_color'           => __( 'Temaets overskriftsfarge', 'catering-menu-manager' ),
			'rd_content_grey_color'    => __( 'Temaets lyse bakgrunn', 'catering-menu-manager' ),
			'rd_content_border_color'  => __( 'Temaets kantlinje', 'catering-menu-manager' ),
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
			array( 'color' => '#000000', 'name' => __( 'Svart', 'catering-menu-manager' ) ),
			array( 'color' => '#444444', 'name' => __( 'Mørk grå', 'catering-menu-manager' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grå', 'catering-menu-manager' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Lys grå', 'catering-menu-manager' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'Hvit', 'catering-menu-manager' ) ),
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
		'toolbar1'         => 'formatselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor,removeformat',
		'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,blockquote,hr,link,unlink,charmap,undo,redo,fullscreen',
		'toolbar3'         => '',
		'toolbar4'         => '',
		'block_formats'    => __( 'Avsnitt', 'catering-menu-manager' ) . '=p;' . __( 'Overskrift 3', 'catering-menu-manager' ) . '=h3;' . __( 'Overskrift 4', 'catering-menu-manager' ) . '=h4;' . __( 'Overskrift 5', 'catering-menu-manager' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// wp_editor() takes it as a JSON string; wp.editor.initialize() as an array.
		'textcolor_map'    => $for_php_editor ? wp_json_encode( $map ) : $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}
