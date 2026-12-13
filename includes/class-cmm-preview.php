<?php
/**
 * The preview of the appearance (Settings → Appearance, on the right).
 *
 * A page of the website with the whole menu ([cmm_menu]) in the theme's
 * styles, shown in a frame next to the settings. It shows the settings of
 * the form as they are, saved or not (the same check as saving them,
 * CMM_Admin::sanitize_settings()), and always the same demo dishes:
 *
 * - the dishes, categories and menus are in temporary tables that exist only
 *   while the preview page is made (CMM_DB::$swap) – nothing is written into
 *   the tables of the website;
 * - their pictures are files of the plugin (assets/preview), shown as
 *   attachments with ids no real attachment has, only for this page.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Preview {

	const NONCE = 'cmm_preview';

	/** The demo pictures have the ids PICS + 1, PICS + 2 … (no real attachment has them). */
	const PICS = 1999990000;

	/**
	 * The preview page is being made.
	 *
	 * @var bool
	 */
	protected static $on = false;

	/**
	 * The cart of the preview (the tabs Cart and Cart icon): a few demo dishes, the server's answer for them and
	 * whether it opens at once (CMM_Cart::enqueue() gives it to cart.js); null: the cart as it is in the browser.
	 *
	 * @var array|null
	 */
	protected static $cart = null;

	/**
	 * The cart of the preview, for cart.js (null: none).
	 *
	 * @return array|null
	 */
	public static function cart() {
		return self::$on ? self::$cart : null;
	}

	public static function init() {
		if ( isset( $_GET['cmm_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in render().
			add_action( 'template_redirect', array( __CLASS__, 'render' ), 0 );
		}
	}

	/**
	 * Is the preview page being made?
	 *
	 * @return bool
	 */
	public static function active() {
		return self::$on;
	}

	/**
	 * Address of the preview page (for the frame in the settings).
	 *
	 * @return string
	 */
	public static function url() {
		return add_query_arg(
			array(
				'cmm_preview' => 1,
				'_wpnonce'    => wp_create_nonce( self::NONCE ),
			),
			home_url( '/' )
		);
	}

	/**
	 * May the user see it (the same people who may change the settings)?
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( 'cmm_manage_settings' ) || current_user_can( 'manage_options' );
	}

	/**
	 * The preview page: the demo menu with the settings sent (or the saved ones).
	 */
	public static function render() {
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		if ( ! self::can() || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_die( esc_html__( 'The preview has expired. Reload the page of the settings.', 'restaurant-menu-manager' ), '', array( 'response' => 403 ) );
		}
		self::$on = true;
		nocache_headers();
		show_admin_bar( false );

		// The settings of the form, not saved: only for this page.
		if ( isset( $_POST['s'] ) && is_array( $_POST['s'] ) ) {
			$sent = CMM_Admin::sanitize_settings( wp_unslash( $_POST['s'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_settings() checks every value.
			add_filter(
				'pre_option_cmm_settings',
				static function () use ( $sent ) {
					return $sent;
				}
			);
		}

		self::pictures_on();
		$demo = self::demo_on();

		// The menu first: the styles and scripts it needs are then printed in the head. With the tab
		// Categories open: one demo menu (Dinner, all the categories), so its category buttons are there.
		$view = isset( $_POST['cmm_pv_view'] ) ? sanitize_key( wp_unslash( $_POST['cmm_pv_view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		// The whole page: all the menus, one for the category tabs and the dish window. A part (p-…): the menu it
		// is in, the rest hidden by the class of the page (page()); the complex menu its own.
		$one  = array( 'cats', 'dish', 'p-menu', 'p-search', 'p-catnav', 'p-cats', 'p-filters', 'p-dishes', 'p-window', 'p-cart' );
		$code = '[cmm_menu]';
		if ( $demo && in_array( $view, $one, true ) ) {
			$code = '[cmm_menu id="1"]';
		} elseif ( $demo && 'p-fixed' === $view ) {
			$code = '[cmm_menu id="3"]';
		}
		// The tabs Cart and Cart icon: a few demo dishes in the cart (not the real one: cart.js keeps it apart, CMM_Cart::enqueue()).
		// Cart: it opens at once (the floating button behind it); on a page of its own (Presets: Page) that page.
		// Cart icon: the icon in a header of a website, with the number and the sum.
		// The other tabs: the cart empty (not the one of the tab Cart before).
		$cartv = in_array( $view, array( 'p-cart', 'cart', 'p-carticon', 'carticon' ), true );
		$empty = array(
			'guests' => 1,
			'items'  => array(),
		);
		self::$cart = array(
			'cart' => $empty,
			'view' => CMM_Cart::view( CMM_Cart::quote( $empty ) ),
			'open' => 0,
		);
		if ( $demo && $cartv ) {
			$cart       = array(
				'guests' => 2,
				'items'  => array(
					array( 'menu' => 1, 'dish' => 1, 'qty' => 2 ),
					array( 'menu' => 1, 'dish' => 5, 'qty' => 2 ),
					array( 'menu' => 1, 'dish' => 9, 'qty' => 2 ),
				),
			);
			$page       = 'page' === cmm_settings()['cart_click'];
			self::$cart = array(
				'cart' => $cart,
				'view' => CMM_Cart::view( CMM_Cart::quote( $cart ) ),
				'open' => in_array( $view, array( 'p-cart', 'cart' ), true ) && ! $page ? 1 : 0,
			);
			if ( 'p-cart' === $view && $page ) {
				$code = '[cmm_cart]';
			} elseif ( 'p-carticon' === $view ) {
				$code = '';
			}
		}
		$html = '' !== $code ? do_shortcode( $code ) : '';
		if ( $demo && in_array( $view, array( 'p-carticon', 'carticon' ), true ) ) {
			$html = '<header class="cmm-pv-header"><span class="cmm-pv-header__site">' . esc_html( get_bloginfo( 'name' ) ) . '</span><nav class="cmm-pv-header__nav" aria-hidden="true"><span></span><span></span><span></span></nav>' . do_shortcode( '[cmm_cart_icon]' ) . '</header>' . $html;
		}
		self::page( $html, $demo, 0 === strpos( $view, 'p-' ) ? substr( $view, 2 ) : '' );
		self::demo_off();
		exit;
	}

	/**
	 * The page around the menu: the theme's styles and scripts, no header or footer.
	 *
	 * @param string $html The menu.
	 * @param bool   $demo The demo dishes are shown (false: the tables could not be made).
	 * @param string $part Only this part shown ('' the whole page).
	 */
	protected static function page( $html, $demo, $part = '' ) {
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
		<?php wp_head(); ?>
<style>
html { margin-top: 0 !important; scrollbar-width: none; } /* The width of the screen as on a phone: no room taken by a scrollbar. */
html::-webkit-scrollbar { display: none; }
body.cmm-preview-page { margin: 0; padding: 0; }
.cmm-preview-page .cmm-preview-bar, .cmm-preview-page .cmm-admin-notice, .cmm-preview-page .cmm-note--admin { display: none !important; }
.cmm-preview__wrap { max-width: 1240px; margin: 0 auto; padding: 32px 20px 60px; box-sizing: border-box; }
/* What other plugins and the theme put at the end of every page (a footer, a cookie bar …): not in the preview. */
body.cmm-preview-page > :not(.cmm-preview__wrap):not([class*="cmm"]):not(script):not(style):not(link) { display: none !important; }
/* Only the part of the open tab: the rest of the menu hidden (it stays in the page, so filters and buttons work). */
.cmm-pv-part .cmm-tools { position: static !important; }
.cmm-pv-part .cmm-compactbar { display: none !important; }
.cmm-pv-part--menus .cmm-multi__menu, .cmm-pv-part--menus .cmm-search, .cmm-pv-part--menus .cmm-searchtop, .cmm-pv-part--menus .cmm-filters { display: none !important; }
.cmm-pv-part--search .cmm-header, .cmm-pv-part--search .cmm-body, .cmm-pv-part--search .cmm-tools > :not(.cmm-search):not(.cmm-searchrow), .cmm-pv-part--search .cmm-searchrow > .cmm-filters { display: none !important; }
.cmm-pv-part--filters .cmm-header, .cmm-pv-part--filters .cmm-body, .cmm-pv-part--filters .cmm-tools > :not(.cmm-filters):not(.cmm-searchrow), .cmm-pv-part--filters .cmm-searchrow > .cmm-search, .cmm-pv-part--filters .cmm-searchtop { display: none !important; }
.cmm-pv-part--catnav .cmm-header, .cmm-pv-part--catnav .cmm-search, .cmm-pv-part--catnav .cmm-searchtop, .cmm-pv-part--catnav .cmm-filters, .cmm-pv-part--catnav .cmm-cat ~ .cmm-cat ~ .cmm-cat { display: none !important; }
.cmm-pv-part--cats .cmm-header, .cmm-pv-part--cats .cmm-tools, .cmm-pv-part--cats .cmm-cat ~ .cmm-cat,
.cmm-pv-part--dishes .cmm-header, .cmm-pv-part--dishes .cmm-tools, .cmm-pv-part--dishes .cmm-cat ~ .cmm-cat,
.cmm-pv-part--fixed .cmm-tools,
.cmm-pv-part--menu .cmm-tools, .cmm-pv-part--menu .cmm-body { display: none !important; }
.cmm-pv-header { display: flex; align-items: center; gap: 28px; margin: 0 0 32px; padding: 16px 24px; border-radius: 10px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.12); font: 600 18px/1.3 sans-serif; color: #1d2327; }
.cmm-pv-header__nav { display: flex; gap: 18px; margin-left: auto; }
.cmm-pv-header__nav span { width: 64px; height: 10px; border-radius: 5px; background: #dcdcde; }
.cmm-preview__msg { margin: 0 0 20px; padding: 10px 14px; border-left: 4px solid #dba617; background: #fcf9e8; font: 14px/1.5 sans-serif; color: #1d2327; }
</style>
</head>
<body <?php body_class( 'cmm-preview-page' . ( '' !== $part ? ' cmm-pv-part cmm-pv-part--' . sanitize_html_class( $part ) : '' ) ); ?>>
<div class="cmm-preview__wrap">
		<?php if ( ! $demo ) : ?>
	<p class="cmm-preview__msg"><?php esc_html_e( 'The demo dishes could not be made on this server, so the dishes of your website are shown.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own shortcode output. ?>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Demo pictures
	 * ------------------------------------------------------------------- */

	/**
	 * The pictures in assets/preview, in the order of their ids.
	 *
	 * @return string[]
	 */
	public static function picture_names() {
		return array( 'soup', 'bread', 'salad', 'salmon', 'steak', 'pasta', 'cake', 'icecream', 'coffee', 'lemonade', 'tapas' );
	}

	/**
	 * Attachment id of a demo picture.
	 *
	 * @param string $name Name (picture_names()).
	 * @return int
	 */
	public static function picture( $name ) {
		$i = array_search( $name, self::picture_names(), true );
		return false === $i ? 0 : self::PICS + $i + 1;
	}

	/**
	 * Name of a demo picture by its id ('' = not one).
	 *
	 * @param int $id Attachment id.
	 * @return string
	 */
	protected static function picture_name( $id ) {
		$names = self::picture_names();
		$i     = (int) $id - self::PICS - 1;
		return $i >= 0 && isset( $names[ $i ] ) ? $names[ $i ] : '';
	}

	/**
	 * The demo pictures as attachments, only for this page: their posts and
	 * meta in the object cache (a short time, ids nothing else uses), their
	 * address in the plugin.
	 */
	protected static function pictures_on() {
		foreach ( self::picture_names() as $name ) {
			$id   = self::picture( $name );
			$file = 'rmm-preview/' . $name . '.webp';
			wp_cache_set(
				$id,
				(object) array(
					'ID'             => $id,
					'post_author'    => 0,
					'post_title'     => $name,
					'post_name'      => 'rmm-preview-' . $name,
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image/webp',
					'post_parent'    => 0,
					'post_content'   => '',
					'post_excerpt'   => '',
					'filter'         => 'raw',
				),
				'posts',
				300
			);
			wp_cache_set(
				$id,
				array(
					'_wp_attached_file'       => array( $file ),
					'_wp_attachment_metadata' => array(
						serialize( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- the meta cache holds the values as stored.
							array(
								'width'  => 800,
								'height' => 600,
								'file'   => $file,
								'sizes'  => array(),
							)
						),
					),
				),
				'post_meta',
				300
			);
		}
		add_filter( 'wp_get_attachment_url', array( __CLASS__, 'picture_url' ), 10, 2 );
	}

	/**
	 * Address of a demo picture.
	 *
	 * @param string $url Address.
	 * @param int    $id  Attachment id.
	 * @return string
	 */
	public static function picture_url( $url, $id ) {
		$name = self::picture_name( $id );
		return $name ? CMM_URL . 'assets/preview/' . $name . '.webp' : $url;
	}

	/* ---------------------------------------------------------------------
	 * Demo dishes
	 * ------------------------------------------------------------------- */

	/**
	 * The demo dishes, categories and menus in temporary tables, used instead
	 * of the real ones (CMM_DB::$swap) until demo_off().
	 *
	 * @return bool Made (false: the server does not allow temporary tables).
	 */
	protected static function demo_on() {
		global $wpdb;
		$map  = array();
		$quiet = $wpdb->suppress_errors( true );
		foreach ( array( 'categories', 'dishes', 'menus', 'menu_items' ) as $t ) {
			$tmp = $wpdb->prefix . 'cmmpv_' . $t;
			$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS `' . $tmp . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( false === $wpdb->query( 'CREATE TEMPORARY TABLE `' . $tmp . '` LIKE `' . CMM_DB::t( $t ) . '`' ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
				CMM_DB::$swap = $map;
				self::demo_off();
				$wpdb->suppress_errors( $quiet );
				return false;
			}
			$map[ $t ] = $tmp;
		}
		$wpdb->suppress_errors( $quiet );
		CMM_DB::$swap = $map;

		$data = self::demo_data();
		$now  = current_time( 'mysql' );
		foreach ( $data['categories'] as $i => $c ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['categories'],
				array(
					'id'          => $c[0],
					'parent_id'   => $c[1],
					'name'        => $c[2],
					'slug'        => sanitize_title( $c[2] ),
					'description' => $c[3],
					'image_id'    => self::picture( $c[4] ),
					'sort_order'  => $i,
					'created_at'  => $now,
				)
			);
		}
		foreach ( $data['dishes'] as $i => $d ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['dishes'],
				array(
					'id'          => $d[0],
					'category_id' => $d[1],
					'name'        => $d[2],
					'slug'        => sanitize_title( $d[2] ),
					'description' => $d[3],
					'ingredients' => $d[4],
					'price'       => $d[5],
					'price_unit'  => $d[6],
					'diets'       => $d[7],
					'allergens'   => $d[8],
					'image_id'    => self::picture( $d[9] ),
					'sort_order'  => $i,
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
		}
		foreach ( $data['menus'] as $i => $m ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['menus'],
				array(
					'id'          => $m['id'],
					'name'        => $m['name'],
					'slug'        => sanitize_title( $m['name'] ),
					'description' => $m['description'],
					'status'      => 'published',
					'menu_type'   => $m['type'],
					'fixed_price' => $m['price'],
					'min_persons' => $m['min'],
					'ordering'    => 1,
					'settings'    => wp_json_encode(
						array(
							'image_id' => self::picture( $m['image'] ),
							'choice'   => $m['choice'],
						)
					),
					'sort_order'  => $i,
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
			foreach ( $m['items'] as $dish => $own ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$map['menu_items'],
					array(
						'menu_id'        => $m['id'],
						'dish_id'        => $dish,
						'price_override' => $own,
					)
				);
			}
		}
		return true;
	}

	/**
	 * Back to the real tables; the temporary ones are dropped.
	 */
	protected static function demo_off() {
		global $wpdb;
		foreach ( CMM_DB::$swap as $tmp ) {
			$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS `' . $tmp . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		}
		CMM_DB::$swap = array();
	}

	/**
	 * The demo menus, in the language of the website: a menu with categories
	 * (one with sub-categories), a shorter one with an own price, and a complex
	 * menu the customer puts together.
	 *
	 * @return array categories: [ id, parent, name, description, picture ];
	 *               dishes: [ id, category, name, description, ingredients, price, unit, diets, allergens, picture ];
	 *               menus: [ id, name, description, type, price, min, choice, image, items ].
	 */
	public static function demo_data() {
		$categories = array(
			array( 1, 0, __( 'Starters', 'restaurant-menu-manager' ), __( 'Small dishes to start the meal.', 'restaurant-menu-manager' ), 'soup' ),
			array( 2, 0, __( 'Main courses', 'restaurant-menu-manager' ), __( 'Made from scratch every day.', 'restaurant-menu-manager' ), 'steak' ),
			array( 3, 2, __( 'Fish', 'restaurant-menu-manager' ), '', 'salmon' ),
			array( 4, 2, __( 'Meat', 'restaurant-menu-manager' ), '', 'steak' ),
			array( 5, 0, __( 'Desserts', 'restaurant-menu-manager' ), __( 'Something sweet to finish.', 'restaurant-menu-manager' ), 'cake' ),
			array( 6, 0, __( 'Drinks', 'restaurant-menu-manager' ), '', 'coffee' ),
		);
		// Most per portion (they follow the number of persons), some per piece: with − 1 + by “Add” when it is on.
		$dishes     = array(
			array( 1, 1, __( 'Tomato soup', 'restaurant-menu-manager' ), __( 'Creamy soup of roasted tomatoes with fresh basil.', 'restaurant-menu-manager' ), __( 'Tomatoes, cream, onion, garlic, basil', 'restaurant-menu-manager' ), 129, 'portion', 'vegetarian,glutenfree', 'melk,selleri', 'soup' ),
			array( 2, 1, __( 'Bruschetta', 'restaurant-menu-manager' ), __( 'Toasted bread with tomatoes, garlic and olive oil.', 'restaurant-menu-manager' ), __( 'Bread, tomatoes, garlic, olive oil, basil', 'restaurant-menu-manager' ), 99, 'piece', 'vegan', 'gluten', 'bread' ),
			array( 3, 1, __( 'Caesar salad', 'restaurant-menu-manager' ), __( 'Crisp lettuce, croutons and parmesan with our own dressing.', 'restaurant-menu-manager' ), __( 'Romaine lettuce, croutons, parmesan, anchovies, egg', 'restaurant-menu-manager' ), 149, 'portion', '', 'gluten,egg,fisk,melk', 'salad' ),
			array( 11, 1, __( 'Tapas board', 'restaurant-menu-manager' ), __( 'Olives, cheese, ham and bread to share.', 'restaurant-menu-manager' ), __( 'Olives, cheese, cured ham, bread, tomatoes', 'restaurant-menu-manager' ), 189, 'piece', '', 'gluten,melk', 'tapas' ),
			array( 4, 3, __( 'Baked salmon', 'restaurant-menu-manager' ), __( 'Oven-baked salmon with green asparagus and lemon.', 'restaurant-menu-manager' ), __( 'Salmon, asparagus, potatoes, lemon, butter', 'restaurant-menu-manager' ), 289, 'portion', 'glutenfree', 'fisk,melk', 'salmon' ),
			array( 5, 4, __( 'Beef steak', 'restaurant-menu-manager' ), __( 'Grilled steak with fries and herb butter.', 'restaurant-menu-manager' ), __( 'Beef, potatoes, butter, rosemary', 'restaurant-menu-manager' ), 349, 'portion', 'glutenfree', 'melk', 'steak' ),
			array( 6, 4, __( 'Pasta carbonara', 'restaurant-menu-manager' ), __( 'Spaghetti with bacon, egg yolk and parmesan.', 'restaurant-menu-manager' ), __( 'Spaghetti, bacon, egg, parmesan, black pepper', 'restaurant-menu-manager' ), 219, 'portion', '', 'gluten,egg,melk', 'pasta' ),
			array( 7, 5, __( 'Chocolate cake', 'restaurant-menu-manager' ), __( 'Rich chocolate cake with fresh raspberries.', 'restaurant-menu-manager' ), __( 'Chocolate, butter, eggs, flour, raspberries', 'restaurant-menu-manager' ), 119, 'piece', 'vegetarian', 'gluten,egg,melk,notter', 'cake' ),
			array( 8, 5, __( 'Ice cream', 'restaurant-menu-manager' ), __( 'Three scoops: vanilla, strawberry and chocolate.', 'restaurant-menu-manager' ), __( 'Milk, cream, sugar, strawberries, cocoa', 'restaurant-menu-manager' ), 89, 'portion', 'vegetarian,glutenfree', 'melk', 'icecream' ),
			array( 9, 6, __( 'Cappuccino', 'restaurant-menu-manager' ), __( 'Espresso with steamed milk.', 'restaurant-menu-manager' ), __( 'Espresso, milk', 'restaurant-menu-manager' ), 45, 'piece', 'vegetarian,glutenfree', 'melk', 'coffee' ),
			array( 10, 6, __( 'Homemade lemonade', 'restaurant-menu-manager' ), __( 'Fresh lemons, mint and a little sugar.', 'restaurant-menu-manager' ), __( 'Lemons, mint, sugar, water', 'restaurant-menu-manager' ), 59, 'piece', 'vegan,glutenfree,lactosefree', '', 'lemonade' ),
		);
		$all        = array_fill_keys( wp_list_pluck( $dishes, 0 ), null );
		$menus      = array(
			array(
				'id'          => 1,
				'name'        => __( 'Dinner', 'restaurant-menu-manager' ),
				'description' => __( 'Our evening menu with seasonal dishes.', 'restaurant-menu-manager' ),
				'type'        => 'alacarte',
				'price'       => null,
				'min'         => 0,
				'choice'      => array(),
				'image'       => 'steak',
				'items'       => $all,
			),
			array(
				'id'          => 2,
				'name'        => __( 'Lunch', 'restaurant-menu-manager' ),
				'description' => __( 'Served every day from 11 to 15.', 'restaurant-menu-manager' ),
				'type'        => 'alacarte',
				'price'       => null,
				'min'         => 0,
				'choice'      => array(),
				'image'       => 'salad',
				'items'       => array(
					1  => null,
					3  => null,
					6  => 189,
					9  => null,
					10 => null,
				),
			),
			array(
				'id'          => 3,
				'name'        => __( 'Tapas for the table', 'restaurant-menu-manager' ),
				'description' => __( 'Choose your favourites – for 4 persons or more.', 'restaurant-menu-manager' ),
				'type'        => 'fixed',
				'price'       => 395,
				'min'         => 4,
				'choice'      => array(
					array(
						'count' => 3,
						'price' => 345,
					),
					array(
						'count' => 5,
						'price' => 445,
					),
				),
				'image'       => 'tapas',
				'items'       => array(
					11 => null,
					2  => null,
					3  => null,
					4  => null,
					8  => null,
				),
			),
		);
		return compact( 'categories', 'dishes', 'menus' );
	}
}
