<?php
/**
 * Images of dishes and categories: safe choices and safe uploads.
 *
 * Images are chosen in the WordPress media library (wp.media); WordPress
 * itself handles the upload (nonce, "upload_files" capability, allowed file
 * types, real type of the file). On top of that:
 *
 *  1. Only an attachment that is really an image in an allowed format is
 *     saved (cmm_image_id()) – an id typed into a request, another file
 *     type or an SVG (can hold script) is refused and stored as "no image".
 *  2. A "Menu manager" (who has no other need for files) can upload only
 *     images, and each upload must be a real image: its content is read,
 *     the file name or the type the browser claims is not trusted.
 *  3. Images are shown with wp_get_attachment_image() / esc_url().
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Images {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'upload_mimes', array( __CLASS__, 'upload_mimes' ), 99, 2 );
		add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'check_upload' ) );
		add_filter( 'wp_handle_sideload_prefilter', array( __CLASS__, 'check_upload' ) );
	}

	/**
	 * Allowed image formats: extension(s) => MIME type.
	 *
	 * @return array
	 */
	public static function mimes() {
		return array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
		);
	}

	/**
	 * Uploads by this user are limited to images: a menu manager (can manage
	 * the menu, but not posts or the site).
	 *
	 * @param WP_User|int|null $user User (default: current).
	 * @return bool
	 */
	public static function images_only( $user = null ) {
		$user = $user ? ( $user instanceof WP_User ? $user : get_userdata( (int) $user ) ) : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		return $user->has_cap( 'cmm_manage_menu' ) && ! $user->has_cap( 'edit_posts' ) && ! $user->has_cap( 'manage_options' );
	}

	/**
	 * Menu managers: only image types in the upload dialog and on the server.
	 *
	 * @param array            $mimes Allowed types.
	 * @param WP_User|int|null $user  User.
	 * @return array
	 */
	public static function upload_mimes( $mimes, $user = null ) {
		return self::images_only( $user ) ? array_intersect( $mimes, self::mimes() ) : $mimes;
	}

	/**
	 * Menu managers: the uploaded file must really be an image in an allowed
	 * format (read from its content).
	 *
	 * @param array $file Upload ($_FILES item).
	 * @return array
	 */
	public static function check_upload( $file ) {
		if ( ! self::images_only() || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) ) {
			return $file;
		}
		$info = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $file['tmp_name'] ) : @getimagesize( $file['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$mime = is_array( $info ) && ! empty( $info['mime'] ) ? $info['mime'] : '';
		if ( ! $mime || ! in_array( $mime, self::mimes(), true ) ) {
			$file['error'] = __( 'This file is not an image in an allowed format (JPG, PNG, GIF, WebP or AVIF).', 'restaurant-menu-manager' );
		}
		return $file;
	}
}

/**
 * A valid image attachment id, or 0. For every image the plugin saves.
 *
 * @param mixed $id Attachment id from a request.
 * @return int
 */
function cmm_image_id( $id ) {
	// A whole positive number only ("20abc" or -20 are not ids).
	if ( is_string( $id ) ) {
		$id = ctype_digit( $id ) ? (int) $id : 0;
	}
	$id = is_int( $id ) && $id > 0 ? $id : 0;
	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
		return 0;
	}
	return in_array( get_post_mime_type( $id ), CMM_Images::mimes(), true ) ? $id : 0;
}

/**
 * The focus point of a picture, as saved: “30 40” – per cent from the left
 * and from the top; anything else, or the centre: ''.
 *
 * @param mixed $focus Raw.
 * @return string
 */
function cmm_image_focus( $focus ) {
	if ( ! is_string( $focus ) || ! preg_match( '/^(\d{1,3}) (\d{1,3})$/', $focus, $m ) ) {
		return '';
	}
	$focus = min( 100, (int) $m[1] ) . ' ' . min( 100, (int) $m[2] );
	return '50 50' === $focus ? '' : $focus;
}

/**
 * The proportions on each screen: set, else the larger screen's, else the standard.
 *
 * @param array $pairs 'd' | 't' | 'm' => [ width, height ] ('' = not set).
 * @param array $std   'd' | 't' | 'm' => [ width, height ].
 * @return array 'd' | 't' | 'm' => [ width, height ].
 */
function cmm_ratio_chain( $pairs, $std ) {
	$prev = null;
	$out  = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$prev        = ! empty( $pairs[ $dev ][0] ) ? $pairs[ $dev ] : $prev;
		$out[ $dev ] = $prev ? $prev : $std[ $dev ];
	}
	return $out;
}

/**
 * The attributes of a picture cut to proportions (object-fit: cover):
 *
 *  - its focus point, as close to the middle of what is seen as the picture
 *    allows, on each screen (--cmm-fp-d / -t / -m, read by the CSS);
 *  - its srcset. The browser chooses a file by the width of the frame, but a
 *    wide picture in an upright frame is drawn wider than the frame – the
 *    file would be too small and blurred. Each file is given as wide as the
 *    part of it that is seen (on the screen that cuts the most).
 *
 * @param int    $id     Attachment id.
 * @param string $size   Image size.
 * @param string $focus  cmm_image_focus().
 * @param array  $ratios 'd' | 't' | 'm' => [ width, height ].
 * @return array Attribute => value.
 */
function cmm_crop_attrs( $id, $size, $focus, $ratios ) {
	$focus = cmm_image_focus( $focus );
	$point = '' === $focus ? array() : array_map( 'intval', explode( ' ', $focus ) );
	$src   = wp_get_attachment_image_src( $id, $size );
	$pic   = $src && $src[1] > 0 && $src[2] > 0 ? $src[1] / $src[2] : 0;
	$seen  = 1; // The part of the picture's width that is seen.
	$style = '';
	foreach ( $ratios as $dev => $pair ) {
		$part = $pic && $pair[0] > 0 && $pair[1] > 0 ? ( $pair[0] / $pair[1] ) / $pic : 1;
		$seen = min( $seen, $part );
		if ( $point ) {
			$style .= '--cmm-fp-' . $dev . ':' . cmm_focus_position( $point[0], $part ) . ' ' . cmm_focus_position( $point[1], 1 / $part ) . ';';
		}
	}
	$attrs = $style ? array( 'style' => $style ) : array();
	if ( $seen < 0.99 ) {
		$set   = wp_get_attachment_image_srcset( $id, $size );
		$sizes = wp_get_attachment_image_sizes( $id, $size );
		if ( $set && $sizes ) {
			$attrs['srcset'] = preg_replace_callback(
				'/ (\d+)w(?=,|$)/',
				static function ( $m ) use ( $seen ) {
					return ' ' . max( 1, (int) round( $m[1] * $seen ) ) . 'w';
				},
				$set
			);
			$attrs['sizes']  = $sizes;
		}
	}
	return $attrs;
}

/**
 * Where a picture stands in its frame in one direction (object-position), so
 * that the point is in the middle, or as near to it as the picture's edge allows.
 *
 * @param int   $point Per cent of the picture.
 * @param float $part  The part of the picture that is seen (1 or more: all of it).
 * @return string
 */
function cmm_focus_position( $point, $part ) {
	$pos = $part < 0.999 ? ( $point - 50 * $part ) / ( 1 - $part ) : 50;
	return number_format( max( 0, min( 100, $pos ) ), 1, '.', '' ) . '%';
}
