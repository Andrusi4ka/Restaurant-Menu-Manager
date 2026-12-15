<?php
/**
 * Settings → Appearance → Complex menu.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Complex {

	/**
	 * Settings → Appearance → Complex menu (fixed price): the layout, the price
	 * block, what the dishes show, the box, colours, shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function fx_cards( $s ) {
		$layout = cmm_fx_layout( $s ); // One look: a block with its picture, name and description.
		?>
		<?php self::menu_preset_card( $s, 'fx' ); // As Menu and Categories: Classic (the sheet, as before), Photo at the side, Name above the photo. ?>

		<?php self::fx_menu_card( $layout, $s ); ?>

		<?php self::fx_dishes_card( $s ); ?>

		<?php
	}

	/**
	 * Appearance → Complex menu → Content of the complex menu: its photo, name, description and price,
	 * in tabs.
	 *
	 * @param mixed $layout The layout.
	 * @param array $s      Settings.
	 */
	protected static function fx_menu_card( $layout, $s ) {
		?>
		<?php
		// The content of the menu itself, in tabs: its photo, name and description, then the price and “Add the menu”.
		$tip    = __( 'A complex menu (Menus → the menu → Complex) is ordered as a whole and shown as one block: its photo, name and description over its dishes. Price and ordering: the price per person and “Add the menu” – above the dishes, under them, or sticking to the bottom of the screen while the menu is in view; persons: − N + by the button, the menu goes into the cart for that many (without it: for the persons of the cart).', 'restaurant-menu-manager' );
		$is_cat = 'category' === $layout;
		// As Menu → Style of the menu: first the Block (the sheet itself), then its photo, name, description and price.
		$tabs   = array(
			'block' => __( 'Block', 'restaurant-menu-manager' ),
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name of the menu', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description of the menu', 'restaurant-menu-manager' ),
			'price' => __( 'Price and ordering', 'restaurant-menu-manager' ),
		);
		$open   = $is_cat ? 'block' : 'price';
		?>
		<div class="cmm-card cmm-fxcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Style of the complex menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Style of the complex menu', 'restaurant-menu-manager' ); ?>" data-remember="cmm-fxm">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<?php $cat_tab = 'price' !== $key; ?>
					<button type="button" role="tab" class="cmm-subtabs__tab<?php echo $cat_tab ? ' cmm-fxm-cattab' : ''; ?>" id="cmm-fxm-<?php echo esc_attr( $key ); ?>-tab" data-sub="<?php echo esc_attr( $key ); ?>" aria-controls="cmm-fxm-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $open === $key ? 'true' : 'false'; ?>" tabindex="<?php echo $open === $key ? '0' : '-1'; ?>"<?php disabled( $cat_tab && ! $is_cat ); ?>><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php foreach ( array( 'block' => 'box', 'img' => 'img', 'title' => 'title', 'desc' => 'desc' ) as $key => $part ) : ?>
				<div role="tabpanel" id="cmm-fxm-<?php echo esc_attr( $key ); ?>" aria-labelledby="cmm-fxm-<?php echo esc_attr( $key ); ?>-tab"<?php echo $open === $key ? '' : ' hidden'; ?>>
					<?php self::catlook_cards( $s, 'fx', array( $part ) ); ?>
				</div>
			<?php endforeach; ?>
			<?php self::fx_tab_price( $open, $s ); ?>
		</div>
		<?php
	}

	/**
	 * Appearance → Complex menu → Content of the dishes: what the dishes of a complex menu show, in
	 * tabs.
	 *
	 * @param array $s Settings.
	 */
	protected static function fx_dishes_card( $s ) {
		?>
		<?php
		// What the dishes of a complex menu show and their type, in tabs (as Content of the cards): Photo, Name, Text. Their fonts: Default = as the dish cards (their own rules for the layout); a value set wins.
		$tip  = __( 'What the dishes of a complex menu show (their own settings, not the dish cards’). Compact shows the names only. Empty: as the dish cards (their own sizes and line heights greyed, else their preset’s); a value of its own overrides them.', 'restaurant-menu-manager' );
		// As Dish cards → Style of the dish card: first the Block (each dish's own card; empty: as the dish cards').
		$tabs = array(
			'block' => __( 'Block', 'restaurant-menu-manager' ),
			'photo' => __( 'Photo', 'restaurant-menu-manager' ),
			'name'  => __( 'Name', 'restaurant-menu-manager' ),
			'text'  => __( 'Text', 'restaurant-menu-manager' ),
			'button' => __( 'Button', 'restaurant-menu-manager' ),
		);
		$dtyp = cmm_dish_type_preset( $s ); // As the dish cards (their own numbers greyed, else their preset's).
		?>
		<div class="cmm-card cmm-dishcontent cmm-tilelabel cmm-dmcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Style of the dish cards', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::subtabs( $tabs, __( 'Style of the dish cards', 'restaurant-menu-manager' ), 'cmm-fxc', 'cmm-fxc-%s-tab', 'cmm-fxc-%s' ); ?>
			<div role="tabpanel" id="cmm-fxc-block" aria-labelledby="cmm-fxc-block-tab">
				<?php self::dish_box_card( false, $s, 'fxd' ); ?>
			</div>
			<?php self::fx_tab_photo( $s ); ?>
			<div role="tabpanel" id="cmm-fxc-name" aria-labelledby="cmm-fxc-name-tab" hidden>
				<?php self::type_grid( $s, 'fxname', self::color_more( $s, 'type_fxname_color', '' !== (string) $s['type_name_color'] ? (string) $s['type_name_color'] : (string) $s['text_color'] ), array( 'size' => self::look_values( $s['type_name_size'], $dtyp['name']['size'] ), 'line' => self::look_values( $s['type_name_line'], $dtyp['name']['line'] ) ) ); ?>
			</div>
			<?php self::fx_tab_text( $s, $dtyp ); ?>
			<?php self::fx_tab_button( $s ); ?>
		</div>
		<?php
	}

	/**
	 * Content of the complex menu → Price: its place, type, “minimum N persons”, the choice of
	 * persons.
	 *
	 * @param string $open The tab open first.
	 * @param array  $s    Settings.
	 */
	protected static function fx_tab_price( $open, $s ) {
		?>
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
			<?php self::fx_switch( $s, 'fx_show_min', __( '“minimum N persons”', 'restaurant-menu-manager' ) ); ?>
			<?php self::type_grid( $s, 'fxprice', null, array( 'size' => self::look_values( $s['type_price_size'], array( 'd' => '', 't' => '', 'm' => '' ) ), 'line' => self::look_values( $s['type_price_line'], array( 'd' => '', 't' => '', 'm' => '' ) ) ) ); // Empty: as the dish cards' price (theirs greyed). ?>
			<?php $tip = __( 'Its colours, size and corners: Basics → Buttons (the main button, or the second one for Outline).', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row cmm-fxm-head"><?php esc_html_e( 'Button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::fx_switch( $s, 'fx_persons', __( 'Choice of persons (− N +) by “Add the menu”', 'restaurant-menu-manager' ) ); ?>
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
		<?php
	}

	/**
	 * Content of the dishes (complex menu) → Photo.
	 *
	 * @param array $s Settings.
	 */
	protected static function fx_tab_photo( $s ) {
		?>
		<div role="tabpanel" id="cmm-fxc-photo" aria-labelledby="cmm-fxc-photo-tab" hidden>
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
		<?php
	}

	/**
	 * Content of the dishes (complex menu) → Text: description, ingredients, allergens, diets and their
	 * type.
	 *
	 * @param array $s    Settings.
	 * @param array $dtyp cmm_dish_type_preset(): the dish cards' text sizes.
	 */
	protected static function fx_tab_text( $s, $dtyp ) {
		?>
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
			<?php self::setting_check( $s, 'fx_show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ), '', true ); ?>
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
			<?php self::setting_check( $s, 'fx_show_diets', __( 'Diets', 'restaurant-menu-manager' ), '', true ); ?>
			<?php
			// The description's size and line height (greyed: the dish cards', their own or their preset's); its colour the
			// ingredients' and allergens' too.
			?>
			<?php self::type_grid( $s, 'fxdesc', self::color_more( $s, 'type_fxdesc_color', '' !== (string) $s['type_desc_color'] ? (string) $s['type_desc_color'] : (string) $s['muted_color'] ), array( 'size' => self::look_values( $s['type_desc_size'], $dtyp['desc']['size'] ), 'line' => self::look_values( $s['type_desc_line'], $dtyp['desc']['line'] ) ) ); ?>
		</div>
		<?php
	}

	/**
	 * Content of the dishes (complex menu) → Button.
	 *
	 * @param array $s Settings.
	 */
	protected static function fx_tab_button( $s ) {
		?>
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
		<?php
	}

	/**
	 * A switch of a part of the complex menu (in a column of its tab).
	 *
	 * @param array  $s     Settings.
	 * @param string $k     Its key.
	 * @param string $label Its label.
	 */
	protected static function fx_switch( $s, $k, $label ) {
		?>
		<div class="cmm-switchcol">
			<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[<?php echo esc_attr( $k ); ?>]" value="0"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
		</div>
		<?php
	}
}
