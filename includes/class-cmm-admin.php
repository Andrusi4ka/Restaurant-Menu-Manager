<?php
/**
 * Admin screens.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'save_menu', 'menu_action', 'bulk_prices', 'cancel_schedule', 'save_group', 'delete_group', 'save_settings' ) as $a ) {
			add_action( 'admin_post_cmm_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( CMM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cmm' ) ) . '">' . esc_html__( 'Åpne menyadministrasjon', 'catering-menu-manager' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$cap = 'cmm_manage_menu';

		add_menu_page( __( 'Cateringmeny', 'catering-menu-manager' ), __( 'Cateringmeny', 'catering-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ), 'dashicons-food', 26 );
		add_submenu_page( 'cmm', __( 'Retter og kategorier', 'catering-menu-manager' ), __( 'Retter og kategorier', 'catering-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ) );
		add_submenu_page( 'cmm', __( 'Menyer', 'catering-menu-manager' ), __( 'Menyer', 'catering-menu-manager' ), $cap, 'cmm-menus', array( __CLASS__, 'page_menus' ) );
		add_submenu_page( 'cmm', __( 'Priser', 'catering-menu-manager' ), __( 'Priser', 'catering-menu-manager' ), $cap, 'cmm-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'cmm', __( 'Import og eksport', 'catering-menu-manager' ), __( 'Import / eksport', 'catering-menu-manager' ), $cap, 'cmm-import', array( __CLASS__, 'page_import' ) );
		add_submenu_page( 'cmm', __( 'Innstillinger', 'catering-menu-manager' ), __( 'Innstillinger', 'catering-menu-manager' ), current_user_can( 'cmm_manage_settings' ) ? 'cmm_manage_settings' : 'manage_options', 'cmm-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Assets.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( 0 !== strpos( $page, 'cmm' ) ) {
			return;
		}
		wp_enqueue_style( 'cmm-admin', CMM_URL . 'assets/admin.css', array(), cmm_asset_ver( 'admin.css' ) );
		wp_enqueue_script( 'cmm-admin-common', CMM_URL . 'assets/admin-common.js', array(), cmm_asset_ver( 'admin-common.js' ), true );

		if ( 'cmm-settings' === $page ) {
			// Pickr 1.9.1 (MIT) – the same colour picker as WP Swiper.
			wp_enqueue_style( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/classic.min.css', array(), '1.9.1' );
			wp_enqueue_script( 'cmm-pickr', CMM_URL . 'assets/vendor/pickr/pickr.min.js', array(), '1.9.1', true );
			wp_enqueue_script( 'cmm-admin-colors', CMM_URL . 'assets/admin-colors.js', array( 'jquery', 'cmm-pickr' ), cmm_asset_ver( 'admin-colors.js' ), true );
			wp_localize_script(
				'cmm-admin-colors',
				'CMM_COLORS',
				array(
					'palette' => cmm_palette(),
					'i18n'    => array(
						'ui:dialog'       => __( 'Fargevelger', 'catering-menu-manager' ),
						'btn:toggle'      => __( 'Velg farge', 'catering-menu-manager' ),
						'btn:swatch'      => __( 'Farge', 'catering-menu-manager' ),
						'btn:cancel'      => __( 'Avbryt', 'catering-menu-manager' ),
						'aria:btn:cancel' => __( 'Tilbake til fargen den hadde da den ble åpnet', 'catering-menu-manager' ),
						'aria:input'      => __( 'Fargekode', 'catering-menu-manager' ),
						'aria:palette'    => __( 'Farge og lysstyrke', 'catering-menu-manager' ),
						'aria:hue'        => __( 'Fargetone', 'catering-menu-manager' ),
						'default'         => __( 'Standard', 'catering-menu-manager' ),
						'defaultLabel'    => __( 'Tilbake til standardfargen', 'catering-menu-manager' ),
						'eyedropper'      => __( 'Hent en farge fra skjermen', 'catering-menu-manager' ),
					),
				)
			);
		}

		if ( 'cmm' === $page ) {
			wp_enqueue_media();
			wp_enqueue_editor();
			wp_enqueue_script( 'cmm-admin', CMM_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-droppable', 'wp-api-fetch' ), cmm_asset_ver( 'admin.js' ), true );
			$s = cmm_settings();
			wp_localize_script(
				'cmm-admin',
				'CMM_ADMIN',
				array(
					'allergens'  => cmm_allergens(),
					'diets'      => cmm_diets(),
					'badges'     => cmm_badges(),
					'units'      => array_map(
						static function ( $u ) {
							return $u['label'];
						},
						cmm_units()
					),
					'currency'   => $s['currency'],
					'previewUrl' => add_query_arg( 'cmm_preview', '__ID__', home_url( '/' ) ),
					'menusUrl'   => admin_url( 'admin.php?page=cmm-menus' ),
					'editor'     => cmm_editor_tinymce(),
					'i18n'       => self::js_strings(),
				)
			);
		}
	}

	/**
	 * Strings for the dishes app.
	 */
	protected static function js_strings() {
		return array(
			'allDishes'      => __( 'Alle retter', 'catering-menu-manager' ),
			'noCategory'     => __( 'Uten kategori', 'catering-menu-manager' ),
			'newCategory'    => __( 'Ny kategori', 'catering-menu-manager' ),
			'newSubcategory' => __( '+ Underkategori', 'catering-menu-manager' ),
			'editCategory'   => __( 'Rediger', 'catering-menu-manager' ),
			'newDish'        => __( 'Ny rett', 'catering-menu-manager' ),
			'saving'         => __( 'Lagrer…', 'catering-menu-manager' ),
			'saved'          => __( 'Alle endringer er lagret', 'catering-menu-manager' ),
			'saveError'      => __( 'Kunne ikke lagre. Sjekk internettforbindelsen og prøv igjen.', 'catering-menu-manager' ),
			'loading'        => __( 'Laster…', 'catering-menu-manager' ),
			'colDrag'        => __( 'Flytt', 'catering-menu-manager' ),
			'colImage'       => __( 'Bilde', 'catering-menu-manager' ),
			'colName'        => __( 'Navn på retten', 'catering-menu-manager' ),
			'colDesc'        => __( 'Beskrivelse', 'catering-menu-manager' ),
			'colPrice'       => __( 'Pris (kr)', 'catering-menu-manager' ),
			'colUnit'        => __( 'Prisen gjelder', 'catering-menu-manager' ),
			'colAllergens'   => __( 'Allergener', 'catering-menu-manager' ),
			'colTags'        => __( 'Merking', 'catering-menu-manager' ),
			'colVisible'     => __( 'Vises', 'catering-menu-manager' ),
			'colActions'     => __( 'Handlinger', 'catering-menu-manager' ),
			'visible'        => __( 'Vises', 'catering-menu-manager' ),
			'hidden'         => __( 'Skjult', 'catering-menu-manager' ),
			'more'           => __( 'Mer…', 'catering-menu-manager' ),
			'copy'           => __( 'Kopier', 'catering-menu-manager' ),
			'delete'         => __( 'Slett', 'catering-menu-manager' ),
			'none'           => __( 'Ingen', 'catering-menu-manager' ),
			'choose'         => __( 'Velg…', 'catering-menu-manager' ),
			'done'           => __( 'Ferdig', 'catering-menu-manager' ),
			'close'          => __( 'Lukk', 'catering-menu-manager' ),
			'save'           => __( 'Lagre', 'catering-menu-manager' ),
			'cancel'         => __( 'Avbryt', 'catering-menu-manager' ),
			'confirmDelete'  => __( 'Vil du slette «%s»? Dette kan ikke angres. Tips: Du kan heller skjule retten.', 'catering-menu-manager' ),
			'confirmDelCat'  => __( 'Vil du slette kategorien «%s»? Rettene i kategorien blir ikke slettet, de flyttes opp ett nivå.', 'catering-menu-manager' ),
			'emptyList'      => __( 'Ingen retter her ennå. Trykk «+ Ny rett» for å legge til.', 'catering-menu-manager' ),
			'noResults'      => __( 'Fant ingen retter som passer til søket.', 'catering-menu-manager' ),
			'searchResults'  => __( 'Søkeresultat for «%s»', 'catering-menu-manager' ),
			'dragHint'       => __( 'Dra i ⠿ for å endre rekkefølgen. Dra en rett over til en kategori til venstre for å flytte den.', 'catering-menu-manager' ),
			'pasteHint'      => __( 'Tips: Du kan lime inn flere rader fra Excel (navn, beskrivelse, pris).', 'catering-menu-manager' ),
			'pasted'         => __( '%d rader er limt inn.', 'catering-menu-manager' ),
			'priceGroup'     => __( 'Prisgruppe', 'catering-menu-manager' ),
			'usesGroup'      => __( 'Bruker prisgruppe: %s', 'catering-menu-manager' ),
			'editDish'       => __( 'Rediger rett', 'catering-menu-manager' ),
			'editCat'        => __( 'Rediger kategori', 'catering-menu-manager' ),
			'name'           => __( 'Navn', 'catering-menu-manager' ),
			'category'       => __( 'Kategori', 'catering-menu-manager' ),
			'parent'         => __( 'Ligger under', 'catering-menu-manager' ),
			'topLevel'       => __( '— Hovedkategori —', 'catering-menu-manager' ),
			'description'    => __( 'Beskrivelse', 'catering-menu-manager' ),
			'ingredients'    => __( 'Ingredienser', 'catering-menu-manager' ),
			'price'          => __( 'Pris', 'catering-menu-manager' ),
			'priceChild'     => __( 'Barnepris (valgfritt)', 'catering-menu-manager' ),
			'unit'           => __( 'Prisen gjelder', 'catering-menu-manager' ),
			'priceFrom'      => __( 'Vis som «fra-pris»', 'catering-menu-manager' ),
			'minQty'         => __( 'Minste antall (f.eks. minimum 10 personer)', 'catering-menu-manager' ),
			'image'          => __( 'Bilde', 'catering-menu-manager' ),
			'chooseImage'    => __( 'Velg bilde', 'catering-menu-manager' ),
			'removeImage'    => __( 'Fjern bilde', 'catering-menu-manager' ),
			'season'         => __( 'Sesong (valgfritt) – retten vises bare i perioden', 'catering-menu-manager' ),
			'from'           => __( 'Fra', 'catering-menu-manager' ),
			'to'             => __( 'Til', 'catering-menu-manager' ),
			'hideDish'       => __( 'Skjul retten midlertidig (vises ikke på nettsiden)', 'catering-menu-manager' ),
			'hideCat'        => __( 'Skjul kategorien midlertidig', 'catering-menu-manager' ),
			'addons'         => __( 'Tilbehør og ekstra valg', 'catering-menu-manager' ),
			'addonsHelp'     => __( 'Kunden kan krysse av for disse når retten er valgt.', 'catering-menu-manager' ),
			'addonName'      => __( 'Navn (f.eks. Ekstra saus)', 'catering-menu-manager' ),
			'addonPrice'     => __( 'Pris', 'catering-menu-manager' ),
			'perUnit'        => __( 'per person/stk', 'catering-menu-manager' ),
			'perOrder'       => __( 'per bestilling', 'catering-menu-manager' ),
			'addAddon'       => __( '+ Legg til tilbehør', 'catering-menu-manager' ),
			'recommend'      => __( 'Anbefal sammen med denne (mersalg)', 'catering-menu-manager' ),
			'recommendHelp'  => __( 'Når kunden velger denne, foreslår vi disse rettene.', 'catering-menu-manager' ),
			'recommendCat'   => __( 'Anbefal når kunden velger noe fra denne kategorien', 'catering-menu-manager' ),
			'filter'         => __( 'Søk…', 'catering-menu-manager' ),
			'inMenus'        => __( 'Vises i disse menyene', 'catering-menu-manager' ),
			'noMenus'        => __( 'Du har ingen menyer ennå. Opprett en under «Menyer».', 'catering-menu-manager' ),
			'history'        => __( 'Prishistorikk', 'catering-menu-manager' ),
			'noHistory'      => __( 'Ingen prisendringer registrert.', 'catering-menu-manager' ),
			'schedule'       => __( 'Planlegg ny pris', 'catering-menu-manager' ),
			'scheduleHelp'   => __( 'Prisen endres automatisk på valgt dato og klokkeslett.', 'catering-menu-manager' ),
			'newPrice'       => __( 'Ny pris', 'catering-menu-manager' ),
			'date'           => __( 'Dato', 'catering-menu-manager' ),
			'time'           => __( 'Klokkeslett', 'catering-menu-manager' ),
			'planned'        => __( 'Planlagte endringer', 'catering-menu-manager' ),
			'who'            => __( 'Endret av', 'catering-menu-manager' ),
			'old'            => __( 'Før', 'catering-menu-manager' ),
			'new'            => __( 'Etter', 'catering-menu-manager' ),
			'source'         => __( 'Hvordan', 'catering-menu-manager' ),
			'savedDish'      => __( 'Retten er lagret.', 'catering-menu-manager' ),
			'scheduled'      => __( 'Prisendringen er planlagt.', 'catering-menu-manager' ),
			'preview'        => __( 'Forhåndsvis meny', 'catering-menu-manager' ),
			'groupNone'      => __( '— Egen pris —', 'catering-menu-manager' ),
			'groupHelp'      => __( 'Med prisgruppe får flere retter samme pris. Prisgrupper endres under «Priser».', 'catering-menu-manager' ),
			'moved'          => __( 'Retten er flyttet til «%s».', 'catering-menu-manager' ),
			'dishes'         => __( 'retter', 'catering-menu-manager' ),
			'hiddenTag'      => __( 'skjult', 'catering-menu-manager' ),
			'writeDesc'      => __( 'Klikk for å skrive en beskrivelse…', 'catering-menu-manager' ),
			'editDesc'       => __( 'Beskrivelse', 'catering-menu-manager' ),
			'savedDesc'      => __( 'Beskrivelsen er lagret.', 'catering-menu-manager' ),
		);
	}

	/**
	 * Redirect back with a message code.
	 *
	 * @param string $url URL.
	 * @param string $msg Message key.
	 */
	protected static function back( $url, $msg ) {
		wp_safe_redirect( add_query_arg( 'cmm_msg', $msg, $url ) );
		exit;
	}

	/**
	 * Show message from query.
	 */
	protected static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg      = isset( $_GET['cmm_msg'] ) ? sanitize_key( $_GET['cmm_msg'] ) : '';
		$messages = array(
			'saved'          => __( 'Endringene er lagret.', 'catering-menu-manager' ),
			'deleted'        => __( 'Slettet.', 'catering-menu-manager' ),
			'copied'         => __( 'Kopien er laget. Den er lagret som kladd.', 'catering-menu-manager' ),
			'applied'        => __( 'Prisene er endret.', 'catering-menu-manager' ),
			'scheduled'      => __( 'Prisendringen er planlagt og skjer automatisk.', 'catering-menu-manager' ),
			'cancelled'      => __( 'Den planlagte endringen er avbrutt.', 'catering-menu-manager' ),
			'form_created'   => __( 'Bestillingsskjemaet er opprettet i WPForms og koblet til menyen.', 'catering-menu-manager' ),
			'form_failed'    => __( 'Kunne ikke opprette skjema i WPForms.', 'catering-menu-manager' ),
			'holidays'       => __( 'Norske helligdager er lagt til.', 'catering-menu-manager' ),
			'invalid'        => __( 'Noe mangler. Sjekk feltene og prøv igjen.', 'catering-menu-manager' ),
			'past'           => __( 'Tidspunktet for planlagt endring må være fram i tid.', 'catering-menu-manager' ),
			'nochange'       => __( 'Ingen priser ble endret.', 'catering-menu-manager' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			$type = in_array( $msg, array( 'form_failed', 'invalid', 'past', 'nochange' ), true ) ? 'error' : 'success';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible cmm-notice"><p>' . esc_html( $messages[ $msg ] ) . '</p></div>';
		}
	}

	/**
	 * Check capability + nonce for admin-post handlers.
	 *
	 * @param string $action Nonce action.
	 * @param string $cap    Capability.
	 */
	protected static function guard( $action, $cap = 'cmm_manage_menu' ) {
		if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Du har ikke tilgang.', 'catering-menu-manager' ) );
		}
		check_admin_referer( $action );
	}

	/* =====================================================================
	 * Dishes (JS app shell)
	 * =================================================================== */

	public static function page_dishes() {
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Retter og kategorier', 'catering-menu-manager' ); ?></h1>
			<p class="cmm-lead"><?php esc_html_e( 'Klikk i en celle for å endre. Alt lagres automatisk.', 'catering-menu-manager' ); ?></p>
			<div id="cmm-app" class="cmm-app">
				<div class="cmm-toolbar">
					<label class="screen-reader-text" for="cmm-search"><?php esc_html_e( 'Søk i hele menyen', 'catering-menu-manager' ); ?></label>
					<input type="search" id="cmm-search" class="cmm-search" placeholder="<?php esc_attr_e( 'Søk i hele menyen…', 'catering-menu-manager' ); ?>">
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--big" id="cmm-add-dish">+ <?php esc_html_e( 'Ny rett', 'catering-menu-manager' ); ?></button>
					<span class="cmm-status" id="cmm-status" aria-live="polite"></span>
				</div>
				<div class="cmm-layout">
					<aside class="cmm-cats">
						<h2><?php esc_html_e( 'Kategorier', 'catering-menu-manager' ); ?></h2>
						<div id="cmm-cat-tree" class="cmm-cat-tree"><?php esc_html_e( 'Laster…', 'catering-menu-manager' ); ?></div>
						<button type="button" class="cmm-btn cmm-btn--block" id="cmm-add-cat">+ <?php esc_html_e( 'Ny kategori', 'catering-menu-manager' ); ?></button>
					</aside>
					<main class="cmm-grid-wrap">
						<div class="cmm-grid-head">
							<h2 id="cmm-grid-title"></h2>
							<button type="button" class="cmm-btn" id="cmm-edit-cat" hidden><?php esc_html_e( 'Rediger kategori', 'catering-menu-manager' ); ?></button>
						</div>
						<p class="cmm-hint" id="cmm-grid-hint"></p>
						<div class="cmm-grid-scroll">
							<table class="cmm-grid" id="cmm-grid">
								<thead></thead>
								<tbody></tbody>
							</table>
						</div>
						<p class="cmm-empty" id="cmm-grid-empty" hidden></p>
					</main>
				</div>
			</div>
			<div class="cmm-drawer" id="cmm-drawer" hidden>
				<div class="cmm-drawer__backdrop" data-close></div>
				<div class="cmm-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="cmm-drawer-title">
					<div class="cmm-drawer__head">
						<h2 id="cmm-drawer-title"></h2>
						<button type="button" class="cmm-btn" data-close>× <?php esc_html_e( 'Lukk', 'catering-menu-manager' ); ?></button>
					</div>
					<div class="cmm-drawer__body"></div>
				</div>
			</div>
			<div class="cmm-popover" id="cmm-popover" hidden></div>
		</div>
		<?php
	}

	/* =====================================================================
	 * Menus
	 * =================================================================== */

	public static function page_menus() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		if ( 'edit' === $action || 'new' === $action ) {
			self::page_menu_edit( 'edit' === $action ? absint( isset( $_GET['menu'] ) ? $_GET['menu'] : 0 ) : 0 );
			return;
		}
		// phpcs:enable
		$menus  = CMM_DB::menus();
		$counts = array();
		foreach ( CMM_DB::all_dish_menus() as $mids ) {
			foreach ( $mids as $m ) {
				$counts[ $m ] = isset( $counts[ $m ] ) ? $counts[ $m ] + 1 : 1;
			}
		}
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Menyer', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<p class="cmm-lead"><?php esc_html_e( 'En meny er et utvalg av rettene dine. Samme rett kan brukes i mange menyer.', 'catering-menu-manager' ); ?></p>
			<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus&action=new' ) ); ?>">+ <?php esc_html_e( 'Ny meny', 'catering-menu-manager' ); ?></a></p>
			<?php if ( ! $menus ) : ?>
				<div class="cmm-card"><p><?php esc_html_e( 'Du har ingen menyer ennå. Trykk «+ Ny meny» for å starte.', 'catering-menu-manager' ); ?></p></div>
			<?php else : ?>
			<div class="cmm-menu-cards">
				<?php foreach ( $menus as $m ) : ?>
					<?php
					$edit    = admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $m['id'] );
					$preview = add_query_arg( 'cmm_preview', $m['id'], home_url( '/' ) );
					$print   = add_query_arg( 'cmm_print', $m['id'], home_url( '/' ) );
					$act     = static function ( $do ) use ( $m ) {
						return wp_nonce_url( admin_url( 'admin-post.php?action=cmm_menu_action&do=' . $do . '&menu=' . $m['id'] ), 'cmm_menu_action' );
					};
					?>
					<div class="cmm-card cmm-menu-card">
						<div class="cmm-menu-card__head">
							<h2><a href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $m['name'] ); ?></a></h2>
							<span class="cmm-pill cmm-pill--<?php echo esc_attr( $m['status'] ); ?>"><?php echo 'published' === $m['status'] ? esc_html__( 'Publisert', 'catering-menu-manager' ) : esc_html__( 'Kladd', 'catering-menu-manager' ); ?></span>
						</div>
						<ul class="cmm-menu-card__facts">
							<li><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d rett', '%d retter', isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0, 'catering-menu-manager' ), isset( $counts[ $m['id'] ] ) ? $counts[ $m['id'] ] : 0 ) ); ?></li>
							<li><?php echo 'fixed' === $m['menu_type'] ? esc_html( __( 'Fast pris:', 'catering-menu-manager' ) . ' ' . cmm_price_label( $m['fixed_price'], 'person' ) ) : esc_html__( 'Retter med egne priser', 'catering-menu-manager' ); ?></li>
							<li><?php echo $m['ordering'] ? esc_html__( 'Bestilling: på', 'catering-menu-manager' ) : esc_html__( 'Bestilling: av', 'catering-menu-manager' ); ?></li>
							<?php if ( $m['active_from'] || $m['active_to'] ) : ?>
								<li><?php echo esc_html( CMM_Quote::season_text( $m ) ); ?></li>
							<?php endif; ?>
						</ul>
						<div class="cmm-shortcode">
							<code>[catering_menu id="<?php echo esc_html( $m['id'] ); ?>"]</code>
							<button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy='[catering_menu id="<?php echo esc_attr( $m['id'] ); ?>"]'><?php esc_html_e( 'Kopier', 'catering-menu-manager' ); ?></button>
						</div>
						<div class="cmm-actions">
							<a class="cmm-btn cmm-btn--primary" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Rediger', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn" href="<?php echo esc_url( $preview ); ?>" target="_blank"><?php esc_html_e( 'Forhåndsvis', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn" href="<?php echo esc_url( $print ); ?>" target="_blank"><?php esc_html_e( 'Skriv ut / PDF', 'catering-menu-manager' ); ?></a>
							<?php if ( 'published' === $m['status'] ) : ?>
								<a class="cmm-btn" href="<?php echo esc_url( $act( 'unpublish' ) ); ?>"><?php esc_html_e( 'Gjør til kladd', 'catering-menu-manager' ); ?></a>
							<?php else : ?>
								<a class="cmm-btn" href="<?php echo esc_url( $act( 'publish' ) ); ?>"><?php esc_html_e( 'Publiser', 'catering-menu-manager' ); ?></a>
							<?php endif; ?>
							<a class="cmm-btn" href="<?php echo esc_url( $act( 'copy' ) ); ?>"><?php esc_html_e( 'Kopier', 'catering-menu-manager' ); ?></a>
							<a class="cmm-btn cmm-btn--danger" href="<?php echo esc_url( $act( 'delete' ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( /* translators: %s: menu */ __( 'Vil du slette menyen «%s»? Rettene blir ikke slettet.', 'catering-menu-manager' ), $m['name'] ) ); ?>"><?php esc_html_e( 'Slett', 'catering-menu-manager' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php self::shortcode_help(); ?>
		</div>
		<?php
	}

	/**
	 * Shortcode help box.
	 */
	protected static function shortcode_help() {
		?>
		<details class="cmm-card cmm-help">
			<summary><?php esc_html_e( 'Hvordan vise en meny på nettsiden?', 'catering-menu-manager' ); ?></summary>
			<p><?php esc_html_e( 'Kopier shortcoden og lim den inn på siden der menyen skal vises (i WPBakery: bruk elementet «Tekstblokk» eller «Shortcode»).', 'catering-menu-manager' ); ?></p>
			<table class="widefat striped">
				<tbody>
					<tr><td><code>[catering_menu id="1"]</code></td><td><?php esc_html_e( 'Standard visning', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="grid"</code></td><td><?php esc_html_e( 'Kort med bilder i rutenett', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="list"</code></td><td><?php esc_html_e( 'Klassisk liste', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>layout="compact"</code></td><td><?php esc_html_e( 'Kompakt liste uten bilder', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>images="no"</code></td><td><?php esc_html_e( 'Skjul bilder', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>search="no" filters="no" nav="no"</code></td><td><?php esc_html_e( 'Skjul søk, filtre eller kategorimeny', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>order="no"</code></td><td><?php esc_html_e( 'Vis menyen uten bestilling', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>print="yes"</code></td><td><?php esc_html_e( 'Vis lenke til utskrift/PDF for kundene', 'catering-menu-manager' ); ?></td></tr>
					<tr><td><code>title="no"</code></td><td><?php esc_html_e( 'Skjul menynavnet', 'catering-menu-manager' ); ?></td></tr>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * Menu editor.
	 *
	 * @param int $id Menu id (0 = new).
	 */
	protected static function page_menu_edit( $id ) {
		$menu = $id ? CMM_DB::menu( $id ) : null;
		if ( $id && ! $menu ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Fant ikke menyen.', 'catering-menu-manager' ) . '</p></div>';
			return;
		}
		if ( ! $menu ) {
			$menu = CMM_DB::prepare_menu(
				array(
					'id'                => 0,
					'name'              => '',
					'slug'              => '',
					'description'       => '',
					'status'            => 'draft',
					'menu_type'         => 'alacarte',
					'fixed_price'       => null,
					'fixed_price_child' => null,
					'min_persons'       => 0,
					'ordering'          => 0,
					'wpforms_id'        => 0,
					'active_from'       => '',
					'active_to'         => '',
					'settings'          => '',
					'updated_at'        => '',
				)
			);
		}
		$s      = $menu['settings'];
		$items  = $id ? CMM_DB::menu_items( $id ) : array();
		$tree   = CMM_DB::category_tree();
		$dishes = CMM_DB::dishes();
		$groups = CMM_DB::price_groups();
		$by_cat = array();
		foreach ( $dishes as $d ) {
			$by_cat[ $d['category_id'] ][] = $d;
		}
		$forms    = CMM_WPForms::available() ? CMM_WPForms::forms() : array();
		$fields   = $menu['wpforms_id'] ? CMM_WPForms::form_fields( $menu['wpforms_id'] ) : array();
		$weekdays = CMM_Quote::weekday_names();
		$n        = static function ( $v ) {
			return null === $v ? '' : str_replace( '.', ',', rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) );
		};
		?>
		<div class="wrap cmm-admin">
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-menus' ) ); ?>">← <?php esc_html_e( 'Tilbake til alle menyer', 'catering-menu-manager' ); ?></a></p>
			<h1 class="cmm-h1"><?php echo $id ? esc_html( sprintf( /* translators: %s: menu */ __( 'Rediger meny: %s', 'catering-menu-manager' ), $menu['name'] ) ) : esc_html__( 'Ny meny', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form" id="cmm-menu-form">
				<?php wp_nonce_field( 'cmm_save_menu' ); ?>
				<input type="hidden" name="action" value="cmm_save_menu">
				<input type="hidden" name="menu_id" value="<?php echo esc_attr( $id ); ?>">

				<div class="cmm-card">
					<h2><span class="cmm-step-no">1</span> <?php esc_html_e( 'Navn og beskrivelse', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-field">
						<label for="cmm-name"><?php esc_html_e( 'Navn på menyen', 'catering-menu-manager' ); ?></label>
						<input type="text" id="cmm-name" name="name" class="cmm-input-big" value="<?php echo esc_attr( $menu['name'] ); ?>" required placeholder="<?php esc_attr_e( 'F.eks. Konfirmasjonsmeny', 'catering-menu-manager' ); ?>">
					</p>
					<div class="cmm-field cmm-field--editor">
						<label for="cmmdesc"><?php esc_html_e( 'Kort tekst som vises over menyen (valgfritt)', 'catering-menu-manager' ); ?></label>
						<?php
						wp_editor(
							$menu['description'],
							'cmmdesc',
							array(
								'textarea_name' => 'description',
								'textarea_rows' => 8,
								'media_buttons' => true,
								'tinymce'       => cmm_editor_tinymce( true ),
								'quicktags'     => true,
							)
						);
						?>
					</div>
					<fieldset class="cmm-field">
						<legend><?php esc_html_e( 'Status', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="status" value="draft" <?php checked( 'draft', $menu['status'] ); ?>> <strong><?php esc_html_e( 'Kladd', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'bare synlig for deg i forhåndsvisning', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="status" value="published" <?php checked( 'published', $menu['status'] ); ?>> <strong><?php esc_html_e( 'Publisert', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'synlig for alle på nettsiden', 'catering-menu-manager' ); ?></label>
					</fieldset>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">2</span> <?php esc_html_e( 'Hvordan prises menyen?', 'catering-menu-manager' ); ?></h2>
					<fieldset class="cmm-field">
						<label class="cmm-choice"><input type="radio" name="menu_type" value="alacarte" <?php checked( 'alacarte', $menu['menu_type'] ); ?> data-toggle="cmm-fixed" data-show="0"> <strong><?php esc_html_e( 'Hver rett har sin egen pris', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'kunden velger retter og antall', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="menu_type" value="fixed" <?php checked( 'fixed', $menu['menu_type'] ); ?> data-toggle="cmm-fixed" data-show="1"> <strong><?php esc_html_e( 'Fast pris for hele menyen', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'kunden velger antall personer', 'catering-menu-manager' ); ?></label>
					</fieldset>
					<div class="cmm-row" id="cmm-fixed" <?php echo 'fixed' === $menu['menu_type'] ? '' : 'hidden'; ?>>
						<p class="cmm-field"><label><?php esc_html_e( 'Pris per person (kr)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="fixed_price" value="<?php echo esc_attr( $n( $menu['fixed_price'] ) ); ?>"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Pris per barn (valgfritt)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="fixed_price_child" value="<?php echo esc_attr( $n( $menu['fixed_price_child'] ) ); ?>"></p>
					</div>
					<p class="cmm-field">
						<label for="cmm-minp"><?php esc_html_e( 'Minimum antall personer (0 = ingen grense)', 'catering-menu-manager' ); ?></label>
						<input type="number" min="0" id="cmm-minp" name="min_persons" value="<?php echo esc_attr( $menu['min_persons'] ); ?>" class="small-text">
					</p>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">3</span> <?php esc_html_e( 'Hvilke retter er med?', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-hint"><?php esc_html_e( 'Kryss av rettene som skal være med. Du kan gi en rett en annen pris i akkurat denne menyen.', 'catering-menu-manager' ); ?></p>
					<input type="search" class="cmm-filter-dishes" placeholder="<?php esc_attr_e( 'Finn rett…', 'catering-menu-manager' ); ?>">
					<?php if ( ! $dishes ) : ?>
						<p><?php esc_html_e( 'Du har ingen retter ennå.', 'catering-menu-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=cmm' ) ); ?>"><?php esc_html_e( 'Legg til retter', 'catering-menu-manager' ); ?></a></p>
					<?php endif; ?>
					<div class="cmm-pick">
						<?php
						$render_group = static function ( $cat_id, $title, $depth ) use ( $by_cat, $items, $groups, $n ) {
							if ( empty( $by_cat[ $cat_id ] ) ) {
								if ( $title ) {
									echo '<h3 class="cmm-pick__cat cmm-pick__cat--d' . (int) $depth . '">' . esc_html( $title ) . '</h3>';
								}
								return;
							}
							echo '<div class="cmm-pick__group">';
							echo '<h3 class="cmm-pick__cat cmm-pick__cat--d' . (int) $depth . '"><label><input type="checkbox" class="cmm-pick-all"> ' . esc_html( $title ) . '</label></h3>';
							echo '<table class="cmm-pick__table"><tbody>';
							foreach ( $by_cat[ $cat_id ] as $d ) {
								$in   = array_key_exists( $d['id'], $items );
								$eff  = CMM_Quote::with_prices( $d, null, $groups );
								$over = $in ? $items[ $d['id'] ] : null;
								echo '<tr class="cmm-pick__row' . ( $d['is_hidden'] ? ' is-hidden' : '' ) . '" data-name="' . esc_attr( cmm_search_key( $d['name'] ) ) . '">';
								echo '<td class="cmm-pick__check"><input type="checkbox" id="cmm-dish-' . (int) $d['id'] . '" name="dishes[]" value="' . (int) $d['id'] . '"' . checked( $in, true, false ) . '></td>';
								echo '<td><label for="cmm-dish-' . (int) $d['id'] . '">' . esc_html( $d['name'] ) . ( $d['is_hidden'] ? ' <em>(' . esc_html__( 'skjult', 'catering-menu-manager' ) . ')</em>' : '' ) . '</label></td>';
								echo '<td class="cmm-pick__price">' . esc_html( $eff['price_label'] ) . '</td>';
								echo '<td class="cmm-pick__override"><input type="text" inputmode="decimal" name="override[' . (int) $d['id'] . ']" value="' . esc_attr( $n( $over ) ) . '" placeholder="' . esc_attr__( 'Egen pris', 'catering-menu-manager' ) . '" aria-label="' . esc_attr__( 'Egen pris i denne menyen', 'catering-menu-manager' ) . '"></td>';
								echo '</tr>';
							}
							echo '</tbody></table></div>';
						};
						foreach ( $tree as $c ) {
							$render_group( $c['id'], $c['name'] . ( $c['is_hidden'] ? ' (' . __( 'skjult', 'catering-menu-manager' ) . ')' : '' ), $c['depth'] );
						}
						$known = wp_list_pluck( $tree, 'id' );
						foreach ( array_keys( $by_cat ) as $cid ) {
							if ( ! in_array( $cid, $known, true ) ) {
								$render_group( $cid, __( 'Uten kategori', 'catering-menu-manager' ), 0 );
							}
						}
						?>
					</div>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">4</span> <?php esc_html_e( 'Sesong (valgfritt)', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-hint"><?php esc_html_e( 'F.eks. julemeny: vis menyen bare i en periode. La feltene stå tomme for å vise menyen hele året.', 'catering-menu-manager' ); ?></p>
					<div class="cmm-row">
						<p class="cmm-field"><label><?php esc_html_e( 'Fra dato', 'catering-menu-manager' ); ?></label><input type="date" name="active_from" value="<?php echo esc_attr( $menu['active_from'] ); ?>"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Til dato', 'catering-menu-manager' ); ?></label><input type="date" name="active_to" value="<?php echo esc_attr( $menu['active_to'] ); ?>"></p>
					</div>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">5</span> <?php esc_html_e( 'Visning', 'catering-menu-manager' ); ?></h2>
					<div class="cmm-row">
						<p class="cmm-field">
							<label><?php esc_html_e( 'Utseende', 'catering-menu-manager' ); ?></label>
							<select name="settings[layout]">
								<option value=""><?php esc_html_e( 'Standard (fra innstillinger)', 'catering-menu-manager' ); ?></option>
								<option value="list" <?php selected( 'list', $s['layout'] ); ?>><?php esc_html_e( 'Liste', 'catering-menu-manager' ); ?></option>
								<option value="grid" <?php selected( 'grid', $s['layout'] ); ?>><?php esc_html_e( 'Kort med bilder', 'catering-menu-manager' ); ?></option>
								<option value="compact" <?php selected( 'compact', $s['layout'] ); ?>><?php esc_html_e( 'Kompakt', 'catering-menu-manager' ); ?></option>
							</select>
						</p>
						<p class="cmm-field">
							<label><?php esc_html_e( 'Bilder', 'catering-menu-manager' ); ?></label>
							<select name="settings[show_images]">
								<option value="-1" <?php selected( -1, $s['show_images'] ); ?>><?php esc_html_e( 'Standard (fra innstillinger)', 'catering-menu-manager' ); ?></option>
								<option value="1" <?php selected( 1, $s['show_images'] ); ?>><?php esc_html_e( 'Vis bilder', 'catering-menu-manager' ); ?></option>
								<option value="0" <?php selected( 0, $s['show_images'] ); ?>><?php esc_html_e( 'Ikke vis bilder', 'catering-menu-manager' ); ?></option>
							</select>
						</p>
					</div>
					<label class="cmm-choice"><input type="checkbox" name="settings[show_prices]" value="1" <?php checked( $s['show_prices'] ); ?>> <?php esc_html_e( 'Vis priser ved rettene', 'catering-menu-manager' ); ?></label>
				</div>

				<div class="cmm-card">
					<h2><span class="cmm-step-no">6</span> <?php esc_html_e( 'Bestilling på nettsiden', 'catering-menu-manager' ); ?></h2>
					<label class="cmm-choice cmm-choice--big"><input type="checkbox" name="ordering" value="1" <?php checked( $menu['ordering'] ); ?> data-toggle="cmm-ordering"> <?php esc_html_e( 'La kundene velge retter og sende bestilling', 'catering-menu-manager' ); ?></label>

					<div id="cmm-ordering" <?php echo $menu['ordering'] ? '' : 'hidden'; ?>>
						<?php if ( ! CMM_WPForms::available() ) : ?>
							<div class="notice notice-warning inline"><p><?php esc_html_e( 'WPForms er ikke aktivert. Aktiver WPForms for å bruke bestilling.', 'catering-menu-manager' ); ?></p></div>
						<?php else : ?>
							<div class="cmm-row">
								<p class="cmm-field">
									<label for="cmm-form"><?php esc_html_e( 'Bestillingsskjema (WPForms)', 'catering-menu-manager' ); ?></label>
									<select id="cmm-form" name="wpforms_id">
										<option value="0"><?php esc_html_e( '— Velg skjema —', 'catering-menu-manager' ); ?></option>
										<?php foreach ( $forms as $fid => $title ) : ?>
											<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( $fid, $menu['wpforms_id'] ); ?>><?php echo esc_html( $title . ' (#' . $fid . ')' ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>
								<p class="cmm-field cmm-field--button">
									<button type="submit" name="create_form" value="1" class="cmm-btn"><?php esc_html_e( 'Opprett anbefalt skjema automatisk', 'catering-menu-manager' ); ?></button>
								</p>
							</div>
							<p class="cmm-hint"><?php esc_html_e( 'Det anbefalte skjemaet har felt for navn, e-post, telefon, type arrangement, adresse, allergier og kommentarer. Valgte retter, dato, levering og totalpris fylles inn automatisk.', 'catering-menu-manager' ); ?></p>
							<?php if ( $fields ) : ?>
								<p class="cmm-field">
									<label><?php esc_html_e( 'Felt som skal få bestillingsoversikten (valgfritt)', 'catering-menu-manager' ); ?></label>
									<select name="settings[summary_field]">
										<option value="0"><?php esc_html_e( 'Automatisk (felt med CSS-klassen cmm-order-summary)', 'catering-menu-manager' ); ?></option>
										<?php foreach ( $fields as $fid => $f ) : ?>
											<?php if ( in_array( $f['type'], array( 'hidden', 'textarea', 'text' ), true ) ) : ?>
												<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( $fid, $s['summary_field'] ); ?>><?php echo esc_html( ( isset( $f['label'] ) ? $f['label'] : '' ) . ' (#' . $fid . ')' ); ?></option>
											<?php endif; ?>
										<?php endforeach; ?>
									</select>
								</p>
							<?php endif; ?>
						<?php endif; ?>

						<details class="cmm-rules" open>
							<summary><?php esc_html_e( 'Levering og henting', 'catering-menu-manager' ); ?></summary>
							<div class="cmm-row">
								<div>
									<label class="cmm-choice"><input type="checkbox" name="settings[delivery_enabled]" value="1" <?php checked( $s['delivery_enabled'] ); ?>> <?php esc_html_e( 'Vi tilbyr levering', 'catering-menu-manager' ); ?></label>
									<p class="cmm-field"><label><?php esc_html_e( 'Leveringskostnad (kr)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[delivery_fee]" value="<?php echo esc_attr( $n( $s['delivery_fee'] ) ); ?>"></p>
									<p class="cmm-field"><label><?php esc_html_e( 'Gratis levering ved bestilling over (kr, valgfritt)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[delivery_free_from]" value="<?php echo esc_attr( $n( $s['delivery_free_from'] ?: null ) ); ?>"></p>
									<p class="cmm-field"><label><?php esc_html_e( 'Tidspunkt for levering (ett per linje, tomt = fritt valg)', 'catering-menu-manager' ); ?></label><textarea name="settings[delivery_slots]" rows="4" placeholder="11:00&#10;12:00&#10;16:00"><?php echo esc_textarea( implode( "\n", $s['delivery_slots'] ) ); ?></textarea></p>
								</div>
								<div>
									<label class="cmm-choice"><input type="checkbox" name="settings[pickup_enabled]" value="1" <?php checked( $s['pickup_enabled'] ); ?>> <?php esc_html_e( 'Kunden kan hente selv', 'catering-menu-manager' ); ?></label>
									<p class="cmm-field"><label><?php esc_html_e( 'Tidspunkt for henting (ett per linje, tomt = fritt valg)', 'catering-menu-manager' ); ?></label><textarea name="settings[pickup_slots]" rows="4" placeholder="10:00&#10;14:00"><?php echo esc_textarea( implode( "\n", $s['pickup_slots'] ) ); ?></textarea></p>
								</div>
							</div>
						</details>

						<details class="cmm-rules">
							<summary><?php esc_html_e( 'Bestillingsfrist og stengte dager', 'catering-menu-manager' ); ?></summary>
							<p class="cmm-field"><label><?php esc_html_e( 'Bestillingsfrist: antall timer før levering (f.eks. 48)', 'catering-menu-manager' ); ?></label><input type="number" min="0" name="settings[lead_hours]" value="<?php echo esc_attr( $s['lead_hours'] ); ?>" class="small-text"></p>
							<fieldset class="cmm-field">
								<legend><?php esc_html_e( 'Ukedager vi ikke tar imot bestillinger', 'catering-menu-manager' ); ?></legend>
								<?php foreach ( $weekdays as $wd => $wname ) : ?>
									<label class="cmm-choice cmm-choice--inline"><input type="checkbox" name="settings[blocked_weekdays][]" value="<?php echo esc_attr( $wd ); ?>" <?php checked( in_array( $wd, $s['blocked_weekdays'], true ) ); ?>> <?php echo esc_html( ucfirst( $wname ) ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<label class="cmm-choice"><input type="checkbox" name="settings[use_holidays]" value="1" <?php checked( $s['use_holidays'] ); ?>> <?php esc_html_e( 'Bruk felles helligdager og feriedager fra Innstillinger', 'catering-menu-manager' ); ?></label>
							<p class="cmm-field"><label><?php esc_html_e( 'Andre stengte datoer for denne menyen (én per linje, f.eks. 24.12.2026)', 'catering-menu-manager' ); ?></label><textarea name="settings[blocked_dates]" rows="3"><?php echo esc_textarea( implode( "\n", array_map( array( 'CMM_Quote', 'format_date' ), $s['blocked_dates'] ) ) ); ?></textarea></p>
						</details>

						<details class="cmm-rules">
							<summary><?php esc_html_e( 'Minimum, rabatter og barnepriser', 'catering-menu-manager' ); ?></summary>
							<p class="cmm-field"><label><?php esc_html_e( 'Minste bestillingsbeløp (kr, valgfritt)', 'catering-menu-manager' ); ?></label><input type="text" inputmode="decimal" name="settings[min_order_amount]" value="<?php echo esc_attr( $n( $s['min_order_amount'] ?: null ) ); ?>"></p>
							<p class="cmm-field"><label><?php esc_html_e( 'Mengderabatt (én per linje: antall personer = prosent). Eksempel: 50 = 5 betyr 5 % rabatt fra 50 personer.', 'catering-menu-manager' ); ?></label>
								<textarea name="settings[discounts]" rows="3" placeholder="50 = 5&#10;100 = 10"><?php echo esc_textarea( implode( "\n", array_map( static function ( $t ) { return $t['min_persons'] . ' = ' . CMM_Quote::num( $t['percent'] ); }, $s['discounts'] ) ) ); ?></textarea></p>
							<label class="cmm-choice"><input type="checkbox" name="settings[children_enabled]" value="1" <?php checked( $s['children_enabled'] ); ?>> <?php esc_html_e( 'Egne priser for barn (kunden oppgir antall voksne og barn)', 'catering-menu-manager' ); ?></label>
							<label class="cmm-choice"><input type="checkbox" name="settings[upsell]" value="1" <?php checked( $s['upsell'] ); ?>> <?php esc_html_e( 'Vis forslag til tilbehør og ekstra produkter («Passer godt til»)', 'catering-menu-manager' ); ?></label>
						</details>
					</div>
				</div>

				<div class="cmm-savebar">
					<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Lagre menyen', 'catering-menu-manager' ); ?></button>
					<button type="submit" name="then_preview" value="1" class="cmm-btn cmm-btn--big"><?php esc_html_e( 'Lagre og forhåndsvis', 'catering-menu-manager' ); ?></button>
					<?php if ( $id ) : ?>
						<span class="cmm-shortcode"><code>[catering_menu id="<?php echo esc_html( $id ); ?>"]</code> <button type="button" class="cmm-btn cmm-btn--small cmm-copy" data-copy='[catering_menu id="<?php echo esc_attr( $id ); ?>"]'><?php esc_html_e( 'Kopier shortcode', 'catering-menu-manager' ); ?></button></span>
					<?php endif; ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Save menu.
	 */
	public static function handle_save_menu() {
		self::guard( 'cmm_save_menu' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$id   = absint( isset( $post['menu_id'] ) ? $post['menu_id'] : 0 );
		$data = array(
			'name'              => isset( $post['name'] ) ? $post['name'] : '',
			'description'       => isset( $post['description'] ) ? $post['description'] : '',
			'status'            => isset( $post['status'] ) ? $post['status'] : 'draft',
			'menu_type'         => isset( $post['menu_type'] ) ? $post['menu_type'] : 'alacarte',
			'fixed_price'       => isset( $post['fixed_price'] ) ? $post['fixed_price'] : '',
			'fixed_price_child' => isset( $post['fixed_price_child'] ) ? $post['fixed_price_child'] : '',
			'min_persons'       => isset( $post['min_persons'] ) ? $post['min_persons'] : 0,
			'ordering'          => ! empty( $post['ordering'] ),
			'wpforms_id'        => isset( $post['wpforms_id'] ) ? $post['wpforms_id'] : 0,
			'active_from'       => isset( $post['active_from'] ) ? $post['active_from'] : '',
			'active_to'         => isset( $post['active_to'] ) ? $post['active_to'] : '',
			'settings'          => isset( $post['settings'] ) && is_array( $post['settings'] ) ? $post['settings'] : array(),
		);
		// Unchecked boxes are missing from POST.
		foreach ( array( 'delivery_enabled', 'pickup_enabled', 'use_holidays', 'children_enabled', 'upsell', 'show_prices' ) as $k ) {
			$data['settings'][ $k ] = empty( $data['settings'][ $k ] ) ? 0 : 1;
		}
		$msg = 'saved';
		if ( ! empty( $post['create_form'] ) ) {
			$form = CMM_WPForms::create_recommended_form();
			if ( is_wp_error( $form ) ) {
				$msg = 'form_failed';
			} else {
				$data['wpforms_id'] = $form;
				$data['ordering']   = true;
				$msg                = 'form_created';
			}
		}
		$id = CMM_DB::save_menu( $data, $id );

		$items     = array();
		$overrides = isset( $post['override'] ) && is_array( $post['override'] ) ? $post['override'] : array();
		foreach ( cmm_parse_ids( isset( $post['dishes'] ) ? $post['dishes'] : array() ) as $dish_id ) {
			$items[ $dish_id ] = isset( $overrides[ $dish_id ] ) ? cmm_parse_decimal( $overrides[ $dish_id ] ) : null;
		}
		CMM_DB::set_menu_items( $id, $items );

		if ( ! empty( $post['then_preview'] ) ) {
			wp_safe_redirect( add_query_arg( 'cmm_preview', $id, home_url( '/' ) ) );
			exit;
		}
		self::back( admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $id ), $msg );
	}

	/**
	 * Copy / delete / publish menu.
	 */
	public static function handle_menu_action() {
		self::guard( 'cmm_menu_action' );
		$id   = absint( isset( $_GET['menu'] ) ? $_GET['menu'] : 0 );
		$do   = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$list = admin_url( 'admin.php?page=cmm-menus' );
		$menu = CMM_DB::menu( $id );
		if ( ! $menu ) {
			self::back( $list, 'invalid' );
		}
		switch ( $do ) {
			case 'copy':
				$new = CMM_DB::copy_menu( $id );
				self::back( admin_url( 'admin.php?page=cmm-menus&action=edit&menu=' . $new ), 'copied' );
				break;
			case 'delete':
				CMM_DB::delete_menu( $id );
				self::back( $list, 'deleted' );
				break;
			case 'publish':
			case 'unpublish':
				$menu['status'] = 'publish' === $do ? 'published' : 'draft';
				CMM_DB::save_menu( $menu, $id );
				self::back( $list, 'saved' );
				break;
		}
		self::back( $list, 'invalid' );
	}

	/* =====================================================================
	 * Prices
	 * =================================================================== */

	public static function page_prices() {
		$uid     = get_current_user_id();
		$pending = get_transient( 'cmm_bulk_preview_' . $uid );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$show_preview = isset( $_GET['preview'] ) && is_array( $pending );
		$tree         = CMM_DB::category_tree();
		$menus        = CMM_DB::menus();
		$groups       = CMM_DB::price_groups();
		$units        = cmm_units();
		$now          = cmm_now();
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Priser', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>

			<?php if ( $show_preview ) : ?>
				<?php $rows = CMM_Prices::preview( $pending['scope'], $pending['mode'], $pending['value'], $pending['rounding'], $pending['apply_child'] ); ?>
				<div class="cmm-card cmm-card--highlight">
					<h2><?php esc_html_e( 'Sjekk endringen før du bekrefter', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-lead">
						<?php echo esc_html( CMM_Prices::scope_label( $pending['scope'] ) . ' · ' . CMM_Prices::describe( $pending ) . ' · ' . CMM_Prices::roundings()[ $pending['rounding'] ] ); ?>
						<?php if ( $pending['when'] ) : ?>
							<br><strong><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Skjer automatisk: %s', 'catering-menu-manager' ), mysql2date( 'd.m.Y H:i', $pending['when'] . ':00' ) ) ); ?></strong>
						<?php else : ?>
							<br><strong><?php esc_html_e( 'Skjer med en gang du bekrefter.', 'catering-menu-manager' ); ?></strong>
						<?php endif; ?>
					</p>
					<?php if ( ! $rows ) : ?>
						<p><?php esc_html_e( 'Ingen retter med pris ble funnet i utvalget.', 'catering-menu-manager' ); ?></p>
					<?php else : ?>
						<div class="cmm-table-scroll">
						<table class="widefat striped cmm-table">
							<thead><tr><th><?php esc_html_e( 'Rett', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Pris nå', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Ny pris', 'catering-menu-manager' ); ?></th><?php if ( $pending['apply_child'] ) : ?><th><?php esc_html_e( 'Barnepris nå', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Ny barnepris', 'catering-menu-manager' ); ?></th><?php endif; ?></tr></thead>
							<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( $r['name'] ); ?><?php echo $r['group'] ? ' <em>(' . esc_html__( 'bruker prisgruppe – endres ikke på nettsiden', 'catering-menu-manager' ) . ')</em>' : ''; ?></td>
									<td><?php echo null === $r['old'] ? '–' : esc_html( cmm_money( $r['old'] ) ); ?></td>
									<td><strong><?php echo null === $r['new'] ? '–' : esc_html( cmm_money( $r['new'] ) ); ?></strong></td>
									<?php if ( $pending['apply_child'] ) : ?>
										<td><?php echo null === $r['old_child'] ? '–' : esc_html( cmm_money( $r['old_child'] ) ); ?></td>
										<td><?php echo null === $r['new_child'] ? '–' : esc_html( cmm_money( $r['new_child'] ) ); ?></td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						</div>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-actions">
						<?php wp_nonce_field( 'cmm_bulk_prices' ); ?>
						<input type="hidden" name="action" value="cmm_bulk_prices">
						<input type="hidden" name="step" value="apply">
						<?php if ( $rows ) : ?>
							<button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php echo $pending['when'] ? esc_html__( 'Bekreft og planlegg', 'catering-menu-manager' ) : esc_html__( 'Bekreft og endre prisene nå', 'catering-menu-manager' ); ?></button>
						<?php endif; ?>
						<a class="cmm-btn cmm-btn--big" href="<?php echo esc_url( admin_url( 'admin.php?page=cmm-prices' ) ); ?>"><?php esc_html_e( 'Avbryt', 'catering-menu-manager' ); ?></a>
					</form>
				</div>
			<?php endif; ?>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Endre mange priser på en gang', 'catering-menu-manager' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form">
					<?php wp_nonce_field( 'cmm_bulk_prices' ); ?>
					<input type="hidden" name="action" value="cmm_bulk_prices">
					<input type="hidden" name="step" value="preview">

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">1</span> <?php esc_html_e( 'Hvilke retter?', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="scope" value="all" checked> <?php esc_html_e( 'Alle retter', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="scope" value="category"> <?php esc_html_e( 'Retter i kategorien', 'catering-menu-manager' ); ?>
							<select name="scope_category">
								<?php foreach ( $tree as $c ) : ?>
									<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( str_repeat( '— ', $c['depth'] ) . $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="cmm-choice"><input type="radio" name="scope" value="menu"> <?php esc_html_e( 'Retter i menyen', 'catering-menu-manager' ); ?>
							<select name="scope_menu">
								<?php foreach ( $menus as $m ) : ?>
									<option value="<?php echo esc_attr( $m['id'] ); ?>"><?php echo esc_html( $m['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">2</span> <?php esc_html_e( 'Hvor mye?', 'catering-menu-manager' ); ?></legend>
						<div class="cmm-inline">
							<select name="direction">
								<option value="up"><?php esc_html_e( 'Øk prisene med', 'catering-menu-manager' ); ?></option>
								<option value="down"><?php esc_html_e( 'Senk prisene med', 'catering-menu-manager' ); ?></option>
								<option value="set"><?php esc_html_e( 'Sett prisen til', 'catering-menu-manager' ); ?></option>
							</select>
							<input type="text" inputmode="decimal" name="value" class="small-text cmm-input-big" required placeholder="10">
							<select name="unit">
								<option value="percent"><?php esc_html_e( 'prosent (%)', 'catering-menu-manager' ); ?></option>
								<option value="amount"><?php esc_html_e( 'kroner (kr)', 'catering-menu-manager' ); ?></option>
							</select>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Avrunding', 'catering-menu-manager' ); ?></label>
							<select name="rounding">
								<?php foreach ( CMM_Prices::roundings() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'whole', $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<label class="cmm-choice"><input type="checkbox" name="apply_child" value="1" checked> <?php esc_html_e( 'Endre også barnepriser', 'catering-menu-manager' ); ?></label>
					</fieldset>

					<fieldset class="cmm-field">
						<legend><span class="cmm-step-no">3</span> <?php esc_html_e( 'Når?', 'catering-menu-manager' ); ?></legend>
						<label class="cmm-choice"><input type="radio" name="when" value="now" checked data-toggle="cmm-when" data-show="0"> <?php esc_html_e( 'Med en gang', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="when" value="later" data-toggle="cmm-when" data-show="1"> <?php esc_html_e( 'Planlegg til en bestemt dato og tid', 'catering-menu-manager' ); ?></label>
						<div class="cmm-row" id="cmm-when" hidden>
							<p class="cmm-field"><label><?php esc_html_e( 'Dato', 'catering-menu-manager' ); ?></label><input type="date" name="date" min="<?php echo esc_attr( $now->format( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $now->modify( '+1 day' )->format( 'Y-m-d' ) ); ?>"></p>
							<p class="cmm-field"><label><?php esc_html_e( 'Klokkeslett', 'catering-menu-manager' ); ?></label><input type="time" name="time" value="00:00"></p>
						</div>
						<p class="cmm-field"><label><?php esc_html_e( 'Notat (vises i prishistorikken, valgfritt)', 'catering-menu-manager' ); ?></label><input type="text" name="note" class="regular-text" placeholder="<?php esc_attr_e( 'F.eks. Prisjustering 2027', 'catering-menu-manager' ); ?>"></p>
					</fieldset>

					<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Vis hvilke priser som endres', 'catering-menu-manager' ); ?></button></p>
					<p class="cmm-hint"><?php esc_html_e( 'Ingenting endres før du har sett over og bekreftet.', 'catering-menu-manager' ); ?></p>
				</form>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Planlagte prisendringer', 'catering-menu-manager' ); ?></h2>
				<?php $planned = CMM_Prices::scheduled( 'pending' ); ?>
				<?php if ( ! $planned ) : ?>
					<p><?php esc_html_e( 'Ingen planlagte endringer.', 'catering-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'Når', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Hva', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Endring', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Planlagt av', 'catering-menu-manager' ); ?></th><th></th></tr></thead>
						<tbody>
						<?php foreach ( $planned as $p ) : ?>
							<?php
							$scope = json_decode( $p['scope'], true );
							$u     = get_userdata( (int) $p['created_by'] );
							?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $p['run_at'], 'd.m.Y H:i' ) ); ?></td>
								<td><?php echo esc_html( CMM_Prices::scope_label( is_array( $scope ) ? $scope : array() ) ); ?><?php echo $p['note'] ? '<br><em>' . esc_html( $p['note'] ) . '</em>' : ''; ?></td>
								<td><?php echo esc_html( CMM_Prices::describe( $p ) ); ?></td>
								<td><?php echo esc_html( $u ? $u->display_name : '' ); ?></td>
								<td><a class="cmm-btn cmm-btn--danger cmm-btn--small" data-confirm="<?php esc_attr_e( 'Avbryte denne planlagte endringen?', 'catering-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_cancel_schedule&id=' . $p['id'] ), 'cmm_cancel_schedule' ) ); ?>"><?php esc_html_e( 'Avbryt', 'catering-menu-manager' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Felles prisgrupper', 'catering-menu-manager' ); ?></h2>
				<p class="cmm-hint"><?php esc_html_e( 'Gi flere retter samme pris, f.eks. «Småretter – 89 kr per stk». Endrer du prisen her, endres den for alle rettene i gruppen. Velg prisgruppe i «Mer…» på hver rett.', 'catering-menu-manager' ); ?></p>
				<div class="cmm-table-scroll">
				<table class="widefat cmm-table cmm-groups">
					<thead><tr><th><?php esc_html_e( 'Navn', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Pris', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Barnepris', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Prisen gjelder', 'catering-menu-manager' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_merge( array_values( $groups ), array( array( 'id' => 0, 'name' => '', 'price' => null, 'price_child' => null, 'price_unit' => 'piece' ) ) ) as $g ) : ?>
						<tr>
							<td colspan="5">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-group-form">
									<?php wp_nonce_field( 'cmm_save_group' ); ?>
									<input type="hidden" name="action" value="cmm_save_group">
									<input type="hidden" name="id" value="<?php echo esc_attr( $g['id'] ); ?>">
									<input type="text" name="name" value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="<?php esc_attr_e( 'Ny prisgruppe…', 'catering-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Navn', 'catering-menu-manager' ); ?>">
									<input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr( null === $g['price'] ? '' : CMM_Quote::num( $g['price'] ) ); ?>" placeholder="<?php esc_attr_e( 'Pris', 'catering-menu-manager' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Pris', 'catering-menu-manager' ); ?>">
									<input type="text" inputmode="decimal" name="price_child" value="<?php echo esc_attr( null === $g['price_child'] ? '' : CMM_Quote::num( $g['price_child'] ) ); ?>" placeholder="<?php esc_attr_e( 'Barn', 'catering-menu-manager' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Barnepris', 'catering-menu-manager' ); ?>">
									<select name="price_unit" aria-label="<?php esc_attr_e( 'Prisen gjelder', 'catering-menu-manager' ); ?>">
										<?php foreach ( $units as $k => $u ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $g['price_unit'] ); ?>><?php echo esc_html( $u['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="cmm-btn cmm-btn--primary"><?php echo $g['id'] ? esc_html__( 'Lagre', 'catering-menu-manager' ) : esc_html__( '+ Legg til', 'catering-menu-manager' ); ?></button>
									<?php if ( $g['id'] ) : ?>
										<a class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Slette prisgruppen? Rettene får tilbake sin egen pris.', 'catering-menu-manager' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_delete_group&id=' . $g['id'] ), 'cmm_delete_group' ) ); ?>"><?php esc_html_e( 'Slett', 'catering-menu-manager' ); ?></a>
									<?php endif; ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>

			<div class="cmm-card">
				<h2><?php esc_html_e( 'Prishistorikk', 'catering-menu-manager' ); ?></h2>
				<?php $history = CMM_DB::price_history( 0, 200 ); ?>
				<?php if ( ! $history ) : ?>
					<p><?php esc_html_e( 'Ingen prisendringer registrert ennå.', 'catering-menu-manager' ); ?></p>
				<?php else : ?>
					<div class="cmm-table-scroll">
					<table class="widefat striped cmm-table">
						<thead><tr><th><?php esc_html_e( 'Dato', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Rett', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Pris', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Før', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Etter', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Endret av', 'catering-menu-manager' ); ?></th><th><?php esc_html_e( 'Hvordan', 'catering-menu-manager' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $history as $h ) : ?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $h['created_at'] ) ); ?></td>
								<td><?php echo esc_html( $h['dish_name'] ? $h['dish_name'] : __( '(slettet rett)', 'catering-menu-manager' ) ); ?></td>
								<td><?php echo 'price_child' === $h['field'] ? esc_html__( 'Barnepris', 'catering-menu-manager' ) : esc_html__( 'Pris', 'catering-menu-manager' ); ?></td>
								<td><?php echo null === $h['old_value'] ? '–' : esc_html( cmm_money( $h['old_value'] ) ); ?></td>
								<td><strong><?php echo null === $h['new_value'] ? '–' : esc_html( cmm_money( $h['new_value'] ) ); ?></strong></td>
								<td><?php echo esc_html( $h['user_name'] ); ?></td>
								<td><?php echo esc_html( CMM_DB::source_label( $h['source'] ) . ( $h['note'] ? ' – ' . $h['note'] : '' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Bulk price change: preview → apply/schedule.
	 */
	public static function handle_bulk_prices() {
		self::guard( 'cmm_bulk_prices' );
		$uid  = get_current_user_id();
		$page = admin_url( 'admin.php?page=cmm-prices' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( isset( $post['step'] ) && 'apply' === $post['step'] ) {
			$p = get_transient( 'cmm_bulk_preview_' . $uid );
			delete_transient( 'cmm_bulk_preview_' . $uid );
			if ( ! is_array( $p ) ) {
				self::back( $page, 'invalid' );
			}
			if ( $p['when'] ) {
				CMM_Prices::schedule( $p['scope'], $p['mode'], $p['value'], $p['rounding'], $p['apply_child'], $p['when'], $p['note'] );
				self::back( $page, 'scheduled' );
			}
			$count = CMM_Prices::apply( $p['scope'], $p['mode'], $p['value'], $p['rounding'], $p['apply_child'], 'bulk', $p['note'] );
			self::back( $page, $count ? 'applied' : 'nochange' );
		}

		$scope_type = isset( $post['scope'] ) ? sanitize_key( $post['scope'] ) : 'all';
		$scope      = array( 'type' => 'all', 'ids' => array() );
		if ( 'category' === $scope_type ) {
			$scope = array( 'type' => 'category', 'ids' => array( absint( $post['scope_category'] ) ) );
		} elseif ( 'menu' === $scope_type ) {
			$scope = array( 'type' => 'menu', 'ids' => array( absint( $post['scope_menu'] ) ) );
		}
		$value = cmm_parse_decimal( isset( $post['value'] ) ? $post['value'] : '' );
		if ( null === $value ) {
			self::back( $page, 'invalid' );
		}
		$direction = isset( $post['direction'] ) ? $post['direction'] : 'up';
		$unit      = ( isset( $post['unit'] ) && 'amount' === $post['unit'] ) ? 'amount' : 'percent';
		if ( 'set' === $direction ) {
			$mode = 'set';
		} else {
			$mode  = $unit;
			$value = 'down' === $direction ? -abs( $value ) : abs( $value );
		}
		$when = '';
		if ( isset( $post['when'] ) && 'later' === $post['when'] ) {
			$date = cmm_parse_date( isset( $post['date'] ) ? $post['date'] : '' );
			$time = cmm_parse_time( isset( $post['time'] ) ? $post['time'] : '' );
			if ( ! $date ) {
				self::back( $page, 'invalid' );
			}
			$when = $date . ' ' . ( $time ? $time : '00:00' );
			if ( strtotime( $when ) <= current_time( 'timestamp' ) ) {
				self::back( $page, 'past' );
			}
		}
		$rounding = isset( $post['rounding'] ) && array_key_exists( $post['rounding'], CMM_Prices::roundings() ) ? $post['rounding'] : 'none';
		set_transient(
			'cmm_bulk_preview_' . $uid,
			array(
				'scope'       => $scope,
				'mode'        => $mode,
				'value'       => $value,
				'rounding'    => $rounding,
				'apply_child' => ! empty( $post['apply_child'] ),
				'when'        => $when,
				'note'        => sanitize_text_field( isset( $post['note'] ) ? $post['note'] : '' ),
			),
			HOUR_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'preview', 1, $page ) );
		exit;
	}

	public static function handle_cancel_schedule() {
		self::guard( 'cmm_cancel_schedule' );
		CMM_Prices::cancel( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'cancelled' );
	}

	public static function handle_save_group() {
		self::guard( 'cmm_save_group' );
		$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( empty( $post['id'] ) && '' === trim( (string) ( isset( $post['name'] ) ? $post['name'] : '' ) ) ) {
			self::back( admin_url( 'admin.php?page=cmm-prices' ), 'invalid' );
		}
		CMM_DB::save_price_group( $post, absint( isset( $post['id'] ) ? $post['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'saved' );
	}

	public static function handle_delete_group() {
		self::guard( 'cmm_delete_group' );
		CMM_DB::delete_price_group( absint( isset( $_GET['id'] ) ? $_GET['id'] : 0 ) );
		self::back( admin_url( 'admin.php?page=cmm-prices' ), 'deleted' );
	}

	/* =====================================================================
	 * Import / export
	 * =================================================================== */

	public static function page_import() {
		$result = get_transient( 'cmm_import_result_' . get_current_user_id() );
		delete_transient( 'cmm_import_result_' . get_current_user_id() );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Import og eksport', 'catering-menu-manager' ); ?></h1>
			<?php if ( is_array( $result ) ) : ?>
				<?php if ( ! empty( $result['error'] ) ) : ?>
					<div class="notice notice-error"><p><?php echo esc_html( $result['error'] ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: 1: created, 2: updated */ __( 'Importen er ferdig: %1$d nye retter, %2$d oppdaterte.', 'catering-menu-manager' ), $result['created'], $result['updated'] ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>
			<div class="cmm-row cmm-row--top">
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Last ned menyen (eksport)', 'catering-menu-manager' ); ?></h2>
					<p><?php esc_html_e( 'Du får en fil som kan åpnes i Excel. Den kan også brukes som mal for import.', 'catering-menu-manager' ); ?></p>
					<p><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_export' ), 'cmm_export' ) ); ?>"><?php esc_html_e( 'Last ned Excel-fil (CSV)', 'catering-menu-manager' ); ?></a></p>
				</div>
				<div class="cmm-card">
					<h2><?php esc_html_e( 'Hent inn retter (import)', 'catering-menu-manager' ); ?></h2>
					<ol class="cmm-steps">
						<li><?php esc_html_e( 'Last ned filen til venstre og åpne den i Excel.', 'catering-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Endre eller legg til rader. La kolonneoverskriftene stå.', 'catering-menu-manager' ); ?></li>
						<li><?php esc_html_e( 'Lagre som «CSV UTF-8» og last opp her.', 'catering-menu-manager' ); ?></li>
					</ol>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cmm_import' ); ?>
						<input type="hidden" name="action" value="cmm_import">
						<p><input type="file" name="cmm_file" accept=".csv,text/csv" required></p>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="update" checked> <?php esc_html_e( 'Oppdater eksisterende retter og legg til nye', 'catering-menu-manager' ); ?></label>
						<label class="cmm-choice"><input type="radio" name="cmm_mode" value="add"> <?php esc_html_e( 'Bare legg til alle radene som nye retter', 'catering-menu-manager' ); ?></label>
						<p><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Importer', 'catering-menu-manager' ); ?></button></p>
					</form>
					<p class="cmm-hint"><?php esc_html_e( 'Prisendringer fra import lagres i prishistorikken. Kategorier og menyer som ikke finnes, blir opprettet.', 'catering-menu-manager' ); ?></p>
				</div>
			</div>
			<details class="cmm-card cmm-help">
				<summary><?php esc_html_e( 'Kolonner i filen', 'catering-menu-manager' ); ?></summary>
				<ul>
					<li><strong>ID</strong> – <?php esc_html_e( 'la stå tom for nye retter', 'catering-menu-manager' ); ?></li>
					<li><strong><?php esc_html_e( 'Prisenhet', 'catering-menu-manager' ); ?></strong> – person, piece, portion, kg, order, request</li>
					<li><strong><?php esc_html_e( 'Allergener', 'catering-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', cmm_allergens() ) ); ?></li>
					<li><strong><?php esc_html_e( 'Merking', 'catering-menu-manager' ); ?></strong> – <?php echo esc_html( implode( ', ', array_merge( cmm_diets(), cmm_badges() ) ) ); ?></li>
					<li><strong><?php esc_html_e( 'Fra-pris / Skjult', 'catering-menu-manager' ); ?></strong> – ja / nei</li>
					<li><strong><?php esc_html_e( 'Menyer', 'catering-menu-manager' ); ?></strong> – <?php esc_html_e( 'menynavn skilt med |', 'catering-menu-manager' ); ?></li>
				</ul>
			</details>
		</div>
		<?php
	}

	/* =====================================================================
	 * Settings
	 * =================================================================== */

	public static function page_settings() {
		$s        = cmm_settings();
		$defaults = cmm_default_settings();
		$year  = (int) cmm_now()->format( 'Y' );
		$users = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Innstillinger', 'catering-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form">
				<?php wp_nonce_field( 'cmm_save_settings' ); ?>
				<input type="hidden" name="action" value="cmm_save_settings">

				<div class="cmm-card">
					<h2><?php esc_html_e( 'Utseende på nettsiden', 'catering-menu-manager' ); ?></h2>
					<div class="cmm-row">
						<?php
						$colors = array(
							'accent_color' => __( 'Hovedfarge (knapper, overskrifter)', 'catering-menu-manager' ),
							'text_color'   => __( 'Tekstfarge', 'catering-menu-manager' ),
							'muted_color'  => __( 'Dempet tekst', 'catering-menu-manager' ),
							'bg_color'     => __( 'Bakgrunn', 'catering-menu-manager' ),
							'card_color'   => __( 'Bakgrunn på kort', 'catering-menu-manager' ),
						);
						foreach ( $colors as $k => $label ) :
							?>
							<div class="cmm-field">
								<label id="cmm-color-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
								<span class="cmm-color-pick" data-default="<?php echo esc_attr( $defaults[ $k ] ); ?>">
									<input type="hidden" class="cmm-color-pick__value" name="s[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $s[ $k ] ); ?>">
									<button type="button" class="cmm-color-pick__swatch" aria-label="<?php echo esc_attr( $label ); ?>"><span class="cmm-color-pick__chip" aria-hidden="true" style="background-color:<?php echo esc_attr( $s[ $k ] ); ?>"></span></button>
									<code class="cmm-color-pick__code"><?php echo esc_html( $s[ $k ] ); ?></code>
								</span>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="cmm-row">
						<p class="cmm-field"><label><?php esc_html_e( 'Skrifttype (tom eller «inherit» = samme som nettsiden)', 'catering-menu-manager' ); ?></label><input type="text" name="s[font_family]" value="<?php echo esc_attr( $s['font_family'] ); ?>" placeholder="inherit"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Skrifttype for overskrifter', 'catering-menu-manager' ); ?></label><input type="text" name="s[heading_font]" value="<?php echo esc_attr( $s['heading_font'] ); ?>" placeholder="inherit"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Tekststørrelse (px)', 'catering-menu-manager' ); ?></label><input type="number" min="12" max="24" name="s[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>" class="small-text"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Runde hjørner (px)', 'catering-menu-manager' ); ?></label><input type="number" min="0" max="30" name="s[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>" class="small-text"></p>
					</div>
					<div class="cmm-row">
						<p class="cmm-field"><label><?php esc_html_e( 'Standard utseende', 'catering-menu-manager' ); ?></label>
							<select name="s[default_layout]">
								<option value="list" <?php selected( 'list', $s['default_layout'] ); ?>><?php esc_html_e( 'Liste', 'catering-menu-manager' ); ?></option>
								<option value="grid" <?php selected( 'grid', $s['default_layout'] ); ?>><?php esc_html_e( 'Kort med bilder', 'catering-menu-manager' ); ?></option>
								<option value="compact" <?php selected( 'compact', $s['default_layout'] ); ?>><?php esc_html_e( 'Kompakt', 'catering-menu-manager' ); ?></option>
							</select>
						</p>
						<label class="cmm-choice"><input type="checkbox" name="s[show_images]" value="1" <?php checked( $s['show_images'] ); ?>> <?php esc_html_e( 'Vis bilder som standard', 'catering-menu-manager' ); ?></label>
					</div>
				</div>

				<div class="cmm-card">
					<h2><?php esc_html_e( 'Priser', 'catering-menu-manager' ); ?></h2>
					<div class="cmm-row">
						<p class="cmm-field"><label><?php esc_html_e( 'Valuta', 'catering-menu-manager' ); ?></label><input type="text" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></p>
						<p class="cmm-field"><label><?php esc_html_e( 'Visning', 'catering-menu-manager' ); ?></label>
							<select name="s[currency_position]">
								<option value="after" <?php selected( 'after', $s['currency_position'] ); ?>>249 kr</option>
								<option value="before" <?php selected( 'before', $s['currency_position'] ); ?>>kr 249</option>
								<option value="dash" <?php selected( 'dash', $s['currency_position'] ); ?>>249,-</option>
							</select>
						</p>
						<p class="cmm-field"><label><?php esc_html_e( 'Desimaler', 'catering-menu-manager' ); ?></label>
							<select name="s[decimals]"><option value="0" <?php selected( 0, (int) $s['decimals'] ); ?>>0</option><option value="2" <?php selected( 2, (int) $s['decimals'] ); ?>>2</option></select>
						</p>
					</div>
				</div>

				<div class="cmm-card">
					<h2><?php esc_html_e( 'Helligdager og feriedager', 'catering-menu-manager' ); ?></h2>
					<p class="cmm-hint"><?php esc_html_e( 'På disse datoene kan kundene ikke bestille (gjelder alle menyer som bruker felles helligdager). Én dato per linje, f.eks. 17.05.2027.', 'catering-menu-manager' ); ?></p>
					<textarea name="s[holidays]" rows="8" class="large-text"><?php echo esc_textarea( implode( "\n", array_map( array( 'CMM_Quote', 'format_date' ), cmm_parse_date_list( $s['holidays'] ) ) ) ); ?></textarea>
					<p>
						<button type="submit" name="add_holidays" value="<?php echo esc_attr( $year ); ?>" class="cmm-btn"><?php echo esc_html( sprintf( /* translators: %d: year */ __( 'Legg til norske helligdager for %d', 'catering-menu-manager' ), $year ) ); ?></button>
						<button type="submit" name="add_holidays" value="<?php echo esc_attr( $year + 1 ); ?>" class="cmm-btn"><?php echo esc_html( sprintf( /* translators: %d: year */ __( 'Legg til norske helligdager for %d', 'catering-menu-manager' ), $year + 1 ) ); ?></button>
					</p>
				</div>

				<div class="cmm-card">
					<h2><?php esc_html_e( 'Tilgang', 'catering-menu-manager' ); ?></h2>
					<p><?php esc_html_e( 'Gi en ansatt tilgang bare til menyen: Gå til Brukere → Legg til ny, og velg rollen «Menyansvarlig». Personen kan da endre retter, menyer og priser – men ikke resten av nettsiden.', 'catering-menu-manager' ); ?></p>
					<?php if ( $users ) : ?>
						<p><strong><?php esc_html_e( 'Menyansvarlige nå:', 'catering-menu-manager' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
					<?php endif; ?>
					<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Legg til bruker', 'catering-menu-manager' ); ?></a></p>
				</div>

				<div class="cmm-savebar"><button type="submit" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Lagre innstillinger', 'catering-menu-manager' ); ?></button></div>
			</form>
		</div>
		<?php
	}

	public static function handle_save_settings() {
		self::guard( 'cmm_save_settings', 'cmm_manage_settings' );
		$in  = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$d   = cmm_default_settings();
		$out = array();
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'bg_color', 'card_color' ) as $k ) {
			$c         = sanitize_hex_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		foreach ( array( 'font_family', 'heading_font', 'currency' ) as $k ) {
			$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}
		$out['currency']          = $out['currency'] ? $out['currency'] : 'kr';
		$out['currency_position'] = in_array( isset( $in['currency_position'] ) ? $in['currency_position'] : '', array( 'after', 'before', 'dash' ), true ) ? $in['currency_position'] : 'after';
		$out['decimals']          = 2 === (int) ( isset( $in['decimals'] ) ? $in['decimals'] : 0 ) ? 2 : 0;
		$out['font_size']         = max( 12, min( 24, absint( isset( $in['font_size'] ) ? $in['font_size'] : 16 ) ) );
		$out['radius']            = max( 0, min( 30, absint( isset( $in['radius'] ) ? $in['radius'] : 10 ) ) );
		$out['default_layout']    = in_array( isset( $in['default_layout'] ) ? $in['default_layout'] : '', array( 'list', 'grid', 'compact' ), true ) ? $in['default_layout'] : 'list';
		foreach ( array( 'show_images' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$holidays = cmm_parse_date_list( isset( $in['holidays'] ) ? $in['holidays'] : '' );
		$msg      = 'saved';
		if ( ! empty( $_POST['add_holidays'] ) ) {
			$year     = absint( $_POST['add_holidays'] );
			$holidays = array_values( array_unique( array_merge( $holidays, cmm_norwegian_holidays( $year ) ) ) );
			sort( $holidays );
			$msg = 'holidays';
		}
		$out['holidays'] = implode( "\n", $holidays );
		update_option( 'cmm_settings', $out );
		self::back( admin_url( 'admin.php?page=cmm-settings' ), $msg );
	}
}
