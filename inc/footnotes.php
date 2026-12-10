<?php
/**
 * Footnotes written in the text between double parentheses:
 * "…as he wrote ((See the first chapter.))". Each becomes a numbered
 * superscript link, and the notes are listed under "Notes" at the end, with a
 * link back. `((ref:2))` repeats note 2; `<!--startnum=5-->` starts at 5.
 * Replaces the Footnotes Made Easy plugin.
 *
 * Not applied to books: their text may contain double parentheses of its own,
 * and their notes come from the book files (`[^1]`). See the
 * `ifo_footnotes_post_types` filter.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Footnote numbering styles (those of Footnotes Made Easy), with their names.
 *
 * @return array<string,string>
 */
function ifo_footnote_style_names() {
	return array(
		'decimal'              => __( '1, 2, 3', 'ifo' ),
		'decimal-leading-zero' => __( '01, 02, 03', 'ifo' ),
		'lower-alpha'          => __( 'a, b, c', 'ifo' ),
		'upper-alpha'          => __( 'A, B, C', 'ifo' ),
		'lower-roman'          => __( 'i, ii, iii', 'ifo' ),
		'upper-roman'          => __( 'I, II, III', 'ifo' ),
		'symbol'               => __( 'Symbols (*, **, ***)', 'ifo' ),
	);
}

/**
 * The numbering style for a post: its own (the plugin's `footnote_style`
 * field), else the site's.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function ifo_footnote_style( $post_id ) {
	$styles = ifo_footnote_style_names();
	$own    = (string) get_post_meta( $post_id, 'footnote_style', true );
	if ( isset( $styles[ $own ] ) ) {
		return $own;
	}
	$site = (string) ifo_opt( 'fn_style' );
	return isset( $styles[ $site ] ) ? $site : 'decimal';
}

/**
 * A note's mark in a numbering style.
 *
 * @param int    $n     Note number.
 * @param string $style Style.
 * @param int    $total Highest number in the list.
 * @return string
 */
function ifo_footnote_mark( $n, $style, $total ) {
	switch ( $style ) {
		case 'decimal-leading-zero':
			return str_pad( (string) $n, max( 2, strlen( (string) $total ) ), '0', STR_PAD_LEFT );
		case 'lower-alpha':
		case 'upper-alpha':
			$out = '';
			for ( $i = $n; $i > 0; $i = intdiv( $i - 1, 26 ) ) {
				$out = chr( 65 + ( $i - 1 ) % 26 ) . $out;
			}
			return 'lower-alpha' === $style ? strtolower( $out ) : $out;
		case 'lower-roman':
		case 'upper-roman':
			$map = array( 'M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1 );
			$out = '';
			$i   = $n;
			foreach ( $map as $r => $v ) {
				while ( $i >= $v ) {
					$out .= $r;
					$i   -= $v;
				}
			}
			return 'lower-roman' === $style ? strtolower( $out ) : $out;
		case 'symbol':
			$symbol = (string) ifo_opt( 'fn_symbol' );
			return str_repeat( '' !== $symbol ? $symbol : '*', $n );
	}
	return (string) $n;
}

/**
 * Turn ((notes)) in content into footnote links and a list.
 *
 * @param string $content Post content.
 * @param int    $post_id Post ID (makes the anchors unique).
 * @return string
 */
function ifo_footnotes_process( $content, $post_id ) {
	if ( false === strpos( $content, '((' ) ) {
		return $content;
	}

	// Leave code and scripts alone.
	$kept    = array();
	$content = preg_replace_callback(
		'~<(script|style|pre|code|textarea)\b.*?</\1>~is',
		static function ( $m ) use ( &$kept ) {
			$kept[] = $m[0];
			return '<!--ifo-keep-' . ( count( $kept ) - 1 ) . '-->';
		},
		$content
	);

	$start = 1;
	if ( preg_match( '/<!--startnum=(\d+)-->/', $content, $sm ) ) {
		$start   = max( 1, (int) $sm[1] );
		$content = str_replace( $sm[0], '', $content );
	}

	$notes   = array();
	$style   = ifo_footnote_style( $post_id );
	$combine = (bool) ifo_opt( 'fn_combine' );
	$uses    = array();
	$content = preg_replace_callback(
		'~<!--.*?-->(*SKIP)(*F)|<(?:"[^"]*"|\'[^\']*\'|[^\'"<>])+>(*SKIP)(*F)|\(\((.+?)\)\)~s',
		static function ( $m ) use ( &$notes, &$uses, $combine, $start, $post_id ) {
			$text = trim( $m[1] );
			if ( '' === $text ) {
				return $m[0];
			}
			if ( preg_match( '/^ref:(\d+)$/', $text, $ref ) ) {
				$n = (int) $ref[1];
				if ( $n < $start || ! isset( $notes[ $n - $start ] ) ) {
					return $m[0];
				}
				$index = $n - $start;
			} else {
				$index = false;
				if ( $combine ) {
					$index = array_search( $text, $notes, true );
				}
				if ( false === $index ) {
					$notes[] = $text;
					$index   = count( $notes ) - 1;
				}
			}
			$uses[ $index ] = isset( $uses[ $index ] ) ? $uses[ $index ] + 1 : 1;
			$n              = $index + $start;
			$ref_id         = sprintf( 'fnref-%d-%d-%d', $post_id, $n, $uses[ $index ] );
			$plain          = trim( wp_strip_all_tags( $notes[ $index ] ) );
			return sprintf(
				'<sup class="ifo-fnref" id="%1$s"><a href="#fn-%2$d-%3$d"%4$s aria-label="%5$s"><!--ifo-fnmark-%3$d--></a></sup>',
				esc_attr( $ref_id ),
				$post_id,
				$n,
				ifo_opt( 'fn_tooltips' ) ? ' data-note="' . esc_attr( wp_html_excerpt( $plain, 240, '…' ) ) . '"' : '',
				/* translators: %d: note number */
				esc_attr( sprintf( __( 'Note %d', 'ifo' ), $n ) )
			);
		},
		$content
	);

	if ( $notes ) {
		$items = '';
		foreach ( $notes as $i => $text ) {
			$n     = $i + $start;
			$back  = '';
			$count = isset( $uses[ $i ] ) ? $uses[ $i ] : 1;
			for ( $u = 1; $u <= $count; $u++ ) {
				$back .= sprintf( ' <a class="ifo-fnback" href="#fnref-%d-%d-%d" aria-label="%s">↩</a>', $post_id, $n, $u, esc_attr__( 'Back to the text', 'ifo' ) );
			}
			$items .= sprintf( '<li id="fn-%d-%d"><span class="ifo-footnotes__mark" aria-hidden="true"><!--ifo-fnmark-%d--></span> %s%s</li>', $post_id, $n, $n, wp_kses_post( $text ), $back );
		}
		$content .= '<h2 class="wp-block-heading ifo-footnotes-title">' . esc_html__( 'Notes', 'ifo' ) . '</h2>'
			. '<ol class="wp-block-list ifo-footnotes ifo-footnotes--' . esc_attr( $style ) . '" start="' . (int) $start . '">' . $items . '</ol>';
		// Marks need the last number (01 … 12), so they are written in last.
		$total   = $start + count( $notes ) - 1;
		$content = preg_replace_callback(
			'/<!--ifo-fnmark-(\d+)-->/',
			static function ( $m ) use ( $style, $total ) {
				return esc_html( ifo_footnote_mark( (int) $m[1], $style, $total ) );
			},
			$content
		);
		wp_enqueue_style( 'ifo-content' );
	}

	return preg_replace_callback(
		'/<!--ifo-keep-(\d+)-->/',
		static function ( $m ) use ( $kept ) {
			return $kept[ (int) $m[1] ] ?? $m[0];
		},
		$content
	);
}

if ( ifo_feature_opt( 'fn_enabled' ) && ! ifo_plugin_still_active( 'footnotes' ) ) {
	add_filter(
		'the_content',
		static function ( $content ) {
			$post = get_post();
			if ( ! $post || ! in_the_loop() || ! in_array( $post->post_type, apply_filters( 'ifo_footnotes_post_types', array( 'post', 'page' ) ), true ) ) {
				return $content;
			}
			return ifo_footnotes_process( $content, (int) $post->ID );
		},
		11
	);
}
