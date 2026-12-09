/**
 * Opens linked images in post content in Lightbox2 (images only).
 */
( function ( $ ) {
	'use strict';
	var $links = $( '.entry-content a[href], .wp-block-post-content a[href]' ).filter( function () {
		return /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i.test( this.getAttribute( 'href' ) ) && $( this ).find( 'img' ).length;
	} );
	$links.attr( 'data-lightbox', 'ifo' );
	$links.each( function () {
		var $a = $( this );
		var cap = $a.closest( 'figure' ).find( 'figcaption' ).text() || $a.find( 'img' ).attr( 'alt' ) || '';
		if ( cap ) {
			$a.attr( 'data-title', cap );
		}
	} );
	if ( window.lightbox && window.lightbox.option ) {
		window.lightbox.option( { albumLabel: 'Image %1 of %2', fadeDuration: 200, resizeDuration: 200 } );
	}
}( jQuery ) );
