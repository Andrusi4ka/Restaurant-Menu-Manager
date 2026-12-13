<?php
/**
 * Settings → Appearance: the tab buttons, Choosing a category and the look
 * of a category.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Categories {

	/**
	 * Settings → Appearance → Choosing a menu, the menus as tabs: the look,
	 * the row, the text, the box, the colours, the shadow. Empty: the look's.
	 *
	 * @param array $s Settings.
	 */
	protected static function tabs_cards( $s, $p = 'tabs' ) {
		// chips / filt: the category / filter buttons' own look, the same kinds of settings (cmm_chips_view()).
		$v      = 'tabs' === $p ? $s : cmm_chips_view( $s, $p );
		$hide   = 'tabs' === $p && 'images' === $s['menus_nav'] ? ' hidden' : '';
		$card   = 'tabs' === $p ? 'cmm-menus-tabs' : 'cmm-chips-card';
		$look   = cmm_tab_style( $v );
		// What each look sets, for the greyed numbers and colours when one is chosen (admin-cart.js).
		$looks  = array();
		$keep   = $v;
		foreach ( cmm_tab_styles( $p ) as $k => $def ) {
			$keep['tabs_style'] = $k;
			$looks[ $k ]        = array(
				'gap'     => $def['gap'],
				'margin'  => $def['margin'],
				'border'  => $def['border'],
				'padding' => $def['padding'],
				'radius'  => $def['radius'],
				'colors'  => cmm_tab_colors( array_merge( $keep, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false ),
			);
		}
		$colors = cmm_tab_colors( array_merge( $v, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false );
		$gap    = (array) $s[ $p . '_gap' ];
		$tip    = __( 'The look sets the numbers and colours that stay empty (greyed).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>" data-looks="<?php echo esc_attr( wp_json_encode( $looks ) ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Presets', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php echo esc_html( __( 'Presets', 'restaurant-menu-manager' ) ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_tab_styles( $p ) as $k => $def ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-tabs-style" data-p="<?php echo esc_attr( $p ); ?>" name="s[<?php echo esc_attr( $p ); ?>_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $look['key'] ); ?>>
							<span class="cmm-tabdemo cmm-tabdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $def['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Where the tabs stand in their row and the space between them. Too many tabs for one row: they scroll sideways (nowrap) or go on to more rows (wrap). Empty gap: as the look (the greyed number).', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Arrangement', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_align', 'Justify-content', $s[ $p . '_align' ], array( 'choices' => array( 'start' => 'start', 'center' => 'center', 'end' => 'end', 'stretch' => 'stretch' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_wrap', 'Flex-wrap', $s[ $p . '_wrap' ], array( 'choices' => array( 'scroll' => 'nowrap', 'wrap' => 'wrap' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_gap', 'Gap', $gap, array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => (string) $look['gap'] ) ); ?>
			</div>
		</div>

		<?php ob_start(); // The Typography card: the menu tabs' in their content card, the buttons' on its own. ?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Empty: as now (font-size 0.92 of the text, font-weight 600).', 'restaurant-menu-manager' ) . ' ' . __( 'Font-family: the main font or the headings font (Basics → Fonts). Color: as the look when empty, in each state.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Text', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<?php // As the other texts (Menu → Name, Dish cards → Text): one grid, 4 in a row, Font-family first, Color last (each state). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>-font">Font-family</label></div>
						<select id="cmm-<?php echo esc_attr( $p ); ?>-font" name="s[<?php echo esc_attr( $p ); ?>_font]">
							<option value="" <?php selected( '', (string) $s[ $p . '_font' ] ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="main" <?php selected( 'main', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
							<option value="heading" <?php selected( 'heading', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<?php self::device_field( $p . '_font_size', 'Font-size', $s[ $p . '_font_size' ], array( 'min' => 10, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_font_weight', 'Font-weight', $s[ $p . '_font_weight' ], array( 'choices' => array( '' => 'Default', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_transform', 'Text-transform', $s[ $p . '_transform' ], array( 'choices' => array( 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
					<?php self::device_field( $p . '_letter', 'Letter-spacing', $s[ $p . '_letter' ], array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
					<?php self::device_field( $p . '_line', 'Line-height', $s[ $p . '_line' ], array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) ); ?>
					<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // The colour of the name in each state (empty: the look's). ?>
						<div class="cmm-field cmm-stateonly cmm-tabcolor" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="color"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-resp__head"><span>Color</span></div>
							<?php self::color_pick( 's[' . $p . '_color' . $sfx . ']', (string) $s[ $p . '_color' . $sfx ], $colors[ $st ]['color'], 'Color', true ); ?>
						</div>
					<?php endforeach; ?>
				</div>
		</div>
		<?php $typo_card = ob_get_clean(); ?>

			<?php
			// As the other parts (Dish cards, Categories, Menu, Search): the content in one card, its parts in tabs, the small
			// picture of each menu (category), then the text of its name. The filter buttons: their text only (no picture).
			$menus  = 'tabs' === $p;
			$filt   = 'filt' === $p;
			$ctitle = $menus ? __( 'Content of the menu tabs', 'restaurant-menu-manager' ) : ( $filt ? __( 'Content of the filter buttons', 'restaurant-menu-manager' ) : __( 'Content of the category tabs', 'restaurant-menu-manager' ) );
			$tid    = $menus ? 't' : ( $filt ? 'fl' : 'ch' ); // Own ids: the cards are on the same page.
			$pk     = $menus ? 'menunav_' : 'cat_chip_'; // The picture's size and shape.
			$tip    = $menus ? __( 'What the menu tabs show and how: the small picture of each menu and the text of its name, each in its tab.', 'restaurant-menu-manager' ) : __( 'What the category tabs show and how: the small picture of each category and the text of its name, each in its tab.', 'restaurant-menu-manager' );
			$tabs_c = array(
				'img'  => __( 'Photo', 'restaurant-menu-manager' ),
				'typo' => __( 'Text', 'restaurant-menu-manager' ),
			);
			if ( $filt ) {
				$tip = __( 'What the filter buttons show and how: the text of each diet or allergen (its icon: Icons, above).', 'restaurant-menu-manager' );
				unset( $tabs_c['img'] );
			}
			?>
			<div class="cmm-card <?php echo esc_attr( $card ); ?> cmm-tabscontent"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<div class="cmm-subtabs" role="tablist" aria-label="<?php echo esc_attr( $ctitle ); ?>" data-remember="<?php echo esc_attr( $menus ? 'menutabs' : ( $filt ? 'filttabs' : 'cattabs' ) ); ?>">
					<?php $first = true; foreach ( $tabs_c as $key => $label ) : ?>
						<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-<?php echo esc_attr( $tid ); ?>tab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-<?php echo esc_attr( $tid ); ?>sub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
				</div>
				<?php if ( ! $filt ) : ?>
				<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-img" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-img">
					<?php
					// As Menu → Photo: the switch on each screen by the title (the screen icons at the right); its settings
					// while it is on the screen chosen (admin-cart.js: syncTp()).
					$tp_on = $menus ? ( 'chips' === $s['menus_nav'] ? array( 'd' => true, 't' => true, 'm' => true ) : cmm_dev_bools( $s['menunav_pics'] ) ) : cmm_dev_bools( $s['catnav_pics'] );
					?>
					<div class="cmm-card <?php echo esc_attr( $card ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
						<?php $tip = $menus ? __( 'The small picture of each menu (Menus → a menu → Picture); a menu without one shows only its name. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) : __( 'The small picture of each category (Dishes and categories → a category → Image); a category without one shows only its name. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ); ?>
						<h3 class="cmm-label-row cmm-dmc-head">
							<span>
							<?php foreach ( self::devices() as $dev => $meta ) : ?>
								<label class="cmm-boxswitch cmm-dev-input cmm-tp-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $menus ? 'menunav_pics' : 'catnav_pics' ); ?>][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-tp-show" name="s[<?php echo esc_attr( $menus ? 'menunav_pics' : 'catnav_pics' ); ?>][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $tp_on[ $dev ] ); ?>> <?php esc_html_e( 'Photo', 'restaurant-menu-manager' ); ?></label>
							<?php endforeach; ?>
							<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
							</span>
							<span class="cmm-card__states"><?php self::device_switch(); ?></span>
						</h3>
						<div class="cmm-tp-more"<?php echo $tp_on['d'] ? '' : ' hidden'; ?>>
						<div class="cmm-sizegrid cmm-sizegrid--4">
							<?php self::device_field( $pk . 'img', __( 'Size of the picture (px)', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $pk . 'img' ] ), array( 'min' => 20, 'max' => 64, 'chain' => '32' ) ); ?>
							<?php self::device_field( $pk . 'shape', __( 'Shape of the picture', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $pk . 'shape' ] ), array( 'choices' => array( 'round' => __( 'Round', 'restaurant-menu-manager' ), 'rounded' => __( 'Rounded square', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
						</div>
						</div>
					</div>
				</div>
				<?php endif; ?>
				<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-typo" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-typo"<?php echo $filt ? '' : ' hidden'; ?>>
					<?php echo $typo_card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the card above, escaped there. ?>
				</div>
			</div>

			<?php
			// As the other styles (Dish cards, Categories, Menu, Search): the switch by the title, the frame, its background,
			// border-style and border-color (greyed without a border), the shadow inside. Off: the look's, no shadow (the ones set are kept).
			$tip    = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as the look (the greyed number); on a tablet or phone: as on the larger screen. The same in every state.', 'restaurant-menu-manager' ) . ' ' .
				__( 'padding: the space round the name, it makes the tab bigger. Corners in %: 50% makes a circle or an oval.', 'restaurant-menu-manager' );
			$box_on = cmm_tabs_box_on( $v );
			$bd_off = cmm_box_has( $s[ $p . '_border' ], $look['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook().
			?>
			<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>_box]" value="1" <?php checked( $box_on ); ?>> <?php echo esc_html( 'tabs' === $p ? __( 'Style of the menu choice tabs', 'restaurant-menu-manager' ) : ( 'filt' === $p ? __( 'Style of the filter buttons', 'restaurant-menu-manager' ) : __( 'Style of the category choice tabs', 'restaurant-menu-manager' ) ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
				<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
					<?php self::frame_field( $s, $p ); ?>
					<div class="cmm-boxset__border">
						<?php // The tab's background in each state (empty: the look's, greyed). ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field cmm-tabcolor" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="bg">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
									<?php self::color_pick( 's[' . $p . '_bg' . $sfx . ']', (string) $s[ $p . '_bg' . $sfx ], $colors[ $st ]['bg'], 'Background-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
						<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>-border-style">Border-style</label>
							<select id="cmm-<?php echo esc_attr( $p ); ?>-border-style" name="s[<?php echo esc_attr( $p ); ?>_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . '_border_style' ] ? 'solid' : $s[ $p . '_border_style' ] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : ?>
							<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-field cmm-bdep cmm-tabcolor<?php echo esc_attr( $bd_off ); ?>" data-p="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-key="bcolor">
									<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
									<?php self::color_pick( 's[' . $p . '_bcolor' . $sfx . ']', (string) $s[ $p . '_bcolor' . $sfx ], $colors[ $st ]['bcolor'], 'Border-color', true ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="cmm-mi-shadow">
						<?php $tip = __( 'hover and active: each has its own switch. On: a shadow in that state (empty numbers: as normal); off: no shadow.', 'restaurant-menu-manager' ); ?>
						<?php self::shadow_fields( $s, $p, array( 'hover', 'active' ), '', array( 'tip' => $tip, 'switch' => array() ) ); ?>
					</div>
				</div>
			</div>
		<?php
	}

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
		$tabs     = array(
			'img'   => __( 'Photo', 'restaurant-menu-manager' ),
			'title' => __( 'Name', 'restaurant-menu-manager' ),
			'desc'  => __( 'Description', 'restaurant-menu-manager' ),
		);
		$tip      = __( 'What each category shows above its dishes and how: its photo, its name and its description, each in its tab, on each screen.', 'restaurant-menu-manager' );
		?>
		<?php // As the dish cards' and the dish window's: the content in one card, its parts in tabs (top to bottom as on the page); then the Style of a category. ?>
		<div class="cmm-card cmm-catcontent">
		<h3 class="cmm-label-row"><?php esc_html_e( 'Content of a category', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of a category', 'restaurant-menu-manager' ); ?>" data-remember="cats">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-ctab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-csub-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>

		<?php self::catlook_cards( $s, '', array( 'img', 'title', 'desc' ) ); ?>
		</div>
		<?php self::catlook_cards( $s, '', array( 'box' ) ); ?>
		<?php
	}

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
		$fx     = 'fx' === $p;
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		?>
		<?php if ( in_array( 'img', $parts, true ) ) : ?>
		<?php if ( ! $fx ) : ?><div id="cmm-csub-img" role="tabpanel" aria-labelledby="cmm-ctab-img"><?php endif; ?>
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
		$prev  = $fx ? $fxl['catimg_ratio']['d'] : array( 16, 9 );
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
					<?php self::device_field( $p . 'catimg_align', __( 'Alignment', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) ); ?>
					<div class="cmm-field cmm-resp">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label><?php self::device_switch(); ?></div>
						<div class="cmm-resp__row">
							<?php self::ratio_inputs( $p . 'catimg_ratio', 'cmm-' . $p . 'catimg-ratio-w', $pairs, $prev, true ); ?>
						</div>
					</div>
					<?php // Its place: up over the top edge of the block (the space under it: Margin below). ?>
					<?php self::device_field( $p . 'catimg_lift', __( 'Over the top edge', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . 'catimg_lift' ] ), array( 'min' => 0, 'max' => 999, 'unit' => 'px', 'chain' => '0', 'tip' => __( 'The picture goes this far up, over the top edge of the block of the category (Block: e.g. a white sheet) – a round plate cut into the sheet. Usually: the block’s padding at the top plus half of the picture. Give the block a margin at the top as big, so the picture does not cover the category above.', 'restaurant-menu-manager' ) ) + ( $fx ? array( 'looks' => $fxl['catimg_lift'] ) : array() ) ); ?>
				</div>
				<?php
				// Its margin, border, padding & radius: the switch by the title (as the menu pictures'); off, as now (the
				// ones set are kept). The box on each screen, then the border's style and colour.
				$box_on = cmm_catimg_box_on( $s, $p );
				$bd_on  = cmm_box_has( $s[ $p . 'catimg_border' ] ); // admin-cart.js: borderLook().
				$tip    = __( 'The box of the photo on each screen (the icons choose the screen): Margin round it (Bottom: the space to the name), Border, Padding – the space between the border and the picture, a frame inside – and the corners. Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. Off: as now.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-ci-box">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catimg_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the photo', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
						<?php self::frame_field( $s, $p . 'catimg' ); ?>
						<div class="cmm-boxset__border">
							<p class="cmm-field cmm-bdep<?php echo $bd_on ? '' : ' is-off'; ?>"><label for="cmm-<?php echo esc_attr( $p ); ?>catimg-bs">Border-style</label>
								<select id="cmm-<?php echo esc_attr( $p ); ?>catimg-bs" name="s[<?php echo esc_attr( $p ); ?>catimg_bs]"<?php echo $bd_on ? '' : ' tabindex="-1"'; ?>>
									<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
										<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . 'catimg_bs' ] ? 'solid' : $s[ $p . 'catimg_bs' ] ); ?>><?php echo esc_html( $bs ); ?></option>
									<?php endforeach; ?>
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
		<?php endif; ?>

		<?php if ( in_array( 'title', $parts, true ) ) : ?>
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
						static function () use ( $s, $p, $aligns, $spaces ) {
							self::device_field( $p . 'cattitle_align', 'Text-align', cmm_dev_values( $s[ $p . 'cattitle_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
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
		<?php endif; ?>

		<?php if ( in_array( 'desc', $parts, true ) ) : ?>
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
						static function () use ( $s, $p, $aligns ) {
							self::width_fields( $s, $p . 'catdesc' );
							self::device_field( $p . 'catdesc_align', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_align' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '', 'tip' => __( 'Where the block of the description stands when it is narrower than the column (Width).', 'restaurant-menu-manager' ) ) );
							self::device_field( $p . 'catdesc_text', 'Text-align', cmm_dev_values( $s[ $p . 'catdesc_text' ] ), array( 'choices' => $aligns, 'labels' => true, 'chain' => '' ) );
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
		<?php endif; ?>

		<?php if ( in_array( 'box', $parts, true ) ) : ?>
		<?php
		$tip_box = $fx ? __( 'The block of the complex menu – its picture, name, description, dishes and price together: the space around it, a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) : __( 'The block of each category – its picture, name, description and dishes together: the space around it (Margin: the space between the categories, empty: 36px under each), a frame, the space inside, the corners, a background and a shadow. On each screen; empty on a tablet or phone: as on the larger screen. Sub-categories are inside it.', 'restaurant-menu-manager' );
		?>
		<?php
		// Its switch by the title (as the other styles); off: the preset's block for a complex menu, the design's for a
		// category (the values set are kept for later).
		$st_on = $fx ? cmm_fxstyle_on( $s ) : cmm_catstyle_on( $s );
		?>
			<div class="cmm-card cmm-catbox">
					<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[<?php echo esc_attr( $p ); ?>catbox_box]" value="1" <?php checked( $st_on ); ?>> <?php echo esc_html( $fx ? __( 'Style of the complex menu', 'restaurant-menu-manager' ) : __( 'Style of a category', 'restaurant-menu-manager' ) ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_box ); ?>" data-tip="<?php echo esc_attr( $tip_box ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
					<div class="cmm-boxset__more"<?php echo $st_on ? '' : ' hidden'; ?>>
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
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s[ $p . 'catbox_bs' ] ? 'solid' : $s[ $p . 'catbox_bs' ] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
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
		<?php endif; ?>
		<?php
	}
}
