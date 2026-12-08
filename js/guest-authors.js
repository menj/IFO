/**
 * Block editor panel for the guest author field ("guest-author" custom field).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.editor ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var Panel = wp.editor.PluginDocumentSettingPanel;
	var TextControl = wp.components.TextControl;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;

	function GuestAuthorPanel() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;

		return el(
			Panel,
			{ name: 'ifo-guest-authors', title: __( 'Guest authors', 'ifo' ), className: 'ifo-guest-authors' },
			el( TextControl, {
				label: __( 'Author name(s)', 'ifo' ),
				help: __( 'Separate several names with commas. Leave blank to use the post’s WordPress author.', 'ifo' ),
				value: meta[ 'guest-author' ] || '',
				onChange: function ( value ) {
					editPost( { meta: { 'guest-author': value } } );
				},
			} )
		);
	}

	wp.plugins.registerPlugin( 'ifo-guest-authors', { render: GuestAuthorPanel } );
} )( window.wp );
