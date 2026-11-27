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
		foreach ( array( 'save_menu', 'menu_action', 'bulk_prices', 'cancel_schedule', 'save_group', 'delete_group', 'save_settings' ) as $a ) {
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
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cmm' ) ) . '">' . esc_html__( 'Open menu management', 'catering-menu-manager' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$cap = 'cmm_manage_menu';

		add_menu_page( __( 'Menu Manager', 'catering-menu-manager' ), __( 'Menu Manager', 'catering-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ), 'dashicons-food', 26 );
		add_submenu_page( 'cmm', __( 'Dishes and categories', 'catering-menu-manager' ), __( 'Dishes and categories', 'catering-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ) );
		add_submenu_page( 'cmm', __( 'Menus', 'catering-menu-manager' ), __( 'Menus', 'catering-menu-manager' ), $cap, 'cmm-menus', array( __CLASS__, 'page_menus' ) );
		add_submenu_page( 'cmm', __( 'Prices', 'catering-menu-manager' ), __( 'Prices', 'catering-menu-manager' ), $cap, 'cmm-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'cmm', __( 'Settings', 'catering-menu-manager' ), __( 'Settings', 'catering-menu-manager' ), current_user_can( 'cmm_manage_settings' ) ? 'cmm_manage_settings' : 'manage_options', 'cmm-settings', array( __CLASS__, 'page_settings' ) );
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
						'ui:dialog'       => __( 'Colour picker', 'catering-menu-manager' ),
						'btn:toggle'      => __( 'Choose colour', 'catering-menu-manager' ),
						'btn:swatch'      => __( 'Colour', 'catering-menu-manager' ),
						'btn:cancel'      => __( 'Cancel', 'catering-menu-manager' ),
						'aria:btn:cancel' => __( 'Back to the colour it had when opened', 'catering-menu-manager' ),
						'aria:input'      => __( 'Colour code', 'catering-menu-manager' ),
						'aria:palette'    => __( 'Colour and brightness', 'catering-menu-manager' ),
						'aria:hue'        => __( 'Hue', 'catering-menu-manager' ),
						'default'         => __( 'Default', 'catering-menu-manager' ),
						'defaultLabel'    => __( 'Back to the default colour', 'catering-menu-manager' ),
						'eyedropper'      => __( 'Pick a colour from the screen', 'catering-menu-manager' ),
					),
				)
			);
		}

		if ( 'cmm' === $page ) {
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
					'previewUrl' => add_query_arg( 'cmm_preview', '__ID__', home_url( '/' ) ),
					'menusUrl'   => admin_url( 'admin.php?page=cmm-menus' ),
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
			'allDishes'      => __( 'All dishes', 'catering-menu-manager' ),
			'noCategory'     => __( 'No category', 'catering-menu-manager' ),
			'newCategory'    => __( 'New category', 'catering-menu-manager' ),
			'newSubcategoryTitle' => __( 'New subcategory', 'catering-menu-manager' ),
			'create'         => __( 'Create', 'catering-menu-manager' ),
			'catExample'     => __( 'E.g. Coffee', 'catering-menu-manager' ),
			'newSubcategory' => __( 'Subcategory', 'catering-menu-manager' ),
			'editCategory'   => __( 'Edit', 'catering-menu-manager' ),
			'newDish'        => __( 'New dish', 'catering-menu-manager' ),
			'dishExample'    => __( 'E.g. Cappuccino', 'catering-menu-manager' ),
			'newDishHint'    => __( '“Popular”, recommendations and the other details can be added afterwards in the table or under “More…”.', 'catering-menu-manager' ),
			'diet'           => __( 'Diet', 'catering-menu-manager' ),
			'ingredientsExample' => __( 'E.g. espresso, milk foam', 'catering-menu-manager' ),
			'saving'         => __( 'Saving…', 'catering-menu-manager' ),
			'saved'          => __( 'All changes are saved', 'catering-menu-manager' ),
			'saveError'      => __( 'Could not save. Check your internet connection and try again.', 'catering-menu-manager' ),
			'loading'        => __( 'Loading…', 'catering-menu-manager' ),
			'colDrag'        => __( 'Move', 'catering-menu-manager' ),
			'colImage'       => __( 'Image', 'catering-menu-manager' ),
			'colName'        => __( 'Dish name', 'catering-menu-manager' ),
			'colDesc'        => __( 'Description', 'catering-menu-manager' ),
			'colPrice'       => __( 'Price (kr)', 'catering-menu-manager' ),
			'colUnit'        => __( 'Price applies to', 'catering-menu-manager' ),
			'colAllergens'   => __( 'Allergens', 'catering-menu-manager' ),
			'allergenUrl'    => 'https://lovdata.no/dokument/SF/forskrift/2014-11-28-1497',
			'allergenLink'   => __( 'Read on Lovdata', 'catering-menu-manager' ),
			'newTab'         => __( '(opens in a new tab)', 'catering-menu-manager' ),
			'allergenHint'   => __( 'The 14 allergens that must be declared under EU Regulation No 1169/2011 (in Norway: the food information regulation, matinformasjonsforskriften).', 'catering-menu-manager' ),
			'colTags'        => __( 'Labels', 'catering-menu-manager' ),
			'colVisible'     => __( 'Visible', 'catering-menu-manager' ),
			'colActions'     => __( 'Actions', 'catering-menu-manager' ),
			'visible'        => __( 'Visible', 'catering-menu-manager' ),
			'hidden'         => __( 'Hidden', 'catering-menu-manager' ),
			'copy'           => __( 'Clone', 'catering-menu-manager' ),
			'delete'         => __( 'Delete', 'catering-menu-manager' ),
			'none'           => __( 'None', 'catering-menu-manager' ),
			'close'          => __( 'Close', 'catering-menu-manager' ),
			'save'           => __( 'Save', 'catering-menu-manager' ),
			'cancel'         => __( 'Cancel', 'catering-menu-manager' ),
			'confirmDelete'  => __( 'Delete “%s”? This cannot be undone. Tip: you can hide the dish instead.', 'catering-menu-manager' ),
			'confirmDelCat'  => __( 'Delete the category “%s”? The dishes in it are not deleted, they move up one level.', 'catering-menu-manager' ),
			'emptyList'      => __( 'No dishes here yet. Click “+ New dish” to add one.', 'catering-menu-manager' ),
			'noResults'      => __( 'No dishes match your search.', 'catering-menu-manager' ),
			'searchResults'  => __( 'Search results for “%s”', 'catering-menu-manager' ),
			'dragHint'       => __( 'Drag ⠿ to change the order. Drag a dish onto a category on the left to move it.', 'catering-menu-manager' ),
			'priceGroup'     => __( 'Price group', 'catering-menu-manager' ),
			'usesGroup'      => __( 'Uses price group: %s', 'catering-menu-manager' ),
			'editDish'       => __( 'Edit dish', 'catering-menu-manager' ),
			'editCat'        => __( 'Edit category', 'catering-menu-manager' ),
			'name'           => __( 'Name', 'catering-menu-manager' ),
			'category'       => __( 'Category', 'catering-menu-manager' ),
			'parent'         => __( 'Place inside another category', 'catering-menu-manager' ),
			'topLevel'       => __( '— No, this is a main category —', 'catering-menu-manager' ),
			'parentHasKids'  => __( 'A category with subcategories stays a main category.', 'catering-menu-manager' ),
			'description'    => __( 'Description', 'catering-menu-manager' ),
			'ingredients'    => __( 'Ingredients', 'catering-menu-manager' ),
			'price'          => __( 'Price', 'catering-menu-manager' ),
			'priceChild'     => __( 'Child price (optional)', 'catering-menu-manager' ),
			'unit'           => __( 'Price applies to', 'catering-menu-manager' ),
			'priceFrom'      => __( 'Show as “from” price', 'catering-menu-manager' ),
			'minQty'         => __( 'Minimum quantity (e.g. at least 10 persons)', 'catering-menu-manager' ),
			'image'          => __( 'Image', 'catering-menu-manager' ),
			'chooseImage'    => __( 'Choose image', 'catering-menu-manager' ),
			'removeImage'    => __( 'Remove image', 'catering-menu-manager' ),
			'addPhoto'       => __( 'Add photo', 'catering-menu-manager' ),
			'advanced'       => __( 'Advanced settings', 'catering-menu-manager' ),
			'changeImage'    => __( 'Change photo', 'catering-menu-manager' ),
			'season'         => __( 'Season (optional) – the dish is shown only in this period', 'catering-menu-manager' ),
			'from'           => __( 'From', 'catering-menu-manager' ),
			'to'             => __( 'To', 'catering-menu-manager' ),
			'hideDish'       => __( 'Hide the dish for now (not shown on the website)', 'catering-menu-manager' ),
			'hideCat'        => __( 'Hide the category for now', 'catering-menu-manager' ),
			'addons'         => __( 'Add-ons and extras', 'catering-menu-manager' ),
			'addonsHelp'     => __( 'The customer can tick these when the dish is chosen.', 'catering-menu-manager' ),
			'addonName'      => __( 'Name (e.g. Extra sauce)', 'catering-menu-manager' ),
			'addonPrice'     => __( 'Price', 'catering-menu-manager' ),
			'perUnit'        => __( 'per person/piece', 'catering-menu-manager' ),
			'perOrder'       => __( 'per order', 'catering-menu-manager' ),
			'addAddon'       => __( 'Add add-on', 'catering-menu-manager' ),
			'recommend'      => __( 'Recommend together with this one (upsell)', 'catering-menu-manager' ),
			'recommendHelp'  => __( 'When the customer chooses this one, we suggest these dishes.', 'catering-menu-manager' ),
			'recommendCat'   => __( 'Recommend when the customer chooses something from this category', 'catering-menu-manager' ),
			'filter'         => __( 'Search…', 'catering-menu-manager' ),
			'inMenus'        => __( 'Shown in these menus', 'catering-menu-manager' ),
			'noMenus'        => __( 'You have no menus yet. Create one under “Menus”.', 'catering-menu-manager' ),
			'history'        => __( 'Price history', 'catering-menu-manager' ),
			'noHistory'      => __( 'No price changes recorded.', 'catering-menu-manager' ),
			'schedule'       => __( 'Schedule a new price', 'catering-menu-manager' ),
			'scheduleHelp'   => __( 'The price changes automatically on the chosen date and time.', 'catering-menu-manager' ),
			'newPrice'       => __( 'New price', 'catering-menu-manager' ),
			'date'           => __( 'Date', 'catering-menu-manager' ),
			'time'           => __( 'Time', 'catering-menu-manager' ),
			'planned'        => __( 'Scheduled changes', 'catering-menu-manager' ),
			'who'            => __( 'Changed by', 'catering-menu-manager' ),
			'old'            => __( 'Before', 'catering-menu-manager' ),
			'new'            => __( 'After', 'catering-menu-manager' ),
			'source'         => __( 'How', 'catering-menu-manager' ),
			'scheduled'      => __( 'The price change is scheduled.', 'catering-menu-manager' ),
			'preview'        => __( 'Preview menu', 'catering-menu-manager' ),
			'groupNone'      => __( '— Own price —', 'catering-menu-manager' ),
			'groupHelp'      => __( 'With a price group several dishes get the same price. Price groups are edited under “Prices”.', 'catering-menu-manager' ),
			'moved'          => __( 'The dish has been moved to “%s”.', 'catering-menu-manager' ),
			'dishes'         => __( 'dishes', 'catering-menu-manager' ),
			'hiddenTag'      => __( 'hidden', 'catering-menu-manager' ),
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
			'saved'          => __( 'The changes are saved.', 'catering-menu-manager' ),
			'deleted'        => __( 'Deleted.', 'catering-menu-manager' ),
			'copied'         => __( 'The copy has been made. It is saved as a draft.', 'catering-menu-manager' ),
			'applied'        => __( 'The prices have been changed.', 'catering-menu-manager' ),
			'scheduled'      => __( 'The price change is scheduled and will happen automatically.', 'catering-menu-manager' ),
			'cancelled'      => __( 'The scheduled change has been cancelled.', 'catering-menu-manager' ),
			'form_created'   => __( 'The order form has been created in WPForms and linked to the menu.', 'catering-menu-manager' ),
			'form_failed'    => __( 'Could not create a form in WPForms.', 'catering-menu-manager' ),
			'holidays'       => __( 'Norwegian public holidays have been added.', 'catering-menu-manager' ),
			'invalid'        => __( 'Something is missing. Check the fields and try again.', 'catering-menu-manager' ),
			'past'           => __( 'The time for a scheduled change must be in the future.', 'catering-menu-manager' ),
			'nochange'       => __( 'No prices were changed.', 'catering-menu-manager' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			$type = in_array( $msg, array( 'form_failed', 'invalid', 'past', 'nochange' ), true ) ? 'error' : 'success';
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
			wp_die( esc_html__( 'You do not have access.', 'catering-menu-manager' ) );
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
			<h1 class="cmm-h1"><?php esc_html_e( 'Dishes and categories', 'catering-menu-manager' ); ?></h1>
			<div class="cmm-start" id="cmm-start"<?php echo $start ? '' : ' hidden'; ?>>
				<span class="dashicons dashicons-food cmm-start__icon" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Start with your first category', 'catering-menu-manager' ); ?></h2>
				<p><?php esc_html_e( 'Categories are the sections of your menu, e.g. “Coffee”, “Pastries” or “Breakfast”. Create the first one, then add dishes and drinks to it.', 'catering-menu-manager' ); ?></p>
				<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-start-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Create a menu category', 'catering-menu-manager' ); ?></button>
			</div>
			<p class="cmm-lead" id="cmm-lead"<?php echo $start ? ' hidden' : ''; ?>><?php esc_html_e( 'Click a dish to see and change all its details.', 'catering-menu-manager' ); ?></p>
			<div id="cmm-app" class="cmm-app"<?php echo $start ? ' hidden' : ''; ?>>
				<div class="cmm-toolbar">
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-add-dish"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New dish', 'catering-menu-manager' ); ?></button>
					<span class="cmm-status" id="cmm-status" aria-live="polite"></span>
					<form class="cmm-searchbox" id="cmm-search-form" role="search">
						<label class="screen-reader-text" for="cmm-search"><?php esc_html_e( 'Search the whole menu', 'catering-menu-manager' ); ?></label>
						<input type="search" id="cmm-search" class="cmm-search" placeholder="<?php esc_attr_e( 'Search the whole menu…', 'catering-menu-manager' ); ?>">
						<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big cmm-searchbox__btn"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Search', 'catering-menu-manager' ); ?></button>
					</form>
				</div>
				<div class="cmm-layout">
					<aside class="cmm-cats">
						<h2><?php esc_html_e( 'Categories', 'catering-menu-manager' ); ?></h2>
						<div id="cmm-cat-tree" class="cmm-cat-tree"><?php esc_html_e( 'Loading…', 'catering-menu-manager' ); ?></div>
						<button type="button" class="cmm-btn cmm-btn--block" id="cmm-add-cat"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New category', 'catering-menu-manager' ); ?></button>
					</aside>
					<main class="cmm-grid-wrap">
						<div class="cmm-grid-head">
							<h2 id="cmm-grid-title"></h2>
							<button type="button" class="cmm-btn" id="cmm-edit-cat" hidden><?php esc_html_e( 'Edit category', 'catering-menu-manager' ); ?></button>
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
			<div class="cmm-drawer" id="cmm-drawer" hidden>
				<div class="cmm-drawer__backdrop" data-close></div>
				<div class="cmm-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="cmm-drawer-title">
					<div class="cmm-drawer__head">
						<h2 id="cmm-drawer-title"></h2>
						<button type="button" class="cmm-btn" data-close><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><?php esc_html_e( 'Close', 'catering-menu-manager' ); ?></button>
					</div>
					<div class="cmm-drawer__body"></div>
				</div>
			</div>
			<div class="cmm-popover" id="cmm-popover" hidden></div>
		</div>
		<?php
	}

	/* =====================================================================
	 * Menus
	 * =================================================================== */

	public static function page_menus() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		if ( 'edit' === $action || 'new' === $action ) {
			self::page_menu_edit( 'edit' === $action ? absint( isset( $_GET['menu'] ) ? $_GET['menu'] : 0 ) : 0 );
			return;
		}
		// phpcs:enable
		$menus  = CMM_DB::menus();
		$counts = array();
		foreach ( CMM_DB::all_dish_menus() as $mids ) {
			foreach ( $mids as $m ) {
				$counts[ $m ] = isset( $counts[ $m ] ) ? $counts[ $m ] + 1 : 1;
			}
		}
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Menus', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<p class="cmm-lead"><?php esc_html_e( 'A menu is a selection of your dishes. The same dish can be used in many menus.', 'catering-menu-manager' ); ?></p>
			<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'catering-menu-manager' ); ?></a></p>
			<?php if ( ! $menus ) : ?>
				<div class="cmm-card"><p><?php esc_html_e( 'You have no menus yet. Click “+ New menu” to start.', 'catering-menu-manager' ); ?></p></div>
			<?php else : ?>
			<div class="cmm-menu-cards">
				<?php foreach ( $menus as $m ) : ?>
					<?php
					$edit    = admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $m['id'] );
					$preview = add_query_arg( 'cmm_preview', $m['id'], home_url( '/' ) );
					$print   = add_query_arg( 'cmm_print', $m['id'], home_url( '/' ) );
					$act     = static function ( $do ) use ( $m ) {
						return wp_nonce_url( admin_url( 'admin-post.php?action=cmm_menu_action&do=' . $do . '&menu=' . $m['id'] ), 'cmm_menu_action' );
					};
					?>
					<div class="cmm-card cmm-menu-card">
						<div class="cmm-menu-card__head">
							<h2><a href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $m['name'] ); ?></a></h2>
							<span class="cmm-pill cmm-pill--<?php echo esc_attr( $m['status'] ); ?>"><?php echo 'published' === $m['status'] ? esc_html__( 'Published', 'catering-menu-manager' ) : esc_html__( 'Draft', 'catering-menu-manager' ); ?></span>
						</div>
						<ul class="cmm-menu-card__facts">
							<li><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d dish', '%d dishes', isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0, 'catering-menu-manager' ), isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0 ) ); ?></li>
							<li><?php echo 'fixed' === $m['menu_type'] ? esc_html( __( 'Fixed price:', 'catering-menu-manager' ) . ' ' . cmm_price_label( $m['fixed_price'], 'person' ) ) : esc_html__( 'Dishes with their own prices', 'catering-menu-manager' ); ?></li>
							<li><?php echo $m['ordering'] ? esc_html__( 'Ordering: on', 'catering-menu-manager' ) : esc_html__( 'Ordering: off', 'catering-menu-manager' ); ?></li>
							<?php if ( $m['active_from'] || $m['active_to'] ) : ?>
								<li><?php echo esc_html( CMM_Quote::season_text( $m ) ); ?></li>
							<?php endif; ?>
						</ul>
						<div class="cmm-shortcode">
							<code>[catering_menu id="<?php echo esc_html( $m['id'] ); ?>"]</code>
							<button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy='[catering_menu id="<?php echo esc_attr( $m['id'] ); ?>"]'><?php esc_html_e( 'Copy', 'catering-menu-manager' ); ?></button>
						</div>
						<div class="cmm-actions">
							<a class="cmm-btn cmm-btn--primary" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn" href="<?php echo esc_url( $preview ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn" href="<?php echo esc_url( $print ); ?>" target="_blank"><?php esc_html_e( 'Print / PDF', 'catering-menu-manager' ); ?></a>
							<?php if ( 'published' === $m['status'] ) : ?>
								<a class="cmm-btn" href="<?php echo esc_url( $act( 'unpublish' ) ); ?>"><?php esc_html_e( 'Make draft', 'catering-menu-manager' ); ?></a>
							<?php else : ?>
								<a class="cmm-btn" href="<?php echo esc_url( $act( 'publish' ) ); ?>"><?php esc_html_e( 'Publish', 'catering-menu-manager' ); ?></a>
							<?php endif; ?>
							<a class="cmm-btn" href="<?php echo esc_url( $act( 'copy' ) ); ?>"><?php esc_html_e( 'Copy', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn cmm-btn--danger" href="<?php echo esc_url( $act( 'delete' ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( /* translators: %s: menu */ __( 'Delete the menu “%s”? The dishes are not deleted.', 'catering-menu-manager' ), $m['name'] ) ); ?>"><?php esc_html_e( 'Delete', 'catering-menu-manager' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php self::shortcode_help(); ?>
		</div>
		<?php
	}

	/**
	 * Shortcode help box.
	 */
	protected static function shortcode_help() {
		?>
		<details class="cmm-card cmm-help">
			<summary><?php esc_html_e( 'How do I show a menu on the website?', 'catering-menu-manager' ); ?></summary>
			<p><?php esc_html_e( 'Copy the shortcode and paste it on the page where the menu should be shown (in WPBakery: use the “Text Block” or “Shortcode” element).', 'catering-menu-manager' ); ?></p>
			<table class="widefat striped">
				<tbody>
					<tr><td><code>[catering_menu id="1"]</code></td><td><?php esc_html_e( 'Default view', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="grid"</code></td><td><?php esc_html_e( 'Cards with images in a grid', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="list"</code></td><td><?php esc_html_e( 'Classic list', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="compact"</code></td><td><?php esc_html_e( 'Compact list without images', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>images="no"</code></td><td><?php esc_html_e( 'Hide images', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>search="no" filters="no" nav="no"</code></td><td><?php esc_html_e( 'Hide search, filters or the category menu', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>order="no"</code></td><td><?php esc_html_e( 'Show the menu without ordering', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>print="yes"</code></td><td><?php esc_html_e( 'Show a print/PDF link to customers', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>title="no"</code></td><td><?php esc_html_e( 'Hide the menu name', 'catering-menu-manager' ); ?></td></tr>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * Menu editor.
	 *
	 * @param int $id Menu id (0 = new).
	 */
	protected static function page_menu_edit( $id ) {
		$menu = $id ? CMM_DB::menu( $id ) : null;
		if ( $id && ! $menu ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Menu not found.', 'catering-menu-manager' ) . '</p></div>';
			return;
		}
		if ( ! $menu ) {
			$menu = CMM_DB::prepare_menu(
				array(
					'id'                => 0,
					'name'              => '',
					'slug'              => '',
					'description'       => '',
					'status'            => 'draft',
					'menu_type'         => 'alacarte',
					'fixed_price'       => null,
					'fixed_price_child' => null,
					'min_persons'       => 0,
					'ordering'          => 0,
					'wpforms_id'        => 0,
					'active_from'       => '',
					'active_to'         => '',
					'settings'          => '',
					'updated_at'        => '',
				)
			);
		}
		$s      = $menu['settings'];
		$items  = $id ? CMM_DB::menu_items( $id ) : array();
		$tree   = CMM_DB::category_tree();
		$dishes = CMM_DB::dishes();
		$groups = CMM_DB::price_groups();
		$by_cat = array();
		foreach ( $dishes as $d ) {
			$by_cat[ $d['category_id'] ][] = $d;
		}
		$forms    = CMM_WPForms::available() ? CMM_WPForms::forms() : array();
		$fields   = $menu['wpforms_id'] ? CMM_WPForms::form_fields( $menu['wpforms_id'] ) : array();
		$weekdays = CMM_Quote::weekday_names();
		$n        = static function ( $v ) {
			return null === $v ? '' : str_replace( '.', ',', rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) );
		};
		?>
		<div class="wrap cmm-admin">
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus' ) ); ?>">← <?php esc_html_e( 'Back to all menus', 'catering-menu-manager' ); ?></a></p>
			<h1 class="cmm-h1"><?php echo $id ? esc_html( sprintf( /* translators: %s: menu */ __( 'Edit menu: %s', 'catering-menu-manager' ), $menu['name'] ) ) : esc_html__( 'New menu', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form" id="cmm-menu-form">
				<?php wp_nonce_field( 'cmm_save_menu' ); ?>
				<input type="hidden" name="action" value="cmm_save_menu">
				<input type="hidden" name="menu_id" value="<?php echo esc_attr( $id ); ?>">

				<div class="cmm-card">
					<h2><span class="cmm-step-no">1</span> <?php esc_html_e( 'Name and description', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-field">
						<label for="cmm-name"><?php esc_html_e( 'Menu name', 'catering-menu-manager' ); ?></label>
						<input type="text" id="cmm-name" name="name" class="cmm-input-big" value="<?php echo esc_attr( $menu['name'] ); ?>" required placeholder="<?php esc_attr_e( 'E.g. Confirmation menu', 'catering-menu-manager' ); ?>">
					</p>
					<div class="cmm-field cmm-field--editor">
						<label for="cmmdesc"><?php esc_html_e( 'Short text shown above the menu (optional)', 'catering-menu-manager' ); ?></label>
						<?php
						wp_editor(
							$menu['description'],
							'cmmdesc',
							array(
								'textarea_name' => 'description',
								'textarea_rows' => 8,
								'media_buttons' => false, // "Insert image" is in the toolbar.
								'tinymce'       => cmm_editor_tinymce( true ),
								'quicktags'     => true,
							)
						);
						?>
					</div>
					<fieldset class="cmm-field">
						<legend><?php esc_html_e( 'Status', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="status" value="draft" <?php checked( 'draft', $menu['status'] ); ?>> <strong><?php esc_html_e( 'Draft', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'only visible to you in preview', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="status" value="published" <?php checked( 'published', $menu['status'] ); ?>> <strong><?php esc_html_e( 'Published', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'visible to everyone on the website', 'catering-menu-manager' ); ?></label>
					</fieldset>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">2</span> <?php esc_html_e( 'How is the menu priced?', 'catering-menu-manager' ); ?></h2>
					<fieldset class="cmm-field">
						<label class="cmm-choice"><input type="radio" name="menu_type" value="alacarte" <?php checked( 'alacarte', $menu['menu_type'] ); ?> data-toggle="cmm-fixed" data-show="0"> <strong><?php esc_html_e( 'Each dish has its own price', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'the customer chooses dishes and quantities', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="menu_type" value="fixed" <?php checked( 'fixed', $menu['menu_type'] ); ?> data-toggle="cmm-fixed" data-show="1"> <strong><?php esc_html_e( 'Fixed price for the whole menu', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'the customer chooses the number of persons', 'catering-menu-manager' ); ?></label>
					</fieldset>
					<div class="cmm-row" id="cmm-fixed" <?php echo 'fixed' === $menu['menu_type'] ? '' : 'hidden'; ?>>
						<p class="cmm-field"><label><?php esc_html_e( 'Price per person (kr)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="fixed_price" value="<?php echo esc_attr( $n( $menu['fixed_price'] ) ); ?>"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Price per child (optional)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="fixed_price_child" value="<?php echo esc_attr( $n( $menu['fixed_price_child'] ) ); ?>"></p>
					</div>
					<p class="cmm-field">
						<label for="cmm-minp"><?php esc_html_e( 'Minimum number of persons (0 = no limit)', 'catering-menu-manager' ); ?></label>
						<input type="number" min="0" id="cmm-minp" name="min_persons" value="<?php echo esc_attr( $menu['min_persons'] ); ?>" class="small-text">
					</p>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">3</span> <?php esc_html_e( 'Which dishes are included?', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-hint"><?php esc_html_e( 'Tick the dishes to include. You can give a dish a different price in just this menu.', 'catering-menu-manager' ); ?></p>
					<input type="search" class="cmm-filter-dishes" placeholder="<?php esc_attr_e( 'Find dish…', 'catering-menu-manager' ); ?>">
					<?php if ( ! $dishes ) : ?>
						<p><?php esc_html_e( 'You have no dishes yet.', 'catering-menu-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm' ) ); ?>"><?php esc_html_e( 'Add dishes', 'catering-menu-manager' ); ?></a></p>
					<?php endif; ?>
					<div class="cmm-pick">
						<?php
						$render_group = static function ( $cat_id, $title, $depth ) use ( $by_cat, $items, $groups, $n ) {
							if ( empty( $by_cat[ $cat_id ] ) ) {
								if ( $title ) {
									echo '<h3 class="cmm-pick__cat cmm-pick__cat--d' . (int) $depth . '">' . esc_html( $title ) . '</h3>';
								}
								return;
							}
							echo '<div class="cmm-pick__group">';
							echo '<h3 class="cmm-pick__cat cmm-pick__cat--d' . (int) $depth . '"><label><input type="checkbox" class="cmm-pick-all"> ' . esc_html( $title ) . '</label></h3>';
							echo '<table class="cmm-pick__table"><tbody>';
							foreach ( $by_cat[ $cat_id ] as $d ) {
								$in   = array_key_exists( $d['id'], $items );
								$eff  = CMM_Quote::with_prices( $d, null, $groups );
								$over = $in ? $items[ $d['id'] ] : null;
								echo '<tr class="cmm-pick__row' . ( $d['is_hidden'] ? ' is-hidden' : '' ) . '" data-name="' . esc_attr( cmm_search_key( $d['name'] ) ) . '">';
								echo '<td class="cmm-pick__check"><input type="checkbox" id="cmm-dish-' . (int) $d['id'] . '" name="dishes[]" value="' . (int) $d['id'] . '"' . checked( $in, true, false ) . '></td>';
								echo '<td><label for="cmm-dish-' . (int) $d['id'] . '">' . esc_html( $d['name'] ) . ( $d['is_hidden'] ? ' <em>(' . esc_html__( 'hidden', 'catering-menu-manager' ) . ')</em>' : '' ) . '</label></td>';
								echo '<td class="cmm-pick__price">' . esc_html( $eff['price_label'] ) . '</td>';
								echo '<td class="cmm-pick__override"><input type="text" inputmode="decimal" name="override[' . (int) $d['id'] . ']" value="' . esc_attr( $n( $over ) ) . '" placeholder="' . esc_attr__( 'Own price', 'catering-menu-manager' ) . '" aria-label="' . esc_attr__( 'Own price in this menu', 'catering-menu-manager' ) . '"></td>';
								echo '</tr>';
							}
							echo '</tbody></table></div>';
						};
						foreach ( $tree as $c ) {
							$render_group( $c['id'], $c['name'] . ( $c['is_hidden'] ? ' (' . __( 'hidden', 'catering-menu-manager' ) . ')' : '' ), $c['depth'] );
						}
						$known = wp_list_pluck( $tree, 'id' );
						foreach ( array_keys( $by_cat ) as $cid ) {
							if ( ! in_array( $cid, $known, true ) ) {
								$render_group( $cid, __( 'No category', 'catering-menu-manager' ), 0 );
							}
						}
						?>
					</div>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">4</span> <?php esc_html_e( 'Season (optional)', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-hint"><?php esc_html_e( 'E.g. a Christmas menu: show the menu only in a period. Leave the fields empty to show the menu all year.', 'catering-menu-manager' ); ?></p>
					<div class="cmm-row">
						<p class="cmm-field"><label><?php esc_html_e( 'From date', 'catering-menu-manager' ); ?></label><input type="date" name="active_from" value="<?php echo esc_attr( $menu['active_from'] ); ?>"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'To date', 'catering-menu-manager' ); ?></label><input type="date" name="active_to" value="<?php echo esc_attr( $menu['active_to'] ); ?>"></p>
					</div>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">5</span> <?php esc_html_e( 'Display', 'catering-menu-manager' ); ?></h2>
					<div class="cmm-row">
						<p class="cmm-field">
							<label><?php esc_html_e( 'Appearance', 'catering-menu-manager' ); ?></label>
							<select name="settings[layout]">
								<option value=""><?php esc_html_e( 'Default (from settings)', 'catering-menu-manager' ); ?></option>
								<option value="list" <?php selected( 'list', $s['layout'] ); ?>><?php esc_html_e( 'List', 'catering-menu-manager' ); ?></option>
								<option value="grid" <?php selected( 'grid', $s['layout'] ); ?>><?php esc_html_e( 'Cards with images', 'catering-menu-manager' ); ?></option>
								<option value="compact" <?php selected( 'compact', $s['layout'] ); ?>><?php esc_html_e( 'Compact', 'catering-menu-manager' ); ?></option>
							</select>
						</p>
						<p class="cmm-field">
							<label><?php esc_html_e( 'Images', 'catering-menu-manager' ); ?></label>
							<select name="settings[show_images]">
								<option value="-1" <?php selected( -1, $s['show_images'] ); ?>><?php esc_html_e( 'Default (from settings)', 'catering-menu-manager' ); ?></option>
								<option value="1" <?php selected( 1, $s['show_images'] ); ?>><?php esc_html_e( 'Show images', 'catering-menu-manager' ); ?></option>
								<option value="0" <?php selected( 0, $s['show_images'] ); ?>><?php esc_html_e( 'Do not show images', 'catering-menu-manager' ); ?></option>
							</select>
						</p>
					</div>
					<label class="cmm-choice"><input type="checkbox" name="settings[show_prices]" value="1" <?php checked( $s['show_prices'] ); ?>> <?php esc_html_e( 'Show prices next to the dishes', 'catering-menu-manager' ); ?></label>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">6</span> <?php esc_html_e( 'Ordering on the website', 'catering-menu-manager' ); ?></h2>
					<label class="cmm-choice cmm-choice--big"><input type="checkbox" name="ordering" value="1" <?php checked( $menu['ordering'] ); ?> data-toggle="cmm-ordering"> <?php esc_html_e( 'Let customers choose dishes and send an order', 'catering-menu-manager' ); ?></label>

					<div id="cmm-ordering" <?php echo $menu['ordering'] ? '' : 'hidden'; ?>>
						<?php if ( ! CMM_WPForms::available() ) : ?>
							<div class="notice notice-warning inline"><p><?php esc_html_e( 'WPForms is not active. Activate WPForms to use ordering.', 'catering-menu-manager' ); ?></p></div>
						<?php else : ?>
							<div class="cmm-row">
								<p class="cmm-field">
									<label for="cmm-form"><?php esc_html_e( 'Order form (WPForms)', 'catering-menu-manager' ); ?></label>
									<select id="cmm-form" name="wpforms_id">
										<option value="0"><?php esc_html_e( '— Choose form —', 'catering-menu-manager' ); ?></option>
										<?php foreach ( $forms as $fid => $title ) : ?>
											<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( $fid, $menu['wpforms_id'] ); ?>><?php echo esc_html( $title . ' (#' . $fid . ')' ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<p class="cmm-field cmm-field--button">
									<button type="submit" name="create_form" value="1" class="cmm-btn"><?php esc_html_e( 'Create the recommended form automatically', 'catering-menu-manager' ); ?></button>
								</p>
							</div>
							<p class="cmm-hint"><?php esc_html_e( 'The recommended form has fields for name, e-mail, phone, type of event, address, allergies and comments. The chosen dishes, date, delivery and total price are filled in automatically.', 'catering-menu-manager' ); ?></p>
							<?php if ( $fields ) : ?>
								<p class="cmm-field">
									<label><?php esc_html_e( 'Field that gets the order summary (optional)', 'catering-menu-manager' ); ?></label>
									<select name="settings[summary_field]">
										<option value="0"><?php esc_html_e( 'Automatic (field with the CSS class cmm-order-summary)', 'catering-menu-manager' ); ?></option>
										<?php foreach ( $fields as $fid => $f ) : ?>
											<?php if ( in_array( $f['type'], array( 'hidden', 'textarea', 'text' ), true ) ) : ?>
												<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( $fid, $s['summary_field'] ); ?>><?php echo esc_html( ( isset( $f['label'] ) ? $f['label'] : '' ) . ' (#' . $fid . ')' ); ?></option>
											<?php endif; ?>
										<?php endforeach; ?>
									</select>
								</p>
							<?php endif; ?>
						<?php endif; ?>

						<details class="cmm-rules" open>
							<summary><?php esc_html_e( 'Delivery and pickup', 'catering-menu-manager' ); ?></summary>
							<div class="cmm-row">
								<div>
									<label class="cmm-choice"><input type="checkbox" name="settings[delivery_enabled]" value="1" <?php checked( $s['delivery_enabled'] ); ?>> <?php esc_html_e( 'We offer delivery', 'catering-menu-manager' ); ?></label>
									<p class="cmm-field"><label><?php esc_html_e( 'Delivery fee (kr)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[delivery_fee]" value="<?php echo esc_attr( $n( $s['delivery_fee'] ) ); ?>"></p>
									<p class="cmm-field"><label><?php esc_html_e( 'Free delivery for orders over (kr, optional)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[delivery_free_from]" value="<?php echo esc_attr( $n( $s['delivery_free_from'] ?: null ) ); ?>"></p>
									<p class="cmm-field"><label><?php esc_html_e( 'Delivery times (one per line, empty = any time)', 'catering-menu-manager' ); ?></label><textarea name="settings[delivery_slots]" rows="4" placeholder="11:00&#10;12:00&#10;16:00"><?php echo esc_textarea( implode( "\n", $s['delivery_slots'] ) ); ?></textarea></p>
								</div>
								<div>
									<label class="cmm-choice"><input type="checkbox" name="settings[pickup_enabled]" value="1" <?php checked( $s['pickup_enabled'] ); ?>> <?php esc_html_e( 'The customer can pick up', 'catering-menu-manager' ); ?></label>
									<p class="cmm-field"><label><?php esc_html_e( 'Pickup times (one per line, empty = any time)', 'catering-menu-manager' ); ?></label><textarea name="settings[pickup_slots]" rows="4" placeholder="10:00&#10;14:00"><?php echo esc_textarea( implode( "\n", $s['pickup_slots'] ) ); ?></textarea></p>
								</div>
							</div>
						</details>

						<details class="cmm-rules">
							<summary><?php esc_html_e( 'Order deadline and closed days', 'catering-menu-manager' ); ?></summary>
							<p class="cmm-field"><label><?php esc_html_e( 'Order deadline: hours before delivery (e.g. 48)', 'catering-menu-manager' ); ?></label><input type="number" min="0" name="settings[lead_hours]" value="<?php echo esc_attr( $s['lead_hours'] ); ?>" class="small-text"></p>
							<fieldset class="cmm-field">
								<legend><?php esc_html_e( 'Weekdays we do not take orders', 'catering-menu-manager' ); ?></legend>
								<?php foreach ( $weekdays as $wd => $wname ) : ?>
									<label class="cmm-choice cmm-choice--inline"><input type="checkbox" name="settings[blocked_weekdays][]" value="<?php echo esc_attr( $wd ); ?>" <?php checked( in_array( $wd, $s['blocked_weekdays'], true ) ); ?>> <?php echo esc_html( ucfirst( $wname ) ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<label class="cmm-choice"><input type="checkbox" name="settings[use_holidays]" value="1" <?php checked( $s['use_holidays'] ); ?>> <?php esc_html_e( 'Use the shared public holidays and vacation days from Settings', 'catering-menu-manager' ); ?></label>
							<p class="cmm-field"><label><?php esc_html_e( 'Other closed dates for this menu (one per line, e.g. 24.12.2026)', 'catering-menu-manager' ); ?></label><textarea name="settings[blocked_dates]" rows="3"><?php echo esc_textarea( implode( "\n", array_map( array( 'CMM_Quote', 'format_date' ), $s['blocked_dates'] ) ) ); ?></textarea></p>
						</details>

						<details class="cmm-rules">
							<summary><?php esc_html_e( 'Minimum, discounts and child prices', 'catering-menu-manager' ); ?></summary>
							<p class="cmm-field"><label><?php esc_html_e( 'Minimum order amount (kr, optional)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[min_order_amount]" value="<?php echo esc_attr( $n( $s['min_order_amount'] ?: null ) ); ?>"></p>
							<p class="cmm-field"><label><?php esc_html_e( 'Volume discount (one per line: number of persons = percent). Example: 50 = 5 means 5 % off from 50 persons.', 'catering-menu-manager' ); ?></label>
								<textarea name="settings[discounts]" rows="3" placeholder="50 = 5&#10;100 = 10"><?php echo esc_textarea( implode( "\n", array_map( static function ( $t ) { return $t['min_persons'] . ' = ' . CMM_Quote::num( $t['percent'] ); }, $s['discounts'] ) ) ); ?></textarea></p>
							<label class="cmm-choice"><input type="checkbox" name="settings[children_enabled]" value="1" <?php checked( $s['children_enabled'] ); ?>> <?php esc_html_e( 'Separate prices for children (the customer enters the number of adults and children)', 'catering-menu-manager' ); ?></label>
							<label class="cmm-choice"><input type="checkbox" name="settings[upsell]" value="1" <?php checked( $s['upsell'] ); ?>> <?php esc_html_e( 'Show suggested add-ons and extra products (“Goes well with”)', 'catering-menu-manager' ); ?></label>
						</details>
					</div>
				</div>

				<div class="cmm-savebar">
					<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Save menu', 'catering-menu-manager' ); ?></button>
					<button type="submit" name="then_preview" value="1" class="cmm-btn cmm-btn--big"><?php esc_html_e( 'Save and preview', 'catering-menu-manager' ); ?></button>
					<?php if ( $id ) : ?>
						<span class="cmm-shortcode"><code>[catering_menu id="<?php echo esc_html( $id ); ?>"]</code> <button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy='[catering_menu id="<?php echo esc_attr( $id ); ?>"]'><?php esc_html_e( 'Copy shortcode', 'catering-menu-manager' ); ?></button></span>
					<?php endif; ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Save menu.
	 */
	public static function handle_save_menu() {
		self::guard( 'cmm_save_menu' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$id   = absint( isset( $post['menu_id'] ) ? $post['menu_id'] : 0 );
		$data = array(
			'name'              => isset( $post['name'] ) ? $post['name'] : '',
			'description'       => isset( $post['description'] ) ? $post['description'] : '',
			'status'            => isset( $post['status'] ) ? $post['status'] : 'draft',
			'menu_type'         => isset( $post['menu_type'] ) ? $post['menu_type'] : 'alacarte',
			'fixed_price'       => isset( $post['fixed_price'] ) ? $post['fixed_price'] : '',
			'fixed_price_child' => isset( $post['fixed_price_child'] ) ? $post['fixed_price_child'] : '',
			'min_persons'       => isset( $post['min_persons'] ) ? $post['min_persons'] : 0,
			'ordering'          => ! empty( $post['ordering'] ),
			'wpforms_id'        => isset( $post['wpforms_id'] ) ? $post['wpforms_id'] : 0,
			'active_from'       => isset( $post['active_from'] ) ? $post['active_from'] : '',
			'active_to'         => isset( $post['active_to'] ) ? $post['active_to'] : '',
			'settings'          => isset( $post['settings'] ) && is_array( $post['settings'] ) ? $post['settings'] : array(),
		);
		// Unchecked boxes are missing from POST.
		foreach ( array( 'delivery_enabled', 'pickup_enabled', 'use_holidays', 'children_enabled', 'upsell', 'show_prices' ) as $k ) {
			$data['settings'][ $k ] = empty( $data['settings'][ $k ] ) ? 0 : 1;
		}
		$msg = 'saved';
		if ( ! empty( $post['create_form'] ) ) {
			$form = CMM_WPForms::create_recommended_form();
			if ( is_wp_error( $form ) ) {
				$msg = 'form_failed';
			} else {
				$data['wpforms_id'] = $form;
				$data['ordering']   = true;
				$msg                = 'form_created';
			}
		}
		$id = CMM_DB::save_menu( $data, $id );

		$items     = array();
		$overrides = isset( $post['override'] ) && is_array( $post['override'] ) ? $post['override'] : array();
		foreach ( cmm_parse_ids( isset( $post['dishes'] ) ? $post['dishes'] : array() ) as $dish_id ) {
			$items[ $dish_id ] = isset( $overrides[ $dish_id ] ) ? cmm_parse_decimal( $overrides[ $dish_id ] ) : null;
		}
		CMM_DB::set_menu_items( $id, $items );

		if ( ! empty( $post['then_preview'] ) ) {
			wp_safe_redirect( add_query_arg( 'cmm_preview', $id, home_url( '/' ) ) );
			exit;
		}
		self::back( admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $id ), $msg );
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
			<h1 class="cmm-h1"><?php esc_html_e( 'Prices', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<?php if ( $show_preview ) : ?>
				<?php $rows = CMM_Prices::preview( $pending['scope'], $pending['mode'], $pending['value'], $pending['rounding'], $pending['apply_child'] ); ?>
				<div class="cmm-card cmm-card--highlight">
					<h2><?php esc_html_e( 'Check the change before you confirm', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-lead">
						<?php echo esc_html( CMM_Prices::scope_label( $pending['scope'] ) . ' · ' . CMM_Prices::describe( $pending ) . ' · ' . CMM_Prices::roundings()[ $pending['rounding'] ] ); ?>
						<?php if ( $pending['when'] ) : ?>
							<br><strong><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Happens automatically: %s', 'catering-menu-manager' ), mysql2date( 'd.m.Y H:i', $pending['when'] . ':00' ) ) ); ?></strong>
						<?php else : ?>
							<br><strong><?php esc_html_e( 'Happens as soon as you confirm.', 'catering-menu-manager' ); ?></strong>
						<?php endif; ?>
					</p>
					<?php if ( ! $rows ) : ?>
						<p><?php esc_html_e( 'No dishes with a price were found in the selection.', 'catering-menu-manager' ); ?></p>
					<?php else : ?>
						<div class="cmm-table-scroll">
						<table class="widefat striped cmm-table">
							<thead><tr><th><?php esc_html_e( 'Dish', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Price now', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'New price', 'catering-menu-manager' ); ?></th><?php if ( $pending['apply_child'] ) : ?><th><?php esc_html_e( 'Child price now', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'New child price', 'catering-menu-manager' ); ?></th><?php endif; ?></tr></thead>
							<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( $r['name'] ); ?><?php echo $r['group'] ? ' <em>(' . esc_html__( 'uses a price group – not changed here', 'catering-menu-manager' ) . ')</em>' : ''; ?></td>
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
							<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php echo $pending['when'] ? esc_html__( 'Confirm and schedule', 'catering-menu-manager' ) : esc_html__( 'Confirm and change the prices now', 'catering-menu-manager' ); ?></button>
						<?php endif; ?>
						<a class="cmm-btn cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-prices' ) ); ?>"><?php esc_html_e( 'Cancel', 'catering-menu-manager' ); ?></a>
					</form>
				</div>
			<?php endif; ?>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Change many prices at once', 'catering-menu-manager' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form">
					<?php wp_nonce_field( 'cmm_bulk_prices' ); ?>
					<input type="hidden" name="action" value="cmm_bulk_prices">
					<input type="hidden" name="step" value="preview">

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">1</span> <?php esc_html_e( 'Which dishes?', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="scope" value="all" checked> <?php esc_html_e( 'All dishes', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="scope" value="category"> <?php esc_html_e( 'Dishes in the category', 'catering-menu-manager' ); ?>
							<select name="scope_category">
								<?php foreach ( $tree as $c ) : ?>
									<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( str_repeat( '— ', $c['depth'] ) . $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="cmm-choice"><input type="radio" name="scope" value="menu"> <?php esc_html_e( 'Dishes in the menu', 'catering-menu-manager' ); ?>
							<select name="scope_menu">
								<?php foreach ( $menus as $m ) : ?>
									<option value="<?php echo esc_attr( $m['id'] ); ?>"><?php echo esc_html( $m['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">2</span> <?php esc_html_e( 'How much?', 'catering-menu-manager' ); ?></legend>
						<div class="cmm-inline">
							<select name="direction">
								<option value="up"><?php esc_html_e( 'Raise prices by', 'catering-menu-manager' ); ?></option>
								<option value="down"><?php esc_html_e( 'Lower prices by', 'catering-menu-manager' ); ?></option>
								<option value="set"><?php esc_html_e( 'Set the price to', 'catering-menu-manager' ); ?></option>
							</select>
							<input type="text" inputmode="decimal" name="value" class="small-text cmm-input-big" required placeholder="10">
							<select name="unit">
								<option value="percent"><?php esc_html_e( 'percent (%)', 'catering-menu-manager' ); ?></option>
								<option value="amount"><?php esc_html_e( 'kroner (kr)', 'catering-menu-manager' ); ?></option>
							</select>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Rounding', 'catering-menu-manager' ); ?></label>
							<select name="rounding">
								<?php foreach ( CMM_Prices::roundings() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'whole', $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<label class="cmm-choice"><input type="checkbox" name="apply_child" value="1" checked> <?php esc_html_e( 'Also change child prices', 'catering-menu-manager' ); ?></label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">3</span> <?php esc_html_e( 'When?', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="when" value="now" checked data-toggle="cmm-when" data-show="0"> <?php esc_html_e( 'Right away', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="when" value="later" data-toggle="cmm-when" data-show="1"> <?php esc_html_e( 'Schedule for a specific date and time', 'catering-menu-manager' ); ?></label>
						<div class="cmm-row" id="cmm-when" hidden>
							<p class="cmm-field"><label><?php esc_html_e( 'Date', 'catering-menu-manager' ); ?></label><input type="date" name="date" min="<?php echo esc_attr( $now->format( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $now->modify( '+1 day' )->format( 'Y-m-d' ) ); ?>"></p>
							<p class="cmm-field"><label><?php esc_html_e( 'Time', 'catering-menu-manager' ); ?></label><input type="time" name="time" value="00:00"></p>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Note (shown in the price history, optional)', 'catering-menu-manager' ); ?></label><input type="text" name="note" class="regular-text" placeholder="<?php esc_attr_e( 'E.g. Price adjustment 2027', 'catering-menu-manager' ); ?>"></p>
					</fieldset>

					<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Show which prices will change', 'catering-menu-manager' ); ?></button></p>
					<p class="cmm-hint"><?php esc_html_e( 'Nothing changes until you have reviewed and confirmed.', 'catering-menu-manager' ); ?></p>
				</form>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Scheduled price changes', 'catering-menu-manager' ); ?></h2>
				<?php $planned = CMM_Prices::scheduled( 'pending' ); ?>
				<?php if ( ! $planned ) : ?>
					<p><?php esc_html_e( 'No scheduled changes.', 'catering-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'When', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'What', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Change', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Scheduled by', 'catering-menu-manager' ); ?></th><th></th></tr></thead>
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
								<td><a class="cmm-btn cmm-btn--danger cmm-btn--small" data-confirm="<?php esc_attr_e( 'Cancel this scheduled change?', 'catering-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_cancel_schedule&id=' . $p['id'] ), 'cmm_cancel_schedule' ) ); ?>"><?php esc_html_e( 'Cancel', 'catering-menu-manager' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Shared price groups', 'catering-menu-manager' ); ?></h2>
				<p class="cmm-hint"><?php esc_html_e( 'Give several dishes the same price, e.g. “Small dishes – 89 kr per piece”. If you change the price here, it changes for all dishes in the group. Choose the price group under “More…” on each dish.', 'catering-menu-manager' ); ?></p>
				<div class="cmm-table-scroll">
				<table class="widefat cmm-table cmm-groups">
					<thead><tr><th><?php esc_html_e( 'Name', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Price', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Child price', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Price applies to', 'catering-menu-manager' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_merge( array_values( $groups ), array( array( 'id' => 0, 'name' => '', 'price' => null, 'price_child' => null, 'price_unit' => 'piece' ) ) ) as $g ) : ?>
						<tr>
							<td colspan="5">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-group-form">
									<?php wp_nonce_field( 'cmm_save_group' ); ?>
									<input type="hidden" name="action" value="cmm_save_group">
									<input type="hidden" name="id" value="<?php echo esc_attr( $g['id'] ); ?>">
									<input type="text" name="name" value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="<?php esc_attr_e( 'New price group…', 'catering-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Name', 'catering-menu-manager' ); ?>">
									<input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr( null === $g['price'] ? '' : CMM_Quote::num( $g['price'] ) ); ?>" placeholder="<?php esc_attr_e( 'Price', 'catering-menu-manager' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Price', 'catering-menu-manager' ); ?>">
									<input type="text" inputmode="decimal" name="price_child" value="<?php echo esc_attr( null === $g['price_child'] ? '' : CMM_Quote::num( $g['price_child'] ) ); ?>" placeholder="<?php esc_attr_e( 'Child', 'catering-menu-manager' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Child price', 'catering-menu-manager' ); ?>">
									<select name="price_unit" aria-label="<?php esc_attr_e( 'Price applies to', 'catering-menu-manager' ); ?>">
										<?php foreach ( $units as $k => $u ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $g['price_unit'] ); ?>><?php echo esc_html( $u['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="cmm-btn cmm-btn--primary"><?php echo $g['id'] ? esc_html__( 'Save', 'catering-menu-manager' ) : '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . esc_html__( 'Add', 'catering-menu-manager' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed icon markup. ?></button>
									<?php if ( $g['id'] ) : ?>
										<a class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Delete the price group? The dishes get their own price back.', 'catering-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_delete_group&id=' . $g['id'] ), 'cmm_delete_group' ) ); ?>"><?php esc_html_e( 'Delete', 'catering-menu-manager' ); ?></a>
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
				<h2><?php esc_html_e( 'Price history', 'catering-menu-manager' ); ?></h2>
				<?php $history = CMM_DB::price_history( 0, 200 ); ?>
				<?php if ( ! $history ) : ?>
					<p><?php esc_html_e( 'No price changes recorded yet.', 'catering-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Dish', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Price', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Before', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'After', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Changed by', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'How', 'catering-menu-manager' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $history as $h ) : ?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $h['created_at'] ) ); ?></td>
								<td><?php echo esc_html( $h['dish_name'] ? $h['dish_name'] : __( '(deleted dish)', 'catering-menu-manager' ) ); ?></td>
								<td><?php echo 'price_child' === $h['field'] ? esc_html__( 'Child price', 'catering-menu-manager' ) : esc_html__( 'Price', 'catering-menu-manager' ); ?></td>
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
	protected static function import_export_section() {
		$result = get_transient( 'cmm_import_result_' . get_current_user_id() );
		delete_transient( 'cmm_import_result_' . get_current_user_id() );
		?>
			<?php if ( is_array( $result ) ) : ?>
				<?php if ( ! empty( $result['error'] ) ) : ?>
					<div class="notice notice-error"><p><?php echo esc_html( $result['error'] ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: 1: created, 2: updated */ __( 'Import finished: %1$d new dishes, %2$d updated.', 'catering-menu-manager' ), $result['created'], $result['updated'] ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>
			<div class="cmm-row cmm-row--top">
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Download the menu (export)', 'catering-menu-manager' ); ?></h2>
					<p><?php esc_html_e( 'You get a file that opens in Excel. It can also be used as a template for import.', 'catering-menu-manager' ); ?></p>
					<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_export' ), 'cmm_export' ) ); ?>"><?php esc_html_e( 'Download Excel file (CSV)', 'catering-menu-manager' ); ?></a></p>
				</div>
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Bring in dishes (import)', 'catering-menu-manager' ); ?></h2>
					<ol class="cmm-steps">
						<li><?php esc_html_e( 'Download the file on the left and open it in Excel.', 'catering-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Change or add rows. Keep the column headings.', 'catering-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Save as “CSV UTF-8” and upload it here.', 'catering-menu-manager' ); ?></li>
					</ol>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_import' ); ?>
						<input type="hidden" name="action" value="cmm_import">
						<p><input type="file" name="cmm_file" accept=".csv,text/csv" required></p>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="update" checked> <?php esc_html_e( 'Update existing dishes and add new ones', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="add"> <?php esc_html_e( 'Just add all rows as new dishes', 'catering-menu-manager' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Start import', 'catering-menu-manager' ); ?></button></p>
					</form>
					<p class="cmm-hint"><?php esc_html_e( 'Price changes from the import are saved in the price history. Categories and menus that do not exist are created.', 'catering-menu-manager' ); ?></p>
				</div>
			</div>
			<details class="cmm-card cmm-help">
				<summary><?php esc_html_e( 'Columns in the file', 'catering-menu-manager' ); ?></summary>
				<ul>
					<li><strong>ID</strong> – <?php esc_html_e( 'leave empty for new dishes', 'catering-menu-manager' ); ?></li>
					<li><strong><?php esc_html_e( 'Price unit', 'catering-menu-manager' ); ?></strong> – person, piece, portion, kg, order, request</li>
					<li><strong><?php esc_html_e( 'Allergens', 'catering-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_allergens() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Labels', 'catering-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', array_merge( cmm_diets(), cmm_badges() ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'From price / Hidden', 'catering-menu-manager' ); ?></strong> – <?php echo esc_html( CMM_Import_Export::yes_word() . ' / ' . CMM_Import_Export::no_word() ); ?></li>
					<li><strong><?php esc_html_e( 'Menus', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'menu names separated by |', 'catering-menu-manager' ); ?></li>
				</ul>
			</details>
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
			'general'    => array( __( 'General', 'catering-menu-manager' ), 'dashicons-admin-generic', true ),
			'design'     => array( __( 'Appearance', 'catering-menu-manager' ), 'dashicons-layout', true ),
			'colors'     => array( __( 'Colours and fonts', 'catering-menu-manager' ), 'dashicons-art', true ),
			'prices'     => array( __( 'Prices', 'catering-menu-manager' ), 'dashicons-money-alt', true ),
			'holidays'   => array( __( 'Public holidays and vacation days', 'catering-menu-manager' ), 'dashicons-calendar-alt', true ),
			'access'     => array( __( 'Access', 'catering-menu-manager' ), 'dashicons-groups', false ),
			'import'     => array( __( 'Import and export', 'catering-menu-manager' ), 'dashicons-database-import', false ),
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
			<h3 id="cmm-design-title"><?php esc_html_e( 'Menu design', 'catering-menu-manager' ); ?></h3>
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
			<p class="cmm-hint"><?php esc_html_e( 'New designs will appear here. The colours and fonts apply to every design.', 'catering-menu-manager' ); ?></p>
		</div>
		<?php
	}

	public static function page_settings() {
		$s        = cmm_settings();
		$defaults = cmm_default_settings();
		$year     = (int) cmm_now()->format( 'Y' );
		$users    = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Settings', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<div class="cmm-settings">
				<nav class="cmm-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'catering-menu-manager' ); ?>">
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
								<h3><?php esc_html_e( 'Business type', 'catering-menu-manager' ); ?></h3>
								<?php
								$types   = cmm_business_types();
								$current = cmm_business_type();
								?>
								<p class="cmm-field"><label for="cmm-business" class="screen-reader-text"><?php esc_html_e( 'Business type', 'catering-menu-manager' ); ?></label>
									<select id="cmm-business" name="s[business]" aria-describedby="cmm-business-desc">
										<?php foreach ( $types as $key => $type ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $current ); ?>><?php echo esc_html( $type['name'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<p class="cmm-hint" id="cmm-business-desc"><?php echo esc_html( $types[ $current ]['description'] ); ?></p>
								<?php if ( count( $types ) < 2 ) : ?>
									<p class="cmm-hint"><?php esc_html_e( 'More business types will be added later.', 'catering-menu-manager' ); ?></p>
								<?php endif; ?>
							</div>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Language', 'catering-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<?php
									$langs = array(
										'lang_admin' => __( 'Language in the admin', 'catering-menu-manager' ),
										'lang_site'  => __( 'Language on the website', 'catering-menu-manager' ),
									);
									foreach ( $langs as $k => $label ) :
										?>
										<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
											<select id="cmm-<?php echo esc_attr( $k ); ?>" name="s[<?php echo esc_attr( $k ); ?>]">
												<option value="" <?php selected( '', $s[ $k ] ); ?>><?php esc_html_e( 'As in the system', 'catering-menu-manager' ); ?></option>
												<?php foreach ( CMM_I18n::languages() as $locale => $name ) : ?>
													<option value="<?php echo esc_attr( $locale ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>" <?php selected( $locale, $s[ $k ] ); ?>><?php echo esc_html( $name ); ?></option>
												<?php endforeach; ?>
											</select>
										</p>
									<?php endforeach; ?>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'design' ); ?>
							<?php self::design_choices( $s ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Menu display', 'catering-menu-manager' ); ?></h3>
								<p class="cmm-field"><label for="cmm-default-layout"><?php esc_html_e( 'Default layout', 'catering-menu-manager' ); ?></label>
									<select id="cmm-default-layout" name="s[default_layout]">
										<option value="list" <?php selected( 'list', $s['default_layout'] ); ?>><?php esc_html_e( 'List', 'catering-menu-manager' ); ?></option>
										<option value="grid" <?php selected( 'grid', $s['default_layout'] ); ?>><?php esc_html_e( 'Cards with images', 'catering-menu-manager' ); ?></option>
										<option value="compact" <?php selected( 'compact', $s['default_layout'] ); ?>><?php esc_html_e( 'Compact', 'catering-menu-manager' ); ?></option>
									</select>
								</p>
								<label class="cmm-choice"><input type="checkbox" name="s[show_images]" value="1" <?php checked( $s['show_images'] ); ?>> <?php esc_html_e( 'Show images by default', 'catering-menu-manager' ); ?></label>
							</div>
						</section>

						<?php self::panel_open( 'colors' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Colours', 'catering-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<?php
									$colors = array(
										'accent_color' => __( 'Main colour (buttons, headings)', 'catering-menu-manager' ),
										'text_color'   => __( 'Text colour', 'catering-menu-manager' ),
										'muted_color'  => __( 'Muted text', 'catering-menu-manager' ),
										'bg_color'     => __( 'Background', 'catering-menu-manager' ),
										'card_color'   => __( 'Card background', 'catering-menu-manager' ),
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
								<h3><?php esc_html_e( 'Fonts and sizes', 'catering-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-font-family"><?php esc_html_e( 'Font (empty or “inherit” = same as the website)', 'catering-menu-manager' ); ?></label><input type="text" id="cmm-font-family" name="s[font_family]" value="<?php echo esc_attr( $s['font_family'] ); ?>" placeholder="inherit"></p>
									<p class="cmm-field"><label for="cmm-heading-font"><?php esc_html_e( 'Heading font', 'catering-menu-manager' ); ?></label><input type="text" id="cmm-heading-font" name="s[heading_font]" value="<?php echo esc_attr( $s['heading_font'] ); ?>" placeholder="inherit"></p>
								</div>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-font-size"><?php esc_html_e( 'Text size (px)', 'catering-menu-manager' ); ?></label><input type="number" id="cmm-font-size" min="12" max="24" name="s[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-radius"><?php esc_html_e( 'Rounded corners (px)', 'catering-menu-manager' ); ?></label><input type="number" id="cmm-radius" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>" class="small-text"></p>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'prices' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Currency', 'catering-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-currency"><?php esc_html_e( 'Currency', 'catering-menu-manager' ); ?></label><input type="text" id="cmm-currency" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-currency-position"><?php esc_html_e( 'Display', 'catering-menu-manager' ); ?></label>
										<select id="cmm-currency-position" name="s[currency_position]">
											<option value="after" <?php selected( 'after', $s['currency_position'] ); ?>>249 kr</option>
											<option value="before" <?php selected( 'before', $s['currency_position'] ); ?>>kr 249</option>
											<option value="dash" <?php selected( 'dash', $s['currency_position'] ); ?>>249,-</option>
										</select>
									</p>
									<p class="cmm-field"><label for="cmm-decimals"><?php esc_html_e( 'Decimals', 'catering-menu-manager' ); ?></label>
										<select id="cmm-decimals" name="s[decimals]"><option value="0" <?php selected( 0, (int) $s['decimals'] ); ?>>0</option><option value="2" <?php selected( 2, (int) $s['decimals'] ); ?>>2</option></select>
									</p>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'holidays' ); ?>
							<div class="cmm-card">
								<p class="cmm-hint"><?php esc_html_e( 'On these dates customers cannot order (applies to all menus that use the shared holidays). One date per line, e.g. 17.05.2027.', 'catering-menu-manager' ); ?></p>
								<textarea name="s[holidays]" rows="10" class="large-text" aria-labelledby="cmm-tab-holidays-title"><?php echo esc_textarea( implode( "\n", array_map( array( 'CMM_Quote', 'format_date' ), cmm_parse_date_list( $s['holidays'] ) ) ) ); ?></textarea>
								<p class="cmm-actions">
									<button type="submit" name="add_holidays" value="<?php echo esc_attr( $year ); ?>" class="cmm-btn"><?php echo esc_html( sprintf( /* translators: %d: year */ __( 'Add Norwegian public holidays for %d', 'catering-menu-manager' ), $year ) ); ?></button>
									<button type="submit" name="add_holidays" value="<?php echo esc_attr( $year + 1 ); ?>" class="cmm-btn"><?php echo esc_html( sprintf( /* translators: %d: year */ __( 'Add Norwegian public holidays for %d', 'catering-menu-manager' ), $year + 1 ) ); ?></button>
								</p>
							</div>
						</section>

						<?php self::panel_open( 'access' ); ?>
							<div class="cmm-card">
								<p><?php esc_html_e( 'Give an employee access to the menu only: go to Users → Add New and choose the role “Menu manager”. The person can then edit dishes, menus and prices – but not the rest of the website.', 'catering-menu-manager' ); ?></p>
								<?php if ( $users ) : ?>
									<p><strong><?php esc_html_e( 'Menu managers now:', 'catering-menu-manager' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
								<?php endif; ?>
								<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user', 'catering-menu-manager' ); ?></a></p>
							</div>
						</section>

						<div class="cmm-savebar"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Save settings', 'catering-menu-manager' ); ?></button></div>
					</form>

					<?php self::panel_open( 'import' ); ?>
						<?php self::import_export_section(); ?>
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
		foreach ( array( 'show_images' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$business        = isset( $in['business'] ) ? (string) $in['business'] : '';
		$out['business'] = isset( cmm_business_types()[ $business ] ) ? $business : 'food';
		$design        = isset( $in['design'] ) ? (string) $in['design'] : '';
		$out['design'] = isset( cmm_designs()[ $design ] ) ? $design : 'classic';
		$languages     = CMM_I18n::languages();
		foreach ( array( 'lang_admin', 'lang_site' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? (string) $in[ $k ] : '';
			$out[ $k ] = isset( $languages[ $v ] ) ? $v : '';
		}
		$holidays = cmm_parse_date_list( isset( $in['holidays'] ) ? $in['holidays'] : '' );
		$msg      = 'saved';
		if ( ! empty( $_POST['add_holidays'] ) ) {
			$year     = absint( $_POST['add_holidays'] );
			$holidays = array_values( array_unique( array_merge( $holidays, cmm_norwegian_holidays( $year ) ) ) );
			sort( $holidays );
			$msg = 'holidays';
		}
		$out['holidays'] = implode( "\n", $holidays );
		update_option( 'cmm_settings', $out );
		// Back to the section that was open.
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		self::back( admin_url( 'admin.php?page=cmm-settings' ), $msg, isset( self::settings_tabs()[ $tab ] ) ? 'cmm-tab-' . $tab : '' );
	}
}
