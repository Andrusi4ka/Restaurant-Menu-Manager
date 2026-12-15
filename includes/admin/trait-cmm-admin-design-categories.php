<?php
/**
 * Settings → Appearance: Choosing a category and Categories (the parts of a
 * category on the page).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Categories {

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
		$tip_gap    = __( 'Where the page stops after a click that scrolls: this far under what stays at the top. The name of the menu or category is shown when it stands over the dishes. The buttons themselves do not move. Empty: 8 px.', 'restaurant-menu-manager' );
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
				<?php self::device_field( 'cat_gap', __( 'Space after scrolling', 'restaurant-menu-manager' ), cmm_dev_values( $s['cat_gap'] ), array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'chain' => '8', 'tip' => $tip_gap ) ); ?>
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
	 * Settings → Appearance → Categories: the parts of a category on the page.
	 *
	 * @param array $s Settings.
	 */
	protected static function cats_cards( $s ) {
		// As Appearance → Menu: the presets, then the Style in one card, its parts in tabs – first the Block round the
		// photo, the name, the description and the dishes, then the photo, the name and the description.
		$tabs = array(
			'block' => __( 'Block', 'restaurant-menu-manager' ),
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip  = __( 'How each category looks above its dishes, each in its tab, on each screen: the block round its photo, name, description and dishes (the space around it, a frame, the space inside, the corners, a background, an inner line and a shadow; empty: as now), then the photo, the name and the description. Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		?>
		<?php self::menu_preset_card( $s, 'cat' ); ?>
		<div class="cmm-card cmm-catcontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Style of a category', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<?php self::subtabs( $tabs, __( 'Style of a category', 'restaurant-menu-manager' ), 'cats', 'cmm-ctab-%s', 'cmm-csub-%s' ); ?>
		<div id="cmm-csub-block" role="tabpanel" aria-labelledby="cmm-ctab-block">
			<?php self::catlook_cards( $s, '', array( 'box' ) ); ?>
		</div>

		<?php self::catlook_cards( $s, '', array( 'img', 'title', 'desc' ) ); ?>
		</div>
		<?php
	}
}
