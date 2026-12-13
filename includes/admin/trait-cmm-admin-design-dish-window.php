<?php
/**
 * Settings → Appearance → Dish window.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Dish_Window {

	/**
	 * Settings → Appearance → Dish window: on or off, the layout, the size and
	 * shape, what it shows, the colours, the shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function dm_cards( $s ) {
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
		<?php self::dm_layout_card( $dmp, $s, $widths, $layout ); ?>

		<?php self::dm_place_card( $s, $widths, $layout ); ?>

		<div class="cmm-card cmm-dm-more cmm-tilelabel cmm-dmcontent">
			<?php
			// What the window shows and how each part looks, in tabs (as the label of the menu pictures). Empty: as now.
			$tip    = __( 'What the window shows and how: each part in its tab. Empty: as the dish cards (Dish cards → Content of the cards; their size and line height greyed where they are set), else as the layout (greyed). On each screen; empty on a tablet or phone: as on the larger screen. Quantity: − 1 + by “Add” (not for dishes counted per person: they follow the number of persons). The look of the button: Basics → Buttons.', 'restaurant-menu-manager' );
			$tabs   = array(
				'photo'  => __( 'Photo', 'restaurant-menu-manager' ),
				'name'   => __( 'Name', 'restaurant-menu-manager' ),
				'price'  => __( 'Price', 'restaurant-menu-manager' ),
				'text'   => __( 'Text', 'restaurant-menu-manager' ),
				'button' => __( 'Button', 'restaurant-menu-manager' ),
			);
			?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::subtabs( $tabs, __( 'Content of the window', 'restaurant-menu-manager' ), 'cmm-dmc', 'cmm-dmc-%s-tab', 'cmm-dmc-%s' ); ?>

			<?php self::dm_tab_photo( $s, $dmp, $layout ); ?>

			<?php self::dm_tab_name( $s, $dmp, $layout ); ?>

			<?php self::dm_tab_price( $s, $dmp, $layout ); ?>

			<?php self::dm_tab_text( $s, $dmp, $layout ); ?>

			<?php self::dm_tab_button( $s ); ?>
		</div>

		<?php self::dm_style_card( $s ); ?>
		<?php
	}

	/**
	 * Dish window → Presets: the layouts of the window.
	 *
	 * @param array $dmp    cmm_dm_presets().
	 * @param array $s      Settings.
	 * @param array $widths The widths of the layouts.
	 * @param mixed $layout The layout.
	 */
	protected static function dm_layout_card( $dmp, $s, $widths, $layout ) {
		?>
		<div class="cmm-card cmm-dm-more cmm-dmlayout" data-presets="<?php echo esc_attr( wp_json_encode( $dmp ) ); ?>" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dm_looks( $s ) ) ); ?>" data-widths="<?php echo esc_attr( wp_json_encode( $widths ) ); ?>">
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
	}

	/**
	 * Dish window → Arrangement: its width on each screen, how it opens on a phone, the page behind it,
	 * the close button.
	 *
	 * @param array $s      Settings.
	 * @param array $widths The widths of the layouts.
	 * @param mixed $layout The layout.
	 */
	protected static function dm_place_card( $s, $widths, $layout ) {
		?>
		<?php
		// The window itself: its width on each screen, how it opens on a phone, its background, and the page behind it (the photo's proportions: Content of the window → Photo).
		$tip    = __( 'Width: the most the window takes; on a narrower screen it is narrower. Empty on the computer: the layout’s (the greyed number); on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		$tip_bg = __( 'Where and how wide the window opens, and the page behind it. On a phone: from the bottom, in the middle or the whole screen. Backdrop: the colour over the page behind the window (its opacity in the colour). Blur: the page behind blurred. “×”: the button that closes the window; its background and colour are also those of ‹ › (the next and the previous dish). Empty: as now (the greyed value).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dm-more">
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
			<?php // The close button; its colours also ‹ ›. ?>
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
		<?php
	}

	/**
	 * Content of the window → Photo: on each screen, its proportions.
	 *
	 * @param array $s      Settings.
	 * @param array $dmp    cmm_dm_presets().
	 * @param mixed $layout The layout.
	 */
	protected static function dm_tab_photo( $s, $dmp, $layout ) {
		?>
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
							<?php self::ratio_inputs( 'dm_ratio', 'cmm-dm-ratio-w', $pairs, $prev, true ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Content of the window → Name: its type.
	 *
	 * @param array $s      Settings.
	 * @param array $dmp    cmm_dm_presets().
	 * @param mixed $layout The layout.
	 */
	protected static function dm_tab_name( $s, $dmp, $layout ) {
		?>
		<div role="tabpanel" id="cmm-dmc-name" aria-labelledby="cmm-dmc-name-tab" hidden>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-dmc-type">
				<p class="cmm-field"><label for="cmm-dm-name-font">Font-family</label>
					<select id="cmm-dm-name-font" name="s[dm_name_font]">
						<?php foreach ( self::font_choices() as $fv => $fl ) : ?>
							<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_name_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php self::device_field( 'dm_name_size', 'Font-size', cmm_dev_values( $s['dm_name_size'] ), array( 'min' => 10, 'max' => 60, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['ns'] ) ); ?>
				<?php self::device_field( 'dm_name_weight', 'Font-weight', cmm_dev_values( $s['dm_name_weight'] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_name_transform', 'Text-transform', cmm_dev_values( $s['dm_name_transform'] ), array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_name_style', 'Font-style', cmm_dev_values( $s['dm_name_style'] ), array( 'choices' => self::css_choices( 'font-style' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_name_line', 'Line-height', cmm_dev_values( $s['dm_name_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['nlh'] ) ); ?>
				<?php self::dm_color( $s, 'dm_name_color', '' !== (string) $s['type_name_color'] ? (string) $s['type_name_color'] : (string) $s['text_color'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Content of the window → Price: on or off and its type.
	 *
	 * @param array $s      Settings.
	 * @param array $dmp    cmm_dm_presets().
	 * @param mixed $layout The layout.
	 */
	protected static function dm_tab_price( $s, $dmp, $layout ) {
		?>
		<div role="tabpanel" id="cmm-dmc-price" aria-labelledby="cmm-dmc-price-tab" hidden>
			<?php self::setting_check( $s, 'dm_show_prices', __( 'Show the price', 'restaurant-menu-manager' ) ); ?>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-dmc-price">
				<p class="cmm-field"><label for="cmm-dm-price-font">Font-family</label>
					<select id="cmm-dm-price-font" name="s[dm_price_font]">
						<?php foreach ( self::font_choices() as $fv => $fl ) : ?>
							<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_price_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php self::device_field( 'dm_price_size', 'Font-size', cmm_dev_values( $s['dm_price_size'] ), array( 'min' => 10, 'max' => 48, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['ps'] ) ); ?>
				<?php self::device_field( 'dm_price_weight', 'Font-weight', cmm_dev_values( $s['dm_price_weight'] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_price_transform', 'Text-transform', cmm_dev_values( $s['dm_price_transform'] ), array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_price_style', 'Font-style', cmm_dev_values( $s['dm_price_style'] ), array( 'choices' => self::css_choices( 'font-style' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_price_line', 'Line-height', cmm_dev_values( $s['dm_price_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['plh'] ) ); ?>
				<?php self::dm_color( $s, 'dm_price_color', '' !== (string) $s['type_price_color'] ? (string) $s['type_price_color'] : (string) $s['accent_color'] ); ?>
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
		<?php
	}

	/**
	 * Content of the window → Text: description, ingredients, allergens, diets and their type.
	 *
	 * @param array $s      Settings.
	 * @param array $dmp    cmm_dm_presets().
	 * @param mixed $layout The layout.
	 */
	protected static function dm_tab_text( $s, $dmp, $layout ) {
		?>
		<div role="tabpanel" id="cmm-dmc-text" aria-labelledby="cmm-dmc-text-tab" hidden>
			<?php self::setting_check( $s, 'dm_show_desc', __( 'Description', 'restaurant-menu-manager' ) ); ?>
			<?php self::setting_check( $s, 'dm_show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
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
			<?php self::setting_check( $s, 'dm_show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">
				<p class="cmm-field"><label for="cmm-dm-text-font">Font-family</label>
					<select id="cmm-dm-text-font" name="s[dm_text_font]">
						<?php foreach ( self::font_choices() as $fv => $fl ) : ?>
							<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s['dm_text_font'] ); ?>><?php echo esc_html( $fl ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php self::device_field( 'dm_text_size', 'Font-size', cmm_dev_values( $s['dm_text_size'] ), array( 'min' => 10, 'max' => 30, 'unit' => 'px', 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['xs'] ) ); ?>
				<?php self::device_field( 'dm_text_weight', 'Font-weight', cmm_dev_values( $s['dm_text_weight'] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_text_transform', 'Text-transform', cmm_dev_values( $s['dm_text_transform'] ), array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_text_style', 'Font-style', cmm_dev_values( $s['dm_text_style'] ), array( 'choices' => self::css_choices( 'font-style' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'dm_text_line', 'Line-height', cmm_dev_values( $s['dm_text_line'] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + array( 'looks' => $dmp[ $layout ]['xlh'] ) ); ?>
				<?php self::dm_color( $s, 'dm_text_color', '' !== (string) $s['type_desc_color'] ? (string) $s['type_desc_color'] : (string) $s['muted_color'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Content of the window → Button: “Add”, the quantity, the “Cart” button.
	 *
	 * @param array $s Settings.
	 */
	protected static function dm_tab_button( $s ) {
		?>
		<div role="tabpanel" id="cmm-dmc-button" aria-labelledby="cmm-dmc-button-tab" hidden>
			<?php self::setting_check( $s, 'dm_show_add', __( 'Button “Add” (to the cart)', 'restaurant-menu-manager' ) ); ?>
			<?php self::setting_check( $s, 'dm_qty', __( 'Quantity (− 1 +) by “Add”', 'restaurant-menu-manager' ) ); ?>
			<?php // The “Cart” button by “Add”; its icon beside it, greyed while it is off (admin-cart.js). ?>
			<div class="cmm-dmc-cartrow">
			<label class="cmm-choice"><input type="checkbox" class="cmm-cartdm" name="s[cart_dm_button]" value="1" <?php checked( ! empty( $s['cart_dm_button'] ) ); ?>> <?php esc_html_e( 'A “Cart” button in the dish window, by “Add”', 'restaurant-menu-manager' ); ?></label>
			<?php $tip_ci = __( 'The icon of the cart on the website (Appearance → Cart icon: the standard cart or your own picture).', 'restaurant-menu-manager' ); ?>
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
		<?php
	}

	/**
	 * Dish window → Style of the dish window: margin, border, radius, padding, background, shadow.
	 *
	 * @param array $s Settings.
	 */
	protected static function dm_style_card( $s ) {
		?>
		<div class="cmm-card cmm-dm-more">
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
							<?php self::border_style_options( $s['dm_border_style'] ); ?>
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
	 * A colour of a text in the window (Content of the window).
	 *
	 * @param array  $s           Settings.
	 * @param string $k           Its key.
	 * @param string $placeholder The colour when empty.
	 */
	protected static function dm_color( $s, $k, $placeholder ) {
		?>
		<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
			<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
		</div>
		<?php
	}
}
