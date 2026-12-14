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
	 * The options of a Border-style list (cmm_border_styles()).
	 *
	 * @param string $value   Saved style.
	 * @param string $default Chosen when nothing is saved ('' = none: the list has its own empty option).
	 */
	protected static function border_style_options( $value, $default = 'solid' ) {
		$value = '' === (string) $value ? $default : $value;
		foreach ( cmm_border_styles() as $bs ) {
			echo '<option value="' . esc_attr( $bs ) . '"' . selected( $bs, $value, false ) . '>' . esc_html( $bs ) . '</option>';
		}
	}

	/**
	 * The choices of a CSS property in a list: “Default” (empty: as now) and its values.
	 *
	 * @param string $prop font-weight, text-transform or font-style.
	 * @return array
	 */
	protected static function css_choices( $prop ) {
		$values = array(
			'font-weight'    => array( '300', '400', '500', '600', '700', '800' ),
			'text-transform' => array( 'none', 'uppercase', 'capitalize' ),
			'font-style'     => array( 'normal', 'italic' ),
		);
		return array( '' => 'Default' ) + array_combine( $values[ $prop ], $values[ $prop ] );
	}

	/**
	 * The choices of an alignment: left, centre, right.
	 *
	 * @return array
	 */
	protected static function align_choices() {
		return array(
			'left'   => __( 'Left', 'restaurant-menu-manager' ),
			'center' => __( 'Centre', 'restaurant-menu-manager' ),
			'right'  => __( 'Right', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * The choices of the font of a text: “Default”, the main font, the headings font.
	 *
	 * @return array
	 */
	protected static function font_choices() {
		return array(
			''        => 'Default',
			'main'    => __( 'Main font', 'restaurant-menu-manager' ),
			'heading' => __( 'Headings font', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * A checkbox of a setting that is on or off.
	 *
	 * @param array  $s     Settings.
	 * @param string $k     Its key.
	 * @param string $label Its label.
	 * @param string $id    Its id (optional).
	 * @param bool   $zero  A hidden 0 before it: unticked is saved as off.
	 */
	protected static function setting_check( $s, $k, $label, $id = '', $zero = false ) {
		?>
		<label class="cmm-choice"><?php if ( $zero ) : ?><input type="hidden" name="s[<?php echo esc_attr( $k ); ?>]" value="0"><?php endif; ?><input type="checkbox"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?> name="s[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s[ $k ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php
	}
	/**
	 * The typography of a text (cmm_type_elements()): font, size, weight,
	 * transform, line height – on each screen. Empty: as now.
	 *
	 * @param array         $s      Settings.
	 * @param string        $el     Element.
	 * @param callable|null $more   More fields of the part in the same grid (e.g. its place and colour).
	 * @param array|null    $preset A preset's numbers, greyed in the empty fields.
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
			<?php self::device_field( $k . 'size', 'Font-size', $s[ $k . 'size' ], array( 'min' => 8, 'max' => cmm_type_size_max( $el ), 'unit' => 'px', 'chain' => '' ) + $looks( 'size' ) ); ?>
			<?php self::device_field( $k . 'weight', 'Font-weight', $s[ $k . 'weight' ], array( 'choices' => self::css_choices( 'font-weight' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'transform', 'Text-transform', $s[ $k . 'transform' ], array( 'choices' => self::css_choices( 'text-transform' ), 'labels' => true, 'chain' => '' ) ); ?>
			<?php self::device_field( $k . 'style', 'Font-style', $s[ $k . 'style' ], array( 'choices' => self::css_choices( 'font-style' ), 'labels' => true, 'chain' => '' ) ); ?>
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
	 *
	 * @param array  $states The states.
	 * @param string $group  The group of the state switches (data-group).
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
	 * A row of tabs (.cmm-subtabs: admin-cart.js opens the panel of a tab and
	 * remembers the last one in data-remember).
	 *
	 * @param array  $tabs     Key => label.
	 * @param string $label    Its name (aria-label).
	 * @param string $remember Its key in the browser (data-remember).
	 * @param string $tab_id   The id of a tab, %s its key.
	 * @param string $panel_id The id of its panel, %s its key.
	 * @param array  $more     first: the key chosen (else the first); open: the key opened after a reload (data-open); attrs: key => more attributes of its tab (fixed text).
	 */
	protected static function subtabs( $tabs, $label, $remember, $tab_id, $panel_id, $more = array() ) {
		$more = $more + array(
			'first' => (string) key( $tabs ),
			'open'  => '',
			'attrs' => array(),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php echo esc_attr( $label ); ?>" data-remember="<?php echo esc_attr( $remember ); ?>"<?php echo '' !== $more['open'] ? ' data-open="' . esc_attr( $more['open'] ) . '"' : ''; ?>>
			<?php foreach ( $tabs as $key => $text ) : ?>
				<?php $on = (string) $key === $more['first']; ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="<?php echo esc_attr( str_replace( '%s', $key, $tab_id ) ); ?>" aria-controls="<?php echo esc_attr( str_replace( '%s', $key, $panel_id ) ); ?>" aria-selected="<?php echo $on ? 'true' : 'false'; ?>" tabindex="<?php echo $on ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"<?php echo isset( $more['attrs'][ $key ] ) ? $more['attrs'][ $key ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><?php echo esc_html( $text ); ?></button>
			<?php endforeach; ?>
		</div>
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
	 * A picture field as in the dish window: the square opens the media
	 * library (with a picture it fills the square, “Change photo” on hover),
	 * the red × at its corner removes it (admin-cart.js).
	 *
	 * @param string $name   Field name.
	 * @param int    $id     Attachment id.
	 * @param string $url    Its picture ('' = none).
	 * @param string $remove Name of the × (what removing does).
	 * @param string $label  Its own name instead of “Add photo” / “Change photo” (e.g. “Replace the icon”); '' = those.
	 */
	protected static function image_tile( $name, $id, $url, $remove, $label = '' ) {
		$add    = '' !== $label ? $label : __( 'Add photo', 'restaurant-menu-manager' );
		$change = '' !== $label ? $label : __( 'Change photo', 'restaurant-menu-manager' );
		?>
		<div class="cmm-tile cmm-tilepicker<?php echo $url ? ' has-image' : ''; ?>">
			<button type="button" class="cmm-tile__btn" data-pick="choose" aria-label="<?php echo esc_attr( $url ? $change : $add ); ?>"<?php echo '' !== $label ? ' data-label="' . esc_attr( $label ) . '"' : ''; ?>>
				<span class="cmm-image-preview"><?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" alt=""><?php endif; ?></span>
				<span class="cmm-tile__empty" aria-hidden="true">
					<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>
					<span class="cmm-tile__label"><?php echo esc_html( $add ); ?></span>
				</span>
				<span class="cmm-tile__change" aria-hidden="true"><?php echo esc_html( $change ); ?></span>
			</button>
			<button type="button" class="cmm-tile__remove" data-pick="remove" aria-label="<?php echo esc_attr( $remove ); ?>" title="<?php echo esc_attr( $remove ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<input type="hidden" class="cmm-tilepicker__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) ( $url ? $id : 0 ); ?>">
		</div>
		<?php
	}
}
