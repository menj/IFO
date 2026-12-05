<?php
/**
 * Clean-up for content imported from the old Newspaper 7 / WPBakery site.
 *
 * Old posts carry [vc_row], [vc_column], [vc_column_text], [td_block_*] and
 * similar shortcodes. Without those plugins they print as raw text. This
 * module turns the few that hold real content into HTML and strips the rest,
 * keeping what was inside them. Nothing is changed in the database.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode prefixes left behind by Newspaper, tagDiv Composer and WPBakery.
 *
 * @return string Regex alternation.
 */
function ifo_legacy_prefixes() {
	return 'vc_|td_|tdc_|tdm_|tds_|tdb_';
}

/**
 * Convert or strip legacy page-builder shortcodes.
 *
 * @param string $content Post content.
 * @return string
 */
function ifo_clean_legacy_shortcodes( $content ) {
	if ( false === strpos( $content, '[' ) || ! preg_match( '/\[\/?(?:' . ifo_legacy_prefixes() . ')/', $content ) ) {
		return $content;
	}

	// [vc_single_image image="123" ...] → the attachment image.
	$content = preg_replace_callback(
		'/\[vc_single_image\b([^\]]*)\]/',
		static function ( $m ) {
			$atts = shortcode_parse_atts( $m[1] );
			$id   = isset( $atts['image'] ) ? absint( $atts['image'] ) : 0;
			if ( ! $id ) {
				return '';
			}
			$size = isset( $atts['img_size'] ) && preg_match( '/^[a-z_-]+$/', $atts['img_size'] ) ? $atts['img_size'] : 'large';
			$img  = wp_get_attachment_image( $id, $size, false, array( 'class' => 'ifo-legacy-image' ) );
			return $img ? '<figure class="wp-block-image ifo-legacy-figure">' . $img . '</figure>' : '';
		},
		$content
	);

	// [vc_video link="https://..."] → oEmbed (left on its own line so WordPress embeds it).
	$content = preg_replace_callback(
		'/\[vc_video\b([^\]]*)\]/',
		static function ( $m ) {
			$atts = shortcode_parse_atts( $m[1] );
			$link = isset( $atts['link'] ) ? esc_url_raw( $atts['link'] ) : '';
			return $link ? "\n\n" . $link . "\n\n" : '';
		},
		$content
	);

	// Separators and empty spacers carry nothing worth keeping beyond a rule.
	$content = preg_replace( '/\[vc_separator\b[^\]]*\]/', '<hr class="wp-block-separator" />', $content );
	$content = preg_replace( '/\[vc_empty_space\b[^\]]*\]/', '', $content );

	// Every other opening or closing tag: drop the tag, keep the inner content.
	$content = preg_replace( '/\[\/?(?:' . ifo_legacy_prefixes() . ')[a-z0-9_\-]*(?:\s[^\]]*)?\]/i', '', $content );

	return $content;
}

if ( ifo_flag( 'legacy_shortcodes' ) ) {
	// Priority 8: before wpautop (10) and do_shortcode (11).
	add_filter( 'the_content', 'ifo_clean_legacy_shortcodes', 8 );
	add_filter( 'get_the_excerpt', 'ifo_clean_legacy_shortcodes', 8 );
}

/**
 * Newspaper stored a post's featured video in the `td_post_video` meta.
 * Show it in place of the featured image on single posts.
 */
if ( ifo_flag( 'legacy_video_meta' ) ) {
	add_filter(
		'render_block_core/post-featured-image',
		static function ( $html, $block ) {
			if ( ! is_singular() || ! in_the_loop() ) {
				return $html;
			}
			$meta = get_post_meta( get_the_ID(), 'td_post_video', true );
			$meta = maybe_unserialize( $meta );
			$url  = is_array( $meta ) && ! empty( $meta['td_video'] ) ? $meta['td_video'] : '';
			if ( ! $url ) {
				return $html;
			}
			$embed = wp_oembed_get( esc_url_raw( $url ) );
			if ( ! $embed ) {
				return $html;
			}
			return '<figure class="wp-block-embed is-type-video ifo-legacy-video"><div class="wp-block-embed__wrapper">' . $embed . '</div></figure>';
		},
		10,
		2
	);
}

/**
 * The News section was renamed Journal. Send old /category/news/ addresses
 * (and their paged and feed variants) to /category/journal/ with a 301,
 * unless a category with the slug "news" still exists.
 */
if ( ifo_flag( 'redirect_news' ) ) {
	add_action(
		'template_redirect',
		static function () {
			if ( ! is_404() && ! is_category( 'news' ) && ! is_feed() ) {
				return;
			}
			$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( ! $path || ! preg_match( '~^/category/news(/.*)?$~', $path, $m ) ) {
				return;
			}
			if ( term_exists( 'news', 'category' ) && ! term_exists( 'journal', 'category' ) ) {
				return;
			}
			$rest = isset( $m[1] ) ? $m[1] : '/';
			wp_safe_redirect( home_url( '/category/journal' . $rest ), 301, 'IFO' );
			exit;
		},
		1
	);
}
