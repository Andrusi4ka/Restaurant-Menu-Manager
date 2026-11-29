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
		'show_prices'       => 1,
		// Dish description in the card: lines shown (0 = all), click on a dish: 'expand' | 'modal'.
		'desc_lines'        => 3,
		'dish_click'        => 'expand',
		// Several menus on a page: buttons to choose one as 'tabs' or 'images' (pictures).
		'menus_nav'         => 'tabs',
		'menus_all_img'     => 0, // Picture of “All” when the menus are pictures (0 = small squares).
		'menus_tile'        => 'below', // Layout of the pictures: see cmm_menu_tile_layouts().
		'menus_tile_count'  => 1,       // The number of dishes on the pictures.
		// Pictures in a row and the space between them: computer, tablet, phone.
		'menus_cols'        => array( 'd' => 4, 't' => 3, 'm' => 2 ),
		'menus_gap'         => array( 'd' => 16, 't' => 14, 'm' => 10 ),
		// Shape of the pictures: ratio of the picture ('auto' = as the layout), corners in px ('' = as Colours and fonts), frame.
		'menus_ratio'       => 'auto',
		'menus_ratio_w'     => 4, // For 'custom': width : height.
		'menus_ratio_h'     => 3,
		'menus_radius'      => '',
		'menus_border'      => 2,
		'menus_border_color' => '#e5e5e5',
		// Cart: click on [cmm_cart_icon] / [cmm_cart_button] opens it at the side ('panel') or in a window ('modal').
		'cart_click'        => 'panel', // panel | modal | page.
		'cart_page_id'      => 0,       // For 'page': the page the cart icon and button lead to.
		// Order form (WPForms id, 0 = none) and where it opens: 'page' (its own page) | 'cart' (second step in the cart).
		'order_form_id'     => 0,
		'order_form_place'  => 'page',
		// Look of the cart: own title ('' = “Your order”), parts that can be turned off.
		'cart_title'        => '',
		'cart_note'         => '', // Note under “Continue to order” ('' = the standard one).
		'cart_show_img'     => 1,
		'cart_show_menu'    => 1,
		'cart_show_unit'    => 1,
		'cart_show_note'    => 1,
		'cart_show_desc'    => 0, // Description of the dish under its name (off at first).
		'cart_show_persons' => 1, // Off: no “Number of persons”, every dish has its own quantity.
		// Cart icon: icon | text | both, own text ('' = “Cart”), own image (attachment id, 0 = the standard cart),
		// size in px, next to it: count | total | both | none.
		'cart_icon_view'    => 'icon',
		'cart_icon_text'    => '',
		'cart_icon_img'     => 0,
		'cart_icon_size'    => 22,
		'cart_icon_show'    => 'count',
		// Language ('' = as in the system; see CMM_I18n).
		'lang_admin'        => '',
		'lang_site'         => '',
	);
}

/**
 * Layouts of the menus as pictures (Settings → Appearance).
 *
 * @return array key => label.
 */
function cmm_menu_tile_layouts() {
	return array(
		'below'   => __( 'Name under the picture', 'wp-catalog-commerce' ),
		'bottom'  => __( 'Name on the picture, at the bottom', 'wp-catalog-commerce' ),
		'overlay' => __( 'Darkened, name in the middle', 'wp-catalog-commerce' ),
		'badge'   => __( 'Name in a coloured box', 'wp-catalog-commerce' ),
		'pill'    => __( 'Darkened, name in a white pill', 'wp-catalog-commerce' ),
		'above'   => __( 'Name above the picture', 'wp-catalog-commerce' ),
	);
}

/**
 * Ratios of the menu pictures (Settings → Appearance).
 *
 * @return array value (CSS aspect-ratio, 'auto' = as the layout) => label.
 */
function cmm_menu_tile_ratios() {
	return array(
		'auto' => __( 'As the layout', 'wp-catalog-commerce' ),
		'1/1'  => __( 'Square 1:1', 'wp-catalog-commerce' ),
		'4/3'  => __( 'Landscape 4:3', 'wp-catalog-commerce' ),
		'3/2'  => __( 'Landscape 3:2', 'wp-catalog-commerce' ),
		'16/9' => __( 'Wide 16:9', 'wp-catalog-commerce' ),
		'4/5'  => __( 'Portrait 4:5', 'wp-catalog-commerce' ),
		'3/4'  => __( 'Portrait 3:4', 'wp-catalog-commerce' ),
		'2/3'  => __( 'Portrait 2:3', 'wp-catalog-commerce' ),
		'custom' => __( 'Own (width : height)', 'wp-catalog-commerce' ),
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
			'name'        => __( 'Food and drink', 'wp-catalog-commerce' ),
			'description' => __( 'Cafés, restaurants and catering: dishes and drinks, allergens, prices per person, piece or portion.', 'wp-catalog-commerce' ),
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
			'name'        => __( 'Classic', 'wp-catalog-commerce' ),
			'description' => __( 'Calm and warm: categories with a line under the heading, dishes in soft cards or a list, prices on the right, a search field and filters at the top.', 'wp-catalog-commerce' ),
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
		'gluten'     => __( 'Gluten', 'wp-catalog-commerce' ),
		'skalldyr'   => __( 'Crustaceans', 'wp-catalog-commerce' ),
		'egg'        => __( 'Eggs', 'wp-catalog-commerce' ),
		'fisk'       => __( 'Fish', 'wp-catalog-commerce' ),
		'peanotter'  => __( 'Peanuts', 'wp-catalog-commerce' ),
		'soya'       => __( 'Soy', 'wp-catalog-commerce' ),
		'melk'       => __( 'Milk', 'wp-catalog-commerce' ),
		'notter'     => __( 'Nuts', 'wp-catalog-commerce' ),
		'selleri'    => __( 'Celery', 'wp-catalog-commerce' ),
		'sennep'     => __( 'Mustard', 'wp-catalog-commerce' ),
		'sesam'      => __( 'Sesame seeds', 'wp-catalog-commerce' ),
		'sulfitt'    => __( 'Sulphur dioxide and sulphites', 'wp-catalog-commerce' ),
		'lupin'      => __( 'Lupin', 'wp-catalog-commerce' ),
		'blotdyr'    => __( 'Molluscs', 'wp-catalog-commerce' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'wp-catalog-commerce' ),
		'vegan'       => __( 'Vegan', 'wp-catalog-commerce' ),
		'glutenfree'  => __( 'Gluten-free', 'wp-catalog-commerce' ),
		'lactosefree' => __( 'Lactose-free', 'wp-catalog-commerce' ),
	);
}

/**
 * Highlight badges.
 */
function cmm_badges() {
	return array(
		'popular'     => __( 'Popular', 'wp-catalog-commerce' ),
		'recommended' => __( 'We recommend', 'wp-catalog-commerce' ),
		'new'         => __( 'New', 'wp-catalog-commerce' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / cover', 'wp-catalog-commerce' ),
			'suffix' => __( 'per person', 'wp-catalog-commerce' ),
			'qty'    => __( 'persons', 'wp-catalog-commerce' ),
		),
		'piece'   => array(
			'label'  => __( 'Per piece', 'wp-catalog-commerce' ),
			'suffix' => __( 'per piece', 'wp-catalog-commerce' ),
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
		),
		'portion' => array(
			'label'  => __( 'Per portion', 'wp-catalog-commerce' ),
			'suffix' => __( 'per portion', 'wp-catalog-commerce' ),
			'qty'    => __( 'portions', 'wp-catalog-commerce' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'wp-catalog-commerce' ),
			'suffix' => __( 'per kg', 'wp-catalog-commerce' ),
			'qty'    => __( 'kg', 'wp-catalog-commerce' ),
		),
		'order'   => array(
			'label'  => __( 'Fixed price (per order)', 'wp-catalog-commerce' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
		),
		'request' => array(
			'label'  => __( 'Price on request', 'wp-catalog-commerce' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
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
		return __( 'Price on request', 'wp-catalog-commerce' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'from %s', 'wp-catalog-commerce' ), $label );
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
	return apply_filters( 'wpml_translate_single_string', $value, 'WP Catalog Commerce', $name );
}

/**
 * Register a dynamic string with WPML String Translation (if active).
 *
 * @param string $name  String name.
 * @param string $value Value.
 */
function cmm_register_string( $name, $value ) {
	if ( '' !== (string) $value ) {
		do_action( 'wpml_register_single_string', 'WP Catalog Commerce', $name, $value );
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
			'rd_content_hl_color'      => __( 'Theme accent colour', 'wp-catalog-commerce' ),
			'rd_content_text_color'    => __( 'Theme text colour', 'wp-catalog-commerce' ),
			'rd_title_color'           => __( 'Theme heading colour', 'wp-catalog-commerce' ),
			'rd_content_grey_color'    => __( 'Theme light background', 'wp-catalog-commerce' ),
			'rd_content_border_color'  => __( 'Theme border', 'wp-catalog-commerce' ),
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
			array( 'color' => '#000000', 'name' => __( 'Black', 'wp-catalog-commerce' ) ),
			array( 'color' => '#444444', 'name' => __( 'Dark grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Light grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'White', 'wp-catalog-commerce' ) ),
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
		'cmm_media_title'  => __( 'Insert image', 'wp-catalog-commerce' ),
		'toolbar3'         => 'removeformat,charmap,undo,redo,fullscreen',
		'toolbar4'         => '',
		'block_formats'    => __( 'Paragraph', 'wp-catalog-commerce' ) . '=p;' . __( 'Heading 3', 'wp-catalog-commerce' ) . '=h3;' . __( 'Heading 4', 'wp-catalog-commerce' ) . '=h4;' . __( 'Heading 5', 'wp-catalog-commerce' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// wp_editor() takes it as a JSON string; wp.editor.initialize() as an array.
		'textcolor_map'    => $for_php_editor ? wp_json_encode( $map ) : $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}
