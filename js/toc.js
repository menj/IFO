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

	// Wide screens: the box always starts level with the top of the text,
	// whatever heading it was inserted before, so it sits in the same place
	// on every page. Narrow screens keep it where it was inserted.
	var body = toc.closest( '.wp-block-post-content, .entry-content' );
	var mark = document.createComment( 'toc' );
	toc.parentNode.insertBefore( mark, toc );
	var wide = window.matchMedia( '(min-width: 1360px)' );
	function place() {
		if ( wide.matches && body && body.firstElementChild !== toc ) {
			body.insertBefore( toc, body.firstChild );
		} else if ( ! wide.matches && mark.parentNode && mark.nextSibling !== toc ) {
			mark.parentNode.insertBefore( toc, mark.nextSibling );
		}
	}
	place();
	if ( wide.addEventListener ) {
		wide.addEventListener( 'change', place );
	}

	var links = Array.prototype.slice.call( toc.querySelectorAll( '.wp-toc-list a[href^="#"]' ) );
	links.forEach( function ( a ) {
		var text = a.textContent.replace( /^\s*([A-Z]|[IVXLC]+|\d+)[.)]\s+/, '' );
		a.classList.toggle( 'is-caps', text.length > 3 && /[A-Z]{3}/.test( text ) && text === text.toUpperCase() );
	} );
	var targets = links.map( function ( a ) {
		var id = a.getAttribute( 'href' ).slice( 1 );
		var target = document.getElementById( id );
		if ( target || ! id.includes( '%' ) ) {
			return target;
		}
		try {
			return document.getElementById( decodeURIComponent( id ) );
		} catch ( error ) {
			return null;
		}
	} );

	var active = -1;
	function update() {
		var line = window.innerHeight * 0.3;
		var current = -1;
		for ( var i = 0; i < targets.length; i++ ) {
			if ( targets[ i ] && targets[ i ].getBoundingClientRect().top <= line ) {
				current = i;
			}
		}
		if ( current === active ) {
			return;
		}
		active = current;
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
	function scheduleUpdate() {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				update();
			} );
		}
	}
	window.addEventListener( 'scroll', scheduleUpdate, { passive: true } );
	window.addEventListener( 'resize', scheduleUpdate );
	window.addEventListener( 'load', scheduleUpdate );
	update();
}() );
