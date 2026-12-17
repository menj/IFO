/**
 * Citation block (registered under the CitePress block name, so pages saved
 * with the plugin open and edit normally). Drawn on the server; this is only
 * the editor's side panel and preview.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.serverSideRender ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;

	wp.blocks.registerBlockType( 'citepress/block', {
		apiVersion: 3,
		title: __( 'Citation', 'ifo' ),
		description: __( 'How to cite this page, a numbered reference, or a citation in the text.', 'ifo' ),
		category: 'text',
		icon: 'format-quote',
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var o = {};
					o[ key ] = value;
					props.setAttributes( o );
				};
			};
			return el(
				Fragment,
				null,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Citation', 'ifo' ) },
						el( c.SelectControl, {
							label: __( 'Mode', 'ifo' ),
							value: a.mode,
							options: [
								{ label: __( 'Box', 'ifo' ), value: 'box' },
								{ label: __( 'In the text', 'ifo' ), value: 'inline' },
								{ label: __( 'Numbered reference', 'ifo' ), value: 'bibliography' },
							],
							onChange: set( 'mode' ),
						} ),
						el( c.TextControl, { label: __( 'Style (e.g. apa, mla)', 'ifo' ), value: a.citationStyle, onChange: set( 'citationStyle' ) } ),
						el( c.TextControl, { label: __( 'Cite another page (ID)', 'ifo' ), type: 'number', value: a.postId || '', onChange: function ( v ) { props.setAttributes( { postId: parseInt( v, 10 ) || 0 } ); } } ),
						el( c.TextControl, { label: __( 'Page', 'ifo' ), value: a.page, onChange: set( 'page' ) } ),
						el( c.TextControl, { label: __( 'Author (override)', 'ifo' ), value: a.customAuthor, onChange: set( 'customAuthor' ) } ),
						el( c.ToggleControl, { label: __( 'Copy button', 'ifo' ), checked: a.showCopy, onChange: set( 'showCopy' ) } ),
						el( c.ToggleControl, { label: __( 'Export menu', 'ifo' ), checked: a.showExport, onChange: set( 'showExport' ) } )
					)
				),
				el( 'div', be.useBlockProps(), el( SSR, { block: 'citepress/block', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
