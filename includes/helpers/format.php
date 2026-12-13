<?php
/**
 * Shared helpers: allergens, diets, units, money and reading typed values.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The 14 EU allergens (Norwegian labels, translatable).
 */
function cmm_allergens() {
	return array(
		'gluten'     => __( 'Gluten', 'restaurant-menu-manager' ),
		'skalldyr'   => __( 'Crustaceans', 'restaurant-menu-manager' ),
		'egg'        => __( 'Eggs', 'restaurant-menu-manager' ),
		'fisk'       => __( 'Fish', 'restaurant-menu-manager' ),
		'peanotter'  => __( 'Peanuts', 'restaurant-menu-manager' ),
		'soya'       => __( 'Soy', 'restaurant-menu-manager' ),
		'melk'       => __( 'Milk', 'restaurant-menu-manager' ),
		'notter'     => __( 'Nuts', 'restaurant-menu-manager' ),
		'selleri'    => __( 'Celery', 'restaurant-menu-manager' ),
		'sennep'     => __( 'Mustard', 'restaurant-menu-manager' ),
		'sesam'      => __( 'Sesame seeds', 'restaurant-menu-manager' ),
		'sulfitt'    => __( 'Sulphur dioxide and sulphites', 'restaurant-menu-manager' ),
		'lupin'      => __( 'Lupin', 'restaurant-menu-manager' ),
		'blotdyr'    => __( 'Molluscs', 'restaurant-menu-manager' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'restaurant-menu-manager' ),
		'vegan'       => __( 'Vegan', 'restaurant-menu-manager' ),
		'glutenfree'  => __( 'Gluten-free', 'restaurant-menu-manager' ),
		'lactosefree' => __( 'Lactose-free', 'restaurant-menu-manager' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / cover', 'restaurant-menu-manager' ),
			'suffix' => __( 'per person', 'restaurant-menu-manager' ),
			'qty'    => __( 'persons', 'restaurant-menu-manager' ),
		),
		'piece'   => array(
			'label'  => __( 'Per piece', 'restaurant-menu-manager' ),
			'suffix' => __( 'per piece', 'restaurant-menu-manager' ),
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
		),
		'portion' => array(
			'label'  => __( 'Per portion', 'restaurant-menu-manager' ),
			'suffix' => __( 'per portion', 'restaurant-menu-manager' ),
			'qty'    => __( 'portions', 'restaurant-menu-manager' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'restaurant-menu-manager' ),
			'suffix' => __( 'per kg', 'restaurant-menu-manager' ),
			'qty'    => __( 'kg', 'restaurant-menu-manager' ),
		),
		'order'   => array(
			'label'  => __( 'Fixed price (per order)', 'restaurant-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
		),
		'request' => array(
			'label'  => __( 'Price on request', 'restaurant-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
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
		return __( 'Price on request', 'restaurant-menu-manager' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'from %s', 'restaurant-menu-manager' ), $label );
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
		$value = (string) $value;
	}
	if ( ! is_scalar( $value ) ) {
		return null;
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
	// The price columns are DECIMAL(10,2): a larger number would not be saved at all.
	return max( -CMM_MAX_DECIMAL, min( CMM_MAX_DECIMAL, round( (float) $value, 2 ) ) );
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
	$out = array();
	foreach ( (array) $value as $v ) {
		// A whole positive number only: absint() would turn "-5" into 5, another id.
		if ( is_int( $v ) ? $v > 0 : ( is_string( $v ) && ctype_digit( trim( $v ) ) && (int) $v > 0 ) ) {
			$out[] = (int) $v;
		}
	}
	return array_values( array_unique( $out ) );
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
 * Where the search looks (Settings → Appearance → Search).
 *
 * @return array key => label.
 */
function cmm_search_fields() {
	return array(
		'name'        => __( 'Name of the dish', 'restaurant-menu-manager' ),
		'ingredients' => __( 'Ingredients', 'restaurant-menu-manager' ),
		'description' => __( 'Description', 'restaurant-menu-manager' ),
		'category'    => __( 'Category', 'restaurant-menu-manager' ),
		'allergens'   => __( 'Allergens', 'restaurant-menu-manager' ),
	);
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
