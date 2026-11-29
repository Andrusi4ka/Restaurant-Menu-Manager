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
					<input type="hidden" name="s[cart_icon_img]" value="<?php echo (int) ( $url ? $img : 0 ); ?>" class="cmm-cartset__id">
					<button type="button" class="cmm-btn cmm-cartset__choose"><?php esc_html_e( 'Choose your own picture', 'wp-catalog-commerce' ); ?></button>
					<button type="button" class="cmm-btn cmm-cartset__reset"<?php echo $url ? '' : ' hidden'; ?>><?php esc_html_e( 'Back to the standard icon', 'wp-catalog-commerce' ); ?></button>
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
							<?php self::design_choices( $s ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Menu display', 'wp-catalog-commerce' ); ?></h3>
								<p class="cmm-field"><label for="cmm-default-layout"><?php esc_html_e( 'Default layout', 'wp-catalog-commerce' ); ?></label>
									<select id="cmm-default-layout" name="s[default_layout]">
										<option value="list" <?php selected( 'list', $s['default_layout'] ); ?>><?php esc_html_e( 'List', 'wp-catalog-commerce' ); ?></option>
										<option value="grid" <?php selected( 'grid', $s['default_layout'] ); ?>><?php esc_html_e( 'Cards with images', 'wp-catalog-commerce' ); ?></option>
										<option value="compact" <?php selected( 'compact', $s['default_layout'] ); ?>><?php esc_html_e( 'Compact', 'wp-catalog-commerce' ); ?></option>
									</select>
								</p>
								<label class="cmm-choice"><input type="checkbox" name="s[show_images]" value="1" <?php checked( $s['show_images'] ); ?>> <?php esc_html_e( 'Show images by default', 'wp-catalog-commerce' ); ?></label>
								<label class="cmm-choice"><input type="checkbox" name="s[show_prices]" value="1" <?php checked( $s['show_prices'] ); ?>> <?php esc_html_e( 'Show prices next to the dishes', 'wp-catalog-commerce' ); ?></label>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-desc-lines"><?php esc_html_e( 'Description in the card', 'wp-catalog-commerce' ); ?></label>
										<select id="cmm-desc-lines" name="s[desc_lines]">
											<?php foreach ( array( 2, 3, 4, 5, 6 ) as $n ) : ?>
												<?php /* translators: %d: number of lines */ ?>
												<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $n, (int) $s['desc_lines'] ); ?>><?php echo esc_html( sprintf( _n( 'Shortened to %d line', 'Shortened to %d lines', $n, 'wp-catalog-commerce' ), $n ) ); ?></option>
											<?php endforeach; ?>
											<option value="0" <?php selected( 0, (int) $s['desc_lines'] ); ?>><?php esc_html_e( 'Whole description', 'wp-catalog-commerce' ); ?></option>
										</select>
									</p>
									<p class="cmm-field"><label for="cmm-dish-click"><?php esc_html_e( 'Click on a dish', 'wp-catalog-commerce' ); ?></label>
										<select id="cmm-dish-click" name="s[dish_click]">
											<option value="expand" <?php selected( 'expand', $s['dish_click'] ); ?>><?php esc_html_e( 'Show the whole description in the card', 'wp-catalog-commerce' ); ?></option>
											<option value="modal" <?php selected( 'modal', $s['dish_click'] ); ?>><?php esc_html_e( 'Open the dish in a window', 'wp-catalog-commerce' ); ?></option>
										</select>
									</p>
								</div>
								<p class="cmm-field"><label for="cmm-menus-nav"><?php esc_html_e( 'Several menus on a page: choosing a menu', 'wp-catalog-commerce' ); ?></label>
									<select id="cmm-menus-nav" name="s[menus_nav]">
										<option value="tabs" <?php selected( 'tabs', $s['menus_nav'] ); ?>><?php esc_html_e( 'Tabs (buttons with the names)', 'wp-catalog-commerce' ); ?></option>
										<option value="images" <?php selected( 'images', $s['menus_nav'] ); ?>><?php esc_html_e( 'Pictures (a picture with the name)', 'wp-catalog-commerce' ); ?></option>
									</select>
								</p>
								<?php
								$all_id  = (int) $s['menus_all_img'];
								$all_url = $all_id ? wp_get_attachment_image_url( $all_id, 'medium' ) : '';
								?>
								<fieldset class="cmm-field cmm-tilepick cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
									<legend><?php esc_html_e( 'Layout of the pictures', 'wp-catalog-commerce' ); ?></legend>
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
									<table class="cmm-devtable">
										<thead><tr><td></td>
											<th scope="col"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> <?php esc_html_e( 'Computer', 'wp-catalog-commerce' ); ?></th>
											<th scope="col"><span class="dashicons dashicons-tablet" aria-hidden="true"></span> <?php esc_html_e( 'Tablet', 'wp-catalog-commerce' ); ?></th>
											<th scope="col"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> <?php esc_html_e( 'Phone', 'wp-catalog-commerce' ); ?></th>
										</tr></thead>
										<tbody>
											<tr><th scope="row"><?php esc_html_e( 'Pictures in a row', 'wp-catalog-commerce' ); ?></th>
												<?php foreach ( array( 'd', 't', 'm' ) as $dev ) : ?>
													<td><select name="s[menus_cols][<?php echo esc_attr( $dev ); ?>]" aria-label="<?php esc_attr_e( 'Pictures in a row', 'wp-catalog-commerce' ); ?>"><?php for ( $i = 1; $i <= 6; $i++ ) : ?><option value="<?php echo (int) $i; ?>" <?php selected( $i, (int) $s['menus_cols'][ $dev ] ); ?>><?php echo (int) $i; ?></option><?php endfor; ?></select></td>
												<?php endforeach; ?>
											</tr>
											<tr><th scope="row"><?php esc_html_e( 'Space between (px)', 'wp-catalog-commerce' ); ?></th>
												<?php foreach ( array( 'd', 't', 'm' ) as $dev ) : ?>
													<td><input type="number" name="s[menus_gap][<?php echo esc_attr( $dev ); ?>]" min="0" max="60" step="1" value="<?php echo (int) $s['menus_gap'][ $dev ]; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Space between (px)', 'wp-catalog-commerce' ); ?>"></td>
												<?php endforeach; ?>
											</tr>
										</tbody>
									</table>
									<p class="cmm-hint"><?php esc_html_e( 'Tablet: screens up to 1024 px wide, phone: up to 600 px.', 'wp-catalog-commerce' ); ?></p>
									<div class="cmm-row cmm-tileshape">
										<p class="cmm-field"><label for="cmm-menus-ratio"><?php esc_html_e( 'Ratio of the picture', 'wp-catalog-commerce' ); ?></label>
											<select id="cmm-menus-ratio" name="s[menus_ratio]">
												<?php foreach ( cmm_menu_tile_ratios() as $k => $label ) : ?>
													<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['menus_ratio'] ); ?>><?php echo esc_html( $label ); ?></option>
												<?php endforeach; ?>
											</select>
										</p>
										<p class="cmm-field cmm-ratio-own"<?php echo 'custom' === $s['menus_ratio'] ? '' : ' hidden'; ?>><span class="cmm-ratio-own__label"><?php esc_html_e( 'Width : height', 'wp-catalog-commerce' ); ?></span>
											<span class="cmm-ratio-own__inputs"><input type="number" name="s[menus_ratio_w]" min="1" max="50" step="1" value="<?php echo (int) $s['menus_ratio_w']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Width', 'wp-catalog-commerce' ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[menus_ratio_h]" min="1" max="50" step="1" value="<?php echo (int) $s['menus_ratio_h']; ?>" class="small-text" aria-label="<?php esc_attr_e( 'Height', 'wp-catalog-commerce' ); ?>"></span>
										</p>
										<p class="cmm-field"><label for="cmm-menus-radius"><?php esc_html_e( 'Rounded corners (px)', 'wp-catalog-commerce' ); ?></label>
											<input type="number" id="cmm-menus-radius" name="s[menus_radius]" min="0" max="40" step="1" value="<?php echo esc_attr( (string) $s['menus_radius'] ); ?>" placeholder="<?php echo esc_attr( (string) (int) $s['radius'] ); ?>" class="small-text">
										</p>
										<p class="cmm-field"><label for="cmm-menus-border"><?php esc_html_e( 'Frame (px)', 'wp-catalog-commerce' ); ?></label>
											<input type="number" id="cmm-menus-border" name="s[menus_border]" min="0" max="6" step="1" value="<?php echo (int) $s['menus_border']; ?>" class="small-text">
										</p>
										<div class="cmm-field">
											<label id="cmm-menus-border-color"><?php esc_html_e( 'Colour of the frame', 'wp-catalog-commerce' ); ?></label>
											<span class="cmm-color-pick" data-default="#e5e5e5">
												<input type="hidden" class="cmm-color-pick__value" name="s[menus_border_color]" value="<?php echo esc_attr( $s['menus_border_color'] ); ?>">
												<button type="button" class="cmm-color-pick__swatch" aria-label="<?php esc_attr_e( 'Colour of the frame', 'wp-catalog-commerce' ); ?>"><span class="cmm-color-pick__chip" aria-hidden="true" style="background-color:<?php echo esc_attr( $s['menus_border_color'] ); ?>"></span></button>
												<code class="cmm-color-pick__code"><?php echo esc_html( $s['menus_border_color'] ); ?></code>
											</span>
										</div>
									</div>
									<p class="cmm-hint"><?php esc_html_e( 'Corners empty: as in Colours and fonts. Frame 0: no frame. The chosen menu and the one under the mouse get a frame of the main colour.', 'wp-catalog-commerce' ); ?></p>
								</fieldset>
								<div class="cmm-field cmm-imgpick cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
									<span class="cmm-imgpick__label"><?php esc_html_e( 'Picture for “All”', 'wp-catalog-commerce' ); ?></span>
									<div class="cmm-imgpick__row">
										<span class="cmm-imgpick__preview"><img src="<?php echo esc_url( (string) $all_url ); ?>" alt=""<?php echo $all_url ? '' : ' hidden'; ?>></span>
										<input type="hidden" name="s[menus_all_img]" value="<?php echo (int) ( $all_url ? $all_id : 0 ); ?>" class="cmm-imgpick__id">
										<button type="button" class="cmm-btn cmm-imgpick__choose"><?php esc_html_e( 'Choose a picture', 'wp-catalog-commerce' ); ?></button>
										<button type="button" class="cmm-btn cmm-imgpick__remove"<?php echo $all_url ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'wp-catalog-commerce' ); ?></button>
									</div>
									<p class="cmm-hint"><?php esc_html_e( 'Without a picture “All” shows small squares. The pictures of the menus: in each menu (Menus → the menu → Picture of the menu); a menu without one shows the first letter of its name.', 'wp-catalog-commerce' ); ?></p>
								</div>
								<p class="cmm-hint"><?php esc_html_e( 'For all menus. On a single page it can be changed with the shortcode options (Settings → General).', 'wp-catalog-commerce' ); ?></p>
							</div>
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
									<p class="cmm-field"><label for="cmm-font-family"><?php esc_html_e( 'Font (empty or “inherit” = same as the website)', 'wp-catalog-commerce' ); ?></label><input type="text" id="cmm-font-family" name="s[font_family]" value="<?php echo esc_attr( $s['font_family'] ); ?>" placeholder="inherit"></p>
									<p class="cmm-field"><label for="cmm-heading-font"><?php esc_html_e( 'Heading font', 'wp-catalog-commerce' ); ?></label><input type="text" id="cmm-heading-font" name="s[heading_font]" value="<?php echo esc_attr( $s['heading_font'] ); ?>" placeholder="inherit"></p>
								</div>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-font-size"><?php esc_html_e( 'Text size (px)', 'wp-catalog-commerce' ); ?></label><input type="number" id="cmm-font-size" min="12" max="24" name="s[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-radius"><?php esc_html_e( 'Rounded corners (px)', 'wp-catalog-commerce' ); ?></label><input type="number" id="cmm-radius" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>" class="small-text"></p>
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
			$c         = sanitize_hex_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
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
		$out['default_layout']    = in_array( isset( $in['default_layout'] ) ? $in['default_layout'] : '', array( 'list', 'grid', 'compact' ), true ) ? $in['default_layout'] : 'list';
		foreach ( array( 'show_images', 'show_prices' ) as $k ) {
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
		$radius                   = isset( $in['menus_radius'] ) ? trim( (string) $in['menus_radius'] ) : '';
		$out['menus_radius']      = '' === $radius ? '' : max( 0, min( 40, absint( $radius ) ) );
		$out['menus_border']      = max( 0, min( 6, absint( isset( $in['menus_border'] ) ? $in['menus_border'] : 2 ) ) );
		$bc                       = sanitize_hex_color( isset( $in['menus_border_color'] ) ? $in['menus_border_color'] : '' );
		$out['menus_border_color'] = $bc ? $bc : '#e5e5e5';
		foreach ( array( 'd' => array( 4, 16 ), 't' => array( 3, 14 ), 'm' => array( 2, 10 ) ) as $dev => $def ) {
			$out['menus_cols'][ $dev ] = max( 1, min( 6, absint( isset( $in['menus_cols'][ $dev ] ) ? $in['menus_cols'][ $dev ] : $def[0] ) ) );
			$out['menus_gap'][ $dev ]  = max( 0, min( 60, absint( isset( $in['menus_gap'][ $dev ] ) ? $in['menus_gap'][ $dev ] : $def[1] ) ) );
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
