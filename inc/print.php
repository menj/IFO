<?php
/**
 * Print version: a stylesheet for paper (css/print.css) and a heading line,
 * hidden on screen, naming the site, the page's address and the date.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'ifo-print', IFO_URI . '/css/print.css', array( 'ifo' ), IFO_VERSION, 'print' );
	},
	120
);

add_action(
	'wp_body_open',
	static function () {
		if ( ! is_singular() ) {
			return;
		}
		printf(
			'<div class="ifo-print-head" hidden><strong>%1$s</strong> · %2$s<span>%3$s</span></div>',
			esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			esc_html( (string) preg_replace( '~^https?://~', '', (string) get_permalink() ) ),
			/* translators: %s: date the page was printed */
			esc_html( sprintf( __( 'Printed %s', 'ifo' ), date_i18n( 'j F Y' ) ) )
		);
	}
);
