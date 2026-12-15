<?php
/**
 * Settings → Appearance: the menus or the categories as pictures (Choosing a
 * menu, Choosing a category): their layout, proportions, caption, box and shadow.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Pictures {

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
		// The presets, the arrangement, their content in tabs, the picture of “All”, their style last (as the other parts').
		// Placement (Content → Caption block); Default: the preset's.
		$tile_raw        = (string) $s['menus_tile'];
		$mpreset         = cmm_menus_preset( $s );
		$s['menus_tile'] = 'bottom' === ( '' !== $tile_raw ? $tile_raw : $mpreset['values']['menus_tile'] ) ? 'bottom' : 'below';
		self::picture_presets_card( $s, $mpreset );
		self::picture_place_card( $s );
		self::picture_content_card( $s, $for_cats, $mpreset, $tile_raw );
		self::picture_all_card( $s, $for_cats ); // Their style: in the Style card, its tab Block (the menus' and the categories').
	}

	/**
	 * The looks of the presets of the pictures, for admin-cart.js: what each gives the empty fields.
	 *
	 * @param array $s Settings.
	 * @return array Preset => its looks.
	 */
	protected static function picture_preset_looks( $s ) {
		$mlooks = array();
		foreach ( array_keys( cmm_menus_presets() ) as $k ) {
			$one          = cmm_menus_preset( array( 'menus_preset' => $k ) + $s );
			$mlooks[ $k ] = array( 'tile' => $one['values']['menus_tile'], 'shade' => $one['values']['menus_shade'], 'ratio' => $one['ratio'], 'imr' => '' !== $one['img_radius'] ? $one['img_radius'] : $one['look']['radius'][0], 'look' => $one['look'] );
		}
		return $mlooks;
	}

	/**
	 * Appearance → pictures → Presets.
	 *
	 * @param array $s       Settings.
	 * @param array $mpreset The preset chosen (cmm_menus_preset()).
	 */
	protected static function picture_presets_card( $s, $mpreset ) {
		$layouts = wp_list_pluck( cmm_menus_presets(), 'label' );
		$mlooks  = self::picture_preset_looks( $s );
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
	}

	/**
	 * Appearance → pictures → Arrangement: a grid or one row, the columns, the gap.
	 *
	 * @param array $s Settings.
	 */
	protected static function picture_place_card( $s ) {
		?>
		<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<h3><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $tip_row = __( 'A grid: the pictures in rows of the number of Columns. One row: all in one row, the visitor scrolls it sideways (Columns: how many show at a time). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
				<?php self::device_field( 'menus_row', __( 'The pictures', 'restaurant-menu-manager' ), cmm_dev_values( $s['menus_row'] ), array( 'choices' => array( 'grid' => __( 'In a grid', 'restaurant-menu-manager' ), 'row' => __( 'In one row', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '', 'tip' => $tip_row ) ); ?>
				<?php self::device_field( 'menus_cols', 'Columns', (array) $s['menus_cols'], array( 'choices' => range( 1, 6 ) ) ); ?>
				<?php self::device_field( 'menus_gap', 'Gap', (array) $s['menus_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '16' ) ); // Empty: the standard 16 px (a tablet / phone: the larger screen's). ?>
			</div>

		</div>
		<?php
	}

	/**
	 * Appearance → pictures → their content in tabs: the caption block, the photo, the name, the
	 * number of dishes.
	 *
	 * @param array  $s        Settings.
	 * @param bool   $for_cats The category pictures' copy of these settings.
	 * @param array  $mpreset  cmm_menus_preset(): the preset of the pictures.
	 * @param string $tile_raw The layout saved (menus_tile).
	 */
	protected static function picture_content_card( $s, $for_cats, $mpreset, $tile_raw ) {
		?>
		<div class="cmm-card cmm-menus-allimg cmm-tilelabel"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<?php
			$lbl    = $for_cats ? 'cmm-cats-lbl' : 'cmm-menus-lbl'; // Own ids: the categories' copy of this card has its own tabs.
			$parts  = array(
				'block' => __( 'Caption block', 'restaurant-menu-manager' ),
				'photo' => __( 'Photo', 'restaurant-menu-manager' ),
				'name'  => __( 'Name', 'restaurant-menu-manager' ),
				'count' => __( 'Number of dishes', 'restaurant-menu-manager' ),
			);
			// As Choosing a menu → tabs: first the Block – each picture itself (no switch, the frame, colours in each state, shadow).
			$parts = array( 'style' => __( 'Block', 'restaurant-menu-manager' ) ) + $parts;
			$s      = cmm_menus_label_view( $s ); // The name's and the number's own Text-align (the caption's from before), no letter-spacing.
			$tip    = __( 'What the pictures show and how, each in its tab: the caption block (where the name stands, the overlay), the photo (its proportions and corners, zoom on hover), the name and the number of dishes. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
			?>
			<?php
			if ( $for_cats ) {
				$tip = __( 'How the category choice pictures look, each in its tab: the block of each picture (the space round it and inside, its frame, corners, the caption background, border and shadow in each state; empty: as the preset), the caption block (where the name stands, the overlay), the photo (its proportions and corners, zoom on hover), the name and the number of dishes. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
			} else {
				$tip = __( 'How the menu choice pictures look, each in its tab: the block of each picture (the space round it and inside, its frame, corners, the caption background, border and shadow in each state; empty: as the preset), the caption block (where the name stands, the overlay), the photo (its proportions and corners, zoom on hover), the name and the number of dishes. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
			}
			$ctitle = $for_cats ? __( 'Style of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Style of the menu choice pictures', 'restaurant-menu-manager' );
			?>
			<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<?php self::subtabs( $parts, $ctitle, $lbl, $lbl . '-%s-tab', $lbl . '-%s' ); ?>

			<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-style" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-style-tab">
				<?php self::picture_style_card( $s, $for_cats, true ); ?>
			</div>

			<?php self::picture_tab_photo( $lbl, $s, $mpreset ); ?>

			<?php self::picture_tab_block( $lbl, $s, $mpreset, $tile_raw ); ?>

			<?php self::picture_tab_texts( $lbl, $s ); ?>
		</div>
		<?php
	}

	/**
	 * Content of the pictures → Photo: its proportions, its corners, zoom on hover.
	 *
	 * @param string $lbl     The prefix of the ids of the tabs (the categories' copy has its own).
	 * @param array  $s       Settings.
	 * @param array  $mpreset cmm_menus_preset(): the preset of the pictures.
	 */
	protected static function picture_tab_photo( $lbl, $s, $mpreset ) {
		?>
		<?php // The photo: its proportions and its own corners (empty: the frame's, less the inner space). ?>
			<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-photo" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-photo-tab" hidden>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php
					// Aspect-ratio: the two numbers on each screen; empty: greyed, the larger screen's (the computer: the layout's, 4 : 3, the name
					// on the picture 4 : 5): under Content → Photo.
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
							<?php self::ratio_inputs( 'menus_ratio', 'cmm-menus-ratio-w', $pairs, $prev, true ); ?>
						</div>
					</div>
					<?php self::device_field( 'menus_img_radius', 'Border-radius', cmm_dev_values( $s['menus_img_radius'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => (string) ( '' !== $mpreset['img_radius'] ? $mpreset['img_radius'] : $mpreset['look']['radius'][0] ) ) ); // Empty: the preset's (the frame's corners). ?>
				</div>
				<label class="cmm-choice"><input type="hidden" name="s[menus_zoom]" value="0"><input type="checkbox" name="s[menus_zoom]" value="1" <?php checked( ! empty( $s['menus_zoom'] ) ); ?>> <?php esc_html_e( 'Zoom in on hover', 'restaurant-menu-manager' ); ?></label>
			</div>
		<?php
	}

	/**
	 * Content of the pictures → Caption block: where the name and the number stand, the overlay.
	 *
	 * @param string $lbl      The prefix of the ids of the tabs (the categories' copy has its own).
	 * @param array  $s        Settings.
	 * @param array  $mpreset  cmm_menus_preset(): the preset of the pictures.
	 * @param string $tile_raw The layout saved (menus_tile).
	 */
	protected static function picture_tab_block( $lbl, $s, $mpreset, $tile_raw ) {
		?>
		<?php // The caption block: where the name and the number stand (across, and up or down), its background, (the corners of the boxes: in the tabs of the name and the number). ?>
		<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-block" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-block-tab"<?php echo 'cmm-menus-lbl' === $lbl ? ' hidden' : ''; ?>>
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
						<?php foreach ( array( '' => 'Default', 'start' => 'top', 'center' => 'center', 'end' => 'bottom' ) as $vv => $vl ) : ?>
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
	}

	/**
	 * Content of the pictures → Name and Number of dishes: the same fields for each.
	 *
	 * @param string $lbl The prefix of the ids of the tabs (the categories' copy has its own).
	 * @param array  $s   Settings.
	 */
	protected static function picture_tab_texts( $lbl, $s ) {
		?>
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
							<?php foreach ( self::font_choices() as $fv => $fl ) : ?>
								<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s[ 'menus_' . $k . '_font' ] ); ?>><?php echo esc_html( $fl ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<?php self::device_field( 'menus_' . $k . '_size', 'Font-size', cmm_dev_values( $s[ 'menus_' . $k . '_size' ] ), array( 'min' => $tx['size'][0], 'max' => $tx['size'][1], 'unit' => 'px', 'chain' => '' ) ); ?>
					<?php self::device_field( 'menus_' . $k . '_weight', 'Font-weight', cmm_dev_values( $s[ 'menus_' . $k . '_weight' ] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'menus_' . $k . '_transform', 'Text-transform', cmm_dev_values( $s[ 'menus_' . $k . '_transform' ] ), array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'menus_' . $k . '_style', 'Font-style', cmm_dev_values( $s[ 'menus_' . $k . '_style' ] ), array( 'choices' => self::css_choices( 'font-style' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( 'menus_' . $k . '_line', 'Line-height', cmm_dev_values( $s[ 'menus_' . $k . '_line' ] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) ); ?>
					<?php self::device_field( 'menus_' . $k . '_align', 'Text-align', cmm_dev_values( $s[ 'menus_' . $k . '_align' ] ), array( 'choices' => array( '' => 'Default', 'start' => 'left', 'center' => 'center', 'end' => 'right' ), 'labels' => true, 'chain' => '' ) ); ?>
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
		<?php
	}

	/**
	 * Appearance → pictures → Picture for “All”.
	 *
	 * @param array $s        Settings.
	 * @param bool  $for_cats The category pictures' copy.
	 */
	protected static function picture_all_card( $s, $for_cats ) {
		$all_id  = (int) $s['menus_all_img'];
		$all_url = $all_id ? wp_get_attachment_image_url( $all_id, 'medium' ) : '';
		?>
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
	}

	/**
	 * Appearance → pictures → their style: the switch, the frame, the background and border in each
	 * state, the shadow.
	 *
	 * @param array $s        Settings.
	 * @param bool  $for_cats The category pictures' copy.
	 * @param bool  $in_tab   The menu pictures': in their Style card's tab Block – no switch (on when set), the title Block.
	 */
	protected static function picture_style_card( $s, $for_cats, $in_tab = false ) {
		?>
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
			<?php if ( $in_tab ) : ?>
			<h3 class="cmm-label-row cmm-blockstates"><?php esc_html_e( 'Block', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<div class="cmm-boxset__more">
			<?php else : ?>
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[menus_box]" value="1" <?php checked( $box_on ); ?>> <?php echo esc_html( $for_cats ? __( 'Style of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Style of the menu choice pictures', 'restaurant-menu-manager' ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
			<?php endif; ?>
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
									<?php self::border_style_options( $s[ 'menus_border_style' . $sfx ], '' ); ?>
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
}
