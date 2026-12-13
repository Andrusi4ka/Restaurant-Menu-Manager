<?php
/**
 * Front-end: the preview and the printable page of a menu.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Print {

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
