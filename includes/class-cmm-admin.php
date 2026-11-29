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
		foreach ( array( 'menu_action', 'bulk_prices', 'cancel_schedule', 'save_group', 'delete_group', 'save_settings' ) as $a ) {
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
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cmm' ) ) . '">' . esc_html__( 'Open menu management', 'wp-catalog-commerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$cap = 'cmm_manage_menu';

		add_menu_page( __( 'Menu Manager', 'wp-catalog-commerce' ), __( 'Menu Manager', 'wp-catalog-commerce' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ), 'dashicons-food', 26 );
		add_submenu_page( 'cmm', __( 'Dishes and categories', 'wp-catalog-commerce' ), __( 'Dishes and categories', 'wp-catalog-commerce' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ) );
		add_submenu_page( 'cmm', __( 'Menus', 'wp-catalog-commerce' ), __( 'Menus', 'wp-catalog-commerce' ), $cap, 'cmm-menus', array( __CLASS__, 'page_menus' ) );
		add_submenu_page( 'cmm', __( 'Prices', 'wp-catalog-commerce' ), __( 'Prices', 'wp-catalog-commerce' ), $cap, 'cmm-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'cmm', __( 'Settings', 'wp-catalog-commerce' ), __( 'Settings', 'wp-catalog-commerce' ), current_user_can( 'cmm_manage_settings' ) ? 'cmm_manage_settings' : 'manage_options', 'cmm-settings', array( __CLASS__, 'page_settings' ) );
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
			// Settings → Ordering → Cart: own picture for the cart icon.
			wp_enqueue_media();
			wp_enqueue_script( 'cmm-admin-cart', CMM_URL . 'assets/admin-cart.js', array( 'jquery' ), cmm_asset_ver( 'admin-cart.js' ), true );
			wp_localize_script(
				'cmm-admin-cart',
				'CMM_CARTSET',
				array(
					'title'  => __( 'Picture for the cart icon', 'wp-catalog-commerce' ),
					'button' => __( 'Use this picture', 'wp-catalog-commerce' ),
					'pickTitle' => __( 'Choose a picture', 'wp-catalog-commerce' ),
					'addPhoto'    => __( 'Add photo', 'wp-catalog-commerce' ),
					'changePhoto' => __( 'Change photo', 'wp-catalog-commerce' ),
				)
			);
			// Pickr 1.9.1 (MIT) – the same colour picker as WP Swiper.
			wp_enqueue_style( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/classic.min.css', array(), '1.9.1' );
			wp_enqueue_script( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/pickr.min.js', array(), '1.9.1', true );
			wp_enqueue_script( 'cmm-admin-colors', CMM_URL . 'assets/admin-colors.js', array( 'jquery', 'cmm-pickr' ), cmm_asset_ver( 'admin-colors.js' ), true );
			wp_localize_script(
				'cmm-admin-colors',
				'CMM_COLORS',
				array(
					'palette' => cmm_palette(),
					'i18n'    => array(
						'ui:dialog'       => __( 'Colour picker', 'wp-catalog-commerce' ),
						'btn:toggle'      => __( 'Choose colour', 'wp-catalog-commerce' ),
						'btn:swatch'      => __( 'Colour', 'wp-catalog-commerce' ),
						'btn:cancel'      => __( 'Cancel', 'wp-catalog-commerce' ),
						'aria:btn:cancel' => __( 'Back to the colour it had when opened', 'wp-catalog-commerce' ),
						'aria:input'      => __( 'Colour code', 'wp-catalog-commerce' ),
						'aria:palette'    => __( 'Colour and brightness', 'wp-catalog-commerce' ),
						'aria:hue'        => __( 'Hue', 'wp-catalog-commerce' ),
						'default'         => __( 'Default', 'wp-catalog-commerce' ),
						'defaultLabel'    => __( 'Back to the default colour', 'wp-catalog-commerce' ),
						'eyedropper'      => __( 'Pick a colour from the screen', 'wp-catalog-commerce' ),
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
					'badges'     => cmm_badges(),
					'units'      => array_map(
						static function ( $u ) {
							return $u['label'];
						},
						cmm_units()
					),
					'currency'   => $s['currency'],
					'currencyBefore' => 'before' === $s['currency_position'],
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
			'allDishes'      => __( 'All dishes', 'wp-catalog-commerce' ),
			'noCategory'     => __( 'No category', 'wp-catalog-commerce' ),
			'newCategory'    => __( 'New category', 'wp-catalog-commerce' ),
			'newSubcategoryTitle' => __( 'New subcategory', 'wp-catalog-commerce' ),
			'create'         => __( 'Create', 'wp-catalog-commerce' ),
			'catExample'     => __( 'E.g. Coffee', 'wp-catalog-commerce' ),
			'newSubcategory' => __( 'Subcategory', 'wp-catalog-commerce' ),
			'editCategory'   => __( 'Edit', 'wp-catalog-commerce' ),
			'newDish'        => __( 'New dish', 'wp-catalog-commerce' ),
			'dishExample'    => __( 'E.g. Cappuccino', 'wp-catalog-commerce' ),
			'newDishHint'    => __( 'Labels, recommendations and the rest can be added later under “Advanced settings”.', 'wp-catalog-commerce' ),
			'diet'           => __( 'Diet', 'wp-catalog-commerce' ),
			'ingredientsExample' => __( 'E.g. espresso, milk foam', 'wp-catalog-commerce' ),
			'saving'         => __( 'Saving…', 'wp-catalog-commerce' ),
			'saved'          => __( 'All changes are saved', 'wp-catalog-commerce' ),
			'saveError'      => __( 'Could not save. Check your internet connection and try again.', 'wp-catalog-commerce' ),
			'loading'        => __( 'Loading…', 'wp-catalog-commerce' ),
			'colDrag'        => __( 'Move', 'wp-catalog-commerce' ),
			'colImage'       => __( 'Image', 'wp-catalog-commerce' ),
			'colName'        => __( 'Dish name', 'wp-catalog-commerce' ),
			'colDesc'        => __( 'Description', 'wp-catalog-commerce' ),
			'colPrice'       => __( 'Price (kr)', 'wp-catalog-commerce' ),
			'colUnit'        => __( 'Price applies to', 'wp-catalog-commerce' ),
			'colAllergens'   => __( 'Allergens', 'wp-catalog-commerce' ),
			'allergenUrl'    => 'https://lovdata.no/dokument/SF/forskrift/2014-11-28-1497',
			'allergenLink'   => __( 'Read on Lovdata', 'wp-catalog-commerce' ),
			'newTab'         => __( '(opens in a new tab)', 'wp-catalog-commerce' ),
			'menuImage'      => __( 'Picture of the menu (when the menus are shown as pictures)', 'wp-catalog-commerce' ),
			'allergenHint'   => __( 'The 14 allergens required by EU Regulation 1169/2011.', 'wp-catalog-commerce' ),
			'colTags'        => __( 'Labels', 'wp-catalog-commerce' ),
			'colVisible'     => __( 'Visible', 'wp-catalog-commerce' ),
			'colActions'     => __( 'Actions', 'wp-catalog-commerce' ),
			'visible'        => __( 'Visible', 'wp-catalog-commerce' ),
			'hidden'         => __( 'Hidden', 'wp-catalog-commerce' ),
			'copy'           => __( 'Clone', 'wp-catalog-commerce' ),
			'delete'         => __( 'Delete', 'wp-catalog-commerce' ),
			'none'           => __( 'None', 'wp-catalog-commerce' ),
			'close'          => __( 'Close', 'wp-catalog-commerce' ),
			'save'           => __( 'Save', 'wp-catalog-commerce' ),
			'cancel'         => __( 'Cancel', 'wp-catalog-commerce' ),
			'confirmDelete'  => __( 'Delete “%s”? This cannot be undone. You can hide the dish instead.', 'wp-catalog-commerce' ),
			'confirmDelCat'  => __( 'Delete the category “%s”? The dishes in it are not deleted, they move up one level.', 'wp-catalog-commerce' ),
			'emptyList'      => __( 'No dishes here yet. Click “+ New dish” to add one.', 'wp-catalog-commerce' ),
			'noResults'      => __( 'No dishes match your search.', 'wp-catalog-commerce' ),
			'searchResults'  => __( 'Search results for “%s”', 'wp-catalog-commerce' ),
			'dragHint'       => __( 'Drag ⠿ to change the order, or onto a category on the left to move the dish.', 'wp-catalog-commerce' ),
			'priceGroup'     => __( 'Price group', 'wp-catalog-commerce' ),
			'usesGroup'      => __( 'Uses price group: %s', 'wp-catalog-commerce' ),
			'editDish'       => __( 'Edit dish', 'wp-catalog-commerce' ),
			'editCat'        => __( 'Edit category', 'wp-catalog-commerce' ),
			'name'           => __( 'Name', 'wp-catalog-commerce' ),
			'category'       => __( 'Category', 'wp-catalog-commerce' ),
			'parent'         => __( 'Place inside another category', 'wp-catalog-commerce' ),
			'topLevel'       => __( '— No, this is a main category —', 'wp-catalog-commerce' ),
			'parentHasKids'  => __( 'A category with subcategories stays a main category.', 'wp-catalog-commerce' ),
			'description'    => __( 'Description', 'wp-catalog-commerce' ),
			'ingredients'    => __( 'Ingredients', 'wp-catalog-commerce' ),
			'price'          => __( 'Price', 'wp-catalog-commerce' ),
			'priceChild'     => __( 'Child price (optional)', 'wp-catalog-commerce' ),
			'unit'           => __( 'Price applies to', 'wp-catalog-commerce' ),
			'priceFrom'      => __( 'Show as “from” price', 'wp-catalog-commerce' ),
			'minQty'         => __( 'Minimum quantity (e.g. at least 10 persons)', 'wp-catalog-commerce' ),
			'image'          => __( 'Image', 'wp-catalog-commerce' ),
			'chooseImage'    => __( 'Choose image', 'wp-catalog-commerce' ),
			'removeImage'    => __( 'Remove image', 'wp-catalog-commerce' ),
			'addPhoto'       => __( 'Add photo', 'wp-catalog-commerce' ),
			'advanced'       => __( 'Advanced settings', 'wp-catalog-commerce' ),
			'changeImage'    => __( 'Change photo', 'wp-catalog-commerce' ),
			'season'         => __( 'Season (optional) – the dish is shown only in this period', 'wp-catalog-commerce' ),
			'from'           => __( 'From', 'wp-catalog-commerce' ),
			'to'             => __( 'To', 'wp-catalog-commerce' ),
			'showOnSite'     => __( 'Show on the website', 'wp-catalog-commerce' ),
			'addons'         => __( 'Add-ons and extras', 'wp-catalog-commerce' ),
			'addonsHelp'     => __( 'The customer can tick these when the dish is chosen.', 'wp-catalog-commerce' ),
			'addonName'      => __( 'Name (e.g. Extra sauce)', 'wp-catalog-commerce' ),
			'addonPrice'     => __( 'Price', 'wp-catalog-commerce' ),
			'perUnit'        => __( 'per person/piece', 'wp-catalog-commerce' ),
			'perOrder'       => __( 'per order', 'wp-catalog-commerce' ),
			'addAddon'       => __( 'Add add-on', 'wp-catalog-commerce' ),
			'recommend'      => __( 'Recommend together with this one (upsell)', 'wp-catalog-commerce' ),
			'recommendHelp'  => __( 'When the customer chooses this one, we suggest these dishes.', 'wp-catalog-commerce' ),
			'recommendCat'   => __( 'Recommend when the customer chooses something from this category', 'wp-catalog-commerce' ),
			'filter'         => __( 'Search…', 'wp-catalog-commerce' ),
			'inMenus'        => __( 'Shown in these menus', 'wp-catalog-commerce' ),
			'noMenus'        => __( 'You have no menus yet. Create one under “Menus”.', 'wp-catalog-commerce' ),
			'history'        => __( 'Price history', 'wp-catalog-commerce' ),
			'noHistory'      => __( 'No price changes recorded.', 'wp-catalog-commerce' ),
			'schedule'       => __( 'Schedule a new price', 'wp-catalog-commerce' ),
			'scheduleHelp'   => __( 'The price changes automatically on the chosen date and time.', 'wp-catalog-commerce' ),
			'newPrice'       => __( 'New price', 'wp-catalog-commerce' ),
			'date'           => __( 'Date', 'wp-catalog-commerce' ),
			'time'           => __( 'Time', 'wp-catalog-commerce' ),
			'planned'        => __( 'Scheduled changes', 'wp-catalog-commerce' ),
			'who'            => __( 'Changed by', 'wp-catalog-commerce' ),
			'old'            => __( 'Before', 'wp-catalog-commerce' ),
			'new'            => __( 'After', 'wp-catalog-commerce' ),
			'source'         => __( 'How', 'wp-catalog-commerce' ),
			'scheduled'      => __( 'The price change is scheduled.', 'wp-catalog-commerce' ),
			'preview'        => __( 'Preview menu', 'wp-catalog-commerce' ),
			'groupNone'      => __( '— Own price —', 'wp-catalog-commerce' ),
			'groupHelp'      => __( 'Dishes in a price group share one price. Groups are edited under “Prices”.', 'wp-catalog-commerce' ),
			'moved'          => __( 'The dish has been moved to “%s”.', 'wp-catalog-commerce' ),
			'dishes'         => __( 'dishes', 'wp-catalog-commerce' ),
			'hiddenTag'      => __( 'hidden', 'wp-catalog-commerce' ),
			// Menu window (menus page).
			'newMenu'        => __( 'New menu', 'wp-catalog-commerce' ),
			/* translators: %s: menu */
			'editMenu'       => __( 'Edit menu: %s', 'wp-catalog-commerce' ),
			'menuStatusHint' => __( 'When it is off, the menu is not shown on the website.', 'wp-catalog-commerce' ),
			'menuName'       => __( 'Menu name', 'wp-catalog-commerce' ),
			'menuExample'    => __( 'E.g. Confirmation menu', 'wp-catalog-commerce' ),
			'menuIntro'      => __( 'Short text shown above the menu (optional)', 'wp-catalog-commerce' ),
			'insideMenu'     => __( 'Show inside the menu', 'wp-catalog-commerce' ),
			'ownMenu'        => __( '— No, a menu of its own —', 'wp-catalog-commerce' ),
			'insideMenuHint' => __( 'E.g. complex breakfasts inside the menu “Breakfasts”: they are shown under its own dishes.', 'wp-catalog-commerce' ),
			'insideMenuHasKids' => __( 'Other menus are shown inside this menu, so it stays a menu of its own.', 'wp-catalog-commerce' ),
			'complexHasKids' => __( 'Other menus are shown inside this menu, so it cannot be a complex menu.', 'wp-catalog-commerce' ),
			'complexMenu'    => __( 'Complex menu', 'wp-catalog-commerce' ),
			'complexHint'    => __( 'One set of dishes for a price per person. On the website the dishes are one list, without categories and own prices.', 'wp-catalog-commerce' ),
			'pricePerson'    => __( 'Price per person', 'wp-catalog-commerce' ),
			'pricePerChild'  => __( 'Price per child (optional)', 'wp-catalog-commerce' ),
			'minPersons'     => __( 'Minimum number of persons (0 = no limit)', 'wp-catalog-commerce' ),
			'menuDishes'     => __( 'Which dishes are included?', 'wp-catalog-commerce' ),
			'menuDishesHint' => __( 'Tick the dishes. An own price applies in this menu only.', 'wp-catalog-commerce' ),
			'findDish'       => __( 'Find dish…', 'wp-catalog-commerce' ),
			'noDishesYet'    => __( 'You have no dishes yet.', 'wp-catalog-commerce' ),
			'addDishes'      => __( 'Add dishes', 'wp-catalog-commerce' ),
			'ownPrice'       => __( 'Own price', 'wp-catalog-commerce' ),
			'ownPriceLabel'  => __( 'Own price in this menu', 'wp-catalog-commerce' ),
			'menuSeason'     => __( 'Season (optional)', 'wp-catalog-commerce' ),
			'seasonHint'     => __( 'E.g. a Christmas menu. Leave empty to show it all year.', 'wp-catalog-commerce' ),
			'fromDate'       => __( 'From date', 'wp-catalog-commerce' ),
			'toDate'         => __( 'To date', 'wp-catalog-commerce' ),
			'saveMenu'       => __( 'Save menu', 'wp-catalog-commerce' ),
			'menuNotFound'   => __( 'Menu not found.', 'wp-catalog-commerce' ),
			/* translators: %s: menu */
			'confirmDelMenu' => __( 'Delete the menu “%s”? The dishes are not deleted.', 'wp-catalog-commerce' ),
			'exportExcel'    => __( 'Export to Excel', 'wp-catalog-commerce' ),
			'importExcel'    => __( 'Import from Excel', 'wp-catalog-commerce' ),
			'saveFirst'      => __( 'Save the changes first', 'wp-catalog-commerce' ),
			'loseChanges'    => __( 'The changes in the menu are not saved and will be lost. Continue?', 'wp-catalog-commerce' ),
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
			'saved'          => __( 'The changes are saved.', 'wp-catalog-commerce' ),
			'deleted'        => __( 'Deleted.', 'wp-catalog-commerce' ),
			'copied'         => __( 'The copy has been made. It is saved as a draft.', 'wp-catalog-commerce' ),
			'applied'        => __( 'The prices have been changed.', 'wp-catalog-commerce' ),
			'scheduled'      => __( 'The price change is scheduled and will happen automatically.', 'wp-catalog-commerce' ),
			'cancelled'      => __( 'The scheduled change has been cancelled.', 'wp-catalog-commerce' ),
			'invalid'        => __( 'Something is missing. Check the fields and try again.', 'wp-catalog-commerce' ),
			'past'           => __( 'The time for a scheduled change must be in the future.', 'wp-catalog-commerce' ),
			'nochange'       => __( 'No prices were changed.', 'wp-catalog-commerce' ),
			'fieldadded'     => __( 'The settings are saved. The field “Order” has been added to the order form – you can rename or move it in WPForms.', 'wp-catalog-commerce' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			$type = in_array( $msg, array( 'invalid', 'past', 'nochange' ), true ) ? 'error' : 'success';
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
			wp_die( esc_html__( 'You do not have access.', 'wp-catalog-commerce' ) );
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
			<h1 class="cmm-h1"><?php esc_html_e( 'Dishes and categories', 'wp-catalog-commerce' ); ?></h1>
			<div class="cmm-start" id="cmm-start"<?php echo $start ? '' : ' hidden'; ?>>
				<span class="dashicons dashicons-food cmm-start__icon" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Start with your first category', 'wp-catalog-commerce' ); ?></h2>
				<p><?php esc_html_e( 'Categories are the sections of your menu, e.g. “Coffee” or “Breakfast”. Create the first one.', 'wp-catalog-commerce' ); ?></p>
				<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-start-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Create a menu category', 'wp-catalog-commerce' ); ?></button>
			</div>
			<p class="cmm-lead" id="cmm-lead"<?php echo $start ? ' hidden' : ''; ?>><?php esc_html_e( 'Click a dish to see and change all its details.', 'wp-catalog-commerce' ); ?></p>
			<div id="cmm-app" class="cmm-app"<?php echo $start ? ' hidden' : ''; ?>>
				<div class="cmm-toolbar">
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-add-dish"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New dish', 'wp-catalog-commerce' ); ?></button>
					<span class="cmm-status" id="cmm-status" aria-live="polite"></span>
					<form class="cmm-searchbox" id="cmm-search-form" role="search">
						<label class="screen-reader-text" for="cmm-search"><?php esc_html_e( 'Search the whole menu', 'wp-catalog-commerce' ); ?></label>
						<input type="search" id="cmm-search" class="cmm-search" placeholder="<?php esc_attr_e( 'Search the whole menu…', 'wp-catalog-commerce' ); ?>">
						<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big cmm-searchbox__btn"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Search', 'wp-catalog-commerce' ); ?></button>
					</form>
				</div>
				<div class="cmm-layout">
					<aside class="cmm-cats">
						<h2><?php esc_html_e( 'Categories', 'wp-catalog-commerce' ); ?></h2>
						<div id="cmm-cat-tree" class="cmm-cat-tree"><?php esc_html_e( 'Loading…', 'wp-catalog-commerce' ); ?></div>
						<button type="button" class="cmm-btn cmm-btn--block" id="cmm-add-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New category', 'wp-catalog-commerce' ); ?></button>
					</aside>
					<main class="cmm-grid-wrap">
						<div class="cmm-grid-head">
							<h2 id="cmm-grid-title"></h2>
							<button type="button" class="cmm-btn" id="cmm-edit-cat" hidden><?php esc_html_e( 'Edit category', 'wp-catalog-commerce' ); ?></button>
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
			<h1 class="cmm-h1"><?php esc_html_e( 'Menus', 'wp-catalog-commerce' ); ?></h1>
			<?php self::notice(); ?>
			<?php if ( ! $menus ) : ?>
				<?php // Nothing yet: one start block in the middle, like the first category on the dishes page. ?>
				<div class="cmm-start">
					<span class="dashicons dashicons-media-document cmm-start__icon" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'Create your first menu', 'wp-catalog-commerce' ); ?></h2>
					<p><?php esc_html_e( 'A menu is what visitors see on your website. One dish can be in several menus.', 'wp-catalog-commerce' ); ?></p>
					<a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>" data-menu-open="0"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'wp-catalog-commerce' ); ?></a>
					<?php if ( ! CMM_DB::dishes() ) : ?>
						<p class="cmm-start__note">
							<?php esc_html_e( 'You have no dishes yet.', 'wp-catalog-commerce' ); ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm' ) ); ?>"><?php esc_html_e( 'Add dishes first', 'wp-catalog-commerce' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			<?php else : ?>
			<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>" data-menu-open="0"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'wp-catalog-commerce' ); ?></a></p>
			<div class="cmm-menu-cards">
				<?php foreach ( $menus as $m ) : ?>
					<?php
					$edit  = admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $m['id'] );
					$act   = static function ( $do ) use ( $m ) {
						return wp_nonce_url( admin_url( 'admin-post.php?action=cmm_menu_action&do=' . $do . '&menu=' . $m['id'] ), 'cmm_menu_action' );
					};
					$count = isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0;
					?>
					<div class="cmm-card cmm-menu-card">
						<div class="cmm-menu-card__head">
							<h2><?php echo esc_html( $m['name'] ); ?></h2>
							<span class="cmm-menu-card__pills">
								<?php if ( 'fixed' === $m['menu_type'] ) : ?>
									<span class="cmm-pill cmm-pill--complex"><?php esc_html_e( 'Complex', 'wp-catalog-commerce' ); ?></span>
								<?php endif; ?>
								<span class="cmm-pill cmm-pill--<?php echo esc_attr( $m['status'] ); ?>"><?php echo 'published' === $m['status'] ? esc_html__( 'Published', 'wp-catalog-commerce' ) : esc_html__( 'Draft', 'wp-catalog-commerce' ); ?></span>
							</span>
						</div>
						<?php self::menu_thumbnail( $m ); ?>
						<p class="cmm-menu-card__facts">
							<?php
							$facts = array(
								sprintf( /* translators: %d: count */ _n( '%d dish', '%d dishes', $count, 'wp-catalog-commerce' ), $count ),
								$m['ordering'] ? __( 'Ordering: on', 'wp-catalog-commerce' ) : __( 'Ordering: off', 'wp-catalog-commerce' ),
							);
							if ( $m['active_from'] || $m['active_to'] ) {
								$facts[] = CMM_Quote::season_text( $m );
							}
							// Menus inside menus (“Breakfasts” → “Classic breakfast”).
							if ( $m['parent_id'] && isset( $names[ $m['parent_id'] ] ) ) {
								/* translators: %s: menu name */
								$facts[] = sprintf( __( 'Inside: %s', 'wp-catalog-commerce' ), $names[ $m['parent_id'] ] );
							}
							if ( ! empty( $kids[ $m['id'] ] ) ) {
								/* translators: %s: menu names */
								$facts[] = sprintf( __( 'Contains: %s', 'wp-catalog-commerce' ), implode( ', ', $kids[ $m['id'] ] ) );
							}
							echo esc_html( implode( ' · ', $facts ) );
							?>
						</p>
						<div class="cmm-menu-card__actions cmm-row-actions">
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( $act( 'copy' ) ); ?>"><?php esc_html_e( 'Clone', 'wp-catalog-commerce' ); ?></a>
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( $edit ); ?>" data-menu-open="<?php echo esc_attr( $m['id'] ); ?>"><?php esc_html_e( 'Edit', 'wp-catalog-commerce' ); ?></a>
							<a class="cmm-btn cmm-btn--small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_export&menu=' . $m['id'] ), 'cmm_export' ) ); ?>" title="<?php esc_attr_e( 'Download this menu as a file for Excel', 'wp-catalog-commerce' ); ?>">Excel</a>
							<a class="cmm-btn cmm-btn--small cmm-btn--danger" href="<?php echo esc_url( $act( 'delete' ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( /* translators: %s: menu */ __( 'Delete the menu “%s”? The dishes are not deleted.', 'wp-catalog-commerce' ), $m['name'] ) ); ?>"><?php esc_html_e( 'Delete', 'wp-catalog-commerce' ); ?></a>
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
					<button type="button" class="cmm-btn" data-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><?php esc_html_e( 'Close', 'wp-catalog-commerce' ); ?></button>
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
			echo '<p class="cmm-thumb__empty">' . esc_html__( 'No dishes in this menu yet. Click “Edit” to choose them.', 'wp-catalog-commerce' ) . '</p>';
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
	 * Settings → General: how to show a menu on the website, with the
	 * shortcode of each menu and the options for whoever builds the site.
	 */
	protected static function shortcode_help() {
		$menus = CMM_DB::menus();
		?>
		<div class="cmm-card">
			<h3><?php esc_html_e( 'How do I show a menu on the website?', 'wp-catalog-commerce' ); ?></h3>
			<p><?php esc_html_e( 'Paste the shortcode on the page where the menu should be (in WPBakery: a “Text Block”).', 'wp-catalog-commerce' ); ?></p>
			<?php if ( $menus ) : ?>
				<table class="widefat striped cmm-shortcodes">
					<tbody>
						<?php foreach ( $menus as $m ) : ?>
							<?php $code = '[catalog_commerce id="' . (int) $m['id'] . '"]'; ?>
							<tr>
								<td><?php echo esc_html( $m['name'] ); ?></td>
								<td><code><?php echo esc_html( $code ); ?></code></td>
								<td><button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy="<?php echo esc_attr( $code ); ?>"><?php esc_html_e( 'Copy', 'wp-catalog-commerce' ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="cmm-hint"><?php esc_html_e( 'You have no menus yet.', 'wp-catalog-commerce' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus' ) ); ?>"><?php esc_html_e( 'Create a menu', 'wp-catalog-commerce' ); ?></a></p>
			<?php endif; ?>
			<details class="cmm-help">
				<summary><?php esc_html_e( 'Extra options for the shortcode', 'wp-catalog-commerce' ); ?></summary>
				<table class="widefat striped">
					<tbody>
						<tr><td><code>[catalog_commerce]</code></td><td><?php esc_html_e( 'All menus shown on the website', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>[catalog_commerce id="1"]</code></td><td><?php esc_html_e( 'Default view', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>layout="grid"</code></td><td><?php esc_html_e( 'Cards with images in a grid', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>layout="list"</code></td><td><?php esc_html_e( 'Classic list', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>layout="compact"</code></td><td><?php esc_html_e( 'Compact list without images', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>images="no"</code></td><td><?php esc_html_e( 'Hide images', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>search="no" filters="no" nav="no"</code></td><td><?php esc_html_e( 'Hide search, filters or the category menu', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>order="no"</code></td><td><?php esc_html_e( 'Show the menu without ordering', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>print="yes"</code></td><td><?php esc_html_e( 'Show a print/PDF link to customers', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>menus="tabs"</code> / <code>menus="images"</code></td><td><?php esc_html_e( 'Several menus: choose a menu with tabs or with pictures', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>title="no"</code></td><td><?php esc_html_e( 'Hide the menu name', 'wp-catalog-commerce' ); ?></td></tr>
					</tbody>
				</table>
			</details>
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
				__( 'Orders come in through the form “%1$s” on the page %2$s.', 'wp-catalog-commerce' ),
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
	 * TODO (revisit later): the block "Minimum, discounts and child prices"
	 * (minimum order amount, volume discounts, child prices, the "Goes well
	 * with" switch) is not shown anywhere for now. The settings and the price
	 * logic stay; saved values are kept (CMM_REST::menu_save()). It could go
	 * here, per menu.
	 */
	protected static function order_setup_section() {
		$tabs = array(
			'cart' => __( 'Cart', 'wp-catalog-commerce' ),
			'icon' => __( 'Icon', 'wp-catalog-commerce' ),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Ordering on the website', 'wp-catalog-commerce' ); ?>" data-remember="ordering">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-sub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-cart" role="tabpanel" aria-labelledby="cmm-sub-cart" data-sub="cart">
			<?php self::cart_tab(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-icon" role="tabpanel" aria-labelledby="cmm-sub-icon" data-sub="icon" hidden>
			<?php self::icon_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Ordering → Cart: how the cart opens, its shortcodes, the order form.
	 */
	protected static function cart_tab() {
		$s    = cmm_settings();
		$form = CMM_WPForms::available() ? CMM_WPForms::order_form() : null;
		?>
		<div class="cmm-card">
			<h3><?php esc_html_e( 'How the cart opens', 'wp-catalog-commerce' ); ?></h3>
			<p class="cmm-field"><label for="cmm-cart-click"><?php esc_html_e( 'Click on the cart icon or button', 'wp-catalog-commerce' ); ?></label>
				<select id="cmm-cart-click" name="s[cart_click]">
					<option value="panel" <?php selected( 'panel', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart at the side of the page', 'wp-catalog-commerce' ); ?></option>
					<option value="modal" <?php selected( 'modal', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart in a window', 'wp-catalog-commerce' ); ?></option>
					<option value="page" <?php selected( 'page', $s['cart_click'] ); ?>><?php esc_html_e( 'Goes to a page', 'wp-catalog-commerce' ); ?></option>
				</select>
			</p>
			<div class="cmm-cart-pagefield"<?php echo 'page' === $s['cart_click'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'Put [cmm_cart] on that page. For the order form there are two ways: “In the cart, as a second step” (below), or put the order form on the same page – then it is filled in while the customer chooses, and “Continue to order” is not needed.', 'wp-catalog-commerce' ); ?>
				<p class="cmm-field"><span class="cmm-label-row"><label for="cmm-cart-page"><?php esc_html_e( 'Page', 'wp-catalog-commerce' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 's[cart_page_id]',
							'id'                => 'cmm-cart-page',
							'selected'          => (int) $s['cart_page_id'],
							'show_option_none'  => __( '— Choose a page —', 'wp-catalog-commerce' ),
							'option_none_value' => '0',
						)
					);
					?>
				</p>
				<?php if ( 'page' === $s['cart_click'] && ! CMM_Cart::cart_page_url() ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose a published page. Until then the cart opens at the side of the page.', 'wp-catalog-commerce' ); ?></p></div>
				<?php endif; ?>
			</div>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Look of the cart', 'wp-catalog-commerce' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'The name of the cart and all its texts: Settings → Texts.', 'wp-catalog-commerce' ); ?></p>
			<p class="cmm-field__label"><strong><?php esc_html_e( 'Show in the cart', 'wp-catalog-commerce' ); ?></strong></p>
			<?php foreach ( CMM_Cart::parts() as $p => $label ) : ?>
				<?php if ( 'note' === $p ) : ?>
					<?php $tip = __( 'Under “Continue to order”. Its text: Settings → Texts. Keep a sentence that the order is not binding until you confirm it.', 'wp-catalog-commerce' ); ?>
					<div class="cmm-choice-row">
						<label class="cmm-choice"><input type="checkbox" name="s[cart_show_note]" value="1" <?php checked( ! empty( $s['cart_show_note'] ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				<?php else : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[cart_show_<?php echo esc_attr( $p ); ?>]" value="1" <?php checked( ! empty( $s[ 'cart_show_' . $p ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'The cart on a page', 'wp-catalog-commerce' ); ?></h3>
			<table class="widefat striped cmm-shortcodes">
				<tbody>
					<tr><td><code>[cmm_cart]</code></td><td><?php esc_html_e( 'The whole cart in the place of the shortcode', 'wp-catalog-commerce' ); ?></td><td><button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy="[cmm_cart]"><?php esc_html_e( 'Copy', 'wp-catalog-commerce' ); ?></button></td></tr>
					<tr><td><code>[cmm_cart_button]</code></td><td><?php esc_html_e( 'Button “Cart” with the number of dishes and the sum, in the place of the shortcode', 'wp-catalog-commerce' ); ?></td><td><button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy="[cmm_cart_button]"><?php esc_html_e( 'Copy', 'wp-catalog-commerce' ); ?></button></td></tr>
					<tr><td><code>[cmm_cart_button float="yes"]</code></td><td><?php esc_html_e( 'The same button at the bottom of the screen; it appears when something is in the cart', 'wp-catalog-commerce' ); ?></td><td><button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy='[cmm_cart_button float="yes"]'><?php esc_html_e( 'Copy', 'wp-catalog-commerce' ); ?></button></td></tr>
				</tbody>
			</table>
		</div>

		<div class="cmm-card cmm-orderset">
			<h3><?php esc_html_e( 'Order form', 'wp-catalog-commerce' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( '“Continue to order” in the cart opens your order form with the chosen dishes already filled in.', 'wp-catalog-commerce' ); ?></p>
			<?php if ( ! CMM_WPForms::available() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'WPForms is not active. Activate WPForms to use ordering.', 'wp-catalog-commerce' ); ?></p></div>
			<?php else : ?>
				<?php $forms = CMM_WPForms::forms(); ?>
				<div class="cmm-row">
					<p class="cmm-field"><label for="cmm-order-form"><?php esc_html_e( 'Order form', 'wp-catalog-commerce' ); ?></label>
						<select id="cmm-order-form" name="s[order_form_id]">
							<option value="0"><?php esc_html_e( '— Choose a form —', 'wp-catalog-commerce' ); ?></option>
							<?php foreach ( $forms as $fid => $title ) : ?>
								<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( (int) $fid, (int) $s['order_form_id'] ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'Where the form opens', 'wp-catalog-commerce' ); ?></legend>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="page" <?php checked( 'cart' !== $s['order_form_place'] ); ?>> <?php esc_html_e( 'On its own page (the page where the form is placed)', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="cart" <?php checked( 'cart', $s['order_form_place'] ); ?>> <?php esc_html_e( 'In the cart, as a second step', 'wp-catalog-commerce' ); ?></label>
				</fieldset>

				<?php if ( ! $form ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose the order form and save. Until then customers cannot send the order.', 'wp-catalog-commerce' ); ?></p></div>
				<?php elseif ( ! $form['field_id'] ) : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The form “%s” has no field for the order yet.', 'wp-catalog-commerce' ), $form['title'] ) ); ?></p>
						<p><?php esc_html_e( 'Click “Save settings”: the field is added by itself. If it does not work, add a paragraph text field in WPForms with the smart tag “Menu: order summary” as its default value.', 'wp-catalog-commerce' ); ?></p>
					</div>
				<?php elseif ( 'cart' === $s['order_form_place'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'Ready: the form “%s” opens in the cart after “Continue to order”.', 'wp-catalog-commerce' ), $form['title'] ) ); ?></p></div>
					<?php if ( ! $form['ajax'] ) : ?>
						<p class="cmm-hint"><?php esc_html_e( 'Tip: turn on “Enable AJAX form submission” in the settings of the form in WPForms. Then the thank-you message appears in the cart without reloading the page.', 'wp-catalog-commerce' ); ?></p>
					<?php endif; ?>
				<?php elseif ( $form['page_id'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo self::order_form_text( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses(). ?></p></div>
				<?php else : ?>
					<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The order form “%s” is not on a published page yet.', 'wp-catalog-commerce' ), $form['title'] ) ); ?></p></div>
				<?php endif; ?>
				<?php if ( $form ) : ?>
					<p class="cmm-hint"><?php esc_html_e( 'The order goes into the field “Order” of the form, the e-mail and WPForms → Entries. Other forms on the website are not changed.', 'wp-catalog-commerce' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>		<?php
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
			<button type="button" class="cmm-tile__btn" data-pick="choose" aria-label="<?php echo esc_attr( $url ? __( 'Change photo', 'wp-catalog-commerce' ) : __( 'Add photo', 'wp-catalog-commerce' ) ); ?>">
				<span class="cmm-image-preview"><?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" alt=""><?php endif; ?></span>
				<span class="cmm-tile__empty" aria-hidden="true">
					<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>
					<span class="cmm-tile__label"><?php esc_html_e( 'Add photo', 'wp-catalog-commerce' ); ?></span>
				</span>
				<span class="cmm-tile__change" aria-hidden="true"><?php esc_html_e( 'Change photo', 'wp-catalog-commerce' ); ?></span>
			</button>
			<button type="button" class="cmm-tile__remove" data-pick="remove" aria-label="<?php echo esc_attr( $remove ); ?>" title="<?php echo esc_attr( $remove ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<input type="hidden" class="cmm-tilepicker__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) ( $url ? $id : 0 ); ?>">
		</div>
		<?php
	}

	/**
	 * Settings → Ordering → Icon: how the cart icon looks and where to put it.
	 */
	protected static function icon_tab() {
		$s    = cmm_settings();
		$img  = (int) $s['cart_icon_img'];
		$url  = $img ? wp_get_attachment_image_url( $img, 'medium' ) : '';
		$size = (int) $s['cart_icon_size'];
		?>
		<div class="cmm-card cmm-cartset">
			<h3><?php esc_html_e( 'How the icon looks', 'wp-catalog-commerce' ); ?></h3>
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
					<?php self::image_tile( 's[cart_icon_img]', $img, (string) $url, __( 'Back to the standard icon', 'wp-catalog-commerce' ) ); ?>
					<p class="cmm-hint"><?php esc_html_e( 'A square PNG with a transparent background works best.', 'wp-catalog-commerce' ); ?></p>
				</div>
			</div>
			<div class="cmm-row">
				<p class="cmm-field"><label for="cmm-cart-icon-view"><?php esc_html_e( 'What to show', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-cart-icon-view" name="s[cart_icon_view]">
						<?php foreach ( CMM_Cart::icon_views() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['cart_icon_view'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="cmm-field cmm-cartset__textfield"><label for="cmm-cart-icon-text"><?php esc_html_e( 'Text', 'wp-catalog-commerce' ); ?></label>
					<input type="text" id="cmm-cart-icon-text" name="s[cart_icon_text]" value="<?php echo esc_attr( $s['cart_icon_text'] ); ?>" placeholder="<?php esc_attr_e( 'Cart', 'wp-catalog-commerce' ); ?>" data-default="<?php esc_attr_e( 'Cart', 'wp-catalog-commerce' ); ?>">
				</p>
			</div>
			<div class="cmm-row">
				<p class="cmm-field cmm-cartset__sizefield"><label for="cmm-cart-icon-size"><?php esc_html_e( 'Size (px)', 'wp-catalog-commerce' ); ?></label>
					<input type="number" id="cmm-cart-icon-size" name="s[cart_icon_size]" min="14" max="64" step="1" value="<?php echo (int) $size; ?>" class="small-text">
				</p>
				<p class="cmm-field"><label for="cmm-cart-icon-show"><?php esc_html_e( 'Next to the icon or text', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-cart-icon-show" name="s[cart_icon_show]">
						<?php foreach ( CMM_Cart::icon_shows() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['cart_icon_show'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Where to show it', 'wp-catalog-commerce' ); ?></h3>
			<table class="widefat striped cmm-shortcodes">
				<tbody>
					<tr><td><code>[cmm_cart_icon]</code></td><td><?php esc_html_e( 'The cart icon or text as set above, anywhere', 'wp-catalog-commerce' ); ?></td><td><button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy="[cmm_cart_icon]"><?php esc_html_e( 'Copy', 'wp-catalog-commerce' ); ?></button></td></tr>
				</tbody>
			</table>
			<p><strong><?php esc_html_e( 'Cart in the menu of the website (Appearance → Menus)', 'wp-catalog-commerce' ); ?></strong></p>
			<ul class="cmm-steps">
				<li><?php esc_html_e( 'Add a “Custom link” with the shortcode as its name, e.g. [cmm_cart_icon] (link: #).', 'wp-catalog-commerce' ); ?></li>
				<li><?php esc_html_e( 'With “What to show: Text” it looks like a normal menu item.', 'wp-catalog-commerce' ); ?></li>
			</ul>
			<details class="cmm-help">
				<summary><?php esc_html_e( 'Only for one icon', 'wp-catalog-commerce' ); ?></summary>
				<table class="widefat striped">
					<tbody>
						<tr><td><code>view="icon|text|both" text="Kurv"</code></td><td><?php esc_html_e( 'Only for this icon: icon, text or both, and its text', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>show="count|total|both|none"</code></td><td><?php esc_html_e( 'Only for this icon: what is shown next to it', 'wp-catalog-commerce' ); ?></td></tr>
						<tr><td><code>size="28"</code></td><td><?php esc_html_e( 'Only for this icon: size in px', 'wp-catalog-commerce' ); ?></td></tr>
					</tbody>
				</table>
			</details>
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
				$site[ $o ] = __( $o, 'wp-catalog-commerce' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the plugin's own texts.
			}
		}
		CMM_I18n::load( CMM_I18n::locale( 'admin' ) );
		?>
		<input type="hidden" name="cmm_texts_sent" value="1">
		<div class="cmm-card cmm-texts__intro">
			<p><?php esc_html_e( 'The texts your customers see on the website. Write your own text, or leave the field empty for the standard one (shown in grey).', 'wp-catalog-commerce' ); ?></p>
			<p class="cmm-field"><label for="cmm-texts-find" class="screen-reader-text"><?php esc_html_e( 'Find a text', 'wp-catalog-commerce' ); ?></label>
				<input type="search" id="cmm-texts-find" class="regular-text cmm-texts__find" placeholder="<?php esc_attr_e( 'Find a text…', 'wp-catalog-commerce' ); ?>" autocomplete="off">
			</p>
			<p class="cmm-hint cmm-texts__none" hidden><?php esc_html_e( 'No text found.', 'wp-catalog-commerce' ); ?></p>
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
								<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( __( $o, 'wp-catalog-commerce' ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText ?></label></th>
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
		$id   = absint( isset( $_GET['menu'] ) ? $_GET['menu'] : 0 );
		$do   = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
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

	public static function page_prices() {
		$uid     = get_current_user_id();
		$pending = get_transient( 'cmm_bulk_preview_' . $uid );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$show_preview = isset( $_GET['preview'] ) && is_array( $pending );
		$tree         = CMM_DB::category_tree();
		$menus        = CMM_DB::menus();
		$groups       = CMM_DB::price_groups();
		$units        = cmm_units();
		$now          = cmm_now();
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Prices', 'wp-catalog-commerce' ); ?></h1>
			<?php self::notice(); ?>

			<?php if ( $show_preview ) : ?>
				<?php $rows = CMM_Prices::preview( $pending['scope'], $pending['mode'], $pending['value'], $pending['rounding'], $pending['apply_child'] ); ?>
				<div class="cmm-card cmm-card--highlight">
					<h2><?php esc_html_e( 'Check the change before you confirm', 'wp-catalog-commerce' ); ?></h2>
					<p class="cmm-lead">
						<?php echo esc_html( CMM_Prices::scope_label( $pending['scope'] ) . ' · ' . CMM_Prices::describe( $pending ) . ' · ' . CMM_Prices::roundings()[ $pending['rounding'] ] ); ?>
						<?php if ( $pending['when'] ) : ?>
							<br><strong><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Happens automatically: %s', 'wp-catalog-commerce' ), mysql2date( 'd.m.Y H:i', $pending['when'] . ':00' ) ) ); ?></strong>
						<?php else : ?>
							<br><strong><?php esc_html_e( 'Happens as soon as you confirm.', 'wp-catalog-commerce' ); ?></strong>
						<?php endif; ?>
					</p>
					<?php if ( ! $rows ) : ?>
						<p><?php esc_html_e( 'No dishes with a price were found in the selection.', 'wp-catalog-commerce' ); ?></p>
					<?php else : ?>
						<div class="cmm-table-scroll">
						<table class="widefat striped cmm-table">
							<thead><tr><th><?php esc_html_e( 'Dish', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Price now', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'New price', 'wp-catalog-commerce' ); ?></th><?php if ( $pending['apply_child'] ) : ?><th><?php esc_html_e( 'Child price now', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'New child price', 'wp-catalog-commerce' ); ?></th><?php endif; ?></tr></thead>
							<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( $r['name'] ); ?><?php echo $r['group'] ? ' <em>(' . esc_html__( 'uses a price group – not changed here', 'wp-catalog-commerce' ) . ')</em>' : ''; ?></td>
									<td><?php echo null === $r['old'] ? '–' : esc_html( cmm_money( $r['old'] ) ); ?></td>
									<td><strong><?php echo null === $r['new'] ? '–' : esc_html( cmm_money( $r['new'] ) ); ?></strong></td>
									<?php if ( $pending['apply_child'] ) : ?>
										<td><?php echo null === $r['old_child'] ? '–' : esc_html( cmm_money( $r['old_child'] ) ); ?></td>
										<td><?php echo null === $r['new_child'] ? '–' : esc_html( cmm_money( $r['new_child'] ) ); ?></td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						</div>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-actions">
						<?php wp_nonce_field( 'cmm_bulk_prices' ); ?>
						<input type="hidden" name="action" value="cmm_bulk_prices">
						<input type="hidden" name="step" value="apply">
						<?php if ( $rows ) : ?>
							<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php echo $pending['when'] ? esc_html__( 'Confirm and schedule', 'wp-catalog-commerce' ) : esc_html__( 'Confirm and change the prices now', 'wp-catalog-commerce' ); ?></button>
						<?php endif; ?>
						<a class="cmm-btn cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-prices' ) ); ?>"><?php esc_html_e( 'Cancel', 'wp-catalog-commerce' ); ?></a>
					</form>
				</div>
			<?php endif; ?>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Change many prices at once', 'wp-catalog-commerce' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form">
					<?php wp_nonce_field( 'cmm_bulk_prices' ); ?>
					<input type="hidden" name="action" value="cmm_bulk_prices">
					<input type="hidden" name="step" value="preview">

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">1</span> <?php esc_html_e( 'Which dishes?', 'wp-catalog-commerce' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="scope" value="all" checked> <?php esc_html_e( 'All dishes', 'wp-catalog-commerce' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="scope" value="category"> <?php esc_html_e( 'Dishes in the category', 'wp-catalog-commerce' ); ?>
							<select name="scope_category">
								<?php foreach ( $tree as $c ) : ?>
									<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( str_repeat( '— ', $c['depth'] ) . $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="cmm-choice"><input type="radio" name="scope" value="menu"> <?php esc_html_e( 'Dishes in the menu', 'wp-catalog-commerce' ); ?>
							<select name="scope_menu">
								<?php foreach ( $menus as $m ) : ?>
									<option value="<?php echo esc_attr( $m['id'] ); ?>"><?php echo esc_html( $m['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">2</span> <?php esc_html_e( 'How much?', 'wp-catalog-commerce' ); ?></legend>
						<div class="cmm-inline">
							<select name="direction">
								<option value="up"><?php esc_html_e( 'Raise prices by', 'wp-catalog-commerce' ); ?></option>
								<option value="down"><?php esc_html_e( 'Lower prices by', 'wp-catalog-commerce' ); ?></option>
								<option value="set"><?php esc_html_e( 'Set the price to', 'wp-catalog-commerce' ); ?></option>
							</select>
							<input type="text" inputmode="decimal" name="value" class="small-text cmm-input-big" required placeholder="10">
							<select name="unit">
								<option value="percent"><?php esc_html_e( 'percent (%)', 'wp-catalog-commerce' ); ?></option>
								<option value="amount"><?php esc_html_e( 'kroner (kr)', 'wp-catalog-commerce' ); ?></option>
							</select>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Rounding', 'wp-catalog-commerce' ); ?></label>
							<select name="rounding">
								<?php foreach ( CMM_Prices::roundings() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'whole', $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<label class="cmm-choice"><input type="checkbox" name="apply_child" value="1" checked> <?php esc_html_e( 'Also change child prices', 'wp-catalog-commerce' ); ?></label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">3</span> <?php esc_html_e( 'When?', 'wp-catalog-commerce' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="when" value="now" checked data-toggle="cmm-when" data-show="0"> <?php esc_html_e( 'Right away', 'wp-catalog-commerce' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="when" value="later" data-toggle="cmm-when" data-show="1"> <?php esc_html_e( 'Schedule for a specific date and time', 'wp-catalog-commerce' ); ?></label>
						<div class="cmm-row" id="cmm-when" hidden>
							<p class="cmm-field"><label><?php esc_html_e( 'Date', 'wp-catalog-commerce' ); ?></label><input type="date" name="date" min="<?php echo esc_attr( $now->format( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $now->modify( '+1 day' )->format( 'Y-m-d' ) ); ?>"></p>
							<p class="cmm-field"><label><?php esc_html_e( 'Time', 'wp-catalog-commerce' ); ?></label><input type="time" name="time" value="00:00"></p>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Note (shown in the price history, optional)', 'wp-catalog-commerce' ); ?></label><input type="text" name="note" class="regular-text" placeholder="<?php esc_attr_e( 'E.g. Price adjustment 2027', 'wp-catalog-commerce' ); ?>"></p>
					</fieldset>

					<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Show which prices will change', 'wp-catalog-commerce' ); ?></button></p>
					<p class="cmm-hint"><?php esc_html_e( 'Nothing changes until you have reviewed and confirmed.', 'wp-catalog-commerce' ); ?></p>
				</form>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Scheduled price changes', 'wp-catalog-commerce' ); ?></h2>
				<?php $planned = CMM_Prices::scheduled( 'pending' ); ?>
				<?php if ( ! $planned ) : ?>
					<p><?php esc_html_e( 'No scheduled changes.', 'wp-catalog-commerce' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'When', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'What', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Change', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Scheduled by', 'wp-catalog-commerce' ); ?></th><th></th></tr></thead>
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
								<td><a class="cmm-btn cmm-btn--danger cmm-btn--small" data-confirm="<?php esc_attr_e( 'Cancel this scheduled change?', 'wp-catalog-commerce' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_cancel_schedule&id=' . $p['id'] ), 'cmm_cancel_schedule' ) ); ?>"><?php esc_html_e( 'Cancel', 'wp-catalog-commerce' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Shared price groups', 'wp-catalog-commerce' ); ?></h2>
				<p class="cmm-hint"><?php esc_html_e( 'Several dishes with one price, e.g. “Small dishes – 89 kr”. A change here applies to all of them. The group is chosen in the dish window under “Advanced settings”.', 'wp-catalog-commerce' ); ?></p>
				<div class="cmm-table-scroll">
				<table class="widefat cmm-table cmm-groups">
					<thead><tr><th><?php esc_html_e( 'Name', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Price', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Child price', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Price applies to', 'wp-catalog-commerce' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_merge( array_values( $groups ), array( array( 'id' => 0, 'name' => '', 'price' => null, 'price_child' => null, 'price_unit' => 'piece' ) ) ) as $g ) : ?>
						<tr>
							<td colspan="5">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-group-form">
									<?php wp_nonce_field( 'cmm_save_group' ); ?>
									<input type="hidden" name="action" value="cmm_save_group">
									<input type="hidden" name="id" value="<?php echo esc_attr( $g['id'] ); ?>">
									<input type="text" name="name" value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="<?php esc_attr_e( 'New price group…', 'wp-catalog-commerce' ); ?>" aria-label="<?php esc_attr_e( 'Name', 'wp-catalog-commerce' ); ?>">
									<input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr( null === $g['price'] ? '' : CMM_Quote::num( $g['price'] ) ); ?>" placeholder="<?php esc_attr_e( 'Price', 'wp-catalog-commerce' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Price', 'wp-catalog-commerce' ); ?>">
									<input type="text" inputmode="decimal" name="price_child" value="<?php echo esc_attr( null === $g['price_child'] ? '' : CMM_Quote::num( $g['price_child'] ) ); ?>" placeholder="<?php esc_attr_e( 'Child', 'wp-catalog-commerce' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Child price', 'wp-catalog-commerce' ); ?>">
									<select name="price_unit" aria-label="<?php esc_attr_e( 'Price applies to', 'wp-catalog-commerce' ); ?>">
										<?php foreach ( $units as $k => $u ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $g['price_unit'] ); ?>><?php echo esc_html( $u['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="cmm-btn cmm-btn--primary"><?php echo $g['id'] ? esc_html__( 'Save', 'wp-catalog-commerce' ) : '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . esc_html__( 'Add', 'wp-catalog-commerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed icon markup. ?></button>
									<?php if ( $g['id'] ) : ?>
										<a class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Delete the price group? The dishes get their own price back.', 'wp-catalog-commerce' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_delete_group&id=' . $g['id'] ), 'cmm_delete_group' ) ); ?>"><?php esc_html_e( 'Delete', 'wp-catalog-commerce' ); ?></a>
									<?php endif; ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Price history', 'wp-catalog-commerce' ); ?></h2>
				<?php $history = CMM_DB::price_history( 0, 200 ); ?>
				<?php if ( ! $history ) : ?>
					<p><?php esc_html_e( 'No price changes recorded yet.', 'wp-catalog-commerce' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Dish', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Price', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Before', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'After', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'Changed by', 'wp-catalog-commerce' ); ?></th><th><?php esc_html_e( 'How', 'wp-catalog-commerce' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $history as $h ) : ?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $h['created_at'] ) ); ?></td>
								<td><?php echo esc_html( $h['dish_name'] ? $h['dish_name'] : __( '(deleted dish)', 'wp-catalog-commerce' ) ); ?></td>
								<td><?php echo 'price_child' === $h['field'] ? esc_html__( 'Child price', 'wp-catalog-commerce' ) : esc_html__( 'Price', 'wp-catalog-commerce' ); ?></td>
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
		<?php
	}

	/**
	 * Bulk price change: preview → apply/schedule.
	 */
	public static function handle_bulk_prices() {
		self::guard( 'cmm_bulk_prices' );
		$uid  = get_current_user_id();
		$page = admin_url( 'admin.php?page=cmm-prices' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( isset( $post['step'] ) && 'apply' === $post['step'] ) {
			$p = get_transient( 'cmm_bulk_preview_' . $uid );
			delete_transient( 'cmm_bulk_preview_' . $uid );
			if ( ! is_array( $p ) ) {
				self::back( $page, 'invalid' );
			}
			if ( $p['when'] ) {
				CMM_Prices::schedule( $p['scope'], $p['mode'], $p['value'], $p['rounding'], $p['apply_child'], $p['when'], $p['note'] );
				self::back( $page, 'scheduled' );
			}
			$count = CMM_Prices::apply( $p['scope'], $p['mode'], $p['value'], $p['rounding'], $p['apply_child'], 'bulk', $p['note'] );
			self::back( $page, $count ? 'applied' : 'nochange' );
		}

		$scope_type = isset( $post['scope'] ) ? sanitize_key( $post['scope'] ) : 'all';
		$scope      = array( 'type' => 'all', 'ids' => array() );
		if ( 'category' === $scope_type ) {
			$scope = array( 'type' => 'category', 'ids' => array( absint( $post['scope_category'] ) ) );
		} elseif ( 'menu' === $scope_type ) {
			$scope = array( 'type' => 'menu', 'ids' => array( absint( $post['scope_menu'] ) ) );
		}
		$value = cmm_parse_decimal( isset( $post['value'] ) ? $post['value'] : '' );
		if ( null === $value ) {
			self::back( $page, 'invalid' );
		}
		$direction = isset( $post['direction'] ) ? $post['direction'] : 'up';
		$unit      = ( isset( $post['unit'] ) && 'amount' === $post['unit'] ) ? 'amount' : 'percent';
		if ( 'set' === $direction ) {
			$mode = 'set';
		} else {
			$mode  = $unit;
			$value = 'down' === $direction ? -abs( $value ) : abs( $value );
		}
		$when = '';
		if ( isset( $post['when'] ) && 'later' === $post['when'] ) {
			$date = cmm_parse_date( isset( $post['date'] ) ? $post['date'] : '' );
			$time = cmm_parse_time( isset( $post['time'] ) ? $post['time'] : '' );
			if ( ! $date ) {
				self::back( $page, 'invalid' );
			}
			$when = $date . ' ' . ( $time ? $time : '00:00' );
			if ( strtotime( $when ) <= current_time( 'timestamp' ) ) {
				self::back( $page, 'past' );
			}
		}
		$rounding = isset( $post['rounding'] ) && array_key_exists( $post['rounding'], CMM_Prices::roundings() ) ? $post['rounding'] : 'none';
		set_transient(
			'cmm_bulk_preview_' . $uid,
			array(
				'scope'       => $scope,
				'mode'        => $mode,
				'value'       => $value,
				'rounding'    => $rounding,
				'apply_child' => ! empty( $post['apply_child'] ),
				'when'        => $when,
				'note'        => sanitize_text_field( isset( $post['note'] ) ? $post['note'] : '' ),
			),
			HOUR_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'preview', 1, $page ) );
		exit;
	}

	public static function handle_cancel_schedule() {
		self::guard( 'cmm_cancel_schedule' );
		CMM_Prices::cancel( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'cancelled' );
	}

	public static function handle_save_group() {
		self::guard( 'cmm_save_group' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( empty( $post['id'] ) && '' === trim( (string) ( isset( $post['name'] ) ? $post['name'] : '' ) ) ) {
			self::back( admin_url( 'admin.php?page=cmm-prices' ), 'invalid' );
		}
		CMM_DB::save_price_group( $post, absint( isset( $post['id'] ) ? $post['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'saved' );
	}

	public static function handle_delete_group() {
		self::guard( 'cmm_delete_group' );
		CMM_DB::delete_price_group( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) );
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
					<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: 1: created, 2: updated */ __( 'Import finished: %1$d new dishes, %2$d updated.', 'wp-catalog-commerce' ), $result['created'], $result['updated'] ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>
			<h2 class="cmm-section-title" id="cmm-excel"><?php esc_html_e( 'Menu in Excel', 'wp-catalog-commerce' ); ?></h2>
			<p class="cmm-hint"><?php esc_html_e( 'For changing many dishes and prices at once in Excel.', 'wp-catalog-commerce' ); ?></p>
			<div class="cmm-excel">
				<div class="cmm-card">
					<ol class="cmm-steps">
						<li><?php esc_html_e( 'Click “Excel” on a menu card and open the file in Excel.', 'wp-catalog-commerce' ); ?></li>
						<li><?php esc_html_e( 'Change or add rows. Keep the column headings.', 'wp-catalog-commerce' ); ?></li>
						<li><?php esc_html_e( 'Save as “CSV UTF-8” and upload it here.', 'wp-catalog-commerce' ); ?></li>
					</ol>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_import' ); ?>
						<input type="hidden" name="action" value="cmm_import">
						<p><input type="file" name="cmm_file" accept=".csv,text/csv" required></p>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="update" checked> <?php esc_html_e( 'Update existing dishes and add new ones', 'wp-catalog-commerce' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="add"> <?php esc_html_e( 'Just add all rows as new dishes', 'wp-catalog-commerce' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Start import', 'wp-catalog-commerce' ); ?></button></p>
					</form>
					<p class="cmm-hint"><?php esc_html_e( 'The dishes go into the right menu by themselves (the “Menu: …” column). Price changes go into the price history. Missing categories and menus are created.', 'wp-catalog-commerce' ); ?></p>
				</div>
				<?php // The columns of the file next to the import (open: there is room for it). ?>
				<details class="cmm-card cmm-help" open>
				<summary><?php esc_html_e( 'Columns in the file', 'wp-catalog-commerce' ); ?></summary>
				<ul>
					<li><strong>ID</strong> – <?php esc_html_e( 'leave empty for new dishes', 'wp-catalog-commerce' ); ?></li>
					<li><strong><?php esc_html_e( 'Price unit', 'wp-catalog-commerce' ); ?></strong> – <?php echo esc_html( implode( ', ', wp_list_pluck( cmm_units(), 'label' ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'Allergens', 'wp-catalog-commerce' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_allergens() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Labels', 'wp-catalog-commerce' ); ?></strong> – <?php echo esc_html( implode( ', ', array_merge( cmm_diets(), cmm_badges() ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'From price / Hidden', 'wp-catalog-commerce' ); ?></strong> – <?php echo esc_html( CMM_Import_Export::yes_word() . ' / ' . CMM_Import_Export::no_word() ); ?></li>
					<li><strong><?php echo esc_html( CMM_Import_Export::menu_column( '…' ) ); ?></strong> – <?php echo esc_html( sprintf( /* translators: %s: the word for yes */ __( 'one column per menu: empty = not in the menu, “%s” = in it at the dish’s price, a number = in it with an own price. A new column adds a new menu.', 'wp-catalog-commerce' ), CMM_Import_Export::yes_word() ) ); ?></li>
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
		?>
		<h2 class="cmm-section-title" id="cmm-backup"><?php esc_html_e( 'Full backup (with photos)', 'wp-catalog-commerce' ); ?></h2>
		<p class="cmm-hint"><?php esc_html_e( 'Everything in one ZIP file, photos included. For a copy before big changes or to move the menu to another website.', 'wp-catalog-commerce' ); ?></p>
		<?php if ( $result ) : ?>
			<?php if ( ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-success inline"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: categories, 2: dishes, 3: menus, 4: photos */
							__( 'The backup has been restored: %1$d categories, %2$d dishes, %3$d menus, %4$d photos.', 'wp-catalog-commerce' ),
							$result['categories'],
							$result['dishes'],
							$result['menus'],
							$result['photos']
						)
					);
					if ( $result['failed'] ) {
						/* translators: %d: number of photos */
						echo ' ' . esc_html( sprintf( _n( '%d photo could not be added.', '%d photos could not be added.', $result['failed'], 'wp-catalog-commerce' ), $result['failed'] ) );
					}
					?>
				</p></div>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( ! CMM_Backup::available() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'This server cannot make ZIP files (the PHP extension “zip” is missing).', 'wp-catalog-commerce' ); ?></p></div>
		<?php else : ?>
			<div class="cmm-row cmm-row--top">
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Download a backup', 'wp-catalog-commerce' ); ?></h2>
					<p><?php esc_html_e( 'Only this plugin can open the file.', 'wp-catalog-commerce' ); ?></p>
					<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_backup_export' ), 'cmm_backup_export' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download backup (ZIP)', 'wp-catalog-commerce' ); ?></a></p>
				</div>
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Restore from a backup', 'wp-catalog-commerce' ); ?></h2>
					<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'All dishes, categories, menus and price groups on this website are replaced with the ones in the file.', 'wp-catalog-commerce' ); ?></strong> <?php esc_html_e( 'Download a backup of the current menu first if you may need it.', 'wp-catalog-commerce' ); ?></p></div>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_backup_import' ); ?>
						<input type="hidden" name="action" value="cmm_backup_import">
						<p><input type="file" name="cmm_backup" accept=".zip,application/zip" required></p>
						<p class="cmm-hint"><?php echo esc_html( sprintf( /* translators: %s: file size */ __( 'Largest file this server accepts: %s.', 'wp-catalog-commerce' ), size_format( wp_max_upload_size() ) ) ); ?></p>
						<label class="cmm-choice"><input type="checkbox" name="cmm_confirm" value="1" required> <?php esc_html_e( 'I understand that the current menu data will be replaced', 'wp-catalog-commerce' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--danger cmm-btn--big" data-confirm="<?php esc_attr_e( 'Replace all dishes, categories and menus with the ones in the backup?', 'wp-catalog-commerce' ); ?>"><?php esc_html_e( 'Restore', 'wp-catalog-commerce' ); ?></button></p>
					</form>
				</div>
			</div>
		<?php endif; ?>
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
			'general'    => array( __( 'General', 'wp-catalog-commerce' ), 'dashicons-admin-generic', true ),
			'design'     => array( __( 'Appearance', 'wp-catalog-commerce' ), 'dashicons-layout', true ),
			'colors'     => array( __( 'Colours and fonts', 'wp-catalog-commerce' ), 'dashicons-art', true ),
			'prices'     => array( __( 'Prices', 'wp-catalog-commerce' ), 'dashicons-money-alt', true ),
			'ordering'   => array( __( 'Ordering on the website', 'wp-catalog-commerce' ), 'dashicons-cart', true ),
			'texts'      => array( __( 'Texts', 'wp-catalog-commerce' ), 'dashicons-editor-textcolor', true ),
			'access'     => array( __( 'Access', 'wp-catalog-commerce' ), 'dashicons-groups', false ),
			'import'     => array( __( 'Backup', 'wp-catalog-commerce' ), 'dashicons-database-import', false ),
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
			'd' => array( __( 'Computer', 'wp-catalog-commerce' ), __( 'Computer (wider than 1024 px)', 'wp-catalog-commerce' ), 'dashicons-desktop' ),
			't' => array( __( 'Tablet', 'wp-catalog-commerce' ), __( 'Tablet (up to 1024 px)', 'wp-catalog-commerce' ), 'dashicons-tablet' ),
			'm' => array( __( 'Phone', 'wp-catalog-commerce' ), __( 'Phone (up to 600 px)', 'wp-catalog-commerce' ), 'dashicons-smartphone' ),
		);
	}

	/**
	 * The computer / tablet / phone icons at the end of a field's label row:
	 * they choose which screen's value the field shows (admin-cart.js: all
	 * such fields switch together).
	 */
	protected static function device_switch() {
		?>
		<span class="cmm-devices" role="group" aria-label="<?php esc_attr_e( 'Screen', 'wp-catalog-commerce' ); ?>">
			<?php foreach ( self::devices() as $dev => $meta ) : ?>
				<button type="button" class="cmm-devices__btn<?php echo 'd' === $dev ? ' is-active' : ''; ?>" data-dev="<?php echo esc_attr( $dev ); ?>" aria-pressed="<?php echo 'd' === $dev ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $meta[1] ); ?>" aria-label="<?php echo esc_attr( $meta[1] ); ?>"><span class="dashicons <?php echo esc_attr( $meta[2] ); ?>" aria-hidden="true"></span></button>
			<?php endforeach; ?>
		</span>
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
	 *                       screen's; a list: tablet and phone get “as the larger”).
	 */
	protected static function device_field( $key, $label, $values, $args ) {
		$id     = 'cmm-' . str_replace( '_', '-', $key );
		$values = cmm_dev_values( $values );
		$chain  = isset( $args['chain'] );
		$step   = isset( $args['step'] ) ? $args['step'] : 1;
		if ( ! empty( $args['choices'] ) && empty( $args['labels'] ) ) {
			$args['choices'] = array_combine( array_map( 'strval', $args['choices'] ), array_map( 'strval', $args['choices'] ) );
		}
		?>
		<div class="cmm-field cmm-resp<?php echo $chain ? ' cmm-resp--chain' : ''; ?>">
			<div class="cmm-resp__head">
				<label for="<?php echo esc_attr( $id ); ?>-d"><?php echo esc_html( $label ); ?></label>
				<?php self::device_switch(); ?>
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
								?>
								<option value="<?php echo esc_attr( $c ); ?>" <?php selected( (string) $c, (string) $val ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="number" id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $val ); ?>" min="<?php echo esc_attr( (string) $args['min'] ); ?>" max="<?php echo esc_attr( (string) $args['max'] ); ?>" step="<?php echo esc_attr( (string) $step ); ?>"<?php echo $chain && 'd' === $dev ? ' placeholder="' . esc_attr( $args['chain'] ) . '"' : ''; ?><?php echo isset( $args['looks'][ $dev ] ) ? ' data-look="' . esc_attr( (string) $args['looks'][ $dev ] ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $aria ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ! empty( $args['unit'] ) ) : ?>
					<span class="cmm-resp__unit" aria-hidden="true"><?php echo esc_html( $args['unit'] ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * normal / hover / active: which state's values the fields show
	 * (admin-cart.js: all such switches together, as the screen icons).
	 */
	protected static function state_switch( $states = array( 'normal', 'hover', 'active' ), $group = '' ) {
		?>
		<span class="cmm-states" role="group" aria-label="<?php esc_attr_e( 'State', 'wp-catalog-commerce' ); ?>"<?php echo $group ? ' data-group="' . esc_attr( $group ) . '"' : ''; ?>>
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
		$sides = array( __( 'Top', 'wp-catalog-commerce' ), __( 'Right', 'wp-catalog-commerce' ), __( 'Bottom', 'wp-catalog-commerce' ), __( 'Left', 'wp-catalog-commerce' ) );
		$both  = array( __( 'The sides are set together: click to set each on its own', 'wp-catalog-commerce' ), __( 'Each side on its own: click to set them together', 'wp-catalog-commerce' ) );
		return array(
			'margin'  => array( 'key' => $p . '_margin', 'max' => 60, 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Margin', 'titles' => $both ),
			'border'  => array( 'key' => $p . '_border', 'max' => 6, 'empty' => '0', 'units' => false, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Border', 'titles' => $both ),
			'padding' => array( 'key' => $p . '_padding', 'max' => 40, 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Padding', 'titles' => $both ),
			'radius'  => array(
				'key'    => $p . '_radius',
				'max'    => 100,
				'empty'  => '0',
				'units'  => true,
				'places' => array( 'tl', 'tr', 'br', 'bl' ),
				'names'  => array( __( 'Top left', 'wp-catalog-commerce' ), __( 'Top right', 'wp-catalog-commerce' ), __( 'Bottom right', 'wp-catalog-commerce' ), __( 'Bottom left', 'wp-catalog-commerce' ) ),
				'what'   => 'Border-radius',
				'titles' => array( __( 'The corners are set together: click to set each on its own', 'wp-catalog-commerce' ), __( 'Each corner on its own: click to set them together', 'wp-catalog-commerce' ) ),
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
					$box = 'menus_radius' === $key ? cmm_menus_radius( $s ) : cmm_box_clamp( cmm_box_value( $s[ $key ], 100 ), cmm_box_units( $s[ $grp['key'] . '_unit' ] ), 50 );
				} else {
					$box = cmm_box_value( $s[ $key ], $grp['max'] );
				}
				?>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<input type="number" id="<?php echo esc_attr( 'cmm-' . str_replace( '_', '-', $key ) . '-' . $dev . '-' . $i ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-group="<?php echo esc_attr( $g ); ?>" data-part="<?php echo (int) $i; ?>" name="s[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $dev ); ?>][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( (string) $box[ $dev ][ $i ] ); ?>" min="0" max="<?php echo (int) $max; ?>" data-px-max="<?php echo (int) $grp['max']; ?>" step="1"<?php echo 'd' === $dev ? ' placeholder="' . esc_attr( isset( $grp['ph'] ) ? (string) $grp['ph'][ $i ] : $grp['empty'] ) . '"' : ''; ?><?php echo 'd' === $dev && 'normal' === $st ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( $grp['what'] . ' – ' . $grp['names'][ $i ] . ' – ' . $meta[0] . ( 'normal' === $st ? '' : ' – ' . $st ) ); ?>">
				<?php endforeach; ?>
			<?php endforeach; ?>
			<?php if ( $grp['units'] ) : ?>
				<?php // px or %, one above the other by the number (as in WP Banner); the same for every state. ?>
				<span class="cmm-bm__uswitch" role="group" aria-label="<?php echo esc_attr( __( 'Unit', 'wp-catalog-commerce' ) . ' – ' . $grp['what'] . ' – ' . $grp['names'][ $i ] ); ?>">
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
		if ( 'menus' !== $p ) {
			// Empty on the computer: the look's / as now (its numbers greyed).
			$look = 'tabs' === $p ? cmm_tab_style( $s ) : ( 'dish' === $p ? cmm_dish_looks( $s )[ self::dish_look_key( $s ) ] : ( 'dm' === $p ? cmm_dm_looks( $s )[ cmm_dm_layout( $s ) ] : ( 'fx' === $p ? cmm_fx_looks( $s )[ cmm_fx_layout( $s ) ] : cmm_search_look() ) ) );
			foreach ( $gr as $g => $grp ) {
				$gr[ $g ]['ph'] = $look[ $g ];
			}
		}
		?>
		<div class="cmm-field cmm-resp cmm-boxfield" data-prefix="<?php echo esc_attr( $p ); ?>" data-stated="<?php echo esc_attr( implode( ' ', $stated ) ); ?>">
			<div class="cmm-resp__head">
				<label for="cmm-<?php echo esc_attr( $p ); ?>-margin-d-0" class="screen-reader-text"><?php esc_html_e( 'Screen', 'wp-catalog-commerce' ); ?></label>
				<?php if ( $stated ) { self::state_switch(); } ?>
				<?php self::device_switch(); ?>
			</div>
			<div class="cmm-bm">
				<div class="cmm-bm__layer cmm-bm__layer--margin">
					<div class="cmm-bm__head"><span class="cmm-bm__label"><?php echo esc_html( $gr['margin']['what'] ); ?></span></div>
					<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'margin', $gr['margin'], $i, $s, $stated ); } ?>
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
			<div class="cmm-bm__links" role="group" aria-label="<?php esc_attr_e( 'Set the four together', 'wp-catalog-commerce' ); ?>">
				<?php foreach ( array( 'margin', 'border', 'radius', 'padding' ) as $g ) { self::frame_link( $g, $gr[ $g ], $s, $gr[ $g ]['what'] ); } ?>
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
	protected static function shadow_fields( $s, $p, $states = array( 'hover', 'active' ), $group = '' ) {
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
			<div class="cmm-stateonly" data-state="normal"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<label class="cmm-choice"><input type="checkbox" id="<?php echo esc_attr( $id_p ); ?>" class="cmm-shadow-on" name="s[<?php echo esc_attr( $p ); ?>_shadow]" value="1" <?php checked( ! empty( $s[ $p . '_shadow' ] ) ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
				<div class="cmm-shadowset__more"<?php echo empty( $s[ $p . '_shadow' ] ) ? ' hidden' : ''; ?>>
					<div class="cmm-shadowset__nums">
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo (int) $s[ $p . '_shadow_' . $k ]; ?>">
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
				<?php $mode = (string) $s[ $p . '_shadow_mode_' . $st ]; ?>
				<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> hidden>
					<p class="cmm-field"><label for="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>">Box-shadow</label>
						<select id="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" class="cmm-shadow-mode" name="s[<?php echo esc_attr( $p . '_shadow_mode_' . $st ); ?>]">
							<option value="" <?php selected( '', $mode ); ?>><?php esc_html_e( 'As normal', 'wp-catalog-commerce' ); ?></option>
							<option value="own" <?php selected( 'own', $mode ); ?>><?php esc_html_e( 'Own', 'wp-catalog-commerce' ); ?></option>
							<option value="none" <?php selected( 'none', $mode ); ?>><?php esc_html_e( 'None', 'wp-catalog-commerce' ); ?></option>
						</select>
					</p>
					<div class="cmm-shadowset__nums cmm-shadow-own"<?php echo 'own' === $mode ? '' : ' hidden'; ?>>
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k . '-' . $st; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k . '_' . $st ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo esc_attr( (string) $s[ $p . '_shadow_' . $k . '_' . $st ] ); ?>" placeholder="<?php echo (int) $s[ $p . '_shadow_' . $k ]; ?>">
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
	protected static function tabs_cards( $s ) {
		$hide   = 'images' === $s['menus_nav'] ? ' hidden' : '';
		$look   = cmm_tab_style( $s );
		// What each look sets, for the greyed numbers and colours when one is chosen (admin-cart.js).
		$looks  = array();
		$keep   = $s;
		foreach ( cmm_tab_styles() as $k => $def ) {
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
		$colors = cmm_tab_colors( array_merge( $s, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false );
		$gap    = (array) $s['tabs_gap'];
		$tip    = __( 'The look sets the numbers and colours that stay empty (greyed). Too many tabs for one row: they scroll sideways (nowrap) or go on to more rows (wrap).', 'wp-catalog-commerce' );
		?>
		<div class="cmm-card cmm-menus-tabs" data-looks="<?php echo esc_attr( wp_json_encode( $looks ) ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Look of the tabs', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php esc_html_e( 'Look of the tabs', 'wp-catalog-commerce' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_tab_styles() as $k => $def ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-tabs-style" name="s[tabs_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $look['key'] ); ?>>
							<span class="cmm-tabdemo cmm-tabdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $def['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="cmm-sizegrid">
				<?php self::device_field( 'tabs_align', 'Justify-content', $s['tabs_align'], array( 'choices' => array( 'start' => 'start', 'center' => 'center', 'end' => 'end', 'stretch' => 'stretch' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'tabs_wrap', 'Flex-wrap', $s['tabs_wrap'], array( 'choices' => array( 'scroll' => 'nowrap', 'wrap' => 'wrap' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'tabs_gap', 'Gap', $gap, array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => (string) $look['gap'] ) ); ?>
			</div>
		</div>

		<div class="cmm-card cmm-menus-tabs"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Empty: as now (font-size 0.92 of the text, font-weight 600).', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Typography' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'tabs_font_size', 'Font-size', $s['tabs_font_size'], array( 'min' => 10, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
				<?php self::device_field( 'tabs_font_weight', 'Font-weight', $s['tabs_font_weight'], array( 'choices' => array( '' => __( 'As now', 'wp-catalog-commerce' ), '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'tabs_transform', 'Text-transform', $s['tabs_transform'], array( 'choices' => array( 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'tabs_letter', 'Letter-spacing', $s['tabs_letter'], array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
			</div>
		</div>

		<div class="cmm-card cmm-menus-tabs"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php
			$tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as the look (the greyed number); on a tablet or phone: as on the larger screen. The same in every state.', 'wp-catalog-commerce' ) . ' ' .
				__( 'padding: the space round the name, it makes the tab bigger. Corners in %: 50% makes a circle or an oval.', 'wp-catalog-commerce' );
			?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'tabs' ); ?>
				<div>
					<p class="cmm-field"><label for="cmm-tabs-border-style">Border-style</label>
						<select id="cmm-tabs-border-style" name="s[tabs_border_style]">
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['tabs_border_style'] ? 'solid' : $s['tabs_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
			</div>
		</div>

		<div class="cmm-card cmm-menus-tabs"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Empty: as the look (the colour shown). Default in the colour window empties the field.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Colors' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
				<div class="cmm-stateonly cmm-namepic" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
					<?php foreach ( array( 'bg' => 'Background', 'color' => 'Color', 'bcolor' => 'Border-color' ) as $k => $label ) : ?>
						<div class="cmm-field cmm-tabcolor" data-state="<?php echo esc_attr( $st ); ?>" data-key="<?php echo esc_attr( $k ); ?>">
							<label><?php echo esc_html( $label ); ?></label>
							<?php self::color_pick( 's[tabs_' . $k . $sfx . ']', (string) $s[ 'tabs_' . $k . $sfx ], $colors[ $st ][ $k ], $label, true ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="cmm-card cmm-menus-tabs"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'hover and active: “As normal” keeps the normal shadow; “Own” sets its own (empty numbers: as normal); “None”: no shadow.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Shadow' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<?php self::shadow_fields( $s, 'tabs' ); ?>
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
		$tip   = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → General); that page then takes the settings of its view from here.', 'wp-catalog-commerce' );
		?>
		<input type="hidden" name="s[design]" value="<?php echo esc_attr( cmm_design() ); ?>">
		<div class="cmm-card cmm-dishview" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dish_looks( $s ) ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Card view', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php esc_html_e( 'Card view', 'wp-catalog-commerce' ); ?></legend>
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

		<div class="cmm-card cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
			<?php $tip = __( 'Columns “Auto”: as many cards as fit, each at least 250 px wide (on a phone one). Empty: as on the larger screen. Aspect-ratio: the shape of the pictures.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Grid' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Style', 'wp-catalog-commerce' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_grid_styles() as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-grid-style" name="s[grid_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, isset( cmm_grid_styles()[ $s['grid_style'] ] ) ? $s['grid_style'] : 'classic' ); ?>>
							<span class="cmm-gsdemo cmm-gsdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'grid_cols', 'Columns', $s['grid_cols'], array( 'choices' => array( '' => 'Auto', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'grid_gap', 'Gap', $s['grid_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '14' ) ); ?>
				<p class="cmm-field"><label for="cmm-grid-ratio"><?php echo esc_html( 'Aspect-ratio' ); ?></label>
					<select id="cmm-grid-ratio" name="s[grid_ratio]">
						<?php foreach ( cmm_dish_ratios() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, (string) $s['grid_ratio'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="cmm-field cmm-ratio-own"<?php echo 'custom' === $s['grid_ratio'] ? '' : ' hidden'; ?>><span class="cmm-ratio-own__label"><?php echo esc_html( 'Width : height' ); ?></span>
					<span class="cmm-ratio-own__inputs"><input type="number" name="s[grid_ratio_w]" min="1" max="50" step="1" value="<?php echo (int) $s['grid_ratio_w']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Width', 'wp-catalog-commerce' ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[grid_ratio_h]" min="1" max="50" step="1" value="<?php echo (int) $s['grid_ratio_h']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Height', 'wp-catalog-commerce' ); ?>"></span>
				</p>
				<p class="cmm-field"><label for="cmm-grid-price"><?php esc_html_e( 'Price', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-grid-price" name="s[grid_price]">
						<option value="name" <?php selected( 'name', $s['grid_price'] ); ?>><?php esc_html_e( 'Under the name', 'wp-catalog-commerce' ); ?></option>
						<option value="image" <?php selected( 'image', $s['grid_price'] ); ?>><?php esc_html_e( 'On the picture', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
			</div>
			<label class="cmm-choice"><input type="checkbox" name="s[grid_plus]" value="1" <?php checked( ! empty( $s['grid_plus'] ) ); ?>> <?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'wp-catalog-commerce' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[grid_lift]" value="1" <?php checked( ! empty( $s['grid_lift'] ) ); ?>> <?php esc_html_e( 'The card rises a little under the mouse', 'wp-catalog-commerce' ); ?></label>
		</div>

		<div class="cmm-card cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
			<?php $tip = __( 'Cards: each dish in a soft box. Lines: no box, a line between the dishes. Restaurant menu: name …… price, as on a printed menu. Compact: a small photo, close together. Picture size: its width and height (empty: as the style; on a tablet or phone: as on the larger screen). Columns: the list in more columns.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'List' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Style', 'wp-catalog-commerce' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_list_styles() as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-list-style" name="s[list_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $lstyle ); ?>>
							<span class="cmm-lsdemo cmm-lsdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="cmm-sizegrid">
				<p class="cmm-field"><label for="cmm-list-img-pos"><?php esc_html_e( 'Picture', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-list-img-pos" name="s[list_img_pos]">
						<option value="left" <?php selected( 'left', $s['list_img_pos'] ); ?>><?php esc_html_e( 'Left', 'wp-catalog-commerce' ); ?></option>
						<option value="right" <?php selected( 'right', $s['list_img_pos'] ); ?>><?php esc_html_e( 'Right', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
				<p class="cmm-field"><label for="cmm-list-price"><?php esc_html_e( 'Price', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-list-price" name="s[list_price]">
						<option value="right" <?php selected( 'right', $s['list_price'] ); ?>><?php esc_html_e( 'Right', 'wp-catalog-commerce' ); ?></option>
						<option value="name" <?php selected( 'name', $s['list_price'] ); ?>><?php esc_html_e( 'Under the name', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
				<?php self::device_field( 'list_cols', 'Columns', $s['list_cols'], array( 'choices' => array( '' => '1', '2' => '2', '3' => '3' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'list_img', __( 'Picture size', 'wp-catalog-commerce' ), $s['list_img'], array( 'min' => 40, 'max' => 300, 'unit' => 'px', 'chain' => (string) $llook['img']['d'], 'looks' => $llook['img'] ) ); ?>
				<?php self::device_field( 'list_gap', 'Gap', $s['list_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => (string) $llook['gap']['d'] ) ); ?>
			</div>
			<label class="cmm-choice"><input type="checkbox" name="s[list_plus]" value="1" <?php checked( ! empty( $s['list_plus'] ) ); ?>> <?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'wp-catalog-commerce' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[list_lift]" value="1" <?php checked( ! empty( $s['list_lift'] ) ); ?>> <?php esc_html_e( 'The card rises a little under the mouse', 'wp-catalog-commerce' ); ?></label>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number, it follows the view); on a tablet or phone: as on the larger screen.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'dish' ); ?>
				<div>
					<p class="cmm-field"><label for="cmm-dish-border-style">Border-style</label>
						<select id="cmm-dish-border-style" name="s[dish_border_style]">
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['dish_border_style'] ? 'solid' : $s['dish_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
			</div>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'Empty: as now (the colour shown); hover empty: as normal.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Colors' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover' ), 'dish' ); ?></span></h3>
			<?php
			$now = array(
				'bg'     => $lines ? 'rgba(0,0,0,0)' : (string) $s['card_color'],
				'bcolor' => 'rgba(0,0,0,0.1)',
			);
			?>
			<?php foreach ( array( 'normal' => '', 'hover' => '_hover' ) as $st => $sfx ) : ?>
				<div class="cmm-stateonly cmm-namepic" data-group="dish" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
					<?php foreach ( array( 'bg' => 'Background', 'bcolor' => 'Border-color' ) as $k => $label ) : ?>
						<?php $shown = 'normal' === $st || '' === (string) $s[ 'dish_' . $k ] ? $now[ $k ] : (string) $s[ 'dish_' . $k ]; ?>
						<div class="cmm-field">
							<label><?php echo esc_html( $label ); ?></label>
							<?php self::color_pick( 's[dish_' . $k . $sfx . ']', (string) $s[ 'dish_' . $k . $sfx ], $shown, $label, true ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'Off: as now. hover: “As normal” keeps the normal shadow; “Own” sets its own (empty numbers: as normal); “None”: no shadow.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Shadow' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover' ), 'dish' ); ?></span></h3>
			<?php self::shadow_fields( $s, 'dish', array( 'hover' ), 'dish' ); ?>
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
		$on     = 'modal' === $s['dish_click'];
		$more   = $on ? '' : ' hidden';
		$layout = cmm_dm_layout( $s );
		$widths = array();
		foreach ( cmm_dm_layouts() as $k => $def ) {
			$widths[ $k ] = $def[1];
		}
		$tip = __( 'Off: a click on a dish shows its whole description in the card. On: the dish opens in a window. What the cards leave out (Dish cards → Content of the cards) the window can still show.', 'wp-catalog-commerce' );
		?>
		<div class="cmm-card">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Dish window', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<label class="cmm-choice"><input type="checkbox" id="cmm-dm-on" name="s[dish_click]" value="modal" <?php checked( $on ); ?>> <?php esc_html_e( 'A click on a dish opens it in a window', 'wp-catalog-commerce' ); ?></label>
		</div>

		<div class="cmm-card cmm-dm-more cmm-dmlayout" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dm_looks( $s ) ) ); ?>" data-widths="<?php echo esc_attr( wp_json_encode( $widths ) ); ?>"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Photo at the side: a wider window, the photo on the left half. Side panel: from the right, the whole height; the menu stays in view. On a phone every layout comes from the bottom or fills the screen. Width empty: the layout’s.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Layout', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Layout', 'wp-catalog-commerce' ); ?></legend>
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
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-dm-width"><?php echo esc_html( 'Width' ); ?></label>
					<span class="cmm-resp__row"><input type="number" id="cmm-dm-width" name="s[dm_width]" min="280" max="1600" step="10" value="<?php echo esc_attr( (string) $s['dm_width'] ); ?>" placeholder="<?php echo esc_attr( (string) $widths[ $layout ] ); ?>"><span class="cmm-resp__unit" aria-hidden="true">px</span></span>
				</p>
				<p class="cmm-field"><label for="cmm-dm-ratio"><?php echo esc_html( 'Aspect-ratio' ); ?></label>
					<select id="cmm-dm-ratio" name="s[dm_ratio]">
						<?php foreach ( cmm_dish_ratios() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, (string) $s['dm_ratio'] ); ?>><?php echo esc_html( '' === $k ? __( 'As now', 'wp-catalog-commerce' ) : $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="cmm-field cmm-ratio-own"<?php echo 'custom' === $s['dm_ratio'] ? '' : ' hidden'; ?>><span class="cmm-ratio-own__label"><?php echo esc_html( 'Width : height' ); ?></span>
					<span class="cmm-ratio-own__inputs"><input type="number" name="s[dm_ratio_w]" min="1" max="50" step="1" value="<?php echo (int) $s['dm_ratio_w']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Width', 'wp-catalog-commerce' ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[dm_ratio_h]" min="1" max="50" step="1" value="<?php echo (int) $s['dm_ratio_h']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Height', 'wp-catalog-commerce' ); ?>"></span>
				</p>
				<p class="cmm-field"><label for="cmm-dm-close"><?php esc_html_e( 'Button “×”', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-dm-close" name="s[dm_close]">
						<option value="inside" <?php selected( 'inside', $s['dm_close'] ); ?>><?php esc_html_e( 'In the window', 'wp-catalog-commerce' ); ?></option>
						<option value="outside" <?php selected( 'outside', $s['dm_close'] ); ?>><?php esc_html_e( 'Over the window', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
				<p class="cmm-field"><label for="cmm-dm-phone"><?php esc_html_e( 'On a phone', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-dm-phone" name="s[dm_phone]">
						<option value="sheet" <?php selected( 'sheet', $s['dm_phone'] ); ?>><?php esc_html_e( 'From the bottom', 'wp-catalog-commerce' ); ?></option>
						<option value="full" <?php selected( 'full', $s['dm_phone'] ); ?>><?php esc_html_e( 'The whole screen', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Margin: from the edges of the screen (not on a phone). Border and radius: of the window. Padding: round the text. The icons choose the screen; empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'dm' ); ?>
				<div>
					<p class="cmm-field"><label for="cmm-dm-border-style">Border-style</label>
						<select id="cmm-dm-border-style" name="s[dm_border_style]">
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['dm_border_style'] ? 'solid' : $s['dm_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more cmm-dishcontent"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'What the window shows (the description always whole). Quantity: − 1 + by “Add” (not for dishes counted per person: they follow the number of persons). Arrows: ‹ › to the dish before or after in the same list, also with the ← → keys.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the window', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-dishcontent__list">
				<?php
				$parts = array(
					'dm_show_images'    => __( 'Photo', 'wp-catalog-commerce' ),
					'dm_show_prices'    => __( 'Price', 'wp-catalog-commerce' ),
					'dm_show_badges'    => __( 'Markers (Popular, New, Vegan …)', 'wp-catalog-commerce' ),
					'dm_show_desc'      => __( 'Description', 'wp-catalog-commerce' ),
					'dm_show_ingr'      => __( 'Ingredients', 'wp-catalog-commerce' ),
					'dm_show_allergens' => __( 'Allergens', 'wp-catalog-commerce' ),
					'dm_show_add'       => __( 'Button “Add” (to the cart)', 'wp-catalog-commerce' ),
					'dm_qty'            => __( 'Quantity (− 1 +) by “Add”', 'wp-catalog-commerce' ),
					'dm_arrows'         => __( 'Arrows to the dish before and after', 'wp-catalog-commerce' ),
				);
				?>
				<?php foreach ( $parts as $k => $label ) : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Empty: as now (the colour shown). Backdrop: the colour over the page behind the window (its opacity in the colour). Blur: the page behind blurred.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Colors' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-namepic">
				<?php
				$colors = array(
					'bg'      => array( 'Background', (string) $s['bg_color'] ),
					'color'   => array( 'Color', (string) $s['text_color'] ),
					'bcolor'  => array( 'Border-color', 'rgba(0,0,0,0.1)' ),
					'overlay' => array( 'Backdrop', 'rgba(0,0,0,0.55)' ),
				);
				?>
				<?php foreach ( $colors as $k => $c ) : ?>
					<div class="cmm-field">
						<label><?php echo esc_html( $c[0] ); ?></label>
						<?php self::color_pick( 's[dm_' . $k . ']', (string) $s[ 'dm_' . $k ], $c[1], $c[0], true ); ?>
					</div>
				<?php endforeach; ?>
				<p class="cmm-field"><label for="cmm-dm-blur"><?php echo esc_html( 'Blur (px)' ); ?></label>
					<input type="number" id="cmm-dm-blur" name="s[dm_blur]" min="0" max="20" step="1" value="<?php echo esc_attr( (string) $s['dm_blur'] ); ?>" placeholder="0">
				</p>
			</div>
		</div>

		<div class="cmm-card cmm-dm-more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'The window’s shadow; on by default, as now.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Shadow' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::shadow_fields( $s, 'dm', array(), 'dm' ); ?>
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
		$layout = cmm_fx_layout( $s );
		$tip    = __( 'A complex menu (Menus → the menu → Complex) is ordered as a whole: a price per person, its dishes without their own prices. List: as now. Set card: the whole menu in one card. By courses: its categories as courses (Starter, Main, Dessert). Compact: the dishes in one line, names only.', 'wp-catalog-commerce' );
		?>
		<div class="cmm-card cmm-fxlayout" data-looks="<?php echo esc_attr( wp_json_encode( cmm_fx_looks( $s ) ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Layout', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Layout', 'wp-catalog-commerce' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_fx_layouts() as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-fx-layout" name="s[fx_layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $layout ); ?>>
							<span class="cmm-fxdemo cmm-fxdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><em></em><i></i><i></i><i></i><s></s></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<div class="cmm-card cmm-dishcontent">
			<?php $tip = __( 'The price per person and “Add the menu”: above the dishes, under them, or sticking to the bottom of the screen while the menu is in view. Persons: − N + by the button, the menu goes into the cart for that many (without it: for the persons of the cart).', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Price and ordering', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--search">
				<p class="cmm-field"><label for="cmm-fx-place"><?php esc_html_e( 'Place', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-fx-place" name="s[fx_place]">
						<option value="top" <?php selected( 'top', $s['fx_place'] ); ?>><?php esc_html_e( 'Above the dishes', 'wp-catalog-commerce' ); ?></option>
						<option value="bottom" <?php selected( 'bottom', $s['fx_place'] ); ?>><?php esc_html_e( 'Under the dishes', 'wp-catalog-commerce' ); ?></option>
						<option value="sticky" <?php selected( 'sticky', $s['fx_place'] ); ?>><?php esc_html_e( 'At the bottom of the screen (sticky)', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
			</div>
			<div class="cmm-dishcontent__list">
				<label class="cmm-choice"><input type="checkbox" name="s[fx_persons]" value="1" <?php checked( ! empty( $s['fx_persons'] ) ); ?>> <?php esc_html_e( 'Choice of persons (− N +) by “Add the menu”', 'wp-catalog-commerce' ); ?></label>
				<label class="cmm-choice"><input type="checkbox" name="s[fx_show_min]" value="1" <?php checked( ! empty( $s['fx_show_min'] ) ); ?>> <?php esc_html_e( '“minimum N persons”', 'wp-catalog-commerce' ); ?></label>
				<label class="cmm-choice"><input type="checkbox" name="s[fx_show_child]" value="1" <?php checked( ! empty( $s['fx_show_child'] ) ); ?>> <?php esc_html_e( 'The price for children', 'wp-catalog-commerce' ); ?></label>
			</div>
		</div>

		<div class="cmm-card cmm-dishcontent">
			<?php $tip = __( 'What the dishes of a complex menu show (their own settings, not the dish cards’). Compact shows the names only.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the dishes', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-dishcontent__list">
				<?php
				$parts = array(
					'fx_show_images'    => __( 'Photo', 'wp-catalog-commerce' ),
					'fx_show_badges'    => __( 'Markers (Popular, New, Vegan …)', 'wp-catalog-commerce' ),
					'fx_show_desc'      => __( 'Description', 'wp-catalog-commerce' ),
					'fx_show_ingr'      => __( 'Ingredients', 'wp-catalog-commerce' ),
					'fx_show_allergens' => __( 'Allergens', 'wp-catalog-commerce' ),
				);
				?>
				<?php foreach ( $parts as $k => $label ) : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'Of the whole complex menu (the set card, the compact box). The icons choose the screen; empty on the computer: as now (the greyed number, it follows the layout); on a tablet or phone: as on the larger screen.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'fx' ); ?>
				<div>
					<p class="cmm-field"><label for="cmm-fx-border-style">Border-style</label>
						<select id="cmm-fx-border-style" name="s[fx_border_style]">
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['fx_border_style'] ? 'solid' : $s['fx_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
			</div>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'Empty: as now (the colour shown).', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Colors' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-namepic">
				<?php
				$colors = array(
					'bg'     => array( 'Background', in_array( $layout, array( 'card', 'compact' ), true ) ? (string) $s['card_color'] : 'rgba(0,0,0,0)' ),
					'color'  => array( 'Color', (string) $s['text_color'] ),
					'bcolor' => array( 'Border-color', 'rgba(0,0,0,0.1)' ),
				);
				?>
				<?php foreach ( $colors as $k => $c ) : ?>
					<div class="cmm-field">
						<label><?php echo esc_html( $c[0] ); ?></label>
						<?php self::color_pick( 's[fx_' . $k . ']', (string) $s[ 'fx_' . $k ], $c[1], $c[0], true ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cmm-card">
			<?php $tip = __( 'The shadow of the whole complex menu; off by default.', 'wp-catalog-commerce' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( 'Shadow' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::shadow_fields( $s, 'fx', array(), 'fx' ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance in three tabs, in the order the customers meet
	 * them: choosing a menu, the search, the dish cards.
	 *
	 * @param array $s Settings.
	 */
	protected static function design_section( $s ) {
		$tabs = array(
			'menus'  => __( 'Choosing a menu', 'wp-catalog-commerce' ),
			'search' => __( 'Search', 'wp-catalog-commerce' ),
			'dishes' => __( 'Dish cards', 'wp-catalog-commerce' ),
			'window' => __( 'Dish window', 'wp-catalog-commerce' ),
			'fixed'  => __( 'Complex menu', 'wp-catalog-commerce' ),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Appearance', 'wp-catalog-commerce' ); ?>" data-remember="design">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-sub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-menus" role="tabpanel" aria-labelledby="cmm-sub-menus" data-sub="menus">
			<div class="cmm-card">
				<?php $tip = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → General).', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Several menus on a page', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<p class="cmm-field"><label for="cmm-menus-nav" class="screen-reader-text"><?php esc_html_e( 'Several menus on a page: choosing a menu', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-menus-nav" name="s[menus_nav]">
						<option value="tabs" <?php selected( 'tabs', $s['menus_nav'] ); ?>><?php esc_html_e( 'Tabs (buttons with the names)', 'wp-catalog-commerce' ); ?></option>
						<option value="images" <?php selected( 'images', $s['menus_nav'] ); ?>><?php esc_html_e( 'Pictures (a picture with the name)', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
			</div>
			<?php self::tabs_cards( $s ); ?>
			<?php
			$all_id  = (int) $s['menus_all_img'];
			$all_url = $all_id ? wp_get_attachment_image_url( $all_id, 'medium' ) : '';
			?>
			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<h3><?php esc_html_e( 'Layout of the pictures', 'wp-catalog-commerce' ); ?></h3>
				<fieldset class="cmm-field cmm-tilepick">
					<legend class="screen-reader-text"><?php esc_html_e( 'Layout of the pictures', 'wp-catalog-commerce' ); ?></legend>
					<div class="cmm-tilepick__list">
						<?php foreach ( cmm_menu_tile_layouts() as $k => $label ) : ?>
							<label class="cmm-tilepick__item">
								<input type="radio" name="s[menus_tile]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $s['menus_tile'] ); ?>>
								<span class="cmm-tilepick__demo cmm-tilepick__demo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><span class="cmm-tilepick__pic"></span><span class="cmm-tilepick__cap"><b></b><i></i></span></span>
								<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<label class="cmm-choice"><input type="checkbox" name="s[menus_tile_count]" value="1" <?php checked( ! empty( $s['menus_tile_count'] ) ); ?>> <?php esc_html_e( 'Show the number of dishes', 'wp-catalog-commerce' ); ?></label>
				</fieldset>

			</div>

			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<h3><?php esc_html_e( 'Size and shape', 'wp-catalog-commerce' ); ?></h3>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::device_field( 'menus_cols', 'Columns', (array) $s['menus_cols'], array( 'choices' => range( 1, 6 ) ) ); ?>
					<?php self::device_field( 'menus_gap', 'Gap', (array) $s['menus_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px' ) ); ?>
					<p class="cmm-field"><label for="cmm-menus-ratio"><?php echo esc_html( 'Aspect-ratio' ); ?></label>
						<select id="cmm-menus-ratio" name="s[menus_ratio]">
							<?php foreach ( cmm_menu_tile_ratios() as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['menus_ratio'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="cmm-field cmm-ratio-own"<?php echo 'custom' === $s['menus_ratio'] ? '' : ' hidden'; ?>><span class="cmm-ratio-own__label"><?php echo esc_html( 'Width : height' ); ?></span>
						<span class="cmm-ratio-own__inputs"><input type="number" name="s[menus_ratio_w]" min="1" max="50" step="1" value="<?php echo (int) $s['menus_ratio_w']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Width', 'wp-catalog-commerce' ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[menus_ratio_h]" min="1" max="50" step="1" value="<?php echo (int) $s['menus_ratio_h']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Height', 'wp-catalog-commerce' ); ?>"></span>
					</p>
				</div>

			</div>

			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<?php
				$tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on a tablet or phone: as on the larger screen; empty on the computer: 0. Frame 0: no frame. The chosen menu gets a frame of the main colour.', 'wp-catalog-commerce' ) . ' ' .
					__( 'Outer space: around each picture, added to the space between them. Inner space: between the frame and the picture, in the card colour. Corners in %: 50% makes a circle or an oval.', 'wp-catalog-commerce' ) . ' ' .
					__( 'hover and active: the border is drawn over the picture (it does not move); empty: none. border-radius, border-style empty: as normal; border-color empty: the main colour. margin and padding are the same in every state.', 'wp-catalog-commerce' );
				// A border on any screen: its style and colour are shown (admin-cart.js keeps it so).
				$has_border = false;
				foreach ( cmm_box_value( $s['menus_border'], 6 ) as $parts ) {
					foreach ( $parts as $v ) {
						$has_border = $has_border || ( '' !== $v && (int) $v > 0 );
					}
				}
				?>
				<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-row cmm-boxrow">
					<?php self::frame_field( $s ); ?>
					<div class="cmm-borderlook"<?php echo $has_border ? '' : ' hidden'; ?>>
						<?php foreach ( array( 'normal', 'hover', 'active' ) as $st ) : ?>
							<?php $sfx = 'normal' === $st ? '' : '_' . $st; ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<p class="cmm-field"><label for="cmm-menus-border-style<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>">Border-style</label>
									<select id="cmm-menus-border-style<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>" name="s[menus_border_style<?php echo esc_attr( $sfx ); ?>]">
										<?php if ( 'normal' !== $st ) : ?>
											<option value="" <?php selected( '', $s[ 'menus_border_style' . $sfx ] ); ?>><?php esc_html_e( 'As normal', 'wp-catalog-commerce' ); ?></option>
										<?php endif; ?>
										<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
											<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, $s[ 'menus_border_style' . $sfx ] ); ?>><?php echo esc_html( $bs ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<div class="cmm-field cmm-boxrow__color">
									<label>Border-color</label>
									<?php self::color_pick( 's[menus_border_color' . $sfx . ']', (string) $s[ 'menus_border_color' . $sfx ], 'normal' === $st ? '#e5e5e5' : (string) $s['accent_color'], 'border-color', 'normal' !== $st ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

			</div>

			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'hover and active: “As normal” keeps the normal shadow; “Own” sets its own (empty numbers: as normal); “None”: no shadow.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php echo esc_html( 'Shadow' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<?php self::shadow_fields( $s, 'menus' ); ?>
			</div>

			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'Empty: as the layout (normal) or as normal (hover, active). color: the name. overlay: how dark the picture is, only for the “darkened” layouts. scale: the picture bigger or smaller (1 = as it is; hover by default 1.05).', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php echo esc_html( 'Name & picture' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<?php
				$ph = array(
					'normal' => array( 'overlay' => '40', 'scale' => '1' ),
					'hover'  => array( 'overlay' => '50', 'scale' => '1.05' ),
					'active' => array( 'overlay' => '', 'scale' => '' ),
				);
				?>
				<?php foreach ( array( 'normal', 'hover', 'active' ) as $st ) : ?>
					<?php $sfx = 'normal' === $st ? '' : '_' . $st; ?>
					<div class="cmm-stateonly cmm-namepic" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-field">
							<label>Color</label>
							<?php self::color_pick( 's[menus_name_color' . $sfx . ']', (string) $s[ 'menus_name_color' . $sfx ], 'active' === $st ? (string) $s['accent_color'] : (string) $s['text_color'], 'color', true ); ?>
						</div>
						<p class="cmm-field"><label for="cmm-menus-overlay<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>">Overlay (%)</label>
							<input type="number" id="cmm-menus-overlay<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>" name="s[menus_overlay<?php echo esc_attr( $sfx ); ?>]" min="0" max="90" step="1" value="<?php echo esc_attr( (string) $s[ 'menus_overlay' . $sfx ] ); ?>" placeholder="<?php echo esc_attr( $ph[ $st ]['overlay'] ); ?>">
						</p>
						<p class="cmm-field"><label for="cmm-menus-scale<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>">Scale</label>
							<input type="number" id="cmm-menus-scale<?php echo esc_attr( str_replace( '_', '-', $sfx ) ); ?>" name="s[menus_scale<?php echo esc_attr( $sfx ); ?>]" min="0.5" max="2" step="0.01" value="<?php echo esc_attr( (string) $s[ 'menus_scale' . $sfx ] ); ?>" placeholder="<?php echo esc_attr( $ph[ $st ]['scale'] ); ?>">
						</p>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'Without a picture “All” shows small squares. The pictures of the menus: in each menu (Menus → the menu → Picture of the menu); a menu without one shows the first letter of its name.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Picture for “All”', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<?php self::image_tile( 's[menus_all_img]', $all_id, (string) $all_url, __( 'Remove image', 'wp-catalog-commerce' ) ); ?>
			</div>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-search" role="tabpanel" aria-labelledby="cmm-sub-search" data-sub="search" hidden>
			<?php self::search_card( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-dishes" role="tabpanel" aria-labelledby="cmm-sub-dishes" data-sub="dishes" hidden>
			<?php self::dish_cards( $s ); ?>
			<div class="cmm-card cmm-dishcontent">
				<?php $tip = __( 'What the dish cards show, for all menus. What is off here is still in the dish window (Click on a dish: Open the dish in a window). Photos: on a single page they can be changed with the shortcode options (Settings → General).', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the cards', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-dishcontent__list">
					<label class="cmm-choice"><input type="checkbox" name="s[show_images]" value="1" <?php checked( $s['show_images'] ); ?>> <?php esc_html_e( 'Photo', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="checkbox" name="s[show_prices]" value="1" <?php checked( $s['show_prices'] ); ?>> <?php esc_html_e( 'Price', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="checkbox" name="s[show_badges]" value="1" <?php checked( ! empty( $s['show_badges'] ) ); ?>> <?php esc_html_e( 'Markers (Popular, New, Vegan …)', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="checkbox" id="cmm-show-desc" name="s[show_desc]" value="1" <?php checked( ! empty( $s['show_desc'] ) ); ?>> <?php esc_html_e( 'Description', 'wp-catalog-commerce' ); ?></label>
					<div class="cmm-dishcontent__sub cmm-desc-more"<?php echo empty( $s['show_desc'] ) ? ' hidden' : ''; ?>>
						<p class="cmm-field"><label for="cmm-desc-lines" class="screen-reader-text"><?php esc_html_e( 'Description in the card', 'wp-catalog-commerce' ); ?></label>
							<select id="cmm-desc-lines" name="s[desc_lines]">
								<?php foreach ( array( 2, 3, 4, 5, 6 ) as $n ) : ?>
									<?php /* translators: %d: number of lines */ ?>
									<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $n, (int) $s['desc_lines'] ); ?>><?php echo esc_html( sprintf( _n( 'Shortened to %d line', 'Shortened to %d lines', $n, 'wp-catalog-commerce' ), $n ) ); ?></option>
								<?php endforeach; ?>
								<option value="0" <?php selected( 0, (int) $s['desc_lines'] ); ?>><?php esc_html_e( 'Whole description', 'wp-catalog-commerce' ); ?></option>
							</select>
						</p>
					</div>
					<label class="cmm-choice"><input type="checkbox" name="s[show_ingr]" value="1" <?php checked( ! empty( $s['show_ingr'] ) ); ?>> <?php esc_html_e( 'Ingredients', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="checkbox" name="s[show_allergens]" value="1" <?php checked( ! empty( $s['show_allergens'] ) ); ?>> <?php esc_html_e( 'Allergens', 'wp-catalog-commerce' ); ?></label>
					<label class="cmm-choice"><input type="checkbox" name="s[show_add]" value="1" <?php checked( ! empty( $s['show_add'] ) ); ?>> <?php esc_html_e( 'Button “Add” (to the cart)', 'wp-catalog-commerce' ); ?></label>
				</div>
			</div>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-window" role="tabpanel" aria-labelledby="cmm-sub-window" data-sub="window" hidden>
			<?php self::dm_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-fixed" role="tabpanel" aria-labelledby="cmm-sub-fixed" data-sub="fixed" hidden>
			<?php self::fx_cards( $s ); ?>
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
				<h3><?php esc_html_e( 'Search', 'wp-catalog-commerce' ); ?></h3>
				<label class="cmm-choice"><input type="checkbox" id="cmm-search-show" name="s[search_show]" value="1" <?php checked( ! empty( $s['search_show'] ) ); ?>> <?php esc_html_e( 'Show the search field', 'wp-catalog-commerce' ); ?></label>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The name is always searched. The description has many words, so it often finds dishes nobody meant – better left off.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'What is searched', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'Look for the words in', 'wp-catalog-commerce' ); ?></legend>
					<?php foreach ( cmm_search_fields() as $k => $label ) : ?>
						<label class="cmm-choice"><input type="checkbox" name="s[search_in][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( 'name' === $k || in_array( $k, (array) $s['search_in'], true ) ); ?><?php disabled( 'name', $k ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<p class="cmm-field"><label for="cmm-search-scope"><?php esc_html_e( 'Where to search', 'wp-catalog-commerce' ); ?></label>
					<select id="cmm-search-scope" name="s[search_scope]">
						<option value="all" <?php selected( 'all', $s['search_scope'] ); ?>><?php esc_html_e( 'In all menus (the chosen menu is set aside while searching)', 'wp-catalog-commerce' ); ?></option>
						<option value="menu" <?php selected( 'menu', $s['search_scope'] ); ?>><?php esc_html_e( 'Only in the chosen menu or category', 'wp-catalog-commerce' ); ?></option>
					</select>
				</p>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The text in the field and “Dishes found:” can be changed in Settings → Texts.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'The field', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-sizegrid cmm-sizegrid--search">
					<p class="cmm-field"><label for="cmm-search-place"><?php esc_html_e( 'Place of the field', 'wp-catalog-commerce' ); ?></label>
						<select id="cmm-search-place" name="s[search_place]">
							<option value="top" <?php selected( 'top', $s['search_place'] ); ?>><?php esc_html_e( 'Above the choice of menu and categories', 'wp-catalog-commerce' ); ?></option>
							<option value="below" <?php selected( 'below', $s['search_place'] ); ?>><?php esc_html_e( 'Under the choice of menu and categories', 'wp-catalog-commerce' ); ?></option>
							<option value="filters" <?php selected( 'filters', $s['search_place'] ); ?>><?php esc_html_e( 'In one row with the filters', 'wp-catalog-commerce' ); ?></option>
							<option value="dishes" <?php selected( 'dishes', $s['search_place'] ); ?>><?php esc_html_e( 'Over the dishes (under the filters)', 'wp-catalog-commerce' ); ?></option>
						</select>
					</p>
					<p class="cmm-field"><label for="cmm-search-width"><?php esc_html_e( 'Width of the field', 'wp-catalog-commerce' ); ?></label>
						<select id="cmm-search-width" name="s[search_width]">
							<option value="full" <?php selected( 'full', $s['search_width'] ); ?>><?php esc_html_e( 'Whole width', 'wp-catalog-commerce' ); ?></option>
							<option value="narrow" <?php selected( 'narrow', $s['search_width'] ); ?>><?php esc_html_e( 'Narrow', 'wp-catalog-commerce' ); ?></option>
						</select>
					</p>
					<p class="cmm-field cmm-search-align"<?php echo 'narrow' === $s['search_width'] ? '' : ' hidden'; ?>><label for="cmm-search-align"><?php esc_html_e( 'Alignment', 'wp-catalog-commerce' ); ?></label>
						<select id="cmm-search-align" name="s[search_align]">
							<option value="left" <?php selected( 'left', $s['search_align'] ); ?>><?php esc_html_e( 'Left', 'wp-catalog-commerce' ); ?></option>
							<option value="center" <?php selected( 'center', $s['search_align'] ); ?>><?php esc_html_e( 'Centre', 'wp-catalog-commerce' ); ?></option>
						</select>
					</p>
				</div>
				<label class="cmm-choice"><input type="checkbox" name="s[search_clear]" value="1" <?php checked( ! empty( $s['search_clear'] ) ); ?>> <?php esc_html_e( 'Button “×” to empty the field', 'wp-catalog-commerce' ); ?></label>
				<label class="cmm-choice"><input type="checkbox" name="s[search_count]" value="1" <?php checked( ! empty( $s['search_count'] ) ); ?>> <?php esc_html_e( 'Show how many dishes were found', 'wp-catalog-commerce' ); ?></label>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. The search button takes the corners of the field.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php echo esc_html( 'Margin, border, padding & radius' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-row cmm-boxrow">
					<?php self::frame_field( $s, 'search' ); ?>
					<div>
						<p class="cmm-field"><label for="cmm-search-border-style">Border-style</label>
							<select id="cmm-search-border-style" name="s[search_border_style]">
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['search_border_style'] ? 'solid' : $s['search_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					</div>
				</div>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'focus: while the field is clicked and typed in. Empty: as now (the colour shown); focus empty: as normal. Without its own focus border-color the field gets an outline of the main colour.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php echo esc_html( 'Colors' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'focus' ), 'search' ); ?></span></h3>
				<?php $now = array( 'bg' => '#ffffff', 'color' => (string) $s['text_color'], 'bcolor' => 'rgba(0,0,0,0.1)' ); ?>
				<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
					<div class="cmm-stateonly cmm-namepic" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
						<?php foreach ( array( 'bg' => 'Background', 'color' => 'Color', 'bcolor' => 'Border-color' ) as $k => $label ) : ?>
							<?php
							// What the empty field shows: now's colour; focus: normal's (the border: the main colour).
							$normal = '' !== (string) $s[ 'search_' . $k ] ? (string) $s[ 'search_' . $k ] : $now[ $k ];
							$shown  = 'normal' === $st ? $now[ $k ] : ( 'bcolor' === $k && '' === (string) $s['search_bcolor'] ? (string) $s['accent_color'] : $normal );
							?>
							<div class="cmm-field">
								<label><?php echo esc_html( $label ); ?></label>
								<?php self::color_pick( 's[search_' . $k . $sfx . ']', (string) $s[ 'search_' . $k . $sfx ], $shown, $label, true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php $tip = __( 'The dishes are found while typing; the button also searches and hides the keyboard on a phone (with an empty field it puts the cursor there). Its text: Settings → Texts (“Search”). Colours empty: the main colour and white; hover empty: a little darker.', 'wp-catalog-commerce' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Search button', 'wp-catalog-commerce' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<label class="cmm-choice"><input type="checkbox" id="cmm-search-btn" name="s[search_button]" value="1" <?php checked( ! empty( $s['search_button'] ) ); ?>> <?php esc_html_e( 'Show a search button', 'wp-catalog-commerce' ); ?></label>
				<div class="cmm-searchbtn__more"<?php echo empty( $s['search_button'] ) ? ' hidden' : ''; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--search">
						<p class="cmm-field"><label for="cmm-search-btn-view"><?php esc_html_e( 'Look', 'wp-catalog-commerce' ); ?></label>
							<select id="cmm-search-btn-view" name="s[search_btn_view]">
								<option value="icon" <?php selected( 'icon', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon', 'wp-catalog-commerce' ); ?></option>
								<option value="text" <?php selected( 'text', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Text', 'wp-catalog-commerce' ); ?></option>
								<option value="both" <?php selected( 'both', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon and text', 'wp-catalog-commerce' ); ?></option>
							</select>
						</p>
						<p class="cmm-field"><label for="cmm-search-btn-place"><?php esc_html_e( 'Place', 'wp-catalog-commerce' ); ?></label>
							<select id="cmm-search-btn-place" name="s[search_btn_place]">
								<option value="inside" <?php selected( 'inside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'In the field, on the right', 'wp-catalog-commerce' ); ?></option>
								<option value="outside" <?php selected( 'outside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'Next to the field', 'wp-catalog-commerce' ); ?></option>
							</select>
						</p>
					</div>
					<div class="cmm-namepic">
						<?php
						$colors = array(
							'bg'          => array( 'Background', (string) $s['accent_color'] ),
							'color'       => array( 'Color', '#ffffff' ),
							'bg_hover'    => array( 'Background :hover', (string) $s['accent_color'] ),
							'color_hover' => array( 'Color :hover', '#ffffff' ),
						);
						?>
						<?php foreach ( $colors as $k => $c ) : ?>
							<div class="cmm-field">
								<label><?php echo esc_html( $c[0] ); ?></label>
								<?php self::color_pick( 's[search_btn_' . $k . ']', (string) $s[ 'search_btn_' . $k ], $c[1], $c[0], true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		<?php
	}

	/**
	 * Settings → Appearance: choice of the design of the menu on the website.
	 *
	 * @param array $s Settings.
	 */
	protected static function design_choices( $s ) {
		$current = cmm_design();
		?>
		<div class="cmm-card">
			<h3 id="cmm-design-title"><?php esc_html_e( 'Menu design', 'wp-catalog-commerce' ); ?></h3>
			<div class="cmm-designs" role="radiogroup" aria-labelledby="cmm-design-title">
				<?php foreach ( cmm_designs() as $key => $design ) : ?>
					<label class="cmm-design">
						<input type="radio" name="s[design]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $current ); ?>>
						<span class="cmm-design__mock cmm-design__mock--<?php echo esc_attr( $key ); ?>" aria-hidden="true" style="--mock-accent:<?php echo esc_attr( $s['accent_color'] ); ?>;--mock-card:<?php echo esc_attr( $s['card_color'] ); ?>;--mock-bg:<?php echo esc_attr( $s['bg_color'] ); ?>">
							<i class="t"></i><i class="l"></i><i class="c"></i><i class="c"></i><i class="c"></i>
						</span>
						<span class="cmm-design__name"><?php echo esc_html( $design['name'] ); ?></span>
						<span class="cmm-design__desc"><?php echo esc_html( $design['description'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<p class="cmm-hint"><?php esc_html_e( 'More designs will come. Colours and fonts apply to all of them.', 'wp-catalog-commerce' ); ?></p>
		</div>
		<?php
	}

	public static function page_settings() {
		$s        = cmm_settings();
		$defaults = cmm_default_settings();
		$users    = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Settings', 'wp-catalog-commerce' ); ?></h1>
			<?php self::notice(); ?>
			<div class="cmm-settings">
				<nav class="cmm-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'wp-catalog-commerce' ); ?>">
					<?php foreach ( self::settings_tabs() as $key => $tab ) : ?>
						<a class="cmm-settings__link" href="#cmm-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><span class="dashicons <?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[0] ); ?></a>
					<?php endforeach; ?>
				</nav>

				<div class="cmm-settings__body">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form">
						<?php wp_nonce_field( 'cmm_save_settings' ); ?>
						<input type="hidden" name="action" value="cmm_save_settings">
						<input type="hidden" name="tab" value="general">

						<?php self::panel_open( 'general' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Business type', 'wp-catalog-commerce' ); ?></h3>
								<?php
								$types   = cmm_business_types();
								$current = cmm_business_type();
								?>
								<p class="cmm-field"><label for="cmm-business" class="screen-reader-text"><?php esc_html_e( 'Business type', 'wp-catalog-commerce' ); ?></label>
									<select id="cmm-business" name="s[business]" aria-describedby="cmm-business-desc">
										<?php foreach ( $types as $key => $type ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $current ); ?>><?php echo esc_html( $type['name'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<p class="cmm-hint" id="cmm-business-desc"><?php echo esc_html( $types[ $current ]['description'] ); ?></p>
								<?php if ( count( $types ) < 2 ) : ?>
									<p class="cmm-hint"><?php esc_html_e( 'More business types will be added later.', 'wp-catalog-commerce' ); ?></p>
								<?php endif; ?>
							</div>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Language', 'wp-catalog-commerce' ); ?></h3>
								<div class="cmm-row">
									<?php
									$langs = array(
										'lang_admin' => __( 'Language in the admin', 'wp-catalog-commerce' ),
										'lang_site'  => __( 'Language on the website', 'wp-catalog-commerce' ),
									);
									foreach ( $langs as $k => $label ) :
										?>
										<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
											<select id="cmm-<?php echo esc_attr( $k ); ?>" name="s[<?php echo esc_attr( $k ); ?>]">
												<option value="" <?php selected( '', $s[ $k ] ); ?>><?php esc_html_e( 'As in the system', 'wp-catalog-commerce' ); ?></option>
												<?php foreach ( CMM_I18n::languages() as $locale => $name ) : ?>
													<option value="<?php echo esc_attr( $locale ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>" <?php selected( $locale, $s[ $k ] ); ?>><?php echo esc_html( $name ); ?></option>
												<?php endforeach; ?>
											</select>
										</p>
									<?php endforeach; ?>
								</div>
							</div>
							<?php self::shortcode_help(); ?>
						</section>

						<?php self::panel_open( 'design' ); ?>
							<?php self::design_section( $s ); ?>
						</section>

						<?php self::panel_open( 'colors' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Colours', 'wp-catalog-commerce' ); ?></h3>
								<div class="cmm-row">
									<?php
									$colors = array(
										'accent_color' => __( 'Main colour (buttons, headings)', 'wp-catalog-commerce' ),
										'text_color'   => __( 'Text colour', 'wp-catalog-commerce' ),
										'muted_color'  => __( 'Muted text', 'wp-catalog-commerce' ),
										'bg_color'     => __( 'Background', 'wp-catalog-commerce' ),
										'card_color'   => __( 'Card background', 'wp-catalog-commerce' ),
									);
									foreach ( $colors as $k => $label ) :
										?>
										<div class="cmm-field">
											<label id="cmm-color-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
											<span class="cmm-color-pick" data-default="<?php echo esc_attr( $defaults[ $k ] ); ?>">
												<input type="hidden" class="cmm-color-pick__value" name="s[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $s[ $k ] ); ?>">
												<button type="button" class="cmm-color-pick__swatch" aria-label="<?php echo esc_attr( $label ); ?>"><span class="cmm-color-pick__chip" aria-hidden="true" style="background-color:<?php echo esc_attr( $s[ $k ] ); ?>"></span></button>
												<code class="cmm-color-pick__code"><?php echo esc_html( $s[ $k ] ); ?></code>
											</span>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Fonts and sizes', 'wp-catalog-commerce' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-font-family"><?php echo esc_html( 'Font-family (' . __( 'empty or “inherit” = as the website', 'wp-catalog-commerce' ) . ')' ); ?></label><input type="text" id="cmm-font-family" name="s[font_family]" value="<?php echo esc_attr( $s['font_family'] ); ?>" placeholder="inherit"></p>
									<p class="cmm-field"><label for="cmm-heading-font"><?php echo esc_html( 'Font-family (headings)' ); ?></label><input type="text" id="cmm-heading-font" name="s[heading_font]" value="<?php echo esc_attr( $s['heading_font'] ); ?>" placeholder="inherit"></p>
								</div>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-font-size"><?php echo esc_html( 'Font-size (px)' ); ?></label><input type="number" id="cmm-font-size" min="12" max="24" name="s[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-radius"><?php echo esc_html( 'Border-radius (px)' ); ?></label><input type="number" id="cmm-radius" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>" class="small-text"></p>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'prices' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Currency', 'wp-catalog-commerce' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-currency"><?php esc_html_e( 'Currency', 'wp-catalog-commerce' ); ?></label><input type="text" id="cmm-currency" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-currency-position"><?php esc_html_e( 'Display', 'wp-catalog-commerce' ); ?></label>
										<select id="cmm-currency-position" name="s[currency_position]">
											<option value="after" <?php selected( 'after', $s['currency_position'] ); ?>>249 kr</option>
											<option value="before" <?php selected( 'before', $s['currency_position'] ); ?>>kr 249</option>
											<option value="dash" <?php selected( 'dash', $s['currency_position'] ); ?>>249,-</option>
										</select>
									</p>
									<p class="cmm-field"><label for="cmm-decimals"><?php esc_html_e( 'Decimals', 'wp-catalog-commerce' ); ?></label>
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
								<p><?php esc_html_e( 'Menu access only for an employee: Users → Add New, role “Menu manager”.', 'wp-catalog-commerce' ); ?></p>
								<?php if ( $users ) : ?>
									<p><strong><?php esc_html_e( 'Menu managers now:', 'wp-catalog-commerce' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
								<?php endif; ?>
								<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user', 'wp-catalog-commerce' ); ?></a></p>
							</div>
						</section>

						<div class="cmm-savebar"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Save settings', 'wp-catalog-commerce' ); ?></button></div>
					</form>

					<?php self::panel_open( 'import' ); ?>
						<?php self::backup_section(); ?>
					</section>
				</div>
			</div>
		</div>
		<?php
	}

	public static function handle_save_settings() {
		self::guard( 'cmm_save_settings', 'cmm_manage_settings' );
		$in  = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$d   = cmm_default_settings();
		$out = array();
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'bg_color', 'card_color' ) as $k ) {
			$c         = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		foreach ( array( 'font_family', 'heading_font', 'currency' ) as $k ) {
			$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}
		$out['currency']          = $out['currency'] ? $out['currency'] : 'kr';
		$out['currency_position'] = in_array( isset( $in['currency_position'] ) ? $in['currency_position'] : '', array( 'after', 'before', 'dash' ), true ) ? $in['currency_position'] : 'after';
		$out['decimals']          = 2 === (int) ( isset( $in['decimals'] ) ? $in['decimals'] : 0 ) ? 2 : 0;
		$out['font_size']         = max( 12, min( 24, absint( isset( $in['font_size'] ) ? $in['font_size'] : 16 ) ) );
		$out['radius']            = max( 0, min( 30, absint( isset( $in['radius'] ) ? $in['radius'] : 10 ) ) );
		foreach ( array( 'show_images', 'show_prices', 'show_desc', 'show_ingr', 'show_allergens', 'show_badges', 'show_add' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$lines             = absint( isset( $in['desc_lines'] ) ? $in['desc_lines'] : 3 );
		$out['desc_lines'] = $lines ? max( 2, min( 6, $lines ) ) : 0;
		$out['dish_click'] = isset( $in['dish_click'] ) && 'modal' === $in['dish_click'] ? 'modal' : 'expand';
		$out['menus_nav']  = isset( $in['menus_nav'] ) && 'images' === $in['menus_nav'] ? 'images' : 'tabs';
		$all_img              = absint( isset( $in['menus_all_img'] ) ? $in['menus_all_img'] : 0 );
		$out['menus_all_img'] = $all_img && wp_attachment_is_image( $all_img ) ? $all_img : 0;
		$tile                 = isset( $in['menus_tile'] ) ? (string) $in['menus_tile'] : '';
		$tile                 = 'band' === $tile ? 'above' : $tile;
		$out['menus_tile']    = isset( cmm_menu_tile_layouts()[ $tile ] ) ? $tile : 'below';
		$out['menus_tile_count'] = empty( $in['menus_tile_count'] ) ? 0 : 1;
		$ratio                    = isset( $in['menus_ratio'] ) ? (string) $in['menus_ratio'] : 'auto';
		$out['menus_ratio']       = isset( cmm_menu_tile_ratios()[ $ratio ] ) ? $ratio : 'auto';
		$out['menus_ratio_w']     = max( 1, min( 50, absint( isset( $in['menus_ratio_w'] ) ? $in['menus_ratio_w'] : 4 ) ) );
		$out['menus_ratio_h']     = max( 1, min( 50, absint( isset( $in['menus_ratio_h'] ) ? $in['menus_ratio_h'] : 3 ) ) );
		// Spaces, frame and corners: four numbers on each screen, each with its unit
		// (px or %, % at most 50; the frame px only); set together, the four are the first.
		$boxes = array(
			'menus_radius'  => array( 100, true ),
			'menus_border'  => array( 6, false ),
			'menus_margin'  => array( 60, true ),
			'menus_padding' => array( 40, true ),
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
			// Computer: an empty number is 0 (deleted). Tablet and phone: empty = as the larger screen.
			foreach ( $box['d'] as $i => $v ) {
				$box['d'][ $i ] = '' === $v ? 0 : $v;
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
			$fw = cmm_box_value( isset( $in[ 'menus_border_' . $st ] ) && is_array( $in[ 'menus_border_' . $st ] ) ? $in[ 'menus_border_' . $st ] : array(), 6 );
			$rd = cmm_box_clamp( cmm_box_value( isset( $in[ 'menus_radius_' . $st ] ) && is_array( $in[ 'menus_radius_' . $st ] ) ? $in[ 'menus_radius_' . $st ] : array(), 100 ), $out['menus_radius_unit'], 50 );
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
		// Name & picture: the name's colour, the darkening, the scale – each state.
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			$out[ 'menus_name_color' . $sfx ] = cmm_sanitize_color( isset( $in[ 'menus_name_color' . $sfx ] ) ? $in[ 'menus_name_color' . $sfx ] : '' );
			$out[ 'menus_overlay' . $sfx ]    = $num( isset( $in[ 'menus_overlay' . $sfx ] ) ? $in[ 'menus_overlay' . $sfx ] : '', 0, 90 );
			$out[ 'menus_scale' . $sfx ]      = $num( isset( $in[ 'menus_scale' . $sfx ] ) ? $in[ 'menus_scale' . $sfx ] : '', 0.5, 2, true );
		}
		$bc                       = cmm_sanitize_color( isset( $in['menus_border_color'] ) ? $in['menus_border_color'] : '' );
		$out['menus_border_color'] = $bc ? $bc : '#e5e5e5';
		foreach ( array( 'd' => array( 4, 16 ), 't' => array( 3, 14 ), 'm' => array( 2, 10 ) ) as $dev => $def ) {
			$out['menus_cols'][ $dev ] = max( 1, min( 6, absint( isset( $in['menus_cols'][ $dev ] ) ? $in['menus_cols'][ $dev ] : $def[0] ) ) );
			$out['menus_gap'][ $dev ]  = max( 0, min( 60, absint( isset( $in['menus_gap'][ $dev ] ) ? $in['menus_gap'][ $dev ] : $def[1] ) ) );
		}
		// The menus as tabs: empty numbers and colours stay empty (= as the look, cmm_tab_styles()).
		$out['tabs_style'] = isset( $in['tabs_style'] ) && isset( cmm_tab_styles()[ $in['tabs_style'] ] ) ? $in['tabs_style'] : 'pill';
		// On each screen; tablet and phone empty: as the larger screen.
		$lists = array(
			'tabs_align'       => array( 'start', 'center', 'end', 'stretch' ),
			'tabs_wrap'        => array( 'scroll', 'wrap' ),
			'tabs_font_weight' => array( '300', '400', '500', '600', '700', '800' ),
			'tabs_transform'   => array( 'none', 'uppercase', 'capitalize' ),
		);
		$first = array( 'tabs_align' => 'start', 'tabs_wrap' => 'scroll', 'tabs_font_weight' => '', 'tabs_transform' => 'none' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( $lists as $k => $ok ) {
				$v                 = isset( $in[ $k ][ $dev ] ) ? (string) $in[ $k ][ $dev ] : '';
				$out[ $k ][ $dev ] = in_array( $v, $ok, true ) ? $v : ( 'd' === $dev ? $first[ $k ] : '' );
			}
			$out['tabs_gap'][ $dev ]       = $num( isset( $in['tabs_gap'][ $dev ] ) ? $in['tabs_gap'][ $dev ] : '', 0, 60 );
			$out['tabs_font_size'][ $dev ] = $num( isset( $in['tabs_font_size'][ $dev ] ) ? $in['tabs_font_size'][ $dev ] : '', 10, 40 );
			$out['tabs_letter'][ $dev ]    = $num( isset( $in['tabs_letter'][ $dev ] ) ? $in['tabs_letter'][ $dev ] : '', -2, 10, true );
		}
		foreach ( array( 'tabs_margin' => array( 60, true ), 'tabs_border' => array( 6, false ), 'tabs_padding' => array( 40, true ), 'tabs_radius' => array( 100, true ), 'search_margin' => array( 60, true ), 'search_border' => array( 6, false ), 'search_padding' => array( 40, true ), 'search_radius' => array( 100, true ) ) as $k => $def ) {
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
		$out['tabs_border_style'] = isset( $in['tabs_border_style'] ) && in_array( $in['tabs_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['tabs_border_style'] : '';
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$out[ 'tabs_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ 'tabs_' . $k . $sfx ] ) ? $in[ 'tabs_' . $k . $sfx ] : '' );
			}
		}
		$out['tabs_shadow'] = empty( $in['tabs_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 12 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                            = isset( $in[ 'tabs_shadow_' . $k ] ) ? $in[ 'tabs_shadow_' . $k ] : '';
			$out[ 'tabs_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			foreach ( array( 'hover', 'active' ) as $st ) {
				$out[ 'tabs_shadow_' . $k . '_' . $st ] = $num( isset( $in[ 'tabs_shadow_' . $k . '_' . $st ] ) ? $in[ 'tabs_shadow_' . $k . '_' . $st ] : '', $lim[0], $lim[1] );
			}
		}
		$tsc                      = cmm_sanitize_color( isset( $in['tabs_shadow_color'] ) ? $in['tabs_shadow_color'] : '' );
		$out['tabs_shadow_color'] = $tsc ? $tsc : 'rgba(0,0,0,0.1)';
		foreach ( array( 'hover', 'active' ) as $st ) {
			$out[ 'tabs_shadow_mode_' . $st ]  = isset( $in[ 'tabs_shadow_mode_' . $st ] ) && in_array( $in[ 'tabs_shadow_mode_' . $st ], array( 'own', 'none' ), true ) ? $in[ 'tabs_shadow_mode_' . $st ] : '';
			$out[ 'tabs_shadow_color_' . $st ] = cmm_sanitize_color( isset( $in[ 'tabs_shadow_color_' . $st ] ) ? $in[ 'tabs_shadow_color_' . $st ] : '' );
		}
		$out['search_show']  = empty( $in['search_show'] ) ? 0 : 1;
		$out['search_in']    = array_values( array_unique( array_merge( array( 'name' ), array_intersect( array_map( 'strval', (array) ( isset( $in['search_in'] ) ? $in['search_in'] : array() ) ), array_keys( cmm_search_fields() ) ) ) ) );
		$out['search_scope'] = isset( $in['search_scope'] ) && 'menu' === $in['search_scope'] ? 'menu' : 'all';
		$out['search_place'] = isset( $in['search_place'] ) && in_array( $in['search_place'], array( 'top', 'below', 'filters', 'dishes' ), true ) ? $in['search_place'] : 'below';
		$out['search_width'] = isset( $in['search_width'] ) && 'narrow' === $in['search_width'] ? 'narrow' : 'full';
		$out['search_align'] = isset( $in['search_align'] ) && 'center' === $in['search_align'] ? 'center' : 'left';
		$out['search_clear'] = empty( $in['search_clear'] ) ? 0 : 1;
		$out['search_count'] = empty( $in['search_count'] ) ? 0 : 1;
		// Dish cards: the view, grid and list, the card's box, colours, shadow (empty: as now).
		$out['default_layout'] = isset( $in['default_layout'] ) && in_array( $in['default_layout'], array( 'list', 'grid', 'compact' ), true ) ? $in['default_layout'] : 'list';
		if ( 'compact' === $out['default_layout'] && isset( $in['list_style'] ) ) {
			$out['default_layout'] = 'list'; // From before: now a list with lines.
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['grid_cols'][ $dev ] ) ? (string) $in['grid_cols'][ $dev ] : '';
			$out['grid_cols'][ $dev ] = in_array( $v, array( '1', '2', '3', '4', '5', '6' ), true ) ? $v : '';
			$out['grid_gap'][ $dev ]  = $num( isset( $in['grid_gap'][ $dev ] ) ? $in['grid_gap'][ $dev ] : '', 0, 60 );
			$out['list_img'][ $dev ]  = $num( isset( $in['list_img'][ $dev ] ) ? $in['list_img'][ $dev ] : '', 40, 300 );
			$out['list_gap'][ $dev ]  = $num( isset( $in['list_gap'][ $dev ] ) ? $in['list_gap'][ $dev ] : '', 0, 60 );
		}
		$out['grid_ratio']   = isset( $in['grid_ratio'] ) && isset( cmm_dish_ratios()[ $in['grid_ratio'] ] ) ? (string) $in['grid_ratio'] : '';
		foreach ( array( 'grid', 'dm' ) as $p ) {
			foreach ( array( 'w' => 4, 'h' => 3 ) as $k => $def ) {
				$out[ $p . '_ratio_' . $k ] = max( 1, min( 50, absint( isset( $in[ $p . '_ratio_' . $k ] ) ? $in[ $p . '_ratio_' . $k ] : $def ) ) );
			}
		}
		$out['grid_price']   = isset( $in['grid_price'] ) && 'image' === $in['grid_price'] ? 'image' : 'name';
		$out['grid_style']   = isset( $in['grid_style'] ) && isset( cmm_grid_styles()[ $in['grid_style'] ] ) ? $in['grid_style'] : 'classic';
		$out['grid_plus']    = empty( $in['grid_plus'] ) ? 0 : 1;
		$out['grid_lift']    = empty( $in['grid_lift'] ) ? 0 : 1;
		$out['list_style']   = isset( $in['list_style'] ) && isset( cmm_list_styles()[ $in['list_style'] ] ) ? $in['list_style'] : 'cards';
		$out['list_plus']    = empty( $in['list_plus'] ) ? 0 : 1;
		$out['list_lift']    = empty( $in['list_lift'] ) ? 0 : 1;
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['list_cols'][ $dev ] ) ? (string) $in['list_cols'][ $dev ] : '';
			$out['list_cols'][ $dev ] = in_array( $v, array( '1', '2', '3' ), true ) ? $v : '';
		}
		$out['list_img_pos'] = isset( $in['list_img_pos'] ) && 'right' === $in['list_img_pos'] ? 'right' : 'left';
		$out['list_price']   = isset( $in['list_price'] ) && 'name' === $in['list_price'] ? 'name' : 'right';
		foreach ( array( 'dish_margin' => array( 60, true ), 'dish_border' => array( 6, false ), 'dish_padding' => array( 40, true ), 'dish_radius' => array( 100, true ) ) as $k => $def ) {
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
		$out['fx_layout'] = isset( $in['fx_layout'] ) && isset( cmm_fx_layouts()[ $in['fx_layout'] ] ) ? $in['fx_layout'] : 'list';
		$out['fx_place']  = isset( $in['fx_place'] ) && in_array( $in['fx_place'], array( 'top', 'bottom', 'sticky' ), true ) ? $in['fx_place'] : 'top';
		foreach ( array( 'fx_show_images', 'fx_show_desc', 'fx_show_ingr', 'fx_show_allergens', 'fx_show_badges', 'fx_show_min', 'fx_show_child', 'fx_persons', 'fx_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
			$out[ 'fx_' . $k ] = cmm_sanitize_color( isset( $in[ 'fx_' . $k ] ) ? $in[ 'fx_' . $k ] : '' );
		}
		$out['fx_border_style'] = isset( $in['fx_border_style'] ) && in_array( $in['fx_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['fx_border_style'] : '';
		foreach ( array( 'fx_margin' => array( 60, true ), 'fx_border' => array( 6, false ), 'fx_padding' => array( 40, true ), 'fx_radius' => array( 100, true ) ) as $k => $def ) {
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
		$out['dm_phone']  = isset( $in['dm_phone'] ) && 'full' === $in['dm_phone'] ? 'full' : 'sheet';
		$out['dm_close']  = isset( $in['dm_close'] ) && 'outside' === $in['dm_close'] ? 'outside' : 'inside';
		$out['dm_width']  = $num( isset( $in['dm_width'] ) ? $in['dm_width'] : '', 280, 1600 );
		$out['dm_ratio']  = isset( $in['dm_ratio'] ) && isset( cmm_dish_ratios()[ $in['dm_ratio'] ] ) ? (string) $in['dm_ratio'] : '';
		$out['dm_blur']   = $num( isset( $in['dm_blur'] ) ? $in['dm_blur'] : '', 0, 20 );
		foreach ( array( 'dm_show_images', 'dm_show_prices', 'dm_show_badges', 'dm_show_desc', 'dm_show_ingr', 'dm_show_allergens', 'dm_show_add', 'dm_qty', 'dm_arrows', 'dm_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'bg', 'color', 'bcolor', 'overlay' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		$out['dm_border_style'] = isset( $in['dm_border_style'] ) && in_array( $in['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['dm_border_style'] : '';
		foreach ( array( 'dm_margin' => array( 60, true ), 'dm_border' => array( 6, false ), 'dm_padding' => array( 40, true ), 'dm_radius' => array( 100, true ) ) as $k => $def ) {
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
		$out['search_button']    = empty( $in['search_button'] ) ? 0 : 1;
		$out['search_btn_view']  = isset( $in['search_btn_view'] ) && in_array( $in['search_btn_view'], array( 'icon', 'text', 'both' ), true ) ? $in['search_btn_view'] : 'icon';
		$out['search_btn_place'] = isset( $in['search_btn_place'] ) && 'outside' === $in['search_btn_place'] ? 'outside' : 'inside';
		foreach ( array( 'bg', 'color', 'bg_hover', 'color_hover' ) as $k ) {
			$out[ 'search_btn_' . $k ] = cmm_sanitize_color( isset( $in[ 'search_btn_' . $k ] ) ? $in[ 'search_btn_' . $k ] : '' );
		}
		$out['cart_click']     = isset( $in['cart_click'] ) && in_array( $in['cart_click'], array( 'modal', 'page' ), true ) ? $in['cart_click'] : 'panel';
		$out['cart_page_id']   = absint( isset( $in['cart_page_id'] ) ? $in['cart_page_id'] : 0 );
		$form_id                = absint( isset( $in['order_form_id'] ) ? $in['order_form_id'] : 0 );
		$out['order_form_id']    = CMM_WPForms::available() && isset( CMM_WPForms::forms()[ $form_id ] ) ? $form_id : 0;
		$out['order_form_place'] = isset( $in['order_form_place'] ) && 'cart' === $in['order_form_place'] ? 'cart' : 'page';
		foreach ( array_keys( CMM_Cart::parts() ) as $p ) {
			$out[ 'cart_show_' . $p ] = empty( $in[ 'cart_show_' . $p ] ) ? 0 : 1;
		}
		$out['cart_icon_view'] = isset( $in['cart_icon_view'] ) && isset( CMM_Cart::icon_views()[ $in['cart_icon_view'] ] ) ? $in['cart_icon_view'] : 'icon';
		$out['cart_icon_text'] = sanitize_text_field( isset( $in['cart_icon_text'] ) ? $in['cart_icon_text'] : '' );
		$img                   = absint( isset( $in['cart_icon_img'] ) ? $in['cart_icon_img'] : 0 );
		$out['cart_icon_img']  = $img && wp_attachment_is_image( $img ) ? $img : 0;
		$out['cart_icon_size'] = max( 14, min( 64, absint( isset( $in['cart_icon_size'] ) ? $in['cart_icon_size'] : 22 ) ) );
		$out['cart_icon_show'] = isset( $in['cart_icon_show'] ) && isset( CMM_Cart::icon_shows()[ $in['cart_icon_show'] ] ) ? $in['cart_icon_show'] : 'count';
		$business        = isset( $in['business'] ) ? (string) $in['business'] : '';
		$out['business'] = isset( cmm_business_types()[ $business ] ) ? $business : 'food';
		$design        = isset( $in['design'] ) ? (string) $in['design'] : '';
		$out['design'] = isset( cmm_designs()[ $design ] ) ? $design : 'classic';
		$languages     = CMM_I18n::languages();
		foreach ( array( 'lang_admin', 'lang_site' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? (string) $in[ $k ] : '';
			$out[ $k ] = isset( $languages[ $v ] ) ? $v : '';
		}
		$msg = 'saved';
		update_option( 'cmm_settings', $out );
		// Settings → Texts.
		if ( isset( $_POST['cmm_texts_sent'] ) ) {
			CMM_Texts::save( isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CMM_Texts::save().
		}

		// The chosen order form needs a field for the order (WPForms puts only its
		// own fields into the e-mail and the entries): add it when it is missing.
		CMM_WPForms::forget();
		$form = CMM_WPForms::order_form();
		if ( $form && ! $form['field_id'] && CMM_WPForms::add_order_field( $form['form_id'] ) ) {
			$msg = 'fieldadded';
		}

		// Back to the section that was open.
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		self::back( admin_url( 'admin.php?page=cmm-settings' ), $msg, isset( self::settings_tabs()[ $tab ] ) ? 'cmm-tab-' . $tab : '' );
	}
}
