<?php
/**
 * Rank Math focus keywords, SEO titles and meta descriptions.
 *
 * The content/seo.json file gives a focus keyword for every article, book and chapter
 * (each checked to occur in its text). On the first dashboard visit after a
 * theme update, every listed post gets, in Rank Math's own fields:
 * - rank_math_focus_keyword: the keyword;
 * - rank_math_title: the title, opened by the keyword when it does not contain
 *   it, with the book or site name after it where that fits in 60 characters;
 * - rank_math_description: up to 155 characters of whole sentences from the
 *   text, starting with one that contains the keyword.
 * A field changed by hand in Rank Math is left alone: the theme only writes
 * fields that are empty or still hold the value it wrote last time.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text in the form used to look for a keyword: lower case, no accents, one
 * kind of apostrophe.
 *
 * @param string $text Text.
 * @return string
 */
function ifo_seo_fold( $text ) {
	return str_replace( array( '’', '‘', '`', 'ʿ', 'ʾ' ), "'", remove_accents( mb_strtolower( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) ) );
}

/**
 * The sentences of a post, headings and note marks left out.
 *
 * @param WP_Post $post Post.
 * @return string[]
 */
function ifo_seo_sentences( $post ) {
	$html = $post->post_excerpt . "\n\n" . strip_shortcodes( $post->post_content );
	$html = preg_replace( '~<h[1-6]\b.*?</h[1-6]>|<sup\b.*?</sup>|<!--.*?-->|\[\^[^\]]+\]:?~su', '', $html );
	$html = preg_replace( '~</(?:p|li|blockquote|div|td|figcaption)>|<br\s*/?>~i', "\n\n", $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$out  = array();
	foreach ( preg_split( '/\R\s*\R/u', $text ) as $para ) {
		$para = trim( preg_replace( '/\s+/u', ' ', $para ) );
		// Not after an initial or a common abbreviation, and only before a capital, a quotation mark or Arabic.
		$parts = '' === $para ? array() : preg_split( '/(?<=[.?!؟]|[.?!؟][”’"\')])(?<!\b\p{Lu}\.)(?<!\b(?:Dr|Mr|Ms|St|pp|ed|tr|cf|no|ch)\.)(?<!\b(?:Mrs|vol|Vol)\.)(?<!\bProf\.)\s+(?=[\p{Lu}“"‘\p{Arabic}])/u', $para );
		foreach ( (array) $parts as $part ) {
			if ( '' !== trim( $part ) ) {
				$out[] = trim( $part );
			}
		}
	}
	return $out;
}

/**
 * Meta description: whole sentences from the text, starting with the first one
 * that has the keyword within reach, cut to 155 characters between words.
 *
 * @param WP_Post $post Post.
 * @param string  $kw   Focus keyword.
 * @return string
 */
function ifo_seo_description( $post, $kw ) {
	$sentences = ifo_seo_sentences( $post );
	$fold      = ifo_seo_fold( $kw );
	$start     = null;
	$clean     = null;
	foreach ( $sentences as $i => $sentence ) {
		// A list number, a rule or the tail of a broken line is no opening.
		if ( ! preg_match( '/^[“"‘\']?[\p{Lu}\p{Arabic}]/u', $sentence ) ) {
			continue;
		}
		if ( null === $clean && mb_strlen( $sentence ) > 40 ) {
			$clean = $i;
		}
		$at = '' === $fold ? false : mb_strpos( ifo_seo_fold( $sentence ), $fold );
		if ( false !== $at && $at + mb_strlen( $fold ) <= 145 ) {
			$start = $i;
			break;
		}
	}
	$start = $start ?? $clean ?? 0;
	$out   = '';
	foreach ( array_slice( $sentences, $start ) as $sentence ) {
		$out = trim( $out . ' ' . $sentence );
		if ( mb_strlen( $out ) >= 110 ) {
			break;
		}
	}
	if ( mb_strlen( $out ) > 155 ) {
		$out   = mb_substr( $out, 0, 152 );
		$space = mb_strrpos( $out, ' ' );
		$out   = rtrim( $space ? mb_substr( $out, 0, $space ) : $out, ' ,;:–—' ) . '…';
	}
	return $out;
}

/**
 * Rank Math title: the post's title, opened by the keyword only when the title
 * does not contain it and the two fit in 60 characters. The book (for a chapter) or the site name follows
 * where the whole stays within 60 characters.
 *
 * @param WP_Post $post Post.
 * @param string  $kw   Focus keyword.
 * @return string
 */
function ifo_seo_title( $post, $kw ) {
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
	$has   = str_contains( ifo_seo_fold( $title ), ifo_seo_fold( $kw ) );
	$lead  = $has ? '' : ( preg_match( '/\p{Arabic}/u', $kw ) ? $kw : mb_convert_case( $kw, MB_CASE_TITLE ) ) . ': ';
	$lead  = mb_strlen( $lead . $title ) <= 60 ? $lead : '';
	$used  = mb_strlen( $lead . $title );
	if ( $post->post_parent ) {
		$book = html_entity_decode( wp_strip_all_tags( get_the_title( $post->post_parent ) ), ENT_QUOTES, 'UTF-8' );
		foreach ( array( $book, trim( explode( ':', $book )[0] ) ) as $name ) {
			// The book's name serves better than a keyword added in front.
			if ( mb_strlen( $title . ' — ' . $name ) <= 60 ) {
				return '%title% — ' . $name;
			}
		}
	}
	$site = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	return $lead . '%title%' . ( $used + 3 + mb_strlen( $site ) <= 60 ? ' %sep% %sitename%' : '' );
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
	$want    = array(
		'rank_math_focus_keyword' => $kw,
		'rank_math_title'         => ifo_seo_title( $post, $kw ),
		'rank_math_description'   => ifo_seo_description( $post, $kw ),
	);
	$last    = (array) get_post_meta( $id, '_ifo_seo_auto', true );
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
