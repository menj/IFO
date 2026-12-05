/**
 * Click-to-load YouTube player. Nothing is requested from YouTube's player
 * until the visitor presses play; the embed uses youtube-nocookie.com.
 */
( function () {
	'use strict';

	function load( player, event ) {
		var id = player.getAttribute( 'data-ifo-youtube' );
		if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
			return;
		}
		if ( event ) {
			event.preventDefault();
		}
		var link = player.querySelector( '.ifo-player__link' );
		var label = link ? link.textContent.trim() : '';
		var frame = document.createElement( 'iframe' );
		frame.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1';
		frame.title = label || 'YouTube video';
		frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		frame.allowFullscreen = true;
		frame.referrerPolicy = 'strict-origin-when-cross-origin';
		if ( link ) {
			link.replaceWith( frame );
		} else {
			player.appendChild( frame );
		}
		player.classList.add( 'is-playing' );
		frame.focus();
	}

	function init() {
		var players = document.querySelectorAll( '[data-ifo-youtube]' );
		Array.prototype.forEach.call( players, function ( player ) {
			var link = player.querySelector( '.ifo-player__link' );
			if ( link ) {
				link.addEventListener( 'click', function ( event ) {
					load( player, event );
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
