<?php
/**
 * WPBakery's vc_map(), remembering the element it was given.
 *
 * @package CateringMenuManager
 */

if ( ! function_exists( 'vc_map' ) ) {
	/**
	 * Register an element.
	 *
	 * @param array $element Element.
	 */
	function vc_map( $element ) {
		if ( 'catalog_commerce' === $element['base'] ) {
			$GLOBALS['rmm_vc_element'] = $element;
		}
		$GLOBALS['rmm_vc_elements'][ $element['base'] ] = $element;
	}
}

/**
 * The element given to vc_map().
 *
 * @return array
 */
function rmm_vc_mapped() {
	return isset( $GLOBALS['rmm_vc_element'] ) ? $GLOBALS['rmm_vc_element'] : array();
}

/**
 * All the elements given to vc_map(): base => element.
 *
 * @return array
 */
function rmm_vc_all() {
	return isset( $GLOBALS['rmm_vc_elements'] ) ? $GLOBALS['rmm_vc_elements'] : array();
}
