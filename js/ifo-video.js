/**
 * YouTube lightbox. Nothing is requested from YouTube's player until the
 * visitor clicks the thumbnail; the embed then opens in a lightbox from
 * youtube-nocookie.com. Escape, the close button or a click outside closes it.
 */
( function () {
	'use strict';

	var box = null;
	var opener = null;

	function close() {
		if ( ! box ) {
			return;
		}
		document.removeEventListener( 'keydown', onKey );
		box.remove();
		box = null;
		document.documentElement.classList.remove( 'ifo-lightbox-open' );
		if ( opener ) {
			opener.focus();
			opener = null;
		}
	}

	function onKey( event ) {
		if ( 'Escape' === event.key ) {
			close();
		} else if ( 'Tab' === event.key && box ) {
			// Keep focus inside the lightbox.
			event.preventDefault();
			box.querySelector( '.ifo-lightbox__close' ).focus();
		}
	}

	function open( player, event ) {
		var id = player.getAttribute( 'data-ifo-youtube' );
		if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
			return;
		}
		event.preventDefault();
		close();

		var link = player.querySelector( '.ifo-player__link' );
		var label = link ? link.textContent.trim() : '';
		opener = link;

		box = document.createElement( 'div' );
		box.className = 'ifo-lightbox';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.setAttribute( 'aria-label', label || 'Video' );

		var inner = document.createElement( 'div' );
		inner.className = 'ifo-lightbox__inner';

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'ifo-lightbox__close';
		button.setAttribute( 'aria-label', 'Close' );
		button.innerHTML = '&times;';
		button.addEventListener( 'click', close );

		var frame = document.createElement( 'iframe' );
		frame.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1';
		frame.title = label || 'YouTube video';
		frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		frame.allowFullscreen = true;
		frame.referrerPolicy = 'strict-origin-when-cross-origin';

		inner.appendChild( frame );
		box.appendChild( button );
		box.appendChild( inner );
		box.addEventListener( 'click', function ( e ) {
			if ( e.target === box ) {
				close();
			}
		} );

		document.body.appendChild( box );
		document.documentElement.classList.add( 'ifo-lightbox-open' );
		document.addEventListener( 'keydown', onKey );
		button.focus();
	}

	function init() {
		var players = document.querySelectorAll( '[data-ifo-youtube]' );
		Array.prototype.forEach.call( players, function ( player ) {
			var link = player.querySelector( '.ifo-player__link' );
			if ( link ) {
				link.addEventListener( 'click', function ( event ) {
					open( player, event );
				} );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
