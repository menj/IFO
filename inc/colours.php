<?php
/**
 * Colour scheme: turns the saved colours into CSS custom properties.
 *
 * The values override the theme.json palette variables, so blocks coloured
 * from the palette in the editor follow the scheme too.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * CSS declaring the active scheme.
 *
 * @return string
 */
function ifo_colour_css() {
	$colours = ifo_opt( 'colours', array() );
	$decl    = array();
	foreach ( ifo_colour_roles() as $role => $meta ) {
		if ( empty( $colours[ $role ] ) ) {
			continue;
		}
		$hex    = sanitize_hex_color( $colours[ $role ] );
		$decl[] = sprintf( '--wp--preset--color--%s:%s', $meta['slug'], $hex );
	}
	if ( ! $decl ) {
		return '';
	}
	// `body` outranks the `:root` rule WordPress prints for global styles,
	// whatever order the two stylesheets load in.
	return 'body,.editor-styles-wrapper{' . implode( ';', $decl ) . '}';
}
