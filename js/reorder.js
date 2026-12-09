/** Reorder screen: drag the posts into order and save. */
( function ( $ ) {
	'use strict';
	var list = $( '#ifo-reorder-list' );
	if ( ! list.length ) {
		return;
	}
	list.sortable( { handle: '.ifo-reorder__handle', axis: 'y' } );
	$( '#ifo-reorder-save' ).on( 'click', function () {
		var status = $( '#ifo-reorder-status' ).text( '…' );
		var order = list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$.post( ifoReorder.ajax, { action: 'ifo_reorder_save', nonce: ifoReorder.nonce, term: list.data( 'term' ), order: order } )
			.done( function ( response ) {
				status.text( response && response.success ? ifoReorder.saved : ifoReorder.error );
			} )
			.fail( function () {
				status.text( ifoReorder.error );
			} );
	} );
}( jQuery ) );
