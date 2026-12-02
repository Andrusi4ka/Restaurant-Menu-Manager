<?php
/**
 * Plugin language: "as in the system" or a language chosen in Settings,
 * separately for the admin and for the website.
 *
 * The texts in the code are English; translations live in languages/
 * (restaurant-menu-manager-{locale}.mo). A translation file dropped into
 * wp-content/languages/plugins/ is used as well.
 *
 * Which language applies:
 *   admin  – wp-admin pages, admin-post.php and the plugin's admin REST routes;
 *   site   – the website, the public /cart route and admin-ajax.php
 *            (WPForms sends the order form through admin-ajax.php).
 * "As in the system" means the language in the user's WordPress profile for
 * the admin and the site language (get_locale(), so WPML's current language)
 * for the website.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_I18n {

	const DOMAIN = 'restaurant-menu-manager';

	/**
	 * Locale our text domain is loaded with (null: not yet).
	 *
	 * @var string|null
	 */
	protected static $loaded = null;

	/**
	 * Context of the current request: "admin" or "site".
	 *
	 * @var string
	 */
	protected static $context = 'site';

	/**
	 * Hooks. Runs on "init" (priority 0), before any of our texts are shown.
	 */
	public static function init() {
		// WordPress must not load another copy of our texts behind our back
		// (just-in-time loading in the site language).
		add_filter( 'override_load_textdomain', array( __CLASS__, 'block_other_loads' ), 10, 2 );
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'rest_context' ), 10, 3 );
		add_action( 'change_locale', array( __CLASS__, 'locale_changed' ) );

		self::$context = ( is_admin() && ! wp_doing_ajax() ) ? 'admin' : 'site';
		self::load( self::locale( self::$context ) );
	}

	/**
	 * Languages the plugin can be shown in: locale => native name.
	 * English is the language of the code; the others are the translation files.
	 *
	 * @return array
	 */
	public static function languages() {
		$names = array(
			'en_US' => 'English',
			'nb_NO' => 'Norsk bokmål',
			'uk'    => 'Українська',
		);
		$out   = array( 'en_US' => 'English' );
		$files = array_merge(
			(array) glob( CMM_DIR . 'languages/' . self::DOMAIN . '-*.mo' ),
			(array) glob( WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-*.mo' )
		);
		foreach ( $files as $file ) {
			$locale = substr( basename( $file, '.mo' ), strlen( self::DOMAIN ) + 1 );
			if ( preg_match( '/^[a-z]{2,3}(_[A-Za-z0-9_]+)?$/', $locale ) && ! isset( $out[ $locale ] ) ) {
				$out[ $locale ] = isset( $names[ $locale ] ) ? $names[ $locale ] : $locale;
			}
		}
		return $out;
	}

	/**
	 * Locale for a context: the chosen language, or the system's.
	 *
	 * @param string $context "admin" or "site".
	 * @return string
	 */
	public static function locale( $context ) {
		$settings = get_option( 'cmm_settings', array() );
		$key      = 'admin' === $context ? 'lang_admin' : 'lang_site';
		$chosen   = is_array( $settings ) && ! empty( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		if ( '' !== $chosen && isset( self::languages()[ $chosen ] ) ) {
			return $chosen;
		}
		return 'admin' === $context ? get_user_locale() : get_locale();
	}

	/**
	 * Load our texts in a locale (English: no file, the texts of the code).
	 *
	 * Not load_textdomain(): since WordPress 6.5 that also makes the locale
	 * the current one of WordPress's translation controller, so choosing
	 * Norwegian for the plugin would switch the texts of WordPress itself, and
	 * the next load of another plugin switches ours back. Our own MO object in
	 * $l10n is used by __() & co. whatever language the rest of the site is in.
	 *
	 * @param string $locale Locale.
	 */
	public static function load( $locale ) {
		global $l10n, $l10n_unloaded;
		if ( self::$loaded === $locale ) {
			return;
		}
		self::$loaded = $locale;
		$texts        = null;
		$file         = self::file( $locale );
		if ( $file ) {
			if ( ! class_exists( 'MO', false ) ) {
				require_once ABSPATH . WPINC . '/pomo/mo.php';
			}
			$mo = new MO();
			if ( $mo->import_from_file( $file ) ) {
				$texts = $mo;
			}
		}
		// NOOP for English: set, so WordPress does not load another file just in time.
		$l10n[ self::DOMAIN ] = $texts ? $texts : new NOOP_Translations(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- our own text domain only (see the comment above).
		unset( $l10n_unloaded[ self::DOMAIN ] );
	}

	/**
	 * Translation file for a locale: wp-content/languages/plugins/ first
	 * (a site's own corrections), then the plugin's languages/ folder.
	 *
	 * @param string $locale Locale.
	 * @return string Path, or '' (English or no translation).
	 */
	protected static function file( $locale ) {
		if ( '' === $locale || 'en_US' === $locale ) {
			return '';
		}
		foreach ( array( WP_LANG_DIR . '/plugins/', CMM_DIR . 'languages/' ) as $dir ) {
			$file = $dir . self::DOMAIN . '-' . $locale . '.mo';
			if ( file_exists( $file ) ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * Only we load our text domain (see load()).
	 *
	 * @param bool   $override Whether to skip loading.
	 * @param string $domain   Text domain.
	 * @return bool
	 */
	public static function block_other_loads( $override, $domain ) {
		return self::DOMAIN === $domain ? true : $override;
	}

	/**
	 * Texts are made for the website now (not for the admin screens).
	 */
	public static function is_site() {
		return 'site' === self::$context;
	}

	/**
	 * The plugin's admin REST routes (the dishes editor) speak the admin language.
	 *
	 * @param mixed           $result  Response so far.
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function rest_context( $result, $server, $request ) {
		$route = (string) $request->get_route();
		$ns    = '/' . CMM_REST::NS . '/';
		if ( 0 === strpos( $route, $ns ) ) {
			self::$context = ( $ns . 'cart' === $route ) ? 'site' : 'admin';
			self::load( self::locale( self::$context ) );
		}
		return $result;
	}

	/**
	 * WordPress switched language (switch_to_locale(), e.g. for an e-mail to a
	 * user): follow it, unless a language is chosen in the settings.
	 *
	 * @param string $locale New locale.
	 */
	public static function locale_changed( $locale ) {
		$settings = get_option( 'cmm_settings', array() );
		$key      = 'admin' === self::$context ? 'lang_admin' : 'lang_site';
		// WordPress has just unloaded the text domains for the switch: load
		// ours again, also when a fixed language is chosen.
		self::$loaded = null;
		self::load( empty( $settings[ $key ] ) ? $locale : self::locale( self::$context ) );
	}

	/**
	 * Run a callback once per language and collect the results, e.g. to
	 * recognise column headings in an import file made in another language.
	 *
	 * @param callable $callback Returns a value in the current language.
	 * @return array locale => value.
	 */
	public static function in_each_language( $callback ) {
		$current = self::$loaded;
		$out     = array();
		foreach ( array_keys( self::languages() ) as $locale ) {
			self::load( $locale );
			$out[ $locale ] = call_user_func( $callback );
		}
		self::load( null === $current ? self::locale( self::$context ) : $current );
		return $out;
	}
}
