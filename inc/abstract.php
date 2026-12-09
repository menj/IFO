<?php
/**
 * Abstract box: a highlighted summary at the head of an article, from the
 * `[abstract]` shortcode or the Abstract block. Replaces the Abstract Box
 * plugin; both its shortcode and its `abstract-box/abstract` block keep
 * working. Colours come from the theme's colour scheme. The abstract is also
 * added to the page's structured data.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of one box, from shortcode attributes or block attributes.
 *
 * @param array $atts Attributes.
 * @return array
 */
function ifo_abstract_atts( $atts ) {
	return shortcode_atts(
		array(
			'title'        => __( 'Abstract', 'ifo' ),
			'subtitle'     => '',
			'title_tag'    => 'div',
			'style'        => '',
			'bg_color'     => '',
			'bg_color_end' => '',
			'text_color'   => '',
			'title_color'  => '',
			'accent_color' => '',
		),
		(array) $atts,
		'abstract'
	);
}

/**
 * HTML of one abstract box.
 *
 * @param array  $atts    Attributes (see ifo_abstract_atts()).
 * @param string $content Inner HTML.
 * @return string
 */
function ifo_abstract_render( $atts, $content = '' ) {
	$atts   = ifo_abstract_atts( $atts );
	$styles = array( 'modern', 'academic', 'minimal', 'card', 'ruled', 'editorial', 'summary' );
	$style  = in_array( $atts['style'], $styles, true ) ? $atts['style'] : ifo_opt( 'ab_style' );
	$tag    = in_array( strtolower( $atts['title_tag'] ), array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span' ), true ) ? strtolower( $atts['title_tag'] ) : 'div';

	$classes = array( 'abstract-box', 'ifo-abstract', 'ifo-abstract--' . $style );
	if ( ifo_opt( 'ab_hover' ) ) {
		$classes[] = 'ifo-abstract--hover';
	}

	$vars = array( '--ifo-ab-radius:' . (int) ifo_opt( 'ab_radius' ) . 'px' );
	foreach ( array( 'bg_color' => '--ifo-ab-bg', 'bg_color_end' => '--ifo-ab-bg-end', 'text_color' => '--ifo-ab-text', 'title_color' => '--ifo-ab-title', 'accent_color' => '--ifo-ab-accent' ) as $att => $prop ) {
		$hex = sanitize_hex_color( $atts[ $att ] );
		if ( $hex ) {
			$vars[] = $prop . ':' . $hex;
		}
	}

	wp_enqueue_style( 'ifo-abstract' );
	$out  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" style="' . esc_attr( implode( ';', $vars ) ) . '">';
	$out .= '<' . $tag . ' class="ifo-abstract__title">' . esc_html( $atts['title'] ) . '</' . $tag . '>';
	if ( '' !== $atts['subtitle'] ) {
		$out .= '<div class="ifo-abstract__subtitle">' . esc_html( $atts['subtitle'] ) . '</div>';
	}
	$out .= '<div class="ifo-abstract__content">' . wp_kses_post( do_shortcode( $content ) ) . '</div></div>';
	return $out;
}

if ( ifo_feature_opt( 'ab_enabled' ) && ! ifo_plugin_still_active( 'abstract' ) ) {
	add_shortcode( 'abstract', 'ifo_abstract_render' );

	add_action(
		'init',
		static function () {
			wp_register_script( 'ifo-abstract-block', IFO_URI . '/js/abstract-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), IFO_VERSION, true );
			$args = array(
				'editor_script'   => 'ifo-abstract-block',
				'render_callback' => static function ( $attributes, $content ) {
					$map = array( 'titleTag' => 'title_tag', 'bgColor' => 'bg_color', 'bgColorEnd' => 'bg_color_end', 'textColor' => 'text_color', 'titleColor' => 'title_color', 'accentColor' => 'accent_color' );
					$out = array();
					foreach ( (array) $attributes as $key => $value ) {
						if ( '' !== $value ) {
							$out[ $map[ $key ] ?? $key ] = $value;
						}
					}
					return ifo_abstract_render( $out, $content );
				},
				'attributes'      => array(
					'title'       => array( 'type' => 'string', 'default' => '' ),
					'subtitle'    => array( 'type' => 'string', 'default' => '' ),
					'titleTag'    => array( 'type' => 'string', 'default' => 'div' ),
					'style'       => array( 'type' => 'string', 'default' => '' ),
					'bgColor'     => array( 'type' => 'string', 'default' => '' ),
					'bgColorEnd'  => array( 'type' => 'string', 'default' => '' ),
					'textColor'   => array( 'type' => 'string', 'default' => '' ),
					'titleColor'  => array( 'type' => 'string', 'default' => '' ),
					'accentColor' => array( 'type' => 'string', 'default' => '' ),
				),
			);
			// The old plugin's block name is registered too, so saved pages keep rendering.
			foreach ( array( 'ifo/abstract', 'abstract-box/abstract' ) as $name ) {
				if ( ! WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
					register_block_type( $name, $args );
				}
			}
		}
	);

	add_action(
		'wp_enqueue_scripts',
		static function () {
			wp_register_style( 'ifo-abstract', IFO_URI . '/css/abstract.css', array( 'ifo' ), IFO_VERSION );
		}
	);
	add_action(
		'enqueue_block_assets',
		static function () {
			if ( is_admin() ) {
				wp_enqueue_style( 'ifo-abstract', IFO_URI . '/css/abstract.css', array( 'ifo' ), IFO_VERSION );
			}
		}
	);
}

/**
 * Plain text of the first abstract in a post, and its subtitle.
 *
 * @param WP_Post $post Post.
 * @return array{text:string,subtitle:string}|null
 */
function ifo_abstract_text( $post ) {
	$content = (string) $post->post_content;
	$inner   = '';
	$sub     = '';
	if ( has_block( 'ifo/abstract', $content ) || has_block( 'abstract-box/abstract', $content ) ) {
		foreach ( parse_blocks( $content ) as $block ) {
			if ( in_array( $block['blockName'], array( 'ifo/abstract', 'abstract-box/abstract' ), true ) ) {
				$inner = implode( "\n", array_map( 'render_block', $block['innerBlocks'] ) );
				$sub   = isset( $block['attrs']['subtitle'] ) ? (string) $block['attrs']['subtitle'] : '';
				break;
			}
		}
	}
	if ( '' === $inner && has_shortcode( $content, 'abstract' ) ) {
		if ( preg_match_all( '/' . get_shortcode_regex( array( 'abstract' ) ) . '/s', $content, $m, PREG_SET_ORDER ) ) {
			$atts  = shortcode_parse_atts( $m[0][3] );
			$sub   = is_array( $atts ) && isset( $atts['subtitle'] ) ? (string) $atts['subtitle'] : '';
			$inner = (string) $m[0][5];
		}
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( do_shortcode( $inner ), true ) ) );
	return '' === $text ? null : array( 'text' => $text, 'subtitle' => wp_strip_all_tags( $sub, true ) );
}

// Structured data: the abstract as its own entity in the page's graph.
add_filter(
	'ifo_schema_graph',
	static function ( $graph ) {
		if ( ! ifo_opt( 'ab_enabled' ) || ! ifo_opt( 'ab_schema' ) || ! is_singular() || ! apply_filters( 'ifo_abstract_schema', true ) ) {
			return $graph;
		}
		$post     = get_queried_object();
		$abstract = $post instanceof WP_Post ? ifo_abstract_text( $post ) : null;
		if ( ! $abstract ) {
			return $graph;
		}
		$node = array(
			'@type'         => ifo_opt( 'ab_schema_type' ),
			'@id'           => trailingslashit( get_permalink( $post ) ) . '#abstract',
			'url'           => get_permalink( $post ),
			'name'          => get_the_title( $post ),
			'abstract'      => $abstract['text'],
			'datePublished' => get_the_date( 'c', $post ),
			'dateModified'  => get_the_modified_date( 'c', $post ),
		);
		if ( '' !== $abstract['subtitle'] ) {
			$node['alternativeName'] = $abstract['subtitle'];
		}
		$graph[] = apply_filters( 'ifo_abstract_schema_node', $node, $post );
		return $graph;
	}
);
