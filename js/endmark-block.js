/**
 * End mark block (registered under the Endmark plugin's block name, so pages
 * saved with the plugin keep their mark). Drawn on the server.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.serverSideRender ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'endmark/endmark', {
		apiVersion: 3,
		title: __( 'End mark', 'ifo' ),
		description: __( 'The end mark, placed by hand.', 'ifo' ),
		category: 'design',
		icon: 'marker',
		edit: function () {
			return el( 'div', wp.blockEditor.useBlockProps(), el( wp.serverSideRender, { block: 'endmark/endmark' } ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
