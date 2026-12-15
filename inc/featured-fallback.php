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
				'post_title'     => 'Isma’il al Faruqi',
				'post_status'    => 'inherit',
			),
			$dest
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
		update_post_meta( $id, '_wp_attachment_image_alt', 'Isma’il al Faruqi' );
		update_option( 'ifo_default_featured', $id, false );
	}
);

/**
 * Supply the fallback where `_thumbnail_id` is empty.
 *
 * @param mixed  $value     Existing metadata filter value.
 * @param int    $object_id Post ID.
 * @param string $meta_key  Metadata key.
 * @param bool   $single    Whether a single value was requested.
 * @return mixed
 */
function ifo_featured_fallback( $value, $object_id, $meta_key, $single ) {
	if ( '_thumbnail_id' !== $meta_key && '' !== $meta_key ) {
		return $value;
	}
	if ( '' === $meta_key || ( is_admin() && ! wp_doing_ajax() ) ) {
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

/**
 * Sites that imported the articles before they had images: give each seeded
 * article its image from the seed, once, unless one was set by hand.
 */
add_action(
	'admin_init',
	static function () {
		if ( '1' === get_option( 'ifo_featured_backfill' ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'ifo_seed_data' ) ) {
			return;
		}
		$seed = ifo_seed_data();
		if ( is_wp_error( $seed ) || empty( $seed['posts'] ) ) {
			return;
		}
		$need = array();
		$todo = array();
		remove_filter( 'get_post_metadata', 'ifo_featured_fallback', 10 );
		foreach ( $seed['posts'] as $item ) {
			if ( empty( $item['featured'] ) || empty( $item['slug'] ) ) {
				continue;
			}
			$id = ifo_seed_find( 'post', $item['slug'] );
			if ( $id && ! get_post_meta( $id, '_thumbnail_id', true ) ) {
				$todo[ $id ]               = $item['featured'];
				$need[ $item['featured'] ] = true;
			}
		}
		add_filter( 'get_post_metadata', 'ifo_featured_fallback', 10, 4 );
		if ( $todo ) {
			$media  = array_filter( (array) $seed['media'], static fn( $m ) => isset( $m['file'], $need[ $m['file'] ] ) );
			$report = array( 'errors' => array(), 'media' => 0 );
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$map = ifo_seed_media( $media, $report );
			foreach ( $todo as $id => $file ) {
				if ( isset( $map[ $file ] ) ) {
					set_post_thumbnail( $id, $map[ $file ]['id'] );
				}
			}
		}
		update_option( 'ifo_featured_backfill', '1', false );
	}
);
