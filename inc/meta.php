<?php
/**
 * Meta description and canonical link when no SEO plugin provides them.
 *
 * Rank Math (or Yoast) writes these when it is active; without one, WordPress
 * prints no description and a canonical link on single posts only. This fills
 * the gap so every page has a unique description and a canonical address.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Whether an SEO plugin is handling descriptions and canonicals. */
function ifo_meta_has_seo_plugin() {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/** Plain text cut to about 155 characters at a word boundary. */
function ifo_meta_trim( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	if ( mb_strlen( $text ) <= 155 ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, 155 );
	$sp  = mb_strrpos( $cut, ' ' );
	return rtrim( false !== $sp ? mb_substr( $cut, 0, $sp ) : $cut, " ,;:–—" ) . '…';
}

/** The description for the current request. */
function ifo_meta_description() {
	if ( is_front_page() || is_home() ) {
		$d = get_bloginfo( 'description' );
		return '' !== trim( $d ) ? $d : sprintf( /* translators: %s: site name */ __( '%s: the books, articles and lectures of Isma’il Raji Al Faruqi, published in full.', 'ifo' ), get_bloginfo( 'name' ) );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		$d    = (string) get_post_meta( $post->ID, 'rank_math_description', true );
		if ( '' === trim( $d ) ) {
			$d = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		}
		if ( '' === trim( wp_strip_all_tags( $d ) ) && $post->post_parent ) {
			$d = get_the_title( $post ) . ' — ' . get_the_title( $post->post_parent );
		}
		return $d;
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		return '' !== trim( (string) $term->description ) ? $term->description : sprintf( /* translators: %s: term name */ __( '%s by and about Isma’il Raji Al Faruqi.', 'ifo' ), $term->name );
	}
	if ( is_post_type_archive( 'ifo_book' ) ) {
		return __( 'The books and theses of Isma’il Raji Al Faruqi, published in full, chapter by chapter.', 'ifo' );
	}
	return '';
}

add_action(
	'wp_head',
	static function () {
		// Books and chapters get theirs from inc/book-files.php.
		if ( ifo_meta_has_seo_plugin() || is_404() || is_search() || is_singular( 'ifo_book' ) ) {
			return;
		}
		$d = function_exists( 'ifo_text_summary' ) && is_singular() && ! is_front_page() && '' === trim( (string) get_post_meta( get_queried_object_id(), 'rank_math_description', true ) ) ? ifo_text_summary( get_queried_object() ) : ifo_meta_trim( ifo_meta_description() );
		if ( '' !== $d ) {
			echo '<meta name="description" content="' . esc_attr( $d ) . '" />' . "\n";
		}
		// WordPress prints a canonical link on singular pages itself.
		if ( ! is_singular() ) {
			$url = '';
			if ( is_front_page() ) {
				$url = home_url( '/' );
			} elseif ( is_category() || is_tag() || is_tax() ) {
				$url = get_term_link( get_queried_object() );
			} elseif ( is_post_type_archive() ) {
				$url = get_post_type_archive_link( get_query_var( 'post_type' ) ?: 'ifo_book' );
			}
			if ( $url && ! is_wp_error( $url ) ) {
				$paged = (int) get_query_var( 'paged' );
				if ( $paged > 1 ) {
					$url = trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' );
				}
				echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
			}
		}
	},
	1
);

// A descriptive home page title when the site has no tagline and no SEO plugin.
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( ( is_front_page() || is_home() ) && ! ifo_meta_has_seo_plugin() && empty( $parts['tagline'] ) ) {
			$parts['tagline'] = __( 'The Works of Isma’il Raji Al Faruqi', 'ifo' );
		}
		return $parts;
	}
);
