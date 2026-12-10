<?php
/**
 * Every article and every book chapter has a featured image.
 *
 * A chapter with none takes its book's cover; an article (post) with none
 * takes the theme's default image (assets/img/default-featured.webp), which
 * is added to the Media Library once, the first time an administrator opens
 * the dashboard. A featured image set by hand always wins.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The attachment ID of the default featured image, or 0.
 */
function ifo_default_featured_id() {
	$id = (int) get_option( 'ifo_default_featured', 0 );
	return ( $id && 'attachment' === get_post_type( $id ) ) ? $id : 0;
}

/**
 * Add the default image to the Media Library once.
 */
add_action(
	'admin_init',
	static function () {
		if ( ifo_default_featured_id() || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$src = IFO_DIR . '/assets/img/default-featured.webp';
		$up  = wp_upload_dir();
		if ( ! is_readable( $src ) || ! empty( $up['error'] ) ) {
			return;
		}
		$dest = trailingslashit( $up['path'] ) . 'ifo-default-featured.webp';
		if ( ! file_exists( $dest ) && ! copy( $src, $dest ) ) {
			return;
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => 'Isma’il Al Faruqi',
				'post_status'    => 'inherit',
			),
			$dest
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
		update_post_meta( $id, '_wp_attachment_image_alt', 'Isma’il Al Faruqi' );
		update_option( 'ifo_default_featured', $id, false );
	}
);

/**
 * Supply the fallback where `_thumbnail_id` is empty.
 */
function ifo_featured_fallback( $value, $object_id, $meta_key, $single ) {
	if ( '_thumbnail_id' !== $meta_key && '' !== $meta_key ) {
		return $value;
	}
	if ( '' === $meta_key || is_admin() && ! wp_doing_ajax() ) {
		return $value; // Full meta reads and the editor see the real value.
	}
	$type = get_post_type( $object_id );
	if ( 'post' !== $type && 'ifo_book' !== $type ) {
		return $value;
	}
	remove_filter( 'get_post_metadata', 'ifo_featured_fallback', 10 );
	$own = (int) get_post_meta( $object_id, '_thumbnail_id', true );
	$id  = 0;
	if ( ! $own ) {
		if ( 'ifo_book' === $type ) {
			$parent = wp_get_post_parent_id( $object_id );
			$id     = $parent ? (int) get_post_meta( $parent, '_thumbnail_id', true ) : 0;
		} else {
			$id = ifo_default_featured_id();
		}
	}
	add_filter( 'get_post_metadata', 'ifo_featured_fallback', 10, 4 );
	if ( ! $id ) {
		return $value;
	}
	return $single ? $id : array( $id );
}
add_filter( 'get_post_metadata', 'ifo_featured_fallback', 10, 4 );
