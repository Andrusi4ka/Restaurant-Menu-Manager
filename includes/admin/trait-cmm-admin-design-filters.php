<?php
/**
 * Settings → Appearance: the filters, their icons and the search.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Filters {

	/**	 * Settings → Appearance → Filters: which filters the website shows, their
	 * icons, and the look of the filter buttons – as the category buttons, as
	 * the design or their own (filt_…, the same kinds as the menu tabs').
	 *
	 * @param array $s Settings.
	 */
	protected static function filters_cards( $s ) {
		$tip_empty = __( 'E.g. no vegan dish in the menu: no “Vegan” button. An allergen no dish contains is left out of the allergy filter.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-filtset">
			<h3><?php esc_html_e( 'What the filters show', 'restaurant-menu-manager' ); ?></h3>
			<label class="cmm-choice"><input type="checkbox" name="s[filter_diets]" value="1" <?php checked( ! empty( $s['filter_diets'] ) ); ?>> <?php esc_html_e( 'Diet buttons', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[filter_allergens]" value="1" <?php checked( ! empty( $s['filter_allergens'] ) ); ?>> <?php esc_html_e( 'Allergy filter', 'restaurant-menu-manager' ); ?></label>
			<div class="cmm-filtset__more">
				<label class="cmm-choice cmm-label-row"><input type="checkbox" name="s[filter_hide_empty]" value="1" <?php checked( ! empty( $s['filter_hide_empty'] ) ); ?>> <?php esc_html_e( 'Hide buttons nothing in the menu matches', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_empty ); ?>" data-tip="<?php echo esc_attr( $tip_empty ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
				<label class="cmm-choice"><input type="checkbox" name="s[filter_clear]" value="1" <?php checked( ! empty( $s['filter_clear'] ) ); ?>> <?php esc_html_e( 'A “Clear filters” button while a filter is on', 'restaurant-menu-manager' ); ?></label>
			</div>
			<p class="cmm-field cmm-filtset__view"><label for="cmm-allergen-view"><?php esc_html_e( 'Allergy filter', 'restaurant-menu-manager' ); ?></label>
				<select id="cmm-allergen-view" name="s[allergen_view]">
					<option value="list" <?php selected( 'list', $s['allergen_view'] ); ?>><?php esc_html_e( 'A button that opens a list to tick', 'restaurant-menu-manager' ); ?></option>
					<option value="chips" <?php selected( 'chips', $s['allergen_view'] ); ?>><?php esc_html_e( 'A button for each allergen', 'restaurant-menu-manager' ); ?></option>
				</select>
			</p>
		</div>

		<?php self::icons_card( $s ); ?>

		<?php // Their look: always their own (the same kinds of settings as the menu tabs). ?>
		<?php self::tabs_cards( $s, 'filt' ); ?>
		<?php
	}

	/**
	 * Settings → Appearance → Filters → Icons: how the diets and
	 * allergens show their icons (filter buttons, dish cards), their size and
	 * colour, and for each one the built-in icon, an own picture or none.
	 *
	 * @param array $s Settings.
	 */
	protected static function icons_card( $s ) {
		$show_opts = array(
			'both' => __( 'Icon and text', 'restaurant-menu-manager' ),
			'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ),
			'text' => __( 'Text only', 'restaurant-menu-manager' ),
		);
		$tip = __( 'The built-in icons take the colour of the button or text. An own picture: a small square picture (PNG or SVG with a transparent background looks best).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-icons">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Icons', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-icon-show"><?php esc_html_e( 'On the filter buttons', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-icon-show" name="s[icon_show]">
						<?php foreach ( $show_opts as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_show'] ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php self::device_field( 'icon_size', __( 'Size of the icons', 'restaurant-menu-manager' ), cmm_dev_values( $s['icon_size'] ), array( 'min' => 10, 'max' => 48, 'unit' => 'px', 'chain' => '18' ) ); ?>
				<div class="cmm-field"><label><?php esc_html_e( 'Colour of the icons', 'restaurant-menu-manager' ); ?></label>
					<?php self::color_pick( 's[icon_color]', (string) $s['icon_color'], '#222222', __( 'Colour of the icons', 'restaurant-menu-manager' ), true ); ?>
				</div>
			</div>
			<?php
			$groups = array(
				__( 'Diets', 'restaurant-menu-manager' )     => cmm_diets(),
				__( 'Allergens', 'restaurant-menu-manager' ) => cmm_allergens(),
			);
			foreach ( $groups as $title => $items ) :
				?>
				<h4 class="cmm-icons__head"><?php echo esc_html( $title ); ?></h4>
				<div class="cmm-icons__list">
					<?php foreach ( $items as $key => $label ) : ?>
						<?php
						$mode = isset( $s['icon_mode'][ $key ] ) ? (string) $s['icon_mode'][ $key ] : '';
						$img  = isset( $s['icon_img'][ $key ] ) ? absint( $s['icon_img'][ $key ] ) : 0;
						$url  = $img ? (string) wp_get_attachment_image_url( $img, 'thumbnail' ) : '';
						$id   = 'cmm-icon-' . $key;
						?>
						<div class="cmm-iconrow">
							<span class="cmm-iconrow__ico" aria-hidden="true"><?php echo cmm_filter_icon( $key, array( 'icon_mode' => array(), 'icon_img' => array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built-in SVG. ?></span>
							<label class="cmm-iconrow__name" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
							<select id="<?php echo esc_attr( $id ); ?>" class="cmm-icon-mode" name="s[icon_mode][<?php echo esc_attr( $key ); ?>]">
								<option value="" <?php selected( '', $mode ); ?>><?php esc_html_e( 'Built-in icon', 'restaurant-menu-manager' ); ?></option>
								<option value="own" <?php selected( 'own', $mode ); ?>><?php esc_html_e( 'Own picture', 'restaurant-menu-manager' ); ?></option>
								<option value="none" <?php selected( 'none', $mode ); ?>><?php esc_html_e( 'No icon', 'restaurant-menu-manager' ); ?></option>
							</select>
							<span class="cmm-iconrow__pic"<?php echo 'own' === $mode ? '' : ' hidden'; ?>><?php self::image_tile( 's[icon_img][' . $key . ']', $img, $url, __( 'Remove picture', 'restaurant-menu-manager' ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Search.
	 *
	 * @param array $s Settings.
	 */
	protected static function search_card( $s ) {
		$more = empty( $s['search_show'] ) ? ' hidden' : '';
		?>
			<div class="cmm-card cmm-searchset">
				<h3><?php esc_html_e( 'Search', 'restaurant-menu-manager' ); ?></h3>
				<label class="cmm-choice"><input type="checkbox" id="cmm-search-show" name="s[search_show]" value="1" <?php checked( ! empty( $s['search_show'] ) ); ?>> <?php esc_html_e( 'Show the search field', 'restaurant-menu-manager' ); ?></label>
			</div>

			<?php self::search_behaviour_card( $more, $s ); ?>

			<?php self::search_place_card( $more, $s ); ?>

			<div class="cmm-card cmm-searchset cmm-searchset__more cmm-searchcontent"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
				<?php
				// As the menu's and the category tabs': the Style in one card, first the Block (the field itself), then its text and the button.
				$tip  = __( 'How the search looks, each in its tab: the block of the field (its space, frame, corners, background, border and shadow, normal and while typing; empty: as now), its text and the search button by the field.', 'restaurant-menu-manager' );
				$tabs = array(
					'block' => __( 'Block', 'restaurant-menu-manager' ),
					'typo'  => __( 'Text', 'restaurant-menu-manager' ),
					'btn'   => __( 'Search button', 'restaurant-menu-manager' ),
				);
				?>
				<h3 class="cmm-label-row"><?php esc_html_e( 'Style of the search', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
				<?php self::subtabs( $tabs, __( 'Style of the search', 'restaurant-menu-manager' ), 'cmm-src', 'cmm-src-%s-tab', 'cmm-src-%s' ); ?>
				<div role="tabpanel" id="cmm-src-block" aria-labelledby="cmm-src-block-tab">
					<?php self::search_style_card( '', $s ); ?>
				</div>
				<?php self::search_tab_text( $s ); ?>
				<?php self::search_tab_btn( $s ); ?>
			</div>
		<?php
	}

	/**
	 * Search → Behaviour: where the words are looked for, the number found, the clear button.
	 *
	 * @param string $more ' hidden' while the search is off, else ''.
	 * @param array  $s    Settings.
	 */
	protected static function search_behaviour_card( $more, $s ) {
		?>
		<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'The name is always searched. The description has many words, so it often finds dishes nobody meant – better left off.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field">
				<legend><?php esc_html_e( 'Look for the words in', 'restaurant-menu-manager' ); ?></legend>
				<?php foreach ( cmm_search_fields() as $k => $label ) : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[search_in][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( 'name' === $k || in_array( $k, (array) $s['search_in'], true ) ); ?><?php disabled( 'name', $k ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<div class="cmm-sizegrid cmm-sizegrid--4">
			<p class="cmm-field"><label for="cmm-search-scope"><?php esc_html_e( 'Where to search', 'restaurant-menu-manager' ); ?></label>
				<select id="cmm-search-scope" name="s[search_scope]">
					<option value="all" <?php selected( 'all', $s['search_scope'] ); ?>><?php esc_html_e( 'In all menus (the chosen menu is set aside while searching)', 'restaurant-menu-manager' ); ?></option>
					<option value="menu" <?php selected( 'menu', $s['search_scope'] ); ?>><?php esc_html_e( 'Only in the chosen menu or category', 'restaurant-menu-manager' ); ?></option>
				</select>
			</p>
			</div>
			<label class="cmm-choice"><input type="checkbox" name="s[search_count]" value="1" <?php checked( ! empty( $s['search_count'] ) ); ?>> <?php esc_html_e( 'Show how many dishes were found', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[search_clear]" value="1" <?php checked( ! empty( $s['search_clear'] ) ); ?>> <?php esc_html_e( 'Button “×” to empty the field', 'restaurant-menu-manager' ); ?></label>
		</div>
		<?php
	}

	/**
	 * Search → Arrangement: the width and place of the field.
	 *
	 * @param string $more ' hidden' while the search is off, else ''.
	 * @param array  $s    Settings.
	 */
	protected static function search_place_card( $more, $s ) {
		?>
		<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'The text in the field and “Dishes found:” can be changed in Settings → Texts.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-sizegrid--search">
				<?php // No label of its own: the card title says what it is (screen readers: its aria-label). ?>
				<p class="cmm-field">
					<select id="cmm-search-place" name="s[search_place]" aria-label="<?php esc_attr_e( 'Place of the field', 'restaurant-menu-manager' ); ?>">
						<option value="top" <?php selected( 'top', $s['search_place'] ); ?>><?php esc_html_e( 'Above the choice of menu and categories', 'restaurant-menu-manager' ); ?></option>
						<option value="below" <?php selected( 'below', $s['search_place'] ); ?>><?php esc_html_e( 'Under the choice of menu and categories', 'restaurant-menu-manager' ); ?></option>
						<option value="filters" <?php selected( 'filters', $s['search_place'] ); ?>><?php esc_html_e( 'In one row with the filters', 'restaurant-menu-manager' ); ?></option>
						<option value="dishes" <?php selected( 'dishes', $s['search_place'] ); ?>><?php esc_html_e( 'Over the dishes (under the filters)', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Content of the search → Text: its font, size, weight and colour.
	 *
	 * @param array $s Settings.
	 */
	protected static function search_tab_text( $s ) {
		?>
		<div role="tabpanel" id="cmm-src-typo" aria-labelledby="cmm-src-typo-tab" hidden>
			<div class="cmm-card cmm-searchset">
			<?php
			$tip = __( 'Font-family: the main font or the headings font (Basics → Fonts). Empty: as now (the text of the page).', 'restaurant-menu-manager' ) . ' ' .
				__( 'Font-size on each screen: empty on the computer, as now (the text of the page); on a tablet or phone, as on the larger screen. Under 16 px on a phone, an iPhone zooms in when the field is touched.', 'restaurant-menu-manager' ) . ' ' .
				__( 'focus: while the field is clicked and typed in. Empty: as now (the colour shown); focus empty: as normal. Without its own focus border-color the field gets an outline of the main colour.', 'restaurant-menu-manager' );
			$now = array( 'color' => (string) $s['text_color'] );
			?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'focus' ), 'search' ); ?></span></h3>
			<?php // As the other texts: Font-family first, its size and weight (each screen), Color last (normal / focus); the field's background: Style of the search. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">
				<div class="cmm-field">
					<div class="cmm-resp__head"><label for="cmm-search-font">Font-family</label></div>
					<select id="cmm-search-font" name="s[search_font]">
						<option value="" <?php selected( '', (string) $s['search_font'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="main" <?php selected( 'main', (string) $s['search_font'] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
						<option value="heading" <?php selected( 'heading', (string) $s['search_font'] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
					</select>
				</div>
				<?php self::device_field( 'search_font_size', 'Font-size', cmm_dev_values( $s['search_font_size'] ), array( 'min' => 10, 'max' => 40, 'unit' => 'px', 'chain' => '' ) ); ?>
				<?php self::device_field( 'search_font_weight', 'Font-weight', cmm_dev_values( $s['search_font_weight'] ), array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
				<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
					<?php $shown = 'normal' === $st || '' === (string) $s['search_color'] ? $now['color'] : (string) $s['search_color']; // Empty: now's colour; focus: normal's. ?>
					<div class="cmm-field cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
						<?php self::color_pick( 's[search_color' . $sfx . ']', (string) $s[ 'search_color' . $sfx ], $shown, 'Color', true ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		</div>
		<?php
	}

	/**
	 * Content of the search → Search button: on each screen, its look.
	 *
	 * @param array $s Settings.
	 */
	protected static function search_tab_btn( $s ) {
		?>
		<div role="tabpanel" id="cmm-src-btn" aria-labelledby="cmm-src-btn-tab" hidden>
			<div class="cmm-card cmm-searchset">
			<?php $tip = __( 'The dishes are found while typing; the button also searches and hides the keyboard on a phone (with an empty field it puts the cursor there). Its text: Settings → Texts (“Search”). Its colours and font: Basics → Buttons (the main button), as “Add” in the dish cards; its size and corners: the field’s.', 'restaurant-menu-manager' ); ?>
			<?php $btn_on = cmm_search_btn_devs( $s ); // Each screen its own switch by the title (the icons choose the screen), as the shadow's. ?>
			<h3 class="cmm-label-row">
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<label class="cmm-boxswitch cmm-dev-input cmm-searchbtn-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[search_button][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-search-btn" name="s[search_button][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Search button', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $btn_on[ $dev ] ); ?>> <?php esc_html_e( 'Search button', 'restaurant-menu-manager' ); ?></label>
				<?php endforeach; ?>
				<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::device_switch(); ?></span></h3>
			<div class="cmm-searchbtn__more cmm-boxset__more"<?php echo $btn_on['d'] ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-sizegrid--search">
					<p class="cmm-field"><label for="cmm-search-btn-view"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-search-btn-view" name="s[search_btn_view]">
							<option value="icon" <?php selected( 'icon', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon', 'restaurant-menu-manager' ); ?></option>
							<option value="text" <?php selected( 'text', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></option>
							<option value="both" <?php selected( 'both', $s['search_btn_view'] ); ?>><?php esc_html_e( 'Icon and text', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<p class="cmm-field"><label for="cmm-search-btn-place"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-search-btn-place" name="s[search_btn_place]">
							<option value="inside" <?php selected( 'inside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'In the field, on the right', 'restaurant-menu-manager' ); ?></option>
							<option value="outside" <?php selected( 'outside', $s['search_btn_place'] ); ?>><?php esc_html_e( 'Next to the field', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
			</div>
		</div>
		</div>
		<?php
	}

	/**
	 * Search → Style of the search field: the switch, the frame, background, border and shadow.
	 *
	 * In the Style card's tab Block: no switch (on when set), as the menu's and the tabs' styles.
	 *
	 * @param string $more ' hidden' while the search is off, else ''.
	 * @param array  $s    Settings.
	 */
	protected static function search_style_card( $more, $s ) {
		?>
		<div class="cmm-card cmm-searchset cmm-searchset__more"<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>>
			<?php $tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number); on a tablet or phone: as on the larger screen. The search button takes the corners of the field.', 'restaurant-menu-manager' ); ?>
			<?php $bd_off = cmm_box_has( $s['search_border'], cmm_search_look()['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook(). ?>
			<h3 class="cmm-label-row cmm-blockstates"><?php esc_html_e( 'Block', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'focus' ), 'search' ); ?></span></h3>
			<div class="cmm-boxset__more">
				<?php self::frame_field( $s, 'search' ); ?>
				<div class="cmm-boxset__border">
					<?php // The field's background, normal / focus (empty: white, as now; focus empty: as normal). ?>
					<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
						<?php $shown = 'normal' === $st || '' === (string) $s['search_bg'] ? '#ffffff' : (string) $s['search_bg']; ?>
						<div class="cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-field">
								<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
								<?php self::color_pick( 's[search_bg' . $sfx . ']', (string) $s[ 'search_bg' . $sfx ], $shown, 'Background-color', true ); ?>
							</div>
						</div>
					<?php endforeach; ?>
					<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-search-border-style">Border-style</label>
						<select id="cmm-search-border-style" name="s[search_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
							<?php self::border_style_options( $s['search_border_style'] ); ?>
						</select>
					</p>
					<?php // The border's colour, normal / focus (empty: as now; focus empty: the main colour, so it shows it is in use). ?>
					<?php foreach ( array( 'normal' => '', 'focus' => '_focus' ) as $st => $sfx ) : ?>
						<div class="cmm-stateonly" data-group="search" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
								<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
								<?php self::color_pick( 's[search_bcolor' . $sfx . ']', (string) $s[ 'search_bcolor' . $sfx ], 'normal' === $st ? cmm_line_color( $s ) : ( '' !== (string) $s['search_bcolor'] ? (string) $s['search_bcolor'] : (string) $s['accent_color'] ), 'Border-color', true ); ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="cmm-mi-shadow">
					<?php $tip = __( 'The shadow of the field (and of the search button, when it is shown). focus: its own switch; on, a shadow while typing (empty numbers: as normal); off, none.', 'restaurant-menu-manager' ); ?>
					<?php self::shadow_fields( $s, 'search', array( 'focus' ), 'search', array( 'tip' => $tip, 'switch' => array( array( 'normal', 'focus' ), 'search' ) ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
