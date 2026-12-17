<?php
/**
 * Table of contents on long texts, using the bundled WP TOC library
 * (inc/vendor/wp-toc, GPL-3.0-or-later, https://github.com/menj/wp-toc).
 *
 * The library builds the list, the heading anchors and the schema.org data.
 * The theme supplies the settings (Appearance → IFO Options → Reading Tools)
 * and its own styles in css/toc.css, in place of the library's stylesheet.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

require_once IFO_DIR . '/inc/vendor/wp-toc/wp-toc.php';

// The theme's stylesheet replaces the library's.
add_filter( 'wp_toc_load_css', '__return_false' );

/**
 * Settings for the automatic table of contents, from the theme options.
 */
add_filter(
	'wp_toc_auto_insert',
	function ( $settings, $post_id = 0 ) {
		$settings['enabled']    = (bool) ifo_opt( 'toc_enabled' );
		$settings['post_types'] = (array) ifo_opt( 'toc_post_types' );
		$settings['position']   = (string) ifo_opt( 'toc_position' );
		$tags                   = (array) ifo_opt( 'toc_tags' );
		$settings['atts']       = array(
			'min'         => (string) (int) ifo_opt( 'toc_min' ),
			'tags'        => implode( ',', $tags ? $tags : array( 'h2', 'h3' ) ),
			'title'       => (string) ifo_opt( 'toc_title' ),
			'collapsible' => ifo_opt( 'toc_collapsible' ) ? 'true' : 'false',
			'collapsed'   => ifo_opt( 'toc_collapsed' ) ? 'true' : 'false',
		);
		// Include every multi-section page, even on sites with an older post type selection.
		if ( $post_id && 'page' === get_post_type( $post_id ) ) {
			$settings['post_types']  = array( 'page' );
			$settings['atts']['min'] = '2';
		}
		if ( $post_id && get_post_meta( $post_id, '_ifo_no_toc', true ) ) {
			$settings['enabled'] = false;
		}
		return $settings;
	},
	10,
	2
);

// Explicit placements inherit the same appearance as automatic tables.
add_filter(
	'wp_toc_default_atts',
	function ( $atts ) {
		$atts['collapsible'] = ifo_opt( 'toc_collapsible' ) ? 'true' : 'false';
		$atts['collapsed']   = ifo_opt( 'toc_collapsed' ) ? 'true' : 'false';
		$title               = (string) ifo_opt( 'toc_title' );
		if ( '' !== $title ) {
			$atts['title'] = $title;
		}
		return $atts;
	}
);

// Mark actual footnotes for WP TOC, including older imported book chapters.
// Stripping digits from plain labels would also truncate dates and names.
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_string( $content ) || ! str_contains( $content, 'ifo-fnref' ) || false === stripos( $content, '<h' ) ) {
			return $content;
		}
		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( array( 'tag_name' => 'SUP', 'class_name' => 'ifo-fnref' ) ) ) {
			if ( null === $tags->get_attribute( 'data-fn' ) ) {
				$tags->set_attribute( 'data-fn', 'ifo' );
			}
		}
		return $tags->get_updated_html();
	},
	98
);

/**
 * Theme stylesheet, only where a table of contents can appear.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! ifo_opt( 'toc_enabled' ) && ! is_singular() ) {
			return;
		}
		if ( is_singular() ) {
			wp_enqueue_style( 'ifo-toc', IFO_URI . '/css/toc.css', array( 'ifo' ), IFO_VERSION );
			wp_enqueue_script( 'ifo-toc', IFO_URI . '/js/toc.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	},
	110
);
