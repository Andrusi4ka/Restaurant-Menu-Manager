<?php
/**
 * Settings: the fields used in many places (per screen, fonts, colours,
 * frames, shadows, aspect-ratios, widths, ornaments).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Fields {

	/**
	 * Screens a setting can differ on: key => [ name, longer name, icon ].
	 *
	 * @return array
	 */
	protected static function devices() {
		return array(
			'd' => array( __( 'Computer', 'restaurant-menu-manager' ), __( 'Computer (wider than 1024 px)', 'restaurant-menu-manager' ), 'dashicons-desktop' ),
			't' => array( __( 'Tablet', 'restaurant-menu-manager' ), __( 'Tablet (up to 1024 px)', 'restaurant-menu-manager' ), 'dashicons-tablet' ),
			'm' => array( __( 'Phone', 'restaurant-menu-manager' ), __( 'Phone (up to 600 px)', 'restaurant-menu-manager' ), 'dashicons-smartphone' ),
		);
	}

	/**
	 * The computer / tablet / phone icons at the end of a field's label row:
	 * they choose which screen's value the field shows (admin-cart.js: all
	 * such fields switch together).
	 */
	protected static function device_switch() {
		?>
		<span class="cmm-devices" role="group" aria-label="<?php esc_attr_e( 'Screen', 'restaurant-menu-manager' ); ?>">
			<?php foreach ( self::devices() as $dev => $meta ) : ?>
				<button type="button" class="cmm-devices__btn<?php echo 'd' === $dev ? ' is-active' : ''; ?>" data-dev="<?php echo esc_attr( $dev ); ?>" aria-pressed="<?php echo 'd' === $dev ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $meta[1] ); ?>" aria-label="<?php echo esc_attr( $meta[1] ); ?>"><span class="dashicons <?php echo esc_attr( $meta[2] ); ?>" aria-hidden="true"></span></button>
			<?php endforeach; ?>
		</span>
		<?php
	}

	/**
	 * On / off on each screen as one checkbox, the screen icons to its right:
	 * it shows and sets the value of the screen chosen (admin-cart.js). A hidden
	 * field for each screen keeps '1' / '0'; tablet and phone '' = as the larger
	 * screen (a tick that equals the larger screen's goes back to that).
	 *
	 * @param string $key    Setting (an array d / t / m).
	 * @param string $id     Its id base.
	 * @param string $label  Text by the checkbox.
	 * @param array  $values d / t / m => '1' / '0' / ''.
	 * @param array  $args   tip; one: one value for every screen (no screen icons; the
	 *                       tablet and phone empty: as the computer).
	 */
	protected static function device_check( $key, $id, $label, $values, $args ) {
		$on  = '0' !== (string) ( isset( $values['d'] ) ? $values['d'] : '1' );
		$one = ! empty( $args['one'] );
		?>
		<div class="cmm-field cmm-resp cmm-resp--check"<?php echo $one ? ' data-one="1"' : ''; ?>>
			<div class="cmm-resp__head">
				<label class="cmm-choice"><input type="checkbox" class="cmm-resp__check" id="<?php echo esc_attr( $id ); ?>" <?php checked( $on ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php if ( ! empty( $args['tip'] ) ) : ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $args['tip'] ); ?>" data-tip="<?php echo esc_attr( $args['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				<?php endif; ?>
				<?php if ( ! $one ) : ?>
					<?php self::device_switch(); ?>
				<?php endif; ?>
			</div>
			<?php foreach ( array_keys( self::devices() ) as $dev ) : ?>
				<?php $val = $one || ! isset( $values[ $dev ] ) ? '' : (string) $values[ $dev ]; ?>
				<input type="hidden" id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( 's[' . $key . '][' . $dev . ']' ); ?>" value="<?php echo esc_attr( 'd' === $dev ? ( $on ? '1' : '0' ) : $val ); ?>">
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * A number (or a list) with its own value on each screen: the label, the
	 * screen icons, and the field of the screen chosen.
	 *
	 * @param string $key    Setting (an array d / t / m).
	 * @param string $label  Label.
	 * @param array  $values d / t / m => value.
	 * @param array  $args   min, max, step, unit, choices (a list instead of a number:
	 *                       values, or value => label with 'labels'), chain (may be
	 *                       empty: the computer's greyed value, then the larger
	 *                       screen's; a list: tablet and phone get “as the larger”),
	 *                       switch (false: the screen icons are elsewhere in its card,
	 *                       e.g. at the right of its title).
	 */
	protected static function device_field( $key, $label, $values, $args ) {
		$id     = 'cmm-' . str_replace( '_', '-', $key );
		$values = cmm_dev_values( $values );
		$chain  = isset( $args['chain'] );
		$step   = isset( $args['step'] ) ? $args['step'] : 1;
		if ( ! empty( $args['check'] ) ) {
			self::device_check( $key, $id, $label, $values, $args );
			return;
		}
		if ( ! empty( $args['choices'] ) && empty( $args['labels'] ) ) {
			$args['choices'] = array_combine( array_map( 'strval', $args['choices'] ), array_map( 'strval', $args['choices'] ) );
		}
		?>
		<div class="cmm-field cmm-resp<?php echo $chain ? ' cmm-resp--chain' : ''; ?>">
			<div class="cmm-resp__head">
				<label for="<?php echo esc_attr( $id ); ?>-d"><?php echo esc_html( $label ); ?></label>
				<?php if ( ! empty( $args['tip'] ) ) : ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $args['tip'] ); ?>" data-tip="<?php echo esc_attr( $args['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
				<?php endif; ?>
				<?php if ( ! isset( $args['switch'] ) || $args['switch'] ) : ?>
					<?php self::device_switch(); ?>
				<?php endif; ?>
			</div>
			<div class="cmm-resp__row">
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<?php
					$name = 's[' . $key . '][' . $dev . ']';
					$val  = isset( $values[ $dev ] ) ? $values[ $dev ] : '';
					$aria = $label . ' – ' . $meta[0];
					?>
					<?php if ( ! empty( $args['choices'] ) ) : ?>
						<select id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $aria ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
							<?php if ( $chain && 'd' !== $dev ) : ?>
								<?php // Its text: the larger screen's choice, greyed (admin-cart.js). ?>
								<option value="" class="cmm-resp__inherit" <?php selected( '', (string) $val ); ?>>↑</option>
							<?php endif; ?>
							<?php foreach ( $args['choices'] as $c => $text ) : ?>
								<?php
								if ( '' === (string) $c && $chain && 'd' !== $dev ) {
									continue; // Empty on a tablet / phone: as the larger screen.
								}
								if ( 'd' === $dev && ! empty( $args['not_d'] ) && in_array( (string) $c, $args['not_d'], true ) ) {
									continue; // Not on the computer (there: as Default).
								}
								?>
								<option value="<?php echo esc_attr( $c ); ?>" <?php selected( (string) $c, (string) $val ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="number" id="<?php echo esc_attr( $id . '-' . $dev ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $val ); ?>" min="<?php echo esc_attr( (string) $args['min'] ); ?>" max="<?php echo esc_attr( (string) $args['max'] ); ?>" step="<?php echo esc_attr( (string) $step ); ?>"<?php echo $chain && 'd' === $dev ? ' placeholder="' . esc_attr( $args['chain'] ) . '"' : ''; ?><?php echo isset( $args['looks'][ $dev ] ) ? ' data-look="' . esc_attr( (string) $args['looks'][ $dev ] ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $aria ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ! empty( $args['unit_select'] ) ) : ?>
					<?php // The unit chosen in the field (one for every screen). ?>
					<select class="cmm-resp__unitsel" name="<?php echo esc_attr( $args['unit_select'][0] ); ?>" aria-label="<?php echo esc_attr( $label . ' – ' . __( 'Unit', 'restaurant-menu-manager' ) ); ?>">
						<?php foreach ( $args['unit_select'][2] as $u ) : ?>
							<option value="<?php echo esc_attr( $u ); ?>" <?php selected( $u, '' !== $args['unit_select'][1] ? $args['unit_select'][1] : $args['unit_select'][2][0] ); ?>><?php echo esc_html( $u ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php elseif ( ! empty( $args['unit'] ) ) : ?>
					<span class="cmm-resp__unit" aria-hidden="true"><?php echo esc_html( $args['unit'] ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A font: a list (as the website, fonts on every computer, the chosen
	 * Google font), “Google Fonts…” opening a search in the whole catalogue
	 * (admin-colors.js), and “Own…” with a field for any font-family the
	 * website already loads.
	 *
	 * @param string $key   Settings key.
	 * @param string $label Its name.
	 * @param string $value Saved value (see cmm_font_stack()).
	 */
	protected static function font_field( $key, $label, $value ) {
		$id     = 'cmm-' . str_replace( '_', '-', $key );
		$value  = (string) $value;
		$preset = cmm_font_preset( $value );
		$google = cmm_google_font( $value );
		$own    = ! $preset && ! $google && '' !== cmm_font_stack( $value );
		?>
		<div class="cmm-field cmm-fontpick">
			<div class="cmm-resp__head"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></div>
			<select id="<?php echo esc_attr( $id ); ?>" class="cmm-fontpick__list" name="s[<?php echo esc_attr( $key ); ?>]">
				<option value="inherit" data-stack="" <?php selected( ! $preset && ! $google && ! $own ); ?>><?php esc_html_e( 'As on the website', 'restaurant-menu-manager' ); ?></option>
				<optgroup label="<?php esc_attr_e( 'On every computer', 'restaurant-menu-manager' ); ?>">
					<?php foreach ( cmm_fonts() as $k => $f ) : ?>
						<option value="<?php echo esc_attr( 'f:' . $k ); ?>" data-stack="<?php echo esc_attr( $f[1] ); ?>" <?php selected( 'f:' . $k, $value ); ?>><?php echo esc_html( $f[0] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
				<optgroup class="cmm-fontpick__gchosen" label="Google Fonts">
					<?php if ( $google ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" data-stack="<?php echo esc_attr( cmm_font_stack( $value ) ); ?>" data-gparam="<?php echo esc_attr( cmm_google_family_param( $google ) ); ?>" selected><?php echo esc_html( $google[0] ); ?></option>
					<?php endif; ?>
					<option value="__google"><?php esc_html_e( 'Choose from Google Fonts…', 'restaurant-menu-manager' ); ?></option>
				</optgroup>
				<option value="__own" <?php selected( $own ); ?>><?php esc_html_e( 'Own…', 'restaurant-menu-manager' ); ?></option>
			</select>
			<div class="cmm-gfonts" hidden>
				<div class="cmm-gfonts__bar">
					<input type="search" class="cmm-gfonts__q" placeholder="<?php esc_attr_e( 'Search by name…', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search by name…', 'restaurant-menu-manager' ); ?>">
					<button type="button" class="cmm-gfonts__close" aria-label="<?php esc_attr_e( 'Close', 'restaurant-menu-manager' ); ?>">×</button>
				</div>
				<div class="cmm-gfonts__list" aria-label="Google Fonts"></div>
				<?php /* translators: %d: number of fonts. */ ?>
				<p class="cmm-gfonts__count" data-text="<?php esc_attr_e( 'Fonts found: %d', 'restaurant-menu-manager' ); ?>"></p>
			</div>
			<input type="text" class="cmm-fontpick__own" name="s[<?php echo esc_attr( $key ); ?>_own]" value="<?php echo esc_attr( $own ? $value : '' ); ?>" placeholder="&quot;Font name&quot;, sans-serif" aria-label="<?php echo esc_attr( $label . ' – ' . __( 'Own…', 'restaurant-menu-manager' ) ); ?>"<?php echo $own ? '' : ' hidden'; ?>>
		</div>
		<?php
	}

	/**
	 * What an empty field shows greyed on each screen: the value set further up the chain ($own, a larger screen's
	 * too), else $look's.
	 *
	 * @param mixed $own  The values it takes after (d / t / m).
	 * @param array $look The look's (d / t / m).
	 * @return array d / t / m.
	 */
	protected static function look_values( $own, $look ) {
		return array_map(
			static function ( $p ) {
				return $p[0];
			},
			cmm_dev_chain_look( $own, $look )
		);
	}

	/**
	 * The typography of a text (cmm_type_elements()): font, size, weight,
	 * transform, line height – on each screen. Empty: as now.
	 *
	 * @param array  $s  Settings.
	 * @param string $el Element.
	 */
	protected static function type_grid( $s, $el, $more = null, $preset = null ) {
		// A preset (the dish cards in a grid): its numbers greyed in the empty fields, its lists' empty choice “Default”.
		$as_now = 'Default'; // Empty: the preset's or as now (one name everywhere).
		$looks  = static function ( $prop ) use ( $preset ) {
			return $preset && isset( $preset[ $prop ] ) ? array( 'looks' => $preset[ $prop ] ) : array();
		};
		$k      = 'type_' . $el . '_';
		$id     = 'cmm-type-' . $el . '-font';
		?>
		<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">
			<div class="cmm-field">
				<div class="cmm-resp__head"><label for="<?php echo esc_attr( $id ); ?>">Font-family</label></div>
				<select id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $k . 'font' ); ?>]">
					<option value="" <?php selected( '', (string) $s[ $k . 'font' ] ); ?>><?php echo esc_html( $as_now ); ?></option>
					<option value="main" <?php selected( 'main', (string) $s[ $k . 'font' ] ); ?>><?php esc_html_e( 'Main font', 'restaurant-menu-manager' ); ?></option>
					<option value="heading" <?php selected( 'heading', (string) $s[ $k . 'font' ] ); ?>><?php esc_html_e( 'Headings font', 'restaurant-menu-manager' ); ?></option>
				</select>
			</div>
			<?php self::device_field( $k . 'size', 'Font-size', $s[ $k . 'size' ], array( 'min' => 8, 'max' => 80, 'unit' => 'px', 'chain' => '' ) + $looks( 'size' ) ); ?>
			<?php self::device_field( $k . 'weight', 'Font-weight', $s[ $k . 'weight' ], array( 'choices' => array( '' => $as_now, '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'transform', 'Text-transform', $s[ $k . 'transform' ], array( 'choices' => array( '' => $as_now, 'none' => 'none', 'uppercase' => 'uppercase', 'capitalize' => 'capitalize' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'style', 'Font-style', $s[ $k . 'style' ], array( 'choices' => array( '' => $as_now, 'normal' => 'normal', 'italic' => 'italic' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'line', 'Line-height', $s[ $k . 'line' ], array( 'min' => 0.8, 'max' => 3, 'step' => 0.05, 'chain' => '' ) + $looks( 'line' ) ); ?>
			<?php if ( 'price' === $el ) : ?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[type_price_color]', (string) $s['type_price_color'], (string) $s['accent_color'], 'color', true ); ?>
				</div>
			<?php elseif ( 'fxprice' === $el ) : // Empty: as the price on the dish cards. ?>
				<div class="cmm-field"><div class="cmm-resp__head"><span>Color</span></div>
					<?php self::color_pick( 's[type_fxprice_color]', (string) $s['type_fxprice_color'], '' !== (string) $s['type_price_color'] ? (string) $s['type_price_color'] : (string) $s['accent_color'], 'color', true ); ?>
				</div>
			<?php endif; ?>
			<?php
			if ( $more ) {
				$more(); // More fields of the part in the same grid (e.g. its place and colour).
			}
			?>
		</div>
		<?php
	}

	/**
	 * normal / hover / active: which state's values the fields show
	 * (admin-cart.js: all such switches together, as the screen icons).
	 */
	protected static function state_switch( $states = array( 'normal', 'hover', 'active' ), $group = '' ) {
		?>
		<span class="cmm-states" role="group" aria-label="<?php esc_attr_e( 'State', 'restaurant-menu-manager' ); ?>"<?php echo $group ? ' data-group="' . esc_attr( $group ) . '"' : ''; ?>>
			<?php foreach ( $states as $st ) : ?>
				<button type="button" class="cmm-states__btn<?php echo 'normal' === $st ? ' is-active' : ''; ?>" data-state="<?php echo esc_attr( $st ); ?>" aria-pressed="<?php echo 'normal' === $st ? 'true' : 'false'; ?>"><?php echo esc_html( $st ); ?></button>
			<?php endforeach; ?>
		</span>
		<?php
	}

	/**
	 * A colour field. $empty: the field may stay empty (“as normal” / “as the
	 * layout”): it shows $default then, and its Default button empties it.
	 *
	 * @param string $name    Field name.
	 * @param string $value   Saved colour ('' = none).
	 * @param string $default Colour shown when empty; what Default goes back to.
	 * @param string $label   Its name.
	 * @param bool   $empty   May be empty.
	 */
	protected static function color_pick( $name, $value, $default, $label, $empty = false ) {
		$show = '' !== (string) $value ? (string) $value : $default;
		?>
		<span class="cmm-color-pick" data-default="<?php echo esc_attr( $default ); ?>"<?php echo $empty ? ' data-empty="1"' : ''; ?>>
			<input type="hidden" class="cmm-color-pick__value" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
			<button type="button" class="cmm-color-pick__swatch" aria-label="<?php echo esc_attr( $label ); ?>"><span class="cmm-color-pick__chip" aria-hidden="true" style="background-color:<?php echo esc_attr( $show ); ?>"></span></button>
		</span>
		<?php
	}

	/**
	 * Groups of the box of the menu pictures (frame_field()): setting, largest
	 * number, what an empty computer value means, its places, names.
	 *
	 * @param array $s Settings.
	 * @return array group => definition.
	 */
	protected static function frame_groups( $s, $p = 'menus' ) {
		$sides = array( __( 'Top', 'restaurant-menu-manager' ), __( 'Right', 'restaurant-menu-manager' ), __( 'Bottom', 'restaurant-menu-manager' ), __( 'Left', 'restaurant-menu-manager' ) );
		$both  = array( __( 'The sides are set together: click to set each on its own', 'restaurant-menu-manager' ), __( 'Each side on its own: click to set them together', 'restaurant-menu-manager' ) );
		return array(
			'margin'  => array( 'key' => $p . '_margin', 'max' => cmm_box_max(), 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Margin', 'titles' => $both ),
			'border'  => array( 'key' => $p . '_border', 'max' => cmm_box_max(), 'empty' => '0', 'units' => false, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Border', 'titles' => $both ),
			'padding' => array( 'key' => $p . '_padding', 'max' => cmm_box_max(), 'empty' => '0', 'units' => true, 'places' => array( 'top', 'right', 'bottom', 'left' ), 'names' => $sides, 'what' => 'Padding', 'titles' => $both ),
			'radius'  => array(
				'key'    => $p . '_radius',
				'max'    => cmm_radius_max(),
				'empty'  => '0',
				'units'  => true,
				'places' => array( 'tl', 'tr', 'br', 'bl' ),
				'names'  => array( __( 'Top left', 'restaurant-menu-manager' ), __( 'Top right', 'restaurant-menu-manager' ), __( 'Bottom right', 'restaurant-menu-manager' ), __( 'Bottom left', 'restaurant-menu-manager' ) ),
				'what'   => 'Border-radius',
				'titles' => array( __( 'The corners are set together: click to set each on its own', 'restaurant-menu-manager' ), __( 'Each corner on its own: click to set them together', 'restaurant-menu-manager' ) ),
			),
		);
	}

	/**
	 * One number of the box: its field on each screen and its unit.
	 *
	 * @param string $g   Group.
	 * @param array  $grp Its definition.
	 * @param int    $i   Place.
	 * @param array  $s   Settings.
	 */
	protected static function frame_part( $g, $grp, $i, $s, $stated = array( 'border', 'radius' ) ) {
		$place  = $grp['places'][ $i ];
		$unit   = $grp['units'] ? cmm_box_units( $s[ $grp['key'] . '_unit' ] )[ $i ] : 'px';
		$max    = '%' === $unit ? 50 : $grp['max'];
		// The frame and the corners have a value for each state (hover, active: empty = see the tooltips).
		$states = in_array( $g, $stated, true ) ? array( 'normal', 'hover', 'active' ) : array( 'normal' );
		?>
		<span class="cmm-bm__part cmm-bm__part--<?php echo esc_attr( $place ); ?>" title="<?php echo esc_attr( $grp['what'] . ' – ' . $grp['names'][ $i ] ); ?>">
			<?php if ( 'radius' === $g ) : ?>
				<span class="cmm-quad__ico cmm-quad__ico--<?php echo esc_attr( $place ); ?>" aria-hidden="true"></span>
			<?php endif; ?>
			<?php foreach ( $states as $st ) : ?>
				<?php
				$key = $grp['key'] . ( 'normal' === $st ? '' : '_' . $st );
				if ( 'radius' === $g ) {
					$box = cmm_box_clamp( cmm_box_value( $s[ $key ], cmm_radius_max() ), cmm_box_units( $s[ $grp['key'] . '_unit' ] ), 50 ); // Empty: greyed, as it looks (the pictures: Basics' corners).
				} else {
					$box = cmm_box_value( $s[ $key ], $grp['max'] );
				}
				?>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<input type="number" id="<?php echo esc_attr( 'cmm-' . str_replace( '_', '-', $key ) . '-' . $dev . '-' . $i ); ?>" class="cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>" data-state="<?php echo esc_attr( $st ); ?>" data-group="<?php echo esc_attr( $g ); ?>" data-part="<?php echo (int) $i; ?>" name="s[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $dev ); ?>][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( (string) $box[ $dev ][ $i ] ); ?>" min="0" max="<?php echo (int) $max; ?>" data-px-max="<?php echo (int) $grp['max']; ?>" step="1"<?php echo 'd' === $dev ? ' placeholder="' . esc_attr( isset( $grp['ph'] ) ? (string) $grp['ph'][ $i ] : $grp['empty'] ) . '"' : ''; ?><?php echo 'd' !== $dev && isset( $grp['dev'] ) ? ' data-look="' . esc_attr( (string) $grp['dev'][ $dev ][ $i ] ) . '"' : ''; ?><?php echo 'd' === $dev && 'normal' === $st ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr( $grp['what'] . ' – ' . $grp['names'][ $i ] . ' – ' . $meta[0] . ( 'normal' === $st ? '' : ' – ' . $st ) ); ?>">
				<?php endforeach; ?>
			<?php endforeach; ?>
			<?php if ( $grp['units'] ) : ?>
				<?php // px or %, one above the other by the number (as in WP Banner); the same for every state. ?>
				<span class="cmm-bm__uswitch" role="group" aria-label="<?php echo esc_attr( __( 'Unit', 'restaurant-menu-manager' ) . ' – ' . $grp['what'] . ' – ' . $grp['names'][ $i ] ); ?>">
					<?php foreach ( array( 'px', '%' ) as $u ) : ?>
						<button type="button" data-unit="<?php echo esc_attr( $u ); ?>" aria-pressed="<?php echo $u === $unit ? 'true' : 'false'; ?>"><?php echo esc_html( $u ); ?></button>
					<?php endforeach; ?>
				</span>
				<input type="hidden" class="cmm-bm__uval" data-group="<?php echo esc_attr( $g ); ?>" data-part="<?php echo (int) $i; ?>" name="s[<?php echo esc_attr( $grp['key'] ); ?>_unit][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( $unit ); ?>">
			<?php else : ?>
				<span class="cmm-bm__unit" aria-hidden="true">px</span>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * The link of a group (the four set together) and its hidden value.
	 *
	 * @param string $g    Group.
	 * @param array  $grp  Its definition.
	 * @param array  $s    Settings.
	 * @param string $text Its name by the icon ('': the icon only).
	 */
	protected static function frame_link( $g, $grp, $s, $text ) {
		$linked = ! empty( $s[ $grp['key'] . '_link' ] );
		?>
		<button type="button" class="cmm-quad__link<?php echo '' !== $text ? '' : ' cmm-quad__link--icon'; ?>" data-group="<?php echo esc_attr( $g ); ?>" data-titles="<?php echo esc_attr( wp_json_encode( $grp['titles'] ) ); ?>" aria-pressed="<?php echo $linked ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $grp['titles'][ $linked ? 0 : 1 ] ); ?>" aria-label="<?php echo esc_attr( $grp['what'] . ': ' . $grp['titles'][ $linked ? 0 : 1 ] ); ?>"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php echo '' !== $text ? ' ' . esc_html( $text ) : ''; ?></button>
		<input type="hidden" class="cmm-quad__linked" data-group="<?php echo esc_attr( $g ); ?>" name="s[<?php echo esc_attr( $grp['key'] ); ?>_link]" value="<?php echo $linked ? '1' : '0'; ?>">
		<?php
	}

	/**
	 * The menu pictures' box on each screen, as in WP Banner: the outer space,
	 * in it the frame (its sides by the sides, the corners at its corners,
	 * px or %), in it the inner space, the picture in the middle. Each with
	 * its link (the four set together). The frame is drawn as it is.
	 * Tablet and phone empty: the larger screen's (greyed, admin-cart.js).
	 *
	 * @param array $s Settings.
	 */
	protected static function frame_field( $s, $p = 'menus' ) {
		$gr     = self::frame_groups( $s, $p );
		$stated = 'menus' === $p ? array( 'border', 'radius' ) : array();
		if ( 'menus' === $p ) {
			// The pictures as they look (classic.css): the menu (category) pictures their preset's numbers (greyed).
			foreach ( cmm_menus_preset( $s )['look'] as $g => $nums ) {
				$gr[ $g ]['ph'] = $nums;
			}
		}
		if ( 'menus' !== $p ) {
			// Empty on the computer: the look's / as now (its numbers greyed).
			$look = in_array( $p, array( 'btn1', 'btn2' ), true ) ? cmm_button_look( $s ) : ( 'tabs' === $p ? cmm_tab_style( $s ) : ( in_array( $p, array( 'chips', 'filt' ), true ) ? cmm_tab_style( cmm_chips_view( $s, $p ) ) : ( 'dish' === $p ? cmm_dish_looks( $s )[ self::dish_look_key( $s ) ] : ( 'dm' === $p ? cmm_dm_looks( $s )[ cmm_dm_layout( $s ) ] : ( 'fx' === $p ? cmm_fx_looks( $s )[ cmm_fx_layout( $s ) ] : ( in_array( $p, array( 'catimg', 'fxcatimg' ), true ) ? cmm_catimg_look( $s ) : ( 'menuimg' === $p ? cmm_menuimg_look( $s ) : ( 'fxcatbox' === $p ? cmm_fxcat_look( $s )['catbox'] : ( 'catbox' === $p ? cmm_catbox_look() : ( 'menubox' === $p ? cmm_menubox_look() : ( 'cartv' === $p ? cmm_cartv_look() : cmm_search_look() ) ) ) ) ) ) ) ) ) ) );
			foreach ( $gr as $g => $grp ) {
				if ( isset( $look[ $g ]['d'] ) ) { // Its own number on each screen (a complex menu's sheet).
					$gr[ $g ]['ph']  = $look[ $g ]['d'];
					$gr[ $g ]['dev'] = $look[ $g ];
				} else {
					$gr[ $g ]['ph'] = $look[ $g ];
				}
			}
		}
		?>
		<?php $margin = ! in_array( $p, array( 'btn1', 'btn2' ), true ); // A button: no space around it here. ?>
		<div class="cmm-field cmm-resp cmm-boxfield" data-prefix="<?php echo esc_attr( $p ); ?>" data-stated="<?php echo esc_attr( implode( ' ', $stated ) ); ?>">
			<div class="cmm-resp__head">
				<label for="cmm-<?php echo esc_attr( $p . ( $margin ? '-margin' : '-border' ) ); ?>-d-0" class="screen-reader-text"><?php esc_html_e( 'Screen', 'restaurant-menu-manager' ); ?></label>
				<?php self::device_switch(); ?>
			</div>
			<div class="cmm-bm<?php echo $margin ? '' : ' cmm-bm--nomargin'; ?>">
				<div class="cmm-bm__layer cmm-bm__layer--margin">
					<?php if ( $margin ) : ?>
					<div class="cmm-bm__head"><span class="cmm-bm__label"><?php echo esc_html( $gr['margin']['what'] ); ?></span></div>
					<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'margin', $gr['margin'], $i, $s, $stated ); } ?>
					<?php endif; ?>
					<div class="cmm-bm__layer cmm-bm__layer--border">
						<span class="cmm-bm__frame" aria-hidden="true"></span>
						<div class="cmm-bm__head">
							<span class="cmm-bm__label"><?php echo esc_html( $gr['border']['what'] ); ?></span>
						</div>
						<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'border', $gr['border'], $i, $s, $stated ); self::frame_part( 'radius', $gr['radius'], $i, $s, $stated ); } ?>
						<div class="cmm-bm__layer cmm-bm__layer--padding">
							<div class="cmm-bm__head"><span class="cmm-bm__label"><?php echo esc_html( $gr['padding']['what'] ); ?></span></div>
							<?php foreach ( array( 0, 1, 2, 3 ) as $i ) { self::frame_part( 'padding', $gr['padding'], $i, $s, $stated ); } ?>
							<span class="cmm-bm__pic" aria-hidden="true"><span class="dashicons dashicons-format-image"></span></span>
						</div>
					</div>
				</div>
			</div>
			<?php // The links (the four set together) under the box, from the outside in. ?>
			<div class="cmm-bm__links" role="group" aria-label="<?php esc_attr_e( 'Set the four together', 'restaurant-menu-manager' ); ?>">
				<?php foreach ( $margin ? array( 'margin', 'border', 'radius', 'padding' ) : array( 'border', 'radius', 'padding' ) as $g ) { self::frame_link( $g, $gr[ $g ], $s, $gr[ $g ]['what'] ); } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The fields of a shadow card ($p: 'menus' the pictures, 'tabs' the tabs):
	 * normal: on / off, the numbers, the colour; hover / active: as normal,
	 * its own (empty numbers: normal's) or none.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix.
	 */
	protected static function shadow_fields( $s, $p, $states = array( 'hover', 'active' ), $group = '', $head = null ) {
		$grp = $group ? ' data-group="' . esc_attr( $group ) . '"' : '';
		$id_p   = 'cmm-' . $p . '-shadow';
		$fields = array(
			'x'      => array( 'Offset-x (px)', -50, 50 ),
			'y'      => array( 'Offset-y (px)', -50, 50 ),
			'blur'   => array( 'Blur (px)', 0, 100 ),
			'spread' => array( 'Spread (px)', -30, 30 ),
		);
		?>
		<div class="cmm-shadowset">
			<?php if ( $head ) : // The card's title: the switch, the tip, the states on the right. ?>
				<h3 class="cmm-label-row"><label class="cmm-boxswitch cmm-stateonly" data-state="normal"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>><input type="checkbox" id="<?php echo esc_attr( $id_p ); ?>" class="cmm-shadow-on" name="s[<?php echo esc_attr( $p ); ?>_shadow]" value="1" <?php checked( ! empty( $s[ $p . '_shadow' ] ) ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
					<?php
					// hover / active: the switch of that state; on: a shadow (empty numbers: normal's), off: none. Not set yet: as normal.
					foreach ( $states as $st ) :
						$mode = (string) $s[ $p . '_shadow_mode_' . $st ];
						$on   = 'own' === $mode || ( '' === $mode && ! empty( $s[ $p . '_shadow' ] ) );
						?>
						<label class="cmm-boxswitch cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> hidden><input type="checkbox" class="cmm-shadow-state" data-for="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" <?php checked( $on ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
					<?php endforeach; ?>
					<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $head['tip'] ); ?>" data-tip="<?php echo esc_attr( $head['tip'] ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><?php if ( is_array( $head['switch'] ) ) : ?><span class="cmm-card__states"><?php call_user_func_array( array( __CLASS__, 'state_switch' ), $head['switch'] ); ?></span><?php endif; ?></h3>
			<?php endif; ?>
			<div class="cmm-stateonly" data-state="normal"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php if ( ! $head ) : ?>
				<label class="cmm-choice"><input type="checkbox" id="<?php echo esc_attr( $id_p ); ?>" class="cmm-shadow-on" name="s[<?php echo esc_attr( $p ); ?>_shadow]" value="1" <?php checked( ! empty( $s[ $p . '_shadow' ] ) ); ?>> <?php echo esc_html( 'Box-shadow' ); ?></label>
				<?php endif; ?>
				<div class="cmm-shadowset__more"<?php echo empty( $s[ $p . '_shadow' ] ) ? ' hidden' : ''; ?>>
					<div class="cmm-shadowset__nums">
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo intval( $s[ $p . '_shadow_' . $k ] ); ?>">
							</p>
						<?php endforeach; ?>
						<div class="cmm-field cmm-shadowset__num">
							<label><?php echo esc_html( 'Color' ); ?></label>
							<?php self::color_pick( 's[' . $p . '_shadow_color]', cmm_shadow_color( $s, $p ), 'rgba(0,0,0,0.1)', 'color' ); ?>
						</div>
					</div>
				</div>
			</div>
			<?php foreach ( $states as $st ) : ?>
				<?php
				$mode = (string) $s[ $p . '_shadow_mode_' . $st ];
				$own  = 'own' === $mode || ( $head && '' === $mode && ! empty( $s[ $p . '_shadow' ] ) );
				?>
				<div class="cmm-stateonly" data-state="<?php echo esc_attr( $st ); ?>"<?php echo $grp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> hidden>
					<?php if ( $head ) : // The switch in the title sets it (admin-cart.js). ?>
						<input type="hidden" id="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" class="cmm-shadow-modeval" name="s[<?php echo esc_attr( $p . '_shadow_mode_' . $st ); ?>]" value="<?php echo esc_attr( $mode ); ?>">
					<?php else : ?>
					<p class="cmm-field"><label for="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>">Box-shadow</label>
						<select id="<?php echo esc_attr( $id_p . '-mode-' . $st ); ?>" class="cmm-shadow-mode" name="s[<?php echo esc_attr( $p . '_shadow_mode_' . $st ); ?>]">
							<option value="" <?php selected( '', $mode ); ?>><?php esc_html_e( 'As normal', 'restaurant-menu-manager' ); ?></option>
							<option value="own" <?php selected( 'own', $mode ); ?>><?php esc_html_e( 'Own', 'restaurant-menu-manager' ); ?></option>
							<option value="none" <?php selected( 'none', $mode ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
						</select>
					</p>
					<?php endif; ?>
					<div class="cmm-shadowset__nums cmm-shadow-own"<?php echo $own ? '' : ' hidden'; ?>>
						<?php foreach ( $fields as $k => $fd ) : ?>
							<?php $id = $id_p . '-' . $k . '-' . $st; ?>
							<p class="cmm-field cmm-shadowset__num"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $fd[0] ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>" name="s[<?php echo esc_attr( $p . '_shadow_' . $k . '_' . $st ); ?>]" min="<?php echo (int) $fd[1]; ?>" max="<?php echo (int) $fd[2]; ?>" step="1" value="<?php echo esc_attr( (string) $s[ $p . '_shadow_' . $k . '_' . $st ] ); ?>" placeholder="<?php echo intval( $s[ $p . '_shadow_' . $k ] ); ?>">
							</p>
						<?php endforeach; ?>
						<div class="cmm-field cmm-shadowset__num">
							<label><?php echo esc_html( 'Color' ); ?></label>
							<?php self::color_pick( 's[' . $p . '_shadow_color_' . $st . ']', (string) $s[ $p . '_shadow_color_' . $st ], cmm_shadow_color( $s, $p ), 'color', true ); ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * The width : height inputs of an own aspect-ratio, one pair for each
	 * screen ({key}_w / {key}_h); an empty screen shows the larger one's.
	 *
	 * @param string $key   Setting, e.g. grid_ratio.
	 * @param string $id    Id of the computer's width (for its label).
	 * @param array  $pairs Width and height on each screen.
	 * @param array  $prev  Shown in the computer's empty fields.
	 * @param bool   $whole Placeholders as whole numbers.
	 */
	protected static function ratio_inputs( $key, $id, $pairs, $prev, $whole = true ) {
		foreach ( self::devices() as $dev => $meta ) {
			$ph = $whole ? array( (int) $prev[0], (int) $prev[1] ) : array( (string) $prev[0], (string) $prev[1] );
			?>
			<span class="cmm-ratio-own__inputs cmm-dev-input" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="number"<?php echo 'd' === $dev ? ' id="' . esc_attr( $id ) . '"' : ''; ?> name="s[<?php echo esc_attr( $key ); ?>_w][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][0] ); ?>" placeholder="<?php echo esc_attr( (string) $ph[0] ); ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Width', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"> <b aria-hidden="true">:</b> <input type="number" name="s[<?php echo esc_attr( $key ); ?>_h][<?php echo esc_attr( $dev ); ?>]" min="1" max="50" step="1" value="<?php echo esc_attr( (string) $pairs[ $dev ][1] ); ?>" placeholder="<?php echo esc_attr( (string) $ph[1] ); ?>" class="small-text" aria-label="<?php echo esc_attr( __( 'Height', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>"></span>
			<?php
			if ( '' !== $pairs[ $dev ][0] ) {
				$prev = $pairs[ $dev ];
			}
		}
	}

	/**
	 * A width on each screen and its unit (px or %), empty: the whole column.
	 *
	 * @param array  $s Settings.
	 * @param string $p catimg | catdesc.
	 */
	protected static function width_fields( $s, $p, $looks = null ) {
		// One field: the number, its unit (px | %) chosen in it at the right.
		self::device_field( $p . '_width', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_values( $s[ $p . '_width' ] ), array( 'min' => 0, 'max' => 3000, 'chain' => '', 'tip' => __( 'Empty: the whole column. In % of the column or in px; never wider than the column.', 'restaurant-menu-manager' ), 'unit_select' => array( 's[' . $p . '_width_unit]', (string) $s[ $p . '_width_unit' ], array( 'px', '%' ) ) ) + ( $looks ? array( 'looks' => $looks ) : array() ) );
	}

	/**
	 * The ornament over a name or under it (its switch, kind, text, colour, lines, diamond, number,
	 * picture on each screen): the categories' name, the menu's name (Appearance → Menu).
	 *
	 * @param array  $s      Settings.
	 * @param string $pre    Its keys: cattitle | menutitle (…_orn_…, …_ornament…).
	 * @param bool   $number The kind “number” (the categories' number) offered.
	 */
	protected static function ornament_fields( $s, $pre, $number = true ) {
		$aligns = array( 'left' => __( 'Left', 'restaurant-menu-manager' ), 'center' => __( 'Centre', 'restaurant-menu-manager' ), 'right' => __( 'Right', 'restaurant-menu-manager' ) );
		// The ornament over the name: its switch (as the shadow's), then its kind (a number, a diamond or its own picture), its text and
		// colour, then the lines, the diamond, the number and the picture on each screen; off: none (the ones set are kept).
		// The fields of one kind only while it is chosen (admin-cart.js).
		$orn_on   = '' === (string) $s[ $pre . '_orn_on' ] ? '' !== (string) $s[ $pre . '_ornament' ] : ! empty( $s[ $pre . '_orn_on' ] );
		$orn_kind = in_array( $s[ $pre . '_ornament' ], array( 'diamond', 'line', 'image' ), true ) ? $s[ $pre . '_ornament' ] : ( $number ? 'number' : 'diamond' );
		$orn_img  = (int) $s[ $pre . '_orn_img' ];
		$orn_url  = $orn_img ? wp_get_attachment_image_url( $orn_img, 'medium' ) : '';
		$tip      = __( 'Over the name or under it: its number between two lines (◆ N° 01 ◆), a diamond between them (◆), just a line or your own picture (a flourish, a leaf…).', 'restaurant-menu-manager' );
		$lim      = cmm_orn_limits();
		$orn_num  = static function ( $k, $label, $tip = '' ) use ( $s, $pre, $lim ) {
			self::device_field( $pre . '_orn_' . $k, $label, cmm_dev_values( $s[ $pre . '_orn_' . $k ] ), array( 'min' => $lim[ $k ][0], 'max' => $lim[ $k ][1], 'unit' => $lim[ $k ][4], 'chain' => (string) $lim[ $k ][2], 'tip' => $tip ) );
		};
		$for      = static function ( $kinds ) use ( $orn_kind ) {
			echo '<div class="cmm-orn-for" data-orn="' . esc_attr( $kinds ) . '"' . ( in_array( $orn_kind, explode( ' ', $kinds ), true ) ? '' : ' hidden' ) . '>';
		};
		?>
		<div class="cmm-ct-orn">
			<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s[<?php echo esc_attr( $pre ); ?>_orn_on]" value="0"><input type="checkbox" class="cmm-orn-on" name="s[<?php echo esc_attr( $pre ); ?>_orn_on]" value="1" <?php checked( $orn_on ); ?>> <?php esc_html_e( 'Ornament', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-orn__more"<?php echo $orn_on ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-orn-pos"><?php esc_html_e( 'Placement', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-orn-pos" name="s[<?php echo esc_attr( $pre ); ?>_orn_pos]">
							<option value="" <?php selected( '', (string) $s[ $pre . '_orn_pos' ] ); ?>><?php esc_html_e( 'Above the name', 'restaurant-menu-manager' ); ?></option>
							<option value="below" <?php selected( 'below', (string) $s[ $pre . '_orn_pos' ] ); ?>><?php esc_html_e( 'Below the name', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-ornament"><?php esc_html_e( 'Kind of ornament', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-ornament" class="cmm-orn-kind" name="s[<?php echo esc_attr( $pre ); ?>_ornament]">
							<?php if ( $number ) : ?>
							<option value="number" <?php selected( 'number', $orn_kind ); ?>><?php esc_html_e( 'Number between lines (◆ N° 01 ◆)', 'restaurant-menu-manager' ); ?></option>
							<?php endif; ?>
							<option value="diamond" <?php selected( 'diamond', $orn_kind ); ?>><?php esc_html_e( 'Diamond between lines (◆)', 'restaurant-menu-manager' ); ?></option>
							<option value="line" <?php selected( 'line', $orn_kind ); ?>><?php esc_html_e( 'Just a line', 'restaurant-menu-manager' ); ?></option>
							<option value="image" <?php selected( 'image', $orn_kind ); ?>><?php esc_html_e( 'Own picture between lines', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<?php self::device_field( $pre . '_orn_align', 'Text-align', cmm_dev_values( $s[ $pre . '_orn_align' ] ), array( 'choices' => array( '' => __( 'As the name', 'restaurant-menu-manager' ) ) + $aligns, 'labels' => true, 'chain' => '' ) ); ?>
					<?php $for( 'number' ); ?>
						<div class="cmm-field">
							<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-ornament-text"><?php esc_html_e( 'Before the number', 'restaurant-menu-manager' ); ?></label></div>
							<input type="text" id="cmm-<?php echo esc_attr( $pre ); ?>-ornament-text" name="s[<?php echo esc_attr( $pre ); ?>_ornament_text]" value="<?php echo esc_attr( $s[ $pre . '_ornament_text' ] ); ?>" maxlength="20">
						</div>
						<?php $orn_num( 'fsize', __( 'Number size', 'restaurant-menu-manager' ) ); ?>
					</div>
					<?php $for( 'image' ); ?>
						<div class="cmm-field cmm-orn-pic">
							<div class="cmm-resp__head"><span><?php esc_html_e( 'Picture', 'restaurant-menu-manager' ); ?></span></div>
							<?php self::image_tile( 's[' . $pre . '_orn_img]', $orn_img, (string) $orn_url, __( 'Remove picture', 'restaurant-menu-manager' ) ); ?>
						</div>
					</div>
					<?php $orn_num( 'len', __( 'Line length', 'restaurant-menu-manager' ), __( 'Each of the two lines (just a line: the line). 0: no lines. Empty: 150 px, on a phone 48 px.', 'restaurant-menu-manager' ) ); ?>
					<?php $orn_num( 'thick', __( 'Line thickness', 'restaurant-menu-manager' ), __( 'A double line needs at least 3 px.', 'restaurant-menu-manager' ) ); ?>
					<div class="cmm-field">
						<div class="cmm-resp__head"><label for="cmm-<?php echo esc_attr( $pre ); ?>-orn-style"><?php esc_html_e( 'Line style', 'restaurant-menu-manager' ); ?></label></div>
						<select id="cmm-<?php echo esc_attr( $pre ); ?>-orn-style" name="s[<?php echo esc_attr( $pre ); ?>_orn_style]">
							<?php foreach ( array( '' => 'solid', 'double' => 'double', 'dashed' => 'dashed', 'dotted' => 'dotted' ) as $v => $txt ) : ?>
								<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $v, (string) $s[ $pre . '_orn_style' ] ); ?>><?php echo esc_html( $txt ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<?php $orn_num( 'opacity', __( 'Line opacity', 'restaurant-menu-manager' ) ); ?>
					<?php $for( 'number diamond' ); ?>
						<?php $orn_num( 'size', __( 'Diamond size', 'restaurant-menu-manager' ) ); ?>
					</div>
					<div class="cmm-field">
						<div class="cmm-resp__head"><span><?php echo esc_html( 'Color' ); ?></span></div>
						<?php self::color_pick( 's[' . $pre . '_ornament_color]', (string) $s[ $pre . '_ornament_color' ], (string) $s['accent_color'], __( 'Colour of the ornament', 'restaurant-menu-manager' ), true ); ?>
					</div>
					<?php $for( 'image' ); ?>
						<?php $orn_num( 'h', __( 'Picture height', 'restaurant-menu-manager' ) ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
