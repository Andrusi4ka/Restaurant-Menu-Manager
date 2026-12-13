<?php
/**
 * Updates the translation files from the code:
 *
 *   php tools/make-languages.php <path to a WordPress install>
 *
 * - finds every __(), _e(), esc_html__(), _n() … with our text domain;
 * - writes languages/restaurant-menu-manager.pot;
 * - updates each languages/restaurant-menu-manager-{locale}.po: keeps the
 *   translations it has, adds new texts with an empty translation, drops
 *   texts that are gone, and lists what is still untranslated;
 * - compiles each .po to .mo (texts without a translation stay English).
 *
 * New language: copy the .pot to restaurant-menu-manager-{locale}.po, set the
 * "Language" and "Plural-Forms" headers, translate, run this script. It then
 * shows up under Settings → Language.
 *
 * Uses WordPress's own PO/MO classes (wp-includes/pomo), nothing else.
 * Not part of the installable plugin (export-ignore in .gitattributes).
 *
 * @package CateringMenuManager
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
if ( empty( $argv[1] ) || ! is_file( rtrim( $argv[1], '/\\' ) . '/wp-includes/pomo/po.php' ) ) {
	fwrite( STDERR, "Usage: php tools/make-languages.php <path to a WordPress install>\n" );
	exit( 1 );
}

$wp     = rtrim( $argv[1], '/\\' );
$plugin = dirname( __DIR__ );
$domain = 'restaurant-menu-manager';

define( 'ABSPATH', $wp . '/' );
if ( ! function_exists( 'array_last' ) ) {
	// Used by wp-includes/pomo on WordPress 7 (PHP 8.5 has it built in).
	function array_last( $a ) {
		return $a ? $a[ array_key_last( $a ) ] : null;
	}
}
require $wp . '/wp-includes/pomo/translations.php';
require $wp . '/wp-includes/pomo/po.php';
require $wp . '/wp-includes/pomo/mo.php';

// Function => roles of its arguments (s = singular, p = plural, c = context, n = number).
$functions = array(
	'__'         => array( 's' ),
	'_e'         => array( 's' ),
	'esc_html__' => array( 's' ),
	'esc_html_e' => array( 's' ),
	'esc_attr__' => array( 's' ),
	'esc_attr_e' => array( 's' ),
	'_x'         => array( 's', 'c' ),
	'_ex'        => array( 's', 'c' ),
	'esc_html_x' => array( 's', 'c' ),
	'esc_attr_x' => array( 's', 'c' ),
	'_n'         => array( 's', 'p', 'n' ),
	'_nx'        => array( 's', 'p', 'n', 'c' ),
	'_n_noop'    => array( 's', 'p' ),
	'_nx_noop'   => array( 's', 'p', 'c' ),
);

/**
 * Value of a single string-literal argument, or null.
 *
 * @param array $arg Tokens of the argument.
 */
function cmm_tool_literal( $arg ) {
	if ( 1 !== count( $arg ) || ! is_array( $arg[0] ) || T_CONSTANT_ENCAPSED_STRING !== $arg[0][0] ) {
		return null;
	}
	$raw = $arg[0][1];
	$q   = $raw[0];
	$in  = substr( $raw, 1, -1 );
	if ( "'" === $q ) {
		return str_replace( array( "\\\\", "\\'" ), array( "\\", "'" ), $in );
	}
	return stripcslashes( $in );
}

$entries = array();
$files   = array_merge( glob( "$plugin/*.php" ), glob( "$plugin/includes/*.php" ), glob( "$plugin/includes/*/*.php" ), glob( "$plugin/includes/*/*/*.php" ) ); // The classes and their parts (admin/, frontend/, helpers/ …).
foreach ( $files as $file ) {
	$tokens = token_get_all( file_get_contents( $file ) );
	$count  = count( $tokens );
	$rel    = ltrim( str_replace( '\\', '/', substr( $file, strlen( $plugin ) ) ), '/' );
	for ( $i = 0; $i < $count; $i++ ) {
		$t = $tokens[ $i ];
		if ( ! is_array( $t ) || T_STRING !== $t[0] || ! isset( $functions[ $t[1] ] ) ) {
			continue;
		}
		$j = $i - 1;
		while ( $j >= 0 && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
			$j--;
		}
		if ( $j >= 0 && is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION ), true ) ) {
			continue;
		}
		$k = $i + 1;
		while ( $k < $count && is_array( $tokens[ $k ] ) && T_WHITESPACE === $tokens[ $k ][0] ) {
			$k++;
		}
		if ( $k >= $count || '(' !== $tokens[ $k ] ) {
			continue;
		}
		$depth = 0;
		$args  = array();
		$cur   = array();
		for ( $m = $k; $m < $count; $m++ ) {
			$tk = $tokens[ $m ];
			if ( '(' === $tk || '[' === $tk ) {
				$depth++;
				if ( 1 === $depth ) {
					continue;
				}
			}
			if ( ')' === $tk || ']' === $tk ) {
				$depth--;
				if ( 0 === $depth ) {
					$args[] = $cur;
					break;
				}
			}
			if ( ',' === $tk && 1 === $depth ) {
				$args[] = $cur;
				$cur    = array();
				continue;
			}
			if ( is_array( $tk ) && in_array( $tk[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			$cur[] = $tk;
		}
		if ( cmm_tool_literal( end( $args ) ) !== $domain ) {
			fwrite( STDERR, "Skipped (other or no text domain): $rel:{$t[2]}\n" );
			continue;
		}
		$e = array();
		foreach ( $functions[ $t[1] ] as $pos => $role ) {
			if ( 'n' === $role ) {
				continue;
			}
			$v = isset( $args[ $pos ] ) ? cmm_tool_literal( $args[ $pos ] ) : null;
			if ( null === $v ) {
				fwrite( STDERR, "Skipped (not a plain string): $rel:{$t[2]}\n" );
				continue 2;
			}
			$e[ $role ] = $v;
		}
		$key = ( isset( $e['c'] ) ? $e['c'] . "\x04" : '' ) . $e['s'];
		if ( ! isset( $entries[ $key ] ) ) {
			$entries[ $key ] = array(
				'singular'   => $e['s'],
				'plural'     => isset( $e['p'] ) ? $e['p'] : null,
				'context'    => isset( $e['c'] ) ? $e['c'] : null,
				'references' => array(),
			);
		}
		$entries[ $key ]['references'][] = "$rel:{$t[2]}";
	}
}

/**
 * Translation_Entry for a found text.
 *
 * @param array $e            Found text.
 * @param array $translations Translations.
 */
function cmm_tool_entry( $e, $translations = array() ) {
	$args = array(
		'singular'     => $e['singular'],
		'references'   => array_values( array_unique( $e['references'] ) ),
		'translations' => $translations,
	);
	if ( null !== $e['plural'] ) {
		$args['plural']    = $e['plural'];
		$args['is_plural'] = true;
	}
	if ( null !== $e['context'] ) {
		$args['context'] = $e['context'];
	}
	return new Translation_Entry( $args );
}

$headers = array(
	'Project-Id-Version'        => 'Restaurant Menu Manager',
	'MIME-Version'              => '1.0',
	'Content-Type'              => 'text/plain; charset=UTF-8',
	'Content-Transfer-Encoding' => '8bit',
	'Plural-Forms'              => 'nplurals=2; plural=(n != 1);',
	'X-Domain'                  => $domain,
);

if ( ! is_dir( "$plugin/languages" ) ) {
	mkdir( "$plugin/languages" );
}
$pot = new PO();
$pot->set_headers( $headers );
foreach ( $entries as $e ) {
	$pot->add_entry( cmm_tool_entry( $e ) );
}
$pot->export_to_file( "$plugin/languages/$domain.pot" );
echo count( $entries ) . " texts → languages/$domain.pot\n";

foreach ( glob( "$plugin/languages/$domain-*.po" ) as $po_file ) {
	$locale = substr( basename( $po_file, '.po' ), strlen( $domain ) + 1 );
	$old    = new PO();
	$old->import_from_file( $po_file );

	$new = new PO();
	$new->set_headers( array_merge( $headers, $old->headers ) );
	$missing = array();
	foreach ( $entries as $key => $e ) {
		$translations = isset( $old->entries[ $key ] ) ? array_values( array_filter( $old->entries[ $key ]->translations, 'strlen' ) ) : array();
		if ( ! $translations ) {
			$missing[] = $e['singular'];
		}
		$new->add_entry( cmm_tool_entry( $e, isset( $old->entries[ $key ] ) ? $old->entries[ $key ]->translations : array() ) );
	}
	$new->export_to_file( $po_file );

	$mo = new MO();
	$mo->set_headers( $new->headers );
	foreach ( $new->entries as $entry ) {
		if ( array_filter( $entry->translations, 'strlen' ) ) {
			$mo->add_entry( $entry );
		}
	}
	$mo->export_to_file( "$plugin/languages/$domain-$locale.mo" );

	printf( "%s: %d of %d translated\n", $locale, count( $entries ) - count( $missing ), count( $entries ) );
	foreach ( $missing as $text ) {
		echo "  untranslated: $text\n";
	}
}
