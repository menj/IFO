/**
 * Abstract block (also registered under the old Abstract Box block name, so
 * pages saved with the plugin open and edit normally). The text is the block's
 * inner paragraphs; the box itself is drawn on the server.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	var styles = [
		{ label: __( 'Site default', 'ifo' ), value: '' },
		{ label: 'Modern', value: 'modern' },
		{ label: 'Academic', value: 'academic' },
		{ label: 'Minimal', value: 'minimal' },
		{ label: 'Card', value: 'card' },
		{ label: 'Ruled', value: 'ruled' },
		{ label: 'Editorial', value: 'editorial' },
		{ label: 'Summary', value: 'summary' },
	];
	var tags = [ 'div', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span' ].map( function ( t ) {
		return { label: t, value: t };
	} );
	var colours = [
		[ 'bgColor', __( 'Background', 'ifo' ) ],
		[ 'bgColorEnd', __( 'Background (gradient end)', 'ifo' ) ],
		[ 'textColor', __( 'Text', 'ifo' ) ],
		[ 'titleColor', __( 'Title', 'ifo' ) ],
		[ 'accentColor', __( 'Accent', 'ifo' ) ],
	];

	function edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var blockProps = be.useBlockProps( { className: 'ifo-abstract ifo-abstract--' + ( a.style || 'modern' ) } );

		return el(
			Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Abstract', 'ifo' ) },
					el( c.TextControl, { label: __( 'Title', 'ifo' ), value: a.title, placeholder: __( 'Abstract', 'ifo' ), onChange: function ( v ) { set( { title: v } ); } } ),
					el( c.TextControl, { label: __( 'Subtitle', 'ifo' ), value: a.subtitle, onChange: function ( v ) { set( { subtitle: v } ); } } ),
					el( c.SelectControl, { label: __( 'Title tag', 'ifo' ), value: a.titleTag, options: tags, onChange: function ( v ) { set( { titleTag: v } ); } } ),
					el( c.SelectControl, { label: __( 'Style', 'ifo' ), value: a.style, options: styles, onChange: function ( v ) { set( { style: v } ); } } )
				),
				el(
					c.PanelBody,
					{ title: __( 'Colours (optional)', 'ifo' ), initialOpen: false },
					colours.map( function ( def ) {
						return el( 'div', { key: def[ 0 ], style: { marginBottom: '12px' } },
							el( 'p', { style: { margin: '0 0 4px' } }, def[ 1 ] ),
							el( c.ColorPicker, {
								color: a[ def[ 0 ] ] || undefined,
								enableAlpha: false,
								onChange: function ( v ) {
									var next = {};
									next[ def[ 0 ] ] = v;
									set( next );
								},
							} ),
							a[ def[ 0 ] ] ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { var n = {}; n[ def[ 0 ] ] = ''; set( n ); } }, __( 'Reset', 'ifo' ) ) : null
						);
					} )
				)
			),
			el(
				'div',
				blockProps,
				el( 'div', { className: 'ifo-abstract__title' }, a.title || __( 'Abstract', 'ifo' ) ),
				a.subtitle ? el( 'div', { className: 'ifo-abstract__subtitle' }, a.subtitle ) : null,
				el( 'div', { className: 'ifo-abstract__content' }, el( be.InnerBlocks, { template: [ [ 'core/paragraph', { placeholder: __( 'Write the abstract…', 'ifo' ) } ] ] } ) )
			)
		);
	}

	function save() {
		return el( be.InnerBlocks.Content );
	}

	var settings = {
		apiVersion: 3,
		title: __( 'Abstract', 'ifo' ),
		description: __( 'A highlighted summary at the head of an article.', 'ifo' ),
		icon: 'text-page',
		category: 'text',
		attributes: {
			title: { type: 'string', default: '' },
			subtitle: { type: 'string', default: '' },
			titleTag: { type: 'string', default: 'div' },
			style: { type: 'string', default: '' },
			bgColor: { type: 'string', default: '' },
			bgColorEnd: { type: 'string', default: '' },
			textColor: { type: 'string', default: '' },
			titleColor: { type: 'string', default: '' },
			accentColor: { type: 'string', default: '' },
		},
		edit: edit,
		save: save,
	};

	wp.blocks.registerBlockType( 'ifo/abstract', settings );
	wp.blocks.registerBlockType( 'abstract-box/abstract', Object.assign( {}, settings, { supports: { inserter: false } } ) );
} )( window.wp );
