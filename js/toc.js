/**
 * Table of contents: marks the section being read, and on wide screens
 * moves the box into the left margin, where it stays in view (css/toc.css).
 */
( function () {
	'use strict';

	var toc = document.querySelector( '.wp-toc' );
	if ( ! toc ) {
		return;
	}
	toc.classList.add( 'ifo-toc--side' );

	var links = Array.prototype.slice.call( toc.querySelectorAll( '.wp-toc-list a[href^="#"]' ) );
	var targets = links.map( function ( a ) {
		return document.getElementById( decodeURIComponent( a.getAttribute( 'href' ).slice( 1 ) ) );
	} );

	function update() {
		var line = window.innerHeight * 0.3;
		var current = -1;
		for ( var i = 0; i < targets.length; i++ ) {
			if ( targets[ i ] && targets[ i ].getBoundingClientRect().top <= line ) {
				current = i;
			}
		}
		links.forEach( function ( a, i ) {
			var on = i === current;
			a.classList.toggle( 'is-current', on );
			if ( on ) {
				a.setAttribute( 'aria-current', 'location' );
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
	}

	var queued = false;
	window.addEventListener( 'scroll', function () {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				update();
			} );
		}
	}, { passive: true } );
	update();
}() );
