<?php
/**
 * Front-end: what does not fit together among the menu shortcodes of a page, for an administrator
 * (admin_popups()): buttons without dishes, buttons that filter while each menu has its own block,
 * a menu that does not exist. Visitors see nothing of it.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Hints {

	/**
	 * The menu choices printed on this page: [ group, menu ids of the buttons, true = they scroll (false: filter) ].
	 *
	 * @var array
	 */
	protected static $hint_choices = array();

	/**
	 * The dish blocks printed on this page: [ group (null: a whole menu, not joined to the parts), menu ids, true = all menus ].
	 *
	 * @var array
	 */
	protected static $hint_blocks = array();

	/**
	 * Remember a menu choice ([cmm_menus]).
	 *
	 * @param array $atts Attributes.
	 * @param array $top  Its menus.
	 * @param bool  $jump The buttons scroll.
	 */
	protected static function hint_choice( $atts, $top, $jump ) {
		self::$hint_choices[] = array( sanitize_key( self::att( $atts, 'group' ) ), array_map( 'intval', wp_list_pluck( $top, 'id' ) ), (bool) $jump );
	}

	/**
	 * Remember a dish block.
	 *
	 * @param array $atts  Attributes.
	 * @param array $menus The menus in it.
	 * @param bool  $all   A block of all menus (no menu given).
	 */
	protected static function hint_block( $atts, $menus, $all = false ) {
		self::$hint_blocks[] = array( isset( $atts['group'] ) ? sanitize_key( (string) $atts['group'] ) : null, array_map( 'intval', wp_list_pluck( $menus, 'id' ) ), (bool) $all );
	}

	/**
	 * “Menus now: Lunch (5), Cakes (6).” – after a note about a wrong menu id.
	 *
	 * @return string '' = no menus.
	 */
	protected static function menus_now() {
		$list = array();
		foreach ( self::visible_menus() as $id => $m ) {
			$list[] = $m['name'] . ' (' . $id . ')';
		}
		return $list ? ' ' . sprintf(
			/* translators: %s: list of menus with their ids, e.g. Lunch (5), Cakes (6) */
			__( 'Menus on the website now: %s.', 'restaurant-menu-manager' ),
			implode( ', ', $list )
		) : '';
	}

	/**
	 * What does not fit together on this page, each with the shortcode to use.
	 *
	 * @return array Texts.
	 */
	protected static function page_hints() {
		$notes = array();
		foreach ( self::$hint_choices as $choice ) {
			list( $group, $ids, $jump ) = $choice;
			$here = array(); // The menus with dishes on the page that the buttons can reach.
			$all  = false;
			foreach ( self::$hint_blocks as $block ) {
				// Scrolling finds any menu on the page; the filter only the blocks of its group.
				if ( $jump || $block[0] === $group ) {
					$here = array_merge( $here, $block[1] );
					$all  = $all || $block[2];
				}
			}
			$here = array_values( array_unique( $here ) );
			$with = array_values( array_intersect( $ids, $here ) );
			$g    = '' === $group ? '' : ' group="' . $group . '"';
			if ( ! $with ) {
				$notes[] = sprintf(
					/* translators: 1: shortcode of the menu choice, 2: shortcode of the dishes */
					__( '%1$s shows only the buttons. Add the dishes: %2$s on the same page.', 'restaurant-menu-manager' ),
					'[cmm_menus]',
					$jump ? '[cmm_dishes menu="' . $ids[0] . '"' . $g . ']' : '[cmm_dishes' . $g . ']'
				);
			} elseif ( ! $jump && ! $all ) {
				$notes[] = sprintf(
					/* translators: 1: shortcode with the menu ids, 2: shortcode of all dishes */
					__( 'The menu buttons filter, but each menu here has a block of its own. So that the buttons scroll to the menus, use %1$s. To filter, use one %2$s for all menus instead of the separate blocks.', 'restaurant-menu-manager' ),
					'[cmm_menus menus="' . implode( ',', $with ) . '"' . $g . ']',
					'[cmm_dishes' . $g . ']'
				);
			} elseif ( ! $all ) {
				$names = array();
				$shown = self::visible_menus();
				foreach ( array_diff( $ids, $here ) as $id ) {
					$names[] = ( isset( $shown[ $id ] ) ? $shown[ $id ]['name'] : '' ) . ' (' . $id . ')';
				}
				if ( $names ) {
					$notes[] = sprintf(
						/* translators: 1: list of menus with their ids, 2: shortcode of the dishes of a menu, 3: shortcode with the menu ids */
						__( 'These menu buttons have no dishes on this page: %1$s. Add %2$s for each, or leave them out: %3$s.', 'restaurant-menu-manager' ),
						implode( ', ', $names ),
						'[cmm_dishes menu="…"' . $g . ']',
						'[cmm_menus menus="' . implode( ',', $with ) . '"' . $g . ']'
					);
				}
			}
		}
		return array_values( array_unique( $notes ) );
	}
}
