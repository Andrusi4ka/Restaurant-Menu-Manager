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
			<?php self::subtabs( $tabs, __( 'Appearance', 'restaurant-menu-manager' ), 'design', 'cmm-sub-%s', 'cmm-subpanel-%s'); // The dish window's switch: in its own tab (Dish window → Behaviour). ?>
			<?php // At the end of the row of tabs: the preview made again with the settings as they are now (admin-preview.js); a change alone does not. ?>
			<button type="button" class="cmm-btn cmm-btn--primary cmm-pv-update" data-pv-update aria-controls="cmm-pv" hidden><span class="dashicons dashicons-update" aria-hidden="true"></span><?php esc_html_e( 'Update the preview', 'restaurant-menu-manager' ); ?></button>
		</div>

		<?php self::base_panel( $s ); ?>

		<?php self::menus_panel( $s ); ?>

		<?php
		// The other tabs: each its cards. The cart and its icon: before 2026-12-13 under Ordering on the website and under Cart.
		$panels = array(
			'menu'     => 'menuhead_cards',
			'search'   => 'search_card',
			'catnav'   => 'catnav_cards',
			'cats'     => 'cats_cards',
			'filters'  => 'filters_cards',
			'dishes'   => 'dish_cards',
			'window'   => 'dm_cards',
			'fixed'    => 'fx_cards',
			'cart'     => 'cart_design',
			'carticon' => 'icon_tab',
		);
		foreach ( $panels as $key => $cards ) {
			echo '<div class="cmm-subpanel" id="cmm-subpanel-' . esc_attr( $key ) . '" role="tabpanel" aria-labelledby="cmm-sub-' . esc_attr( $key ) . '" data-sub="' . esc_attr( $key ) . '" hidden>';
			call_user_func( array( __CLASS__, $cards ), $s );
			echo '</div>';
		}
	}

	/**
	 * Appearance → Basics: colours and shape, fonts, the buttons (the base of the whole look).
	 *
	 * @param array $s Settings.
	 */
	protected static function base_panel( $s ) {
		?>
		<div class="cmm-subpanel" id="cmm-subpanel-base" role="tabpanel" aria-labelledby="cmm-sub-base" data-sub="base">
			<?php
			$base = array(
				'colors'  => __( 'Colours and shape', 'restaurant-menu-manager' ),
				'fonts'   => __( 'Fonts', 'restaurant-menu-manager' ),
				'buttons' => __( 'Buttons', 'restaurant-menu-manager' ),
			);
			?>
			<?php self::subtabs( $base, __( 'Basics', 'restaurant-menu-manager' ), 'base', 'cmm-btab-%s', 'cmm-subpanel-%s' ); ?>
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
		<?php
	}

	/**
	 * Appearance → Choosing a menu: tabs or pictures, and the cards of each.
	 *
	 * @param array $s Settings.
	 */
	protected static function menus_panel( $s ) {
		?>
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
			<h3 class="cmm-label-row"><?php echo esc_html( cmm_button_kinds()[ $p ] ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // Its text first, above the tabs: the font, size, weight, case, letter-spacing and the least height. ?>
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
				<?php self::device_field( $p . '_weight', 'Font-weight', cmm_dev_values( $s[ $p . '_weight' ] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_transform', 'Text-transform', cmm_dev_values( $s[ $p . '_transform' ] ), array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( $p . '_letter', 'Letter-spacing', cmm_dev_values( $s[ $p . '_letter' ] ), array( 'min' => -2, 'max' => 10, 'step' => 0.1, 'unit' => 'px', 'chain' => '0' ) ); ?>
				<?php self::device_field( $p . '_height', 'Min-height', cmm_dev_values( $s[ $p . '_height' ] ), array( 'min' => 0, 'max' => 120, 'unit' => 'px', 'chain' => '44' ) ); ?>
			</div>
			<?php // The title of its style (the states of its colours at the right), then the tabs. ?>
			<h3 class="cmm-label-row cmm-blockstates"><?php esc_html_e( 'Style of the button', 'restaurant-menu-manager' ); ?><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover', 'active' ), $p ); ?></span></h3>
			<?php
			// As the other parts: two tabs – the style of the button (its frame, colours, shadow) and its image
			// (an icon by its text, as the menu tabs' Image).
			$btabs = array(
				'style' => __( 'Style of the button', 'restaurant-menu-manager' ),
				'img'   => __( 'Image', 'restaurant-menu-manager' ),
			);
			self::subtabs( $btabs, cmm_button_kinds()[ $p ], 'cmm-' . $p . 'tabs', 'cmm-' . $p . 'tab-%s', 'cmm-' . $p . 'sub-%s' );
			?>
			<div role="tabpanel" id="cmm-<?php echo esc_attr( $p ); ?>sub-style" aria-labelledby="cmm-<?php echo esc_attr( $p ); ?>tab-style">
			<?php // The frame (as the dish window's): its sides, the space in it, the corners – empty: the design's (greyed). ?>
			<div class="cmm-btnframe">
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
			<?php self::button_tab_image( $s, $p ); ?>
		</div>
		<?php
	}

	/**
	 * Basics → Buttons → a kind of buttons → Image: an icon by the text (as the menu tabs' Image → Icon) – on each screen
	 * (the switch by the title), a Font Awesome Free icon, at the left or the right of the text, its size, corners and
	 * padding on each screen, its colour (empty: the text's) and background in each state.
	 *
	 * @param array  $s Settings.
	 * @param string $p btn1 | btn2.
	 */
	protected static function button_tab_image( $s, $p ) {
		$on  = cmm_dev_bools( $s[ $p . '_icon_on' ] );
		$svg = '' !== (string) $s[ $p . '_icon' ] ? cmm_tabicon_path( $s[ $p . '_icon_svg' ] ) : null;
		$tip  = __( 'On each screen (the switch by the title): one icon by the text of these buttons, from the Font Awesome Free icons (CC BY 4.0), or your own picture (a small square PNG or SVG with a transparent background looks best). At the left or the right of the text; its size, corners and padding on each screen (empty on a tablet or phone: as on the larger screen); the icon’s colour (empty: the colour of the text) and the background in each state.', 'restaurant-menu-manager' );
		$txt  = cmm_button_text_colors( $s, $p );
		$kind = 'image' === $s[ $p . '_icon_kind' ] ? 'image' : 'icon';
		$img  = absint( $s[ $p . '_icon_img' ] );
		$url  = $img ? (string) wp_get_attachment_image_url( $img, 'thumbnail' ) : '';
		$for  = static function ( $k ) use ( $kind ) {
			return 'class="cmm-tabimg-for" data-kind="' . esc_attr( $k ) . '"' . ( $k === $kind ? '' : ' hidden' );
		};
		?>
		<div role="tabpanel" id="cmm-<?php echo esc_attr( $p ); ?>sub-img" aria-labelledby="cmm-<?php echo esc_attr( $p ); ?>tab-img" hidden>
			<h3 class="cmm-label-row cmm-dmc-head">
				<span>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<label class="cmm-boxswitch cmm-dev-input cmm-tp-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[<?php echo esc_attr( $p ); ?>_icon_on][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-tp-show" name="s[<?php echo esc_attr( $p ); ?>_icon_on][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Image', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $on[ $dev ] ); ?>> <?php esc_html_e( 'Image', 'restaurant-menu-manager' ); ?></label>
				<?php endforeach; ?>
				<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				</span>
				<span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover', 'active' ), $p . 'i' ); ?><?php self::device_switch(); ?></span>
			</h3>
			<div class="cmm-tp-more"<?php echo $on['d'] ? '' : ' hidden'; ?>>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $p ); ?>-icon-kind"><?php esc_html_e( 'Kind', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-<?php echo esc_attr( $p ); ?>-icon-kind" class="cmm-tabimg-kind" name="s[<?php echo esc_attr( $p ); ?>_icon_kind]">
						<option value="icon" <?php selected( 'icon', $kind ); ?>><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></option>
						<option value="image" <?php selected( 'image', $kind ); ?>><?php esc_html_e( 'Own picture', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<div <?php echo $for( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $for. ?>>
				<div class="cmm-field cmm-btnpic">
					<div class="cmm-resp__head"><span><?php esc_html_e( 'Own picture', 'restaurant-menu-manager' ); ?></span></div>
					<?php self::image_tile( 's[' . $p . '_icon_img]', $img, $url, __( 'Remove picture', 'restaurant-menu-manager' ) ); ?>
				</div>
				</div>
				<div <?php echo $for( 'icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $for. ?>>
				<div class="cmm-field cmm-iconpick" data-src="<?php echo esc_url( CMM_URL . 'assets/icons/fa-icons.json' ); ?>" data-search="<?php esc_attr_e( 'Search icons', 'restaurant-menu-manager' ); ?>" data-solid="<?php esc_attr_e( 'Solid', 'restaurant-menu-manager' ); ?>" data-regular="<?php esc_attr_e( 'Regular', 'restaurant-menu-manager' ); ?>" data-close="<?php esc_attr_e( 'Close', 'restaurant-menu-manager' ); ?>" data-none="<?php esc_attr_e( 'No icons found.', 'restaurant-menu-manager' ); ?>">
					<div class="cmm-resp__head"><span><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></span></div>
					<input type="hidden" class="cmm-iconpick__value" name="s[<?php echo esc_attr( $p ); ?>_icon]" value="<?php echo esc_attr( $svg ? (string) $s[ $p . '_icon' ] : '' ); ?>">
					<div class="cmm-iconpick__row">
						<button type="button" class="cmm-iconpick__now" aria-label="<?php esc_attr_e( 'Choose an icon', 'restaurant-menu-manager' ); ?>"><?php echo $svg ? '<svg viewBox="0 0 ' . (int) $svg[0] . ' ' . (int) $svg[1] . '" aria-hidden="true"><path d="' . esc_attr( $svg[2] ) . '"/></svg>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numbers and an escaped path. ?></button>
						<button type="button" class="cmm-btn cmm-btn--primary cmm-iconpick__choose"><?php esc_html_e( 'Choose an icon', 'restaurant-menu-manager' ); ?></button>
						<button type="button" class="button-link cmm-iconpick__remove"<?php echo $svg ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'restaurant-menu-manager' ); ?></button>
					</div>
				</div>
				</div>
				<?php self::device_field( $p . '_icon_pos', __( 'Placement', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . '_icon_pos' ] ), array( 'choices' => array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( $p . '_icon_size', __( 'Size', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . '_icon_size' ] ), array( 'min' => 8, 'max' => 64, 'unit' => 'px', 'chain' => '16' ) ); ?>
				<?php self::device_field( $p . '_icon_radius', 'Border-radius', cmm_dev_values( $s[ $p . '_icon_radius' ] ), array( 'min' => 0, 'max' => 100, 'unit' => 'px', 'chain' => '0' ) ); ?>
				<?php self::device_field( $p . '_icon_pad', 'Padding', cmm_dev_values( $s[ $p . '_icon_pad' ] ), array( 'min' => 0, 'max' => 40, 'unit' => 'px', 'chain' => '0' ) ); ?>
				<?php foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) : // The icon's colour (not an own picture's) and the background in each state. ?>
					<div <?php echo $for( 'icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $for. ?>>
					<div class="cmm-field cmm-stateonly" data-group="<?php echo esc_attr( $p . 'i' ); ?>" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-resp__head"><span>Color</span></div>
						<?php self::color_pick( 's[' . $p . '_icon_color' . $sfx . ']', (string) $s[ $p . '_icon_color' . $sfx ], $txt[ $st ], 'Color', true ); ?>
					</div>
					</div>
					<div class="cmm-field cmm-stateonly" data-group="<?php echo esc_attr( $p . 'i' ); ?>" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-resp__head"><span>Background-color</span></div>
						<?php self::color_pick( 's[' . $p . '_icon_bg' . $sfx . ']', (string) $s[ $p . '_icon_bg' . $sfx ], 'rgba(0,0,0,0)', 'Background-color', true ); ?>
					</div>
				<?php endforeach; ?>
			</div>
			</div>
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
