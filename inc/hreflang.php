<?php
/**
 * Hreflang: tells search engines which pages are translations of each other,
 * and can set the page's own `lang` attribute. Replaces the HrefMaster
 * plugin's core and reads its data: a field `hreflang-<code>` holding the
 * address of each translation, and `_hrefmaster_html_lang` for the page
 * language. Edit both in the "Page options" box.
 *
 * Not carried over: the bulk editor, CSV import and export, the validator,
 * multisite sync and the WooCommerce and Rank Math sitemap extras.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( ifo_plugin_still_active( 'hreflang' ) ) {
	return;
}

/**
 * Language code of this site, as hreflang writes it (en-GB).
 *
 * @return string
 */
function ifo_site_lang_tag() {
	return str_replace( '_', '-', get_locale() );
}

// Always on: every page declares its language and its translations.
add_action(
	'wp_head',
	static function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, ifo_option_types( 'hl_post_types' ), true ) ) {
			return;
		}
		$alternates = ifo_post_hreflang( $post->ID );
		$self   = get_permalink( $post );
		$lang   = (string) get_post_meta( $post->ID, '_hrefmaster_html_lang', true );
		$lang   = '' !== $lang ? $lang : ifo_site_lang_tag();
		$has_me = false;
		foreach ( $alternates as $code => $url ) {
			if ( untrailingslashit( $url ) === untrailingslashit( $self ) ) {
				$has_me = true;
			}
		}
		// Every page must list itself too.
		if ( ! $has_me && ! isset( $alternates[ $lang ] ) ) {
			$alternates[ $lang ] = $self;
		}
		// The page without translations, or the original, is the default.
		if ( ! isset( $alternates['x-default'] ) ) {
			$alternates['x-default'] = isset( $alternates[ $lang ] ) ? $alternates[ $lang ] : $self;
		}
		echo "\n";
		foreach ( apply_filters( 'ifo_hreflang_alternates', $alternates, $post ) as $code => $url ) {
			printf( '<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n", esc_attr( $code ), esc_url( $url ) );
		}
	},
	3
);

if ( ifo_feature_opt( 'hl_html_lang' ) ) {
	add_filter(
		'language_attributes',
		static function ( $output ) {
			if ( is_admin() || ! is_singular() ) {
				return $output;
			}
			$lang = ifo_valid_lang_tag( (string) get_post_meta( get_queried_object_id(), '_hrefmaster_html_lang', true ) );
			if ( '' === $lang ) {
				return $output;
			}
			$replaced = preg_replace( '/\blang="[^"]*"/', 'lang="' . esc_attr( $lang ) . '"', $output, 1, $count );
			return $count ? $replaced : $output . ' lang="' . esc_attr( $lang ) . '"';
		}
	);
}
