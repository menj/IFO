<?php
/**
 * Security hardening. Each measure has an on/off switch under
 * Appearance → IFO Options → Security; all are on by default.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

// Application passwords (REST API logins with long-lived tokens).
if ( ifo_flag( 'disable_app_passwords' ) ) {
	add_filter( 'wp_is_application_passwords_available', '__return_false' );
}

// XML-RPC: a common brute-force and pingback-abuse target.
if ( ifo_flag( 'disable_xmlrpc' ) ) {
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', '__return_empty_array' );
	add_filter(
		'wp_headers',
		static function ( $headers ) {
			unset( $headers['X-Pingback'] );
			return $headers;
		}
	);
	remove_action( 'wp_head', 'rsd_link' );
}

// Don't advertise the WordPress version.
if ( ifo_flag( 'hide_generator' ) ) {
	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'the_generator', '__return_empty_string' );
}

// Turn off the theme and plugin file editors in wp-admin.
if ( ifo_flag( 'disable_file_edit' ) && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// Stop username discovery through ?author=N and the public users endpoint.
if ( ifo_flag( 'block_user_enum' ) ) {
	add_action(
		'template_redirect',
		static function () {
			if ( ! is_user_logged_in() && isset( $_GET['author'] ) && is_numeric( wp_unslash( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				// No redirect (redirects belong to Rank Math): answer 404.
				global $wp_query;
				$wp_query->set_404();
				status_header( 404 );
				nocache_headers();
			}
		},
		1
	);
	add_filter(
		'rest_endpoints',
		static function ( $endpoints ) {
			if ( is_user_logged_in() ) {
				return $endpoints;
			}
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
			return $endpoints;
		}
	);
	add_filter(
		'wp_sitemaps_add_provider',
		static function ( $provider, $name ) {
			return 'users' === $name ? false : $provider;
		},
		10,
		2
	);
}
