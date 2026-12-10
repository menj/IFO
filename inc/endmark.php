<?php
/**
 * End mark: a small symbol (or image) closing an article, as in a printed
 * magazine. Replaces the Endmark plugin. Placed at the end of the last
 * paragraph, before any notes; `[endmark]` places it by hand.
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
	$size = (int) ifo_opt( 'em_size' );
	// No image chosen: the theme's own, a round portrait of Al Faruqi.
	if ( 'image' === ifo_opt( 'em_type' ) && ! (int) ifo_opt( 'em_image_id' ) ) {
		return '<span class="ifo-endmark ifo-endmark--portrait" aria-hidden="true"><img class="ifo-endmark__img" src="' . esc_url( IFO_URI . '/assets/img/endmark-faruqi.webp' ) . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy" decoding="async"></span>';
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
