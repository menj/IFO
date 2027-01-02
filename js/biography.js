/**
 * Biography timeline: photographs shown on demand. Pointing at an entry shows
 * its photograph (css/biography.css); the button does the same for touch and
 * keyboard. Escape puts it away. A source number near the end of a line opens
 * its note towards the start, and following it opens the list of sources.
 */
( function () {
	var timeline = document.querySelector( '.ifo-biography-timeline' );
	if ( ! timeline ) {
		return;
	}

	timeline.querySelectorAll( '.ifo-bio-ref' ).forEach( function ( ref ) {
		function place() {
			var text = ref.closest( 'p' ).getBoundingClientRect();
			var room = 'rtl' === getComputedStyle( ref ).direction ? ref.getBoundingClientRect().right - text.left : text.right - ref.getBoundingClientRect().left;
			ref.classList.toggle( 'is-end', room < Math.min( 272, text.width ) );
		}
		ref.addEventListener( 'pointerenter', place );
		ref.addEventListener( 'focus', place );
		ref.addEventListener( 'click', function () {
			timeline.querySelector( '.ifo-bio-sources' ).open = true;
		} );
	} );

	var events = timeline.querySelectorAll( '.ifo-biography-timeline__event.has-photo' );

	var canHover = window.matchMedia( '(hover: hover)' );

	// The button reports what is on screen, whether opened by it or by pointing.
	function sync( event ) {
		var pointed = canHover.matches && event.matches( ':hover' ) && ! event.classList.contains( 'is-dismissed' );
		event.querySelector( '.ifo-bio-peek' ).setAttribute( 'aria-expanded', pointed || event.classList.contains( 'is-open' ) ? 'true' : 'false' );
	}

	function set( event, open ) {
		event.classList.toggle( 'is-open', open );
		sync( event );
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
			sync( event );
		} );
		event.addEventListener( 'mouseleave', function () {
			event.classList.remove( 'is-dismissed' );
			sync( event );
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
			if ( event.matches( ':hover' ) ) {
				event.classList.add( 'is-dismissed' );
			}
			set( event, false );
		} );
	} );
}() );
