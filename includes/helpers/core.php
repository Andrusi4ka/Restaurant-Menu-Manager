<?php
/**
 * Shared helpers: the settings, the design, access, translations of the
 * content, rich text.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designs of the menu on the website (Settings → Appearance).
 *
 * A design is a stylesheet in assets/designs/{key}.css for the same HTML
 * (the wrapper gets the class "cmm-design-{key}"). Colours, fonts and the
 * layouts (list, cards, compact) apply to every design.
 *
 * @return array key => [ name, description, file (relative to assets/) ].
 */
function cmm_designs() {
	$designs = array(
		'classic' => array(
			'name'        => __( 'Classic', 'restaurant-menu-manager' ),
			'description' => __( 'Calm and warm: categories with a line under the heading, dishes in soft cards or a list, prices on the right, a search field and filters at the top.', 'restaurant-menu-manager' ),
			'file'        => 'designs/classic.css',
		),
	);
	/**
	 * Filters the designs of the menu on the website.
	 *
	 * A design from another plugin or the theme may give 'url' (full URL of
	 * its stylesheet) instead of 'file'.
	 *
	 * @param array $designs key => [ name, description, file|url ].
	 */
	return apply_filters( 'cmm_designs', $designs );
}

/**
 * Key of the chosen design (falls back to "classic").
 *
 * @return string
 */
function cmm_design() {
	$designs = cmm_designs();
	$key     = (string) cmm_setting( 'design' );
	return isset( $designs[ $key ] ) ? $key : 'classic';
}

/**
 * Current settings merged with defaults.
 */
function cmm_settings() {
	static $saved_was    = null;
	static $defaults_was = null;
	static $merged       = null;
	static $key_was      = null;
	$defaults = cmm_default_settings();
	// Unchanged since last time: get_option() would unserialize the whole option again (for every dish).
	// Not when a filter gives the settings (the preview).
	$key = cmm_settings_unfiltered() ? get_current_blog_id() . ':' . cmm_settings_changed() : null;
	if ( null !== $merged && null !== $key && $key === $key_was && $defaults === $defaults_was ) {
		return $merged;
	}
	$key_was  = $key;
	$saved    = get_option( 'cmm_settings', array() );
	$saved    = is_array( $saved ) ? $saved : array();
	// The same saved settings and defaults as last time: the same result.
	if ( null === $merged || $saved !== $saved_was || $defaults !== $defaults_was ) {
		$saved_was    = $saved;
		$defaults_was = $defaults;
		// The name on the picture saved before its overlay could be chosen: its gradient, as then.
		foreach ( array( 'menus_', 'cats_' ) as $p ) {
			if ( isset( $saved[ $p . 'tile' ] ) && 'bottom' === $saved[ $p . 'tile' ] && ! isset( $saved[ $p . 'shade' ] ) ) {
				$saved[ $p . 'shade' ] = 'gradient';
			}
		}
		$saved        = cmm_menus_preset_migrate( cmm_menus_preset_migrate( $saved ), 'cats_' );
		$saved        = cmm_button_migrate( $saved ); // The buttons' frame from before: its box of four.
		$saved        = cmm_dm_box_migrate( cmm_dish_box_migrate( cmm_search_box_migrate( cmm_catlook_box_migrate( cmm_cats_box_migrate( cmm_chips_box_migrate( $saved ) ) ) ) ) ); // The category tabs', pictures' and the Style of a category: no switch any more.
		$saved        = cmm_grid_migrate( cmm_catimg_migrate( cmm_dm_migrate( cmm_cat_view_migrate( $saved ) ) ) ); // The look of the categories chosen as before; the dish window “Text only”.
		$merged       = cmm_tile_migrate( cmm_tile_migrate( wp_parse_args( $saved, $defaults ) ), 'cats_' ); // The pictures' layouts from before.
		$merged       = cmm_filt_migrate( $merged ); // The filter buttons as the category buttons from before.
	}
	return $merged;
}

/**
 * How many times the saved settings changed in this request.
 *
 * @param bool $bump Count one more change.
 * @return int
 */
function cmm_settings_changed( $bump = false ) {
	static $n = 0;
	if ( $bump ) {
		++$n;
	}
	return $n;
}

/**
 * The settings come from the database as saved, no filter in between.
 *
 * @return bool
 */
function cmm_settings_unfiltered() {
	foreach ( array( 'pre_option_cmm_settings', 'pre_option', 'option_cmm_settings', 'default_option_cmm_settings' ) as $hook ) {
		if ( has_filter( $hook ) ) {
			return false;
		}
	}
	return true;
}

foreach ( array( 'add_option_cmm_settings', 'update_option_cmm_settings', 'delete_option_cmm_settings' ) as $cmm_hook ) {
	add_action(
		$cmm_hook,
		static function () {
			cmm_settings_changed( true );
		}
	);
}
unset( $cmm_hook );

/**
 * Single setting.
 *
 * @param string $key Key.
 */
function cmm_setting( $key ) {
	$s = cmm_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

/**
 * Current user can manage menus.
 */
function cmm_can_manage() {
	return current_user_can( 'cmm_manage_menu' ) || current_user_can( 'manage_options' );
}

/**
 * Current user can change the plugin settings (and import / export).
 */
function cmm_can_manage_settings() {
	return current_user_can( 'cmm_manage_settings' ) || current_user_can( 'manage_options' );
}

/**
 * Translate a dynamic string through WPML String Translation (if active).
 *
 * @param string $value Original value.
 * @param string $name  String name, e.g. "dish_12_name".
 */
function cmm_t( $value, $name ) {
	if ( '' === (string) $value ) {
		return $value;
	}
	return apply_filters( 'wpml_translate_single_string', $value, 'Restaurant Menu Manager', $name );
}

/**
 * Register a dynamic string with WPML String Translation (if active).
 *
 * @param string $name  String name.
 * @param string $value Value.
 */
function cmm_register_string( $name, $value ) {
	if ( '' !== (string) $value ) {
		do_action( 'wpml_register_single_string', 'Restaurant Menu Manager', $name, $value );
	}
}

/**
 * Asset version: plugin version + file modification time (busts browser cache after updates).
 *
 * @param string $file Path relative to the plugin's assets folder.
 */
function cmm_asset_ver( $file ) {
	$path = CMM_DIR . 'assets/' . $file;
	return CMM_VERSION . ( file_exists( $path ) ? '.' . filemtime( $path ) : '' );
}

/**
 * Sanitize rich text from the editor (same rules as post content).
 *
 * @param mixed $html HTML.
 */
function cmm_kses_rich( $html ) {
	return trim( wp_kses_post( (string) $html ) );
}

/**
 * Rich text for output: paragraphs + allowed HTML.
 *
 * @param string $html HTML.
 */
function cmm_rich_html( $html ) {
	return wp_kses_post( wpautop( (string) $html ) );
}

/**
 * TinyMCE settings for every description editor: full toolbar,
 * the colour palette (the theme's colours) and font sizes.
 *
 * @return array
 */
function cmm_editor_tinymce() {
	$map = array();
	foreach ( cmm_palette() as $c ) {
		$map[] = strtoupper( substr( $c['color'], 1 ) );
		$map[] = $c['name'];
	}
	return array(
		// Three rows that each fit a half-width window column (~520 px), so no button
		// wraps onto a line of its own: text style | paragraph, links, image | tools.
		'toolbar1'         => 'formatselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor',
		'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,blockquote,hr,link,unlink,cmmmedia',
		// "Insert image" in the toolbar (assets/tinymce-media.js) instead of the "Add Media" button above.
		'external_plugins' => array( 'cmmmedia' => CMM_URL . 'assets/tinymce-media.js?ver=' . cmm_asset_ver( 'tinymce-media.js' ) ),
		'cmm_media_title'  => __( 'Insert image', 'restaurant-menu-manager' ),
		'toolbar3'         => 'removeformat,charmap,undo,redo,fullscreen',
		'toolbar4'         => '',
		'block_formats'    => __( 'Paragraph', 'restaurant-menu-manager' ) . '=p;' . __( 'Heading 3', 'restaurant-menu-manager' ) . '=h3;' . __( 'Heading 4', 'restaurant-menu-manager' ) . '=h4;' . __( 'Heading 5', 'restaurant-menu-manager' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// For wp.editor.initialize() (admin.js): arrays as they are.
		'textcolor_map'    => $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}

/**
 * The headings font “as on the website” (Settings → Appearance → Fonts): a
 * small script reading the font the theme gives a heading in the menu and
 * handing it to the texts set to the headings font (cmm_type_css()). Nothing
 * ('') when the plugin has a headings font of its own.
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_theme_heading_js( $s = null ) {
	$s = $s ? $s : cmm_settings();
	if ( '' !== cmm_font_stack( isset( $s['heading_font'] ) ? $s['heading_font'] : '', $s ) ) {
		return '';
	}
	return "(function(){if(window.cmmThemeHeading){return;}window.cmmThemeHeading=1;var host=document.querySelector('.cmm')||document.body;if(!host){return;}var h=document.createElement('h3');h.setAttribute('aria-hidden','true');h.style.cssText='position:absolute;visibility:hidden;pointer-events:none;margin:0;left:-9999px';h.textContent='A';host.appendChild(h);var f=window.getComputedStyle(h).fontFamily;host.removeChild(h);if(f){var r=document.documentElement;r.style.setProperty('--cmm-theme-heading',f);r.classList.add('cmm-th');}})();";
}
