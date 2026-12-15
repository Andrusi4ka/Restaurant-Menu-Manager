<?php
/**
 * Settings → Appearance: the picture, name, description and block of a
 * category (Categories), the same fields for a complex menu shown as a category
 * (Complex menu).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Cat_Look {

	/**
	 * The picture, name, description and block of a category (Appearance →
	 * Categories, each in its sub-panel), or the same settings of a complex menu
	 * shown as a category (Appearance → Complex menu, prefix “fx”, its own keys).
	 *
	 * @param array  $s Settings.
	 * @param string $p     '' (categories) | 'fx' (complex menu).
	 * @param array  $parts Of img, title, desc, box (all: the categories).
	 */
	protected static function catlook_cards( $s, $p = '', $parts = array( 'img', 'title', 'desc', 'box' ) ) {
		$fx = 'fx' === $p;
		if ( in_array( 'img', $parts, true ) ) {
			self::catlook_img( $fx, $s, $p );
		}
		if ( in_array( 'title', $parts, true ) ) {
			self::catlook_title( $fx, $s, $p );
		}
		if ( in_array( 'desc', $parts, true ) ) {
			self::catlook_desc( $fx, $s, $p );
		}
		if ( in_array( 'box', $parts, true ) ) {
			self::catlook_box( $fx, $s, $p );
		}
	}

	/**
	 * The picture of a category (or of a complex menu): on each screen, its size, proportions, place, box
	 * and shadow.
	 *
	 * @param bool   $fx A complex menu as a category (fxcat…).
	 * @param array  $s  Settings.
	 * @param string $p  Prefix of the keys.
	 */
	protected static function catlook_img( $fx, $s, $p ) {
		?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-img" role="tabpanel" aria-labelledby="cmm-ctab-img" hidden><?php endif; ?>
		<?php
		// The picture of a category: above its dishes and [cmm_category id="…"] (Settings → Shortcodes).
		$tip_ci = $fx ? __( 'The picture of the menu (Menus → the menu → Picture) above its name, on each screen (the icons at the right choose the screen). Aspect-ratio: empty, 16 : 9; the picture is cut to it. Empty numbers: as the design.', 'restaurant-menu-manager' ) : __( 'The picture of each category above its dishes, on each screen (the icons at the right choose the screen); on a single page cat_image="yes" or cat_image="no" in the shortcode changes it. The shortcode [cmm_category id="…"] (Settings → Shortcodes) shows the picture in either case, with these settings. Aspect-ratio: empty, 16 : 9; the picture is cut to it. Empty numbers: as the design.', 'restaurant-menu-manager' );
		?>
		<?php
		// Its switch in the title, each screen its own (the screen icons at the right); off on the screen chosen: none of
		// its settings shown (admin-cart.js). Then its size and proportions (16 : 9 unless set), its place, its frame.
		$ci_on = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'catimg_show' ], '1' ) );
		$pairs = cmm_dev_pairs( $s[ $p . 'catimg_ratio_w' ], $s[ $p . 'catimg_ratio_h' ] );
		$fxl   = $fx ? cmm_fxcat_look( $s ) : null; // A complex menu: its sheet's numbers greyed.
		$prev  = $fx ? $fxl['catimg_ratio']['d'] : ( '' !== cmm_cat_side( $s ) ? array( 4, 5 ) : array( 16, 9 ) ); // Empty: the preset's (at the side: upright).
		?>
		<div class="cmm-card cmm-catimg cmm-ci-card">
			<h3 class="cmm-label-row cmm-dmc-head">
				<span>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<label class="cmm-boxswitch cmm-dev-input cmm-ci-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catimg_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-ci-show" name="s[<?php echo esc_attr( $p ); ?>catimg_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $ci_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
				<?php endforeach; ?>
				<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ci ); ?>" data-tip="<?php echo esc_attr( $tip_ci ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				</span>
				<span class="cmm-card__states"><?php self::device_switch(); ?></span>
			</h3>
			<div class="cmm-ci-more"<?php echo $ci_on['d'] ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::width_fields( $s, $p . 'catimg', $fx ? $fxl['catimg_width'] : null ); ?>
					<?php self::device_field( $p . 'catimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_align' ] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) ); ?>
					<div class="cmm-field cmm-resp">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
						<div class="cmm-resp__row">
							<?php self::ratio_inputs( $p . 'catimg_ratio', 'cmm-' . $p . 'catimg-ratio-w', $pairs, $prev, true ); ?>
						</div>
					</div>
					<?php // Its place: up over the top edge of the block (the space under it: Margin below). ?>
					<?php self::device_field( $p . 'catimg_lift', __( 'Over the top edge', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_lift' ] ), array( 'min' => 0, 'max' => 999, 'unit' => 'px', 'chain' => '0', 'tip' => __( 'The picture goes this far up, over the top edge of the block of the category (Block: e.g. a white sheet) – a round plate cut into the sheet. Usually: the block’s padding at the top plus half of the picture. Give the block a margin at the top as big, so the picture does not cover the category above.', 'restaurant-menu-manager' ) ) + ( $fx ? array( 'looks' => $fxl['catimg_lift'] ) : array() ) ); ?>
					<?php if ( ! $fx ) : ?>
					<?php
					// Photo at the side (Presets): where the photo stands, at the left or the right of the dishes (admin-cart.js:
					// .cmm-tile-only shows it with the preset, the tile turned) – as a menu's.
					$side   = 'right' === $s['cat_side'] ? 'right' : 'left';
					$tip_sd = __( 'Photo at the side, Name above the photo: the photo in its column at the left or the right of the dishes. On a phone the photo stands over them.', 'restaurant-menu-manager' );
					?>
					<p class="cmm-field cmm-tile-only cmm-menuside" data-tile="s[cat_preset]" data-layouts="<?php echo esc_attr( wp_json_encode( array( 'side', 'top' ) ) ); ?>"<?php echo '' !== cmm_cat_side( $s ) ? '' : ' hidden'; ?>><label for="cmm-cat-side" class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_sd ); ?>" data-tip="<?php echo esc_attr( $tip_sd ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
						<select id="cmm-cat-side" name="s[cat_side]">
							<option value="left" <?php selected( 'left', $side ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
							<option value="right" <?php selected( 'right', $side ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<?php endif; ?>
				</div>
				<?php
				// Its margin, border, padding & radius: the switch by the title (as the menu pictures'); off, as now (the
				// ones set are kept). The box on each screen, then the border's style and colour.
				$box_on = cmm_catimg_box_on( $s, $p );
				$bd_on  = cmm_box_has( $s[ $p . 'catimg_border' ] ); // admin-cart.js: borderLook().
				$tip    = __( 'The box of the photo on each screen (the icons choose the screen): Margin round it (Bottom: the space to the name), Border, Padding – the space between the border and the picture, a frame inside – and the corners. Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-ci-box">
					<?php if ( $fx ) : // A complex menu: its switch; a category: none (on when set), as a menu's photo. ?>
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the photo', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<?php endif; ?>
					<div class="cmm-boxset__more"<?php echo $box_on || ! $fx ? '' : ' hidden'; ?>>
						<?php self::frame_field( $s, $p . 'catimg' ); ?>
						<div class="cmm-boxset__border">
							<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-bs">Border-style</label>
								<select id="cmm-<?php echo esc_attr( $p ); ?>catimg-bs" name="s[<?php echo esc_attr( $p ); ?>catimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
									<?php self::border_style_options( $s[ $p . 'catimg_bs' ] ); ?>
								</select>
							</p>
							<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
								<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
								<?php self::color_pick( 's[' . $p . 'catimg_border_color]', (string) $s[ $p . 'catimg_border_color' ], cmm_line_color( $s ), 'Border-color', true ); ?>
							</div>
						</div>
						<?php // Its shadow: the switch, then the numbers and colour (off with the style). ?>
						<div class="cmm-mi-shadow">
							<?php self::shadow_fields( $s, $p . 'catimg', array(), $p . 'catimg', array( 'tip' => __( 'The shadow of the photo; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php
	}

	/**
	 * The name of a category (or of a complex menu): on each screen, its type, place, colour and ornament.
	 *
	 * @param bool   $fx A complex menu as a category (fxcat…).
	 * @param array  $s  Settings.
	 * @param string $p  Prefix of the keys.
	 */
	protected static function catlook_title( $fx, $s, $p ) {
		?>
		<?php
		$tip_title = $fx ? __( 'The name of the complex menu in its block, on each screen (empty on a tablet or phone: as on the larger screen). Off: only for screen readers and search engines.', 'restaurant-menu-manager' ) : __( 'The name of each category (and of its sub-categories), on each screen (empty on a tablet or phone: as on the larger screen). Off: only for screen readers and search engines, so the page keeps its headings. On a single page: heading="no" in the shortcode.', 'restaurant-menu-manager' );
		$spaces    = array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' );
		?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-title" role="tabpanel" aria-labelledby="cmm-ctab-title" hidden><?php endif; ?>
			<?php
			// The name: its switch in the title, each screen its own (the screen icons at the right, as the menu's heading);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, place, link, colour and ornament in one grid.
			$ct_on   = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'cattitle_show' ], '1' ) );
			$ct_name = $fx ? __( 'Name of the menu', 'restaurant-menu-manager' ) : __( 'Category name', 'restaurant-menu-manager' );
			?>
			<div class="cmm-card cmm-cattitle cmm-ct-card">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-ct-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>cattitle_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-ct-show" name="s[<?php echo esc_attr( $p ); ?>cattitle_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( $ct_name . ' – ' . $meta[0] ); ?>" <?php checked( $ct_on[ $dev ] ); ?>> <?php echo esc_html( $ct_name ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_title ); ?>" data-tip="<?php echo esc_attr( $tip_title ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-ct-more"<?php echo $ct_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						$p . 'cat',
						static function () use ( $s, $p, $spaces ) {
							self::device_field( $p . 'cattitle_align', 'Text-align', cmm_dev_values( $s[ $p . 'cattitle_align' ] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) );
							self::device_field( $p . 'cattitle_space', 'Margin-bottom', cmm_dev_values( $s[ $p . 'cattitle_space' ] ), $spaces );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[' . $p . 'cattitle_color]', (string) $s[ $p . 'cattitle_color' ], (string) $s['text_color'], 'Color', true ); ?>
							</div>
							<?php
						},
						$fx ? array( 'size' => cmm_fxcat_look( $s )['cat_size'] ) : null // A complex menu: its sheet's size greyed, “Default” in the lists.
					);
					self::ornament_fields( $s, $p . 'cattitle' );
					?>
				</div>
			</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php
	}

	/**
	 * The description of a category (or of a complex menu): on each screen, its type, width, place and
	 * colour.
	 *
	 * @param bool   $fx A complex menu as a category (fxcat…).
	 * @param array  $s  Settings.
	 * @param string $p  Prefix of the keys.
	 */
	protected static function catlook_desc( $fx, $s, $p ) {
		?>
		<?php
		$tip_desc = $fx ? __( 'The description of the menu (Menus → the menu → Description) under its name, on each screen (empty on a tablet or phone: as on the larger screen).', 'restaurant-menu-manager' ) : __( 'Under the name of each category (and of its sub-categories), on each screen (empty on a tablet or phone: as on the larger screen). On a single page it can be changed with cat_desc="yes" or cat_desc="no" in the shortcode. [cmm_category id="…" show="description"] shows it in either case.', 'restaurant-menu-manager' );
		?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-desc" role="tabpanel" aria-labelledby="cmm-ctab-desc" hidden><?php endif; ?>
			<?php
			// The description: as the name – its switch in the title, each screen its own (the screen icons at the right);
			// off on the screen chosen: none of its settings shown (admin-cart.js). Its font, width, place, text and colour in one grid.
			$cd_on   = cmm_dev_bools( cmm_dev_chain( $s[ $p . 'catdesc_show' ], '1' ) );
			$cd_name = $fx ? __( 'Description of the menu', 'restaurant-menu-manager' ) : __( 'Description of a category', 'restaurant-menu-manager' );
			?>
			<div class="cmm-card cmm-catdesc cmm-cd-card">
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-cd-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catdesc_show][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-cd-show" name="s[<?php echo esc_attr( $p ); ?>catdesc_show][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( $cd_name . ' – ' . $meta[0] ); ?>" <?php checked( $cd_on[ $dev ] ); ?>> <?php echo esc_html( $cd_name ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_desc ); ?>" data-tip="<?php echo esc_attr( $tip_desc ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-cd-more"<?php echo $cd_on['d'] ? '' : ' hidden'; ?>>
					<?php
					self::type_grid(
						$s,
						$p . 'catdesc',
						static function () use ( $s, $p ) {
							self::width_fields( $s, $p . 'catdesc' );
							self::device_field( $p . 'catdesc_align', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_align' ] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '', 'tip' => __( 'Where the block of the description stands when it is narrower than the column (Width).', 'restaurant-menu-manager' ) ) );
							self::device_field( $p . 'catdesc_text', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_text' ] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) );
							self::device_field( $p . 'catdesc_space', 'Margin-bottom', cmm_dev_values( $s[ $p . 'catdesc_space' ] ), array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '' ) );
							?>
							<div class="cmm-field">
								<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
								<?php self::color_pick( 's[' . $p . 'catdesc_color]', (string) $s[ $p . 'catdesc_color' ], (string) $s['muted_color'], 'Color', true ); ?>
							</div>
							<?php
						}
					);
					?>
				</div>
			</div>
		<?php if ( ! $fx ) : ?></div><?php endif; ?>
		<?php
	}

	/**
	 * The block of a category (or of a complex menu): its frame, background, border, inner line and
	 * shadow.
	 *
	 * @param bool   $fx A complex menu as a category (fxcat…).
	 * @param array  $s  Settings.
	 * @param string $p  Prefix of the keys.
	 */
	protected static function catlook_box( $fx, $s, $p ) {
		?>
		<?php
		$tip_box = $fx ? __( 'The block of the complex menu – its picture, name, description, dishes and price together: the space around it, a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) : __( 'The block of each category – its picture, name, description and dishes together: the space around it (Margin: the space between the categories, empty: 36px under each), a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen. Sub-categories are inside it.', 'restaurant-menu-manager' );
		?>
		<?php
		// Its switch by the title (as the other styles); off: the preset's block for a complex menu, the design's for a
		// category (the values set are kept for later).
		$st_on = $fx ? cmm_fxstyle_on( $s ) : cmm_catstyle_on( $s );
		?>
			<div class="cmm-card cmm-catbox">
					<?php if ( $fx ) : // A complex menu: its switch; a category: in the tab Block of its Style, none (on when set), as a menu's. ?>
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="1" <?php checked( $st_on ); ?>> <?php esc_html_e( 'Style of the complex menu', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_box ); ?>" data-tip="<?php echo esc_attr( $tip_box ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<?php endif; ?>
					<div class="cmm-boxset__more"<?php echo $st_on || ! $fx ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, $p . 'catbox' ); ?>
				<?php
				// Under the editor: the background, then the border's style and colour – greyed while the editor has no
				// border on any screen (admin-cart.js: borderLook()).
				$bd_on = cmm_box_has( $s[ $p . 'catbox_border' ] );
				$bd_off = $bd_on ? '' : ' is-off';
				?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . 'catbox_bg]', (string) $s[ $p . 'catbox_bg' ], $fx ? cmm_fxcat_look( $s )['catbox_bg'] : 'rgba(0,0,0,0)', 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-bs">Border-style</label>
						<select id="cmm-<?php echo esc_attr( $p ); ?>catbox-bs" name="s[<?php echo esc_attr( $p ); ?>catbox_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
							<?php self::border_style_options( $s[ $p . 'catbox_bs' ] ); ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . 'catbox_border_color]', (string) $s[ $p . 'catbox_border_color' ], cmm_line_color( $s ), 'border-color', true ); ?>
					</div>
				</div>
				<?php
				// The thin line inside the block (a sheet's second frame): its switch (as the shadow's), then how far from the edge, how thick, its colour.
				$in_on  = cmm_catbox_inner( $s, $p ) > 0;
				$tip_in = __( 'A thin second frame inside the block, this far from its edge – as a sheet with a double line.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-cb-inner">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_on]" value="0"><input type="checkbox" class="cmm-cbi-on" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_on]" value="1" <?php checked( $in_on ); ?>> <?php esc_html_e( 'Inner line', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_in ); ?>" data-tip="<?php echo esc_attr( $tip_in ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-cbi__more cmm-sizegrid cmm-sizegrid--4"<?php echo $in_on ? '' : ' hidden'; ?>>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-inner"><?php esc_html_e( 'Distance from the edge', 'restaurant-menu-manager' ); ?></label></div>
							<span class="cmm-resp__row"><input type="number" id="cmm-<?php echo esc_attr( $p ); ?>catbox-inner" name="s[<?php echo esc_attr( $p ); ?>catbox_inner]" min="0" max="200" step="1" value="<?php echo esc_attr( (string) $s[ $p . 'catbox_inner' ] ); ?>" placeholder="<?php echo $fx ? (int) cmm_fxcat_look( $s )['catbox_inner'] : 8; ?>"><span class="cmm-resp__unit" aria-hidden="true">px</span></span>
						</div>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catbox-inner-width"><?php esc_html_e( 'Line thickness', 'restaurant-menu-manager' ); ?></label></div>
							<span class="cmm-resp__row"><input type="number" id="cmm-<?php echo esc_attr( $p ); ?>catbox-inner-width" name="s[<?php echo esc_attr( $p ); ?>catbox_inner_width]" min="1" max="10" step="1" value="<?php echo absint( $s[ $p . 'catbox_inner_width' ] ); ?>"><span class="cmm-resp__unit" aria-hidden="true">px</span></span>
						</div>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
							<?php self::color_pick( 's[' . $p . 'catbox_inner_color]', (string) $s[ $p . 'catbox_inner_color' ], cmm_line_color( $s ), __( 'Inner line: colour', 'restaurant-menu-manager' ), true ); ?>
						</div>
					</div>
				</div>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, $p . 'catbox', array(), $p . 'catbox', array( 'tip' => __( 'The shadow of the block; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
					</div>
			</div>
		<?php
	}
}
