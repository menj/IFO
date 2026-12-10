<?php
/**
 * Wikipedia Preview: a card with the opening of the Wikipedia article when a
 * reader hovers or taps a marked link. Replaces the Wikipedia Preview plugin;
 * the script and style are the Wikimedia Foundation's own, vendored under the
 * MIT licence (js/vendor/LICENSE-wikipedia-preview.txt).
 *
 * Mark a link with class "wikipedia-preview" and data-wp-title / data-wp-lang
 * (as the plugin did), or write [wiki title="Hajj" lang="en"]text[/wiki]. With
 * "detect links" on, ordinary links to Wikipedia are picked up too.
 *
 * Privacy: when a reader opens a card, their browser asks wikipedia.org for
 * the summary. Nothing is requested until a link is used.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WIKIPEDIAPREVIEW_VERSION' ) || function_exists( 'wikipediapreview_enqueue_scripts' ) ) {
	return; // The plugin is still active.
}

add_shortcode(
	'wiki',
	static function ( $atts, $content = '' ) {
		$atts  = shortcode_atts(
			array(
				'title' => '',
				'lang'  => 'en',
			),
			$atts,
			'wiki'
		);
		$title = '' !== $atts['title'] ? $atts['title'] : wp_strip_all_tags( $content );
		$lang  = preg_match( '/^[a-z]{2,3}(-[a-z]{2,8})?$/', $atts['lang'] ) ? $atts['lang'] : 'en';
		ifo_wiki_needed( true );
		return sprintf(
			'<a class="wikipedia-preview" href="%1$s" data-wp-title="%2$s" data-wp-lang="%3$s">%4$s</a>',
			esc_url( 'https://' . $lang . '.wikipedia.org/wiki/' . rawurlencode( str_replace( ' ', '_', $title ) ) ),
			esc_attr( $title ),
			esc_attr( $lang ),
			do_shortcode( '' !== $content ? $content : esc_html( $title ) )
		);
	}
);

/**
 * Remember that the page uses previews.
 *
 * @param bool $set Set the flag.
 * @return bool
 */
function ifo_wiki_needed( $set = false ) {
	static $needed = false;
	if ( $set ) {
		$needed = true;
	}
	return $needed;
}

/**
 * Whether plain Wikipedia links are turned into previews on this page: the
 * site-wide "detect links" setting, or the plugin's per-post switch
 * (wikipediapreview_detectlinks) on posts that had it set.
 *
 * @return bool
 */
function ifo_wiki_detect() {
	if ( ifo_opt( 'wp_detect' ) ) {
		return true;
	}
	$id = is_singular() ? get_queried_object_id() : 0;
	return $id && (bool) get_post_meta( $id, 'wikipediapreview_detectlinks', true );
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ifo_opt( 'wp_enabled' ) && is_singular() && false !== strpos( $content, 'wikipedia-preview' ) ) {
			ifo_wiki_needed( true );
		}
		if ( ifo_opt( 'wp_enabled' ) && ifo_wiki_detect() && is_singular() && false !== strpos( $content, 'wikipedia.org/wiki/' ) ) {
			ifo_wiki_needed( true );
		}
		return $content;
	},
	5
);

add_action(
	'wp_footer',
	static function () {
		if ( ! ifo_wiki_needed() || ! ifo_opt( 'wp_enabled' ) || ! is_readable( IFO_DIR . '/js/vendor/wikipedia-preview.js' ) || ! is_readable( IFO_DIR . '/css/vendor/wikipedia-preview.css' ) ) {
			return;
		}
		wp_enqueue_style( 'ifo-wikipedia-preview', IFO_URI . '/css/vendor/wikipedia-preview.css', array(), IFO_VERSION );
		wp_enqueue_script( 'ifo-wikipedia-preview', IFO_URI . '/js/vendor/wikipedia-preview.js', array(), IFO_VERSION, true );
		wp_enqueue_script( 'ifo-wikipedia-init', IFO_URI . '/js/wikipedia-init.js', array( 'ifo-wikipedia-preview' ), IFO_VERSION, true );
		wp_localize_script( 'ifo-wikipedia-init', 'ifoWikipedia', array( 'detect' => ifo_wiki_detect() ) );
	},
	1
);
