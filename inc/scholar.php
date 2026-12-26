<?php
/**
 * The scholarly layer: reference marks, notes as margin glosses or a bottom
 * panel, the notes apparatus, links and quotations, and on reading pages the
 * progress line, night reading and the way back from a note.
 * Colours come from the selected colour scheme.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is this a long text: an article or a book page?
 *
 * @return bool
 */
function ifo_is_scholar_reading() {
	return is_singular( array( 'post', 'ifo_book' ) );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( ifo_is_scholar_reading() ) {
			$classes[] = 'ifo-scholar';
		}
		return $classes;
	}
);

// Late, so these rules follow the content, typography and contents styles.
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'ifo-scholar', IFO_URI . '/css/scholar.css', array( 'ifo' ), IFO_VERSION );
		wp_enqueue_script(
			'ifo-scholar',
			IFO_URI . '/js/scholar.js',
			array(),
			IFO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => false,
			)
		);
		wp_add_inline_script(
			'ifo-scholar',
			'window.ifoScholar=' . wp_json_encode(
				array(
					'note'  => __( 'Note', 'ifo' ),
					'all'   => __( 'See in the notes', 'ifo' ),
					'close' => __( 'Close', 'ifo' ),
					'back'  => __( 'Back to the text', 'ifo' ),
					'night' => __( 'Night', 'ifo' ),
					'day'   => __( 'Day', 'ifo' ),
				)
			) . ';',
			'before'
		);
	},
	20
);

// The reading face is needed at once on articles and chapters.
add_action(
	'wp_head',
	static function () {
		if ( ifo_is_scholar_reading() ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( IFO_URI . '/assets/fonts/alegreya-latin-400-normal.woff2' ) );
		}
	},
	2
);
