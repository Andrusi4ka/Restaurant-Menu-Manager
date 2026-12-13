<?php
/**
 * Admin screens: the pages of the dishes, menus and prices, and their
 * actions.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Pages {

	/**
	 * Dishes: the categories and their dishes (drawn by admin.js), or the start block.
	 */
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

	/**
	 * Menus: a card for each menu (or the start block), the Excel import and export, the window of a menu.
	 */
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
				<?php self::menus_start(); ?>
			<?php else : ?>
			<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>" data-menu-open="0"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New menu', 'restaurant-menu-manager' ); ?></a></p>
			<div class="cmm-menu-cards">
				<?php foreach ( $menus as $m ) : ?>
					<?php self::menu_card( $m, $counts, $names, $kids ); ?>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php self::excel_section(); ?>
			<?php self::drawer_html(); ?>
		</div>
		<?php
	}

	/**
	 * Menus with no menu yet: one start block in the middle, like the first category on the dishes page.
	 */
	protected static function menus_start() {
		?>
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
		<?php
	}

	/**
	 * Menus: the card of one menu – its picture, name, pills, thumbnail, facts and buttons.
	 *
	 * @param array $m      Menu.
	 * @param array $counts Menu id => number of dishes.
	 * @param array $names  Menu id => name.
	 * @param array $kids   Parent id => names of the menus inside it.
	 */
	protected static function menu_card( $m, $counts, $names, $kids ) {
		?>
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
	 * grouped by category as on the website (hidden dishes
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

	/**
	 * Prices: the tabs, “Change prices” (the change shown while it is set,
	 * dishes left out or typed by hand, then made; the last change
	 * can be undone) and “All prices” (every price in one list). The tables
	 * are drawn by admin-prices.js.
	 */
	protected static function prices_tabs() {
		$tabs = array(
			'change' => __( 'Change prices', 'restaurant-menu-manager' ),
			'list'   => __( 'All prices', 'restaurant-menu-manager' ),
		);
		?>
		<?php self::subtabs( $tabs, __( 'Prices', 'restaurant-menu-manager' ), 'prices', 'cmm-ptab-%s', 'cmm-psub-%s' ); ?>

		<div class="cmm-subpanel" id="cmm-psub-change" role="tabpanel" aria-labelledby="cmm-ptab-change">
			<div class="cmm-card cmm-pc-last" id="cmm-pc-last" hidden>
				<span class="dashicons dashicons-backup" aria-hidden="true"></span>
				<span class="cmm-pc-last__text"></span>
				<button type="button" class="cmm-btn" id="cmm-pc-undo"><?php esc_html_e( 'Undo this change', 'restaurant-menu-manager' ); ?></button>
			</div>
			<div class="cmm-pricebox">
				<?php self::price_change_form(); ?>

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
				<p class="cmm-hint"><?php esc_html_e( 'Change any prices here and save them together.', 'restaurant-menu-manager' ); ?></p>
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

	/**
	 * Prices → Change prices: the form – which dishes, how much, the rounding.
	 */
	protected static function price_change_form() {
		$s = cmm_settings();
		?>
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
			</fieldset>
		</form>
		<?php
	}

	/**
	 * Prices: change many prices at once, or all prices in one list.
	 */
	public static function page_prices() {
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Prices', 'restaurant-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<?php self::prices_tabs(); ?>
		</div>
		<?php
	}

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
					<p class="cmm-hint"><?php esc_html_e( 'The dishes go into the right menu by themselves (the “Menu: …” column). Missing categories and menus are created.', 'restaurant-menu-manager' ); ?></p>
				</div>
				<?php // The columns of the file next to the import (open: there is room for it). ?>
				<details class="cmm-card cmm-help" open>
				<summary><?php esc_html_e( 'Columns in the file', 'restaurant-menu-manager' ); ?></summary>
				<ul>
					<li><strong>ID</strong> – <?php esc_html_e( 'leave empty for new dishes', 'restaurant-menu-manager' ); ?></li>
					<li><strong><?php esc_html_e( 'Price unit', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', wp_list_pluck( cmm_units(), 'label' ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'Allergens', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_allergens() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Labels', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_diets() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Hidden', 'restaurant-menu-manager' ); ?></strong> – <?php echo esc_html( CMM_Import_Export::yes_word() . ' / ' . CMM_Import_Export::no_word() ); ?></li>
					<li><strong><?php echo esc_html( CMM_Import_Export::menu_column( '…' ) ); ?></strong> – <?php echo esc_html( sprintf( /* translators: %s: the word for yes */ __( 'one column per menu: empty = not in the menu, “%s” = in it at the dish’s price, a number = in it with an own price. A new column adds a new menu.', 'restaurant-menu-manager' ), CMM_Import_Export::yes_word() ) ); ?></li>
				</ul>
				</details>
			</div>
		<?php
	}
}
