<?php
/**
 * Front-end: the shortcodes, the styles, the preview and print views. Each
 * part is in its own file in frontend/ (a trait used here).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/frontend/trait-cmm-frontend-parts.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-menu-choice.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-tiles.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-tools.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-dish-looks.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-dish-window.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-render.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-sections.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-section-looks.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-info.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-dishes.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-print.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-hints.php';
require_once __DIR__ . '/frontend/trait-cmm-frontend-elements.php';

class CMM_Frontend {

	use CMM_Frontend_Parts;
	use CMM_Frontend_Menu_Choice;
	use CMM_Frontend_Tiles;
	use CMM_Frontend_Tools;
	use CMM_Frontend_Dish_Looks;
	use CMM_Frontend_Dish_Window;
	use CMM_Frontend_Render;
	use CMM_Frontend_Sections;
	use CMM_Frontend_Section_Looks;
	use CMM_Frontend_Info;
	use CMM_Frontend_Dishes;
	use CMM_Frontend_Print;
	use CMM_Frontend_Hints;
	use CMM_Frontend_Elements;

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
		add_shortcode( 'cmm_complex', array( __CLASS__, 'shortcode_complex' ) ); // The element Complex menu (CMM_WPBakery).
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
		// Shortcodes of this page that do not fit together: as pop-ups with the others.
		foreach ( self::page_hints() as $hint ) {
			echo '<p class="cmm-admin-notice">Restaurant Menu Manager: ' . esc_html( $hint ) . '</p>';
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
		// Where the page stops after a click that scrolls: --cmm-mgap-… (menus), --cmm-gap-… (categories).
		foreach ( array( 'mgap' => 'menunav_gap', 'gap' => 'cat_gap' ) as $v => $k ) {
			foreach ( cmm_scroll_gaps( $k, $s ) as $dev => $px ) {
				$vars[ '--cmm-' . $v . '-' . $dev ] = $px . 'px';
			}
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
				'menu_img'  => '',    // The menu's photo over its name: no = none (the elements: show="…" without image).
			),
			$atts,
			'catalog_commerce'
		);
		if ( ! in_array( $atts['search'], array( 'yes', 'no' ), true ) ) {
			$atts['search'] = empty( cmm_settings()['search_show'] ) ? 'no' : 'yes';
		}

		// No id: every menu that is shown on the website (owner: “Show on the website”).
		if ( ! absint( $atts['id'] ) ) {
			self::hint_block( $atts, self::visible_menus(), true );
			return self::render_all( $atts );
		}

		$menu = CMM_DB::menu( $atts['id'] );
		if ( ! $menu ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'Restaurant Menu Manager: menu not found. Check the id in the shortcode.', 'restaurant-menu-manager' ) . esc_html( self::menus_now() ) . '</p>' : '';
		}
		$preview = cmm_can_manage();

		if ( 'published' !== $menu['status'] && ! $preview ) {
			return '';
		}

		// A menu with shown menus inside it (“Breakfasts”): together with them – not when only some of
		// its dishes are asked for (category, dish, limit: a menu inside is not part of those; it
		// can have a block of its own, [cmm_dishes menu="…"], which its category button finds).
		$some     = '' !== self::att( $atts, 'category' ) || '' !== self::att( $atts, 'dish' ) || '' !== self::att( $atts, 'limit' );
		$children = $some ? array() : self::sub_menus( $menu );
		self::hint_block( $atts, array_merge( array( $menu ), $children ) );
		if ( $children ) {
			return self::render_group( array( $menu ), array( (int) $menu['id'] => $children ), $atts );
		}
		return self::render( $menu, $atts, $preview );
	}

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
}
