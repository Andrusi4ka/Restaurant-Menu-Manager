<?php
/**
 * Admin screens: the scripts, styles and their texts.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Assets {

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
		wp_enqueue_style( 'cmm-admin', CMM_URL . 'assets/admin.css', array(), cmm_asset_ver( 'admin.css' ) ); // Built from src/css/admin/ (tools/build-assets.php).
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
}
