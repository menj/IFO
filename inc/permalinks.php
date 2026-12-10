<?php
/**
 * Addresses, matching the 2024 site:
 *
 * - Posts at /<category>/<post>/ (set on activation when permalinks are plain).
 * - Categories without the /category/ base (/articles/, /in-the-press/ …) and
 *   all redirects are Rank Math's alone: its "Strip Category Base" and
 *   Redirections (see inc/rank-math-redirects.php).
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether category addresses have no /category/ base: Rank Math's "Strip
 * Category Base" setting, which alone controls it.
 *
 * @return bool
 */
function ifo_strip_category_base() {
	$rank_math = get_option( 'rank-math-options-general' );
	return is_array( $rank_math ) && isset( $rank_math['strip_category_base'] ) && 'on' === $rank_math['strip_category_base'];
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

// Rebuild the rewrite rules once when the theme asks (e.g. new /theses/ rules).
add_action(
	'wp_loaded',
	static function () {
		if ( get_option( 'ifo_flush_rewrites' ) ) {
			delete_option( 'ifo_flush_rewrites' );
			flush_rewrite_rules( false );
		}
	}
);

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

// Redirects are not made here: every redirect is set up in Rank Math
// (Rank Math → Redirections).

/**
 * The category that used to be called Journal, then News, is now In The Press:
 * rename it once. Posts keep their category, so their addresses change to
 * /in-the-press/<post>/.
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
