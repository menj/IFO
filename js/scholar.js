/**
 * Notes in the margin or in a bottom panel; on articles and chapters also the
 * progress line, night reading and the way back from a note.
 */
( function () {
	'use strict';
	var text = window.ifoScholar || {};
	var root = document.documentElement;
	var store = {
		get: function () { try { return localStorage.getItem( 'ifo-night' ); } catch ( e ) { return null; } },
		set: function ( v ) { try { localStorage.setItem( 'ifo-night', v ); } catch ( e ) {} }
	};
	root.classList.add( 'ifo-notes-js' );
	if ( '1' === store.get() ) {
		root.classList.add( 'ifo-night' );
	}

	function el( tag, cls, label ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( label ) { n.textContent = label; }
		return n;
	}

	function start() {
		var body = document.body;
		var reading = body.classList.contains( 'ifo-scholar' );
		var refs = [];
		Array.prototype.forEach.call( document.querySelectorAll( '.ifo-fnref a[href^="#"]' ), function ( a ) {
			var note = document.getElementById( a.getAttribute( 'href' ).slice( 1 ) );
			if ( note ) {
				refs.push( { a: a, note: note, label: a.textContent.trim(), gloss: null } );
			}
		} );

		// In the bibliography, arrows tell the site's own texts from outside links.
		if ( body.classList.contains( 'ifo-bibliography' ) ) {
			Array.prototype.forEach.call( document.querySelectorAll( '.wp-block-post-content li a[href]' ), function ( a ) {
				if ( '#' !== a.getAttribute( 'href' ).charAt( 0 ) && /^https?:$/.test( a.protocol ) ) {
					a.classList.add( a.hostname === window.location.hostname ? 'ifo-in' : 'ifo-out' );
				}
			} );
		}

		// "Qur’an" in the notes is set in small capitals; the text is unchanged.
		Array.prototype.forEach.call( document.querySelectorAll( '.ifo-footnotes li' ), function ( li ) {
			var walker = document.createTreeWalker( li, NodeFilter.SHOW_TEXT );
			var found = [];
			while ( walker.nextNode() ) {
				if ( /Qur[’']an/.test( walker.currentNode.nodeValue ) ) { found.push( walker.currentNode ); }
			}
			found.forEach( function ( node ) {
				var frag = document.createDocumentFragment();
				node.nodeValue.split( /(Qur[’']an)/ ).forEach( function ( part, i ) {
					frag.appendChild( i % 2 ? el( 'span', 'ifo-sc', part ) : document.createTextNode( part ) );
				} );
				node.parentNode.replaceChild( frag, node );
			} );
		} );

		function content( note ) {
			var copy = note.cloneNode( true );
			Array.prototype.forEach.call( copy.querySelectorAll( 'a[href^="#fnref"], .ifo-footnotes__mark' ), function ( n ) { n.remove(); } );
			Array.prototype.forEach.call( copy.querySelectorAll( '[id]' ), function ( n ) { n.removeAttribute( 'id' ); } );
			var box = document.createDocumentFragment();
			while ( copy.firstChild ) { box.appendChild( copy.firstChild ); }
			return box;
		}

		var tools = el( 'div', 'ifo-tools' );
		var back = el( 'button', 'ifo-tool ifo-return', '↑ ' + ( text.back || 'Back to the text' ) );
		var sheet = el( 'aside', 'ifo-sheet' );
		var sheetBody = el( 'div' );
		var close = el( 'button', 'ifo-sheet__close', '×' );
		var from = null;
		var wide = false;

		back.type = close.type = 'button';
		back.hidden = sheet.hidden = true;
		close.setAttribute( 'aria-label', text.close || 'Close' );
		sheet.setAttribute( 'aria-live', 'polite' );
		sheet.appendChild( close );
		sheet.appendChild( sheetBody );

		if ( refs.length || reading ) {
			tools.appendChild( back );
			body.appendChild( tools );
			body.appendChild( sheet );
		}

		function shut() {
			if ( ! sheet.hidden ) {
				sheet.hidden = true;
				tools.hidden = false;
				if ( from ) { from.focus( { preventScroll: true } ); }
			}
		}
		close.addEventListener( 'click', shut );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) { shut(); }
		} );

		back.addEventListener( 'click', function () {
			if ( from ) {
				from.scrollIntoView( { block: 'center' } );
				from.focus( { preventScroll: true } );
			}
			back.hidden = true;
		} );

		function light( r, on ) {
			r.a.classList.toggle( 'is-lit', on );
			if ( r.gloss ) { r.gloss.classList.toggle( 'is-lit', on ); }
		}

		refs.forEach( function ( r ) {
			[ 'mouseenter', 'focus' ].forEach( function ( t ) { r.a.addEventListener( t, function () { light( r, true ); } ); } );
			[ 'mouseleave', 'blur' ].forEach( function ( t ) { r.a.addEventListener( t, function () { light( r, false ); } ); } );
			r.a.addEventListener( 'click', function ( e ) {
				if ( e.ctrlKey || e.metaKey || e.shiftKey ) { return; }
				e.preventDefault();
				from = r.a;
				if ( r.gloss ) {
					r.gloss.classList.add( 'is-open' );
					light( r, true );
					return;
				}
				sheetBody.textContent = '';
				sheetBody.appendChild( el( 'strong', '', ( text.note || 'Note' ) + ' ' + r.label + '. ' ) );
				sheetBody.appendChild( content( r.note ) );
				var all = el( 'a', '', ' ' + ( text.all || 'See in the notes' ) );
				all.href = r.a.getAttribute( 'href' );
				all.addEventListener( 'click', function () {
					sheet.hidden = true;
					tools.hidden = false;
					back.hidden = false;
				} );
				sheetBody.appendChild( all );
				sheet.hidden = false;
				tools.hidden = true;
			} );
		} );

		// Glosses go in the right margin when it is wide enough for them.
		function layout() {
			refs.forEach( function ( r ) {
				if ( r.gloss ) { r.gloss.remove(); r.gloss = null; }
			} );
			wide = false;
			if ( ! reading || ! refs.length ) { return; }
			var column = refs[ 0 ].a.closest( '.wp-block-post-content' );
			var para = column && column.querySelector( ':scope > p' );
			if ( ! para ) { return; }
			var edge = para.getBoundingClientRect().right;
			var room = root.clientWidth - edge - 40;
			if ( room < 180 ) { return; }
			wide = true;
			var width = Math.min( room, 272 );
			var floor = 0;
			refs.forEach( function ( r ) {
				if ( ! column.contains( r.a ) || r.a.closest( '.ifo-footnotes' ) || ! r.a.getClientRects().length ) { return; }
				var gloss = el( 'aside', 'ifo-gloss' );
				var inner = el( 'span', 'ifo-gloss__text' );
				gloss.setAttribute( 'aria-hidden', 'true' );
				gloss.appendChild( el( 'span', 'ifo-gloss__n', r.label ) );
				inner.appendChild( content( r.note ) );
				gloss.appendChild( inner );
				Array.prototype.forEach.call( gloss.querySelectorAll( 'a' ), function ( a ) { a.tabIndex = -1; } );
				body.appendChild( gloss );
				var top = Math.max( r.a.getBoundingClientRect().top + window.scrollY - 6, floor );
				gloss.style.top = top + 'px';
				gloss.style.left = ( edge + 24 + window.scrollX ) + 'px';
				gloss.style.width = width + 'px';
				floor = top + gloss.offsetHeight + 14;
				gloss.addEventListener( 'click', function () { gloss.classList.toggle( 'is-open' ); } );
				r.gloss = gloss;
			} );
		}

		var pending = 0;
		function later() {
			window.clearTimeout( pending );
			pending = window.setTimeout( layout, 150 );
		}

		if ( reading ) {
			var bar = el( 'div', 'ifo-progress' );
			bar.setAttribute( 'aria-hidden', 'true' );
			body.appendChild( bar );
			var progress = function () {
				var all = root.scrollHeight - root.clientHeight;
				bar.style.transform = 'scaleX(' + ( all > 0 ? Math.min( 1, window.scrollY / all ) : 0 ) + ')';
			};
			window.addEventListener( 'scroll', progress, { passive: true } );
			progress();

			var night = el( 'button', 'ifo-tool', root.classList.contains( 'ifo-night' ) ? ( text.day || 'Day' ) : ( text.night || 'Night' ) );
			night.type = 'button';
			night.addEventListener( 'click', function () {
				var on = root.classList.toggle( 'ifo-night' );
				store.set( on ? '1' : '0' );
				night.textContent = on ? ( text.day || 'Day' ) : ( text.night || 'Night' );
			} );
			tools.appendChild( night );

			window.addEventListener( 'resize', later );
			window.addEventListener( 'load', later );
			if ( document.fonts ) { document.fonts.ready.then( later ); }
			if ( window.ResizeObserver ) {
				var column = document.querySelector( '.wp-block-post-content' );
				if ( column ) { new ResizeObserver( later ).observe( column ); }
			}
			later();
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
