<?php
/**
 * Admin screens.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'menu_action', 'cancel_schedule', 'save_group', 'delete_group', 'save_settings' ) as $a ) {
			add_action( 'admin_post_cmm_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( CMM_FILE ), array( __CLASS__, 'action_links' ) );
		// The page no longer exists, so WordPress stops at "not allowed" before admin_init.
		add_action( 'admin_page_access_denied', array( __CLASS__, 'old_import_page' ) );
	}

	/**
	 * Import / export used to be its own page: send old links to Settings
	 * (or to the dishes for those who may not see Settings).
	 */
	public static function old_import_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'cmm-import' === $_GET['page'] ) {
			wp_safe_redirect( admin_url( cmm_can_manage_settings() ? 'admin.php?page=cmm-settings#cmm-tab-import' : 'admin.php?page=cmm' ) );
			exit;
		}
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cmm' ) ) . '">' . esc_html__( 'Open menu management', 'restaurant-menu-manager' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$cap = 'cmm_manage_menu';

		add_menu_page( __( 'Menu Manager', 'restaurant-menu-manager' ), __( 'Menu Manager', 'restaurant-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ), 'dashicons-food', 26 );
		add_submenu_page( 'cmm', __( 'Dishes and categories', 'restaurant-menu-manager' ), __( 'Dishes and categories', 'restaurant-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ) );
		add_submenu_page( 'cmm', __( 'Menus', 'restaurant-menu-manager' ), __( 'Menus', 'restaurant-menu-manager' ), $cap, 'cmm-menus', array( __CLASS__, 'page_menus' ) );
		add_submenu_page( 'cmm', __( 'Prices', 'restaurant-menu-manager' ), __( 'Prices', 'restaurant-menu-manager' ), $cap, 'cmm-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'cmm', __( 'Settings', 'restaurant-menu-manager' ), __( 'Settings', 'restaurant-menu-manager' ), current_user_can( 'cmm_manage_settings' ) ? 'cmm_manage_settings' : 'manage_options', 'cmm-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Assets.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( 0 !== strpos( $page, 'cmm' ) ) {
			return;
		}
		wp_enqueue_style( 'cmm-admin', CMM_URL . 'assets/admin.css', array(), cmm_asset_ver( 'admin.css' ) );
		wp_enqueue_script( 'cmm-admin-common', CMM_URL . 'assets/admin-common.js', array(), cmm_asset_ver( 'admin-common.js' ), true );

		if ( 'cmm-settings' === $page ) {
			// Settings → Appearance → Cart → Icon: own picture for the cart icon.
			wp_enqueue_media();
			wp_enqueue_script( 'cmm-admin-cart', CMM_URL . 'assets/admin-cart.js', array( 'jquery' ), cmm_asset_ver( 'admin-cart.js' ), true );
			wp_localize_script(
				'cmm-admin-cart',
				'CMM_CARTSET',
				array(
					'title'  => __( 'Picture for the cart icon', 'restaurant-menu-manager' ),
					'button' => __( 'Use this picture', 'restaurant-menu-manager' ),
					'pickTitle' => __( 'Choose a picture', 'restaurant-menu-manager' ),
					'addPhoto'    => __( 'Add photo', 'restaurant-menu-manager' ),
					'changePhoto' => __( 'Change photo', 'restaurant-menu-manager' ),
				)
			);
			// Pickr 1.9.1 (MIT) – the same colour picker as WP Swiper.
			wp_enqueue_style( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/classic.min.css', array(), '1.9.1' );
			wp_enqueue_script( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/pickr.min.js', array(), '1.9.1', true );
			wp_enqueue_script( 'cmm-admin-colors', CMM_URL . 'assets/admin-colors.js', array( 'jquery', 'cmm-pickr' ), cmm_asset_ver( 'admin-colors.js' ), true );
			// Settings → Appearance: the preview on the right (CMM_Preview).
			wp_enqueue_script( 'cmm-admin-preview', CMM_URL . 'assets/admin-preview.js', array( 'jquery', 'cmm-admin-common' ), cmm_asset_ver( 'admin-preview.js' ), true );
			wp_localize_script(
				'cmm-admin-colors',
				'CMM_COLORS',
				array(
					'palette' => cmm_palette(),
					'i18n'    => array(
						'ui:dialog'       => __( 'Colour picker', 'restaurant-menu-manager' ),
						'btn:toggle'      => __( 'Choose colour', 'restaurant-menu-manager' ),
						'btn:swatch'      => __( 'Colour', 'restaurant-menu-manager' ),
						'btn:cancel'      => __( 'Cancel', 'restaurant-menu-manager' ),
						'aria:btn:cancel' => __( 'Back to the colour it had when opened', 'restaurant-menu-manager' ),
						'aria:input'      => __( 'Colour code', 'restaurant-menu-manager' ),
						'aria:palette'    => __( 'Colour and brightness', 'restaurant-menu-manager' ),
						'aria:hue'        => __( 'Hue', 'restaurant-menu-manager' ),
						'default'         => __( 'Default', 'restaurant-menu-manager' ),
						'defaultLabel'    => __( 'Back to the default colour', 'restaurant-menu-manager' ),
						'eyedropper'      => __( 'Pick a colour from the screen', 'restaurant-menu-manager' ),
					),
				)
			);
		}

		// Prices: the change shown while it is set, all prices at once, undo (admin-prices.js).
		if ( 'cmm-prices' === $page ) {
			$s = cmm_settings();
			wp_enqueue_script( 'cmm-admin-prices', CMM_URL . 'assets/admin-prices.js', array( 'wp-api-fetch' ), cmm_asset_ver( 'admin-prices.js' ), true );
			wp_localize_script(
				'cmm-admin-prices',
				'CMM_PRICES',
				array(
					'data'     => CMM_REST::prices_data_array(),
					'cats'     => array_map(
						static function ( $c ) {
							return array( 'id' => $c['id'], 'name' => $c['name'], 'depth' => $c['depth'] );
						},
						CMM_DB::category_tree()
					),
					'money'    => array(
						'currency' => $s['currency'],
						'position' => $s['currency_position'],
						'decimals' => (int) $s['decimals'],
					),
					'i18n'     => array(
						'dish'        => __( 'Dish', 'restaurant-menu-manager' ),
						'now'         => __( 'Price now', 'restaurant-menu-manager' ),
						'new'         => __( 'New price', 'restaurant-menu-manager' ),
						'price'       => __( 'Price', 'restaurant-menu-manager' ),
						'unit'        => __( 'Price applies to', 'restaurant-menu-manager' ),
						'all'         => __( 'All', 'restaurant-menu-manager' ),
						'include'     => __( 'Change this one', 'restaurant-menu-manager' ),
						/* translators: %s: name of the price group. */
						'fromGroup'   => __( 'The price comes from the group “%s”', 'restaurant-menu-manager' ),
						'groupRow'    => __( 'Price group', 'restaurant-menu-manager' ),
						'typed'       => __( 'Typed by hand', 'restaurant-menu-manager' ),
						'noRows'      => __( 'No dishes with a price were found in the selection.', 'restaurant-menu-manager' ),
						'enterValue'  => __( 'Enter how much, and the new prices show here at once.', 'restaurant-menu-manager' ),
						/* translators: %d: number of prices. */
						'sum'         => __( 'Prices that change: %d', 'restaurant-menu-manager' ),
						'applyNow'    => __( 'Change the prices now', 'restaurant-menu-manager' ),
						/* translators: %d: number of prices. */
						'confirmNow'  => __( 'Change %d prices now?', 'restaurant-menu-manager' ),
						/* translators: 1: what was changed, 2: date and time. */
						'last'        => __( 'Last change: %1$s (%2$s)', 'restaurant-menu-manager' ),
						'confirmUndo' => __( 'Put the prices back as they were before this change?', 'restaurant-menu-manager' ),
						'unsaved'     => __( 'The prices you changed are not saved yet.', 'restaurant-menu-manager' ),
						'noMatch'     => __( 'Nothing found.', 'restaurant-menu-manager' ),
						'other'       => __( 'Other', 'restaurant-menu-manager' ),
						'onRequest'   => __( 'Price on request', 'restaurant-menu-manager' ),
					),
				)
			);
		}

		// Dishes page and menus page: the same app (dish, category and menu windows).
		if ( 'cmm' === $page || 'cmm-menus' === $page ) {
			wp_enqueue_media();
			wp_enqueue_editor();
			wp_enqueue_script( 'cmm-admin', CMM_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-droppable', 'wp-api-fetch' ), cmm_asset_ver( 'admin.js' ), true );
			$s = cmm_settings();
			wp_localize_script(
				'cmm-admin',
				'CMM_ADMIN',
				array(
					'allergens'  => cmm_allergens(),
					'diets'      => cmm_diets(),
					'units'      => array_map(
						static function ( $u ) {
							return $u['label'];
						},
						cmm_units()
					),
					'currency'   => $s['currency'],
					'currencyBefore' => 'before' === $s['currency_position'],
					// Settings → General → Features: off – its fields hidden in the windows (their values kept).
					'feat'       => array_map( 'cmm_feature', array_combine( array_keys( cmm_features() ), array_keys( cmm_features() ) ) ),
					// Settings → General → Dish fields / Menu fields: must be filled in (checked again by the server).
					'req'        => array_map( 'cmm_required', array_combine( cmm_required_keys(), cmm_required_keys() ) ),
					'page'       => $page,
					'previewUrl' => add_query_arg( 'cmm_preview', '__ID__', home_url( '/' ) ),
					'menusUrl'   => admin_url( 'admin.php?page=cmm-menus' ),
					'dishesUrl'  => admin_url( 'admin.php?page=cmm' ),
					// Menu window: “Export to Excel” (+ &menu=ID) and “Import from Excel”.
					'exportUrl'   => wp_nonce_url( admin_url( 'admin-post.php?action=cmm_export' ), 'cmm_export' ),
					'importUrl'   => admin_url( 'admin-post.php' ),
					'importNonce' => wp_create_nonce( 'cmm_import' ),
					// The data of the page given with it (no waiting for requests).
					'initial'     => CMM_REST::admin_data_array(),
					'menusFull'   => 'cmm-menus' === $page ? CMM_REST::menus_full() : null,
					'editor'     => cmm_editor_tinymce(),
					'i18n'       => self::js_strings(),
				)
			);
		}
	}

	/**
	 * Strings for the dishes app.
	 */
	protected static function js_strings() {
		return array(
			'allDishes'      => __( 'All dishes', 'restaurant-menu-manager' ),
			'noCategory'     => __( 'No category', 'restaurant-menu-manager' ),
			'newCategory'    => __( 'New category', 'restaurant-menu-manager' ),
			'newSubcategoryTitle' => __( 'New subcategory', 'restaurant-menu-manager' ),
			'create'         => __( 'Create', 'restaurant-menu-manager' ),
			'catExample'     => __( 'E.g. Coffee', 'restaurant-menu-manager' ),
			'newSubcategory' => __( 'Subcategory', 'restaurant-menu-manager' ),
			'editCategory'   => __( 'Edit', 'restaurant-menu-manager' ),
			'newDish'        => __( 'New dish', 'restaurant-menu-manager' ),
			'dishExample'    => __( 'E.g. Cappuccino', 'restaurant-menu-manager' ),
			'newDishHint'    => __( 'Labels, recommendations and the rest can be added later under “Advanced settings”.', 'restaurant-menu-manager' ),
			'diet'           => __( 'Diet', 'restaurant-menu-manager' ),
			'ingredientsExample' => __( 'E.g. espresso, milk foam', 'restaurant-menu-manager' ),
			'saving'         => __( 'Saving…', 'restaurant-menu-manager' ),
			'saved'          => __( 'All changes are saved', 'restaurant-menu-manager' ),
			'saveError'      => __( 'Could not save. Check your internet connection and try again.', 'restaurant-menu-manager' ),
			'loading'        => __( 'Loading…', 'restaurant-menu-manager' ),
			'colDrag'        => __( 'Move', 'restaurant-menu-manager' ),
			'colImage'       => __( 'Image', 'restaurant-menu-manager' ),
			'colName'        => __( 'Dish name', 'restaurant-menu-manager' ),
			'colDesc'        => __( 'Description', 'restaurant-menu-manager' ),
			'colPrice'       => __( 'Price (kr)', 'restaurant-menu-manager' ),
			'colUnit'        => __( 'Price applies to', 'restaurant-menu-manager' ),
			'colAllergens'   => __( 'Allergens', 'restaurant-menu-manager' ),
			'allergenUrl'    => 'https://lovdata.no/dokument/SF/forskrift/2014-11-28-1497',
			'allergenLink'   => __( 'Read on Lovdata', 'restaurant-menu-manager' ),
			'newTab'         => __( '(opens in a new tab)', 'restaurant-menu-manager' ),
			'menuImage'      => __( 'Picture of the menu (when the menus are shown as pictures)', 'restaurant-menu-manager' ),
			'allergenHint'   => __( 'The 14 allergens required by EU Regulation 1169/2011.', 'restaurant-menu-manager' ),
			'colTags'        => __( 'Labels', 'restaurant-menu-manager' ),
			'colVisible'     => __( 'Visible', 'restaurant-menu-manager' ),
			'colActions'     => __( 'Actions', 'restaurant-menu-manager' ),
			'visible'        => __( 'Visible', 'restaurant-menu-manager' ),
			'hidden'         => __( 'Hidden', 'restaurant-menu-manager' ),
			'copy'           => __( 'Clone', 'restaurant-menu-manager' ),
			'delete'         => __( 'Delete', 'restaurant-menu-manager' ),
			'none'           => __( 'None', 'restaurant-menu-manager' ),
			'close'          => __( 'Close', 'restaurant-menu-manager' ),
			'save'           => __( 'Save', 'restaurant-menu-manager' ),
			'cancel'         => __( 'Cancel', 'restaurant-menu-manager' ),
			/* translators: %s: dish name. */
			'confirmDelete'  => __( 'Delete “%s”? This cannot be undone. You can hide the dish instead.', 'restaurant-menu-manager' ),
			/* translators: %s: category name. */
			'confirmDelCat'  => __( 'Delete the category “%s”? The dishes in it are not deleted, they move up one level.', 'restaurant-menu-manager' ),
			'emptyList'      => __( 'No dishes here yet. Click “+ New dish” to add one.', 'restaurant-menu-manager' ),
			'noResults'      => __( 'No dishes match your search.', 'restaurant-menu-manager' ),
			/* translators: %s: the search words. */
			'searchResults'  => __( 'Search results for “%s”', 'restaurant-menu-manager' ),
			'dragHint'       => __( 'Drag ⠿ to change the order, or onto a category on the left to move the dish.', 'restaurant-menu-manager' ),
			'priceGroup'     => __( 'Price group', 'restaurant-menu-manager' ),
			/* translators: %s: price group name. */
			'usesGroup'      => __( 'Uses price group: %s', 'restaurant-menu-manager' ),
			'editDish'       => __( 'Edit dish', 'restaurant-menu-manager' ),
			'editCat'        => __( 'Edit category', 'restaurant-menu-manager' ),
			'name'           => __( 'Name', 'restaurant-menu-manager' ),
			'category'       => __( 'Category', 'restaurant-menu-manager' ),
			'parent'         => __( 'Place inside another category', 'restaurant-menu-manager' ),
			'topLevel'       => __( '— No, this is a main category —', 'restaurant-menu-manager' ),
			'parentHasKids'  => __( 'A category with subcategories stays a main category.', 'restaurant-menu-manager' ),
			'description'    => __( 'Description', 'restaurant-menu-manager' ),
			'ingredients'    => __( 'Ingredients', 'restaurant-menu-manager' ),
			'price'          => __( 'Price', 'restaurant-menu-manager' ),
			'unit'           => __( 'Price applies to', 'restaurant-menu-manager' ),
			'priceFrom'      => __( 'Show as “from” price', 'restaurant-menu-manager' ),
			'minQty'         => __( 'Minimum quantity (e.g. at least 10 persons)', 'restaurant-menu-manager' ),
			'image'          => __( 'Image', 'restaurant-menu-manager' ),
			'chooseImage'    => __( 'Choose image', 'restaurant-menu-manager' ),
			'removeImage'    => __( 'Remove image', 'restaurant-menu-manager' ),
			'addPhoto'       => __( 'Add photo', 'restaurant-menu-manager' ),
			'advanced'       => __( 'Advanced settings', 'restaurant-menu-manager' ),
			'changeImage'    => __( 'Change photo', 'restaurant-menu-manager' ),
			'season'         => __( 'Season (optional) – the dish is shown only in this period', 'restaurant-menu-manager' ),
			'from'           => __( 'From', 'restaurant-menu-manager' ),
			'to'             => __( 'To', 'restaurant-menu-manager' ),
			'showOnSite'     => __( 'Show on the website', 'restaurant-menu-manager' ),
			'addons'         => __( 'Add-ons and extras', 'restaurant-menu-manager' ),
			'addonsHelp'     => __( 'The customer can tick these when the dish is chosen.', 'restaurant-menu-manager' ),
			'addonName'      => __( 'Name (e.g. Extra sauce)', 'restaurant-menu-manager' ),
			'addonPrice'     => __( 'Price', 'restaurant-menu-manager' ),
			'perUnit'        => __( 'per person/piece', 'restaurant-menu-manager' ),
			'perOrder'       => __( 'per order', 'restaurant-menu-manager' ),
			'addAddon'       => __( 'Add add-on', 'restaurant-menu-manager' ),
			'recommend'      => __( 'Recommend together with this one (upsell)', 'restaurant-menu-manager' ),
			'recommendHelp'  => __( 'When the customer chooses this one, we suggest these dishes.', 'restaurant-menu-manager' ),
			'recommendCat'   => __( 'Recommend when the customer chooses something from this category', 'restaurant-menu-manager' ),
			'filter'         => __( 'Search…', 'restaurant-menu-manager' ),
			'inMenus'        => __( 'Shown in these menus', 'restaurant-menu-manager' ),
			'noMenus'        => __( 'You have no menus yet. Create one under “Menus”.', 'restaurant-menu-manager' ),
			'history'        => __( 'Price history', 'restaurant-menu-manager' ),
			'noHistory'      => __( 'No price changes recorded.', 'restaurant-menu-manager' ),
			'schedule'       => __( 'Schedule a new price', 'restaurant-menu-manager' ),
			'scheduleHelp'   => __( 'The price changes automatically on the chosen date and time.', 'restaurant-menu-manager' ),
			'newPrice'       => __( 'New price', 'restaurant-menu-manager' ),
			'date'           => __( 'Date', 'restaurant-menu-manager' ),
			'time'           => __( 'Time', 'restaurant-menu-manager' ),
			'planned'        => __( 'Scheduled changes', 'restaurant-menu-manager' ),
			'who'            => __( 'Changed by', 'restaurant-menu-manager' ),
			'old'            => __( 'Before', 'restaurant-menu-manager' ),
			'new'            => __( 'After', 'restaurant-menu-manager' ),
			'source'         => __( 'How', 'restaurant-menu-manager' ),
			'scheduled'      => __( 'The price change is scheduled.', 'restaurant-menu-manager' ),
			'preview'        => __( 'Preview menu', 'restaurant-menu-manager' ),
			'groupNone'      => __( '— Own price —', 'restaurant-menu-manager' ),
			'groupHelp'      => __( 'Dishes in a price group share one price. Groups are edited under “Prices”.', 'restaurant-menu-manager' ),
			/* translators: %s: category name. */
			'moved'          => __( 'The dish has been moved to “%s”.', 'restaurant-menu-manager' ),
			'dishes'         => __( 'dishes', 'restaurant-menu-manager' ),
			'hiddenTag'      => __( 'hidden', 'restaurant-menu-manager' ),
			// Menu window (menus page).
			'newMenu'        => __( 'New menu', 'restaurant-menu-manager' ),
			/* translators: %s: menu */
			'editMenu'       => __( 'Edit menu: %s', 'restaurant-menu-manager' ),
			'menuStatusHint' => __( 'When it is off, the menu is not shown on the website.', 'restaurant-menu-manager' ),
			'menuName'       => __( 'Menu name', 'restaurant-menu-manager' ),
			'menuExample'    => __( 'E.g. Confirmation menu', 'restaurant-menu-manager' ),
			'menuIntro'      => __( 'Short text shown above the menu (optional)', 'restaurant-menu-manager' ),
			'menuIntroReq'   => __( 'Short text shown above the menu', 'restaurant-menu-manager' ),
			/* translators: %s: names of the fields, comma-separated. */
			'fillIn'         => __( 'Fill in: %s', 'restaurant-menu-manager' ),
			'insideMenu'     => __( 'Show inside the menu', 'restaurant-menu-manager' ),
			'ownMenu'        => __( '— No, a menu of its own —', 'restaurant-menu-manager' ),
			'insideMenuHint' => __( 'E.g. complex breakfasts inside the menu “Breakfasts”: they are shown under its own dishes.', 'restaurant-menu-manager' ),
			'insideMenuHasKids' => __( 'Other menus are shown inside this menu, so it stays a menu of its own.', 'restaurant-menu-manager' ),
			'complexHasKids' => __( 'Other menus are shown inside this menu, so it cannot be a complex menu.', 'restaurant-menu-manager' ),
			'complexMenu'    => __( 'Complex menu', 'restaurant-menu-manager' ),
			'complexHint'    => __( 'One set of dishes for a price per person. On the website the dishes are one list, without categories and own prices.', 'restaurant-menu-manager' ),
			'pricePerson'    => __( 'Price per person', 'restaurant-menu-manager' ),
			'minPersons'     => __( 'Minimum number of persons (0 = no limit)', 'restaurant-menu-manager' ),
			'choice'         => __( 'Choice of dishes', 'restaurant-menu-manager' ),
			'choiceHint'     => __( 'Empty: a set menu (all its dishes). For a menu the customer puts together: one line per number of dishes with its price per person, e.g. “7 = 440”. The customer then chooses that many of the dishes of the menu; the price per person above is the lowest of them.', 'restaurant-menu-manager' ),
			'menuDishes'     => __( 'Which dishes are included?', 'restaurant-menu-manager' ),
			'menuDishesHint' => __( 'Tick the dishes. An own price applies in this menu only.', 'restaurant-menu-manager' ),
			'findDish'       => __( 'Find dish…', 'restaurant-menu-manager' ),
			'noDishesYet'    => __( 'You have no dishes yet.', 'restaurant-menu-manager' ),
			'addDishes'      => __( 'Add dishes', 'restaurant-menu-manager' ),
			'ownPrice'       => __( 'Own price', 'restaurant-menu-manager' ),
			'ownPriceLabel'  => __( 'Own price in this menu', 'restaurant-menu-manager' ),
			'menuSeason'     => __( 'Season (optional)', 'restaurant-menu-manager' ),
			'seasonHint'     => __( 'E.g. a Christmas menu. Leave empty to show it all year.', 'restaurant-menu-manager' ),
			'fromDate'       => __( 'From date', 'restaurant-menu-manager' ),
			'toDate'         => __( 'To date', 'restaurant-menu-manager' ),
			'saveMenu'       => __( 'Save menu', 'restaurant-menu-manager' ),
			'menuNotFound'   => __( 'Menu not found.', 'restaurant-menu-manager' ),
			/* translators: %s: menu */
			'confirmDelMenu' => __( 'Delete the menu “%s”? The dishes are not deleted.', 'restaurant-menu-manager' ),
			'exportExcel'    => __( 'Export to Excel', 'restaurant-menu-manager' ),
			'importExcel'    => __( 'Import from Excel', 'restaurant-menu-manager' ),
			'saveFirst'      => __( 'Save the changes first', 'restaurant-menu-manager' ),
			'loseChanges'    => __( 'The changes in the menu are not saved and will be lost. Continue?', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * Redirect back with a message code.
	 *
	 * @param string $url URL.
	 * @param string $msg Message key.
	 */
	protected static function back( $url, $msg, $fragment = '' ) {
		wp_safe_redirect( add_query_arg( 'cmm_msg', $msg, $url ) . ( $fragment ? '#' . $fragment : '' ) );
		exit;
	}

	/**
	 * Show message from query.
	 */
	protected static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg      = isset( $_GET['cmm_msg'] ) ? sanitize_key( $_GET['cmm_msg'] ) : '';
		$messages = array(
			'saved'          => __( 'The changes are saved.', 'restaurant-menu-manager' ),
			'deleted'        => __( 'Deleted.', 'restaurant-menu-manager' ),
			'copied'         => __( 'The copy has been made. It is saved as a draft.', 'restaurant-menu-manager' ),
			'cancelled'      => __( 'The scheduled change has been cancelled.', 'restaurant-menu-manager' ),
			'invalid'        => __( 'Something is missing. Check the fields and try again.', 'restaurant-menu-manager' ),
			'fieldadded'     => __( 'The settings are saved. The field “Order” has been added to the order form – you can rename or move it in WPForms.', 'restaurant-menu-manager' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			$type = 'invalid' === $msg ? 'error' : 'success';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible cmm-notice"><p>' . esc_html( $messages[ $msg ] ) . '</p></div>';
		}
	}

	/**
	 * Check capability + nonce for admin-post handlers.
	 *
	 * @param string $action Nonce action.
	 * @param string $cap    Capability.
	 */
	protected static function guard( $action, $cap = 'cmm_manage_menu' ) {
		if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( $action );
	}

	/* =====================================================================
	 * Dishes (JS app shell)
	 * =================================================================== */

	public static function page_dishes() {
		// Nothing yet: only the start block (admin.js keeps this in step afterwards).
		$start = ! CMM_DB::categories() && ! CMM_DB::dishes();
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Dishes and categories', 'restaurant-menu-manager' ); ?></h1>
			<div class="cmm-start" id="cmm-start"<?php echo $start ? '' : ' hidden'; ?>>
				<span class="dashicons dashicons-food cmm-start__icon" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Start with your first category', 'restaurant-menu-manager' ); ?></h2>
				<p><?php esc_html_e( 'Categories are the sections of your menu, e.g. “Coffee” or “Breakfast”. Create the first one.', 'restaurant-menu-manager' ); ?></p>
				<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-start-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Create a menu category', 'restaurant-menu-manager' ); ?></button>
			</div>
			<p class="cmm-lead" id="cmm-lead"<?php echo $start ? ' hidden' : ''; ?>><?php esc_html_e( 'Click a dish to see and change all its details.', 'restaurant-menu-manager' ); ?></p>
			<div id="cmm-app" class="cmm-app"<?php echo $start ? ' hidden' : ''; ?>>
				<div class="cmm-toolbar">
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-add-dish"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New dish', 'restaurant-menu-manager' ); ?></button>
					<span class="cmm-status" id="cmm-status" aria-live="polite"></span>
					<form class="cmm-searchbox" id="cmm-search-form" role="search">
						<label class="screen-reader-text" for="cmm-search"><?php esc_html_e( 'Search the whole menu', 'restaurant-menu-manager' ); ?></label>
						<input type="search" id="cmm-search" class="cmm-search" placeholder="<?php esc_attr_e( 'Search the whole menu…', 'restaurant-menu-manager' ); ?>">
						<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big cmm-searchbox__btn"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Search', 'restaurant-menu-manager' ); ?></button>
					</form>
				</div>
				<div class="cmm-layout">
					<aside class="cmm-cats">
						<h2><?php esc_html_e( 'Categories', 'restaurant-menu-manager' ); ?></h2>
						<div id="cmm-cat-tree" class="cmm-cat-tree"><?php esc_html_e( 'Loading…', 'restaurant-menu-manager' ); ?></div>
						<button type="button" class="cmm-btn cmm-btn--block" id="cmm-add-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New category', 'restaurant-menu-manager' ); ?></button>
					</aside>
					<main class="cmm-grid-wrap">
						<div class="cmm-grid-head">
							<h2 id="cmm-grid-title"></h2>
							<button type="button" class="cmm-btn" id="cmm-edit-cat" hidden><?php esc_html_e( 'Edit category', 'restaurant-menu-manager' ); ?></button>
						</div>
						<div class="cmm-grid-scroll">
							<table class="cmm-grid" id="cmm-grid">
								<thead></thead>
								<tbody></tbody>
							</table>
						</div>
						<p class="cmm-empty" id="cmm-grid-empty" hidden></p>
					</main>
				</div>
			</div>
			<?php self::drawer_html(); ?>
		</div>
		<?php
	}

	/* =====================================================================
	 * Menus
	 * =================================================================== */

	public static function page_menus() {
		$menus  = CMM_DB::menus();
		$names  = wp_list_pluck( $menus, 'name', 'id' );
		$kids   = array(); // Parent id => names of the menus inside it.
		foreach ( $menus as $m ) {
			if ( $m['parent_id'] ) {
				$kids[ $m['parent_id'] ][] = $m['name'];
			}
		}
		$counts = array();
		foreach ( CMM_DB::all_dish_menus() as $mids ) {
			foreach ( $mids as $m ) {
				$counts[ $m ] = isset( $counts[ $m ] ) ? $counts[ $m ] + 1 : 1;
			}
		}
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Menus', 'restaurant-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<?php if ( ! $menus ) : ?>
				<?php // Nothing yet: one start block in the middle, like the first category on the dishes page. ?>
				<div class="cmm-start">
					<span class="dashicons dashicons-media-document cmm-start__icon" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'Create your first menu', 'restaurant-menu-manager' ); ?></h2>
					<p><?php esc_html_e( 'A menu is what visitors see on your website. One dish can be in several menus.', 'restaurant-menu-manager' ); ?></p>
					<a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>" data-menu-open="0"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'restaurant-menu-manager' ); ?></a>
					<?php if ( ! CMM_DB::dishes() ) : ?>
						<p class="cmm-start__note">
							<?php esc_html_e( 'You have no dishes yet.', 'restaurant-menu-manager' ); ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm' ) ); ?>"><?php esc_html_e( 'Add dishes first', 'restaurant-menu-manager' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			<?php else : ?>
			<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>" data-menu-open="0"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'restaurant-menu-manager' ); ?></a></p>
			<div class="cmm-menu-cards">
				<?php foreach ( $menus as $m ) : ?>
					<?php
					$edit  = admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $m['id'] );
					$act   = static function ( $do ) use ( $m ) {
						return wp_nonce_url( admin_url( 'admin-post.php?action=cmm_menu_action&do=' . $do . '&menu=' . $m['id'] ), 'cmm_menu_action' );
					};
					$count = isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0;
					// The menu's picture (Menus → the menu → Picture) by its name, as the dishes' photos in the card; none: the name alone.
					$pic = empty( $m['settings']['image_id'] ) ? '' : (string) wp_get_attachment_image_url( (int) $m['settings']['image_id'], 'thumbnail' );
					?>
					<div class="cmm-card cmm-menu-card">
						<div class="cmm-menu-card__head">
							<span class="cmm-menu-card__title">
								<?php if ( $pic ) : ?>
									<img class="cmm-menu-card__pic" src="<?php echo esc_url( $pic ); ?>" alt="" width="36" height="36" loading="lazy">
								<?php endif; ?>
								<h2><?php echo esc_html( $m['name'] ); ?></h2>
							</span>
							<span class="cmm-menu-card__pills">
								<?php if ( 'fixed' === $m['menu_type'] ) : ?>
									<span class="cmm-pill cmm-pill--complex"><?php esc_html_e( 'Complex', 'restaurant-menu-manager' ); ?></span>
								<?php endif; ?>
								<span class="cmm-pill cmm-pill--<?php echo esc_attr( $m['status'] ); ?>"><?php echo 'published' === $m['status'] ? esc_html__( 'Published', 'restaurant-menu-manager' ) : esc_html__( 'Draft', 'restaurant-menu-manager' ); ?></span>
							</span>
						</div>
						<?php self::menu_thumbnail( $m ); ?>
						<p class="cmm-menu-card__facts">
							<?php
							$facts = array(
								sprintf( /* translators: %d: count */ _n( '%d dish', '%d dishes', $count, 'restaurant-menu-manager' ), $count ),
								$m['ordering'] ? __( 'Ordering: on', 'restaurant-menu-manager' ) : __( 'Ordering: off', 'restaurant-menu-manager' ),
							);
							if ( $m['active_from'] || $m['active_to'] ) {
								$facts[] = CMM_Quote::season_text( $m );
							}
							// Menus inside menus (“Breakfasts” → “Classic breakfast”).
							if ( $m['parent_id'] && isset( $names[ $m['parent_id'] ] ) ) {
								/* translators: %s: menu name */
								$facts[] = sprintf( __( 'Inside: %s', 'restaurant-menu-manager' ), $names[ $m['parent_id'] ] );
							}
							if ( ! empty( $kids[ $m['id'] ] ) ) {
								/* translators: %s: menu names */
								$facts[] = sprintf( __( 'Contains: %s', 'restaurant-menu-manager' ), implode( ', ', $kids[ $m['id'] ] ) );
							}
							echo esc_html( implode( ' · ', $facts ) );
							?>
						</p>
						<div class="cmm-menu-card__actions cmm-row-actions">
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( $act( 'copy' ) ); ?>"><?php esc_html_e( 'Clone', 'restaurant-menu-manager' ); ?></a>
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( $edit ); ?>" data-menu-open="<?php echo esc_attr( $m['id'] ); ?>"><?php esc_html_e( 'Edit', 'restaurant-menu-manager' ); ?></a>
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_export&menu=' . $m['id'] ), 'cmm_export' ) ); ?>" title="<?php esc_attr_e( 'Download this menu as a file for Excel', 'restaurant-menu-manager' ); ?>">Excel</a>
							<a class="cmm-btn cmm-btn--small cmm-btn--danger" href="<?php echo esc_url( $act( 'delete' ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( /* translators: %s: menu */ __( 'Delete the menu “%s”? The dishes are not deleted.', 'restaurant-menu-manager' ), $m['name'] ) ); ?>"><?php esc_html_e( 'Delete', 'restaurant-menu-manager' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php self::excel_section(); ?>
			<?php self::drawer_html(); ?>
		</div>
		<?php
	}

	/**
	 * The window in the middle of the screen used by admin.js (dish, category
	 * and menu windows).
	 */
	protected static function drawer_html() {
		?>
		<div class="cmm-drawer" id="cmm-drawer" hidden>
			<div class="cmm-drawer__backdrop" data-close></div>
			<div class="cmm-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="cmm-drawer-title">
				<div class="cmm-drawer__head">
					<h2 id="cmm-drawer-title"></h2>
					<button type="button" class="cmm-btn" data-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><?php esc_html_e( 'Close', 'restaurant-menu-manager' ); ?></button>
				</div>
				<div class="cmm-drawer__body"></div>
			</div>
		</div>
		<div class="cmm-popover" id="cmm-popover" hidden></div>
		<?php
	}

	/**
	 * Small picture of a menu on its card: its dishes with photo and price,
	 * grouped by category as on the website (hidden and out-of-season dishes
	 * are left out there too). The box has a fixed height (about 10 dishes)
	 * so the cards in a row are equally high; when there are more dishes the
	 * list fades out at the bottom (the number of dishes is under the box).
	 *
	 * @param array $menu  Menu.
	 * @param int   $limit Dishes written into the box (more than fit, they fade out).
	 */
	protected static function menu_thumbnail( $menu, $limit = 16 ) {
		$fixed  = 'fixed' === $menu['menu_type'];
		$prices = cmm_setting( 'show_prices' ) && ! $fixed;
		$groups = array();
		$sections = CMM_Frontend::sections( $menu, CMM_Quote::catalogue( $menu ) );
		if ( $fixed ) {
			$sections = CMM_Frontend::flat_section( $sections ); // One list, as on the website.
		}
		foreach ( $sections as $sec ) {
			if ( $sec['dishes'] ) {
				$groups[] = array( $sec['category']['name'], $sec['dishes'] );
			}
			foreach ( $sec['children'] as $child ) {
				$groups[] = array( $child['category']['name'], $child['dishes'] );
			}
		}
		$total  = 0;
		$photos = false; // A photo column only when at least one dish has a photo.
		foreach ( $groups as $g ) {
			$total += count( $g[1] );
			foreach ( $g[1] as $d ) {
				$photos = $photos || ! empty( $d['image_id'] );
			}
		}
		// Roughly what fits in the fixed height: fewer rows with photos.
		$long = $total > ( $photos ? 9 : 14 );

		echo '<div class="cmm-thumb' . ( $photos ? ' cmm-thumb--photos' : '' ) . ( $long ? ' is-long' : '' ) . '">';
		if ( $fixed ) {
			echo '<p class="cmm-thumb__fixed">' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) . '</p>';
		}
		if ( ! $total ) {
			echo '<p class="cmm-thumb__empty">' . esc_html__( 'No dishes in this menu yet. Click “Edit” to choose them.', 'restaurant-menu-manager' ) . '</p>';
		}
		$shown = 0;
		foreach ( $groups as $g ) {
			if ( $shown >= $limit ) {
				break;
			}
			if ( '' !== $g[0] ) {
				echo '<p class="cmm-thumb__cat">' . esc_html( $g[0] ) . '</p>';
			}
			echo '<ul class="cmm-thumb__list">';
			foreach ( $g[1] as $d ) {
				if ( $shown >= $limit ) {
					break;
				}
				echo '<li>';
				if ( $photos ) {
					$img = ! empty( $d['image_id'] ) ? wp_get_attachment_image(
						$d['image_id'],
						'thumbnail',
						false,
						array(
							'class'   => 'cmm-thumb__img',
							'alt'     => '',
							'loading' => 'lazy',
						)
					) : '';
					echo $img ? $img : '<span class="cmm-thumb__img cmm-thumb__img--none" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image().
				}
				echo '<span class="cmm-thumb__name">' . esc_html( $d['name'] ) . '</span>';
				if ( $prices ) {
					echo '<span class="cmm-thumb__dots" aria-hidden="true"></span><span class="cmm-thumb__price">' . esc_html( $d['price_label'] ) . '</span>';
				}
				echo '</li>';
				++$shown;
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	/**
	 * Settings → Shortcodes: how to show a menu on the website, with the
	 * shortcode of each menu and the options for whoever builds the site.
	 */
	protected static function shortcode_help() {
		$menus  = CMM_DB::menus();
		$codes  = cmm_shortcodes();
		$dishes = CMM_DB::dishes();
		$copy   = __( 'Click to copy', 'restaurant-menu-manager' );
		// One shortcode with its name; a click on the code copies it (admin-common.js).
		$chip = static function ( $label, $code ) use ( $copy ) {
			return '<span class="cmm-sc"><span class="cmm-sc__label">' . esc_html( $label ) . '</span>' .
				'<code class="cmm-copy" role="button" tabindex="0" data-copy="' . esc_attr( $code ) . '" title="' . esc_attr( $copy ) . '">' . esc_html( $code ) . '</code></span>';
		};
		$has_fixed = (bool) array_filter(
			$menus,
			static function ( $m ) {
				return 'fixed' === $m['menu_type'];
			}
		);
		// Sections of the page, as tabs.
		$jumps = array(
			'cmm-sc-sec-menus'  => __( 'Menus', 'restaurant-menu-manager' ),
			'cmm-sc-sec-cats'   => __( 'Categories', 'restaurant-menu-manager' ),
			'cmm-sc-sec-dishes' => __( 'Dishes', 'restaurant-menu-manager' ),
			'cmm-sc-sec-cart'   => __( 'Cart', 'restaurant-menu-manager' ),
			'cmm-sc-sec-help'   => __( 'Reference', 'restaurant-menu-manager' ),
		);
		?>
		<?php // The sections as tabs (admin-cart.js; a link with .cmm-sc-jump opens its tab, admin-common.js). ?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Sections of this page', 'restaurant-menu-manager' ); ?>" data-remember="shortcodes">
			<?php $first = true; foreach ( $jumps as $target => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="<?php echo esc_attr( $target ); ?>-tab" aria-controls="<?php echo esc_attr( $target ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $target ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div class="cmm-card" id="cmm-sc-sec-menus" role="tabpanel" aria-labelledby="cmm-sc-sec-menus-tab">
			<?php // Each table: its title and search, then for each row what a shortcode shows next to it. ?>
			<div class="cmm-sc-head">
				<h3><?php esc_html_e( 'Shortcodes of each menu', 'restaurant-menu-manager' ); ?></h3>
				<?php if ( $menus ) : ?>
					<input type="search" class="cmm-sc-find" data-table="cmm-sc-menus" placeholder="<?php esc_attr_e( 'Search', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search the menus', 'restaurant-menu-manager' ); ?>">
				<?php endif; ?>
			</div>
			<?php if ( $menus ) : ?>
				<div class="cmm-sc-box">
				<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-menus">
					<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
					<thead><tr><th><?php esc_html_e( 'Menu', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $menus as $m ) : ?>
							<?php
							$fixed = 'fixed' === $m['menu_type'];
							$mid   = (int) $m['id'];
							$attr  = ' menu="' . $mid . '"]';
							// A complex menu is one list: no category buttons; only it has a price.
							$pairs = array( $codes['cmm_menu'][0] => '[cmm_menu' . $attr, $codes['cmm_dishes'][0] => '[cmm_dishes' . $attr );
							if ( ! $fixed ) {
								$pairs[ __( 'Category buttons', 'restaurant-menu-manager' ) ] = '[cmm_categories' . $attr;
							}
							$pairs[ __( 'Name', 'restaurant-menu-manager' ) ]        = '[cmm_menu_info menu="' . $mid . '" show="name"]';
							$pairs[ __( 'Picture', 'restaurant-menu-manager' ) ]     = empty( $m['settings']['image_id'] ) ? null : '[cmm_menu_info' . $attr;
							$pairs[ __( 'Description', 'restaurant-menu-manager' ) ] = '' === trim( (string) $m['description'] ) ? null : '[cmm_menu_info menu="' . $mid . '" show="description"]';
							if ( $fixed ) {
								$pairs[ $codes['cmm_menu_price'][0] ] = '[cmm_menu_price' . $attr;
							}
							?>
							<tr>
								<td class="cmm-sc-name"><?php echo esc_html( $m['name'] ); ?><?php if ( $fixed ) : ?><span class="cmm-hint"><?php esc_html_e( 'Complex menu', 'restaurant-menu-manager' ); ?></span><?php endif; ?></td>
								<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
							</tr>
						<?php endforeach; ?>
						<tr class="cmm-sc-all">
							<td class="cmm-sc-name"><?php esc_html_e( 'All menus', 'restaurant-menu-manager' ); ?><span class="cmm-hint"><?php esc_html_e( 'All menus shown on the website', 'restaurant-menu-manager' ); ?></span></td>
							<?php echo self::sc_pairs( $chip, array( $codes['cmm_menu'][0] => '[cmm_menu]', $codes['cmm_dishes'][0] => '[cmm_dishes]' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					</tbody>
				</table>
				</div>
				<?php self::sc_pager( 'cmm-sc-menus' ); ?>
				<p class="cmm-hint">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Reference section */
							__( 'How to build a page from parts and change the look of a shortcode: see %s.', 'restaurant-menu-manager' ),
							'<a href="#" class="cmm-sc-jump" data-target="cmm-sc-sec-help">' . esc_html__( 'Reference', 'restaurant-menu-manager' ) . '</a>'
						),
						array(
							'a' => array(
								'href'        => true,
								'class'       => true,
								'data-target' => true,
							),
						)
					);
					?>
				</p>
			<?php else : ?>
				<p class="cmm-hint"><?php esc_html_e( 'You have no menus yet.', 'restaurant-menu-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus' ) ); ?>"><?php esc_html_e( 'Create a menu', 'restaurant-menu-manager' ); ?></a></p>
			<?php endif; ?>
		</div>

		<?php self::shortcode_tables( $menus, $dishes, $chip ); ?>

		<?php self::shortcode_cart(); ?>

		<?php self::shortcode_reference( $codes ); ?>
		<?php
	}

	/**
	 * Settings → Shortcodes → Cart: the cart, its button and the cart icon
	 * (how they look and behave: Settings → Appearance → Cart).
	 */
	protected static function shortcode_cart() {
		?>
		<div class="cmm-card cmm-sc-cart" id="cmm-sc-sec-cart" role="tabpanel" aria-labelledby="cmm-sc-sec-cart-tab" hidden>
			<h3><?php esc_html_e( 'The cart on a page', 'restaurant-menu-manager' ); ?></h3>
			<?php
			$codes = array(
				__( 'The whole cart in the place of the shortcode', 'restaurant-menu-manager' ) => '[cmm_cart]',
				__( 'Button “Cart” with the number of dishes and the sum, in the place of the shortcode', 'restaurant-menu-manager' ) => '[cmm_cart_button]',
				__( 'The same button at the bottom of the screen; it appears when something is in the cart', 'restaurant-menu-manager' ) => '[cmm_cart_button float="yes"]',
			);
			echo self::sc_list( $codes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_list().
			?>

			<h3><?php esc_html_e( 'Cart icon', 'restaurant-menu-manager' ); ?></h3>
			<?php echo self::sc_list( array( __( 'The cart icon or text as set under Appearance → Cart → Icon, anywhere', 'restaurant-menu-manager' ) => '[cmm_cart_icon]' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_list(). ?>
			<p><strong><?php esc_html_e( 'Cart in the menu of the website (Appearance → Menus)', 'restaurant-menu-manager' ); ?></strong></p>
			<ul class="cmm-steps">
				<li><?php esc_html_e( 'Add a “Custom link” with the shortcode as its name, e.g. [cmm_cart_icon] (link: #).', 'restaurant-menu-manager' ); ?></li>
				<li><?php esc_html_e( 'With “What to show: Text” it looks like a normal menu item.', 'restaurant-menu-manager' ); ?></li>
			</ul>
			<details class="cmm-help">
				<summary><?php esc_html_e( 'Only for one icon', 'restaurant-menu-manager' ); ?></summary>
				<table class="widefat striped">
					<tbody>
						<tr><td><code>view="icon|text|both" text="Kurv"</code></td><td><?php esc_html_e( 'Only for this icon: icon, text or both, and its text', 'restaurant-menu-manager' ); ?></td></tr>
						<tr><td><code>show="count|total|both|none"</code></td><td><?php esc_html_e( 'Only for this icon: what is shown next to it', 'restaurant-menu-manager' ); ?></td></tr>
						<tr><td><code>size="28"</code></td><td><?php esc_html_e( 'Only for this icon: size in px', 'restaurant-menu-manager' ); ?></td></tr>
					</tbody>
				</table>
			</details>
		</div>
		<?php
	}

	/**
	 * A link from another settings section to Settings → Shortcodes → Cart.
	 */
	protected static function cart_shortcodes_link() {
		echo '<p class="cmm-hint">' . wp_kses(
			sprintf(
				/* translators: %s: link to Settings → Shortcodes → Cart */
				__( 'The shortcodes of the cart and the cart icon: %s.', 'restaurant-menu-manager' ),
				'<a href="#cmm-tab-shortcodes" class="cmm-sc-jump" data-target="cmm-sc-sec-cart">' . esc_html__( 'Settings → Shortcodes → Cart', 'restaurant-menu-manager' ) . '</a>'
			),
			array(
				'a' => array(
					'href'        => true,
					'class'       => true,
					'data-target' => true,
				),
			)
		) . '</p>';
	}

	/**
	 * A shortcode to click and copy (as on Settings → Shortcodes).
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected static function sc_chip( $code ) {
		return '<span class="cmm-sc"><span class="cmm-sc__label"></span><code class="cmm-copy" role="button" tabindex="0" data-copy="' . esc_attr( $code ) . '" title="' . esc_attr__( 'Click to copy', 'restaurant-menu-manager' ) . '">' . esc_html( $code ) . '</code></span>';
	}

	/**
	 * A small table of shortcodes in the look of Settings →
	 * Shortcodes: what each shows, the shortcode next to it (click: copied).
	 *
	 * @param array $rows What it shows => shortcode.
	 * @return string
	 */
	protected static function sc_list( $rows ) {
		$out = '<div class="cmm-sc-box"><table class="cmm-sc-table cmm-sc-grid cmm-sc-list"><colgroup><col><col class="cmm-sc-col-code"></colgroup><thead><tr><th>' . esc_html__( 'What it shows', 'restaurant-menu-manager' ) . '</th><th>' . esc_html__( 'Shortcode', 'restaurant-menu-manager' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $what => $code ) {
			$out .= '<tr><td>' . esc_html( $what ) . '</td><td class="cmm-sc-list__code">' . self::sc_chip( $code ) . '</td></tr>';
		}
		return $out . '</tbody></table></div>';
	}

	/**
	 * Settings → Shortcodes: the last two cells of a row – what each
	 * shortcode shows and the shortcode next to it (click: copied). A code
	 * null: “–” (nothing to show, e.g. no picture); an array: its HTML.
	 *
	 * @param callable $chip  Shortcode chip.
	 * @param array    $pairs What it shows => shortcode | null | [ HTML ].
	 * @return string
	 */
	protected static function sc_pairs( $chip, $pairs ) {
		$out = '<td class="cmm-sc-pairs" colspan="2"><div class="cmm-sc-pairs__grid">';
		foreach ( $pairs as $label => $code ) {
			if ( null === $code ) {
				$code = '<span class="cmm-sc-none">–</span>';
			} elseif ( is_array( $code ) ) {
				$code = $code[0];
			} else {
				$code = $chip( '', $code );
			}
			$out .= '<span class="cmm-sc-pairs__what">' . esc_html( $label ) . '</span><span class="cmm-sc-pairs__code">' . $code . '</span>';
		}
		return $out . '</div></td>';
	}

	/**
	 * Pages under a long table of Settings → Shortcodes: the rows
	 * are all in the page, admin-common.js shows one page of them (the search
	 * goes through all). Hidden while everything fits on one page.
	 *
	 * @param string $table Id of the table.
	 */
	protected static function sc_pager( $table ) {
		?>
		<div class="cmm-sc-pager" data-table="<?php echo esc_attr( $table ); ?>" data-prev="<?php esc_attr_e( 'Previous page', 'restaurant-menu-manager' ); ?>" data-next="<?php esc_attr_e( 'Next page', 'restaurant-menu-manager' ); ?>"
			<?php /* translators: 1: first row shown, 2: last row shown, 3: number of rows */ ?>
			data-range="<?php esc_attr_e( '%1$d–%2$d of %3$d', 'restaurant-menu-manager' ); ?>" hidden>
			<nav class="cmm-sc-pager__pages" aria-label="<?php esc_attr_e( 'Pages', 'restaurant-menu-manager' ); ?>"></nav>
			<span class="cmm-sc-pager__range" aria-live="polite"></span>
			<label class="cmm-sc-pager__per">
				<select class="cmm-sc-pager__select">
					<?php foreach ( array( 10, 25, 50 ) as $n ) : ?>
						<option value="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></option>
					<?php endforeach; ?>
				</select>
				<?php esc_html_e( 'per page', 'restaurant-menu-manager' ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Settings → Shortcodes, the last card: every shortcode, what
	 * it shows and its options (folded), for building a page from parts.
	 *
	 * @param array $codes cmm_shortcodes().
	 */
	protected static function shortcode_reference( $codes ) {
		// Options per shortcode; "group" works in all of them: said once, under the table.
		$opts  = array();
		$group = null;
		foreach ( cmm_shortcode_options() as $opt ) {
			if ( 0 === strpos( $opt[0], 'group=' ) ) {
				$group = $opt;
				continue;
			}
			foreach ( $opt[1] as $tag ) {
				$opts[ $tag ][] = $opt;
			}
		}
		?>
		<div class="cmm-card" id="cmm-sc-sec-help" role="tabpanel" aria-labelledby="cmm-sc-sec-help-tab" hidden>
			<h3><?php esc_html_e( 'Reference', 'restaurant-menu-manager' ); ?></h3>
			<p><?php esc_html_e( 'The whole menu is one shortcode; its parts can also go anywhere on a page (columns, sidebar) and work together: the search, category buttons and filters choose the dishes on the same page.', 'restaurant-menu-manager' ); ?></p>
			<p><?php esc_html_e( 'An option goes inside the shortcode, e.g.', 'restaurant-menu-manager' ); ?> <code>[cmm_dishes menu="1" layout="grid" limit="6"]</code></p>
			<table class="widefat striped cmm-sc-ref">
				<thead><tr><th><?php esc_html_e( 'Shortcode', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it does', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Options', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $codes as $tag => $info ) : ?>
						<?php
						if ( in_array( $info[2], array( 'required', 'fixed' ), true ) ) {
							$code = '[' . $tag . ' menu="…"]';
						} elseif ( in_array( $info[2], array( 'dish', 'category' ), true ) ) {
							$code = '[' . $tag . ' id="…"]';
						} else {
							$code = '[' . $tag . ']';
						}
						$list = isset( $opts[ $tag ] ) ? $opts[ $tag ] : array();
						?>
						<tr>
							<td class="cmm-sc-ref__code"><strong><?php echo esc_html( $info[0] ); ?></strong><code><?php echo esc_html( $code ); ?></code></td>
							<td><?php echo esc_html( $info[1] ); ?></td>
							<td class="cmm-sc-ref__opts">
								<?php if ( $list ) : ?>
									<details>
										<summary>
											<?php
											/* translators: %d: number of options */
											echo esc_html( sprintf( __( 'Options (%d)', 'restaurant-menu-manager' ), count( $list ) ) );
											?>
										</summary>
										<ul>
											<?php foreach ( $list as $opt ) : ?>
												<li><code><?php echo esc_html( $opt[0] ); ?></code> <?php echo esc_html( $opt[2] ); ?></li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php else : ?>
									<span class="cmm-sc-none">–</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $group ) : ?>
				<p class="cmm-hint"><code><?php echo esc_html( $group[0] ); ?></code> <?php echo esc_html( $group[2] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Shortcodes: a category of a menu and one dish,
	 * each with its shortcode ready to copy – only what is on the website
	 * (a category in a menu where it has dishes, a dish with the menus it is
	 * in), with a search over each table.
	 *
	 * @param array    $menus  CMM_DB::menus().
	 * @param array    $dishes CMM_DB::dishes().
	 * @param callable $chip   A shortcode to click and copy (shortcode_help()).
	 */
	protected static function shortcode_tables( $menus, $dishes, $chip ) {
		$cats = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ (int) $c['id'] ] = $c;
		}
		// The categories of each menu (not a complex menu: one list, no categories), as on the website.
		$rows     = array();
		$in_menus = array(); // Dish id => names of the menus it is in.
		foreach ( $menus as $m ) {
			foreach ( array_keys( CMM_DB::menu_items( $m['id'] ) ) as $did ) {
				$in_menus[ (int) $did ][] = $m['name'];
			}
			if ( 'fixed' === $m['menu_type'] ) {
				continue;
			}
			foreach ( CMM_Frontend::sections( $m, CMM_Quote::catalogue( $m ) ) as $sec ) {
				$list = array( array( $sec['category'], count( $sec['dishes'] ), false ) );
				$n    = count( $sec['dishes'] );
				foreach ( $sec['children'] as $child ) {
					$list[] = array( $child['category'], count( $child['dishes'] ), true );
					$n     += count( $child['dishes'] );
				}
				$list[0][1] = $n; // A category: with its sub-categories' dishes.
				foreach ( $list as $item ) {
					if ( empty( $item[0]['id'] ) ) {
						continue; // The dishes without a category: no category="…" for them.
					}
					$rows[] = array( $item[0], $m, $item[1], $item[2] );
				}
			}
		}
		$find = __( 'Search', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card" id="cmm-sc-sec-cats" role="tabpanel" aria-labelledby="cmm-sc-sec-cats-tab" hidden>
		<div class="cmm-sc-head">
			<h3><?php esc_html_e( 'Shortcodes of the categories', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $rows ) : ?>
				<input type="search" class="cmm-sc-find" data-table="cmm-sc-cats" placeholder="<?php echo esc_attr( $find ); ?>" aria-label="<?php esc_attr_e( 'Search the categories', 'restaurant-menu-manager' ); ?>">
			<?php endif; ?>
		</div>
		<?php if ( $rows ) : ?>
			<div class="cmm-sc-box">
			<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-cats">
				<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-menu"><col class="cmm-sc-col-num"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
				<thead><tr><th><?php esc_html_e( 'Category', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Menu', 'restaurant-menu-manager' ); ?></th><th class="cmm-sc-num"><?php esc_html_e( 'Number of dishes', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<?php
						$cid   = (int) $r[0]['id'];
						$image = isset( $cats[ $cid ]['image_id'] ) ? (int) $cats[ $cid ]['image_id'] : 0;
						$thumb = $image ? wp_get_attachment_image( $image, array( 40, 40 ), false, array( 'class' => 'cmm-sc-thumb', 'alt' => '' ) ) : '';
						$desc  = isset( $cats[ $cid ]['description'] ) && '' !== trim( (string) $cats[ $cid ]['description'] );
						$block = '[cmm_dishes menu="' . (int) $r[1]['id'] . '" category="' . $cid . '"';
						// The whole category (picture, name, description and dishes, as set), only its dishes, then its own parts.
						$pairs = array(
							__( 'Whole category', 'restaurant-menu-manager' ) => $block . ']',
							__( 'Only the dishes', 'restaurant-menu-manager' ) => $block . ' heading="no" cat_image="no" cat_desc="no"]',
							__( 'Name', 'restaurant-menu-manager' )        => '[cmm_category id="' . $cid . '" show="name"]',
							__( 'Picture', 'restaurant-menu-manager' )     => $image ? '[cmm_category id="' . $cid . '"]' : null,
							__( 'Description', 'restaurant-menu-manager' ) => $desc ? '[cmm_category id="' . $cid . '" show="description"]' : null,
						);
						?>
						<tr<?php echo $r[3] ? ' class="is-sub"' : ''; ?>>
							<td class="cmm-sc-name"><span class="cmm-sc-name__in"><?php echo $thumb ? $thumb : '<span class="cmm-sc-thumb is-empty" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?><span><?php echo esc_html( $r[0]['name'] ); ?></span></span></td>
							<td><?php echo esc_html( $r[1]['name'] ); ?></td>
							<td class="cmm-sc-num"><?php echo (int) $r[2]; ?></td>
							<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php self::sc_pager( 'cmm-sc-cats' ); ?>
			<p class="cmm-hint"><?php esc_html_e( 'The dishes of one category of a menu, e.g. a block each with your own pictures between them; the category buttons, search and filters of the page work with all of them.', 'restaurant-menu-manager' ); ?></p>
		<?php else : ?>
			<p class="cmm-hint"><?php esc_html_e( 'No category has dishes in a menu yet.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		</div>

		<div class="cmm-card" id="cmm-sc-sec-dishes" role="tabpanel" aria-labelledby="cmm-sc-sec-dishes-tab" hidden>
		<div class="cmm-sc-head">
			<h3><?php esc_html_e( 'Shortcodes of the dishes', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $dishes ) : ?>
				<input type="search" class="cmm-sc-find" data-table="cmm-sc-dishes" placeholder="<?php echo esc_attr( $find ); ?>" aria-label="<?php esc_attr_e( 'Search the dishes', 'restaurant-menu-manager' ); ?>">
			<?php endif; ?>
		</div>
		<?php if ( $dishes ) : ?>
			<div class="cmm-sc-box">
			<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-dishes">
				<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-menu"><col class="cmm-sc-col-menus"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
				<thead><tr><th><?php esc_html_e( 'Dish', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Category', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Menus', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $dishes as $d ) : ?>
						<?php
						$did   = (int) $d['id'];
						$cid   = (int) $d['category_id'];
						$where = isset( $in_menus[ $did ] ) ? $in_menus[ $did ] : array();
						$thumb = $d['image_id'] ? wp_get_attachment_image( (int) $d['image_id'], array( 40, 40 ), false, array( 'class' => 'cmm-sc-thumb', 'alt' => '' ) ) : '';
						// The card and its parts ([cmm_dish_info]); what the dish has not: “–”. In no menu: said so instead.
						$info  = static function ( $show ) use ( $did ) {
							return '[cmm_dish_info id="' . $did . '"' . ( $show ? ' show="' . $show . '"' : '' ) . ']';
						};
						$pairs = $where ? array(
							__( 'Dish card', 'restaurant-menu-manager' )   => '[cmm_dish id="' . $did . '"]',
							__( 'Photo', 'restaurant-menu-manager' )       => $d['image_id'] ? $info( '' ) : null,
							__( 'Name', 'restaurant-menu-manager' )        => $info( 'name' ),
							__( 'Description', 'restaurant-menu-manager' ) => '' !== trim( $d['description'] ) ? $info( 'description' ) : null,
							__( 'Price', 'restaurant-menu-manager' )       => $info( 'price' ),
							__( 'Button “Add”', 'restaurant-menu-manager' ) => $info( 'add' ),
							__( 'Ingredients', 'restaurant-menu-manager' ) => '' !== trim( $d['ingredients'] ) ? $info( 'ingredients' ) : null,
							__( 'Allergens', 'restaurant-menu-manager' )   => $d['allergens'] ? $info( 'allergens' ) : null,
							__( 'Diets', 'restaurant-menu-manager' )       => $d['diets'] ? $info( 'diets' ) : null,
						) : array( __( 'Dish card', 'restaurant-menu-manager' ) => array( '<span class="cmm-hint">' . esc_html__( 'In no menu: add it to a menu first', 'restaurant-menu-manager' ) . '</span>' ) );
						?>
						<tr>
							<td class="cmm-sc-name">
								<span class="cmm-sc-name__in"><?php echo $thumb ? $thumb : '<span class="cmm-sc-thumb is-empty" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?><span><?php echo esc_html( $d['name'] ); ?>
								<?php if ( ! empty( $d['is_hidden'] ) ) : ?>
									<span class="cmm-hint"><?php esc_html_e( 'Hidden: not shown on the website', 'restaurant-menu-manager' ); ?></span>
								<?php endif; ?>
								</span></span>
							</td>
							<td><?php echo esc_html( isset( $cats[ $cid ] ) ? $cats[ $cid ]['name'] : '–' ); ?></td>
							<td><?php echo esc_html( $where ? implode( ', ', $where ) : '–' ); ?></td>
							<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php self::sc_pager( 'cmm-sc-dishes' ); ?>
			<p class="cmm-hint"><?php esc_html_e( 'One dish card or a part of it anywhere, e.g. an offer on the front page: what is changed in the dish (photo, price, text) shows there too. The card, the price and “Add” are as in the first menu the dish is in; menu="…" in the shortcode: as in that menu.', 'restaurant-menu-manager' ); ?></p>
		<?php else : ?>
			<p class="cmm-hint"><?php esc_html_e( 'You have no dishes yet.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * "Orders come in through the form … on the page …" (HTML).
	 *
	 * @param array $form CMM_WPForms::order_form().
	 */
	protected static function order_form_text( $form ) {
		return wp_kses(
			sprintf(
				/* translators: 1: form name, 2: link to the page */
				__( 'Orders come in through the form “%1$s” on the page %2$s.', 'restaurant-menu-manager' ),
				esc_html( $form['title'] ),
				'<a href="' . esc_url( get_permalink( $form['page_id'] ) ) . '" target="_blank">' . esc_html( get_the_title( $form['page_id'] ) ) . '</a>'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
				),
			)
		);
	}

	/**
	 * Settings → Ordering on the website: which menus take orders, the state
	 * of the order form and how to set it up (for whoever builds the website).
	 *
	 * TODO (revisit later): the block "Minimum and discounts"
	 * (minimum order amount, volume discounts, the "Goes well
	 * with" switch) is not shown anywhere for now. The settings and the price
	 * logic stay; saved values are kept (CMM_REST::menu_save()). It could go
	 * here, per menu.
	 */
	protected static function order_setup_section() {
		// How the cart looks and opens, its buttons and icon: Appearance → Cart (cart_design()).
		self::order_form_card();
	}

	/**
	 * Settings → Appearance → Cart, in tabs (as Basics): how the cart opens, its
	 * buttons and what it shows; the cart icon; the look of the cart.
	 */
	protected static function cart_design() {
		$tabs = array(
			'cartbase' => __( 'Cart', 'restaurant-menu-manager' ),
			'carticon' => __( 'Icon', 'restaurant-menu-manager' ),
			'cartlook' => __( 'Look of the cart', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>" data-remember="cart">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-ctab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-cartbase" role="tabpanel" aria-labelledby="cmm-ctab-cartbase">
			<?php self::cart_tab(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-carticon" role="tabpanel" aria-labelledby="cmm-ctab-carticon" hidden>
			<?php self::icon_tab(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-cartlook" role="tabpanel" aria-labelledby="cmm-ctab-cartlook" hidden>
			<?php self::cart_look_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Look of the cart: the panel or
	 * window, its title and close button, the lines of the dishes, the total
	 * and the bottom. Empty: as the design.
	 */
	protected static function cart_look_tab() {
		$s      = cmm_settings();
		$colour = static function ( $key, $label, $default ) use ( $s ) {
			echo '<div class="cmm-field"><div class="cmm-resp__head"><span>' . esc_html( $label ) . '</span></div>';
			self::color_pick( 's[' . $key . ']', (string) $s[ $key ], $default, $label, true );
			echo '</div>';
		};
		$number = static function ( $key, $label, $min, $max, $ph ) use ( $s ) {
			$id = 'cmm-' . str_replace( '_', '-', $key );
			echo '<p class="cmm-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><span class="cmm-unitfield"><input type="number" id="' . esc_attr( $id ) . '" name="s[' . esc_attr( $key ) . ']" min="' . (int) $min . '" max="' . (int) $max . '" step="1" value="' . esc_attr( (string) $s[ $key ] ) . '" placeholder="' . esc_attr( $ph ) . '" class="small-text"> px</span></p>';
		};
		$tip = __( 'Empty: as now. The panel at the side or the window in the middle (Cart → How the cart opens); the cart on its own page takes the lines, the total and the fonts.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-cartlook">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Panel or window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-side"><?php esc_html_e( 'Side of the panel', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-side" name="s[cartv_side]">
						<option value="right" <?php selected( 'right', $s['cartv_side'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
						<option value="left" <?php selected( 'left', $s['cartv_side'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php self::device_field( 'cartv_width', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_values( $s['cartv_width'] ), array( 'min' => 260, 'max' => 1600, 'unit' => 'px', 'chain' => '440' ) ); ?>
				<?php $colour( 'cartv_bg', 'Background-color', '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff' ); ?>
				<?php $colour( 'cartv_overlay', __( 'The page under the cart', 'restaurant-menu-manager' ), 'rgba(0,0,0,0.45)' ); ?>
			</div>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'cartv' ); ?>
				<div class="cmm-field cmm-boxrow__color">
					<label><?php echo esc_html( 'Border-color' ); ?></label>
					<?php self::color_pick( 's[cartv_border_color]', (string) $s['cartv_border_color'], cmm_line_color( $s ), 'border-color', true ); ?>
				</div>
			</div>
			<?php self::shadow_fields( $s, 'cartv', array() ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Title and close button', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $colour( 'cartv_title_color', 'Color', (string) $s['text_color'] ); ?>
				<p class="cmm-field"><label for="cmm-cartv-title-align">Text-align</label>
					<select id="cmm-cartv-title-align" name="s[cartv_title_align]">
						<option value="" <?php selected( '', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
						<option value="center" <?php selected( 'center', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Centre', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_head_bg', __( 'Background of the top', 'restaurant-menu-manager' ), 'rgba(0,0,0,0)' ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $number( 'cartv_close_size', __( 'Size of “×”', 'restaurant-menu-manager' ), 24, 64, '40' ); ?>
				<?php $colour( 'cartv_close_bg', __( 'Background of “×”', 'restaurant-menu-manager' ), (string) $s['card_color'] ); ?>
				<?php $colour( 'cartv_close_color', __( 'Colour of “×”', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Title of the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carttitle' ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Lines of the dishes', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-line-style"><?php esc_html_e( 'Line between the dishes', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-line-style" name="s[cartv_line_style]">
						<option value="" <?php selected( '', $s['cartv_line_style'] ); ?>>solid</option>
						<option value="dotted" <?php selected( 'dotted', $s['cartv_line_style'] ); ?>>dotted</option>
						<option value="dashed" <?php selected( 'dashed', $s['cartv_line_style'] ); ?>>dashed</option>
						<option value="none" <?php selected( 'none', $s['cartv_line_style'] ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_line_color', __( 'Colour of the lines', 'restaurant-menu-manager' ), cmm_line_color( $s ) ); ?>
				<?php $number( 'cartv_img_size', __( 'Size of the photo', 'restaurant-menu-manager' ), 32, 200, '64' ); ?>
				<?php $number( 'cartv_img_radius', __( 'Corners of the photo', 'restaurant-menu-manager' ), 0, 999, '' ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $colour( 'cartv_price_color', __( 'Colour of the price', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_step_bg', __( 'Buttons − +: background', 'restaurant-menu-manager' ), (string) $s['card_color'] ); ?>
				<?php $colour( 'cartv_step_color', __( 'Buttons − +: colour', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_step_bg_hover', __( 'Buttons − +: background (hover)', 'restaurant-menu-manager' ), (string) $s['accent_color'] ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $number( 'cartv_step_radius', __( 'Corners of − +', 'restaurant-menu-manager' ), 0, 999, '8' ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Name of a dish in the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'cartname' ); ?>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Price of a dish in the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'cartprice' ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Total and bottom', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-total-line"><?php esc_html_e( 'Line over the total', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-total-line" name="s[cartv_total_line]">
						<option value="" <?php selected( '', $s['cartv_total_line'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="none" <?php selected( 'none', $s['cartv_total_line'] ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_total_color', __( 'Colour of the total', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_foot_bg', __( 'Background of the bottom', 'restaurant-menu-manager' ), '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff' ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Total of the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carttotal' ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Cart: how the cart opens, its buttons, what it shows.
	 */
	protected static function cart_tab() {
		$s = cmm_settings();
		?>
		<div class="cmm-card">
			<h3><?php esc_html_e( 'How the cart opens', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-field"><label for="cmm-cart-click"><?php esc_html_e( 'Click on the cart icon or button', 'restaurant-menu-manager' ); ?></label>
				<select id="cmm-cart-click" name="s[cart_click]">
					<option value="panel" <?php selected( 'panel', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart at the side of the page', 'restaurant-menu-manager' ); ?></option>
					<option value="modal" <?php selected( 'modal', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart in a window', 'restaurant-menu-manager' ); ?></option>
					<option value="page" <?php selected( 'page', $s['cart_click'] ); ?>><?php esc_html_e( 'Goes to a page', 'restaurant-menu-manager' ); ?></option>
				</select>
			</p>
			<div class="cmm-cart-pagefield"<?php echo 'page' === $s['cart_click'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'Put [cmm_cart] on that page. For the order form there are two ways: “In the cart, as a second step” (below), or put the order form on the same page – then it is filled in while the customer chooses, and “Continue to order” is not needed.', 'restaurant-menu-manager' ); ?>
				<p class="cmm-field"><span class="cmm-label-row"><label for="cmm-cart-page"><?php esc_html_e( 'Page', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 's[cart_page_id]',
							'id'                => 'cmm-cart-page',
							'selected'          => (int) $s['cart_page_id'],
							'show_option_none'  => __( '— Choose a page —', 'restaurant-menu-manager' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- an argument of wp_dropdown_pages(), which escapes it.
							'option_none_value' => '0',
						)
					);
					?>
				</p>
				<?php if ( 'page' === $s['cart_click'] && ! CMM_Cart::cart_page_url() ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose a published page. Until then the cart opens at the side of the page.', 'restaurant-menu-manager' ); ?></p></div>
				<?php endif; ?>
			</div>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Cart buttons', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'Besides the cart icon in the menu of the website.', 'restaurant-menu-manager' ); ?></p>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_float]" value="1" <?php checked( ! empty( $s['cart_float'] ) ); ?>> <?php esc_html_e( 'A floating cart button on pages with a menu (at the bottom of the screen, when something is in the cart)', 'restaurant-menu-manager' ); ?></label>
			<?php // Also under Appearance → Dish window → Content → Button: the two kept the same (admin-cart.js). ?>
			<label class="cmm-choice"><input type="checkbox" class="cmm-cartdm" name="s[cart_dm_button]" value="1" <?php checked( ! empty( $s['cart_dm_button'] ) ); ?>> <?php esc_html_e( 'A “Cart” button in the dish window, by “Add”', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_toast]" value="1" <?php checked( ! empty( $s['cart_toast'] ) ); ?>> <?php esc_html_e( 'A short message after “Add” (“Added to the cart” with “Open the cart”, at the bottom of the screen)', 'restaurant-menu-manager' ); ?></label>
			<?php self::cart_shortcodes_link(); ?>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Content of the cart', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'The name of the cart and all its texts: Settings → Texts.', 'restaurant-menu-manager' ); ?></p>
			<p class="cmm-field__label"><strong><?php esc_html_e( 'Show in the cart', 'restaurant-menu-manager' ); ?></strong></p>
			<?php foreach ( CMM_Cart::parts() as $p => $label ) : ?>
				<?php if ( 'note' === $p ) : ?>
					<?php $tip = __( 'Under “Continue to order”. Its text: Settings → Texts. Keep a sentence that the order is not binding until you confirm it.', 'restaurant-menu-manager' ); ?>
					<div class="cmm-choice-row">
						<label class="cmm-choice"><input type="checkbox" name="s[cart_show_note]" value="1" <?php checked( ! empty( $s['cart_show_note'] ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				<?php else : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[cart_show_<?php echo esc_attr( $p ); ?>]" value="1" <?php checked( ! empty( $s[ 'cart_show_' . $p ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Ordering on the website → Order form: the WPForms form the cart
	 * opens, where it opens, its state and how to connect it.
	 */
	protected static function order_form_card() {
		$s    = cmm_settings();
		$form = CMM_WPForms::available() ? CMM_WPForms::order_form() : null;
		?>
		<div class="cmm-card cmm-orderset">
			<h3><?php esc_html_e( 'Order form', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-orderset__grid">
			<div class="cmm-orderset__main">
			<p class="cmm-hint"><?php esc_html_e( '“Continue to order” in the cart opens your order form with the chosen dishes already filled in.', 'restaurant-menu-manager' ); ?></p>
			<?php if ( ! CMM_WPForms::available() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'WPForms is not active. Activate WPForms to use ordering.', 'restaurant-menu-manager' ); ?></p></div>
			<?php else : ?>
				<?php $forms = CMM_WPForms::forms(); ?>
				<div class="cmm-row">
					<p class="cmm-field"><label for="cmm-order-form"><?php esc_html_e( 'Order form', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-order-form" name="s[order_form_id]">
							<option value="0"><?php esc_html_e( '— Choose a form —', 'restaurant-menu-manager' ); ?></option>
							<?php foreach ( $forms as $fid => $title ) : ?>
								<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( (int) $fid, (int) $s['order_form_id'] ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'Where the form opens', 'restaurant-menu-manager' ); ?></legend>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="page" <?php checked( 'cart' !== $s['order_form_place'] ); ?>> <?php esc_html_e( 'On its own page (the page where the form is placed)', 'restaurant-menu-manager' ); ?></label>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="cart" <?php checked( 'cart', $s['order_form_place'] ); ?>> <?php esc_html_e( 'In the cart, as a second step', 'restaurant-menu-manager' ); ?></label>
				</fieldset>

				<?php if ( ! $form ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose the order form and save. Until then customers cannot send the order.', 'restaurant-menu-manager' ); ?></p></div>
				<?php elseif ( ! $form['field_id'] ) : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The form “%s” has no field for the order yet.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p>
						<p><?php esc_html_e( 'Click “Save settings”: the field is added by itself. If it does not work, add a paragraph text field in WPForms with the smart tag “Menu: order summary” as its default value.', 'restaurant-menu-manager' ); ?></p>
					</div>
				<?php elseif ( 'cart' === $s['order_form_place'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'Ready: the form “%s” opens in the cart after “Continue to order”.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p></div>
					<?php if ( ! $form['ajax'] ) : ?>
						<p class="cmm-hint"><?php esc_html_e( 'Tip: turn on “Enable AJAX form submission” in the settings of the form in WPForms. Then the thank-you message appears in the cart without reloading the page.', 'restaurant-menu-manager' ); ?></p>
					<?php endif; ?>
				<?php elseif ( $form['page_id'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo self::order_form_text( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses(). ?></p></div>
				<?php else : ?>
					<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The order form “%s” is not on a published page yet.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p></div>
				<?php endif; ?>
				<?php if ( $form ) : ?>
					<p class="cmm-hint"><?php esc_html_e( 'The order goes into the field “Order” of the form, the e-mail and WPForms → Entries. Other forms on the website are not changed.', 'restaurant-menu-manager' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
			</div>
			<?php self::order_form_howto( $form, $s ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Ordering on the website → Order form: how to connect a WPForms form,
	 * step by step, each step ticked when it is done.
	 *
	 * @param array|null $form CMM_WPForms::order_form().
	 * @param array      $s    Settings.
	 */
	protected static function order_form_howto( $form, $s ) {
		$tag   = __( 'Menu: order summary', 'restaurant-menu-manager' );
		$cart  = 'cart' === $s['order_form_place'];
		$steps = array(
			array(
				__( 'Create the form in WPForms', 'restaurant-menu-manager' ),
				__( 'WPForms → Add New. Add the fields you need: name, phone, e-mail, date and time, delivery or pick-up, a message. Add a “Paragraph Text” field named “Order” for the list of dishes.', 'restaurant-menu-manager' ),
				(bool) $form,
			),
			array(
				__( 'Choose the form here', 'restaurant-menu-manager' ),
				__( 'Choose it under “Order form”, choose where it opens and click “Save settings”.', 'restaurant-menu-manager' ),
				(bool) $form,
			),
			array(
				__( 'Give the “Order” field the smart tag', 'restaurant-menu-manager' ),
				/* translators: %s: name of the smart tag. */
				sprintf( __( 'In WPForms open the field → Advanced → Default Value → Show Smart Tags → “%s”. If the form has no such field, saving here adds it by itself. Put the same smart tag (or {all_fields}) into the message of the e-mail under Settings → Notifications.', 'restaurant-menu-manager' ), $tag ),
				$form && $form['field_id'],
			),
			array(
				__( 'Put the form on a page', 'restaurant-menu-manager' ),
				$cart ? __( 'Not needed: the form opens in the cart. Tip: turn on “Enable AJAX form submission” in the form’s settings in WPForms.', 'restaurant-menu-manager' ) : __( 'Add the form to a page (in WPBakery or the block editor: the WPForms element) and publish the page.', 'restaurant-menu-manager' ),
				$form && ( $cart || $form['page_id'] ),
			),
			array(
				__( 'Test it', 'restaurant-menu-manager' ),
				__( 'On the website put a dish in the cart and click “Continue to order”: the “Order” field shows the dishes. Send the form and check the e-mail and WPForms → Entries.', 'restaurant-menu-manager' ),
				null,
			),
		);
		?>
		<aside class="cmm-howto" aria-labelledby="cmm-howto-title">
			<h4 id="cmm-howto-title"><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span> <?php esc_html_e( 'How to connect WPForms', 'restaurant-menu-manager' ); ?></h4>
			<ol class="cmm-howto__steps">
				<?php foreach ( $steps as $i => $st ) : ?>
					<li class="cmm-howto__step<?php echo $st[2] ? ' is-done' : ''; ?>">
						<span class="cmm-howto__no" aria-hidden="true"><?php echo $st[2] ? '✓' : (int) ( $i + 1 ); ?></span>
						<div>
							<strong><?php echo esc_html( sprintf( /* translators: 1: number, 2: what to do. */ __( 'Step %1$d. %2$s', 'restaurant-menu-manager' ), $i + 1, $st[0] ) ); ?></strong>
							<?php if ( $st[2] ) : ?><span class="screen-reader-text"> (<?php esc_html_e( 'done', 'restaurant-menu-manager' ); ?>)</span><?php endif; ?>
							<p><?php echo esc_html( $st[1] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</aside>
		<?php
	}

	/**
	 * A picture field as in the dish window: the square opens the media
	 * library (with a picture it fills the square, “Change photo” on hover),
	 * the red × at its corner removes it (admin-cart.js).
	 *
	 * @param string $name   Field name.
	 * @param int    $id     Attachment id.
	 * @param string $url    Its picture ('' = none).
	 * @param string $remove Name of the × (what removing does).
	 */
	protected static function image_tile( $name, $id, $url, $remove ) {
		?>
		<div class="cmm-tile cmm-tilepicker<?php echo $url ? ' has-image' : ''; ?>">
			<button type="button" class="cmm-tile__btn" data-pick="choose" aria-label="<?php echo esc_attr( $url ? __( 'Change photo', 'restaurant-menu-manager' ) : __( 'Add photo', 'restaurant-menu-manager' ) ); ?>">
				<span class="cmm-image-preview"><?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" alt=""><?php endif; ?></span>
				<span class="cmm-tile__empty" aria-hidden="true">
					<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>
					<span class="cmm-tile__label"><?php esc_html_e( 'Add photo', 'restaurant-menu-manager' ); ?></span>
				</span>
				<span class="cmm-tile__change" aria-hidden="true"><?php esc_html_e( 'Change photo', 'restaurant-menu-manager' ); ?></span>
			</button>
			<button type="button" class="cmm-tile__remove" data-pick="remove" aria-label="<?php echo esc_attr( $remove ); ?>" title="<?php echo esc_attr( $remove ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<input type="hidden" class="cmm-tilepicker__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) ( $url ? $id : 0 ); ?>">
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Icon: how the cart icon looks and where to put it.
	 */
	protected static function icon_tab() {
		$s    = cmm_settings();
		$img  = (int) $s['cart_icon_img'];
		$url  = $img ? wp_get_attachment_image_url( $img, 'medium' ) : '';
		$size = (int) cmm_dev_chain( $s['cart_icon_size'], '22' )['d'];
		?>
		<div class="cmm-card cmm-cartset">
			<h3><?php esc_html_e( 'How the icon looks', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-cartset__icon">
				<div class="cmm-cartset__preview" style="--cmm-icon:<?php echo (int) $size; ?>px" aria-hidden="true">
					<span class="cmm-cartset__pic">
						<span class="cmm-cartset__std"<?php echo $url ? ' hidden' : ''; ?>><?php echo CMM_Cart::svg( $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></span>
						<img class="cmm-cartset__img" src="<?php echo esc_url( $url ); ?>" alt=""<?php echo $url ? '' : ' hidden'; ?>>
						<span class="cmm-cartset__badge" style="background:<?php echo esc_attr( $s['accent_color'] ); ?>">3</span>
					</span>
					<span class="cmm-cartset__text"><?php echo esc_html( CMM_Cart::icon_text() ); ?></span>
					<span class="cmm-cartset__badge cmm-cartset__badge--text" style="background:<?php echo esc_attr( $s['accent_color'] ); ?>">3</span>
					<span class="cmm-cartset__total">1 250 kr</span>
				</div>
				<div class="cmm-cartset__actions">
					<?php self::image_tile( 's[cart_icon_img]', $img, (string) $url, __( 'Back to the standard icon', 'restaurant-menu-manager' ) ); ?>
					<p class="cmm-hint"><?php esc_html_e( 'A square PNG with a transparent background works best.', 'restaurant-menu-manager' ); ?></p>
				</div>
			</div>
			<?php // On each screen (tablet / phone empty: as the larger screen); the preview shows the screen chosen. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-cartset__fields">
				<?php self::device_field( 'cart_icon_view', __( 'What to show', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_view'] ), array( 'choices' => CMM_Cart::icon_views(), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'cart_icon_size', __( 'Size of the icon', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_size'] ), array( 'min' => 14, 'max' => 64, 'unit' => 'px', 'chain' => '22' ) ); ?>
				<?php self::device_field( 'cart_icon_show', __( 'Next to the icon or text', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_show'] ), array( 'choices' => CMM_Cart::icon_shows(), 'labels' => true, 'chain' => '' ) ); ?>
				<p class="cmm-field cmm-cartset__textfield"><label for="cmm-cart-icon-text"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></label>
					<input type="text" id="cmm-cart-icon-text" name="s[cart_icon_text]" value="<?php echo esc_attr( $s['cart_icon_text'] ); ?>" placeholder="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>" data-default="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>">
				</p>
			</div>
			<?php // The text's own font (Settings → Appearance → Basics → Fonts: the main and headings fonts). ?>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Text of the cart icon', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carticon' ); ?>
			<?php self::cart_shortcodes_link(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Texts: the texts the customers see, each with the standard
	 * text of the website as the hint. Empty = the standard text.
	 */
	protected static function texts_section() {
		$saved = CMM_Texts::saved();
		// The standard texts as the customers see them: in the language of the website.
		CMM_I18n::load( CMM_I18n::locale( 'site' ) );
		$site = array();
		foreach ( CMM_Texts::groups() as $g ) {
			foreach ( $g[1] as $o ) {
				$site[ $o ] = __( $o, 'restaurant-menu-manager' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the plugin's own texts.
			}
		}
		CMM_I18n::load( CMM_I18n::locale( 'admin' ) );
		?>
		<input type="hidden" name="cmm_texts_sent" value="1">
		<div class="cmm-card cmm-texts__intro">
			<p><?php esc_html_e( 'The texts your customers see on the website. Write your own text, or leave the field empty for the standard one (shown in grey).', 'restaurant-menu-manager' ); ?></p>
			<p class="cmm-field"><label for="cmm-texts-find" class="screen-reader-text"><?php esc_html_e( 'Find a text', 'restaurant-menu-manager' ); ?></label>
				<input type="search" id="cmm-texts-find" class="regular-text cmm-texts__find" placeholder="<?php esc_attr_e( 'Find a text…', 'restaurant-menu-manager' ); ?>" autocomplete="off">
			</p>
			<p class="cmm-hint cmm-texts__none" hidden><?php esc_html_e( 'No text found.', 'restaurant-menu-manager' ); ?></p>
		</div>
		<?php foreach ( CMM_Texts::groups() as $gid => $g ) : ?>
			<div class="cmm-card cmm-texts__group">
				<h3><?php echo esc_html( $g[0] ); ?></h3>
				<table class="form-table cmm-texts__table" role="presentation">
					<tbody>
						<?php
						foreach ( $g[1] as $o ) :
							$k     = CMM_Texts::key( $o );
							$id    = 'cmm-text-' . $k;
							$value = isset( $saved[ $k ] ) ? $saved[ $k ] : '';
							$long  = strlen( $site[ $o ] ) > 50;
							?>
							<tr class="cmm-texts__row">
								<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( __( $o, 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText ?></label></th>
								<td>
									<?php if ( $long ) : ?>
										<textarea id="<?php echo esc_attr( $id ); ?>" name="t[<?php echo esc_attr( $k ); ?>]" rows="2" class="large-text" placeholder="<?php echo esc_attr( $site[ $o ] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
									<?php else : ?>
										<input type="text" id="<?php echo esc_attr( $id ); ?>" name="t[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $site[ $o ] ); ?>">
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Copy / delete / publish menu.
	 */
	public static function handle_menu_action() {
		self::guard( 'cmm_menu_action' );
		$id   = absint( isset( $_GET['menu'] ) ? $_GET['menu'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		$do   = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		$list = admin_url( 'admin.php?page=cmm-menus' );
		$menu = CMM_DB::menu( $id );
		if ( ! $menu ) {
			self::back( $list, 'invalid' );
		}
		switch ( $do ) {
			case 'copy':
				$new = CMM_DB::copy_menu( $id );
				self::back( admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $new ), 'copied' );
				break;
			case 'delete':
				CMM_DB::delete_menu( $id );
				self::back( $list, 'deleted' );
				break;
			case 'publish':
			case 'unpublish':
				$menu['status'] = 'publish' === $do ? 'published' : 'draft';
				CMM_DB::save_menu( $menu, $id );
				self::back( $list, 'saved' );
				break;
		}
		self::back( $list, 'invalid' );
	}

	/* =====================================================================
	 * Prices
	 * =================================================================== */

	/**
	 * Prices: the tabs, “Change prices” (the change shown while it is set,
	 * dishes left out or typed by hand, then made or planned; the last change
	 * can be undone) and “All prices” (every price in one list). The tables
	 * are drawn by admin-prices.js.
	 */
	protected static function prices_tabs() {
		$s        = cmm_settings();
		$schedule = cmm_feature( 'price_schedule' );
		$groups   = cmm_feature( 'price_groups' ) && CMM_DB::price_groups();
		$tabs     = array(
			'change'  => __( 'Change prices', 'restaurant-menu-manager' ),
			'list'    => __( 'All prices', 'restaurant-menu-manager' ),
			'planned' => $schedule ? __( 'Scheduled', 'restaurant-menu-manager' ) : '',
			'groups'  => cmm_feature( 'price_groups' ) ? __( 'Price groups', 'restaurant-menu-manager' ) : '',
			'history' => $schedule ? __( 'Price history', 'restaurant-menu-manager' ) : '',
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Prices', 'restaurant-menu-manager' ); ?>" data-remember="prices">
			<?php $first = true; foreach ( array_filter( $tabs ) as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-ptab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-psub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>

		<div class="cmm-subpanel" id="cmm-psub-change" role="tabpanel" aria-labelledby="cmm-ptab-change">
			<div class="cmm-card cmm-pc-last" id="cmm-pc-last" hidden>
				<span class="dashicons dashicons-backup" aria-hidden="true"></span>
				<span class="cmm-pc-last__text"></span>
				<button type="button" class="cmm-btn" id="cmm-pc-undo"><?php esc_html_e( 'Undo this change', 'restaurant-menu-manager' ); ?></button>
			</div>
			<div class="cmm-pricebox">
				<form class="cmm-card cmm-form cmm-pc-form" id="cmm-pc-form" autocomplete="off">
					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">1</span> <?php esc_html_e( 'Which dishes?', 'restaurant-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="pick" value="0" checked> <?php esc_html_e( 'All dishes', 'restaurant-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="pick" value="1"> <?php esc_html_e( 'Only in some categories or menus', 'restaurant-menu-manager' ); ?></label>
						<div class="cmm-pc-pick" id="cmm-pc-pick" hidden>
							<div class="cmm-pc-pick__col">
								<h4><?php esc_html_e( 'Categories', 'restaurant-menu-manager' ); ?></h4>
								<?php foreach ( CMM_DB::category_tree() as $c ) : ?>
									<label class="cmm-choice<?php echo $c['depth'] ? ' is-sub' : ''; ?>"><input type="checkbox" name="cats" value="<?php echo (int) $c['id']; ?>"> <?php echo esc_html( $c['name'] ); ?></label>
								<?php endforeach; ?>
							</div>
							<div class="cmm-pc-pick__col">
								<h4><?php esc_html_e( 'Menus', 'restaurant-menu-manager' ); ?></h4>
								<?php foreach ( CMM_DB::menus() as $m ) : ?>
									<label class="cmm-choice"><input type="checkbox" name="menus" value="<?php echo (int) $m['id']; ?>"> <?php echo esc_html( $m['name'] ); ?></label>
								<?php endforeach; ?>
							</div>
						</div>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">2</span> <?php esc_html_e( 'How much?', 'restaurant-menu-manager' ); ?></legend>
						<div class="cmm-inline">
							<select name="direction" aria-label="<?php esc_attr_e( 'How', 'restaurant-menu-manager' ); ?>">
								<option value="up"><?php esc_html_e( 'Raise prices by', 'restaurant-menu-manager' ); ?></option>
								<option value="down"><?php esc_html_e( 'Lower prices by', 'restaurant-menu-manager' ); ?></option>
								<option value="set"><?php esc_html_e( 'Set the price to', 'restaurant-menu-manager' ); ?></option>
							</select>
							<input type="text" inputmode="decimal" name="value" class="small-text cmm-input-big" placeholder="10" aria-label="<?php esc_attr_e( 'How much?', 'restaurant-menu-manager' ); ?>">
							<select name="unit" aria-label="<?php esc_attr_e( 'Unit', 'restaurant-menu-manager' ); ?>">
								<option value="percent"><?php esc_html_e( 'percent (%)', 'restaurant-menu-manager' ); ?></option>
								<?php /* translators: %s: the currency, e.g. kr. */ ?>
								<option value="amount"><?php echo esc_html( sprintf( __( 'amount (%s)', 'restaurant-menu-manager' ), $s['currency'] ) ); ?></option>
							</select>
						</div>
						<p class="cmm-field"><label for="cmm-pc-rounding"><?php esc_html_e( 'Rounding', 'restaurant-menu-manager' ); ?></label>
							<select id="cmm-pc-rounding" name="rounding">
								<?php foreach ( CMM_Prices::roundings() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'whole', $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<?php if ( $groups ) : ?>
							<label class="cmm-choice"><input type="checkbox" name="groups" value="1"> <?php esc_html_e( 'Also change the prices of their price groups', 'restaurant-menu-manager' ); ?></label>
						<?php endif; ?>
					</fieldset>
				</form>

				<div class="cmm-card cmm-pc-preview" aria-live="polite">
					<h2><?php esc_html_e( 'What changes', 'restaurant-menu-manager' ); ?></h2>
					<p class="cmm-pc-label cmm-hint"></p>
					<div class="cmm-pc-table" id="cmm-pc-table"><p class="cmm-hint"><?php esc_html_e( 'Enter how much, and the new prices show here at once.', 'restaurant-menu-manager' ); ?></p></div>
					<div class="cmm-pc-foot">
						<span class="cmm-pc-sum" id="cmm-pc-sum"></span>
						<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-pc-apply" disabled><?php esc_html_e( 'Change the prices now', 'restaurant-menu-manager' ); ?></button>
					</div>
					<p class="cmm-pc-msg" id="cmm-pc-msg" role="status"></p>
				</div>
			</div>
		</div>

		<div class="cmm-subpanel" id="cmm-psub-list" role="tabpanel" aria-labelledby="cmm-ptab-list" hidden>
			<div class="cmm-card cmm-pl">
				<h2><?php esc_html_e( 'All prices', 'restaurant-menu-manager' ); ?></h2>
				<p class="cmm-hint"><?php esc_html_e( 'Change any prices here and save them together. Every change goes into the price history.', 'restaurant-menu-manager' ); ?></p>
				<p class="cmm-field cmm-pl-search"><label for="cmm-pl-q" class="screen-reader-text"><?php esc_html_e( 'Search by name…', 'restaurant-menu-manager' ); ?></label><input type="search" id="cmm-pl-q" placeholder="<?php esc_attr_e( 'Search by name…', 'restaurant-menu-manager' ); ?>"></p>
				<div class="cmm-pl-table" id="cmm-pl-table"></div>
				<div class="cmm-pl-bar">
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-pl-save" disabled><?php esc_html_e( 'Save prices', 'restaurant-menu-manager' ); ?></button>
					<span class="cmm-pc-msg" id="cmm-pl-msg" role="status"></span>
				</div>
			</div>
		</div>
		<?php
	}

	public static function page_prices() {
		$groups = CMM_DB::price_groups();
		$units  = cmm_units();
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Prices', 'restaurant-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<?php self::prices_tabs(); ?>

			<div class="cmm-subpanel" id="cmm-psub-planned" role="tabpanel" aria-labelledby="cmm-ptab-planned" hidden>
			<div class="cmm-card">
				<h2><?php esc_html_e( 'Scheduled price changes', 'restaurant-menu-manager' ); ?></h2>
				<?php $planned = CMM_Prices::scheduled( 'pending' ); ?>
				<?php if ( ! $planned ) : ?>
					<p><?php esc_html_e( 'No scheduled changes.', 'restaurant-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'When', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Change', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Scheduled by', 'restaurant-menu-manager' ); ?></th><th></th></tr></thead>
						<tbody>
						<?php foreach ( $planned as $p ) : ?>
							<?php
							$scope = json_decode( $p['scope'], true );
							$u     = get_userdata( (int) $p['created_by'] );
							?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $p['run_at'], 'd.m.Y H:i' ) ); ?></td>
								<td><?php echo esc_html( CMM_Prices::scope_label( is_array( $scope ) ? $scope : array() ) ); ?><?php echo $p['note'] ? '<br><em>' . esc_html( $p['note'] ) . '</em>' : ''; ?></td>
								<td><?php echo esc_html( CMM_Prices::describe( $p ) ); ?></td>
								<td><?php echo esc_html( $u ? $u->display_name : '' ); ?></td>
								<td><a class="cmm-btn cmm-btn--danger cmm-btn--small" data-confirm="<?php esc_attr_e( 'Cancel this scheduled change?', 'restaurant-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_cancel_schedule&id=' . $p['id'] ), 'cmm_cancel_schedule' ) ); ?>"><?php esc_html_e( 'Cancel', 'restaurant-menu-manager' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>

			</div>

			<div class="cmm-subpanel" id="cmm-psub-groups" role="tabpanel" aria-labelledby="cmm-ptab-groups" hidden>
			<div class="cmm-card">
				<h2><?php esc_html_e( 'Shared price groups', 'restaurant-menu-manager' ); ?></h2>
				<p class="cmm-hint"><?php esc_html_e( 'Several dishes with one price, e.g. “Small dishes – 89 kr”. A change here applies to all of them. The group is chosen in the dish window under “Advanced settings”.', 'restaurant-menu-manager' ); ?></p>
				<div class="cmm-table-scroll">
				<table class="widefat cmm-table cmm-groups">
					<thead><tr><th><?php esc_html_e( 'Name', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Price', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Price applies to', 'restaurant-menu-manager' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_merge( array_values( $groups ), array( array( 'id' => 0, 'name' => '', 'price' => null, 'price_unit' => 'piece' ) ) ) as $g ) : ?>
						<tr>
							<td colspan="5">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-group-form">
									<?php wp_nonce_field( 'cmm_save_group' ); ?>
									<input type="hidden" name="action" value="cmm_save_group">
									<input type="hidden" name="id" value="<?php echo esc_attr( $g['id'] ); ?>">
									<input type="text" name="name" value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="<?php esc_attr_e( 'New price group…', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Name', 'restaurant-menu-manager' ); ?>">
									<input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr( null === $g['price'] ? '' : CMM_Quote::num( $g['price'] ) ); ?>" placeholder="<?php esc_attr_e( 'Price', 'restaurant-menu-manager' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Price', 'restaurant-menu-manager' ); ?>">
									<select name="price_unit" aria-label="<?php esc_attr_e( 'Price applies to', 'restaurant-menu-manager' ); ?>">
										<?php foreach ( $units as $k => $u ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $g['price_unit'] ); ?>><?php echo esc_html( $u['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="cmm-btn cmm-btn--primary"><?php echo $g['id'] ? esc_html__( 'Save', 'restaurant-menu-manager' ) : '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . esc_html__( 'Add', 'restaurant-menu-manager' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed icon markup. ?></button>
									<?php if ( $g['id'] ) : ?>
										<a class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Delete the price group? The dishes get their own price back.', 'restaurant-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_delete_group&id=' . $g['id'] ), 'cmm_delete_group' ) ); ?>"><?php esc_html_e( 'Delete', 'restaurant-menu-manager' ); ?></a>
									<?php endif; ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>

			</div>

			<div class="cmm-subpanel" id="cmm-psub-history" role="tabpanel" aria-labelledby="cmm-ptab-history" hidden>
			<div class="cmm-card">
				<h2><?php esc_html_e( 'Price history', 'restaurant-menu-manager' ); ?></h2>
				<?php $history = CMM_DB::price_history( 0, 200 ); ?>
				<?php if ( ! $history ) : ?>
					<p><?php esc_html_e( 'No price changes recorded yet.', 'restaurant-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Dish', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Before', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'After', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Changed by', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'How', 'restaurant-menu-manager' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $history as $h ) : ?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $h['created_at'] ) ); ?></td>
								<td><?php echo esc_html( $h['dish_name'] ? $h['dish_name'] : __( '(deleted dish)', 'restaurant-menu-manager' ) ); ?></td>
								<td><?php echo null === $h['old_value'] ? '–' : esc_html( cmm_money( $h['old_value'] ) ); ?></td>
								<td><strong><?php echo null === $h['new_value'] ? '–' : esc_html( cmm_money( $h['new_value'] ) ); ?></strong></td>
								<td><?php echo esc_html( $h['user_name'] ); ?></td>
								<td><?php echo esc_html( CMM_DB::source_label( $h['source'] ) . ( $h['note'] ? ' – ' . $h['note'] : '' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>
			</div>
		</div>
		<?php
	}

	public static function handle_cancel_schedule() {
		self::guard( 'cmm_cancel_schedule' );
		CMM_Prices::cancel( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'cancelled' );
	}

	public static function handle_save_group() {
		self::guard( 'cmm_save_group' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); CMM_DB::save_price_group() sanitizes.
		if ( empty( $post['id'] ) && '' === trim( (string) ( isset( $post['name'] ) ? $post['name'] : '' ) ) ) {
			self::back( admin_url( 'admin.php?page=cmm-prices' ), 'invalid' );
		}
		CMM_DB::save_price_group( $post, absint( isset( $post['id'] ) ? $post['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'saved' );
	}

	public static function handle_delete_group() {
		self::guard( 'cmm_delete_group' );
		CMM_DB::delete_price_group( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'deleted' );
	}

	/* =====================================================================
	 * Import / export
	 * =================================================================== */

	/**
	 * Settings → Import and export (CSV): administrators only. Outside the
	 * settings form – the import has its own form.
	 */
	/**
	 * Menus page → “Menu in Excel”: download all dishes as a file for Excel and
	 * bring them back (CMM_Import_Export). For menu managers too.
	 */
	protected static function excel_section() {
		$result = get_transient( 'cmm_import_result_' . get_current_user_id() );
		delete_transient( 'cmm_import_result_' . get_current_user_id() );
		?>
			<?php if ( is_array( $result ) ) : ?>
				<?php if ( ! empty( $result['error'] ) ) : ?>
					<div class="notice notice-error"><p><?php echo esc_html( $result['error'] ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: 1: created, 2: updated */ __( 'Import finished: %1$d new dishes, %2$d updated.', 'restaurant-menu-manager' ), $result['created'], $result['updated'] ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>
			<h2 class="cmm-section-title" id="cmm-excel"><?php esc_html_e( 'Menu in Excel', 'restaurant-menu-manager' ); ?></h2>
			<p class="cmm-hint"><?php esc_html_e( 'For changing many dishes and prices at once in Excel.', 'restaurant-menu-manager' ); ?></p>
			<div class="cmm-excel">
				<div class="cmm-card">
					<ol class="cmm-steps">
						<li><?php esc_html_e( 'Click “Excel” on a menu card and open the file in Excel.', 'restaurant-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Change or add rows. Keep the column headings.', 'restaurant-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Save as “CSV UTF-8” and upload it here.', 'restaurant-menu-manager' ); ?></li>
					</ol>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_import' ); ?>
						<input type="hidden" name="action" value="cmm_import">
						<p><input type="file" name="cmm_file" accept=".csv,text/csv" required></p>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="update" checked> <?php esc_html_e( 'Update existing dishes and add new ones', 'restaurant-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="add"> <?php esc_html_e( 'Just add all rows as new dishes', 'restaurant-menu-manager' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Start import', 'restaurant-menu-manager' ); ?></button></p>
					</form>
					<p class="cmm-hint"><?php esc_html_e( 'The dishes go into the right menu by themselves (the “Menu: …” column). Price changes go into the price history. Missing categories and menus are created.', 'restaurant-menu-manager' ); ?></p>
				</div>
				<?php // The columns of the file next to the import (open: there is room for it). ?>
				<details class="cmm-card cmm-help" open>
				<summary><?php esc_html_e( 'Columns in the file', 'restaurant-menu-manager' ); ?></summary>
				<ul>
					<li><strong>ID</strong> – <?php esc_html_e( 'leave empty for new dishes', 'restaurant-menu-manager' ); ?></li>
					<li><strong><?php esc_html_e( 'Price unit', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', wp_list_pluck( cmm_units(), 'label' ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'Allergens', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_allergens() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Labels', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_diets() ) ); ?></li>
					<li><strong><?php esc_html_e( 'From price / Hidden', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( CMM_Import_Export::yes_word() . ' / ' . CMM_Import_Export::no_word() ); ?></li>
					<li><strong><?php echo esc_html( CMM_Import_Export::menu_column( '…' ) ); ?></strong> – <?php echo esc_html( sprintf( /* translators: %s: the word for yes */ __( 'one column per menu: empty = not in the menu, “%s” = in it at the dish’s price, a number = in it with an own price. A new column adds a new menu.', 'restaurant-menu-manager' ), CMM_Import_Export::yes_word() ) ); ?></li>
				</ul>
				</details>
			</div>
		<?php
	}

	/**
	 * Settings → Import and export: full backup with photos (CMM_Backup).
	 */
	protected static function backup_section() {
		$result = CMM_Backup::take_result();
		// The results of "Reset the settings" and "Delete everything" are shown in their own boxes.
		$reset   = $result && isset( $result['for'] ) && 'reset' === $result['for'] ? $result : null;
		$deleted = $result && isset( $result['for'] ) && 'delete' === $result['for'] ? $result : null;
		$result  = $deleted || $reset ? null : $result;
		?>
		<h2 class="cmm-section-title" id="cmm-backup"><?php esc_html_e( 'Backup and restore', 'restaurant-menu-manager' ); ?></h2>
		<p class="cmm-hint"><?php esc_html_e( 'A ZIP file with the photos in it, which only this plugin can open. For a copy before big changes or to move the menu to another website.', 'restaurant-menu-manager' ); ?></p>
		<?php if ( $result ) : ?>
			<?php if ( ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-success inline"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: categories, 2: dishes, 3: menus, 4: photos */
							__( 'The backup has been restored: %1$d categories, %2$d dishes, %3$d menus, %4$d photos.', 'restaurant-menu-manager' ),
							$result['categories'],
							$result['dishes'],
							$result['menus'],
							$result['photos']
						)
					);
					if ( $result['failed'] ) {
						/* translators: %d: number of photos */
						echo ' ' . esc_html( sprintf( _n( '%d photo could not be added.', '%d photos could not be added.', $result['failed'], 'restaurant-menu-manager' ), $result['failed'] ) );
					}
					if ( ! empty( $result['kept'] ) ) {
						echo ' ' . esc_html__( 'The settings and texts of this website stay as they were.', 'restaurant-menu-manager' );
					} elseif ( isset( $result['texts'] ) ) {
						echo ' ' . esc_html__( 'The settings and texts are restored too.', 'restaurant-menu-manager' );
					}
					?>
				</p></div>
				<?php if ( ! empty( $result['notes'] ) ) : ?>
					<div class="notice notice-warning inline">
						<?php foreach ( (array) $result['notes'] as $note ) : ?>
							<p><?php echo esc_html( $note ); ?></p>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( ! CMM_Backup::available() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'This server cannot make ZIP files (the PHP extension “zip” is missing).', 'restaurant-menu-manager' ); ?></p></div>
		<?php else : ?>
			<div class="cmm-row cmm-row--top">
				<div class="cmm-card cmm-bk">
					<h2><?php esc_html_e( 'Download a backup', 'restaurant-menu-manager' ); ?></h2>
					<div class="cmm-bk__opt">
						<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_backup_export' ), 'cmm_backup_export' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download full backup (ZIP)', 'restaurant-menu-manager' ); ?></a></p>
						<p><strong><?php esc_html_e( 'In it:', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'dishes, categories, menus, price groups, the price history and scheduled price changes, photos – and all the settings (appearance, ordering on the website, general, prices) and the texts.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-hint"><?php esc_html_e( 'Restoring it makes the menu on the other website the same as here: the dishes and the look.', 'restaurant-menu-manager' ); ?></p>
					</div>
					<div class="cmm-bk__opt">
						<p><a class="cmm-btn cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_backup_export&only=data' ), 'cmm_backup_export' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download only the dishes (ZIP)', 'restaurant-menu-manager' ); ?></a></p>
						<p><strong><?php esc_html_e( 'In it:', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'dishes, categories, menus, price groups, the price history and scheduled price changes, photos. No settings and no texts.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-hint"><?php esc_html_e( 'Restoring it changes the dishes, not the look: the website keeps its own settings and texts.', 'restaurant-menu-manager' ); ?></p>
					</div>
					<p class="cmm-hint cmm-bk__never"><?php esc_html_e( 'Never in a backup: the pages of the website with the menu on them, the WPForms form and the orders sent with it, the theme.', 'restaurant-menu-manager' ); ?></p>
				</div>
				<div class="cmm-card cmm-bk">
					<h2><?php esc_html_e( 'Restore from a backup', 'restaurant-menu-manager' ); ?></h2>
					<p><strong><?php esc_html_e( 'What is replaced:', 'restaurant-menu-manager' ); ?></strong></p>
					<ul class="cmm-bk__list">
						<li><?php esc_html_e( 'Always: all dishes, categories, menus, price groups, the price history and scheduled price changes on this website – with the ones in the file.', 'restaurant-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Photos: added to the media library; the ones already there are used again, nothing is deleted.', 'restaurant-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'From a full backup also the settings and texts, unless “Keep the settings and texts of this website” is ticked below. The order form and the cart page only when the same ones are on this website.', 'restaurant-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'From a backup of only the dishes: the settings and texts of this website stay.', 'restaurant-menu-manager' ); ?></li>
					</ul>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Download a backup of the current menu first if you may need it.', 'restaurant-menu-manager' ); ?></p></div>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_backup_import' ); ?>
						<input type="hidden" name="action" value="cmm_backup_import">
						<p><input type="file" name="cmm_backup" accept=".zip,application/zip" required></p>
						<p class="cmm-hint"><?php echo esc_html( sprintf( /* translators: %s: file size */ __( 'Largest file this server accepts: %s.', 'restaurant-menu-manager' ), size_format( wp_max_upload_size() ) ) ); ?></p>
						<label class="cmm-choice"><input type="checkbox" name="cmm_keep_settings" value="1"> <?php esc_html_e( 'Keep the settings and texts of this website (only the dishes from the file; the look does not change)', 'restaurant-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="checkbox" name="cmm_confirm" value="1" required> <?php esc_html_e( 'I understand that the current menu data will be replaced', 'restaurant-menu-manager' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--danger cmm-btn--big" data-confirm="<?php esc_attr_e( 'Replace all dishes, categories and menus with the ones in the backup?', 'restaurant-menu-manager' ); ?>"><?php esc_html_e( 'Restore', 'restaurant-menu-manager' ); ?></button></p>
					</form>
				</div>
			</div>
		<?php endif; ?>
		<?php self::reset_card( $reset ); ?>
		<?php self::delete_all_card( $deleted ); ?>
		<?php
	}

	/**
	 * Settings → Maintenance: “Reset the settings” (all of them and the
	 * texts, back to the defaults; the menu data stays), and “Undo” while the
	 * ones before are kept (CMM_Backup::reset_settings(), undo_reset()).
	 *
	 * @param array|null $result The last result of it (once), or null.
	 */
	protected static function reset_card( $result ) {
		$before = get_option( CMM_Backup::BEFORE_RESET );
		?>
		<div class="cmm-card" id="cmm-reset">
			<h2><?php esc_html_e( 'Reset the settings', 'restaurant-menu-manager' ); ?></h2>
			<?php if ( $result && ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php elseif ( $result ) : ?>
				<div class="notice notice-success inline"><p><?php echo esc_html( 'undo' === $result['done'] ? __( 'The settings are back as they were before the reset.', 'restaurant-menu-manager' ) : __( 'The settings and texts are back to the defaults.', 'restaurant-menu-manager' ) ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'All the settings of the plugin – appearance, ordering on the website, general, prices and texts – back to the defaults. The dishes, categories, menus, prices and photos stay.', 'restaurant-menu-manager' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-reset__form">
				<?php wp_nonce_field( 'cmm_reset_settings' ); ?>
				<input type="hidden" name="action" value="cmm_reset_settings">
				<button type="submit" class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Reset all the settings? The dishes, categories and menus stay. Afterwards it can be undone here.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><?php esc_html_e( 'Reset the settings', 'restaurant-menu-manager' ); ?></button>
			</form>
			<?php if ( is_array( $before ) ) : ?>
				<?php // One step back: the settings before the last reset. ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-reset__form">
					<?php wp_nonce_field( 'cmm_reset_undo' ); ?>
					<input type="hidden" name="action" value="cmm_reset_undo">
					<p class="cmm-hint">
						<?php
						/* translators: %s: date and time */
						echo esc_html( sprintf( __( 'Reset on %s.', 'restaurant-menu-manager' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $before['time'] ) ) );
						?>
					</p>
					<button type="submit" class="cmm-btn" data-confirm="<?php esc_attr_e( 'Put the settings back as they were before the reset? What was changed since then is replaced.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-undo" aria-hidden="true"></span><?php esc_html_e( 'Put the settings back as before the reset', 'restaurant-menu-manager' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Maintenance: "Delete everything", with the password of the user
	 * logged in (CMM_Backup::delete_all()).
	 *
	 * @param array|null $result The last result of it (once), or null.
	 */
	protected static function delete_all_card( $result ) {
		$user = wp_get_current_user();
		?>
		<div class="cmm-card cmm-danger-zone" id="cmm-delete-all">
			<h2><?php esc_html_e( 'Delete everything', 'restaurant-menu-manager' ); ?></h2>
			<?php if ( $result && ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php elseif ( $result ) : ?>
				<div class="notice notice-success inline"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: categories, 2: dishes, 3: menus */
							__( 'Everything has been deleted: %1$d categories, %2$d dishes, %3$d menus.', 'restaurant-menu-manager' ),
							$result['categories'],
							$result['dishes'],
							$result['menus']
						)
					);
					if ( ! empty( $result['settings'] ) ) {
						echo ' ' . esc_html__( 'The settings and texts are back to the defaults.', 'restaurant-menu-manager' );
					}
					?>
				</p></div>
			<?php endif; ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'All dishes, categories, menus, price groups, the price history, scheduled price changes and orders not yet sent are deleted for good.', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'Photos stay in the media library. Download a backup first if you may need the menu again.', 'restaurant-menu-manager' ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
				<?php wp_nonce_field( 'cmm_delete_all' ); ?>
				<input type="hidden" name="action" value="cmm_delete_all">
				<p><label class="cmm-choice"><input type="checkbox" name="cmm_reset_settings" value="1"> <?php esc_html_e( 'Also put the settings and texts back to the defaults', 'restaurant-menu-manager' ); ?></label></p>
				<p class="cmm-field">
					<label for="cmm-delete-password">
						<?php
						/* translators: %s: user name */
						echo esc_html( sprintf( __( 'Your password (%s)', 'restaurant-menu-manager' ), $user->user_login ) );
						?>
					</label>
					<input type="password" id="cmm-delete-password" name="cmm_password" autocomplete="current-password" required>
				</p>
				<p><button type="submit" class="cmm-btn cmm-btn--danger cmm-btn--big" data-confirm="<?php esc_attr_e( 'Delete all dishes, categories and menus? This cannot be undone.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Delete everything', 'restaurant-menu-manager' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/* =====================================================================
	 * Settings
	 * =================================================================== */

	/**
	 * Settings sections: key => [title, dashicon, has fields to save].
	 * The page shows them as a menu on the left with one panel each.
	 */
	protected static function settings_tabs() {
		return array(
			'general'    => array( __( 'General', 'restaurant-menu-manager' ), 'dashicons-admin-generic', true ),
			'design'     => array( __( 'Appearance', 'restaurant-menu-manager' ), 'dashicons-layout', true ),
			'prices'     => array( __( 'Prices', 'restaurant-menu-manager' ), 'dashicons-money-alt', true ),
			'ordering'   => array( __( 'Ordering on the website', 'restaurant-menu-manager' ), 'dashicons-cart', true ),
			'texts'      => array( __( 'Texts', 'restaurant-menu-manager' ), 'dashicons-editor-textcolor', true ),
			'shortcodes' => array( __( 'Shortcodes', 'restaurant-menu-manager' ), 'dashicons-shortcode', false ),
			'access'   => array( __( 'Access', 'restaurant-menu-manager' ), 'dashicons-groups', false ),
			'import'     => array( __( 'Maintenance', 'restaurant-menu-manager' ), 'dashicons-admin-tools', false ),
		);
	}

	/**
	 * Start of a settings panel.
	 *
	 * @param string $key Section key.
	 */
	protected static function panel_open( $key ) {
		$tab = self::settings_tabs()[ $key ];
		echo '<section class="cmm-panel" id="cmm-tab-' . esc_attr( $key ) . '" data-panel="' . esc_attr( $key ) . '"' . ( $tab[2] ? '' : ' data-nosave' ) . ' aria-labelledby="cmm-tab-' . esc_attr( $key ) . '-title">';
		echo '<h2 class="cmm-panel__title" id="cmm-tab-' . esc_attr( $key ) . '-title" tabindex="-1">' . esc_html( $tab[0] ) . '</h2>';
	}

	/**
	 * Screens a setting can differ on: key => [ name, longer name, icon ].
	 *
	 * @return array
	 */
	protected static function devices() {
		return array(
			'd' => array( __( 'Computer', 'restaurant-menu-manager' ), __( 'Computer (wider than 1024 px)', 'restaurant-menu-manager' ), 'dashicons-desktop' ),
			't' => array( __( 'Tablet', 'restaurant-menu-manager' ), __( 'Tablet (up to 1024 px)', 'restaurant-menu-manager' ), 'dashicons-tablet' ),
			'm' => array( __( 'Phone', 'restaurant-menu-manager' ), __( 'Phone (up to 600 px)', 'restaurant-menu-manager' ), 'dashicons-smartphone' ),
		);
	}

	/**
	 * The computer / tablet / phone icons at the end of a field's label row:
	 * they choose which screen's value the field shows (admin-cart.js: all
	 * such fields switch together).
	 */
	protected static function device_switch() {
		?>
		<span class="cmm-devices" role="group" aria-label="<?php esc_attr_e( 'Screen', 'restaurant-menu-manager' ); ?>">
			<?php foreach ( self::devices() as $dev => $meta ) : ?>
				<button type="button" class="cmm-devices__btn<?php echo 'd' === $dev ? ' is-active' : ''; ?>" data-dev="<?php echo esc_attr( $dev ); ?>" aria-pressed="<?php echo 'd' === $dev ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $meta[1] ); ?>" aria-label="<?php echo esc_attr( $meta[1] ); ?>"><span class="dashicons <?php echo esc_attr( $meta[2] ); ?>" aria-hidden="true"></span></button>
			<?php endforeach; ?>
		</span>
		<?php
	}

	/**
	 * On / off on each screen as one checkbox, the screen icons to its right:
	 * it shows and sets the value of the screen chosen (admin-cart.js). A hidden
	 * field for each screen keeps '1' / '0'; tablet and phone '' = as the larger
	 * screen (a tick that equals the larger screen's goes back to that).
	 *
	 * @param string $key    Setting (an array d / t / m).
	 * @param string $id     Its id base.
	 * @param string $label  Text by the checkbox.
	 * @param array  $values d / t / m => '1' / '0' / ''.
	 * @param array  $args   tip; one: one value for every screen (no screen icons; the
	 *                       tablet and phone empty: as the computer).
	 */
	protected static function device_check( $key, $id, $label, $values, $args ) {
		$on  = '0' !== (string) ( isset( $values['d'] ) ? $values['d'] : '1' );
		$one = ! empty( $args['one'] );
		?>
		<div class="cmm-field cmm-resp cmm-resp--check"<?php echo $one ? ' data-one="1"' : ''; ?>>
			<div class="cmm-resp__head">
				<label class="cmm-choice"><input type="checkbox" class="cmm-resp__check" id="<?php echo esc_attr( $id ); ?>" <?php checked( $on ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php if ( ! empty( $args['tip'] ) ) : ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $args['tip'] ); ?>" data-tip="<?php echo esc_attr( $args['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				<?php endif; ?>
				<?php if ( ! $one ) : ?>
					<?php self::device_switch(); ?>
				<?php endif; ?>
			</div>
			<?php foreach ( array_keys( self::devices() ) as $dev ) : ?>
				<?php $val = $one || ! isset( $values[ $dev ] ) ? '' : (string) $values[ $dev ]; ?>
				<input type="hidden" id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( 's[' . $key . '][' . $dev . ']' ); ?>" value="<?php echo esc_attr( 'd' === $dev ? ( $on ? '1' : '0' ) : $val ); ?>">
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * A number (or a list) with its own value on each screen: the label, the
	 * screen icons, and the field of the screen chosen.
	 *
	 * @param string $key    Setting (an array d / t / m).
	 * @param string $label  Label.
	 * @param array  $values d / t / m => value.
	 * @param array  $args   min, max, step, unit, choices (a list instead of a number:
	 *                       values, or value => label with 'labels'), chain (may be
	 *                       empty: the computer's greyed value, then the larger
	 *                       screen's; a list: tablet and phone get “as the larger”),
	 *                       switch (false: the screen icons are elsewhere in its card,
	 *                       e.g. at the right of its title).
	 */
	protected static function device_field( $key, $label, $values, $args ) {
		$id     = 'cmm-' . str_replace( '_', '-', $key );
		$values = cmm_dev_values( $values );
		$chain  = isset( $args['chain'] );
		$step   = isset( $args['step'] ) ? $args['step'] : 1;
		if ( ! empty( $args['check'] ) ) {
			self::device_check( $key, $id, $label, $values, $args );
			return;
		}
		if ( ! empty( $args['choices'] ) && empty( $args['labels'] ) ) {
			$args['choices'] = array_combine( array_map( 'strval', $args['choices'] ), array_map( 'strval', $args['choices'] ) );
		}
		?>
		<div class="cmm-field cmm-resp<?php echo $chain ? ' cmm-resp--chain' : ''; ?>">
			<div class="cmm-resp__head">
				<label for="<?php echo esc_attr( $id ); ?>-d"><?php echo esc_html( $label ); ?></label>
				<?php if ( ! empty( $args['tip'] ) ) : ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $args['tip'] ); ?>" data-tip="<?php echo esc_attr( $args['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				<?php endif; ?>
				<?php if ( ! isset( $args['switch'] ) || $args['switch'] ) : ?>
					<?php self::device_switch(); ?>
				<?php endif; ?>
			</div>
			<div class="cmm-resp__row">
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<?php
					$name = 's[' . $key . '][' . $dev . ']';
					$val  = isset( $values[ $dev ] ) ? $values[ $dev ] : '';
					$aria = $label . ' – ' . $meta[0];
					?>
					<?php if ( ! empty( $args['choices'] ) ) : ?>
						<select id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $aria ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
							<?php if ( $chain && 'd' !== $dev ) : ?>
								<?php // Its text: the larger screen's choice, greyed (admin-cart.js). ?>
								<option value="" class="cmm-resp__inherit" <?php selected( '', (string) $val ); ?>>↑</option>
							<?php endif; ?>
							<?php foreach ( $args['choices'] as $c => $text ) : ?>
								<?php
								if ( '' === (string) $c && $chain && 'd' !== $dev ) {
									continue; // Empty on a tablet / phone: as the larger screen.
								}
								if ( 'd' === $dev && ! empty( $args['not_d'] ) && in_array( (string) $c, $args['not_d'], true ) ) {
									continue; // Not on the computer (there: as Default).
								}
								?>
								<option value="<?php echo esc_attr( $c ); ?>" <?php selected( (string) $c, (string) $val ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="number" id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $val ); ?>" min="<?php echo esc_attr( (string) $args['min'] ); ?>" max="<?php echo esc_attr( (string) $args['max'] ); ?>" step="<?php echo esc_attr( (string) $step ); ?>"<?php echo $chain && 'd' === $dev ? ' placeholder="' . esc_attr( $args['chain'] ) . '"' : ''; ?><?php echo isset( $args['looks'][ $dev ] ) ? ' data-look="' . esc_attr( (string) $args['looks'][ $dev ] ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $aria ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ! empty( $args['unit_select'] ) ) : ?>
					<?php // The unit chosen in the field (one for every screen). ?>
					<select class="cmm-resp__unitsel" name="<?php echo esc_attr( $args['unit_select'][0] ); ?>" aria-label="<?php echo esc_attr( $label . ' – ' . __( 'Unit', 'restaurant-menu-manager' ) ); ?>">
						<?php foreach ( $args['unit_select'][2] as $u ) : ?>
							<option value="<?php echo esc_attr( $u ); ?>" <?php selected( $u, '' !== $args['unit_select'][1] ? $args['unit_select'][1] : $args['unit_select'][2][0] ); ?>><?php echo esc_html( $u ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php elseif ( ! empty( $args['unit'] ) ) : ?>
					<span class="cmm-resp__unit" aria-hidden="true"><?php echo esc_html( $args['unit'] ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A font: a list (as the website, fonts on every computer, the chosen
	 * Google font), “Google Fonts…” opening a search in the whole catalogue
	 * (admin-colors.js), and “Own…” with a field for any font-family the
	 * website already loads.
	 *
	 * @param string $key   Settings key.
	 * @param string $label Its name.
	 * @param string $value Saved value (see cmm_font_stack()).
	 */
	protected static function font_field( $key, $label, $value ) {
		$id     = 'cmm-' . str_replace( '_', '-', $key );
		$value  = (string) $value;
		$preset = cmm_font_preset( $value );
		$google = cmm_google_font( $value );
		$own    = ! $preset && ! $google && '' !== cmm_font_stack( $value );
		?>
		<div class="cmm-field cmm-fontpick">
			<div class="cmm-resp__head"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></div>
			<select id="<?php echo esc_attr( $id ); ?>" class="cmm-fontpick__list" name="s[<?php echo esc_attr( $key ); ?>]">
				<option value="inherit" data-stack="" <?php selected( ! $preset && ! $google && ! $own ); ?>><?php esc_html_e( 'As on the website', 'restaurant-menu-manager' ); ?></option>
				<optgroup label="<?php esc_attr_e( 'On every computer', 'restaurant-menu-manager' ); ?>">
					<?php foreach ( cmm_fonts() as $k => $f ) : ?>
						<option value="<?php echo esc_attr( 'f:' . $k ); ?>" data-stack="<?php echo esc_attr( $f[1] ); ?>" <?php selected( 'f:' . $k, $value ); ?>><?php echo esc_html( $f[0] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
				<optgroup class="cmm-fontpick__gchosen" label="Google Fonts">
					<?php if ( $google ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" data-stack="<?php echo esc_attr( cmm_font_stack( $value ) ); ?>" data-gparam="<?php echo esc_attr( cmm_google_family_param( $google ) ); ?>" selected><?php echo esc_html( $google[0] ); ?></option>
					<?php endif; ?>
					<option value="__google"><?php esc_html_e( 'Choose from Google Fonts…', 'restaurant-menu-manager' ); ?></option>
				</optgroup>
				<option value="__own" <?php selected( $own ); ?>><?php esc_html_e( 'Own…', 'restaurant-menu-manager' ); ?></option>
			</select>
			<div class="cmm-gfonts" hidden>
				<div class="cmm-gfonts__bar">
					<input type="search" class="cmm-gfonts__q" placeholder="<?php esc_attr_e( 'Search by name…', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search by name…', 'restaurant-menu-manager' ); ?>">
					<button type="button" class="cmm-gfonts__close" aria-label="<?php esc_attr_e( 'Close', 'restaurant-menu-manager' ); ?>">×</button>
				</div>
				<div class="cmm-gfonts__list" aria-label="Google Fonts"></div>
				<?php /* translators: %d: number of fonts. */ ?>
				<p class="cmm-gfonts__count" data-text="<?php esc_attr_e( 'Fonts found: %d', 'restaurant-menu-manager' ); ?>"></p>
			</div>
			<input type="text" class="cmm-fontpick__own" name="s[<?php echo esc_attr( $key ); ?>_own]" value="<?php echo esc_attr( $own ? $value : '' ); ?>" placeholder="&quot;Font name&quot;, sans-serif" aria-label="<?php echo esc_attr( $label . ' – ' . __( 'Own…', 'restaurant-menu-manager' ) ); ?>"<?php echo $own ? '' : ' hidden'; ?>>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Basics → Buttons: a kind of buttons (main,
	 * other) – the colours of each state, the text, the size and the frame
	 * on each screen, a shadow. Empty: as now (the design's).
	 *
	 * @param array  $s Settings.
	 * @param string $p btn1 | btn2.
	 */
	protected static function button_card( $s, $p ) {
		$main   = 'btn1' === $p;
		$as_now = 'Default';
		$accent = (string) $s['accent_color'];
		$tip    = $main
			? __( 'The filled buttons: Add, Add the menu, To the order, Send the order … Empty: as now (the main colour, the corners of Colours and shape). The icon and buttons of categories, filters, tabs and search have their own settings.', 'restaurant-menu-manager' )
			: __( 'The outlined buttons: Cancel, Print, Back … Empty: as now (white with the main colour). The icon and buttons of categories, filters, tabs and search have their own settings.', 'restaurant-menu-manager' );
		$colors = array(
			''        => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
			'_hover'  => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
			'_active' => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
		);
		$names  = array( '' => 'normal', '_hover' => 'hover', '_active' => 'active' );
		$px     = array( 'unit' => 'px', 'chain' => '' );
		?>
		<div class="cmm-card cmm-btnset">
			<h3 class="cmm-label-row"><?php echo esc_html( cmm_button_kinds()[ $p ] ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover', 'active' ), $p ); ?></span></h3>
			<?php $fid = 'cmm-' . $p . '-font'; ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<div class="cmm-field">
					<div class="cmm-resp__head"><label for="<?php echo esc_attr( $fid ); ?>">Font-family</label></div>
					<select id="<?php echo esc_attr( $fid ); ?>" name="s[<?php echo esc_attr( $p . '_font' ); ?>]">
						<option value="" <?php selected( '', (string) $s[ $p . '_font' ] ); ?>><?php echo esc_html( $as_now ); ?></option>
						<option value="main" <?php selected( 'main', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
						<option value="heading" <?php selected( 'heading', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
					</select>
				</div>
				<?php self::device_field( $p . '_size', 'Font-size', cmm_dev_values( $s[ $p . '_size' ] ), array( 'min' => 8, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_weight', 'Font-weight', cmm_dev_values( $s[ $p . '_weight' ] ), array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_transform', 'Text-transform', cmm_dev_values( $s[ $p . '_transform' ] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_letter', 'Letter-spacing', cmm_dev_values( $s[ $p . '_letter' ] ), array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
				<?php self::device_field( $p . '_height', 'Min-height', cmm_dev_values( $s[ $p . '_height' ] ), array( 'min' => 0, 'max' => 120, 'unit' => 'px', 'chain' => '44' ) ); ?>
			</div>
			<?php
			// The frame (as the dish window's): its sides, the space in it, the corners – only for Custom (Default: the design's; what is set kept).
			$custom = 'custom' === $s[ $p . '_frame' ];
			$fsid   = 'cmm-' . $p . '-frame';
			?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="<?php echo esc_attr( $fsid ); ?>"><?php echo esc_html( $main ? __( 'Style of the main button', 'restaurant-menu-manager' ) : __( 'Style of other buttons', 'restaurant-menu-manager' ) ); ?></label>
					<select id="<?php echo esc_attr( $fsid ); ?>" class="cmm-btnframe-pick" name="s[<?php echo esc_attr( $p ); ?>_frame]">
						<option value="" <?php selected( ! $custom ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="custom" <?php selected( $custom ); ?>><?php esc_html_e( 'Custom', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
			</div>
			<div class="cmm-btnframe"<?php echo $custom ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, $p ); ?>
			</div>
			<?php // The colours, each in its state (the switch by the title), the name over the colour. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php foreach ( array( 'bg' => 'Background-color', 'color' => 'Color', 'bcolor' => 'Border-color' ) as $i => $label ) : ?>
					<?php foreach ( $names as $sfx => $state ) : ?>
						<?php $k = $p . '_' . $i . $sfx; ?>
						<div class="cmm-field cmm-stateonly" data-group="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $state ); ?>"<?php echo 'normal' === $state ? '' : ' hidden'; ?>>
							<div class="cmm-resp__head"><span><?php echo esc_html( $label ); ?></span></div>
							<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $colors[ $sfx ][ array_search( $i, array( 'bg', 'color', 'bcolor' ), true ) ], $label . ' – ' . $state, true ); ?>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
			<?php self::shadow_fields( $s, $p, array() ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Basics → Fonts → Typography: one closed row per text of
	 * cmm_type_elements(); empty fields: as now (the design's).
	 *
	 * @param array $s Settings.
	 */
	protected static function typography_card( $s ) {
		$as_now = 'Default';
		$tip    = __( 'Empty: as now (as the design). The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px); empty on a tablet or phone: as on the larger screen. The fonts themselves are chosen above.', 'restaurant-menu-manager' );
		$gtip   = __( 'Fonts marked “Google” are loaded from Google’s servers when the menu is shown. Under GDPR this may need to be mentioned in the privacy policy / cookie consent. The others are on every computer and need nothing.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-typo" data-gfonts="<?php echo esc_url( CMM_URL . 'assets/google-fonts.json?ver=' . cmm_asset_ver( 'google-fonts.json' ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Fonts', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $gtip ); ?>" data-tip="<?php echo esc_attr( $gtip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__fonts">
				<?php self::font_field( 'font_family', __( 'Main font', 'restaurant-menu-manager' ), $s['font_family'] ); ?>
				<?php self::font_field( 'heading_font', __( 'Headings font', 'restaurant-menu-manager' ), $s['heading_font'] ); ?>
				<?php // On each screen; a tablet's or phone's empty one: as the larger screen. ?>
				<?php self::device_field( 'font_size', 'Font-size', cmm_dev_values( $s['font_size'] ), array( 'min' => 12, 'max' => 24, 'unit' => 'px', 'chain' => '', 'tip' => __( 'The base size: all texts of the menu grow with it. Empty: as the design.', 'restaurant-menu-manager' ) ) ); ?>
			</div>
			<div class="cmm-typo__preview" aria-hidden="true">
				<span class="cmm-typo__pv-head"><?php esc_html_e( 'Starters', 'restaurant-menu-manager' ); ?></span>
				<span class="cmm-typo__pv-text"><?php esc_html_e( 'Creamy soup with fresh herbs and homemade bread.', 'restaurant-menu-manager' ); ?> 1234567890</span>
			</div>
			<?php
			// The texts set here (the others under their own tab: Dish cards, Categories, Cart → Icon…); none: no heading.
			$own = array_filter(
				cmm_type_elements(),
				static function ( $meta ) {
					return ! isset( $meta[2] );
				}
			);
			?>
			<?php if ( $own ) : ?>
				<h4 class="cmm-label-row cmm-typo__sub"><?php echo esc_html( 'Typography' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h4>
			<?php endif; ?>
			<?php foreach ( $own as $el => $meta ) : ?>
				<?php
				$k   = 'type_' . $el . '_';
				$set = '' !== cmm_type_value( 'font', isset( $s[ $k . 'font' ] ) && is_scalar( $s[ $k . 'font' ] ) ? $s[ $k . 'font' ] : '' );
				foreach ( array( 'size', 'weight', 'transform', 'line' ) as $prop ) {
					$set = $set || '' !== implode( '', cmm_dev_values( isset( $s[ $k . $prop ] ) ? $s[ $k . $prop ] : '' ) );
				}
				?>
				<details class="cmm-help cmm-typo__row"<?php echo $set ? ' open' : ''; ?>>
					<summary><?php echo esc_html( $meta[0] ); ?><?php if ( $set ) : ?> <span class="cmm-typo__set"><?php esc_html_e( 'changed', 'restaurant-menu-manager' ); ?></span><?php endif; ?></summary>
					<?php self::type_grid( $s, $el ); ?>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * What an empty field shows greyed on each screen: the value set further up the chain ($own, a larger screen's
	 * too), else $look's.
	 *
	 * @param mixed $own  The values it takes after (d / t / m).
	 * @param array $look The look's (d / t / m).
	 * @return array d / t / m.
	 */
	protected static function look_values( $own, $look ) {
		return array_map(
			static function ( $p ) {
				return $p[0];
			},
			cmm_dev_chain_look( $own, $look )
		);
	}

	/**
	 * The typography of a text (cmm_type_elements()): font, size, weight,
	 * transform, line height – on each screen. Empty: as now.
	 *
	 * @param array  $s  Settings.
	 * @param string $el Element.
	 */
	protected static function type_grid( $s, $el, $more = null, $preset = null ) {
		// A preset (the dish cards in a grid): its numbers greyed in the empty fields, its lists' empty choice “Default”.
		$as_now = 'Default'; // Empty: the preset's or as now (one name everywhere).
		$looks  = static function ( $prop ) use ( $preset ) {
			return $preset && isset( $preset[ $prop ] ) ? array( 'looks' => $preset[ $prop ] ) : array();
		};
		$k      = 'type_' . $el . '_';
		$id     = 'cmm-type-' . $el . '-font';
		?>
		<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">
			<div class="cmm-field">
				<div class="cmm-resp__head"><label for="<?php echo esc_attr( $id ); ?>">Font-family</label></div>
				<select id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $k . 'font' ); ?>]">
					<option value="" <?php selected( '', (string) $s[ $k . 'font' ] ); ?>><?php echo esc_html( $as_now ); ?></option>
					<option value="main" <?php selected( 'main', (string) $s[ $k . 'font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
					<option value="heading" <?php selected( 'heading', (string) $s[ $k . 'font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
				</select>
			</div>
			<?php self::device_field( $k . 'size', 'Font-size', $s[ $k . 'size' ], array( 'min' => 8, 'max' => 80, 'unit' => 'px', 'chain' => '' ) + $looks( 'size' ) ); ?>
			<?php self::device_field( $k . 'weight', 'Font-weight', $s[ $k . 'weight' ], array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'transform', 'Text-transform', $s[ $k . 'transform' ], array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'style', 'Font-style', $s[ $k . 'style' ], array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'line', 'Line-height', $s[ $k . 'line' ], array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + $looks( 'line' ) ); ?>
			<?php if ( 'price' === $el ) : ?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[type_price_color]', (string) $s['type_price_color'], (string) $s['accent_color'], 'color', true ); ?>
				</div>
			<?php elseif ( 'fxprice' === $el ) : // Empty: as the price on the dish cards. ?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[type_fxprice_color]', (string) $s['type_fxprice_color'], '' !== (string) $s['type_price_color'] ? (string) $s['type_price_color'] : (string) $s['accent_color'], 'color', true ); ?>
				</div>
			<?php endif; ?>
			<?php
			if ( $more ) {
				$more(); // More fields of the part in the same grid (e.g. its place and colour).
			}
			?>
		</div>
		<?php
	}

	/**
	 * normal / hover / active: which state's values the fields show
	 * (admin-cart.js: all such switches together, as the screen icons).
	 */
	protected static function state_switch( $states = array( 'normal', 'hover', 'active' ), $group = '' ) {
		?>
		<span class="cmm-states" role="group" aria-label="<?php esc_attr_e( 'State', 'restaurant-menu-manager' ); ?>"<?php echo $group ? ' data-group="' . esc_attr( $group ) . '"' : ''; ?>>
			<?php foreach ( $states as $st ) : ?>
				<button type="button" class="cmm-states__btn<?php echo 'normal' === $st ? ' is-active' : ''; ?>" data-state="<?php echo esc_attr( $st ); ?>" aria-pressed="<?php echo 'normal' === $st ? 'true' : 'false'; ?>"><?php echo esc_html( $st ); ?></button>
			<?php endforeach; ?>
		</span>
		<?php
	}

	/**
	 * A colour field. $empty: the field may stay empty (“as normal” / “as the
	 * layout”): it shows $default then, and its Default button empties it.
	 *
	 * @param string $name    Field name.
	 * @param string $value   Saved colour ('' = none).
	 * @param string $default Colour shown when empty; what Default goes back to.
	 * @param string $label   Its name.
	 * @param bool   $empty   May be empty.
	 */
	protected static function color_pick( $name, $value, $default, $label, $empty = false ) {
		$show = '' !== (string) $value ? (string) $value : $default;
		?>
		<span class="cmm-color-pick" data-default="<?php echo esc_attr( $default ); ?>"<?php echo $empty ? ' data-empty="1"' : ''; ?>>
			<input type="hidden" class="cmm-color-pick__value" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
			<button type="button" class="cmm-color-pick__swatch" aria-label="<?php echo esc_attr( $label ); ?>"><span class="cmm-color-pick__chip" aria-hidden="true" style="background-color:<?php echo esc_attr( $show ); ?>"></span></button>
		</span>
		<?php
	}
	/**
	 * Groups of the box of the menu pictures (frame_field()): setting, largest
	 * number, what an empty computer value means, its places, names.
	 *
	 * @param array $s Settings.
	 * @return array group => definition.
	 */
	protected static function frame_groups( $s, $p = 'menus' ) {
		$sides = array( __( 'Top', 'restaurant-menu-manager' ), __( 'Right', 'restaurant-menu-manager' ), __( 'Bottom', 'restaurant-menu-manager' ), __( 'Left', 'restaurant-menu-manager' ) );
		$both  = array( __( 'The sides are set together: click to set each on its own', 'restaurant-menu-manager' ), __( 'Each side on its own: click to set them together', 'restaurant-menu-manager' ) );
		return array(
			'margin'  => array( 'key' => $p . '_margin', 'max' => cmm_box_max(), 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Margin', 'titles' => $both ),
			'border'  => array( 'key' => $p . '_border', 'max' => cmm_box_max(), 'empty' => '0', 'units' => false, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Border', 'titles' => $both ),
			'padding' => array( 'key' => $p . '_padding', 'max' => cmm_box_max(), 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Padding', 'titles' => $both ),
			'radius'  => array(
				'key'    => $p . '_radius',
				'max'    => cmm_radius_max(),
				'empty'  => '0',
				'units'  => true,
				'places' => array( 'tl', 'tr', 'br', 'bl' ),
				'names'  => array( __( 'Top left', 'restaurant-menu-manager' ), __( 'Top right', 'restaurant-menu-manager' ), __( 'Bottom right', 'restaurant-menu-manager' ), __( 'Bottom left', 'restaurant-menu-manager' ) ),
				'what'   => 'Border-radius',
				'titles' => array( __( 'The corners are set together: click to set each on its own', 'restaurant-menu-manager' ), __( 'Each corner on its own: click to set them together', 'restaurant-menu-manager' ) ),
			),
		);
	}

	/**
	 * One number of the box: its field on each screen and its unit.
	 *
	 * @param string $g   Group.
	 * @param array  $grp Its definition.
	 * @param int    $i   Place.
	 * @param array  $s   Settings.
	 */
	protected static function frame_part( $g, $grp, $i, $s, $stated = array( 'border', 'radius' ) ) {
		$place  = $grp['places'][ $i ];
		$unit   = $grp['units'] ? cmm_box_units( $s[ $grp['key'] . '_unit' ] )[ $i ] : 'px';
		$max    = '%' === $unit ? 50 : $grp['max'];
		// The frame and the corners have a value for each state (hover, active: empty = see the tooltips).
		$states = in_array( $g, $stated, true ) ? array( 'normal', 'hover', 'active' ) : array( 'normal' );
		?>
		<span class="cmm-bm__part cmm-bm__part--<?php echo esc_attr( $place ); ?>" title="<?php echo esc_attr( $grp['what'] . ' – ' . $grp['names'][ $i ] ); ?>">
			<?php if ( 'radius' === $g ) : ?>
				<span class="cmm-quad__ico cmm-quad__ico--<?php echo esc_attr( $place ); ?>" aria-hidden="true"></span>
			<?php endif; ?>
			<?php foreach ( $states as $st ) : ?>
				<?php
				$key = $grp['key'] . ( 'normal' === $st ? '' : '_' . $st );
				if ( 'radius' === $g ) {
					$box = cmm_box_clamp( cmm_box_value( $s[ $key ], cmm_radius_max() ), cmm_box_units( $s[ $grp['key'] . '_unit' ] ), 50 ); // Empty: greyed, as it looks (the pictures: Basics' corners).
				} else {
					$box = cmm_box_value( $s[ $key ], $grp['max'] );
				}
				?>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<input type="number" id="<?php echo esc_attr( 'cmm-' . str_replace( '_', '-', $key ) . '-' . $dev . '-' . $i ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-group="<?php echo esc_attr( $g ); ?>" data-part="<?php echo (int) $i; ?>" name="s[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $dev ); ?>][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( (string) $box[ $dev ][ $i ] ); ?>" min="0" max="<?php echo (int) $max; ?>" data-px-max="<?php echo (int) $grp['max']; ?>" step="1"<?php echo 'd' === $dev ? ' placeholder="' . esc_attr( isset( $grp['ph'] ) ? (string) $grp['ph'][ $i ] : $grp['empty'] ) . '"' : ''; ?><?php echo 'd' !== $dev && isset( $grp['dev'] ) ? ' data-look="' . esc_attr( (string) $grp['dev'][ $dev ][ $i ] ) . '"' : ''; ?><?php echo 'd' === $dev && 'normal' === $st ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( $grp['what'] . ' – ' . $grp['names'][ $i ] . ' – ' . $meta[0] . ( 'normal' === $st ? '' : ' – ' . $st ) ); ?>">
				<?php endforeach; ?>
			<?php endforeach; ?>
			<?php if ( $grp['units'] ) : ?>
				<?php // px or %, one above the other by the number (as in WP Banner); the same for every state. ?>
				<span class="cmm-bm__uswitch" role="group" aria-label="<?php echo esc_attr( __( 'Unit', 'restaurant-menu-manager' ) . ' – ' . $grp['what'] . ' – ' . $grp['names'][ $i ] ); ?>">
					<?php foreach ( array( 'px', '%' ) as $u ) : ?>
						<button type="button" data-unit="<?php echo esc_attr( $u ); ?>" aria-pressed="<?php echo $u === $unit ? 'true' : 'false'; ?>"><?php echo esc_html( $u ); ?></button>
					<?php endforeach; ?>
				</span>
				<input type="hidden" class="cmm-bm__uval" data-group="<?php echo esc_attr( $g ); ?>" data-part="<?php echo (int) $i; ?>" name="s[<?php echo esc_attr( $grp['key'] ); ?>_unit][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( $unit ); ?>">
			<?php else : ?>
				<span class="cmm-bm__unit" aria-hidden="true">px</span>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * The link of a group (the four set together) and its hidden value.
	 *
	 * @param string $g    Group.
	 * @param array  $grp  Its definition.
	 * @param array  $s    Settings.
	 * @param string $text Its name by the icon ('': the icon only).
	 */
	protected static function frame_link( $g, $grp, $s, $text ) {
		$linked = ! empty( $s[ $grp['key'] . '_link' ] );
		?>
		<button type="button" class="cmm-quad__link<?php echo '' !== $text ? '' : ' cmm-quad__link--icon'; ?>" data-group="<?php echo esc_attr( $g ); ?>" data-titles="<?php echo esc_attr( wp_json_encode( $grp['titles'] ) ); ?>" aria-pressed="<?php echo $linked ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $grp['titles'][ $linked ? 0 : 1 ] ); ?>" aria-label="<?php echo esc_attr( $grp['what'] . ': ' . $grp['titles'][ $linked ? 0 : 1 ] ); ?>"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php echo '' !== $text ? ' ' . esc_html( $text ) : ''; ?></button>
		<input type="hidden" class="cmm-quad__linked" data-group="<?php echo esc_attr( $g ); ?>" name="s[<?php echo esc_attr( $grp['key'] ); ?>_link]" value="<?php echo $linked ? '1' : '0'; ?>">
		<?php
	}

	/**
	 * The menu pictures' box on each screen, as in WP Banner: the outer space,
	 * in it the frame (its sides by the sides, the corners at its corners,
	 * px or %), in it the inner space, the picture in the middle. Each with
	 * its link (the four set together). The frame is drawn as it is.
	 * Tablet and phone empty: the larger screen's (greyed, admin-cart.js).
	 *
	 * @param array $s Settings.
	 */
	protected static function frame_field( $s, $p = 'menus' ) {
		$gr     = self::frame_groups( $s, $p );
		$stated = 'menus' === $p ? array( 'border', 'radius' ) : array();
		if ( 'menus' === $p ) {
			// The pictures as they look (classic.css): the menu (category) pictures their preset's numbers (greyed).
			foreach ( cmm_menus_preset( $s )['look'] as $g => $nums ) {
				$gr[ $g ]['ph'] = $nums;
			}
		}
		if ( 'menus' !== $p ) {
			// Empty on the computer: the look's / as now (its numbers greyed).
			$look = in_array( $p, array( 'btn1', 'btn2' ), true ) ? cmm_button_look( $s ) : ( 'tabs' === $p ? cmm_tab_style( $s ) : ( in_array( $p, array( 'chips', 'filt' ), true ) ? cmm_tab_style( cmm_chips_view( $s, $p ) ) : ( 'dish' === $p ? cmm_dish_looks( $s )[ self::dish_look_key( $s ) ] : ( 'dm' === $p ? cmm_dm_looks( $s )[ cmm_dm_layout( $s ) ] : ( 'fx' === $p ? cmm_fx_looks( $s )[ cmm_fx_layout( $s ) ] : ( in_array( $p, array( 'catimg', 'fxcatimg' ), true ) ? cmm_catimg_look( $s ) : ( 'menuimg' === $p ? cmm_menuimg_look( $s ) : ( 'fxcatbox' === $p ? cmm_fxcat_look( $s )['catbox'] : ( 'catbox' === $p ? cmm_catbox_look() : ( 'menubox' === $p ? cmm_menubox_look() : ( 'cartv' === $p ? cmm_cartv_look() : cmm_search_look() ) ) ) ) ) ) ) ) ) ) );
			foreach ( $gr as $g => $grp ) {
				if ( isset( $look[ $g ]['d'] ) ) { // Its own number on each screen (a complex menu's sheet).
					$gr[ $g ]['ph']  = $look[ $g ]['d'];
					$gr[ $g ]['dev'] = $look[ $g ];
				} else {
					$gr[ $g ]['ph'] = $look[ $g ];
				}
			}
		}
		?>
		<?php $margin = ! in_array( $p, array( 'btn1', 'btn2' ), true ); // A button: no space around it here. ?>
		<div class="cmm-field cmm-resp cmm-boxfield" data-prefix="<?php echo esc_attr( $p ); ?>" data-stated="<?php echo esc_attr( implode( ' ', $stated ) ); ?>">
			<div class="cmm-resp__head">
				<label for="cmm-<?php echo esc_attr( $p . ( $margin ? '-margin' : '-border' ) ); ?>-d-0" class="screen-reader-text"><?php esc_html_e( 'Screen', 'restaurant-menu-manager' ); ?></label>
				<?php self::device_switch(); ?>
			</div>
			<div class="cmm-bm<?php echo $margin ? '' : ' cmm-bm--nomargin'; ?>">
				<div class="cmm-bm__layer cmm-bm__layer--margin">
					<?php if ( $margin ) : ?>
					<div class="cmm-bm__head"><span class="cmm-bm__label"><?php echo esc_html( $gr['margin']['what'] ); ?></span></div>
					<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'margin', $gr['margin'], $i, $s, $stated ); } ?>
					<?php endif; ?>
					<div class="cmm-bm__layer cmm-bm__layer--border">
						<span class="cmm-bm__frame" aria-hidden="true"></span>
						<div class="cmm-bm__head">
							<span class="cmm-bm__label"><?php echo esc_html( $gr['border']['what'] ); ?></span>
						</div>
						<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'border', $gr['border'], $i, $s, $stated ); self::frame_part( 'radius', $gr['radius'], $i, $s, $stated ); } ?>
						<div class="cmm-bm__layer cmm-bm__layer--padding">
							<div class="cmm-bm__head"><span class="cmm-bm__label"><?php echo esc_html( $gr['padding']['what'] ); ?></span></div>
							<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'padding', $gr['padding'], $i, $s, $stated ); } ?>
							<span class="cmm-bm__pic" aria-hidden="true"><span class="dashicons dashicons-format-image"></span></span>
						</div>
					</div>
				</div>
			</div>
			<?php // The links (the four set together) under the box, from the outside in. ?>
			<div class="cmm-bm__links" role="group" aria-label="<?php esc_attr_e( 'Set the four together', 'restaurant-menu-manager' ); ?>">
				<?php foreach ( $margin ? array( 'margin', 'border', 'radius', 'padding' ) : array( 'border', 'radius', 'padding' ) as $g ) { self::frame_link( $g, $gr[ $g ], $s, $gr[ $g ]['what'] ); } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The fields of a shadow card ($p: 'menus' the pictures, 'tabs' the tabs):
	 * normal: on / off, the numbers, the colour; hover / active: as normal,
	 * its own (empty numbers: normal's) or none.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix.
	 */
	protected static function shadow_fields( $s, $p, $states = array( 'hover', 'active' ), $group = '', $head = null ) {
		$grp = $group ? ' data-group="' . esc_attr( $group ) . '"' : '';
		$id_p   = 'cmm-' . $p . '-shadow';
		$fields = array(
			'x'      => array( 'Offset-x (px)', -50, 50 ),
			'y'      => array( 'Offset-y (px)', -50, 50 ),
			'blur'   => array( 'Blur (px)', 0, 100 ),
			'spread' => array( 'Spread (px)', -30, 30 ),
		);
		?>
		<div class="cmm-shadowset">
			<?php if ( $head ) : // The card's title: the switch, the tip, the states on the right. ?>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch cmm-stateonly" data-state="normal"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>><input type="checkbox" id="<?php echo esc_attr( $id_p ); ?>" class="cmm-shadow-on" name="s[<?php echo esc_attr( $p ); ?>_shadow]" value="1" <?php checked( ! empty( $s[ $p . '_shadow' ] ) ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
					<?php
					// hover / active: the switch of that state; on: a shadow (empty numbers: normal's), off: none. Not set yet: as normal.
					foreach ( $states as $st ) :
						$mode = (string) $s[ $p . '_shadow_mode_' . $st ];
						$on   = 'own' === $mode || ( '' === $mode && ! empty( $s[ $p . '_shadow' ] ) );
						?>
						<label class="cmm-boxswitch cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> hidden><input type="checkbox" class="cmm-shadow-state" data-for="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" <?php checked( $on ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $head['tip'] ); ?>" data-tip="<?php echo esc_attr( $head['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><?php if ( is_array( $head['switch'] ) ) : ?><span class="cmm-card__states"><?php call_user_func_array( array( __CLASS__, 'state_switch' ), $head['switch'] ); ?></span><?php endif; ?></h3>
			<?php endif; ?>
			<div class="cmm-stateonly" data-state="normal"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php if ( ! $head ) : ?>
				<label class="cmm-choice"><input type="checkbox" id="<?php echo esc_attr( $id_p ); ?>" class="cmm-shadow-on" name="s[<?php echo esc_attr( $p ); ?>_shadow]" value="1" <?php checked( ! empty( $s[ $p . '_shadow' ] ) ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
				<?php endif; ?>
				<div class="cmm-shadowset__more"<?php echo empty( $s[ $p . '_shadow' ] ) ? ' hidden' : ''; ?>>
					<div class="cmm-shadowset__nums">
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo intval( $s[ $p . '_shadow_' . $k ] ); ?>">
							</p>
						<?php endforeach; ?>
						<div class="cmm-field cmm-shadowset__num">
							<label><?php echo esc_html( 'Color' ); ?></label>
							<?php self::color_pick( 's[' . $p . '_shadow_color]', cmm_shadow_color( $s, $p ), 'rgba(0,0,0,0.1)', 'color' ); ?>
						</div>
					</div>
				</div>
			</div>
			<?php foreach ( $states as $st ) : ?>
				<?php
				$mode = (string) $s[ $p . '_shadow_mode_' . $st ];
				$own  = 'own' === $mode || ( $head && '' === $mode && ! empty( $s[ $p . '_shadow' ] ) );
				?>
				<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> hidden>
					<?php if ( $head ) : // The switch in the title sets it (admin-cart.js). ?>
						<input type="hidden" id="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" class="cmm-shadow-modeval" name="s[<?php echo esc_attr( $p . '_shadow_mode_' . $st ); ?>]" value="<?php echo esc_attr( $mode ); ?>">
					<?php else : ?>
					<p class="cmm-field"><label for="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>">Box-shadow</label>
						<select id="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" class="cmm-shadow-mode" name="s[<?php echo esc_attr( $p . '_shadow_mode_' . $st ); ?>]">
							<option value="" <?php selected( '', $mode ); ?>><?php esc_html_e( 'As normal', 'restaurant-menu-manager' ); ?></option>
							<option value="own" <?php selected( 'own', $mode ); ?>><?php esc_html_e( 'Own', 'restaurant-menu-manager' ); ?></option>
							<option value="none" <?php selected( 'none', $mode ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<?php endif; ?>
					<div class="cmm-shadowset__nums cmm-shadow-own"<?php echo $own ? '' : ' hidden'; ?>>
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k . '-' . $st; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k . '_' . $st ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo esc_attr( (string) $s[ $p . '_shadow_' . $k . '_' . $st ] ); ?>" placeholder="<?php echo intval( $s[ $p . '_shadow_' . $k ] ); ?>">
							</p>
						<?php endforeach; ?>
						<div class="cmm-field cmm-shadowset__num">
							<label><?php echo esc_html( 'Color' ); ?></label>
							<?php self::color_pick( 's[' . $p . '_shadow_color_' . $st . ']', (string) $s[ $p . '_shadow_color_' . $st ], cmm_shadow_color( $s, $p ), 'color', true ); ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Choosing a menu, the menus as tabs: the look,
	 * the row, the text, the box, the colours, the shadow. Empty: the look's.
	 *
	 * @param array $s Settings.
	 */
	protected static function tabs_cards( $s, $p = 'tabs' ) {
		// chips / filt: the category / filter buttons' own look, the same kinds of settings (cmm_chips_view()).
		$v      = 'tabs' === $p ? $s : cmm_chips_view( $s, $p );
		$hide   = 'tabs' === $p && 'images' === $s['menus_nav'] ? ' hidden' : '';
		$card   = 'tabs' === $p ? 'cmm-menus-tabs' : 'cmm-chips-card';
		$look   = cmm_tab_style( $v );
		// What each look sets, for the greyed numbers and colours when one is chosen (admin-cart.js).
		$looks  = array();
		$keep   = $v;
		foreach ( cmm_tab_styles( $p ) as $k => $def ) {
			$keep['tabs_style'] = $k;
			$looks[ $k ]        = array(
				'gap'     => $def['gap'],
				'margin'  => $def['margin'],
				'border'  => $def['border'],
				'padding' => $def['padding'],
				'radius'  => $def['radius'],
				'colors'  => cmm_tab_colors( array_merge( $keep, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false ),
			);
		}
		$colors = cmm_tab_colors( array_merge( $v, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false );
		$gap    = (array) $s[ $p . '_gap' ];
		$tip    = __( 'The look sets the numbers and colours that stay empty (greyed).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>" data-looks="<?php echo esc_attr( wp_json_encode( $looks ) ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Presets', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php echo esc_html( __( 'Presets', 'restaurant-menu-manager' ) ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_tab_styles( $p ) as $k => $def ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-tabs-style" data-p="<?php echo esc_attr( $p ); ?>" name="s[<?php echo esc_attr( $p ); ?>_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $look['key'] ); ?>>
							<span class="cmm-tabdemo cmm-tabdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $def['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Where the tabs stand in their row and the space between them. Too many tabs for one row: they scroll sideways (nowrap) or go on to more rows (wrap). Empty gap: as the look (the greyed number).', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Arrangement', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_align', 'Justify-content', $s[ $p . '_align' ], array( 'choices' => array( 'start' => 'start', 'center' => 'center', 'end' => 'end', 'stretch' => 'stretch' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_wrap', 'Flex-wrap', $s[ $p . '_wrap' ], array( 'choices' => array( 'scroll' => 'nowrap', 'wrap' => 'wrap' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_gap', 'Gap', $gap, array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => (string) $look['gap'] ) ); ?>
			</div>
		</div>

		<?php ob_start(); // The Typography card: the menu tabs' in their content card, the buttons' on its own. ?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Empty: as now (font-size 0.92 of the text, font-weight 600).', 'restaurant-menu-manager' ) . ' ' . __( 'Font-family: the main font or the headings font (Basics → Fonts). Color: as the look when empty, in each state.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Text', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<?php // As the other texts (Menu → Name, Dish cards → Text): one grid, 4 in a row, Font-family first, Color last (each state). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>-font">Font-family</label></div>
						<select id="cmm-<?php echo esc_attr( $p ); ?>-font" name="s[<?php echo esc_attr( $p ); ?>_font]">
							<option value="" <?php selected( '', (string) $s[ $p . '_font' ] ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="main" <?php selected( 'main', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
							<option value="heading" <?php selected( 'heading', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<?php self::device_field( $p . '_font_size', 'Font-size', $s[ $p . '_font_size' ], array( 'min' => 10, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_font_weight', 'Font-weight', $s[ $p . '_font_weight' ], array( 'choices' => array( '' => 'Default', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_transform', 'Text-transform', $s[ $p . '_transform' ], array( 'choices' => array( 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_letter', 'Letter-spacing', $s[ $p . '_letter' ], array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
					<?php self::device_field( $p . '_line', 'Line-height', $s[ $p . '_line' ], array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) ); ?>
					<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // The colour of the name in each state (empty: the look's). ?>
						<div class="cmm-field cmm-stateonly cmm-tabcolor" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="color"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-resp__head"><span>Color</span></div>
							<?php self::color_pick( 's[' . $p . '_color' . $sfx . ']', (string) $s[ $p . '_color' . $sfx ], $colors[ $st ]['color'], 'Color', true ); ?>
						</div>
					<?php endforeach; ?>
				</div>
		</div>
		<?php $typo_card = ob_get_clean(); ?>

			<?php
			// As the other parts (Dish cards, Categories, Menu, Search): the content in one card, its parts in tabs, the small
			// picture of each menu (category), then the text of its name. The filter buttons: their text only (no picture).
			$menus  = 'tabs' === $p;
			$filt   = 'filt' === $p;
			$ctitle = $menus ? __( 'Content of the menu tabs', 'restaurant-menu-manager' ) : ( $filt ? __( 'Content of the filter buttons', 'restaurant-menu-manager' ) : __( 'Content of the category tabs', 'restaurant-menu-manager' ) );
			$tid    = $menus ? 't' : ( $filt ? 'fl' : 'ch' ); // Own ids: the cards are on the same page.
			$pk     = $menus ? 'menunav_' : 'cat_chip_'; // The picture's size and shape.
			$tip    = $menus ? __( 'What the menu tabs show and how: the small picture of each menu and the text of its name, each in its tab.', 'restaurant-menu-manager' ) : __( 'What the category tabs show and how: the small picture of each category and the text of its name, each in its tab.', 'restaurant-menu-manager' );
			$tabs_c = array(
				'img'  => __( 'Photo', 'restaurant-menu-manager' ),
				'typo' => __( 'Text', 'restaurant-menu-manager' ),
			);
			if ( $filt ) {
				$tip = __( 'What the filter buttons show and how: the text of each diet or allergen (its icon: Icons, above).', 'restaurant-menu-manager' );
				unset( $tabs_c['img'] );
			}
			?>
			<div class="cmm-card <?php echo esc_attr( $card ); ?> cmm-tabscontent"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-subtabs" role="tablist" aria-label="<?php echo esc_attr( $ctitle ); ?>" data-remember="<?php echo esc_attr( $menus ? 'menutabs' : ( $filt ? 'filttabs' : 'cattabs' ) ); ?>">
					<?php $first = true; foreach ( $tabs_c as $key => $label ) : ?>
						<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-<?php echo esc_attr( $tid ); ?>tab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-<?php echo esc_attr( $tid ); ?>sub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
				</div>
				<?php if ( ! $filt ) : ?>
				<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-img" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-img">
					<?php
					// As Menu → Photo: the switch on each screen by the title (the screen icons at the right); its settings
					// while it is on the screen chosen (admin-cart.js: syncTp()).
					$tp_on = $menus ? ( 'chips' === $s['menus_nav'] ? array( 'd' => true, 't' => true, 'm' => true ) : cmm_dev_bools( $s['menunav_pics'] ) ) : cmm_dev_bools( $s['catnav_pics'] );
					?>
					<div class="cmm-card <?php echo esc_attr( $card ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
						<?php $tip = $menus ? __( 'The small picture of each menu (Menus → a menu → Picture); a menu without one shows only its name. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) : __( 'The small picture of each category (Dishes and categories → a category → Image); a category without one shows only its name. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
						<h3 class="cmm-label-row cmm-dmc-head">
							<span>
							<?php foreach ( self::devices() as $dev => $meta ) : ?>
								<label class="cmm-boxswitch cmm-dev-input cmm-tp-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $menus ? 'menunav_pics' : 'catnav_pics' ); ?>][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-tp-show" name="s[<?php echo esc_attr( $menus ? 'menunav_pics' : 'catnav_pics' ); ?>][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $tp_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
							<?php endforeach; ?>
							<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
							</span>
							<span class="cmm-card__states"><?php self::device_switch(); ?></span>
						</h3>
						<div class="cmm-tp-more"<?php echo $tp_on['d'] ? '' : ' hidden'; ?>>
						<div class="cmm-sizegrid cmm-sizegrid--4">
							<?php self::device_field( $pk . 'img', __( 'Size of the picture (px)', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $pk . 'img' ] ), array( 'min' => 20, 'max' => 64, 'chain' => '32' ) ); ?>
							<?php self::device_field( $pk . 'shape', __( 'Shape of the picture', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $pk . 'shape' ] ), array( 'choices' => array( 'round' => __( 'Round', 'restaurant-menu-manager' ), 'rounded' => __( 'Rounded square', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
						</div>
						</div>
					</div>
				</div>
				<?php endif; ?>
				<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-typo" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-typo"<?php echo $filt ? '' : ' hidden'; ?>>
					<?php echo $typo_card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the card above, escaped there. ?>
				</div>
			</div>

			<?php
			// As the other styles (Dish cards, Categories, Menu, Search): the switch by the title, the frame, its background,
			// border-style and border-color (greyed without a border), the shadow inside. Off: the look's, no shadow (the ones set are kept).
			$tip    = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as the look (the greyed number); on a tablet or phone: as on the larger screen. The same in every state.', 'restaurant-menu-manager' ) . ' ' .
				__( 'padding: the space round the name, it makes the tab bigger. Corners in %: 50% makes a circle or an oval.', 'restaurant-menu-manager' );
			$box_on = cmm_tabs_box_on( $v );
			$bd_off = cmm_box_has( $s[ $p . '_border' ], $look['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook().
			?>
			<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>_box]" value="1" <?php checked( $box_on ); ?>> <?php echo esc_html( 'tabs' === $p ? __( 'Style of the menu choice tabs', 'restaurant-menu-manager' ) : ( 'filt' === $p ? __( 'Style of the filter buttons', 'restaurant-menu-manager' ) : __( 'Style of the category choice tabs', 'restaurant-menu-manager' ) ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
					<?php self::frame_field( $s, $p ); ?>
					<div class="cmm-boxset__border">
						<?php // The tab's background in each state (empty: the look's, greyed). ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field cmm-tabcolor" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="bg">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
									<?php self::color_pick( 's[' . $p . '_bg' . $sfx . ']', (string) $s[ $p . '_bg' . $sfx ], $colors[ $st ]['bg'], 'Background-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
						<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>-border-style">Border-style</label>
							<select id="cmm-<?php echo esc_attr( $p ); ?>-border-style" name="s[<?php echo esc_attr( $p ); ?>_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . '_border_style' ] ? 'solid' : $s[ $p . '_border_style' ] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field cmm-bdep cmm-tabcolor<?php echo esc_attr( $bd_off ); ?>" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="bcolor">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[' . $p . '_bcolor' . $sfx . ']', (string) $s[ $p . '_bcolor' . $sfx ], $colors[ $st ]['bcolor'], 'Border-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="cmm-mi-shadow">
						<?php $tip = __( 'hover and active: each has its own switch. On: a shadow in that state (empty numbers: as normal); off: no shadow.', 'restaurant-menu-manager' ); ?>
						<?php self::shadow_fields( $s, $p, array( 'hover', 'active' ), '', array( 'tip' => $tip, 'switch' => array() ) ); ?>
					</div>
				</div>
			</div>
		<?php
	}

	/**
	 * The look the dish cards' empty box numbers take: grid, list as cards,
	 * list as lines (cmm_dish_looks()).
	 *
	 * @param array $s Settings.
	 * @return string grid | list | lines.
	 */
	protected static function dish_look_key( $s ) {
		return cmm_dish_look_key( $s, 'grid' === $s['default_layout'] ? 'grid' : ( 'compact' === $s['default_layout'] ? 'compact' : 'list' ) );
	}

	/**
	 * Settings → Appearance → Dish cards: the view (grid or list), its
	 * settings, the card's box, colours and shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_cards( $s ) {
		$view  = 'grid' === $s['default_layout'] ? 'grid' : 'list';
		$lstyle = cmm_list_style( $s, 'compact' === $s['default_layout'] ? 'compact' : 'list' );
		$lines  = 'lines' === $lstyle || 'menu' === $lstyle; // No box of their own.
		$llook  = cmm_list_looks( $lstyle );
		$tip   = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → Shortcodes); that page then takes the settings of its view from here.', 'restaurant-menu-manager' );
		?>
		<?php
		// What a click on a dish does and how the card answers the mouse: first, as Choosing a category → Behaviour. Off,
		// the click shows the whole description in the card and the Dish window tab is off (admin-cart.js: data-shown-by).
		$tip_click = __( 'Off: a click on a dish shows its whole description in the card. On: the dish opens in a window (its settings: the tab Dish window). What the cards leave out (Content of the cards) the window can still show.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-catset">
			<h3><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?></h3>
			<?php
			// Long categories: only the first dishes, a “Show all dishes” button for the rest (more_on); how many in the row
			// under the switches (more_count), greyed while off (admin-cart.js).
			$tip_more = __( 'A category with many dishes shows its first ones and a button “Show all dishes” for the rest. While a visitor searches or filters, every matching dish is shown. On a single page: more="6" or more="no" in the shortcode. Complex menus are always shown whole.', 'restaurant-menu-manager' );
			?>
				<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[dish_click]" value="expand"><input type="checkbox" id="cmm-dm-on" name="s[dish_click]" value="modal" <?php checked( 'modal', $s['dish_click'] ); ?>> <span><?php esc_html_e( 'A click on a dish opens it in a window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_click ); ?>" data-tip="<?php echo esc_attr( $tip_click ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				<?php // The card rising under the mouse: each view its own (the one chosen under Card view shown). ?>
				<label class="cmm-choice cmm-label-row cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>><input type="hidden" name="s[grid_lift]" value="0"><input type="checkbox" name="s[grid_lift]" value="1" <?php checked( ! empty( $s['grid_lift'] ) ); ?>> <span><?php esc_html_e( 'The card rises a little under the mouse', 'restaurant-menu-manager' ); ?></span></label>
				<label class="cmm-choice cmm-label-row cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>><input type="hidden" name="s[list_lift]" value="0"><input type="checkbox" name="s[list_lift]" value="1" <?php checked( ! empty( $s['list_lift'] ) ); ?>> <span><?php esc_html_e( 'The card rises a little under the mouse', 'restaurant-menu-manager' ); ?></span></label>
			<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[more_on]" value="0"><input type="checkbox" class="cmm-more-on" name="s[more_on]" value="1" <?php checked( ! empty( $s['more_on'] ) ); ?>> <span><?php esc_html_e( 'Show only the first dishes of a category, with a button for the rest', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_more ); ?>" data-tip="<?php echo esc_attr( $tip_more ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<div id="cmm-more-count" class="cmm-dcc-dep<?php echo empty( $s['more_on'] ) ? ' is-off' : ''; ?>">
					<?php self::device_field( 'more_count', __( 'Dishes at first', 'restaurant-menu-manager' ), $s['more_count'], array( 'choices' => cmm_more_counts(), 'chain' => '', 'tip' => __( 'Empty on a tablet or phone: as on the larger screen. In two or more columns an even number fills the last row.', 'restaurant-menu-manager' ) ) ); ?>
				</div>
			</div>
		</div>

		<input type="hidden" name="s[design]" value="<?php echo esc_attr( cmm_design() ); ?>">
		<div class="cmm-card cmm-dishview" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dish_looks( $s ) ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Card view', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php esc_html_e( 'Card view', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( array( 'grid' => 'Grid', 'list' => 'List' ) as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-dish-view" name="s[default_layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $view ); ?>>
							<span class="cmm-dishdemo cmm-dishdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<?php // The preset: the values of the numbers and choices left as Default (the box greyed while its switch is off). ?>
		<div class="cmm-card cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
			<?php $tip_p = __( 'The look the cards start from: its margins, padding, radius, columns and placement show greyed in the fields below. A value of its own overrides it; Default: as the preset.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_p ); ?>" data-tip="<?php echo esc_attr( $tip_p ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php
			// Each preset's Default values for admin-cart.js (applyPreset()): greyed at once when another is chosen.
			$pjs = array();
			foreach ( cmm_dish_presets() as $k => $one ) {
				$pjs[ $k ] = array_intersect_key( $one, array_flip( array( 'values', 'cols', 'gap', 'ratio', 'type' ) ) ) + array( 'look' => cmm_dish_preset_look( $one, max( 0, min( 30, (int) $s['radius'] ) ) ), 'ir' => cmm_dish_img_radius_look( array( 'default_layout' => 'grid', 'dish_preset' => $k ) + $s ) );
			}
			?>
			<fieldset class="cmm-field cmm-tilepick cmm-dish-presets" data-presets="<?php echo esc_attr( wp_json_encode( $pjs ) ); ?>">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_dish_presets() as $k => $preset ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-dish-preset" name="s[dish_preset]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, isset( cmm_dish_presets()[ $s['dish_preset'] ] ) ? $s['dish_preset'] : 'classic' ); ?>>
							<span class="cmm-dishdemo cmm-dishdemo--grid cmm-dishdemo--preset cmm-dishdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $preset['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<?php
		// Layout of the grid: its columns and gap; Classic: the text under the photo or on it, the overlay's kind (greyed under
		// the photo), its colour. The price's place and the pictures' proportions: Content of the cards → Price, Photo. The overlay as Choosing a menu → Overlay: gradient, the whole photo
		// (its colour in each state) or none.
		// Default (''): the preset's (data-preset: its value, for admin-cart.js).
		$gphoto = cmm_grid_on_photo( $s );
		$gshade = cmm_dish_pick( $s, 'grid_shade' );
		$gflat  = $gphoto && 'flat' === $gshade;
		$gpre   = cmm_dish_preset( $s )['values'];
		$tip_c  = __( 'Columns Default (on a tablet or phone: Auto): as many cards as fit, each at least 250 px wide (on a phone one). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		$tip    = __( 'Under the photo: the name, price and text below the picture. On the photo: over the picture, in white; the overlay darkens it so the text can be read. Gradient: dark behind the text only. Whole photo: its colour and transparency in each state (empty: black, 40% normal, 50% hover).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dish-for cmm-gtext" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?><span class="cmm-card__states cmm-gov-states"<?php echo $gflat ? '' : ' hidden'; ?>><?php self::state_switch( array( 'normal', 'hover' ), 'gov' ); ?></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'grid_cols', 'Columns', $s['grid_cols'], array( 'choices' => array( '' => 'Default', 'auto' => 'Auto', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '', 'tip' => $tip_c ) ); ?>
				<?php self::device_field( 'grid_gap', 'Gap', $s['grid_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '', 'looks' => cmm_dish_preset( $s )['gap'] ) ); ?>
				<p class="cmm-field"><label for="cmm-grid-text" class="cmm-label-row"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<select id="cmm-grid-text" name="s[grid_text]" data-preset="<?php echo esc_attr( $gpre['grid_text'] ); ?>">
						<option value="" <?php selected( '', (string) $s['grid_text'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="below" <?php selected( 'below', (string) $s['grid_text'] ); ?>><?php esc_html_e( 'Under the photo', 'restaurant-menu-manager' ); ?></option>
						<option value="photo" <?php selected( 'photo', (string) $s['grid_text'] ); ?>><?php esc_html_e( 'On the photo', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php // Under the photo: the kind greyed (kept as chosen). ?>
				<p class="cmm-field cmm-gov<?php echo $gphoto ? '' : ' is-off'; ?>"><label for="cmm-grid-shade"><?php esc_html_e( 'Kind', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-grid-shade" class="cmm-gov-type" name="s[grid_shade]" data-preset="<?php echo esc_attr( $gpre['grid_shade'] ); ?>"<?php echo $gphoto ? '' : ' tabindex="-1"'; ?>>
						<option value="" <?php selected( '', (string) $s['grid_shade'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="gradient" <?php selected( 'gradient', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'Gradient', 'restaurant-menu-manager' ); ?></option>
						<option value="flat" <?php selected( 'flat', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'Whole photo', 'restaurant-menu-manager' ); ?></option>
						<option value="none" <?php selected( 'none', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'No overlay', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php foreach ( array( 'normal' => 'rgba(0,0,0,0.4)', 'hover' => 'rgba(0,0,0,0.5)' ) as $st => $placeholder ) : ?>
					<?php $sfx = 'normal' === $st ? '' : '_' . $st; ?>
					<div class="cmm-field cmm-stateonly cmm-gov-flat" data-state="<?php echo esc_attr( $st ); ?>" data-group="gov"<?php echo $gflat && 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-resp__head"><span>Color</span></div>
						<?php self::color_pick( 's[grid_overlay' . $sfx . ']', cmm_overlay_color( $s[ 'grid_overlay' . $sfx ] ), $placeholder, 'Overlay ' . $st, true ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<?php
		// A list: its preset (its style: the pictures' size, the gap, the box and the type left as Default) and its layout
		// (Default: the preset's). The types for admin-cart.js (applyType()): greyed at once when another is chosen.
		$tip_lp = __( 'Cards: each dish in a soft box. Lines: no box, a line between the dishes. Restaurant menu: name …… price, as on a printed menu. Compact: a small photo, close together. Its numbers show greyed in the fields below; a value of its own overrides it, Default: as the preset.', 'restaurant-menu-manager' );
		$tip_ll = __( 'Columns: the list in more columns. Empty or Default: as the preset (its numbers greyed); on a tablet or phone: as on the larger screen. The picture: Content of the cards → Photo.', 'restaurant-menu-manager' );
		$ltypes = array();
		foreach ( cmm_list_presets() as $k => $one ) {
			$ltypes[ $k ] = array( 'type' => $one['type'], 'ir' => cmm_dish_img_radius_look( array( 'default_layout' => 'list' ) + $s ) );
		}
		?>
		<div class="cmm-card cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_lp ); ?>" data-tip="<?php echo esc_attr( $tip_lp ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles cmm-list-presets" data-presets="<?php echo esc_attr( wp_json_encode( $ltypes ) ); ?>">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_list_presets() as $k => $one ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-list-style" name="s[list_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $lstyle ); ?>>
							<span class="cmm-lsdemo cmm-lsdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $one['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<div class="cmm-card cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ll ); ?>" data-tip="<?php echo esc_attr( $tip_ll ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'list_cols', 'Columns', $s['list_cols'], array( 'choices' => array( '' => 'Default', '1' => '1', '2' => '2', '3' => '3' ), 'labels' => true, 'chain' => '', 'tip' => __( 'Default: 2 on a computer and a tablet, 1 on a phone. Empty on a tablet or phone: as on the larger screen when that one is set.', 'restaurant-menu-manager' ) ) ); ?>
				<?php self::device_field( 'list_gap', 'Gap', $s['list_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '', 'looks' => $llook['gap'] ) ); ?>
				<?php
				// The line between the columns, in the same row: its switch, then its colour (no label: the switch names it; both
				// level with the fields of the row, admin.css). Greyed while the list has fewer
				// than 2 columns on every screen (Default: 2, a phone 1; admin-cart.js: syncDivider()); its colour also while the line is off.
				$div_cols = max( cmm_list_cols( $s ) ) > 1;
				$div_on   = ! empty( $s['list_divider'] );
				$tip_dv   = __( 'Only on the screens where the list has 2 or 3 columns (Columns).', 'restaurant-menu-manager' );
				?>
				<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep<?php echo $div_cols ? '' : ' is-off'; ?>">
					<div class="cmm-resp__head">
						<label class="cmm-choice"><input type="checkbox" class="cmm-divider-on" name="s[list_divider]" value="1" <?php checked( $div_on ); ?><?php echo $div_cols ? '' : ' tabindex="-1"'; ?>> <?php esc_html_e( 'A line between the columns', 'restaurant-menu-manager' ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_dv ); ?>" data-tip="<?php echo esc_attr( $tip_dv ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				</div>
				<div class="cmm-field cmm-divider-dep cmm-divider-more<?php echo $div_cols ? '' : ' is-off'; ?><?php echo $div_on ? '' : ' is-unset'; ?>">
					<?php self::color_pick( 's[list_divider_color]', (string) $s['list_divider_color'], cmm_line_color( $s ), __( 'Colour of the line between the columns', 'restaurant-menu-manager' ), true ); ?>
				</div>
			</div>
		</div>

		<?php self::dish_content_card( $s ); // What the cards show and how: after the cards of the view (Grid: its columns and gap; List). ?>

		<?php
		// The card's box, and under it (as the other boxes) its border style and its colours: normal and hover (the states
		// at the right of the title, the same as the shadow's below).
		$tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number, it follows the view); on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) . ' ' . __( 'Empty: as now (the colour shown); hover empty: as normal.', 'restaurant-menu-manager' ) . ' ' . __( 'Off: the cards as now, their colours too; what is set here is kept for later.', 'restaurant-menu-manager' );
		$now = array(
			'bg'     => $lines ? 'rgba(0,0,0,0)' : (string) $s['card_color'],
			'bcolor' => cmm_line_color( $s ),
		);
		?>
		<?php $box_on = cmm_dish_box_on( $s ); // As the dish window's: the switch by the title; off, the cards as now (the ones set are kept). ?>
		<?php $bd_off = cmm_box_has( $s['dish_border'], cmm_dish_looks( $s )[ self::dish_look_key( $s ) ]['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook(). ?>
		<div class="cmm-card cmm-dishbox">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[dish_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the dish card', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover' ), 'dish' ); ?></span></h3>
			<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
			<?php self::frame_field( $s, 'dish' ); ?>
			<?php // As the other styles: the background, then the border's style and colour; the colours in each state (normal, hover). ?>
			<div class="cmm-boxset__border">
				<?php foreach ( array( 'bg' => 'Background-color', 'bcolor' => 'Border-color' ) as $k => $label ) : ?>
					<?php if ( 'bcolor' === $k ) : ?>
						<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-dish-border-style">Border-style</label>
							<select id="cmm-dish-border-style" name="s[dish_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['dish_border_style'] ? 'solid' : $s['dish_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					<?php endif; ?>
					<?php foreach ( array( 'normal' => '', 'hover' => '_hover' ) as $st => $sfx ) : ?>
						<?php $shown = 'normal' === $st || '' === (string) $s[ 'dish_' . $k ] ? $now[ $k ] : (string) $s[ 'dish_' . $k ]; ?>
						<div class="cmm-stateonly" data-group="dish" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-field<?php echo 'bcolor' === $k ? ' cmm-bdep' . esc_attr( $bd_off ) : ''; ?>">
								<span class="cmm-boxset__label"><label><?php echo esc_html( $label ); ?></label></span>
								<?php self::color_pick( 's[dish_' . $k . $sfx . ']', (string) $s[ 'dish_' . $k . $sfx ], $shown, $label, true ); ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
			<div class="cmm-mi-shadow">
				<?php $tip = __( 'Off: as now. hover: its own switch. On: a shadow on hover (empty numbers: as normal); off: no shadow.', 'restaurant-menu-manager' ); ?>
				<?php self::shadow_fields( $s, 'dish', array( 'hover' ), 'dish', array( 'tip' => $tip, 'switch' => array( array( 'normal', 'hover' ), 'dish' ) ) ); ?>
			</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Dish cards → Content of the cards: what the cards
	 * show and how each part looks, in tabs (as the dish window's). The name,
	 * the description and the price as set here are the dish window's too,
	 * unless it has its own.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_content_card( $s ) {
		// The preset's type (a grid's preset, a list's style), greyed in the empty fields.
		$tpre  = cmm_dish_type_preset( $s );
		$tip   = __( 'What the dish cards show and how, for all menus: each part in its tab. What is off here is still in the dish window (Dish window → Content of the window). Empty: as now; on each screen, empty on a tablet or phone: as on the larger screen. The dish window takes the fonts and colours set here, unless it has its own. Photo: on a single page it can be changed with the shortcode options (Settings → Shortcodes). The look of the button: Basics → Buttons.', 'restaurant-menu-manager' );
		$tabs  = array(
			'photo'  => __( 'Photo', 'restaurant-menu-manager' ),
			'name'   => __( 'Name', 'restaurant-menu-manager' ),
			'price'  => __( 'Price', 'restaurant-menu-manager' ),
			'text'   => __( 'Text', 'restaurant-menu-manager' ),
			'button' => __( 'Button', 'restaurant-menu-manager' ),
		);
		$choice = static function ( $k, $label, $id = '' ) use ( $s ) {
			?>
			<label class="cmm-choice"><input type="checkbox"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?> name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php
		};
		$color = static function ( $k, $placeholder ) use ( $s ) {
			return static function () use ( $s, $k, $placeholder ) {
				?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
				</div>
				<?php
			};
		};
		?>
		<div class="cmm-card cmm-dishcontent cmm-tilelabel cmm-dmcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the cards', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the cards', 'restaurant-menu-manager' ); ?>" data-remember="cmm-dcc">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-dcc-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-dcc-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-photo" aria-labelledby="cmm-dcc-photo-tab">
				<?php $choice( 'show_images', __( 'Show the photo', 'restaurant-menu-manager' ), 'cmm-show-images' ); ?>
				<?php
				// As the dish window's photo: its proportions under its switch, only while it is shown; only for the grid
				// (the list's picture: List → Picture size). The two numbers on each screen; empty: 190 px high.
				$view  = 'grid' === $s['default_layout'] ? 'grid' : 'list';
				$pairs = cmm_dev_pairs( $s['grid_ratio_w'], $s['grid_ratio_h'] );
				$prev  = cmm_dish_preset( $s )['ratio']; // Empty: the preset's, greyed.
				$pdef  = implode( ':', $prev );
				$tip_r = __( 'The shape of the photos in the grid, width : height; the photo is cut to it (the text on the photo: the whole card). Empty: as the preset (its numbers greyed). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-dcc-photo-more"<?php echo empty( $s['show_images'] ) ? ' hidden' : ''; ?>>
					<?php // One row: a grid's proportions or a list's place and size, then the corners (both). ?>
					<div class="cmm-sizegrid cmm-sizegrid--4">
					<div class="cmm-dish-for cmm-contents" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
						<div class="cmm-field cmm-resp cmm-grid-ratio" data-def="<?php echo esc_attr( $pdef ); ?>">
							<div class="cmm-resp__head"><label for="cmm-grid-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_r ); ?>" data-tip="<?php echo esc_attr( $tip_r ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php foreach ( self::devices() as $dev => $meta ) : ?>
									<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="cmm-grid-ratio-w"' : ''; ?> name="s[grid_ratio_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo esc_attr( (string) $prev[0] ); ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[grid_ratio_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo esc_attr( (string) $prev[1] ); ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
									<?php
									if ( '' !== $pairs[ $dev ][0] ) {
										$prev = $pairs[ $dev ];
									}
									?>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<?php // A list: the picture's place and size (Default: the list preset's, its size greyed). ?>
					<div class="cmm-dish-for cmm-contents" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
						<p class="cmm-field"><label for="cmm-list-img-pos"><?php esc_html_e( 'Picture', 'restaurant-menu-manager' ); ?></label>
							<select id="cmm-list-img-pos" name="s[list_img_pos]">
								<option value="" <?php selected( '', (string) $s['list_img_pos'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
								<option value="left" <?php selected( 'left', (string) $s['list_img_pos'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
								<option value="right" <?php selected( 'right', (string) $s['list_img_pos'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
							</select>
						</p>
						<?php self::device_field( 'list_img', __( 'Picture size', 'restaurant-menu-manager' ), $s['list_img'], array( 'min' => 40, 'max' => 300, 'unit' => 'px', 'chain' => '', 'looks' => cmm_list_looks( cmm_list_style( $s, 'list' ) )['img'] ) ); ?>
					</div>
					<?php self::device_field( 'dish_img_radius', 'Border-radius', $s['dish_img_radius'], array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '', 'looks' => cmm_dish_img_radius_look( $s ) ) ); ?>
					</div>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dcc-name" aria-labelledby="cmm-dcc-name-tab" hidden>
				<?php // The preset's type greyed. ?>
				<?php self::type_grid( $s, 'name', $color( 'type_name_color', (string) $s['text_color'] ), $tpre ? $tpre['name'] : null ); ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-price" aria-labelledby="cmm-dcc-price-tab" hidden>
				<?php $choice( 'show_prices', __( 'Show the price', 'restaurant-menu-manager' ) ); ?>
				<?php // Where the price stands in a grid card (a list's: below). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
					<p class="cmm-field"><label for="cmm-grid-price"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-grid-price" name="s[grid_price]">
							<option value="name" <?php selected( 'name', $s['grid_price'] ); ?>><?php esc_html_e( 'Under the name', 'restaurant-menu-manager' ); ?></option>
							<option value="image" <?php selected( 'image', $s['grid_price'] ); ?>><?php esc_html_e( 'On the picture', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php // Where the price stands in a list card (Default: the list preset's, on the right). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
					<p class="cmm-field"><label for="cmm-list-price"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-list-price" name="s[list_price]">
							<option value="" <?php selected( '', (string) $s['list_price'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="right" <?php selected( 'right', (string) $s['list_price'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
							<option value="name" <?php selected( 'name', (string) $s['list_price'] ); ?>><?php esc_html_e( 'Under the name', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php self::type_grid( $s, 'price', null, $tpre ? $tpre['price'] : null ); ?>
				<?php
				// The dots between the name and the price (as the dish window's): each screen its own switch, then their look.
				// Only a list can have them (the price on the right of the name); a grid has its price under the name.
				$ld_on  = cmm_list_leader( $s );
				$ld_def = '' === implode( '', array_map( 'strval', cmm_dev_values( $s['list_leader'] ) ) ); // Not chosen: Default, the preset's (admin-cart.js).
				$tip_ld = __( 'A dotted line from the name to the price, as in a restaurant menu: in a list with the price on the right. On each screen (the icons at the right choose the screen). Empty: dotted, 2px, the colour of the lines.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
					<div class="cmm-dmc-head cmm-dmc-ldhead"<?php echo $ld_def ? ' data-auto="1"' : ''; ?>>
						<span>
						<?php foreach ( self::devices() as $dev => $meta ) : ?>
							<label class="cmm-choice cmm-label-row cmm-dev-input cmm-card-ld-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[list_leader][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-card-ld" name="s[list_leader][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Dots between the name and the price', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $ld_on[ $dev ] ); ?>> <?php esc_html_e( 'Dots between the name and the price', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ld ); ?>" data-tip="<?php echo esc_attr( $tip_ld ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
						<?php endforeach; ?>
						</span>
						<span class="cmm-card__states"><?php self::device_switch(); ?></span>
					</div>
					<div class="cmm-sizegrid cmm-sizegrid--4 cmm-leader cmm-cardld-more"<?php echo $ld_on['d'] ? '' : ' hidden'; ?>>
						<p class="cmm-field"><label for="cmm-list-leader-style">Border-style</label>
							<select id="cmm-list-leader-style" name="s[list_leader_style]">
								<option value="" <?php selected( '', $s['list_leader_style'] ); ?>>dotted</option>
								<option value="dashed" <?php selected( 'dashed', $s['list_leader_style'] ); ?>>dashed</option>
								<option value="solid" <?php selected( 'solid', $s['list_leader_style'] ); ?>>solid</option>
							</select>
						</p>
						<p class="cmm-field"><label for="cmm-list-leader-width">Border-width</label>
							<span class="cmm-unitfield"><input type="number" id="cmm-list-leader-width" name="s[list_leader_width]" min="1" max="4" step="1" value="<?php echo esc_attr( (string) $s['list_leader_width'] ); ?>" placeholder="2" class="small-text"> px</span>
						</p>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span>Border-color</span></div>
							<?php self::color_pick( 's[list_leader_color]', (string) $s['list_leader_color'], cmm_line_color( $s ), __( 'Colour of the dots', 'restaurant-menu-manager' ), true ); ?>
						</div>
						<p class="cmm-field"><label for="cmm-list-leader-pos">Vertical-align</label>
							<select id="cmm-list-leader-pos" name="s[list_leader_pos]">
								<option value="" <?php selected( '', $s['list_leader_pos'] ); ?>>bottom</option>
								<option value="middle" <?php selected( 'middle', $s['list_leader_pos'] ); ?>>middle</option>
								<option value="top" <?php selected( 'top', $s['list_leader_pos'] ); ?>>top</option>
							</select>
						</p>
					</div>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dcc-text" aria-labelledby="cmm-dcc-text-tab" hidden>
				<?php // The description and, beside it, how much of it the card shows (only while it is on). ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<?php $choice( 'show_desc', __( 'Description', 'restaurant-menu-manager' ), 'cmm-show-desc' ); ?>
					<p class="cmm-field cmm-desc-more"<?php echo empty( $s['show_desc'] ) ? ' hidden' : ''; ?>><label for="cmm-desc-lines" class="screen-reader-text"><?php esc_html_e( 'Description in the card', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-desc-lines" name="s[desc_lines]">
							<?php foreach ( array( 2, 3, 4, 5, 6 ) as $n ) : ?>
								<?php /* translators: %d: number of lines */ ?>
								<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $n, (int) $s['desc_lines'] ); ?>><?php echo esc_html( sprintf( _n( 'Shortened to %d line', 'Shortened to %d lines', $n, 'restaurant-menu-manager' ), $n ) ); ?></option>
							<?php endforeach; ?>
							<option value="0" <?php selected( 0, (int) $s['desc_lines'] ); ?>><?php esc_html_e( 'Whole description', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php $choice( 'show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
				<?php // The allergens and, beside them, how the diets and allergens show (their icons: Filters → Icons); the same setting as in the window's Text tab. ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<?php $choice( 'show_allergens', __( 'Allergens', 'restaurant-menu-manager' ), 'cmm-show-allergens' ); ?>
					<p class="cmm-field cmm-allergens-more"<?php echo ! empty( $s['show_allergens'] ) ? '' : ' hidden'; ?>><label for="cmm-icon-cards" class="screen-reader-text"><?php esc_html_e( 'Diets and allergens on the cards', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-icon-cards" class="cmm-iconcards" name="s[icon_cards]">
							<?php foreach ( array( 'text' => __( 'Text only', 'restaurant-menu-manager' ), 'both' => __( 'Icon and text', 'restaurant-menu-manager' ), 'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ) ) as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_cards'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<?php $choice( 'show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
				<?php // As the name and the price: the whole set; its colour the ingredients' and allergens' too. ?>
				<?php self::type_grid( $s, 'desc', $color( 'type_desc_color', (string) $s['muted_color'] ), $tpre ? $tpre['desc'] : null ); ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-button" class="cmm-dcc-btnpanel" aria-labelledby="cmm-dcc-button-tab" hidden>
				<?php
				// As the dish window's Button tab, and what depends on what (admin-cart.js: syncCardBtn): without “Add” nothing
				// else (greyed); with the round “+” on the photo (the view chosen) no text button, so no − 1 +, “Cart” or width by it.
				$add_on  = ! empty( $s['show_add'] );
				$plus_on = ! empty( $s[ $view . '_plus' ] );
				$cart_on = ! empty( $s['cart_card_button'] );
				$tip_ci  = __( 'The icon of the cart on the website (Appearance → Cart → Icon: the standard cart or your own picture).', 'restaurant-menu-manager' );
				$tip_pl  = __( 'The round “+” takes the place of the “Add” button: then there is no quantity, no “Cart” button and no width by it (a dish without a photo shows “Add” alone).', 'restaurant-menu-manager' );
				?>
				<?php $choice( 'show_add', __( 'Button “Add” (to the cart)', 'restaurant-menu-manager' ), 'cmm-show-add' ); ?>
				<div class="cmm-dcc-dep cmm-dcc-addmore<?php echo $add_on ? '' : ' is-off'; ?>">
					<?php // “Add” as a round “+” on the photo: each view its own (the one chosen under Card view shown). ?>
					<div class="cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
						<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[grid_plus]" value="1" <?php checked( ! empty( $s['grid_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
					</div>
					<div class="cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
						<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[list_plus]" value="1" <?php checked( ! empty( $s['list_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
					</div>
					<div class="cmm-dcc-dep cmm-dcc-textadd<?php echo $plus_on ? ' is-off' : ''; ?>">
						<?php $choice( 'card_qty', __( 'Quantity (− 1 +) by “Add”', 'restaurant-menu-manager' ) ); ?>
						<?php // As the window's: the “Cart” button by “Add”, its icon beside it, greyed while it is off. ?>
						<div class="cmm-dmc-cartrow">
						<label class="cmm-choice"><input type="checkbox" class="cmm-cartcard" name="s[cart_card_button]" value="1" <?php checked( $cart_on ); ?>> <?php esc_html_e( 'A “Cart” button on the cards, by “Add”', 'restaurant-menu-manager' ); ?></label>
						<label class="cmm-choice cmm-label-row cmm-dmc-sub cmm-cardcart-sub<?php echo $cart_on ? '' : ' is-off'; ?>"><input type="checkbox" name="s[card_cart_icon]" value="1" <?php checked( ! empty( $s['card_cart_icon'] ) ); ?><?php echo $cart_on ? '' : ' tabindex="-1"'; ?>> <span><?php esc_html_e( 'An icon on the “Cart” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ci ); ?>" data-tip="<?php echo esc_attr( $tip_ci ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
						</div>
					</div>
					<?php
					// One row of 4: the width of “Add” (by the quantity; “Cart” a row of its own; none with the round “+”),
					// its look and its texts (the round “+” stays as it is; a dish without a photo shows “Add”).
					$tip_add = __( 'The “Add” of the dish cards: the main button, or a text link with an arrow in the main button’s colour (in capitals, underlined; added: “✓ Added” in green). The round + on a photo stays as it is. The texts: empty – “Add” and “Added” in the language of the website; the dish window takes them unless it has its own. Colour when added: the text of “✓ Added”; empty – the main colour on the button, green on the link.', 'restaurant-menu-manager' );
					?>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<div class="cmm-dcc-dep cmm-dcc-textadd<?php echo $plus_on ? ' is-off' : ''; ?>">
							<?php self::device_field( 'card_btn_full', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_width_values( $s['card_btn_full'] ), array( 'choices' => cmm_btn_widths(), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '' ) ); ?>
						</div>
						<p class="cmm-field"><label for="cmm-add-view" class="cmm-label-row"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_add ); ?>" data-tip="<?php echo esc_attr( $tip_add ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
							<select id="cmm-add-view" name="s[add_view]">
								<option value="button" <?php selected( 'button', $s['add_view'] ); ?>><?php esc_html_e( 'Button', 'restaurant-menu-manager' ); ?></option>
								<option value="link" <?php selected( 'link', $s['add_view'] ); ?>><?php esc_html_e( 'Text with an arrow (ORDER →)', 'restaurant-menu-manager' ); ?></option>
							</select>
						</p>
						<p class="cmm-field"><label for="cmm-add-text"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></label>
							<input type="text" id="cmm-add-text" name="s[add_text]" value="<?php echo esc_attr( $s['add_text'] ); ?>" placeholder="<?php esc_attr_e( 'Add', 'restaurant-menu-manager' ); ?>" maxlength="40">
						</p>
						<p class="cmm-field"><label for="cmm-add-added-text"><?php esc_html_e( 'Text when added', 'restaurant-menu-manager' ); ?></label>
							<input type="text" id="cmm-add-added-text" name="s[add_added_text]" value="<?php echo esc_attr( $s['add_added_text'] ); ?>" placeholder="<?php esc_attr_e( 'Added', 'restaurant-menu-manager' ); ?>" maxlength="40">
						</p>
						<?php // The colour of “✓ Added” (the cards, the dish window, a complex menu's “Add the menu”); empty: as the look. ?>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span><?php esc_html_e( 'Colour when added', 'restaurant-menu-manager' ); ?></span></div>
							<?php self::color_pick( 's[add_added_color]', (string) $s['add_added_color'], 'link' === $s['add_view'] ? '#2e7d32' : (string) $s['accent_color'], __( 'Colour when added', 'restaurant-menu-manager' ), true ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Dish window: on or off, the layout, the size and
	 * shape, what it shows, the colours, the shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function dm_cards( $s ) {
		$more   = ''; // Its switch: Dish cards → Behaviour (off, this tab is off).
		$layout = cmm_dm_layout( $s );
		$widths = array();
		foreach ( cmm_dm_layouts() as $k => $def ) {
			$widths[ $k ] = $def[1];
		}
		?>
		<?php
		// Its numbers greyed below (the photo, the type), as the dish cards' presets. The dish cards' own text sizes and line heights
		// reach the window too (cmm_type_elements()): where they are set, they are greyed instead of the layout's (admin-cart.js the same).
		$dmp  = cmm_dm_presets();
		$none = array( 'd' => '', 't' => '', 'm' => '' );
		foreach ( $dmp as $lk => $one ) {
			foreach ( array( 'ns' => 'type_name_size', 'nlh' => 'type_name_line', 'ps' => 'type_price_size', 'plh' => 'type_price_line', 'xs' => 'type_desc_size', 'xlh' => 'type_desc_line' ) as $pk => $sk ) {
				$dmp[ $lk ][ $pk ] = self::look_values( $s[ $sk ], isset( $one[ $pk ] ) ? $one[ $pk ] : $none );
			}
		}
		?>
		<div class="cmm-card cmm-dm-more cmm-dmlayout" data-presets="<?php echo esc_attr( wp_json_encode( $dmp ) ); ?>" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dm_looks( $s ) ) ); ?>" data-widths="<?php echo esc_attr( wp_json_encode( $widths ) ); ?>"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Photo at the side: a wider window, the photo on the left half. Side panel: from the right, the whole height; the menu stays in view. On a phone every layout comes from the bottom or fills the screen. Width empty: the layout’s.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_dm_layouts() as $k => $def ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-dm-layout" name="s[dm_layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $layout ); ?>>
							<span class="cmm-dmdemo cmm-dmdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $def[0] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<?php
		// The window itself: its width on each screen, how it opens on a phone, its background, and the page behind it (the photo's proportions: Content of the window → Photo).
		$tip    = __( 'Width: the most the window takes; on a narrower screen it is narrower. Empty on the computer: the layout’s (the greyed number); on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		$tip_bg = __( 'Where and how wide the window opens, and the page behind it. On a phone: from the bottom, in the middle or the whole screen. Backdrop: the colour over the page behind the window (its opacity in the colour). Blur: the page behind blurred. “×”: the button that closes the window; its background and colour are also those of ‹ › (the next and the previous dish). Empty: as now (the greyed value).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dm-more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_bg ); ?>" data-tip="<?php echo esc_attr( $tip_bg ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // One row of four: the width, a phone, the colour behind and its blur (the window's own background: Style of the dish window). ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'dm_width', 'Width', cmm_dev_values( $s['dm_width'] ), array( 'min' => 280, 'max' => 1600, 'step' => 10, 'unit' => 'px', 'chain' => (string) $widths[ $layout ], 'tip' => $tip ) ); ?>
				<p class="cmm-field"><label for="cmm-dm-phone"><?php esc_html_e( 'On a phone', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-dm-phone" name="s[dm_phone]">
						<option value="sheet" <?php selected( 'sheet', $s['dm_phone'] ); ?>><?php esc_html_e( 'From the bottom', 'restaurant-menu-manager' ); ?></option>
						<option value="center" <?php selected( 'center', $s['dm_phone'] ); ?>><?php esc_html_e( 'In the middle', 'restaurant-menu-manager' ); ?></option>
						<option value="full" <?php selected( 'full', $s['dm_phone'] ); ?>><?php esc_html_e( 'The whole screen', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<div class="cmm-field">
					<label><?php echo esc_html( 'Backdrop' ); ?></label>
					<?php self::color_pick( 's[dm_overlay]', (string) $s['dm_overlay'], 'rgba(0,0,0,0.55)', 'Backdrop', true ); ?>
				</div>
				<p class="cmm-field"><label for="cmm-dm-blur"><?php echo esc_html( 'Blur (px)' ); ?></label>
					<input type="number" id="cmm-dm-blur" name="s[dm_blur]" min="0" max="20" step="1" value="<?php echo esc_attr( (string) $s['dm_blur'] ); ?>" placeholder="0">
				</p>
			</div>
			<?php // The close button (as the cart's: Cart → Title and close button); its colours also ‹ ›. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-dm-close-size"><?php esc_html_e( 'Size of “×”', 'restaurant-menu-manager' ); ?></label><span class="cmm-unitfield"><input type="number" id="cmm-dm-close-size" name="s[dm_close_size]" min="24" max="64" step="1" value="<?php echo esc_attr( (string) $s['dm_close_size'] ); ?>" placeholder="38" class="small-text"> px</span></p>
				<div class="cmm-field"><div class="cmm-resp__head"><span><?php esc_html_e( 'Background of “×”', 'restaurant-menu-manager' ); ?></span></div>
					<?php self::color_pick( 's[dm_close_bg]', (string) $s['dm_close_bg'], 'rgba(255,255,255,0.92)', __( 'Background of “×”', 'restaurant-menu-manager' ), true ); ?>
				</div>
				<div class="cmm-field"><div class="cmm-resp__head"><span><?php esc_html_e( 'Colour of “×”', 'restaurant-menu-manager' ); ?></span></div>
					<?php self::color_pick( 's[dm_close_color]', (string) $s['dm_close_color'], '#222222', __( 'Colour of “×”', 'restaurant-menu-manager' ), true ); ?>
				</div>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more cmm-tilelabel cmm-dmcontent"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php
			// What the window shows and how each part looks, in tabs (as the label of the menu pictures). Empty: as now.
			$tip    = __( 'What the window shows and how: each part in its tab. Empty: as the dish cards (Dish cards → Content of the cards; their size and line height greyed where they are set), else as the layout (greyed). On each screen; empty on a tablet or phone: as on the larger screen. Quantity: − 1 + by “Add” (not for dishes counted per person: they follow the number of persons). The look of the button: Basics → Buttons.', 'restaurant-menu-manager' );
			$as_now = 'Default'; // Empty: the preset's (or as now).
			$fonts  = array( '' => $as_now, 'main' => __( 'Main font', 'restaurant-menu-manager' ), 'heading' => __( 'Headings font', 'restaurant-menu-manager' ) );
			$wts    = array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' );
			$tabs   = array(
				'photo'  => __( 'Photo', 'restaurant-menu-manager' ),
				'name'   => __( 'Name', 'restaurant-menu-manager' ),
				'price'  => __( 'Price', 'restaurant-menu-manager' ),
				'text'   => __( 'Text', 'restaurant-menu-manager' ),
				'button' => __( 'Button', 'restaurant-menu-manager' ),
			);
			$choice = static function ( $k, $label ) use ( $s ) {
				?>
				<label class="cmm-choice"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php
			};
			$color = static function ( $k, $placeholder ) use ( $s ) {
				?>
				<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
					<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
				</div>
				<?php
			};
			?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the window', 'restaurant-menu-manager' ); ?>" data-remember="cmm-dmc">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-dmc-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-dmc-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<div role="tabpanel" id="cmm-dmc-photo" aria-labelledby="cmm-dmc-photo-tab">
				<?php // Each screen its own switch (the icons at its right choose the screen, as the search button's); off on the screen chosen: its proportions hidden (admin-cart.js). ?>
				<?php $img_on = cmm_dev_bools( $s['dm_show_images'] ); ?>
				<div class="cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-choice cmm-dev-input cmm-dm-img-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[dm_show_images][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-dm-img" name="s[dm_show_images][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Show the photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $img_on[ $dev ] ); ?>> <?php esc_html_e( 'Show the photo', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</div>
				<div class="cmm-dmc-photo-more"<?php echo $img_on['d'] ? '' : ' hidden'; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<?php
						// Aspect-ratio as the menu pictures': the two numbers on each screen; empty: greyed, the larger screen's (the computer: 4 : 3).
						$pairs = cmm_dm_ratio_pairs( $s );
						$prev  = $dmp[ $layout ]['ratio']; // Empty: the preset's.
						?>
						<div class="cmm-field cmm-resp cmm-tile-ratio" data-tile="s[dm_layout]" data-ratios="{}">
							<div class="cmm-resp__head"><label for="cmm-dm-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php foreach ( self::devices() as $dev => $meta ) : ?>
									<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="cmm-dm-ratio-w"' : ''; ?> name="s[dm_ratio_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo (int) $prev[0]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[dm_ratio_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo (int) $prev[1]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
									<?php
									if ( '' !== $pairs[ $dev ][0] ) {
										$prev = $pairs[ $dev ];
									}
									?>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dmc-name" aria-labelledby="cmm-dmc-name-tab" hidden>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-dmc-type">
					<p class="cmm-field"><label for="cmm-dm-name-font">Font-family</label>
						<select id="cmm-dm-name-font" name="s[dm_name_font]">
							<?php foreach ( $fonts as $fv => $fl ) : ?>
								<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_name_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<?php self::device_field( 'dm_name_size', 'Font-size', cmm_dev_values( $s['dm_name_size'] ), array( 'min' => 10, 'max' => 60, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['ns'] ) ); ?>
					<?php self::device_field( 'dm_name_weight', 'Font-weight', cmm_dev_values( $s['dm_name_weight'] ), array( 'choices' => $wts, 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_name_transform', 'Text-transform', cmm_dev_values( $s['dm_name_transform'] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_name_style', 'Font-style', cmm_dev_values( $s['dm_name_style'] ), array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_name_line', 'Line-height', cmm_dev_values( $s['dm_name_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['nlh'] ) ); ?>
					<?php $color( 'dm_name_color', '' !== (string) $s['type_name_color'] ? (string) $s['type_name_color'] : (string) $s['text_color'] ); ?>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dmc-price" aria-labelledby="cmm-dmc-price-tab" hidden>
				<?php $choice( 'dm_show_prices', __( 'Show the price', 'restaurant-menu-manager' ) ); ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-dmc-price">
					<p class="cmm-field"><label for="cmm-dm-price-font">Font-family</label>
						<select id="cmm-dm-price-font" name="s[dm_price_font]">
							<?php foreach ( $fonts as $fv => $fl ) : ?>
								<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_price_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<?php self::device_field( 'dm_price_size', 'Font-size', cmm_dev_values( $s['dm_price_size'] ), array( 'min' => 10, 'max' => 48, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['ps'] ) ); ?>
					<?php self::device_field( 'dm_price_weight', 'Font-weight', cmm_dev_values( $s['dm_price_weight'] ), array( 'choices' => $wts, 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_price_transform', 'Text-transform', cmm_dev_values( $s['dm_price_transform'] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_price_style', 'Font-style', cmm_dev_values( $s['dm_price_style'] ), array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_price_line', 'Line-height', cmm_dev_values( $s['dm_price_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['plh'] ) ); ?>
					<?php $color( 'dm_price_color', '' !== (string) $s['type_price_color'] ? (string) $s['type_price_color'] : (string) $s['accent_color'] ); ?>
				</div>

				<?php
				// The dots between the name and the price: each screen its own switch (as the photo's), then their look.
				$ld_on  = cmm_dev_bools( $s['dm_leader'] );
				$tip_ld = __( 'A dotted line from the name to the price, as in a restaurant menu. On each screen (the icons at the right choose the screen). Empty: dotted, 2px, the colour of the lines.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-dmc-head cmm-dmc-ldhead">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-choice cmm-label-row cmm-dev-input cmm-dm-ld-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[dm_leader][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-dm-ld" name="s[dm_leader][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Dots between the name and the price', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $ld_on[ $dev ] ); ?>> <?php esc_html_e( 'Dots between the name and the price', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ld ); ?>" data-tip="<?php echo esc_attr( $tip_ld ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<?php endforeach; ?>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</div>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-leader cmm-dmc-ld-more"<?php echo $ld_on['d'] ? '' : ' hidden'; ?>>
					<p class="cmm-field"><label for="cmm-dm-leader-style">Border-style</label>
						<select id="cmm-dm-leader-style" name="s[dm_leader_style]">
							<option value="" <?php selected( '', $s['dm_leader_style'] ); ?>>dotted</option>
							<option value="dashed" <?php selected( 'dashed', $s['dm_leader_style'] ); ?>>dashed</option>
							<option value="solid" <?php selected( 'solid', $s['dm_leader_style'] ); ?>>solid</option>
						</select>
					</p>
					<p class="cmm-field"><label for="cmm-dm-leader-width">Border-width</label>
						<span class="cmm-unitfield"><input type="number" id="cmm-dm-leader-width" name="s[dm_leader_width]" min="1" max="4" step="1" value="<?php echo esc_attr( (string) $s['dm_leader_width'] ); ?>" placeholder="2" class="small-text"> px</span>
					</p>
					<div class="cmm-field">
						<div class="cmm-resp__head"><span>Border-color</span></div>
						<?php self::color_pick( 's[dm_leader_color]', (string) $s['dm_leader_color'], cmm_line_color( $s ), __( 'Colour of the dots', 'restaurant-menu-manager' ), true ); ?>
					</div>
					<p class="cmm-field"><label for="cmm-dm-leader-pos">Vertical-align</label>
						<select id="cmm-dm-leader-pos" name="s[dm_leader_pos]">
							<option value="" <?php selected( '', $s['dm_leader_pos'] ); ?>>bottom</option>
							<option value="middle" <?php selected( 'middle', $s['dm_leader_pos'] ); ?>>middle</option>
							<option value="top" <?php selected( 'top', $s['dm_leader_pos'] ); ?>>top</option>
						</select>
					</p>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dmc-text" aria-labelledby="cmm-dmc-text-tab" hidden>
				<?php $choice( 'dm_show_desc', __( 'Description', 'restaurant-menu-manager' ) ); ?>
				<?php $choice( 'dm_show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
				<?php // The allergens and, beside them, how the diets and allergens show: the same setting as in Content of the cards → Text. ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<label class="cmm-choice"><input type="checkbox" id="cmm-dm-show-allergens" name="s[dm_show_allergens]" value="1" <?php checked( ! empty( $s['dm_show_allergens'] ) ); ?>> <?php esc_html_e( 'Allergens', 'restaurant-menu-manager' ); ?></label>
					<p class="cmm-field cmm-dm-allergens-more"<?php echo ! empty( $s['dm_show_allergens'] ) ? '' : ' hidden'; ?>><label for="cmm-dm-icon-cards" class="screen-reader-text"><?php esc_html_e( 'Diets and allergens on the cards', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-dm-icon-cards" class="cmm-iconcards" name="s[icon_cards]">
							<?php foreach ( array( 'text' => __( 'Text only', 'restaurant-menu-manager' ), 'both' => __( 'Icon and text', 'restaurant-menu-manager' ), 'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ) ) as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_cards'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<?php $choice( 'dm_show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">
					<p class="cmm-field"><label for="cmm-dm-text-font">Font-family</label>
						<select id="cmm-dm-text-font" name="s[dm_text_font]">
							<?php foreach ( $fonts as $fv => $fl ) : ?>
								<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_text_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<?php self::device_field( 'dm_text_size', 'Font-size', cmm_dev_values( $s['dm_text_size'] ), array( 'min' => 10, 'max' => 30, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['xs'] ) ); ?>
					<?php self::device_field( 'dm_text_weight', 'Font-weight', cmm_dev_values( $s['dm_text_weight'] ), array( 'choices' => $wts, 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_text_transform', 'Text-transform', cmm_dev_values( $s['dm_text_transform'] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_text_style', 'Font-style', cmm_dev_values( $s['dm_text_style'] ), array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'dm_text_line', 'Line-height', cmm_dev_values( $s['dm_text_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['xlh'] ) ); ?>
					<?php $color( 'dm_text_color', '' !== (string) $s['type_desc_color'] ? (string) $s['type_desc_color'] : (string) $s['muted_color'] ); ?>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dmc-button" aria-labelledby="cmm-dmc-button-tab" hidden>
				<?php $choice( 'dm_show_add', __( 'Button “Add” (to the cart)', 'restaurant-menu-manager' ) ); ?>
				<?php $choice( 'dm_qty', __( 'Quantity (− 1 +) by “Add”', 'restaurant-menu-manager' ) ); ?>
				<?php // The same switch as under Appearance → Cart → Cart buttons (kept the same by admin-cart.js); its icon beside it, greyed while it is off. ?>
				<div class="cmm-dmc-cartrow">
				<label class="cmm-choice"><input type="checkbox" class="cmm-cartdm" name="s[cart_dm_button]" value="1" <?php checked( ! empty( $s['cart_dm_button'] ) ); ?>> <?php esc_html_e( 'A “Cart” button in the dish window, by “Add”', 'restaurant-menu-manager' ); ?></label>
				<?php $tip_ci = __( 'The icon of the cart on the website (Appearance → Cart → Icon: the standard cart or your own picture).', 'restaurant-menu-manager' ); ?>
				<label class="cmm-choice cmm-label-row cmm-dmc-sub<?php echo empty( $s['cart_dm_button'] ) ? ' is-off' : ''; ?>"><input type="checkbox" name="s[dm_cart_icon]" value="1" <?php checked( ! empty( $s['dm_cart_icon'] ) ); ?><?php echo empty( $s['cart_dm_button'] ) ? ' tabindex="-1"' : ''; ?>> <span><?php esc_html_e( 'An icon on the “Cart” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ci ); ?>" data-tip="<?php echo esc_attr( $tip_ci ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				</div>
				<?php
				// One row: “Add” as wide as the window (by the quantity; “Cart” a row of its own) on each screen, and its own texts
				// (empty: the dish cards' texts, greyed).
				$tip_dma = __( 'The texts of “Add” in the dish window. Empty: as on the dish cards (Dish cards → Content of the cards → Button).', 'restaurant-menu-manager' );
				?>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::device_field( 'dm_btn_full', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_width_values( $s['dm_btn_full'] ), array( 'choices' => cmm_btn_widths(), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '' ) ); ?>
					<p class="cmm-field"><label for="cmm-dm-add-text" class="cmm-label-row"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_dma ); ?>" data-tip="<?php echo esc_attr( $tip_dma ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
						<input type="text" id="cmm-dm-add-text" name="s[dm_add_text]" value="<?php echo esc_attr( $s['dm_add_text'] ); ?>" placeholder="<?php echo esc_attr( cmm_add_label() ); ?>" maxlength="40">
					</p>
					<p class="cmm-field"><label for="cmm-dm-add-added-text"><?php esc_html_e( 'Text when added', 'restaurant-menu-manager' ); ?></label>
						<input type="text" id="cmm-dm-add-added-text" name="s[dm_add_added_text]" value="<?php echo esc_attr( $s['dm_add_added_text'] ); ?>" placeholder="<?php echo esc_attr( cmm_add_label( true ) ); ?>" maxlength="40">
					</p>
				</div>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Margin: from the edges of the screen (not on a phone). Border and radius: of the window. Padding: round the text. The icons choose the screen; empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
			<?php $box_on = cmm_box_on( $s, 'dm', array( 'dm_bg', 'dm_bcolor' ) ); // As the menu pictures: the switch by the title; off, the window as now (the ones set are kept). ?>
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[dm_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the dish window', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, 'dm' ); ?>
				<?php $bd_off = cmm_box_has( $s['dm_border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook(). ?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[dm_bg]', (string) $s['dm_bg'], '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff', 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-dm-border-style">Border-style</label>
						<select id="cmm-dm-border-style" name="s[dm_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['dm_border_style'] ? 'solid' : $s['dm_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[dm_bcolor]', (string) $s['dm_bcolor'], cmm_line_color( $s ), 'Border-color', true ); ?>
					</div>
				</div>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, 'dm', array(), 'dm', array( 'tip' => __( 'The window’s shadow; on by default, as now.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Complex menu (fixed price): the layout, the price
	 * block, what the dishes show, the box, colours, shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function fx_cards( $s ) {
		$layout = cmm_fx_layout( $s ); // One look: a block with its picture, name and description.
		?>
		<?php
		// The content of the menu itself, in tabs: its photo, name and description, then the price and “Add the menu”.
		$tip    = __( 'A complex menu (Menus → the menu → Complex) is ordered as a whole and shown as one block: its photo, name and description over its dishes. Price and ordering: the price per person and “Add the menu” – above the dishes, under them, or sticking to the bottom of the screen while the menu is in view; persons: − N + by the button, the menu goes into the cart for that many (without it: for the persons of the cart).', 'restaurant-menu-manager' );
		$is_cat = 'category' === $layout;
		$tabs   = array(
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name of the menu', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description of the menu', 'restaurant-menu-manager' ),
			'price' => __( 'Price and ordering', 'restaurant-menu-manager' ),
		);
		$open   = $is_cat ? 'img' : 'price';
		$fx_switch = static function ( $k, $label ) use ( $s ) {
			?>
			<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[<?php echo esc_attr( $k ); ?>]" value="0"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
			</div>
			<?php
		};
		?>
		<div class="cmm-card cmm-fxcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the complex menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the complex menu', 'restaurant-menu-manager' ); ?>" data-remember="cmm-fxm">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<?php $cat_tab = 'price' !== $key; ?>
					<button type="button" role="tab" class="cmm-subtabs__tab<?php echo $cat_tab ? ' cmm-fxm-cattab' : ''; ?>" id="cmm-fxm-<?php echo esc_attr( $key ); ?>-tab" data-sub="<?php echo esc_attr( $key ); ?>" aria-controls="cmm-fxm-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $open === $key ? 'true' : 'false'; ?>" tabindex="<?php echo $open === $key ? '0' : '-1'; ?>"<?php disabled( $cat_tab && ! $is_cat ); ?>><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php foreach ( array( 'img', 'title', 'desc' ) as $key ) : ?>
				<div role="tabpanel" id="cmm-fxm-<?php echo esc_attr( $key ); ?>" aria-labelledby="cmm-fxm-<?php echo esc_attr( $key ); ?>-tab"<?php echo $open === $key ? '' : ' hidden'; ?>>
					<?php self::catlook_cards( $s, 'fx', array( $key ) ); ?>
				</div>
			<?php endforeach; ?>
			<div role="tabpanel" id="cmm-fxm-price" aria-labelledby="cmm-fxm-price-tab"<?php echo 'price' === $open ? '' : ' hidden'; ?>>
				<?php // Where the block stands, then its price (font, minimum), then the button (Basics → Buttons: its colours and size). ?>
				<?php
				// Each on every screen (an empty tablet / phone: as the larger screen). Default on a tablet / phone: “default”.
				$fx_aligns = array(
					''        => 'Default',
					'default' => 'Default',
					'left'    => __( 'Left', 'restaurant-menu-manager' ),
					'center'  => __( 'Centre', 'restaurant-menu-manager' ),
					'right'   => __( 'Right', 'restaurant-menu-manager' ),
				);
				$fx_places = array(
					'top'    => __( 'Above the dishes', 'restaurant-menu-manager' ),
					'bottom' => __( 'Under the dishes', 'restaurant-menu-manager' ),
					'sticky' => __( 'At the bottom of the screen (sticky)', 'restaurant-menu-manager' ),
				);
				?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-fxplace">
					<?php self::device_field( 'fx_place', __( 'Placement', 'restaurant-menu-manager' ), cmm_dev_values( $s['fx_place'] ), array( 'choices' => $fx_places, 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'fx_align', 'Justify-content', cmm_dev_values( $s['fx_align'] ), array( 'choices' => $fx_aligns, 'not_d' => array( 'default' ), 'labels' => true, 'chain' => '' ) ); ?>
				</div>
				<h3 class="cmm-label-row cmm-fxm-head"><?php esc_html_e( 'Price', 'restaurant-menu-manager' ); ?></h3>
				<?php $fx_switch( 'fx_show_min', __( '“minimum N persons”', 'restaurant-menu-manager' ) ); ?>
				<?php self::type_grid( $s, 'fxprice', null, array( 'size' => self::look_values( $s['type_price_size'], array( 'd' => '', 't' => '', 'm' => '' ) ), 'line' => self::look_values( $s['type_price_line'], array( 'd' => '', 't' => '', 'm' => '' ) ) ) ); // Empty: as the dish cards' price (theirs greyed). ?>
				<?php $tip = __( 'Its colours, size and corners: Basics → Buttons (the main button, or the second one for Outline).', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row cmm-fxm-head"><?php esc_html_e( 'Button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<?php $fx_switch( 'fx_persons', __( 'Choice of persons (− N +) by “Add the menu”', 'restaurant-menu-manager' ) ); ?>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<p class="cmm-field"><label for="cmm-fx-btn-text"><?php esc_html_e( 'Text of the button', 'restaurant-menu-manager' ); ?></label>
						<input type="text" id="cmm-fx-btn-text" name="s[fx_btn_text]" value="<?php echo esc_attr( $s['fx_btn_text'] ); ?>" maxlength="40" placeholder="<?php esc_attr_e( 'Add the menu', 'restaurant-menu-manager' ); ?>">
					</p>
					<?php self::device_field( 'fx_btn_width', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_width_values( $s['fx_btn_width'] ), array( 'choices' => cmm_btn_widths(), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '' ) ); ?>
					<p class="cmm-field"><label for="cmm-fx-btn-style"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-fx-btn-style" name="s[fx_btn_style]">
							<option value="" <?php selected( '', $s['fx_btn_style'] ); ?>>Default</option>
							<option value="outline" <?php selected( 'outline', $s['fx_btn_style'] ); ?>><?php esc_html_e( 'Outline', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
			</div>
		</div>

		<?php
		// What the dishes of a complex menu show and their type, in tabs (as Content of the cards): Photo, Name, Text. Their fonts: Default = as the dish cards (their own rules for the layout); a value set wins.
		$tip  = __( 'What the dishes of a complex menu show (their own settings, not the dish cards’). Compact shows the names only. Empty: as the dish cards (their own sizes and line heights greyed, else their preset’s); a value of its own overrides them.', 'restaurant-menu-manager' );
		$tabs = array(
			'photo' => __( 'Photo', 'restaurant-menu-manager' ),
			'name'  => __( 'Name', 'restaurant-menu-manager' ),
			'text'  => __( 'Text', 'restaurant-menu-manager' ),
			'button' => __( 'Button', 'restaurant-menu-manager' ),
		);
		$fx_choice = static function ( $k, $label ) use ( $s ) {
			?>
			<label class="cmm-choice"><input type="hidden" name="s[<?php echo esc_attr( $k ); ?>]" value="0"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php
		};
		$dtyp = cmm_dish_type_preset( $s ); // As the dish cards (their own numbers greyed, else their preset's).
		$fx_color = static function ( $k, $placeholder ) use ( $s ) {
			return static function () use ( $s, $k, $placeholder ) {
				?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
				</div>
				<?php
			};
		};
		?>
		<div class="cmm-card cmm-dishcontent cmm-tilelabel cmm-dmcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the dishes', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the dishes', 'restaurant-menu-manager' ); ?>" data-remember="cmm-fxc">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-fxc-<?php echo esc_attr( $key ); ?>-tab" data-sub="<?php echo esc_attr( $key ); ?>" aria-controls="cmm-fxc-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"<?php echo $first ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>
			<div role="tabpanel" id="cmm-fxc-photo" aria-labelledby="cmm-fxc-photo-tab">
				<label class="cmm-choice"><input type="hidden" name="s[fx_show_images]" value="0"><input type="checkbox" id="cmm-fx-show-images" name="s[fx_show_images]" value="1" <?php checked( ! empty( $s['fx_show_images'] ) ); ?>> <?php esc_html_e( 'Show the photo', 'restaurant-menu-manager' ); ?></label>
				<?php
				// As the dish cards' photo in a list (its dishes are rows): its place and size, then the corners; each empty:
				// the dish cards' (greyed).
				$flook = cmm_fx_photo_looks( $s, 'list' );
				?>
				<div class="cmm-fxc-photo-more"<?php echo empty( $s['fx_show_images'] ) ? ' hidden' : ''; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<div class="cmm-contents">
							<p class="cmm-field"><label for="cmm-fx-img-pos"><?php esc_html_e( 'Picture', 'restaurant-menu-manager' ); ?></label>
								<select id="cmm-fx-img-pos" name="s[fx_img_pos]">
									<option value="" <?php selected( '', (string) $s['fx_img_pos'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
									<option value="left" <?php selected( 'left', (string) $s['fx_img_pos'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
									<option value="right" <?php selected( 'right', (string) $s['fx_img_pos'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
								</select>
							</p>
							<?php self::device_field( 'fx_img', __( 'Picture size', 'restaurant-menu-manager' ), $s['fx_img'], array( 'min' => 40, 'max' => 300, 'unit' => 'px', 'chain' => '', 'looks' => $flook['img'] ) ); ?>
						</div>
						<?php self::device_field( 'fx_img_radius', 'Border-radius', $s['fx_img_radius'], array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '', 'looks' => $flook['radius'] ) ); ?>
					</div>
				</div>
			</div>
			<div role="tabpanel" id="cmm-fxc-name" aria-labelledby="cmm-fxc-name-tab" hidden>
				<?php self::type_grid( $s, 'fxname', $fx_color( 'type_fxname_color', '' !== (string) $s['type_name_color'] ? (string) $s['type_name_color'] : (string) $s['text_color'] ), array( 'size' => self::look_values( $s['type_name_size'], $dtyp['name']['size'] ), 'line' => self::look_values( $s['type_name_line'], $dtyp['name']['line'] ) ) ); ?>
			</div>
			<div role="tabpanel" id="cmm-fxc-text" aria-labelledby="cmm-fxc-text-tab" hidden>
				<?php // As the dish cards' Text tab: by the description how much of it, by the allergens how they show (Default: the cards'). ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<label class="cmm-choice"><input type="hidden" name="s[fx_show_desc]" value="0"><input type="checkbox" id="cmm-fx-show-desc" name="s[fx_show_desc]" value="1" <?php checked( ! empty( $s['fx_show_desc'] ) ); ?>> <?php esc_html_e( 'Description', 'restaurant-menu-manager' ); ?></label>
					<p class="cmm-field cmm-fx-desc-more"<?php echo empty( $s['fx_show_desc'] ) ? ' hidden' : ''; ?>><label for="cmm-fx-desc-lines" class="screen-reader-text"><?php esc_html_e( 'Description in the card', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-fx-desc-lines" name="s[fx_desc_lines]">
							<option value="" <?php selected( '', (string) $s['fx_desc_lines'] ); ?>>Default</option>
							<?php foreach ( array( 2, 3, 4, 5, 6 ) as $n ) : ?>
								<?php /* translators: %d: number of lines */ ?>
								<option value="<?php echo esc_attr( $n ); ?>" <?php selected( (string) $n, (string) $s['fx_desc_lines'] ); ?>><?php echo esc_html( sprintf( _n( 'Shortened to %d line', 'Shortened to %d lines', $n, 'restaurant-menu-manager' ), $n ) ); ?></option>
							<?php endforeach; ?>
							<option value="0" <?php selected( '0', (string) $s['fx_desc_lines'] ); ?>><?php esc_html_e( 'Whole description', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php $fx_choice( 'fx_show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<label class="cmm-choice"><input type="hidden" name="s[fx_show_allergens]" value="0"><input type="checkbox" id="cmm-fx-show-allergens" name="s[fx_show_allergens]" value="1" <?php checked( ! empty( $s['fx_show_allergens'] ) ); ?>> <?php esc_html_e( 'Allergens', 'restaurant-menu-manager' ); ?></label>
					<p class="cmm-field cmm-fx-allergens-more"<?php echo empty( $s['fx_show_allergens'] ) ? ' hidden' : ''; ?>><label for="cmm-fx-icon-cards" class="screen-reader-text"><?php esc_html_e( 'Diets and allergens on the cards', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-fx-icon-cards" name="s[fx_icon_cards]">
							<option value="" <?php selected( '', (string) $s['fx_icon_cards'] ); ?>>Default</option>
							<?php foreach ( array( 'text' => __( 'Text only', 'restaurant-menu-manager' ), 'both' => __( 'Icon and text', 'restaurant-menu-manager' ), 'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ) ) as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, (string) $s['fx_icon_cards'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<?php $fx_choice( 'fx_show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
				<?php
				// The description's size and line height (greyed: the dish cards', their own or their preset's); its colour the
				// ingredients' and allergens' too.
				?>
				<?php self::type_grid( $s, 'fxdesc', $fx_color( 'type_fxdesc_color', '' !== (string) $s['type_desc_color'] ? (string) $s['type_desc_color'] : (string) $s['muted_color'] ), array( 'size' => self::look_values( $s['type_desc_size'], $dtyp['desc']['size'] ), 'line' => self::look_values( $s['type_desc_line'], $dtyp['desc']['line'] ) ) ); ?>
			</div>
			<div role="tabpanel" id="cmm-fxc-button" aria-labelledby="cmm-fxc-button-tab" hidden>
				<?php
				// “Choose” on each dish of a menu put together by the customer (Menus → the menu → Complex: “7 = 440”): as the
				// dish cards' button: its texts, its width on each screen (as “Add the menu”) and look.
				$tip_p = __( 'The button “Choose” on each dish of a menu the customer puts together (Menus → the menu → Complex → Choice of dishes). Its colours and size: Basics → Buttons (the main or the second button); Default: the small round one.', 'restaurant-menu-manager' );
				?>
				<p class="cmm-hint"><?php esc_html_e( 'Only in a menu the customer puts together: “Choose” on each dish.', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_p ); ?>" data-tip="<?php echo esc_attr( $tip_p ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></p>
				<?php
				$pplus  = ! empty( $s['fx_pick_plus'] );
				$tip_pp = __( 'The round “+” takes the place of the “Choose” button (a ✓ when chosen), as the “Add” of the dish cards; a dish without a photo shows “Choose”.', 'restaurant-menu-manager' );
				?>
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[fx_pick_plus]" value="0"><input type="checkbox" class="cmm-fxpick-plus" name="s[fx_pick_plus]" value="1" <?php checked( $pplus ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Choose” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pp ); ?>" data-tip="<?php echo esc_attr( $tip_pp ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				<div class="cmm-dcc-dep cmm-fxpick-text<?php echo $pplus ? ' is-off' : ''; ?>">
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<p class="cmm-field"><label for="cmm-fx-pick-text"><?php esc_html_e( 'Text of the button', 'restaurant-menu-manager' ); ?></label>
						<input type="text" id="cmm-fx-pick-text" name="s[fx_pick_text]" value="<?php echo esc_attr( $s['fx_pick_text'] ); ?>" maxlength="40" placeholder="<?php esc_attr_e( 'Choose', 'restaurant-menu-manager' ); ?>">
					</p>
					<p class="cmm-field"><label for="cmm-fx-pick-on-text"><?php esc_html_e( 'Text when chosen', 'restaurant-menu-manager' ); ?></label>
						<input type="text" id="cmm-fx-pick-on-text" name="s[fx_pick_on_text]" value="<?php echo esc_attr( $s['fx_pick_on_text'] ); ?>" maxlength="40" placeholder="<?php echo esc_attr( '✓ ' . __( 'Chosen', 'restaurant-menu-manager' ) ); ?>">
					</p>
					<?php self::device_field( 'fx_pick_full', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_width_values( $s['fx_pick_full'] ), array( 'choices' => cmm_btn_widths(), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '' ) ); ?>
					<p class="cmm-field"><label for="cmm-fx-pick-style"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-fx-pick-style" name="s[fx_pick_style]">
							<option value="" <?php selected( '', $s['fx_pick_style'] ); ?>>Default</option>
							<option value="primary" <?php selected( 'primary', $s['fx_pick_style'] ); ?>><?php esc_html_e( 'Main button', 'restaurant-menu-manager' ); ?></option>
							<option value="secondary" <?php selected( 'secondary', $s['fx_pick_style'] ); ?>><?php esc_html_e( 'Second button', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				</div>
			</div>
		</div>

		<div class="cmm-fx-cat"<?php echo 'category' === $layout ? '' : ' hidden'; ?>>
			<?php self::catlook_cards( $s, 'fx', array( 'box' ) ); ?>
		</div>

		<?php
	}

	/**
	 * Settings → Appearance → Colours and shape: the five colours of the menu
	 * and the default rounded corners.
	 *
	 * @param array $s Settings.
	 */
	protected static function colors_card( $s ) {
		$defaults = cmm_default_settings();
		$colors   = array(
			'accent_color' => __( 'Main colour', 'restaurant-menu-manager' ),
			'text_color'   => __( 'Text colour', 'restaurant-menu-manager' ),
			'muted_color'  => __( 'Muted text', 'restaurant-menu-manager' ),
			'bg_color'     => __( 'Menu background', 'restaurant-menu-manager' ),
			'card_color'   => __( 'Card background', 'restaurant-menu-manager' ),
			'line_color'   => __( 'Line colour', 'restaurant-menu-manager' ),
		);
		$tip      = __( 'The colours of the whole menu. Main colour: buttons, headings, the chosen tab and other accents. Muted text: descriptions, units, notes. Menu background: under the menu; empty – the page’s own (the cart, the dish window and the search bar stay white). Card background: dish cards, menu pictures, boxes. Line colour: the thin lines and borders (tabs, the search field, frames, dots, the cart’s lines); empty: as now. Every part with a colour of its own under Appearance takes these when that is empty.', 'restaurant-menu-manager' );
		$tip_r    = __( 'The corners every part takes while its own Border-radius is empty: the buttons (Basics → Buttons), the dish cards and their photos, the dish window, the photos of the menu and of the categories, the menu and category pictures, the complex menu, the cart, the box “No dishes match”. The tabs and the filter buttons keep their look’s corners.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-basecolors">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Colours', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // As the other rows of fields: 4 in a row, the name over its colour. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php foreach ( $colors as $k => $label ) : ?>
					<div class="cmm-field">
						<div class="cmm-resp__head"><span><?php echo esc_html( $label ); ?></span></div>
						<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], 'line_color' === $k ? 'rgba(0,0,0,0.1)' : ( 'bg_color' === $k ? 'rgba(0,0,0,0)' : (string) $defaults[ $k ] ), $label, in_array( $k, array( 'line_color', 'bg_color' ), true ) ); // The lines and the menu's background: may stay empty (as now; the page's own). ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="cmm-card cmm-baseshape">
			<h3><?php esc_html_e( 'Shape', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-radius" class="cmm-label-row"><?php echo esc_html( 'Border-radius (px)' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_r ); ?>" data-tip="<?php echo esc_attr( $tip_r ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<input type="number" id="cmm-radius" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>">
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → General → Dish fields / Menu fields: one table – whether a
	 * field is in the windows and on the website (Show) and whether a dish or
	 * menu can be saved without it (Required) – each with how much it is in use.
	 *
	 * @param array  $s     Settings.
	 * @param string $group dish | menu.
	 */
	protected static function features_card( $s, $group = 'dish' ) {
		$usage = CMM_DB::feature_usage();
		$tip   = __( 'Show off: the field is hidden in the windows and the website acts as if it were empty. Nothing is deleted: turned on again, everything is as it was. Required: the window can’t be saved while the field is empty (paste from Excel is not checked).', 'restaurant-menu-manager' );
		$title = 'menu' === $group ? __( 'Menu fields', 'restaurant-menu-manager' ) : __( 'Dish fields', 'restaurant-menu-manager' );
		$lock  = static function ( $label ) {
			return '<span class="cmm-fields__lock dashicons dashicons-lock" title="' . esc_attr( $label ) . '"></span><span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		};
		$sections = array(
			'base' => __( 'Main', 'restaurant-menu-manager' ),
			'more' => 'menu' === $group ? __( 'More', 'restaurant-menu-manager' ) : __( 'Advanced', 'restaurant-menu-manager' ),
		);
		$last = '';
		?>
		<div class="cmm-card cmm-features">
			<h3 class="cmm-label-row"><?php echo esc_html( $title ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<p class="cmm-hint"><?php esc_html_e( 'Turn off what you don’t use: the windows get shorter. Tick “Required” for what must never be empty.', 'restaurant-menu-manager' ); ?></p>
			<table class="cmm-fields">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Field', 'restaurant-menu-manager' ); ?></th>
					<th scope="col" class="cmm-fields__c"><?php esc_html_e( 'Show', 'restaurant-menu-manager' ); ?></th>
					<th scope="col" class="cmm-fields__c"><?php esc_html_e( 'Required', 'restaurant-menu-manager' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( cmm_field_table( $group ) as $r ) : ?>
					<?php
					$k = $r['key'];
					if ( $r['section'] !== $last ) {
						$last = $r['section'];
						echo '<tr class="cmm-fields__section"><th colspan="3" scope="rowgroup">' . esc_html( $sections[ $last ] ) . '</th></tr>';
					}
					$on  = 'lock' === $r['show'] || ! isset( $s[ 'feat_' . $k ] ) || ! empty( $s[ 'feat_' . $k ] );
					$n   = isset( $usage[ $k ] ) ? (int) $usage[ $k ] : 0;
					$id  = 'cmm-fld-' . $k;
					?>
					<tr class="cmm-fields__row<?php echo $on ? '' : ' is-off'; ?>">
						<td>
							<label class="cmm-fields__name"<?php echo 'feat' === $r['show'] ? ' for="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $r['name'] ); ?></label>
							<?php if ( $n ) : ?>
								<?php /* translators: %d: how many dishes, menus or categories use it. */ ?>
								<span class="cmm-feature__used"><?php echo esc_html( sprintf( __( 'In use: %d', 'restaurant-menu-manager' ), $n ) ); ?></span>
							<?php endif; ?>
							<span class="cmm-fields__what"><?php echo esc_html( $r['what'] ); ?></span>
							<?php if ( $r['note'] ) : ?>
								<span class="cmm-fields__note<?php echo 'allergens' === $k ? ' is-warn' : ''; ?>"><?php echo esc_html( $r['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td class="cmm-fields__c">
							<?php if ( 'lock' === $r['show'] ) : ?>
								<?php echo $lock( __( 'Always shown', 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $lock. ?>
							<?php else : ?>
								<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="s[feat_<?php echo esc_attr( $k ); ?>]" value="1" data-fld-show <?php checked( $on ); ?>>
							<?php endif; ?>
						</td>
						<td class="cmm-fields__c">
							<?php if ( 'lock' === $r['req'] ) : ?>
								<?php echo $lock( __( 'Always required', 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $lock. ?>
							<?php elseif ( 'opt' === $r['req'] ) : ?>
								<?php /* translators: %s: name of a field. */ ?>
								<input type="checkbox" name="s[req_<?php echo esc_attr( $k ); ?>]" value="1" aria-label="<?php echo esc_attr( sprintf( __( 'Required: %s', 'restaurant-menu-manager' ), $r['name'] ) ); ?>" <?php checked( ! empty( $s[ 'req_' . $k ] ) ); ?>>
							<?php else : ?>
								<span class="cmm-muted" aria-hidden="true">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance: the settings of the pictures – the menus' (Menus,
	 * shown when the menus are pictures) or the category buttons' own
	 * (Categories, when they are pictures). The categories' are
	 * the same fields read as the menus' (cmm_cats_view()) with their own
	 * names: s[cats_…], ids cmm-cats-…, cards cmm-cats-img.
	 *
	 * @param array  $s    Settings.
	 * @param string $kind menus | cats.
	 */
	protected static function picture_cards( $s, $kind = 'menus' ) {
		$for_cats = 'cats-as-menus' === $kind; // The category pictures' copy (its own names: below).
		if ( 'cats' === $kind ) {
			$view              = cmm_cats_view( $s, true ); // The fields: their own values.
			$view['menus_nav'] = 'images'; // Their cards: only with the pictures of their own.
			ob_start();
			self::picture_cards( $view, 'cats-as-menus' );
			echo strtr( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when printed; only names and ids are changed.
				ob_get_clean(),
				array(
					's[menus_'            => 's[cats_',
					'id="cmm-menus-'      => 'id="cmm-cats-',
					'for="cmm-menus-'     => 'for="cmm-cats-',
					'cmm-menus-allimg'    => 'cmm-cats-img',
					'data-prefix="menus"' => 'data-prefix="cats"',
				)
			);
			return;
		}
		?>
		<?php
		$all_id  = (int) $s['menus_all_img'];
		$all_url = $all_id ? wp_get_attachment_image_url( $all_id, 'medium' ) : '';
		// The presets, the arrangement, their content in tabs, the picture of “All”, their style last (as the other parts').
		// Placement (Content → Caption block); Default: the preset's.
		$tile_raw        = (string) $s['menus_tile'];
		$mpreset         = cmm_menus_preset( $s );
		$s['menus_tile'] = 'bottom' === ( '' !== $tile_raw ? $tile_raw : $mpreset['values']['menus_tile'] ) ? 'bottom' : 'below';
		$layouts         = wp_list_pluck( cmm_menus_presets(), 'label' );
		$mlooks          = array(); // For admin-cart.js: what each preset gives the empty fields.
		foreach ( array_keys( $layouts ) as $k ) {
			$one          = cmm_menus_preset( array( 'menus_preset' => $k ) + $s );
			$mlooks[ $k ] = array( 'tile' => $one['values']['menus_tile'], 'shade' => $one['values']['menus_shade'], 'ratio' => $one['ratio'], 'imr' => '' !== $one['img_radius'] ? $one['img_radius'] : $one['look']['radius'][0], 'look' => $one['look'] );
		}
		?>
		<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<h3><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-menus-presets" data-presets="<?php echo esc_attr( wp_json_encode( $mlooks ) ); ?>">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( $layouts as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-menus-preset" name="s[menus_preset]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $mpreset['key'] ); ?>>
							<span class="cmm-tilepick__demo cmm-tilepick__demo--<?php echo esc_attr( 'photo' === $k ? 'bottom' : ( 'dark' === $k ? 'bottom cmm-tilepick__demo--dark' : $k ) ); ?>" aria-hidden="true"><span class="cmm-tilepick__pic"></span><span class="cmm-tilepick__cap"><b></b><i></i></span></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

		</div>

		<?php
		// Aspect-ratio: the two numbers on each screen; empty: greyed, the larger screen's (the computer: the layout's, 4 : 3, the name
		// on the picture 4 : 5): under Content → Photo.
		ob_start();
		$pairs       = cmm_tile_ratio_pairs( $s );
		$tile_ratios = array( 'bottom' => cmm_tile_layout_ratio( 'bottom' ) );
		$prev        = $mpreset['ratio']; // Empty: the preset's.
		?>
				<div class="cmm-field cmm-resp cmm-tile-ratio" data-tile="s[menus_tile]" data-ratios="<?php echo esc_attr( wp_json_encode( $tile_ratios ) ); ?>" data-preset-ratio="<?php echo esc_attr( wp_json_encode( $mpreset['ratio'] ) ); ?>">
					<div class="cmm-resp__head">
						<label for="cmm-menus-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label>
						<?php self::device_switch(); ?>
					</div>
					<div class="cmm-resp__row">
						<?php foreach ( self::devices() as $dev => $meta ) : ?>
							<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="cmm-menus-ratio-w"' : ''; ?> name="s[menus_ratio_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo (int) $prev[0]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[menus_ratio_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo (int) $prev[1]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
							<?php
							if ( '' !== $pairs[ $dev ][0] ) {
								$prev = $pairs[ $dev ];
							}
							?>
						<?php endforeach; ?>
					</div>
				</div>
		<?php $ratio_field = ob_get_clean(); ?>

		<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<h3><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $tip_row = __( 'A grid: the pictures in rows of the number of Columns. One row: all in one row, the visitor scrolls it sideways (Columns: how many show at a time). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
				<?php self::device_field( 'menus_row', __( 'The pictures', 'restaurant-menu-manager' ), cmm_dev_values( $s['menus_row'] ), array( 'choices' => array( 'grid' => __( 'In a grid', 'restaurant-menu-manager' ), 'row' => __( 'In one row', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '', 'tip' => $tip_row ) ); ?>
				<?php self::device_field( 'menus_cols', 'Columns', (array) $s['menus_cols'], array( 'choices' => range( 1, 6 ) ) ); ?>
				<?php self::device_field( 'menus_gap', 'Gap', (array) $s['menus_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '16' ) ); // Empty: the standard 16 px (a tablet / phone: the larger screen's). ?>
			</div>

		</div>

		<div class="cmm-card cmm-menus-allimg cmm-tilelabel"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<?php
			$as_now = 'Default'; // Empty: the preset's.
			$tip    = __( 'The name and the number of dishes on the pictures. Empty: as the layout chosen above; the category pictures take the font and italic of the name of a category (Categories → Name). On each screen; empty on a tablet or phone: as on the larger screen. The boxes of the name and the number (background, corners): only for the name on the picture; empty: none.', 'restaurant-menu-manager' );
			$lbl    = $for_cats ? 'cmm-cats-lbl' : 'cmm-menus-lbl'; // Own ids: the categories' copy of this card has its own tabs.
			$parts  = array(
				'block' => __( 'Caption block', 'restaurant-menu-manager' ),
				'photo' => __( 'Photo', 'restaurant-menu-manager' ),
				'name'  => __( 'Name', 'restaurant-menu-manager' ),
				'count' => __( 'Number of dishes', 'restaurant-menu-manager' ),
			);
			$fonts  = array( '' => $as_now, 'main' => __( 'Main font', 'restaurant-menu-manager' ), 'heading' => __( 'Headings font', 'restaurant-menu-manager' ) );
			$s      = cmm_menus_label_view( $s ); // The name's and the number's own Text-align (the caption's from before), no letter-spacing.
			$tip    = __( 'What the pictures show and how, each in its tab: the caption block (where the name stands, the overlay), the photo (its proportions and corners, zoom on hover), the name and the number of dishes. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
			?>
			<?php $ctitle = $for_cats ? __( 'Content of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Content of the menu choice pictures', 'restaurant-menu-manager' ); // As the Style card under it. ?>
			<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php echo esc_attr( $ctitle ); ?>" data-remember="<?php echo esc_attr( $lbl ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $parts as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="<?php echo esc_attr( $lbl . '-' . $key ); ?>-tab" aria-controls="<?php echo esc_attr( $lbl . '-' . $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<?php // The photo: its proportions and its own corners (empty: the frame's, less the inner space). ?>
				<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-photo" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-photo-tab" hidden>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<?php echo $ratio_field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
						<?php self::device_field( 'menus_img_radius', 'Border-radius', cmm_dev_values( $s['menus_img_radius'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => (string) ( '' !== $mpreset['img_radius'] ? $mpreset['img_radius'] : $mpreset['look']['radius'][0] ) ) ); // Empty: the preset's (the frame's corners). ?>
					</div>
					<label class="cmm-choice"><input type="hidden" name="s[menus_zoom]" value="0"><input type="checkbox" name="s[menus_zoom]" value="1" <?php checked( ! empty( $s['menus_zoom'] ) ); ?>> <?php esc_html_e( 'Zoom in on hover', 'restaurant-menu-manager' ); ?></label>
				</div>

			<?php // The caption block: where the name and the number stand (across, and up or down), its background, (the corners of the boxes: in the tabs of the name and the number). ?>
			<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-block" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-block-tab">
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php
					// As the dish cards' Arrangement: Placement (Default: under the picture), the Kind of the overlay greyed under the
					// picture, the whole photo's colour in each state (admin-cart.js: syncMenusPlace()).
					$tip_pl  = __( 'Under the photo: the name and the number of dishes below the picture. On the photo: over the picture, in white; the overlay darkens it so the text can be read. Gradient: dark behind the text only. Whole photo: its colour and transparency in each state (empty: black, 40% normal, 50% hover, as normal active). Default: under the photo; on the photo, a gradient.', 'restaurant-menu-manager' );
					$photo   = 'bottom' === $s['menus_tile'];
					$kind    = in_array( (string) $s['menus_shade'], array( 'gradient', 'flat', 'none' ), true ) ? (string) $s['menus_shade'] : '';
					$ov_flat = $photo && 'flat' === ( '' !== $kind ? $kind : $mpreset['values']['menus_shade'] );
					?>
					<p class="cmm-field"><label for="cmm-menus-place" class="cmm-label-row"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
						<select id="cmm-menus-place" class="cmm-menus-place" name="s[menus_tile]" data-preset="<?php echo esc_attr( $mpreset['values']['menus_tile'] ); ?>">
							<option value="" <?php selected( '', 'bottom' === $tile_raw || 'below' === $tile_raw ? 'x' : '' ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="below" <?php selected( 'below', $tile_raw ); ?>><?php esc_html_e( 'Under the photo', 'restaurant-menu-manager' ); ?></option>
							<option value="bottom" <?php selected( 'bottom', $tile_raw ); ?>><?php esc_html_e( 'On the photo', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<p class="cmm-field cmm-gov cmm-menus-kind<?php echo $photo ? '' : ' is-off'; ?>"><label for="cmm-menus-kind"><?php esc_html_e( 'Kind', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-menus-kind" class="cmm-menus-kind-type" name="s[menus_shade]" data-preset="<?php echo esc_attr( $mpreset['values']['menus_shade'] ); ?>"<?php echo $photo ? '' : ' tabindex="-1"'; ?>>
							<option value="" <?php selected( '', $kind ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="gradient" <?php selected( 'gradient', $kind ); ?>><?php esc_html_e( 'Gradient', 'restaurant-menu-manager' ); ?></option>
							<option value="flat" <?php selected( 'flat', $kind ); ?>><?php esc_html_e( 'Whole photo', 'restaurant-menu-manager' ); ?></option>
							<option value="none" <?php selected( 'none', $kind ); ?>><?php esc_html_e( 'No overlay', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<?php $places = array( 'below', 'above', 'bottom' ); // Under, above or on the picture: the caption's vertical place. ?>
					<p class="cmm-field cmm-tile-only" data-tile="s[menus_tile]" data-layouts="<?php echo esc_attr( wp_json_encode( $places ) ); ?>"<?php echo in_array( $s['menus_tile'], $places, true ) ? '' : ' hidden'; ?>>
						<label for="cmm-menus-cap-valign">Vertical-align</label>
						<select id="cmm-menus-cap-valign" name="s[menus_cap_valign]">
							<?php foreach ( array( '' => $as_now, 'start' => 'top', 'center' => 'center', 'end' => 'bottom' ) as $vv => $vl ) : ?>
								<option value="<?php echo esc_attr( $vv ); ?>" <?php selected( $vv, (string) $s['menus_cap_valign'] ); ?>><?php echo esc_html( $vl ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<?php // The whole photo: its colour in each state (empty: black, 40 % normal, 50 % hover, as normal active). ?>
					<?php
					$ovc = cmm_overlay_color( $s['menus_overlay'] );
					$ph  = array( 'normal' => 'rgba(0,0,0,0.4)', 'hover' => 'rgba(0,0,0,0.5)', 'active' => $ovc ? $ovc : 'rgba(0,0,0,0.4)' );
					?>
					<div class="cmm-menus-ovlflat"<?php echo $ov_flat ? '' : ' hidden'; ?>>
						<?php foreach ( $ph as $st => $placeholder ) : ?>
							<?php $sfx = 'normal' === $st ? '' : '_' . $st; ?>
							<div class="cmm-field cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span>Color</span></div>
								<?php self::color_pick( 's[menus_overlay' . $sfx . ']', cmm_overlay_color( $s[ 'menus_overlay' . $sfx ] ), $placeholder, 'Overlay ' . $st, true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<?php
			// The name and the number of dishes: the same fields (font and colour in each state, then the sizes on each screen).
			$texts = array(
				'name'  => array( 'name', 'size' => array( 8, 80 ), 'color' => 'name_color' ),
				'count' => array( 'count', 'size' => array( 8, 40 ), 'color' => 'count_color' ),
			);
			foreach ( $texts as $key => $tx ) :
				$k = $tx[0];
				?>
				<div role="tabpanel" id="<?php echo esc_attr( $lbl . '-' . $key ); ?>" aria-labelledby="<?php echo esc_attr( $lbl . '-' . $key ); ?>-tab" hidden>
					<?php // As the other texts (Menu → Name): one grid, 4 in a row, Font-family first, Text-align, then Color (each state). ?>
					<?php if ( 'count' === $key ) : // The number of dishes: its switch, the fields while on (admin-cart.js). ?>
						<label class="cmm-choice cmm-menus-count-on"><input type="checkbox" name="s[menus_tile_count]" value="1" <?php checked( ! empty( $s['menus_tile_count'] ) ); ?>> <?php esc_html_e( 'Show the number of dishes', 'restaurant-menu-manager' ); ?></label>
					<?php endif; ?>
					<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid<?php echo 'count' === $key ? ' cmm-menus-count-more' : ''; ?>"<?php echo 'count' === $key && empty( $s['menus_tile_count'] ) ? ' hidden' : ''; ?>>
						<div class="cmm-field">
							<div class="cmm-resp__head"><label for="cmm-menus-<?php echo esc_attr( $k ); ?>-font">Font-family</label></div>
							<select id="cmm-menus-<?php echo esc_attr( $k ); ?>-font" name="s[menus_<?php echo esc_attr( $k ); ?>_font]">
								<?php foreach ( $fonts as $fv => $fl ) : ?>
									<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s[ 'menus_' . $k . '_font' ] ); ?>><?php echo esc_html( $fl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<?php self::device_field( 'menus_' . $k . '_size', 'Font-size', cmm_dev_values( $s[ 'menus_' . $k . '_size' ] ), array( 'min' => $tx['size'][0], 'max' => $tx['size'][1], 'unit' => 'px', 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_weight', 'Font-weight', cmm_dev_values( $s[ 'menus_' . $k . '_weight' ] ), array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_transform', 'Text-transform', cmm_dev_values( $s[ 'menus_' . $k . '_transform' ] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_style', 'Font-style', cmm_dev_values( $s[ 'menus_' . $k . '_style' ] ), array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_line', 'Line-height', cmm_dev_values( $s[ 'menus_' . $k . '_line' ] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_align', 'Text-align', cmm_dev_values( $s[ 'menus_' . $k . '_align' ] ), array( 'choices' => array( '' => $as_now, 'start' => 'left', 'center' => 'center', 'end' => 'right' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<div class="cmm-field cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span>Color</span></div>
								<?php
								$def = 'name' === $k ? ( 'active' === $st ? (string) $s['accent_color'] : (string) $s['text_color'] ) : 'rgba(0,0,0,0)';
								self::color_pick( 's[menus_' . $tx['color'] . $sfx . ']', (string) $s[ 'menus_' . $tx['color'] . $sfx ], $def, 'Color', true );
								?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<?php
			$tip = $for_cats
				? __( 'Without a picture “All” shows small squares (“All” is not there when the buttons scroll to the category). The pictures of the categories: in each category (Categories → the category → Image); a category without one shows the first letter of its name. A menu inside the menu: its own picture.', 'restaurant-menu-manager' )
				: __( 'Without a picture “All” shows small squares. The pictures of the menus: in each menu (Menus → the menu → Picture of the menu); a menu without one shows the first letter of its name.', 'restaurant-menu-manager' );
			?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Picture for “All”', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::image_tile( 's[menus_all_img]', $all_id, (string) $all_url, __( 'Remove image', 'restaurant-menu-manager' ) ); ?>
		</div>

			<?php
			// As the other styles: the switch by the title, the frame, border-style and border-color in each state (normal greyed
			// without a border; hover / active draw their own frame over the picture), the shadow inside. Off: the standard ones.
			$tip    = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on a tablet or phone: as on the larger screen; empty on the computer: 0. Frame 0: no frame. The chosen menu gets a frame of the main colour.', 'restaurant-menu-manager' ) . ' ' .
				__( 'Outer space: around each picture, added to the space between them. Inner space: between the frame and the picture, in the card colour. Corners in %: 50% makes a circle or an oval.', 'restaurant-menu-manager' ) . ' ' .
				__( 'hover and active: the border is drawn over the picture (it does not move); empty: none. border-radius, border-style empty: as normal; border-color empty: the main colour. margin and padding are the same in every state.', 'restaurant-menu-manager' );
			$box_on = cmm_menus_box_on( $s );
			$bd_off = cmm_box_has( cmm_menus_preset_view( $s )['menus_border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook() (its own border, else the preset's).
			?>
			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[menus_box]" value="1" <?php checked( $box_on ); ?>> <?php echo esc_html( $for_cats ? __( 'Style of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Style of the menu choice pictures', 'restaurant-menu-manager' ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
					<?php self::frame_field( $s ); ?>
					<div class="cmm-boxset__border">
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // The caption's background (empty: the card's colour). ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
									<?php self::color_pick( 's[menus_cap_bg' . $sfx . ']', (string) $s[ 'menus_cap_bg' . $sfx ], (string) $s['card_color'], 'Background-color', true ); // Empty: the card's colour (Basics). ?>
								</div>
							</div>
						<?php endforeach; ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<?php $dep = 'normal' === $st ? ' cmm-bdep' . $bd_off : ''; ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<p class="cmm-field<?php echo esc_attr( $dep ); ?>"><label for="cmm-menus-border-style<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>">Border-style</label>
									<select id="cmm-menus-border-style<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>" name="s[menus_border_style<?php echo esc_attr( $sfx ); ?>]"<?php echo 'normal' === $st && $bd_off ? ' tabindex="-1"' : ''; ?>>
										<?php if ( 'normal' !== $st ) : ?>
											<option value="" <?php selected( '', $s[ 'menus_border_style' . $sfx ] ); ?>><?php esc_html_e( 'As normal', 'restaurant-menu-manager' ); ?></option>
										<?php endif; ?>
										<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
											<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, $s[ 'menus_border_style' . $sfx ] ); ?>><?php echo esc_html( $bs ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
							</div>
						<?php endforeach; ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<?php $dep = 'normal' === $st ? ' cmm-bdep' . $bd_off : ''; ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field<?php echo esc_attr( $dep ); ?>">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[menus_border_color' . $sfx . ']', (string) $s[ 'menus_border_color' . $sfx ], 'normal' === $st ? ( '' !== (string) $s['line_color'] ? cmm_line_color( $s ) : '#e5e5e5' ) : (string) $s['accent_color'], 'Border-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="cmm-mi-shadow">
						<?php $tip = __( 'hover and active: each has its own switch. On: a shadow in that state (empty numbers: as normal); off: no shadow.', 'restaurant-menu-manager' ); ?>
						<?php self::shadow_fields( $s, 'menus', array( 'hover', 'active' ), '', array( 'tip' => $tip, 'switch' => array() ) ); ?>
					</div>
				</div>
			</div>
		<?php
	}

	/**
	 * Settings → Appearance → Choosing a menu → Behaviour: what a click on a menu does, staying at the top and the space above it.
	 *
	 * @param array $s Settings.
	 */
	protected static function menunav_behaviour_card( $s ) {
		$tip_mode   = __( 'Filter: only the chosen menu is shown (“All” shows them all again). Scroll to the menu: every menu stays, the page goes to the chosen one and its button lights up while scrolling. [cmm_menus menus="…"] always scrolls.', 'restaurant-menu-manager' );
		$tip_sticky = __( 'The menu choice stays at the top of the screen while the dishes are scrolled; as pictures, a small copy of them. In the whole menu ([cmm_menu]) the menu tabs share one block with the search and the filters: it stays at the top when this or Choosing a category → Behaviour is on. Off: it scrolls with the page.', 'restaurant-menu-manager' );
		$tip_offset = __( 'The height of the theme’s header when it stays at the top of the screen, so it does not cover the menu choice. Empty: as Choosing a category → Space at the top. Set, it is also the space of the block shared with the category buttons.', 'restaurant-menu-manager' );
		$cat        = cmm_cat_offsets( $s );
		?>
		<div class="cmm-card cmm-catset cmm-menuset">
			<?php // Staying at the top (a switch), then one row: what a click does and the space above (greyed while they do not stay: admin-cart.js). ?>
			<h3><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[menunav_sticky]" value="0"><input type="checkbox" id="cmm-menu-sticky" class="cmm-stick-switch" name="s[menunav_sticky]" value="1" <?php checked( ! empty( $s['menunav_sticky'] ) ); ?>> <span><?php esc_html_e( 'The menu choice stays at the top while scrolling', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_sticky ); ?>" data-tip="<?php echo esc_attr( $tip_sticky ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
			</div>
			<?php $stick_off = empty( $s['menunav_sticky'] ); ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-menu-mode" class="cmm-label-row"><?php esc_html_e( 'A click on a menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_mode ); ?>" data-tip="<?php echo esc_attr( $tip_mode ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<select id="cmm-menu-mode" name="s[menunav_mode]">
						<?php foreach ( cmm_menu_modes() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, cmm_menu_mode( $s ) ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<div class="cmm-dcc-dep cmm-stick-dep<?php echo $stick_off ? ' is-off' : ''; ?>">
					<?php self::device_field( 'menunav_offset', __( 'Space at the top', 'restaurant-menu-manager' ), cmm_dev_values( $s['menunav_offset'] ), array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'chain' => (string) $cat['d'], 'tip' => $tip_offset ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Categories: what the category buttons do, as
	 * buttons or pictures, the picture of a category, the buttons' look.
	 *
	 * @param array $s Settings.
	 */
	/**
	 * Settings → Appearance → Choosing a category: the category buttons or
	 * pictures (as Choosing a menu): when they show, what a click does, their look.
	 *
	 * @param array $s Settings.
	 */
	protected static function catnav_cards( $s ) {
		?>
		<?php
		$tip_sticky = __( 'The category buttons stay at the top of the screen while the dishes are scrolled; as pictures, a small copy of them. In the whole menu ([cmm_menu]) they share one block with the menu tabs, the search and the filters: it stays at the top when this or Choosing a menu → Behaviour is on. Off: they scroll with the page. For [cmm_categories]: put it in the same element as the dishes (e.g. one WPBakery element), or the buttons stop at the end of their own block.', 'restaurant-menu-manager' );
		$tip_mode   = __( 'Filter: only the dishes of the chosen category are shown (“All” shows them all again). Scroll to the category: every category stays, the page goes to the chosen one and the button of the category on the screen lights up while scrolling – like a table of contents. A search or a diet or allergy filter hides dishes in every case.', 'restaurant-menu-manager' );
		$tip_offset = __( 'The height of the theme’s header when it stays at the top of the screen, so it does not cover the buttons or the dishes. 0 = no space. The block shared with the menu tabs takes Choosing a menu → Space at the top instead, when that is set and the menu choice stays at the top.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-catset">
			<?php // Staying at the top (a switch), then one row: what a click does and the space above (greyed while they do not stay: admin-cart.js). ?>
			<h3><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[cat_sticky]" value="0"><input type="checkbox" id="cmm-cat-sticky" name="s[cat_sticky]" value="1" <?php checked( ! empty( $s['cat_sticky'] ) ); ?>> <span><?php esc_html_e( 'The category buttons stay at the top while scrolling', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_sticky ); ?>" data-tip="<?php echo esc_attr( $tip_sticky ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
			</div>
			<?php $stick_off = empty( $s['cat_sticky'] ); ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cat-mode" class="cmm-label-row"><?php esc_html_e( 'A click on a category button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_mode ); ?>" data-tip="<?php echo esc_attr( $tip_mode ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<select id="cmm-cat-mode" name="s[cat_mode]">
						<?php foreach ( cmm_cat_modes() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, cmm_cat_mode( $s ) ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<div class="cmm-dcc-dep cmm-stick-dep<?php echo $stick_off ? ' is-off' : ''; ?>">
					<?php self::device_field( 'cat_offset', __( 'Space at the top', 'restaurant-menu-manager' ), cmm_dev_values( $s['cat_offset'] ), array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'chain' => '0', 'tip' => $tip_offset ) ); ?>
				</div>
			</div>
		</div>

		<?php
		// One choice: as the menus are chosen (their tabs or pictures, their look), or tabs or pictures with their own look (the cards under it).
		$tip_view = __( 'Repeat the menus’ design: the categories look as the menus are chosen (Choosing a menu) – tabs or pictures, with their settings. Tabs or Pictures: the categories get their own look, set below. While the category buttons stay at the top, pictures turn small there: a round picture with the name in one row, so they do not cover the dishes.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-catset cmm-catview">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Show the categories as', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_view ); ?>" data-tip="<?php echo esc_attr( $tip_view ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // Three tiles, as Look of choosing a menu: as the menus, the tabs (a row of pills) or the pictures (a picture, its name under it). ?>
			<fieldset class="cmm-field cmm-tilepick cmm-menusview">
				<legend class="screen-reader-text"><?php esc_html_e( 'Show the categories as', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<label class="cmm-tilepick__item">
						<input type="radio" class="cmm-cat-view" name="s[cat_view]" value="menus" <?php checked( ! in_array( $s['cat_view'], array( 'buttons', 'images' ), true ) ); ?>>
						<span class="cmm-catdemo" aria-hidden="true"><span class="dashicons dashicons-admin-links"></span></span>
						<span class="cmm-tilepick__label"><?php esc_html_e( 'Repeat the menus’ design', 'restaurant-menu-manager' ); ?></span>
					</label>
					<label class="cmm-tilepick__item">
						<input type="radio" class="cmm-cat-view" name="s[cat_view]" value="buttons" <?php checked( 'buttons', $s['cat_view'] ); ?>>
						<span class="cmm-tabdemo cmm-tabdemo--pill" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
						<span class="cmm-tilepick__label"><?php esc_html_e( 'Tabs', 'restaurant-menu-manager' ); ?></span>
					</label>
					<label class="cmm-tilepick__item">
						<input type="radio" class="cmm-cat-view" name="s[cat_view]" value="images" <?php checked( 'images', $s['cat_view'] ); ?>>
						<span class="cmm-navdemo" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
						<span class="cmm-tilepick__label"><?php esc_html_e( 'Images', 'restaurant-menu-manager' ); ?></span>
					</label>
				</div>
			</fieldset>
		</div>

		<?php // Tabs: their own look, as the menu tabs' (presets, arrangement, content: photo and text, style). ?>
		<div class="cmm-cats-tabs"<?php echo 'buttons' === $s['cat_view'] ? '' : ' hidden'; ?>>
		<?php self::tabs_cards( $s, 'chips' ); ?>
		</div>

		<?php // Pictures: their own look (the same cards as the menu pictures'). ?>
		<div id="cmm-cats-own"<?php echo 'images' === $s['cat_view'] ? '' : ' hidden'; ?>>
			<?php self::picture_cards( $s, 'cats' ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Menu: the name and the description of a menu
	 * (its header), a card each, as the name and description of a category.
	 * Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_cards( $s ) {
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		$tabs   = array(
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip    = __( 'What each menu shows above its dishes and how: its photo, its name and its description, each in its tab, on each screen.', 'restaurant-menu-manager' );
		?>
		<?php // As the categories': the content in one card, its parts in tabs (top to bottom as on the page). ?>
		<div class="cmm-card cmm-menucontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the menu', 'restaurant-menu-manager' ); ?>" data-remember="menuhead">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-mtab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-msub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div id="cmm-msub-img" role="tabpanel" aria-labelledby="cmm-mtab-img">
			<?php
			// The photo of the menu over its name: its switch in the title (each screen, off by default), then its size,
			// place, proportions (16 : 9 unless set), corners and the space under it.
			$tip   = __( 'The picture of each menu (Menus → the menu → Picture) over its name, on each screen (the icons at the right choose the screen). A menu without a picture: none. Aspect-ratio: empty, 16 : 9; the picture is cut to it.', 'restaurant-menu-manager' );
			$mi_on = cmm_dev_bools( cmm_dev_chain( $s['menuimg_show'], '0' ) );
			$pairs = cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] );
			$prev  = array( 16, 9 );
			?>
			<div class="cmm-card cmm-catimg">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-mi-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menuimg_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-mi-show" name="s[menuimg_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $mi_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-mi-more"<?php echo $mi_on['d'] ? '' : ' hidden'; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<?php self::width_fields( $s, 'menuimg' ); ?>
						<?php self::device_field( 'menuimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s['menuimg_align'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) ); ?>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-menuimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php foreach ( self::devices() as $dev => $meta ) : ?>
									<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="cmm-menuimg-ratio-w"' : ''; ?> name="s[menuimg_ratio_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo (int) $prev[0]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[menuimg_ratio_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo (int) $prev[1]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
									<?php
									if ( '' !== $pairs[ $dev ][0] ) {
										$prev = $pairs[ $dev ];
									}
									?>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<?php
					// Its margin, border, padding & radius, as a category's photo: the switch by the title; off, as now (the
					// ones set are kept). The box on each screen, then the border's style and colour, its shadow inside.
					$box_on = cmm_menuimg_box_on( $s );
					$bd_on  = cmm_box_has( $s['menuimg_border'] ); // admin-cart.js: borderLook().
					$tip    = __( 'The box of the photo on each screen (the icons choose the screen): Margin round it (Bottom: the space to the name), Border, Padding – the space between the border and the picture, a frame inside – and the corners. Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
					?>
					<div class="cmm-ci-box">
						<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[menuimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[menuimg_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the photo', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
						<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
							<?php self::frame_field( $s, 'menuimg' ); ?>
							<div class="cmm-boxset__border">
								<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-menuimg-bs">Border-style</label>
									<select id="cmm-menuimg-bs" name="s[menuimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
										<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
											<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['menuimg_bs'] ? 'solid' : $s['menuimg_bs'] ); ?>><?php echo esc_html( $bs ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[menuimg_bc]', (string) $s['menuimg_bc'], cmm_line_color( $s ), 'Border-color', true ); ?>
								</div>
							</div>
							<?php // Its shadow: the switch, then the numbers and colour (off with the style). ?>
							<div class="cmm-mi-shadow">
								<?php self::shadow_fields( $s, 'menuimg', array(), 'menuimg', array( 'tip' => __( 'The shadow of the photo; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div id="cmm-msub-title" role="tabpanel" aria-labelledby="cmm-mtab-title" hidden>
		<?php $tip = __( 'The name of each menu over its dishes, on each screen (the icons at the right choose the screen). Off: only for screen readers and search engines, so the page keeps its headings. On a single page: title="no" in the shortcode leaves it out.', 'restaurant-menu-manager' ); ?>
			<?php
			// The heading: its switch in the title, each screen its own (the screen icons at the right, as the shadow's);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, then its place and colour in one grid.
			$mt_on = cmm_dev_bools( cmm_dev_chain( $s['menutitle_show'], '1' ) );
			?>
			<div class="cmm-card cmm-cattitle">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-mt-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menutitle_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-mt-show" name="s[menutitle_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Name of the menu', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $mt_on[ $dev ] ); ?>> <?php esc_html_e( 'Name of the menu', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-mt-more"<?php echo $mt_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						'menutitle',
						static function () use ( $s, $aligns ) {
							self::device_field( 'menutitle_align', 'Text-align', cmm_dev_values( $s['menutitle_align'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( 'menutitle_space', 'Margin-bottom', cmm_dev_values( $s['menutitle_space'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[menutitle_color]', (string) $s['menutitle_color'], (string) $s['text_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					self::ornament_fields( $s, 'menutitle', false );
					?>
				</div>
			</div>
		</div>

		<div id="cmm-msub-desc" role="tabpanel" aria-labelledby="cmm-mtab-desc" hidden>
		<?php $tip = __( 'The description of each menu (Menus → the menu → Description) under its name, on each screen (the icons at the right choose the screen). On a single page: intro="no" in the shortcode leaves it out.', 'restaurant-menu-manager' ); ?>
			<?php
			// The description: as the heading – its switch in the title (each screen, the icons at the right), its font,
			// then its alignment, the space under it and its colour in the same grid; off on the screen chosen: none of it.
			$md_on = cmm_dev_bools( cmm_dev_chain( $s['menudesc_show'], '1' ) );
			?>
			<div class="cmm-card cmm-catdesc">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-md-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menudesc_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-md-show" name="s[menudesc_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Description of the menu', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $md_on[ $dev ] ); ?>> <?php esc_html_e( 'Description of the menu', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-md-more"<?php echo $md_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						'menudesc',
						static function () use ( $s, $aligns ) {
							// The text and its block together (centre: both in the middle).
							self::device_field( 'menudesc_text', 'Text-align', cmm_dev_values( $s['menudesc_text'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( 'menudesc_space', 'Margin-bottom', cmm_dev_values( $s['menudesc_space'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[menudesc_color]', (string) $s['menudesc_color'], (string) $s['muted_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					?>
				</div>
			</div>
		</div>
		</div>
		<?php
		// Style of the menu: the block of its head (photo, name, description), as the Style of a category – its switch
		// by the title; off: as now (the values set are kept). The box, then Background-color → Border-style →
		// Border-color (greyed while there is no border: admin-cart.js borderLook()), then its shadow.
		$st_on = cmm_menustyle_on( $s );
		$bd_on = cmm_box_has( $s['menubox_border'] );
		$tip   = __( 'The block of the head of each menu – its photo, name and description together: the space around it (Margin: empty, 18px under it), a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-menubox">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[menubox_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[menubox_box]" value="1" <?php checked( $st_on ); ?>> <?php esc_html_e( 'Style of the menu', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-boxset__more"<?php echo $st_on ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, 'menubox' ); ?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[menubox_bg]', (string) $s['menubox_bg'], 'rgba(0,0,0,0)', 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-menubox-bs">Border-style</label>
						<select id="cmm-menubox-bs" name="s[menubox_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['menubox_bs'] ? 'solid' : $s['menubox_bs'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[menubox_border_color]', (string) $s['menubox_border_color'], cmm_line_color( $s ), 'border-color', true ); ?>
					</div>
				</div>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, 'menubox', array(), 'menubox', array( 'tip' => __( 'The shadow of the block; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Categories: the parts of a category on the page.
	 *
	 * @param array $s Settings.
	 */
	protected static function cats_cards( $s ) {
		$tabs     = array(
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip      = __( 'What each category shows above its dishes and how: its photo, its name and its description, each in its tab, on each screen.', 'restaurant-menu-manager' );
		?>
		<?php // As the dish cards' and the dish window's: the content in one card, its parts in tabs (top to bottom as on the page); then the Style of a category. ?>
		<div class="cmm-card cmm-catcontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Content of a category', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of a category', 'restaurant-menu-manager' ); ?>" data-remember="cats">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-ctab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-csub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>

		<?php self::catlook_cards( $s, '', array( 'img', 'title', 'desc' ) ); ?>
		</div>
		<?php self::catlook_cards( $s, '', array( 'box' ) ); ?>
		<?php
	}

	/**
	 * The picture, name, description and block of a category (Appearance →
	 * Categories, each in its sub-panel), or the same settings of a complex menu
	 * shown as a category (Appearance → Complex menu, prefix “fx”, its own keys).
	 *
	 * @param array  $s Settings.
	 * @param string $p     '' (categories) | 'fx' (complex menu).
	 * @param array  $parts Of img, title, desc, box (all: the categories).
	 */
	protected static function catlook_cards( $s, $p = '', $parts = array( 'img', 'title', 'desc', 'box' ) ) {
		$fx     = 'fx' === $p;
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		?>
		<?php if ( in_array( 'img', $parts, true ) ) : ?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-img" role="tabpanel" aria-labelledby="cmm-ctab-img"><?php endif; ?>
		<?php
		// The picture of a category: above its dishes and [cmm_category id="…"] (Settings → Shortcodes).
		$tip_ci = $fx ? __( 'The picture of the menu (Menus → the menu → Picture) above its name, on each screen (the icons at the right choose the screen). Aspect-ratio: empty, 16 : 9; the picture is cut to it. Empty numbers: as the design.', 'restaurant-menu-manager' ) : __( 'The picture of each category above its dishes, on each screen (the icons at the right choose the screen); on a single page cat_image="yes" or cat_image="no" in the shortcode changes it. The shortcode [cmm_category id="…"] (Settings → Shortcodes) shows the picture in either case, with these settings. Aspect-ratio: empty, 16 : 9; the picture is cut to it. Empty numbers: as the design.', 'restaurant-menu-manager' );
		?>
		<?php
		// Its switch in the title, each screen its own (the screen icons at the right); off on the screen chosen: none of
		// its settings shown (admin-cart.js). Then its size and proportions (16 : 9 unless set), its place, its frame.
		$ci_on = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'catimg_show' ], '1' ) );
		$pairs = cmm_dev_pairs( $s[ $p . 'catimg_ratio_w' ], $s[ $p . 'catimg_ratio_h' ] );
		$fxl   = $fx ? cmm_fxcat_look( $s ) : null; // A complex menu: its sheet's numbers greyed.
		$prev  = $fx ? $fxl['catimg_ratio']['d'] : array( 16, 9 );
		?>
		<div class="cmm-card cmm-catimg cmm-ci-card">
			<h3 class="cmm-label-row cmm-dmc-head">
				<span>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<label class="cmm-boxswitch cmm-dev-input cmm-ci-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catimg_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-ci-show" name="s[<?php echo esc_attr( $p ); ?>catimg_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $ci_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
				<?php endforeach; ?>
				<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ci ); ?>" data-tip="<?php echo esc_attr( $tip_ci ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				</span>
				<span class="cmm-card__states"><?php self::device_switch(); ?></span>
			</h3>
			<div class="cmm-ci-more"<?php echo $ci_on['d'] ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::width_fields( $s, $p . 'catimg', $fx ? $fxl['catimg_width'] : null ); ?>
					<?php self::device_field( $p . 'catimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) ); ?>
					<div class="cmm-field cmm-resp">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
						<div class="cmm-resp__row">
							<?php foreach ( self::devices() as $dev => $meta ) : ?>
								<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="cmm-' . esc_attr( $p ) . 'catimg-ratio-w"' : ''; ?> name="s[<?php echo esc_attr( $p ); ?>catimg_ratio_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo (int) $prev[0]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[<?php echo esc_attr( $p ); ?>catimg_ratio_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo (int) $prev[1]; ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
								<?php
								if ( '' !== $pairs[ $dev ][0] ) {
									$prev = $pairs[ $dev ];
								}
								?>
							<?php endforeach; ?>
						</div>
					</div>
					<?php // Its place: up over the top edge of the block (the space under it: Margin below). ?>
					<?php self::device_field( $p . 'catimg_lift', __( 'Over the top edge', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_lift' ] ), array( 'min' => 0, 'max' => 999, 'unit' => 'px', 'chain' => '0', 'tip' => __( 'The picture goes this far up, over the top edge of the block of the category (Block: e.g. a white sheet) – a round plate cut into the sheet. Usually: the block’s padding at the top plus half of the picture. Give the block a margin at the top as big, so the picture does not cover the category above.', 'restaurant-menu-manager' ) ) + ( $fx ? array( 'looks' => $fxl['catimg_lift'] ) : array() ) ); ?>
				</div>
				<?php
				// Its margin, border, padding & radius: the switch by the title (as the menu pictures'); off, as now (the
				// ones set are kept). The box on each screen, then the border's style and colour.
				$box_on = cmm_catimg_box_on( $s, $p );
				$bd_on  = cmm_box_has( $s[ $p . 'catimg_border' ] ); // admin-cart.js: borderLook().
				$tip    = __( 'The box of the photo on each screen (the icons choose the screen): Margin round it (Bottom: the space to the name), Border, Padding – the space between the border and the picture, a frame inside – and the corners. Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-ci-box">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the photo', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
						<?php self::frame_field( $s, $p . 'catimg' ); ?>
						<div class="cmm-boxset__border">
							<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-bs">Border-style</label>
								<select id="cmm-<?php echo esc_attr( $p ); ?>catimg-bs" name="s[<?php echo esc_attr( $p ); ?>catimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
									<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
										<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . 'catimg_bs' ] ? 'solid' : $s[ $p . 'catimg_bs' ] ); ?>><?php echo esc_html( $bs ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
								<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
								<?php self::color_pick( 's[' . $p . 'catimg_border_color]', (string) $s[ $p . 'catimg_border_color' ], cmm_line_color( $s ), 'Border-color', true ); ?>
							</div>
						</div>
						<?php // Its shadow: the switch, then the numbers and colour (off with the style). ?>
						<div class="cmm-mi-shadow">
							<?php self::shadow_fields( $s, $p . 'catimg', array(), $p . 'catimg', array( 'tip' => __( 'The shadow of the photo; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php endif; ?>

		<?php if ( in_array( 'title', $parts, true ) ) : ?>
		<?php
		$tip_title = $fx ? __( 'The name of the complex menu in its block, on each screen (empty on a tablet or phone: as on the larger screen). Off: only for screen readers and search engines.', 'restaurant-menu-manager' ) : __( 'The name of each category (and of its sub-categories), on each screen (empty on a tablet or phone: as on the larger screen). Off: only for screen readers and search engines, so the page keeps its headings. On a single page: heading="no" in the shortcode.', 'restaurant-menu-manager' );
		$spaces    = array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' );
		?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-title" role="tabpanel" aria-labelledby="cmm-ctab-title" hidden><?php endif; ?>
			<?php
			// The name: its switch in the title, each screen its own (the screen icons at the right, as the menu's heading);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, place, link, colour and ornament in one grid.
			$ct_on   = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'cattitle_show' ], '1' ) );
			$ct_name = $fx ? __( 'Name of the menu', 'restaurant-menu-manager' ) : __( 'Category name', 'restaurant-menu-manager' );
			?>
			<div class="cmm-card cmm-cattitle cmm-ct-card">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-ct-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>cattitle_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-ct-show" name="s[<?php echo esc_attr( $p ); ?>cattitle_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( $ct_name . ' – ' . $meta[0] ); ?>" <?php checked( $ct_on[ $dev ] ); ?>> <?php echo esc_html( $ct_name ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_title ); ?>" data-tip="<?php echo esc_attr( $tip_title ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-ct-more"<?php echo $ct_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						$p . 'cat',
						static function () use ( $s, $p, $aligns, $spaces ) {
							self::device_field( $p . 'cattitle_align', 'Text-align', cmm_dev_values( $s[ $p . 'cattitle_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( $p . 'cattitle_space', 'Margin-bottom', cmm_dev_values( $s[ $p . 'cattitle_space' ] ), $spaces );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[' . $p . 'cattitle_color]', (string) $s[ $p . 'cattitle_color' ], (string) $s['text_color'], 'Color', true ); ?>
							</div>
							<?php
						},
						$fx ? array( 'size' => cmm_fxcat_look( $s )['cat_size'] ) : null // A complex menu: its sheet's size greyed, “Default” in the lists.
					);
					self::ornament_fields( $s, $p . 'cattitle' );
					?>
				</div>
			</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php endif; ?>

		<?php if ( in_array( 'desc', $parts, true ) ) : ?>
		<?php
		$tip_desc = $fx ? __( 'The description of the menu (Menus → the menu → Description) under its name, on each screen (empty on a tablet or phone: as on the larger screen).', 'restaurant-menu-manager' ) : __( 'Under the name of each category (and of its sub-categories), on each screen (empty on a tablet or phone: as on the larger screen). On a single page it can be changed with cat_desc="yes" or cat_desc="no" in the shortcode. [cmm_category id="…" show="description"] shows it in either case.', 'restaurant-menu-manager' );
		?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-desc" role="tabpanel" aria-labelledby="cmm-ctab-desc" hidden><?php endif; ?>
			<?php
			// The description: as the name – its switch in the title, each screen its own (the screen icons at the right);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, width, place, text and colour in one grid.
			$cd_on   = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'catdesc_show' ], '1' ) );
			$cd_name = $fx ? __( 'Description of the menu', 'restaurant-menu-manager' ) : __( 'Description of a category', 'restaurant-menu-manager' );
			?>
			<div class="cmm-card cmm-catdesc cmm-cd-card">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-cd-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catdesc_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-cd-show" name="s[<?php echo esc_attr( $p ); ?>catdesc_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( $cd_name . ' – ' . $meta[0] ); ?>" <?php checked( $cd_on[ $dev ] ); ?>> <?php echo esc_html( $cd_name ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_desc ); ?>" data-tip="<?php echo esc_attr( $tip_desc ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-cd-more"<?php echo $cd_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						$p . 'catdesc',
						static function () use ( $s, $p, $aligns ) {
							self::width_fields( $s, $p . 'catdesc' );
							self::device_field( $p . 'catdesc_align', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '', 'tip' => __( 'Where the block of the description stands when it is narrower than the column (Width).', 'restaurant-menu-manager' ) ) );
							self::device_field( $p . 'catdesc_text', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_text' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( $p . 'catdesc_space', 'Margin-bottom', cmm_dev_values( $s[ $p . 'catdesc_space' ] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[' . $p . 'catdesc_color]', (string) $s[ $p . 'catdesc_color' ], (string) $s['muted_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					?>
				</div>
			</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php endif; ?>

		<?php if ( in_array( 'box', $parts, true ) ) : ?>
		<?php
		$tip_box = $fx ? __( 'The block of the complex menu – its picture, name, description, dishes and price together: the space around it, a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) : __( 'The block of each category – its picture, name, description and dishes together: the space around it (Margin: the space between the categories, empty: 36px under each), a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen. Sub-categories are inside it.', 'restaurant-menu-manager' );
		?>
		<?php
		// Its switch by the title (as the other styles); off: the preset's block for a complex menu, the design's for a
		// category (the values set are kept for later).
		$st_on = $fx ? cmm_fxstyle_on( $s ) : cmm_catstyle_on( $s );
		?>
			<div class="cmm-card cmm-catbox">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="1" <?php checked( $st_on ); ?>> <?php echo esc_html( $fx ? __( 'Style of the complex menu', 'restaurant-menu-manager' ) : __( 'Style of a category', 'restaurant-menu-manager' ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_box ); ?>" data-tip="<?php echo esc_attr( $tip_box ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-boxset__more"<?php echo $st_on ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, $p . 'catbox' ); ?>
				<?php
				// Under the editor: the background, then the border's style and colour – greyed while the editor has no
				// border on any screen (admin-cart.js: borderLook()).
				$bd_on = cmm_box_has( $s[ $p . 'catbox_border' ] );
				$bd_off = $bd_on ? '' : ' is-off';
				?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . 'catbox_bg]', (string) $s[ $p . 'catbox_bg' ], $fx ? cmm_fxcat_look( $s )['catbox_bg'] : 'rgba(0,0,0,0)', 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-bs">Border-style</label>
						<select id="cmm-<?php echo esc_attr( $p ); ?>catbox-bs" name="s[<?php echo esc_attr( $p ); ?>catbox_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . 'catbox_bs' ] ? 'solid' : $s[ $p . 'catbox_bs' ] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . 'catbox_border_color]', (string) $s[ $p . 'catbox_border_color' ], cmm_line_color( $s ), 'border-color', true ); ?>
					</div>
				</div>
				<?php
				// The thin line inside the block (a sheet's second frame): its switch (as the shadow's), then how far from the edge, how thick, its colour.
				$in_on  = cmm_catbox_inner( $s, $p ) > 0;
				$tip_in = __( 'A thin second frame inside the block, this far from its edge – as a sheet with a double line.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-cb-inner">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_on]" value="0"><input type="checkbox" class="cmm-cbi-on" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_on]" value="1" <?php checked( $in_on ); ?>> <?php esc_html_e( 'Inner line', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_in ); ?>" data-tip="<?php echo esc_attr( $tip_in ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-cbi__more cmm-sizegrid cmm-sizegrid--4"<?php echo $in_on ? '' : ' hidden'; ?>>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-inner"><?php esc_html_e( 'Distance from the edge', 'restaurant-menu-manager' ); ?></label></div>
							<span class="cmm-resp__row"><input type="number" id="cmm-<?php echo esc_attr( $p ); ?>catbox-inner" name="s[<?php echo esc_attr( $p ); ?>catbox_inner]" min="0" max="200" step="1" value="<?php echo esc_attr( (string) $s[ $p . 'catbox_inner' ] ); ?>" placeholder="<?php echo $fx ? (int) cmm_fxcat_look( $s )['catbox_inner'] : 8; ?>"><span class="cmm-resp__unit" aria-hidden="true">px</span></span>
						</div>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-inner-width"><?php esc_html_e( 'Line thickness', 'restaurant-menu-manager' ); ?></label></div>
							<span class="cmm-resp__row"><input type="number" id="cmm-<?php echo esc_attr( $p ); ?>catbox-inner-width" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_width]" min="1" max="10" step="1" value="<?php echo absint( $s[ $p . 'catbox_inner_width' ] ); ?>"><span class="cmm-resp__unit" aria-hidden="true">px</span></span>
						</div>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
							<?php self::color_pick( 's[' . $p . 'catbox_inner_color]', (string) $s[ $p . 'catbox_inner_color' ], cmm_line_color( $s ), __( 'Inner line: colour', 'restaurant-menu-manager' ), true ); ?>
						</div>
					</div>
				</div>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, $p . 'catbox', array(), $p . 'catbox', array( 'tip' => __( 'The shadow of the block; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
					</div>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * The ornament over a name or under it (its switch, kind, text, colour, lines, diamond, number,
	 * picture on each screen): the categories' name, the menu's name (Appearance → Menu).
	 *
	 * @param array  $s      Settings.
	 * @param string $pre    Its keys: cattitle | menutitle (…_orn_…, …_ornament…).
	 * @param bool   $number The kind “number” (the categories' number) offered.
	 */
	protected static function ornament_fields( $s, $pre, $number = true ) {
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		// The ornament over the name: its switch (as the shadow's), then its kind (a number, a diamond or its own picture), its text and
		// colour, then the lines, the diamond, the number and the picture on each screen; off: none (the ones set are kept).
		// The fields of one kind only while it is chosen (admin-cart.js).
		$orn_on   = '' === (string) $s[ $pre . '_orn_on' ] ? '' !== (string) $s[ $pre . '_ornament' ] : ! empty( $s[ $pre . '_orn_on' ] );
		$orn_kind = in_array( $s[ $pre . '_ornament' ], array( 'diamond', 'line', 'image' ), true ) ? $s[ $pre . '_ornament' ] : ( $number ? 'number' : 'diamond' );
		$orn_img  = (int) $s[ $pre . '_orn_img' ];
		$orn_url  = $orn_img ? wp_get_attachment_image_url( $orn_img, 'medium' ) : '';
		$tip      = __( 'Over the name or under it: its number between two lines (◆ N° 01 ◆), a diamond between them (◆), just a line or your own picture (a flourish, a leaf…).', 'restaurant-menu-manager' );
		$lim      = cmm_orn_limits();
		$orn_num  = static function ( $k, $label, $tip = '' ) use ( $s, $pre, $lim ) {
			self::device_field( $pre . '_orn_' . $k, $label, cmm_dev_values( $s[ $pre . '_orn_' . $k ] ), array( 'min' => $lim[ $k ][0], 'max' => $lim[ $k ][1], 'unit' => $lim[ $k ][4], 'chain' => (string) $lim[ $k ][2], 'tip' => $tip ) );
		};
		$for      = static function ( $kinds ) use ( $orn_kind ) {
			echo '<div class="cmm-orn-for" data-orn="' . esc_attr( $kinds ) . '"' . ( in_array( $orn_kind, explode( ' ', $kinds ), true ) ? '' : ' hidden' ) . '>';
		};
		?>
		<div class="cmm-ct-orn">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $pre ); ?>_orn_on]" value="0"><input type="checkbox" class="cmm-orn-on" name="s[<?php echo esc_attr( $pre ); ?>_orn_on]" value="1" <?php checked( $orn_on ); ?>> <?php esc_html_e( 'Ornament', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-orn__more"<?php echo $orn_on ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-orn-pos"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-orn-pos" name="s[<?php echo esc_attr( $pre ); ?>_orn_pos]">
							<option value="" <?php selected( '', (string) $s[ $pre . '_orn_pos' ] ); ?>><?php esc_html_e( 'Above the name', 'restaurant-menu-manager' ); ?></option>
							<option value="below" <?php selected( 'below', (string) $s[ $pre . '_orn_pos' ] ); ?>><?php esc_html_e( 'Below the name', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-ornament"><?php esc_html_e( 'Kind of ornament', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-ornament" class="cmm-orn-kind" name="s[<?php echo esc_attr( $pre ); ?>_ornament]">
							<?php if ( $number ) : ?>
							<option value="number" <?php selected( 'number', $orn_kind ); ?>><?php esc_html_e( 'Number between lines (◆ N° 01 ◆)', 'restaurant-menu-manager' ); ?></option>
							<?php endif; ?>
							<option value="diamond" <?php selected( 'diamond', $orn_kind ); ?>><?php esc_html_e( 'Diamond between lines (◆)', 'restaurant-menu-manager' ); ?></option>
							<option value="line" <?php selected( 'line', $orn_kind ); ?>><?php esc_html_e( 'Just a line', 'restaurant-menu-manager' ); ?></option>
							<option value="image" <?php selected( 'image', $orn_kind ); ?>><?php esc_html_e( 'Own picture between lines', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<?php self::device_field( $pre . '_orn_align', 'Text-align', cmm_dev_values( $s[ $pre . '_orn_align' ] ), array( 'choices' => array( '' => __( 'As the name', 'restaurant-menu-manager' ) ) + $aligns, 'labels' => true, 'chain' => '' ) ); ?>
					<?php $for( 'number' ); ?>
						<div class="cmm-field">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-ornament-text"><?php esc_html_e( 'Before the number', 'restaurant-menu-manager' ); ?></label></div>
							<input type="text" id="cmm-<?php echo esc_attr( $pre ); ?>-ornament-text" name="s[<?php echo esc_attr( $pre ); ?>_ornament_text]" value="<?php echo esc_attr( $s[ $pre . '_ornament_text' ] ); ?>" maxlength="20">
						</div>
						<?php $orn_num( 'fsize', __( 'Number size', 'restaurant-menu-manager' ) ); ?>
					</div>
					<?php $for( 'image' ); ?>
						<div class="cmm-field cmm-orn-pic">
							<div class="cmm-resp__head"><span><?php esc_html_e( 'Picture', 'restaurant-menu-manager' ); ?></span></div>
							<?php self::image_tile( 's[' . $pre . '_orn_img]', $orn_img, (string) $orn_url, __( 'Remove picture', 'restaurant-menu-manager' ) ); ?>
						</div>
					</div>
					<?php $orn_num( 'len', __( 'Line length', 'restaurant-menu-manager' ), __( 'Each of the two lines (just a line: the line). 0: no lines. Empty: 150 px, on a phone 48 px.', 'restaurant-menu-manager' ) ); ?>
					<?php $orn_num( 'thick', __( 'Line thickness', 'restaurant-menu-manager' ), __( 'A double line needs at least 3 px.', 'restaurant-menu-manager' ) ); ?>
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-orn-style"><?php esc_html_e( 'Line style', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-orn-style" name="s[<?php echo esc_attr( $pre ); ?>_orn_style]">
							<?php foreach ( array( '' => 'solid', 'double' => 'double', 'dashed' => 'dashed', 'dotted' => 'dotted' ) as $v => $txt ) : ?>
								<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $v, (string) $s[ $pre . '_orn_style' ] ); ?>><?php echo esc_html( $txt ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<?php $orn_num( 'opacity', __( 'Line opacity', 'restaurant-menu-manager' ) ); ?>
					<?php $for( 'number diamond' ); ?>
						<?php $orn_num( 'size', __( 'Diamond size', 'restaurant-menu-manager' ) ); ?>
					</div>
					<div class="cmm-field">
						<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
						<?php self::color_pick( 's[' . $pre . '_ornament_color]', (string) $s[ $pre . '_ornament_color' ], (string) $s['accent_color'], __( 'Colour of the ornament', 'restaurant-menu-manager' ), true ); ?>
					</div>
					<?php $for( 'image' ); ?>
						<?php $orn_num( 'h', __( 'Picture height', 'restaurant-menu-manager' ) ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * An ornament's settings from the form, made safe (ornament_fields()).
	 *
	 * @param array  $in  Sent settings.
	 * @param string $pre cattitle | menutitle.
	 * @return array
	 */
	protected static function ornament_save( $in, $pre ) {
		$out = array();
		foreach ( cmm_dev_values( isset( $in[ $pre . '_orn_align' ] ) ? $in[ $pre . '_orn_align' ] : array() ) as $dev => $one ) {
			$out[ $pre . '_orn_align' ][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
		}
		$out[ $pre . '_orn_on' ]         = isset( $in[ $pre . '_orn_on' ] ) ? ( empty( $in[ $pre . '_orn_on' ] ) ? 0 : 1 ) : ''; // '' (a backup from before): on while a kind is chosen.
		$out[ $pre . '_ornament' ]       = isset( $in[ $pre . '_ornament' ] ) && in_array( $in[ $pre . '_ornament' ], array( 'number', 'diamond', 'line', 'image' ), true ) ? $in[ $pre . '_ornament' ] : '';
		$out[ $pre . '_orn_pos' ]        = isset( $in[ $pre . '_orn_pos' ] ) && 'below' === $in[ $pre . '_orn_pos' ] ? 'below' : '';
		$out[ $pre . '_orn_img' ]        = isset( $in[ $pre . '_orn_img' ] ) ? absint( $in[ $pre . '_orn_img' ] ) : 0;
		$out[ $pre . '_orn_style' ]      = isset( $in[ $pre . '_orn_style' ] ) && in_array( $in[ $pre . '_orn_style' ], array( 'double', 'dashed', 'dotted' ), true ) ? $in[ $pre . '_orn_style' ] : '';
		// Its numbers on each screen (empty: the standard; a tablet / phone: as the larger screen).
		foreach ( cmm_orn_limits() as $k => $lim ) {
			foreach ( cmm_dev_values( isset( $in[ $pre . '_orn_' . $k ] ) ? $in[ $pre . '_orn_' . $k ] : array() ) as $dev => $one ) {
				$out[ $pre . '_orn_' . $k ][ $dev ] = is_numeric( $one ) ? (string) max( $lim[0], min( $lim[1], (int) $one ) ) : '';
			}
		}
		$out[ $pre . '_ornament_text' ]  = isset( $in[ $pre . '_ornament_text' ] ) ? mb_substr( sanitize_text_field( (string) $in[ $pre . '_ornament_text' ] ), 0, 20 ) : 'N°';
		$out[ $pre . '_ornament_color' ] = cmm_sanitize_color( isset( $in[ $pre . '_ornament_color' ] ) ? $in[ $pre . '_ornament_color' ] : '' );
		return $out;
	}

	/**
	 * Style of the menu (Appearance → Menu) from the settings form, made safe: its switch, the box of its head on
	 * each screen, background, border, shadow (as the block of a category).
	 *
	 * @param array $in Sent settings.
	 * @return array
	 */
	protected static function menubox_save( $in ) {
		$out = array( 'menubox_box' => empty( $in['menubox_box'] ) ? 0 : 1 );
		foreach ( array( 'menubox_margin' => array( cmm_box_max(), true ), 'menubox_border' => array( cmm_box_max(), false ), 'menubox_padding' => array( cmm_box_max(), true ), 'menubox_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out['menubox_bg']           = cmm_sanitize_color( isset( $in['menubox_bg'] ) ? $in['menubox_bg'] : '' );
		$out['menubox_border_color'] = cmm_sanitize_color( isset( $in['menubox_border_color'] ) ? $in['menubox_border_color'] : '' );
		$out['menubox_bs']           = isset( $in['menubox_bs'] ) && in_array( $in['menubox_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['menubox_bs'] : '';
		$out['menubox_shadow']       = empty( $in['menubox_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                              = isset( $in[ 'menubox_shadow_' . $k ] ) ? $in[ 'menubox_shadow_' . $k ] : '';
			$out[ 'menubox_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$sc                          = cmm_sanitize_color( isset( $in['menubox_shadow_color'] ) ? $in['menubox_shadow_color'] : '' );
		$out['menubox_shadow_color'] = $sc ? $sc : 'rgba(0,0,0,0.15)';
		return $out;
	}

	/**
	 * The picture, name, description and block of a category from the settings
	 * form, made safe (Appearance → Categories) – or the same settings of a
	 * complex menu shown as a category (prefix “fx”, Appearance → Complex menu).
	 *
	 * @param array  $in Sent settings.
	 * @param string $p  '' | 'fx'.
	 * @return array
	 */
	protected static function catlook_save( $in, $p = '' ) {
		$out  = array();
		$pick = static function ( $key, $ok, $first ) use ( $in ) {
			$v = array();
			foreach ( cmm_dev_values( isset( $in[ $key ] ) ? $in[ $key ] : array() ) as $dev => $one ) {
				$v[ $dev ] = in_array( $one, $ok, true ) ? $one : ( 'd' === $dev ? $first : '' );
			}
			return $v;
		};
		foreach ( array( $p . 'cattitle_show', $p . 'catdesc_show' ) as $k ) {
			$out[ $k ] = $pick( $k, array( '0', '1' ), '1' );
		}
		// Style of a category / of the complex menu: its switch.
		$out[ $p . 'catbox_box' ] = empty( $in[ $p . 'catbox_box' ] ) ? 0 : 1;
		// The picture of a category: shown above the dishes or not, proportions, its box on each screen (empty: as now), the border's colour, a shadow.
		$show = cmm_dev_values( isset( $in[ $p . 'catimg_show' ] ) ? $in[ $p . 'catimg_show' ] : array() );
		foreach ( $show as $dev => $one ) {
			$out[ $p . 'catimg_show' ][ $dev ] = in_array( $one, array( '0', '1' ), true ) ? $one : ( 'd' === $dev ? '1' : '' );
		}
		// On each screen ('' on a tablet / phone: as the larger screen): the proportions (both numbers or none),
		// the space under it, the frame, the space inside it, the corners.
		foreach ( cmm_dev_pairs( isset( $in[ $p . 'catimg_ratio_w' ] ) ? $in[ $p . 'catimg_ratio_w' ] : '', isset( $in[ $p . 'catimg_ratio_h' ] ) ? $in[ $p . 'catimg_ratio_h' ] : '' ) as $dev => $pair ) {
			$out[ $p . 'catimg_ratio_w' ][ $dev ] = (string) $pair[0];
			$out[ $p . 'catimg_ratio_h' ][ $dev ] = (string) $pair[1];
		}
		// Margin, border, padding & radius: the switch ('' = not chosen yet, e.g. a backup from before: on when set), each box on each screen.
		$out[ $p . 'catimg_box' ] = isset( $in[ $p . 'catimg_box' ] ) && '' !== (string) $in[ $p . 'catimg_box' ] ? ( empty( $in[ $p . 'catimg_box' ] ) ? 0 : 1 ) : '';
		foreach ( array( $p . 'catimg_margin' => array( cmm_box_max(), true ), $p . 'catimg_border' => array( cmm_box_max(), false ), $p . 'catimg_padding' => array( cmm_box_max(), true ), $p . 'catimg_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out[ $p . 'catimg_bs' ] = isset( $in[ $p . 'catimg_bs' ] ) && in_array( $in[ $p . 'catimg_bs' ], array( 'dashed', 'dotted', 'double' ), true ) ? $in[ $p . 'catimg_bs' ] : '';
		foreach ( array( $p . 'catimg_align', $p . 'cattitle_align', $p . 'catdesc_align', $p . 'catdesc_text' ) as $k ) {
			$out[ $k ] = $pick( $k, array( 'left', 'center', 'right' ), '' );
		}
		foreach ( array( $p . 'catimg', $p . 'catdesc' ) as $w ) {
			$unit                       = isset( $in[ $w . '_width_unit' ] ) && '%' === $in[ $w . '_width_unit' ] ? '%' : 'px';
			$out[ $w . '_width_unit' ] = $unit;
			foreach ( cmm_dev_values( isset( $in[ $w . '_width' ] ) ? $in[ $w . '_width' ] : array() ) as $dev => $one ) {
				$out[ $w . '_width' ][ $dev ] = is_numeric( $one ) && (int) $one > 0 ? (string) min( '%' === $unit ? 100 : 3000, (int) $one ) : '';
			}
		}
		foreach ( array( $p . 'cattitle_space', $p . 'catdesc_space' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
			}
		}
		$out = array_merge( $out, self::ornament_save( $in, $p . 'cattitle' ) );
		foreach ( cmm_dev_values( isset( $in[ $p . 'catimg_lift' ] ) ? $in[ $p . 'catimg_lift' ] : array() ) as $dev => $one ) {
			$out[ $p . 'catimg_lift' ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 999, (int) $one ) ) : '';
		}
		$out[ $p . 'catbox_inner' ]       = isset( $in[ $p . 'catbox_inner' ] ) && is_numeric( $in[ $p . 'catbox_inner' ] ) && (int) $in[ $p . 'catbox_inner' ] > 0 ? (string) min( 200, (int) $in[ $p . 'catbox_inner' ] ) : '';
		$out[ $p . 'catbox_bs' ]          = isset( $in[ $p . 'catbox_bs' ] ) && in_array( $in[ $p . 'catbox_bs' ], array( 'dashed', 'dotted', 'double' ), true ) ? $in[ $p . 'catbox_bs' ] : '';
		$out[ $p . 'catbox_inner_on' ]    = isset( $in[ $p . 'catbox_inner_on' ] ) ? ( empty( $in[ $p . 'catbox_inner_on' ] ) ? 0 : 1 ) : ''; // '' (a backup from before): on while a distance is set.
		$out[ $p . 'catbox_inner_width' ] = isset( $in[ $p . 'catbox_inner_width' ] ) ? max( 1, min( 10, absint( $in[ $p . 'catbox_inner_width' ] ) ) ) : 1;
		$out[ $p . 'catbox_inner_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catbox_inner_color' ] ) ? $in[ $p . 'catbox_inner_color' ] : '' );
		$out[ $p . 'cattitle_color' ]  = cmm_sanitize_color( isset( $in[ $p . 'cattitle_color' ] ) ? $in[ $p . 'cattitle_color' ] : '' );
		$out[ $p . 'catdesc_color' ]   = cmm_sanitize_color( isset( $in[ $p . 'catdesc_color' ] ) ? $in[ $p . 'catdesc_color' ] : '' );
		$out[ $p . 'catimg_border_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catimg_border_color' ] ) ? $in[ $p . 'catimg_border_color' ] : '' );
		// The block of a category: its box on each screen, background, border colour, shadow.
		foreach ( array( $p . 'catbox_margin' => array( cmm_box_max(), true ), $p . 'catbox_border' => array( cmm_box_max(), false ), $p . 'catbox_padding' => array( cmm_box_max(), true ), $p . 'catbox_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out[ $p . 'catbox_bg' ]           = cmm_sanitize_color( isset( $in[ $p . 'catbox_bg' ] ) ? $in[ $p . 'catbox_bg' ] : '' );
		$out[ $p . 'catbox_border_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catbox_border_color' ] ) ? $in[ $p . 'catbox_border_color' ] : '' );
		$out[ $p . 'catbox_shadow' ]       = empty( $in[ $p . 'catbox_shadow' ] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                            = isset( $in[ $p . 'catbox_shadow_' . $k ] ) ? $in[ $p . 'catbox_shadow_' . $k ] : '';
			$out[ $p . 'catbox_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$bsc                        = cmm_sanitize_color( isset( $in[ $p . 'catbox_shadow_color' ] ) ? $in[ $p . 'catbox_shadow_color' ] : '' );
		$out[ $p . 'catbox_shadow_color' ] = $bsc ? $bsc : 'rgba(0,0,0,0.15)';
		$out[ $p . 'catimg_shadow' ]       = empty( $in[ $p . 'catimg_shadow' ] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                               = isset( $in[ $p . 'catimg_shadow_' . $k ] ) ? $in[ $p . 'catimg_shadow_' . $k ] : '';
			$out[ $p . 'catimg_shadow_' . $k ]    = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$csc                        = cmm_sanitize_color( isset( $in[ $p . 'catimg_shadow_color' ] ) ? $in[ $p . 'catimg_shadow_color' ] : '' );
		$out[ $p . 'catimg_shadow_color' ] = $csc ? $csc : 'rgba(0,0,0,0.15)';
		return $out;
	}

	/**
	 * A width on each screen and its unit (px or %), empty: the whole column.
	 *
	 * @param array  $s Settings.
	 * @param string $p catimg | catdesc.
	 */
	protected static function width_fields( $s, $p, $looks = null ) {
		// One field: the number, its unit (px | %) chosen in it at the right.
		self::device_field( $p . '_width', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . '_width' ] ), array( 'min' => 0, 'max' => 3000, 'chain' => '', 'tip' => __( 'Empty: the whole column. In % of the column or in px; never wider than the column.', 'restaurant-menu-manager' ), 'unit_select' => array( 's[' . $p . '_width_unit]', (string) $s[ $p . '_width_unit' ], array( 'px', '%' ) ) ) + ( $looks ? array( 'looks' => $looks ) : array() ) );
	}

	/**	 * Settings → Appearance → Filters: which filters the website shows, their
	 * icons, and the look of the filter buttons – as the category buttons, as
	 * the design or their own (filt_…, the same kinds as the menu tabs').
	 *
	 * @param array $s Settings.
	 */
	protected static function filters_cards( $s ) {
		$tip_empty = __( 'E.g. no vegan dish in the menu: no “Vegan” button. An allergen no dish contains is left out of the allergy filter.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-filtset">
			<h3><?php esc_html_e( 'What the filters show', 'restaurant-menu-manager' ); ?></h3>
			<label class="cmm-choice"><input type="checkbox" name="s[filter_diets]" value="1" <?php checked( ! empty( $s['filter_diets'] ) ); ?>> <?php esc_html_e( 'Diet buttons', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[filter_allergens]" value="1" <?php checked( ! empty( $s['filter_allergens'] ) ); ?>> <?php esc_html_e( 'Allergy filter', 'restaurant-menu-manager' ); ?></label>
			<div class="cmm-filtset__more">
				<label class="cmm-choice cmm-label-row"><input type="checkbox" name="s[filter_hide_empty]" value="1" <?php checked( ! empty( $s['filter_hide_empty'] ) ); ?>> <?php esc_html_e( 'Hide buttons nothing in the menu matches', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_empty ); ?>" data-tip="<?php echo esc_attr( $tip_empty ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
				<label class="cmm-choice"><input type="checkbox" name="s[filter_clear]" value="1" <?php checked( ! empty( $s['filter_clear'] ) ); ?>> <?php esc_html_e( 'A “Clear filters” button while a filter is on', 'restaurant-menu-manager' ); ?></label>
			</div>
			<p class="cmm-field cmm-filtset__view"><label for="cmm-allergen-view"><?php esc_html_e( 'Allergy filter', 'restaurant-menu-manager' ); ?></label>
				<select id="cmm-allergen-view" name="s[allergen_view]">
					<option value="list" <?php selected( 'list', $s['allergen_view'] ); ?>><?php esc_html_e( 'A button that opens a list to tick', 'restaurant-menu-manager' ); ?></option>
					<option value="chips" <?php selected( 'chips', $s['allergen_view'] ); ?>><?php esc_html_e( 'A button for each allergen', 'restaurant-menu-manager' ); ?></option>
				</select>
			</p>
		</div>

		<?php self::icons_card( $s ); ?>

		<?php // Their look: always their own (the same kinds of settings as the menu tabs). ?>
		<?php self::tabs_cards( $s, 'filt' ); ?>
		<?php
	}
	/**
	 * Settings → Appearance → Filters → Icons: how the diets and
	 * allergens show their icons (filter buttons, dish cards), their size and
	 * colour, and for each one the built-in icon, an own picture or none.
	 *
	 * @param array $s Settings.
	 */
	protected static function icons_card( $s ) {
		$show_opts = array(
			'both' => __( 'Icon and text', 'restaurant-menu-manager' ),
			'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ),
			'text' => __( 'Text only', 'restaurant-menu-manager' ),
		);
		$tip = __( 'The built-in icons take the colour of the button or text. An own picture: a small square picture (PNG or SVG with a transparent background looks best).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-icons">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Icons', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-icon-show"><?php esc_html_e( 'On the filter buttons', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-icon-show" name="s[icon_show]">
						<?php foreach ( $show_opts as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_show'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php self::device_field( 'icon_size', __( 'Size of the icons', 'restaurant-menu-manager' ), cmm_dev_values( $s['icon_size'] ), array( 'min' => 10, 'max' => 48, 'unit' => 'px', 'chain' => '18' ) ); ?>
				<div class="cmm-field"><label><?php esc_html_e( 'Colour of the icons', 'restaurant-menu-manager' ); ?></label>
					<?php self::color_pick( 's[icon_color]', (string) $s['icon_color'], '#222222', __( 'Colour of the icons', 'restaurant-menu-manager' ), true ); ?>
				</div>
			</div>
			<?php
			$groups = array(
				__( 'Diets', 'restaurant-menu-manager' )     => cmm_diets(),
				__( 'Allergens', 'restaurant-menu-manager' ) => cmm_allergens(),
			);
			foreach ( $groups as $title => $items ) :
				?>
				<h4 class="cmm-icons__head"><?php echo esc_html( $title ); ?></h4>
				<div class="cmm-icons__list">
					<?php foreach ( $items as $key => $label ) : ?>
						<?php
						$mode = isset( $s['icon_mode'][ $key ] ) ? (string) $s['icon_mode'][ $key ] : '';
						$img  = isset( $s['icon_img'][ $key ] ) ? absint( $s['icon_img'][ $key ] ) : 0;
						$url  = $img ? (string) wp_get_attachment_image_url( $img, 'thumbnail' ) : '';
						$id   = 'cmm-icon-' . $key;
						?>
						<div class="cmm-iconrow">
							<span class="cmm-iconrow__ico" aria-hidden="true"><?php echo cmm_filter_icon( $key, array( 'icon_mode' => array(), 'icon_img' => array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built-in SVG. ?></span>
							<label class="cmm-iconrow__name" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
							<select id="<?php echo esc_attr( $id ); ?>" class="cmm-icon-mode" name="s[icon_mode][<?php echo esc_attr( $key ); ?>]">
								<option value="" <?php selected( '', $mode ); ?>><?php esc_html_e( 'Built-in icon', 'restaurant-menu-manager' ); ?></option>
								<option value="own" <?php selected( 'own', $mode ); ?>><?php esc_html_e( 'Own picture', 'restaurant-menu-manager' ); ?></option>
								<option value="none" <?php selected( 'none', $mode ); ?>><?php esc_html_e( 'No icon', 'restaurant-menu-manager' ); ?></option>
							</select>
							<span class="cmm-iconrow__pic"<?php echo 'own' === $mode ? '' : ' hidden'; ?>><?php self::image_tile( 's[icon_img][' . $key . ']', $img, $url, __( 'Remove picture', 'restaurant-menu-manager' ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance in tabs: the basics (colours, fonts, buttons), then in the order the customers meet them:
	 * choosing a menu, the search, the categories, the filters, the dish cards …
	 *
	 * @param array $s Settings.
	 */
	protected static function design_section( $s ) {
		$tabs = array(
			// The base of the whole look first, then in the order the customers meet them.
			'base'   => __( 'Basics', 'restaurant-menu-manager' ),
			'menus'  => __( 'Choosing a menu', 'restaurant-menu-manager' ),
			'menu'   => __( 'Menu', 'restaurant-menu-manager' ),
			'search'  => __( 'Search', 'restaurant-menu-manager' ),
			'catnav'  => __( 'Choosing a category', 'restaurant-menu-manager' ),
			'cats'    => __( 'Categories', 'restaurant-menu-manager' ),
			'filters' => __( 'Filters', 'restaurant-menu-manager' ),
			'dishes'  => __( 'Dish cards', 'restaurant-menu-manager' ),
			'window' => __( 'Dish window', 'restaurant-menu-manager' ),
			'fixed'  => __( 'Complex menu', 'restaurant-menu-manager' ),
			'cart'   => __( 'Cart', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-tabsrow">
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Appearance', 'restaurant-menu-manager' ); ?>" data-remember="design">
				<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-sub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"<?php echo 'window' === $key ? ' data-shown-by="s[dish_click]"' : ''; ?><?php disabled( 'window' === $key && 'modal' !== $s['dish_click'] ); ?>><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
			</div>
			<?php // At the end of the row of tabs: the preview on or off (admin-preview.js). ?>
			<button type="button" class="cmm-btn cmm-btn--primary cmm-pv-toggle" data-pv-toggle aria-controls="cmm-pv" aria-expanded="false" data-show="<?php esc_attr_e( 'Show the preview', 'restaurant-menu-manager' ); ?>" data-hide="<?php esc_attr_e( 'Hide the preview', 'restaurant-menu-manager' ); ?>" hidden><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="cmm-pv-toggle__text"><?php esc_html_e( 'Show the preview', 'restaurant-menu-manager' ); ?></span></button>
		</div>

		<?php // The base of the whole look: colours and shape, fonts, the buttons. ?>
		<div class="cmm-subpanel" id="cmm-subpanel-base" role="tabpanel" aria-labelledby="cmm-sub-base" data-sub="base">
			<?php
			$base = array(
				'colors'  => __( 'Colours and shape', 'restaurant-menu-manager' ),
				'fonts'   => __( 'Fonts', 'restaurant-menu-manager' ),
				'buttons' => __( 'Buttons', 'restaurant-menu-manager' ),
			);
			?>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Basics', 'restaurant-menu-manager' ); ?>" data-remember="base">
				<?php $first = true; foreach ( $base as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-btab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-colors" role="tabpanel" aria-labelledby="cmm-btab-colors">
				<?php self::colors_card( $s ); ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-fonts" role="tabpanel" aria-labelledby="cmm-btab-fonts" hidden>
				<?php self::typography_card( $s ); ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-buttons" role="tabpanel" aria-labelledby="cmm-btab-buttons" hidden>
				<?php foreach ( array_keys( cmm_button_kinds() ) as $p ) { self::button_card( $s, $p ); } ?>
			</div>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-menus" role="tabpanel" aria-labelledby="cmm-sub-menus" data-sub="menus" hidden>
			<?php self::menunav_behaviour_card( $s ); ?>
			<div class="cmm-card">
				<?php $tip = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → Shortcodes).', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Look of choosing a menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<?php // Two tiles, as Card view in Dish cards: the tabs (a row of pills) or the pictures (a picture, its name under it). ?>
				<fieldset class="cmm-field cmm-tilepick cmm-menusview">
					<legend class="screen-reader-text"><?php esc_html_e( 'Look of choosing a menu', 'restaurant-menu-manager' ); ?></legend>
					<div class="cmm-tilepick__list">
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-menus-nav" name="s[menus_nav]" value="tabs" <?php checked( 'images' !== $s['menus_nav'] ); ?>>
							<span class="cmm-tabdemo cmm-tabdemo--pill" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
							<span class="cmm-tilepick__label"><?php esc_html_e( 'Tabs', 'restaurant-menu-manager' ); ?></span>
						</label>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-menus-nav" name="s[menus_nav]" value="images" <?php checked( 'images', $s['menus_nav'] ); ?>>
							<span class="cmm-navdemo" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php esc_html_e( 'Images', 'restaurant-menu-manager' ); ?></span>
						</label>
					</div>
				</fieldset>
			</div>
			<?php self::tabs_cards( $s ); ?>
			<?php self::picture_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-menu" role="tabpanel" aria-labelledby="cmm-sub-menu" data-sub="menu" hidden>
			<?php self::menuhead_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-search" role="tabpanel" aria-labelledby="cmm-sub-search" data-sub="search" hidden>
			<?php self::search_card( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-catnav" role="tabpanel" aria-labelledby="cmm-sub-catnav" data-sub="catnav" hidden>
			<?php self::catnav_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-cats" role="tabpanel" aria-labelledby="cmm-sub-cats" data-sub="cats" hidden>
			<?php self::cats_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-filters" role="tabpanel" aria-labelledby="cmm-sub-filters" data-sub="filters" hidden>
			<?php self::filters_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-dishes" role="tabpanel" aria-labelledby="cmm-sub-dishes" data-sub="dishes" hidden>
			<?php self::dish_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-window" role="tabpanel" aria-labelledby="cmm-sub-window" data-sub="window" hidden>
			<?php self::dm_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-fixed" role="tabpanel" aria-labelledby="cmm-sub-fixed" data-sub="fixed" hidden>
			<?php self::fx_cards( $s ); ?>
		</div>

		<?php // The cart (before 2026-12-13 under Ordering on the website, which keeps the order form). ?>
		<div class="cmm-subpanel" id="cmm-subpanel-cart" role="tabpanel" aria-labelledby="cmm-sub-cart" data-sub="cart" hidden>
			<?php self::cart_design(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Search.
	 *
	 * @param array $s Settings.
	 */
	protected static function search_card( $s ) {
		$more = empty( $s['search_show'] ) ? ' hidden' : '';
		?>
			<div class="cmm-card cmm-searchset">
				<h3><?php esc_html_e( 'Search', 'restaurant-menu-manager' ); ?></h3>
				<label class="cmm-choice"><input type="checkbox" id="cmm-search-show" name="s[search_show]" value="1" <?php checked( ! empty( $s['search_show'] ) ); ?>> <?php esc_html_e( 'Show the search field', 'restaurant-menu-manager' ); ?></label>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The name is always searched. The description has many words, so it often finds dishes nobody meant – better left off.', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'Look for the words in', 'restaurant-menu-manager' ); ?></legend>
					<?php foreach ( cmm_search_fields() as $k => $label ) : ?>
						<label class="cmm-choice"><input type="checkbox" name="s[search_in][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( 'name' === $k || in_array( $k, (array) $s['search_in'], true ) ); ?><?php disabled( 'name', $k ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-search-scope"><?php esc_html_e( 'Where to search', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-search-scope" name="s[search_scope]">
						<option value="all" <?php selected( 'all', $s['search_scope'] ); ?>><?php esc_html_e( 'In all menus (the chosen menu is set aside while searching)', 'restaurant-menu-manager' ); ?></option>
						<option value="menu" <?php selected( 'menu', $s['search_scope'] ); ?>><?php esc_html_e( 'Only in the chosen menu or category', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				</div>
				<label class="cmm-choice"><input type="checkbox" name="s[search_count]" value="1" <?php checked( ! empty( $s['search_count'] ) ); ?>> <?php esc_html_e( 'Show how many dishes were found', 'restaurant-menu-manager' ); ?></label>
				<label class="cmm-choice"><input type="checkbox" name="s[search_clear]" value="1" <?php checked( ! empty( $s['search_clear'] ) ); ?>> <?php esc_html_e( 'Button “×” to empty the field', 'restaurant-menu-manager' ); ?></label>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The text in the field and “Dishes found:” can be changed in Settings → Texts.', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-sizegrid--search">
					<?php // No label of its own: the card title says what it is (screen readers: its aria-label). ?>
					<p class="cmm-field">
						<select id="cmm-search-place" name="s[search_place]" aria-label="<?php esc_attr_e( 'Place of the field', 'restaurant-menu-manager' ); ?>">
							<option value="top" <?php selected( 'top', $s['search_place'] ); ?>><?php esc_html_e( 'Above the choice of menu and categories', 'restaurant-menu-manager' ); ?></option>
							<option value="below" <?php selected( 'below', $s['search_place'] ); ?>><?php esc_html_e( 'Under the choice of menu and categories', 'restaurant-menu-manager' ); ?></option>
							<option value="filters" <?php selected( 'filters', $s['search_place'] ); ?>><?php esc_html_e( 'In one row with the filters', 'restaurant-menu-manager' ); ?></option>
							<option value="dishes" <?php selected( 'dishes', $s['search_place'] ); ?>><?php esc_html_e( 'Over the dishes (under the filters)', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more cmm-searchcontent"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php
				$tip  = __( 'How the search looks inside: its text, and the search button by the field – each in its tab.', 'restaurant-menu-manager' );
				$tabs = array(
					'typo' => __( 'Text', 'restaurant-menu-manager' ),
					'btn'  => __( 'Search button', 'restaurant-menu-manager' ),
				);
				?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the search', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the search', 'restaurant-menu-manager' ); ?>" data-remember="cmm-src">
					<?php $first = true; ?>
					<?php foreach ( $tabs as $key => $label ) : ?>
						<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-src-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-src-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</div>
				<div role="tabpanel" id="cmm-src-typo" aria-labelledby="cmm-src-typo-tab">
					<div class="cmm-card cmm-searchset">
					<?php
					$tip = __( 'Font-family: the main font or the headings font (Basics → Fonts). Empty: as now (the text of the page).', 'restaurant-menu-manager' ) . ' ' .
						__( 'Font-size on each screen: empty on the computer, as now (the text of the page); on a tablet or phone, as on the larger screen. Under 16 px on a phone, an iPhone zooms in when the field is touched.', 'restaurant-menu-manager' ) . ' ' .
						__( 'focus: while the field is clicked and typed in. Empty: as now (the colour shown); focus empty: as normal. Without its own focus border-color the field gets an outline of the main colour.', 'restaurant-menu-manager' );
					$now = array( 'color' => (string) $s['text_color'] );
					?>
					<h3 class="cmm-label-row"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'focus' ), 'search' ); ?></span></h3>
					<?php // As the other texts: Font-family first, its size and weight (each screen), Color last (normal / focus); the field's background: Style of the search. ?>
					<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">
						<div class="cmm-field">
							<div class="cmm-resp__head"><label for="cmm-search-font">Font-family</label></div>
							<select id="cmm-search-font" name="s[search_font]">
								<option value="" <?php selected( '', (string) $s['search_font'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
								<option value="main" <?php selected( 'main', (string) $s['search_font'] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
								<option value="heading" <?php selected( 'heading', (string) $s['search_font'] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
							</select>
						</div>
						<?php self::device_field( 'search_font_size', 'Font-size', cmm_dev_values( $s['search_font_size'] ), array( 'min' => 10, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
						<?php self::device_field( 'search_font_weight', 'Font-weight', cmm_dev_values( $s['search_font_weight'] ), array( 'choices' => array( '' => 'Default', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
							<?php $shown = 'normal' === $st || '' === (string) $s['search_color'] ? $now['color'] : (string) $s['search_color']; // Empty: now's colour; focus: normal's. ?>
							<div class="cmm-field cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[search_color' . $sfx . ']', (string) $s[ 'search_color' . $sfx ], $shown, 'Color', true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				</div>
				<div role="tabpanel" id="cmm-src-btn" aria-labelledby="cmm-src-btn-tab" hidden>
					<div class="cmm-card cmm-searchset">
					<?php $tip = __( 'The dishes are found while typing; the button also searches and hides the keyboard on a phone (with an empty field it puts the cursor there). Its text: Settings → Texts (“Search”). Its colours and font: Basics → Buttons (the main button), as “Add” in the dish cards; its size and corners: the field’s.', 'restaurant-menu-manager' ); ?>
					<?php $btn_on = cmm_search_btn_devs( $s ); // Each screen its own switch by the title (the icons choose the screen), as the shadow's. ?>
					<h3 class="cmm-label-row">
						<?php foreach ( self::devices() as $dev => $meta ) : ?>
							<label class="cmm-boxswitch cmm-dev-input cmm-searchbtn-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[search_button][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-search-btn" name="s[search_button][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Search button', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $btn_on[ $dev ] ); ?>> <?php esc_html_e( 'Search button', 'restaurant-menu-manager' ); ?></label>
						<?php endforeach; ?>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::device_switch(); ?></span></h3>
					<div class="cmm-searchbtn__more cmm-boxset__more"<?php echo $btn_on['d'] ? '' : ' hidden'; ?>>
						<div class="cmm-sizegrid cmm-sizegrid--4 cmm-sizegrid--search">
							<p class="cmm-field"><label for="cmm-search-btn-view"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?></label>
								<select id="cmm-search-btn-view" name="s[search_btn_view]">
									<option value="icon" <?php selected( 'icon', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></option>
									<option value="text" <?php selected( 'text', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></option>
									<option value="both" <?php selected( 'both', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon and text', 'restaurant-menu-manager' ); ?></option>
								</select>
							</p>
							<p class="cmm-field"><label for="cmm-search-btn-place"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
								<select id="cmm-search-btn-place" name="s[search_btn_place]">
									<option value="inside" <?php selected( 'inside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'In the field, on the right', 'restaurant-menu-manager' ); ?></option>
									<option value="outside" <?php selected( 'outside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'Next to the field', 'restaurant-menu-manager' ); ?></option>
								</select>
							</p>
						</div>
					</div>
				</div>
				</div>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. The search button takes the corners of the field.', 'restaurant-menu-manager' ); ?>
				<?php $box_on = cmm_search_box_on( $s ); // As the other styles: the switch by the title; off, the field and its shadow as now (the ones set are kept). ?>
				<?php $bd_off = cmm_box_has( $s['search_border'], cmm_search_look()['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook(). ?>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[search_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the search', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'focus' ), 'search' ); ?></span></h3>
				<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
					<?php self::frame_field( $s, 'search' ); ?>
					<div class="cmm-boxset__border">
						<?php // The field's background, normal / focus (empty: white, as now; focus empty: as normal). ?>
						<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
							<?php $shown = 'normal' === $st || '' === (string) $s['search_bg'] ? '#ffffff' : (string) $s['search_bg']; ?>
							<div class="cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
									<?php self::color_pick( 's[search_bg' . $sfx . ']', (string) $s[ 'search_bg' . $sfx ], $shown, 'Background-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
						<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-search-border-style">Border-style</label>
							<select id="cmm-search-border-style" name="s[search_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['search_border_style'] ? 'solid' : $s['search_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<?php // The border's colour, normal / focus (empty: as now; focus empty: the main colour, so it shows it is in use). ?>
						<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
							<div class="cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[search_bcolor' . $sfx . ']', (string) $s[ 'search_bcolor' . $sfx ], 'normal' === $st ? cmm_line_color( $s ) : ( '' !== (string) $s['search_bcolor'] ? (string) $s['search_bcolor'] : (string) $s['accent_color'] ), 'Border-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="cmm-mi-shadow">
						<?php $tip = __( 'The shadow of the field (and of the search button, when it is shown). focus: its own switch; on, a shadow while typing (empty numbers: as normal); off, none.', 'restaurant-menu-manager' ); ?>
						<?php self::shadow_fields( $s, 'search', array( 'focus' ), 'search', array( 'tip' => $tip, 'switch' => array( array( 'normal', 'focus' ), 'search' ) ) ); ?>
					</div>
				</div>
			</div>
		<?php
	}

	public static function page_settings() {
		$s        = cmm_settings();
		$defaults = cmm_default_settings();
		$users    = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Settings', 'restaurant-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<div class="cmm-settings">
				<?php // The sections, and under them “Save settings” (for the form on the right: form="…"), staying on the screen. ?>
				<div class="cmm-settings__side">
				<nav class="cmm-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'restaurant-menu-manager' ); ?>">
					<?php foreach ( self::settings_tabs() as $key => $tab ) : ?>
						<a class="cmm-settings__link" href="#cmm-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><span class="dashicons <?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[0] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="cmm-savebar"><button type="submit" form="cmm-settings-form" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Save settings', 'restaurant-menu-manager' ); ?></button></div>
				</div>

				<div class="cmm-settings__body">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form" id="cmm-settings-form" data-cmm-unsaved>
						<?php wp_nonce_field( 'cmm_save_settings' ); ?>
						<input type="hidden" name="action" value="cmm_save_settings">
						<input type="hidden" name="tab" value="general">

						<?php self::panel_open( 'general' ); ?>
							<?php
							// In tabs like Appearance (admin-cart.js: subtabs(); the chosen one is remembered).
							$gtabs = array(
								'features_dish' => __( 'Dish fields', 'restaurant-menu-manager' ),
								'features_menu' => __( 'Menu fields', 'restaurant-menu-manager' ),
								'language'      => __( 'Language', 'restaurant-menu-manager' ),
							);
							?>
							<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'General', 'restaurant-menu-manager' ); ?>" data-remember="general">
								<?php $first = true; foreach ( $gtabs as $key => $label ) : ?>
									<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-gsub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-gsubpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
									<?php $first = false; endforeach; ?>
							</div>

							<?php foreach ( array( 'dish', 'menu' ) as $fgroup ) : ?>
								<div class="cmm-subpanel" id="cmm-gsubpanel-features_<?php echo esc_attr( $fgroup ); ?>" role="tabpanel" aria-labelledby="cmm-gsub-features_<?php echo esc_attr( $fgroup ); ?>" data-sub="features_<?php echo esc_attr( $fgroup ); ?>"<?php echo 'dish' === $fgroup ? '' : ' hidden'; ?>>
									<?php self::features_card( $s, $fgroup ); ?>
								</div>
							<?php endforeach; ?>

							<div class="cmm-subpanel" id="cmm-gsubpanel-language" role="tabpanel" aria-labelledby="cmm-gsub-language" data-sub="language" hidden>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Language', 'restaurant-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<?php
									$langs = array(
										'lang_admin' => __( 'Language in the admin', 'restaurant-menu-manager' ),
										'lang_site'  => __( 'Language on the website', 'restaurant-menu-manager' ),
									);
									foreach ( $langs as $k => $label ) :
										?>
										<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
											<select id="cmm-<?php echo esc_attr( $k ); ?>" name="s[<?php echo esc_attr( $k ); ?>]">
												<option value="" <?php selected( '', $s[ $k ] ); ?>><?php esc_html_e( 'As in the system', 'restaurant-menu-manager' ); ?></option>
												<?php foreach ( CMM_I18n::languages() as $locale => $name ) : ?>
													<option value="<?php echo esc_attr( $locale ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>" <?php selected( $locale, $s[ $k ] ); ?>><?php echo esc_html( $name ); ?></option>
												<?php endforeach; ?>
											</select>
										</p>
									<?php endforeach; ?>
								</div>
							</div>
							</div>
						</section>

						<?php self::panel_open( 'design' ); ?>
							<?php self::design_section( $s ); ?>
							<?php self::preview_aside(); ?>
						</section>

						<?php self::panel_open( 'prices' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Currency', 'restaurant-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-currency"><?php esc_html_e( 'Currency', 'restaurant-menu-manager' ); ?></label><input type="text" id="cmm-currency" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-currency-position"><?php esc_html_e( 'Display', 'restaurant-menu-manager' ); ?></label>
										<select id="cmm-currency-position" name="s[currency_position]">
											<option value="after" <?php selected( 'after', $s['currency_position'] ); ?>>249 kr</option>
											<option value="before" <?php selected( 'before', $s['currency_position'] ); ?>>kr 249</option>
											<option value="dash" <?php selected( 'dash', $s['currency_position'] ); ?>>249,-</option>
										</select>
									</p>
									<p class="cmm-field"><label for="cmm-decimals"><?php esc_html_e( 'Decimals', 'restaurant-menu-manager' ); ?></label>
										<select id="cmm-decimals" name="s[decimals]"><option value="0" <?php selected( 0, (int) $s['decimals'] ); ?>>0</option><option value="2" <?php selected( 2, (int) $s['decimals'] ); ?>>2</option></select>
									</p>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'ordering' ); ?>
							<?php self::order_setup_section(); ?>
						</section>

						<?php self::panel_open( 'texts' ); ?>
							<?php self::texts_section(); ?>
						</section>

						<?php self::panel_open( 'access' ); ?>
							<div class="cmm-card">
								<p><?php esc_html_e( 'Menu access only for an employee: Users → Add New, role “Menu manager”.', 'restaurant-menu-manager' ); ?></p>
								<?php if ( $users ) : ?>
									<p><strong><?php esc_html_e( 'Menu managers now:', 'restaurant-menu-manager' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
								<?php endif; ?>
								<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user', 'restaurant-menu-manager' ); ?></a></p>
							</div>
						</section>

					</form>

					<?php // Only to read and copy: outside the settings form, no “Save settings”. ?>
					<?php self::panel_open( 'shortcodes' ); ?>
						<?php self::shortcode_help(); ?>
					</section>

					<?php self::panel_open( 'import' ); ?>
						<?php self::backup_section(); ?>
					</section>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance: the preview, under the tabs on the right of the
	 * settings, with the settings of the form as they are (admin-preview.js,
	 * CMM_Preview). The box in it stays on the screen while the settings scroll.
	 */
	protected static function preview_aside() {
		?>
		<aside class="cmm-pv" id="cmm-pv" data-url="<?php echo esc_url( CMM_Preview::url() ); ?>" data-title="<?php esc_attr_e( 'Preview of the menu', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Preview', 'restaurant-menu-manager' ); ?>" hidden>
			<div class="cmm-pv__box">
				<div class="cmm-pv__bar">
					<strong class="cmm-pv__title"><?php esc_html_e( 'Preview', 'restaurant-menu-manager' ); ?></strong>
					<?php // Only the part the open tab sets, or the whole page (scrolling, buttons staying at the top …); remembered (admin-preview.js). ?>
					<span class="cmm-pv__mode" role="group" aria-label="<?php esc_attr_e( 'What the preview shows', 'restaurant-menu-manager' ); ?>">
						<button type="button" data-pv-mode="part" aria-pressed="true"><?php esc_html_e( 'Part', 'restaurant-menu-manager' ); ?></button>
						<button type="button" data-pv-mode="whole" aria-pressed="false"><?php esc_html_e( 'Whole page', 'restaurant-menu-manager' ); ?></button>
					</span>
					<?php self::device_switch(); ?>
				</div>
				<div class="cmm-pv__screen"><div class="cmm-pv__stage"></div><span class="cmm-pv__busy spinner is-active" aria-hidden="true"></span></div>
			</div>
		</aside>
		<?php
	}

	/**
	 * The settings of the pictures (the menus', or the categories' own read as
	 * them): every menus_… of cmm_picture_keys(), from the form.
	 *
	 * @param array $in Sent settings (menus_…).
	 * @return array
	 */
	protected static function sanitize_pictures( $in, $own = false ) {
		$in  = cmm_tile_migrate( $in ); // The darkened, white-pill and coloured-box layouts from before (a backup).
		$out = array();
		$all_img              = absint( isset( $in['menus_all_img'] ) ? $in['menus_all_img'] : 0 );
		$out['menus_all_img'] = $all_img && wp_attachment_is_image( $all_img ) ? $all_img : 0;
		$tile                 = isset( $in['menus_tile'] ) ? (string) $in['menus_tile'] : '';
		$tile                 = 'band' === $tile ? 'above' : $tile;
		$out['menus_tile']    = isset( cmm_menu_tile_layouts()[ $tile ] ) ? $tile : 'below';
		$out['menus_tile_count'] = empty( $in['menus_tile_count'] ) ? 0 : 1;
		$out['menus_zoom']       = isset( $in['menus_zoom'] ) && empty( $in['menus_zoom'] ) ? 0 : 1; // The form sends 0 when off; a backup from before: on, as then.
		$out['menus_box']        = empty( $in['menus_box'] ) ? 0 : 1;
		// The photo's own corners, px, on each screen ('' = the frame's, less the inner space).
		foreach ( cmm_dev_values( isset( $in['menus_img_radius'] ) ? $in['menus_img_radius'] : '' ) as $dev => $one ) {
			$out['menus_img_radius'][ $dev ] = '' !== trim( (string) $one ) && is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
		}
		// Aspect-ratio: the two numbers on each screen (the form sends no menus_ratio); a screen with both: own,
		// else the larger screen's / the layout's. From before (a backup): a ratio of the list or one own pair.
		$ratio = isset( $in['menus_ratio'] ) ? (string) $in['menus_ratio'] : '';
		if ( '' === $ratio || 'custom' === $ratio ) {
			$pairs = cmm_tile_ratio_pairs(
				array(
					'menus_ratio'   => 'custom',
					'menus_ratio_w' => isset( $in['menus_ratio_w'] ) ? $in['menus_ratio_w'] : '',
					'menus_ratio_h' => isset( $in['menus_ratio_h'] ) ? $in['menus_ratio_h'] : '',
				)
			);
		} else {
			$pairs = cmm_tile_ratio_pairs( array( 'menus_ratio' => isset( cmm_menu_tile_ratios()[ $ratio ] ) ? $ratio : 'auto' ) );
		}
		$out['menus_ratio'] = 'auto';
		foreach ( $pairs as $dev => $pair ) {
			$out['menus_ratio_w'][ $dev ] = $pair[0];
			$out['menus_ratio_h'][ $dev ] = $pair[1];
			if ( '' !== $pair[0] ) {
				$out['menus_ratio'] = 'custom';
			}
		}
		// Spaces, frame and corners: four numbers on each screen, each with its unit
		// (px or %, % at most 50; the frame px only); set together, the four are the first.
		$boxes = array(
			'menus_radius'  => array( cmm_radius_max(), true ),
			'menus_border'  => array( cmm_box_max(), false ),
			'menus_margin'  => array( cmm_box_max(), true ),
			'menus_padding' => array( cmm_box_max(), true ),
		);
		foreach ( $boxes as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			// Computer: an empty number is 0 (deleted; the menu pictures: the preset's). Tablet and phone: empty = as the larger screen.
			foreach ( $box['d'] as $i => $v ) {
				$box['d'][ $i ] = '' === $v && ! $own ? 0 : $v;
			}
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		// Shadow of the menu pictures.
		$out['menus_shadow']      = empty( $in['menus_shadow'] ) ? 0 : 1;
		$out['menus_shadow_when'] = 'always'; // On: always there (the choice “only under the mouse” is gone).
		foreach ( array( 'menus_shadow_x' => array( -50, 50, 0 ), 'menus_shadow_y' => array( -50, 50, 8 ), 'menus_shadow_blur' => array( 0, 100, 20 ), 'menus_shadow_spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$out[ $k ] = isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( $lim[0], min( $lim[1], (int) $in[ $k ] ) ) : $lim[2];
		}
		$sc                          = cmm_sanitize_color( isset( $in['menus_shadow_color'] ) ? $in['menus_shadow_color'] : '' );
		$out['menus_shadow_color']   = $sc ? $sc : 'rgba(0,0,0,0.1)';
		$out['menus_shadow_opacity'] = 100; // The opacity is in the colour (cmm_shadow_color()).
		$out['menus_border_style'] = isset( $in['menus_border_style'] ) && in_array( $in['menus_border_style'], array( 'solid', 'dashed', 'dotted', 'double' ), true ) ? $in['menus_border_style'] : 'solid';
		// hover and active (Settings → Appearance; empty: see the tooltips).
		$styles = array( 'solid', 'dashed', 'dotted', 'double' );
		$num    = static function ( $v, $min, $max, $float = false ) {
			$v = trim( (string) $v );
			if ( '' === $v || ! is_numeric( $v ) ) {
				return '';
			}
			return $float ? max( $min, min( $max, round( (float) $v, 2 ) ) ) : max( $min, min( $max, (int) $v ) );
		};
		foreach ( array( 'hover', 'active' ) as $st ) {
			// The frame over the picture, the corners (links and units as normal's).
			$fw = cmm_box_value( isset( $in[ 'menus_border_' . $st ] ) && is_array( $in[ 'menus_border_' . $st ] ) ? $in[ 'menus_border_' . $st ] : array(), cmm_box_max() );
			$rd = cmm_box_clamp( cmm_box_value( isset( $in[ 'menus_radius_' . $st ] ) && is_array( $in[ 'menus_radius_' . $st ] ) ? $in[ 'menus_radius_' . $st ] : array(), cmm_radius_max() ), $out['menus_radius_unit'], 50 );
			foreach ( array( 'fw' => 'menus_border_link', 'rd' => 'menus_radius_link' ) as $var => $link ) {
				if ( ! empty( $out[ $link ] ) ) {
					foreach ( $$var as $dev => $parts ) {
						${$var}[ $dev ] = array_fill( 0, 4, $parts[0] );
					}
				}
			}
			$out[ 'menus_border_' . $st ]       = $fw;
			$out[ 'menus_radius_' . $st ]       = $rd;
			$out[ 'menus_border_style_' . $st ] = isset( $in[ 'menus_border_style_' . $st ] ) && in_array( $in[ 'menus_border_style_' . $st ], $styles, true ) ? $in[ 'menus_border_style_' . $st ] : '';
			$out[ 'menus_border_color_' . $st ] = cmm_sanitize_color( isset( $in[ 'menus_border_color_' . $st ] ) ? $in[ 'menus_border_color_' . $st ] : '' );
			// The shadow: as normal, its own, none.
			$out[ 'menus_shadow_mode_' . $st ] = isset( $in[ 'menus_shadow_mode_' . $st ] ) && in_array( $in[ 'menus_shadow_mode_' . $st ], array( 'own', 'none' ), true ) ? $in[ 'menus_shadow_mode_' . $st ] : '';
			foreach ( array( 'x' => array( -50, 50 ), 'y' => array( -50, 50 ), 'blur' => array( 0, 100 ), 'spread' => array( -30, 30 ) ) as $k => $lim ) {
				$out[ 'menus_shadow_' . $k . '_' . $st ] = $num( isset( $in[ 'menus_shadow_' . $k . '_' . $st ] ) ? $in[ 'menus_shadow_' . $k . '_' . $st ] : '', $lim[0], $lim[1] );
			}
			$out[ 'menus_shadow_color_' . $st ] = cmm_sanitize_color( isset( $in[ 'menus_shadow_color_' . $st ] ) ? $in[ 'menus_shadow_color_' . $st ] : '' );
		}
		// The name's colour (Label) and the darkening (Layout) – each state.
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			$out[ 'menus_name_color' . $sfx ] = cmm_sanitize_color( isset( $in[ 'menus_name_color' . $sfx ] ) ? $in[ 'menus_name_color' . $sfx ] : '' );
			$out[ 'menus_overlay' . $sfx ]    = cmm_overlay_color( isset( $in[ 'menus_overlay' . $sfx ] ) ? $in[ 'menus_overlay' . $sfx ] : '' ); // A colour (a number from before: black, so dark in %).
		}
		$bc                       = cmm_sanitize_color( isset( $in['menus_border_color'] ) ? $in['menus_border_color'] : '' );
		$out['menus_border_color'] = $bc ? $bc : ( $own ? '' : '#e5e5e5' ); // The menu pictures: empty, the standard (#e5e5e5).
		// The label: the name's font, on each screen its size, weight, transform, spacing and line height and the
		// number's size ('' = as the layout), the box behind the name in each state, the number's colour.
		$out['menus_name_font'] = isset( $in['menus_name_font'] ) && in_array( $in['menus_name_font'], array( 'main', 'heading' ), true ) ? $in['menus_name_font'] : '';
		foreach ( cmm_tile_label_props() as $k => $p ) {
			foreach ( cmm_dev_values( isset( $in[ 'menus_' . $k ] ) ? $in[ 'menus_' . $k ] : array() ) as $dev => $one ) {
				$out[ 'menus_' . $k ][ $dev ] = is_array( $p[1] ) ? ( in_array( $one, $p[1], true ) ? $one : '' ) : (string) $num( $one, $p[1], $p[2], $p[4] );
			}
		}
		$out['menus_cap_valign']    = isset( $in['menus_cap_valign'] ) && in_array( $in['menus_cap_valign'], array( 'start', 'center', 'end' ), true ) ? $in['menus_cap_valign'] : '';
		// The overlay: its switch off, none; on, the whole picture or a gradient. Without the switch (a backup): as sent;
		// the name on the picture from before the switch: its gradient.
		$shade = isset( $in['menus_shade'] ) ? (string) $in['menus_shade'] : ( 'bottom' === $out['menus_tile'] && ! isset( $in['menus_shade_on'] ) ? 'gradient' : 'flat' );
		$shade = '' === $shade ? 'gradient' : $shade;
		if ( isset( $in['menus_shade_on'] ) && empty( $in['menus_shade_on'] ) ) {
			$shade = 'none';
		}
		$out['menus_shade']         = in_array( $shade, array( 'flat', 'gradient', 'none' ), true ) ? $shade : 'flat';
		foreach ( array( 'name', 'count' ) as $k ) { // The corners of the name's and the number's boxes.
			$out[ 'menus_' . $k . '_corners' ] = isset( $in[ 'menus_' . $k . '_corners' ] ) && in_array( $in[ 'menus_' . $k . '_corners' ], array( 'rounded', 'round' ), true ) ? $in[ 'menus_' . $k . '_corners' ] : '';
		}
		$out['menus_count_font'] = isset( $in['menus_count_font'] ) && in_array( $in['menus_count_font'], array( 'main', 'heading' ), true ) ? $in['menus_count_font'] : '';
		foreach ( array( 'name_bg', 'name_bg_hover', 'name_bg_active', 'count_color', 'count_color_hover', 'count_color_active', 'count_bg', 'count_bg_hover', 'count_bg_active', 'cap_bg', 'cap_bg_hover', 'cap_bg_active' ) as $k ) {
			$out[ 'menus_' . $k ] = cmm_sanitize_color( isset( $in[ 'menus_' . $k ] ) ? $in[ 'menus_' . $k ] : '' );
		}
		foreach ( cmm_dev_values( isset( $in['menus_row'] ) ? $in['menus_row'] : '' ) as $dev => $one ) { // A grid or one row.
			$out['menus_row'][ $dev ] = in_array( $one, array( 'grid', 'row' ), true ) ? $one : ( 'd' === $dev ? 'grid' : '' );
		}
		foreach ( array( 'd' => array( 4, 16 ), 't' => array( 3, 14 ), 'm' => array( 2, 10 ) ) as $dev => $def ) {
			$out['menus_cols'][ $dev ] = max( 1, min( 6, absint( isset( $in['menus_cols'][ $dev ] ) ? $in['menus_cols'][ $dev ] : $def[0] ) ) );
			$gap                       = isset( $in['menus_gap'][ $dev ] ) && is_scalar( $in['menus_gap'][ $dev ] ) ? trim( (string) $in['menus_gap'][ $dev ] ) : (string) $def[1];
			$out['menus_gap'][ $dev ]  = is_numeric( $gap ) ? max( 0, min( 60, absint( $gap ) ) ) : ''; // Empty: the standard / the larger screen's.
		}
		return $out;
	}

	public static function handle_save_settings() {
		self::guard( 'cmm_save_settings', 'cmm_manage_settings' );
		$in  = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); every value is sanitized below.
		$out = self::sanitize_settings( $in );
		$msg = 'saved';
		update_option( 'cmm_settings', $out );
		// Settings → Texts.
		if ( isset( $_POST['cmm_texts_sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
			CMM_Texts::save( isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); CMM_Texts::save() sanitizes.
		}

		// The chosen order form needs a field for the order (WPForms puts only its
		// own fields into the e-mail and the entries): add it when it is missing.
		CMM_WPForms::forget();
		$form = CMM_WPForms::order_form();
		if ( $form && ! $form['field_id'] && CMM_WPForms::add_order_field( $form['form_id'] ) ) {
			$msg = 'fieldadded';
		}

		// Back to the section that was open.
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		self::back( admin_url( 'admin.php?page=cmm-settings' ), $msg, isset( self::settings_tabs()[ $tab ] ) ? 'cmm-tab-' . $tab : '' );
	}

	/**
	 * The settings sent with the settings form, checked and cleaned (every
	 * key of cmm_default_settings(); nothing is saved here). Used to save them
	 * and by the preview of the appearance (CMM_Preview), with unsaved ones.
	 *
	 * @param array $in Sent settings (s[…]), unslashed.
	 * @return array
	 */
	public static function sanitize_settings( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$in  = cmm_catimg_migrate( cmm_dm_migrate( cmm_filt_migrate( cmm_cat_view_migrate( $in ) ) ) ); // Looks chosen as before (a backup): the categories', the filter buttons', the dish window's, the category photo's four sides.
		$d   = cmm_default_settings();
		$out = array();
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'card_color' ) as $k ) {
			$c         = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$out['bg_color'] = cmm_sanitize_color( isset( $in['bg_color'] ) ? $in['bg_color'] : '' ); // '' = the page's own.
		$out['line_color'] = cmm_sanitize_color( isset( $in['line_color'] ) ? $in['line_color'] : '' ); // '' = as now.
		$out['currency'] = sanitize_text_field( isset( $in['currency'] ) ? $in['currency'] : '' );
		// Fonts: "f:{key}" of cmm_fonts(), "g:{family}" of the Google catalogue
		// (its category and weights kept for the website), “Own…” (its field) or as the website.
		$out['google_fonts'] = array();
		$catalog             = cmm_google_catalog();
		foreach ( array( 'font_family', 'heading_font' ) as $k ) {
			$v = isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : 'inherit';
			if ( 0 === strpos( $v, 'g:' ) ) {
				$family = substr( $v, 2 );
				if ( isset( $catalog[ $family ] ) ) {
					$out[ $k ]                        = $v;
					$out['google_fonts'][ $family ] = array( $catalog[ $family ][0], $catalog[ $family ][1] );
				} else {
					$out[ $k ] = 'inherit';
				}
				continue;
			}
			if ( '__own' === $v ) {
				$v = cmm_font_stack( sanitize_text_field( isset( $in[ $k . '_own' ] ) && is_scalar( $in[ $k . '_own' ] ) ? $in[ $k . '_own' ] : '' ) );
			} elseif ( ! cmm_font_preset( $v ) ) {
				$v = cmm_font_stack( sanitize_text_field( $v ) ); // An old own value sent as it was.
			}
			$out[ $k ] = '' !== $v ? $v : 'inherit';
		}
		$out['currency']          = $out['currency'] ? $out['currency'] : 'kr';
		$out['currency_position'] = in_array( isset( $in['currency_position'] ) ? $in['currency_position'] : '', array( 'after', 'before', 'dash' ), true ) ? $in['currency_position'] : 'after';
		$out['decimals']          = 2 === (int) ( isset( $in['decimals'] ) ? $in['decimals'] : 0 ) ? 2 : 0;
		// The base size on each screen: 12–24 px; a tablet's or phone's empty: as the larger screen.
		foreach ( cmm_dev_values( isset( $in['font_size'] ) ? $in['font_size'] : '' ) as $dev => $one ) {
			$out['font_size'][ $dev ] = is_numeric( $one ) ? (string) max( 12, min( 24, (int) $one ) ) : ( 'd' === $dev ? '16' : '' );
		}
		$out['radius']            = max( 0, min( 30, absint( isset( $in['radius'] ) ? $in['radius'] : 10 ) ) );
		// Typography: anything not allowed stays empty (= as now).
		foreach ( array_keys( cmm_type_elements() ) as $el ) {
			foreach ( cmm_type_props() as $prop => $meta ) {
				$key = 'type_' . $el . '_' . $prop;
				if ( ! $meta[1] ) {
					$out[ $key ] = cmm_type_value( $prop, isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? $in[ $key ] : '' );
					continue;
				}
				foreach ( cmm_dev_values( isset( $in[ $key ] ) ? $in[ $key ] : '' ) as $dev => $one ) {
					$out[ $key ][ $dev ] = cmm_type_value( $prop, $one );
				}
			}
		}
		foreach ( array( 'type_price_color', 'type_name_color', 'type_desc_color', 'type_fxname_color', 'type_fxdesc_color', 'type_fxprice_color' ) as $k ) {
			$out[ $k ] = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}
		foreach ( array( 'show_images', 'show_prices', 'show_desc', 'show_ingr', 'show_allergens', 'show_diets', 'show_add' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$lines             = absint( isset( $in['desc_lines'] ) ? $in['desc_lines'] : 3 );
		$out['desc_lines'] = $lines ? max( 2, min( 6, $lines ) ) : 0;
		// Long categories: on/off, and how many dishes first on each screen (tablet, phone '' = as the larger).
		$out['more_on'] = empty( $in['more_on'] ) ? 0 : 1;
		foreach ( cmm_dev_values( isset( $in['more_count'] ) ? $in['more_count'] : '' ) as $dev => $one ) {
			$out['more_count'][ $dev ] = in_array( $one, cmm_more_counts(), true ) ? $one : ( 'd' === $dev ? '8' : '' );
		}
		$out['dish_click'] = isset( $in['dish_click'] ) && 'modal' === $in['dish_click'] ? 'modal' : 'expand';
		// Tabs or pictures; the tabs' small pictures: a switch (“chips”, from before, is the tabs with them).
		$out['menus_nav']     = isset( $in['menus_nav'] ) && 'images' === $in['menus_nav'] ? 'images' : 'tabs';
		// On each screen (one number from before: every screen; “chips”: on).
		foreach ( cmm_dev_bools( isset( $in['menus_nav'] ) && 'chips' === $in['menus_nav'] ? 1 : ( isset( $in['menunav_pics'] ) ? $in['menunav_pics'] : 0 ) ) as $dev => $on ) {
			$out['menunav_pics'][ $dev ] = $on ? 1 : 0;
		}
		// The picture of the buttons with a picture: on each screen; tablet / phone empty: as the larger one.
		$img   = cmm_dev_values( isset( $in['menunav_img'] ) ? $in['menunav_img'] : '' );
		$shape = cmm_dev_values( isset( $in['menunav_shape'] ) ? $in['menunav_shape'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['menunav_img'][ $dev ]   = is_numeric( $img[ $dev ] ) ? max( 20, min( 64, (int) $img[ $dev ] ) ) : ( 'd' === $dev ? 32 : '' );
			$out['menunav_shape'][ $dev ] = in_array( $shape[ $dev ], array( 'round', 'rounded' ), true ) ? $shape[ $dev ] : ( 'd' === $dev ? 'round' : '' );
		}
		// The menu pictures, and the category pictures' own (cats_…: the same settings, read as menus_…): the preset,
		// Placement Default (''), under or on the picture, Kind of the overlay Default ('': the preset's) or its own.
		$pictures = static function ( $in ) {
			$out                 = self::sanitize_pictures( $in, true );
			$out['menus_preset'] = isset( $in['menus_preset'] ) && isset( cmm_menus_presets()[ (string) $in['menus_preset'] ] ) ? (string) $in['menus_preset'] : 'below';
			$mt                  = isset( $in['menus_tile'] ) ? (string) $in['menus_tile'] : '';
			$out['menus_tile']   = '' !== $mt && in_array( $out['menus_tile'], array( 'below', 'bottom' ), true ) ? $out['menus_tile'] : '';
			$out['menus_shade']  = isset( $in['menus_shade'] ) && '' === (string) $in['menus_shade'] ? '' : $out['menus_shade'];
			return $out;
		};
		$out = array_merge( $out, $pictures( $in ) );
		$cin = array();
		foreach ( cmm_picture_keys() as $k ) {
			$c = 'cats_' . substr( $k, 6 );
			if ( isset( $in[ $c ] ) ) {
				$cin[ $k ] = $in[ $c ];
			}
		}
		foreach ( $pictures( $cin ) as $k => $v ) {
			$out[ 'cats_' . substr( $k, 6 ) ] = $v;
		}
		// A number in its range, or '' (empty: see the tooltips).
		$num = static function ( $v, $min, $max, $float = false ) {
			$v = trim( (string) $v );
			if ( '' === $v || ! is_numeric( $v ) ) {
				return '';
			}
			return $float ? max( $min, min( $max, round( (float) $v, 2 ) ) ) : max( $min, min( $max, (int) $v ) );
		};
		// The menus as tabs (tabs_…), the category buttons' own look (chips_…) and the filter buttons' (filt_…), the
		// same kinds: empty numbers and colours stay empty (= as the look, cmm_tab_styles()).
		foreach ( array( 'tabs', 'chips', 'filt' ) as $tp ) {
			$out[$tp . '_style'] = isset( $in[$tp . '_style'] ) && isset( cmm_tab_styles( $tp )[ $in[$tp . '_style'] ] ) ? $in[$tp . '_style'] : 'pill';
			// On each screen; tablet and phone empty: as the larger screen.
			$lists = array(
				$tp . '_align'       => array( 'start', 'center', 'end', 'stretch' ),
				$tp . '_wrap'        => array( 'scroll', 'wrap' ),
				$tp . '_font_weight' => array( '300', '400', '500', '600', '700', '800' ),
				$tp . '_transform'   => array( 'none', 'uppercase', 'capitalize' ),
			);
			$first = array( $tp . '_align' => 'start', $tp . '_wrap' => 'scroll', $tp . '_font_weight' => '', $tp . '_transform' => 'none' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				foreach ( $lists as $k => $ok ) {
					$v                 = isset( $in[ $k ][ $dev ] ) ? (string) $in[ $k ][ $dev ] : '';
					$out[ $k ][ $dev ] = in_array( $v, $ok, true ) ? $v : ( 'd' === $dev ? $first[ $k ] : '' );
				}
				$out[$tp . '_gap'][ $dev ]       = $num( isset( $in[$tp . '_gap'][ $dev ] ) ? $in[$tp . '_gap'][ $dev ] : '', 0, 60 );
				$out[$tp . '_font_size'][ $dev ] = $num( isset( $in[$tp . '_font_size'][ $dev ] ) ? $in[$tp . '_font_size'][ $dev ] : '', 10, 40 );
				$out[$tp . '_letter'][ $dev ]    = $num( isset( $in[$tp . '_letter'][ $dev ] ) ? $in[$tp . '_letter'][ $dev ] : '', -2, 10, true );
				$out[$tp . '_line'][ $dev ]      = $num( isset( $in[$tp . '_line'][ $dev ] ) ? $in[$tp . '_line'][ $dev ] : '', 0.8, 3, true );
			}
			foreach ( array( $tp . '_margin' => array( cmm_box_max(), true ), $tp . '_border' => array( cmm_box_max(), false ), $tp . '_padding' => array( cmm_box_max(), true ), $tp . '_radius' => array( cmm_radius_max(), true ), 'search_margin' => array( cmm_box_max(), true ), 'search_border' => array( cmm_box_max(), false ), 'search_padding' => array( cmm_box_max(), true ), 'search_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
				$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
				$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
				if ( $out[ $k . '_link' ] ) {
					$units = array_fill( 0, 4, $units[0] );
				}
				if ( $def[1] ) {
					$out[ $k . '_unit' ] = $units;
				}
				$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
				if ( $out[ $k . '_link' ] ) {
					foreach ( $box as $dev => $parts ) {
						$box[ $dev ] = array_fill( 0, 4, $parts[0] );
					}
				}
				$out[ $k ] = $box;
			}
			$out[ $tp . '_box' ]        = empty( $in[ $tp . '_box' ] ) ? 0 : 1;
			$out[ $tp . '_font' ]       = isset( $in[ $tp . '_font' ] ) && in_array( $in[ $tp . '_font' ], array( 'main', 'heading' ), true ) ? $in[ $tp . '_font' ] : '';
			$out[$tp . '_border_style'] = isset( $in[$tp . '_border_style'] ) && in_array( $in[$tp . '_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in[$tp . '_border_style'] : '';
			foreach ( array( '', '_hover', '_active' ) as $sfx ) {
				foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
					$out[ $tp . '_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $tp . '_' . $k . $sfx ] ) ? $in[ $tp . '_' . $k . $sfx ] : '' );
				}
			}
			$out[$tp . '_shadow'] = empty( $in[$tp . '_shadow'] ) ? 0 : 1;
			foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 12 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
				$v                            = isset( $in[ $tp . '_shadow_' . $k ] ) ? $in[ $tp . '_shadow_' . $k ] : '';
				$out[ $tp . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
				foreach ( array( 'hover', 'active' ) as $st ) {
					$out[ $tp . '_shadow_' . $k . '_' . $st ] = $num( isset( $in[ $tp . '_shadow_' . $k . '_' . $st ] ) ? $in[ $tp . '_shadow_' . $k . '_' . $st ] : '', $lim[0], $lim[1] );
				}
			}
			$tsc                      = cmm_sanitize_color( isset( $in[$tp . '_shadow_color'] ) ? $in[$tp . '_shadow_color'] : '' );
			$out[$tp . '_shadow_color'] = $tsc ? $tsc : 'rgba(0,0,0,0.1)';
			foreach ( array( 'hover', 'active' ) as $st ) {
				$out[ $tp . '_shadow_mode_' . $st ]  = isset( $in[ $tp . '_shadow_mode_' . $st ] ) && in_array( $in[ $tp . '_shadow_mode_' . $st ], array( 'own', 'none' ), true ) ? $in[ $tp . '_shadow_mode_' . $st ] : '';
				$out[ $tp . '_shadow_color_' . $st ] = cmm_sanitize_color( isset( $in[ $tp . '_shadow_color_' . $st ] ) ? $in[ $tp . '_shadow_color_' . $st ] : '' );
			}
		}
		// Filters and categories: on / off, the buttons' looks.
		foreach ( array( 'filter_diets', 'filter_allergens', 'filter_hide_empty', 'filter_clear' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		// The filter buttons: as the category buttons, as the design or their own look.
		$out['allergen_view'] = isset( $in['allergen_view'] ) && 'chips' === $in['allergen_view'] ? 'chips' : 'list';
		// Category buttons: scrolling to the dishes, sticking, the space at the top.
		$out['cat_mode']   = cmm_cat_mode( $in );
		$out['menunav_mode'] = cmm_menu_mode( $in ); // Choosing a menu → Behaviour.
		$out['menunav_sticky'] = empty( $in['menunav_sticky'] ) ? 0 : 1;
		$out['menunav_offset'] = array();
		foreach ( cmm_dev_values( isset( $in['menunav_offset'] ) ? $in['menunav_offset'] : '' ) as $dev => $one ) {
			$out['menunav_offset'][ $dev ] = '' === $one || ! is_numeric( $one ) ? '' : (string) min( 300, absint( $one ) );
		}
		// As buttons or pictures, a grid or one row
		// on each screen ('' on a tablet / phone: as the larger screen), the photo above each category.
		$out['cat_view']    = isset( $in['cat_view'] ) && in_array( $in['cat_view'], array( 'buttons', 'images' ), true ) ? $in['cat_view'] : 'menus';
		foreach ( cmm_dev_bools( isset( $in['catnav_pics'] ) ? $in['catnav_pics'] : 0 ) as $dev => $on ) { // On each screen (one number from before: every screen).
			$out['catnav_pics'][ $dev ] = $on ? 1 : 0;
		}
		// Buttons with a picture: its size and shape.
		// The picture of the buttons with a picture: on each screen; tablet / phone empty: as the larger one.
		$cimg   = cmm_dev_values( isset( $in['cat_chip_img'] ) ? $in['cat_chip_img'] : '' );
		$cshape = cmm_dev_values( isset( $in['cat_chip_shape'] ) ? $in['cat_chip_shape'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['cat_chip_img'][ $dev ]   = is_numeric( $cimg[ $dev ] ) ? max( 20, min( 64, (int) $cimg[ $dev ] ) ) : ( 'd' === $dev ? 32 : '' );
			$out['cat_chip_shape'][ $dev ] = in_array( $cshape[ $dev ], array( 'round', 'rounded' ), true ) ? $cshape[ $dev ] : ( 'd' === $dev ? 'round' : '' );
		}
		// The picture, name, description and block of a category, and the same of a complex menu shown as one.
		$out = array_merge( $out, self::catlook_save( $in ), self::catlook_save( $in, 'fx' ) );
		// Appearance → Categories, each part on each screen: shown (1 | 0), widths (px / %), places, the name's space.
		$pick = static function ( $key, $ok, $first ) use ( $in ) {
			$v = array();
			foreach ( cmm_dev_values( isset( $in[ $key ] ) ? $in[ $key ] : array() ) as $dev => $one ) {
				$v[ $dev ] = in_array( $one, $ok, true ) ? $one : ( 'd' === $dev ? $first : '' );
			}
			return $v;
		};
		// The buttons (Basics → Buttons): colours, on each screen the text, size and frame, a shadow; empty: as now.
		foreach ( array_keys( cmm_button_kinds() ) as $bp ) {
			foreach ( array( '', '_hover', '_active' ) as $sfx ) {
				foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
					$out[ $bp . '_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $bp . '_' . $k . $sfx ] ) ? $in[ $bp . '_' . $k . $sfx ] : '' );
				}
			}
			foreach ( cmm_button_dev_props() as $k => $prop ) {
				foreach ( cmm_dev_values( isset( $in[ $bp . '_' . $k ] ) ? $in[ $bp . '_' . $k ] : array() ) as $dev => $one ) {
					if ( is_array( $prop[1] ) ) {
						$out[ $bp . '_' . $k ][ $dev ] = in_array( $one, $prop[1], true ) ? $one : '';
					} else {
						$out[ $bp . '_' . $k ][ $dev ] = is_numeric( $one ) ? (string) max( $prop[1], min( $prop[2], empty( $prop[4] ) ? (int) $one : round( (float) $one, 2 ) ) ) : '';
					}
				}
			}
			$out[ $bp . '_frame' ] = isset( $in[ $bp . '_frame' ] ) && 'custom' === $in[ $bp . '_frame' ] ? 'custom' : '';
			$out[ $bp . '_font' ] = isset( $in[ $bp . '_font' ] ) && in_array( $in[ $bp . '_font' ], array( 'main', 'heading' ), true ) ? $in[ $bp . '_font' ] : '';
			// The frame (as the cart's): the sides px, the space and the corners px or % (at most 50).
			foreach ( array( 'border' => array( cmm_box_max(), false ), 'padding' => array( cmm_box_max(), true ), 'radius' => array( cmm_radius_max(), true ) ) as $g => $def ) {
				$k                   = $bp . '_' . $g;
				$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
				$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
				if ( $out[ $k . '_link' ] ) {
					$units = array_fill( 0, 4, $units[0] );
				}
				if ( $def[1] ) {
					$out[ $k . '_unit' ] = $units;
				}
				$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
				if ( $out[ $k . '_link' ] ) {
					foreach ( $box as $dev => $parts ) {
						$box[ $dev ] = array_fill( 0, 4, $parts[0] );
					}
				}
				$out[ $k ] = $box;
			}
			$out[ $bp . '_shadow' ] = empty( $in[ $bp . '_shadow' ] ) ? 0 : 1;
			foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 12 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
				$v                                = isset( $in[ $bp . '_shadow_' . $k ] ) ? $in[ $bp . '_shadow_' . $k ] : '';
				$out[ $bp . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			}
			$bsc                            = cmm_sanitize_color( isset( $in[ $bp . '_shadow_color' ] ) ? $in[ $bp . '_shadow_color' ] : '' );
			$out[ $bp . '_shadow_color' ] = $bsc ? $bsc : 'rgba(0,0,0,0.15)';
		}
		// The line between the columns of the list, “Add” on the cards.
		$out['list_divider']       = empty( $in['list_divider'] ) ? 0 : 1;
		$out['list_divider_color'] = cmm_sanitize_color( isset( $in['list_divider_color'] ) ? $in['list_divider_color'] : '' );
		// The dots: not sent (never switched: Default, on in Restaurant menu only, cmm_list_leader()) stay unchosen.
		foreach ( cmm_dev_bools( isset( $in['list_leader'] ) ? $in['list_leader'] : 0 ) as $dev => $on ) {
			$out['list_leader'][ $dev ] = isset( $in['list_leader'] ) ? ( $on ? 1 : 0 ) : '';
		}
		$out['list_leader_color']  = cmm_sanitize_color( isset( $in['list_leader_color'] ) ? $in['list_leader_color'] : '' );
		$out['list_leader_width']  = isset( $in['list_leader_width'] ) && is_numeric( $in['list_leader_width'] ) ? (string) max( 1, min( 4, (int) $in['list_leader_width'] ) ) : '';
		$out['list_leader_pos']    = isset( $in['list_leader_pos'] ) && in_array( $in['list_leader_pos'], array( 'middle', 'top' ), true ) ? $in['list_leader_pos'] : '';
		$out['list_leader_style']  = isset( $in['list_leader_style'] ) && in_array( $in['list_leader_style'], array( 'dashed', 'solid' ), true ) ? $in['list_leader_style'] : '';
		$out['add_view']           = isset( $in['add_view'] ) && 'link' === $in['add_view'] ? 'link' : 'button';
		$out['add_text']           = isset( $in['add_text'] ) ? mb_substr( sanitize_text_field( (string) $in['add_text'] ), 0, 40 ) : '';
		$out['add_added_color']    = cmm_sanitize_color( isset( $in['add_added_color'] ) ? $in['add_added_color'] : '' );
		$out['add_added_text']     = isset( $in['add_added_text'] ) ? mb_substr( sanitize_text_field( (string) $in['add_added_text'] ), 0, 40 ) : '';
		foreach ( array( 'dm_add_text', 'dm_add_added_text' ) as $k ) { // The dish window's own ('' = as the cards).
			$out[ $k ] = isset( $in[ $k ] ) ? mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, 40 ) : '';
		}
		// The look of the cart: colours, numbers, lists, its box and shadow (empty: as the design).
		$out['cartv_side'] = isset( $in['cartv_side'] ) && 'left' === $in['cartv_side'] ? 'left' : 'right';
		foreach ( cmm_dev_values( isset( $in['cartv_width'] ) ? $in['cartv_width'] : array() ) as $dev => $one ) {
			$out['cartv_width'][ $dev ] = is_numeric( $one ) ? (string) max( 260, min( 1600, (int) $one ) ) : '';
		}
		foreach ( array( 'bg', 'overlay', 'border_color', 'head_bg', 'title_color', 'close_bg', 'close_color', 'line_color', 'price_color', 'step_bg', 'step_color', 'step_bg_hover', 'total_color', 'foot_bg' ) as $k ) {
			$out[ 'cartv_' . $k ] = cmm_sanitize_color( isset( $in[ 'cartv_' . $k ] ) ? $in[ 'cartv_' . $k ] : '' );
		}
		foreach ( array( 'close_size' => array( 24, 64 ), 'img_size' => array( 32, 200 ), 'img_radius' => array( 0, 999 ), 'step_radius' => array( 0, 999 ) ) as $k => $lim ) {
			$v                    = isset( $in[ 'cartv_' . $k ] ) ? trim( (string) $in[ 'cartv_' . $k ] ) : '';
			$out[ 'cartv_' . $k ] = is_numeric( $v ) ? (string) max( $lim[0], min( $lim[1], (int) $v ) ) : '';
		}
		$out['cartv_title_align'] = isset( $in['cartv_title_align'] ) && 'center' === $in['cartv_title_align'] ? 'center' : '';
		$out['cartv_line_style']  = isset( $in['cartv_line_style'] ) && in_array( $in['cartv_line_style'], array( 'dotted', 'dashed', 'none' ), true ) ? $in['cartv_line_style'] : '';
		$out['cartv_total_line']  = isset( $in['cartv_total_line'] ) && 'none' === $in['cartv_total_line'] ? 'none' : '';
		foreach ( array( 'cartv_margin' => array( cmm_box_max(), true ), 'cartv_border' => array( cmm_box_max(), false ), 'cartv_padding' => array( cmm_box_max(), true ), 'cartv_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out['cartv_shadow'] = empty( $in['cartv_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                           = isset( $in[ 'cartv_shadow_' . $k ] ) ? $in[ 'cartv_shadow_' . $k ] : '';
			$out[ 'cartv_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$csh                        = cmm_sanitize_color( isset( $in['cartv_shadow_color'] ) ? $in['cartv_shadow_color'] : '' );
		$out['cartv_shadow_color'] = $csh ? $csh : 'rgba(0,0,0,0.25)';
		$out['cat_sticky'] = ! isset( $in['cat_sticky'] ) || ! empty( $in['cat_sticky'] ) ? 1 : 0; // Not there (a backup from before): on, as the whole menu was.
		// The space at the top per screen ('' on a tablet / phone: as the larger screen).
		foreach ( cmm_dev_values( isset( $in['cat_offset'] ) ? $in['cat_offset'] : '' ) as $dev => $one ) {
			$out['cat_offset'][ $dev ] = '' === $one || ! is_numeric( $one ) ? '' : (string) min( 300, absint( $one ) );
		}
		// Features (Settings → General): on / off.
		foreach ( array_keys( cmm_features() ) as $k ) {
			$out[ 'feat_' . $k ] = empty( $in[ 'feat_' . $k ] ) ? 0 : 1;
		}
		foreach ( cmm_required_keys() as $k ) {
			$out[ 'req_' . $k ] = empty( $in[ 'req_' . $k ] ) ? 0 : 1;
		}
		// Icons: how they show, size, colour; for each diet and allergen built-in / own picture / none.
		$out['icon_show']  = isset( $in['icon_show'] ) && in_array( $in['icon_show'], array( 'both', 'icon', 'text' ), true ) ? $in['icon_show'] : 'both';
		$out['icon_cards'] = isset( $in['icon_cards'] ) && in_array( $in['icon_cards'], array( 'both', 'icon', 'text' ), true ) ? $in['icon_cards'] : 'text';
		foreach ( cmm_dev_values( isset( $in['icon_size'] ) ? $in['icon_size'] : '' ) as $dev => $one ) { // Each screen; a tablet / phone empty: the larger screen's.
			$out['icon_size'][ $dev ] = is_numeric( $one ) ? (string) max( 10, min( 48, (int) $one ) ) : ( 'd' === $dev ? '18' : '' );
		}
		$out['icon_color'] = cmm_sanitize_color( isset( $in['icon_color'] ) ? $in['icon_color'] : '' );
		$out['icon_mode']  = array();
		$out['icon_img']   = array();
		foreach ( array_keys( cmm_diets() + cmm_allergens() ) as $k ) {
			$mode = isset( $in['icon_mode'][ $k ] ) ? (string) $in['icon_mode'][ $k ] : '';
			if ( in_array( $mode, array( 'own', 'none' ), true ) ) {
				$out['icon_mode'][ $k ] = $mode;
			}
			$img = isset( $in['icon_img'][ $k ] ) ? absint( $in['icon_img'][ $k ] ) : 0;
			if ( $img && wp_attachment_is_image( $img ) ) {
				$out['icon_img'][ $k ] = $img;
			}
		}
		$out['search_show']  = empty( $in['search_show'] ) ? 0 : 1;
		// The field's shadow: on / off, its numbers and colour; focus: as normal, own (empty numbers: normal's) or none.
		$out['search_shadow'] = empty( $in['search_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 2 ), 'blur' => array( 0, 100, 5 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v = isset( $in[ 'search_shadow_' . $k ] ) ? $in[ 'search_shadow_' . $k ] : '';
			$out[ 'search_shadow_' . $k ]            = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			$out[ 'search_shadow_' . $k . '_focus' ] = $num( isset( $in[ 'search_shadow_' . $k . '_focus' ] ) ? $in[ 'search_shadow_' . $k . '_focus' ] : '', $lim[0], $lim[1] );
		}
		$ssc                              = cmm_sanitize_color( isset( $in['search_shadow_color'] ) ? $in['search_shadow_color'] : '' );
		$out['search_shadow_color']       = $ssc ? $ssc : 'rgba(0,0,0,0.1)';
		$out['search_shadow_mode_focus']  = isset( $in['search_shadow_mode_focus'] ) && in_array( $in['search_shadow_mode_focus'], array( 'own', 'none' ), true ) ? $in['search_shadow_mode_focus'] : '';
		$out['search_shadow_color_focus'] = cmm_sanitize_color( isset( $in['search_shadow_color_focus'] ) ? $in['search_shadow_color_focus'] : '' );
		$out['search_box']   = empty( $in['search_box'] ) ? 0 : 1;
		$fs                  = cmm_dev_values( isset( $in['search_font_size'] ) ? $in['search_font_size'] : '' );
		foreach ( $fs as $dev => $v ) { // The text in the field, px (10–40) or ''.
			$out['search_font_size'][ $dev ] = is_numeric( $v ) ? max( 10, min( 40, (int) $v ) ) : '';
		}
		$out['search_font'] = isset( $in['search_font'] ) && in_array( $in['search_font'], array( 'main', 'heading' ), true ) ? $in['search_font'] : '';
		foreach ( cmm_dev_values( isset( $in['search_font_weight'] ) ? $in['search_font_weight'] : '' ) as $dev => $v ) { // 300–800 or '' (as now).
			$out['search_font_weight'][ $dev ] = in_array( (string) $v, array( '300', '400', '500', '600', '700', '800' ), true ) ? (string) $v : '';
		}
		$out['search_in']    = array_values( array_unique( array_merge( array( 'name' ), array_intersect( array_map( 'strval', (array) ( isset( $in['search_in'] ) ? $in['search_in'] : array() ) ), array_keys( cmm_search_fields() ) ) ) ) );
		$out['search_scope'] = isset( $in['search_scope'] ) && 'menu' === $in['search_scope'] ? 'menu' : 'all';
		$out['search_place'] = isset( $in['search_place'] ) && in_array( $in['search_place'], array( 'top', 'below', 'filters', 'dishes' ), true ) ? $in['search_place'] : 'top';
		$out['search_clear'] = empty( $in['search_clear'] ) ? 0 : 1;
		$out['search_count'] = empty( $in['search_count'] ) ? 0 : 1;
		// Dish cards: the view, grid and list, the card's box, colours, shadow (empty: as now).
		$out['default_layout'] = isset( $in['default_layout'] ) && in_array( $in['default_layout'], array( 'list', 'grid', 'compact' ), true ) ? $in['default_layout'] : 'list';
		if ( 'compact' === $out['default_layout'] && isset( $in['list_style'] ) ) {
			$out['default_layout'] = 'list'; // From before: now a list with lines.
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['grid_cols'][ $dev ] ) ? (string) $in['grid_cols'][ $dev ] : '';
			$out['grid_cols'][ $dev ] = in_array( $v, array( 'auto', '1', '2', '3', '4', '5', '6' ), true ) && ( 'd' !== $dev || 'auto' !== $v ) ? $v : ''; // The computer's Auto: Default.
			$out['grid_gap'][ $dev ]  = $num( isset( $in['grid_gap'][ $dev ] ) ? $in['grid_gap'][ $dev ] : '', 0, 60 );
			$out['list_img'][ $dev ]  = $num( isset( $in['list_img'][ $dev ] ) ? $in['list_img'][ $dev ] : '', 40, 300 );
			$out['dish_img_radius'][ $dev ] = $num( isset( $in['dish_img_radius'][ $dev ] ) ? $in['dish_img_radius'][ $dev ] : '', 0, 200 );
			$out['list_gap'][ $dev ]  = $num( isset( $in['list_gap'][ $dev ] ) ? $in['list_gap'][ $dev ] : '', 0, 60 );
		}
		// The pictures' proportions: the two numbers on each screen (a screen with one of them only: empty).
		foreach ( cmm_dev_pairs( isset( $in['grid_ratio_w'] ) ? $in['grid_ratio_w'] : '', isset( $in['grid_ratio_h'] ) ? $in['grid_ratio_h'] : '' ) as $dev => $pair ) {
			$out['grid_ratio_w'][ $dev ] = (string) $pair[0];
			$out['grid_ratio_h'][ $dev ] = (string) $pair[1];
		}
		$out['grid_price']   = isset( $in['grid_price'] ) && 'image' === $in['grid_price'] ? 'image' : 'name';
		$out['grid_style']   = isset( $in['grid_style'] ) && isset( cmm_grid_styles()[ $in['grid_style'] ] ) ? $in['grid_style'] : 'classic';
		$out['dish_preset']  = isset( $in['dish_preset'] ) && isset( cmm_dish_presets()[ $in['dish_preset'] ] ) ? $in['dish_preset'] : 'classic';
		$out['grid_text']    = isset( $in['grid_text'] ) && in_array( $in['grid_text'], array( 'below', 'photo' ), true ) ? $in['grid_text'] : ''; // '' = Default.
		// The overlay on the photo: gradient | flat | none ('' = Default); the colours of the whole photo (a colour; '' = black 40 %, hover 50 %).
		$out['grid_shade']   = isset( $in['grid_shade'] ) && in_array( $in['grid_shade'], array( 'gradient', 'flat', 'none' ), true ) ? $in['grid_shade'] : '';
		foreach ( array( '', '_hover' ) as $sfx ) {
			$out[ 'grid_overlay' . $sfx ] = cmm_overlay_color( isset( $in[ 'grid_overlay' . $sfx ] ) ? $in[ 'grid_overlay' . $sfx ] : '' );
		}
		$out['grid_plus']    = empty( $in['grid_plus'] ) ? 0 : 1;
		$out['grid_lift']    = empty( $in['grid_lift'] ) ? 0 : 1;
		$out['list_style']   = isset( $in['list_style'] ) && isset( cmm_list_styles()[ $in['list_style'] ] ) ? $in['list_style'] : 'cards';
		$out['list_plus']    = empty( $in['list_plus'] ) ? 0 : 1;
		$out['list_lift']    = empty( $in['list_lift'] ) ? 0 : 1;
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['list_cols'][ $dev ] ) ? (string) $in['list_cols'][ $dev ] : '';
			$out['list_cols'][ $dev ] = in_array( $v, array( '1', '2', '3' ), true ) ? $v : '';
		}
		// '' = Default: the list preset's.
		$out['list_img_pos'] = isset( $in['list_img_pos'] ) && in_array( $in['list_img_pos'], array( 'left', 'right' ), true ) ? $in['list_img_pos'] : '';
		$out['list_price']   = isset( $in['list_price'] ) && in_array( $in['list_price'], array( 'right', 'name' ), true ) ? $in['list_price'] : '';
		foreach ( array( 'dish_margin' => array( cmm_box_max(), true ), 'dish_border' => array( cmm_box_max(), false ), 'dish_padding' => array( cmm_box_max(), true ), 'dish_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out['dish_box']          = empty( $in['dish_box'] ) ? 0 : 1;
		$out['fx_box']            = empty( $in['fx_box'] ) ? 0 : 1; // The complex menu's box switch.
		$out['dish_border_style'] = isset( $in['dish_border_style'] ) && in_array( $in['dish_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['dish_border_style'] : '';
		foreach ( array( 'bg', 'bcolor', 'bg_hover', 'bcolor_hover' ) as $k ) {
			$out[ 'dish_' . $k ] = cmm_sanitize_color( isset( $in[ 'dish_' . $k ] ) ? $in[ 'dish_' . $k ] : '' );
		}
		$out['dish_shadow'] = empty( $in['dish_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 14 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                          = isset( $in[ 'dish_shadow_' . $k ] ) ? $in[ 'dish_shadow_' . $k ] : '';
			$out[ 'dish_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			$out[ 'dish_shadow_' . $k . '_hover' ] = $num( isset( $in[ 'dish_shadow_' . $k . '_hover' ] ) ? $in[ 'dish_shadow_' . $k . '_hover' ] : '', $lim[0], $lim[1] );
			$out[ 'dish_shadow_' . $k . '_active' ] = '';
		}
		$dsc                       = cmm_sanitize_color( isset( $in['dish_shadow_color'] ) ? $in['dish_shadow_color'] : '' );
		$out['dish_shadow_color']  = $dsc ? $dsc : 'rgba(0,0,0,0.08)';
		$out['dish_shadow_mode_hover']  = isset( $in['dish_shadow_mode_hover'] ) && in_array( $in['dish_shadow_mode_hover'], array( 'own', 'none' ), true ) ? $in['dish_shadow_mode_hover'] : '';
		$out['dish_shadow_color_hover'] = cmm_sanitize_color( isset( $in['dish_shadow_color_hover'] ) ? $in['dish_shadow_color_hover'] : '' );
		$out['dish_shadow_mode_active']  = '';
		$out['dish_shadow_color_active'] = '';
		// Complex menus.
		// The photos of its dishes (each empty: the dish cards').
		$out['fx_img_pos'] = isset( $in['fx_img_pos'] ) && in_array( $in['fx_img_pos'], array( 'left', 'right' ), true ) ? $in['fx_img_pos'] : '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['fx_img'][ $dev ]        = $num( isset( $in['fx_img'][ $dev ] ) ? $in['fx_img'][ $dev ] : '', 40, 300 );
			$out['fx_img_radius'][ $dev ] = $num( isset( $in['fx_img_radius'][ $dev ] ) ? $in['fx_img_radius'][ $dev ] : '', 0, 200 );
		}
		foreach ( cmm_dev_pairs( isset( $in['fx_ratio_w'] ) ? $in['fx_ratio_w'] : '', isset( $in['fx_ratio_h'] ) ? $in['fx_ratio_h'] : '' ) as $dev => $pair ) {
			$out['fx_ratio_w'][ $dev ] = (string) $pair[0];
			$out['fx_ratio_h'][ $dev ] = (string) $pair[1];
		}
		// Price and ordering: the place, the alignment and the button's width on each screen (an empty tablet / phone: as the
		// larger screen; “default” / “auto” there: Default). One value from before: the computer's.
		foreach ( cmm_dev_values( isset( $in['fx_align'] ) ? $in['fx_align'] : '' ) as $dev => $one ) {
			$out['fx_align'][ $dev ] = in_array( $one, 'd' === $dev ? array( 'left', 'center', 'right' ) : array( 'default', 'left', 'center', 'right' ), true ) ? $one : '';
		}
		foreach ( cmm_dev_values( isset( $in['fx_place'] ) ? $in['fx_place'] : '' ) as $dev => $one ) {
			$out['fx_place'][ $dev ] = in_array( $one, array( 'top', 'bottom', 'sticky' ), true ) ? $one : ( 'd' === $dev ? 'bottom' : '' );
		}
		$out['fx_btn_text']  = mb_substr( sanitize_text_field( isset( $in['fx_btn_text'] ) ? $in['fx_btn_text'] : '' ), 0, 40 );
		$out['fx_btn_width'] = cmm_dev_width_values( isset( $in['fx_btn_width'] ) ? $in['fx_btn_width'] : '' );
		$out['fx_pick_text']    = mb_substr( sanitize_text_field( isset( $in['fx_pick_text'] ) ? $in['fx_pick_text'] : '' ), 0, 40 );
		$out['fx_pick_on_text'] = mb_substr( sanitize_text_field( isset( $in['fx_pick_on_text'] ) ? $in['fx_pick_on_text'] : '' ), 0, 40 );
		$out['fx_pick_plus']    = empty( $in['fx_pick_plus'] ) ? 0 : 1;
		$out['fx_pick_style']   = isset( $in['fx_pick_style'] ) && in_array( $in['fx_pick_style'], array( 'primary', 'secondary' ), true ) ? $in['fx_pick_style'] : '';
		$out['fx_pick_full']    = cmm_dev_width_values( isset( $in['fx_pick_full'] ) ? $in['fx_pick_full'] : '' ); // As “Add the menu”: '' | auto | full.
		$out['fx_desc_lines']  = isset( $in['fx_desc_lines'] ) && in_array( (string) $in['fx_desc_lines'], array( '0', '2', '3', '4', '5', '6' ), true ) ? (string) $in['fx_desc_lines'] : '';
		$out['fx_icon_cards']  = isset( $in['fx_icon_cards'] ) && in_array( $in['fx_icon_cards'], array( 'text', 'both', 'icon' ), true ) ? $in['fx_icon_cards'] : '';
		$out['fx_btn_style'] = isset( $in['fx_btn_style'] ) && 'outline' === $in['fx_btn_style'] ? 'outline' : '';
		foreach ( array( 'fx_show_images', 'fx_show_desc', 'fx_show_ingr', 'fx_show_allergens', 'fx_show_diets', 'fx_show_min', 'fx_persons', 'fx_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'bg', 'bcolor' ) as $k ) {
			$out[ 'fx_' . $k ] = cmm_sanitize_color( isset( $in[ 'fx_' . $k ] ) ? $in[ 'fx_' . $k ] : '' );
		}
		$out['fx_border_style'] = isset( $in['fx_border_style'] ) && in_array( $in['fx_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['fx_border_style'] : '';
		foreach ( array( 'fx_margin' => array( cmm_box_max(), true ), 'fx_border' => array( cmm_box_max(), false ), 'fx_padding' => array( cmm_box_max(), true ), 'fx_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 24 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'fx_shadow_' . $k ] ) ? $in[ 'fx_shadow_' . $k ] : '';
			$out[ 'fx_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$fxc                     = cmm_sanitize_color( isset( $in['fx_shadow_color'] ) ? $in['fx_shadow_color'] : '' );
		$out['fx_shadow_color'] = $fxc ? $fxc : 'rgba(0,0,0,0.1)';
		// The dish window.
		$out['dm_layout'] = isset( $in['dm_layout'] ) && isset( cmm_dm_layouts()[ $in['dm_layout'] ] ) ? $in['dm_layout'] : 'classic';
		$out['dm_phone']  = isset( $in['dm_phone'] ) && in_array( $in['dm_phone'], array( 'center', 'full' ), true ) ? $in['dm_phone'] : 'sheet';
		// The photo shown on each screen (one value from before: every screen).
		foreach ( cmm_dev_bools( isset( $in['dm_show_images'] ) ? $in['dm_show_images'] : 1 ) as $dev => $on ) {
			$out['dm_show_images'][ $dev ] = $on ? 1 : 0;
		}
		// Width and the photo's proportions, each screen (one value from before: the computer's).
		$dmw = cmm_dev_values( isset( $in['dm_width'] ) ? $in['dm_width'] : '' );
		$rw  = cmm_dev_values( isset( $in['dm_ratio_w'] ) ? $in['dm_ratio_w'] : '' );
		$rh  = cmm_dev_values( isset( $in['dm_ratio_h'] ) ? $in['dm_ratio_h'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['dm_width'][ $dev ] = (string) $num( $dmw[ $dev ], 280, 1600 );
			// The photo's proportions: both numbers (1–50) or neither (empty: the larger screen's; the computer: 4 : 3).
			$ok                         = absint( $rw[ $dev ] ) > 0 && absint( $rh[ $dev ] ) > 0;
			$out['dm_ratio_w'][ $dev ] = $ok ? (string) min( 50, absint( $rw[ $dev ] ) ) : '';
			$out['dm_ratio_h'][ $dev ] = $ok ? (string) min( 50, absint( $rh[ $dev ] ) ) : '';
		}
		$out['dm_blur']   = $num( isset( $in['dm_blur'] ) ? $in['dm_blur'] : '', 0, 20 );
		$out['dm_close_size'] = $num( isset( $in['dm_close_size'] ) ? $in['dm_close_size'] : '', 24, 64 );
		foreach ( array( 'dm_show_prices', 'dm_show_desc', 'dm_show_ingr', 'dm_show_allergens', 'dm_show_diets', 'dm_show_add', 'dm_qty', 'dm_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		// The menu's name and description (Appearance → Menu): each screen; widths, places, colours (their fonts: type_menutitle_… / type_menudesc_…).
		foreach ( array( 'menutitle_show', 'menudesc_show' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = in_array( $one, array( '0', '1' ), true ) ? $one : ( 'd' === $dev ? '1' : '' );
			}
		}
		foreach ( array( 'menutitle_align', 'menudesc_text' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
			}
		}
		// The photo of the menu: each screen shown (off by default), width, place, proportions, corners, the space under it.
		foreach ( cmm_dev_bools( isset( $in['menuimg_show'] ) ? $in['menuimg_show'] : 0 ) as $dev => $on ) {
			$out['menuimg_show'][ $dev ] = $on ? 1 : 0;
		}
		$out['menuimg_width_unit'] = isset( $in['menuimg_width_unit'] ) && '%' === $in['menuimg_width_unit'] ? '%' : 'px';
		$riw = cmm_dev_values( isset( $in['menuimg_ratio_w'] ) ? $in['menuimg_ratio_w'] : '' );
		$rih = cmm_dev_values( isset( $in['menuimg_ratio_h'] ) ? $in['menuimg_ratio_h'] : '' );
		foreach ( cmm_dev_values( isset( $in['menuimg_width'] ) ? $in['menuimg_width'] : array() ) as $dev => $one ) {
			$out['menuimg_width'][ $dev ]   = is_numeric( $one ) && (int) $one > 0 ? (string) min( '%' === $out['menuimg_width_unit'] ? 100 : 3000, (int) $one ) : '';
			$ok                               = absint( $riw[ $dev ] ) > 0 && absint( $rih[ $dev ] ) > 0;
			$out['menuimg_ratio_w'][ $dev ] = $ok ? (string) min( 50, absint( $riw[ $dev ] ) ) : '';
			$out['menuimg_ratio_h'][ $dev ] = $ok ? (string) min( 50, absint( $rih[ $dev ] ) ) : '';
		}
		foreach ( cmm_dev_values( isset( $in['menuimg_align'] ) ? $in['menuimg_align'] : array() ) as $dev => $one ) {
			$out['menuimg_align'][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
		}
		// Style of the photo: the switch ('' = not chosen yet, e.g. a backup from before: on when set), each box on each screen.
		$out['menuimg_box'] = isset( $in['menuimg_box'] ) && '' !== (string) $in['menuimg_box'] ? ( empty( $in['menuimg_box'] ) ? 0 : 1 ) : '';
		foreach ( array( 'menuimg_margin' => array( cmm_box_max(), true ), 'menuimg_border' => array( cmm_box_max(), false ), 'menuimg_padding' => array( cmm_box_max(), true ), 'menuimg_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		$out['menuimg_shadow'] = empty( $in['menuimg_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 16 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v = isset( $in[ 'menuimg_shadow_' . $k ] ) ? $in[ 'menuimg_shadow_' . $k ] : '';
			$out[ 'menuimg_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$misc                     = cmm_sanitize_color( isset( $in['menuimg_shadow_color'] ) ? $in['menuimg_shadow_color'] : '' );
		$out['menuimg_shadow_color'] = $misc ? $misc : 'rgba(0,0,0,0.15)';
		$out['menuimg_bs'] = isset( $in['menuimg_bs'] ) && in_array( $in['menuimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['menuimg_bs'] : '';
		$out['menuimg_bc'] = cmm_sanitize_color( isset( $in['menuimg_bc'] ) ? $in['menuimg_bc'] : '' );
		$out = array_merge( $out, self::menubox_save( $in ) );
		foreach ( array( 'menutitle_space', 'menudesc_space' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
			}
		}
		$out['menutitle_color'] = cmm_sanitize_color( isset( $in['menutitle_color'] ) ? $in['menutitle_color'] : '' );
		$out = array_merge( $out, self::ornament_save( $in, 'menutitle' ) ); // Its ornament.
		$out['menudesc_color']  = cmm_sanitize_color( isset( $in['menudesc_color'] ) ? $in['menudesc_color'] : '' );
		// The texts of the window (Content of the window → Name, Price, Text): each screen, the font, the colours.
		foreach ( cmm_dm_text_props() as $k => $p ) {
			foreach ( cmm_dev_values( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' ) as $dev => $one ) {
				$out[ 'dm_' . $k ][ $dev ] = cmm_dm_text_value( $p, $one, true );
			}
		}
		// The card's “Add” (Content of the cards → Button): − 1 +, a “Cart” button and its icon, as wide as the card.
		$out['card_qty']         = empty( $in['card_qty'] ) ? 0 : 1;
		$out['cart_card_button'] = empty( $in['cart_card_button'] ) ? 0 : 1;
		$out['card_cart_icon']   = empty( $in['card_cart_icon'] ) ? 0 : 1;
		$out['card_btn_full'] = cmm_dev_width_values( isset( $in['card_btn_full'] ) ? $in['card_btn_full'] : '' ); // '' | auto | full on each screen.
		$out['dm_cart_icon'] = empty( $in['dm_cart_icon'] ) ? 0 : 1;
		// The buttons as wide as the window, each screen.
		$out['dm_btn_full'] = cmm_dev_width_values( isset( $in['dm_btn_full'] ) ? $in['dm_btn_full'] : '' ); // '' | auto | full on each screen.
		// The dots between the name and the price: each screen, their look.
		foreach ( cmm_dev_bools( isset( $in['dm_leader'] ) ? $in['dm_leader'] : 0 ) as $dev => $on ) {
			$out['dm_leader'][ $dev ] = $on ? 1 : 0;
		}
		$out['dm_leader_style'] = isset( $in['dm_leader_style'] ) && in_array( $in['dm_leader_style'], array( 'dashed', 'solid' ), true ) ? $in['dm_leader_style'] : '';
		$out['dm_leader_width'] = isset( $in['dm_leader_width'] ) && is_numeric( $in['dm_leader_width'] ) ? (string) max( 1, min( 4, (int) $in['dm_leader_width'] ) ) : '';
		$out['dm_leader_color'] = cmm_sanitize_color( isset( $in['dm_leader_color'] ) ? $in['dm_leader_color'] : '' );
		$out['dm_leader_pos']   = isset( $in['dm_leader_pos'] ) && in_array( $in['dm_leader_pos'], array( 'middle', 'top' ), true ) ? $in['dm_leader_pos'] : '';
		foreach ( array( 'dm_name_font', 'dm_price_font', 'dm_text_font' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) && in_array( $in[ $k ], array( 'main', 'heading' ), true ) ? $in[ $k ] : '';
		}
		foreach ( array( 'name_color', 'price_color', 'text_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		foreach ( array( 'bg', 'bcolor', 'overlay', 'close_bg', 'close_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		$out['dm_box']          = empty( $in['dm_box'] ) ? 0 : 1;
		$out['dm_border_style'] = isset( $in['dm_border_style'] ) && in_array( $in['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['dm_border_style'] : '';
		foreach ( array( 'dm_margin' => array( cmm_box_max(), true ), 'dm_border' => array( cmm_box_max(), false ), 'dm_padding' => array( cmm_box_max(), true ), 'dm_radius' => array( cmm_radius_max(), true ) ) as $k => $def ) {
			$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
			$units               = cmm_box_units( $def[1] && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
			if ( $out[ $k . '_link' ] ) {
				$units = array_fill( 0, 4, $units[0] );
			}
			if ( $def[1] ) {
				$out[ $k . '_unit' ] = $units;
			}
			$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $def[0] ), $units, 50 );
			if ( $out[ $k . '_link' ] ) {
				foreach ( $box as $dev => $parts ) {
					$box[ $dev ] = array_fill( 0, 4, $parts[0] );
				}
			}
			$out[ $k ] = $box;
		}
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'dm_shadow_' . $k ] ) ? $in[ 'dm_shadow_' . $k ] : '';
			$out[ 'dm_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$dmc                     = cmm_sanitize_color( isset( $in['dm_shadow_color'] ) ? $in['dm_shadow_color'] : '' );
		$out['dm_shadow_color'] = $dmc ? $dmc : 'rgba(0,0,0,0.3)';
		$out['search_border_style'] = isset( $in['search_border_style'] ) && in_array( $in['search_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['search_border_style'] : '';
		foreach ( array( '', '_focus' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$out[ 'search_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ 'search_' . $k . $sfx ] ) ? $in[ 'search_' . $k . $sfx ] : '' );
			}
		}
		$out['search_button']    = array_map( 'intval', cmm_search_btn_devs( $in ) ); // On each screen.
		$out['search_btn_view']  = isset( $in['search_btn_view'] ) && in_array( $in['search_btn_view'], array( 'icon', 'text', 'both' ), true ) ? $in['search_btn_view'] : 'icon';
		$out['search_btn_place'] = isset( $in['search_btn_place'] ) && 'outside' === $in['search_btn_place'] ? 'outside' : 'inside';
		$out['cart_click']     = isset( $in['cart_click'] ) && in_array( $in['cart_click'], array( 'modal', 'page' ), true ) ? $in['cart_click'] : 'panel';
		$out['cart_float']     = empty( $in['cart_float'] ) ? 0 : 1;
		$out['cart_dm_button'] = empty( $in['cart_dm_button'] ) ? 0 : 1;
		$out['cart_toast']     = empty( $in['cart_toast'] ) ? 0 : 1;
		$out['cart_page_id']   = absint( isset( $in['cart_page_id'] ) ? $in['cart_page_id'] : 0 );
		$form_id                = absint( isset( $in['order_form_id'] ) ? $in['order_form_id'] : 0 );
		$out['order_form_id']    = CMM_WPForms::available() && isset( CMM_WPForms::forms()[ $form_id ] ) ? $form_id : 0;
		$out['order_form_place'] = isset( $in['order_form_place'] ) && 'cart' === $in['order_form_place'] ? 'cart' : 'page';
		foreach ( array_keys( CMM_Cart::parts() ) as $p ) {
			$out[ 'cart_show_' . $p ] = empty( $in[ 'cart_show_' . $p ] ) ? 0 : 1;
		}
		// The icon on each screen ('' on a tablet / phone: as the larger screen).
		foreach ( array( 'cart_icon_view' => array( CMM_Cart::icon_views(), 'icon' ), 'cart_icon_show' => array( CMM_Cart::icon_shows(), 'count' ) ) as $k => $list ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = isset( $list[0][ $one ] ) ? $one : ( 'd' === $dev ? $list[1] : '' );
			}
		}
		foreach ( cmm_dev_values( isset( $in['cart_icon_size'] ) ? $in['cart_icon_size'] : array() ) as $dev => $one ) {
			$out['cart_icon_size'][ $dev ] = is_numeric( $one ) && (int) $one ? (string) max( 14, min( 64, (int) $one ) ) : ( 'd' === $dev ? '22' : '' );
		}
		$out['cart_icon_text'] = sanitize_text_field( isset( $in['cart_icon_text'] ) ? $in['cart_icon_text'] : '' );
		$img                   = absint( isset( $in['cart_icon_img'] ) ? $in['cart_icon_img'] : 0 );
		$out['cart_icon_img']  = $img && wp_attachment_is_image( $img ) ? $img : 0;
		$design        = isset( $in['design'] ) ? (string) $in['design'] : '';
		$out['design'] = isset( cmm_designs()[ $design ] ) ? $design : 'classic';
		$languages     = CMM_I18n::languages();
		foreach ( array( 'lang_admin', 'lang_site' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? (string) $in[ $k ] : '';
			$out[ $k ] = isset( $languages[ $v ] ) ? $v : '';
		}
		return $out;
	}
}
