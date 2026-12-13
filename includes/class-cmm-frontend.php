<?php
/**
 * Front-end: shortcode, preview and print views.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Frontend {

	/**
	 * Menus rendered on this request (for one-time inline data).
	 *
	 * @var int
	 */
	protected static $instance = 0;

	/**
	 * “Add” as a round “+” on the photo (a grid with that setting), for render_dishes().
	 *
	 * @var bool
	 */
	protected static $plus = false;

	/**
	 * A menu (or a part of one) is on this page (CMM_Cart: the floating cart button).
	 *
	 * @return bool
	 */
	public static function rendered() {
		return self::$instance > 0;
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'catalog_commerce', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'catering_menu', array( __CLASS__, 'shortcode' ) ); // Old name, still works.
		// The parts of a menu, each on its own (cmm_shortcodes()): put anywhere on a page,
		// they work together (the same "group").
		add_shortcode( 'cmm_menu', array( __CLASS__, 'shortcode_menu' ) );
		add_shortcode( 'cmm_dishes', array( __CLASS__, 'shortcode_dishes' ) );
		add_shortcode( 'cmm_dish', array( __CLASS__, 'shortcode_dish' ) );
		add_shortcode( 'cmm_search', array( __CLASS__, 'shortcode_search' ) );
		add_shortcode( 'cmm_categories', array( __CLASS__, 'shortcode_categories' ) );
		add_shortcode( 'cmm_filters', array( __CLASS__, 'shortcode_filters' ) );
		add_shortcode( 'cmm_menus', array( __CLASS__, 'shortcode_menus' ) );
		add_shortcode( 'cmm_menu_price', array( __CLASS__, 'shortcode_menu_price' ) );
		add_shortcode( 'cmm_category', array( __CLASS__, 'shortcode_category' ) );
		add_shortcode( 'cmm_menu_info', array( __CLASS__, 'shortcode_menu_info' ) );
		add_shortcode( 'cmm_dish_info', array( __CLASS__, 'shortcode_dish_info' ) );
		// Late: the menu's stylesheet after the theme's, so a theme's rule as strong as the menu's
		// (e.g. one for every button) does not change the menu's look.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 100000 ); // WoodMart: 10000–10001.
		add_action( 'template_redirect', array( __CLASS__, 'special_views' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'admin_popups' ), 100 );
	}

	/**
	 * The notes only an administrator sees on the website (“Preview – …”,
	 * “Ordering is on, but …”, a wrong shortcode) as pop-ups in the top left
	 * corner instead of inside the menu, so they do not move the design. The
	 * same text once; “×” hides it for this visit (sessionStorage). Without
	 * JavaScript they stay where they are printed.
	 */
	public static function admin_popups() {
		if ( is_admin() || ! cmm_can_manage() ) {
			return;
		}
		$label = __( 'Only you as an administrator see this', 'restaurant-menu-manager' );
		$close = __( 'Close', 'restaurant-menu-manager' );
		?>
		<style id="cmm-adminpop-css">
		.cmm-adminpop{position:fixed;top:calc(var(--wp-admin--admin-bar--height,0px) + 12px);left:12px;z-index:999999;display:flex;flex-direction:column;gap:8px;width:360px;max-width:calc(100% - 24px);pointer-events:none;font:14px/1.45 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
		.cmm-adminpop__item{pointer-events:auto;position:relative;background:#fff8e5;color:#3c2f12;border:1px solid #f0d58a;border-left:4px solid #e0a800;border-radius:8px;box-shadow:0 6px 24px rgba(0,0,0,.14);padding:10px 36px 10px 12px;animation:cmm-adminpop-in .2s ease-out}
		.cmm-adminpop__label{display:block;font-size:11px;font-weight:600;letter-spacing:.03em;text-transform:uppercase;color:#8a6d1d;margin:0 0 2px}
		.cmm-adminpop__text{margin:0}
		.cmm-adminpop__close{position:absolute;top:6px;right:6px;width:26px;height:26px;padding:0;border:0;border-radius:50%;background:transparent;color:#5a4a1e;font-size:20px;line-height:26px;text-align:center;cursor:pointer;min-height:0;box-shadow:none}
		.cmm-adminpop__close:hover{background:rgba(0,0,0,.08)}
		.cmm-adminpop__close:focus-visible{outline:2px solid #e0a800;outline-offset:1px}
		@keyframes cmm-adminpop-in{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
		@media (prefers-reduced-motion:reduce){.cmm-adminpop__item{animation:none}}
		@media print{.cmm-adminpop{display:none}}
		</style>
		<script id="cmm-adminpop-js">
		( function () {
			var notes = document.querySelectorAll( '.cmm-preview-bar, .cmm-admin-notice' );
			if ( ! notes.length ) {
				return;
			}
			var key = function ( t ) { return 'cmm-adminpop:' + t; };
			var hidden = function ( t ) { try { return '1' === sessionStorage.getItem( key( t ) ); } catch ( e ) { return false; } };
			var box = document.createElement( 'div' );
			box.className = 'cmm-adminpop';
			box.setAttribute( 'role', 'status' );
			var seen = {};
			Array.prototype.forEach.call( notes, function ( n ) {
				var text = ( n.textContent || '' ).trim();
				n.parentNode.removeChild( n );
				if ( ! text || seen[ text ] || hidden( text ) ) {
					return;
				}
				seen[ text ] = true;
				var item = document.createElement( 'div' );
				item.className = 'cmm-adminpop__item';
				var label = document.createElement( 'span' );
				label.className = 'cmm-adminpop__label';
				label.textContent = <?php echo wp_json_encode( $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a script. ?>;
				var p = document.createElement( 'p' );
				p.className = 'cmm-adminpop__text';
				p.textContent = text;
				var x = document.createElement( 'button' );
				x.type = 'button';
				x.className = 'cmm-adminpop__close';
				x.setAttribute( 'aria-label', <?php echo wp_json_encode( $close ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a script. ?> );
				x.textContent = '×';
				x.addEventListener( 'click', function () {
					try { sessionStorage.setItem( key( text ), '1' ); } catch ( e ) {}
					item.parentNode.removeChild( item );
				} );
				item.appendChild( label );
				item.appendChild( p );
				item.appendChild( x );
				box.appendChild( item );
			} );
			if ( box.firstChild ) {
				document.body.appendChild( box );
			}
		}() );
		</script>
		<?php
	}

	/**
	 * Register assets; enqueue early when the current post uses the shortcode.
	 */
	public static function register_assets() {
		// The stylesheet of the chosen design (Settings → Appearance).
		$design = cmm_designs()[ cmm_design() ];
		// A Google font chosen under Appearance → Fonts: loaded with the design.
		$deps  = array();
		$gfont = cmm_google_fonts_url();
		if ( '' !== $gfont ) {
			wp_register_style( 'cmm-fonts', $gfont, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google's URL.
			$deps[] = 'cmm-fonts';
		}
		if ( ! empty( $design['url'] ) ) {
			wp_register_style( 'cmm-front', $design['url'], $deps, CMM_VERSION );
		} else {
			wp_register_style( 'cmm-front', CMM_URL . 'assets/' . $design['file'], $deps, cmm_asset_ver( $design['file'] ) );
		}
		// Settings → Appearance → Fonts → Typography: after the design, so it wins.
		$type_css = cmm_type_css();
		if ( '' !== $type_css ) {
			wp_add_inline_style( 'cmm-front', $type_css );
		}
		wp_register_script( 'cmm-front', CMM_URL . 'assets/front.js', array(), cmm_asset_ver( 'front.js' ), true );
		// The headings font “as on the website”: the theme's, for the texts that are not headings.
		$th_js = cmm_theme_heading_js();
		if ( '' !== $th_js ) {
			wp_add_inline_script( 'cmm-front', $th_js );
			if ( wp_script_is( 'cmm-cart', 'registered' ) ) {
				wp_add_inline_script( 'cmm-cart', $th_js );
			}
		}
		$post = get_post();
		if ( $post ) {
			foreach ( array_merge( array( 'catalog_commerce', 'catering_menu' ), array_keys( cmm_shortcodes() ) ) as $tag ) {
				if ( has_shortcode( (string) $post->post_content, $tag ) ) {
					wp_enqueue_style( 'cmm-front' );
					break;
				}
			}
		}
	}

	/**
	 * CSS variables from design settings.
	 */
	public static function style_vars() {
		$s    = cmm_settings();
		$vars = array(
			'--cmm-accent' => cmm_sanitize_color( $s['accent_color'] ),
			'--cmm-text'   => cmm_sanitize_color( $s['text_color'] ),
			'--cmm-muted'  => cmm_sanitize_color( $s['muted_color'] ),
			'--cmm-bg'     => cmm_sanitize_color( $s['bg_color'] ), // Empty: white for the cart, the dish window, the search bar (the design's).
			'--cmm-menu-bg' => cmm_sanitize_color( $s['bg_color'] ), // Under the menu; empty: the page's own.
			'--cmm-card'   => cmm_sanitize_color( $s['card_color'] ),
			'--cmm-line'   => cmm_sanitize_color( $s['line_color'] ), // Empty: the design's.
			'--cmm-add-ok' => cmm_sanitize_color( $s['add_added_color'] ), // “✓ Added” (empty: as the look).
			'--cmm-radius' => max( 0, min( 30, (int) $s['radius'] ) ) . 'px',
			// Icons of the diets and allergens: size and colour ('' = the text's).
			'--cmm-ico-c'  => cmm_sanitize_color( $s['icon_color'] ),
		);
		// Space above the sticky buttons and the dishes scrolled to (a sticky header of the theme),
		// per screen: the design's CSS takes --cmm-top-d / -t / -m as --cmm-top. None set: none.
		$top = cmm_cat_offsets( $s );
		if ( array_filter( $top ) ) {
			foreach ( $top as $dev => $px ) {
				$vars[ '--cmm-top-' . $dev ] = $px . 'px';
			}
		}
		// The menu choice staying at the top: its own space above (empty: the categories'), as --cmm-mtop-d / -t / -m.
		foreach ( cmm_menu_offsets( $s ) as $dev => $px ) {
			$vars[ '--cmm-mtop-' . $dev ] = $px . 'px';
		}
		// The icons of the diets and allergens on each screen (the design's CSS takes the screen's as --cmm-ico).
		foreach ( cmm_dev_chain( cmm_dev_values( $s['icon_size'] ), '18' ) as $dev => $px ) {
			$vars[ '--cmm-ico-' . $dev ] = max( 10, min( 48, (int) $px ) ) . 'px';
		}
		// The base size on each screen (the design's CSS takes the screen's as --cmm-size).
		foreach ( cmm_font_sizes( $s ) as $dev => $px ) {
			$vars[ '--cmm-size-' . $dev ] = $px . 'px';
		}
		$vars   += self::catimg_vars( $s ) + self::menuhead_vars( $s );
		$vars   += self::catbox_vars( cmm_catstyle_settings( $s ) ); // Style of a category off: the design's block.
		$vars   += self::menubox_vars( $s ); // Style of the menu: the block of its head.
		$vars   += cmm_button_vars( $s ); // The buttons (Appearance → Basics → Buttons).
		$vars   += cmm_cartv_css( $s )[0]; // The look of the cart (Appearance → Cart → Look of the cart).
		$font    = cmm_font_stack( $s['font_family'], $s );
		$heading = cmm_font_stack( $s['heading_font'], $s );
		if ( $font ) {
			$vars['--cmm-font'] = $font;
		}
		if ( $heading ) {
			$vars['--cmm-heading-font'] = $heading;
		}
		$css = '';
		foreach ( $vars as $k => $v ) {
			if ( $v ) {
				$css .= $k . ':' . $v . ';';
			}
		}
		return $css;
	}

	/**
	 * [catalog_commerce id="1" layout="list|grid|compact" images="yes|no" search="yes" filters="yes" nav="yes" title="yes" print="no"]
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'layout'  => '',
				'images'  => '',
				'search'  => '', // '' = Settings → Appearance → Search.
				'filters' => 'yes',
				'nav'     => 'yes',
				'title'   => 'yes',
				'order'   => 'yes',
				'print'   => 'no',
				'menus'   => '', // Several menus: 'tabs' | 'images' | 'none' ('' = Settings → Appearance).
				'has_children' => 'no', // Set by render_group(): no “no dishes yet” in a menu that holds menus.
				// Parts of the menu (see shortcode_dishes()).
				'intro'    => 'yes', // The menu's description under its name.
				'legend'   => 'yes', // “Do you have allergies? …” under the dishes.
				'schema'   => 'yes', // The menu for search engines (JSON-LD).
				'price'    => 'yes', // A complex menu's price and “Add the menu”.
				'category' => '',    // Only these categories (ids, comma-separated; a top one with its sub-categories).
				'dish'     => '',    // Only these dishes (ids).
				'limit'    => '',    // At most this many dishes.
				'group'    => null,  // Works together with [cmm_search], [cmm_categories] … of this group.
				'heading'   => 'yes', // The names of the categories (and of the menus inside): no = only for screen readers.
				'cat_image' => '',    // The picture above each category: '' = as the settings, yes, no.
				'cat_desc'  => '',    // The description of each category: '' = as the settings, yes, no.
				'more'      => '',    // Long categories: '' = as the settings, a number of dishes first, or no (all).
			),
			$atts,
			'catalog_commerce'
		);
		if ( ! in_array( $atts['search'], array( 'yes', 'no' ), true ) ) {
			$atts['search'] = empty( cmm_settings()['search_show'] ) ? 'no' : 'yes';
		}

		// No id: every menu that is shown on the website (owner: “Show on the website”).
		if ( ! absint( $atts['id'] ) ) {
			return self::render_all( $atts );
		}

		$menu = CMM_DB::menu( $atts['id'] );
		if ( ! $menu ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'Restaurant Menu Manager: menu not found. Check the id in the shortcode.', 'restaurant-menu-manager' ) . '</p>' : '';
		}
		$preview = cmm_can_manage();
		$today   = cmm_now()->format( 'Y-m-d' );

		if ( 'published' !== $menu['status'] && ! $preview ) {
			return '';
		}
		if ( ! CMM_Quote::menu_in_season( $menu, $today ) && ! $preview ) {
			if ( $menu['active_from'] && $today < $menu['active_from'] ) {
				return '<p class="cmm-season-notice">' . esc_html( CMM_Quote::season_text( $menu ) ) . '</p>';
			}
			return '';
		}

		// A menu with shown menus inside it (“Breakfasts”): together with them – not when only some of
		// its dishes are asked for (category, dish, limit: a menu inside is not part of those; it
		// can have a block of its own, [cmm_dishes menu="…"], which its category button finds).
		$some     = '' !== self::att( $atts, 'category' ) || '' !== self::att( $atts, 'dish' ) || '' !== self::att( $atts, 'limit' );
		$children = $some ? array() : self::sub_menus( $menu );
		if ( $children ) {
			return self::render_group( array( $menu ), array( (int) $menu['id'] => $children ), $atts );
		}
		return self::render( $menu, $atts, $preview );
	}

	/* =====================================================================
	 * The parts of a menu as shortcodes of their own (cmm_shortcodes()).
	 * The dishes block ([cmm_dishes]) and the parts of the same "group" (by
	 * default all on the page) work together: front.js takes the search,
	 * category buttons, filters and menus from them as from its own.
	 * ================================================================== */

	/**
	 * A shortcode attribute as text ('' = not given).
	 *
	 * @param array  $atts Attributes.
	 * @param string $key  Name.
	 * @return string
	 */
	protected static function att( $atts, $key ) {
		return isset( $atts[ $key ] ) && is_scalar( $atts[ $key ] ) ? trim( (string) $atts[ $key ] ) : '';
	}

	/**
	 * ' data-group="…"' for a block that works together with the parts (none: '').
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	protected static function group_attr( $atts ) {
		if ( ! isset( $atts['group'] ) ) {
			return '';
		}
		return ' data-group="' . esc_attr( sanitize_key( (string) $atts['group'] ) ) . '"';
	}

	/**
	 * The opening of a part: the design's class and colours, so it looks as the menu.
	 *
	 * @param string $kind  search | categories | filters | menus | price.
	 * @param array  $atts  Attributes (group).
	 * @param string $class More classes.
	 * @return string
	 */
	protected static function part_open( $kind, $atts, $class = '' ) {
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' );
		$atts['group'] = self::att( $atts, 'group' );
		$class .= 'link' === cmm_settings()['add_view'] ? ' cmm--add-link' : '';
		return '<div class="cmm cmm-part cmm-part--' . esc_attr( $kind ) . ' cmm-design-' . esc_attr( cmm_design() ) . ( $class ? ' ' . esc_attr( trim( $class ) ) : '' ) . '"' . self::group_attr( $atts ) . ' style="' . esc_attr( self::style_vars() ) . '">';
	}

	/**
	 * A menu for a part: shown on the website (an administrator: any, as the preview).
	 *
	 * @param mixed $id Menu id.
	 * @return array|null
	 */
	protected static function part_menu( $id ) {
		$menu = absint( $id ) ? CMM_DB::menu( absint( $id ) ) : null;
		if ( ! $menu ) {
			return null;
		}
		if ( cmm_can_manage() ) {
			return $menu;
		}
		return 'published' === $menu['status'] && CMM_Quote::menu_in_season( $menu, cmm_now()->format( 'Y-m-d' ) ) ? $menu : null;
	}

	/**
	 * For an administrator: what is wrong with a shortcode (visitors see nothing).
	 *
	 * @param string $text Message.
	 * @return string
	 */
	protected static function part_notice( $text ) {
		return cmm_can_manage() ? '<p class="cmm-admin-notice">Restaurant Menu Manager: ' . esc_html( $text ) . '</p>' : '';
	}

	/**
	 * Only some of the dishes (category, dish, limit of the shortcode).
	 * A chosen sub-category becomes a section of its own.
	 *
	 * @param array $sections Sections of sections().
	 * @param array $atts     Attributes.
	 * @return array
	 */
	protected static function pick_sections( $sections, $atts ) {
		$cats  = cmm_parse_ids( self::att( $atts, 'category' ) );
		$dish  = cmm_parse_ids( self::att( $atts, 'dish' ) );
		$limit = absint( self::att( $atts, 'limit' ) );
		if ( ! $cats && ! $dish && ! $limit ) {
			return $sections;
		}
		if ( $cats ) {
			$picked = array();
			foreach ( $sections as $sec ) {
				if ( in_array( (int) $sec['category']['id'], $cats, true ) ) {
					$picked[] = $sec;
					continue;
				}
				foreach ( $sec['children'] as $child ) {
					if ( in_array( (int) $child['category']['id'], $cats, true ) ) {
						$picked[] = array( 'category' => $child['category'], 'dishes' => $child['dishes'], 'children' => array() );
					}
				}
			}
			$sections = $picked;
		}
		$keep = static function ( $d ) use ( $dish ) {
			return ! $dish || in_array( (int) $d['id'], $dish, true );
		};
		$left = $limit ? $limit : PHP_INT_MAX;
		$out  = array();
		foreach ( $sections as $sec ) {
			$sec['dishes'] = array_slice( array_values( array_filter( $sec['dishes'], $keep ) ), 0, $left );
			$left         -= count( $sec['dishes'] );
			$children      = array();
			foreach ( $sec['children'] as $child ) {
				$child['dishes'] = array_slice( array_values( array_filter( $child['dishes'], $keep ) ), 0, max( 0, $left ) );
				$left           -= count( $child['dishes'] );
				if ( $child['dishes'] ) {
					$children[] = $child;
				}
			}
			$sec['children'] = $children;
			if ( $sec['dishes'] || $sec['children'] ) {
				$out[] = $sec;
			}
			if ( $left <= 0 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The menus as tabs (“All · Breakfast · Lunch …”), for several menus.
	 * Buttons with a picture (Settings → Appearance → Choosing a menu): the
	 * picture of the menu before its name, the size and shape as set; a menu
	 * without a picture only its name, “All” four small squares.
	 *
	 * @param array $top  Menus.
	 * @param bool  $jump Buttons going to the menu on the page ([cmm_menus menus="…"]).
	 * @param bool  $pics Buttons with a picture.
	 * @param array $off  The screens without it (cmm_menu_pics_off()).
	 * @return string
	 */
	protected static function menu_tabs( $top, $jump = false, $pics = false, $off = array() ) {
		$s     = cmm_settings();
		$cls   = self::tabs_classes() . ( $pics ? ' cmm-nav--pics cmm-nav--pics-dev' . cmm_dev_classes( $off, 'cmm-nav--nopics' ) : '' );
		$style = '';
		if ( $pics ) {
			// The picture's size and shape on each screen (empty: as the larger one).
			$img   = cmm_dev_chain( $s['menunav_img'], '32' );
			$shape = cmm_dev_chain( $s['menunav_shape'], 'round' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$style .= '--cmm-chip-img-' . $dev . ':' . max( 20, min( 64, (int) $img[ $dev ] ) ) . 'px;--cmm-chip-r-' . $dev . ':' . ( 'rounded' === $shape[ $dev ] ? '22%' : '50%' ) . ';';
			}
		}
		$style .= self::tabs_vars();
		$name  = static function ( $text, $pic ) use ( $pics ) {
			return $pics ? $pic . '<span class="cmm-chip__name">' . esc_html( $text ) . '</span>' : esc_html( $text );
		};
		$out = '<nav class="cmm-nav cmm-nav--menus ' . esc_attr( $cls ) . '" style="' . esc_attr( $style ) . '" aria-label="' . esc_attr__( 'Menus', 'restaurant-menu-manager' ) . '">' . ( $jump ? '' : '<button type="button" class="cmm-chip is-active" data-menu-filter="" aria-pressed="true">' . $name( __( 'All', 'restaurant-menu-manager' ), $pics ? self::chip_pic( 0, '', true ) : '' ) . '</button>' );
		foreach ( $top as $m ) {
			$label = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$image = $pics && ! empty( $m['settings']['image_id'] ) ? cmm_image_id( (int) $m['settings']['image_id'] ) : 0;
			$pic   = $image ? self::chip_pic( $image, $label ) : '';
			// A button, not a “#” link: some themes (e.g. TheFox) scroll the page to every “#” link clicked.
			$out .= '<button type="button" class="cmm-chip"' . ( $jump ? ' data-menu-jump="' . esc_attr( $m['id'] ) . '"' : ' data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false"' ) . '>' . $name( $label, $pic ) . '</button>';
		}
		return $out . '</nav>';
	}

	/**
	 * [cmm_menu id="1"]: the whole menu, as [catalog_commerce] (menu="1" works too).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu( $atts ) {
		$atts = (array) $atts;
		if ( ! isset( $atts['id'] ) && isset( $atts['menu'] ) ) {
			$atts['id'] = $atts['menu'];
		}
		return self::shortcode( $atts );
	}

	/**
	 * [cmm_dishes menu="1" category="5" dish="3,7" limit="6"
	 * layout="grid" images="yes" order="yes" price="yes" group=""]: the dish
	 * cards only. Without menu: all menus shown on the website, chosen with
	 * [cmm_menus]. Search, categories and filters: [cmm_search],
	 * [cmm_categories], [cmm_filters] (the same group).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dishes( $atts ) {
		$atts  = (array) $atts;
		$given = array_intersect_key( $atts, array_flip( array( 'layout', 'images', 'order', 'price', 'category', 'dish', 'limit', 'title', 'intro', 'legend', 'schema', 'print', 'heading', 'cat_image', 'cat_desc', 'more' ) ) );
		return self::shortcode(
			array_merge(
				array(
					'id'      => isset( $atts['menu'] ) ? $atts['menu'] : ( isset( $atts['id'] ) ? $atts['id'] : '' ),
					'title'   => 'no',
					'intro'   => 'no',
					'search'  => 'no',
					'filters' => 'no',
					'nav'     => 'no',
					'legend'  => 'no',
					'menus'   => 'none',
					'group'   => self::att( $atts, 'group' ),
				),
				$given
			)
		);
	}

	/**
	 * [cmm_dish id="12" menu="1"]: one dish card. Without menu: the first
	 * menu shown on the website that has the dish.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dish( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		if ( ! $id ) {
			return self::part_notice( __( 'give the dish: [cmm_dish id="…"].', 'restaurant-menu-manager' ) );
		}
		$menu = absint( self::att( $atts, 'menu' ) );
		$menu = $menu ? $menu : self::dish_menu( $id );
		if ( ! $menu ) {
			return self::part_notice( __( 'the dish is in no menu shown on the website.', 'restaurant-menu-manager' ) );
		}
		unset( $atts['id'] );
		return self::shortcode_dishes( array_merge( array( 'schema' => 'no' ), $atts, array( 'menu' => $menu, 'dish' => $id, 'category' => '', 'limit' => '' ) ) );
	}

	/**
	 * [cmm_search group=""]: the search field (Settings → Appearance → Search).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_search( $atts ) {
		$atts = (array) $atts;
		return self::part_open( 'search', $atts ) . self::search_html( 'cmm-part-' . ( ++self::$instance ) ) . '</div>';
	}

	/**
	 * [cmm_filters group=""]: the diet buttons and the allergy filter.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_filters( $atts ) {
		$atts = (array) $atts;
		$filters = self::filters_html( cmm_diets(), cmm_allergens() );
		return '' === $filters ? self::part_notice( __( 'the filters are turned off (Settings → Appearance → Filters).', 'restaurant-menu-manager' ) ) : self::part_open( 'filters', $atts ) . $filters . '</div>';
	}

	/**
	 * [cmm_categories menu="1" layout="row|column" group=""]: the category
	 * buttons of a menu (“All · Starters · Mains …”); column: one under
	 * another, e.g. in a sidebar.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_categories( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) ? self::att( $atts, 'menu' ) : self::att( $atts, 'id' ) );
		if ( ! $menu ) {
			return self::part_notice( __( 'give a menu shown on the website: [cmm_categories menu="…"].', 'restaurant-menu-manager' ) );
		}
		if ( 'fixed' === $menu['menu_type'] ) {
			return ''; // A complex menu: one list, no categories to choose.
		}
		$sections = self::sections( $menu, CMM_Quote::catalogue( $menu ) );
		$mid      = (int) $menu['id'];
		$column   = 'column' === self::att( $atts, 'layout' );
		// Staying at the top: the buttons themselves; pictures: a small copy of them (front.js setupCompact()).
		$sticky   = empty( cmm_settings()['cat_sticky'] ) || $column ? '' : ( 'images' === cmm_cat_view() ? ' cmm-part--sticktiles' : ' cmm-part--sticky' );
		$classes  = trim( ( $column ? 'cmm-part--column' : '' ) . $sticky );
		return self::part_open( 'categories', $atts, $classes ) . self::category_nav( $mid, $sections, self::sub_menus( $menu ) ) . '</div>';
	}

	/**
	 * [cmm_menus view="tabs|images" group=""]: the menus to choose one, for
	 * [cmm_dishes] without menu (all menus).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menus( $atts ) {
		$atts = (array) $atts;
		// menus="28,29": the cards of these menus only (in this order, sub-menus too), no “All”; a click goes
		// down to the menu on the same page ([cmm_dishes menu="28"] …) instead of choosing it.
		$only = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', self::att( $atts, 'menus' ) ) ) ) ) );
		if ( $only ) {
			$shown = self::visible_menus();
			$top   = array();
			foreach ( $only as $id ) {
				if ( isset( $shown[ $id ] ) ) {
					$top[] = $shown[ $id ];
				}
			}
			if ( ! $top ) {
				return self::part_notice( __( 'none of the menus given is shown on the website: [cmm_menus menus="…"].', 'restaurant-menu-manager' ) );
			}
			$view = in_array( self::att( $atts, 'view' ), array( 'tabs', 'chips', 'images' ), true ) ? self::att( $atts, 'view' ) : cmm_settings()['menus_nav'];
			return self::part_open( 'menus', $atts ) . ( 'images' === $view ? self::menu_tiles( $top, true ) : self::menu_tabs( $top, true, cmm_menu_pics( $view ), cmm_menu_pics_off( $view ) ) ) . '</div>';
		}
		$top  = array_values(
			array_filter(
				self::visible_menus(),
				static function ( $m ) {
					return ! $m['parent_id'];
				}
			)
		);
		if ( count( $top ) < 2 ) {
			return self::part_notice( __( 'fewer than two menus are shown on the website: nothing to choose.', 'restaurant-menu-manager' ) );
		}
		$view = in_array( self::att( $atts, 'view' ), array( 'tabs', 'chips', 'images' ), true ) ? self::att( $atts, 'view' ) : cmm_settings()['menus_nav'];
		$jump = 'anchor' === cmm_menu_mode(); // Choosing a menu → Behaviour: scroll to the menu (all stay), no “All”.
		return self::part_open( 'menus', $atts, self::menus_stick_class( 'images' === $view ) ) . ( 'images' === $view ? self::menu_tiles( $top, $jump ) : self::menu_tabs( $top, $jump, cmm_menu_pics( $view ), cmm_menu_pics_off( $view ) ) ) . '</div>';
	}

	/**
	 * The classes of the menu choice staying at the top while scrolling (Choosing a menu → Behaviour): the tabs
	 * themselves, the pictures a small copy of them (front.js setupCompact()); its own space above (--cmm-mtop-…).
	 *
	 * @param bool $images The menus as pictures.
	 * @return string
	 */
	protected static function menus_stick_class( $images ) {
		if ( empty( cmm_settings()['menunav_sticky'] ) ) {
			return '';
		}
		return ( $images ? ' cmm-part--sticktiles' : ' cmm-part--sticky' ) . ( cmm_menu_offsets() ? ' has-menutop' : '' );
	}

	/**
	 * [cmm_menu_price menu="1"]: a complex menu's price and “Add the menu”
	 * (then [cmm_dishes menu="1" price="no"] for its dishes).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu_price( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) ? self::att( $atts, 'menu' ) : self::att( $atts, 'id' ) );
		if ( ! $menu || 'fixed' !== $menu['menu_type'] ) {
			return self::part_notice( __( 'give a complex menu (fixed price) shown on the website: [cmm_menu_price menu="…"].', 'restaurant-menu-manager' ) );
		}
		$ordering = $menu['ordering'] && 'no' !== self::att( $atts, 'order' ) && ( 'published' === $menu['status'] || cmm_can_manage() );
		return self::part_open( 'price', $atts ) . self::fixed_block( $menu, cmm_settings(), $ordering ) . '</div>';
	}

	/**
	 * Menus that are shown on the website now: published and in season.
	 *
	 * @return array id => menu, in the order of the menus page.
	 */
	protected static function visible_menus() {
		$today = cmm_now()->format( 'Y-m-d' );
		$out   = array();
		foreach ( CMM_DB::menus() as $m ) {
			if ( 'published' === $m['status'] && CMM_Quote::menu_in_season( $m, $today ) ) {
				$out[ (int) $m['id'] ] = $m;
			}
		}
		return $out;
	}

	/**
	 * The shown menus inside a menu (“Breakfasts” → the complex breakfasts).
	 *
	 * @param int   $parent  Menu id.
	 * @param array $visible visible_menus().
	 * @return array
	 */
	protected static function child_menus( $parent, $visible ) {
		return array_values(
			array_filter(
				$visible,
				static function ( $m ) use ( $parent ) {
					return (int) $m['parent_id'] === (int) $parent;
				}
			)
		);
	}

	/**
	 * The shown menus inside a top menu (a menu inside another has none).
	 *
	 * @param array $menu Menu.
	 * @return array
	 */
	protected static function sub_menus( $menu ) {
		return $menu['parent_id'] ? array() : self::child_menus( $menu['id'], self::visible_menus() );
	}

	/**
	 * All menus shown on the website ([catalog_commerce] without id), in the
	 * order of the menus page. Menus inside another menu are shown inside it;
	 * a hidden parent hides its menus too. Hidden menus are left out for
	 * everybody (also administrators), so the owner sees the page as a
	 * visitor does.
	 *
	 * @param array $atts Shortcode attributes.
	 */
	public static function render_all( $atts ) {
		$visible = self::visible_menus();
		$top     = array();
		$kids    = array();
		foreach ( $visible as $id => $m ) {
			if ( ! $m['parent_id'] ) {
				$top[]       = $m;
				$kids[ $id ] = self::child_menus( $id, $visible );
			}
		}
		if ( ! $top ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'No menu is shown on the website now. Turn on “Show on the website” in a menu.', 'restaurant-menu-manager' ) . '</p>' : '';
		}
		return self::render_group( $top, $kids, $atts );
	}

	/**
	 * Several menus: the menus as pictures to choose one (Settings →
	 * Appearance, or menus="images"), in one of the layouts of
	 * cmm_menu_tile_layouts(). A menu without a picture shows the first letter
	 * of its name; “All” its own picture or four small squares.
	 *
	 * @param array $top Menus of their own.
	 */
	public static function menu_tiles( $top, $jump = false ) {
		$s     = cmm_settings();
		$today = cmm_now()->format( 'Y-m-d' );
		$tiles = '';
		$total = 0;
		foreach ( $top as $m ) {
			$name   = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$n      = count( CMM_Quote::catalogue( $m, $today ) ); // Dishes shown now.
			$total += $n;
			$tiles .= self::tile( $jump ? ' data-menu-jump="' . esc_attr( $m['id'] ) . '"' : ' data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false"', $name, self::tile_pic( isset( $m['settings']['image_id'] ) ? $m['settings']['image_id'] : 0, $name ), $n, false, $s );
		}
		// “All”: own picture (Settings → Appearance) or four small squares.
		$all = $jump ? '' : self::tile( ' data-menu-filter="" aria-pressed="true"', __( 'All', 'restaurant-menu-manager' ), self::tile_pic( $s['menus_all_img'], '', true ), $total, true, $s );
		return self::tiles_nav( $s, $all . $tiles, 'cmm-nav--menus', __( 'Menus', 'restaurant-menu-manager' ) );
	}

	/**
	 * One picture button: the picture and the name (and the number of dishes,
	 * as set) inside the inner space (__in: between the frame and the picture).
	 *
	 * @param string $attrs  Its own attributes (escaped).
	 * @param string $name   Name.
	 * @param string $pic    tile_pic().
	 * @param int    $n      Number of dishes.
	 * @param bool   $active Lit.
	 * @param array  $s      Settings of the pictures (menus_…).
	 * @return string
	 */
	protected static function tile( $attrs, $name, $pic, $n, $active, $s ) {
		/* translators: %d: number of dishes */
		$sub = empty( $s['menus_tile_count'] ) ? '' : '<span class="cmm-menutile__count">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'restaurant-menu-manager' ), $n ) ) . '</span>';
		return '<button type="button" class="cmm-chip cmm-menutile' . ( $active ? ' is-active' : '' ) . '"' . $attrs . '>' .
			'<span class="cmm-menutile__in">' . $pic . '<span class="cmm-menutile__cap"><span class="cmm-menutile__name">' . esc_html( $name ) . '</span>' . $sub . '</span></span></button>';
	}

	/**
	 * The picture of a picture button: the image, else the first letter of the
	 * name (“All”: four small squares).
	 *
	 * @param int    $image Attachment id.
	 * @param string $name  Name.
	 * @param bool   $all   “All”.
	 * @return string
	 */
	protected static function tile_pic( $image, $name, $all = false ) {
		$img = (int) $image ? wp_get_attachment_image( (int) $image, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		if ( $img ) {
			return '<span class="cmm-menutile__img">' . $img . '</span>';
		}
		if ( $all ) {
			return '<span class="cmm-menutile__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		}
		return '<span class="cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span></span>';
	}

	/**
	 * A row of picture buttons with the look of Settings → Appearance (the
	 * menus' pictures, or the categories' own read as them: cmm_cats_view()).
	 *
	 * @param array  $s     Settings (menus_…).
	 * @param string $tiles The buttons (tile()).
	 * @param string $class Class of the row (cmm-nav--menus …).
	 * @param string $label Its name for screen readers.
	 * @param string $attrs More attributes (escaped).
	 * @return string
	 */
	protected static function tiles_nav( $s, $tiles, $class, $label, $attrs = '' ) {
		$s      = cmm_menus_preset_view( cmm_menus_label_view( cmm_menus_box_view( cmm_tile_migrate( $s ) ) ) ); // Its switch off: the standard margin, border, padding & radius; the menu pictures' texts.
		$layout = 'band' === $s['menus_tile'] ? 'above' : $s['menus_tile']; // “band” was the earlier name.
		$layout = 'bottom' === $layout ? 'bottom' : 'below'; // Under (Default) or on the picture (the category pictures too).
		$s['menus_tile'] = $layout;
		// The name on the picture: the shade of the picture (empty: a gradient after the name).
		$shade  = 'bottom' === $layout && in_array( $s['menus_shade'], array( 'flat', 'none' ), true ) ? ' is-shade-' . $s['menus_shade'] : '';
		$shade .= empty( $s['menus_zoom'] ) ? ' no-zoom' : ''; // The picture does not grow on hover.
		// A grid or one row scrolling sideways, on each screen (empty: as the larger screen).
		$rows = '';
		foreach ( cmm_dev_chain( $s['menus_row'], 'grid' ) as $dev => $row ) {
			$rows .= ' cmm-menutiles--' . ( 'row' === $row ? 'row' : 'grid' ) . '-' . $dev;
		}
		$cols = (array) $s['menus_cols'];
		$gap  = cmm_dev_chain( $s['menus_gap'], '16' ); // Empty: the standard 16 px, a tablet / phone the larger screen's.
		$vars = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-cols-' . $dev . ':' . max( 1, min( 6, (int) ( isset( $cols[ $dev ] ) ? $cols[ $dev ] : 3 ) ) ) . ';--cmm-gap-' . $dev . ':' . max( 0, min( 60, (int) $gap[ $dev ] ) ) . 'px;';
		}
		// Shape: own ratio on each screen (else the larger screen's, the computer the preset's), corners, frame.
		$ratio = 'own';
		$pairs = cmm_tile_ratio_pairs( $s );
		$prev  = cmm_menus_preset( $s )['ratio'];
		foreach ( $pairs as $dev => $pair ) {
			$prev  = '' !== $pair[0] ? $pair : $prev;
			$vars .= '--cmm-tile-ratio-' . $dev . ':' . $prev[0] . ' / ' . $prev[1] . ';';
		}
		// Outer space, frame, inner space and corners on each screen (an empty tablet / phone value: the larger screen's).
		$r_unit  = cmm_box_units( $s['menus_radius_unit'] );
		$m_unit  = cmm_box_units( $s['menus_margin_unit'] );
		$p_unit  = cmm_box_units( $s['menus_padding_unit'] );
		$radius  = cmm_box_resolved( cmm_menus_radius( $s ), 0 );
		$border  = cmm_box_resolved( cmm_box_value( $s['menus_border'], cmm_box_max() ), 0 );
		$margin  = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_margin'], cmm_box_max() ), $m_unit, 50 ), 0 );
		$padding = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_padding'], cmm_box_max() ), $p_unit, 50 ), 0 );
		// Four numbers with their own units: “10px 5% 10px 5%”.
		$css = static function ( $nums, $units ) {
			$out = array();
			foreach ( $nums as $i => $n ) {
				$out[] = $n . $units[ $i ];
			}
			return implode( ' ', $out );
		};
		// The picture's corners inside the inner space: the frame's, less the space at that corner (px with px).
		$inner_of = static function ( $rad, $dev ) use ( $r_unit, $p_unit, $padding ) {
			$inner = array();
			$sides = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // Corner => its two sides.
			foreach ( $rad as $i => $r ) {
				$a       = $sides[ $i ][0];
				$b       = $sides[ $i ][1];
				$pad     = 'px' === $p_unit[ $a ] && 'px' === $p_unit[ $b ] ? max( $padding[ $dev ][ $a ], $padding[ $dev ][ $b ] ) : 0;
				$inner[] = '%' === $r_unit[ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			return implode( ' ', $inner );
		};
		// hover / active: the frame over the picture (empty: none), the corners (empty: as normal).
		$frames = array();
		$radii  = array();
		foreach ( array( 'hover', 'active' ) as $st ) {
			$frames[ $st ] = cmm_box_resolved( cmm_box_value( $s[ 'menus_border_' . $st ], cmm_box_max() ), 0 );
			$own           = cmm_box_clamp( cmm_box_value( $s[ 'menus_radius_' . $st ], cmm_radius_max() ), $r_unit, 50 );
			$set           = false;
			foreach ( $own as $parts ) {
				foreach ( $parts as $v ) {
					$set = $set || '' !== $v;
				}
			}
			if ( $set ) {
				// An empty corner: the larger screen's own one of this state, else normal's on that screen.
				$from = array_fill( 0, 4, false ); // The larger screen's value came from this state.
				$prev = array_fill( 0, 4, 0 );
				foreach ( array( 'd', 't', 'm' ) as $dev ) {
					foreach ( $own[ $dev ] as $i => $v ) {
						if ( '' !== $v ) {
							$val        = (int) $v;
							$from[ $i ] = true;
						} elseif ( $from[ $i ] ) {
							$val = $prev[ $i ];
						} else {
							$val = $radius[ $dev ][ $i ];
						}
						$radii[ $st ][ $dev ][ $i ] = $val;
						$prev[ $i ]                 = $val;
					}
				}
			}
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-tile-r-' . $dev . ':' . $css( $radius[ $dev ], $r_unit ) . ';' .
				'--cmm-tile-ri-' . $dev . ':' . $inner_of( $radius[ $dev ], $dev ) . ';' .
				'--cmm-tile-bw-' . $dev . ':' . implode( 'px ', $border[ $dev ] ) . 'px;' .
				'--cmm-tile-m-' . $dev . ':' . $css( $margin[ $dev ], $m_unit ) . ';' .
				'--cmm-tile-p-' . $dev . ':' . $css( $padding[ $dev ], $p_unit ) . ';' .
				'--cmm-tile-hfw-' . $dev . ':' . implode( 'px ', $frames['hover'][ $dev ] ) . 'px;' .
				'--cmm-tile-afw-' . $dev . ':' . implode( 'px ', $frames['active'][ $dev ] ) . 'px;';
			foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
				if ( isset( $radii[ $st ] ) ) {
					$vars .= '--cmm-tile-' . $p . 'r-' . $dev . ':' . $css( $radii[ $st ][ $dev ], $r_unit ) . ';--cmm-tile-' . $p . 'ri-' . $dev . ':' . $inner_of( $radii[ $st ][ $dev ], $dev ) . ';';
				}
			}
		}
		// Shadow: on, always there (also under the mouse); off, none.
		// hover / active: the shadow as normal, its own (empty numbers: normal's), or none.
		$shadow = cmm_shadow_css( $s, 'menus' );
		$vars  .= '--cmm-tile-sh:' . $shadow['normal'] . ';--cmm-tile-shh:' . $shadow['hover'] . ';--cmm-tile-sha:' . $shadow['active'] . ';';
		$styles = array( 'solid', 'dashed', 'dotted', 'double' );
		$vars  .= '--cmm-tile-bs:' . ( in_array( $s['menus_border_style'], $styles, true ) ? $s['menus_border_style'] : 'solid' ) . ';';
		$state_classes = '';
		foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
			if ( in_array( $s[ 'menus_border_style_' . $st ], $styles, true ) ) {
				$vars .= '--cmm-tile-' . $p . 'bs:' . $s[ 'menus_border_style_' . $st ] . ';';
			}
			$col = cmm_sanitize_color( $s[ 'menus_border_color_' . $st ] );
			if ( $col ) {
				$vars .= '--cmm-tile-' . $p . 'bc:' . $col . ';';
			}
		}
		// The name's colour (a class, so the layout's own colour stays when empty), the darkening (Darken).
		foreach ( array( '' => '', '_hover' => 'h', '_active' => 'a' ) as $sfx => $p ) {
			$col = cmm_sanitize_color( $s[ 'menus_name_color' . $sfx ] );
			if ( $col ) {
				$vars          .= '--cmm-tile-nc' . $p . ':' . $col . ';';
				$state_classes .= ' has-nc' . $p;
			}
			$ovc = cmm_overlay_color( $s[ 'menus_overlay' . $sfx ] );
			if ( $ovc ) {
				$vars .= '--cmm-tile-ovc' . $p . ':' . $ovc . ';';
			}
		}
		$bc    = cmm_sanitize_color( $s['menus_border_color'] );
		if ( $bc ) {
			$vars .= '--cmm-tile-bc:' . $bc . ';';
		}
		// The photo's own corners on each screen (empty: the larger screen's; none set: the frame's, less the inner space).
		$imr = cmm_dev_chain( isset( $s['menus_img_radius'] ) ? $s['menus_img_radius'] : '', '' );
		if ( '' !== implode( '', $imr ) ) {
			foreach ( $imr as $dev => $r ) {
				$vars .= '--cmm-tile-imr-' . $dev . ':' . max( 0, min( 200, (int) $r ) ) . 'px;';
			}
			$state_classes .= ' has-imr';
		}
		// The category pictures: an empty font of the label (“As now”) is the name of a category's
		// (Appearance → Categories → Name: its font and italic), so the name is the same everywhere.
		if ( false !== strpos( $class, 'cmm-nav--cats' ) ) {
			if ( '' === (string) $s['menus_name_font'] && isset( $s['type_cat_font'] ) ) {
				$s['menus_name_font'] = cmm_type_value( 'font', $s['type_cat_font'] );
			}
			if ( '' === implode( '', cmm_dev_values( $s['menus_name_style'] ) ) && isset( $s['type_cat_style'] ) ) {
				$s['menus_name_style'] = $s['type_cat_style'];
			}
		}
		// The label: its font on each screen, the box behind it, the number of dishes (only what is set).
		$label_css      = cmm_tile_label_css( $s );
		$vars          .= $label_css[0];
		$state_classes .= $label_css[1];
		return '<nav style="' . esc_attr( $vars ) . '" class="cmm-nav ' . esc_attr( $class ) . ' cmm-menutiles' . esc_attr( $rows ) . ' cmm-menutiles--' . esc_attr( $layout . $shade ) . ( '' !== $ratio ? ' has-ratio' : '' ) . esc_attr( $state_classes ) . '"' . $attrs . ' aria-label="' . esc_attr( $label ) . '">' . $tiles . '</nav>';
	}

	/**
	 * Classes of the menu tabs (Settings → Appearance): the look.
	 *
	 * @return string
	 */
	protected static function tabs_classes( $s = null ) {
		return 'cmm-tabs cmm-tabs--' . cmm_tab_style( $s ? $s : cmm_settings() )['key'];
	}

	/**
	 * The menu tabs' CSS variables: on each screen the gap, margin, border,
	 * padding and corners; the colours and shadows of each state; the text.
	 * Empty settings: the look's (cmm_tab_styles()).
	 *
	 * @return string
	 */
	protected static function tabs_vars( $s = null ) {
		$s     = $s ? $s : cmm_settings(); // cmm_chips_view(): the category / filter buttons' own look.
		$look  = cmm_tab_style( $s );
		$vars  = '';
		$gap   = (array) $s['tabs_gap'];
		$prev  = (int) $look['gap'];
		$own   = cmm_tabs_box_on( $s ); // Off: the look's numbers, in px.
		$units = array(
			'margin'  => cmm_box_units( $own ? $s['tabs_margin_unit'] : 'px' ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $own ? $s['tabs_padding_unit'] : 'px' ),
			'radius'  => cmm_box_units( $own ? $s['tabs_radius_unit'] : 'px' ),
		);
		$boxes = array();
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$boxes[ $v ] = array( cmm_tab_box( $s, $g ), $units[ $g ] );
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$g     = isset( $gap[ $dev ] ) && '' !== (string) $gap[ $dev ] && is_numeric( $gap[ $dev ] ) ? max( 0, min( 60, (int) $gap[ $dev ] ) ) : $prev;
			$prev  = $g;
			$vars .= '--cmm-tab-gap-' . $dev . ':' . $g . 'px;';
			foreach ( $boxes as $v => $b ) {
				$parts = array();
				foreach ( $b[0][ $dev ] as $i => $n ) {
					$parts[] = $n . $b[1][ $i ];
				}
				$vars .= '--cmm-tab-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( ! $own ) {
			$s['tabs_bcolor'] = $s['tabs_bcolor_hover'] = $s['tabs_bcolor_active'] = ''; // Off: the look's border colour too.
			// The menu and category tabs, the filter buttons (their Style): the look's background and no shadow too.
			$s['tabs_bg'] = $s['tabs_bg_hover'] = $s['tabs_bg_active'] = '';
			foreach ( preg_grep( '/^tabs_shadow/', array_keys( cmm_default_settings() ) ) as $k ) {
				$s[ $k ] = cmm_default_settings()[ $k ];
			}
		}
		foreach ( cmm_tab_colors( $s ) as $st => $c ) {
			$p     = array( 'normal' => '', 'hover' => 'h', 'active' => 'a' )[ $st ];
			$vars .= '--cmm-tab-' . $p . 'bg:' . $c['bg'] . ';--cmm-tab-' . $p . 'c:' . $c['color'] . ';--cmm-tab-' . $p . 'bc:' . $c['bcolor'] . ';';
		}
		$shadow = cmm_shadow_css( $s, 'tabs' );
		$vars  .= '--cmm-tab-sh:' . $shadow['normal'] . ';--cmm-tab-shh:' . $shadow['hover'] . ';--cmm-tab-sha:' . $shadow['active'] . ';';
		if ( $own && in_array( $s['tabs_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-tab-bs:' . $s['tabs_border_style'] . ';';
		}
		// On each screen (empty: the larger screen's): where they stand, scroll or wrap, the text.
		$align = cmm_dev_chain( $s['tabs_align'], 'start' );
		$wrap  = cmm_dev_chain( $s['tabs_wrap'], 'scroll' );
		$fs    = cmm_dev_chain( $s['tabs_font_size'] );
		$fw    = cmm_dev_chain( $s['tabs_font_weight'] );
		$tt    = cmm_dev_chain( $s['tabs_transform'] );
		$ls    = cmm_dev_chain( $s['tabs_letter'] );
		$lh    = cmm_dev_chain( isset( $s['tabs_line'] ) ? $s['tabs_line'] : '' );
		if ( isset( $s['tabs_font'] ) && in_array( $s['tabs_font'], array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-tab-ff:var(' . ( 'heading' === $s['tabs_font'] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
		}
		// justify-content, the tabs' flex, the segmented box's width and margins.
		$places = array(
			'start'   => array( 'flex-start', 'none', 'fit-content', '0', '0' ),
			'center'  => array( 'safe center', 'none', 'fit-content', 'auto', 'auto' ),
			'end'     => array( 'safe flex-end', 'none', 'fit-content', 'auto', '0' ),
			'stretch' => array( 'flex-start', '1 0 auto', 'auto', '0', '0' ),
		);
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$pl    = isset( $places[ $align[ $dev ] ] ) ? $places[ $align[ $dev ] ] : $places['start'];
			$vars .= '--cmm-tab-jc-' . $dev . ':' . $pl[0] . ';--cmm-tab-fx-' . $dev . ':' . $pl[1] . ';--cmm-tab-sw-' . $dev . ':' . $pl[2] . ';--cmm-tab-ml-' . $dev . ':' . $pl[3] . ';--cmm-tab-mr-' . $dev . ':' . $pl[4] . ';';
			$vars .= 'wrap' === $wrap[ $dev ] ? '--cmm-tab-wr-' . $dev . ':wrap;--cmm-tab-ox-' . $dev . ':visible;' : '--cmm-tab-wr-' . $dev . ':nowrap;--cmm-tab-ox-' . $dev . ':auto;';
			if ( is_numeric( $fs[ $dev ] ) ) {
				$vars .= '--cmm-tab-fs-' . $dev . ':' . max( 10, min( 40, (int) $fs[ $dev ] ) ) . 'px;';
			}
			if ( in_array( $fw[ $dev ], array( '300', '400', '500', '600', '700', '800' ), true ) ) {
				$vars .= '--cmm-tab-fw-' . $dev . ':' . $fw[ $dev ] . ';';
			}
			if ( in_array( $tt[ $dev ], array( 'uppercase', 'capitalize', 'none' ), true ) ) {
				$vars .= '--cmm-tab-tt-' . $dev . ':' . $tt[ $dev ] . ';';
			}
			if ( is_numeric( $ls[ $dev ] ) ) {
				$vars .= '--cmm-tab-ls-' . $dev . ':' . max( -2, min( 10, round( (float) $ls[ $dev ], 2 ) ) ) . 'px;';
			}
			if ( is_numeric( $lh[ $dev ] ) ) {
				$vars .= '--cmm-tab-lh-' . $dev . ':' . max( 0.8, min( 3, round( (float) $lh[ $dev ], 2 ) ) ) . ';';
			}
		}
		return $vars;
	}

	/**
	 * Menus with their menus inside. One menu without menus inside: as it is.
	 * Otherwise one search and one set of filters for all at the top, buttons
	 * “All · Breakfasts · Lunch …” when there are several menus (they wrap into
	 * more lines, so there can be many), and the menus one under another with
	 * their titles: first a menu's own dishes, then the menus inside it.
	 *
	 * @param array $top  Menus of their own.
	 * @param array $kids Menu id => menus inside it.
	 * @param array $atts Shortcode attributes.
	 */
	public static function render_group( $top, $kids, $atts ) {
		if ( 1 === count( $top ) && empty( $kids[ $top[0]['id'] ] ) ) {
			return self::render( $top[0], $atts, false );
		}

		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' );
		$uid = 'cmm-all-' . ( ++self::$instance );

		// Each menu without its own search, filters and category buttons (they are shared at the top).
		$inner = array_merge(
			$atts,
			array(
				'search'  => 'no',
				'filters' => 'no',
				'nav'     => 'no',
				'title'   => 'no',
				'menu_img' => 'no', // Its photo over its heading in the section (below).
				'schema'  => $atts['schema'],
				'group'   => null, // The group is the whole block's (front.js: setupMulti()).
			)
		);

		$out  = '<div class="cmm cmm-multi cmm-design-' . esc_attr( cmm_design() ) . '" id="' . esc_attr( $uid ) . '"' . self::group_attr( $atts ) . ' style="' . esc_attr( self::style_vars() ) . '">';
		$nav_view  = in_array( $atts['menus'], array( 'tabs', 'chips', 'images' ), true ) ? $atts['menus'] : cmm_settings()['menus_nav'];
		$as_images = 'images' === $nav_view;
		if ( 'none' === $atts['menus'] ) {
			$top_nav = false; // [cmm_dishes]: the menus are chosen with [cmm_menus].
		} else {
			$top_nav = count( $top ) > 1;
		}
		$search    = 'yes' === $atts['search'] ? self::search_html( $uid ) : '';
		$place     = $search ? self::search_place() : '';
		// Above the pictures of the menus: outside the (sticky) tools, which come after the pictures.
		if ( 'top' === $place && $top_nav && $as_images ) {
			$out  .= '<div class="cmm-searchtop">' . $search . '</div>';
			$place = '';
		}
		$jump = 'anchor' === cmm_menu_mode(); // Choosing a menu → Behaviour: scroll to the menu, all stay.
		if ( $top_nav && $as_images ) {
			// Staying at the top: a small copy of them (front.js setupCompact()).
			$stick = self::menus_stick_class( true );
			$out  .= $stick ? '<div class="cmm-menustick' . esc_attr( str_replace( ' cmm-part--sticktiles', '', $stick ) ) . '">' . self::menu_tiles( $top, $jump ) . '</div>' : self::menu_tiles( $top, $jump );
		}
		// One menu with menus inside it: its categories and those menus as buttons (front.js: setupMulti()).
		$cat_nav = '';
		if ( 1 === count( $top ) && 'yes' === $atts['nav'] && 'fixed' !== $top[0]['menu_type'] && ! empty( $kids[ $top[0]['id'] ] ) ) {
			$sections = self::pick_sections( self::sections( $top[0], CMM_Quote::catalogue( $top[0] ) ), $atts );
			$cat_nav  = self::category_nav( (int) $top[0]['id'], $sections, $kids[ $top[0]['id'] ] );
		}
		$filters = 'yes' === $atts['filters'] ? self::filters_html( cmm_diets(), cmm_allergens() ) : '';
		if ( $search || $filters || ( $top_nav && ! $as_images ) || $cat_nav ) {
			$out .= '<div class="cmm-tools' . self::tools_class( $cat_nav && 'images' === cmm_cat_view(), $top_nav && ! $as_images ) . '">';
			if ( 'top' === $place ) {
				$out .= $search;
			}
			if ( $top_nav && ! $as_images ) {
				$out .= self::menu_tabs( $top, $jump, cmm_menu_pics( $nav_view ), cmm_menu_pics_off( $nav_view ) );
			}
			$out .= $cat_nav;
			if ( 'below' === $place ) {
				$out .= $search;
			}
			$out .= 'filters' === $place ? '<div class="cmm-searchrow">' . $search . $filters . '</div>' : $filters;
			$out .= 'dishes' === $place ? $search : ''; // Over the dishes: under the filters.
			$out .= '</div>';
		}

		foreach ( $top as $m ) {
			$mid      = (int) $m['id'];
			$children = isset( $kids[ $mid ] ) ? $kids[ $mid ] : array();
			$out     .= '<section class="cmm-multi__menu" id="meny-' . esc_attr( $mid ) . '" data-menu-id="' . esc_attr( $mid ) . '">';
			$out .= self::menu_img( $m, cmm_settings() );
			if ( 'no' !== $atts['title'] ) {
				// As the heading of one menu (Appearance → Menu → Heading): off on a screen, only for screen readers there.
				$t_off = cmm_dev_off( cmm_settings()['menutitle_show'] );
				$out  .= '<h2 class="cmm-multi__title' . esc_attr( 3 === count( $t_off ) ? ' cmm-sr' : cmm_dev_classes( $t_off, 'cmm-sr' ) ) . '">' . esc_html( cmm_t( $m['name'], "menu_{$mid}_name" ) ) . '</h2>';
			}
			// A menu that only holds other menus has no dishes of its own – no “no dishes yet”.
			$out .= self::render( $m, array_merge( $inner, array( 'has_children' => $children ? 'yes' : 'no' ) ), false );
			foreach ( $children as $c ) {
				$cid  = (int) $c['id'];
				$out .= '<div class="cmm-multi__sub" id="meny-' . esc_attr( $cid ) . '">' .
					'<h3 class="cmm-multi__subtitle' . ( 'no' === self::att( $atts, 'heading' ) ? ' cmm-sr' : '' ) . '">' . esc_html( cmm_t( $c['name'], "menu_{$cid}_name" ) ) . '</h3>' .
					self::render( $c, $inner, false ) .
					'</div>';
			}
			$out .= '</section>';
		}
		$out .= '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';
		return $out . '</div>';
	}

	/**
	 * The search field (Settings → Appearance → Search): width, “×”, the
	 * number found, and where it looks (data-scope, read by front.js).
	 *
	 * @param string $uid Id of the menu block.
	 * @return string
	 */
	protected static function search_html( $uid ) {
		$s     = cmm_settings();
		$clear = ! empty( $s['search_clear'] );
		// The search button: icon / text / both, in the field or next to it, its colours.
		$btn   = '';
		$vars  = '';
		$place = '';
		$devs  = cmm_search_btn_devs( $s ); // On each screen; off on one: hidden there (a class).
		$nobtn = '';
		foreach ( $devs as $dev => $on ) {
			$nobtn .= $on ? '' : ' no-btn-' . $dev;
		}
		if ( in_array( true, $devs, true ) ) {
			$view  = in_array( $s['search_btn_view'], array( 'icon', 'text', 'both' ), true ) ? $s['search_btn_view'] : 'icon';
			$place = 'outside' === $s['search_btn_place'] ? 'outside' : 'inside';
			$label = __( 'Search', 'restaurant-menu-manager' );
			$icon  = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="2.2" fill="none"/><path d="M15.5 15.5L20 20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
			$btn   = '<button type="button" class="cmm-search__btn cmm-search__btn--' . $view . '"' . ( 'icon' === $view ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' .
				( 'text' !== $view ? $icon : '' ) . ( 'icon' !== $view ? '<span>' . esc_html( $label ) . '</span>' : '' ) . '</button>';
		}
		$vars .= self::search_field_vars( $s );
		$cls   = 'cmm-search cmm-search--full' . // The whole width (a narrow one was a setting before).
			( $clear ? ' has-clear' : '' ) . ( $btn ? ' has-btn cmm-search--btn-' . $place . $nobtn : '' );
		$out   = '<div class="' . esc_attr( $cls ) . '" data-scope="' . ( 'menu' === $s['search_scope'] ? 'menu' : 'all' ) . '"' . ( $vars ? ' style="' . esc_attr( $vars ) . '"' : '' ) . '>' .
			'<label class="cmm-sr" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'restaurant-menu-manager' ) . '</label>' .
			( 'outside' === $place ? '<span class="cmm-search__line">' : '' ) .
			'<span class="cmm-search__box"><input type="search" id="' . esc_attr( $uid ) . '-q" class="cmm-search__input" placeholder="' . esc_attr__( 'Search for dishes, ingredients or categories…', 'restaurant-menu-manager' ) . '" autocomplete="off" enterkeyhint="search">';
		if ( $clear ) {
			$out .= '<button type="button" class="cmm-search__clear" aria-label="' . esc_attr__( 'Clear the search', 'restaurant-menu-manager' ) . '" hidden><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none"/></svg></button>';
		}
		$out .= ( 'inside' === $place ? $btn : '' ) . '</span>' . ( 'outside' === $place ? $btn . '</span>' : '' );
		if ( ! empty( $s['search_count'] ) ) {
			$out .= '<p class="cmm-search__count" role="status" aria-live="polite" hidden>' . esc_html__( 'Dishes found:', 'restaurant-menu-manager' ) . ' <b></b></p>';
		}
		return $out . '</div>';
	}

	/**
	 * The dish cards' view (Settings → Appearance → Dish cards): classes and
	 * CSS variables of the grid or the list, the card's box, colours, shadow.
	 * Only what is set: nothing set, the cards are as they were.
	 *
	 * @param array  $s      Settings.
	 * @param string $layout grid | list | compact.
	 * @return array [ classes[], CSS variables ].
	 */
	protected static function dish_view( $s, $layout ) {
		$cls  = array();
		$vars = '';
		$devs = array( 'd', 't', 'm' );
		// On each screen: the values (with their standard), a class when one is set.
		$per_dev = static function ( $key, $v, $look, $css ) use ( &$cls, &$vars, $devs ) {
			$chain = cmm_dev_chain_look( $v, $look );
			$set   = false;
			foreach ( $devs as $dev ) {
				$set = $set || $chain[ $dev ][1];
			}
			if ( ! $set ) {
				return;
			}
			$cls[] = 'has-' . $key;
			foreach ( $devs as $dev ) {
				$vars .= '--cmm-' . $key . '-' . $dev . ':' . $css( $chain[ $dev ][0] ) . ';';
			}
		};
		$px  = static function ( $n ) {
			return max( 0, (int) $n ) . 'px';
		};
		if ( ! cmm_dish_box_on( $s ) ) { // Its switch off: the cards as now, their colours and shadow too (the ones set are kept for later).
			$s['dish_shadow']            = 0;
			$s['dish_shadow_mode_hover'] = '';
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'dish_' . $g ]           = array();
				$s[ 'dish_' . $g . '_unit' ] = 'px';
			}
			foreach ( array( 'border_style', 'bg', 'bcolor', 'bg_hover', 'bcolor_hover' ) as $k ) {
				$s[ 'dish_' . $k ] = '';
			}
		}
		$box_look = cmm_dish_looks( $s );
		if ( 'grid' === $layout ) {
			$box_look = $box_look[ cmm_dish_look_key( $s, 'grid' ) ];
			// The text on the photo: its own class (as the style “Text over the photo” before), its overlay and its colours.
			$cls[]    = 'cmm--gs-' . ( cmm_grid_on_photo( $s ) ? 'overlay' : ( isset( cmm_grid_styles()[ $s['grid_style'] ] ) ? $s['grid_style'] : 'classic' ) );
			$gshade = cmm_dish_pick( $s, 'grid_shade' );
			if ( cmm_grid_on_photo( $s ) && in_array( $gshade, array( 'flat', 'none' ), true ) ) {
				$cls[] = 'cmm--gov-' . $gshade;
				foreach ( array( '' => '', '_hover' => 'h' ) as $sfx => $p ) {
					$ovc = cmm_overlay_color( $s[ 'grid_overlay' . $sfx ] );
					if ( $ovc && 'flat' === $gshade ) {
						$vars .= '--cmm-g-ovc' . $p . ':' . $ovc . ';';
					}
				}
			}
			if ( ! empty( $s['grid_lift'] ) ) {
				$cls[] = 'cmm--lift';
			}
			// The preset: its class, its columns and gap where none are set (always written: they differ by preset).
			$preset = cmm_dish_preset( $s );
			$cls[]  = 'cmm--gp-' . ( isset( cmm_dish_presets()[ $s['dish_preset'] ] ) ? $s['dish_preset'] : 'classic' );
			$cols   = static function ( $n ) {
				return '' === $n || 'auto' === $n ? 'repeat(auto-fill, minmax(250px, 1fr))' : 'repeat(' . max( 1, min( 6, (int) $n ) ) . ', minmax(0, 1fr))';
			};
			foreach ( array( 'g-cols' => array( $s['grid_cols'], $preset['cols'], $cols ), 'g-gap' => array( $s['grid_gap'], $preset['gap'], $px ) ) as $key => $one ) {
				$cls[] = 'has-' . $key;
				foreach ( cmm_dev_chain_look( $one[0], $one[1] ) as $dev => $pair ) {
					$vars .= '--cmm-' . $key . '-' . $dev . ':' . $one[2]( $pair[0] ) . ';';
				}
			}
			// The pictures' proportions on each screen (empty: the larger screen's, or the preset's).
			$ratios = array_filter( cmm_grid_ratio_css( $s ) );
			if ( $ratios ) {
				$cls[] = 'has-g-ratio';
				foreach ( $ratios as $dev => $ratio ) {
					$vars .= '--cmm-g-ratio-' . $dev . ':' . $ratio . ';--cmm-g-ih-' . $dev . ':auto;';
				}
			}
			if ( 'image' === $s['grid_price'] ) {
				$cls[] = 'cmm--price-img';
			}
		} else {
			$style    = cmm_list_style( $s, $layout );
			$lines    = 'lines' === $style;
			$box_look = $box_look[ cmm_dish_look_key( $s, $layout ) ];
			$looks    = cmm_list_looks( $style );
			$cls[]    = 'cmm--ls-' . $style;
			if ( ! empty( $s['list_lift'] ) ) {
				$cls[] = 'cmm--lift';
			}
			// The columns on each screen, always (Default: two, a phone one – cmm_list_cols_look()).
			$cls[] = 'has-l-cols';
			foreach ( cmm_list_cols( $s ) as $dev => $n ) {
				$vars .= '--cmm-l-cols-' . $dev . ':repeat(' . $n . ', minmax(0, 1fr));';
			}
			if ( 'compact' === $layout ) {
				$cls[] = 'cmm--list'; // From before: a list with lines, no pictures.
			}
			if ( $lines ) {
				$cls[] = 'cmm--lines';
			}
			// A line between the columns: the number of columns on each screen as classes (the design's CSS draws it).
			if ( ! empty( $s['list_divider'] ) ) {
				$cls[] = 'cmm--divider';
				foreach ( cmm_list_cols( $s ) as $dev => $n ) {
					$cls[] = 'cmm--lc-' . $dev . $n;
				}
				$dc = cmm_sanitize_color( $s['list_divider_color'] );
				if ( $dc ) {
					$vars .= '--cmm-dv-c:' . $dc . ';';
				}
			}
			// The dots between the name and the price (with the price on the right): the screens they are on, then
			// their colour, width, kind (only what is set).
			foreach ( cmm_list_leader( $s, $style ) as $dev => $on ) {
				if ( $on ) {
					$cls[] = 'cmm--ld-on-' . $dev;
				}
			}
			$lc = cmm_sanitize_color( $s['list_leader_color'] );
			$vars .= $lc ? '--cmm-ld-c:' . $lc . ';' : '';
			$vars .= '' !== (string) $s['list_leader_width'] ? '--cmm-ld-w:' . max( 1, min( 4, (int) $s['list_leader_width'] ) ) . 'px;' : '';
			$vars .= in_array( $s['list_leader_style'], array( 'dashed', 'solid' ), true ) ? '--cmm-ld-s:' . $s['list_leader_style'] . ';' : '';
			if ( in_array( $s['list_leader_pos'], array( 'middle', 'top' ), true ) ) {
				$cls[] = 'cmm--ld-' . $s['list_leader_pos']; // The line in the middle or at the top of the name.
			}
			$per_dev( 'l-img', $s['list_img'], $looks['img'], $px );
			$per_dev( 'l-gap', $s['list_gap'], $looks['gap'], $px );
			if ( 'right' === $s['list_img_pos'] ) {
				$cls[] = 'cmm--img-right';
			}
			if ( 'name' === $s['list_price'] ) {
				$cls[] = 'cmm--price-name';
			}
		}
		// The photo's corners, each screen: only when set (empty: the larger screen's, else the preset's).
		$ir_look = cmm_dish_img_radius_look( array( 'default_layout' => 'grid' === $layout ? 'grid' : 'list' ) + $s );
		$per_dev( 'dish-ir', isset( $s['dish_img_radius'] ) ? $s['dish_img_radius'] : '', $ir_look, $px );
		// The card's box: a group only when something of it is set.
		$units = array(
			'margin'  => cmm_box_units( $s['dish_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['dish_padding_unit'] ),
			'radius'  => cmm_box_units( $s['dish_radius_unit'] ),
		);
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'dish_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own ) {
				continue;
			}
			$cls[] = 'has-dish-' . $v;
			$box   = cmm_look_box( $s, 'dish', $g, $box_look );
			foreach ( $devs as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-dish-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( in_array( $s['dish_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-dish-bs:' . $s['dish_border_style'] . ';';
		}
		foreach ( array( 'bg' => 'bg', 'bcolor' => 'bc', 'bg_hover' => 'hbg', 'bcolor_hover' => 'hbc' ) as $k => $v ) {
			$col = cmm_sanitize_color( $s[ 'dish_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-dish-' . $v;
				$vars .= '--cmm-dish-' . $v . ':' . $col . ';';
			}
		}
		// The shadow: only when on, or with its own hover.
		if ( ! empty( $s['dish_shadow'] ) || '' !== (string) $s['dish_shadow_mode_hover'] ) {
			$sh    = cmm_shadow_css( $s, 'dish' );
			$cls[] = 'has-dish-sh';
			$vars .= '--cmm-dish-sh:' . $sh['normal'] . ';--cmm-dish-shh:' . $sh['hover'] . ';';
		}
		return array( $cls, $vars );
	}

	/**
	 * The dish window (Settings → Appearance → Dish window): its classes
	 * (data-dm-class on the menu, front.js puts them on the window) and CSS
	 * variables (the window takes the menu's style). Empty: as now.
	 *
	 * @param array $s Settings.
	 * @return array [ classes, CSS variables ].
	 */
	protected static function dm_view( $s ) {
		if ( ! cmm_box_on( $s, 'dm', array( 'dm_bg', 'dm_bcolor' ) ) ) { // Its switch off: the window as now (the numbers set are kept for later).
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'dm_' . $g ]           = array();
				$s[ 'dm_' . $g . '_unit' ] = 'px';
			}
			$s['dm_border_style'] = '';
			$s['dm_bcolor']       = ''; // Its colours are in the same card: the border's and the background.
			$s['dm_bg']           = '';
			foreach ( cmm_default_settings() as $k => $v ) {
				if ( 0 === strpos( $k, 'dm_shadow' ) ) {
					$s[ $k ] = $v; // Its shadow (in the same card): the standard one, as now.
				}
			}
		}
		$layout = cmm_dm_layout( $s );
		$cls    = array( 'cmm-dmodal--' . $layout, 'cmm-dmodal--phone-' . ( in_array( $s['dm_phone'], array( 'center', 'full' ), true ) ? $s['dm_phone'] : 'sheet' ) );
		$text               = cmm_dm_text_css( $s ); // Its name, price and text, as set (only what is set).
		// The photo on each screen: none anywhere, or not on some (cmm-dm--no-images-d / -t / -m).
		$img = cmm_dev_bools( $s['dm_show_images'] );
		if ( ! array_filter( $img ) ) {
			$cls[] = 'cmm-dm--no-images';
		} else {
			foreach ( $img as $dev => $on ) {
				if ( ! $on ) {
					$cls[] = 'cmm-dm--no-images-' . $dev;
				}
			}
		}
		foreach ( array( 'prices', 'diets', 'desc', 'ingr', 'allergens', 'add' ) as $part ) {
			if ( empty( $s[ 'dm_show_' . $part ] ) ) {
				$cls[] = 'cmm-dm--no-' . $part;
			}
		}
		$cls  = array_merge( $cls, $text[1] );
		$vars = $text[0];
		// The buttons as wide as the window: the screens.
		foreach ( cmm_dev_full( $s['dm_btn_full'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--bf-' . $dev;
			}
		}
		// The dots between the name and the price: the screens they are on, their look (only what is set).
		foreach ( cmm_dev_bools( $s['dm_leader'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--ld-' . $dev;
			}
		}
		$lc    = cmm_sanitize_color( $s['dm_leader_color'] );
		$vars .= $lc ? '--cmm-dmld-c:' . $lc . ';' : '';
		$vars .= is_numeric( $s['dm_leader_width'] ) ? '--cmm-dmld-w:' . max( 1, min( 4, (int) $s['dm_leader_width'] ) ) . 'px;' : '';
		$vars .= in_array( $s['dm_leader_style'], array( 'dashed', 'solid' ), true ) ? '--cmm-dmld-s:' . $s['dm_leader_style'] . ';' : '';
		if ( in_array( $s['dm_leader_pos'], array( 'middle', 'top' ), true ) ) {
			$cls[] = 'cmm-dm--ld-' . $s['dm_leader_pos'];
		}
		// Width and the photo's proportions on each screen (a tablet / phone empty: the larger screen's; the computer's empty: the layout's / as now).
		foreach ( cmm_dev_chain( $s['dm_width'] ) as $dev => $w ) {
			if ( is_numeric( $w ) ) {
				$vars .= '--cmm-dm-w-' . $dev . ':' . max( 280, min( 1600, (int) $w ) ) . 'px;';
			}
		}
		// The photo's proportions (none set: 4 : 3 everywhere, the design's).
		$pairs = cmm_dm_ratio_pairs( $s );
		if ( array_filter( array_column( $pairs, 0 ) ) ) {
			$prev = cmm_dm_presets()[ $layout ]['ratio']; // Empty: the preset's.
			foreach ( $pairs as $dev => $pair ) {
				$prev  = '' !== $pair[0] ? $pair : $prev;
				$vars .= '--cmm-dm-ratio-' . $dev . ':' . $prev[0] . ' / ' . $prev[1] . ';';
			}
		}
		// The box: a group only when something of it is set (the padding always: the preset's where empty).
		$look  = cmm_dm_looks( $s )[ $layout ];
		$units = array(
			'margin'  => cmm_box_units( $s['dm_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['dm_padding_unit'] ),
			'radius'  => cmm_box_units( $s['dm_radius_unit'] ),
		);
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'dm_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own && 'padding' !== $g ) {
				continue; // The others as the design draws them; the padding: the preset's (cmm_dm_looks()).
			}
			$cls[] = 'has-dm-' . $v;
			$box   = cmm_look_box( $s, 'dm', $g, $look );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-dm-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( in_array( $s['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-dm-bs:' . $s['dm_border_style'] . ';';
		}
		foreach ( array( 'bg' => 'bg', 'bcolor' => 'bc', 'overlay' => 'ov', 'close_bg' => 'cbg', 'close_color' => 'cc' ) as $k => $v ) { // The text's colours: Content of the window.
			$col = cmm_sanitize_color( $s[ 'dm_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-dm-' . $v;
				$vars .= '--cmm-dm-' . $v . ':' . $col . ';';
			}
		}
		if ( '' !== (string) $s['dm_blur'] && is_numeric( $s['dm_blur'] ) && (int) $s['dm_blur'] > 0 ) {
			$vars .= '--cmm-dm-blur:' . min( 20, (int) $s['dm_blur'] ) . 'px;';
		}
		$vars .= '--cmm-dm-sh:' . cmm_shadow_css( $s, 'dm', array() )['normal'] . ';';
		if ( is_numeric( $s['dm_close_size'] ) ) { // “×”: 24–64 px.
			$vars .= '--cmm-dm-cs:' . max( 24, min( 64, (int) $s['dm_close_size'] ) ) . 'px;';
		}
		return array( implode( ' ', $cls ), $vars );
	}

	/**
	 * A complex menu's price block: the price per person,
	 * the minimum (each when on), the number of persons (− N +) and
	 * “Add the menu” (Settings → Appearance → Complex menu).
	 *
	 * @param array    $menu     Menu.
	 * @param array    $s        Settings.
	 * @param bool     $ordering Ordering on.
	 * @param string   $place    top | bottom | sticky (Price and ordering → Place); '' on a page of its own ([cmm_menu_price]).
	 * @param string[] $off      The screens where another place shows it (hidden here).
	 * @return string
	 */
	protected static function fixed_block( $menu, $s, $ordering, $place = '', $off = array() ) {
		$mid  = (int) $menu['id'];
		$min  = (int) $menu['min_persons'];
		$info  = '<strong>' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) . '</strong>';
		$tiers = cmm_menu_choice( $menu );
		if ( $tiers ) {
			// Put together by the customer: “Choose 7, 8 or 9 dishes”, the price of each number per person.
			$each = array();
			foreach ( $tiers as $n => $price ) {
				/* translators: %d: number of dishes */
				$each[] = '<span class="cmm-choice__tier">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'restaurant-menu-manager' ), $n ) . ': ' . cmm_money( $price ) ) . '</span>';
			}
			/* translators: %s: “7, 8 or 9” */
			$info = '<strong>' . esc_html( sprintf( __( 'Choose %s dishes', 'restaurant-menu-manager' ), cmm_choice_counts( $tiers ) ) ) . '</strong> <span class="cmm-choice__tiers">' . implode( ' · ', $each ) . ' ' . esc_html__( 'per person', 'restaurant-menu-manager' ) . '</span>';
		}
		if ( ! empty( $s['fx_show_min'] ) && $min ) {
			/* translators: %d: persons */
			$info .= ' · ' . esc_html( sprintf( __( 'minimum %d persons', 'restaurant-menu-manager' ), $min ) );
		}
		// Its place, and on each screen its alignment and the button's width (Price and ordering); '' as the design.
		$cls = '' !== $place ? ' cmm-fixed--' . $place . cmm_dev_classes( $off ) : '';
		foreach ( cmm_fx_aligns( $s ) as $dev => $a ) {
			$cls .= '' !== $a ? ' cmm-fixed--al-' . $dev . '-' . $a : '';
		}
		foreach ( cmm_dev_full( $s['fx_btn_width'] ) as $dev => $full ) {
			$cls .= $full ? ' cmm-fixed--bf-' . $dev : '';
		}
		$out = '<div class="cmm-fixed' . $cls . '"><p class="cmm-fixed-price">' . $info . '</p>';
		if ( $ordering ) {
			$out .= '<p class="cmm-fixed-add">';
			// The number of persons the menu is added for (cart.js); empty: the persons of the cart.
			if ( ! empty( $s['fx_persons'] ) ) {
				$start = max( 1, $min );
				$out  .= '<span class="cmm-fixed__persons"><span class="cmm-fixed__plabel">' . esc_html__( 'Persons', 'restaurant-menu-manager' ) . '</span><span class="cmm-stepper cmm-fixed__qty"><button type="button" class="cmm-step" data-fx-q="-1" aria-label="−"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button><input type="number" class="cmm-input" min="' . esc_attr( $start ) . '" step="1" value="' . esc_attr( $start ) . '" inputmode="numeric" aria-label="' . esc_attr__( 'Persons', 'restaurant-menu-manager' ) . '"><button type="button" class="cmm-step" data-fx-q="1" aria-label="+"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button></span></span>';
			}
			// The whole complex menu goes into the cart as one line; put together by the customer: with the
			// dishes chosen (cart.js), only when their number is one of the choice.
			$choice = '';
			if ( $tiers ) {
				$labels = array();
				foreach ( $tiers as $n => $price ) {
					$labels[ $n ] = cmm_price_label( $price, 'person' );
				}
				/* translators: 1: number of dishes chosen, 2: price per person */
				$choice = ' data-choice="' . esc_attr( wp_json_encode( $labels ) ) . '" data-ok="' . esc_attr__( 'Chosen: %1$d · %2$s', 'restaurant-menu-manager' ) . '"'
					/* translators: 1: number of dishes chosen, 2: “7, 8 or 9” */
					. ' data-need="' . esc_attr( sprintf( __( 'Chosen: %1$d – choose %2$s', 'restaurant-menu-manager' ), 0, cmm_choice_counts( $tiers ) ) ) . '" disabled';
				/* translators: 1: number of dishes chosen, 2: “7, 8 or 9” */
				$out   .= '<span class="cmm-choice__status" role="status">' . esc_html( sprintf( __( 'Chosen: %1$d – choose %2$s', 'restaurant-menu-manager' ), 0, cmm_choice_counts( $tiers ) ) ) . '</span>';
			}
			// Its own text and look (outline: the second button of Basics → Buttons).
			$label = cmm_fx_btn_label();
			$out  .= '<button type="button" class="cmm-btn' . ( 'outline' === $s['fx_btn_style'] ? '' : ' cmm-btn--primary' ) . ' cmm-add-set" data-menu="' . esc_attr( $mid ) . '" data-min="' . esc_attr( $min ) . '"' . $choice . '>' . esc_html( $label ) . '</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $choice is escaped above.
		}
		return $out . '</div>';
	}

	/**
	 * A complex menu's box, colours and shadow (Settings → Appearance → Complex
	 * menu): classes and CSS variables; only what is set.
	 *
	 * @param array $s Settings.
	 * @return array [ classes[], CSS variables ].
	 */
	protected static function fx_view( $s ) {
		$cls   = array();
		$vars  = '';
		$look  = cmm_fx_looks( $s )[ cmm_fx_layout( $s ) ];
		$units = array(
			'margin'  => cmm_box_units( $s['fx_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['fx_padding_unit'] ),
			'radius'  => cmm_box_units( $s['fx_radius_unit'] ),
		);
		$fx_on = cmm_fxbox_on( $s ); // Its switch off: the preset's box, colours and shadow (the values set kept for later).
		foreach ( $fx_on ? array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) : array() as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'fx_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own ) {
				continue;
			}
			$cls[] = 'has-fx-' . $v;
			$box   = cmm_look_box( $s, 'fx', $g, $look );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-fx-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( $fx_on && in_array( $s['fx_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-fx-bs:' . $s['fx_border_style'] . ';';
		}
		foreach ( $fx_on ? array( 'bg' => 'bg', 'bcolor' => 'bc' ) : array() as $k => $v ) {
			$col = cmm_sanitize_color( $s[ 'fx_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-fx-' . $v;
				$vars .= '--cmm-fx-' . $v . ':' . $col . ';';
			}
		}
		if ( $fx_on && ! empty( $s['fx_shadow'] ) ) {
			$cls[] = 'has-fx-sh';
			$vars .= '--cmm-fx-sh:' . cmm_shadow_css( $s, 'fx' )['normal'] . ';';
		}
		return array( $cls, $vars );
	}

	/**
	 * The search field's CSS variables (Settings → Appearance → Search): on
	 * each screen margin, border, padding, corners (empty: as now,
	 * cmm_search_look()); its border-style; its colours normal / focus.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function search_field_vars( $s ) {
		if ( ! cmm_search_box_on( $s ) ) { // Style of the search off: the field and its shadow as now (the values set are kept for later).
			$d = cmm_default_settings();
			foreach ( cmm_search_shadow_keys() as $k ) {
				$s[ $k ] = $d[ $k ];
			}
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'search_' . $g ]           = array();
				$s[ 'search_' . $g . '_unit' ] = 'px';
			}
			$s['search_border_style'] = '';
			$s['search_bcolor']       = ''; // Its colours are in the same card.
			$s['search_bcolor_focus'] = '';
			$s['search_bg']           = '';
			$s['search_bg_focus']     = '';
		}
		$look  = cmm_search_look();
		$vars  = '';
		$units = array(
			'margin'  => cmm_box_units( $s['search_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['search_padding_unit'] ),
			'radius'  => cmm_box_units( $s['search_radius_unit'] ),
		);
		$boxes = array();
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$boxes[ $v ] = cmm_look_box( $s, 'search', $g, $look );
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 'm' => 'margin', 'bw' => 'border', 'p' => 'padding', 'r' => 'radius' ) as $v => $g ) {
				$parts = array();
				foreach ( $boxes[ $v ][ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-sf-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
			// The height it has now (48 px) only with the padding it has now; its own padding: as high as that makes it.
			$vars .= '--cmm-sf-mh-' . $dev . ':' . ( $boxes['p'][ $dev ] === $look['padding'] && 'px' === $units['padding'][0] && 'px' === $units['padding'][2] ? '48px' : '0' ) . ';';
		}
		if ( in_array( $s['search_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-sf-bs:' . $s['search_border_style'] . ';';
		}
		foreach ( array( '' => '', '_focus' => 'f' ) as $sfx => $p ) {
			foreach ( array( 'bg' => 'bg', 'color' => 'c', 'bcolor' => 'bc' ) as $k => $v ) {
				$col = cmm_sanitize_color( $s[ 'search_' . $k . $sfx ] );
				if ( $col ) {
					$vars .= '--cmm-sf-' . $p . $v . ':' . $col . ';';
				}
			}
		}
		// The shadow of the field and of its button; focus: its own (or as normal / none).
		$sh    = cmm_shadow_css( $s, 'search', array( 'focus' ) );
		$vars .= '--cmm-sf-sh:' . $sh['normal'] . ';--cmm-sf-shf:' . $sh['focus'] . ';';
		// The size of the text on each screen (an empty tablet / phone: the larger screen's; all empty: as now).
		foreach ( cmm_dev_chain( $s['search_font_size'], '' ) as $dev => $fs ) {
			if ( is_numeric( $fs ) ) {
				$vars .= '--cmm-sf-fs-' . $dev . ':' . max( 10, min( 40, (int) $fs ) ) . 'px;';
			}
		}
		// Its font and weight (as the other texts: empty = as now).
		if ( in_array( $s['search_font'], array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-sf-ff:var(' . ( 'heading' === $s['search_font'] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
		}
		foreach ( cmm_dev_chain( $s['search_font_weight'], '' ) as $dev => $fw ) {
			if ( in_array( (string) $fw, array( '300', '400', '500', '600', '700', '800' ), true ) ) {
				$vars .= '--cmm-sf-fw-' . $dev . ':' . $fw . ';';
			}
		}
		if ( cmm_sanitize_color( $s['search_bcolor_focus'] ) ) {
			$vars .= '--cmm-sf-fo:none;'; // Its own focus border colour: instead of the outline.
		}
		return $vars;
	}

	/**
	 * Where the search field is: top | below | filters | dishes (over the dishes, under the filters).
	 */
	protected static function search_place() {
		$p = cmm_settings()['search_place'];
		return in_array( $p, array( 'top', 'below', 'filters', 'dishes' ), true ) ? $p : 'top';
	}

	/**
	 * Classes and style attribute of a row of category or filter buttons:
	 * their own look (Choosing a category: as the menu tabs or the chips_…
	 * settings; Filters: always the filt_… settings – the same kinds as the
	 * menu tabs').
	 *
	 * @param string $p chips (the category buttons) | filt (the filter buttons).
	 * @return array [ classes, ' style="…"' or '' ].
	 */
	protected static function chips_look( $p = 'chips' ) {
		$s = cmm_settings();
		if ( 'filt' !== $p && 'menus' === $s['cat_view'] ) { // As the menus: the look of their tabs.
			return array( ' ' . self::tabs_classes( $s ), ' style="' . esc_attr( self::tabs_vars( $s ) ) . '"' );
		}
		$view = cmm_chips_view( $s, $p );
		return array( ' ' . self::tabs_classes( $view ), ' style="' . esc_attr( self::tabs_vars( $view ) ) . '"' );
	}

	/**
	 * The category buttons of a menu (“All · Starters · Mains …”) or its
	 * category pictures; on a page nav="no" in the shortcode leaves them out.
	 *
	 * @param int   $mid      Menu id.
	 * @param array $sections Sections of sections().
	 * @param array $subs     Menus inside.
	 * @return string
	 */
	protected static function category_nav( $mid, $sections, $subs = array() ) {
		if ( 'images' === cmm_cat_view() ) {
			return self::category_tiles( $mid, $sections, $subs );
		}
		$look = self::chips_look();
		// Settings → Appearance → Categories: filter, filter and scroll to the dishes, or
		// scroll to the category with all staying (no “All” then; the first button is lit at first).
		// front.js: data-mode.
		$mode   = cmm_cat_mode();
		$anchor = 'anchor' === $mode;
		// Buttons with a picture (Settings → Appearance → Categories): a small picture
		// before the name, its size and shape as set; the buttons' own look otherwise.
		$s    = cmm_settings();
		$pics = cmm_cat_pics( $s );
		$off  = 'menus' === $s['cat_view'] ? cmm_menu_pics_off( $s['menus_nav'], $s ) : ( 'chips' === $s['cat_view'] ? array() : array_keys( cmm_dev_bools( $s['catnav_pics'] ), false, true ) ); // The screens without the picture.
		$cls  = $look[0] . ( $pics ? ' cmm-nav--pics cmm-nav--pics-dev' . cmm_dev_classes( $off, 'cmm-nav--nopics' ) : '' );
		$vars = '';
		if ( $pics ) {
			// The picture's size and shape on each screen (empty: as the larger one).
			$of    = 'menus' === $s['cat_view'] ? 'menunav_' : 'cat_chip_'; // As the menus: their tabs' picture.
			$img   = cmm_dev_chain( $s[ $of . 'img' ], '32' );
			$shape = cmm_dev_chain( $s[ $of . 'shape' ], 'round' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$vars .= '--cmm-chip-img-' . $dev . ':' . max( 20, min( 64, (int) $img[ $dev ] ) ) . 'px;--cmm-chip-r-' . $dev . ':' . ( 'rounded' === $shape[ $dev ] ? '22%' : '50%' ) . ';';
			}
		}
		$size = $vars ? ' style="' . esc_attr( $vars ) . '"' : '';
		if ( $vars && '' !== $look[1] ) {
			// The buttons' look already has a style attribute: the picture goes into it.
			$look[1] = str_replace( ' style="', ' style="' . esc_attr( $vars ), $look[1] );
			$size    = '';
		}
		$name = static function ( $text, $pic ) use ( $pics ) {
			return $pics ? $pic . '<span class="cmm-chip__name">' . esc_html( $text ) . '</span>' : esc_html( $text );
		};
		$out = '<nav class="cmm-nav' . esc_attr( $cls ) . '"' . $look[1] . $size . ( 'filter' === $mode ? '' : ' data-mode="' . esc_attr( $mode ) . '"' ) . ' aria-label="' . esc_attr__( 'Categories', 'restaurant-menu-manager' ) . '">';
		if ( ! $anchor ) {
			$out .= '<button type="button" class="cmm-chip is-active" data-cat="">' . $name( __( 'All', 'restaurant-menu-manager' ), $pics ? self::chip_pic( (int) $s['cats_all_img'], '', true ) : '' ) . '</button>';
		}
		$first = $anchor;
		foreach ( $sections as $sec ) {
			$cid = (int) $sec['category']['id'];
			// A button, not a “#” link (some themes scroll to every “#” link); the address of the category is in data-href.
			$label = cmm_t( $sec['category']['name'], "category_{$cid}_name" );
			$out  .= '<button type="button" class="cmm-chip' . ( $first ? ' is-active' : '' ) . '" data-cat="' . esc_attr( $cid ) . '" data-href="#' . esc_attr( self::cat_anchor( $mid, $sec['category'] ) ) . '">' . $name( $label, $pics ? self::chip_pic( empty( $sec['category']['image_id'] ) ? 0 : cmm_image_id( (int) $sec['category']['image_id'] ), $label ) : '' ) . '</button>';
			$first = false;
		}
		// The menus inside this one (“Breakfast package”): a button each, after the categories, as on the page.
		foreach ( $subs as $sub ) {
			$sid   = (int) $sub['id'];
			$label = cmm_t( $sub['name'], "menu_{$sid}_name" );
			$out  .= '<button type="button" class="cmm-chip cmm-chip--submenu' . ( $first ? ' is-active' : '' ) . '" data-cat="menu-' . esc_attr( $sid ) . '" data-href="#meny-' . esc_attr( $sid ) . '">' . $name( $label, $pics ? self::chip_pic( isset( $sub['settings']['image_id'] ) ? (int) $sub['settings']['image_id'] : 0, $label ) : '' ) . '</button>';
			$first = false;
		}
		return $out . '</nav>';
	}

	/**
	 * The small picture of a category button (buttons with a picture): the
	 * image, else the first letter of the name (“All”: four small squares).
	 * Decorative: the name follows.
	 *
	 * @param int    $image Attachment id.
	 * @param string $name  Name.
	 * @param bool   $all   “All”.
	 * @return string
	 */
	protected static function chip_pic( $image, $name, $all = false ) {
		$img = $image ? wp_get_attachment_image( $image, 'thumbnail', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		if ( $img ) {
			return '<span class="cmm-chip__img" aria-hidden="true">' . $img . '</span>';
		}
		if ( $all ) {
			return '<span class="cmm-chip__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		}
		return '<span class="cmm-chip__img is-empty" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span>';
	}

	/**
	 * The search, buttons and filters above the dishes (.cmm-tools): staying at
	 * the top while scrolling, or not (Choosing a category → Behaviour). With
	 * category pictures they do not: a small copy of the pictures does
	 * (front.js setupCompact()).
	 *
	 * @param bool $tiles The category buttons are pictures.
	 * @param bool $menus The menu tabs are in it (Choosing a menu → Behaviour: staying at the top).
	 * @return string ' cmm-tools--tiles', ' cmm-tools--static', ' has-menutop' or ''.
	 */
	protected static function tools_class( $tiles, $menus = false ) {
		// The menu tabs in it: it stays at the top for them too (Choosing a menu → Behaviour), with their space above.
		$menus = $menus && ! empty( cmm_settings()['menunav_sticky'] );
		$top   = $menus && cmm_menu_offsets() ? ' has-menutop' : '';
		$cats  = ! empty( cmm_settings()['cat_sticky'] );
		if ( $tiles ) { // Big category pictures in it: it never stays (their small copy does, if they are to stay).
			return $cats ? ' cmm-tools--tiles' : ' cmm-tools--static';
		}
		return $cats || $menus ? $top : ' cmm-tools--static';
	}

	/**
	 * The category buttons as pictures (Settings → Appearance → Filters and
	 * categories → Category buttons: Pictures): the category's picture (else
	 * the first letter), a menu inside with its own, “All” (not for anchors)
	 * with the picture set; the look of the categories' own picture settings.
	 * The same data-cat / data-href / data-mode as the buttons, so front.js
	 * works with them the same; on each screen a grid or one row (tiles_nav()).
	 *
	 * @param int   $mid      Menu id.
	 * @param array $sections Sections of sections().
	 * @param array $subs     The menus inside.
	 * @return string
	 */
	protected static function category_tiles( $mid, $sections, $subs ) {
		$s      = cmm_cats_view();
		$mode   = cmm_cat_mode();
		$anchor = 'anchor' === $mode;
		$today  = cmm_now()->format( 'Y-m-d' );
		$tiles  = '';
		$total  = 0;
		$first  = $anchor;
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			$n   = count( $sec['dishes'] );
			foreach ( $sec['children'] as $child ) {
				$n += count( $child['dishes'] );
			}
			$total += $n;
			$name   = cmm_t( $cat['name'], "category_{$cid}_name" );
			$tiles .= self::tile( ' data-cat="' . esc_attr( $cid ) . '" data-href="#' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '"', $name, self::tile_pic( empty( $cat['image_id'] ) ? 0 : cmm_image_id( (int) $cat['image_id'] ), $name ), $n, $first, $s );
			$first  = false;
		}
		foreach ( $subs as $sub ) {
			$sid    = (int) $sub['id'];
			$n      = count( CMM_Quote::catalogue( $sub, $today ) );
			$total += $n;
			$name   = cmm_t( $sub['name'], "menu_{$sid}_name" );
			$tiles .= self::tile( ' data-cat="menu-' . esc_attr( $sid ) . '" data-href="#meny-' . esc_attr( $sid ) . '"', $name, self::tile_pic( isset( $sub['settings']['image_id'] ) ? $sub['settings']['image_id'] : 0, $name ), $n, $first, $s );
			$first  = false;
		}
		if ( ! $anchor ) {
			$tiles = self::tile( ' data-cat=""', __( 'All', 'restaurant-menu-manager' ), self::tile_pic( $s['menus_all_img'], '', true ), $total, true, $s ) . $tiles;
		}
		return self::tiles_nav( $s, $tiles, 'cmm-nav--cats cmm-cattiles', __( 'Categories', 'restaurant-menu-manager' ), 'filter' === $mode ? '' : ' data-mode="' . esc_attr( $mode ) . '"' );
	}

	/**
	 * Diet buttons and the allergy filter, as set under Settings → Appearance →
	 * Filters and categories: which of them, buttons nothing matches hidden
	 * (front.js), “Clear filters”. Nothing to show: ''.
	 *
	 * @param array $diets    key => label.
	 * @param array $allergen key => label.
	 * @return string
	 */
	protected static function filters_html( $diets, $allergen ) {
		$s        = cmm_settings();
		// Turned off under Settings → General → Dish fields: no filter either.
		$diets    = empty( $s['filter_diets'] ) || ! cmm_feature( 'diets' ) ? array() : $diets;
		$allergen = empty( $s['filter_allergens'] ) || ! cmm_feature( 'allergens' ) ? array() : $allergen;
		if ( ! $diets && ! $allergen ) {
			return '';
		}
		$look  = self::chips_look( 'filt' );
		$show  = in_array( $s['icon_show'], array( 'both', 'icon', 'text' ), true ) ? $s['icon_show'] : 'both';
		$chips = 'chips' === $s['allergen_view'];
		$out   = '<div class="cmm-filters cmm-filters--icons-' . esc_attr( $show ) . esc_attr( $look[0] ) . '"' . $look[1] . ( empty( $s['filter_hide_empty'] ) ? '' : ' data-hide-empty="1"' ) . '>';
		foreach ( $diets as $key => $label ) {
			// The icon only: the name as a tip and for screen readers.
			$out .= '<button type="button" class="cmm-chip cmm-chip--diet" data-diet="' . esc_attr( $key ) . '" aria-pressed="false"' . ( 'icon' === $show ? ' title="' . esc_attr( $label ) . '"' : '' ) . '>' . cmm_icon_label( $key, $label, $show ) . '</button>';
		}
		if ( $allergen ) {
			// A ticked allergen hides the dishes with it (front.js); as buttons: each tick is a button.
			$items = '';
			foreach ( $allergen as $key => $label ) {
				$items .= '<label' . ( $chips ? ' class="cmm-chip cmm-chip--allergen"' . ( 'icon' === $show ? ' title="' . esc_attr( $label ) . '"' : '' ) : '' ) . '><input type="checkbox" value="' . esc_attr( $key ) . '"> ' . cmm_icon_label( $key, $label, $chips ? $show : ( 'icon' === $show ? 'both' : $show ) ) . '</label>';
			}
			if ( $chips ) {
				$out .= '<div class="cmm-allergen-filter cmm-allergen-filter--chips"><p>' . esc_html__( 'Hide dishes that contain:', 'restaurant-menu-manager' ) . '</p><div class="cmm-allergen-filter__list">' . $items . '</div></div>';
			} else {
				// The button stays in the row of buttons; its list opens as a row of its own under them (front.js).
				$pid  = wp_unique_id( 'cmm-allergens-' );
				$out .= '<div class="cmm-allergen-filter"><button type="button" class="cmm-allergen-filter__toggle" aria-expanded="false" aria-controls="' . esc_attr( $pid ) . '">' . esc_html__( 'Allergy filter', 'restaurant-menu-manager' ) . '</button><div class="cmm-allergen-filter__panel" id="' . esc_attr( $pid ) . '" hidden><p>' . esc_html__( 'Hide dishes that contain:', 'restaurant-menu-manager' ) . '</p><div class="cmm-allergen-filter__list">' . $items . '</div></div></div>';
			}
		}
		if ( ! empty( $s['filter_clear'] ) ) {
			$out .= '<button type="button" class="cmm-filters__clear" hidden>' . esc_html__( 'Clear filters', 'restaurant-menu-manager' ) . '</button>';
		}
		return $out . '</div>';
	}

	/**
	 * A complex menu (fixed price) shows what the set contains as one list:
	 * all dishes of the sections, in their order, in one section without a
	 * category (category['flat'] = true).
	 *
	 * @param array $sections Sections from sections().
	 * @return array
	 */
	public static function flat_section( $sections ) {
		if ( ! $sections ) {
			return $sections;
		}
		$all = array();
		foreach ( $sections as $sec ) {
			$all = array_merge( $all, $sec['dishes'] );
			foreach ( $sec['children'] as $child ) {
				$all = array_merge( $all, $child['dishes'] );
			}
		}
		return array(
			array(
				'category' => array(
					'id'          => 0,
					'name'        => '',
					'slug'        => 'meny',
					'description' => '',
					'image_id'    => 0,
					'flat'        => true,
				),
				'dishes'   => $all,
				'children' => array(),
			),
		);
	}

	/**
	 * Group catalogue dishes into the category tree.
	 *
	 * @param array $menu      Menu.
	 * @param array $catalogue Catalogue.
	 * @return array Sections: [ category, dishes[], children[ [category, dishes[]] ] ].
	 */
	public static function sections( $menu, $catalogue ) {
		$by_cat = array();
		foreach ( $catalogue as $d ) {
			if ( $d['in_menu'] && $d['season_ok'] ) {
				$by_cat[ $d['category_id'] ][] = $d;
			}
		}
		foreach ( $by_cat as &$list ) {
			usort(
				$list,
				static function ( $a, $b ) {
					return $a['sort_order'] === $b['sort_order'] ? $a['id'] - $b['id'] : $a['sort_order'] - $b['sort_order'];
				}
			);
		}
		unset( $list );

		$tree     = CMM_DB::category_tree();
		$known    = array();
		$sections = array();
		$top      = null;
		foreach ( $tree as $c ) {
			$known[ $c['id'] ] = true;
			if ( $c['is_hidden'] ) {
				continue;
			}
			if ( 0 === $c['depth'] ) {
				if ( $top && ( $top['dishes'] || $top['children'] ) ) {
					$sections[] = $top;
				}
				$top = array(
					'category' => $c,
					'dishes'   => isset( $by_cat[ $c['id'] ] ) ? $by_cat[ $c['id'] ] : array(),
					'children' => array(),
				);
			} elseif ( $top && $c['parent_id'] === $top['category']['id'] && ! empty( $by_cat[ $c['id'] ] ) ) {
				$top['children'][] = array(
					'category' => $c,
					'dishes'   => $by_cat[ $c['id'] ],
				);
			}
		}
		if ( $top && ( $top['dishes'] || $top['children'] ) ) {
			$sections[] = $top;
		}
		// Dishes without (known) category.
		$other = array();
		foreach ( $by_cat as $cid => $list ) {
			if ( ! $cid || ! isset( $known[ $cid ] ) ) {
				$other = array_merge( $other, $list );
			}
		}
		if ( $other ) {
			$sections[] = array(
				'category' => array(
					'id'          => 0,
					'name'        => __( 'Other', 'restaurant-menu-manager' ),
					'slug'        => 'annet',
					'description' => '',
				),
				'dishes'   => $other,
				'children' => array(),
			);
		}
		return $sections;
	}

	/**
	 * Render the menu.
	 *
	 * @param array $menu    Menu.
	 * @param array $atts    Attributes.
	 * @param bool  $preview Preview mode (admin).
	 */
	public static function render( $menu, $atts, $preview ) {
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' ); // Search, filters, share links – also without ordering.
		++self::$instance;

		$s         = cmm_settings();
		$ms        = $menu['settings'];
		// Layout, images and prices: Settings → Appearance, or the shortcode options for one page.
		$layout    = in_array( $atts['layout'], array( 'list', 'grid', 'compact' ), true ) ? $atts['layout'] : $s['default_layout'];
		$images    = '' !== $atts['images'] ? 'yes' === $atts['images'] : (bool) $s['show_images'];
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = ! empty( $s['show_prices'] );
		$catalogue = CMM_Quote::catalogue( $menu );
		$all_secs  = self::sections( $menu, $catalogue );
		$sections  = self::pick_sections( $all_secs, $atts );
		// The number of each category in the whole menu (Appearance → Categories → Name: “N° 01” over it).
		$cat_nums = array();
		foreach ( $all_secs as $i => $sec ) {
			$cat_nums[ (int) $sec['category']['id'] ] = $i + 1;
		}
		// A complex menu: its own layout (Settings → Appearance → Complex menu); by courses: its categories kept.
		$fx_layout = $fixed ? cmm_fx_layout( $s ) : '';
		if ( $fixed && 'list' !== $fx_layout ) {
			$layout = 'list'; // A set card, courses, compact: the dishes in rows, not the grid.
		}
		$fx_places = $fixed ? cmm_fx_places( $s ) : array(); // Where the price and “Add the menu” stand on each screen.
		if ( $fixed ) {
			$images = '' !== $atts['images'] ? 'yes' === $atts['images'] : ( ! empty( $s['fx_show_images'] ) && 'compact' !== $fx_layout );
			if ( 'courses' !== $fx_layout ) {
				$sections = self::flat_section( $sections );
			}
		}
		// A complex menu as a category (Appearance → Complex menu → As a category): its one block is drawn as the
		// block of a category – the menu's picture, name and description over the dishes, the price at the bottom
		// inside it – with its own settings (fxcat…, read here as the categories' ones).
		$fxcat = $fixed && 'category' === $fx_layout && $sections;
		$sc    = $fxcat ? cmm_fxcat_settings( $s ) : $s;
		if ( $fxcat ) {
			$sections[0]['category'] = array_merge(
				$sections[0]['category'],
				array(
					'name'        => $menu['name'],
					'description' => $menu['description'],
					'image_id'    => isset( $menu['image_id'] ) ? (int) $menu['image_id'] : 0,
					'flat'        => false,
					'menu'        => true,
				)
			);
		}
		$mid       = (int) $menu['id'];
		$uid       = 'cmm-' . $mid . '-' . self::$instance;

		// “Add” buttons; the cart itself is one for the whole website (CMM_Cart). Without an
		// order form the cart still works, only “Continue to order” is missing.
		$form_ok  = '' !== CMM_WPForms::checkout_mode();
		$ordering = $menu['ordering'] && 'yes' === $atts['order'] && ( 'published' === $menu['status'] || $preview );
		$allergen = cmm_allergens();
		$diets    = cmm_diets();

		$classes = array( 'cmm', 'cmm-design-' . cmm_design(), 'cmm--' . $layout, $images ? 'cmm--images' : 'cmm--no-images' );
		if ( 'link' === $s['add_view'] ) {
			$classes[] = 'cmm--add-link'; // “Add” as a text link with an arrow (Basics → Buttons).
		}
		// A complex menu: its own photo settings over the dish cards' (Content of the dishes → Photo).
		$view    = self::dish_view( $fixed ? cmm_fx_dish_settings( $s ) : $s, $layout );
		self::$plus = 'grid' === $layout ? ! empty( $s['grid_plus'] ) : ! empty( $s['list_plus'] );
		// A complex menu: “Choose” as wide as the card (Content of the dishes → Button), on the screens chosen.
		if ( $fixed ) {
			foreach ( cmm_dev_full( $s['fx_pick_full'] ) as $dev => $on ) {
				if ( $on ) {
					$classes[] = 'cmm--pf-' . $dev;
				}
			}
		}
		// The buttons as wide as the card (Content of the cards → Button), on the screens chosen: not with the round “+”.
		if ( $ordering && ! $fixed && ! self::$plus ) {
			foreach ( cmm_dev_full( $s['card_btn_full'] ) as $dev => $on ) {
				if ( $on ) {
					$classes[] = 'cmm--bf-' . $dev;
				}
			}
		}
		$classes = array_merge( $classes, $view[0] );
		// Dish description: shortened to some lines; a click shows it all in the card or opens the dish in a window.
		$lines     = (int) ( $fixed && '' !== (string) $s['fx_desc_lines'] ? $s['fx_desc_lines'] : $s['desc_lines'] ); // A complex menu: its own, else the cards'.
		$dish_open = 'modal' === $s['dish_click'] ? 'modal' : 'expand';
		if ( 'modal' === $dish_open ) {
			$classes[] = 'cmm--dish-modal';
		}
		if ( $lines ) {
			$classes[] = 'cmm--clamp';
		}
		// Parts the cards leave out (the dish window shows them): Settings → Appearance → Dish cards.
		$parts = $fixed
			? array( 'desc' => 'fx_show_desc', 'ingr' => 'fx_show_ingr', 'allergens' => 'fx_show_allergens', 'diets' => 'fx_show_diets' )
			: array( 'desc' => 'show_desc', 'ingr' => 'show_ingr', 'allergens' => 'show_allergens', 'diets' => 'show_diets', 'add' => 'show_add' );
		if ( $fixed ) {
			$fxv       = $fxcat ? array( array(), self::fxcat_vars( $s ) ) : self::fx_view( $s );
			$classes[] = 'cmm--fixed';
			$classes[] = 'cmm--fx-' . $fx_layout;
			$classes   = array_merge( $classes, $fxv[0] );
			$view[1]  .= $fxv[1];
		}
		foreach ( $parts as $part => $k ) {
			if ( empty( $s[ $k ] ) ) {
				$classes[] = 'cmm--no-' . $part;
			}
		}
		$dm    = 'modal' === $dish_open ? self::dm_view( $s ) : array( '', '' );
		$style = self::style_vars() . ( $lines ? '--cmm-desc-lines:' . $lines . ';' : '' ) . $view[1] . $dm[1];
		// Long categories (Settings → Appearance → Dish cards, or more="…"): front.js shows the first
		// dishes of each list and a button for the rest. Not a complex menu: it is ordered as a whole.
		$more      = $fixed ? null : cmm_more_view( self::att( $atts, 'more' ), $s );
		$more_attr = $more ? ' data-more="' . esc_attr( implode( ',', $more ) ) . '"' .
			/* translators: %d: number of dishes in the category */
			' data-more-all="' . esc_attr__( 'Show all dishes (%d)', 'restaurant-menu-manager' ) . '"' .
			' data-more-less="' . esc_attr__( 'Show fewer dishes', 'restaurant-menu-manager' ) . '"' : '';

		ob_start();
		echo '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-menu="' . esc_attr( $mid ) . '"' . self::group_attr( $atts ) . ' data-dish-open="' . esc_attr( $dish_open ) . '" data-dm-class="' . esc_attr( $dm[0] ) . '" data-dm-qty="' . ( empty( $s['dm_qty'] ) ? '0' : '1' ) . '" data-dm-arrows="0"' . ( '' !== cmm_dm_add_label() ? ' data-dm-add="' . esc_attr( cmm_dm_add_label() ) . '"' : '' ) . ( '' !== cmm_dm_add_label( true ) ? ' data-dm-added="' . esc_attr( cmm_dm_add_label( true ) ) . '"' : '' ) . ( $ordering && ! $fixed && ! empty( $s['cart_dm_button'] ) && CMM_Cart::active() ? ' data-dm-cart="' . esc_attr__( 'Cart', 'restaurant-menu-manager' ) . '"' . ( empty( $s['dm_cart_icon'] ) ? '' : ' data-dm-cart-icon="' . esc_attr( CMM_Cart::icon_picture( 18 ) ) . '"' ) : '' ) . ' data-prev="' . esc_attr__( 'Previous dish', 'restaurant-menu-manager' ) . '" data-next="' . esc_attr__( 'Next dish', 'restaurant-menu-manager' ) . '" data-qty-label="' . esc_attr__( 'Quantity', 'restaurant-menu-manager' ) . '" data-desc-lines="' . esc_attr( $lines ) . '" data-close="' . esc_attr__( 'Close', 'restaurant-menu-manager' ) . '" data-copied="' . esc_attr__( 'The link has been copied', 'restaurant-menu-manager' ) . '"' . $more_attr . ' style="' . esc_attr( $style ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped (group_attr(), $more_attr too).

		if ( $preview && ( 'published' !== $menu['status'] || ! CMM_Quote::menu_in_season( $menu, cmm_now()->format( 'Y-m-d' ) ) ) ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Preview – only you as an administrator can see this menu now (draft or out of season).', 'restaurant-menu-manager' ) . '</p>';
		}
		if ( $preview && $menu['ordering'] && ! $form_ok ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Ordering is on, but the order form is not set up yet.', 'restaurant-menu-manager' ) . '</p>';
		}

		// Header (a part without title, description, price and print link: none).
		// The price block once for each place used (Price and ordering → Place on each screen), hidden on the other screens.
		$fixed_html = array();
		if ( $fixed && 'no' !== self::att( $atts, 'price' ) ) {
			foreach ( array_unique( $fx_places ) as $p ) {
				$fixed_html[ $p ] = self::fixed_block( $menu, $s, $ordering, $p, array_keys( array_diff( $fx_places, array( $p ) ) ) );
			}
		}
		$intro      = $menu['description'] && 'no' !== self::att( $atts, 'intro' );
		$intro      = $intro && ! $fxcat;
		// As a category: above or under the dishes inside its block; else above them in the header. Sticky: after the dishes.
		$fx_in     = static function ( $p ) use ( $fixed_html ) {
			return isset( $fixed_html[ $p ] ) ? $fixed_html[ $p ] : '';
		};
		$fx_head   = $fxcat ? '' : $fx_in( 'top' );
		$menu_img = $fxcat || 'no' === self::att( $atts, 'menu_img' ) ? '' : self::menu_img( $menu, $s );
		if ( ( 'no' !== $atts['title'] && ! $fxcat ) || $intro || $menu_img || '' !== $fx_head || 'yes' === $atts['print'] ) {
			echo '<header class="cmm-header">';
			echo $menu_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_img().
			if ( 'no' !== $atts['title'] && ! $fxcat ) {
				// Off on a screen (Appearance → Menu → Name): only for screen readers there.
				$t_off = cmm_dev_off( $s['menutitle_show'] );
				// Its ornament over it or under it (Appearance → Menu → Name → Ornament).
				$morn  = 3 === count( $t_off ) ? '' : self::menu_ornament( $s, cmm_dev_classes( $t_off ) );
				$below = 'below' === $s['menutitle_orn_pos'];
				echo $below ? '' : $morn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_ornament().
				echo '<h2 class="cmm-title' . esc_attr( 3 === count( $t_off ) ? ' cmm-sr' : cmm_dev_classes( $t_off, 'cmm-sr' ) ) . '">' . esc_html( cmm_t( $menu['name'], "menu_{$mid}_name" ) ) . '</h2>';
				echo $below ? $morn : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_ornament().
			}
			if ( $intro ) {
				echo '<div class="cmm-intro' . esc_attr( cmm_dev_classes( cmm_dev_off( $s['menudesc_show'] ) ) ) . '">' . wp_kses_post( wpautop( cmm_t( $menu['description'], "menu_{$mid}_description" ) ) ) . '</div>';
			}
			echo $fx_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
			if ( 'yes' === $atts['print'] ) {
				echo '<p class="cmm-print-link"><a href="' . esc_url( add_query_arg( 'cmm_print', $mid, home_url( '/' ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Print / save as PDF', 'restaurant-menu-manager' ) . '</a></p>';
			}
			echo '</header>';
		}

		// Tools: search + filters + category navigation.
		$search  = 'yes' === $atts['search'] ? self::search_html( $uid ) : '';
		$place   = $search ? self::search_place() : '';
		$filters = 'yes' === $atts['filters'] ? self::filters_html( $diets, $allergen ) : '';
		if ( $search || $filters || ( 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed ) ) {
			$tiles_nav = 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed && 'images' === cmm_cat_view( $s );
			echo '<div class="cmm-tools' . esc_attr( self::tools_class( $tiles_nav ) ) . '">';
			if ( 'top' === $place ) {
				echo $search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html().
			}
			if ( 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed ) { // A complex menu by courses: no category buttons.
				echo self::category_nav( $mid, $sections ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in category_nav().
			}
			if ( 'below' === $place ) {
				echo $search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html().
			}
			echo 'filters' === $place ? '<div class="cmm-searchrow">' . $search . $filters . '</div>' : $filters; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html() / filters_html().
			echo 'dishes' === $place ? $search : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html(). Over the dishes: under the filters.
			echo '</div>';
		}

		echo '<div class="cmm-body"><div class="cmm-main">';
		if ( ! $sections && 'yes' !== $atts['has_children'] ) {
			echo '<p class="cmm-empty">' . esc_html__( 'The menu has no dishes yet.', 'restaurant-menu-manager' ) . '</p>';
		}
		// heading="no": the names only for screen readers (a page of its own around the dishes); the picture above:
		// as the settings (Appearance → Categories → Picture of a category), cat_image="yes" / "no" on a page.
		// The name off on a screen (Appearance → Categories → Name): only for screen readers there.
		$head_off = 'no' === self::att( $atts, 'heading' ) || ( $fxcat && 'no' === $atts['title'] ) ? array( 'd', 't', 'm' ) : cmm_dev_off( $sc['cattitle_show'] );
		$head_cls = 3 === count( $head_off ) ? ' cmm-sr' : cmm_dev_classes( $head_off, 'cmm-sr' );
		// On the screens where it is off it is hidden by the CSS (.cmm-hide-d / -t / -m).
		$cat_att  = self::att( $atts, 'cat_image' );
		$cat_off  = 'yes' === $cat_att ? array() : ( 'no' === $cat_att ? array( 'd', 't', 'm' ) : array_keys( cmm_dev_chain( $sc['catimg_show'], '1' ), '0', true ) );
		$cat_pic  = count( $cat_off ) < 3;
		// Their own visibility, not the dishes' photos (Dish cards → Photo); images="no" on a page: none either.
		$cat_imgs = 'no' !== self::att( $atts, 'images' );
		$cat_cls  = cmm_dev_classes( $cat_off );
		// The description of a category: on the screens where it is on (Picture and description of a category).
		$desc_att = self::att( $atts, 'cat_desc' );
		$desc_off = 'yes' === $desc_att ? array() : ( 'no' === $desc_att ? array( 'd', 't', 'm' ) : cmm_dev_off( $sc['catdesc_show'] ) );
		$desc_on  = count( $desc_off ) < 3;
		$desc_cls = cmm_dev_classes( $desc_off );
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			$flat = ! empty( $cat['flat'] ); // Complex menu: one list, no category heading.
			echo '<section class="cmm-cat' . ( $flat ? ' cmm-cat--flat' : '' ) . '" id="' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
			if ( ! $flat ) {
				$as_menu = ! empty( $cat['menu'] ); // A complex menu as a category: the menu's name, description, picture.
				self::category_image( $cat, $cat_imgs && $cat_pic, 'large', $cat_cls, $sc );
				// The ornament over the name or under it (Categories → Name → Ornament → Place).
				$orn   = 3 === count( $head_off ) ? '' : self::cat_ornament( $sc, $as_menu ? 1 : ( isset( $cat_nums[ $cid ] ) ? $cat_nums[ $cid ] : 0 ), cmm_dev_classes( $head_off ) );
				$below = isset( $sc['cattitle_orn_pos'] ) && 'below' === $sc['cattitle_orn_pos'];
				echo $below ? '' : $orn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
				$name = $as_menu ? cmm_t( $cat['name'], "menu_{$mid}_name" ) : cmm_t( $cat['name'], "category_{$cid}_name" );
				echo '<h3 class="cmm-cat__title' . ( '' === cmm_sanitize_color( $sc['cattitle_color'] ) ? '' : ' has-color' ) . esc_attr( $head_cls ) . '">' . esc_html( $name ) . '</h3>';
				echo $below ? $orn : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
				if ( $desc_on && ! empty( $cat['description'] ) ) {
					$desc = $as_menu ? wp_kses_post( wpautop( cmm_t( $cat['description'], "menu_{$mid}_description" ) ) ) : cmm_rich_html( cmm_t( $cat['description'], "category_{$cid}_description" ) );
					echo '<div class="cmm-cat__desc' . esc_attr( $desc_cls ) . '">' . $desc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
				if ( $as_menu && $fxcat ) {
					echo $fx_in( 'top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
				}
			}
			self::render_dishes( $sec['dishes'], $menu, $cat, $flat ? 3 : 4, $images, $ordering, $show_px && ! $fixed );
			foreach ( $sec['children'] as $child ) {
				$sub = $child['category'];
				$sid = (int) $sub['id'];
				echo '<div class="cmm-subcat" id="' . esc_attr( self::cat_anchor( $mid, $sub ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
				self::category_image( $sub, $cat_imgs && $cat_pic, 'medium_large', $cat_cls );
				echo '<h4 class="cmm-subcat__title' . esc_attr( $head_cls ) . '">' . esc_html( cmm_t( $sub['name'], "category_{$sid}_name" ) ) . '</h4>';
				if ( $desc_on && ! empty( $sub['description'] ) ) {
					echo '<div class="cmm-cat__desc' . esc_attr( $desc_cls ) . '">' . cmm_rich_html( cmm_t( $sub['description'], "category_{$sid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
				self::render_dishes( $child['dishes'], $menu, $cat, 5, $images, $ordering, $show_px && ! $fixed );
				echo '</div>';
			}
			if ( ! empty( $cat['menu'] ) && $fxcat ) {
				echo $fx_in( 'bottom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
			}
			echo '</section>';
		}
		echo '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';

		// Allergen legend.
		if ( 'no' !== self::att( $atts, 'legend' ) ) {
			echo '<p class="cmm-legend">' . esc_html__( 'Do you have allergies? Let us know in the order and we will help you.', 'restaurant-menu-manager' ) . '</p>';
		}
		echo '</div>';

		echo '</div>';

		// The price and “Add the menu” under the dishes, or sticking to the bottom of the screen while the menu is in view.
		echo ( $fxcat ? '' : $fx_in( 'bottom' ) ) . $fx_in( 'sticky' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().

		if ( 'no' !== self::att( $atts, 'schema' ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( self::json_ld( $menu, $sections, $fixed ) ) . '</script>';
		}
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Image of a category (above its heading), when the menu shows images.
	 * The id is checked again: only a real image attachment is shown.
	 *
	 * @param array  $cat    Category.
	 * @param bool   $images Menu shows images.
	 * @param string $size   Image size.
	 * @param string $cls    Classes (hidden on some screens: “ cmm-hide-t cmm-hide-m”).
	 * @param array  $s      Settings for its proportions (null: the saved ones; a complex menu as a category: its own).
	 */
	protected static function category_image( $cat, $images, $size, $cls = '', $s = null ) {
		$image = $images && ! empty( $cat['image_id'] ) ? cmm_image_id( $cat['image_id'] ) : 0;
		if ( $image ) {
			// Decorative: the category name follows as the heading.
			echo '<div class="cmm-cat__img' . esc_attr( $cls ) . '">' . wp_get_attachment_image( $image, $size, false, array( 'loading' => 'lazy', 'alt' => '' ) ) . '</div>';
		}
	}

	/**
	 * The ornament over the menu's name (Appearance → Menu → Name → Ornament): drawn as a category's
	 * (cat_ornament()), with its own colour, place and numbers as CSS variables on it (empty: the
	 * standard, not the categories'); its place as the name's unless its own.
	 *
	 * @param array  $s   Settings.
	 * @param string $cls Its classes (the screens it is hidden on).
	 * @return string
	 */
	protected static function menu_ornament( $s, $cls ) {
		$o = array();
		foreach ( $s as $k => $v ) {
			if ( 0 === strpos( $k, 'menutitle_orn' ) ) {
				$o[ 'cattitle' . substr( $k, 9 ) ] = $v;
			}
		}
		$html = self::cat_ornament( $o, 0, $cls );
		if ( '' === $html ) {
			return '';
		}
		$c     = cmm_sanitize_color( $o['cattitle_ornament_color'] );
		$style = '--cmm-co-c:' . ( $c ? $c : 'initial' ) . ';--cmm-ct-ta:var(--cmm-mt-ta);';
		$align = cmm_dev_chain( cmm_dev_values( $o['cattitle_orn_align'] ), '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$style .= '--cmm-co-ta-' . $dev . ':' . ( in_array( $align[ $dev ], array( 'left', 'center', 'right' ), true ) ? $align[ $dev ] : 'initial' ) . ';';
		}
		$style .= '--cmm-co-ls:' . ( in_array( $o['cattitle_orn_style'], array( 'double', 'dashed', 'dotted' ), true ) ? $o['cattitle_orn_style'] : 'initial' ) . ';';
		foreach ( cmm_orn_limits() as $k => $lim ) {
			$chain = cmm_dev_chain( cmm_dev_values( $o[ 'cattitle_orn_' . $k ] ), '' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$v      = $chain[ $dev ];
				$v      = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : null;
				$style .= '--cmm-co-' . $k . '-' . $dev . ':' . ( null === $v ? 'initial' : ( '%' === $lim[4] ? (string) ( $v / 100 ) : $v . 'px' ) ) . ';';
			}
		}
		return str_replace( '<div class="cmm-cat__orn', '<div style="' . esc_attr( $style ) . '" class="cmm-cat__orn cmm-menu__orn', $html );
	}

	/**
	 * Over the name of a category (Appearance → Categories → Name): its number
	 * “N° 01” between two diamonds and lines, or a diamond between lines.
	 * Decorative (aria-hidden); hidden where the name is.
	 *
	 * @param array  $s   Settings.
	 * @param int    $num The category's place in the whole menu (1 …).
	 * @param string $cls Classes hiding it on some screens.
	 * @return string
	 */
	protected static function cat_ornament( $s, $num, $cls ) {
		$kind = isset( $s['cattitle_ornament'] ) ? (string) $s['cattitle_ornament'] : '';
		if ( ! in_array( $kind, array( 'number', 'diamond', 'line', 'image' ), true ) || ( isset( $s['cattitle_orn_on'] ) && '' !== (string) $s['cattitle_orn_on'] && empty( $s['cattitle_orn_on'] ) ) ) {
			return '';
		}
		$mid = '<i></i>';
		if ( 'image' === $kind ) {
			// Its own picture (a flourish, a leaf…) between the lines.
			$url = empty( $s['cattitle_orn_img'] ) ? '' : wp_get_attachment_image_url( (int) $s['cattitle_orn_img'], 'medium' );
			if ( ! $url ) {
				return '';
			}
			$mid = '<img class="cmm-cat__orn-img" src="' . esc_url( $url ) . '" alt="" loading="lazy">';
		}
		if ( 'line' === $kind ) {
			$mid = ''; // Just a line: one, no diamond.
		}
		if ( 'number' === $kind && $num ) {
			$mid = '<i></i><b>' . esc_html( trim( trim( (string) $s['cattitle_ornament_text'] ) . ' ' . str_pad( (string) $num, 2, '0', STR_PAD_LEFT ) ) ) . '</b><i></i>';
		}
		return '<div class="cmm-cat__orn' . ( 'line' === $kind ? ' cmm-cat__orn--line' : '' ) . esc_attr( $cls ) . '" aria-hidden="true"><span class="cmm-cat__orn-in">' . $mid . '</span></div>';
	}

	/**
	 * A complex menu as a category: the CSS variables of the picture, name,
	 * description and block from its own settings, after the categories' ones
	 * (style_vars()) in the same style – so they win; one the menu leaves empty
	 * is taken back (initial: the design's), not left as the categories'.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function fxcat_vars( $s ) {
		$cats = self::catimg_vars( $s ) + self::catbox_vars( $s );
		$own  = cmm_fxcat_settings( $s );
		// Style of the complex menu off: its sheet by default (cmm_fxcat_settings(): the look's; the values set are kept).
		$own  = self::catimg_vars( $own ) + self::catbox_vars( $own );
		$css  = '';
		foreach ( array_keys( $cats + $own ) as $k ) {
			$v    = isset( $own[ $k ] ) ? (string) $own[ $k ] : '';
			$css .= $k . ':' . ( '' === $v ? 'initial' : $v ) . ';';
		}
		return $css;
	}

	/**
	 * Style of the menu (Settings → Appearance → Menu): the block of its head (.cmm-header) – margin, border,
	 * padding and corners on each screen, background, border colour, shadow. Off or nothing set: none.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function menubox_vars( $s ) {
		$vars = array();
		if ( ! cmm_menustyle_on( $s ) ) {
			return $vars; // Off (or nothing set): the design's head, 18px under it.
		}
		$units = array(
			'margin'  => cmm_box_units( $s['menubox_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['menubox_padding_unit'] ),
			'radius'  => cmm_box_units( $s['menubox_radius_unit'] ),
		);
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			foreach ( cmm_look_box( $s, 'menubox', $g, cmm_menubox_look() ) as $dev => $nums ) {
				$parts = array();
				foreach ( $nums as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars[ '--cmm-mh-' . $v . '-' . $dev ] = implode( ' ', $parts );
			}
		}
		$vars['--cmm-mh-bg'] = cmm_sanitize_color( $s['menubox_bg'] );
		$vars['--cmm-mh-bc'] = cmm_sanitize_color( $s['menubox_border_color'] );
		$vars['--cmm-mh-bs'] = in_array( $s['menubox_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['menubox_bs'] : '';
		if ( ! empty( $s['menubox_shadow'] ) ) {
			$vars['--cmm-mh-sh'] = (int) $s['menubox_shadow_x'] . 'px ' . (int) $s['menubox_shadow_y'] . 'px ' . max( 0, (int) $s['menubox_shadow_blur'] ) . 'px ' . (int) $s['menubox_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'menubox' );
		}
		return array_filter( $vars, 'strlen' );
	}

	/**
	 * The block of a category (Settings → Appearance → Categories → Style of a category):
	 * margin, border, padding and corners on each screen, background, border
	 * colour, shadow – the design's CSS takes them (.cmm-cat). Nothing set: none.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function catbox_vars( $s ) {
		$units = array(
			'margin'  => cmm_box_units( $s['catbox_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['catbox_padding_unit'] ),
			'radius'  => cmm_box_units( $s['catbox_radius_unit'] ),
		);
		$vars  = array();
		$set   = '' !== cmm_sanitize_color( $s['catbox_bg'] ) || '' !== cmm_sanitize_color( $s['catbox_border_color'] ) || ! empty( $s['catbox_shadow'] ) || cmm_catbox_inner( $s ) > 0;
		foreach ( array_keys( $units ) as $g ) {
			$set = $set || '' !== implode( '', array_map( 'implode', cmm_box_value( $s[ 'catbox_' . $g ], cmm_box_max() ) ) );
		}
		if ( ! $set ) {
			return $vars; // Nothing set: the design's block (36px under it).
		}
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			foreach ( cmm_look_box( $s, 'catbox', $g, cmm_catbox_look() ) as $dev => $nums ) {
				$parts = array();
				foreach ( $nums as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars[ '--cmm-cb-' . $v . '-' . $dev ] = implode( ' ', $parts );
			}
		}
		// A thin line inside, this far from the edge (the second frame of a sheet).
		if ( cmm_catbox_inner( $s ) > 0 ) {
			$ic                  = cmm_sanitize_color( $s['catbox_inner_color'] );
			$vars['--cmm-cb-ol'] = max( 1, min( 10, (int) $s['catbox_inner_width'] ) ) . 'px solid ' . ( $ic ? $ic : 'var(--cmm-line)' );
			$vars['--cmm-cb-oo'] = '-' . cmm_catbox_inner( $s ) . 'px';
		}
		$vars['--cmm-cb-bg'] = cmm_sanitize_color( $s['catbox_bg'] );
		$vars['--cmm-cb-bc'] = cmm_sanitize_color( $s['catbox_border_color'] );
		$vars['--cmm-cb-bs'] = in_array( $s['catbox_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['catbox_bs'] : '';
		if ( ! empty( $s['catbox_shadow'] ) ) {
			$vars['--cmm-cb-sh'] = (int) $s['catbox_shadow_x'] . 'px ' . (int) $s['catbox_shadow_y'] . 'px ' . max( 0, (int) $s['catbox_shadow_blur'] ) . 'px ' . (int) $s['catbox_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'catbox' );
		}
		return $vars;
	}

	/**
	 * The look of the picture of a category (Settings → Appearance →
	 * Categories → Photo): on each screen its proportions, width, place;
	 * behind its switch margin, border, padding and corners on each screen
	 * (the picture's corners inside the padding), the border's style and
	 * colour; a shadow. The design's CSS takes the screen's (.cmm-cat__img).
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function catimg_vars( $s ) {
		// Its switch (Style of the photo) off: margin, border, padding & radius as now, no shadow (the values set are kept for later).
		if ( ! cmm_catimg_box_on( $s ) ) {
			$s['catimg_shadow'] = 0;
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'catimg_' . $g ]           = array();
				$s[ 'catimg_' . $g . '_unit' ] = 'px';
			}
			$s['catimg_bs']           = '';
			$s['catimg_border_color'] = '';
		}
		$look  = cmm_catimg_look( $s );
		$units = array(
			'margin'  => cmm_box_units( $s['catimg_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['catimg_padding_unit'] ),
			'radius'  => cmm_box_units( $s['catimg_radius_unit'] ),
		);
		$boxes = array();
		foreach ( array_keys( $units ) as $g ) {
			$boxes[ $g ] = cmm_look_box( $s, 'catimg', $g, $look );
		}
		$vars  = array();
		$sides = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // A corner => its two sides.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
				$parts = array();
				foreach ( $boxes[ $g ][ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars[ '--cmm-ci-' . $v . '-' . $dev ] = implode( ' ', $parts );
			}
			// The picture's corners: the frame's, less the padding at that corner (px with px).
			$inner = array();
			foreach ( $boxes['radius'][ $dev ] as $i => $r ) {
				$a       = $sides[ $i ][0];
				$b       = $sides[ $i ][1];
				$pad     = 'px' === $units['padding'][ $a ] && 'px' === $units['padding'][ $b ] ? max( $boxes['padding'][ $dev ][ $a ], $boxes['padding'][ $dev ][ $b ] ) : 0;
				$inner[] = '%' === $units['radius'][ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			$vars[ '--cmm-ci-ri-' . $dev ] = implode( ' ', $inner );
		}
		// Proportions on each screen (none set: 16 : 9; an empty tablet / phone: the larger screen's).
		$prev = array( 16, 9 );
		foreach ( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ) as $dev => $pair ) {
			$prev = '' !== $pair[0] ? $pair : $prev;
			$vars[ '--cmm-ci-ratio-' . $dev ] = $prev[0] . ' / ' . $prev[1];
		}
		// The picture's width and its place (its margin's sides auto), on each screen.
		foreach ( cmm_dev_widths( $s['catimg_width'], $s['catimg_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-ci-w-' . $dev ] = $w;
		}
		foreach ( cmm_dev_aligns( $s['catimg_align'] ) as $dev => $a ) {
			$m = explode( ' ', $vars[ '--cmm-ci-m-' . $dev ] );
			if ( 4 === count( $m ) && 'left' !== $a ) {
				// Centre: both sides auto; right: the left one.
				$m[1] = 'center' === $a ? 'auto' : $m[1];
				$m[3] = 'auto';
				$vars[ '--cmm-ci-m-' . $dev ] = implode( ' ', $m );
			}
		}
		// The name: its alignment, the space under it, its colour; the description: width, place, text, colour.
		foreach ( cmm_dev_aligns( $s['cattitle_align'] ) as $dev => $a ) {
			$vars[ '--cmm-ct-ta-' . $dev ] = $a;
		}
		// The space under the name and under the description, on each screen.
		foreach ( array( 'cattitle_space' => '--cmm-ct-mb-', 'catdesc_space' => '--cmm-cd-mb-' ) as $k => $var ) {
			$space = cmm_dev_values( $s[ $k ] );
			if ( '' !== implode( '', $space ) ) {
				foreach ( cmm_dev_chain( $space, '' ) as $dev => $px ) {
					if ( is_numeric( $px ) ) {
						$vars[ $var . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
					}
				}
			}
		}
		$vars['--cmm-ct-c'] = cmm_sanitize_color( $s['cattitle_color'] );
		$vars['--cmm-co-c'] = cmm_sanitize_color( $s['cattitle_ornament_color'] ); // The ornament over the name.
		// Its lines (length, thickness, opacity, style), the diamond, the number, its own picture: set on a screen, else the standard.
		// Its place: its own on a screen (an empty tablet / phone: as the larger screen), else as the name.
		foreach ( cmm_dev_chain( cmm_dev_values( $s['cattitle_orn_align'] ), '' ) as $dev => $a ) {
			if ( in_array( $a, array( 'left', 'center', 'right' ), true ) ) {
				$vars[ '--cmm-co-ta-' . $dev ] = $a;
			}
		}
		$vars['--cmm-co-ls'] = in_array( $s['cattitle_orn_style'], array( 'double', 'dashed', 'dotted' ), true ) ? $s['cattitle_orn_style'] : '';
		foreach ( cmm_orn_limits() as $k => $lim ) {
			$one = cmm_dev_values( $s[ 'cattitle_orn_' . $k ] );
			if ( '' === implode( '', $one ) ) {
				continue;
			}
			foreach ( cmm_dev_chain( $one, '' ) as $dev => $v ) {
				if ( is_numeric( $v ) ) {
					$v = max( $lim[0], min( $lim[1], (int) $v ) );
					$vars[ '--cmm-co-' . $k . '-' . $dev ] = '%' === $lim[4] ? (string) ( $v / 100 ) : $v . 'px';
				}
			}
		}
		foreach ( cmm_dev_widths( $s['catdesc_width'], $s['catdesc_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-cd-w-' . $dev ] = $w;
		}
		foreach ( cmm_dev_aligns( $s['catdesc_align'] ) as $dev => $a ) {
			$vars[ '--cmm-cd-ml-' . $dev ] = 'left' === $a ? '0px' : 'auto';
			$vars[ '--cmm-cd-mr-' . $dev ] = 'right' === $a ? '0px' : 'auto';
		}
		foreach ( cmm_dev_aligns( $s['catdesc_text'] ) as $dev => $a ) {
			$vars[ '--cmm-cd-ta-' . $dev ] = $a;
		}
		$lift = cmm_dev_chain( cmm_dev_values( $s['catimg_lift'] ), '0' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$top = explode( ' ', (string) $vars[ '--cmm-ci-m-' . $dev ] )[0];
			$up  = max( 0, min( cmm_box_max(), (int) $lift[ $dev ] ) );
			$vars[ '--cmm-ci-mt-' . $dev ] = $up ? 'calc(' . $top . ' - ' . $up . 'px)' : $top;
		}
		$vars['--cmm-cd-c']  = cmm_sanitize_color( $s['catdesc_color'] );
		$vars['--cmm-ci-bc'] = cmm_sanitize_color( $s['catimg_border_color'] );
		$vars['--cmm-ci-bs'] = in_array( $s['catimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['catimg_bs'] : '';
		if ( ! empty( $s['catimg_shadow'] ) ) {
			$vars['--cmm-ci-sh'] = (int) $s['catimg_shadow_x'] . 'px ' . (int) $s['catimg_shadow_y'] . 'px ' . max( 0, (int) $s['catimg_shadow_blur'] ) . 'px ' . (int) $s['catimg_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'catimg' );
		}
		return $vars;
	}

	/**
	 * The photo of a menu over its name (Appearance → Menu → Photo): on the
	 * screens it is on; a menu without a picture, or off everywhere: ''.
	 *
	 * @param array $menu Menu.
	 * @param array $s    Settings.
	 * @return string
	 */
	protected static function menu_img( $menu, $s ) {
		$on = cmm_dev_bools( $s['menuimg_show'] );
		$id = empty( $menu['settings']['image_id'] ) ? 0 : cmm_image_id( (int) $menu['settings']['image_id'] );
		if ( ! $id || ! array_filter( $on ) ) {
			return '';
		}
		$img = wp_get_attachment_image( $id, 'large', false, array( 'alt' => '', 'loading' => 'lazy' ) );
		if ( ! $img ) {
			return '';
		}
		return '<div class="cmm-menu-img' . esc_attr( cmm_dev_classes( array_keys( $on, false, true ) ) ) . '">' . $img . '</div>';
	}

	/**
	 * The name and the description of a menu (Appearance → Menu): the name's
	 * alignment, space under it and colour; the description's alignment,
	 * space under it and colour (only what is set).
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	protected static function menuhead_vars( $s ) {
		$vars = array();
		foreach ( cmm_dev_aligns( $s['menutitle_align'] ) as $dev => $a ) {
			$vars[ '--cmm-mt-ta-' . $dev ] = $a;
		}
		foreach ( cmm_dev_chain( cmm_dev_values( $s['menutitle_space'] ), '' ) as $dev => $px ) {
			if ( is_numeric( $px ) ) {
				$vars[ '--cmm-mt-mb-' . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
			}
		}
		foreach ( cmm_dev_chain( cmm_dev_values( $s['menudesc_space'] ), '' ) as $dev => $px ) {
			if ( is_numeric( $px ) ) {
				$vars[ '--cmm-md-mb-' . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
			}
		}
		// One alignment: the text and its block (narrower than the column: Width) the same way.
		foreach ( cmm_dev_aligns( $s['menudesc_text'] ) as $dev => $a ) {
			$vars[ '--cmm-md-ta-' . $dev ] = $a;
			$vars[ '--cmm-md-ml-' . $dev ] = 'left' === $a ? '0px' : 'auto';
			$vars[ '--cmm-md-mr-' . $dev ] = 'right' === $a ? '0px' : 'auto';
		}
		// The photo: width, place, proportions (none set: 16 : 9), corners, the space under it.
		foreach ( cmm_dev_widths( $s['menuimg_width'], $s['menuimg_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-mi-w-' . $dev ] = $w;
		}
		$pairs = cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] );
		if ( array_filter( array_column( $pairs, 0 ) ) ) {
			$prev = array( 16, 9 );
			foreach ( $pairs as $dev => $pair ) {
				$prev = '' !== $pair[0] ? $pair : $prev;
				$vars[ '--cmm-mi-ratio-' . $dev ] = $prev[0] . ' / ' . $prev[1];
			}
		}
		// Style of the photo (as a category's): off, as now and no shadow (the ones set are kept for later).
		if ( ! cmm_menuimg_box_on( $s ) ) {
			$s['menuimg_shadow'] = 0;
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'menuimg_' . $g ]           = array();
				$s[ 'menuimg_' . $g . '_unit' ] = 'px';
			}
			$s['menuimg_bs'] = '';
			$s['menuimg_bc'] = '';
		}
		$look  = cmm_menuimg_look( $s );
		$units = array(
			'margin'  => cmm_box_units( $s['menuimg_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['menuimg_padding_unit'] ),
			'radius'  => cmm_box_units( $s['menuimg_radius_unit'] ),
		);
		$boxes = array();
		foreach ( array_keys( $units ) as $g ) {
			$boxes[ $g ] = cmm_look_box( $s, 'menuimg', $g, $look );
		}
		$sides  = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // A corner => its two sides.
		$aligns = cmm_dev_aligns( $s['menuimg_align'] );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
				$parts = array();
				foreach ( $boxes[ $g ][ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				if ( 'margin' === $g && isset( $aligns[ $dev ] ) && 'left' !== $aligns[ $dev ] ) {
					// Centre: both sides auto; right: the left one.
					$parts[1] = 'center' === $aligns[ $dev ] ? 'auto' : $parts[1];
					$parts[3] = 'auto';
				}
				$vars[ '--cmm-mi-' . $v . '-' . $dev ] = implode( ' ', $parts );
			}
			// The picture's corners: the frame's, less the padding at that corner (px with px).
			$inner = array();
			foreach ( $boxes['radius'][ $dev ] as $i => $r ) {
				$pad     = 'px' === $units['padding'][ $sides[ $i ][0] ] && 'px' === $units['padding'][ $sides[ $i ][1] ] ? max( $boxes['padding'][ $dev ][ $sides[ $i ][0] ], $boxes['padding'][ $dev ][ $sides[ $i ][1] ] ) : 0;
				$inner[] = '%' === $units['radius'][ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			$vars[ '--cmm-mi-ri-' . $dev ] = implode( ' ', $inner );
		}
		$vars['--cmm-mi-bs'] = in_array( $s['menuimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['menuimg_bs'] : '';
		$vars['--cmm-mi-bc'] = cmm_sanitize_color( $s['menuimg_bc'] );
		$vars['--cmm-mi-sh'] = empty( $s['menuimg_shadow'] ) ? '' : cmm_shadow_css( $s, 'menuimg', array() )['normal'];
		$vars['--cmm-mt-c'] = cmm_sanitize_color( $s['menutitle_color'] );
		$vars['--cmm-md-c'] = cmm_sanitize_color( $s['menudesc_color'] );
		return $vars;
	}

	/**
	 * [cmm_dish_info id="11" show="image|name|description|price|add|ingredients|allergens|diets"]:
	 * one thing of a dish on its own, as on its card – e.g. your own layout. The
	 * price and “Add” of the menu given (menu="…") or the first one shown with
	 * it. Nothing to show (no photo, no description, a field turned off): nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dish_info( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		if ( ! $id ) {
			return self::part_notice( __( 'give the dish: [cmm_dish_info id="…"].', 'restaurant-menu-manager' ) );
		}
		// Its menu: as given, else the first one shown with it, an ordinary one first (its price can differ
		// from menu to menu; a complex menu has no price of its own).
		$given = absint( self::att( $atts, 'menu' ) );
		$menu  = self::part_menu( $given ? $given : self::dish_menu( $id, true ) );
		$d     = null;
		foreach ( $menu ? CMM_Quote::catalogue( $menu ) : array() as $row ) {
			if ( (int) $row['id'] === $id && $row['in_menu'] && $row['season_ok'] ) {
				$d = $row;
				break;
			}
		}
		if ( ! $d ) {
			return self::part_notice( __( 'the dish is in no menu shown on the website.', 'restaurant-menu-manager' ) );
		}
		$mid   = (int) $menu['id'];
		$fixed = 'fixed' === $menu['menu_type'];
		$name  = cmm_t( $d['name'], "dish_{$id}_name" );
		$ico   = cmm_card_icons( $fixed );
		$show  = self::att( $atts, 'show' );
		$html  = '';
		switch ( $show ) {
			case 'name':
				$html = '<h3 class="cmm-dish__name">' . esc_html( $name ) . '</h3>';
				break;
			case 'description':
				$desc = cmm_t( $d['description'], "dish_{$id}_description" );
				$html = '' === trim( (string) $desc ) ? '' : '<div class="cmm-dish__desc">' . cmm_rich_html( $desc ) . '</div>';
				break;
			case 'price':
				// A complex menu has one price for the set ([cmm_menu_price]).
				if ( ! $fixed && '' !== (string) $d['price_label'] ) {
					$html = '<span class="cmm-dish__price">' . esc_html( $d['price_label'] ) . '</span>';
				}
				break;
			case 'add':
				// As on the card: the cart takes it (cart.js), wherever it is on the page.
				if ( ! $fixed && $menu['ordering'] && ( 'published' === $menu['status'] || cmm_can_manage() ) ) {
					$html = '<button type="button" class="cmm-btn cmm-btn--primary cmm-add" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-pp="' . ( in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ? 1 : 0 ) . '" data-min="' . esc_attr( (float) $d['min_qty'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( cmm_add_label() ) . '</button>';
				}
				break;
			case 'ingredients':
				$ingr = cmm_t( $d['ingredients'], "dish_{$id}_ingredients" );
				$html = '' === trim( (string) $ingr ) ? '' : '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'restaurant-menu-manager' ) . '</span> ' . esc_html( $ingr ) . '</p>';
				break;
			case 'allergens':
				if ( $d['allergens'] ) {
					$all  = cmm_allergens();
					$html = '<p class="cmm-dish__allergens' . ( 'text' === $ico ? '' : ' has-ico' ) . '"><span>' . esc_html__( 'Allergens:', 'restaurant-menu-manager' ) . '</span> ';
					foreach ( $d['allergens'] as $a ) {
						$html .= '<span class="cmm-allergen"' . ( 'icon' === $ico ? ' title="' . esc_attr( $all[ $a ] ) . '"' : '' ) . '>' . cmm_icon_label( $a, $all[ $a ], $ico ) . '</span> ';
					}
					$html .= '</p>';
				}
				break;
			case 'diets':
				// The diets, as on the card.
				$diets = cmm_diets();
				foreach ( $d['diets'] as $k ) {
					$html .= '<span class="cmm-diet cmm-diet--' . esc_attr( $k ) . ( 'text' === $ico ? '' : ' has-ico' ) . '"' . ( 'icon' === $ico ? ' title="' . esc_attr( $diets[ $k ] ) . '"' : '' ) . '>' . cmm_icon_label( $k, $diets[ $k ], $ico ) . '</span>';
				}
				$html = $html ? '<div class="cmm-dish__diets">' . $html . '</div>' : '';
				break;
			default:
				// On its own: the dish's name as its text.
				$show = 'image';
				$html = $d['image_id'] ? '<div class="cmm-dishinfo__img">' . wp_get_attachment_image( $d['image_id'], 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) ) . '</div>' : '';
		}
		if ( '' === $html ) {
			return '';
		}
		return self::part_open( 'dish-info', $atts, 'cmm-part--dish-info-' . $show ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * The first menu shown on the website that has a dish (its card and its parts take it).
	 *
	 * @param int  $id    Dish.
	 * @param bool $plain An ordinary menu first (not a complex one), if there is one.
	 * @return int Menu id, 0 for none.
	 */
	protected static function dish_menu( $id, $plain = false ) {
		$found = 0;
		foreach ( self::visible_menus() as $m ) {
			foreach ( CMM_Quote::catalogue( $m ) as $d ) {
				if ( (int) $d['id'] === (int) $id && $d['in_menu'] && $d['season_ok'] ) {
					if ( ! $plain || 'fixed' !== $m['menu_type'] ) {
						return (int) $m['id'];
					}
					$found = $found ? $found : (int) $m['id'];
				}
			}
		}
		return $found;
	}

	/**
	 * [cmm_menu_info menu="1" show="image|name|description"]: one thing of a
	 * menu on its own – its picture (Menus → the menu → Picture of the menu),
	 * its name or its description – e.g. your own layout around [cmm_dishes].
	 * Nothing to show: nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu_info( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) );
		if ( ! $menu ) {
			return self::part_notice( __( 'give a menu shown on the website: [cmm_menu_info menu="…"].', 'restaurant-menu-manager' ) );
		}
		$mid  = (int) $menu['id'];
		$name = cmm_t( $menu['name'], "menu_{$mid}_name" );
		$show = self::att( $atts, 'show' );
		if ( 'name' === $show ) {
			$html = '<h2 class="cmm-title">' . esc_html( $name ) . '</h2>';
		} elseif ( 'description' === $show ) {
			if ( '' === trim( (string) $menu['description'] ) ) {
				return '';
			}
			$html = '<div class="cmm-intro">' . wp_kses_post( wpautop( cmm_t( $menu['description'], "menu_{$mid}_description" ) ) ) . '</div>';
		} else {
			$image = empty( $menu['settings']['image_id'] ) ? 0 : cmm_image_id( (int) $menu['settings']['image_id'] );
			if ( ! $image ) {
				return '';
			}
			// On its own: the menu's name as its text.
			$html = '<div class="cmm-menu__img">' . wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) ) . '</div>';
			$show = 'image';
		}
		return self::part_open( 'menu-info', $atts, 'cmm-part--menu-info-' . $show ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * [cmm_category id="5" show="image|name|description"]: one thing of a
	 * category on its own – its picture (as set under Settings → Appearance),
	 * its name or its description – e.g. your own layout with the picture
	 * next to [cmm_dishes … category="5" heading="no" cat_image="no"]. What
	 * the shop changes in the category shows there. Nothing to show (no
	 * picture, no description, a hidden category for visitors): nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_category( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		$cat  = $id ? CMM_DB::category( $id ) : null;
		if ( ! $cat ) {
			return self::part_notice( __( 'give a category: [cmm_category id="…"].', 'restaurant-menu-manager' ) );
		}
		if ( ! empty( $cat['is_hidden'] ) && ! cmm_can_manage() ) {
			return '';
		}
		$name = cmm_t( $cat['name'], "category_{$id}_name" );
		$show = self::att( $atts, 'show' );
		if ( 'name' === $show ) {
			$html = '<h2 class="cmm-cat__title">' . esc_html( $name ) . '</h2>';
		} elseif ( 'description' === $show ) {
			if ( '' === trim( (string) $cat['description'] ) ) {
				return '';
			}
			$html = '<div class="cmm-cat__desc">' . cmm_rich_html( cmm_t( $cat['description'], "category_{$id}_description" ) ) . '</div>';
		} else {
			$image = empty( $cat['image_id'] ) ? 0 : cmm_image_id( (int) $cat['image_id'] );
			if ( ! $image ) {
				return '';
			}
			// On its own: the category's name as its text.
			$html = '<div class="cmm-cat__img">' . wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) ) . '</div>';
			$show = 'image';
		}
		return self::part_open( 'category', $atts, 'cmm-part--category-' . $show ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above (cmm_rich_html(): wp_kses_post).
	}

	/**
	 * Category anchor id.
	 *
	 * @param int   $mid Menu id.
	 * @param array $cat Category.
	 */
	public static function cat_anchor( $mid, $cat ) {
		return 'meny-' . $mid . '-' . ( $cat['slug'] ? $cat['slug'] : 'kategori-' . $cat['id'] );
	}

	/**
	 * Render a list of dishes.
	 *
	 * @param array $dishes   Dishes.
	 * @param array $menu     Menu.
	 * @param array $top      Top category.
	 * @param int   $hlevel   Heading level for dish names.
	 * @param bool  $images   Show images.
	 * @param bool  $ordering Ordering on.
	 * @param bool  $prices   Show prices.
	 */
	protected static function render_dishes( $dishes, $menu, $top, $hlevel, $images, $ordering, $prices ) {
		if ( ! $dishes ) {
			return;
		}
		$allergen = cmm_allergens();
		$diets    = cmm_diets();
		$units    = cmm_units();
		$mid      = (int) $menu['id'];
		$fixed    = 'fixed' === $menu['menu_type'];
		$choose   = $fixed && $ordering && cmm_menu_choice( $menu ); // A menu put together: “Choose” on each dish.
		$h        = 'h' . $hlevel;
		$catname  = cmm_search_key( cmm_t( $top['name'], "category_{$top['id']}_name" ) );
		$look     = array_flip( (array) cmm_settings()['search_in'] ); // Where the search looks.
		$card_ico = cmm_card_icons( $fixed ); // A complex menu: its own (Content of the dishes → Text).
		// By “Add” on the card (Content of the cards → Button), as in the dish window: − 1 + and a “Cart” button. Only by the
		// “Add” button with its text: not with the round “+” on the photo (a dish without a photo then gets “Add” alone).
		$cs        = cmm_settings();
		$text_add  = $ordering && ! $fixed && ! self::$plus;
		$card_qty  = $text_add && ! empty( $cs['card_qty'] );
		$card_cart = $text_add && ! empty( $cs['cart_card_button'] ) && CMM_Cart::active()
			? '<button type="button" class="cmm-btn cmm-dish__cart" data-cmm-open>' . ( empty( $cs['card_cart_icon'] ) ? '' : '<span class="cmm-dish__cartico" aria-hidden="true">' . CMM_Cart::icon_picture( 18 ) . '</span>' ) . esc_html__( 'Cart', 'restaurant-menu-manager' ) . '</button>'
			: '';

		echo '<ul class="cmm-dishes">';
		foreach ( $dishes as $d ) {
			$id    = (int) $d['id'];
			$name  = cmm_t( $d['name'], "dish_{$id}_name" );
			$desc  = cmm_t( $d['description'], "dish_{$id}_description" );
			$ingr  = cmm_t( $d['ingredients'], "dish_{$id}_ingredients" );
			$label = $d['price_label'];
			$key   = cmm_search_key(
				implode(
					' ',
					array(
						isset( $look['name'] ) ? $name : '',
						isset( $look['ingredients'] ) ? $ingr : '',
						isset( $look['description'] ) ? $desc : '',
						isset( $look['category'] ) ? $catname : '',
						isset( $look['allergens'] ) ? implode( ' ', array_intersect_key( $allergen, array_flip( $d['allergens'] ) ) ) : '',
					)
				)
			);

			echo '<li class="cmm-dishes__item">';
			echo '<article class="cmm-dish" id="meny-' . esc_attr( $mid ) . '-rett-' . esc_attr( $id ) . '" data-id="' . esc_attr( $id ) . '" data-diets="' . esc_attr( implode( ' ', $d['diets'] ) ) . '" data-allergens="' . esc_attr( implode( ' ', $d['allergens'] ) ) . '" data-search="' . esc_attr( $key ) . '">';

			// “Add”: under the text, or a round “+” on the photo (Settings → Appearance → Dish cards → Grid).
			$plus = self::$plus && $images && $d['image_id'] && $ordering && ! $fixed;
			$add  = $ordering && ! $fixed ? '<button type="button" class="cmm-btn cmm-btn--primary cmm-add' . ( $plus ? ' cmm-add--plus' : '' ) . '" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-pp="' . ( in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ? 1 : 0 ) . '" data-min="' . esc_attr( (float) $d['min_qty'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( cmm_add_label() ) . '</button>' : '';
			// “Choose” of a menu put together (Complex menu → Content of the dishes → Button): its texts and look (Default the
			// small round one), or a round “+” on the photo as the dish cards' “Add” (a dish without a photo: the button).
			$pick_plus = $choose && ! empty( cmm_settings()['fx_pick_plus'] ) && $images && $d['image_id'];
			$pick_html = '';
			if ( $choose ) {
				$pick = cmm_pick_labels();
				$pst  = cmm_settings()['fx_pick_style'];
				$pcls = $pick_plus ? ' cmm-btn--primary cmm-add--plus' : ( 'primary' === $pst ? ' cmm-btn--primary cmm-pick--btn' : ( 'secondary' === $pst ? ' cmm-pick--btn' : '' ) );
				/* translators: %s: dish */
				$pick_html = '<button type="button" class="cmm-btn cmm-pick' . esc_attr( $pcls ) . '" aria-pressed="false" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-on="' . esc_attr( $pick[1] ) . '" data-off="' . esc_attr( $pick[0] ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( $pick[0] ) . '</button>';
			}
			if ( $images && $d['image_id'] ) {
				echo '<div class="cmm-dish__img">' . wp_get_attachment_image( $d['image_id'], 'medium', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $name ) ) ) . ( $plus ? $add : '' ) . ( $pick_plus ? $pick_html : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
			echo '<div class="cmm-dish__body">';
			echo '<div class="cmm-dish__head"><' . $h . ' class="cmm-dish__name">' . esc_html( $name ) . '</' . $h . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( $prices ) {
				echo '<span class="cmm-dish__price">' . esc_html( $label ) . '</span>';
			}
			echo '</div>';

			$tags = '';
			foreach ( $d['diets'] as $k ) {
				// With its icon as set (Settings → Appearance → Filters → Icons).
				$tags .= '<span class="cmm-diet cmm-diet--' . esc_attr( $k ) . ( 'text' === $card_ico ? '' : ' has-ico' ) . '"' . ( 'icon' === $card_ico ? ' title="' . esc_attr( $diets[ $k ] ) . '"' : '' ) . '>' . cmm_icon_label( $k, $diets[ $k ], $card_ico ) . '</span>';
			}
			if ( $tags ) {
				echo '<div class="cmm-dish__diets">' . $tags . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( $desc ) {
				echo '<div class="cmm-dish__desc">' . cmm_rich_html( $desc ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				// Shown by front.js only when the description is longer than the lines shown.
				echo '<button type="button" class="cmm-more" hidden aria-expanded="false" data-less="' . esc_attr__( 'Show less', 'restaurant-menu-manager' ) . '">' . esc_html__( 'Read more', 'restaurant-menu-manager' ) . '</button>';
			}
			if ( $ingr ) {
				echo '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'restaurant-menu-manager' ) . '</span> ' . esc_html( $ingr ) . '</p>';
			}
			if ( $d['allergens'] ) {
				echo '<p class="cmm-dish__allergens' . ( 'text' === $card_ico ? '' : ' has-ico' ) . '"><span>' . esc_html__( 'Allergens:', 'restaurant-menu-manager' ) . '</span> ';
				foreach ( $d['allergens'] as $a ) {
					echo '<span class="cmm-allergen"' . ( 'icon' === $card_ico ? ' title="' . esc_attr( $allergen[ $a ] ) . '"' : '' ) . '>' . cmm_icon_label( $a, $allergen[ $a ], $card_ico ) . '</span> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cmm_icon_label().
				}
				echo '</p>';
			}
			$meta = array();
			if ( $d['min_qty'] && ! $fixed ) {
				/* translators: 1: number, 2: unit */
				$meta[] = sprintf( __( 'Minimum %1$s %2$s', 'restaurant-menu-manager' ), CMM_Quote::num( $d['min_qty'] ), $units[ $d['eff_unit'] ]['qty'] );
			}
			if ( $prices && $d['addons'] ) {
				$meta[] = __( 'Add-ons available', 'restaurant-menu-manager' );
			}
			if ( $meta ) {
				echo '<p class="cmm-dish__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}

			echo '<div class="cmm-dish__actions">';
			if ( $add && ! $plus ) {
				// − 1 + (not for dishes counted per person: they follow the number of persons), as the dish window's.
				if ( $card_qty && ! in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ) {
					$qmin  = max( 1, (int) ceil( (float) $d['min_qty'] ) );
					$minus = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
					$plus_i = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
					echo '<div class="cmm-stepper cmm-dish__qty"><button type="button" class="cmm-step" data-card-q="-1" aria-label="−">' . $minus . '</button><input type="number" class="cmm-input" min="' . esc_attr( $qmin ) . '" step="1" value="' . esc_attr( $qmin ) . '" inputmode="numeric" aria-label="' . esc_attr__( 'Quantity', 'restaurant-menu-manager' ) . '"><button type="button" class="cmm-step" data-card-q="1" aria-label="+">' . $plus_i . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG, escaped values.
				}
				echo $add; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				echo $card_cart; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the cart icon of the plugin, escaped text.
			}
			if ( $choose && ! $pick_plus ) {
				echo $pick_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
			}
			echo '</div>';

			echo '</div></article></li>';
		}
		echo '</ul>';
	}

	/**
	 * Schema.org Menu structured data.
	 *
	 * @param array $menu     Menu.
	 * @param array $sections Sections.
	 * @param bool  $fixed    Fixed price menu.
	 */
	protected static function json_ld( $menu, $sections, $fixed ) {
		$diet_map = array(
			'vegetarian'  => 'https://schema.org/VegetarianDiet',
			'vegan'       => 'https://schema.org/VeganDiet',
			'glutenfree'  => 'https://schema.org/GlutenFreeDiet',
			'lactosefree' => 'https://schema.org/LowLactoseDiet',
		);
		$item     = static function ( $d ) use ( $diet_map, $fixed ) {
			$i = array(
				'@type' => 'MenuItem',
				'name'  => cmm_t( $d['name'], "dish_{$d['id']}_name" ),
			);
			if ( $d['description'] ) {
				$i['description'] = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) ) );
			}
			if ( ! $fixed && null !== $d['eff_price'] ) {
				$i['offers'] = array(
					'@type'         => 'Offer',
					'price'         => number_format( (float) $d['eff_price'], 2, '.', '' ),
					'priceCurrency' => 'NOK',
				);
			}
			$diets = array_values( array_intersect_key( $diet_map, array_flip( $d['diets'] ) ) );
			if ( $diets ) {
				$i['suitableForDiet'] = $diets;
			}
			if ( $d['image_id'] ) {
				$i['image'] = wp_get_attachment_image_url( $d['image_id'], 'large' );
			}
			return $i;
		};
		$out = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Menu',
			'name'     => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
		);
		if ( $menu['description'] ) {
			$out['description'] = wp_strip_all_tags( cmm_t( $menu['description'], "menu_{$menu['id']}_description" ) );
		}
		if ( $fixed && null !== $menu['fixed_price'] ) {
			$out['offers'] = array(
				'@type'         => 'Offer',
				'price'         => number_format( (float) $menu['fixed_price'], 2, '.', '' ),
				'priceCurrency' => 'NOK',
			);
		}
		foreach ( $sections as $sec ) {
			if ( ! empty( $sec['category']['flat'] ) ) { // Complex menu: the dishes belong to the menu itself.
				$out['hasMenuItem'] = array_map( $item, $sec['dishes'] );
				continue;
			}
			$section = array(
				'@type'       => 'MenuSection',
				'name'        => $sec['category']['name'],
				'hasMenuItem' => array_map( $item, $sec['dishes'] ),
			);
			foreach ( $sec['children'] as $child ) {
				$section['hasMenuSection'][] = array(
					'@type'       => 'MenuSection',
					'name'        => $child['category']['name'],
					'hasMenuItem' => array_map( $item, $child['dishes'] ),
				);
			}
			$out['hasMenuSection'][] = $section;
		}
		return $out;
	}

	/**
	 * Preview (?cmm_preview=ID) and print (?cmm_print=ID) views.
	 */
	public static function special_views() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['cmm_preview'] ) ) {
			if ( ! cmm_can_manage() ) {
				auth_redirect();
			}
			$menu = CMM_DB::menu( absint( $_GET['cmm_preview'] ) );
			if ( ! $menu ) {
				wp_die( esc_html__( 'Menu not found.', 'restaurant-menu-manager' ) );
			}
			nocache_headers();
			add_filter( 'pre_get_document_title', static function () use ( $menu ) {
				return __( 'Preview:', 'restaurant-menu-manager' ) . ' ' . $menu['name'];
			} );
			get_header();
			echo '<div class="cmm-preview-page" style="max-width:1200px;margin:30px auto;padding:0 16px;">';
			echo self::render( $menu, shortcode_atts( array( 'id' => $menu['id'], 'layout' => '', 'images' => '', 'search' => 'yes', 'filters' => 'yes', 'nav' => 'yes', 'title' => 'yes', 'order' => 'yes', 'print' => 'yes' ), array() ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			get_footer();
			exit;
		}
		if ( isset( $_GET['cmm_print'] ) ) {
			$menu = CMM_DB::menu( absint( $_GET['cmm_print'] ) );
			if ( ! $menu || ( 'published' !== $menu['status'] && ! cmm_can_manage() ) ) {
				wp_die( esc_html__( 'Menu not found.', 'restaurant-menu-manager' ) );
			}
			self::print_view( $menu );
			exit;
		}
		// phpcs:enable
	}

	/**
	 * Standalone printable page (browser "Save as PDF").
	 *
	 * @param array $menu Menu.
	 */
	protected static function print_view( $menu ) {
		$catalogue = CMM_Quote::catalogue( $menu );
		$sections  = self::sections( $menu, $catalogue );
		$allergen  = cmm_allergens();
		$diets     = cmm_diets();
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = cmm_setting( 'show_prices' ) && ! $fixed;
		$accent    = cmm_sanitize_color( cmm_setting( 'accent_color' ) );
		$name      = cmm_t( $menu['name'], "menu_{$menu['id']}_name" );
		nocache_headers();
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $name . ' – ' . get_bloginfo( 'name' ) ); ?></title>
<style>
	body{font-family:Georgia,'Times New Roman',serif;color:#222;max-width:800px;margin:30px auto;padding:0 20px;line-height:1.45}
	h1{font-size:30px;margin:0 0 4px;color:<?php echo esc_html( $accent ? $accent : '#b5651d' ); ?>}
	.site{font-size:14px;color:#666;margin:0 0 18px}
	h2{font-size:21px;border-bottom:2px solid <?php echo esc_html( $accent ? $accent : '#b5651d' ); ?>;padding-bottom:4px;margin:26px 0 10px;break-after:avoid}
	h3{font-size:17px;margin:16px 0 6px}
	.d{display:flex;justify-content:space-between;gap:16px;margin:0 0 10px;break-inside:avoid}
	.n{font-weight:bold}.p{white-space:nowrap;font-weight:bold}
	.x{font-size:13px;color:#555}
	.desc p{margin:0 0 4px}
	.bar{position:sticky;top:0;background:#fff;padding:10px 0;margin-bottom:10px;border-bottom:1px solid #ddd}
	.bar button{font-size:17px;padding:10px 18px;cursor:pointer;border-radius:6px;border:0;background:#2271b1;color:#fff}
	@media print{.bar{display:none}body{margin:0}}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()"><?php esc_html_e( 'Print / save as PDF', 'restaurant-menu-manager' ); ?></button></div>
<h1><?php echo esc_html( $name ); ?></h1>
<p class="site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php echo $fixed ? ' · ' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) : ''; ?></p>
<?php if ( $menu['description'] ) : ?>
	<div><?php echo wp_kses_post( wpautop( $menu['description'] ) ); ?></div>
<?php endif; ?>
<?php
$print_dish = static function ( $d ) use ( $allergen, $diets, $show_px ) {
	$extra = array();
	if ( $d['diets'] ) {
		$extra[] = implode( ', ', array_intersect_key( $diets, array_flip( $d['diets'] ) ) );
	}
	if ( $d['allergens'] ) {
		$extra[] = __( 'Allergens:', 'restaurant-menu-manager' ) . ' ' . implode( ', ', array_intersect_key( $allergen, array_flip( $d['allergens'] ) ) );
	}
	echo '<div class="d"><div><div class="n">' . esc_html( cmm_t( $d['name'], "dish_{$d['id']}_name" ) ) . '</div>';
	if ( $d['description'] ) {
		echo '<div class="desc">' . cmm_rich_html( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
	}
	if ( $extra ) {
		echo '<div class="x">' . esc_html( implode( ' · ', $extra ) ) . '</div>';
	}
	echo '</div>';
	if ( $show_px ) {
		echo '<div class="p">' . esc_html( $d['price_label'] ) . '</div>';
	}
	echo '</div>';
};
foreach ( $sections as $sec ) {
	echo '<h2>' . esc_html( cmm_t( $sec['category']['name'], "category_{$sec['category']['id']}_name" ) ) . '</h2>';
	array_map( $print_dish, $sec['dishes'] );
	foreach ( $sec['children'] as $child ) {
		echo '<h3>' . esc_html( cmm_t( $child['category']['name'], "category_{$child['category']['id']}_name" ) ) . '</h3>';
		array_map( $print_dish, $child['dishes'] );
	}
}
?>
</body>
</html>
		<?php
	}
}
