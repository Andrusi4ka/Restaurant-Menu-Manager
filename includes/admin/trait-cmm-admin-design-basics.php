<?php
/**
 * Settings → Appearance: the tabs, Basics (colours, typography, buttons)
 * and the parts of the dishes in use.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Basics {

	/**
	 * Settings → Appearance in tabs: the basics (colours, fonts, buttons), then in the order the customers meet them:
	 * choosing a menu, the search, the categories, the filters, the dish cards …
	 *
	 * @param array $s Settings.
	 */
	protected static function design_section( $s ) {
		$tabs = array(
			// The base of the whole look first, then in the order the customers meet them.
			'base'   => __( 'Basics', 'restaurant-menu-manager' ),
			'menus'  => __( 'Choosing a menu', 'restaurant-menu-manager' ),
			'menu'   => __( 'Menu', 'restaurant-menu-manager' ),
			'search'  => __( 'Search', 'restaurant-menu-manager' ),
			'catnav'  => __( 'Choosing a category', 'restaurant-menu-manager' ),
			'cats'    => __( 'Categories', 'restaurant-menu-manager' ),
			'filters' => __( 'Filters', 'restaurant-menu-manager' ),
			'dishes'  => __( 'Dish cards', 'restaurant-menu-manager' ),
			'window' => __( 'Dish window', 'restaurant-menu-manager' ),
			'fixed'  => __( 'Complex menu', 'restaurant-menu-manager' ),
			'cart'   => __( 'Cart', 'restaurant-menu-manager' ),
			'carticon' => __( 'Cart icon', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-tabsrow">
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Appearance', 'restaurant-menu-manager' ); ?>" data-remember="design">
				<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-sub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"<?php echo 'window' === $key ? ' data-shown-by="s[dish_click]"' : ''; ?><?php disabled( 'window' === $key && 'modal' !== $s['dish_click'] ); ?>><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
			</div>
			<?php // At the end of the row of tabs: the preview on or off (admin-preview.js). ?>
			<button type="button" class="cmm-btn cmm-btn--primary cmm-pv-toggle" data-pv-toggle aria-controls="cmm-pv" aria-expanded="false" data-show="<?php esc_attr_e( 'Show the preview', 'restaurant-menu-manager' ); ?>" data-hide="<?php esc_attr_e( 'Hide the preview', 'restaurant-menu-manager' ); ?>" hidden><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="cmm-pv-toggle__text"><?php esc_html_e( 'Show the preview', 'restaurant-menu-manager' ); ?></span></button>
		</div>

		<?php // The base of the whole look: colours and shape, fonts, the buttons. ?>
		<div class="cmm-subpanel" id="cmm-subpanel-base" role="tabpanel" aria-labelledby="cmm-sub-base" data-sub="base">
			<?php
			$base = array(
				'colors'  => __( 'Colours and shape', 'restaurant-menu-manager' ),
				'fonts'   => __( 'Fonts', 'restaurant-menu-manager' ),
				'buttons' => __( 'Buttons', 'restaurant-menu-manager' ),
			);
			?>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Basics', 'restaurant-menu-manager' ); ?>" data-remember="base">
				<?php $first = true; foreach ( $base as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-btab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; endforeach; ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-colors" role="tabpanel" aria-labelledby="cmm-btab-colors">
				<?php self::colors_card( $s ); ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-fonts" role="tabpanel" aria-labelledby="cmm-btab-fonts" hidden>
				<?php self::typography_card( $s ); ?>
			</div>
			<div class="cmm-subpanel" id="cmm-subpanel-buttons" role="tabpanel" aria-labelledby="cmm-btab-buttons" hidden>
				<?php foreach ( array_keys( cmm_button_kinds() ) as $p ) { self::button_card( $s, $p ); } ?>
			</div>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-menus" role="tabpanel" aria-labelledby="cmm-sub-menus" data-sub="menus" hidden>
			<?php self::menunav_behaviour_card( $s ); ?>
			<div class="cmm-card">
				<?php $tip = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → Shortcodes).', 'restaurant-menu-manager' ); ?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Look of choosing a menu', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<?php // Two tiles, as Card view in Dish cards: the tabs (a row of pills) or the pictures (a picture, its name under it). ?>
				<fieldset class="cmm-field cmm-tilepick cmm-menusview">
					<legend class="screen-reader-text"><?php esc_html_e( 'Look of choosing a menu', 'restaurant-menu-manager' ); ?></legend>
					<div class="cmm-tilepick__list">
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-menus-nav" name="s[menus_nav]" value="tabs" <?php checked( 'images' !== $s['menus_nav'] ); ?>>
							<span class="cmm-tabdemo cmm-tabdemo--pill" aria-hidden="true"><span class="is-active"><b></b></span><span><b></b></span><span><b></b></span></span>
							<span class="cmm-tilepick__label"><?php esc_html_e( 'Tabs', 'restaurant-menu-manager' ); ?></span>
						</label>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-menus-nav" name="s[menus_nav]" value="images" <?php checked( 'images', $s['menus_nav'] ); ?>>
							<span class="cmm-navdemo" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php esc_html_e( 'Images', 'restaurant-menu-manager' ); ?></span>
						</label>
					</div>
				</fieldset>
			</div>
			<?php self::tabs_cards( $s ); ?>
			<?php self::picture_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-menu" role="tabpanel" aria-labelledby="cmm-sub-menu" data-sub="menu" hidden>
			<?php self::menuhead_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-search" role="tabpanel" aria-labelledby="cmm-sub-search" data-sub="search" hidden>
			<?php self::search_card( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-catnav" role="tabpanel" aria-labelledby="cmm-sub-catnav" data-sub="catnav" hidden>
			<?php self::catnav_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-cats" role="tabpanel" aria-labelledby="cmm-sub-cats" data-sub="cats" hidden>
			<?php self::cats_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-filters" role="tabpanel" aria-labelledby="cmm-sub-filters" data-sub="filters" hidden>
			<?php self::filters_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-dishes" role="tabpanel" aria-labelledby="cmm-sub-dishes" data-sub="dishes" hidden>
			<?php self::dish_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-window" role="tabpanel" aria-labelledby="cmm-sub-window" data-sub="window" hidden>
			<?php self::dm_cards( $s ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-subpanel-fixed" role="tabpanel" aria-labelledby="cmm-sub-fixed" data-sub="fixed" hidden>
			<?php self::fx_cards( $s ); ?>
		</div>

		<?php // The cart (before 2026-12-13 under Ordering on the website, which keeps the order form). ?>
		<div class="cmm-subpanel" id="cmm-subpanel-cart" role="tabpanel" aria-labelledby="cmm-sub-cart" data-sub="cart" hidden>
			<?php self::cart_design(); ?>
		</div>

		<?php // The cart icon (before 2026-12-13 a tab under Cart). ?>
		<div class="cmm-subpanel" id="cmm-subpanel-carticon" role="tabpanel" aria-labelledby="cmm-sub-carticon" data-sub="carticon" hidden>
			<?php self::icon_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Colours and shape: the five colours of the menu
	 * and the default rounded corners.
	 *
	 * @param array $s Settings.
	 */
	protected static function colors_card( $s ) {
		$defaults = cmm_default_settings();
		$colors   = array(
			'accent_color' => __( 'Main colour', 'restaurant-menu-manager' ),
			'text_color'   => __( 'Text colour', 'restaurant-menu-manager' ),
			'muted_color'  => __( 'Muted text', 'restaurant-menu-manager' ),
			'bg_color'     => __( 'Menu background', 'restaurant-menu-manager' ),
			'card_color'   => __( 'Card background', 'restaurant-menu-manager' ),
			'line_color'   => __( 'Line colour', 'restaurant-menu-manager' ),
		);
		$tip      = __( 'The colours of the whole menu. Main colour: buttons, headings, the chosen tab and other accents. Muted text: descriptions, units, notes. Menu background: under the menu; empty – the page’s own (the cart, the dish window and the search bar stay white). Card background: dish cards, menu pictures, boxes. Line colour: the thin lines and borders (tabs, the search field, frames, dots, the cart’s lines); empty: as now. Every part with a colour of its own under Appearance takes these when that is empty.', 'restaurant-menu-manager' );
		$tip_r    = __( 'The corners every part takes while its own Border-radius is empty: the buttons (Basics → Buttons), the dish cards and their photos, the dish window, the photos of the menu and of the categories, the menu and category pictures, the complex menu, the cart, the box “No dishes match”. The tabs and the filter buttons keep their look’s corners.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-basecolors">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Colours', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // As the other rows of fields: 4 in a row, the name over its colour. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php foreach ( $colors as $k => $label ) : ?>
					<div class="cmm-field">
						<div class="cmm-resp__head"><span><?php echo esc_html( $label ); ?></span></div>
						<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], 'line_color' === $k ? 'rgba(0,0,0,0.1)' : ( 'bg_color' === $k ? 'rgba(0,0,0,0)' : (string) $defaults[ $k ] ), $label, in_array( $k, array( 'line_color', 'bg_color' ), true ) ); // The lines and the menu's background: may stay empty (as now; the page's own). ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="cmm-card cmm-baseshape">
			<h3><?php esc_html_e( 'Shape', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-radius" class="cmm-label-row"><?php echo esc_html( 'Border-radius (px)' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_r ); ?>" data-tip="<?php echo esc_attr( $tip_r ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<input type="number" id="cmm-radius" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>">
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Basics → Fonts → Typography: one closed row per text of
	 * cmm_type_elements(); empty fields: as now (the design's).
	 *
	 * @param array $s Settings.
	 */
	protected static function typography_card( $s ) {
		$as_now = 'Default';
		$tip    = __( 'Empty: as now (as the design). The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px); empty on a tablet or phone: as on the larger screen. The fonts themselves are chosen above.', 'restaurant-menu-manager' );
		$gtip   = __( 'Fonts marked “Google” are loaded from Google’s servers when the menu is shown. Under GDPR this may need to be mentioned in the privacy policy / cookie consent. The others are on every computer and need nothing.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-typo" data-gfonts="<?php echo esc_url( CMM_URL . 'assets/google-fonts.json?ver=' . cmm_asset_ver( 'google-fonts.json' ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Fonts', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $gtip ); ?>" data-tip="<?php echo esc_attr( $gtip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__fonts">
				<?php self::font_field( 'font_family', __( 'Main font', 'restaurant-menu-manager' ), $s['font_family'] ); ?>
				<?php self::font_field( 'heading_font', __( 'Headings font', 'restaurant-menu-manager' ), $s['heading_font'] ); ?>
				<?php // On each screen; a tablet's or phone's empty one: as the larger screen. ?>
				<?php self::device_field( 'font_size', 'Font-size', cmm_dev_values( $s['font_size'] ), array( 'min' => 12, 'max' => 24, 'unit' => 'px', 'chain' => '', 'tip' => __( 'The base size: all texts of the menu grow with it. Empty: as the design.', 'restaurant-menu-manager' ) ) ); ?>
			</div>
			<div class="cmm-typo__preview" aria-hidden="true">
				<span class="cmm-typo__pv-head"><?php esc_html_e( 'Starters', 'restaurant-menu-manager' ); ?></span>
				<span class="cmm-typo__pv-text"><?php esc_html_e( 'Creamy soup with fresh herbs and homemade bread.', 'restaurant-menu-manager' ); ?> 1234567890</span>
			</div>
			<?php
			// The texts set here (the others under their own tab: Dish cards, Categories, Cart icon…); none: no heading.
			$own = array_filter(
				cmm_type_elements(),
				static function ( $meta ) {
					return ! isset( $meta[2] );
				}
			);
			?>
			<?php if ( $own ) : ?>
				<h4 class="cmm-label-row cmm-typo__sub"><?php echo esc_html( 'Typography' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h4>
			<?php endif; ?>
			<?php foreach ( $own as $el => $meta ) : ?>
				<?php
				$k   = 'type_' . $el . '_';
				$set = '' !== cmm_type_value( 'font', isset( $s[ $k . 'font' ] ) && is_scalar( $s[ $k . 'font' ] ) ? $s[ $k . 'font' ] : '' );
				foreach ( array( 'size', 'weight', 'transform', 'line' ) as $prop ) {
					$set = $set || '' !== implode( '', cmm_dev_values( isset( $s[ $k . $prop ] ) ? $s[ $k . $prop ] : '' ) );
				}
				?>
				<details class="cmm-help cmm-typo__row"<?php echo $set ? ' open' : ''; ?>>
					<summary><?php echo esc_html( $meta[0] ); ?><?php if ( $set ) : ?> <span class="cmm-typo__set"><?php esc_html_e( 'changed', 'restaurant-menu-manager' ); ?></span><?php endif; ?></summary>
					<?php self::type_grid( $s, $el ); ?>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Basics → Buttons: a kind of buttons (main,
	 * other) – the colours of each state, the text, the size and the frame
	 * on each screen, a shadow. Empty: as now (the design's).
	 *
	 * @param array  $s Settings.
	 * @param string $p btn1 | btn2.
	 */
	protected static function button_card( $s, $p ) {
		$main   = 'btn1' === $p;
		$as_now = 'Default';
		$accent = (string) $s['accent_color'];
		$tip    = $main
			? __( 'The filled buttons: Add, Add the menu, To the order, Send the order … Empty: as now (the main colour, the corners of Colours and shape). The icon and buttons of categories, filters, tabs and search have their own settings.', 'restaurant-menu-manager' )
			: __( 'The outlined buttons: Cancel, Print, Back … Empty: as now (white with the main colour). The icon and buttons of categories, filters, tabs and search have their own settings.', 'restaurant-menu-manager' );
		$colors = array(
			''        => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
			'_hover'  => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
			'_active' => array( $main ? $accent : '#ffffff', $main ? '#ffffff' : $accent, $accent ),
		);
		$names  = array( '' => 'normal', '_hover' => 'hover', '_active' => 'active' );
		$px     = array( 'unit' => 'px', 'chain' => '' );
		?>
		<div class="cmm-card cmm-btnset">
			<h3 class="cmm-label-row"><?php echo esc_html( cmm_button_kinds()[ $p ] ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover', 'active' ), $p ); ?></span></h3>
			<?php $fid = 'cmm-' . $p . '-font'; ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<div class="cmm-field">
					<div class="cmm-resp__head"><label for="<?php echo esc_attr( $fid ); ?>">Font-family</label></div>
					<select id="<?php echo esc_attr( $fid ); ?>" name="s[<?php echo esc_attr( $p . '_font' ); ?>]">
						<option value="" <?php selected( '', (string) $s[ $p . '_font' ] ); ?>><?php echo esc_html( $as_now ); ?></option>
						<option value="main" <?php selected( 'main', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
						<option value="heading" <?php selected( 'heading', (string) $s[ $p . '_font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
					</select>
				</div>
				<?php self::device_field( $p . '_size', 'Font-size', cmm_dev_values( $s[ $p . '_size' ] ), array( 'min' => 8, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_weight', 'Font-weight', cmm_dev_values( $s[ $p . '_weight' ] ), array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_transform', 'Text-transform', cmm_dev_values( $s[ $p . '_transform' ] ), array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_letter', 'Letter-spacing', cmm_dev_values( $s[ $p . '_letter' ] ), array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
				<?php self::device_field( $p . '_height', 'Min-height', cmm_dev_values( $s[ $p . '_height' ] ), array( 'min' => 0, 'max' => 120, 'unit' => 'px', 'chain' => '44' ) ); ?>
			</div>
			<?php
			// The frame (as the dish window's): its sides, the space in it, the corners – only for Custom (Default: the design's; what is set kept).
			$custom = 'custom' === $s[ $p . '_frame' ];
			$fsid   = 'cmm-' . $p . '-frame';
			?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="<?php echo esc_attr( $fsid ); ?>"><?php echo esc_html( $main ? __( 'Style of the main button', 'restaurant-menu-manager' ) : __( 'Style of other buttons', 'restaurant-menu-manager' ) ); ?></label>
					<select id="<?php echo esc_attr( $fsid ); ?>" class="cmm-btnframe-pick" name="s[<?php echo esc_attr( $p ); ?>_frame]">
						<option value="" <?php selected( ! $custom ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="custom" <?php selected( $custom ); ?>><?php esc_html_e( 'Custom', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
			</div>
			<div class="cmm-btnframe"<?php echo $custom ? '' : ' hidden'; ?>>
				<?php self::frame_field( $s, $p ); ?>
			</div>
			<?php // The colours, each in its state (the switch by the title), the name over the colour. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php foreach ( array( 'bg' => 'Background-color', 'color' => 'Color', 'bcolor' => 'Border-color' ) as $i => $label ) : ?>
					<?php foreach ( $names as $sfx => $state ) : ?>
						<?php $k = $p . '_' . $i . $sfx; ?>
						<div class="cmm-field cmm-stateonly" data-group="<?php echo esc_attr( $p ); ?>" data-state="<?php echo esc_attr( $state ); ?>"<?php echo 'normal' === $state ? '' : ' hidden'; ?>>
							<div class="cmm-resp__head"><span><?php echo esc_html( $label ); ?></span></div>
							<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $colors[ $sfx ][ array_search( $i, array( 'bg', 'color', 'bcolor' ), true ) ], $label . ' – ' . $state, true ); ?>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
			<?php self::shadow_fields( $s, $p, array() ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → General → Dish fields / Menu fields: one table – whether a
	 * field is in the windows and on the website (Show) and whether a dish or
	 * menu can be saved without it (Required) – each with how much it is in use.
	 *
	 * @param array  $s     Settings.
	 * @param string $group dish | menu.
	 */
	protected static function features_card( $s, $group = 'dish' ) {
		$usage = CMM_DB::feature_usage();
		$tip   = __( 'Show off: the field is hidden in the windows and the website acts as if it were empty. Nothing is deleted: turned on again, everything is as it was. Required: the window can’t be saved while the field is empty (paste from Excel is not checked).', 'restaurant-menu-manager' );
		$title = 'menu' === $group ? __( 'Menu fields', 'restaurant-menu-manager' ) : __( 'Dish fields', 'restaurant-menu-manager' );
		$lock  = static function ( $label ) {
			return '<span class="cmm-fields__lock dashicons dashicons-lock" title="' . esc_attr( $label ) . '"></span><span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		};
		$sections = array(
			'base' => __( 'Main', 'restaurant-menu-manager' ),
			'more' => 'menu' === $group ? __( 'More', 'restaurant-menu-manager' ) : __( 'Advanced', 'restaurant-menu-manager' ),
		);
		$last = '';
		?>
		<div class="cmm-card cmm-features">
			<h3 class="cmm-label-row"><?php echo esc_html( $title ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<p class="cmm-hint"><?php esc_html_e( 'Turn off what you don’t use: the windows get shorter. Tick “Required” for what must never be empty.', 'restaurant-menu-manager' ); ?></p>
			<table class="cmm-fields">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Field', 'restaurant-menu-manager' ); ?></th>
					<th scope="col" class="cmm-fields__c"><?php esc_html_e( 'Show', 'restaurant-menu-manager' ); ?></th>
					<th scope="col" class="cmm-fields__c"><?php esc_html_e( 'Required', 'restaurant-menu-manager' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( cmm_field_table( $group ) as $r ) : ?>
					<?php
					$k = $r['key'];
					if ( $r['section'] !== $last ) {
						$last = $r['section'];
						echo '<tr class="cmm-fields__section"><th colspan="3" scope="rowgroup">' . esc_html( $sections[ $last ] ) . '</th></tr>';
					}
					$on  = 'lock' === $r['show'] || ! isset( $s[ 'feat_' . $k ] ) || ! empty( $s[ 'feat_' . $k ] );
					$n   = isset( $usage[ $k ] ) ? (int) $usage[ $k ] : 0;
					$id  = 'cmm-fld-' . $k;
					?>
					<tr class="cmm-fields__row<?php echo $on ? '' : ' is-off'; ?>">
						<td>
							<label class="cmm-fields__name"<?php echo 'feat' === $r['show'] ? ' for="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $r['name'] ); ?></label>
							<?php if ( $n ) : ?>
								<?php /* translators: %d: how many dishes, menus or categories use it. */ ?>
								<span class="cmm-feature__used"><?php echo esc_html( sprintf( __( 'In use: %d', 'restaurant-menu-manager' ), $n ) ); ?></span>
							<?php endif; ?>
							<span class="cmm-fields__what"><?php echo esc_html( $r['what'] ); ?></span>
							<?php if ( $r['note'] ) : ?>
								<span class="cmm-fields__note<?php echo 'allergens' === $k ? ' is-warn' : ''; ?>"><?php echo esc_html( $r['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td class="cmm-fields__c">
							<?php if ( 'lock' === $r['show'] ) : ?>
								<?php echo $lock( __( 'Always shown', 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $lock. ?>
							<?php else : ?>
								<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="s[feat_<?php echo esc_attr( $k ); ?>]" value="1" data-fld-show <?php checked( $on ); ?>>
							<?php endif; ?>
						</td>
						<td class="cmm-fields__c">
							<?php if ( 'lock' === $r['req'] ) : ?>
								<?php echo $lock( __( 'Always required', 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $lock. ?>
							<?php elseif ( 'opt' === $r['req'] ) : ?>
								<?php /* translators: %s: name of a field. */ ?>
								<input type="checkbox" name="s[req_<?php echo esc_attr( $k ); ?>]" value="1" aria-label="<?php echo esc_attr( sprintf( __( 'Required: %s', 'restaurant-menu-manager' ), $r['name'] ) ); ?>" <?php checked( ! empty( $s[ 'req_' . $k ] ) ); ?>>
							<?php else : ?>
								<span class="cmm-muted" aria-hidden="true">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
