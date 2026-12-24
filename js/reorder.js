/**
 * Reorder screen: drag (or use the arrows / Alt+↑↓) to order posts; select
 * several to move them together to the top, the bottom or a position; then
 * save. The term's switches and the reset are saved at once.
 */
( function ( $ ) {
	'use strict';
	var list = $( '#ifo-reorder-list' );
	if ( ! list.length ) {
		return;
	}
	var save = $( '#ifo-reorder-save' );
	var status = $( '#ifo-reorder-status' );
	var tools = $( '.ifo-reorder__tools' );
	var count = tools.find( '.ifo-reorder__count' );
	var to = tools.find( '.ifo-reorder__to input' );
	var base = { nonce: ifoReorder.nonce, term: list.data( 'term' ), post_type: list.data( 'type' ) };

	function post( data ) {
		return $.post( ifoReorder.ajax, $.extend( {}, base, data ) );
	}
	function dirty() {
		save.prop( 'disabled', false );
		status.text( ifoReorder.unsaved );
	}
	function picked() {
		return list.children().filter( function () {
			return $( this ).find( '.ifo-reorder__pick' ).prop( 'checked' );
		} );
	}
	function refresh() {
		var n = picked().length;
		list.children().each( function () {
			$( this ).toggleClass( 'is-picked', $( this ).find( '.ifo-reorder__pick' ).prop( 'checked' ) );
		} );
		count.text( n ? ifoReorder.selected.replace( '%d', n ) : '' );
		tools.find( '[data-move]' ).prop( 'disabled', ! n );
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

	list.sortable( {
		axis: 'y',
		handle: '.ifo-reorder__handle, .ifo-reorder__title',
		placeholder: 'ifo-reorder__ph',
		forcePlaceholderSize: true,
		// Dragging a selected post carries the other selected posts with it.
		start: function ( e, ui ) {
			if ( ui.item.hasClass( 'is-picked' ) ) {
				ui.item.data( 'group', picked().not( ui.item ).detach() );
			}
		},
		stop: function ( e, ui ) {
			var group = ui.item.data( 'group' );
			if ( group && group.length ) {
				group.insertAfter( ui.item );
			}
			ui.item.removeData( 'group' );
		},
		update: dirty,
	} );
	list.on( 'click', '.ifo-reorder__up, .ifo-reorder__down', function () {
		move( $( this ).closest( 'li' ), $( this ).hasClass( 'ifo-reorder__up' ) );
	} );
	list.on( 'change', '.ifo-reorder__pick', refresh );
	list.on( 'keydown', 'li', function ( e ) {
		if ( e.altKey && ( 'ArrowUp' === e.key || 'ArrowDown' === e.key ) ) {
			e.preventDefault();
			move( $( this ), 'ArrowUp' === e.key );
		} else if ( ' ' === e.key && e.target === this ) {
			e.preventDefault();
			var box = $( this ).find( '.ifo-reorder__pick' );
			box.prop( 'checked', ! box.prop( 'checked' ) );
			refresh();
		}
	} );

	tools.on( 'click', '[data-move]', function () {
		var group = picked();
		if ( ! group.length ) {
			return;
		}
		var where = $( this ).data( 'move' );
		group.detach();
		var rest = list.children();
		if ( 'top' === where ) {
			list.prepend( group );
		} else if ( 'bottom' === where ) {
			list.append( group );
		} else {
			var at = Math.max( 1, Math.min( parseInt( to.val(), 10 ) || 1, rest.length + 1 ) );
			if ( at > rest.length ) {
				list.append( group );
			} else {
				group.insertBefore( rest.eq( at - 1 ) );
			}
		}
		group.find( '.ifo-reorder__pick' ).prop( 'checked', false );
		refresh();
		group.first().trigger( 'focus' );
		dirty();
	} );

	tools.on( 'click', '.ifo-reorder__reset', function () {
		if ( ! window.confirm( ifoReorder.reset ) ) {
			return;
		}
		post( { action: 'ifo_reorder_reset' } ).done( function ( r ) {
			if ( r && r.success ) {
				save.prop( 'disabled', true );
				window.location.reload();
			} else {
				status.text( ifoReorder.error );
			}
		} );
	} );

	var note = $( '.ifo-reorder__note' );
	$( '.ifo-reorder__settings' ).on( 'change', 'input[data-flag]', function () {
		var box = $( this );
		post( { action: 'ifo_reorder_flag', flag: box.data( 'flag' ), on: box.prop( 'checked' ) ? 1 : 0 } )
			.done( function ( r ) {
				note.text( r && r.success ? ifoReorder.settings : ifoReorder.error );
			} )
			.fail( function () {
				note.text( ifoReorder.error );
			} );
	} );

	save.on( 'click', function () {
		save.prop( 'disabled', true );
		status.text( ifoReorder.saving );
		var order = list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get();
		post( { action: 'ifo_reorder_save', order: order } )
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
	refresh();
}( jQuery ) );
