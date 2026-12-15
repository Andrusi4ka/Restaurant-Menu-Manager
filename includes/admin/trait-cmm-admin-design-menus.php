<?php
/**
 * Settings → Appearance: Choosing a menu (its behaviour) and Menu (the head of
 * a menu).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Menus {

	/**
	 * Settings → Appearance → Choosing a menu → Behaviour: what a click on a menu does, staying at the top and the space above it.
	 *
	 * @param array $s Settings.
	 */
	protected static function menunav_behaviour_card( $s ) {
		$tip_mode   = __( 'Filter: only the chosen menu is shown (“All” shows them all again). Scroll to the menu: every menu stays, the page goes to the chosen one and its button lights up while scrolling. [cmm_menus menus="…"] always scrolls.', 'restaurant-menu-manager' );
		$tip_sticky = __( 'The menu choice stays at the top of the screen while the dishes are scrolled; as pictures, a small copy of them. In the whole menu ([cmm_menu]) the menu tabs share one block with the search and the filters: it stays at the top when this or Choosing a category → Behaviour is on. Off: it scrolls with the page.', 'restaurant-menu-manager' );
		$tip_offset = __( 'The height of the theme’s header when it stays at the top of the screen, so it does not cover the menu choice. Empty: as Choosing a category → Space at the top. Set, it is also the space of the block shared with the category buttons.', 'restaurant-menu-manager' );
		$tip_gap    = __( 'Where the page stops after a click that scrolls: this far under what stays at the top. The name of the menu or category is shown when it stands over the dishes. The buttons themselves do not move. Empty: 8 px.', 'restaurant-menu-manager' );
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
				<?php self::device_field( 'menunav_gap', __( 'Space after scrolling', 'restaurant-menu-manager' ), cmm_dev_values( $s['menunav_gap'] ), array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'chain' => '8', 'tip' => $tip_gap ) ); ?>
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
		$tabs = array(
			'block' => __( 'Block', 'restaurant-menu-manager' ),
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip  = __( 'How each menu looks above its dishes, each in its tab, on each screen: the block round its photo, name and description (the space around it – empty: 18px under it –, a frame, the space inside, the corners, a background and a shadow; empty: as now), then the photo, the name and the description. Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		?>
		<?php self::menu_preset_card( $s ); ?>
		<?php // As the categories': the content in one card, its parts in tabs (top to bottom as on the page). ?>
		<div class="cmm-card cmm-menucontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Style of the menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<?php self::subtabs( $tabs, __( 'Style of the menu', 'restaurant-menu-manager' ), 'menuhead', 'cmm-mtab-%s', 'cmm-msub-%s' ); ?>
		<?php // As the pictures' Caption block: first, the block round the photo, the name and the description (Style of the menu). ?>
		<div id="cmm-msub-block" role="tabpanel" aria-labelledby="cmm-mtab-block">
			<?php self::menuhead_box_card( $s ); ?>
		</div>

		<?php self::menuhead_tab_img( $s ); ?>

		<?php self::menuhead_tab_title( $s ); ?>

		<?php self::menuhead_tab_desc( $s ); ?>
		</div>
		<?php
	}

	/**
	 * Menu → Presets: how a menu looks, each a small picture (its photo, name, description and dishes). Categories →
	 * Presets: the same for a category (cat_preset, cat_side).
	 *
	 * @param array  $s Settings.
	 * @param string $p menu | cat | fx (a complex menu: fx_preset, fx_side).
	 */
	protected static function menu_preset_card( $s, $p = 'menu' ) {
		$now = isset( cmm_menu_presets()[ $s[ $p . '_preset' ] ] ) ? $s[ $p . '_preset' ] : 'classic';
		$tip = 'fx' === $p ? __( 'The look a complex menu starts from: its photo, its name, its description, its dishes and its price. Classic: the sheet, its photo up over its top edge. Photo at the side: the photo in a column of its own, at the left or the right, the rest in the other. Name above the photo: the name and the description over the two columns. On a phone one under the other. The settings below change it.', 'restaurant-menu-manager' ) : ( 'menu' === $p ? __( 'The look a menu starts from: its photo, its name, its description and its dishes. Photo at the side: the photo in a column of its own, at the left or the right, the name, the description and the dishes in the other. Name above the photo: the name and the description over the two columns. On a phone one under the other. The photo shows while it is on (Style of the menu → Photo). The settings below change it.', 'restaurant-menu-manager' ) : __( 'The look a category starts from: its photo, its name, its description and its dishes. Photo at the side: the photo in a column of its own, at the left or the right, the name, the description and the dishes in the other. Name above the photo: the name and the description over the two columns. On a phone one under the other. The photo shows while it is on (Style of a category → Photo). The settings below change it.', 'restaurant-menu-manager' ) );
		$side = 'right' === $s[ $p . '_side' ] ? 'right' : 'left';
		?>
		<div class="cmm-card cmm-<?php echo esc_attr( $p ); ?>preset">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_menu_presets() as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" name="s[<?php echo esc_attr( $p ); ?>_preset]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $now ); ?>>
							<span class="cmm-menudemo cmm-menudemo--<?php echo esc_attr( $k . ( 'classic' !== $k && 'right' === $side ? ' cmm-menudemo--right' : '' ) ); ?>" aria-hidden="true"><b></b><em></em><s></s><i><u></u><u></u><u></u><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Style of the menu → Photo: on each screen, its size, proportions, place and box.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_tab_img( $s ) {
		?>
		<div id="cmm-msub-img" role="tabpanel" aria-labelledby="cmm-mtab-img" hidden>
			<?php
			// The photo of the menu over its name: its switch in the title (each screen, off by default), then its size,
			// place, proportions (16 : 9 unless set), corners and the space under it.
			$tip   = __( 'The picture of each menu (Menus → the menu → Picture) over its name, on each screen (the icons at the right choose the screen). A menu without a picture: none. Aspect-ratio: empty, 16 : 9; the picture is cut to it.', 'restaurant-menu-manager' );
			$mi_on = cmm_dev_bools( cmm_dev_chain( $s['menuimg_show'], '0' ) );
			$pairs = cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] );
			$prev  = '' !== cmm_menu_side( $s ) ? array( 4, 5 ) : array( 16, 9 ); // Empty: the preset's (at the side: upright).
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
						<?php self::device_field( 'menuimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s['menuimg_align'] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) ); ?>
						<div class="cmm-field cmm-resp">
							<div class="cmm-resp__head"><label for="cmm-menuimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php self::ratio_inputs( 'menuimg_ratio', 'cmm-menuimg-ratio-w', $pairs, $prev, true ); ?>
							</div>
						</div>
						<?php // As a category's photo: up over the top edge of the block of the menu (Style of the menu). ?>
						<?php self::device_field( 'menuimg_lift', __( 'Over the top edge', 'restaurant-menu-manager' ), cmm_dev_values( $s['menuimg_lift'] ), array( 'min' => 0, 'max' => 999, 'unit' => 'px', 'chain' => '0', 'tip' => __( 'The photo goes this far up, over the top edge of the block of the menu (Style of the menu: e.g. a white sheet) – a round plate cut into the sheet. Usually: the block’s padding at the top plus half of the photo. Give the block a margin at the top as big, so the photo does not cover what is above.', 'restaurant-menu-manager' ) ) ); ?>
						<?php
						// Photo at the side (Presets): where the photo stands in the block, at the left or the right of the dishes
						// (admin-cart.js: .cmm-tile-only shows it with the preset, the tile turned).
						$side   = 'right' === $s['menu_side'] ? 'right' : 'left';
						$tip_sd = __( 'Photo at the side, Name above the photo: the photo in its column at the left or the right of the dishes. On a phone the photo stands over them.', 'restaurant-menu-manager' );
						?>
						<p class="cmm-field cmm-tile-only cmm-menuside" data-tile="s[menu_preset]" data-layouts="<?php echo esc_attr( wp_json_encode( array( 'side', 'top' ) ) ); ?>"<?php echo '' !== cmm_menu_side( $s ) ? '' : ' hidden'; ?>><label for="cmm-menu-side" class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_sd ); ?>" data-tip="<?php echo esc_attr( $tip_sd ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
							<select id="cmm-menu-side" name="s[menu_side]">
								<option value="left" <?php selected( 'left', $side ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
								<option value="right" <?php selected( 'right', $side ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
							</select>
						</p>
					</div>
					<?php
					// Its margin, border, padding & radius: no switch, no title – what is set is used, empty: as now. The box on
					// each screen, then the border's style and colour, its shadow inside.
					$bd_on = cmm_box_has( $s['menuimg_border'] ); // admin-cart.js: borderLook().
					?>
					<div class="cmm-ci-box">
						<div class="cmm-boxset__more">
							<?php self::frame_field( $s, 'menuimg' ); ?>
							<div class="cmm-boxset__border">
								<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-menuimg-bs">Border-style</label>
									<select id="cmm-menuimg-bs" name="s[menuimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
										<?php self::border_style_options( $s['menuimg_bs'] ); ?>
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
		<?php
	}

	/**
	 * Style of the menu → Name: on each screen, its type, place, colour and ornament.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_tab_title( $s ) {
		?>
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
						static function () use ( $s ) {
							self::device_field( 'menutitle_align', 'Text-align', cmm_dev_values( $s['menutitle_align'] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) );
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
		<?php
	}

	/**
	 * Style of the menu → Description: on each screen, its type, width, place and colour.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_tab_desc( $s ) {
		?>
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
						static function () use ( $s ) {
							// The text and its block together (centre: both in the middle).
							self::device_field( 'menudesc_text', 'Text-align', cmm_dev_values( $s['menudesc_text'] ), array( 'choices' => self::align_choices(), 'labels' => true, 'chain' => '' ) );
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
		<?php
	}

	/**
	 * Appearance → Menu → Style of the block: the frame, background, border and shadow of the head of
	 * a menu.
	 *
	 * @param array $s Settings.
	 */
	protected static function menuhead_box_card( $s ) {
		?>
		<?php
		// Style of the menu → Block: the block of its head (photo, name, description), no switch – what is set is used,
		// empty: as now. The box, then Background-color → Border-style → Border-color (greyed while there is no border:
		// admin-cart.js borderLook()), then its shadow.
		self::block_card( $s, 'menubox' );
	}

	/**
	 * The card of a block: its box on each screen, background, border, shadow (no switch).
	 *
	 * @param array  $s     Settings.
	 * @param string $p     Prefix of the keys: menubox (the head of a menu) | tabsbox (round all the menu tabs) |
	 *                      chipsbox (round all the category tabs).
	 * @param string $bg    The background while it is empty.
	 * @param string $fixed Prefix of its state “fixed” (at the top while scrolling), '' = no states. The category
	 *                      tabs' (chipsfix): only its colours, border style and shadow (they stay at the top themselves).
	 */
	protected static function block_card( $s, $p, $bg = 'rgba(0,0,0,0)', $fixed = '' ) {
		$frame = ! in_array( $fixed, array( 'chipsfix', 'filtfix' ), true ); // The category tabs, the filter buttons: no box of their own at the top.
		?>
		<div class="cmm-card cmm-<?php echo esc_attr( $p ); ?>">
			<?php if ( $fixed ) : ?>
				<?php $tip = $frame ? __( 'normal: in its place on the page. fixed: while it stays at the top as the page scrolls (Behaviour); what is empty there is as in normal, only the space over and under it is 0.', 'restaurant-menu-manager' ) : __( 'normal: in its place on the page. fixed: while it stays at the top as the page scrolls (Behaviour): its background, border and shadow, its size as in normal; what is empty there is as in normal.', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row cmm-blockstates"><?php esc_html_e( 'Block', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'fixed' ), $p ); ?></span></h3>
			<?php endif; ?>
			<div class="cmm-boxset__more">
				<?php if ( $fixed ) : ?>
				<div class="cmm-stateonly" data-state="normal" data-group="<?php echo esc_attr( $p ); ?>">
					<?php self::block_fields( $s, $p, $bg, cmm_line_color( $s ) ); ?>
				</div>
				<div class="cmm-stateonly" data-state="fixed" data-group="<?php echo esc_attr( $p ); ?>" data-normal="<?php echo esc_attr( $p ); ?>" hidden>
					<?php self::block_fields( $s, $fixed, $s[ $p . '_bg' ] ? (string) $s[ $p . '_bg' ] : $bg, $s[ $p . '_border_color' ] ? (string) $s[ $p . '_border_color' ] : cmm_line_color( $s ), $p, $frame ); ?>
				</div>
				<?php else : ?>
					<?php self::block_fields( $s, $p, $bg, cmm_line_color( $s ) ); ?>
				<?php endif; ?>
				<div class="cmm-mi-shadow">
					<?php self::shadow_fields( $s, $p, $fixed ? array( 'fixed' ) : array(), $p, array( 'tip' => __( 'The shadow of the block; off by default.', 'restaurant-menu-manager' ), 'switch' => false ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The fields of a block: its box on each screen, then Background-color → Border-style → Border-color
	 * (greyed while there is no border: admin-cart.js borderLook()).
	 *
	 * @param array  $s     Settings.
	 * @param string $p     Prefix of the keys.
	 * @param string $bg    The background while it is empty.
	 * @param string $bc    The border colour while it is empty.
	 * @param string $state In a state of the block: the prefix of the block (its normal state); an empty
	 *                      border-style is “As normal” there. '' = the block itself.
	 * @param bool   $frame With its box (margin, border, padding, corners).
	 */
	protected static function block_fields( $s, $p, $bg, $bc, $state = '', $frame = true ) {
		$bd_on = ( isset( $s[ $p . '_border' ] ) && cmm_box_has( $s[ $p . '_border' ] ) ) || ( $state && cmm_box_has( $s[ $state . '_border' ] ) );
		?>
				<?php if ( $frame ) : ?>
				<?php self::frame_field( $s, $p ); ?>
				<?php endif; ?>
				<div class="cmm-boxset__border">
					<div class="cmm-field">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . '_bg]', (string) $s[ $p . '_bg' ], $bg, 'background-color', true ); ?>
					</div>
					<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>-bs">Border-style</label>
						<select id="cmm-<?php echo esc_attr( $p ); ?>-bs" name="s[<?php echo esc_attr( $p ); ?>_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
							<?php if ( $state ) : ?>
							<option value="" <?php selected( '', (string) $s[ $p . '_bs' ] ); ?>><?php esc_html_e( 'As normal', 'restaurant-menu-manager' ); ?></option>
							<?php endif; ?>
							<?php self::border_style_options( $s[ $p . '_bs' ], $state ? '' : 'solid' ); ?>
						</select>
					</p>
					<div class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>">
						<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
						<?php self::color_pick( 's[' . $p . '_border_color]', (string) $s[ $p . '_border_color' ], $bc, 'border-color', true ); ?>
					</div>
				</div>
		<?php
	}
}
