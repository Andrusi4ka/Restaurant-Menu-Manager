<?php
/**
 * Settings → Appearance → Dish cards → Content of the cards: the photo, the
 * name, the price, the text and the button, each in its tab.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Dish_Content {

	/**
	 * Settings → Appearance → Dish cards → Content of the cards: what the cards
	 * show and how each part looks, in tabs (as the dish window's). The name,
	 * the description and the price as set here are the dish window's too,
	 * unless it has its own.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_content_card( $s, $lines = false ) {
		// The preset's type (a grid's preset, a list's style), greyed in the empty fields.
		$view  = 'grid' === $s['default_layout'] ? 'grid' : 'list';
		$tpre  = cmm_dish_type_preset( $s );
		$tip   = __( 'What the dish cards show and how, for all menus: each part in its tab. What is off here is still in the dish window (Dish window → Content of the window). Empty: as now; on each screen, empty on a tablet or phone: as on the larger screen. The dish window takes the fonts and colours set here, unless it has its own. Photo: on a single page it can be changed with the shortcode options (Settings → Shortcodes). The look of the button: Basics → Buttons.', 'restaurant-menu-manager' );
		// As the menu's and the category's: the Style in one card, first the Block (the card itself), then its parts.
		$tabs  = array(
			'block'  => __( 'Block', 'restaurant-menu-manager' ),
			'photo'  => __( 'Photo', 'restaurant-menu-manager' ),
			'name'   => __( 'Name', 'restaurant-menu-manager' ),
			'price'  => __( 'Price', 'restaurant-menu-manager' ),
			'text'   => __( 'Text', 'restaurant-menu-manager' ),
			'button' => __( 'Button', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-card cmm-dishcontent cmm-tilelabel cmm-dmcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Style of the dish card', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::subtabs( $tabs, __( 'Style of the dish card', 'restaurant-menu-manager' ), 'cmm-dcc', 'cmm-dcc-%s-tab', 'cmm-dcc-%s' ); ?>

			<div role="tabpanel" id="cmm-dcc-block" aria-labelledby="cmm-dcc-block-tab">
				<?php self::dish_box_card( $lines, $s ); ?>
			</div>

			<?php self::dish_tab_photo( $s ); ?>

			<div role="tabpanel" id="cmm-dcc-name" aria-labelledby="cmm-dcc-name-tab" hidden>
				<?php // The preset's type greyed. ?>
				<?php self::type_grid( $s, 'name', self::color_more( $s, 'type_name_color', (string) $s['text_color'] ), $tpre ? $tpre['name'] : null ); ?>
			</div>

			<?php self::dish_tab_price( $s, $view, $tpre ); ?>

			<?php self::dish_tab_text( $s, $tpre ); ?>

			<?php self::dish_tab_button( $s, $view ); ?>
		</div>
		<?php
	}

	/**
	 * Content of the cards → Photo: on or off, its proportions and corners.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_tab_photo( $s ) {
		?>
		<div role="tabpanel" id="cmm-dcc-photo" aria-labelledby="cmm-dcc-photo-tab" hidden>
			<?php self::setting_check( $s, 'show_images', __( 'Show the photo', 'restaurant-menu-manager' ), 'cmm-show-images' ); ?>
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
							<?php self::ratio_inputs( 'grid_ratio', 'cmm-grid-ratio-w', $pairs, $prev, false ); ?>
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
		<?php
	}

	/**
	 * Content of the cards → Price: on or off, its place and type.
	 *
	 * @param array  $s    Settings.
	 * @param string $view The cards now: grid or list.
	 * @param array  $tpre cmm_dish_type_preset(): the text sizes of the preset.
	 */
	protected static function dish_tab_price( $s, $view, $tpre ) {
		?>
		<div role="tabpanel" id="cmm-dcc-price" aria-labelledby="cmm-dcc-price-tab" hidden>
			<?php self::setting_check( $s, 'show_prices', __( 'Show the price', 'restaurant-menu-manager' ) ); ?>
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
		<?php
	}

	/**
	 * Content of the cards → Text: description, ingredients, allergens, diets and their type.
	 *
	 * @param array $s    Settings.
	 * @param array $tpre cmm_dish_type_preset(): the text sizes of the preset.
	 */
	protected static function dish_tab_text( $s, $tpre ) {
		?>
		<div role="tabpanel" id="cmm-dcc-text" aria-labelledby="cmm-dcc-text-tab" hidden>
			<?php // The description and, beside it, how much of it the card shows (only while it is on). ?>
			<div class="cmm-dmc-cartrow cmm-choicerow">
				<?php self::setting_check( $s, 'show_desc', __( 'Description', 'restaurant-menu-manager' ), 'cmm-show-desc' ); ?>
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
			<?php self::setting_check( $s, 'show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
			<?php // The allergens and, beside them, how the diets and allergens show (their icons: Filters → Icons); the same setting as in the window's Text tab. ?>
			<div class="cmm-dmc-cartrow cmm-choicerow">
				<?php self::setting_check( $s, 'show_allergens', __( 'Allergens', 'restaurant-menu-manager' ), 'cmm-show-allergens' ); ?>
				<p class="cmm-field cmm-allergens-more"<?php echo ! empty( $s['show_allergens'] ) ? '' : ' hidden'; ?>><label for="cmm-icon-cards" class="screen-reader-text"><?php esc_html_e( 'Diets and allergens on the cards', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-icon-cards" class="cmm-iconcards" name="s[icon_cards]">
						<?php foreach ( array( 'text' => __( 'Text only', 'restaurant-menu-manager' ), 'both' => __( 'Icon and text', 'restaurant-menu-manager' ), 'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ) ) as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_cards'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>
			<?php self::setting_check( $s, 'show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
			<?php // As the name and the price: the whole set; its colour the ingredients' and allergens' too. ?>
			<?php self::type_grid( $s, 'desc', self::color_more( $s, 'type_desc_color', (string) $s['muted_color'] ), $tpre ? $tpre['desc'] : null ); ?>
		</div>
		<?php
	}

	/**
	 * Content of the cards → Button: “Add” (text or “+” on the photo), the quantity, the
	 * “Cart” button.
	 *
	 * @param array  $s    Settings.
	 * @param string $view The cards now: grid or list.
	 */
	protected static function dish_tab_button( $s, $view ) {
		?>
		<div role="tabpanel" id="cmm-dcc-button" class="cmm-dcc-btnpanel" aria-labelledby="cmm-dcc-button-tab" hidden>
			<?php
			// As the dish window's Button tab, and what depends on what (admin-cart.js: syncCardBtn): without “Add” nothing
			// else (greyed); with the round “+” on the photo (the view chosen) no text button, so no − 1 +, “Cart” or width by it.
			$add_on  = ! empty( $s['show_add'] );
			$plus_on = ! empty( $s[ $view . '_plus' ] );
			$cart_on = ! empty( $s['cart_card_button'] );
			$tip_ci  = __( 'The icon of the cart on the website (Appearance → Cart icon: the standard cart or your own picture).', 'restaurant-menu-manager' );
			$tip_pl  = __( 'The round “+” takes the place of the “Add” button: then there is no quantity, no “Cart” button and no width by it (a dish without a photo shows “Add” alone).', 'restaurant-menu-manager' );
			?>
			<?php self::setting_check( $s, 'show_add', __( 'Button “Add” (to the cart)', 'restaurant-menu-manager' ), 'cmm-show-add' ); ?>
			<div class="cmm-dcc-dep cmm-dcc-addmore<?php echo $add_on ? '' : ' is-off'; ?>">
				<?php // “Add” as a round “+” on the photo: each view its own (the one chosen under Card view shown). ?>
				<div class="cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
					<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[grid_plus]" value="1" <?php checked( ! empty( $s['grid_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				</div>
				<div class="cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
					<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[list_plus]" value="1" <?php checked( ! empty( $s['list_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				</div>
				<div class="cmm-dcc-dep cmm-dcc-textadd<?php echo $plus_on ? ' is-off' : ''; ?>">
					<?php self::setting_check( $s, 'card_qty', __( 'Quantity (− 1 +) by “Add”', 'restaurant-menu-manager' ) ); ?>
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
		<?php
	}

	/**
	 * The colour of a text in the grid of its type (type_grid()'s more fields).
	 *
	 * @param array  $s           Settings.
	 * @param string $k           Its key.
	 * @param string $placeholder The colour when empty.
	 * @return callable Prints the field.
	 */
	protected static function color_more( $s, $k, $placeholder ) {
		return static function () use ( $s, $k, $placeholder ) {
			?>
			<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
				<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
			</div>
			<?php
		};
	}
}
