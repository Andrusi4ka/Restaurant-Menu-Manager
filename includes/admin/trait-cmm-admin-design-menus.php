<?php
/**
 * Settings → Appearance: Choosing a menu (the menu pictures and tabs) and
 * the head of a menu.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Menus {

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
		?>
		<?php
		$all_id  = (int) $s['menus_all_img'];
		$all_url = $all_id ? wp_get_attachment_image_url( $all_id, 'medium' ) : '';
		// The presets, the arrangement, their content in tabs, the picture of “All”, their style last (as the other parts').
		// Placement (Content → Caption block); Default: the preset's.
		$tile_raw        = (string) $s['menus_tile'];
		$mpreset         = cmm_menus_preset( $s );
		$s['menus_tile'] = 'bottom' === ( '' !== $tile_raw ? $tile_raw : $mpreset['values']['menus_tile'] ) ? 'bottom' : 'below';
		$layouts         = wp_list_pluck( cmm_menus_presets(), 'label' );
		$mlooks          = array(); // For admin-cart.js: what each preset gives the empty fields.
		foreach ( array_keys( $layouts ) as $k ) {
			$one          = cmm_menus_preset( array( 'menus_preset' => $k ) + $s );
			$mlooks[ $k ] = array( 'tile' => $one['values']['menus_tile'], 'shade' => $one['values']['menus_shade'], 'ratio' => $one['ratio'], 'imr' => '' !== $one['img_radius'] ? $one['img_radius'] : $one['look']['radius'][0], 'look' => $one['look'] );
		}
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
		// Aspect-ratio: the two numbers on each screen; empty: greyed, the larger screen's (the computer: the layout's, 4 : 3, the name
		// on the picture 4 : 5): under Content → Photo.
		ob_start();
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
		<?php $ratio_field = ob_get_clean(); ?>

		<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<h3><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $tip_row = __( 'A grid: the pictures in rows of the number of Columns. One row: all in one row, the visitor scrolls it sideways (Columns: how many show at a time). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
				<?php self::device_field( 'menus_row', __( 'The pictures', 'restaurant-menu-manager' ), cmm_dev_values( $s['menus_row'] ), array( 'choices' => array( 'grid' => __( 'In a grid', 'restaurant-menu-manager' ), 'row' => __( 'In one row', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '', 'tip' => $tip_row ) ); ?>
				<?php self::device_field( 'menus_cols', 'Columns', (array) $s['menus_cols'], array( 'choices' => range( 1, 6 ) ) ); ?>
				<?php self::device_field( 'menus_gap', 'Gap', (array) $s['menus_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '16' ) ); // Empty: the standard 16 px (a tablet / phone: the larger screen's). ?>
			</div>

		</div>

		<div class="cmm-card cmm-menus-allimg cmm-tilelabel"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
			<?php
			$as_now = 'Default'; // Empty: the preset's.
			$tip    = __( 'The name and the number of dishes on the pictures. Empty: as the layout chosen above; the category pictures take the font and italic of the name of a category (Categories → Name). On each screen; empty on a tablet or phone: as on the larger screen. The boxes of the name and the number (background, corners): only for the name on the picture; empty: none.', 'restaurant-menu-manager' );
			$lbl    = $for_cats ? 'cmm-cats-lbl' : 'cmm-menus-lbl'; // Own ids: the categories' copy of this card has its own tabs.
			$parts  = array(
				'block' => __( 'Caption block', 'restaurant-menu-manager' ),
				'photo' => __( 'Photo', 'restaurant-menu-manager' ),
				'name'  => __( 'Name', 'restaurant-menu-manager' ),
				'count' => __( 'Number of dishes', 'restaurant-menu-manager' ),
			);
			$fonts  = array( '' => $as_now, 'main' => __( 'Main font', 'restaurant-menu-manager' ), 'heading' => __( 'Headings font', 'restaurant-menu-manager' ) );
			$s      = cmm_menus_label_view( $s ); // The name's and the number's own Text-align (the caption's from before), no letter-spacing.
			$tip    = __( 'What the pictures show and how, each in its tab: the caption block (where the name stands, the overlay), the photo (its proportions and corners, zoom on hover), the name and the number of dishes. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
			?>
			<?php $ctitle = $for_cats ? __( 'Content of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Content of the menu choice pictures', 'restaurant-menu-manager' ); // As the Style card under it. ?>
			<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php echo esc_attr( $ctitle ); ?>" data-remember="<?php echo esc_attr( $lbl ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $parts as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="<?php echo esc_attr( $lbl . '-' . $key ); ?>-tab" aria-controls="<?php echo esc_attr( $lbl . '-' . $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<?php // The photo: its proportions and its own corners (empty: the frame's, less the inner space). ?>
				<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-photo" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-photo-tab" hidden>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<?php echo $ratio_field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
						<?php self::device_field( 'menus_img_radius', 'Border-radius', cmm_dev_values( $s['menus_img_radius'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => (string) ( '' !== $mpreset['img_radius'] ? $mpreset['img_radius'] : $mpreset['look']['radius'][0] ) ) ); // Empty: the preset's (the frame's corners). ?>
					</div>
					<label class="cmm-choice"><input type="hidden" name="s[menus_zoom]" value="0"><input type="checkbox" name="s[menus_zoom]" value="1" <?php checked( ! empty( $s['menus_zoom'] ) ); ?>> <?php esc_html_e( 'Zoom in on hover', 'restaurant-menu-manager' ); ?></label>
				</div>

			<?php // The caption block: where the name and the number stand (across, and up or down), its background, (the corners of the boxes: in the tabs of the name and the number). ?>
			<div role="tabpanel" id="<?php echo esc_attr( $lbl ); ?>-block" aria-labelledby="<?php echo esc_attr( $lbl ); ?>-block-tab">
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
							<?php foreach ( array( '' => $as_now, 'start' => 'top', 'center' => 'center', 'end' => 'bottom' ) as $vv => $vl ) : ?>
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
								<?php foreach ( $fonts as $fv => $fl ) : ?>
									<option value="<?php echo esc_attr( $fv ); ?>" <?php selected( $fv, (string) $s[ 'menus_' . $k . '_font' ] ); ?>><?php echo esc_html( $fl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<?php self::device_field( 'menus_' . $k . '_size', 'Font-size', cmm_dev_values( $s[ 'menus_' . $k . '_size' ] ), array( 'min' => $tx['size'][0], 'max' => $tx['size'][1], 'unit' => 'px', 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_weight', 'Font-weight', cmm_dev_values( $s[ 'menus_' . $k . '_weight' ] ), array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_transform', 'Text-transform', cmm_dev_values( $s[ 'menus_' . $k . '_transform' ] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_style', 'Font-style', cmm_dev_values( $s[ 'menus_' . $k . '_style' ] ), array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_line', 'Line-height', cmm_dev_values( $s[ 'menus_' . $k . '_line' ] ), array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) ); ?>
						<?php self::device_field( 'menus_' . $k . '_align', 'Text-align', cmm_dev_values( $s[ 'menus_' . $k . '_align' ] ), array( 'choices' => array( '' => $as_now, 'start' => 'left', 'center' => 'center', 'end' => 'right' ), 'labels' => true, 'chain' => '' ) ); ?>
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
		</div>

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
			// As the other styles: the switch by the title, the frame, border-style and border-color in each state (normal greyed
			// without a border; hover / active draw their own frame over the picture), the shadow inside. Off: the standard ones.
			$tip    = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on a tablet or phone: as on the larger screen; empty on the computer: 0. Frame 0: no frame. The chosen menu gets a frame of the main colour.', 'restaurant-menu-manager' ) . ' ' .
				__( 'Outer space: around each picture, added to the space between them. Inner space: between the frame and the picture, in the card colour. Corners in %: 50% makes a circle or an oval.', 'restaurant-menu-manager' ) . ' ' .
				__( 'hover and active: the border is drawn over the picture (it does not move); empty: none. border-radius, border-style empty: as normal; border-color empty: the main colour. margin and padding are the same in every state.', 'restaurant-menu-manager' );
			$box_on = cmm_menus_box_on( $s );
			$bd_off = cmm_box_has( cmm_menus_preset_view( $s )['menus_border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook() (its own border, else the preset's).
			?>
			<div class="cmm-card cmm-menus-allimg"<?php echo 'images' === $s['menus_nav'] ? '' : ' hidden'; ?>>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[menus_box]" value="1" <?php checked( $box_on ); ?>> <?php echo esc_html( $for_cats ? __( 'Style of the category choice pictures', 'restaurant-menu-manager' ) : __( 'Style of the menu choice pictures', 'restaurant-menu-manager' ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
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
										<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
											<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, $s[ 'menus_border_style' . $sfx ] ); ?>><?php echo esc_html( $bs ); ?></option>
										<?php endforeach; ?>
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

	/**
	 * Settings → Appearance → Choosing a menu → Behaviour: what a click on a menu does, staying at the top and the space above it.
	 *
	 * @param array $s Settings.
	 */
	protected static function menunav_behaviour_card( $s ) {
		$tip_mode   = __( 'Filter: only the chosen menu is shown (“All” shows them all again). Scroll to the menu: every menu stays, the page goes to the chosen one and its button lights up while scrolling. [cmm_menus menus="…"] always scrolls.', 'restaurant-menu-manager' );
		$tip_sticky = __( 'The menu choice stays at the top of the screen while the dishes are scrolled; as pictures, a small copy of them. In the whole menu ([cmm_menu]) the menu tabs share one block with the search and the filters: it stays at the top when this or Choosing a category → Behaviour is on. Off: it scrolls with the page.', 'restaurant-menu-manager' );
		$tip_offset = __( 'The height of the theme’s header when it stays at the top of the screen, so it does not cover the menu choice. Empty: as Choosing a category → Space at the top. Set, it is also the space of the block shared with the category buttons.', 'restaurant-menu-manager' );
		$cat        = cmm_cat_offsets( $s );
		?>
		<div class="cmm-card cmm-catset cmm-menuset">
			<?php // Staying at the top (a switch), then one row: what a click does and the space above (greyed while they do not stay: admin-cart.js). ?>
			<h3><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[menunav_sticky]" value="0"><input type="checkbox" id="cmm-menu-sticky" class="cmm-stick-switch" name="s[menunav_sticky]" value="1" <?php checked( ! empty( $s['menunav_sticky'] ) ); ?>> <span><?php esc_html_e( 'The menu choice stays at the top while scrolling', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_sticky ); ?>" data-tip="<?php echo esc_attr( $tip_sticky ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
			</div>
			<?php $stick_off = empty( $s['menunav_sticky'] ); ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-menu-mode" class="cmm-label-row"><?php esc_html_e( 'A click on a menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_mode ); ?>" data-tip="<?php echo esc_attr( $tip_mode ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<select id="cmm-menu-mode" name="s[menunav_mode]">
						<?php foreach ( cmm_menu_modes() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, cmm_menu_mode( $s ) ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<div class="cmm-dcc-dep cmm-stick-dep<?php echo $stick_off ? ' is-off' : ''; ?>">
					<?php self::device_field( 'menunav_offset', __( 'Space at the top', 'restaurant-menu-manager' ), cmm_dev_values( $s['menunav_offset'] ), array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'chain' => (string) $cat['d'], 'tip' => $tip_offset ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Menu: the name and the description of a menu
	 * (its header), a card each, as the name and description of a category.
	 * Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_cards( $s ) {
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		$tabs   = array(
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip    = __( 'What each menu shows above its dishes and how: its photo, its name and its description, each in its tab, on each screen.', 'restaurant-menu-manager' );
		?>
		<?php // As the categories': the content in one card, its parts in tabs (top to bottom as on the page). ?>
		<div class="cmm-card cmm-menucontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the menu', 'restaurant-menu-manager' ); ?>" data-remember="menuhead">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-mtab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-msub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div id="cmm-msub-img" role="tabpanel" aria-labelledby="cmm-mtab-img">
			<?php
			// The photo of the menu over its name: its switch in the title (each screen, off by default), then its size,
			// place, proportions (16 : 9 unless set), corners and the space under it.
			$tip   = __( 'The picture of each menu (Menus → the menu → Picture) over its name, on each screen (the icons at the right choose the screen). A menu without a picture: none. Aspect-ratio: empty, 16 : 9; the picture is cut to it.', 'restaurant-menu-manager' );
			$mi_on = cmm_dev_bools( cmm_dev_chain( $s['menuimg_show'], '0' ) );
			$pairs = cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] );
			$prev  = array( 16, 9 );
			?>
			<div class="cmm-card cmm-catimg">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-mi-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menuimg_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-mi-show" name="s[menuimg_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $mi_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-mi-more"<?php echo $mi_on['d'] ? '' : ' hidden'; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<?php self::width_fields( $s, 'menuimg' ); ?>
						<?php self::device_field( 'menuimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s['menuimg_align'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) ); ?>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-menuimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php self::ratio_inputs( 'menuimg_ratio', 'cmm-menuimg-ratio-w', $pairs, $prev, true ); ?>
							</div>
						</div>
					</div>
					<?php
					// Its margin, border, padding & radius, as a category's photo: the switch by the title; off, as now (the
					// ones set are kept). The box on each screen, then the border's style and colour, its shadow inside.
					$box_on = cmm_menuimg_box_on( $s );
					$bd_on  = cmm_box_has( $s['menuimg_border'] ); // admin-cart.js: borderLook().
					$tip    = __( 'The box of the photo on each screen (the icons choose the screen): Margin round it (Bottom: the space to the name), Border, Padding – the space between the border and the picture, a frame inside – and the corners. Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
					?>
					<div class="cmm-ci-box">
						<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[menuimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[menuimg_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the photo', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
						<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
							<?php self::frame_field( $s, 'menuimg' ); ?>
							<div class="cmm-boxset__border">
								<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-menuimg-bs">Border-style</label>
									<select id="cmm-menuimg-bs" name="s[menuimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
										<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
											<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['menuimg_bs'] ? 'solid' : $s['menuimg_bs'] ); ?>><?php echo esc_html( $bs ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[menuimg_bc]', (string) $s['menuimg_bc'], cmm_line_color( $s ), 'Border-color', true ); ?>
								</div>
							</div>
							<?php // Its shadow: the switch, then the numbers and colour (off with the style). ?>
							<div class="cmm-mi-shadow">
								<?php self::shadow_fields( $s, 'menuimg', array(), 'menuimg', array( 'tip' => __( 'The shadow of the photo; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div id="cmm-msub-title" role="tabpanel" aria-labelledby="cmm-mtab-title" hidden>
		<?php $tip = __( 'The name of each menu over its dishes, on each screen (the icons at the right choose the screen). Off: only for screen readers and search engines, so the page keeps its headings. On a single page: title="no" in the shortcode leaves it out.', 'restaurant-menu-manager' ); ?>
			<?php
			// The heading: its switch in the title, each screen its own (the screen icons at the right, as the shadow's);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, then its place and colour in one grid.
			$mt_on = cmm_dev_bools( cmm_dev_chain( $s['menutitle_show'], '1' ) );
			?>
			<div class="cmm-card cmm-cattitle">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-mt-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menutitle_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-mt-show" name="s[menutitle_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Name of the menu', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $mt_on[ $dev ] ); ?>> <?php esc_html_e( 'Name of the menu', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-mt-more"<?php echo $mt_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						'menutitle',
						static function () use ( $s, $aligns ) {
							self::device_field( 'menutitle_align', 'Text-align', cmm_dev_values( $s['menutitle_align'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( 'menutitle_space', 'Margin-bottom', cmm_dev_values( $s['menutitle_space'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[menutitle_color]', (string) $s['menutitle_color'], (string) $s['text_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					self::ornament_fields( $s, 'menutitle', false );
					?>
				</div>
			</div>
		</div>

		<div id="cmm-msub-desc" role="tabpanel" aria-labelledby="cmm-mtab-desc" hidden>
		<?php $tip = __( 'The description of each menu (Menus → the menu → Description) under its name, on each screen (the icons at the right choose the screen). On a single page: intro="no" in the shortcode leaves it out.', 'restaurant-menu-manager' ); ?>
			<?php
			// The description: as the heading – its switch in the title (each screen, the icons at the right), its font,
			// then its alignment, the space under it and its colour in the same grid; off on the screen chosen: none of it.
			$md_on = cmm_dev_bools( cmm_dev_chain( $s['menudesc_show'], '1' ) );
			?>
			<div class="cmm-card cmm-catdesc">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-md-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[menudesc_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-md-show" name="s[menudesc_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Description of the menu', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $md_on[ $dev ] ); ?>> <?php esc_html_e( 'Description of the menu', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-md-more"<?php echo $md_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						'menudesc',
						static function () use ( $s, $aligns ) {
							// The text and its block together (centre: both in the middle).
							self::device_field( 'menudesc_text', 'Text-align', cmm_dev_values( $s['menudesc_text'] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
							self::device_field( 'menudesc_space', 'Margin-bottom', cmm_dev_values( $s['menudesc_space'] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[menudesc_color]', (string) $s['menudesc_color'], (string) $s['muted_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					?>
				</div>
			</div>
		</div>
		</div>
		<?php
		// Style of the menu: the block of its head (photo, name, description), as the Style of a category – its switch
		// by the title; off: as now (the values set are kept). The box, then Background-color → Border-style →
		// Border-color (greyed while there is no border: admin-cart.js borderLook()), then its shadow.
		$st_on = cmm_menustyle_on( $s );
		$bd_on = cmm_box_has( $s['menubox_border'] );
		$tip   = __( 'The block of the head of each menu – its photo, name and description together: the space around it (Margin: empty, 18px under it), a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-menubox">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[menubox_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[menubox_box]" value="1" <?php checked( $st_on ); ?>> <?php esc_html_e( 'Style of the menu', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-boxset__more"<?php echo $st_on ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, 'menubox' ); ?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[menubox_bg]', (string) $s['menubox_bg'], 'rgba(0,0,0,0)', 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-menubox-bs">Border-style</label>
						<select id="cmm-menubox-bs" name="s[menubox_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['menubox_bs'] ? 'solid' : $s['menubox_bs'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[menubox_border_color]', (string) $s['menubox_border_color'], cmm_line_color( $s ), 'border-color', true ); ?>
					</div>
				</div>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, 'menubox', array(), 'menubox', array( 'tip' => __( 'The shadow of the block; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
