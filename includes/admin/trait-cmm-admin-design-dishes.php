<?php
/**
 * Settings → Appearance → Dish cards: the layout, the look and the
 * content of the cards.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Dishes {

	/**
	 * The look the dish cards' empty box numbers take: grid, list as cards,
	 * list as lines (cmm_dish_looks()).
	 *
	 * @param array $s Settings.
	 * @return string grid | list | lines.
	 */
	protected static function dish_look_key( $s ) {
		return cmm_dish_look_key( $s, 'grid' === $s['default_layout'] ? 'grid' : ( 'compact' === $s['default_layout'] ? 'compact' : 'list' ) );
	}

	/**
	 * Settings → Appearance → Dish cards: the view (grid or list), its
	 * settings, the card's box, colours and shadow. Empty: as now.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_cards( $s ) {
		$view   = 'grid' === $s['default_layout'] ? 'grid' : 'list';
		$lstyle = cmm_list_style( $s, 'compact' === $s['default_layout'] ? 'compact' : 'list' );
		$lines  = 'lines' === $lstyle || 'menu' === $lstyle; // No box of their own.
		$llook  = cmm_list_looks( $lstyle );
		?>
		<?php self::dish_click_card( $s, $view ); ?>

		<input type="hidden" name="s[design]" value="<?php echo esc_attr( cmm_design() ); ?>">
		<?php self::dish_view_card( $s, $view ); ?>

		<?php self::dish_grid_card( $view, $s ); ?>

		<?php self::dish_grid_text_card( $s, $view ); ?>

		<?php self::dish_list_preset_card( $s, $view, $lstyle ); ?>

		<?php self::dish_list_layout_card( $view, $s, $llook ); ?>

		<?php self::dish_content_card( $s ); // What the cards show and how: after the cards of the view (Grid: its columns and gap; List). ?>

		<?php self::dish_box_card( $lines, $s ); ?>
		<?php
	}

	/**
	 * Dish cards → Behaviour: what a click on a dish does, how the card answers the mouse.
	 *
	 * @param array  $s    Settings.
	 * @param string $view The cards now: grid or list.
	 */
	protected static function dish_click_card( $s, $view ) {
		?>
		<?php
		// What a click on a dish does and how the card answers the mouse: first, as Choosing a category → Behaviour. Off,
		// the click shows the whole description in the card and the Dish window tab is off (admin-cart.js: data-shown-by).
		$tip_click = __( 'Off: a click on a dish shows its whole description in the card. On: the dish opens in a window (its settings: the tab Dish window). What the cards leave out (Content of the cards) the window can still show.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-catset">
			<h3><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?></h3>
			<?php
			// Long categories: only the first dishes, a “Show all dishes” button for the rest (more_on); how many in the row
			// under the switches (more_count), greyed while off (admin-cart.js).
			$tip_more = __( 'A category with many dishes shows its first ones and a button “Show all dishes” for the rest. While a visitor searches or filters, every matching dish is shown. On a single page: more="6" or more="no" in the shortcode. Complex menus are always shown whole.', 'restaurant-menu-manager' );
			?>
				<div class="cmm-switchcol">
				<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[dish_click]" value="expand"><input type="checkbox" id="cmm-dm-on" name="s[dish_click]" value="modal" <?php checked( 'modal', $s['dish_click'] ); ?>> <span><?php esc_html_e( 'A click on a dish opens it in a window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_click ); ?>" data-tip="<?php echo esc_attr( $tip_click ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
				<?php // The card rising under the mouse: each view its own (the one chosen under Card view shown). ?>
				<label class="cmm-choice cmm-label-row cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>><input type="hidden" name="s[grid_lift]" value="0"><input type="checkbox" name="s[grid_lift]" value="1" <?php checked( ! empty( $s['grid_lift'] ) ); ?>> <span><?php esc_html_e( 'The card rises a little under the mouse', 'restaurant-menu-manager' ); ?></span></label>
				<label class="cmm-choice cmm-label-row cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>><input type="hidden" name="s[list_lift]" value="0"><input type="checkbox" name="s[list_lift]" value="1" <?php checked( ! empty( $s['list_lift'] ) ); ?>> <span><?php esc_html_e( 'The card rises a little under the mouse', 'restaurant-menu-manager' ); ?></span></label>
			<label class="cmm-choice cmm-label-row"><input type="hidden" name="s[more_on]" value="0"><input type="checkbox" class="cmm-more-on" name="s[more_on]" value="1" <?php checked( ! empty( $s['more_on'] ) ); ?>> <span><?php esc_html_e( 'Show only the first dishes of a category, with a button for the rest', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_more ); ?>" data-tip="<?php echo esc_attr( $tip_more ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<div id="cmm-more-count" class="cmm-dcc-dep<?php echo empty( $s['more_on'] ) ? ' is-off' : ''; ?>">
					<?php self::device_field( 'more_count', __( 'Dishes at first', 'restaurant-menu-manager' ), $s['more_count'], array( 'choices' => cmm_more_counts(), 'chain' => '', 'tip' => __( 'Empty on a tablet or phone: as on the larger screen. In two or more columns an even number fills the last row.', 'restaurant-menu-manager' ) ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Dish cards → View: a grid or a list.
	 *
	 * @param array  $s    Settings.
	 * @param string $view grid | list.
	 */
	protected static function dish_view_card( $s, $view ) {
		$tip = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → Shortcodes); that page then takes the settings of its view from here.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dishview" data-looks="<?php echo esc_attr( wp_json_encode( cmm_dish_looks( $s ) ) ); ?>">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Card view', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick">
				<legend class="screen-reader-text"><?php esc_html_e( 'Card view', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( array( 'grid' => 'Grid', 'list' => 'List' ) as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-dish-view" name="s[default_layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $view ); ?>>
							<span class="cmm-dishdemo cmm-dishdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Dish cards → a grid: its preset, columns and gap.
	 *
	 * @param string $view The cards now: grid or list.
	 * @param array  $s    Settings.
	 */
	protected static function dish_grid_card( $view, $s ) {
		?>
		<?php // The preset: the values of the numbers and choices left as Default (the box greyed while its switch is off). ?>
		<div class="cmm-card cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
			<?php $tip_p = __( 'The look the cards start from: its margins, padding, radius, columns and placement show greyed in the fields below. A value of its own overrides it; Default: as the preset.', 'restaurant-menu-manager' ); ?>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_p ); ?>" data-tip="<?php echo esc_attr( $tip_p ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php
			// Each preset's Default values for admin-cart.js (applyPreset()): greyed at once when another is chosen.
			$pjs = array();
			foreach ( cmm_dish_presets() as $k => $one ) {
				$pjs[ $k ] = array_intersect_key( $one, array_flip( array( 'values', 'cols', 'gap', 'ratio', 'type' ) ) ) + array( 'look' => cmm_dish_preset_look( $one, max( 0, min( 30, (int) $s['radius'] ) ) ), 'ir' => cmm_dish_img_radius_look( array( 'default_layout' => 'grid', 'dish_preset' => $k ) + $s ) );
			}
			?>
			<fieldset class="cmm-field cmm-tilepick cmm-dish-presets" data-presets="<?php echo esc_attr( wp_json_encode( $pjs ) ); ?>">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_dish_presets() as $k => $preset ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-dish-preset" name="s[dish_preset]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, isset( cmm_dish_presets()[ $s['dish_preset'] ] ) ? $s['dish_preset'] : 'classic' ); ?>>
							<span class="cmm-dishdemo cmm-dishdemo--grid cmm-dishdemo--preset cmm-dishdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $preset['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Dish cards → a grid: the text under the photo or on it, the overlay.
	 *
	 * @param array  $s    Settings.
	 * @param string $view The cards now: grid or list.
	 */
	protected static function dish_grid_text_card( $s, $view ) {
		?>
		<?php
		// Layout of the grid: its columns and gap; Classic: the text under the photo or on it, the overlay's kind (greyed under
		// the photo), its colour. The price's place and the pictures' proportions: Content of the cards → Price, Photo. The overlay as Choosing a menu → Overlay: gradient, the whole photo
		// (its colour in each state) or none.
		// Default (''): the preset's (data-preset: its value, for admin-cart.js).
		$gphoto = cmm_grid_on_photo( $s );
		$gshade = cmm_dish_pick( $s, 'grid_shade' );
		$gflat  = $gphoto && 'flat' === $gshade;
		$gpre   = cmm_dish_preset( $s )['values'];
		$tip_c  = __( 'Columns Default (on a tablet or phone: Auto): as many cards as fit, each at least 250 px wide (on a phone one). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		$tip    = __( 'Under the photo: the name, price and text below the picture. On the photo: over the picture, in white; the overlay darkens it so the text can be read. Gradient: dark behind the text only. Whole photo: its colour and transparency in each state (empty: black, 40% normal, 50% hover).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dish-for cmm-gtext" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?><span class="cmm-card__states cmm-gov-states"<?php echo $gflat ? '' : ' hidden'; ?>><?php self::state_switch( array( 'normal', 'hover' ), 'gov' ); ?></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'grid_cols', 'Columns', $s['grid_cols'], array( 'choices' => array( '' => 'Default', 'auto' => 'Auto', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '', 'tip' => $tip_c ) ); ?>
				<?php self::device_field( 'grid_gap', 'Gap', $s['grid_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '', 'looks' => cmm_dish_preset( $s )['gap'] ) ); ?>
				<p class="cmm-field"><label for="cmm-grid-text" class="cmm-label-row"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
					<select id="cmm-grid-text" name="s[grid_text]" data-preset="<?php echo esc_attr( $gpre['grid_text'] ); ?>">
						<option value="" <?php selected( '', (string) $s['grid_text'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="below" <?php selected( 'below', (string) $s['grid_text'] ); ?>><?php esc_html_e( 'Under the photo', 'restaurant-menu-manager' ); ?></option>
						<option value="photo" <?php selected( 'photo', (string) $s['grid_text'] ); ?>><?php esc_html_e( 'On the photo', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php // Under the photo: the kind greyed (kept as chosen). ?>
				<p class="cmm-field cmm-gov<?php echo $gphoto ? '' : ' is-off'; ?>"><label for="cmm-grid-shade"><?php esc_html_e( 'Kind', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-grid-shade" class="cmm-gov-type" name="s[grid_shade]" data-preset="<?php echo esc_attr( $gpre['grid_shade'] ); ?>"<?php echo $gphoto ? '' : ' tabindex="-1"'; ?>>
						<option value="" <?php selected( '', (string) $s['grid_shade'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="gradient" <?php selected( 'gradient', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'Gradient', 'restaurant-menu-manager' ); ?></option>
						<option value="flat" <?php selected( 'flat', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'Whole photo', 'restaurant-menu-manager' ); ?></option>
						<option value="none" <?php selected( 'none', (string) $s['grid_shade'] ); ?>><?php esc_html_e( 'No overlay', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php foreach ( array( 'normal' => 'rgba(0,0,0,0.4)', 'hover' => 'rgba(0,0,0,0.5)' ) as $st => $placeholder ) : ?>
					<?php $sfx = 'normal' === $st ? '' : '_' . $st; ?>
					<div class="cmm-field cmm-stateonly cmm-gov-flat" data-state="<?php echo esc_attr( $st ); ?>" data-group="gov"<?php echo $gflat && 'normal' === $st ? '' : ' hidden'; ?>>
						<div class="cmm-resp__head"><span>Color</span></div>
						<?php self::color_pick( 's[grid_overlay' . $sfx . ']', cmm_overlay_color( $s[ 'grid_overlay' . $sfx ] ), $placeholder, 'Overlay ' . $st, true ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Dish cards → a list: its preset (cards, lines, restaurant menu).
	 *
	 * @param array  $s      Settings.
	 * @param string $view   The cards now: grid or list.
	 * @param string $lstyle cmm_list_style(): the list style.
	 */
	protected static function dish_list_preset_card( $s, $view, $lstyle ) {
		?>
		<?php
		// A list: its preset (its style: the pictures' size, the gap, the box and the type left as Default) and its layout
		// (Default: the preset's). The types for admin-cart.js (applyType()): greyed at once when another is chosen.
		$tip_lp = __( 'Cards: each dish in a soft box. Lines: no box, a line between the dishes. Restaurant menu: name …… price, as on a printed menu. Compact: a small photo, close together. Its numbers show greyed in the fields below; a value of its own overrides it, Default: as the preset.', 'restaurant-menu-manager' );
		$ltypes = array();
		foreach ( cmm_list_presets() as $k => $one ) {
			$ltypes[ $k ] = array( 'type' => $one['type'], 'ir' => cmm_dish_img_radius_look( array( 'default_layout' => 'list' ) + $s ) );
		}
		?>
		<div class="cmm-card cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_lp ); ?>" data-tip="<?php echo esc_attr( $tip_lp ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles cmm-list-presets" data-presets="<?php echo esc_attr( wp_json_encode( $ltypes ) ); ?>">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( cmm_list_presets() as $k => $one ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-list-style" name="s[list_style]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $lstyle ); ?>>
							<span class="cmm-lsdemo cmm-lsdemo--<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i><i><b></b><u></u></i><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $one['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Dish cards → a list: its layout (columns, gap, the pictures).
	 *
	 * @param string $view  The cards now: grid or list.
	 * @param array  $s     Settings.
	 * @param array  $llook cmm_list_looks() of the list style.
	 */
	protected static function dish_list_layout_card( $view, $s, $llook ) {
		$tip_ll = __( 'Columns: the list in more columns. Empty or Default: as the preset (its numbers greyed); on a tablet or phone: as on the larger screen. The picture: Content of the cards → Photo.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ll ); ?>" data-tip="<?php echo esc_attr( $tip_ll ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'list_cols', 'Columns', $s['list_cols'], array( 'choices' => array( '' => 'Default', '1' => '1', '2' => '2', '3' => '3' ), 'labels' => true, 'chain' => '', 'tip' => __( 'Default: 2 on a computer and a tablet, 1 on a phone. Empty on a tablet or phone: as on the larger screen when that one is set.', 'restaurant-menu-manager' ) ) ); ?>
				<?php self::device_field( 'list_gap', 'Gap', $s['list_gap'], array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'chain' => '', 'looks' => $llook['gap'] ) ); ?>
				<?php
				// The line between the columns, in the same row: its switch, then its colour (no label: the switch names it; both
				// level with the fields of the row, admin.css). Greyed while the list has fewer
				// than 2 columns on every screen (Default: 2, a phone 1; admin-cart.js: syncDivider()); its colour also while the line is off.
				$div_cols = max( cmm_list_cols( $s ) ) > 1;
				$div_on   = ! empty( $s['list_divider'] );
				$tip_dv   = __( 'Only on the screens where the list has 2 or 3 columns (Columns).', 'restaurant-menu-manager' );
				?>
				<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep<?php echo $div_cols ? '' : ' is-off'; ?>">
					<div class="cmm-resp__head">
						<label class="cmm-choice"><input type="checkbox" class="cmm-divider-on" name="s[list_divider]" value="1" <?php checked( $div_on ); ?><?php echo $div_cols ? '' : ' tabindex="-1"'; ?>> <?php esc_html_e( 'A line between the columns', 'restaurant-menu-manager' ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_dv ); ?>" data-tip="<?php echo esc_attr( $tip_dv ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				</div>
				<div class="cmm-field cmm-divider-dep cmm-divider-more<?php echo $div_cols ? '' : ' is-off'; ?><?php echo $div_on ? '' : ' is-unset'; ?>">
					<?php self::color_pick( 's[list_divider_color]', (string) $s['list_divider_color'], cmm_line_color( $s ), __( 'Colour of the line between the columns', 'restaurant-menu-manager' ), true ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Dish cards → Style of the cards: the box, its border and colours in each state, the shadow.
	 *
	 * @param bool  $lines A list look in lines (no box of their own).
	 * @param array $s     Settings.
	 */
	protected static function dish_box_card( $lines, $s ) {
		?>
		<?php
		// The card's box, and under it (as the other boxes) its border style and its colours: normal and hover (the states
		// at the right of the title, the same as the shadow's below).
		$tip = __( 'The icons choose the screen: computer, tablet (up to 1024 px), phone (up to 600 px). Empty on the computer: as now (the greyed number, it follows the view); on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' ) . ' ' . __( 'Empty: as now (the colour shown); hover empty: as normal.', 'restaurant-menu-manager' ) . ' ' . __( 'Off: the cards as now, their colours too; what is set here is kept for later.', 'restaurant-menu-manager' );
		$now = array(
			'bg'     => $lines ? 'rgba(0,0,0,0)' : (string) $s['card_color'],
			'bcolor' => cmm_line_color( $s ),
		);
		?>
		<?php $box_on = cmm_dish_box_on( $s ); // As the dish window's: the switch by the title; off, the cards as now (the ones set are kept). ?>
		<?php $bd_off = cmm_box_has( $s['dish_border'], cmm_dish_looks( $s )[ self::dish_look_key( $s ) ]['border'] ) ? '' : ' is-off'; // admin-cart.js: borderLook(). ?>
		<div class="cmm-card cmm-dishbox">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="checkbox" class="cmm-box-on" name="s[dish_box]" value="1" <?php checked( $box_on ); ?>> <?php esc_html_e( 'Style of the dish card', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::state_switch( array( 'normal', 'hover' ), 'dish' ); ?></span></h3>
			<div class="cmm-boxset__more"<?php echo $box_on ? '' : ' hidden'; ?>>
			<?php self::frame_field( $s, 'dish' ); ?>
			<?php // As the other styles: the background, then the border's style and colour; the colours in each state (normal, hover). ?>
			<div class="cmm-boxset__border">
				<?php foreach ( array( 'bg' => 'Background-color', 'bcolor' => 'Border-color' ) as $k => $label ) : ?>
					<?php if ( 'bcolor' === $k ) : ?>
						<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-dish-border-style">Border-style</label>
							<select id="cmm-dish-border-style" name="s[dish_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
								<?php self::border_style_options( $s['dish_border_style'] ); ?>
							</select>
						</p>
					<?php endif; ?>
					<?php foreach ( array( 'normal' => '', 'hover' => '_hover' ) as $st => $sfx ) : ?>
						<?php $shown = 'normal' === $st || '' === (string) $s[ 'dish_' . $k ] ? $now[ $k ] : (string) $s[ 'dish_' . $k ]; ?>
						<div class="cmm-stateonly" data-group="dish" data-state="<?php echo esc_attr( $st ); ?>"<?php echo 'normal' === $st ? '' : ' hidden'; ?>>
							<div class="cmm-field<?php echo 'bcolor' === $k ? ' cmm-bdep' . esc_attr( $bd_off ) : ''; ?>">
								<span class="cmm-boxset__label"><label><?php echo esc_html( $label ); ?></label></span>
								<?php self::color_pick( 's[dish_' . $k . $sfx . ']', (string) $s[ 'dish_' . $k . $sfx ], $shown, $label, true ); ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
			<div class="cmm-mi-shadow">
				<?php $tip = __( 'Off: as now. hover: its own switch. On: a shadow on hover (empty numbers: as normal); off: no shadow.', 'restaurant-menu-manager' ); ?>
				<?php self::shadow_fields( $s, 'dish', array( 'hover' ), 'dish', array( 'tip' => $tip, 'switch' => array( array( 'normal', 'hover' ), 'dish' ) ) ); ?>
			</div>
			</div>
		</div>
		<?php
	}
}
