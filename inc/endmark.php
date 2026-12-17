<?php
/**
 * End mark: a small symbol (or image) closing an article, as in a printed
 * magazine. Replaces the Endmark plugin. Placed at the end of the last
 * paragraph, before any notes; `[endmark]` or the End mark block (the
 * plugin's `endmark/endmark`) places it by hand. Optionally described in the
 * page's JSON-LD, as the plugin did.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The end mark's HTML.
 *
 * @return string
 */
function ifo_endmark_html() {
	$GLOBALS['ifo_endmark_shown'] = true;
	$size = (int) ifo_opt( 'em_size' );
	// No image chosen: the theme's own, an engraved seal of al Faruqi, tinted in the scheme's accent colour.
	if ( 'image' === ifo_opt( 'em_type' ) && ! (int) ifo_opt( 'em_image_id' ) ) {
		return '<span class="ifo-endmark ifo-endmark--portrait" aria-hidden="true" style="--ifo-em-mark:url(' . esc_url( IFO_URI . '/assets/img/endmark-faruqi.webp' ) . ')"></span>';
	}
	if ( 'image' === ifo_opt( 'em_type' ) && (int) ifo_opt( 'em_image_id' ) ) {
		$img  = wp_get_attachment_image( (int) ifo_opt( 'em_image_id' ), 'thumbnail', false, array( 'class' => 'ifo-endmark__img', 'alt' => '', 'width' => $size, 'height' => $size, 'loading' => 'lazy' ) );
		if ( $img ) {
			return '<span class="ifo-endmark" aria-hidden="true">' . $img . '</span>';
		}
	}
	$symbol = trim( (string) ifo_opt( 'em_symbol' ) );
	return '' === $symbol ? '' : '<span class="ifo-endmark" aria-hidden="true">' . esc_html( $symbol ) . '</span>';
}

/**
 * Where in the content the mark goes: just before the closing tag of the last
 * paragraph that is not inside a quotation, list, table or figure, and comes
 * before any notes.
 *
 * @param string $html Content.
 * @return int|false Offset, or false when there is no paragraph.
 */
function ifo_endmark_position( $html ) {
	$limit = strlen( $html );
	foreach ( array( 'ifo-footnotes-title', 'class="wp-block-list ifo-footnotes"', 'class="footnotes"', 'id="footnotes"', 'id="notes"' ) as $needle ) {
		$at = strpos( $html, $needle );
		if ( false !== $at ) {
			$tag = strrpos( substr( $html, 0, $at ), '<' );
			if ( false !== $tag && $tag < $limit ) {
				$limit = $tag;
			}
		}
	}
	$head = substr( $html, 0, $limit );
	if ( ! preg_match_all( '~<(/?)(blockquote|table|ul|ol|figure|pre|details|aside)\b[^>]*>|</p>~i', $head, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return false;
	}
	$depth = 0;
	$last  = false;
	foreach ( $m as $hit ) {
		if ( '</p>' === strtolower( $hit[0][0] ) ) {
			if ( 0 === $depth ) {
				$last = $hit[0][1];
			}
		} elseif ( '' === $hit[1][0] ) {
			++$depth;
		} elseif ( $depth > 0 ) {
			--$depth;
		}
	}
	return $last;
}

/**
 * Once: switch the end mark on for articles and chapters. An imported plugin
 * setting had left it off. After that, IFO Options decides.
 */
add_action(
	'init',
	static function () {
		if ( get_option( 'ifo_endmark_on' ) ) {
			return;
		}
		update_option( 'ifo_endmark_on', 1, true );
		$saved = get_option( 'ifo_options' );
		if ( is_array( $saved ) ) {
			$saved['em_enabled']    = 1;
			$saved['em_post_types'] = array_values( array_unique( array_merge( isset( $saved['em_post_types'] ) ? (array) $saved['em_post_types'] : array(), array( 'post', 'ifo_book' ) ) ) );
			update_option( 'ifo_options', $saved );
		}
	},
	20
);

add_shortcode(
	'endmark',
	static function () {
		return ifo_endmark_html();
	}
);

if ( ifo_feature_opt( 'em_enabled' ) && ! ifo_plugin_still_active( 'endmark' ) ) {
	add_filter(
		'the_content',
		static function ( $content ) {
			if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || is_feed() || false !== strpos( $content, 'ifo-endmark' ) ) {
				return $content;
			}
			$id = get_the_ID();
			if ( ! in_array( get_post_type( $id ), ifo_option_types( 'em_post_types' ), true ) || get_post_meta( $id, '_endmark_disable', true ) ) {
				return $content;
			}
			if ( in_array( $id, array_map( 'absint', preg_split( '/[\s,]+/', (string) ifo_opt( 'em_exclude' ), -1, PREG_SPLIT_NO_EMPTY ) ), true ) ) {
				return $content;
			}
			$min = (int) ifo_opt( 'em_min_words' );
			if ( $min > 0 && str_word_count( wp_strip_all_tags( $content ) ) < $min ) {
				return $content;
			}
			$mark = ifo_endmark_html();
			$at   = '' === $mark ? false : ifo_endmark_position( $content );
			if ( false === $at ) {
				return $content;
			}
			wp_enqueue_style( 'ifo-content' );
			return substr( $content, 0, $at ) . $mark . substr( $content, $at );
		},
		9999
	);
}

add_action(
	'init',
	static function () {
		if ( WP_Block_Type_Registry::get_instance()->is_registered( 'endmark/endmark' ) ) {
			return;
		}
		wp_register_script( 'ifo-endmark-block', IFO_URI . '/js/endmark-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' ), IFO_VERSION, true );
		register_block_type(
			'endmark/endmark',
			array(
				'api_version'     => 3,
				'title'           => __( 'End mark', 'ifo' ),
				'category'        => 'design',
				'editor_script'   => 'ifo-endmark-block',
				'attributes'      => array( 'useGlobalSettings' => array( 'type' => 'boolean', 'default' => true ) ),
				'render_callback' => static function () {
					wp_enqueue_style( 'ifo-content' );
					return ifo_endmark_html();
				},
			)
		);
	}
);

// Structured data: the block theme draws the content before wp_head, so the mark is known by then.
add_action(
	'wp_head',
	static function () {
		if ( ! ifo_opt( 'em_schema' ) || empty( $GLOBALS['ifo_endmark_shown'] ) || ! is_singular() ) {
			return;
		}
		$url = get_permalink();
		if ( ! $url ) {
			return;
		}
		$type   = in_array( ifo_opt( 'em_schema_type' ), array( 'WebPageElement', 'CreativeWork' ), true ) ? ifo_opt( 'em_schema_type' ) : 'WebPageElement';
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => $type,
			'@id'         => $url . '#endmark',
			'name'        => __( 'End mark', 'ifo' ),
			'description' => __( 'End-of-content marker', 'ifo' ),
			'isPartOf'    => array( '@id' => $url ),
		);
		if ( 'image' === ifo_opt( 'em_type' ) ) {
			$id  = (int) ifo_opt( 'em_image_id' );
			$src = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : IFO_URI . '/assets/img/endmark-faruqi.webp';
			if ( $src ) {
				$schema['image'] = array( 'contentUrl' => $src, 'encodingFormat' => $id ? get_post_mime_type( $id ) : 'image/webp' );
			}
		}
		$schema = apply_filters( 'ifo_endmark_schema', apply_filters( 'endmark_schema_payload', $schema, array(), $url ), $url );
		if ( is_array( $schema ) && $schema ) {
			wp_print_inline_script_tag( wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ), array( 'type' => 'application/ld+json' ) );
		}
	},
	99
);
