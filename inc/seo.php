<?php
/**
 * Rank Math focus keywords, SEO titles and meta descriptions.
 *
 * The content/seo.json file gives a focus keyword for every article, book and chapter
 * (each checked to occur in its text). On the first dashboard visit after a
 * theme update, every listed post gets, in Rank Math's own fields:
 * - rank_math_focus_keyword: the keyword;
 * - rank_math_title: the title, opened by the keyword when it does not already;
 * - rank_math_description: up to 155 characters from the text, taken from the
 *   first sentence that contains the keyword.
 * A field changed by hand in Rank Math is left alone: the theme only writes
 * fields that are empty or still hold the value it wrote last time.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta description: the first sentence containing the keyword, cut to 155 characters.
 *
 * @param WP_Post $post Post.
 * @param string  $kw   Focus keyword.
 * @return string
 */
function ifo_seo_description( $post, $kw ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $post->post_excerpt . ' ' . $post->post_content ) ) ) );
	$text = preg_replace( '/\[\^[^\]]+\]:?/u', '', $text );
	$fold = remove_accents( mb_strtolower( $text ) );
	$at   = mb_strpos( $fold, remove_accents( mb_strtolower( $kw ) ) );
	if ( false === $at ) {
		return wp_html_excerpt( $text, 152, '…' );
	}
	// Start at the sentence that holds the keyword.
	$before = mb_substr( $text, 0, $at );
	$start  = max( (int) mb_strrpos( $before, '. ' ), (int) mb_strrpos( $before, '? ' ), (int) mb_strrpos( $before, '! ' ) );
	$start  = $start ? $start + 2 : 0;
	if ( $at - $start > 100 ) {
		$start = $at - 40;
	}
	$out = preg_replace( '/^[\s.،]+|[\s.،]+$/u', '', mb_substr( $text, $start ) );
	if ( mb_strlen( $out ) > 155 ) {
		$out = mb_substr( $out, 0, 152 );
		$space = mb_strrpos( $out, ' ' );
		$out = ( $space ? mb_substr( $out, 0, $space ) : $out ) . '…';
	}
	return $out;
}

/**
 * Write one post's Rank Math fields.
 *
 * @param int    $id Post ID.
 * @param string $kw Focus keyword.
 */
function ifo_seo_apply( $id, $kw ) {
	$post = get_post( $id );
	if ( ! $post || '' === $kw ) {
		return;
	}
	$title = get_the_title( $post );
	// Rank Math scores a title best when it opens with the keyword.
	$seo   = 0 === mb_stripos( remove_accents( $title ), remove_accents( $kw ) )
		? '%title% %sep% %sitename%'
		: ( preg_match( '/\p{Arabic}/u', $kw ) ? $kw : mb_convert_case( $kw, MB_CASE_TITLE ) ) . ': ' . $title . ' %sep% %sitename%';
	$want  = array(
		'rank_math_focus_keyword' => $kw,
		'rank_math_title'         => $seo,
		'rank_math_description'   => ifo_seo_description( $post, $kw ),
	);
	$last  = (array) get_post_meta( $id, '_ifo_seo_auto', true );
	$written = array();
	foreach ( $want as $key => $value ) {
		$now = (string) get_post_meta( $id, $key, true );
		if ( '' === $now || ( isset( $last[ $key ] ) && $now === $last[ $key ] ) ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
			if ( get_post_meta( $id, $key, true ) === $value ) {
				$written[ $key ] = $value;
			}
		}
	}
	// A suggested value that coincides with a manual edit is still a manual edit.
	update_post_meta( $id, '_ifo_seo_auto', wp_slash( $written ) );

	// Featured image alt text with the keyword, when the image is this post's own.
	$thumb = (int) get_post_meta( $id, '_thumbnail_id', true );
	if ( $thumb ) {
		global $wpdb;
		$users = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %d", $thumb ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$alt   = (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true );
		if ( 1 === $users && false === mb_stripos( $alt, $kw ) ) {
			update_post_meta( $thumb, '_wp_attachment_image_alt', trim( $alt ? $alt . ' — ' . $kw : $title . ' — ' . $kw ) );
		}
	}
}

// On a post's own page, its featured image carries the keyword in its alt text.
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment ) {
		if ( ! is_singular() ) {
			return $attr;
		}
		$id = get_queried_object_id();
		$kw = (string) get_post_meta( $id, 'rank_math_focus_keyword', true );
		if ( $kw && (int) get_post_thumbnail_id( $id ) === (int) $attachment->ID && false === mb_stripos( (string) ( $attr['alt'] ?? '' ), $kw ) ) {
			$attr['alt'] = trim( ( $attr['alt'] ?? '' ) ? $attr['alt'] . ' — ' . $kw : get_the_title( $id ) . ' — ' . $kw );
		}
		return $attr;
	},
	10,
	2
);

add_action(
	'admin_init',
	static function () {
		$file = IFO_DIR . '/content/seo.json';
		if ( ! current_user_can( 'manage_options' ) || ! is_readable( $file ) ) {
			return;
		}
		$stamp = IFO_VERSION . ':' . md5_file( $file );
		if ( get_option( 'ifo_rm_seo' ) === $stamp ) {
			return;
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) ) {
			return;
		}
		foreach ( (array) ( $data['posts'] ?? array() ) as $slug => $kw ) {
			$found = get_posts( array( 'name' => $slug, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( $found ) {
				ifo_seo_apply( $found[0], $kw );
			}
		}
		foreach ( (array) ( $data['books'] ?? array() ) as $book_slug => $map ) {
			$book = get_posts( array( 'name' => $book_slug, 'post_type' => 'ifo_book', 'post_parent' => 0, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( ! $book ) {
				continue;
			}
			foreach ( (array) $map as $slug => $kw ) {
				if ( '' === $slug ) {
					ifo_seo_apply( $book[0], $kw );
					continue;
				}
				$ch = get_posts( array( 'name' => $slug, 'post_type' => 'ifo_book', 'post_parent' => $book[0], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
				if ( $ch ) {
					ifo_seo_apply( $ch[0], $kw );
				}
			}
		}
		// Chapters added later (book update) are picked up on the next run.
		update_option( 'ifo_rm_seo', $stamp, false );
	},
	20
);

// A new chapter from the book update: fill it in straight away.
add_action(
	'save_post_ifo_book',
	static function ( $id, $post ) {
		if ( wp_is_post_revision( $id ) || ! $post->post_parent ) {
			return;
		}
		static $data = null;
		if ( null === $data ) {
			$file = IFO_DIR . '/content/seo.json';
			$data = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$book = urldecode( get_post_field( 'post_name', $post->post_parent ) );
		$kw   = $data['books'][ $book ][ urldecode( $post->post_name ) ] ?? '';
		if ( $kw && ! get_post_meta( $id, 'rank_math_focus_keyword', true ) ) {
			ifo_seo_apply( $id, $kw );
		}
	},
	20,
	2
);
