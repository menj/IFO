/** Reorder screen: drag (or use the arrows / Alt+↑↓) to order posts, then save. */
( function ( $ ) {
	'use strict';
	var list = $( '#ifo-reorder-list' );
	if ( ! list.length ) {
		return;
	}
	var save = $( '#ifo-reorder-save' );
	var status = $( '#ifo-reorder-status' );
	function dirty() {
		save.prop( 'disabled', false );
		status.text( ifoReorder.unsaved );
	}
	function move( li, up ) {
		if ( up && li.prev().length ) {
			li.insertBefore( li.prev() );
		} else if ( ! up && li.next().length ) {
			li.insertAfter( li.next() );
		} else {
			return;
		}
		li.trigger( 'focus' );
		dirty();
	}
	list.sortable( { axis: 'y', placeholder: 'ifo-reorder__ph', forcePlaceholderSize: true, update: dirty } );
	list.on( 'click', '.ifo-reorder__up, .ifo-reorder__down', function () {
		move( $( this ).closest( 'li' ), $( this ).hasClass( 'ifo-reorder__up' ) );
	} );
	list.on( 'keydown', 'li', function ( e ) {
		if ( e.altKey && ( 'ArrowUp' === e.key || 'ArrowDown' === e.key ) ) {
			e.preventDefault();
			move( $( this ), 'ArrowUp' === e.key );
		}
	} );
	save.on( 'click', function () {
		save.prop( 'disabled', true );
		status.text( ifoReorder.saving );
		var order = list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$.post( ifoReorder.ajax, { action: 'ifo_reorder_save', nonce: ifoReorder.nonce, term: list.data( 'term' ), order: order } )
			.done( function ( response ) {
				status.text( response && response.success ? ifoReorder.saved : ifoReorder.error );
				if ( ! ( response && response.success ) ) {
					save.prop( 'disabled', false );
				}
			} )
			.fail( function () {
				status.text( ifoReorder.error );
				save.prop( 'disabled', false );
			} );
	} );
	$( window ).on( 'beforeunload', function () {
		return save.prop( 'disabled' ) ? undefined : true;
	} );
}( jQuery ) );
