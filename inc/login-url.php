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
	$value = ifo_feature_opt( 'login_slug' );
	$slug  = is_string( $value ) ? sanitize_title( $value ) : '';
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
	global $ifo_login_blocked, $ifo_login_alias;
	$ifo_login_blocked = false;
	$ifo_login_alias   = false;

	// Theme functions load after plugins_loaded and setup_theme have fired.
	add_action(
		'after_setup_theme',
		static function () {
			global $pagenow, $ifo_login_blocked, $ifo_login_alias;
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$path = untrailingslashit( rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) ) );
			$site = untrailingslashit( (string) wp_parse_url( get_option( 'siteurl' ), PHP_URL_PATH ) );
			// Leave the core password-protected post handler available.
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( 'wp-login.php' === $pagenow && isset( $_POST['post_password'], $_REQUEST['action'] ) && is_string( $_POST['post_password'] ) && 'postpass' === $_REQUEST['action'] ) {
				return;
			}
			if ( defined( 'WP_CLI' ) && WP_CLI ) {
				return;
			}
			if ( in_array( $pagenow, array( 'wp-login.php', 'wp-register.php' ), true ) || in_array( $path, array( $site . '/wp-login.php', $site . '/wp-login', $site . '/wp-register.php', $site . '/wp-register' ), true ) ) {
				$ifo_login_blocked = true;
				return;
			}
			$alias = untrailingslashit( (string) wp_parse_url( home_url( ifo_login_slug() ), PHP_URL_PATH ) );
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( ( get_option( 'permalink_structure' ) && $alias === $path ) || ( ! get_option( 'permalink_structure' ) && isset( $_GET[ ifo_login_slug() ] ) && '' === $_GET[ ifo_login_slug() ] && untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) === $path ) ) {
				$ifo_login_alias = true;
				$pagenow         = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		},
		1
	);

	add_action(
		'wp_loaded',
		static function () {
			global $pagenow, $ifo_login_blocked, $ifo_login_alias;
			if ( $ifo_login_blocked ) {
				nocache_headers();
				wp_die( esc_html__( 'Page not found.', 'ifo' ), '', array( 'response' => 404 ) );
			}
			if ( is_admin() && ! is_user_logged_in() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! wp_doing_ajax() && ! wp_doing_cron() && 'admin-post.php' !== $pagenow ) {
				nocache_headers();
				wp_safe_redirect( ifo_login_redirect_address() );
				exit;
			}
			if ( ! $ifo_login_alias ) {
				return;
			}
			// Never redirect a login POST merely to append a trailing slash.
			$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
			if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] && get_option( 'permalink_structure' ) && '/' === substr( (string) get_option( 'permalink_structure' ), -1 ) && '/' !== substr( $path, -1 ) ) {
				$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
				wp_safe_redirect( ifo_login_address() . ( '' !== $query ? '?' . $query : '' ) );
				exit;
			}
			global $error, $interim_login, $action, $user_login;
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( is_user_logged_in() && ! isset( $_REQUEST['action'] ) ) {
				wp_safe_redirect( admin_url() );
				exit;
			}
			nocache_headers();
			require_once ABSPATH . 'wp-login.php';
			exit;
		}
	);

	// Every link WordPress builds to wp-login.php points at the new address.
	$ifo_login_rewrite = static function ( $url, $scheme = null ) {
		global $pagenow;
		if ( is_multisite() && 'install.php' === $pagenow ) {
			return $url;
		}
		$target = wp_parse_url( $url );
		$site   = wp_parse_url( get_option( 'siteurl' ) );
		if ( ! is_array( $target ) || ! is_array( $site ) || empty( $target['path'] ) ) {
			return $url;
		}
		// Rewrite only this installation's login endpoint, never a query value.
		$path = untrailingslashit( isset( $site['path'] ) ? $site['path'] : '' ) . '/wp-login.php';
		if ( $path !== $target['path'] || ( isset( $target['host'] ) && ( empty( $site['host'] ) || 0 !== strcasecmp( $site['host'], $target['host'] ) ) ) ) {
			return $url;
		}
		$query = isset( $target['query'] ) ? $target['query'] : '';
		parse_str( $query, $args );
		if ( isset( $args['action'] ) && 'postpass' === $args['action'] ) {
			return $url;
		}
		if ( is_ssl() || ( in_array( $scheme, array( 'login', 'login_post' ), true ) && force_ssl_admin() ) ) {
			$scheme = 'https';
		}
		$address = ifo_login_address( $scheme );
		return $address . ( '' !== $query ? ( false === strpos( $address, '?' ) ? '?' : '&' ) . $query : '' );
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
		'after_setup_theme',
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
