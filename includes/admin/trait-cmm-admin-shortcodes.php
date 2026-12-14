<?php
/**
 * Settings → Shortcodes: the help and the tables of the shortcodes.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Shortcodes {

	/**
	 * Settings → Shortcodes: how to show a menu on the website, with the
	 * shortcode of each menu and the options for whoever builds the site.
	 */
	protected static function shortcode_help() {
		$menus  = CMM_DB::menus();
		$codes  = cmm_shortcodes();
		$dishes = CMM_DB::dishes();
		$copy   = __( 'Click to copy', 'restaurant-menu-manager' );
		// One shortcode with its name; a click on the code copies it (admin-common.js).
		$chip = static function ( $label, $code ) use ( $copy ) {
			return '<span class="cmm-sc"><span class="cmm-sc__label">' . esc_html( $label ) . '</span>' .
				'<code class="cmm-copy" role="button" tabindex="0" data-copy="' . esc_attr( $code ) . '" title="' . esc_attr( $copy ) . '">' . esc_html( $code ) . '</code></span>';
		};
		// Sections of the page, as tabs.
		$jumps = array(
			'cmm-sc-sec-menus'  => __( 'Menus', 'restaurant-menu-manager' ),
			'cmm-sc-sec-cats'   => __( 'Categories', 'restaurant-menu-manager' ),
			'cmm-sc-sec-dishes' => __( 'Dishes', 'restaurant-menu-manager' ),
			'cmm-sc-sec-cart'   => __( 'Cart', 'restaurant-menu-manager' ),
			'cmm-sc-sec-help'   => __( 'Reference', 'restaurant-menu-manager' ),
		);
		?>
		<?php // The sections as tabs (admin-cart.js; a link with .cmm-sc-jump opens its tab, admin-common.js). ?>
		<?php self::subtabs( $jumps, __( 'Sections of this page', 'restaurant-menu-manager' ), 'shortcodes', '%s-tab', '%s' ); ?>
		<?php self::sc_menus_card( $menus, $codes, $chip ); ?>

		<?php self::shortcode_tables( $menus, $dishes, $chip ); ?>

		<?php self::shortcode_cart(); ?>

		<?php self::shortcode_reference( $codes ); ?>
		<?php
	}

	/**
	 * The tab "Menus": the shortcodes of each menu and of all menus.
	 *
	 * @param array    $menus CMM_DB::menus().
	 * @param array    $codes cmm_shortcodes().
	 * @param callable $chip  A shortcode to click and copy (shortcode_help()).
	 */
	protected static function sc_menus_card( $menus, $codes, $chip ) {
		?>
		<div class="cmm-card" id="cmm-sc-sec-menus" role="tabpanel" aria-labelledby="cmm-sc-sec-menus-tab">
			<?php // Each table: its title and search, then for each row what a shortcode shows next to it. ?>
			<div class="cmm-sc-head">
				<h3><?php esc_html_e( 'Shortcodes of each menu', 'restaurant-menu-manager' ); ?></h3>
				<?php if ( $menus ) : ?>
					<input type="search" class="cmm-sc-find" data-table="cmm-sc-menus" placeholder="<?php esc_attr_e( 'Search', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search the menus', 'restaurant-menu-manager' ); ?>">
				<?php endif; ?>
			</div>
			<?php if ( $menus ) : ?>
				<div class="cmm-sc-box">
				<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-menus">
					<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
					<thead><tr><th><?php esc_html_e( 'Menu', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $menus as $m ) : ?>
							<?php
							$fixed = 'fixed' === $m['menu_type'];
							$mid   = (int) $m['id'];
							$attr  = ' menu="' . $mid . '"]';
							// A complex menu is one list: no category buttons; only it has a price.
							$pairs = array( $codes['cmm_menu'][0] => '[cmm_menu' . $attr, $codes['cmm_dishes'][0] => '[cmm_dishes' . $attr );
							if ( ! $fixed ) {
								$pairs[ __( 'Category buttons', 'restaurant-menu-manager' ) ] = '[cmm_categories' . $attr;
							}
							$pairs[ __( 'Name', 'restaurant-menu-manager' ) ]        = '[cmm_menu_info menu="' . $mid . '" show="name"]';
							$pairs[ __( 'Picture', 'restaurant-menu-manager' ) ]     = empty( $m['settings']['image_id'] ) ? null : '[cmm_menu_info' . $attr;
							$pairs[ __( 'Description', 'restaurant-menu-manager' ) ] = '' === trim( (string) $m['description'] ) ? null : '[cmm_menu_info menu="' . $mid . '" show="description"]';
							if ( $fixed ) {
								$pairs[ $codes['cmm_menu_price'][0] ] = '[cmm_menu_price' . $attr;
							}
							?>
							<tr>
								<td class="cmm-sc-name"><?php echo esc_html( $m['name'] ); ?><?php if ( $fixed ) : ?><span class="cmm-hint"><?php esc_html_e( 'Complex menu', 'restaurant-menu-manager' ); ?></span><?php endif; ?></td>
								<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
							</tr>
						<?php endforeach; ?>
						<?php
						$all = array( $codes['cmm_menu'][0] => '[cmm_menu]', $codes['cmm_dishes'][0] => '[cmm_dishes]' );
						$ids = self::sc_shown_ids( $menus );
						if ( count( $ids ) > 1 ) {
							$all[ __( 'Buttons that scroll', 'restaurant-menu-manager' ) ] = array(
								'<div style="width:100%">' . $chip( '', '[cmm_menus menus="' . implode( ',', $ids ) . '"]' ) .
								'<span class="cmm-hint" style="display:block;margin-top:6px">' . esc_html__( 'For a page where each menu has a block of its own, [cmm_dishes menu="…"]: a button goes down to its menu. Keep only the ids of the menus on that page.', 'restaurant-menu-manager' ) . '</span></div>',
							);
						}
						?>
						<tr class="cmm-sc-all">
							<td class="cmm-sc-name"><?php esc_html_e( 'All menus', 'restaurant-menu-manager' ); ?><span class="cmm-hint"><?php esc_html_e( 'All menus shown on the website', 'restaurant-menu-manager' ); ?></span></td>
							<?php echo self::sc_pairs( $chip, $all ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					</tbody>
				</table>
				</div>
				<?php self::sc_pager( 'cmm-sc-menus' ); ?>
				<?php self::sc_several( $menus ); ?>
				<p class="cmm-hint">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Reference section */
							__( 'How to build a page from parts and change the look of a shortcode: see %s.', 'restaurant-menu-manager' ),
							'<a href="#" class="cmm-sc-jump" data-target="cmm-sc-sec-help">' . esc_html__( 'Reference', 'restaurant-menu-manager' ) . '</a>'
						),
						array(
							'a' => array(
								'href'        => true,
								'class'       => true,
								'data-target' => true,
							),
						)
					);
					?>
				</p>
			<?php else : ?>
				<p class="cmm-hint"><?php esc_html_e( 'You have no menus yet.', 'restaurant-menu-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus' ) ); ?>"><?php esc_html_e( 'Create a menu', 'restaurant-menu-manager' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The ids of the menus shown on the website (not the ones inside another menu).
	 *
	 * @param array $menus CMM_DB::menus().
	 * @return array
	 */
	protected static function sc_shown_ids( $menus ) {
		$ids = array();
		foreach ( $menus as $m ) {
			if ( 'published' === $m['status'] && ! $m['parent_id'] ) {
				$ids[] = (int) $m['id'];
			}
		}
		return $ids;
	}

	/**
	 * Several menus on one page: the two ways that work, each with the shortcode of its buttons ready to copy
	 * (the menus shown on the website with their ids). Fewer than two: nothing to choose.
	 *
	 * @param array $menus CMM_DB::menus().
	 */
	protected static function sc_several( $menus ) {
		$ids = self::sc_shown_ids( $menus );
		if ( count( $ids ) < 2 ) {
			return;
		}
		$ways = array(
			array( __( 'Buttons that filter', 'restaurant-menu-manager' ), __( 'For a page with all menus in one block, [cmm_dishes]: a button shows only its menu.', 'restaurant-menu-manager' ), '[cmm_menus]' ),
			array( __( 'Buttons that scroll', 'restaurant-menu-manager' ), __( 'For a page where each menu has a block of its own, [cmm_dishes menu="…"]: a button goes down to its menu. Keep only the ids of the menus on that page.', 'restaurant-menu-manager' ), '[cmm_menus menus="' . implode( ',', $ids ) . '"]' ),
		);
		?>
		<h3 style="margin-top:28px"><?php esc_html_e( 'Several menus on one page', 'restaurant-menu-manager' ); ?></h3>
		<p><?php esc_html_e( 'Choose one of the two ways. Mixed – [cmm_menus] without ids and a block for each menu – the buttons do not work as expected.', 'restaurant-menu-manager' ); ?></p>
		<div class="cmm-sc-box"><table class="cmm-sc-table cmm-sc-grid cmm-sc-list" id="cmm-sc-several"><colgroup><col><col class="cmm-sc-col-code"></colgroup>
			<thead><tr><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $ways as $way ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $way[0] ); ?></strong><span class="cmm-hint" style="display:block"><?php echo esc_html( $way[1] ); ?></span></td>
						<td class="cmm-sc-list__code"><?php echo self::sc_chip( $way[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_chip(). ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table></div>
		<p class="cmm-hint"><?php esc_html_e( 'The id belongs to the menu: a menu deleted and created again gets a new one, and the shortcodes with the old id show nothing.', 'restaurant-menu-manager' ); ?></p>
		<?php
	}

	/**
	 * Settings → Shortcodes → Cart: the cart, its button and the cart icon
	 * (how they look and behave: Settings → Appearance → Cart).
	 */
	protected static function shortcode_cart() {
		?>
		<div class="cmm-card cmm-sc-cart" id="cmm-sc-sec-cart" role="tabpanel" aria-labelledby="cmm-sc-sec-cart-tab" hidden>
			<h3><?php esc_html_e( 'The cart on a page', 'restaurant-menu-manager' ); ?></h3>
			<?php
			$codes = array(
				__( 'The whole cart in the place of the shortcode', 'restaurant-menu-manager' ) => '[cmm_cart]',
				__( 'Button “Cart” with the number of dishes and the sum, in the place of the shortcode', 'restaurant-menu-manager' ) => '[cmm_cart_button]',
				__( 'The same button at the bottom of the screen; it appears when something is in the cart', 'restaurant-menu-manager' ) => '[cmm_cart_button float="yes"]',
			);
			echo self::sc_list( $codes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_list().
			?>

			<h3><?php esc_html_e( 'Cart icon', 'restaurant-menu-manager' ); ?></h3>
			<?php echo self::sc_list( array( __( 'The cart icon or text as set under Appearance → Cart icon, anywhere', 'restaurant-menu-manager' ) => '[cmm_cart_icon]' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_list(). ?>
			<p><strong><?php esc_html_e( 'Cart in the menu of the website (Appearance → Menus)', 'restaurant-menu-manager' ); ?></strong></p>
			<ul class="cmm-steps">
				<li><?php esc_html_e( 'Add a “Custom link” with the shortcode as its name, e.g. [cmm_cart_icon] (link: #).', 'restaurant-menu-manager' ); ?></li>
				<li><?php esc_html_e( 'With “What to show: Text” it looks like a normal menu item.', 'restaurant-menu-manager' ); ?></li>
			</ul>
			<details class="cmm-help">
				<summary><?php esc_html_e( 'Only for one icon', 'restaurant-menu-manager' ); ?></summary>
				<table class="widefat striped">
					<tbody>
						<tr><td><code>view="icon|text|both" text="Kurv"</code></td><td><?php esc_html_e( 'Only for this icon: icon, text or both, and its text', 'restaurant-menu-manager' ); ?></td></tr>
						<tr><td><code>show="count|total|both|none"</code></td><td><?php esc_html_e( 'Only for this icon: what is shown next to it', 'restaurant-menu-manager' ); ?></td></tr>
						<tr><td><code>size="28"</code></td><td><?php esc_html_e( 'Only for this icon: size in px', 'restaurant-menu-manager' ); ?></td></tr>
					</tbody>
				</table>
			</details>
		</div>
		<?php
	}

	/**
	 * A shortcode to click and copy (as on Settings → Shortcodes).
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected static function sc_chip( $code ) {
		return '<span class="cmm-sc"><span class="cmm-sc__label"></span><code class="cmm-copy" role="button" tabindex="0" data-copy="' . esc_attr( $code ) . '" title="' . esc_attr__( 'Click to copy', 'restaurant-menu-manager' ) . '">' . esc_html( $code ) . '</code></span>';
	}

	/**
	 * A small table of shortcodes in the look of Settings →
	 * Shortcodes: what each shows, the shortcode next to it (click: copied).
	 *
	 * @param array $rows What it shows => shortcode.
	 * @return string
	 */
	protected static function sc_list( $rows ) {
		$out = '<div class="cmm-sc-box"><table class="cmm-sc-table cmm-sc-grid cmm-sc-list"><colgroup><col><col class="cmm-sc-col-code"></colgroup><thead><tr><th>' . esc_html__( 'What it shows', 'restaurant-menu-manager' ) . '</th><th>' . esc_html__( 'Shortcode', 'restaurant-menu-manager' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $what => $code ) {
			$out .= '<tr><td>' . esc_html( $what ) . '</td><td class="cmm-sc-list__code">' . self::sc_chip( $code ) . '</td></tr>';
		}
		return $out . '</tbody></table></div>';
	}

	/**
	 * Settings → Shortcodes: the last two cells of a row – what each
	 * shortcode shows and the shortcode next to it (click: copied). A code
	 * null: “–” (nothing to show, e.g. no picture); an array: its HTML.
	 *
	 * @param callable $chip  Shortcode chip.
	 * @param array    $pairs What it shows => shortcode | null | [ HTML ].
	 * @return string
	 */
	protected static function sc_pairs( $chip, $pairs ) {
		$out = '<td class="cmm-sc-pairs" colspan="2"><div class="cmm-sc-pairs__grid">';
		foreach ( $pairs as $label => $code ) {
			if ( null === $code ) {
				$code = '<span class="cmm-sc-none">–</span>';
			} elseif ( is_array( $code ) ) {
				$code = $code[0];
			} else {
				$code = $chip( '', $code );
			}
			$out .= '<span class="cmm-sc-pairs__what">' . esc_html( $label ) . '</span><span class="cmm-sc-pairs__code">' . $code . '</span>';
		}
		return $out . '</div></td>';
	}

	/**
	 * Pages under a long table of Settings → Shortcodes: the rows
	 * are all in the page, admin-common.js shows one page of them (the search
	 * goes through all). Hidden while everything fits on one page.
	 *
	 * @param string $table Id of the table.
	 */
	protected static function sc_pager( $table ) {
		?>
		<div class="cmm-sc-pager" data-table="<?php echo esc_attr( $table ); ?>" data-prev="<?php esc_attr_e( 'Previous page', 'restaurant-menu-manager' ); ?>" data-next="<?php esc_attr_e( 'Next page', 'restaurant-menu-manager' ); ?>"
			<?php /* translators: 1: first row shown, 2: last row shown, 3: number of rows */ ?>
			data-range="<?php esc_attr_e( '%1$d–%2$d of %3$d', 'restaurant-menu-manager' ); ?>" hidden>
			<nav class="cmm-sc-pager__pages" aria-label="<?php esc_attr_e( 'Pages', 'restaurant-menu-manager' ); ?>"></nav>
			<span class="cmm-sc-pager__range" aria-live="polite"></span>
			<label class="cmm-sc-pager__per">
				<select class="cmm-sc-pager__select">
					<?php foreach ( array( 10, 25, 50 ) as $n ) : ?>
						<option value="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></option>
					<?php endforeach; ?>
				</select>
				<?php esc_html_e( 'per page', 'restaurant-menu-manager' ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Settings → Shortcodes, the last card: every shortcode, what
	 * it shows and its options (folded), for building a page from parts.
	 *
	 * @param array $codes cmm_shortcodes().
	 */
	protected static function shortcode_reference( $codes ) {
		// Options per shortcode; "group" works in all of them: said once, under the table.
		$opts  = array();
		$group = null;
		foreach ( cmm_shortcode_options() as $opt ) {
			if ( 0 === strpos( $opt[0], 'group=' ) ) {
				$group = $opt;
				continue;
			}
			foreach ( $opt[1] as $tag ) {
				$opts[ $tag ][] = $opt;
			}
		}
		?>
		<div class="cmm-card" id="cmm-sc-sec-help" role="tabpanel" aria-labelledby="cmm-sc-sec-help-tab" hidden>
			<h3><?php esc_html_e( 'Reference', 'restaurant-menu-manager' ); ?></h3>
			<p><?php esc_html_e( 'The whole menu is one shortcode; its parts can also go anywhere on a page (columns, sidebar) and work together: the search, category buttons and filters choose the dishes on the same page.', 'restaurant-menu-manager' ); ?></p>
			<p><?php esc_html_e( 'An option goes inside the shortcode, e.g.', 'restaurant-menu-manager' ); ?> <code>[cmm_dishes menu="1" layout="grid" limit="6"]</code></p>
			<table class="widefat striped cmm-sc-ref">
				<thead><tr><th><?php esc_html_e( 'Shortcode', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it does', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Options', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $codes as $tag => $info ) : ?>
						<?php
						if ( in_array( $info[2], array( 'required', 'fixed' ), true ) ) {
							$code = '[' . $tag . ' menu="…"]';
						} elseif ( in_array( $info[2], array( 'dish', 'category' ), true ) ) {
							$code = '[' . $tag . ' id="…"]';
						} else {
							$code = '[' . $tag . ']';
						}
						$list = isset( $opts[ $tag ] ) ? $opts[ $tag ] : array();
						?>
						<tr>
							<td class="cmm-sc-ref__code"><strong><?php echo esc_html( $info[0] ); ?></strong><code><?php echo esc_html( $code ); ?></code></td>
							<td><?php echo esc_html( $info[1] ); ?></td>
							<td class="cmm-sc-ref__opts">
								<?php if ( $list ) : ?>
									<details>
										<summary>
											<?php
											/* translators: %d: number of options */
											echo esc_html( sprintf( __( 'Options (%d)', 'restaurant-menu-manager' ), count( $list ) ) );
											?>
										</summary>
										<ul>
											<?php foreach ( $list as $opt ) : ?>
												<li><code><?php echo esc_html( $opt[0] ); ?></code> <?php echo esc_html( $opt[2] ); ?></li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php else : ?>
									<span class="cmm-sc-none">–</span>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( 'cmm_menus' === $tag ) : // The same shortcode with ids: scrolls instead of filtering. ?>
							<tr>
								<td class="cmm-sc-ref__code"><strong><?php esc_html_e( 'Buttons that scroll', 'restaurant-menu-manager' ); ?></strong><code>[cmm_menus menus="…"]</code></td>
								<td><?php esc_html_e( 'For a page where each menu has a block of its own, [cmm_dishes menu="…"]: a button goes down to its menu. Keep only the ids of the menus on that page.', 'restaurant-menu-manager' ); ?></td>
								<td class="cmm-sc-ref__opts"><span class="cmm-sc-none">–</span></td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $group ) : ?>
				<p class="cmm-hint"><code><?php echo esc_html( $group[0] ); ?></code> <?php echo esc_html( $group[2] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Shortcodes: a category of a menu and one dish,
	 * each with its shortcode ready to copy (a category in each menu where it
	 * has dishes, the others after them with what is missing; a dish with the
	 * menus it is in), with a search over each table.
	 *
	 * @param array    $menus  CMM_DB::menus().
	 * @param array    $dishes CMM_DB::dishes().
	 * @param callable $chip   A shortcode to click and copy (shortcode_help()).
	 */
	protected static function shortcode_tables( $menus, $dishes, $chip ) {
		$cats = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ (int) $c['id'] ] = $c;
		}
		list( $rows, $in_menus ) = self::sc_cat_rows( $menus );
		$rows                   = array_merge( $rows, self::sc_cat_rest( $rows, $dishes, $in_menus ) );
		$find                   = __( 'Search', 'restaurant-menu-manager' );
		self::sc_cats_card( $rows, $find, $cats, $chip );
		self::sc_dishes_card( $dishes, $find, $in_menus, $cats, $chip );
	}

	/**
	 * The categories of each menu (not a complex menu: one list, no categories),
	 * as on the website, and the menus each dish is in.
	 *
	 * @param array $menus CMM_DB::menus().
	 * @return array { rows: category, menu, dishes, is a sub-category; dish id => menu names }.
	 */
	protected static function sc_cat_rows( $menus ) {
		$rows     = array();
		$in_menus = array(); // Dish id => names of the menus it is in.
		foreach ( $menus as $m ) {
			foreach ( array_keys( CMM_DB::menu_items( $m['id'] ) ) as $did ) {
				$in_menus[ (int) $did ][] = $m['name'];
			}
			if ( 'fixed' === $m['menu_type'] ) {
				continue;
			}
			foreach ( CMM_Frontend::sections( $m, CMM_Quote::catalogue( $m ) ) as $sec ) {
				$list = array( array( $sec['category'], count( $sec['dishes'] ), false ) );
				$n    = count( $sec['dishes'] );
				foreach ( $sec['children'] as $child ) {
					$list[] = array( $child['category'], count( $child['dishes'] ), true );
					$n     += count( $child['dishes'] );
				}
				$list[0][1] = $n; // A category: with its sub-categories' dishes.
				foreach ( $list as $item ) {
					if ( empty( $item[0]['id'] ) ) {
						continue; // The dishes without a category: no category="…" for them.
					}
					$rows[] = array( $item[0], $m, $item[1], $item[2] );
				}
			}
		}
		return array( $rows, $in_menus );
	}

	/**
	 * The categories without a row in sc_cat_rows() (no menu shows them as a category), with the reason:
	 * their dishes can't be shown by a shortcode yet, their name, picture and description can.
	 *
	 * @param array $rows     sc_cat_rows().
	 * @param array $dishes   CMM_DB::dishes().
	 * @param array $in_menus Dish id => names of the menus it is in.
	 * @return array Rows: category, null (no menu), dishes, is a sub-category, reason.
	 */
	protected static function sc_cat_rest( $rows, $dishes, $in_menus ) {
		$done = array();
		foreach ( $rows as $r ) {
			$done[ (int) $r[0]['id'] ] = true;
		}
		$rest = array();
		foreach ( CMM_DB::category_tree() as $c ) {
			$cid = (int) $c['id'];
			if ( isset( $done[ $cid ] ) ) {
				continue;
			}
			$n    = 0;
			$used = false; // A dish of it is in a menu: then only in complex ones (else it had a row).
			foreach ( $dishes as $d ) {
				if ( (int) $d['category_id'] === $cid && empty( $d['is_hidden'] ) ) {
					++$n;
					$used = $used || isset( $in_menus[ (int) $d['id'] ] );
				}
			}
			if ( ! empty( $c['is_hidden'] ) ) {
				$why = __( 'Hidden: not shown on the website', 'restaurant-menu-manager' );
			} elseif ( ! $n ) {
				$why = __( 'No dishes to show: add dishes to the category first', 'restaurant-menu-manager' );
			} elseif ( $used ) {
				$why = __( 'Only in a complex menu: its dishes are one list, without categories', 'restaurant-menu-manager' );
			} else {
				$why = __( 'In no menu: add its dishes to a menu first', 'restaurant-menu-manager' );
			}
			$rest[] = array( $c, null, $n, $c['depth'] > 0, $why );
		}
		return $rest;
	}

	/**
	 * The tab "Categories": a row of shortcodes for each category of each menu.
	 *
	 * @param array    $rows sc_cat_rows() and sc_cat_rest(): category, menu (null: none), dishes, is a sub-category, reason.
	 * @param string   $find The placeholder of the search.
	 * @param array    $cats Category id => category.
	 * @param callable $chip A shortcode to click and copy (shortcode_help()).
	 */
	protected static function sc_cats_card( $rows, $find, $cats, $chip ) {
		?>
		<div class="cmm-card" id="cmm-sc-sec-cats" role="tabpanel" aria-labelledby="cmm-sc-sec-cats-tab" hidden>
		<div class="cmm-sc-head">
			<h3><?php esc_html_e( 'Shortcodes of the categories', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $rows ) : ?>
				<input type="search" class="cmm-sc-find" data-table="cmm-sc-cats" placeholder="<?php echo esc_attr( $find ); ?>" aria-label="<?php esc_attr_e( 'Search the categories', 'restaurant-menu-manager' ); ?>">
			<?php endif; ?>
		</div>
		<?php if ( $rows ) : ?>
			<div class="cmm-sc-box">
			<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-cats">
				<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-menu"><col class="cmm-sc-col-num"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
				<thead><tr><th><?php esc_html_e( 'Category', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Menu', 'restaurant-menu-manager' ); ?></th><th class="cmm-sc-num"><?php esc_html_e( 'Number of dishes', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<?php
						$cid   = (int) $r[0]['id'];
						$image = isset( $cats[ $cid ]['image_id'] ) ? (int) $cats[ $cid ]['image_id'] : 0;
						$thumb = $image ? wp_get_attachment_image( $image, array( 40, 40 ), false, array( 'class' => 'cmm-sc-thumb', 'alt' => '' ) ) : '';
						$desc  = isset( $cats[ $cid ]['description'] ) && '' !== trim( (string) $cats[ $cid ]['description'] );
						$block = $r[1] ? '[cmm_dishes menu="' . (int) $r[1]['id'] . '" category="' . $cid . '"' : '';
						// The whole category (picture, name, description and dishes, as set), only its dishes, then its own parts.
						// In no menu: the reason instead of the first two.
						$pairs = $r[1] ? array(
							__( 'Whole category', 'restaurant-menu-manager' ) => $block . ']',
							__( 'Only the dishes', 'restaurant-menu-manager' ) => $block . ' heading="no" cat_image="no" cat_desc="no"]',
						) : array( __( 'Whole category', 'restaurant-menu-manager' ) => array( '<span class="cmm-hint">' . esc_html( $r[4] ) . '</span>' ) );
						$pairs += array(
							__( 'Name', 'restaurant-menu-manager' )        => '[cmm_category id="' . $cid . '" show="name"]',
							__( 'Picture', 'restaurant-menu-manager' )     => $image ? '[cmm_category id="' . $cid . '"]' : null,
							__( 'Description', 'restaurant-menu-manager' ) => $desc ? '[cmm_category id="' . $cid . '" show="description"]' : null,
						);
						?>
						<tr<?php echo $r[3] ? ' class="is-sub"' : ''; ?>>
							<td class="cmm-sc-name"><span class="cmm-sc-name__in"><?php echo $thumb ? $thumb : '<span class="cmm-sc-thumb is-empty" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?><span><?php echo esc_html( $r[0]['name'] ); ?></span></span></td>
							<td><?php echo esc_html( $r[1] ? $r[1]['name'] : '–' ); ?></td>
							<td class="cmm-sc-num"><?php echo (int) $r[2]; ?></td>
							<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php self::sc_pager( 'cmm-sc-cats' ); ?>
			<p class="cmm-hint"><?php esc_html_e( 'The dishes of one category of a menu, e.g. a block each with your own pictures between them; the category buttons, search and filters of the page work with all of them.', 'restaurant-menu-manager' ); ?></p>
		<?php else : ?>
			<p class="cmm-hint"><?php esc_html_e( 'No category has dishes in a menu yet.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The tab "Dishes": a row of shortcodes for each dish.
	 *
	 * @param array    $dishes   CMM_DB::dishes().
	 * @param string   $find     The placeholder of the search.
	 * @param array    $in_menus Dish id => names of the menus it is in.
	 * @param array    $cats     Category id => category.
	 * @param callable $chip     A shortcode to click and copy (shortcode_help()).
	 */
	protected static function sc_dishes_card( $dishes, $find, $in_menus, $cats, $chip ) {
		?>
		<div class="cmm-card" id="cmm-sc-sec-dishes" role="tabpanel" aria-labelledby="cmm-sc-sec-dishes-tab" hidden>
		<div class="cmm-sc-head">
			<h3><?php esc_html_e( 'Shortcodes of the dishes', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $dishes ) : ?>
				<input type="search" class="cmm-sc-find" data-table="cmm-sc-dishes" placeholder="<?php echo esc_attr( $find ); ?>" aria-label="<?php esc_attr_e( 'Search the dishes', 'restaurant-menu-manager' ); ?>">
			<?php endif; ?>
		</div>
		<?php if ( $dishes ) : ?>
			<div class="cmm-sc-box">
			<table class="cmm-sc-table cmm-sc-grid" id="cmm-sc-dishes">
				<colgroup><col class="cmm-sc-col-name"><col class="cmm-sc-col-menu"><col class="cmm-sc-col-menus"><col class="cmm-sc-col-what"><col class="cmm-sc-col-code"></colgroup>
				<thead><tr><th><?php esc_html_e( 'Dish', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Category', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Menus', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'restaurant-menu-manager' ); ?></th><th><?php esc_html_e( 'Shortcodes', 'restaurant-menu-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $dishes as $d ) : ?>
						<?php
						$did   = (int) $d['id'];
						$cid   = (int) $d['category_id'];
						$where = isset( $in_menus[ $did ] ) ? $in_menus[ $did ] : array();
						$thumb = $d['image_id'] ? wp_get_attachment_image( (int) $d['image_id'], array( 40, 40 ), false, array( 'class' => 'cmm-sc-thumb', 'alt' => '' ) ) : '';
						// The card and its parts ([cmm_dish_info]); what the dish has not: “–”. In no menu: said so instead.
						$info  = static function ( $show ) use ( $did ) {
							return '[cmm_dish_info id="' . $did . '"' . ( $show ? ' show="' . $show . '"' : '' ) . ']';
						};
						$pairs = $where ? array(
							__( 'Dish card', 'restaurant-menu-manager' )   => '[cmm_dish id="' . $did . '"]',
							__( 'Photo', 'restaurant-menu-manager' )       => $d['image_id'] ? $info( '' ) : null,
							__( 'Name', 'restaurant-menu-manager' )        => $info( 'name' ),
							__( 'Description', 'restaurant-menu-manager' ) => '' !== trim( $d['description'] ) ? $info( 'description' ) : null,
							__( 'Price', 'restaurant-menu-manager' )       => $info( 'price' ),
							__( 'Button “Add”', 'restaurant-menu-manager' ) => $info( 'add' ),
							__( 'Ingredients', 'restaurant-menu-manager' ) => '' !== trim( $d['ingredients'] ) ? $info( 'ingredients' ) : null,
							__( 'Allergens', 'restaurant-menu-manager' )   => $d['allergens'] ? $info( 'allergens' ) : null,
							__( 'Diets', 'restaurant-menu-manager' )       => $d['diets'] ? $info( 'diets' ) : null,
						) : array( __( 'Dish card', 'restaurant-menu-manager' ) => array( '<span class="cmm-hint">' . esc_html__( 'In no menu: add it to a menu first', 'restaurant-menu-manager' ) . '</span>' ) );
						?>
						<tr>
							<td class="cmm-sc-name">
								<span class="cmm-sc-name__in"><?php echo $thumb ? $thumb : '<span class="cmm-sc-thumb is-empty" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?><span><?php echo esc_html( $d['name'] ); ?>
								<?php if ( ! empty( $d['is_hidden'] ) ) : ?>
									<span class="cmm-hint"><?php esc_html_e( 'Hidden: not shown on the website', 'restaurant-menu-manager' ); ?></span>
								<?php endif; ?>
								</span></span>
							</td>
							<td><?php echo esc_html( isset( $cats[ $cid ] ) ? $cats[ $cid ]['name'] : '–' ); ?></td>
							<td><?php echo esc_html( $where ? implode( ', ', $where ) : '–' ); ?></td>
							<?php echo self::sc_pairs( $chip, $pairs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_pairs(). ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php self::sc_pager( 'cmm-sc-dishes' ); ?>
			<p class="cmm-hint"><?php esc_html_e( 'One dish card or a part of it anywhere, e.g. an offer on the front page: what is changed in the dish (photo, price, text) shows there too. The card, the price and “Add” are as in the first menu the dish is in; menu="…" in the shortcode: as in that menu.', 'restaurant-menu-manager' ); ?></p>
		<?php else : ?>
			<p class="cmm-hint"><?php esc_html_e( 'You have no dishes yet.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		</div>
		<?php
	}
}
