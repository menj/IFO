<?php
/**
 * Pull quotes: one line of an article or chapter, set apart in the theme's
 * own frame.
 *
 * The line is always the text's own words. content/pullquotes.json holds the
 * one chosen for each text; Page options can replace it. When the text no
 * longer has that line, or none was chosen, a fitting sentence is taken from
 * the text. Added on display only: the stored text is never changed.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The chosen lines of a post, or of its English translation.
 *
 * @param WP_Post $post    Article or chapter.
 * @param bool    $english The chapter's English translation.
 * @return string[]|null Null for a page that is no text: a glossary, a list of references.
 */
function ifo_pullquote_chosen( $post, $english = false ) {
	static $data = null;
	if ( ! $english ) {
		$own = preg_split( '/\R/u', (string) get_post_meta( $post->ID, '_ifo_pullquote', true ), -1, PREG_SPLIT_NO_EMPTY );
		$own = array_values( array_filter( array_map( 'trim', (array) $own ) ) );
		if ( $own ) {
			return $own;
		}
	}
	if ( null === $data ) {
		$data = json_decode( (string) file_get_contents( IFO_DIR . '/content/pullquotes.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file.
	}
	if ( 'post' === $post->post_type ) {
		$line = $data['articles'][ $post->post_name ] ?? false;
	} else {
		$book = $post->post_parent ? ifo_book_root( $post ) : null;
		$file = pathinfo( (string) get_post_meta( $post->ID, '_ifo_source_file', true ), PATHINFO_FILENAME );
		$line = $book ? ( $data['books'][ $book->post_name ][ $file . ( $english ? '.en' : '' ) ] ?? false ) : false;
	}
	if ( '' === $line ) {
		return null;
	}
	return false === $line ? array() : array( $line );
}

/**
 * The running paragraphs of a text, those of its long quotations included:
 * not those in lists, tables or figures, and not the notes.
 *
 * @param string $html Content.
 * @return array[] Each with start, end, quoted, and text (only its emphasis is kept as markup).
 */
function ifo_pullquote_paragraphs( $html ) {
	$limit = strlen( $html );
	foreach ( array( 'ifo-footnotes-title', 'class="wp-block-list ifo-footnotes"', 'class="footnotes"', 'id="footnotes"', 'id="notes"' ) as $needle ) {
		$at    = strpos( $html, $needle );
		$limit = false === $at ? $limit : min( $limit, $at );
	}
	if ( ! preg_match_all( '~<(/?)(blockquote|table|ul|ol|figure|pre|details|aside|nav|section)\b[^>]*>|<p\b[^>]*>(.*?)</p>~is', substr( $html, 0, $limit ), $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return array();
	}
	$out   = array();
	$depth = 0;
	$quote = 0;
	foreach ( $m as $hit ) {
		if ( isset( $hit[3] ) ) {
			// Note marks and their pop-up text are not part of the sentence.
			$text = preg_replace( '~<(sup|button)\b[^>]*>.*?</\1>|<span[^>]*class="[^"]*ifo-(?:fn|endmark)[^"]*"[^>]*>.*?</span>~is', '', $hit[3][0] );
			$text = strip_tags( str_replace( array( '&amp;', '&lt;', '&gt;' ), array( '&amp;amp;', '&amp;lt;', '&amp;gt;' ), $text ), '<em><i>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- emphasis is kept.
			$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
			if ( 0 === $depth && '' !== $text ) {
				$out[] = array(
					'start'  => $hit[0][1],
					'end'    => $hit[0][1] + strlen( $hit[0][0] ),
					'quoted' => $quote > 0,
					'text'   => $text,
				);
			}
		} elseif ( 'blockquote' === strtolower( $hit[2][0] ) ) {
			$quote = max( 0, $quote + ( '' === $hit[1][0] ? 1 : -1 ) );
		} else {
			$depth = max( 0, $depth + ( '' === $hit[1][0] ? 1 : -1 ) );
		}
	}
	return $out;
}

/**
 * Find a line in the paragraphs, whatever its quotation marks, dashes and
 * emphasis.
 *
 * @param array[] $paragraphs From ifo_pullquote_paragraphs().
 * @param string  $line       Line.
 * @return array{0:int,1:string}|null Paragraph number and the line as the text has it.
 */
function ifo_pullquote_find( $paragraphs, $line ) {
	$line = preg_replace( '/\s+/u', ' ', trim( str_replace( '…', '...', $line ) ) );
	$tag  = '(?:</?(?:em|i)\b[^>]*>)*';
	$re   = '';
	foreach ( preg_split( '/(\.\.\.|[-–—]+|.)/u', $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $bit ) {
		if ( ' ' === $bit ) {
			$re .= '\s+';
		} elseif ( '...' === $bit ) {
			$re .= '(?:\.\.\.|…)';
		} elseif ( preg_match( '/^[-–—]+$/u', $bit ) ) {
			$re .= '[-–—]+';
		} elseif ( preg_match( '/^[\'‘’′]$/u', $bit ) ) {
			$re .= '[\'‘’′]';
		} elseif ( preg_match( '/^["“”″]$/u', $bit ) ) {
			$re .= '["“”″]';
		} else {
			$re .= preg_quote( $bit, '~' );
		}
		$re .= $tag;
	}
	foreach ( $paragraphs as $i => $p ) {
		if ( preg_match( '~' . $tag . $re . '~u', $p['text'], $m ) ) {
			return array( $i, trim( $m[0] ) );
		}
	}
	return null;
}

/**
 * A sentence that can stand alone, for a text without a chosen line.
 *
 * @param array[] $paragraphs From ifo_pullquote_paragraphs().
 * @return array{0:int,1:string}|null
 */
function ifo_pullquote_pick( $paragraphs ) {
	$best  = null;
	$top   = 0;
	$count = count( $paragraphs );
	// Openings that lean on the sentence before, and endings that are only an abbreviation.
	$leans = '/^(?:this|that|these|those|it|its|he|she|his|her|they|their|them|but|and|or|nor|yet|so|thus|hence|however|therefore|such|here|there|then|as|for example|moreover|furthermore|also|again|indeed|finally|similarly|likewise|other|another|both|in this|in that|at this|on this|for this|first|second|third)\b/iu';
	$abbr  = '/(?:\b(?:mr|mrs|dr|prof|st|vs|cf|vol|no|pp?|ed|eds|jr|op|cit|ibid|etc|e\.g|i\.e)|\b\p{Lu})\.$/iu';
	foreach ( $paragraphs as $i => $p ) {
		foreach ( preg_split( '/(?<=[.!?؟])\s+/u', $p['text'] ) as $sentence ) {
			$plain = trim( wp_strip_all_tags( $sentence ) );
			$chars = mb_strlen( $plain );
			if ( $chars < 60 || $chars > 230 || ! preg_match( '/^(?:\p{Lu}|\p{Arabic}).*[.!؟]$/su', $plain ) || preg_match( '/[\d()\[\]:;"“”«»]/u', $plain ) || preg_match( $leans, $plain ) || preg_match( $abbr, $plain ) ) {
				continue;
			}
			$score  = 10 - abs( $chars - 130 ) / 20;
			$score += preg_match( '/\b(?:is|are|must|cannot|never|always|only|every)\b/i', $plain ) ? 3 : 0;
			$score -= 4 * abs( ( $i + 0.5 ) / $count - 0.4 );
			$score -= $p['quoted'] ? 20 : 0;
			$score -= preg_match( '/\b(?:I|my|we|our|you)\b/', $plain ) ? 4 : 0;
			if ( null === $best || $score > $top ) {
				$best = array( $i, trim( $sentence ) );
				$top  = $score;
			}
		}
	}
	return $best;
}

/**
 * Where a quote goes: between two paragraphs near its own sentence, never
 * under a heading or before the second paragraph's end when that can be helped.
 *
 * @param string  $html       Content.
 * @param array[] $paragraphs From ifo_pullquote_paragraphs().
 * @param int     $i          Paragraph with the sentence.
 * @return int Offset.
 */
function ifo_pullquote_position( $html, $paragraphs, $i ) {
	foreach ( $i ? array( $i, $i + 1, $i + 2, $i - 1 ) : array( 2, 1, 3 ) as $gap ) {
		if ( $gap < 1 || ! isset( $paragraphs[ $gap ] ) ) {
			continue;
		}
		$from = $paragraphs[ $gap - 1 ]['end'];
		if ( '' === trim( preg_replace( '/<!--.*?-->/s', '', substr( $html, $from, $paragraphs[ $gap ]['start'] - $from ) ) ) ) {
			return $from;
		}
	}
	return $paragraphs[ $i ]['end'];
}

/**
 * The markup. A line repeated from the text is passed over by screen readers
 * and search snippets, which have it already.
 *
 * @param string $line     Line; emphasis allowed.
 * @param bool   $repeated The line is in the text.
 * @return string
 */
function ifo_pullquote_html( $line, $repeated = true ) {
	$line = force_balance_tags( wp_kses( $line, array( 'em' => array(), 'i' => array() ) ) );
	return '<div class="wp-block-pullquote ifo-pullquote"' . ( $repeated ? ' aria-hidden="true" data-nosnippet' : '' ) . '><blockquote><p>' . trim( $line ) . '</p></blockquote></div>';
}

/**
 * Add the pull quote to a text.
 *
 * @param string  $html    Rendered text.
 * @param WP_Post $post    Article or chapter.
 * @param bool    $english The text is the chapter's English translation.
 * @return string
 */
function ifo_pullquote_insert( $html, $post, $english = false ) {
	if ( ! ifo_pullquote_applies( $post ) || str_contains( $html, 'wp-block-pullquote' ) ) {
		return $html;
	}
	$paragraphs = ifo_pullquote_paragraphs( $html );
	if ( ! $paragraphs ) {
		return $html;
	}
	$own   = ! $english && '' !== trim( (string) get_post_meta( $post->ID, '_ifo_pullquote', true ) );
	$add   = array();
	$lines = ifo_pullquote_chosen( $post, $english );
	if ( null === $lines ) {
		return $html;
	}
	foreach ( $lines as $line ) {
		$found = ifo_pullquote_find( $paragraphs, $line );
		if ( $found ) {
			$add[ ifo_pullquote_position( $html, $paragraphs, $found[0] ) ][] = ifo_pullquote_html( $found[1] );
		} elseif ( $own ) {
			$add[ ifo_pullquote_position( $html, $paragraphs, intdiv( count( $paragraphs ), 2 ) ) ][] = ifo_pullquote_html( esc_html( $line ), false );
		}
	}
	if ( ! $add && ifo_opt( 'pq_auto' ) && count( preg_split( '/\s+/u', implode( ' ', array_column( $paragraphs, 'text' ) ) ) ) >= (int) ifo_opt( 'pq_min_words' ) ) {
		$found = ifo_pullquote_pick( $paragraphs );
		if ( $found ) {
			$add[ ifo_pullquote_position( $html, $paragraphs, $found[0] ) ][] = ifo_pullquote_html( $found[1] );
		}
	}
	if ( $add ) {
		wp_enqueue_style( 'ifo-pullquote' );
		krsort( $add );
		foreach ( $add as $at => $quotes ) {
			$html = substr( $html, 0, $at ) . implode( '', $quotes ) . substr( $html, $at );
		}
	}
	return $html;
}

/**
 * Whether a post gets a pull quote.
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function ifo_pullquote_applies( $post ) {
	return ifo_opt( 'pq_enabled' )
		&& in_array( $post->post_type, ifo_option_types( 'pq_post_types' ), true )
		// A book's own page is its contents, not a text.
		&& ( 'ifo_book' !== $post->post_type || $post->post_parent )
		&& ! get_post_meta( $post->ID, '_ifo_pullquote_off', true )
		&& ! in_array( $post->ID, array_map( 'absint', preg_split( '/[\s,]+/', (string) ifo_opt( 'pq_exclude' ), -1, PREG_SPLIT_NO_EMPTY ) ), true );
}

// After paragraphs, notes and typography; before the original and its translation are joined (40).
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || is_feed() || post_password_required() ) {
			return $content;
		}
		return ifo_pullquote_insert( $content, get_post() );
	},
	30
);

// The same design for a Pullquote block placed by hand, on the site and in the editor.
add_action(
	'init',
	static function () {
		wp_register_style( 'ifo-pullquote', IFO_URI . '/css/pullquote.css', array(), IFO_VERSION );
		wp_enqueue_block_style( 'core/pullquote', array( 'handle' => 'ifo-pullquote' ) );
	}
);
