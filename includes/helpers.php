<?php
/**
 * Shared helper functions.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The largest amount a price column (DECIMAL(10,2)) holds.
 */
const CMM_MAX_DECIMAL = 99999999.99;

// The helpers, by topic.
require_once __DIR__ . '/helpers/defaults.php';
require_once __DIR__ . '/helpers/core.php';
require_once __DIR__ . '/helpers/format.php';
require_once __DIR__ . '/helpers/features.php';
require_once __DIR__ . '/helpers/fonts.php';
require_once __DIR__ . '/helpers/devices.php';
require_once __DIR__ . '/helpers/boxes.php';
require_once __DIR__ . '/helpers/colors.php';
require_once __DIR__ . '/helpers/looks-nav.php';
require_once __DIR__ . '/helpers/looks-tabs-search.php';
require_once __DIR__ . '/helpers/looks-menus.php';
require_once __DIR__ . '/helpers/looks-menu-tiles.php';
require_once __DIR__ . '/helpers/looks-categories.php';
require_once __DIR__ . '/helpers/looks-dishes.php';
require_once __DIR__ . '/helpers/looks-dish-window.php';
require_once __DIR__ . '/helpers/looks-complex.php';
require_once __DIR__ . '/helpers/looks-buttons-cart.php';
