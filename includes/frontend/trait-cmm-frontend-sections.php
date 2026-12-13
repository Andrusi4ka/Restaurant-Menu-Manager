<?php
/**
 * Frontend: the sections of a menu – its categories with their dishes and sub-categories, as on the website.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Sections {

	/**
	 * A complex menu (fixed price) shows what the set contains as one list:
	 * all dishes of the sections, in their order, in one section without a
	 * category (category['flat'] = true).
	 *
	 * @param array $sections Sections from sections().
	 * @return array
	 */
	public static function flat_section( $sections ) {
		if ( ! $sections ) {
			return $sections;
		}
		$all = array();
		foreach ( $sections as $sec ) {
			$all = array_merge( $all, $sec['dishes'] );
			foreach ( $sec['children'] as $child ) {
				$all = array_merge( $all, $child['dishes'] );
			}
		}
		return array(
			array(
				'category' => array(
					'id'          => 0,
					'name'        => '',
					'slug'        => 'meny',
					'description' => '',
					'image_id'    => 0,
					'flat'        => true,
				),
				'dishes'   => $all,
				'children' => array(),
			),
		);
	}

	/**
	 * Group catalogue dishes into the category tree.
	 *
	 * @param array $menu      Menu.
	 * @param array $catalogue Catalogue.
	 * @return array Sections: [ category, dishes[], children[ [category, dishes[]] ] ].
	 */
	public static function sections( $menu, $catalogue ) {
		$by_cat = array();
		foreach ( $catalogue as $d ) {
			$by_cat[ $d['category_id'] ][] = $d;
		}
		foreach ( $by_cat as &$list ) {
			usort(
				$list,
				static function ( $a, $b ) {
					return $a['sort_order'] === $b['sort_order'] ? $a['id'] - $b['id'] : $a['sort_order'] - $b['sort_order'];
				}
			);
		}
		unset( $list );

		$tree     = CMM_DB::category_tree();
		$known    = array();
		$sections = array();
		$top      = null;
		foreach ( $tree as $c ) {
			$known[ $c['id'] ] = true;
			if ( $c['is_hidden'] ) {
				continue;
			}
			if ( 0 === $c['depth'] ) {
				if ( $top && ( $top['dishes'] || $top['children'] ) ) {
					$sections[] = $top;
				}
				$top = array(
					'category' => $c,
					'dishes'   => isset( $by_cat[ $c['id'] ] ) ? $by_cat[ $c['id'] ] : array(),
					'children' => array(),
				);
			} elseif ( $top && $c['parent_id'] === $top['category']['id'] && ! empty( $by_cat[ $c['id'] ] ) ) {
				$top['children'][] = array(
					'category' => $c,
					'dishes'   => $by_cat[ $c['id'] ],
				);
			}
		}
		if ( $top && ( $top['dishes'] || $top['children'] ) ) {
			$sections[] = $top;
		}
		// Dishes without (known) category.
		$other = array();
		foreach ( $by_cat as $cid => $list ) {
			if ( ! $cid || ! isset( $known[ $cid ] ) ) {
				$other = array_merge( $other, $list );
			}
		}
		if ( $other ) {
			$sections[] = array(
				'category' => array(
					'id'          => 0,
					'name'        => __( 'Other', 'restaurant-menu-manager' ),
					'slug'        => 'annet',
					'description' => '',
				),
				'dishes'   => $other,
				'children' => array(),
			);
		}
		return $sections;
	}

	/**
	 * The number of each category in the whole menu (Appearance → Categories → Name: “N° 01” over it).
	 *
	 * @param array $all_secs sections().
	 * @return array Category id => number.
	 */
	protected static function cat_numbers( $all_secs ) {
		$cat_nums = array();
	foreach ( $all_secs as $i => $sec ) {
		$cat_nums[ (int) $sec['category']['id'] ] = $i + 1;
	}
		return $cat_nums;
	}
}
