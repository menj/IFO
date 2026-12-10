/**
 * Article heading buttons: "How to cite" scrolls to the citation box,
 * the link button copies the page's address.
 */
( function () {
	'use strict';

	var cite = document.querySelector( '[data-ifo-hero-cite]' );
	if ( cite ) {
		var box = document.querySelector( '.ifo-cite' );
		if ( ! box ) {
			cite.hidden = true;
		} else {
			cite.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				box.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} );
		}
	}

	var copy = document.querySelector( '[data-ifo-hero-copy]' );
	if ( copy && navigator.clipboard ) {
		copy.addEventListener( 'click', function () {
			navigator.clipboard.writeText( copy.getAttribute( 'data-ifo-hero-copy' ) ).then( function () {
				var label = copy.getAttribute( 'aria-label' );
				copy.setAttribute( 'aria-label', ( window.ifoHero || {} ).copied || 'Copied' );
				copy.classList.add( 'is-done' );
				setTimeout( function () {
					copy.setAttribute( 'aria-label', label );
					copy.classList.remove( 'is-done' );
				}, 1800 );
			} );
		} );
	} else if ( copy ) {
		copy.hidden = true;
	}
}() );
