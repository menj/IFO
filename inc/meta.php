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

/**
 * Plain text cut to about 155 characters at a word boundary.
 *
 * @param string $text Text.
 * @return string
 */
function ifo_meta_trim( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	if ( mb_strlen( $text ) <= 155 ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, 155 );
	$sp  = mb_strrpos( $cut, ' ' );
	return rtrim( false !== $sp ? mb_substr( $cut, 0, $sp ) : $cut, ' ,;:–—' ) . '…';
}

/** The description for the current request. */
function ifo_meta_description() {
	if ( is_front_page() || is_home() ) {
		return __( 'The life and works of Isma’il Raji al Faruqi (1921–1986), Palestinian-American philosopher of Islam: his books, theses and articles in full, free to read.', 'ifo' );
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
		$own  = array(
			'articles'     => __( 'Articles and essays by Isma’il Raji al Faruqi on Islam, tawhid, da‘wah, ethics and the study of religions, with studies of his thought, in full.', 'ifo' ),
			'reviews'      => __( 'Book reviews by Isma’il Raji al Faruqi, and reviews of his own books, among them Islam and the Problem of Israel and Islam and Other Faiths.', 'ifo' ),
			'in-the-press' => __( 'Newspaper and magazine reports on Isma’il Raji al Faruqi, with the Ismail Faruqi Award, the annual Faruqi lecture and other events in his memory.', 'ifo' ),
			'obituary'     => __( 'Obituaries and tributes to Isma’il Raji al Faruqi and Lois Lamya’ al Faruqi, killed at their home in May 1986, by colleagues, students and friends.', 'ifo' ),
			'site-news'    => __( 'News of Ismail Faruqi Online: new texts, features and changes to the archive of Isma’il Raji al Faruqi’s life and works.', 'ifo' ),
		);
		if ( '' === trim( (string) $term->description ) && 'category' === $term->taxonomy && isset( $own[ $term->slug ] ) ) {
			return $own[ $term->slug ];
		}
		return '' !== trim( (string) $term->description ) ? $term->description : sprintf( /* translators: %s: term name */ __( '%s by and about Isma’il Raji al Faruqi.', 'ifo' ), $term->name );
	}
	if ( is_author() ) {
		$author = get_queried_object();
		$bio    = $author instanceof WP_User ? (string) get_the_author_meta( 'description', $author->ID ) : '';
		return '' !== trim( $bio ) ? $bio : sprintf( /* translators: %s: author name */ __( 'Writings by %s on Ismail Faruqi Online.', 'ifo' ), $author instanceof WP_User ? $author->display_name : '' );
	}
	if ( is_date() ) {
		return sprintf( /* translators: %s: period, e.g. "March 2005" */ __( 'Articles, reviews and news from %s.', 'ifo' ), wp_strip_all_tags( get_the_archive_title() ) );
	}
	if ( is_post_type_archive( 'ifo_book' ) ) {
		return __( 'The books and theses of Isma’il Raji al Faruqi, published in full and chapter by chapter: Al Tawhid, Christian Ethics, The Hijrah, On Arabism and more.', 'ifo' );
	}
	return '';
}

/**
 * The description the theme gives the current page: one of its own on every
 * page type, and a different one on each page of a paged list.
 *
 * @return string
 */
function ifo_meta_final_description() {
	if ( is_404() || is_search() ) {
		return '';
	}
	$has_own = is_singular() && ! is_front_page() && '' === trim( (string) get_post_meta( get_queried_object_id(), 'rank_math_description', true ) );
	$d       = $has_own && function_exists( 'ifo_text_summary' ) ? ifo_text_summary( get_queried_object() ) : ifo_meta_trim( ifo_meta_description() );
	if ( '' === $d && is_page() && has_block( 'ifo/site-map', get_queried_object() ) ) {
		$d = __( 'Every book, chapter, article, review and page on Ismail Faruqi Online, the archive of Isma’il Raji al Faruqi’s life and works, in one list.', 'ifo' );
	}
	$paged   = (int) get_query_var( 'paged' );
	if ( '' !== $d && $paged > 1 && ! is_singular() ) {
		/* translators: 1: description, 2: page number */
		$d = sprintf( __( '%1$s (page %2$d)', 'ifo' ), $d, $paged );
	}
	return $d;
}

/**
 * The canonical address of a page WordPress prints no canonical link for.
 *
 * @return string
 */
function ifo_meta_canonical() {
	$url = '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() && (int) get_option( 'page_for_posts' ) ) {
		$url = get_permalink( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( get_query_var( 'post_type' ) ? get_query_var( 'post_type' ) : 'ifo_book' );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	} elseif ( is_day() ) {
		$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
	} elseif ( is_month() ) {
		$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
	} elseif ( is_year() ) {
		$url = get_year_link( get_query_var( 'year' ) );
	}
	if ( ! $url || is_wp_error( $url ) ) {
		return '';
	}
	$paged = (int) get_query_var( 'paged' );
	return $paged > 1 ? trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' ) : $url;
}

add_action(
	'wp_head',
	static function () {
		// Books and chapters get theirs from inc/book-files.php.
		if ( ifo_meta_has_seo_plugin() || is_404() || is_search() || is_singular( 'ifo_book' ) ) {
			return;
		}
		$d = ifo_meta_final_description();
		if ( '' !== $d ) {
			echo '<meta name="description" content="' . esc_attr( $d ) . '" />' . "\n";
		}
		// WordPress prints a canonical link on singular pages itself.
		if ( ! is_singular() ) {
			$url = ifo_meta_canonical();
			if ( '' !== $url ) {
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
			$parts['tagline'] = __( 'The Works of Isma’il Raji al Faruqi', 'ifo' );
		}
		return $parts;
	}
);
