/** Starts Wikipedia Preview on the page's links. */
( function () {
	'use strict';
	if ( window.wikipediaPreview ) {
		window.wikipediaPreview.init( {
			root: document,
			detectLinks: !! ( window.ifoWikipedia && window.ifoWikipedia.detect ),
			prefersColorScheme: 'detect',
		} );
	}
}() );
