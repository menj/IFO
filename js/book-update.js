/**
 * Book update indicator: polls the update's status while it runs and keeps the
 * admin notice and the admin bar item current. Each status request also moves
 * the update on when no background request has (see inc/book-update.php).
 */
( function () {
	'use strict';

	var cfg = window.ifoBookUpdate;
	if ( ! cfg ) {
		return;
	}

	function post( action ) {
		var body = new window.FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		return window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json();
		} );
	}

	function render( s ) {
		var running = 'running' === s.state;
		var pct = s.total ? Math.round( ( 100 * s.done ) / s.total ) : 100;

		document.querySelectorAll( '.ifo-bu' ).forEach( function ( el ) {
			el.classList.toggle( 'is-running', running );
			el.classList.toggle( 'is-done', ! running );
			el.querySelector( '.ifo-bu__title' ).textContent = running ? cfg.labels.running : cfg.labels.done;
			el.querySelector( '.ifo-bu__message' ).textContent = s.message;
			var bar = el.querySelector( '.ifo-bu__bar' );
			bar.setAttribute( 'aria-valuenow', pct );
			bar.firstElementChild.style.width = pct + '%';
			var now = el.querySelector( '.ifo-bu__current' );
			now.textContent = running && s.current ? cfg.labels.now + ' ' + s.current : '';
			if ( ! running && s.report && s.report.errors && s.report.errors.length ) {
				now.textContent = cfg.labels.errors;
			}
		} );

		var node = document.getElementById( 'wp-admin-bar-ifo-book-update' );
		if ( node ) {
			node.classList.toggle( 'is-running', running );
			node.classList.toggle( 'is-done', ! running );
			var label = node.querySelector( '.ifo-bu__label' );
			if ( label ) {
				label.textContent = running ? cfg.labels.running + ' ' + s.done + '/' + s.total : cfg.labels.done;
			}
		}
	}

	function poll() {
		post( 'ifo_book_update' )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					return;
				}
				render( res.data );
				if ( 'running' === res.data.state ) {
					window.setTimeout( poll, 1500 );
				} else {
					window.dispatchEvent( new CustomEvent( 'ifo:books-updated' ) );
				}
			} )
			.catch( function () {
				window.setTimeout( poll, 5000 );
			} );
	}

	// Closing the finished notice hides it for good.
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest && e.target.closest( '.ifo-bu.is-done .notice-dismiss' ) ) {
			post( 'ifo_book_update_seen' );
		}
	} );

	render( cfg.state );
	if ( 'running' === cfg.state.state ) {
		window.setTimeout( poll, 800 );
	}
}() );
