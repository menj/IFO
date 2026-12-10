<?php
/**
 * Addresses, matching the 2024 site:
 *
 * - Posts at /<category>/<post>/ (set on activation when permalinks are plain).
 * - Categories without the /category/ base: /articles/, /in-the-press/ …
 *   (skipped when Rank Math's "Strip Category Base" is on, since it does the same).
 * - Old addresses: /category/x/ → /x/; /journal/… and /news/… → /in-the-press/…;
 *   any other 404 whose last segment is a post's current or former slug → that post.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the theme should strip the category base.
 *
 * @return bool
 */
function ifo_strip_category_base() {
	if ( ! ifo_flag( 'strip_category_base' ) ) {
		return false;
	}
	$rank_math = get_option( 'rank-math-options-general' );
	if ( is_array( $rank_math ) && isset( $rank_math['strip_category_base'] ) && 'on' === $rank_math['strip_category_base'] ) {
		return false;
	}
	return (bool) get_option( 'permalink_structure' );
}

/**
 * The category base currently configured ("category" by default).
 *
 * @return string
 */
function ifo_category_base() {
	$base = trim( (string) get_option( 'category_base' ), '/' );
	return '' !== $base ? $base : 'category';
}

if ( ifo_strip_category_base() ) {
	add_filter(
		'category_link',
		static function ( $link ) {
			$from = home_url( '/' . ifo_category_base() . '/' );
			return 0 === strpos( $link, $from ) ? home_url( '/' . substr( $link, strlen( $from ) ) ) : $link;
		}
	);

	// One explicit rule set per category path, so /articles/ resolves as a
	// category while /articles/some-post/ still reaches the post rules.
	add_filter(
		'category_rewrite_rules',
		static function () {
			$rules = array();
			foreach ( get_categories( array( 'hide_empty' => false ) ) as $cat ) {
				$path = $cat->slug;
				if ( $cat->parent ) {
					$parents = get_category_parents( $cat->parent, false, '/', true );
					if ( ! is_wp_error( $parents ) ) {
						$path = trim( $parents, '/' ) . '/' . $cat->slug;
					}
				}
				$re                                            = preg_quote( $path, '#' );
				$rules[ '(' . $re . ')/(?:feed/)?(feed|rdf|rss|rss2|atom)/?$' ] = 'index.php?category_name=$matches[1]&feed=$matches[2]';
				$rules[ '(' . $re . ')/embed/?$' ]             = 'index.php?category_name=$matches[1]&embed=true';
				$rules[ '(' . $re . ')/page/?([0-9]{1,})/?$' ] = 'index.php?category_name=$matches[1]&paged=$matches[2]';
				$rules[ '(' . $re . ')/?$' ]                   = 'index.php?category_name=$matches[1]';
			}
			return $rules;
		}
	);

	// Category paths are baked into the rules, so rebuild them when categories change.
	foreach ( array( 'created_category', 'edited_category', 'delete_category' ) as $hook ) {
		add_action(
			$hook,
			static function () {
				update_option( 'ifo_flush_rewrites', 1, true );
			}
		);
	}
	add_action(
		'wp_loaded',
		static function () {
			if ( get_option( 'ifo_flush_rewrites' ) ) {
				delete_option( 'ifo_flush_rewrites' );
				flush_rewrite_rules( false );
			}
		}
	);
}

/**
 * Path of the current request, without the home path.
 *
 * @return string Starts with "/".
 */
function ifo_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && ( rtrim( $home, '/' ) === $path || 0 === strpos( $path, trailingslashit( $home ) ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	return '/' . ltrim( $path, '/' );
}

/**
 * Keep the query string on a redirect.
 *
 * @param string $url Target.
 * @return string
 */
function ifo_with_query( $url ) {
	$qs = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return '' !== $qs ? $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $qs : $url;
}

add_action(
	'template_redirect',
	static function () {
		$path = ifo_request_path();

		// The section is called In The Press: /journal/… and /news/… (and /category/…) → /in-the-press/….
		if ( ifo_flag( 'redirect_news' ) && preg_match( '~^/(?:' . preg_quote( ifo_category_base(), '~' ) . '/)?(?:journal|news)(/.*)?$~', $path, $m ) ) {
			$news = get_term_by( 'slug', 'in-the-press', 'category' );
			if ( $news ) {
				$base = untrailingslashit( get_category_link( $news ) );
				wp_safe_redirect( ifo_with_query( $base . ( isset( $m[1] ) && '' !== $m[1] ? $m[1] : '/' ) ), 301, 'IFO' );
				exit;
			}
		}

		if ( ! is_404() ) {
			return;
		}

		// /category/x/ → /x/ when the base is stripped.
		if ( ifo_strip_category_base() && preg_match( '~^/' . preg_quote( ifo_category_base(), '~' ) . '/(.+)$~', $path, $m ) ) {
			wp_safe_redirect( ifo_with_query( home_url( '/' . $m[1] ) ), 301, 'IFO' );
			exit;
		}

		// Last segment matches a published post, chapter or page slug (current or former).
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ), 'strlen' ) );
		if ( ! $segments ) {
			return;
		}
		// /<category>/ (or /<category>/page/N/) when the category base is not
		// stripped: the menu links to /articles/, /reviews/ and so on, so send
		// these to the category's real address instead of a 404.
		$cat_path = preg_match( '~^/([^/]+)(?:/page/([0-9]+))?/?$~', $path, $cm ) ? $cm : null;
		if ( $cat_path ) {
			$term = get_term_by( 'slug', sanitize_title( $cat_path[1] ), 'category' );
			if ( $term ) {
				$target = get_category_link( $term );
				if ( ! empty( $cat_path[2] ) && (int) $cat_path[2] > 1 ) {
					$target = trailingslashit( $target ) . 'page/' . (int) $cat_path[2] . '/';
				}
				if ( $target && untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) ) !== untrailingslashit( $path ) ) {
					wp_safe_redirect( ifo_with_query( $target ), 302, 'IFO' );
					exit;
				}
			}
		}

		$slug = sanitize_title( end( $segments ) );
		if ( '' === $slug || preg_match( '/^(page|feed|embed|amp)$/', $slug ) ) {
			return;
		}
		$types = array( 'post', 'page', 'ifo_book' );
		$found = get_posts(
			array(
				'name'             => $slug,
				'post_type'        => $types,
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);
		if ( ! $found ) {
			$found = get_posts(
				array(
					'post_type'        => $types,
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'meta_key'         => '_wp_old_slug', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'       => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery
					'suppress_filters' => true,
				)
			);
		}
		if ( $found ) {
			$target = get_permalink( $found[0] );
			if ( $target && untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) ) !== untrailingslashit( (string) wp_parse_url( home_url( $path ), PHP_URL_PATH ) ) ) {
				wp_safe_redirect( ifo_with_query( $target ), 301, 'IFO' );
				exit;
			}
		}
	},
	1
);

/**
 * The category that used to be called Journal, then News, is now In The Press:
 * rename it once. Posts keep their category, so their addresses change to
 * /in-the-press/<post>/ and the old ones redirect.
 */
function ifo_rename_press_category() {
	if ( get_option( 'ifo_press_renamed' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	update_option( 'ifo_press_renamed', 1, false );
	if ( term_exists( 'in-the-press', 'category' ) ) {
		return;
	}
	foreach ( array( 'news', 'journal' ) as $old ) {
		$term = get_term_by( 'slug', $old, 'category' );
		if ( $term ) {
			wp_update_term(
				$term->term_id,
				'category',
				array(
					'name' => 'In The Press',
					'slug' => 'in-the-press',
				)
			);
			flush_rewrite_rules( false );
			return;
		}
	}
}
add_action( 'admin_init', 'ifo_rename_press_category' );
