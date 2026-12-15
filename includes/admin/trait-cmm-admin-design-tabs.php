<?php
/**
 * Settings → Appearance: the look of tab buttons, the same fields for the menus
 * as tabs (Choosing a menu), the category buttons (Choosing a category) and the
 * filter buttons (Filters).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Tabs {

	/**
	 * Settings → Appearance → Choosing a menu, the menus as tabs: the look,
	 * the row, the text, the box, the colours, the shadow. Empty: the look's.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix of the keys.
	 */
	protected static function tabs_cards( $s, $p = 'tabs' ) {
		// chips / filt: the category / filter buttons' own look, the same kinds of settings (cmm_chips_view()).
		$v      = 'tabs' === $p ? $s : cmm_chips_view( $s, $p );
		$hide   = 'tabs' === $p && 'images' === $s['menus_nav'] ? ' hidden' : '';
		$card   = 'tabs' === $p ? 'cmm-menus-tabs' : 'cmm-chips-card';
		$look   = cmm_tab_style( $v );
		$colors = cmm_tab_colors( array_merge( $v, array_fill_keys( array( 'tabs_bg', 'tabs_color', 'tabs_bcolor', 'tabs_bg_hover', 'tabs_color_hover', 'tabs_bcolor_hover', 'tabs_bg_active', 'tabs_color_active', 'tabs_bcolor_active' ), '' ) ), false );
		self::tabs_presets_card( $card, $p, $v, $hide, $look );
		self::tabs_place_card( $card, $p, $hide, $s, $look );
		self::tabs_content_card( $p, $card, $hide, $s, $colors, $v, $look );
	}

	/**
	 * Tab buttons → Presets: the looks.
	 *
	 * @param string $card The id of the card.
	 * @param string $p    Prefix of the keys.
	 * @param array  $v    The settings of these buttons (the tabs', or their own: cmm_chips_view()).
	 * @param string $hide ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $look cmm_tab_style(): the look chosen.
	 */
	protected static function tabs_presets_card( $card, $p, $v, $hide, $look ) {
		// What each look sets, for the greyed numbers and colours when one is chosen (admin-cart.js).
		$looks = array();
		$keep  = $v;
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
		$tip   = __( 'The look sets the numbers and colours that stay empty (greyed).', 'restaurant-menu-manager' );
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
		<?php
	}

	/**
	 * Tab buttons → Arrangement: where they stand in their row, wrapping, the gap.
	 *
	 * @param string $card The id of the card.
	 * @param string $p    Prefix of the keys.
	 * @param string $hide ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $s    Settings.
	 * @param array  $look cmm_tab_style(): the look chosen.
	 */
	protected static function tabs_place_card( $card, $p, $hide, $s, $look ) {
		$gap = (array) $s[ $p . '_gap' ];
		?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'Where the tabs stand in their row and the space between them. Too many tabs for one row: they scroll sideways (nowrap) or go on to more rows (wrap). Empty gap: as the look (the greyed number).', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php echo esc_html( __( 'Arrangement', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_align', 'Justify-content', $s[ $p . '_align' ], array( 'choices' => array( 'start' => 'start', 'center' => 'center', 'end' => 'end', 'stretch' => 'stretch' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_wrap', 'Flex-wrap', $s[ $p . '_wrap' ], array( 'choices' => array( 'scroll' => 'nowrap', 'wrap' => 'wrap' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_gap', 'Gap', $gap, array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => (string) $look['gap'] ) ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab buttons → their content in tabs: the small picture (not the filter buttons), the text.
	 *
	 * @param string $p      Prefix of the keys.
	 * @param string $card   The id of the card.
	 * @param string $hide   ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $s      Settings.
	 * @param array  $colors cmm_tab_colors(): the colours of each state.
	 * @param array  $v      The settings of these buttons (the tabs', or their own: cmm_chips_view()).
	 * @param array  $look   cmm_tab_style(): the look chosen.
	 */
	protected static function tabs_content_card( $p, $card, $hide, $s, $colors, $v = array(), $look = array() ) {
		?>
		<?php
		// As the other parts (Dish cards, Categories, Menu, Search): the content in one card, its parts in tabs, the small
		// picture of each menu (category), then the text of its name. The filter buttons: their text only (no picture).
		$menus  = 'tabs' === $p;
		$filt   = 'filt' === $p;
		$ctitle = $menus ? __( 'Style of the menu choice tabs', 'restaurant-menu-manager' ) : ( $filt ? __( 'Style of the filter buttons', 'restaurant-menu-manager' ) : __( 'Style of the category choice tabs', 'restaurant-menu-manager' ) );
		$tid    = $menus ? 't' : ( $filt ? 'fl' : 'ch' ); // Own ids: the cards are on the same page.
		$tip    = $menus ? __( 'What the menu tabs show and how: the small picture of each menu and the text of its name, each in its tab.', 'restaurant-menu-manager' ) : __( 'What the category tabs show and how: the small picture of each category and the text of its name, each in its tab.', 'restaurant-menu-manager' );
		$tabs_c = array(
			'img'  => __( 'Photo', 'restaurant-menu-manager' ),
			'typo' => __( 'Text', 'restaurant-menu-manager' ),
		);
		// As Menu → Style of the menu: first the Block – round all the tabs; then One tab (the frame, colours in each state, shadow).
		$tabs_c = array( 'block' => __( 'Block', 'restaurant-menu-manager' ), 'one' => $filt ? __( 'One button', 'restaurant-menu-manager' ) : __( 'One tab', 'restaurant-menu-manager' ) ) + $tabs_c;
		if ( ! $filt ) {
			$tabs_c['img'] = __( 'Image', 'restaurant-menu-manager' ); // The menu (category) picture or an icon.
			$tip    = $menus ? __( 'How the menu tabs look, each in its tab: the block round all the tabs (its space, background, border and shadow; with a background it is also the bar that stays at the top), one tab (its frame, background, border and shadow in each state; empty: as the preset), the small picture of each menu and the text of its name.', 'restaurant-menu-manager' ) : __( 'How the category tabs look, each in its tab: the block round all the tabs (its space, background, border and shadow; while it stays at the top its own colours and shadow), one tab (its frame, background, border and shadow in each state; empty: as the preset), the small picture of each category or an icon and the text of its name.', 'restaurant-menu-manager' );
		}
		if ( $filt ) {
			$tip = __( 'How the filter buttons look, each in its tab: the block round all the buttons (its space, background, border and shadow; while it stays at the top its own colours and shadow), one button (its frame, background, border and shadow in each state; empty: as the preset) and the text of each diet or allergen (its icon: Icons, above).', 'restaurant-menu-manager' );
			unset( $tabs_c['img'] );
		}
		?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?> cmm-tabscontent"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<h3 class="cmm-label-row"><?php echo esc_html( $ctitle ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php self::subtabs( $tabs_c, $ctitle, $menus ? 'menutabs' : ( $filt ? 'filttabs' : 'cattabs' ), 'cmm-' . $tid . 'tab-%s', 'cmm-' . $tid . 'sub-%s' ); ?>
			<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-block" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-block">
				<?php self::block_card( $s, $menus ? 'tabsbox' : ( $filt ? 'filtbox' : 'chipsbox' ), 'segmented' === $look['key'] ? (string) $s['card_color'] : 'rgba(0,0,0,0)', $menus ? 'tabsfix' : ( $filt ? 'filtfix' : 'chipsfix' ) ); ?>
			</div>
			<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-one" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-one" hidden>
				<?php self::tabs_style_card( $v, $s, $p, $look, $card, $hide, $colors ); ?>
			</div>
			<?php if ( ! $filt ) : ?>
			<?php self::tabs_tab_image( $tid, $s, $card, $hide, $colors, $menus ? 'tabs' : 'chips' ); ?>
			<?php endif; ?>
			<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-typo" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-typo" hidden>
				<?php self::tabs_text_card( $card, $p, $hide, $s, $colors ); // The menu tabs' Text card in their content card, the buttons' on its own. ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab buttons → Text: the font, size, weight, case, spacing and colour in each state.
	 *
	 * @param string $card   The id of the card.
	 * @param string $p      Prefix of the keys.
	 * @param string $hide   ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $s      Settings.
	 * @param array  $colors cmm_tab_colors(): the colours of each state.
	 */
	protected static function tabs_text_card( $card, $p, $hide, $s, $colors ) {
		?>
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
					<?php self::device_field( $p . '_font_weight', 'Font-weight', $s[ $p . '_font_weight' ], array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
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
		<?php
	}

	/**
	 * Style of the menu choice tabs → Image: on each screen (the switch by the title), the picture of each menu or one
	 * icon for every tab (a Font Awesome Free icon of the set, chosen in a window: admin-cart.js); at the left or the
	 * right of the name, its size, corners and padding on each screen, its background (the icon: its colour too) in
	 * each state.
	 *
	 * @param string $tid    The prefix of the ids of the tabs.
	 * @param array  $s      Settings.
	 * @param string $card   The id of the card.
	 * @param string $hide   ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $colors cmm_tab_colors(): the colours of each state.
	 * @param string $p      tabs (the menu tabs) | chips (the category tabs: catnav_…, cat_chip_img, chipicon…).
	 */
	protected static function tabs_tab_image( $tid, $s, $card, $hide, $colors, $p = 'tabs' ) {
		$menus = 'tabs' === $p;
		$k     = $menus
			? array( 'pics' => 'menunav_pics', 'kind' => 'tabimg_kind', 'icon' => 'tabicon', 'pic' => 'menunav_', 'size' => 'menunav_img' )
			: array( 'pics' => 'catnav_pics', 'kind' => 'chipimg_kind', 'icon' => 'chipicon', 'pic' => 'catnav_', 'size' => 'cat_chip_img' );
		$on    = ( $menus ? 'chips' === $s['menus_nav'] : 'chips' === $s['cat_view'] ) ? array( 'd' => true, 't' => true, 'm' => true ) : cmm_dev_bools( $s[ $k['pics'] ] );
		$kind  = 'icon' === $s[ $k['kind'] ] ? 'icon' : 'photo';
		$svg   = '' !== (string) $s[ $k['icon'] ] ? cmm_tabicon_path( $s[ $k['icon'] . '_svg' ] ) : null;
		$size  = (int) cmm_dev_values( $s[ $k['size'] ] )['d'];
		// Empty corners: the shape's – round: half the size (the category tabs' rounded square: a fifth of it).
		$half  = (string) max( 10, (int) round( $size * ( ! $menus && 'rounded' === cmm_dev_values( $s['cat_chip_shape'] )['d'] ? .22 : .5 ) ) );
		$tip   = $menus ? __( 'On each screen (the switch by the title): the picture of each menu (Menus → a menu → Picture; none: only its name) or one icon on every tab, from the Font Awesome Free icons (CC BY 4.0). At the left or the right of the name; its size, corners and padding on each screen (empty on a tablet or phone: as on the larger screen); its background in each state (empty: as now), the icon its colour too (empty: the colour of the name).', 'restaurant-menu-manager' ) : __( 'On each screen (the switch by the title): the picture of each category (Dishes and categories → a category → Image; none: its first letter) or one icon on every tab, from the Font Awesome Free icons (CC BY 4.0). At the left or the right of the name; its size, corners and padding on each screen (empty on a tablet or phone: as on the larger screen); its background in each state (empty: as now), the icon its colour too (empty: the colour of the name).', 'restaurant-menu-manager' );
		$for  = static function ( $one ) use ( $kind ) {
			return 'class="cmm-tabimg-for" data-kind="' . esc_attr( $one ) . '"' . ( $one === $kind ? '' : ' hidden' );
		};
		?>
		<div id="cmm-<?php echo esc_attr( $tid ); ?>sub-img" role="tabpanel" aria-labelledby="cmm-<?php echo esc_attr( $tid ); ?>tab-img" hidden>
			<div class="cmm-card <?php echo esc_attr( $card ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<h3 class="cmm-label-row cmm-dmc-head">
					<span>
					<?php foreach ( self::devices() as $dev => $meta ) : ?>
						<label class="cmm-boxswitch cmm-dev-input cmm-tp-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $k['pics'] ); ?>][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-tp-show" name="s[<?php echo esc_attr( $k['pics'] ); ?>][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Image', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $on[ $dev ] ); ?>> <?php esc_html_e( 'Image', 'restaurant-menu-manager' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</span>
					<span class="cmm-card__states"><?php self::state_switch(); ?><?php self::device_switch(); ?></span>
				</h3>
				<div class="cmm-tp-more"<?php echo $on['d'] ? '' : ' hidden'; ?>>
				<?php if ( ! $menus ) : // The shape from before (no field any more): kept, empty corners still take it. ?>
					<?php foreach ( cmm_dev_values( $s['cat_chip_shape'] ) as $dev => $one ) : ?>
					<input type="hidden" name="s[cat_chip_shape][<?php echo esc_attr( $dev ); ?>]" value="<?php echo esc_attr( (string) $one ); ?>">
					<?php endforeach; ?>
				<?php endif; ?>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $tid ); ?>img-kind"><?php esc_html_e( 'Kind', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-<?php echo esc_attr( $tid ); ?>img-kind" class="cmm-tabimg-kind" name="s[<?php echo esc_attr( $k['kind'] ); ?>]">
							<option value="photo" <?php selected( 'photo', $kind ); ?>><?php echo esc_html( $menus ? __( 'Menu picture', 'restaurant-menu-manager' ) : __( 'Category picture', 'restaurant-menu-manager' ) ); ?></option>
							<option value="icon" <?php selected( 'icon', $kind ); ?>><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<div <?php echo $for( 'icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $for. ?>>
						<div class="cmm-field cmm-iconpick" data-src="<?php echo esc_url( CMM_URL . 'assets/icons/fa-icons.json' ); ?>" data-search="<?php esc_attr_e( 'Search icons', 'restaurant-menu-manager' ); ?>" data-solid="<?php esc_attr_e( 'Solid', 'restaurant-menu-manager' ); ?>" data-regular="<?php esc_attr_e( 'Regular', 'restaurant-menu-manager' ); ?>" data-close="<?php esc_attr_e( 'Close', 'restaurant-menu-manager' ); ?>" data-none="<?php esc_attr_e( 'No icons found.', 'restaurant-menu-manager' ); ?>">
							<div class="cmm-resp__head"><span><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></span></div>
							<input type="hidden" class="cmm-iconpick__value" name="s[<?php echo esc_attr( $k['icon'] ); ?>]" value="<?php echo esc_attr( $svg ? (string) $s[ $k['icon'] ] : '' ); ?>">
							<div class="cmm-iconpick__row">
								<button type="button" class="cmm-iconpick__now" aria-label="<?php esc_attr_e( 'Choose an icon', 'restaurant-menu-manager' ); ?>"><?php echo $svg ? '<svg viewBox="0 0 ' . (int) $svg[0] . ' ' . (int) $svg[1] . '" aria-hidden="true"><path d="' . esc_attr( $svg[2] ) . '"/></svg>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numbers and an escaped path. ?></button>
								<button type="button" class="cmm-btn cmm-btn--primary cmm-iconpick__choose"><?php esc_html_e( 'Choose an icon', 'restaurant-menu-manager' ); ?></button>
								<button type="button" class="button-link cmm-iconpick__remove"<?php echo $svg ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'restaurant-menu-manager' ); ?></button>
							</div>
						</div>
						<?php self::device_field( $k['icon'] . '_pos', __( 'Placement', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $k['icon'] . '_pos' ] ), array( 'choices' => array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( $k['icon'] . '_size', __( 'Size', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $k['icon'] . '_size' ] ), array( 'min' => 8, 'max' => 64, 'unit' => 'px', 'chain' => '16' ) ); ?>
						<?php self::device_field( $k['icon'] . '_radius', 'Border-radius', cmm_dev_values( $s[ $k['icon'] . '_radius' ] ), array( 'min' => 0, 'max' => 100, 'unit' => 'px', 'chain' => '0' ) ); ?>
						<?php self::device_field( $k['icon'] . '_pad', 'Padding', cmm_dev_values( $s[ $k['icon'] . '_pad' ] ), array( 'min' => 0, 'max' => 40, 'unit' => 'px', 'chain' => '0' ) ); ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // Its colour and background in each state. ?>
							<div class="cmm-field cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span>Color</span></div>
								<?php self::color_pick( 's[' . $k['icon'] . '_color' . $sfx . ']', (string) $s[ $k['icon'] . '_color' . $sfx ], $colors[ $st ]['color'], 'Color', true ); ?>
							</div>
							<div class="cmm-field cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span>Background-color</span></div>
								<?php self::color_pick( 's[' . $k['icon'] . '_bg' . $sfx . ']', (string) $s[ $k['icon'] . '_bg' . $sfx ], 'rgba(0,0,0,0)', 'Background-color', true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
					<div <?php echo $for( 'photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $for. ?>>
						<?php self::device_field( $k['pic'] . 'pos', __( 'Placement', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $k['pic'] . 'pos' ] ), array( 'choices' => array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
						<?php self::device_field( $k['size'], __( 'Size', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $k['size'] ] ), array( 'min' => 20, 'max' => 64, 'unit' => 'px', 'chain' => '32' ) ); ?>
						<?php self::device_field( $k['pic'] . 'radius', 'Border-radius', cmm_dev_values( $s[ $k['pic'] . 'radius' ] ), array( 'min' => 0, 'max' => 100, 'unit' => 'px', 'chain' => $half ) ); ?>
						<?php self::device_field( $k['pic'] . 'pad', 'Padding', cmm_dev_values( $s[ $k['pic'] . 'pad' ] ), array( 'min' => 0, 'max' => 40, 'unit' => 'px', 'chain' => '0' ) ); ?>
						<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // Its background in each state. ?>
							<div class="cmm-field cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
								<div class="cmm-resp__head"><span>Background-color</span></div>
								<?php self::color_pick( 's[' . $k['pic'] . 'bg' . $sfx . ']', (string) $s[ $k['pic'] . 'bg' . $sfx ], 'rgba(0,0,0,0)', 'Background-color', true ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				</div>
			</div>
		</div>
		<?php
	}
	/**
	 * Tab buttons → their style: the switch, the frame, the background and border in each state, the
	 * shadow.
	 *
	 * @param array  $v      The settings of these buttons (the tabs', or their own: cmm_chips_view()).
	 * @param array  $s      Settings.
	 * @param string $p      Prefix of the keys.
	 * @param array  $look   cmm_tab_style(): the look chosen.
	 * @param string $card   The id of the card.
	 * @param string $hide   ' hidden' while the menus are chosen with pictures, else ''.
	 * @param array  $colors cmm_tab_colors(): the colours of each state.
	 */
	protected static function tabs_style_card( $v, $s, $p, $look, $card, $hide, $colors ) {
		?>
		<?php
		// As the other styles (Dish cards, Categories, Menu, Search): no switch (on when set), the frame, its background,
		// border-style and border-color (greyed without a border), the shadow inside.
		$tip    = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as the look (the greyed number); on a tablet or phone: as on the larger screen. The same in every state.', 'restaurant-menu-manager' ) . ' ' .
			__( 'padding: the space round the name, it makes the tab bigger. Corners in %: 50% makes a circle or an oval.', 'restaurant-menu-manager' );
		$bd_off = cmm_box_has( $s[ $p . '_border' ], $look['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook().
		?>
		<div class="cmm-card <?php echo esc_attr( $card ); ?>" data-p="<?php echo esc_attr( $p ); ?>"<?php echo $hide; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php // In their Style card's tab One tab (One button) – no switch (on when set); its title with the tip, the states at the right. ?>
			<h3 class="cmm-label-row cmm-blockstates"><?php echo esc_html( 'filt' === $p ? __( 'One button', 'restaurant-menu-manager' ) : __( 'One tab', 'restaurant-menu-manager' ) ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch(); ?></span></h3>
			<div class="cmm-boxset__more">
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
							<?php self::border_style_options( $s[ $p . '_border_style' ] ); ?>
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
}
