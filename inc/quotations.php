<?php
/**
 * The front page quotation, changing every few days.
 *
 * The file content/quotations.json holds sentences copied word for word from al Faruqi's
 * own works on this site, each with the work and the address it comes from. The
 * owner sets how often they change, leaves any of them out and adds others in
 * Appearance → IFO Options → Front Page.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Days between changes, and the label of each choice. 0 keeps one quotation. */
function ifo_quotation_intervals() {
	return array(
		0  => __( 'Never: always show the quotation below', 'ifo' ),
		1  => __( 'Every day', 'ifo' ),
		3  => __( 'Every 3 days', 'ifo' ),
		7  => __( 'Every week', 'ifo' ),
		30 => __( 'Every 30 days', 'ifo' ),
	);
}

/** The bundled quotations: text, work and path, keyed by a stable id. */
function ifo_quotations() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		$file = IFO_DIR . '/content/quotations.json';
		$rows = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$list[ ifo_quotation_id( $row['text'] ) ] = $row;
		}
	}
	return $list;
}

/**
 * Id of a quotation: its words, whatever is highlighted.
 *
 * @param string $text Quotation.
 * @return string
 */
function ifo_quotation_id( $text ) {
	return substr( md5( trim( str_replace( '*', '', (string) $text ) ) ), 0, 10 );
}

/**
 * Address of the work a bundled quotation comes from, or '' when it is not on the site.
 *
 * @param string $path Path recorded with the quotation.
 * @return string
 */
function ifo_quotation_url( $path ) {
	if ( str_starts_with( $path, 'articles/' ) ) {
		$post = get_page_by_path( basename( $path ), OBJECT, 'post' );
		return $post && 'publish' === $post->post_status ? (string) get_permalink( $post ) : '';
	}
	foreach ( array( $path, strtok( $path, '/' ) ) as $try ) {
		$post = get_page_by_path( $try, OBJECT, 'ifo_book' );
		if ( $post && 'publish' === $post->post_status ) {
			return (string) get_permalink( $post );
		}
	}
	return '';
}

/**
 * Quotations in rotation: the one typed in the options, the bundled ones that
 * are switched on, then the owner's own (one per line: words | source | link).
 *
 * @param array $o Options.
 * @return array<int,array{text:string,cite:string,url?:string,path?:string}>
 */
function ifo_quotation_pool( $o ) {
	$bundled = ifo_quotations();
	$off     = (array) ( $o['statement_off'] ?? array() );
	$pool    = array();
	if ( ! isset( $bundled[ ifo_quotation_id( $o['statement_text'] ) ] ) ) {
		$pool[] = array( 'text' => $o['statement_text'], 'cite' => $o['statement_cite'], 'url' => $o['statement_url'] );
	}
	foreach ( $bundled as $id => $row ) {
		if ( ! in_array( $id, $off, true ) ) {
			/* translators: %s: title of the work quoted */
			$pool[] = array( 'text' => $row['text'], 'cite' => sprintf( __( 'Isma’il Raji al Faruqi · %s', 'ifo' ), $row['work'] ), 'path' => $row['path'] );
		}
	}
	foreach ( preg_split( '/\R/', (string) ( $o['statement_more'] ?? '' ) ) as $line ) {
		$part = array_map( 'trim', explode( '|', $line ) );
		if ( '' !== $part[0] ) {
			$pool[] = array( 'text' => $part[0], 'cite' => $part[1] ?? '', 'url' => ifo_sanitize_link( $part[2] ?? '' ) );
		}
	}
	return $pool;
}

/**
 * Options with the quotation of the day in place of the typed one.
 *
 * @param array    $o   Options.
 * @param int|null $now Time to use; now by default.
 * @return array
 */
function ifo_quotation_current( $o, $now = null ) {
	$days = (int) ( $o['statement_days'] ?? 0 );
	$pool = $days > 0 && '' !== trim( (string) $o['statement_text'] ) ? ifo_quotation_pool( $o ) : array();
	if ( ! $pool ) {
		return $o;
	}
	// Days are counted from midnight in the site's own time zone.
	$now  = null === $now ? time() : (int) $now;
	$day  = intdiv( $now + wp_timezone()->getOffset( new DateTimeImmutable( '@' . $now ) ), DAY_IN_SECONDS );
	$item = $pool[ intdiv( $day, $days ) % count( $pool ) ];
	return array_merge(
		$o,
		array(
			'statement_text' => $item['text'],
			'statement_cite' => $item['cite'],
			'statement_url'  => isset( $item['path'] ) ? ifo_quotation_url( $item['path'] ) : $item['url'],
		)
	);
}

/**
 * Ids of the bundled quotations left out, from the options form or a saved value.
 *
 * @param array $in Submitted or saved options.
 * @return string[]
 */
function ifo_sanitize_quotations_off( $in ) {
	$ids = array_keys( ifo_quotations() );
	if ( ! empty( $in['_ifo_quotations_form'] ) ) {
		return array_values( array_diff( $ids, (array) ( $in['statement_on'] ?? array() ) ) );
	}
	return array_values( array_intersect( $ids, (array) ( $in['statement_off'] ?? array() ) ) );
}

/** How often the quotation changes, in the Front Page tab. */
function ifo_render_quotation_interval() {
	ifo_row_open( __( 'Change the quotation', 'ifo' ), 'ifo-statement-days', __( 'Each change shows the next quotation in rotation. If the site uses a page cache, the new one appears once the cached front page expires.', 'ifo' ) );
	echo '<select id="ifo-statement-days" name="ifo_options[statement_days]" class="ifo-input">';
	foreach ( ifo_quotation_intervals() as $days => $label ) {
		printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $days, selected( (int) ifo_opt( 'statement_days' ), $days, false ), esc_html( $label ) );
	}
	echo '</select>';
	ifo_row_close();
}

/** The bundled quotations, each with a tick box, in the Front Page tab. */
function ifo_render_quotation_list() {
	$off  = (array) ifo_opt( 'statement_off' );
	$list = ifo_quotations();
	ifo_row_open( __( 'Quotations in rotation', 'ifo' ), '', __( 'Untick a quotation to leave it out.', 'ifo' ) );
	echo '<input type="hidden" name="ifo_options[_ifo_quotations_form]" value="1" />';
	/* translators: 1: quotations in rotation, 2: all bundled quotations */
	echo '<details class="ifo-quotes"><summary>' . esc_html( sprintf( __( '%1$d of %2$d quotations from his works', 'ifo' ), count( $list ) - count( array_intersect( $off, array_keys( $list ) ) ), count( $list ) ) ) . '</summary><ul>';
	foreach ( $list as $id => $row ) {
		printf(
			'<li><label><input type="checkbox" name="ifo_options[statement_on][]" value="%1$s"%2$s /><span>%3$s<small>%4$s</small></span></label></li>',
			esc_attr( $id ),
			checked( ! in_array( $id, $off, true ), true, false ),
			esc_html( str_replace( '*', '', $row['text'] ) ),
			esc_html( $row['work'] )
		);
	}
	echo '</ul></details>';
	ifo_row_close();
}
