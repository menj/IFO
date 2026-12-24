<?php
/**
 * Ismail Faruqi Online: child theme of Twenty Twenty-Five.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

// The theme needs PHP 8.4 or later. On an older PHP it loads nothing and
// says so in the dashboard, rather than failing part-way.
if ( version_compare( PHP_VERSION, '8.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html(
				sprintf(
					/* translators: %s: PHP version */
					__( 'The Ismail Faruqi Online theme needs PHP 8.4 or later; this site runs PHP %s. Ask your host to upgrade PHP.', 'ifo' ),
					PHP_VERSION
				)
			) . '</p></div>';
		}
	);
	return;
}

define( 'IFO_VERSION', '1.27.0' );
define( 'IFO_CONTENT_SCHEMA_VERSION', '2' );
define( 'IFO_DIR', get_stylesheet_directory() );
define( 'IFO_URI', get_stylesheet_directory_uri() );

require_once IFO_DIR . '/inc/biography.php';
require_once IFO_DIR . '/inc/options.php';
// Register feature defaults and plugin detection before loading dependent modules.
require_once IFO_DIR . '/inc/feature-options.php';
require_once IFO_DIR . '/inc/performance.php';
require_once IFO_DIR . '/inc/citations.php';
require_once IFO_DIR . '/inc/colours.php';
require_once IFO_DIR . '/inc/security.php';
require_once IFO_DIR . '/inc/login.php';
require_once IFO_DIR . '/inc/legacy.php';
require_once IFO_DIR . '/inc/blocks.php';
require_once IFO_DIR . '/inc/books.php';
require_once IFO_DIR . '/inc/theses.php';
require_once IFO_DIR . '/inc/rank-math-redirects.php';
require_once IFO_DIR . '/inc/contact.php';
require_once IFO_DIR . '/inc/permalinks.php';
require_once IFO_DIR . '/inc/seed.php';
require_once IFO_DIR . '/inc/bibliography.php';
require_once IFO_DIR . '/inc/book-files.php';
require_once IFO_DIR . '/inc/book-update.php';
require_once IFO_DIR . '/inc/schema.php';
require_once IFO_DIR . '/inc/guest-authors.php';
require_once IFO_DIR . '/inc/modified.php';
require_once IFO_DIR . '/inc/reading-time.php';
require_once IFO_DIR . '/inc/search-urls.php';
require_once IFO_DIR . '/inc/post-options.php';
require_once IFO_DIR . '/inc/unlist.php';
require_once IFO_DIR . '/inc/endmark.php';
require_once IFO_DIR . '/inc/pullquotes.php';
require_once IFO_DIR . '/inc/footnotes.php';
require_once IFO_DIR . '/inc/abstract.php';
require_once IFO_DIR . '/inc/typography.php';
require_once IFO_DIR . '/inc/hreflang.php';
require_once IFO_DIR . '/inc/login-url.php';
require_once IFO_DIR . '/inc/reorder.php';
require_once IFO_DIR . '/inc/wikipedia-preview.php';
require_once IFO_DIR . '/inc/toc.php';
require_once IFO_DIR . '/inc/print.php';
require_once IFO_DIR . '/inc/translations.php';
require_once IFO_DIR . '/inc/article-hero.php';
require_once IFO_DIR . '/inc/profiles.php';
require_once IFO_DIR . '/inc/featured-fallback.php';
require_once IFO_DIR . '/inc/taxonomy.php';
require_once IFO_DIR . '/inc/seo.php';
require_once IFO_DIR . '/inc/meta.php';
require_once IFO_DIR . '/inc/related.php';
require_once IFO_DIR . '/inc/scripture-links.php';
require_once IFO_DIR . '/inc/seo-basics.php';
require_once IFO_DIR . '/inc/ard.php';
if ( is_admin() ) {
	require_once IFO_DIR . '/inc/admin.php';
	require_once IFO_DIR . '/inc/admin-features.php';
}

add_action(
	'after_setup_theme',
	static function () {
		load_child_theme_textdomain( 'ifo', IFO_DIR . '/languages' );
	}
);

/**
 * Theme stylesheet and colour scheme, on the front end and inside the
 * editor canvas (enqueue_block_assets runs in both).
 */
add_action(
	'enqueue_block_assets',
	static function () {
		wp_enqueue_style( 'ifo', IFO_URI . '/css/' . ifo_stylesheet_filename(), array(), IFO_VERSION );
		wp_add_inline_style( 'ifo', ifo_colour_css() . ifo_asset_css() . ifo_hero_cta_font_css() );
	}
);

// Print the theme stylesheet after WordPress's global styles. Their link rule,
// :root :where(a:where(:not(.wp-element-button))), is as specific as the
// theme's own classes (buttons, headings in links), so whichever loads last
// wins; on some WordPress versions global styles came last and turned button
// labels the colour of the button.
add_action(
	'wp_enqueue_scripts',
	static function () {
		$styles = wp_styles();
		if ( isset( $styles->registered['ifo'], $styles->registered['global-styles'] ) && ! in_array( 'global-styles', $styles->registered['ifo']->deps, true ) ) {
			$styles->registered['ifo']->deps[] = 'global-styles';
		}
	},
	100
);

/**
 * Asset URLs as custom properties, so the stylesheet needs no hard-coded paths.
 *
 * @return string
 */
function ifo_asset_css() {
	$img = IFO_URI . '/assets/img/';
	return sprintf(
		'body,.editor-styles-wrapper{--ifo-img-lights:url("%1$sheader-lights.avif");--ifo-img-lights-core:url("%1$sheader-lights-core.avif");--ifo-img-girih:url("%1$sgirih-lines.webp");--ifo-img-stars:url("%1$sgirih-stars.webp");--ifo-img-chain:url("%1$schain.webp")}',
		esc_url( $img )
	);
}

/**
 * Use the owner's original Bebas Regular locally or from their uploads.
 * The original is not redistributed by the theme. Bebas Neue is bundled
 * under the OFL and provides a reliable fallback for other visitors.
 *
 * @return string CSS font-face declaration.
 */
function ifo_hero_cta_font_css() {
	$src      = 'local("Bebas Regular"),local("Bebas-Regular"),local("Bebas")';
	$uploads  = wp_get_upload_dir();
	$relative = 'ifo-fonts/Bebas-Regular.otf';
	if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) && ! empty( $uploads['baseurl'] ) && is_readable( trailingslashit( $uploads['basedir'] ) . $relative ) ) {
		$url = esc_url_raw( trailingslashit( $uploads['baseurl'] ) . $relative, array( 'http', 'https' ) );
		if ( $url ) {
			$src .= ',url(' . wp_json_encode( $url, JSON_UNESCAPED_SLASHES ) . ') format("opentype")';
		}
	}
	return '@font-face{font-family:"IFO Bebas";font-style:normal;font-weight:400;font-display:swap;src:' . $src . '}';
}

// Shared reading-tool stylesheet must exist even when the typography plugin is active.
add_action(
	'init',
	static function () {
		wp_register_style( 'ifo-content', IFO_URI . '/css/content.css', array( 'ifo' ), IFO_VERSION );
	}
);

// Lightbox2 (images only) on single posts and pages.
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_singular() ) {
			return;
		}
		wp_enqueue_style( 'ifo-lightbox2', IFO_URI . '/css/vendor/lightbox2/lightbox.min.css', array(), '2.12.0' );
		wp_enqueue_script( 'ifo-lightbox2', IFO_URI . '/js/vendor/lightbox2.min.js', array( 'jquery' ), '2.12.0', true );
		wp_enqueue_script( 'ifo-lightbox', IFO_URI . '/js/ifo-lightbox.js', array( 'jquery', 'ifo-lightbox2' ), IFO_VERSION, true );
	}
);

// Front-end script for the click-to-load YouTube player.
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_script( 'ifo-video', IFO_URI . '/js/ifo-video.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);
add_filter(
	'render_block_ifo/video',
	static function ( $html ) {
		if ( false !== strpos( $html, 'data-ifo-youtube' ) && ! is_admin() ) {
			wp_enqueue_script( 'ifo-video' );
		}
		return $html;
	}
);

// Editor-only styles for the server-rendered block previews (loads inside the canvas iframe).
add_action(
	'enqueue_block_assets',
	static function () {
		if ( is_admin() ) {
			wp_enqueue_style( 'ifo-editor', IFO_URI . '/css/editor.css', array( 'ifo' ), IFO_VERSION );
		}
	}
);

// Use the emblem as the favicon until a Site Icon is set in Settings → General.
add_filter(
	'get_site_icon_url',
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- filter signature.
	static function ( $url, $size ) {
		if ( $url ) {
			return $url;
		}
		return IFO_URI . '/assets/img/site-icon.png';
	},
	10,
	2
);
