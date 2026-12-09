<?php
/**
 * A private login address: the login form answers at /<slug>/ instead of
 * /wp-login.php, and visitors who are not logged in get a 404 from
 * /wp-login.php and /wp-admin/. Replaces the WPS Hide Login plugin. Leave the
 * address empty (the default) to keep WordPress's own.
 *
 * Locked out? Add `define( 'IFO_LOGIN_SLUG_OFF', true );` to wp-config.php, or
 * delete the "login_slug" entry of the ifo_options option.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The private login slug, or '' when the feature is off.
 *
 * @return string
 */
function ifo_login_slug() {
	if ( defined( 'IFO_LOGIN_SLUG_OFF' ) && IFO_LOGIN_SLUG_OFF ) {
		return '';
	}
	$slug = (string) ifo_opt( 'login_slug' );
	return ifo_plugin_still_active( 'login_url' ) ? '' : $slug;
}

/**
 * Address of the login form.
 *
 * @param string|null $scheme URL scheme.
 * @return string
 */
function ifo_login_address( $scheme = null ) {
	$url = home_url( '/', $scheme );
	if ( get_option( 'permalink_structure' ) ) {
		return trailingslashit( $url ) . ifo_login_slug() . ( substr( (string) get_option( 'permalink_structure' ), -1 ) === '/' ? '/' : '' );
	}
	return add_query_arg( ifo_login_slug(), '', $url );
}

/**
 * Where visitors are sent when they ask for a page they may not see.
 *
 * @return string
 */
function ifo_login_redirect_address() {
	$slug = (string) ifo_opt( 'login_redirect' );
	return home_url( '/' . ( '' === $slug ? '404' : $slug ) . '/' );
}

if ( '' !== ifo_login_slug() ) {
	global $ifo_login_blocked;
	$ifo_login_blocked = false;

	// Decide what the request is, before WordPress parses it.
	add_action(
		'plugins_loaded',
		static function () {
			global $pagenow, $ifo_login_blocked;
			$uri     = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$request = wp_parse_url( $uri );
			$path    = isset( $request['path'] ) ? untrailingslashit( $request['path'] ) : '';
			// Password-protected posts post to wp-login.php; let that through.
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_REQUEST['action'], $_POST['post_password'] ) && 'postpass' === $_REQUEST['action'] ) {
				return;
			}
			if ( ! is_admin() && ( false !== strpos( $uri, 'wp-login.php' ) || site_url( 'wp-login', 'relative' ) === $path || false !== strpos( $uri, 'wp-register.php' ) || site_url( 'wp-register', 'relative' ) === $path ) ) {
				$ifo_login_blocked      = true;
				$_SERVER['REQUEST_URI'] = trailingslashit( '/' . str_repeat( '-/', 10 ) );
				$pagenow                = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			} elseif ( home_url( ifo_login_slug(), 'relative' ) === $path || ( ! get_option( 'permalink_structure' ) && isset( $_GET[ ifo_login_slug() ] ) && '' === $_GET[ ifo_login_slug() ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$_SERVER['SCRIPT_NAME'] = ifo_login_slug();
				$pagenow                = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		},
		9999
	);

	// Act on it once WordPress is loaded.
	add_action(
		'wp_loaded',
		static function () {
			global $pagenow, $ifo_login_blocked;
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_REQUEST['action'], $_POST['post_password'] ) && 'postpass' === $_REQUEST['action'] ) {
				return;
			}
			$uri     = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$request = wp_parse_url( $uri );
			$path    = isset( $request['path'] ) ? $request['path'] : '';

			// wp-admin without a login: away.
			if ( is_admin() && ! is_user_logged_in() && ! defined( 'WP_CLI' ) && ! defined( 'DOING_AJAX' ) && ! defined( 'DOING_CRON' ) && 'admin-post.php' !== $pagenow && '/wp-admin/options.php' !== $path ) {
				wp_safe_redirect( ifo_login_redirect_address() );
				exit;
			}
			if ( ! is_user_logged_in() && '/wp-admin/options.php' === $path ) {
				wp_safe_redirect( ifo_login_redirect_address() );
				exit;
			}

			if ( 'wp-login.php' === $pagenow && get_option( 'permalink_structure' ) && trailingslashit( $path ) !== $path && substr( (string) get_option( 'permalink_structure' ), -1 ) === '/' ) {
				wp_safe_redirect( trailingslashit( ifo_login_address() ) . ( ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . wp_unslash( $_SERVER['QUERY_STRING'] ) : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				exit;
			}

			if ( $ifo_login_blocked ) {
				// Show the site's own 404.
				global $wp_query;
				$wp_query->set_404();
				status_header( 404 );
				nocache_headers();
				require_once ABSPATH . WPINC . '/template-loader.php';
				exit;
			}

			if ( 'wp-login.php' === $pagenow ) {
				global $error, $interim_login, $action, $user_login;
				if ( is_user_logged_in() && ! isset( $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
					wp_safe_redirect( admin_url() );
					exit;
				}
				require_once ABSPATH . 'wp-login.php';
				exit;
			}
		}
	);

	// Every link WordPress builds to wp-login.php points at the new address.
	$ifo_login_rewrite = static function ( $url, $scheme = null ) {
		global $pagenow;
		if ( false !== strpos( $url, 'wp-login.php?action=postpass' ) || ( is_multisite() && 'install.php' === $pagenow ) ) {
			return $url;
		}
		if ( false !== strpos( $url, 'wp-login.php' ) && false === strpos( (string) wp_get_referer(), 'wp-login.php' ) ) {
			if ( is_ssl() ) {
				$scheme = 'https';
			}
			$parts = explode( '?', $url );
			if ( isset( $parts[1] ) ) {
				parse_str( $parts[1], $args );
				if ( isset( $args['login'] ) ) {
					$args['login'] = rawurlencode( $args['login'] );
				}
				return add_query_arg( $args, ifo_login_address( $scheme ) );
			}
			return ifo_login_address( $scheme );
		}
		return $url;
	};
	add_filter(
		'site_url',
		static function ( $url, $path, $scheme ) use ( $ifo_login_rewrite ) {
			return $ifo_login_rewrite( $url, $scheme );
		},
		10,
		3
	);
	add_filter(
		'network_site_url',
		static function ( $url, $path, $scheme ) use ( $ifo_login_rewrite ) {
			return $ifo_login_rewrite( $url, $scheme );
		},
		10,
		3
	);
	add_filter(
		'wp_redirect',
		static function ( $location ) use ( $ifo_login_rewrite ) {
			return $ifo_login_rewrite( $location );
		}
	);

	// The core redirect from /login and /admin to the real ones would reveal the address.
	add_action(
		'init',
		static function () {
			remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
		}
	);

	// The customizer must not open for visitors who are not logged in.
	add_action(
		'setup_theme',
		static function () {
			global $pagenow;
			if ( ! is_user_logged_in() && 'customize.php' === $pagenow ) {
				wp_die( esc_html__( 'This has been disabled.', 'ifo' ), '', array( 'response' => 403 ) );
			}
		},
		1
	);

	// Tell an administrator the address, so it is not lost.
	add_action(
		'admin_notices',
		static function () {
			$screen = get_current_screen();
			if ( $screen && 'appearance_page_ifo-options' === $screen->id ) {
				printf(
					'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
					esc_html__( 'The login page is at', 'ifo' ),
					esc_url( ifo_login_address() ),
					esc_html( ifo_login_address() )
				);
			}
		}
	);
}
