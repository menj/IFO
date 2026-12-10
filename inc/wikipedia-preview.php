<?php
/**
 * Wikipedia Preview: a card with the opening of the Wikipedia article when a
 * reader hovers or taps a marked link. Replaces the Wikipedia Preview plugin;
 * the script and style are the Wikimedia Foundation's own, vendored under the
 * MIT licence (css/vendor/wikipedia-preview.LICENSE.txt).
 *
 * Mark words in the editor with the plugin's own "Wikipedia Preview" button
 * (its editor script is bundled too), which saves
 * <span data-wikipedia-preview data-wp-title data-wp-lang>, or write
 * [wiki title="Hajj" lang="en"]text[/wiki]. Ordinary links to Wikipedia get a
 * card as well, as with the plugin, unless "detect links" is turned off for
 * the post (the plugin's wikipediapreview_detectlinks field) or the site.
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
			'<a class="wikipedia-preview wmf-wp-with-preview" href="%1$s" data-wikipedia-preview data-wp-title="%2$s" data-wp-lang="%3$s">%4$s</a>',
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
	$id = is_singular() ? get_queried_object_id() : 0;
	if ( $id && metadata_exists( 'post', $id, 'wikipediapreview_detectlinks' ) ) {
		return (bool) get_post_meta( $id, 'wikipediapreview_detectlinks', true );
	}
	return (bool) ifo_opt( 'wp_detect' );
}

// The plugin's per-post "detect links" switch, edited in its editor panel.
add_action(
	'init',
	static function () {
		register_post_meta(
			'',
			'wikipediapreview_detectlinks',
			array(
				'show_in_rest'  => true,
				'single'        => true,
				'type'          => 'boolean',
				'default'       => true,
				'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}
);

// The plugin's editor tools: the "Wikipedia Preview" format button and panel.
add_action(
	'enqueue_block_editor_assets',
	static function () {
		if ( ! ifo_opt( 'wp_enabled' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'site-editor' === $screen->id ) {
			return;
		}
		wp_enqueue_script( 'ifo-wikipedia-preview-lib', IFO_URI . '/js/vendor/wikipedia-preview.js', array(), IFO_VERSION, true );
		wp_enqueue_script( 'ifo-wikipedia-preview-editor', IFO_URI . '/js/vendor/wikipedia-preview-editor.js', array( 'ifo-wikipedia-preview-lib', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins', 'wp-rich-text' ), IFO_VERSION, true );
		wp_enqueue_style( 'ifo-wikipedia-preview', IFO_URI . '/css/vendor/wikipedia-preview.css', array(), IFO_VERSION );
		wp_enqueue_style( 'ifo-wikipedia-preview-editor', IFO_URI . '/css/vendor/wikipedia-preview-editor.css', array(), IFO_VERSION );
	}
);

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

// 1.17.0: the plugin previewed ordinary Wikipedia links unless a post turned
// that off. Saved settings from before carried "detect links" off, so it is
// switched on once; after that the setting is the site's to change.
add_action(
	'init',
	static function () {
		if ( get_option( 'ifo_wp_detect_on' ) ) {
			return;
		}
		$options = get_option( 'ifo_options', array() );
		$options = is_array( $options ) ? $options : array();
		$options['wp_detect'] = 1;
		update_option( 'ifo_options', $options );
		update_option( 'ifo_wp_detect_on', 1, false );
	},
	20
);
