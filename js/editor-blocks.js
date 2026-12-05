/**
 * Editor side of the IFO dynamic blocks: a live server-side preview, plus a
 * sidebar note pointing to IFO Options, where the content is edited.
 */
( function ( wp, config ) {
	'use strict';

	if ( ! wp || ! config ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var ServerSideRender = wp.serverSideRender;

	config.blocks.forEach( function ( def ) {
		if ( wp.blocks.getBlockType( def.name ) && wp.blocks.getBlockType( def.name ).edit ) {
			return;
		}

		wp.blocks.registerBlockType( def.name, {
			apiVersion: 3,
			title: def.title,
			icon: def.icon,
			category: 'ifo',
			edit: function ( props ) {
				var blockProps = useBlockProps( { className: 'ifo-editor-preview' } );
				return el(
					Fragment,
					null,
					el(
						InspectorControls,
						null,
						el(
							PanelBody,
							{ title: __( 'Content', 'ifo' ), initialOpen: true },
							el( 'p', null, __( 'The wording, links and images for this block are set in IFO Options, so every page that uses it stays in step.', 'ifo' ) ),
							el(
								Button,
								{ variant: 'secondary', href: config.optionsUrl, target: '_blank' },
								__( 'Open IFO Options', 'ifo' )
							)
						)
					),
					el(
						'div',
						blockProps,
						el( ServerSideRender, {
							block: def.name,
							attributes: props.attributes,
							skipBlockSupportAttributes: true
						} )
					)
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp, window.ifoBlocks ) );
