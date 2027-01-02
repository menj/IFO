/**
 * Biography timeline: photographs shown on demand. Pointing at an entry shows
 * its photograph (css/biography.css); the button does the same for touch and
 * keyboard. Escape puts it away.
 */
( function () {
	var timeline = document.querySelector( '.ifo-biography-timeline' );
	if ( ! timeline ) {
		return;
	}
	var events = timeline.querySelectorAll( '.ifo-biography-timeline__event.has-photo' );

	function set( event, open ) {
		event.classList.toggle( 'is-open', open );
		event.querySelector( '.ifo-bio-peek' ).setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	function closeOthers( keep ) {
		events.forEach( function ( event ) {
			if ( event !== keep ) {
				set( event, false );
			}
		} );
	}

	events.forEach( function ( event ) {
		event.querySelector( '.ifo-bio-peek' ).addEventListener( 'click', function () {
			closeOthers( event );
			set( event, ! event.classList.contains( 'is-open' ) );
		} );
		event.addEventListener( 'mouseenter', function () {
			closeOthers( event );
		} );
		event.addEventListener( 'mouseleave', function () {
			event.classList.remove( 'is-dismissed' );
		} );
	} );

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.ifo-biography-timeline__event.has-photo, [role="dialog"], dialog' ) ) {
			closeOthers( null );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		events.forEach( function ( event ) {
			if ( event.contains( document.activeElement ) && event.classList.contains( 'is-open' ) ) {
				event.querySelector( '.ifo-bio-peek' ).focus();
			}
			set( event, false );
			if ( event.matches( ':hover' ) ) {
				event.classList.add( 'is-dismissed' );
			}
		} );
	} );
}() );
