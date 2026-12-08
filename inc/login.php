<?php
/**
 * Branded login screen (wp-login.php): the emblem, the theme's colours and
 * fonts, and plainer wording. Switch off under IFO Options → Security.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( ! ifo_flag( 'custom_login' ) ) {
	return;
}

/** Stylesheet, plus the colour scheme and emblem as custom properties. */
add_action(
	'login_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'ifo-login', IFO_URI . '/css/login.css', array( 'login' ), IFO_VERSION );

		$props = array();
		foreach ( ifo_opt( 'colours', array() ) as $role => $hex ) {
			$hex = sanitize_hex_color( $hex );
			if ( $hex ) {
				$props[] = '--ifo-' . str_replace( '_', '-', sanitize_key( $role ) ) . ':' . $hex;
			}
		}
		$props[] = '--ifo-login-logo:url("' . esc_url_raw( IFO_URI . '/assets/img/login-logo.webp' ) . '")';
		$props[] = '--ifo-img-lights:url("' . esc_url_raw( IFO_URI . '/assets/img/header-lights.webp' ) . '")';
		$props[] = '--ifo-img-girih:url("' . esc_url_raw( IFO_URI . '/assets/img/girih-lines.png' ) . '")';
		wp_add_inline_style( 'ifo-login', 'body.login{' . implode( ';', $props ) . '}' );
	}
);

// The emblem links to the site, not to wordpress.org.
add_filter(
	'login_headerurl',
	static function () {
		return home_url( '/' );
	}
);
add_filter(
	'login_headertext',
	static function () {
		return get_bloginfo( 'name' );
	}
);

// A short welcome above the form, except on the confirmation screens.
add_filter(
	'login_message',
	static function ( $message ) {
		if ( ! empty( $message ) ) {
			return $message;
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		if ( 'login' !== $action ) {
			return $message;
		}
		return '<p class="ifo-login-welcome">' . esc_html__( 'Sign in to manage the site.', 'ifo' ) . '</p>';
	}
);

// Don't say whether the username or the password was wrong.
add_filter(
	'login_errors',
	static function ( $error ) {
		global $errors;
		if ( $errors instanceof WP_Error && array_intersect( array( 'invalid_username', 'incorrect_password', 'invalid_email' ), $errors->get_error_codes() ) ) {
			return esc_html__( 'The details you entered are not correct. Please try again.', 'ifo' );
		}
		return $error;
	}
);

// Tab title: the site name instead of "Log In ‹ …".
add_filter(
	'login_title',
	static function ( $title, $page_title ) {
		return $page_title . ' · ' . get_bloginfo( 'name' );
	},
	10,
	2
);

// Keep the login page out of search results.
add_action( 'login_head', 'wp_robots_no_robots' );
