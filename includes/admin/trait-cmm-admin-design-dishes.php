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
		$view  = 'grid' === $s['default_layout'] ? 'grid' : 'list';
		$lstyle = cmm_list_style( $s, 'compact' === $s['default_layout'] ? 'compact' : 'list' );
		$lines  = 'lines' === $lstyle || 'menu' === $lstyle; // No box of their own.
		$llook  = cmm_list_looks( $lstyle );
		$tip   = __( 'For all menus. On a single page it can be changed with the shortcode options (Settings → Shortcodes); that page then takes the settings of its view from here.', 'restaurant-menu-manager' );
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

		<input type="hidden" name="s[design]" value="<?php echo esc_attr( cmm_design() ); ?>">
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
		// A list: its preset (its style: the pictures' size, the gap, the box and the type left as Default) and its layout
		// (Default: the preset's). The types for admin-cart.js (applyType()): greyed at once when another is chosen.
		$tip_lp = __( 'Cards: each dish in a soft box. Lines: no box, a line between the dishes. Restaurant menu: name …… price, as on a printed menu. Compact: a small photo, close together. Its numbers show greyed in the fields below; a value of its own overrides it, Default: as the preset.', 'restaurant-menu-manager' );
		$tip_ll = __( 'Columns: the list in more columns. Empty or Default: as the preset (its numbers greyed); on a tablet or phone: as on the larger screen. The picture: Content of the cards → Photo.', 'restaurant-menu-manager' );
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

		<?php self::dish_content_card( $s ); // What the cards show and how: after the cards of the view (Grid: its columns and gap; List). ?>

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
								<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
									<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['dish_border_style'] ? 'solid' : $s['dish_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
								<?php endforeach; ?>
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

	/**
	 * Settings → Appearance → Dish cards → Content of the cards: what the cards
	 * show and how each part looks, in tabs (as the dish window's). The name,
	 * the description and the price as set here are the dish window's too,
	 * unless it has its own.
	 *
	 * @param array $s Settings.
	 */
	protected static function dish_content_card( $s ) {
		// The preset's type (a grid's preset, a list's style), greyed in the empty fields.
		$tpre  = cmm_dish_type_preset( $s );
		$tip   = __( 'What the dish cards show and how, for all menus: each part in its tab. What is off here is still in the dish window (Dish window → Content of the window). Empty: as now; on each screen, empty on a tablet or phone: as on the larger screen. The dish window takes the fonts and colours set here, unless it has its own. Photo: on a single page it can be changed with the shortcode options (Settings → Shortcodes). The look of the button: Basics → Buttons.', 'restaurant-menu-manager' );
		$tabs  = array(
			'photo'  => __( 'Photo', 'restaurant-menu-manager' ),
			'name'   => __( 'Name', 'restaurant-menu-manager' ),
			'price'  => __( 'Price', 'restaurant-menu-manager' ),
			'text'   => __( 'Text', 'restaurant-menu-manager' ),
			'button' => __( 'Button', 'restaurant-menu-manager' ),
		);
		$choice = static function ( $k, $label, $id = '' ) use ( $s ) {
			?>
			<label class="cmm-choice"><input type="checkbox"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?> name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php
		};
		$color = static function ( $k, $placeholder ) use ( $s ) {
			return static function () use ( $s, $k, $placeholder ) {
				?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[' . $k . ']', (string) $s[ $k ], $placeholder, 'Color', true ); ?>
				</div>
				<?php
			};
		};
		?>
		<div class="cmm-card cmm-dishcontent cmm-tilelabel cmm-dmcontent">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Content of the cards', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Content of the cards', 'restaurant-menu-manager' ); ?>" data-remember="cmm-dcc">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-dcc-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-dcc-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-photo" aria-labelledby="cmm-dcc-photo-tab">
				<?php $choice( 'show_images', __( 'Show the photo', 'restaurant-menu-manager' ), 'cmm-show-images' ); ?>
				<?php
				// As the dish window's photo: its proportions under its switch, only while it is shown; only for the grid
				// (the list's picture: List → Picture size). The two numbers on each screen; empty: 190 px high.
				$view  = 'grid' === $s['default_layout'] ? 'grid' : 'list';
				$pairs = cmm_dev_pairs( $s['grid_ratio_w'], $s['grid_ratio_h'] );
				$prev  = cmm_dish_preset( $s )['ratio']; // Empty: the preset's, greyed.
				$pdef  = implode( ':', $prev );
				$tip_r = __( 'The shape of the photos in the grid, width : height; the photo is cut to it (the text on the photo: the whole card). Empty: as the preset (its numbers greyed). Empty on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-dcc-photo-more"<?php echo empty( $s['show_images'] ) ? ' hidden' : ''; ?>>
					<?php // One row: a grid's proportions or a list's place and size, then the corners (both). ?>
					<div class="cmm-sizegrid cmm-sizegrid--4">
					<div class="cmm-dish-for cmm-contents" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
						<div class="cmm-field cmm-resp cmm-grid-ratio" data-def="<?php echo esc_attr( $pdef ); ?>">
							<div class="cmm-resp__head"><label for="cmm-grid-ratio-w"><?php echo esc_html( 'Aspect-ratio' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_r ); ?>" data-tip="<?php echo esc_attr( $tip_r ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><?php self::device_switch(); ?></div>
							<div class="cmm-resp__row">
								<?php self::ratio_inputs( 'grid_ratio', 'cmm-grid-ratio-w', $pairs, $prev, false ); ?>
							</div>
						</div>
					</div>
					<?php // A list: the picture's place and size (Default: the list preset's, its size greyed). ?>
					<div class="cmm-dish-for cmm-contents" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
						<p class="cmm-field"><label for="cmm-list-img-pos"><?php esc_html_e( 'Picture', 'restaurant-menu-manager' ); ?></label>
							<select id="cmm-list-img-pos" name="s[list_img_pos]">
								<option value="" <?php selected( '', (string) $s['list_img_pos'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
								<option value="left" <?php selected( 'left', (string) $s['list_img_pos'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
								<option value="right" <?php selected( 'right', (string) $s['list_img_pos'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
							</select>
						</p>
						<?php self::device_field( 'list_img', __( 'Picture size', 'restaurant-menu-manager' ), $s['list_img'], array( 'min' => 40, 'max' => 300, 'unit' => 'px', 'chain' => '', 'looks' => cmm_list_looks( cmm_list_style( $s, 'list' ) )['img'] ) ); ?>
					</div>
					<?php self::device_field( 'dish_img_radius', 'Border-radius', $s['dish_img_radius'], array( 'min' => 0, 'max' => 200, 'unit' => 'px', 'chain' => '', 'looks' => cmm_dish_img_radius_look( $s ) ) ); ?>
					</div>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dcc-name" aria-labelledby="cmm-dcc-name-tab" hidden>
				<?php // The preset's type greyed. ?>
				<?php self::type_grid( $s, 'name', $color( 'type_name_color', (string) $s['text_color'] ), $tpre ? $tpre['name'] : null ); ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-price" aria-labelledby="cmm-dcc-price-tab" hidden>
				<?php $choice( 'show_prices', __( 'Show the price', 'restaurant-menu-manager' ) ); ?>
				<?php // Where the price stands in a grid card (a list's: below). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
					<p class="cmm-field"><label for="cmm-grid-price"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-grid-price" name="s[grid_price]">
							<option value="name" <?php selected( 'name', $s['grid_price'] ); ?>><?php esc_html_e( 'Under the name', 'restaurant-menu-manager' ); ?></option>
							<option value="image" <?php selected( 'image', $s['grid_price'] ); ?>><?php esc_html_e( 'On the picture', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php // Where the price stands in a list card (Default: the list preset's, on the right). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
					<p class="cmm-field"><label for="cmm-list-price"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-list-price" name="s[list_price]">
							<option value="" <?php selected( '', (string) $s['list_price'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
							<option value="right" <?php selected( 'right', (string) $s['list_price'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
							<option value="name" <?php selected( 'name', (string) $s['list_price'] ); ?>><?php esc_html_e( 'Under the name', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php self::type_grid( $s, 'price', null, $tpre ? $tpre['price'] : null ); ?>
				<?php
				// The dots between the name and the price (as the dish window's): each screen its own switch, then their look.
				// Only a list can have them (the price on the right of the name); a grid has its price under the name.
				$ld_on  = cmm_list_leader( $s );
				$ld_def = '' === implode( '', array_map( 'strval', cmm_dev_values( $s['list_leader'] ) ) ); // Not chosen: Default, the preset's (admin-cart.js).
				$tip_ld = __( 'A dotted line from the name to the price, as in a restaurant menu: in a list with the price on the right. On each screen (the icons at the right choose the screen). Empty: dotted, 2px, the colour of the lines.', 'restaurant-menu-manager' );
				?>
				<div class="cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
					<div class="cmm-dmc-head cmm-dmc-ldhead"<?php echo $ld_def ? ' data-auto="1"' : ''; ?>>
						<span>
						<?php foreach ( self::devices() as $dev => $meta ) : ?>
							<label class="cmm-choice cmm-label-row cmm-dev-input cmm-card-ld-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[list_leader][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-card-ld" name="s[list_leader][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Dots between the name and the price', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $ld_on[ $dev ] ); ?>> <?php esc_html_e( 'Dots between the name and the price', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ld ); ?>" data-tip="<?php echo esc_attr( $tip_ld ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
						<?php endforeach; ?>
						</span>
						<span class="cmm-card__states"><?php self::device_switch(); ?></span>
					</div>
					<div class="cmm-sizegrid cmm-sizegrid--4 cmm-leader cmm-cardld-more"<?php echo $ld_on['d'] ? '' : ' hidden'; ?>>
						<p class="cmm-field"><label for="cmm-list-leader-style">Border-style</label>
							<select id="cmm-list-leader-style" name="s[list_leader_style]">
								<option value="" <?php selected( '', $s['list_leader_style'] ); ?>>dotted</option>
								<option value="dashed" <?php selected( 'dashed', $s['list_leader_style'] ); ?>>dashed</option>
								<option value="solid" <?php selected( 'solid', $s['list_leader_style'] ); ?>>solid</option>
							</select>
						</p>
						<p class="cmm-field"><label for="cmm-list-leader-width">Border-width</label>
							<span class="cmm-unitfield"><input type="number" id="cmm-list-leader-width" name="s[list_leader_width]" min="1" max="4" step="1" value="<?php echo esc_attr( (string) $s['list_leader_width'] ); ?>" placeholder="2" class="small-text"> px</span>
						</p>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span>Border-color</span></div>
							<?php self::color_pick( 's[list_leader_color]', (string) $s['list_leader_color'], cmm_line_color( $s ), __( 'Colour of the dots', 'restaurant-menu-manager' ), true ); ?>
						</div>
						<p class="cmm-field"><label for="cmm-list-leader-pos">Vertical-align</label>
							<select id="cmm-list-leader-pos" name="s[list_leader_pos]">
								<option value="" <?php selected( '', $s['list_leader_pos'] ); ?>>bottom</option>
								<option value="middle" <?php selected( 'middle', $s['list_leader_pos'] ); ?>>middle</option>
								<option value="top" <?php selected( 'top', $s['list_leader_pos'] ); ?>>top</option>
							</select>
						</p>
					</div>
				</div>
			</div>

			<div role="tabpanel" id="cmm-dcc-text" aria-labelledby="cmm-dcc-text-tab" hidden>
				<?php // The description and, beside it, how much of it the card shows (only while it is on). ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<?php $choice( 'show_desc', __( 'Description', 'restaurant-menu-manager' ), 'cmm-show-desc' ); ?>
					<p class="cmm-field cmm-desc-more"<?php echo empty( $s['show_desc'] ) ? ' hidden' : ''; ?>><label for="cmm-desc-lines" class="screen-reader-text"><?php esc_html_e( 'Description in the card', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-desc-lines" name="s[desc_lines]">
							<?php foreach ( array( 2, 3, 4, 5, 6 ) as $n ) : ?>
								<?php /* translators: %d: number of lines */ ?>
								<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $n, (int) $s['desc_lines'] ); ?>><?php echo esc_html( sprintf( _n( 'Shortened to %d line', 'Shortened to %d lines', $n, 'restaurant-menu-manager' ), $n ) ); ?></option>
							<?php endforeach; ?>
							<option value="0" <?php selected( 0, (int) $s['desc_lines'] ); ?>><?php esc_html_e( 'Whole description', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
				</div>
				<?php $choice( 'show_ingr', __( 'Ingredients', 'restaurant-menu-manager' ) ); ?>
				<?php // The allergens and, beside them, how the diets and allergens show (their icons: Filters → Icons); the same setting as in the window's Text tab. ?>
				<div class="cmm-dmc-cartrow cmm-choicerow">
					<?php $choice( 'show_allergens', __( 'Allergens', 'restaurant-menu-manager' ), 'cmm-show-allergens' ); ?>
					<p class="cmm-field cmm-allergens-more"<?php echo ! empty( $s['show_allergens'] ) ? '' : ' hidden'; ?>><label for="cmm-icon-cards" class="screen-reader-text"><?php esc_html_e( 'Diets and allergens on the cards', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-icon-cards" class="cmm-iconcards" name="s[icon_cards]">
							<?php foreach ( array( 'text' => __( 'Text only', 'restaurant-menu-manager' ), 'both' => __( 'Icon and text', 'restaurant-menu-manager' ), 'icon' => __( 'Icon only (the name as a tip)', 'restaurant-menu-manager' ) ) as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['icon_cards'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<?php $choice( 'show_diets', __( 'Diets', 'restaurant-menu-manager' ) ); ?>
				<?php // As the name and the price: the whole set; its colour the ingredients' and allergens' too. ?>
				<?php self::type_grid( $s, 'desc', $color( 'type_desc_color', (string) $s['muted_color'] ), $tpre ? $tpre['desc'] : null ); ?>
			</div>

			<div role="tabpanel" id="cmm-dcc-button" class="cmm-dcc-btnpanel" aria-labelledby="cmm-dcc-button-tab" hidden>
				<?php
				// As the dish window's Button tab, and what depends on what (admin-cart.js: syncCardBtn): without “Add” nothing
				// else (greyed); with the round “+” on the photo (the view chosen) no text button, so no − 1 +, “Cart” or width by it.
				$add_on  = ! empty( $s['show_add'] );
				$plus_on = ! empty( $s[ $view . '_plus' ] );
				$cart_on = ! empty( $s['cart_card_button'] );
				$tip_ci  = __( 'The icon of the cart on the website (Appearance → Cart → Icon: the standard cart or your own picture).', 'restaurant-menu-manager' );
				$tip_pl  = __( 'The round “+” takes the place of the “Add” button: then there is no quantity, no “Cart” button and no width by it (a dish without a photo shows “Add” alone).', 'restaurant-menu-manager' );
				?>
				<?php $choice( 'show_add', __( 'Button “Add” (to the cart)', 'restaurant-menu-manager' ), 'cmm-show-add' ); ?>
				<div class="cmm-dcc-dep cmm-dcc-addmore<?php echo $add_on ? '' : ' is-off'; ?>">
					<?php // “Add” as a round “+” on the photo: each view its own (the one chosen under Card view shown). ?>
					<div class="cmm-dish-for" data-view="grid"<?php echo 'grid' === $view ? '' : ' hidden'; ?>>
						<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[grid_plus]" value="1" <?php checked( ! empty( $s['grid_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
					</div>
					<div class="cmm-dish-for" data-view="list"<?php echo 'list' === $view ? '' : ' hidden'; ?>>
						<label class="cmm-choice cmm-label-row"><input type="checkbox" class="cmm-plus-on" name="s[list_plus]" value="1" <?php checked( ! empty( $s['list_plus'] ) ); ?>> <span><?php esc_html_e( 'Round “+” on the photo instead of the “Add” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pl ); ?>" data-tip="<?php echo esc_attr( $tip_pl ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
					</div>
					<div class="cmm-dcc-dep cmm-dcc-textadd<?php echo $plus_on ? ' is-off' : ''; ?>">
						<?php $choice( 'card_qty', __( 'Quantity (− 1 +) by “Add”', 'restaurant-menu-manager' ) ); ?>
						<?php // As the window's: the “Cart” button by “Add”, its icon beside it, greyed while it is off. ?>
						<div class="cmm-dmc-cartrow">
						<label class="cmm-choice"><input type="checkbox" class="cmm-cartcard" name="s[cart_card_button]" value="1" <?php checked( $cart_on ); ?>> <?php esc_html_e( 'A “Cart” button on the cards, by “Add”', 'restaurant-menu-manager' ); ?></label>
						<label class="cmm-choice cmm-label-row cmm-dmc-sub cmm-cardcart-sub<?php echo $cart_on ? '' : ' is-off'; ?>"><input type="checkbox" name="s[card_cart_icon]" value="1" <?php checked( ! empty( $s['card_cart_icon'] ) ); ?><?php echo $cart_on ? '' : ' tabindex="-1"'; ?>> <span><?php esc_html_e( 'An icon on the “Cart” button', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_ci ); ?>" data-tip="<?php echo esc_attr( $tip_ci ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span></label>
						</div>
					</div>
					<?php
					// One row of 4: the width of “Add” (by the quantity; “Cart” a row of its own; none with the round “+”),
					// its look and its texts (the round “+” stays as it is; a dish without a photo shows “Add”).
					$tip_add = __( 'The “Add” of the dish cards: the main button, or a text link with an arrow in the main button’s colour (in capitals, underlined; added: “✓ Added” in green). The round + on a photo stays as it is. The texts: empty – “Add” and “Added” in the language of the website; the dish window takes them unless it has its own. Colour when added: the text of “✓ Added”; empty – the main colour on the button, green on the link.', 'restaurant-menu-manager' );
					?>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<div class="cmm-dcc-dep cmm-dcc-textadd<?php echo $plus_on ? ' is-off' : ''; ?>">
							<?php self::device_field( 'card_btn_full', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_width_values( $s['card_btn_full'] ), array( 'choices' => cmm_btn_widths(), 'not_d' => array( 'auto' ), 'labels' => true, 'chain' => '' ) ); ?>
						</div>
						<p class="cmm-field"><label for="cmm-add-view" class="cmm-label-row"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_add ); ?>" data-tip="<?php echo esc_attr( $tip_add ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>
							<select id="cmm-add-view" name="s[add_view]">
								<option value="button" <?php selected( 'button', $s['add_view'] ); ?>><?php esc_html_e( 'Button', 'restaurant-menu-manager' ); ?></option>
								<option value="link" <?php selected( 'link', $s['add_view'] ); ?>><?php esc_html_e( 'Text with an arrow (ORDER →)', 'restaurant-menu-manager' ); ?></option>
							</select>
						</p>
						<p class="cmm-field"><label for="cmm-add-text"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></label>
							<input type="text" id="cmm-add-text" name="s[add_text]" value="<?php echo esc_attr( $s['add_text'] ); ?>" placeholder="<?php esc_attr_e( 'Add', 'restaurant-menu-manager' ); ?>" maxlength="40">
						</p>
						<p class="cmm-field"><label for="cmm-add-added-text"><?php esc_html_e( 'Text when added', 'restaurant-menu-manager' ); ?></label>
							<input type="text" id="cmm-add-added-text" name="s[add_added_text]" value="<?php echo esc_attr( $s['add_added_text'] ); ?>" placeholder="<?php esc_attr_e( 'Added', 'restaurant-menu-manager' ); ?>" maxlength="40">
						</p>
						<?php // The colour of “✓ Added” (the cards, the dish window, a complex menu's “Add the menu”); empty: as the look. ?>
						<div class="cmm-field">
							<div class="cmm-resp__head"><span><?php esc_html_e( 'Colour when added', 'restaurant-menu-manager' ); ?></span></div>
							<?php self::color_pick( 's[add_added_color]', (string) $s['add_added_color'], 'link' === $s['add_view'] ? '#2e7d32' : (string) $s['accent_color'], __( 'Colour when added', 'restaurant-menu-manager' ), true ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
