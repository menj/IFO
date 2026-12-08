<?php
/**
 * Search addresses: a search for "tawhid" lives at /search/tawhid/ instead of
 * /?s=tawhid. WordPress already answers at the pretty address; this sets the
 * word used in it (default "search") and sends the old query address there.
 * Replaces the Pretty Search Permalinks plugin.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( ifo_plugin_still_active( 'search' ) ) {
	return;
}

/**
 * The word in search addresses, or '' when plain permalinks are in use or the
 * feature is off.
 *
 * @return string
 */
function ifo_search_base() {
	global $wp_rewrite;
	if ( ! ifo_opt( 'sp_enabled' ) || ! $wp_rewrite || ! $wp_rewrite->using_permalinks() ) {
		return '';
	}
	return (string) ifo_opt( 'sp_base' );
}

add_action(
	'init',
	static function () {
		global $wp_rewrite;
		if ( ! ifo_opt( 'sp_enabled' ) ) {
			return;
		}
		$wp_rewrite->search_base = (string) ifo_opt( 'sp_base' );
		// New word: rebuild the rules once.
		if ( is_admin() && current_user_can( 'manage_options' ) && get_option( 'ifo_search_base_live' ) !== $wp_rewrite->search_base ) {
			update_option( 'ifo_search_base_live', $wp_rewrite->search_base, false );
			flush_rewrite_rules( false );
		}
	},
	20
);

add_action(
	'template_redirect',
	static function () {
		$base = ifo_search_base();
		if ( '' === $base || ! is_search() || is_feed() || is_paged() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $_GET['s'] ) || ! is_string( $_GET['s'] ) ) {
			return;
		}
		$term = trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $term ) {
			return;
		}
		$extra = array_diff_key( wp_unslash( $_GET ), array( 's' => 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$url   = add_query_arg( array_map( 'sanitize_text_field', array_filter( $extra, 'is_string' ) ), home_url( '/' . $base . '/' . rawurlencode( $term ) . '/' ) );
		wp_safe_redirect( $url, 301 );
		exit;
	}
);

// Structured data: tell search engines the pretty address.
add_filter(
	'ifo_search_url_template',
	static function ( $template ) {
		$base = ifo_search_base();
		return '' === $base ? $template : home_url( '/' . $base . '/{search_term_string}/' );
	}
);
