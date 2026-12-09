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
				'<sup class="ifo-fnref" id="%1$s"><a href="#fn-%2$d-%3$d"%4$s aria-label="%5$s">%3$d</a></sup>',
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
			$items .= sprintf( '<li id="fn-%d-%d">%s%s</li>', $post_id, $n, wp_kses_post( $text ), $back );
		}
		$content .= '<h2 class="wp-block-heading ifo-footnotes-title">' . esc_html__( 'Notes', 'ifo' ) . '</h2>'
			. '<ol class="wp-block-list ifo-footnotes" start="' . (int) $start . '">' . $items . '</ol>';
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
