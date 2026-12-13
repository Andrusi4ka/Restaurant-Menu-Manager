<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: prices and the design (colours, fonts, shape) (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_basics() {
	return array(
		// Prices.
		'currency'          => 'kr',
		'currency_position' => 'after', // after | before | dash.
		'decimals'          => 0,
		// Design (see cmm_designs()).
		'design'            => 'classic',
		'accent_color'      => '#b5651d',
		'text_color'        => '#222222',
		'muted_color'       => '#6b6b6b',
		'bg_color'          => '', // Under the menu: '' = the page's own (the cart, the dish window, the search bar: white).
		'card_color'        => '#f5f5f5', // Neutral (before 2026-12-13: #faf7f2).
		'line_color'        => '', // The lines and thin borders ('' = rgba(0,0,0,0.1), as now): cmm_line_color().
		'font_family'       => 'inherit', // See cmm_font_stack().
		'heading_font'      => 'inherit',
		'google_fonts'      => array(), // The chosen Google fonts: family => [ category, weights ] (cmm_google_font()).
		'font_size'         => array( 'd' => '16', 't' => '', 'm' => '' ), // Base size on each screen, px ('' on a tablet / phone: as the larger screen).
		'radius'            => 10,
		'default_layout'    => 'list', // grid | list ('compact', from before: list, lines, no pictures).
	);
}
